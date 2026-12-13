<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(8, 0));
});

it('rejects guests and non-super-admin users at both attendance endpoints', function (string $endpoint) {
    $this->get($endpoint)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($endpoint)->assertForbidden();
})->with(['/admin/attendance', '/admin/attendance/recap']);

it('shows an empty monitoring state without attendance data', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/attendance/index')->has('schedules', 0));
});

it('classifies waiting active missing and missed schedules using school time', function () {
    $assignment = TeachingAssignment::factory()->create();
    foreach ([
        ['06:30:00', '07:15:00'],
        ['07:30:00', '08:15:00'],
        ['09:00:00', '09:45:00'],
    ] as $period => [$start, $end]) {
        ScheduleEntry::factory()->create([
            'teaching_assignment_id' => $assignment->id, 'weekday' => 1,
            'starts_at' => $start, 'ends_at' => $end,
            'period_start' => $period + 1,
        ]);
    }
    $openedAssignment = TeachingAssignment::factory()->create();
    ScheduleEntry::factory()->create(['teaching_assignment_id' => $openedAssignment->id, 'weekday' => 1, 'starts_at' => '10:00:00']);
    $session = AttendanceSession::factory()->create(['teaching_assignment_id' => $openedAssignment->id]);
    AttendanceRecord::factory()->create(['attendance_session_id' => $session->id]);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('schedules.0.status', 'Terlewat')
        ->where('schedules.1.status', 'Belum buka')
        ->where('schedules.2.status', 'Belum waktunya')
        ->where('schedules.3.status', 'Aktif')
        ->where('schedules.3.recorded', 1)
        ->where('summary.Belum buka', 1));
});

it('treats explicitly closed and expired sessions as already opened', function (bool $closed) {
    $assignment = TeachingAssignment::factory()->create();
    ScheduleEntry::factory()->create(['teaching_assignment_id' => $assignment->id, 'weekday' => 1]);
    AttendanceSession::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'closed_at' => $closed ? now() : null,
        'closes_at' => $closed ? now()->addHour() : now()->subMinute(),
    ]);
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('schedules.0.status', 'Sudah dibuka'));
})->with([true, false]);

it('limits monitoring to the selected day class and academic period', function () {
    $assignment = TeachingAssignment::factory()->create(['class_name' => 'X RPL 1']);
    $included = ScheduleEntry::factory()->create(['teaching_assignment_id' => $assignment->id, 'weekday' => 1]);
    ScheduleEntry::factory()->create(['teaching_assignment_id' => $assignment->id, 'weekday' => 2]);
    ScheduleEntry::factory()->create(['weekday' => 1, 'teaching_assignment_id' => TeachingAssignment::factory()->create(['class_name' => 'XI RPL 1'])->id]);
    ScheduleEntry::factory()->create(['weekday' => 1, 'teaching_assignment_id' => TeachingAssignment::factory()->create(['academic_year' => '2025/2026'])->id]);
    AttendanceSession::factory()->create(['teaching_assignment_id' => $assignment->id, 'date' => '2026-12-13']);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.index', ['class_name' => 'X RPL 1']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('schedules', 1)->where('schedules.0.id', $included->id)->where('schedules.0.status', 'Terlewat'));
});

it('counts only one daily status with original Saluri precedence', function (array $statuses, string $expected) {
    $student = Student::factory()->create(['class_name' => 'X RPL 1']);
    foreach ($statuses as $status) {
        $assignment = TeachingAssignment::factory()->create(['class_name' => $student->class_name]);
        $session = AttendanceSession::factory()->create(['teaching_assignment_id' => $assignment->id]);
        AttendanceRecord::factory()->create(['student_id' => $student->id, 'attendance_session_id' => $session->id, 'status' => $status]);
    }
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.recap', ['class_name' => $student->class_name]))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/attendance/recap')
        ->has('students.data.0.days', 1)
        ->where('students.data.0.days.0.status', $expected)
        ->where('students.data.0.days.0.mixed', true)
        ->where('students.data.0.totals.'.$expected, 1));
})->with([
    'present beats absent' => [['Hadir', 'Alpa'], 'Hadir'],
    'absent beats sick' => [['Izin', 'Sakit', 'Alpa'], 'Alpa'],
    'sick beats excused' => [['Izin', 'Sakit'], 'Sakit'],
]);

it('does not leak other classes periods or months into a recap', function () {
    $student = Student::factory()->create(['class_name' => 'X RPL 1']);
    Student::factory()->create(['class_name' => 'XI RPL 1']);
    foreach ([
        ['X RPL 1', '2026/2027', 'Ganjil', '2026-11-14'],
        ['XI RPL 1', '2026/2027', 'Ganjil', '2026-12-14'],
        ['X RPL 1', '2025/2026', 'Ganjil', '2026-12-14'],
        ['X RPL 1', '2026/2027', 'Genap', '2026-12-14'],
    ] as [$class, $year, $semester, $date]) {
        $assignment = TeachingAssignment::factory()->create(['class_name' => $class, 'academic_year' => $year, 'semester' => $semester]);
        $session = AttendanceSession::factory()->create(['teaching_assignment_id' => $assignment->id, 'date' => $date]);
        AttendanceRecord::factory()->create(['attendance_session_id' => $session->id, 'student_id' => $student->id]);
    }
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.recap', ['class_name' => 'X RPL 1']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('students.data', 1)->where('students.data.0.id', $student->id)->has('students.data.0.days', 0));
});

it('paginates students and retains filters', function () {
    Student::factory()->count(51)->create(['class_name' => 'X RPL 1']);
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.recap', ['class_name' => 'X RPL 1', 'month' => '2026-11']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('students.data', 50)
            ->where('students.total', 51)
            ->where('students.next_page_url', fn ($url) => str_contains($url, 'month=2026-11')));
});

it('validates attendance filter inputs', function (string $field, string $value) {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('admin.attendance.index', [$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    ['date', '2026-02-30'], ['month', '2026-13'], ['academic_year', 'not-a-year'],
    ['semester', 'invalid'], ['class_name', str_repeat('a', 101)],
]);
