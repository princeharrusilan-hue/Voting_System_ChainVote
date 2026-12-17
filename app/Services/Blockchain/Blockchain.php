<?php

namespace App\Services\Blockchain;

use App\Models\Ballot;
use App\Models\Block as BlockModel;
use App\Models\Election;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The chain manager: connects the pure blockchain classes to the database.
 *
 * Responsibilities:
 *  - create the genesis block when an election is activated
 *  - seal pending ballots into new blocks (mine + sign)
 *  - load the chain and run the validator
 */
class Blockchain
{
    public function __construct(
        private readonly BlockBuilder $builder,
        private readonly ChainValidator $validator,
    ) {}

    public function difficulty(): int
    {
        return (int) config('blockchain.difficulty');
    }

    /**
     * Create block #0 for an election (idempotent).
     */
    public function ensureGenesis(Election $election): BlockModel
    {
        $existing = BlockModel::where('election_id', $election->id)->where('block_index', 0)->first();
        if ($existing) {
            return $existing;
        }

        $genesis = $this->builder->genesis($election->id, self::nowMs(), $this->difficulty());

        return BlockModel::create(BlockModel::attributesFrom($genesis));
    }

    public function latestBlock(Election $election): ?BlockModel
    {
        return BlockModel::where('election_id', $election->id)->orderByDesc('block_index')->first();
    }

    public function pendingCount(Election $election): int
    {
        return Ballot::where('election_id', $election->id)->whereNull('block_id')->count();
    }

    /**
     * Seal only if the batching rules say it is time (see config/blockchain.php):
     *  - pending >= block_size, or
     *  - pending >= min_batch and the last block is older than the interval.
     */
    public function sealIfDue(Election $election): int
    {
        $pending = $this->pendingCount($election);
        if ($pending === 0) {
            return 0;
        }

        $full = $pending >= (int) config('blockchain.block_size');

        $latest = $this->latestBlock($election);
        $intervalMs = (int) config('blockchain.seal_interval_minutes') * 60_000;
        $stale = $latest && (self::nowMs() - $latest->timestamp) >= $intervalMs;
        $enough = $pending >= (int) config('blockchain.min_batch');

        if ($full || ($stale && $enough)) {
            return $this->seal($election);
        }

        return 0;
    }

    /**
     * Seal pending ballots into blocks of at most `block_size`.
     *
     * @param  bool  $force  seal everything, even fewer than min_batch (used at close)
     * @return int number of blocks created
     */
    public function seal(Election $election, bool $force = false): int
    {
        // A lock makes sure only one process extends this chain at a time,
        // otherwise two blocks could claim the same block_index.
        return Cache::lock("chain:seal:{$election->id}", 60)->block(15, function () use ($election, $force) {
            return DB::transaction(function () use ($election, $force) {
                $this->ensureGenesis($election);

                $pending = Ballot::where('election_id', $election->id)
                    ->whereNull('block_id')
                    ->lockForUpdate()
                    ->get()
                    ->sortBy('receipt_hash', SORT_STRING)  // hides arrival order
                    ->values();

                $minimum = $force ? 1 : (int) config('blockchain.min_batch');
                if ($pending->count() < $minimum) {
                    return 0;
                }

                $created = 0;
                $previous = $this->latestBlock($election)->toChainBlock();

                foreach ($pending->chunk(max(1, (int) config('blockchain.block_size'))) as $chunk) {
                    if (! $force && $chunk->count() < (int) config('blockchain.min_batch')) {
                        break; // leave a small remainder for the next batch
                    }

                    $entries = $chunk->map(fn (Ballot $b) => [
                        'receipt' => $b->receipt_hash,
                        'ballot' => CanonicalJson::decode($b->payload),
                    ])->values()->all();

                    $block = $this->builder->next($previous, $entries, self::nowMs(), $this->difficulty());
                    $row = BlockModel::create(BlockModel::attributesFrom($block));

                    Ballot::whereIn('id', $chunk->pluck('id'))->update(['block_id' => $row->id]);

                    $previous = $block;
                    $created++;
                }

                return $created;
            });
        });
    }

    /**
     * @return Collection<int, Block>
     */
    public function chainBlocks(Election $election): Collection
    {
        return BlockModel::where('election_id', $election->id)
            ->orderBy('block_index')
            ->get()
            ->map(fn (BlockModel $b) => $b->toChainBlock());
    }

    /**
     * Validate the whole chain from the database.
     *
     * Deliberately NOT cached: re-hashing even a thousand ballots takes only
     * milliseconds, and a cached "valid" could hide a fresh edit.
     */
    public function validate(Election $election, ?Collection $blocks = null): ChainValidationResult
    {
        return $this->validator->validate($blocks ?? $this->chainBlocks($election), $election->id);
    }

    public static function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
