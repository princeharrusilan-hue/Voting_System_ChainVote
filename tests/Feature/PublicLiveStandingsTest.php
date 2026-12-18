<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class PublicLiveStandingsTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_comelec_can_publish_and_hide_standings_for_voters(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $staff = User::factory()->comelec()->create();
        $publish = route('comelec.elections.live-results', $election);
        $fragment = route('results.show', ['election' => $election, 'board' => 1]);

        $this->get($fragment)->assertForbidden()->assertDontSee('Candidate A');
        $this->actingAs($voter)->patch($publish, ['published' => 1])->assertForbidden();
        $this->actingAs($staff)->patch($publish, [])->assertSessionHasErrors('published');
        $this->patch($publish, ['published' => 1])->assertRedirect();
        $this->patch($publish, ['published' => 1])->assertRedirect();
        $this->get(route('comelec.dashboard'))->assertSee('Visible to voters')->assertSee('View public results');
        $this->actingAs($voter)->get($fragment)->assertOk()->assertHeader('X-Results-State', 'live')
            ->assertSee('No candidate votes counted yet.')->assertDontSee('>Leading<', false);
        $this->get(route('voter.dashboard'))->assertSee('View live results');
        $this->actingAs($staff)->patch($publish, ['published' => 0])->assertRedirect();
        $this->actingAs($voter)->get($fragment)->assertForbidden()->assertDontSee('Candidate A');
        $this->get(route('results.index'))->assertDontSee($election->title);
    }

    public function test_chart_uses_only_sealed_votes_and_labels_ties(): void
    {
        config(['blockchain.block_size' => 2, 'blockchain.min_batch' => 2]);
        $election = $this->activeElection(['live_results' => true]);
        $fragment = route('results.show', ['election' => $election, 'board' => 1]);
        $first = $this->formSelections($election);
        $this->voteThroughUi($this->eligibleVoter($election), $election, $first);
        $this->get($fragment)->assertOk()->assertSee('1 ballot waiting')->assertDontSee('>Leading<', false);
        $position = $election->positions->first();
        $first[$position->id] = (string) $position->candidates->last()->id;
        $this->voteThroughUi($this->eligibleVoter($election), $election, $first);
        $this->get($fragment)->assertOk()->assertSee('50.0%')->assertSee('100.0%')
            ->assertSee('>Leading<', false)->assertSee('Tie for the last seat');
        app(ElectionLifecycle::class)->close($election);
        $this->get($fragment)->assertHeader('X-Results-State', 'final')->assertSee('Final results')->assertSee('>Elected<', false);
        $this->actingAs(User::factory()->comelec()->create())
            ->patch(route('comelec.elections.live-results', $election), ['published' => 1])->assertNotFound();
    }
}
