<?php

use App\Models\BellSchedule;
use App\Models\ScheduleEntry;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function scheduleAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

function scheduleAssignment(array $attributes = []): TeachingAssignment
{
    return TeachingAssignment::factory()->create([
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
        ...$attributes,
    ]);
}

it('lists schedules for the selected academic period', function () {
    $assignment = scheduleAssignment();
    $schedule = ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
    ]);

    $this->actingAs(scheduleAdmin())
        ->get('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/schedules/index')
            ->where('schedules.data.0.id', $schedule->id)
            ->where('weekdays.1', 'Senin'));
});

it('creates a schedule using the configured period grid', function () {
    $assignment = scheduleAssignment();

    $response = $this->actingAs(scheduleAdmin())->post('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil', [
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
        'period_start' => 1,
        'period_count' => 2,
        'room' => 'Lab RPL 1',
    ]);

    $response->assertRedirect('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil');
    $this->assertDatabaseHas('schedule_entries', [
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
        'starts_at' => '06:30',
        'ends_at' => '08:00',
        'room' => 'Lab RPL 1',
    ]);
});

it('updates a schedule and recalculates its period block', function () {
    $assignment = scheduleAssignment();
    $schedule = ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
        'period_start' => 1,
        'period_count' => 1,
    ]);

    $this->actingAs(scheduleAdmin())
        ->put("/admin/schedules/{$schedule->id}?academic_year=2026%2F2027&semester=Ganjil", [
            'teaching_assignment_id' => $assignment->id,
            'weekday' => 3,
            'period_start' => 2,
            'period_count' => 2,
            'room' => 'Ruang A',
        ])
        ->assertRedirect('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil');

    $this->assertDatabaseHas('schedule_entries', [
        'id' => $schedule->id,
        'weekday' => 3,
        'period_start' => 2,
        'period_count' => 2,
        'starts_at' => '07:15',
        'ends_at' => '08:45',
        'room' => 'Ruang A',
    ]);
});

it('deletes a schedule only within the selected academic period', function () {
    $assignment = scheduleAssignment();
    $schedule = ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
    ]);

    $this->actingAs(scheduleAdmin())
        ->delete("/admin/schedules/{$schedule->id}?academic_year=2026%2F2027&semester=Ganjil")
        ->assertRedirect('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil');

    $this->assertDatabaseMissing('schedule_entries', ['id' => $schedule->id]);
});

it('rejects overlapping times for the same teacher', function () {
    $teacher = User::factory()->create();
    $first = scheduleAssignment(['teacher_id' => $teacher->id, 'subject_name' => 'Matematika']);
    $second = scheduleAssignment(['teacher_id' => $teacher->id, 'subject_name' => 'Fisika']);
    ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $first->id,
        'weekday' => 2,
        'period_start' => 1,
        'period_count' => 2,
        'starts_at' => '06:30:00',
        'ends_at' => '08:00:00',
    ]);

    $response = $this->actingAs(scheduleAdmin())
        ->from('/admin/schedules/create?academic_year=2026%2F2027&semester=Ganjil')
        ->post('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil', [
            'teaching_assignment_id' => $second->id,
            'weekday' => 2,
            'period_start' => 2,
            'period_count' => 1,
        ]);

    $response->assertRedirect('/admin/schedules/create?academic_year=2026%2F2027&semester=Ganjil')
        ->assertSessionHasErrors('period_start');
    $this->assertDatabaseCount('schedule_entries', 1);
});

it('updates bell schedule settings and recalculates period previews', function () {
    $response = $this->actingAs(scheduleAdmin())->put('/admin/bell-schedule', [
        'school_starts_at' => '07:00',
        'minutes_per_period' => 50,
        'break_minutes' => 15,
        'periods_per_day' => 8,
    ]);

    $response->assertRedirect('/admin/bell-schedule');
    $this->assertDatabaseHas('bell_schedules', [
        'id' => 1,
        'school_starts_at' => '07:00',
        'minutes_per_period' => 50,
        'break_minutes' => 15,
        'periods_per_day' => 8,
    ]);
    expect(BellSchedule::current()->grid()[0]['ends_at'])->toBe('07:50');
});

it('validates bell schedule bounds', function () {
    $this->actingAs(scheduleAdmin())
        ->from('/admin/bell-schedule')
        ->put('/admin/bell-schedule', [
            'school_starts_at' => '07:00',
            'minutes_per_period' => 5,
            'break_minutes' => 15,
            'periods_per_day' => 8,
        ])
        ->assertRedirect('/admin/bell-schedule')
        ->assertSessionHasErrors('minutes_per_period');
});

it('rejects a bell schedule that would continue past midnight', function () {
    $this->actingAs(scheduleAdmin())
        ->from('/admin/bell-schedule')
        ->put('/admin/bell-schedule', [
            'school_starts_at' => '23:00',
            'minutes_per_period' => 50,
            'break_minutes' => 15,
            'periods_per_day' => 8,
        ])
        ->assertRedirect('/admin/bell-schedule')
        ->assertSessionHasErrors('periods_per_day');
});

it('provides CSV template and schedule export downloads', function () {
    $this->actingAs(scheduleAdmin())
        ->get('/admin/schedules/import/template?academic_year=2026%2F2027&semester=Ganjil')
        ->assertDownload('template-jadwal.csv');

    $this->actingAs(scheduleAdmin())
        ->get('/admin/schedules/export?academic_year=2026%2F2027&semester=Ganjil')
        ->assertDownload('jadwal-2026-2027-Ganjil.csv');
});

it('neutralizes spreadsheet formulas in exported schedule text', function () {
    $assignment = scheduleAssignment(['subject_name' => '=HYPERLINK("https://example.com")']);
    ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
    ]);

    $response = $this->actingAs(scheduleAdmin())
        ->get('/admin/schedules/export?academic_year=2026%2F2027&semester=Ganjil')
        ->assertDownload('jadwal-2026-2027-Ganjil.csv');
    $content = $response->streamedContent();

    expect($content)
        ->toContain("'=HYPERLINK")
        ->not->toContain(',"=HYPERLINK');
});

it('imports a schedule from CSV using an existing teaching assignment', function () {
    $assignment = scheduleAssignment([
        'subject_name' => 'Matematika',
        'class_name' => 'XI RPL 1',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'jadwal.csv',
        "weekday,teacher_email,subject_name,class_name,period_start,period_count,room\nSenin,{$assignment->teacher->email},Matematika,XI RPL 1,1,2,Lab RPL\n",
    );

    $response = $this->actingAs(scheduleAdmin())
        ->post('/admin/schedules/import?academic_year=2026%2F2027&semester=Ganjil', ['file' => $file])
        ->assertRedirect('/admin/schedules/import/results');

    $this->assertDatabaseHas('schedule_entries', [
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
        'starts_at' => '06:30',
        'ends_at' => '08:00',
    ]);
    $response->assertSessionHas('schedule_import_result.imported.0');
});

it('can replace schedules from only the chosen academic period', function () {
    $assignment = scheduleAssignment(['subject_name' => 'Matematika', 'class_name' => 'XI RPL 1']);
    $otherPeriod = scheduleAssignment([
        'subject_name' => 'IPA',
        'class_name' => 'X RPL 1',
        'academic_year' => '2025/2026',
    ]);
    ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'weekday' => 1,
        'period_start' => 3,
        'starts_at' => '08:00:00',
        'ends_at' => '08:45:00',
    ]);
    $otherSchedule = ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $otherPeriod->id,
        'weekday' => 1,
        'starts_at' => '08:00:00',
        'ends_at' => '08:45:00',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'jadwal.csv',
        "weekday,teacher_email,subject_name,class_name,period_start,period_count,room\nSenin,{$assignment->teacher->email},Matematika,XI RPL 1,1,1,Ruang A\n",
    );

    $this->actingAs(scheduleAdmin())
        ->post('/admin/schedules/import?academic_year=2026%2F2027&semester=Ganjil', [
            'file' => $file,
            'replace' => true,
        ])
        ->assertRedirect('/admin/schedules/import/results');

    $this->assertDatabaseHas('schedule_entries', [
        'teaching_assignment_id' => $assignment->id,
        'period_start' => 1,
    ]);
    $this->assertDatabaseHas('schedule_entries', ['id' => $otherSchedule->id]);
});

it('forbids regular users from viewing schedules', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/schedules')
        ->assertForbidden();
});

it('validates required schedule fields', function () {
    $this->actingAs(scheduleAdmin())
        ->from('/admin/schedules/create?academic_year=2026%2F2027&semester=Ganjil')
        ->post('/admin/schedules?academic_year=2026%2F2027&semester=Ganjil')
        ->assertRedirect('/admin/schedules/create?academic_year=2026%2F2027&semester=Ganjil')
        ->assertSessionHasErrors(['teaching_assignment_id', 'weekday', 'period_start']);
});
