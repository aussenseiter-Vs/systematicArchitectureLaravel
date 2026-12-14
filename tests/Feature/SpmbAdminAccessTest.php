<?php

use App\Models\Module;
use App\Models\Role;
use App\Models\SpmbApplicant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function spmbAdminWithPassword(array $attributes = []): User
{
    $module = Module::where('kode', 'spmb')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'admin')->firstOrFail();
    $user = User::factory()->create($attributes);
    $user->roles()->attach($role, ['assigned_at' => now()]);

    return $user;
}

it('shows the SPMB administrator login page', function () {
    $this->get(route('spmb.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/auth/login')
            ->where('auth.user', null)
            ->etc());
});

it('authenticates an active SPMB admin and regenerates the session', function () {
    $user = spmbAdminWithPassword(['password' => Hash::make('correct-password')]);
    $sessionId = session()->getId();

    $this->post(route('spmb.login.store'), [
        'email' => $user->email,
        'password' => 'correct-password',
        'remember' => true,
    ])
        ->assertRedirect(route('spmb.admin.dashboard'))
        ->assertSessionHas('_token');

    expect(session()->getId())->not->toBe($sessionId);
    $this->assertAuthenticatedAs($user, 'spmb');
});

it('rejects invalid credentials and accounts without the SPMB admin role', function () {
    $admin = spmbAdminWithPassword(['password' => Hash::make('correct-password')]);
    $this->from(route('spmb.login'))
        ->post(route('spmb.login.store'), [
            'email' => $admin->email,
            'password' => 'incorrect-password',
        ])
        ->assertRedirect(route('spmb.login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest('spmb');

    $teacherModule = Module::where('kode', 'lms')->firstOrFail();
    $teacherRole = Role::whereBelongsTo($teacherModule)->where('kode', 'guru')->firstOrFail();
    $teacher = User::factory()->create(['password' => Hash::make('correct-password')]);
    $teacher->roles()->attach($teacherRole, ['assigned_at' => now()]);

    $this->from(route('spmb.login'))
        ->post(route('spmb.login.store'), [
            'email' => $teacher->email,
            'password' => 'correct-password',
        ])
        ->assertRedirect(route('spmb.login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest('spmb');
});

it('denies inactive SPMB admins and non-admin users from the dashboard', function () {
    $inactive = spmbAdminWithPassword([
        'is_active' => false,
        'password' => Hash::make('correct-password'),
    ]);
    $this->post(route('spmb.login.store'), [
        'email' => $inactive->email,
        'password' => 'correct-password',
    ])->assertSessionHasErrors('email');
    $this->assertGuest('spmb');

    $teacherModule = Module::where('kode', 'lms')->firstOrFail();
    $teacherRole = Role::whereBelongsTo($teacherModule)->where('kode', 'guru')->firstOrFail();
    $teacher = User::factory()->create();
    $teacher->roles()->attach($teacherRole, ['assigned_at' => now()]);

    $this->actingAs($teacher, 'spmb')
        ->get(route('spmb.admin.dashboard'))
        ->assertForbidden();
});

it('shows applicant status summaries to an authorized admin and permits profile access', function () {
    $admin = spmbAdminWithPassword();
    SpmbApplicant::factory()->create([
        'intended_program' => 'Perhotelan',
        'status' => SpmbApplicant::STATUS_ACCEPTED,
    ]);
    SpmbApplicant::factory()->create([
        'intended_program' => 'Perhotelan',
        'status' => SpmbApplicant::STATUS_PENDING,
    ]);
    SpmbApplicant::factory()->create([
        'intended_program' => 'Akuntansi',
        'status' => SpmbApplicant::STATUS_REJECTED,
    ]);

    $this->actingAs($admin, 'spmb')
        ->get(route('spmb.admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/admin/dashboard')
            ->where('statistics.totalApplicants', 3)
            ->where('statistics.acceptedApplicants', 1)
            ->where('statistics.pendingApplicants', 1)
            ->where('statistics.rejectedApplicants', 1)
            ->has('programSummary', 2)
            ->etc());

    $this->get(route('spmb.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/edit')
            ->where('moduleCode', 'spmb')
            ->etc());
});

it('logs out of the SPMB session and invalidates the session', function () {
    $admin = spmbAdminWithPassword();
    $this->actingAs($admin, 'spmb')
        ->post(route('spmb.logout'))
        ->assertRedirect(route('spmb.login'));

    $this->assertGuest('spmb');
    $this->get(route('spmb.admin.dashboard'))->assertUnauthorized();
});
