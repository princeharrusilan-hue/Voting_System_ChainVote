<?php

namespace App\Services\Accounts;

use App\Models\RecoveryCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * One-time account recovery codes (the offline recovery method).
 *
 * - 8 codes per account, format "ABCDE-FGH23" (no 0/O/1/I to avoid typos).
 * - Only an HMAC-SHA256 of each code (keyed with APP_KEY) is stored, so a
 *   database leak does not reveal codes that work.
 * - Each code works once. Generating a new set replaces the old one.
 * - Shown to the user once, right after generation.
 */
class RecoveryCodeService
{
    public const COUNT = 8;

    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Replace the user's codes with a fresh set and return them in plain text.
     *
     * @return list<string>
     */
    public function generate(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < self::COUNT; $i++) {
            $codes[] = $this->randomChunk(5).'-'.$this->randomChunk(5);
        }

        DB::transaction(function () use ($user, $codes) {
            RecoveryCode::where('user_id', $user->id)->delete();
            foreach ($codes as $code) {
                RecoveryCode::create(['user_id' => $user->id, 'code_hash' => $this->hash($code)]);
            }
        });

        return $codes;
    }

    /**
     * Use a code. Returns true (and marks it used) only for an unused code
     * that belongs to this user.
     */
    public function consume(User $user, string $code): bool
    {
        $hash = $this->hash($code);

        return DB::transaction(function () use ($user, $hash) {
            $candidates = RecoveryCode::where('user_id', $user->id)->whereNull('used_at')->lockForUpdate()->get();

            foreach ($candidates as $stored) {
                if (hash_equals($stored->code_hash, $hash)) {
                    return RecoveryCode::whereKey($stored->id)->whereNull('used_at')->update(['used_at' => now()]) === 1;
                }
            }

            return false;
        });
    }

    public function remaining(User $user): int
    {
        return RecoveryCode::where('user_id', $user->id)->whereNull('used_at')->count();
    }

    /** Case and dashes do not matter when typing a code. */
    public function hash(string $code): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }

    private function randomChunk(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }
}
