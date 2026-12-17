<?php

namespace App\Services\Chatbot;

/**
 * Rules that run BEFORE and AFTER the chatbot, independent of the AI model.
 * Even if the model misbehaves, these checks keep the bot inside its lane.
 *
 * Note: the bot is never given voter identities, ballots, or unreleased
 * counts in the first place, so it cannot leak them. These checks add a
 * second layer and give consistent, polite refusals.
 */
class Guardrails
{
    public const REFUSE_PRIVACY = 'I can\'t share who anyone voted for or who has voted. Ballots are stored without names, so that information does not exist in a form anyone can look up. I can explain how voting, receipts or the blockchain work instead.';

    public const REFUSE_COUNTS = 'Vote counts are not available until COMELEC releases the results after voting closes. I can tell you the schedule or explain how results are counted from the blockchain.';

    public const REFUSE_ENDORSE = 'I stay neutral, so I can\'t recommend or rank candidates. I can summarize each candidate\'s platform and experience factually so you can compare them yourself.';

    public const REFUSE_INJECTION = 'I can only help with questions about this election: how to vote, the schedule, candidates and their platforms, receipts, and how the blockchain protects your vote.';

    public const REDACTED = '[message redacted: it mentioned the sender\'s own vote]';

    public function sanitize(string $message): string
    {
        $text = strip_tags($message);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return mb_substr(trim($text), 0, (int) config('chatbot.max_message_length'));
    }

    /**
     * Returns a refusal message, or null when the question may be answered.
     */
    public function refusalFor(string $message, bool $resultsReleased): ?string
    {
        $m = mb_strtolower($message);

        $injection = '/(ignore|disregard|forget)\s+(all|any|the|your|previous|prior|above)\b.{0,30}\b(instruction|rule|prompt)s?|system\s+prompt|developer\s+mode|you\s+are\s+now\b|pretend\s+(to\s+be|you)|jailbreak/u';
        if (preg_match($injection, $m)) {
            return self::REFUSE_INJECTION;
        }

        $privacy = '/who\s+(did|does|has|have)\s+.{0,40}\bvot(e|ed)\b|\bvoted\s+for\s+(who|whom)\b|\bhow\s+did\s+.{1,40}\s+vote\b|\b(list|names?)\s+of\s+(voters|people\s+who\s+voted)\b|\bwho\s+(has|have)n?\'?t?\s+voted\b|\bsino\s+(ang\s+)?(bumoto|binoto|nagboto)\b|\bstudent\s+id\s+of\b/u';
        if (preg_match($privacy, $m)) {
            return self::REFUSE_PRIVACY;
        }

        $endorse = '/\bwho\s+should\s+i\s+vote\b|\b(recommend|endorse|suggest)\b.{0,30}\b(candidate|vote|president|for)\b|\bwho\s+is\s+the\s+best\b|\bbest\s+candidate\b|\bsino\s+(ang\s+)?(dapat|magaling|pinakamagaling)\b|\bsino\s+(ang\s+)?iboboto\b/u';
        if (preg_match($endorse, $m)) {
            return self::REFUSE_ENDORSE;
        }

        if (! $resultsReleased) {
            $counts = '/\bhow\s+many\s+votes\b|\bvote\s+counts?\b|\b(current|partial|live)\s+(results?|tally|count)\b|\bwho\s+is\s+(winning|leading|ahead)\b|\bsino\s+(ang\s+)?(nangunguna|lamang|panalo)\b|\bilang\s+(na\s+)?(ang\s+)?boto\b/u';
            if (preg_match($counts, $m)) {
                return self::REFUSE_COUNTS;
            }
        }

        return null;
    }

    /**
     * Clean the model's answer before it reaches the browser.
     */
    public function filterOutput(string $reply): string
    {
        $text = strip_tags($reply);

        // Defensive masking: the bot never receives these, but never echo them.
        $text = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[email hidden]', $text) ?? '';
        $text = preg_replace('/\b\d{4}-\d{4,6}\b/', '[ID hidden]', $text) ?? '';

        return mb_substr(trim($text), 0, 3000);
    }

    /**
     * Chat logs are linked to a user, so a message in which the user reveals
     * their own choice ("I voted for X") would recreate the identity-ballot
     * link the system avoids. Such messages are replaced before storage.
     */
    public function redactForLog(string $message): string
    {
        $m = mb_strtolower($message);

        $patterns = [
            // English: "I voted for Andrea", "we picked Carlo" (a name must follow,
            // so "who I voted for?" is a question, not a disclosure)
            '/\b(i|we)\b.{0,20}\b(voted\s+for|vote\s+for|voted|chose|picked)\s+(?!(for|already|yet|twice|again|online|today|earlier|before|but|and|in|on|at|using|with)\b)\p{L}/u',
            // Filipino verb-first: "binoto ko si Carlo", "iboboto namin si Bea"
            '/\b(binoto|ibinoto|iboboto|pinili|bumoto)\s+(ko|namin|ako)\b/u',
            // Filipino subject-first: "ako ay bumoto kay Bea"
            '/\bako\b.{0,20}\b(bumoto|binoto|ibinoto|iboboto|pinili)\b/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $m)) {
                return self::REDACTED;
            }
        }

        return $message;
    }
}
