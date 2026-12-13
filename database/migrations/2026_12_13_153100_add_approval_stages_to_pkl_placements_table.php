<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pkl_placements', function (Blueprint $table): void {
            foreach (['wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan'] as $stage) {
                $table->string("approval_{$stage}_status", 20)->default('pending');
                $table->text("approval_{$stage}_notes")->nullable();
                $table->timestamp("approval_{$stage}_at")->nullable();
                $table->foreignId("approval_{$stage}_by")
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pkl_placements', function (Blueprint $table): void {
            foreach (['wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan'] as $stage) {
                $table->dropConstrainedForeignId("approval_{$stage}_by");
                $table->dropColumn([
                    "approval_{$stage}_status",
                    "approval_{$stage}_notes",
                    "approval_{$stage}_at",
                ]);
            }
        });
    }
};
