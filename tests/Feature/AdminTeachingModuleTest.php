<?php

use App\Models\TeachingAssignment;
use App\Models\TeachingModule;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('shows a searchable paginated archive with protected file links to super admins', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $teacher = User::factory()->create(['name' => 'Guru Bahasa']);
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Bahasa Indonesia',
        'class_name' => 'XI RPL 1',
    ]);
    $module = TeachingModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'description' => 'Modul semester',
        'file_path' => 'modul-ajar/rencana.pdf',
    ]);

    $this->withoutVite()->actingAs($admin, 'web')
        ->get(route('admin.teaching-modules.index', ['q' => 'Guru Bahasa']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/teaching-modules/index')
            ->where('modules.total', 1)
            ->where('modules.data.0.id', $module->id)
            ->where('modules.data.0.teaching_assignment.subject_name', 'Bahasa Indonesia')
            ->where('modules.data.0.file_url', route('admin.teaching-modules.download', $module))
            ->where('filters.q', 'Guru Bahasa'));
});

it('denies guests and non-admin users access to the archive and its files', function () {
    $assignment = TeachingAssignment::factory()->create();
    $module = TeachingModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'modul-ajar/rencana.pdf',
    ]);

    $this->get(route('admin.teaching-modules.index'))->assertForbidden();
    $this->get(route('admin.teaching-modules.download', $module))->assertForbidden();

    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('admin.teaching-modules.index'))
        ->assertForbidden();
});

it('downloads the stored module file only through the super admin route', function () {
    Storage::fake('public');
    Storage::disk('public')->put('modul-ajar/rencana.pdf', 'module content');
    $assignment = TeachingAssignment::factory()->create();
    $module = TeachingModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'modul-ajar/rencana.pdf',
    ]);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.download', $module))
        ->assertDownload('rencana.pdf');
});

it('returns not found when the stored module file is missing', function () {
    Storage::fake('public');
    $assignment = TeachingAssignment::factory()->create();
    $module = TeachingModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'modul-ajar/missing.pdf',
    ]);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.download', $module))
        ->assertNotFound();
});

it('validates the search query length', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.index', ['q' => str_repeat('a', 101)]))
        ->assertSessionHasErrors('q');
});
