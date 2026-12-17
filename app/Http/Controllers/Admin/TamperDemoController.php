<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Election;
use App\Services\AuditLogger;
use App\Services\Blockchain\Block as ChainBlock;
use App\Services\Blockchain\BlockSigner;
use App\Services\Blockchain\Blockchain;
use App\Services\Blockchain\CanonicalJson;
use App\Services\Blockchain\DemoChainBuilder;
use App\Services\Blockchain\MerkleTree;
use App\Services\Blockchain\ProofOfWork;
use App\Services\Voting\BallotFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Defense demo: edit a block of the SANDBOX election directly in the
 * database, as an attacker would, and watch validation catch it.
 *
 * Two attacks:
 *  - "edit":   change a vote inside the block data only.
 *              -> caught: the ballot no longer matches its receipt.
 *  - "remine": change a vote, recompute receipt + Merkle root, re-mine the
 *              proof-of-work, sign with a guessed key (the attacker does
 *              not have the real one).
 *              -> caught: invalid authority signature.
 */
class TamperDemoController extends Controller
{
    public function __construct(
        private readonly Blockchain $chain,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View|RedirectResponse
    {
        $election = Election::where('is_demo', true)->first();

        if (! $election) {
            return redirect()->route('admin.dashboard')->with('error', 'The demo election is missing. Run: php artisan db:seed --class=DemoChainSeeder');
        }

        Gate::authorize('tamper', $election);

        return view('admin.tamper-demo.index', [
            'election' => $election->load('positions.candidates'),
            'blocks' => $election->blocks()->orderBy('block_index')->get(),
            'integrity' => $this->chain->validate($election),
            'tampered' => Cache::get($this->backupKey($election), []),
        ]);
    }

    public function tamper(Request $request, Block $block): RedirectResponse
    {
        $election = $block->election;
        Gate::authorize('tamper', $election);
        abort_if($block->block_index === 0 || $block->ballot_count === 0, 422, 'Pick a block that holds ballots.');

        $data = $request->validate(['mode' => ['required', Rule::in(['edit', 'remine'])]]);

        // Keep the original row so the demo can be undone.
        $backups = Cache::get($this->backupKey($election), []);
        $backups[$block->id] ??= $block->only(['data', 'merkle_root', 'nonce', 'hash', 'signature']);
        Cache::forever($this->backupKey($election), $backups);

        $entries = CanonicalJson::decode($block->data);
        $ballot = &$entries[0]['ballot'];
        $selection = &$ballot['selections'][0];
        $position = $election->positions->firstWhere('id', $selection['position_id']);
        $other = $position?->candidates->first(fn ($c) => $c->id !== $selection['candidate_id']);
        $selection['candidate_id'] = $other?->id ?? 999;
        unset($ballot, $selection);

        if ($data['mode'] === 'edit') {
            // Attack 1: just change the vote.
            $block->update(['data' => CanonicalJson::encode($entries)]);
            $message = "Changed one vote inside block #{$block->block_index}. Now run Validate Chain.";
        } else {
            // Attack 2: cover the tracks as far as possible without the key.
            $entries[0]['receipt'] = BallotFactory::receiptFor($entries[0]['ballot']);
            $root = MerkleTree::root(array_column($entries, 'receipt'));
            $mined = (new ProofOfWork)->mine(
                fn (int $n) => ChainBlock::hashHeader($block->election_id, $block->block_index, $block->timestamp, $block->previous_hash, $root, $block->difficulty, $n),
                $block->difficulty,
            );
            $block->update([
                'data' => CanonicalJson::encode($entries),
                'merkle_root' => $root,
                'nonce' => $mined['nonce'],
                'hash' => $mined['hash'],
                'signature' => (new BlockSigner(str_repeat('attacker-guess-', 3)))->sign($mined['hash']),
            ]);
            $message = "Rewrote block #{$block->block_index}, fixed the receipt and Merkle root, and re-mined it (nonce {$mined['nonce']}). Now run Validate Chain.";
        }

        $this->audit->log('tamper_demo.tampered', $block, "block #{$block->block_index} ({$data['mode']})");

        return back()->with('status', $message);
    }

    public function restore(): RedirectResponse
    {
        $election = Election::where('is_demo', true)->firstOrFail();
        Gate::authorize('tamper', $election);

        foreach (Cache::pull($this->backupKey($election), []) as $blockId => $original) {
            Block::whereKey($blockId)->update($original);
        }
        $this->audit->log('tamper_demo.restored', $election);

        return back()->with('status', 'Original block data restored.');
    }

    public function reset(DemoChainBuilder $builder): RedirectResponse
    {
        $election = Election::where('is_demo', true)->firstOrFail();
        Gate::authorize('tamper', $election);

        Cache::forget($this->backupKey($election));
        $builder->rebuild();
        $this->audit->log('tamper_demo.reset', $election);

        return back()->with('status', 'Demo chain rebuilt with fresh synthetic ballots.');
    }

    private function backupKey(Election $election): string
    {
        return "tamper-demo:backup:{$election->id}";
    }
}
