<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\HomeroomAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
});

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
            'attendance_session_id' => AttendanceSession::factory()->create([
                'teaching_assignment_id' => $assignments[$index]->id, 'date' => '2026-09-01',
            ])->id,
            'student_id' => $student->id,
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

function homeroomContext(): array
{
    $teacher = homeroomTeacher();
    $homeroom = HomeroomAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'class_name' => 'X RPL 1',
        'academic_year' => '2026/2027', 'semester' => 'Ganjil',
    ]);
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'class_name' => $homeroom->class_name,
        'academic_year' => $homeroom->academic_year, 'semester' => $homeroom->semester,
    ]);

    return [$teacher, $homeroom, $assignment];
}

function homeroomRecord(TeachingAssignment $assignment, Student $student, string $date, string $status): AttendanceRecord
{
    $session = AttendanceSession::query()->where('teaching_assignment_id', $assignment->id)->whereDate('date', $date)->first()
        ?? AttendanceSession::factory()->create(['teaching_assignment_id' => $assignment->id, 'date' => $date]);

    return AttendanceRecord::factory()->create([
        'attendance_session_id' => $session->id, 'student_id' => $student->id, 'status' => $status,
    ]);
}

it('uses the same session record schema as the admin reader and the session date rather than recording time', function (string $sessionDate) {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    $student = Student::factory()->create(['class_name' => $homeroom->class_name]);
    $record = homeroomRecord($assignment, $student, $sessionDate, 'Sakit');
    $record->update(['recorded_at' => '2030-01-01 10:00:00']);

    expect(Schema::hasColumns('attendance_records', ['attendance_session_id', 'student_id', 'status', 'recorded_at']))->toBeTrue();
    expect(Schema::hasColumn('attendance_records', 'attendance_date'))->toBeFalse();
    expect(Schema::hasColumn('attendance_records', 'teaching_assignment_id'))->toBeFalse();

    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('months', ['2026-09'])->where('selectedMonth', '2026-09')
        ->where('dates', [$sessionDate])->where('summaries.0.counts.Sakit', 1)
        ->where("dailyAttendance.{$student->id}|{$sessionDate}.subjects.0.name", $assignment->subject_name));
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.attendance.recap', [
            'class_name' => $homeroom->class_name, 'academic_year' => $homeroom->academic_year,
            'semester' => $homeroom->semester, 'month' => '2026-09',
        ]))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('students.data.0.days.0.date', $sessionDate)
        ->where('students.data.0.days.0.status', 'Sakit'));
})->with(['2026-09-12', '2026-09-30']);

it('isolates the selected class academic period and active roster through the session', function () {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    $student = Student::factory()->create(['class_name' => $homeroom->class_name]);
    homeroomRecord($assignment, $student, '2026-09-01', 'Izin');
    foreach ([
        ['class_name' => 'XI RPL 1'], ['academic_year' => '2025/2026'], ['semester' => 'Genap'],
    ] as $difference) {
        $foreign = TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            ...$assignment->only(['class_name', 'academic_year', 'semester']),
            ...$difference,
        ]);
        homeroomRecord($foreign, $student, '2026-09-02', 'Hadir');
    }
    homeroomRecord($assignment, Student::factory()->create(['class_name' => $homeroom->class_name, 'is_active' => false]), '2026-09-01', 'Hadir');
    homeroomRecord($assignment, Student::factory()->create(['class_name' => 'XI RPL 1']), '2026-09-01', 'Hadir');

    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('summaries', 1)->where('summaries.0.id', $student->id)
            ->where('summaries.0.counts.Izin', 1)->where('summaries.0.counts.Hadir', 0)
            ->where('totalDays', 1)->where('dates', ['2026-09-01']));
});

it('filters sessions by month and keeps latest-month fallback', function () {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    $student = Student::factory()->create(['class_name' => $homeroom->class_name]);
    homeroomRecord($assignment, $student, '2026-09-01', 'Alpa');
    homeroomRecord($assignment, $student, '2026-10-01', 'Hadir');
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedMonth', '2026-10')->where('summaries.0.counts.Hadir', 1));
    $this->get(route('lms.wali-kelas.absensi', ['month' => '2026-09']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedMonth', '2026-09')->where('summaries.0.counts.Alpa', 1)
            ->where('summaries.0.counts.Hadir', 0)->where('dates', ['2026-09-01']));
});

it('preserves non-present daily precedence across canonical sessions', function (array $statuses, string $expected) {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    $student = Student::factory()->create(['class_name' => $homeroom->class_name]);
    foreach ($statuses as $index => $status) {
        $subject = TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            ...$assignment->only(['class_name', 'academic_year', 'semester']),
            'subject_name' => 'Mapel '.$index,
        ]);
        homeroomRecord($subject, $student, '2026-09-01', $status);
    }
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where("dailyAttendance.{$student->id}|2026-09-01.status", $expected)
            ->where('summaries.0.counts.'.$expected, 1)->where('totalDays', 1));
})->with([
    [['Izin', 'Sakit', 'Alpa'], 'Alpa'],
    [['Izin', 'Sakit'], 'Sakit'],
]);

it('does not invent absent records for students without attendance', function () {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    $student = Student::factory()->create(['name' => 'Ayu', 'class_name' => $homeroom->class_name]);
    $missing = Student::factory()->create(['name' => 'Budi', 'class_name' => $homeroom->class_name]);
    homeroomRecord($assignment, $student, '2026-09-01', 'Hadir');
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries.1.id', $missing->id)->where('summaries.1.counts.Alpa', 0)
            ->where('summaries.1.totalDays', 0)->where('classAttendanceRate', 50));
});

it('preserves empty states for empty classes and classes without attendance', function (bool $hasStudent) {
    [$teacher, $homeroom] = homeroomContext();
    if ($hasStudent) {
        Student::factory()->create(['class_name' => $homeroom->class_name]);
    }
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('summaries', $hasStudent ? 1 : 0)->where('totalDays', 0)
        ->where('selectedMonth', null)->where('classAttendanceRate', null));
})->with([false, true]);

it('rejects guest wrong-guard non-teacher and inactive users', function () {
    $this->get(route('lms.wali-kelas.absensi'))->assertUnauthorized();
    $this->actingAs(homeroomTeacher(), 'pkl')->get(route('lms.wali-kelas.absensi'))->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'lms')->get(route('lms.wali-kelas.absensi'))->assertForbidden();
    $teacher = homeroomTeacher();
    $teacher->forceFill(['is_active' => false])->save();
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi'))->assertUnauthorized();
});

it('validates report filters', function (string $field, mixed $value) {
    [$teacher] = homeroomContext();
    $this->actingAs($teacher, 'lms')->get(route('lms.wali-kelas.absensi', [$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    ['month', '2026-13'], ['month', ['2026-09']], ['assignment_id', 'invalid'], ['assignment_id', 0],
]);

it('loads session and subject details without per-record queries', function () {
    [$teacher, $homeroom, $assignment] = homeroomContext();
    foreach (Student::factory()->count(12)->create(['class_name' => $homeroom->class_name]) as $student) {
        homeroomRecord($assignment, $student, '2026-09-01', 'Hadir');
    }
    $this->actingAs($teacher, 'lms');
    DB::enableQueryLog();
    $this->get(route('lms.wali-kelas.absensi'))->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queries)->toBeLessThan(12);
});
