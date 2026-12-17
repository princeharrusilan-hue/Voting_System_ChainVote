<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Multi-winner positions (e.g. Senator). `seats` is both the number of
         * winners and the most candidates one voter may choose for the position.
         */
        Schema::table('positions', function (Blueprint $table) {
            $table->unsignedSmallInteger('seats')->default(1)->after('title');
        });

        /*
         * Voter whitelist: only people listed here (student ID + full name)
         * can create their own account. Filled by the admin, usually from the
         * registrar's enrollment list.
         */
        Schema::create('voter_whitelist', function (Blueprint $table) {
            $table->id();
            $table->string('student_id', 32)->unique();
            $table->string('full_name', 150);
            $table->string('email')->nullable();       // optional: if set, sign-up must use it
            $table->string('course', 100)->nullable();
            $table->string('year_level', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // claimed by
            $table->timestamp('claimed_at')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        /*
         * One-time account recovery codes. Only an HMAC of each code is stored,
         * so a database leak does not reveal usable codes.
         */
        Schema::create('recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('code_hash', 64);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_codes');
        Schema::dropIfExists('voter_whitelist');
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('seats');
        });
    }
};
