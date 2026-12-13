<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('kode', 30);
            $table->string('nama');
            $table->timestamps();
            $table->unique(['module_id', 'kode']);
        });

        Schema::create('user_role', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });

        DB::table('modules')->insert([
            ['kode' => 'pkl', 'nama' => 'Praktik Kerja Lapangan', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'spmb', 'nama' => 'Penerimaan Peserta Didik Baru', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'lms', 'nama' => 'Learning Management System', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $rolesByModule = [
            'pkl' => [
                'admin' => 'Admin PKL',
                'wali_kelas' => 'Wali Kelas',
                'guru_bk' => 'Guru BK',
                'kesiswaan' => 'Kesiswaan',
                'kepala_jurusan' => 'Kepala Jurusan',
            ],
            'spmb' => ['admin' => 'Admin SPMB'],
            'lms' => ['admin' => 'Admin LMS', 'guru' => 'Guru', 'siswa' => 'Siswa'],
        ];

        foreach ($rolesByModule as $moduleCode => $roles) {
            $moduleId = DB::table('modules')->where('kode', $moduleCode)->value('id');

            foreach ($roles as $roleCode => $roleName) {
                DB::table('roles')->insert([
                    'module_id' => $moduleId,
                    'kode' => $roleCode,
                    'nama' => $roleName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('modules');
    }
};
