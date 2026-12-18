<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\User;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class ResultsAndVerificationTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_results_are_hidden_while_voting_is_open(): void
    {
        $election = $this->activeElection();

        $this->get(route('results.show', $election))->assertRedirect(route('home'));
        $this->actingAs($this->eligibleVoter($election))->get(route('results.show', $election))->assertRedirect(route('home'));
    }

    public function test_live_results_toggle_publishes_results(): void
    {
        $election = $this->activeElection();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.elections.live-results', $election))->assertRedirect();
        $this->get(route('results.show', $election))->assertOk()->assertSee('Live results, not final');
    }

    public function test_closed_election_shows_counts_from_chain(): void
    {
        $election = $this->activeElection();
        foreach (range(1, 3) as $i) {
            $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        }
        app(ElectionLifecycle::class)->close($election);

        $this->get(route('results.show', $election))
            ->assertOk()
            ->assertSee('Final results')
            ->assertSee('President Candidate A');
    }

    public function test_receipt_verification_states(): void
    {
        config(['blockchain.block_size' => 2, 'blockchain.min_batch' => 2]);
        $election = $this->activeElection();

        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        $pending = Ballot::sole()->receipt_hash;

        $this->get(route('verify.show'))->assertOk()->assertSee('name="receipt"', false)->assertDontSee('id="verification-outcome"', false);
        $this->post(route('verify.check'), ['receipt' => $pending])->assertOk()
            ->assertSeeInOrder(['Pending seal', 'waiting to be added to a blockchain block', 'name="receipt"'], false);

        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        $this->post(route('verify.check'), ['receipt' => strtoupper(chunk_split($pending, 8, ' '))])
            ->assertOk()
            ->assertSeeInOrder(['Sealed in block #1', 'name="receipt"'], false);

        $this->post(route('verify.check'), ['receipt' => str_repeat('a', 64)])->assertOk()
            ->assertSeeInOrder(['No ballot matches this receipt.', 'name="receipt"'], false);
        $this->post(route('verify.check'), ['receipt' => 'not-a-receipt'])->assertSessionHasErrors('receipt');
    }

    public function test_verification_never_shows_choices(): void
    {
        config(['blockchain.block_size' => 1, 'blockchain.min_batch' => 1]);
        $election = $this->activeElection();
        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));

        $this->post(route('verify.check'), ['receipt' => Ballot::sole()->receipt_hash])
            ->assertOk()
            ->assertDontSee('President Candidate A');
    }
}
