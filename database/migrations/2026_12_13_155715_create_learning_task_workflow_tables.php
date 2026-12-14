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
        Schema::create('learning_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('due_at');
            $table->boolean('is_open')->default(true);
            $table->boolean('is_group')->default(false);
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
        });
        Schema::create('task_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leader_id')->constrained('students')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['id', 'learning_task_id']);
        });
        Schema::create('task_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_group_id');
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_task_id', 'student_id']);
            $table->foreign(['task_group_id', 'learning_task_id'])
                ->references(['id', 'learning_task_id'])->on('task_groups')->cascadeOnDelete();
        });
        Schema::create('task_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_group_id')->nullable();
            $table->text('answer')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamp('submitted_at');
            $table->unsignedInteger('revision')->default(1);
            $table->decimal('score', 5, 2)->nullable();
            $table->string('feedback', 500)->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['learning_task_id', 'student_id']);
            $table->unique('task_group_id');
            $table->foreign(['task_group_id', 'learning_task_id'])
                ->references(['id', 'learning_task_id'])->on('task_groups')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_submissions');
        Schema::dropIfExists('task_group_members');
        Schema::dropIfExists('task_groups');
        Schema::dropIfExists('learning_tasks');
    }
};
