<?php

namespace Tests\Concerns;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Services\Blockchain\Blockchain;

trait BuildsElections
{
    /**
     * Active election with 2 positions x 2 candidates and a genesis block.
     */
    protected function activeElection(array $overrides = []): Election
    {
        $election = Election::factory()->create($overrides + [
            'status' => ElectionStatus::Active,
            'start_at' => now()->subHour(),
            'end_at' => now()->addDay(),
        ]);

        foreach (['President', 'Vice President'] as $i => $title) {
            $position = $election->positions()->create(['title' => $title, 'sort_order' => $i + 1, 'allow_abstain' => true]);
            $position->candidates()->createMany([
                ['ballot_number' => 1, 'name' => "{$title} Candidate A"],
                ['ballot_number' => 2, 'name' => "{$title} Candidate B"],
            ]);
        }

        app(Blockchain::class)->ensureGenesis($election);

        return $election->fresh('positions.candidates');
    }

    protected function eligibleVoter(Election $election, bool $verified = true, array $attributes = []): User
    {
        $voter = User::factory()->create($attributes);
        ElectionVoter::create(['election_id' => $election->id, 'user_id' => $voter->id, 'is_verified' => $verified]);

        return $voter;
    }

    /** position_id => first candidate id (or "abstain" for the last position). */
    protected function formSelections(Election $election, bool $abstainLast = false): array
    {
        $selections = [];
        foreach ($election->positions as $i => $position) {
            $selections[$position->id] = ($abstainLast && $i === $election->positions->count() - 1)
                ? 'abstain'
                : (string) $position->candidates->first()->id;
        }

        return $selections;
    }

    /** Review then cast through HTTP, like a real voter. */
    protected function voteThroughUi(User $voter, Election $election, array $selections)
    {
        $review = $this->actingAs($voter)->post(route('ballot.review', $election), ['selections' => $selections])->assertOk();

        return $this->actingAs($voter)->post(route('ballot.store', $election), ['review_id' => $review->viewData('reviewId')]);
    }
}
