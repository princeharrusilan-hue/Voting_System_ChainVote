<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class CandidateAffiliationTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_admin_can_create_reuse_and_clear_affiliations_within_one_election(): void
    {
        $election = $this->activeElection(['status' => ElectionStatus::Draft]);
        $position = $election->positions->first();
        $other = $this->activeElection()->positions->first()->candidates->first();
        $other->update(['party_list' => 'Other election only']);

        $this->actingAs(User::factory()->admin()->create());
        $data = ['name' => 'New candidate', 'ballot_number' => 3];
        $this->post(route('admin.positions.candidates.store', $position), $data + ['party_list' => 'Campus Alliance'])
            ->assertSessionHasNoErrors();
        $candidate = $position->candidates()->where('ballot_number', 3)->sole();
        $this->assertSame('Campus Alliance', $candidate->party_list);
        $this->get(route('admin.positions.candidates.create', $election->positions->last()))
            ->assertOk()->assertSee('Campus Alliance')->assertDontSee('Other election only');
        $update = route('admin.candidates.update', $candidate);
        $this->put($update, $data + ['party_list' => str_repeat('X', 101)])->assertSessionHasErrors('party_list');
        $this->put($update, $data)->assertSessionHasNoErrors();
        $this->assertSame('Campus Alliance', $candidate->fresh()->party_list);
        $this->put($update, $data + ['party_list' => ''])->assertSessionHasNoErrors();
        $this->assertNull($candidate->fresh()->party_list);
    }

    public function test_office_choices_stay_individual_and_the_receipt_does_not_reveal_affiliations(): void
    {
        $election = $this->activeElection();
        foreach ($election->positions as $pos) {
            $pos->candidates->first()->update(['party_list' => 'First student group']);
            $pos->candidates->last()->update(['party_list' => 'Second student group']);
        }
        [$president, $vp] = $election->positions->all();
        $choices = [$president->id => $president->candidates->first()->id, $vp->id => $vp->candidates->last()->id];

        $this->actingAs($this->eligibleVoter($election));
        $review = $this->post(route('ballot.review', $election), ['selections' => $choices])
            ->assertOk()->assertSee('First student group')->assertSee('Second student group');
        $this->assertDatabaseCount('ballots', 0);
        $this->post(route('ballot.store', $election), ['review_id' => $review->viewData('reviewId')])
            ->assertRedirect(route('ballot.receipt', $election));
        $this->get(route('ballot.receipt', $election))->assertOk()->assertDontSee('First student group')->assertDontSee('Second student group');
        $ballot = Ballot::sole();
        $this->assertEqualsCanonicalizing(array_values($choices), array_column(json_decode($ballot->payload, true)['selections'], 'candidate_id'));
        $this->assertStringNotContainsString('student group', $ballot->payload);
    }

    public function test_affiliation_updates_follow_the_existing_candidate_permissions(): void
    {
        $election = $this->activeElection();
        $candidate = $election->positions->first()->candidates->first();
        $data = $candidate->only(['name', 'ballot_number']) + ['party_list' => 'Independent'];
        $url = route('admin.candidates.update', $candidate);
        $this->actingAs(User::factory()->comelec()->create())->put($url, $data)->assertForbidden();
        $this->actingAs($this->eligibleVoter($election))->put($url, $data)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->put($url, $data)->assertSessionHasNoErrors();
        $this->assertSame('Independent', $candidate->fresh()->party_list);
        $election->update(['status' => ElectionStatus::Closed]);
        $this->put($url, array_replace($data, ['party_list' => 'Other group']))->assertForbidden();
        $this->assertSame('Independent', $candidate->fresh()->party_list);
    }
}
