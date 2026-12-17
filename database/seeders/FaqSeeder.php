<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['How do I vote?', "Sign in with your student ID or school email and open your ballot. Follow the limit shown for each office. You can choose fewer in a multi-seat office or select Abstain where offered. Review your choices, then select Confirm and cast. Save your receipt code.", 'vote how cast ballot steps'],
            ['Can I change my vote after submitting?', 'You can edit any office on the review screen. Your choices become final when you select Confirm and cast.', 'change edit undo vote again'],
            ['What is my vote receipt?', 'Your receipt is a 64-character code created from your ballot. Enter it on the Verify page to confirm your ballot was recorded and sealed in the blockchain. It does not reveal your choices, and nobody can work out your choices from it.', 'receipt code hash verify proof'],
            ['How does the blockchain protect my vote?', 'Ballots are grouped into blocks. Each block stores a fingerprint (hash) of its ballots and of the block before it, and is sealed with a secret key. If anyone edits a recorded ballot, the fingerprints stop matching and the Validate Chain check shows exactly which block was changed.', 'blockchain secure tamper protect hash safe'],
            ['Can anyone see who I voted for?', 'No. Your ballot is stored without your name, student ID or the time you voted. The system only records that you have voted, separately from the ballot itself.', 'privacy secret anonymous see who'],
            ['I cannot log in. What should I do?', 'Check that you are using your student ID or school email. After 5 failed attempts the form locks for one minute. If it still fails, visit the COMELEC office with your school ID.', 'login password locked forgot account'],
            ['I am not allowed to vote. Why?', 'Your account must be verified for the election by COMELEC. If you think you are eligible, bring your school ID to the COMELEC office.', 'not allowed eligible verified cannot vote'],
            ['Where can I see the results?', 'Results are published on the Results page after the election closes.', 'results winner tally count'],
        ];

        foreach ($faqs as $i => [$question, $answer, $keywords]) {
            Faq::create([
                'question' => $question,
                'answer' => $answer,
                'keywords' => $keywords,
                'is_published' => true,
                'sort_order' => $i,
            ]);
        }
    }
}
