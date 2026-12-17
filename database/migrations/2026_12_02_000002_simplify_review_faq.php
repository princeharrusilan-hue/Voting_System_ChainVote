<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = 'Review your choices, choose Continue to confirmation, then Confirm and cast.';
    private const NEW = 'Review your choices, then select Confirm and cast.';

    public function up(): void { $this->replace(self::OLD, self::NEW); }
    public function down(): void { $this->replace(self::NEW, self::OLD); }

    private function replace(string $from, string $to): void
    {
        $answer = 'Sign in with your student ID or school email and open your ballot. Follow the limit shown for each office. You can choose fewer in a multi-seat office or select Abstain where offered. ';
        DB::table('faqs')->whereNull('election_id')->whereNull('created_by')
            ->where('question', 'How do I vote?')->where('answer', $answer.$from.' Save your receipt code.')
            ->update(['answer' => $answer.$to.' Save your receipt code.']);
    }
};
