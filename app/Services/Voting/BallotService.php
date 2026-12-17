<?php

namespace App\Services\Voting;

use App\Jobs\SealPendingBallots;
use App\Models\Ballot;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casting a ballot.
 *
 * DOUBLE-VOTE PREVENTION (defense note), three layers:
 *   1. Database: election_voters has UNIQUE(election_id, user_id), so a voter
 *      has exactly one eligibility row per election.
 *   2. Row lock: inside a transaction we SELECT that row FOR UPDATE. A second
 *      request from the same voter waits until the first one commits.
 *   3. Compare-and-set: we flip has_voted with
 *        UPDATE ... SET has_voted = 1 WHERE id = ? AND has_voted = 0
 *      and require exactly one affected row. Even without the lock, only one
 *      request can ever win this update.
 * The ballot insert and the has_voted update commit together or not at all.
 *
 * PRIVACY: the ballot row is created without any reference to the user.
 */
class BallotService
{
    public function __construct(
        private readonly BallotFactory $factory,
    ) {}

    /**
     * Normalise and validate raw form input.
     *
     * Input per position: a candidate id (radio), a list of candidate ids
     * (checkboxes, multi-winner positions), or "abstain".
     *
     * @param  array<int|string, mixed>  $input
     * @return array<int, list<int>>  position_id => chosen candidate ids ([] = abstain)
     *
     * @throws ValidationException
     */
    public function normalizeSelections(Election $election, array $input): array
    {
        $positions = $election->positions()->with('candidates:id,position_id')->get();
        $selections = [];
        $errors = [];

        foreach ($positions as $position) {
            /** @var Position $position */
            $key = "selections.{$position->id}";
            $raw = $input[$position->id] ?? null;
            $values = array_values(array_filter(is_array($raw) ? $raw : [$raw], fn ($v) => $v !== null && $v !== ''));

            if ($values === []) {
                $errors[$key] = $position->missingChoiceMessage();

                continue;
            }

            if (in_array('abstain', $values, true)) {
                if (! $position->allow_abstain) {
                    $errors[$key] = $position->missingChoiceMessage();
                } elseif (count($values) > 1) {
                    $errors[$key] = "To abstain for {$position->title}, clear your candidate choices.";
                } else {
                    $selections[$position->id] = [];
                }

                continue;
            }

            $ids = [];
            foreach ($values as $value) {
                $id = filter_var($value, FILTER_VALIDATE_INT);
                if ($id === false || ! $position->candidates->contains('id', $id)) {
                    $errors[$key] = "Choose from the candidates listed for {$position->title}.";

                    continue 2;
                }
                $ids[] = $id;
            }

            $ids = array_values(array_unique($ids));
            if (count($ids) > $position->seats) {
                $errors[$key] = "Select up to {$position->seats} candidates for {$position->title}. Clear an extra choice to continue.";

                continue;
            }

            sort($ids);
            $selections[$position->id] = $ids;
        }

        // Reject selections for positions that are not part of this election.
        foreach (array_keys($input) as $positionId) {
            if (! $positions->contains('id', (int) $positionId)) {
                $errors['selections'] = 'One office is no longer on this ballot. Review the offices listed here.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $selections;
    }

    /**
     * Record the ballot. Returns the receipt hash.
     *
     * @param  array<int, list<int>>  $selections  already normalised ([] = abstain)
     *
     * @throws ValidationException
     */
    public function cast(User $voter, Election $election, array $selections): string
    {
        if (! $election->isOpen()) {
            throw ValidationException::withMessages(['ballot' => 'Voting for this election is not open.']);
        }

        $receipt = DB::transaction(function () use ($voter, $election, $selections) {
            // Serialize a cast with account removal so an in-flight request sees deactivation.
            $account = User::voters()->whereKey($voter->id)->lockForUpdate()->first(['is_active']);
            if (! $account?->is_active) {
                throw ValidationException::withMessages(['ballot' => 'This voter account is inactive.']);
            }

            // Layer 2: lock this voter's eligibility row.
            $eligibility = ElectionVoter::where('election_id', $election->id)
                ->where('user_id', $voter->id)
                ->lockForUpdate()
                ->first();

            if (! $eligibility || ! $eligibility->is_verified) {
                throw ValidationException::withMessages(['ballot' => 'You are not a verified voter for this election.']);
            }

            if ($eligibility->has_voted) {
                throw ValidationException::withMessages(['ballot' => 'You have already voted in this election.']);
            }

            // Layer 3: atomic compare-and-set.
            $updated = ElectionVoter::whereKey($eligibility->id)
                ->where('has_voted', false)
                ->update(['has_voted' => true]);

            if ($updated !== 1) {
                throw ValidationException::withMessages(['ballot' => 'You have already voted in this election.']);
            }

            // Anonymous ballot: built from the election id and choices only.
            $made = $this->factory->make($election->id, $selections);

            Ballot::create([
                'election_id' => $election->id,
                'receipt_hash' => $made['receipt'],
                'payload' => $made['payload'],
            ]);

            return $made['receipt'];
        });

        // After commit: let the sealer decide whether a block is due.
        SealPendingBallots::dispatch($election->id)->afterCommit();

        return $receipt;
    }
}
