<?php

use App\Models\AttendanceRecord;
use App\Models\HomeroomAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;

function homeroomTeacher(): User
{
    $teacher = User::factory()->create();
    $role = Role::query()
        ->where('kode', 'guru')
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))
        ->firstOrFail();
    $teacher->roles()->attach($role);

    return $teacher;
}

it('shows attendance summaries only for the teachers assigned homeroom', function () {
    $teacher = homeroomTeacher();
    HomeroomAssignment::create([
        'teacher_id' => $teacher->id,
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);
    $student = Student::factory()->create(['name' => 'Ayu', 'class_name' => 'X RPL 1']);
    $studentWithoutRecord = Student::factory()->create(['name' => 'Budi', 'class_name' => 'X RPL 1']);
    $assignments = collect(['Matematika', 'Bahasa Indonesia'])->map(fn (string $subject): TeachingAssignment => TeachingAssignment::create([
        'teacher_id' => $teacher->id,
        'subject_name' => $subject,
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]));
    foreach (['Hadir', 'Alpa'] as $index => $status) {
        AttendanceRecord::factory()->create([
            'teaching_assignment_id' => $assignments[$index]->id,
            'student_id' => $student->id,
            'attendance_date' => '2026-09-01',
            'status' => $status,
        ]);
    }

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.wali-kelas.absensi'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('lms/homeroom-attendance')
            ->where('selectedAssignment.class_name', 'X RPL 1')
            ->where('summaries.0.name', 'Ayu')
            ->where('summaries.0.counts.Hadir', 1)
            ->where('summaries.0.attendanceRate', 100)
            ->where('summaries.1.name', 'Budi')
            ->where('summaries.1.attendanceRate', 0)
            ->where('totalDays', 1)
            ->where("dailyAttendance.{$student->id}|2026-09-01.status", 'Hadir'));
});

it('does not allow teachers to request another teachers homeroom', function () {
    $teacher = homeroomTeacher();
    $otherTeacher = homeroomTeacher();
    HomeroomAssignment::create([
        'teacher_id' => $teacher->id,
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);
    $otherAssignment = HomeroomAssignment::create([
        'teacher_id' => $otherTeacher->id,
        'class_name' => 'XI RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.wali-kelas.absensi', ['assignment_id' => $otherAssignment->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('selectedAssignment.class_name', 'X RPL 1'));
});

it('forbids an LMS teacher without a homeroom assignment', function () {
    $this->actingAs(homeroomTeacher(), 'lms')
        ->get(route('lms.wali-kelas.absensi'))
        ->assertForbidden();
});
