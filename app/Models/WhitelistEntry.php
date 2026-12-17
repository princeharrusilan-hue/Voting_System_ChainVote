<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A person allowed to create their own voter account.
 */
class WhitelistEntry extends Model
{
    protected $table = 'voter_whitelist';

    protected $fillable = ['student_id', 'full_name', 'email', 'course', 'year_level', 'user_id', 'claimed_at', 'added_by'];

    protected function casts(): array
    {
        return ['claimed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isClaimed(): bool
    {
        return $this->user_id !== null;
    }

    public function scopeUnclaimed(Builder $query): Builder
    {
        return $query->whereNull('user_id');
    }
}
