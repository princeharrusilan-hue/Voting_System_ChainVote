<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class ElectionWindowTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_voting_before_start_is_blocked(): void
    {
        $election = $this->activeElection(['start_at' => now()->addDay(), 'end_at' => now()->addDays(2)]);
        $voter = $this->eligibleVoter($election);

        $this->actingAs($voter)->get(route('ballot.create', $election))
            ->assertRedirect(route('voter.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_voting_after_end_is_blocked(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $this->actingAs($voter)->post(route('ballot.review', $election), ['selections' => $this->formSelections($election)]);

        $this->travel(2)->days();

        $this->actingAs($voter)->post(route('ballot.store', $election))->assertRedirect(route('voter.dashboard'));
        $this->assertSame(0, Ballot::count());
    }

    public function test_draft_and_closed_elections_do_not_accept_votes(): void
    {
        foreach ([ElectionStatus::Draft, ElectionStatus::Closed] as $status) {
            $election = $this->activeElection(['status' => $status]);
            $voter = $this->eligibleVoter($election);

            $this->actingAs($voter)->get(route('ballot.create', $election))->assertRedirect(route('voter.dashboard'));
        }
    }

    public function test_expired_election_closes_itself_and_seals_remaining_ballots(): void
    {
        config(['blockchain.block_size' => 50, 'blockchain.min_batch' => 10]);
        $election = $this->activeElection();
        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        $this->assertSame(1, Ballot::whereNull('block_id')->count());

        $this->travel(2)->days();
        $this->artisan('election:tick')->assertSuccessful();

        $this->assertTrue($election->fresh()->isClosed());
        $this->assertSame(0, Ballot::whereNull('block_id')->count());
        $this->assertSame(1, $election->anchors()->count());
    }
}
