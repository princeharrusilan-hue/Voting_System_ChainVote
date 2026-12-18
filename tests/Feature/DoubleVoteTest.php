<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Services\Voting\BallotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class DoubleVoteTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_second_ballot_through_service_is_refused(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $service = app(BallotService::class);
        $selections = $service->normalizeSelections($election, $this->formSelections($election));

        $service->cast($voter, $election, $selections);

        try {
            $service->cast($voter, $election, $selections);
            $this->fail('Second ballot was accepted.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already voted', collect($e->errors())->flatten()->first());
        }

        $this->assertSame(1, Ballot::count());
    }

    public function test_second_attempt_through_ui_is_redirected(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $this->voteThroughUi($voter, $election, $this->formSelections($election));

        $this->actingAs($voter)->get(route('ballot.create', $election))
            ->assertRedirect(route('voter.dashboard'));
        $this->actingAs($voter)->post(route('ballot.review', $election), ['selections' => $this->formSelections($election)])
            ->assertRedirect(route('voter.dashboard'));

        $this->assertSame(1, Ballot::count());
    }

    public function test_has_voted_flag_cannot_be_flipped_twice(): void
    {
        // The compare-and-set update is what stops two simultaneous requests.
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $row = $voter->electionVoters()->first();

        $first = \App\Models\ElectionVoter::whereKey($row->id)->where('has_voted', false)->update(['has_voted' => true]);
        $second = \App\Models\ElectionVoter::whereKey($row->id)->where('has_voted', false)->update(['has_voted' => true]);

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);
    }

    public function test_unverified_voter_cannot_vote(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election, verified: false);

        $this->actingAs($voter)->get(route('ballot.create', $election))->assertRedirect(route('voter.dashboard'));
        $this->assertSame(0, Ballot::count());
    }

    public function test_voter_not_on_the_list_cannot_vote(): void
    {
        $election = $this->activeElection();
        $outsider = \App\Models\User::factory()->create();

        $this->actingAs($outsider)->get(route('ballot.create', $election))->assertRedirect(route('voter.dashboard'));
    }
}
