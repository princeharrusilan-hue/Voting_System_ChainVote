<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\User;
use App\Models\WhitelistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class BulkRemovalTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    private function whitelist(User $user): WhitelistEntry
    {
        return WhitelistEntry::create(['student_id' => $user->student_id, 'full_name' => $user->name,
            'user_id' => $user->id, 'claimed_at' => now()]);
    }

    public function test_bulk_removal_preserves_cast_ballots_and_can_revoke_signup_for_deleted_accounts(): void
    {
        $election = $this->activeElection();
        $voted = $this->eligibleVoter($election);
        $unused = $this->eligibleVoter($election);
        $unselected = $this->eligibleVoter($election);
        $keptEntry = $this->whitelist($voted);
        $deletedEntry = $this->whitelist($unused);
        $this->voteThroughUi($voted, $election, $this->formSelections($election))->assertRedirect();

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.voters.destroy-selected'), [
            'ids' => [$voted->id, $unused->id], 'remove_signup' => '1',
        ])->assertSessionHas('status', 'Voter accounts deleted: 1. Deactivated: 1.');

        $this->assertFalse($voted->fresh()->is_active);
        $this->assertTrue($keptEntry->fresh()->isClaimed());
        $this->assertModelMissing($unused);
        $this->assertModelMissing($deletedEntry);
        $this->assertTrue($unselected->fresh()->is_active);
        $this->assertDatabaseCount('ballots', 1);
        $this->assertDatabaseHas('election_voters', ['user_id' => $voted->id, 'has_voted' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'voter.deactivated', 'subject_id' => $voted->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'voter.deleted', 'subject_id' => $unused->id]);
    }

    public function test_bulk_voter_removal_checks_every_id_and_preserves_signup_by_default(): void
    {
        $admin = User::factory()->admin()->create();
        $voter = User::factory()->create();
        $entry = $this->whitelist($voter);
        $url = route('admin.voters.destroy-selected');
        $this->actingAs($admin)->delete($url, ['ids' => [$voter->id, $admin->id]])->assertSessionHasErrors('ids');
        $this->delete($url, ['ids' => []])->assertSessionHasErrors('ids');
        $this->assertModelExists($voter);
        $this->delete($url, ['ids' => [$voter->id]])->assertSessionHas('status');
        $this->assertModelMissing($voter);
        $this->assertFalse($entry->fresh()->isClaimed());
    }

    public function test_whitelist_removal_checks_claims_again_at_submission(): void
    {
        $voter = User::factory()->create();
        $claimed = $this->whitelist($voter);
        $open = WhitelistEntry::create(['student_id' => '2030-88888', 'full_name' => 'Test Student']);
        $url = route('admin.whitelist.destroy-selected');
        $this->actingAs(User::factory()->admin()->create())
            ->delete($url, ['ids' => [$open->id, $claimed->id]])->assertSessionHasErrors('ids');
        $this->assertModelExists($open);
        $this->delete($url, ['ids' => [$open->id]])->assertSessionHas('status');
        $this->assertModelMissing($open);
        $this->assertModelExists($claimed);
    }

    public function test_only_real_drafts_can_be_bulk_deleted(): void
    {
        $drafts = Election::factory()->count(2)->create(['status' => ElectionStatus::Draft]);
        $active = $this->activeElection();
        $demo = Election::factory()->create(['is_demo' => true, 'status' => ElectionStatus::Draft]);
        $closed = Election::factory()->create(['status' => ElectionStatus::Closed]);
        $url = route('admin.elections.destroy-selected');
        $this->actingAs(User::factory()->admin()->create());
        foreach ([$active, $demo, $closed] as $protected) {
            $this->delete($url, ['ids' => [$drafts[0]->id, $protected->id]])->assertSessionHasErrors('ids');
            $this->assertModelExists($drafts[0]);
            $this->assertModelExists($protected);
        }
        $this->delete($url, ['ids' => $drafts->modelKeys()])->assertSessionHas('status', 'Draft elections deleted: 2.');
        foreach ($drafts as $draft) $this->assertModelMissing($draft);
    }

    public function test_bulk_routes_are_admin_only(): void
    {
        foreach ([User::factory()->create(), User::factory()->comelec()->create()] as $user) {
            foreach (['voters', 'whitelist', 'elections'] as $resource) {
                $this->actingAs($user)->delete(route("admin.{$resource}.destroy-selected"), ['ids' => [1]])->assertForbidden();
            }
        }
    }
}
