<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pkl_placements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pkl_workplace_id')->constrained()->restrictOnDelete();
            $table->foreignId('pkl_supervisor_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('academic_year', 20);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['pkl_workplace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl_placements');
    }
};
