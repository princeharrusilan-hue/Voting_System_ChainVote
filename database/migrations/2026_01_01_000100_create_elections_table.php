<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('status', 20)->default('draft')->index(); // draft | active | closed
            $table->boolean('live_results')->default(false);
            $table->string('background_theme', 30)->default('minimal-light');
            $table->string('custom_background_path')->nullable();
            $table->boolean('is_demo')->default(false); // sandbox for the tamper demo
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elections');
    }
};
