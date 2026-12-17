<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Accounts\RecoveryCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RecoveryCodeTest extends TestCase
{
    use RefreshDatabase;

    private function reset(array $data)
    {
        return $this->post(route('password.recovery'), $data + ['password' => 'NewPass123', 'password_confirmation' => 'NewPass123']);
    }

    public function test_codes_are_stored_hashed(): void
    {
        $user = User::factory()->create();
        $codes = app(RecoveryCodeService::class)->generate($user);

        $this->assertCount(8, $codes);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $codes[0]);
        $this->assertDatabaseMissing('recovery_codes', ['code_hash' => $codes[0]]);
    }

    public function test_code_resets_password_once(): void
    {
        $user = User::factory()->create(['student_id' => '2023-50001']);
        $code = app(RecoveryCodeService::class)->generate($user)[0];

        $this->reset(['login' => '2023-50001', 'recovery_code' => strtolower(str_replace('-', '', $code))])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
        $this->assertSame(7, app(RecoveryCodeService::class)->remaining($user));

        $this->reset(['login' => '2023-50001', 'recovery_code' => $code])->assertSessionHasErrors('recovery_code', null, 'recovery');
    }

    public function test_wrong_code_or_other_users_code_fails(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.test']);
        $bob = User::factory()->create();
        $bobCode = app(RecoveryCodeService::class)->generate($bob)[0];
        app(RecoveryCodeService::class)->generate($alice);

        $this->reset(['login' => 'alice@example.test', 'recovery_code' => $bobCode])->assertSessionHasErrors('recovery_code', null, 'recovery');
        $this->reset(['login' => 'alice@example.test', 'recovery_code' => 'AAAAA-BBBBB'])->assertSessionHasErrors('recovery_code', null, 'recovery');
        $this->assertTrue(Hash::check('password', $alice->fresh()->password));
    }

    public function test_recovery_is_rate_limited(): void
    {
        $user = User::factory()->create(['student_id' => '2023-50002']);
        $code = app(RecoveryCodeService::class)->generate($user)[0];

        foreach (range(1, 5) as $i) {
            $this->reset(['login' => '2023-50002', 'recovery_code' => 'WRONG-CODE'.$i]);
        }

        $this->reset(['login' => '2023-50002', 'recovery_code' => $code])->assertSessionHasErrors('recovery_code', null, 'recovery');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_user_can_regenerate_codes_with_password(): void
    {
        $user = User::factory()->create();
        $old = app(RecoveryCodeService::class)->generate($user)[0];

        $this->actingAs($user)->post(route('account.recovery-codes'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password', null, 'codes');
        $this->actingAs($user)->post(route('account.recovery-codes'), ['current_password' => 'password'])->assertSessionHas('recovery_codes');

        $this->assertFalse(app(RecoveryCodeService::class)->consume($user, $old));
        $this->actingAs($user)->get(route('account.security'))->assertOk();
    }

    public function test_forgot_password_page_offers_both_methods(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Email link')->assertSee('Recovery code');
    }
}
