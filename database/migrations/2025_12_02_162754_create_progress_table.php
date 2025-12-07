<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('progress', function (Blueprint $table) {
            $table->id();

            // Progression
            $table->decimal('completion_percentage', 5, 2)->default(0); // 0.00 to 100.00
            $table->json('chapters_completed')->nullable(); // Array of chapter IDs
            $table->json('quizzes_completed')->nullable(); // Array of quiz IDs
            $table->json('documents_viewed')->nullable(); // Array of document IDs

            // Temps
            $table->unsignedInteger('total_time_spent_seconds')->default(0);
            $table->timestamp('last_activity_at')->nullable();

            // Statut
            $table->enum('status', ['not_started', 'in_progress', 'completed'])->default('not_started');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Statistiques
            $table->decimal('average_quiz_score', 5, 2)->nullable();
            $table->unsignedInteger('certificates_earned')->default(0);

            // Relations
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('formation_id')->constrained()->onDelete('cascade');

            // Indexes
            $table->unique(['user_id', 'formation_id']);
            $table->index(['status', 'last_activity_at']);
            $table->index('completion_percentage');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress');
    }
};
