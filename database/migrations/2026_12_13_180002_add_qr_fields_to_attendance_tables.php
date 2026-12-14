<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->uuid('token')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->string('source', 20)->default('manual');
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn(['source', 'note']);
        });

        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });
    }
};
