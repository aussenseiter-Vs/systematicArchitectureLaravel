<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function createSuperAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('allows a super admin to see users and their module roles', function () {
    $admin = User::factory()->create([
        'is_super_admin' => true,
        'name' => 'Z Super Admin',
    ]);
    $user = User::factory()->create(['name' => 'A Module User']);
    $role = Role::where('kode', 'guru')
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))
        ->firstOrFail();
    $user->roles()->attach($role, ['assigned_at' => now()]);

    $this->actingAs($admin, 'web')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users/index')
            ->where('users.total', 2)
            ->where('users.data.0.email', $user->email)
            ->where('users.data.0.rolesByModule.lms.0', $role->nama)
            ->where('filters.q', '')
            ->has('modules', 3));
});

it('filters users by name or email and preserves the search query', function () {
    $admin = createSuperAdmin();
    $matchingUser = User::factory()->create([
        'name' => 'Specific Search Name',
        'email' => 'specific@example.test',
    ]);
    User::factory()->create([
        'name' => 'Different User',
        'email' => 'different@example.test',
    ]);

    $this->actingAs($admin, 'web')
        ->get(route('admin.users.index', ['q' => 'specific']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users/index')
            ->where('users.total', 1)
            ->where('users.data.0.id', $matchingUser->id)
            ->where('filters.q', 'specific'));
});

it('denies guests and regular users access to user administration', function () {
    $this->get(route('admin.users.index'))->assertForbidden();

    $regularUser = User::factory()->create();
    $this->actingAs($regularUser, 'web')
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

it('creates a user with a hashed password and requires a password change', function () {
    $admin = createSuperAdmin();

    $response = $this->actingAs($admin, 'web')
        ->post(route('admin.users.store'), [
            'name' => 'New Module User',
            'email' => 'new-user@example.test',
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
            'is_super_admin' => '0',
        ]);

    $user = User::where('email', 'new-user@example.test')->firstOrFail();

    $response->assertRedirect(route('admin.users.access', $user))
        ->assertSessionHas('status');

    expect($user->name)->toBe('New Module User')
        ->and($user->is_active)->toBeTrue()
        ->and($user->is_super_admin)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check('temporary-password', $user->password))->toBeTrue();
});

it('validates unique email and confirmed password when creating a user', function () {
    $admin = createSuperAdmin();
    User::factory()->create(['email' => 'existing@example.test']);

    $response = $this->actingAs($admin, 'web')
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Duplicate Email',
            'email' => 'existing@example.test',
            'password' => 'temporary-password',
            'password_confirmation' => 'different-password',
        ]);

    $response->assertRedirect(route('admin.users.create'))
        ->assertSessionHasErrors(['email', 'password']);
});

it('shows available module roles and the selected roles for a user', function () {
    $admin = createSuperAdmin();
    $user = User::factory()->create();
    $pklRole = Role::where('kode', 'admin')
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))
        ->firstOrFail();
    $user->roles()->attach($pklRole, ['assigned_at' => now()]);

    $this->actingAs($admin, 'web')
        ->get(route('admin.users.access', $user))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users/access')
            ->where('user.id', $user->id)
            ->where('modules.0.code', 'lms')
            ->where('selectedRoleIds.0', $pklRole->id)
            ->where('currentAdminId', $admin->id)
            ->where('activeSuperAdminCount', 1));
});

it('synchronizes module roles and assigns them to the acting admin', function () {
    $admin = createSuperAdmin();
    $user = User::factory()->create();
    $pklRole = Role::where('kode', 'admin')
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))
        ->firstOrFail();
    $lmsRole = Role::where('kode', 'guru')
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))
        ->firstOrFail();

    $response = $this->actingAs($admin, 'web')
        ->put(route('admin.users.access.update', $user), [
            'role_ids' => [$pklRole->id, $lmsRole->id],
            'is_super_admin' => true,
        ]);

    $response->assertRedirect(route('admin.users.access', $user))
        ->assertSessionHas('status');
    expect($user->refresh()->is_super_admin)->toBeTrue();
    expect($user->roles()->pluck('roles.id')->all())
        ->toContain($pklRole->id, $lmsRole->id);
    expect($user->roles()->where('roles.id', $pklRole->id)->first()->pivot->assigned_by)
        ->toBe($admin->id);
});

it('rejects role ids that do not exist without changing access', function () {
    $admin = createSuperAdmin();
    $user = User::factory()->create();
    $role = Role::where('kode', 'admin')
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))
        ->firstOrFail();
    $user->roles()->attach($role, ['assigned_at' => now()]);

    $response = $this->actingAs($admin, 'web')
        ->put(route('admin.users.access.update', $user), [
            'role_ids' => [999999],
        ]);

    $response->assertSessionHasErrors('role_ids.0');
    expect($user->refresh()->roles()->pluck('roles.id')->all())->toBe([$role->id]);
});

it('does not allow a regular user to modify account access', function () {
    $regularUser = User::factory()->create();
    $targetUser = User::factory()->create();

    $this->actingAs($regularUser, 'web')
        ->put(route('admin.users.access.update', $targetUser), [
            'role_ids' => [],
        ])
        ->assertForbidden();
});

it('prevents removing the last active super admin and leaves all access unchanged', function () {
    $admin = createSuperAdmin();
    $role = Role::where('kode', 'admin')
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))
        ->firstOrFail();
    $admin->roles()->attach($role, ['assigned_at' => now()]);

    $response = $this->actingAs($admin, 'web')
        ->from(route('admin.users.access', $admin))
        ->put(route('admin.users.access.update', $admin), [
            'role_ids' => [],
            'is_super_admin' => false,
        ]);

    $response->assertRedirect(route('admin.users.access', $admin))
        ->assertSessionHasErrors('is_super_admin');
    expect($admin->refresh()->is_super_admin)->toBeTrue()
        ->and($admin->roles()->pluck('roles.id')->all())->toBe([$role->id]);
});

it('allows an admin to remove another super admin while retaining their own access', function () {
    $admin = createSuperAdmin();
    $otherAdmin = createSuperAdmin();

    $this->actingAs($admin, 'web')
        ->put(route('admin.users.access.update', $otherAdmin), [
            'role_ids' => [],
            'is_super_admin' => false,
        ])
        ->assertRedirect(route('admin.users.access', $otherAdmin))
        ->assertSessionHas('status');

    expect($admin->refresh()->is_super_admin)->toBeTrue()
        ->and($otherAdmin->refresh()->is_super_admin)->toBeFalse();
});

it('does not allow an admin to remove their own super admin access', function () {
    $admin = createSuperAdmin();

    $this->actingAs($admin, 'web')
        ->put(route('admin.users.access.update', $admin), [
            'role_ids' => [],
            'is_super_admin' => false,
        ])
        ->assertSessionHasErrors('is_super_admin');

    expect($admin->refresh()->is_super_admin)->toBeTrue();
});
