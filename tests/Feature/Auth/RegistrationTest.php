<?php

namespace Tests\Feature\Auth;

use App\Models\ElectionVoter;
use App\Models\User;
use App\Models\WhitelistEntry;
use App\Services\Accounts\WhitelistRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    private function listed(array $overrides = []): WhitelistEntry
    {
        return WhitelistEntry::create($overrides + ['student_id' => '2023-40001', 'full_name' => 'María Clara de los Santos']);
    }

    private function signUp(array $overrides = [])
    {
        return $this->post('/register', $overrides + [
            'student_id' => '2023-40001',
            'full_name' => 'maria clara DE LOS santos',   // case, accents and spacing are ignored
            'email' => 'maria@example.test',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);
    }

    public function test_registration_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('COMELEC voter list');
    }

    public function test_whitelisted_person_can_register_and_gets_recovery_codes(): void
    {
        $election = $this->activeElection();
        $entry = $this->listed();

        $this->signUp()->assertRedirect(route('account.security'))->assertSessionHas('recovery_codes');

        $user = User::where('student_id', '2023-40001')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isVoter());
        $this->assertSame('María Clara de los Santos', $user->name);
        $this->assertSame($user->id, $entry->fresh()->user_id);
        $this->assertSame(8, $user->recoveryCodes()->count());
        $this->assertTrue(ElectionVoter::where('election_id', $election->id)->where('user_id', $user->id)->value('is_verified'));
    }

    public function test_person_not_on_the_whitelist_is_rejected(): void
    {
        $this->signUp()->assertSessionHasErrors(['student_id' => WhitelistRegistration::FAILED]);
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_wrong_name_is_rejected(): void
    {
        $this->listed();

        $this->signUp(['full_name' => 'Someone Else'])->assertSessionHasErrors('student_id');
        $this->assertSame(0, User::count());
    }

    public function test_entry_can_only_be_used_once(): void
    {
        $this->listed();
        $this->signUp();
        $this->post('/logout');

        $this->signUp(['email' => 'other@example.test'])->assertSessionHasErrors('student_id');
        $this->assertSame(1, User::count());
    }

    public function test_required_email_on_entry_is_enforced(): void
    {
        $this->listed(['email' => 'official@school.test']);

        $this->signUp()->assertSessionHasErrors('student_id');
        $this->signUp(['email' => 'OFFICIAL@school.test'])->assertRedirect(route('account.security'));
    }

    public function test_registration_can_be_turned_off(): void
    {
        config(['voting.self_registration' => false]);
        $this->listed();

        $this->get('/register')->assertNotFound();
        $this->signUp()->assertForbidden();
    }
}
