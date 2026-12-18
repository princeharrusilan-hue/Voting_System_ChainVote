<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\Block;
use App\Models\Candidate;
use App\Models\ElectionVoter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class VotingFlowTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_ballot_page_shows_candidates_and_viewers(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $this->actingAs($voter)->get(route('ballot.create', $election))
            ->assertOk()
            ->assertSee('President Candidate A')
            ->assertSee('View candidate profile')
            ->assertSee('In Favor / Against')
            ->assertSee('Abstain');
    }

    public function test_initials_for_candidates_without_photos(): void
    {
        $this->assertSame('É', (new Candidate(['name' => 'élise']))->initials());
        $this->assertSame('ÁÑ', (new Candidate(['name' => 'ángel de la ñora']))->initials());
    }

    public function test_review_page_lists_choices_without_casting(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $this->actingAs($voter)
            ->post(route('ballot.review', $election), ['selections' => $this->formSelections($election, abstainLast: true)])
            ->assertOk()
            ->assertSee('Review your ballot')
            ->assertSee('Abstained');

        $this->assertSame(0, Ballot::count());
    }

    public function test_incomplete_ballot_is_rejected(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $first = $election->positions->first();

        $this->actingAs($voter)
            ->from(route('ballot.create', $election))
            ->post(route('ballot.review', $election), ['selections' => [$first->id => (string) $first->candidates->first()->id]])
            ->assertRedirect(route('ballot.create', $election))
            ->assertSessionHasErrors('selections.'.$election->positions->last()->id);
    }

    public function test_candidate_from_another_position_is_rejected(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        [$p1, $p2] = $election->positions->all();

        $this->actingAs($voter)
            ->from(route('ballot.create', $election))
            ->post(route('ballot.review', $election), ['selections' => [
                $p1->id => (string) $p2->candidates->first()->id,
                $p2->id => (string) $p2->candidates->first()->id,
            ]])
            ->assertSessionHasErrors('selections.'.$p1->id);
    }

    public function test_casting_records_anonymous_ballot_and_shows_receipt_once(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $response = $this->voteThroughUi($voter, $election, $this->formSelections($election));
        $response->assertRedirect(route('ballot.receipt', $election));

        $ballot = Ballot::sole();
        $this->assertTrue(ElectionVoter::where('user_id', $voter->id)->value('has_voted'));
        $this->assertSame(hash('sha256', $ballot->payload), $ballot->receipt_hash);

        // Receipt page shows the receipt once (it was flashed by the redirect) ...
        $this->actingAs($voter)->get(route('ballot.receipt', $election))
            ->assertOk()
            ->assertSee(substr($ballot->receipt_hash, 0, 8));

        // ... and not on a later visit.
        $this->actingAs($voter)->get(route('ballot.receipt', $election))
            ->assertOk()
            ->assertSee('You have already voted.')
            ->assertDontSee(substr($ballot->receipt_hash, 0, 8));
    }

    public function test_ballots_are_sealed_when_block_size_is_reached(): void
    {
        config(['blockchain.block_size' => 3, 'blockchain.min_batch' => 2]);
        $election = $this->activeElection();

        foreach (range(1, 3) as $i) {
            $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        }

        $this->assertSame(0, Ballot::whereNull('block_id')->count());
        $block = Block::where('election_id', $election->id)->where('block_index', 1)->sole();
        $this->assertSame(3, $block->ballot_count);
        $this->assertTrue(app(\App\Services\Blockchain\Blockchain::class)->validate($election)->valid);
    }

    public function test_review_is_required_before_casting(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $this->actingAs($voter)->post(route('ballot.store', $election))
            ->assertRedirect(route('ballot.create', $election));
        $this->assertSame(0, Ballot::count());
    }
}
