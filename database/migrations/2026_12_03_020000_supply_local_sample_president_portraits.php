<?php

use Database\Seeders\SamplePresidentPortraits;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        // Older local demo installations already have this seeded election.
        $sampleIds = DB::table('elections')
            ->join('users', 'elections.created_by', '=', 'users.id')
            ->where('users.email', 'admin@chainvote.test')
            ->where('elections.title', 'Student Council General Election 2026')
            ->where('elections.description', 'Annual election of the Student Council executive officers for A.Y. 2026-2027.')
            ->where('elections.status', '!=', 'closed')
            ->pluck('elections.id');

        foreach ($sampleIds as $id) {
            SamplePresidentPortraits::addToElection($id);
        }
    }

    public function down(): void
    {
        // These are editable candidate photos. Keep them on rollback.
    }
};
