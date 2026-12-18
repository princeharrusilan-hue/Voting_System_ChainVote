<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class ElectionDayScreensTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_entry_opens_sign_in_with_the_public_bulletin_and_role_dashboard_links(): void
    {
        $election = $this->activeElection();
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()
            ->assertSee($election->title)->assertSee('Voting closes')->assertSee('PHT')
            ->assertSee(route('home'))->assertSee(route('verify.show'));
        $this->get('/elections')->assertOk()->assertSee('Sign in to vote');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_sign_in_shows_the_requested_election_when_two_are_open(): void
    {
        $this->activeElection(['title' => 'Earlier deadline']);
        $later = $this->activeElection(['title' => 'Later deadline', 'end_at' => now()->addDays(2)]);

        $this->get(route('ballot.create', $later))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertViewHas('featured', fn ($election) => $later->is($election));
    }

    public function test_home_and_staff_prioritize_open_elections_then_closing_time(): void
    {
        $future = $this->activeElection(['title' => 'Future election', 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        $later = $this->activeElection(['title' => 'Later closing', 'end_at' => now()->addDays(2)]);
        $first = $this->activeElection(['title' => 'First closing']);
        $this->get(route('home'))->assertOk()->assertViewHas('featured', fn ($e) => $first->is($e))
            ->assertSeeInOrder(['Voting open', $first->title, 'Voting closes', 'Sign in to vote'])
            ->assertDontSee('Guardrail refusals');
        $this->actingAs(User::factory()->comelec()->create())->get(route('comelec.dashboard'))->assertOk()
            ->assertSeeInOrder([$first->title, 'Edit candidate profiles', 'Schedule', $later->title, $future->title, 'Chatbot activity']);
    }

    public function test_staff_using_homepage_sign_in_can_reach_their_dashboard(): void
    {
        $election = $this->activeElection();
        $staff = User::factory()->comelec()->create(['password' => 'Password123']);
        $this->get(route('ballot.create', $election))->assertRedirect(route('login'));
        $this->post(route('login'), ['login' => $staff->email, 'password' => 'Password123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('comelec.dashboard'));
    }

    public function test_home_distinguishes_an_upcoming_election_and_an_empty_schedule(): void
    {
        Election::factory()->create(['status' => 'draft', 'title' => 'Private draft']);
        $this->get(route('home'))->assertSee('No election is open')->assertDontSee('Private draft');
        $this->activeElection(['start_at' => now()->addDay(), 'end_at' => now()->addDays(2)]);
        $this->get(route('home'))->assertSee('Upcoming')->assertSee('Voting opens')->assertDontSee('Sign in to vote');
    }
}
