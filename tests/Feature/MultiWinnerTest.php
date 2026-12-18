<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use App\Services\Voting\BallotService;
use App\Services\Voting\ElectionLifecycle;
use App\Services\Voting\TallyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class MultiWinnerTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    /** Election with one Senator position: 2 winners, 4 candidates. */
    private function senateElection(): Election
    {
        $election = Election::factory()->create(['status' => ElectionStatus::Active, 'start_at' => now()->subHour(), 'end_at' => now()->addDay()]);
        $senator = $election->positions()->create(['title' => 'Senator', 'seats' => 2, 'allow_abstain' => true]);
        foreach (['Ana', 'Ben', 'Cara', 'Dan'] as $i => $name) {
            $senator->candidates()->create(['ballot_number' => $i + 1, 'name' => $name]);
        }
        app(Blockchain::class)->ensureGenesis($election);

        return $election->fresh('positions.candidates');
    }

    private function ids(Election $election, array $names): array
    {
        return $election->positions->first()->candidates->whereIn('name', $names)->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    }

    public function test_ballot_shows_checkboxes_with_the_limit(): void
    {
        $election = $this->senateElection();

        $this->actingAs($this->eligibleVoter($election))->get(route('ballot.create', $election))
            ->assertOk()
            ->assertSee('Choose up to 2')
            ->assertSee('You may choose fewer than 2.')
            ->assertSee('type="checkbox"', false);
    }

    public function test_voter_can_choose_up_to_the_number_of_seats(): void
    {
        $election = $this->senateElection();
        $position = $election->positions->first();

        $this->voteThroughUi($this->eligibleVoter($election), $election, [$position->id => $this->ids($election, ['Ana', 'Cara'])])
            ->assertRedirect(route('ballot.receipt', $election));

        $rows = json_decode(Ballot::sole()->payload, true)['selections'];
        $this->assertCount(2, $rows);
    }

    public function test_choosing_more_than_the_seats_is_rejected(): void
    {
        $election = $this->senateElection();
        $position = $election->positions->first();

        $this->actingAs($this->eligibleVoter($election))
            ->from(route('ballot.create', $election))
            ->post(route('ballot.review', $election), ['selections' => [$position->id => $this->ids($election, ['Ana', 'Ben', 'Cara'])]])
            ->assertSessionHasErrors('selections.'.$position->id);
    }

    public function test_abstain_cannot_be_mixed_with_choices(): void
    {
        $election = $this->senateElection();
        $position = $election->positions->first();
        $input = array_merge($this->ids($election, ['Ana']), ['abstain']);

        $this->actingAs($this->eligibleVoter($election))
            ->from(route('ballot.create', $election))
            ->post(route('ballot.review', $election), ['selections' => [$position->id => $input]])
            ->assertSessionHasErrors('selections.'.$position->id);
    }

    public function test_top_seats_win_and_ties_are_flagged(): void
    {
        $election = $this->senateElection();
        $position = $election->positions->first();
        $byName = $position->candidates->pluck('id', 'name');
        $service = app(BallotService::class);

        // Ana 3, Ben 2, Cara 2, Dan 0 -> Ana elected, Ben/Cara tied for the 2nd seat.
        foreach ([['Ana', 'Ben'], ['Ana', 'Cara'], ['Ana'], ['Ben', 'Cara']] as $choice) {
            $service->cast($this->eligibleVoter($election), $election, [$position->id => $byName->only($choice)->values()->all()]);
        }
        app(ElectionLifecycle::class)->close($election);

        $tally = app(TallyService::class)->tally($election)['positions'][0];
        $result = collect($tally['candidates'])->keyBy('name');

        $this->assertSame(4, $tally['ballots']);
        $this->assertSame(3, $result['Ana']['votes']);
        $this->assertTrue($result['Ana']['elected']);
        $this->assertTrue($tally['tie']);
        $this->assertTrue($result['Ben']['tied'] && $result['Cara']['tied']);
        $this->assertFalse($result['Ben']['elected']);
        $this->assertSame(75.0, $result['Ana']['percent']);

        $this->get(route('results.show', $election))->assertOk()->assertSee('Elected')->assertSee('Tie for the last seat');
    }

    public function test_admin_sets_number_of_winners(): void
    {
        $election = Election::factory()->create();
        $admin = \App\Models\User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.elections.positions.store', $election), ['title' => 'Senator', 'seats' => 12, 'allow_abstain' => 1])
            ->assertRedirect();

        $this->assertSame(12, $election->positions()->sole()->seats);
    }
}
