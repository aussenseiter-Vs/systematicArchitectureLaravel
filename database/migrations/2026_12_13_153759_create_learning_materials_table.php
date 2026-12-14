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
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->enum('access_mode', ['free', 'sequential', 'manual', 'scheduled'])->default('free');
            $table->boolean('manually_open')->default(false);
            $table->timestamp('opens_at')->nullable();
            $table->boolean('is_global')->default(false);
            $table->timestamps();
            $table->index(['teaching_assignment_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
    }
};
