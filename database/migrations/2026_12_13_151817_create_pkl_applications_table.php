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
        Schema::create('pkl_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applicant_name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('class_name', 100)->nullable();
            $table->string('proposed_partner_name')->nullable();
            $table->string('proposed_partner_business_field')->nullable();
            $table->text('proposed_partner_address')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pkl_applications');
    }
};
