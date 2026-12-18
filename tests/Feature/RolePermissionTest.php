<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('comelec.dashboard'))->assertRedirect(route('login'));
        $this->get(route('voter.dashboard'))->assertRedirect(route('login'));
    }

    public function test_voters_cannot_open_admin_or_comelec_pages(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);

        $this->actingAs($voter)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($voter)->get(route('admin.chain.index', $election))->assertForbidden();
        $this->actingAs($voter)->get(route('comelec.faqs.index'))->assertForbidden();
        $this->actingAs($voter)->get(route('comelec.chat-logs.index'))->assertForbidden();
    }

    public function test_comelec_cannot_open_admin_pages(): void
    {
        $election = $this->activeElection();
        $comelec = User::factory()->comelec()->create();

        $this->actingAs($comelec)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($comelec)->get(route('admin.chain.index', $election))->assertForbidden();
        $this->actingAs($comelec)->get(route('admin.elections.voters.index', $election))->assertForbidden();
        $this->actingAs($comelec)->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_comelec_can_manage_content_pages(): void
    {
        $election = $this->activeElection();
        $comelec = User::factory()->comelec()->create();
        $candidate = $election->positions->first()->candidates->first();

        $this->actingAs($comelec)->get(route('comelec.dashboard'))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.candidates.index', $election))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.candidates.show', $candidate))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.schedule.edit', $election))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.theme.election.edit', $election))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.faqs.index'))->assertOk();
        $this->actingAs($comelec)->get(route('comelec.chat-logs.index'))->assertOk();
    }

    public function test_admin_pages_render(): void
    {
        $election = $this->activeElection();
        $admin = User::factory()->admin()->create();
        $this->eligibleVoter($election);

        foreach ([
            route('admin.dashboard'),
            route('admin.elections.index'),
            route('admin.elections.create'),
            route('admin.elections.show', $election),
            route('admin.elections.voters.index', $election),
            route('admin.voters.index'),
            route('admin.voters.create'),
            route('admin.voters.import'),
            route('admin.users.index'),
            route('admin.whitelist.index'),
            route('admin.whitelist.create'),
            route('admin.audit-logs.index'),
            route('admin.chain.index', $election),
            route('admin.chain.block', $election->blocks()->first()),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_structure_is_locked_after_activation(): void
    {
        $election = $this->activeElection();
        $admin = User::factory()->admin()->create();
        $position = $election->positions->first();

        $this->actingAs($admin)->get(route('admin.elections.positions.create', $election))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.positions.destroy', $position))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.candidates.destroy', $position->candidates->first()))->assertForbidden();
    }

    public function test_comelec_cannot_change_schedule_of_closed_election(): void
    {
        $election = $this->activeElection(['status' => 'closed']);
        $comelec = User::factory()->comelec()->create();

        $this->actingAs($comelec)->put(route('comelec.schedule.update', $election), [
            'start_at' => now()->addDay()->format('Y-m-d H:i'),
            'end_at' => now()->addDays(2)->format('Y-m-d H:i'),
        ])->assertForbidden();
    }
}
