<?php

use App\Models\Module;
use App\Models\PklPlacement;
use App\Models\PklSupervisor;
use App\Models\PklWorkplace;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;

function placementPklAdmin(): User
{
    $user = User::factory()->create();
    $role = Role::query()
        ->whereBelongsTo(Module::query()->where('kode', 'pkl')->firstOrFail())
        ->where('kode', 'admin')
        ->firstOrFail();
    $user->roles()->attach($role);

    return $user;
}

function linkedPklStudent(): array
{
    $user = User::factory()->create();
    $student = Student::factory()->create(['user_id' => $user->id]);
    $module = Module::query()->where('kode', 'pkl')->firstOrFail();
    $role = Role::query()->whereBelongsTo($module)->where('kode', 'admin')->firstOrFail();
    $user->roles()->attach($role);

    return [$user, $student];
}

it('shows a linked student their application form and empty history', function () {
    [$user, $student] = linkedPklStudent();
    PklWorkplace::factory()->create();

    $this->actingAs($user, 'pkl')
        ->get(route('pkl.applications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/applications/index')
            ->where('student.id', $student->id)
            ->has('placements', 0)
            ->has('workplaces', 1));
});

it('creates an application for the authenticated student, not a submitted student id', function () {
    [$user, $student] = linkedPklStudent();
    $otherStudent = Student::factory()->create();
    $workplace = PklWorkplace::factory()->create();

    $this->actingAs($user, 'pkl')
        ->post(route('pkl.applications.store'), [
            'student_id' => $otherStudent->id,
            'pkl_workplace_id' => $workplace->id,
            'starts_at' => now()->addWeek()->toDateString(),
            'ends_at' => now()->addMonths(3)->toDateString(),
            'academic_year' => '2026/2027',
            'notes' => 'Praktik pengembangan perangkat lunak',
        ])
        ->assertRedirect(route('pkl.applications.index'));

    $this->assertDatabaseHas('pkl_placements', [
        'student_id' => $student->id,
        'pkl_workplace_id' => $workplace->id,
        'status' => PklPlacement::STATUS_SUBMITTED,
    ]);
    $this->assertDatabaseMissing('pkl_placements', ['student_id' => $otherStudent->id]);
});

it('rejects duplicate active applications and a full workplace', function () {
    [$user, $student] = linkedPklStudent();
    $workplace = PklWorkplace::factory()->create(['maximum_capacity' => 1]);
    PklPlacement::query()->create([
        'student_id' => $student->id,
        'pkl_workplace_id' => $workplace->id,
        'starts_at' => now()->addWeek()->toDateString(),
        'ends_at' => now()->addMonths(3)->toDateString(),
        'academic_year' => '2026/2027',
        'status' => PklPlacement::STATUS_SUBMITTED,
    ]);

    $this->actingAs($user, 'pkl')
        ->post(route('pkl.applications.store'), [
            'pkl_workplace_id' => $workplace->id,
            'starts_at' => now()->addWeek()->toDateString(),
            'ends_at' => now()->addMonths(3)->toDateString(),
            'academic_year' => '2026/2027',
        ])
        ->assertSessionHasErrors('pkl_workplace_id');

    PklPlacement::query()->where('student_id', $student->id)->delete();
    Student::factory()->create();
    $otherStudent = Student::query()->latest('id')->firstOrFail();
    PklPlacement::query()->create([
        'student_id' => $otherStudent->id,
        'pkl_workplace_id' => $workplace->id,
        'starts_at' => now()->addWeek()->toDateString(),
        'ends_at' => now()->addMonths(3)->toDateString(),
        'academic_year' => '2026/2027',
        'status' => PklPlacement::STATUS_SUBMITTED,
    ]);

    $this->actingAs($user, 'pkl')
        ->post(route('pkl.applications.store'), [
            'pkl_workplace_id' => $workplace->id,
            'starts_at' => now()->addWeek()->toDateString(),
            'ends_at' => now()->addMonths(3)->toDateString(),
            'academic_year' => '2026/2027',
        ])
        ->assertSessionHasErrors('pkl_workplace_id');
});

it('requires the student profile to be linked to the authenticated account', function () {
    $user = User::factory()->create();
    $user->roles()->attach(
        Role::query()
            ->whereBelongsTo(Module::query()->where('kode', 'pkl')->firstOrFail())
            ->where('kode', 'admin')
            ->firstOrFail()
    );

    $this->actingAs($user, 'pkl')
        ->get(route('pkl.applications.index'))
        ->assertNotFound();
});

it('rejects an inactive linked student before creating a placement application', function () {
    [$user, $student] = linkedPklStudent();
    $student->update(['is_active' => false]);
    $workplace = PklWorkplace::factory()->create();

    $this->actingAs($user, 'pkl')
        ->post(route('pkl.applications.store'), [
            'pkl_workplace_id' => $workplace->id,
            'starts_at' => now()->addWeek()->toDateString(),
            'ends_at' => now()->addMonths(3)->toDateString(),
            'academic_year' => '2026/2027',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('pkl_placements', ['student_id' => $student->id]);
});

it('restricts management and serves recommendation only for approved placements', function () {
    $workplace = PklWorkplace::factory()->create();
    $supervisor = PklSupervisor::factory()->create();
    $student = Student::factory()->create();
    $placement = PklPlacement::query()->create([
        'student_id' => $student->id,
        'pkl_workplace_id' => $workplace->id,
        'pkl_supervisor_id' => $supervisor->id,
        'starts_at' => now()->addWeek()->toDateString(),
        'ends_at' => now()->addMonths(3)->toDateString(),
        'academic_year' => '2026/2027',
        'status' => PklPlacement::STATUS_SUBMITTED,
    ]);

    $this->actingAs(User::factory()->create(), 'pkl')
        ->get(route('pkl.admin.placements.index'))
        ->assertForbidden();
    $this->actingAs(placementPklAdmin(), 'pkl')
        ->get(route('pkl.admin.placements.recommendation', $placement))
        ->assertForbidden();
    $this->actingAs(placementPklAdmin(), 'pkl')
        ->get(route('pkl.admin.placements.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('placements.data', 1));

    $placement->update(['status' => PklPlacement::STATUS_APPROVED]);
    $this->actingAs(placementPklAdmin(), 'pkl')
        ->get(route('pkl.admin.placements.recommendation', $placement))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/admin/placements/recommendation')
            ->where('placement.student.id', $student->id)
            ->where('placement.workplace.id', $workplace->id));
});
