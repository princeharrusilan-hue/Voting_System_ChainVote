<?php

namespace App\Models;

use App\Enums\ChatSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'session_hash', 'message', 'response', 'source'];

    protected function casts(): array
    {
        return ['source' => ChatSource::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Retention: `php artisan model:prune` (scheduled daily) deletes logs
     * older than CHATBOT_RETENTION_DAYS.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(config('chatbot.retention_days')));
    }
}
