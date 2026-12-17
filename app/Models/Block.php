<?php

namespace App\Models;

use App\Services\Blockchain\Block as ChainBlock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Block extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'election_id', 'block_index', 'timestamp', 'previous_hash', 'hash',
        'merkle_root', 'nonce', 'difficulty', 'signature', 'data', 'ballot_count',
    ];

    protected function casts(): array
    {
        return [
            'block_index' => 'integer',
            'timestamp' => 'integer',
            'nonce' => 'integer',
            'difficulty' => 'integer',
            'ballot_count' => 'integer',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function sealedAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampMs($this->timestamp)->setTimezone(config('app.timezone'));
    }

    /** Convert the database row into the pure value object the validator checks. */
    public function toChainBlock(): ChainBlock
    {
        return new ChainBlock(
            electionId: (int) $this->election_id,
            index: (int) $this->block_index,
            timestamp: (int) $this->timestamp,
            previousHash: (string) $this->previous_hash,
            merkleRoot: (string) $this->merkle_root,
            difficulty: (int) $this->difficulty,
            nonce: (int) $this->nonce,
            hash: (string) $this->hash,
            signature: (string) $this->signature,
            data: (string) $this->data,
            ballotCount: (int) $this->ballot_count,
        );
    }

    public static function attributesFrom(ChainBlock $block): array
    {
        return [
            'election_id' => $block->electionId,
            'block_index' => $block->index,
            'timestamp' => $block->timestamp,
            'previous_hash' => $block->previousHash,
            'hash' => $block->hash,
            'merkle_root' => $block->merkleRoot,
            'nonce' => $block->nonce,
            'difficulty' => $block->difficulty,
            'signature' => $block->signature,
            'data' => $block->data,
            'ballot_count' => $block->ballotCount,
        ];
    }
}
