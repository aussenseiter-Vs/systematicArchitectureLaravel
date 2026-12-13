<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;

function attendanceUserWithRole(string $roleCode): User
{
    $user = User::factory()->create();
    $role = Role::query()
        ->where('kode', $roleCode)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))
        ->firstOrFail();
    $user->roles()->attach($role);

    return $user;
}

it('allows an assigned teacher to open and close a session and mark the roster manually', function () {
    $teacher = attendanceUserWithRole('guru');
    $assignment = TeachingAssignment::query()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);
    $studentUser = User::factory()->create();
    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'class_name' => 'X RPL 1',
    ]);

    $this->actingAs($teacher, 'lms')
        ->post("/lms/teacher/assignments/{$assignment->id}/attendance/open")
        ->assertRedirect();

    $session = AttendanceSession::query()->firstOrFail();
    expect($session->isOpen())->toBeTrue();

    $this->actingAs($teacher, 'lms')
        ->post("/lms/teacher/assignments/{$assignment->id}/attendance/manual", [
            'date' => today()->toDateString(),
            'status' => [$student->id => AttendanceRecord::STATUS_PRESENT],
            'notes' => [$student->id => 'Tepat waktu'],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('attendance_records', [
        'student_id' => $student->id,
        'teaching_assignment_id' => $assignment->id,
        'status' => AttendanceRecord::STATUS_PRESENT,
        'source' => AttendanceRecord::SOURCE_MANUAL,
        'note' => 'Tepat waktu',
    ]);

    $this->actingAs($teacher, 'lms')
        ->post("/lms/teacher/assignments/{$assignment->id}/attendance/close")
        ->assertRedirect();

    expect($session->fresh()->isOpen())->toBeFalse();
});

it('prevents a teacher from accessing another teacher assignment', function () {
    $owner = attendanceUserWithRole('guru');
    $otherTeacher = attendanceUserWithRole('guru');
    $assignment = TeachingAssignment::query()->create([
        'teacher_id' => $owner->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);

    $this->actingAs($otherTeacher, 'lms')
        ->get("/lms/teacher/assignments/{$assignment->id}/attendance")
        ->assertNotFound();
});

it('records a valid dynamic QR scan only for a student in the session class', function () {
    Carbon::setTestNow(now()->startOfMinute());
    $teacher = attendanceUserWithRole('guru');
    $assignment = TeachingAssignment::query()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);
    $studentUser = attendanceUserWithRole('siswa');
    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'class_name' => 'X RPL 1',
    ]);
    $session = AttendanceSession::query()->create([
        'teaching_assignment_id' => $assignment->id,
        'attendance_date' => today()->toDateString(),
        'opened_at' => now(),
        'closes_at' => now()->addHour(),
        'created_by' => $teacher->id,
    ]);

    $this->actingAs($studentUser, 'lms')
        ->post('/lms/student/attendance/scan/'.$session->dynamicToken())
        ->assertRedirect(route('lms.student.attendance.result'));

    $this->assertDatabaseHas('attendance_records', [
        'student_id' => $student->id,
        'teaching_assignment_id' => $assignment->id,
        'attendance_session_id' => $session->id,
        'status' => AttendanceRecord::STATUS_PRESENT,
        'source' => AttendanceRecord::SOURCE_QR,
    ]);

    $this->actingAs($studentUser, 'lms')
        ->get('/lms/student/attendance/history')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('lms/attendance/history')
            ->where('statistics.present', 1)
            ->where('statistics.qr', 1));
});

it('rejects expired or tampered dynamic QR tokens', function () {
    $teacher = attendanceUserWithRole('guru');
    $assignment = TeachingAssignment::query()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
    ]);
    $session = AttendanceSession::query()->create([
        'teaching_assignment_id' => $assignment->id,
        'attendance_date' => today()->toDateString(),
        'opened_at' => now(),
        'closes_at' => now()->addHour(),
        'created_by' => $teacher->id,
    ]);
    $token = $session->dynamicToken();
    $parts = explode('.', $token);
    $parts[2] = 'tampered';
    expect(AttendanceSession::findFromDynamicToken(implode('.', $parts)))->toBeNull();
    expect(AttendanceSession::findFromDynamicToken($session->dynamicToken(
        intdiv(now()->timestamp, AttendanceSession::TOKEN_TTL_SECONDS) - 5,
    )))->toBeNull();
});
