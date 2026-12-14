<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_grade_weights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('task_weight')->default(40);
            $table->unsignedTinyInteger('midterm_weight')->default(20);
            $table->unsignedTinyInteger('final_weight')->default(20);
            $table->unsignedTinyInteger('conduct_weight')->default(20);
            $table->timestamps();
        });

        Schema::create('lms_student_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('midterm_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('conduct_rating', 30)->nullable();
            $table->string('conduct_notes', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['teaching_assignment_id', 'student_id']);
        });

        Schema::create('lesson_plan_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_filename');
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['teaching_assignment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_modules');
        Schema::dropIfExists('lms_student_grades');
        Schema::dropIfExists('lms_grade_weights');
    }
};
