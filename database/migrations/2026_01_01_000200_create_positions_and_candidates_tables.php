<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('allow_abstain')->default(true);
            $table->timestamps();

            $table->unique(['election_id', 'title']);
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('ballot_number')->default(1);
            $table->string('name', 150);
            $table->string('course', 100)->nullable();
            $table->string('year_level', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->unique(['position_id', 'ballot_number']);
        });

        Schema::create('candidate_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('organization', 150)->nullable();
            $table->string('year', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('candidate_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('candidate_view_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('background_theme', 30)->nullable(); // null = inherit the election theme
            $table->string('custom_background_path')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('candidate_stance_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('image_path')->nullable();
            $table->text('favor_text')->nullable();
            $table->text('against_text')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_stance_media');
        Schema::dropIfExists('candidate_view_settings');
        Schema::dropIfExists('candidate_platforms');
        Schema::dropIfExists('candidate_experiences');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('positions');
    }
};
