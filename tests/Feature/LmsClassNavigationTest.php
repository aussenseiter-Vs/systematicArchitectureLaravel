<?php

use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(now()->setDate(2026, 12, 14));
});

function navigationUser(string $role): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    return $user;
}

it('opens materials and tasks for assignments returned by the class list', function (string $audience, string $role, string $prefix) {
    $teacher = navigationUser('guru');
    $user = $role === 'guru' ? $teacher : navigationUser($role);
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'class_name' => 'X RPL 1',
        'academic_year' => '2025/2026', 'semester' => 'Genap',
    ]);
    if ($role === 'siswa') {
        Student::factory()->create(['user_id' => $user->id, 'class_name' => $assignment->class_name]);
    }
    $period = $assignment->only(['academic_year', 'semester']);
    $this->actingAs($user, 'lms')->get(route("lms.$prefix.kelas.index", $period))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('audience', $audience)->has('assignments.data', 1)
        ->where('assignments.data.0.id', $assignment->id));

    foreach (['materi' => 'materials', 'tugas' => 'tasks'] as $route => $component) {
        $this->get(route("lms.$prefix.$route.index", $assignment))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component("lms/$component/index")->where('assignment.id', $assignment->id)
            ->where('assignment.academic_year', $period['academic_year'])
            ->where('assignment.semester', $period['semester'])
            ->where('isTeacher', $role === 'guru'));
    }
})->with([
    ['teacher', 'guru', 'guru'],
    ['student', 'siswa', 'siswa'],
]);

it('rechecks authorization at both destinations after class membership changes', function () {
    $teacher = navigationUser('guru');
    $user = navigationUser('siswa');
    $student = Student::factory()->create(['user_id' => $user->id, 'class_name' => 'X RPL 1']);
    $assignment = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.kelas.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('assignments.data.0.id', $assignment->id));

    $student->update(['class_name' => 'XI RPL 1']);
    foreach (['materi', 'tugas'] as $feature) {
        $this->get(route("lms.siswa.$feature.index", $assignment))->assertForbidden();
    }
});

it('rejects another teachers class at both destinations', function () {
    $teacher = navigationUser('guru');
    $assignment = TeachingAssignment::factory()->create(['teacher_id' => navigationUser('guru')->id]);
    $this->actingAs($teacher, 'lms');
    foreach (['materi', 'tugas'] as $feature) {
        $this->get(route("lms.guru.$feature.index", $assignment))->assertForbidden();
    }
});
