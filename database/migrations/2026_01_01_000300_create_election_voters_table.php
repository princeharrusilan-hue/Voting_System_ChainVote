<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voter eligibility and "has voted" tracking, kept SEPARATE from ballots.
 *
 * Privacy (defense note): this table deliberately has no timestamps and no
 * voted_at column. If it recorded the exact moment a voter voted, an admin
 * could match that moment with ballot order and guess who cast which ballot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_verified')->default(false);
            $table->boolean('has_voted')->default(false);

            // One row per voter per election: the database-level guarantee
            // behind "one ballot per voter" (see BallotService).
            $table->unique(['election_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_voters');
    }
};
