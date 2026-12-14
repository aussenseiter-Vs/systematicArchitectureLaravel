<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pkl_partners', function (Blueprint $table): void {
            $table->string('contact_name')->nullable();
            $table->string('phone', 20)->nullable();
            $table->unsignedInteger('maximum_capacity')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pkl_partners', function (Blueprint $table): void {
            $table->dropColumn(['contact_name', 'phone', 'maximum_capacity']);
        });
    }
};
