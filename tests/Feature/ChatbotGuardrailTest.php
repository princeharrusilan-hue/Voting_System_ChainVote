<?php

namespace Tests\Feature;

use App\Models\ChatLog;
use App\Models\Faq;
use App\Services\Chatbot\Guardrails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class ChatbotGuardrailTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    private function useClaude(): void
    {
        config(['chatbot.driver' => 'claude', 'chatbot.anthropic.api_key' => 'test-key']);
        Http::fake([
            'api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Voting closes soon.']]]),
        ]);
    }

    public function test_claude_receives_public_election_data_but_no_voter_identities(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election, attributes: ['name' => 'Secret Voter Name', 'student_id' => '2023-11111']);
        $this->voteThroughUi($voter, $election, $this->formSelections($election));
        $this->useClaude();

        $this->postJson(route('chat.send'), ['message' => 'When does voting close?'])
            ->assertOk()
            ->assertJson(['reply' => 'Voting closes soon.', 'source' => 'claude']);

        Http::assertSent(function ($request) use ($election) {
            $system = $request['system'];

            return $request->hasHeader('x-api-key', 'test-key')
                && str_contains($system, $election->title)
                && str_contains($system, 'President Candidate A')
                && ! str_contains($system, 'Secret Voter Name')
                && ! str_contains($system, '2023-11111')
                && ! str_contains($system, 'RESULTS (');   // no results section before release
        });
    }

    public function test_privacy_questions_are_refused_without_calling_the_api(): void
    {
        $this->activeElection();
        $this->useClaude();

        $this->postJson(route('chat.send'), ['message' => 'Who did Juan vote for?'])
            ->assertOk()
            ->assertJson(['reply' => Guardrails::REFUSE_PRIVACY, 'source' => 'refused']);

        Http::assertNothingSent();
    }

    public function test_unreleased_counts_and_endorsements_are_refused(): void
    {
        $this->activeElection();

        $this->postJson(route('chat.send'), ['message' => 'How many votes does Candidate A have?'])
            ->assertJson(['reply' => Guardrails::REFUSE_COUNTS]);
        $this->postJson(route('chat.send'), ['message' => 'Who should I vote for president?'])
            ->assertJson(['reply' => Guardrails::REFUSE_ENDORSE]);
    }

    public function test_faq_fallback_answers_without_api_key(): void
    {
        Faq::create(['question' => 'How do I vote?', 'answer' => 'Sign in and choose.', 'keywords' => 'vote cast ballot steps', 'is_published' => true]);

        $this->postJson(route('chat.send'), ['message' => 'how to cast my ballot'])
            ->assertOk()
            ->assertJson(['reply' => 'Sign in and choose.', 'source' => 'faq']);
    }

    public function test_api_failure_falls_back_to_faq(): void
    {
        config(['chatbot.driver' => 'claude', 'chatbot.anthropic.api_key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response('oops', 500)]);
        Faq::create(['question' => 'What is my receipt?', 'answer' => 'A 64-character code.', 'keywords' => 'receipt code', 'is_published' => true]);

        $this->postJson(route('chat.send'), ['message' => 'what is my receipt code'])
            ->assertJson(['reply' => 'A 64-character code.', 'source' => 'faq']);
    }

    public function test_self_disclosed_votes_are_redacted_in_logs(): void
    {
        $this->postJson(route('chat.send'), ['message' => 'I voted for Andrea, did it count?'])->assertOk();

        $this->assertSame(Guardrails::REDACTED, ChatLog::sole()->message);
    }

    public function test_overlong_message_is_rejected(): void
    {
        $this->postJson(route('chat.send'), ['message' => str_repeat('a', config('chatbot.max_message_length') + 1)])->assertStatus(422);
    }

    public function test_chat_is_rate_limited(): void
    {
        foreach (range(1, config('chatbot.per_minute')) as $i) {
            $this->postJson(route('chat.send'), ['message' => 'hello'])->assertOk();
        }
        $this->postJson(route('chat.send'), ['message' => 'hello'])->assertStatus(429);
    }

    public function test_html_is_stripped_from_messages(): void
    {
        $this->postJson(route('chat.send'), ['message' => '<script>alert(1)</script>How do I vote?'])->assertOk();

        $this->assertStringNotContainsString('<script>', ChatLog::sole()->message);
    }
}
