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
        Schema::create('bell_schedules', function (Blueprint $table): void {
            $table->id();
            $table->time('school_starts_at')->default('06:30:00');
            $table->unsignedSmallInteger('minutes_per_period')->default(45);
            $table->unsignedSmallInteger('break_minutes')->default(20);
            $table->unsignedTinyInteger('periods_per_day')->default(11);
            $table->timestamps();
        });

        DB::table('bell_schedules')->insert([
            'id' => 1,
            'school_starts_at' => '06:30:00',
            'minutes_per_period' => 45,
            'break_minutes' => 20,
            'periods_per_day' => 11,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bell_schedules');
    }
};
