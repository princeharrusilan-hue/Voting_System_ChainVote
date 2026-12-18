<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_admin_builds_and_activates_an_election(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.elections.store'), [
            'title' => 'Org Election 2026',
            'start_at' => now()->addHour()->format('Y-m-d H:i'),
            'end_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'background_theme' => 'geometric',
        ])->assertRedirect();
        $election = Election::where('title', 'Org Election 2026')->sole();

        // Activation fails without positions.
        $this->actingAs($admin)->patch(route('admin.elections.status', $election), ['status' => 'active'])->assertSessionHasErrors('status');

        $this->actingAs($admin)->post(route('admin.elections.positions.store', $election), ['title' => 'President', 'seats' => 1, 'sort_order' => 1, 'allow_abstain' => 1]);
        $position = $election->positions()->sole();
        $this->actingAs($admin)->post(route('admin.positions.candidates.store', $position), ['name' => 'A', 'ballot_number' => 1]);

        $this->actingAs($admin)->patch(route('admin.elections.status', $election), ['status' => 'active'])->assertSessionHasNoErrors();

        $this->assertTrue($election->fresh()->isActive());
        $this->assertSame(1, $election->blocks()->count()); // genesis
        $this->assertDatabaseHas('audit_logs', ['action' => 'election.status_changed', 'subject_id' => $election->id]);
    }

    public function test_csv_import_creates_voters_and_credentials_download_once(): void
    {
        $election = $this->activeElection();
        $admin = User::factory()->admin()->create();
        $csv = "student_id,name,email,course,year_level\n2023-70001,Ana Cruz,ana@example.test,BSIT,3\n2023-70002,Ben Reyes,ben@example.test,BSCS,2\nbad id!,Bad Row,not-an-email,,\n";

        $this->actingAs($admin)->post(route('admin.voters.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('voters.csv', $csv),
            'election_id' => $election->id,
            'auto_verify' => 1,
        ])->assertRedirect(route('admin.voters.import'))->assertSessionHas('import_errors');

        $ana = User::where('student_id', '2023-70001')->sole();
        $this->assertTrue($ana->must_change_password);
        $this->assertTrue(ElectionVoter::where('user_id', $ana->id)->value('is_verified'));
        $this->assertSame(2, User::whereIn('student_id', ['2023-70001', '2023-70002'])->count());

        $download = $this->actingAs($admin)->get(route('admin.voters.import.credentials'));
        $download->assertOk();
        $this->assertStringContainsString('2023-70001', $download->streamedContent());

        $this->actingAs($admin)->get(route('admin.voters.import.credentials'))->assertRedirect(route('admin.voters.import'));
    }

    public function test_seeded_database_has_valid_chains(): void
    {
        $this->seed();

        $chain = app(\App\Services\Blockchain\Blockchain::class);
        foreach (Election::all() as $election) {
            $this->assertTrue($chain->validate($election)->valid, "Chain invalid for {$election->title}");
        }
        $this->post('/login', ['login' => '2023-10001', 'password' => 'Voter@12345']);
        $this->assertAuthenticated();
    }
}
