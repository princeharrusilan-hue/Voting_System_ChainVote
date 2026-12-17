<?php

namespace App\Services\Accounts;

use App\Enums\ElectionStatus;
use App\Enums\UserRole;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Models\WhitelistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Self-registration restricted to the voter whitelist.
 *
 * A person can create an account only if their student ID is on the
 * whitelist, the full name matches (ignoring case, accents, punctuation and
 * extra spaces), the entry has not been used yet, and, when the admin put an
 * email on the entry, the same email is used.
 *
 * Every failure returns the same message, so the form cannot be used to
 * discover who is on the whitelist.
 */
class WhitelistRegistration
{
    public const FAILED = 'We could not match these details to the voter whitelist. Use your student ID and full name exactly as registered with the school. If you already have an account, sign in or reset your password. Otherwise, contact COMELEC.';

    public function __construct(private readonly RecoveryCodeService $recovery) {}

    public static function normalizeName(string $name): string
    {
        $ascii = Str::ascii($name);
        $letters = preg_replace('/[^a-z0-9 ]/', ' ', strtolower($ascii));

        return trim(preg_replace('/\s+/', ' ', $letters));
    }

    /**
     * @param  array{student_id: string, full_name: string, email: string, password: string}  $data
     * @return array{user: User, codes: list<string>}
     *
     * @throws ValidationException
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $entry = WhitelistEntry::where('student_id', trim($data['student_id']))->lockForUpdate()->first();

            $matches = $entry
                && ! $entry->isClaimed()
                && self::normalizeName($entry->full_name) === self::normalizeName($data['full_name'])
                && (! $entry->email || strcasecmp($entry->email, trim($data['email'])) === 0)
                && ! User::where('student_id', $entry->student_id)->exists();

            if (! $matches) {
                throw ValidationException::withMessages(['student_id' => self::FAILED]);
            }

            $user = User::create([
                'name' => $entry->full_name,
                'email' => strtolower(trim($data['email'])),
                'student_id' => $entry->student_id,
                'course' => $entry->course,
                'year_level' => $entry->year_level,
                'role' => UserRole::Voter,
                'password' => $data['password'],
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $entry->update(['user_id' => $user->id, 'claimed_at' => now()]);

            // Being on the whitelist is the eligibility check, so the new
            // voter is added (verified) to every upcoming or running election.
            Election::real()
                ->whereIn('status', [ElectionStatus::Draft->value, ElectionStatus::Active->value])
                ->pluck('id')
                ->each(fn ($electionId) => ElectionVoter::firstOrCreate(
                    ['election_id' => $electionId, 'user_id' => $user->id],
                    ['is_verified' => true],
                ));

            return ['user' => $user, 'codes' => $this->recovery->generate($user)];
        });
    }
}
