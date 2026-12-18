<?php

namespace Tests\Feature;

use App\Models\Ballot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class ReviewedBallotTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_edit_and_cast_use_the_review_in_that_tab(): void
    {
        $election = $this->activeElection();
        $this->actingAs($this->eligibleVoter($election));
        $first = $this->formSelections($election, abstainLast: true);
        $other = $this->formSelections($election);
        $president = $election->positions->first();
        $other[$president->id] = (string) $president->candidates->last()->id;

        $review = $this->post(route('ballot.review', $election), ['selections' => $first])->assertOk();
        $firstId = $review->viewData('reviewId');
        $second = $this->post(route('ballot.review', $election), ['selections' => $other])->assertOk();
        $secondId = $second->viewData('reviewId');
        $this->assertNotSame($firstId, $secondId);
        $this->assertDatabaseCount('ballots', 0);

        foreach ($election->positions as $position) {
            $edit = route('ballot.create', ['election' => $election, 'review' => $firstId]);
            $review->assertSee($edit.'#office-'.$position->id);
        }
        $this->get($edit)->assertOk()->assertViewHas('draft', $first);
        $this->get(route('ballot.create', ['election' => $election, 'review' => $secondId]))
            ->assertOk()->assertViewHas('draft', $other);

        // The earlier tab still casts its own review, including its abstention.
        $this->post(route('ballot.store', $election), ['review_id' => $firstId])
            ->assertRedirect(route('ballot.receipt', $election));
        $ballot = Ballot::sole();
        $rows = json_decode($ballot->payload, true)['selections'];
        $this->assertSame((int) $first[$president->id], $rows[0]['candidate_id']);
        $this->assertNull($rows[1]['candidate_id']);
        $this->post(route('ballot.store', $election), ['review_id' => $secondId])
            ->assertRedirect(route('voter.dashboard'));
        // The losing tab cannot consume the receipt handoff.
        $this->get(route('ballot.receipt', $election))->assertViewHas('receipt', $ballot->receipt_hash);
        $this->get(route('ballot.receipt', $election))->assertViewHas('receipt', null);
        $this->assertDatabaseCount('ballots', 1);
    }

    public function test_review_keeps_single_choices_alongside_a_three_of_four_senator_selection(): void
    {
        $election = $this->activeElection();
        $senator = $election->positions()->create(['title' => 'Senator', 'seats' => 4, 'sort_order' => 3]);
        foreach (range(1, 4) as $number) {
            $senator->candidates()->create(['name' => "Candidate {$number}", 'ballot_number' => $number]);
        }
        $raw = $this->formSelections($election, abstainLast: true);
        $raw[$senator->id] = $senator->candidates()->limit(3)->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->actingAs($this->eligibleVoter($election))
            ->post(route('ballot.review', $election), ['selections' => $raw])
            ->assertOk()->assertSee('President Candidate A')->assertSee('Abstained')
            ->assertSeeInOrder(['You can still change your choices.', '3 of 4 selected', 'Your vote becomes final', 'aria-describedby="cast-finality"'], false);
        $this->assertDatabaseCount('ballots', 0);
    }

    public function test_missing_office_error_preserves_other_choices_and_respects_abstention(): void
    {
        $election = $this->activeElection();
        $this->actingAs($this->eligibleVoter($election));
        [$first, $last] = $election->positions->all();
        $partial = [$first->id => (string) $first->candidates->first()->id];

        foreach ([true, false] as $allowed) {
            $last->update(['allow_abstain' => $allowed]);
            $message = $allowed ? "Choose a candidate or select Abstain for {$last->title}." : "Choose a candidate for {$last->title}.";
            $this->post(route('ballot.review', $election), ['selections' => $partial])
                ->assertRedirect(route('ballot.create', $election))
                ->assertSessionHasErrors(["selections.{$last->id}" => $message]);
            $this->get(route('ballot.create', $election))->assertViewHas('draft', $partial);
        }
        $this->assertDatabaseCount('ballots', 0);
    }

    public function test_review_reference_is_required_and_scoped_to_the_voter_and_election(): void
    {
        $election = $this->activeElection();
        $elsewhere = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $elsewhere->electionVoters()->create(['user_id' => $voter->id, 'is_verified' => true]);
        $this->actingAs($voter);
        $id = $this->post(route('ballot.review', $election), ['selections' => $this->formSelections($election)])
            ->assertOk()->viewData('reviewId');

        $this->post(route('ballot.store', $election))->assertRedirect(route('ballot.create', $election));
        $this->post(route('ballot.store', $elsewhere), ['review_id' => $id])
            ->assertRedirect(route('ballot.create', $elsewhere));
        $this->actingAs($this->eligibleVoter($election));
        $this->get(route('ballot.create', ['election' => $election, 'review' => $id]))
            ->assertRedirect(route('ballot.create', $election));
        $this->post(route('ballot.store', $election), ['review_id' => $id])
            ->assertRedirect(route('ballot.create', $election));
        $this->assertDatabaseCount('ballots', 0);
    }

    public function test_office_with_no_abstention_accepts_one_of_several_seats(): void
    {
        $election = $this->activeElection();
        $office = $election->positions->first();
        $office->update(['seats' => 2, 'allow_abstain' => false]);
        $this->actingAs($this->eligibleVoter($election));
        $selections = $this->formSelections($election);
        $this->post(route('ballot.review', $election), ['selections' => $selections])->assertOk();
        $selections[$office->id] = 'abstain';
        $this->post(route('ballot.review', $election), ['selections' => $selections])
            ->assertSessionHasErrors('selections.'.$office->id);
        $this->assertDatabaseCount('ballots', 0);
    }
}
