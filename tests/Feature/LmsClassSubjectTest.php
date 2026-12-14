<?php

use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(now()->setDate(2026, 12, 14));
});

function lmsClassUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    return $user;
}

it('requires the LMS guard for both class lists', function (string $route) {
    $this->get(route($route))->assertUnauthorized();
    $user = lmsClassUser('guru');
    $this->actingAs($user, 'pkl')->get(route($route))->assertUnauthorized();
})->with(['lms.guru.kelas.index', 'lms.siswa.kelas.index']);

it('does not grant teacher or student views to the wrong LMS role', function (string $role, string $route) {
    $this->actingAs(lmsClassUser($role), 'lms')->get(route($route))->assertForbidden();
})->with([
    ['admin', 'lms.guru.kelas.index'], ['siswa', 'lms.guru.kelas.index'],
    ['guru', 'lms.siswa.kelas.index'], ['admin', 'lms.siswa.kelas.index'],
]);

it('denies inactive users and super admins without the required module role', function (string $route) {
    $this->actingAs(lmsClassUser('guru', ['is_active' => false]), 'lms')->get(route($route))->assertUnauthorized();
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'lms')
        ->get(route($route))->assertForbidden();
})->with(['lms.guru.kelas.index', 'lms.siswa.kelas.index']);

it('lists only a teachers own assignments in the requested period', function () {
    $teacher = lmsClassUser('guru');
    $visible = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
    TeachingAssignment::factory()->create(['class_name' => 'X RPL 1']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'academic_year' => '2025/2026']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'semester' => 'Genap']);
    Student::factory()->count(2)->create(['class_name' => 'X RPL 1']);
    Student::factory()->create(['class_name' => 'X RPL 1', 'is_active' => false]);
    Student::factory()->create(['class_name' => 'XI RPL 1']);

    $this->actingAs($teacher, 'lms')->get(route('lms.guru.kelas.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('lms/classes/index')->where('audience', 'teacher')
        ->has('assignments.data', 1)->where('assignments.data.0.id', $visible->id)
        ->where('assignments.data.0.studentCount', 2)
        ->missing('assignments.data.0.students')->missing('assignments.data.0.teacher_email'));
});

it('applies search inside the ownership scope rather than widening it', function () {
    $teacher = lmsClassUser('guru');
    $visible = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'subject_name' => 'Matematika', 'class_name' => 'X RPL 1',
    ]);
    TeachingAssignment::factory()->create(['subject_name' => 'Matematika', 'class_name' => 'X RPL 1']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'subject_name' => 'Biologi', 'class_name' => 'XI RPL 1']);
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.kelas.index', ['search' => 'Matematika']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('assignments.data', 1)->where('assignments.data.0.id', $visible->id));
});

it('can filter another semester without seeing another teachers assignment', function () {
    $teacher = lmsClassUser('guru');
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'academic_year' => '2025/2026', 'semester' => 'Genap',
    ]);
    TeachingAssignment::factory()->create(['academic_year' => '2025/2026', 'semester' => 'Genap']);
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.kelas.index', [
        'academic_year' => '2025/2026', 'semester' => 'Genap',
    ]))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('assignments.data', 1)->where('assignments.data.0.id', $assignment->id));
});

it('lists student subjects only for their linked active class and active LMS teachers', function () {
    $user = lmsClassUser('siswa');
    Student::factory()->create(['user_id' => $user->id, 'class_name' => 'X RPL 1']);
    $teacher = lmsClassUser('guru');
    $visible = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'XI RPL 1']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1', 'academic_year' => '2025/2026']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1', 'semester' => 'Genap']);
    TeachingAssignment::factory()->create(['teacher_id' => lmsClassUser('guru', ['is_active' => false])->id, 'class_name' => 'X RPL 1']);
    TeachingAssignment::factory()->create(['teacher_id' => lmsClassUser('admin')->id, 'class_name' => 'X RPL 1']);

    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index', [
        'class_name' => 'XI RPL 1', 'teacher_id' => 999, 'user_id' => 999,
    ]))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('audience', 'student')->where('className', 'X RPL 1')
        ->has('assignments.data', 1)->where('assignments.data.0.id', $visible->id)
        ->where('assignments.data.0.teacherName', $teacher->name)
        ->where('assignments.data.0.studentCount', null)
        ->missing('assignments.data.0.teacher_email')->missing('assignments.data.0.students'));
});

it('denies student accounts with no linked active student record', function (bool $linked) {
    $user = lmsClassUser('siswa');
    if ($linked) {
        Student::factory()->create(['user_id' => $user->id, 'is_active' => false]);
    }
    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index'))->assertForbidden();
})->with([false, true]);

it('returns an empty state for a student without a class instead of matching other unassigned data', function () {
    $user = lmsClassUser('siswa');
    Student::factory()->create(['user_id' => $user->id, 'class_name' => null]);
    TeachingAssignment::factory()->create(['teacher_id' => lmsClassUser('guru')->id, 'class_name' => '']);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('className', null)->has('assignments.data', 0));
});

it('rechecks current membership when a student moves class', function () {
    $user = lmsClassUser('siswa');
    $student = Student::factory()->create(['user_id' => $user->id, 'class_name' => 'X RPL 1']);
    $teacher = lmsClassUser('guru');
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
    $newClass = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'XI RPL 1']);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index'))->assertOk();
    $student->update(['class_name' => 'XI RPL 1']);
    $this->get(route('lms.siswa.kelas.index', ['class_name' => 'X RPL 1']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('className', 'XI RPL 1')->has('assignments.data', 1)
            ->where('assignments.data.0.id', $newClass->id));
});

it('supports student subject searches without broadening class membership', function () {
    $user = lmsClassUser('siswa');
    Student::factory()->create(['user_id' => $user->id, 'class_name' => 'X RPL 1']);
    $teacher = lmsClassUser('guru');
    $visible = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1', 'subject_name' => 'Fisika']);
    TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'XI RPL 1', 'subject_name' => 'Fisika']);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index', ['search' => 'Fisika']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('assignments.data', 1)->where('assignments.data.0.id', $visible->id));
});

it('paginates teacher assignments while preserving filters', function () {
    $teacher = lmsClassUser('guru');
    foreach (range(1, 13) as $index) {
        TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id, 'subject_name' => 'Mapel '.$index,
            'class_name' => 'X RPL 1',
        ]);
    }
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.kelas.index', ['search' => 'Mapel']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('assignments.data', 12)->where('assignments.total', 13)
            ->where('assignments.next_page_url', fn ($url) => str_contains($url, 'search=Mapel')));
    $this->get(route('lms.guru.kelas.index', ['search' => 'Mapel', 'page' => 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('assignments.data', 1));
});

it('does not issue per-assignment queries for teacher names or student counts', function () {
    $teacher = lmsClassUser('guru');
    foreach (range(1, 12) as $index) {
        TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id, 'subject_name' => 'Mapel '.$index,
        ]);
    }
    $this->actingAs($teacher, 'lms');
    DB::enableQueryLog();
    $this->get(route('lms.guru.kelas.index'))->assertOk();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queryCount)->toBeLessThan(10);
});

it('keeps module identity correct when a different web account is signed in', function () {
    $teacher = lmsClassUser('guru');
    $this->actingAs(User::factory()->create(), 'web');
    Auth::guard('lms')->login($teacher);
    $this->get(route('lms.guru.kelas.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.user.id', $teacher->id)->missing('auth.user.password'));
});

it('rechecks roles after access is revoked', function () {
    $teacher = lmsClassUser('guru');
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.kelas.index'))->assertOk();
    $teacher->roles()->detach();
    $this->get(route('lms.guru.kelas.index'))->assertForbidden();
});

it('validates list filters before querying assignments', function (string $field, mixed $value) {
    $this->actingAs(lmsClassUser('guru'), 'lms')
        ->get(route('lms.guru.kelas.index', [$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    ['academic_year', 'invalid'], ['academic_year', ['2026/2027']],
    ['semester', 'invalid'], ['search', str_repeat('a', 101)],
    ['search', ['nested']], ['page', 0], ['page', 'invalid'],
]);

it('shows the correct default period across academic year boundaries', function (string $date, string $year, string $semester) {
    $this->travelTo(now()->parse($date));
    $this->actingAs(lmsClassUser('guru'), 'lms')->get(route('lms.guru.kelas.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.academic_year', $year)->where('filters.semester', $semester)
            ->has('assignments.data', 0));
})->with([
    ['2027-01-01', '2026/2027', 'Genap'], ['2027-07-01', '2027/2028', 'Ganjil'],
]);
