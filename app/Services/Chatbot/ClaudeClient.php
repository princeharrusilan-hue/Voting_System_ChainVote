<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal client for the Anthropic Messages API.
 * The API key stays on the server (.env) and is never sent to the browser.
 */
class ClaudeClient
{
    public function isConfigured(): bool
    {
        return filled(config('chatbot.anthropic.api_key'));
    }

    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public function send(string $system, array $messages): string
    {
        $config = config('chatbot.anthropic');

        $response = Http::withHeaders([
            'x-api-key' => $config['api_key'],
            'anthropic-version' => $config['version'],
        ])
            ->acceptJson()
            ->asJson()
            ->timeout((int) $config['timeout_seconds'])
            ->post($config['endpoint'], [
                'model' => $config['model'],
                'max_tokens' => (int) $config['max_tokens'],
                'system' => $system,
                'messages' => $messages,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Claude API error '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode("\n");

        if (trim($text) === '') {
            throw new RuntimeException('Claude API returned no text.');
        }

        return $text;
    }
}
