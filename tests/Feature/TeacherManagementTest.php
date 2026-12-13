<?php

use App\Models\Role;
use App\Models\TeachingAssignment;
use App\Models\User;

it('lists teachers for a super admin', function () {
    $teacher = User::factory()->create();
    $teacher->roles()->attach(Role::where('kode', 'guru')->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    $response = $this->actingAs(User::factory()->create(['is_super_admin' => true]))->get('/admin/teachers');

    $response->assertOk()->assertInertia(fn ($page) => $page->component('admin/teachers/index')->where('teachers.0.id', $teacher->id));
});

it('creates a teacher and assigns teaching and homeroom duties', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $teacher = User::factory()->create();
    $teacher->roles()->attach(Role::where('kode', 'guru')->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    $this->actingAs($admin)->post('/admin/teachers/'.$teacher->id.'/assignments', [
        'subject_name' => 'Matematika', 'class_name' => 'X RPL 1', 'academic_year' => '2026/2027', 'semester' => 'Ganjil',
    ])->assertRedirect('/admin/teachers');
    $this->actingAs($admin)->post('/admin/teachers/'.$teacher->id.'/homeroom', [
        'class_name' => 'X RPL 1', 'academic_year' => '2026/2027', 'semester' => 'Ganjil',
    ])->assertRedirect('/admin/teachers');

    expect(TeachingAssignment::query()->where('teacher_id', $teacher->id)->exists())->toBeTrue();
    $this->assertDatabaseHas('homeroom_assignments', ['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
});

it('forbids regular users from managing teachers', function () {
    $response = $this->actingAs(User::factory()->create())->get('/admin/teachers');

    $response->assertForbidden();
});
