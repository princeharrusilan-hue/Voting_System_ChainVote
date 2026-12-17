<?php

namespace App\Services\Chatbot;

use App\Models\Election;
use App\Models\Faq;
use Illuminate\Support\Collection;

/**
 * Option B: rule-based answers (also the fallback for Option A).
 *
 * 1. Score every published FAQ by how many meaningful words it shares
 *    with the question (question text + COMELEC keywords).
 * 2. If nothing scores high enough, try built-in intents that are answered
 *    from live election data (schedule, candidates and platforms).
 */
class FaqMatcher
{
    private const STOPWORDS = ['the', 'a', 'an', 'is', 'are', 'do', 'does', 'i', 'my', 'me', 'to', 'of', 'in', 'on', 'for',
        'and', 'or', 'can', 'what', 'how', 'when', 'where', 'who', 'it', 'this', 'that', 'be', 'with', 'you', 'your',
        'ang', 'ng', 'sa', 'na', 'ba', 'po', 'ko', 'mo', 'ako', 'ano', 'paano', 'kailan', 'saan', 'yung', 'ung'];

    /**
     * @return array{answer: string, matched: bool}
     */
    public function answer(string $message, Collection $elections): array
    {
        $tokens = $this->tokens($message);

        $best = null;
        $bestScore = 0;
        $active = $elections->first(fn (Election $e) => $e->isActive());

        foreach (Faq::published()->for($active)->get() as $faq) {
            $score = count(array_intersect($tokens, $this->tokens($faq->question.' '.$faq->keywords)));
            if (strcasecmp(trim($message), trim($faq->question)) === 0) {
                return ['answer' => $faq->answer, 'matched' => true];
            }
            if ($score > $bestScore) {
                $best = $faq;
                $bestScore = $score;
            }
        }

        if ($best && $bestScore >= (int) config('chatbot.faq_min_score')) {
            return ['answer' => $best->answer, 'matched' => true];
        }

        $m = mb_strtolower($message);

        if (preg_match('/\b(when|schedule|deadline|close|closes|closing|open|opens|until|kailan|hanggang|oras)\b/u', $m)) {
            return ['answer' => $this->scheduleAnswer($elections), 'matched' => true];
        }

        if (preg_match('/\b(platforms?|candidates?|senators?|running|kandidato|tumatakbo|plataporma)\b/u', $m)) {
            return ['answer' => $this->candidatesAnswer($elections), 'matched' => true];
        }

        return [
            'answer' => 'I\'m not sure about that one. I can help with: how to vote, the voting schedule, candidates and their platforms, how your receipt works, and how the blockchain protects your vote. For anything else, please visit the COMELEC office.',
            'matched' => false,
        ];
    }

    private function scheduleAnswer(Collection $elections): string
    {
        $active = $elections->filter(fn (Election $e) => $e->isActive());
        if ($active->isEmpty()) {
            return 'There is no election open for voting right now. COMELEC will announce the next schedule.';
        }

        return $active->map(fn (Election $e) => sprintf(
            '%s: voting runs from %s to %s.',
            $e->title,
            $e->start_at->format('M j, Y g:i A'),
            $e->end_at->format('M j, Y g:i A'),
        ))->implode(' ');
    }

    private function candidatesAnswer(Collection $elections): string
    {
        $election = $elections->first(fn (Election $e) => $e->isActive()) ?? $elections->first();
        if (! $election) {
            return 'There are no published candidates right now.';
        }

        $lines = [$election->title.' candidates (in ballot order):'];
        foreach ($election->positions as $position) {
            $names = $position->candidates->map(function ($c) {
                $platforms = $c->platforms->pluck('title')->implode(', ');

                return $c->name.($platforms ? " (platforms: {$platforms})" : '');
            })->implode('; ');
            $lines[] = "{$position->title}: {$names}.";
        }
        $lines[] = 'Tap "View Platform" on any candidate card in the ballot for full details.';

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $m);

        return array_values(array_unique(array_filter(
            $m[0],
            fn (string $w) => mb_strlen($w) > 2 && ! in_array($w, self::STOPWORDS, true),
        )));
    }
}
