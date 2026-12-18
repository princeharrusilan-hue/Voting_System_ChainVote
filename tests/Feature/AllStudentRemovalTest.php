<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhitelistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class AllStudentRemovalTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_remove_all_reviews_every_page_and_preserves_voted_accounts_and_staff(): void
    {
        $election = $this->activeElection();
        $voted = $this->eligibleVoter($election);
        $this->voteThroughUi($voted, $election, $this->formSelections($election))->assertRedirect();
        $unused = User::factory()->count(21)->create();
        $linked = WhitelistEntry::create(['full_name' => $unused[0]->name, 'student_id' => $unused[0]->student_id, 'user_id' => $unused[0]->id]);
        $staff = User::factory()->comelec()->create();
        $admin = User::factory()->admin()->create();
        $preview = $this->actingAs($admin)->get(route('admin.voters.remove-all'))->assertOk()
            ->assertSeeText('22 voters across all pages')->assertSeeText('21 to delete.')->assertSeeText('1 to deactivate.');
        $newSignup = User::factory()->create();

        $this->delete(route('admin.voters.destroy-selected'), ['preview' => $preview->viewData('token'), 'remove_signup' => '1'])
            ->assertSessionHas('status', 'Voter accounts deleted: 21. Deactivated: 1.');
        $this->assertFalse($voted->fresh()->is_active);
        $this->assertDatabaseCount('ballots', 1);
        $this->assertModelMissing($linked);
        $this->assertEqualsCanonicalizing([$newSignup->id, $voted->id], User::voters()->pluck('id')->all());
        $this->assertModelExists($admin);
        $this->assertModelExists($staff);
        $this->delete(route('admin.voters.destroy-selected'), ['preview' => $preview->viewData('token')])->assertSessionHasErrors('preview');
    }

    public function test_changed_voting_history_rolls_back_and_shows_updated_counts(): void
    {
        $election = $this->activeElection();
        $first = $this->eligibleVoter($election);
        $second = $this->eligibleVoter($election);
        $admin = User::factory()->admin()->create();
        $review = route('admin.voters.remove-all');
        $preview = $this->actingAs($admin)->get($review)->assertOk()->viewData('token');
        $this->voteThroughUi($second, $election, $this->formSelections($election))->assertRedirect();

        $this->actingAs($admin)->from($review)->delete(route('admin.voters.destroy-selected'), ['preview' => $preview])
            ->assertRedirect($review)->assertSessionHasErrors('preview');
        $this->assertModelExists($first);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertDatabaseCount('ballots', 1);
        $this->get($review)->assertSeeText('1 to deactivate.')->assertSeeText('1 to delete.');
    }

    public function test_whitelist_review_respects_search_claims_and_new_registrations(): void
    {
        foreach (range(1, 27) as $i) {
            WhitelistEntry::create(['student_id' => 'GRAD-'.$i, 'full_name' => 'Graduate '.$i]);
        }
        $other = WhitelistEntry::create(['student_id' => 'OTHER', 'full_name' => 'Other Student']);
        $admin = User::factory()->admin()->create();
        $signup = User::factory()->create();
        $review = route('admin.whitelist.remove-all', ['q' => 'GRAD']);
        $url = route('admin.whitelist.destroy-selected');
        $token = $this->actingAs($admin)->get($review)->assertSeeText('27 unclaimed entries across all pages')->viewData('token');
        $this->delete(route('admin.voters.destroy-selected'), ['preview' => $token])->assertSessionHasErrors('preview');
        $this->actingAs(User::factory()->admin()->create())->delete($url, ['preview' => $token])->assertSessionHasErrors('preview');
        $this->actingAs($admin);
        $claimed = WhitelistEntry::where('student_id', 'GRAD-27')->firstOrFail();
        $claimed->update(['user_id' => $signup->id, 'claimed_at' => now()]);
        $this->delete($url, ['preview' => $token])->assertSessionHasErrors('preview');
        $this->assertDatabaseCount('voter_whitelist', 28);
        $token = $this->get($review)->assertSeeText('26 unclaimed entries across all pages')->viewData('token');
        $this->delete($url, ['preview' => $token])->assertSessionHas('status', 'Whitelist entries removed: 26.');
        $this->assertModelExists($other);
        $this->assertModelExists($claimed);
    }

    public function test_only_admins_can_review_and_an_empty_filter_cannot_remove_everyone(): void
    {
        $voter = User::factory()->create();
        foreach ([$voter, User::factory()->comelec()->create()] as $user) {
            foreach (['whitelist', 'voters'] as $resource) {
                $this->actingAs($user)->get(route('admin.'.$resource.'.remove-all'))->assertForbidden();
            }
        }

        $review = $this->actingAs(User::factory()->admin()->create())->get(route('admin.voters.remove-all', ['q' => 'zero-matches']))
            ->assertSeeText('0 voters across all pages')->assertDontSeeText('Confirm removal');
        $this->delete(route('admin.voters.destroy-selected'), ['preview' => $review->viewData('token')])->assertSessionHasErrors('preview');
        $this->assertModelExists($voter);
    }
}
