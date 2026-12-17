<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records admin and COMELEC actions.
 *
 * Privacy rule: never pass ballot content or "who voted when" here.
 * Casting a vote is NOT audited per user (that would recreate the link
 * between identity and time that the rest of the design removes).
 */
class AuditLogger
{
    public function __construct(
        private readonly Request $request,
    ) {}

    public function log(string $action, ?Model $subject = null, ?string $description = null, array $metadata = []): AuditLog
    {
        $user = $this->request->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'role' => $user?->role?->value,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description ? mb_substr($description, 0, 255) : null,
            'metadata' => $metadata ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }
}
