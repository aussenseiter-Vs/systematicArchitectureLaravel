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
        Schema::create('grade_promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('executed_by')->constrained('users');
            $table->string('source_class')->nullable();
            $table->string('academic_year', 9);
            $table->unsignedInteger('affected_students')->default(0);
            $table->unsignedInteger('graduated_students')->default(0);
            $table->unsignedInteger('skipped_students')->default(0);
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_promotions');
    }
};
