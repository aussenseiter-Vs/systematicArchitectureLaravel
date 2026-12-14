<?php

use App\Models\LessonPlanModule;
use App\Models\Role;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
});

it('shows a searchable paginated archive with protected file links to super admins', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $teacher = User::factory()->create(['name' => 'Guru Bahasa']);
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'Bahasa Indonesia',
        'class_name' => 'XI RPL 1',
    ]);
    $module = LessonPlanModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'description' => 'Modul semester',
        'file_path' => 'lesson-plan-modules/rencana.pdf',
        'original_filename' => 'rencana.pdf',
        'uploaded_by' => $teacher->id,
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
    $module = LessonPlanModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'lesson-plan-modules/rencana.pdf',
        'original_filename' => 'rencana.pdf',
        'uploaded_by' => $assignment->teacher_id,
    ]);

    $this->get(route('admin.teaching-modules.index'))->assertForbidden();
    $this->get(route('admin.teaching-modules.download', $module))->assertForbidden();

    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('admin.teaching-modules.index'))
        ->assertForbidden();
});

it('downloads the stored module file only through the super admin route', function () {
    Storage::fake('local');
    Storage::disk('local')->put('lesson-plan-modules/rencana.pdf', 'module content');
    $assignment = TeachingAssignment::factory()->create();
    $module = LessonPlanModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'lesson-plan-modules/rencana.pdf',
        'original_filename' => 'rencana.pdf',
        'uploaded_by' => $assignment->teacher_id,
    ]);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.download', $module))
        ->assertDownload('rencana.pdf');
});

it('returns not found when the stored module file is missing', function () {
    Storage::fake('local');
    $assignment = TeachingAssignment::factory()->create();
    $module = LessonPlanModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'lesson-plan-modules/missing.pdf',
        'original_filename' => 'missing.pdf',
        'uploaded_by' => $assignment->teacher_id,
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

function adminArchiveModule(array $attributes = []): LessonPlanModule
{
    $assignment = TeachingAssignment::factory()->create();

    return LessonPlanModule::create([
        'teaching_assignment_id' => $assignment->id,
        'title' => 'Rencana Pembelajaran',
        'file_path' => 'lesson-plan-modules/rencana.pdf',
        'original_filename' => 'rencana.pdf',
        'uploaded_by' => $assignment->teacher_id,
        ...$attributes,
    ]);
}

it('monitors and downloads an actual teacher upload from the private canonical archive', function () {
    Storage::fake('local');
    Storage::fake('public');
    $teacher = User::factory()->create();
    $teacher->roles()->attach(Role::query()->where('kode', 'guru')
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());
    $assignment = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id]);
    $content = "%PDF-1.4\nteacher lesson plan";
    $this->actingAs($teacher, 'lms')
        ->post(route('lms.teacher.lesson-plans.store', $assignment), [
            'title' => 'Unggahan guru',
            'description' => 'Arsip yang sama untuk guru dan admin',
            'file' => UploadedFile::fake()->createWithContent('Rencana Guru.pdf', $content),
        ])->assertSessionHasNoErrors()->assertRedirect();
    $module = LessonPlanModule::query()->sole();
    Storage::disk('local')->assertExists($module->file_path);
    Storage::disk('public')->assertMissing($module->file_path);
    expect(Schema::hasTable('teaching_modules'))->toBeFalse();
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('modules.data', 1)->where('modules.data.0.id', $module->id)
        ->where('modules.data.0.title', 'Unggahan guru')
        ->missing('modules.data.0.file_path')->missing('modules.data.0.original_filename')
        ->missing('modules.data.0.uploaded_by')
        ->missing('modules.data.0.teaching_assignment.teacher.email'));
    $this->get(route('admin.teaching-modules.download', $module))
        ->assertDownload('Rencana Guru.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertStreamedContent($content);

    $this->delete(route('lms.teacher.lesson-plans.destroy', $module))
        ->assertRedirect();
    $this->get(route('admin.teaching-modules.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('modules.data', 0));
    $this->get(route('admin.teaching-modules.download', $module))->assertNotFound();
});

it('denies inactive super admins and ordinary module accounts at both archive routes', function (string $role, bool $inactiveAdmin) {
    $module = adminArchiveModule();
    $user = User::factory()->create([
        'is_super_admin' => $inactiveAdmin,
        'is_active' => ! $inactiveAdmin,
    ]);
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());
    $this->actingAs($user, 'lms')->get(route('admin.teaching-modules.index'))->assertForbidden();
    $this->get(route('admin.teaching-modules.download', $module))->assertForbidden();
})->with([['guru', false], ['siswa', false], ['admin', false], ['guru', true]]);

it('does not serve unrelated private files or traversal paths', function (string $path) {
    Storage::fake('local');
    Storage::disk('local')->put('secrets.pdf', 'not a lesson plan');
    $module = adminArchiveModule(['file_path' => $path]);
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.download', $module))->assertNotFound();
})->with(['secrets.pdf', 'lesson-plan-modules/../secrets.pdf', '/lesson-plan-modules/rencana.pdf']);

it('does not fall back to a publicly stored file with the same path', function () {
    Storage::fake('local');
    Storage::fake('public');
    $module = adminArchiveModule();
    Storage::disk('public')->put($module->file_path, 'public copy');
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.download', $module))->assertNotFound();
});

it('paginates and searches the canonical archive without per-module queries', function () {
    $assignment = TeachingAssignment::factory()->create();
    foreach (range(1, 21) as $index) {
        adminArchiveModule([
            'teaching_assignment_id' => $assignment->id, 'title' => 'Kurikulum '.$index,
        ]);
    }
    adminArchiveModule(['title' => 'Tidak cocok']);
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web');
    DB::enableQueryLog();
    $this->get(route('admin.teaching-modules.index', ['q' => 'Kurikulum']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('modules.total', 21)->has('modules.data', 20)
            ->where('modules.next_page_url', fn (string $url) => str_contains($url, 'q=Kurikulum')));
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queries)->toBeLessThan(10);
    $this->get(route('admin.teaching-modules.index', ['q' => 'Kurikulum', 'page' => 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('modules.data', 1));
});

it('rejects nested search values and shows empty archive state', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web')
        ->get(route('admin.teaching-modules.index', ['q' => ['invalid']]))
        ->assertSessionHasErrors('q');
    $this->get(route('admin.teaching-modules.index'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('modules.data', 0));
});
