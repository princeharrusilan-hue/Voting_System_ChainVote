<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * The chain. One chain per election, starting at a genesis block (index 0).
         * `data` is LONGTEXT on purpose: MySQL's JSON type reorders keys, which
         * would change hashes. See App\Services\Blockchain\CanonicalJson.
         */
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('block_index');          // "index" is reserved in MySQL
            $table->unsignedBigInteger('timestamp');          // unix milliseconds
            $table->char('previous_hash', 64);
            $table->char('hash', 64)->unique();
            $table->char('merkle_root', 64);
            $table->unsignedBigInteger('nonce');
            $table->unsignedTinyInteger('difficulty');
            $table->char('signature', 64);
            $table->longText('data');
            $table->unsignedInteger('ballot_count')->default(0);

            $table->unique(['election_id', 'block_index']);
        });

        /*
         * Anonymous ballots. While block_id is null the ballot is "pending";
         * once sealed, block_id points at the block that holds it.
         *
         * Privacy: no user columns, no timestamps, and a RANDOM uuid key
         * (auto-increment ids would reveal the order people voted in).
         * The tally never reads this table; it reads the chain.
         */
        Schema::create('ballots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->char('receipt_hash', 64)->unique();
            $table->text('payload');
            $table->foreignId('block_id')->nullable()->constrained()->nullOnDelete();

            $table->index(['election_id', 'block_id']);
        });

        Schema::create('chain_anchors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('block_index');
            $table->char('head_hash', 64);
            $table->string('method', 50)->default('export'); // export | close | manual
            $table->foreignId('exported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chain_anchors');
        Schema::dropIfExists('ballots');
        Schema::dropIfExists('blocks');
    }
};
