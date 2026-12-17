<?php

namespace App\Services\Chatbot;

use App\Enums\ChatSource;
use App\Models\ChatLog;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The election chatbot.
 *
 * Flow:
 *   1. Sanitize the message (strip HTML, control characters, length cap).
 *   2. Guardrail check (privacy, unreleased counts, endorsements, injection).
 *   3. Option A: Claude API with a system prompt built from public data.
 *      Option B (fallback): FAQ / intent matching.
 *   4. Filter the output, keep a short history in the session, log the
 *      exchange (redacting any self-disclosed vote).
 */
class ChatbotService
{
    public function __construct(
        private readonly Guardrails $guardrails,
        private readonly ElectionContextBuilder $context,
        private readonly ClaudeClient $claude,
        private readonly FaqMatcher $faq,
    ) {}

    /**
     * @return array{reply: string, source: ChatSource}
     */
    public function reply(string $message, ?User $user, Session $session): array
    {
        $clean = $this->guardrails->sanitize($message);

        if ($clean === '') {
            return ['reply' => 'Please type a question about the election.', 'source' => ChatSource::Refused];
        }

        $elections = $this->context->elections();
        $refusal = $this->guardrails->refusalFor($clean, $this->context->anyResultsReleased($elections));

        if ($refusal !== null) {
            [$reply, $source] = [$refusal, ChatSource::Refused];
        } elseif (config('chatbot.driver') === 'claude' && $this->claude->isConfigured()) {
            try {
                $reply = $this->claude->send($this->context->systemPrompt($elections), $this->messages($session, $clean));
                $source = ChatSource::Claude;
            } catch (Throwable $e) {
                Log::warning('Chatbot falling back to FAQ: '.$e->getMessage());
                $result = $this->faq->answer($clean, $elections);
                [$reply, $source] = [$result['answer'], $result['matched'] ? ChatSource::Faq : ChatSource::Fallback];
            }
        } else {
            $result = $this->faq->answer($clean, $elections);
            [$reply, $source] = [$result['answer'], $result['matched'] ? ChatSource::Faq : ChatSource::Fallback];
        }

        $reply = $this->guardrails->filterOutput($reply);

        $this->remember($session, $clean, $reply);

        ChatLog::create([
            'user_id' => $user?->id,
            'session_hash' => hash('sha256', $session->getId()),
            'message' => $this->guardrails->redactForLog($clean),
            'response' => $reply,
            'source' => $source,
        ]);

        return ['reply' => $reply, 'source' => $source];
    }

    /**
     * Recent turns (from this browser session only) plus the new message.
     */
    private function messages(Session $session, string $message): array
    {
        $history = $session->get('chat.history', []);
        $messages = [];
        foreach ($history as [$q, $a]) {
            $messages[] = ['role' => 'user', 'content' => $q];
            $messages[] = ['role' => 'assistant', 'content' => $a];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $messages;
    }

    private function remember(Session $session, string $message, string $reply): void
    {
        $history = $session->get('chat.history', []);
        $history[] = [$message, $reply];
        $session->put('chat.history', array_slice($history, -(int) config('chatbot.history_turns')));
    }
}
