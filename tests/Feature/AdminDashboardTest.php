<?php

use App\Models\User;

it('renders the dashboard for an active super admin', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    $response = $this->actingAs($user)->get('/admin/dashboard');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/dashboard')
            ->where('statistics.totalUsers', 1)
            ->where('statistics.activeUsers', 1)
            ->where('statistics.modules', 3));
});

it('forbids a regular user from opening the dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/admin/dashboard');

    $response->assertForbidden();
});

it('forbids an inactive super admin from opening the dashboard', function () {
    $user = User::factory()->create([
        'is_active' => false,
        'is_super_admin' => true,
    ]);

    $response = $this->actingAs($user)->get('/admin/dashboard');

    $response->assertForbidden();
});
