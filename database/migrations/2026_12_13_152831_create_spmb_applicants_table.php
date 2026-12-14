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
        Schema::create('spmb_applicants', function (Blueprint $table) {
            $table->id();
            $table->string('application_number', 17)->unique();
            $table->string('applicant_name');
            $table->char('gender', 1);
            $table->string('religion', 30);
            $table->text('address');
            $table->string('parent_name');
            $table->string('previous_school');
            $table->string('phone', 20);
            $table->string('intended_program', 150);
            $table->string('status', 30)->default('pending')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spmb_applicants');
    }
};
