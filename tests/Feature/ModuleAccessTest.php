<?php

use App\Models\Module;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

it('allows a user with a role in the requested module', function () {
    $module = Module::where('kode', 'pkl')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'admin')->firstOrFail();
    $user = User::factory()->create();
    $user->roles()->attach($role, ['assigned_at' => now()]);
    expect($user->refresh()->is_active)->toBeTrue();

    Route::get('/test/pkl/admin', fn () => 'allowed')
        ->middleware('module.access:pkl,admin');

    $response = $this->actingAs($user, 'pkl')->get('/test/pkl/admin');

    $response->assertOk()->assertContent('allowed');
});

it('denies an authenticated user without the required module role', function () {
    $module = Module::where('kode', 'lms')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'guru')->firstOrFail();
    $user = User::factory()->create();
    $user->roles()->attach($role, ['assigned_at' => now()]);

    Route::get('/test/pkl/admin-only', fn () => 'allowed')
        ->middleware('module.access:pkl,admin');

    $response = $this->actingAs($user, 'pkl')->get('/test/pkl/admin-only');

    $response->assertForbidden();
});

it('denies disabled users even when they have a module role', function () {
    $module = Module::where('kode', 'pkl')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'admin')->firstOrFail();
    $user = User::factory()->create(['is_active' => false]);
    $user->roles()->attach($role, ['assigned_at' => now()]);

    Route::get('/test/pkl/disabled', fn () => 'allowed')
        ->middleware('module.access:pkl');

    $response = $this->actingAs($user, 'pkl')->get('/test/pkl/disabled');

    $response->assertUnauthorized();
});

it('allows an active super admin into a module without a module role', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    Route::get('/test/lms/super-admin', fn () => 'allowed')
        ->middleware('module.access:lms');

    $response = $this->actingAs($user, 'lms')->get('/test/lms/super-admin');

    $response->assertOk()->assertContent('allowed');
});

it('denies an inactive super admin', function () {
    $user = User::factory()->create([
        'is_active' => false,
        'is_super_admin' => true,
    ]);

    Route::get('/test/super-admin', fn () => 'allowed')
        ->middleware('super-admin');

    $response = $this->actingAs($user, 'web')->get('/test/super-admin');

    $response->assertForbidden();
});
