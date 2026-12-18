<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhitelistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WhitelistAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_the_whitelist(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.whitelist.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.whitelist.store'), ['student_id' => '2023-60001', 'full_name' => 'Ana Reyes'])->assertRedirect();
        $entry = WhitelistEntry::sole();

        $this->actingAs($admin)->put(route('admin.whitelist.update', $entry), ['student_id' => '2023-60001', 'full_name' => 'Ana Marie Reyes'])->assertRedirect();
        $this->assertSame('Ana Marie Reyes', $entry->fresh()->full_name);

        $this->actingAs($admin)->delete(route('admin.whitelist.destroy', $entry))->assertRedirect();
        $this->assertSame(0, WhitelistEntry::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'whitelist.added']);
    }

    public function test_claimed_entries_cannot_be_removed(): void
    {
        $admin = User::factory()->admin()->create();
        $voter = User::factory()->create();
        $entry = WhitelistEntry::create(['student_id' => $voter->student_id, 'full_name' => $voter->name, 'user_id' => $voter->id, 'claimed_at' => now()]);

        $this->actingAs($admin)->delete(route('admin.whitelist.destroy', $entry))->assertSessionHas('error');
        $this->assertSame(1, WhitelistEntry::count());
    }

    public function test_csv_import_skips_duplicates_and_bad_rows(): void
    {
        $admin = User::factory()->admin()->create();
        WhitelistEntry::create(['student_id' => '2023-70001', 'full_name' => 'Existing Person']);
        $csv = "student_id,full_name,email,course,year_level\n2023-70001,Existing Person,,,\n2023-70002,New Person,,BSIT,1\nbad id!,Bad Row,,,\n";

        $this->actingAs($admin)->post(route('admin.whitelist.import'), ['file' => UploadedFile::fake()->createWithContent('list.csv', $csv)])
            ->assertRedirect(route('admin.whitelist.index'))
            ->assertSessionHas('import_errors');

        $this->assertSame(2, WhitelistEntry::count());
        $this->assertDatabaseHas('voter_whitelist', ['student_id' => '2023-70002', 'course' => 'BSIT']);
    }

    public function test_only_admins_can_open_the_whitelist(): void
    {
        $this->actingAs(User::factory()->comelec()->create())->get(route('admin.whitelist.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.whitelist.index'))->assertForbidden();
    }
}
