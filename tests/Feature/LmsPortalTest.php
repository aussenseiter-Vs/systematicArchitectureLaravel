<?php

use App\Models\Role;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function lmsTicketRole(string $code): Role
{
    return Role::query()
        ->where('kode', $code)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))
        ->firstOrFail();
}

function giveLmsRole(User $user, string $code): void
{
    $user->roles()->attach(lmsTicketRole($code), ['assigned_at' => now()]);
}

it('renders the LMS login page', function () {
    $this->get(route('lms.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/login')
            ->where('auth.user', null)
            ->etc());
});

it('logs an LMS teacher in with email', function () {
    $teacher = User::factory()->create();
    giveLmsRole($teacher, 'guru');

    $this->post(route('lms.login.store'), [
        'login' => $teacher->email,
        'password' => 'password',
        'remember' => true,
    ])->assertRedirect(route('lms.dashboard'));

    $this->assertAuthenticatedAs($teacher, 'lms');
});

it('logs an LMS student in with NIS', function () {
    $studentUser = User::factory()->create();
    giveLmsRole($studentUser, 'siswa');
    Student::factory()->create([
        'user_id' => $studentUser->id,
        'nis' => '1234567890',
    ]);

    $this->post(route('lms.login.store'), [
        'login' => '1234567890',
        'password' => 'password',
    ])->assertRedirect(route('lms.dashboard'));

    $this->assertAuthenticatedAs($studentUser, 'lms');
});

it('rejects invalid credentials and accounts without LMS access', function () {
    $this->from(route('lms.login'))
        ->post(route('lms.login.store'), [
            'login' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('lms.login'))
        ->assertSessionHasErrors('login');
    $this->assertGuest('lms');

    $user = User::factory()->create();
    $this->from(route('lms.login'))
        ->post(route('lms.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('lms.login'))
        ->assertSessionHasErrors('login');
    $this->assertGuest('lms');
});

it('sends a super admin to the global admin dashboard after LMS login', function () {
    $superAdmin = User::factory()->create(['is_super_admin' => true]);

    $this->post(route('lms.login.store'), [
        'login' => $superAdmin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($superAdmin, 'lms');
});

it('allows an LMS role to use the shared profile routes', function () {
    $teacher = User::factory()->create();
    giveLmsRole($teacher, 'guru');

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/edit')
            ->where('moduleCode', 'lms')
            ->where('user.email', $teacher->email)
            ->etc());

    $this->put(route('lms.profile.update'), ['name' => 'Nama Diperbarui'])
        ->assertRedirect();

    expect($teacher->refresh()->name)->toBe('Nama Diperbarui');
});

it('shows the LMS admin dashboard counts and recent assignments', function () {
    $admin = User::factory()->create();
    giveLmsRole($admin, 'admin');
    $teacher = User::factory()->create(['name' => 'Guru LMS']);
    giveLmsRole($teacher, 'guru');
    Student::factory()->create();
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
    ]);
    ScheduleEntry::factory()->create([
        'teaching_assignment_id' => $assignment->id,
    ]);

    $this->actingAs($admin, 'lms')
        ->get(route('lms.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/dashboard/admin')
            ->where('statistics.students', 1)
            ->where('statistics.teachers', 1)
            ->where('statistics.subjects', 1)
            ->where('statistics.classes', 1)
            ->where('statistics.teachingAssignments', 1)
            ->where('statistics.scheduledClasses', 1)
            ->where('recentAssignments.0.teacher.name', 'Guru LMS')
            ->etc());
});

it('limits the teacher dashboard to the authenticated teacher assignments', function () {
    $teacher = User::factory()->create(['name' => 'Guru Saya']);
    giveLmsRole($teacher, 'guru');
    $otherTeacher = User::factory()->create();
    TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
    ]);
    TeachingAssignment::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_name' => 'IPA',
        'class_name' => 'XI RPL 1',
    ]);
    Student::factory()->create(['class_name' => 'X RPL 1']);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/dashboard/teacher')
            ->where('teacher.name', 'Guru Saya')
            ->where('statistics.classes', 1)
            ->where('statistics.students', 1)
            ->where('assignments.0.subject_name', 'Matematika')
            ->missing('assignments.1')
            ->etc());
});

it('shows students only assignments for their own class', function () {
    $studentUser = User::factory()->create();
    giveLmsRole($studentUser, 'siswa');
    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'class_name' => 'X RPL 1',
    ]);
    $teacher = User::factory()->create(['name' => 'Guru Matematika']);
    TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Matematika',
        'class_name' => 'X RPL 1',
    ]);
    TeachingAssignment::factory()->create([
        'subject_name' => 'IPA',
        'class_name' => 'XI RPL 1',
    ]);

    $this->actingAs($studentUser, 'lms')
        ->get(route('lms.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/dashboard/student')
            ->where('student.name', $student->name)
            ->where('student.className', 'X RPL 1')
            ->where('statistics.subjects', 1)
            ->where('assignments.0.subject_name', 'Matematika')
            ->where('assignments.0.teacher.name', 'Guru Matematika')
            ->missing('assignments.1')
            ->etc());
});

it('logs out an LMS user and protects dashboards from guests', function () {
    $teacher = User::factory()->create();
    giveLmsRole($teacher, 'guru');

    $this->get(route('lms.dashboard'))->assertUnauthorized();

    $this->actingAs($teacher, 'lms')
        ->post(route('lms.logout'))
        ->assertRedirect(route('lms.entry'));

    $this->assertGuest('lms');
});
