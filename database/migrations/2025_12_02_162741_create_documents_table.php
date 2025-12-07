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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path'); // Path in Minio S3
            $table->string('file_type'); // pdf, video, etc.
            $table->unsignedBigInteger('file_size'); // in bytes
            $table->string('mime_type');
            $table->string('original_filename');
            $table->unsignedInteger('order')->default(0);
            $table->timestamp('uploaded_at')->nullable();

            // Relations
            $table->foreignId('formation_id')->constrained()->onDelete('cascade');
            $table->foreignId('chapter_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');

            // Indexes
            $table->index(['formation_id', 'order']);
            $table->index(['chapter_id']);
            $table->index('file_type');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
