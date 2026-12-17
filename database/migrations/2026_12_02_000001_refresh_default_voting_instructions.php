<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Match the shipped question and answer so COMELEC's edited guidance is preserved.
    private const ANSWERS = [
        'How do I vote?' => [
            "1. Sign in with your student ID or email.\n2. Open the active election and choose one candidate (or Abstain) for every position.\n3. Review your choices, then press Cast vote.\n4. Save the receipt code shown on the next page.",
            'Sign in with your student ID or school email and open your ballot. Follow the limit shown for each office. You can choose fewer in a multi-seat office or select Abstain where offered. Review your choices, choose Continue to confirmation, then Confirm and cast. Save your receipt code.',
        ],
        'Can I change my vote after submitting?' => [
            'No. Once you press Cast vote your ballot is final. Use the review page to check your choices before submitting.',
            'You can edit any office on the review screen. Your choices become final when you select Confirm and cast.',
        ],
    ];

    public function up(): void
    {
        $this->replaceAnswers(0, 1);
    }

    public function down(): void
    {
        $this->replaceAnswers(1, 0);
    }

    private function replaceAnswers(int $from, int $to): void
    {
        foreach (self::ANSWERS as $question => $answers) {
            DB::table('faqs')->whereNull('election_id')->whereNull('created_by')
                ->where('question', $question)->where('answer', $answers[$from])
                ->update(['answer' => $answers[$to]]);
        }
    }
};
