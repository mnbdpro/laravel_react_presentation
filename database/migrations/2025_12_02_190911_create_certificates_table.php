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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number')->unique();
            $table->timestamp('issued_at');
            $table->string('pdf_path'); // Path in Minio S3
            $table->string('verification_code')->unique();
            $table->text('metadata')->nullable(); // JSON with formation details, scores, etc.

            // Relations
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('formation_id')->constrained()->onDelete('cascade');

            // Indexes
            $table->index(['user_id', 'formation_id']);
            $table->index('certificate_number');
            $table->index('verification_code');

            $table->timestamps();
            $table->softDeletes(); // For legal retention
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
