<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Anonymous ballot in the pending pool / index of sealed ballots.
 *
 * There is intentionally NO user relation on this model.
 */
class Ballot extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['election_id', 'receipt_hash', 'payload', 'block_id'];

    /**
     * Laravel's default HasUuids key is time-ordered (UUIDv7), which would
     * reveal voting order. Use a fully random UUIDv4 instead.
     */
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function isSealed(): bool
    {
        return $this->block_id !== null;
    }
}
