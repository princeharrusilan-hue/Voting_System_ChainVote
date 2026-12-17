<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eligibility + has_voted flag. No timestamps on purpose (see migration).
 */
class ElectionVoter extends Model
{
    public $timestamps = false;

    protected $fillable = ['election_id', 'user_id', 'is_verified', 'has_voted'];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'has_voted' => 'boolean',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
