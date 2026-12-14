<?php

use App\Models\LearningMaterial;
use App\Models\MaterialCompletion;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->freezeTime();
    Storage::fake('local');
    Storage::fake('public');
});

function materialUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    return $user;
}

function materialClass(): array
{
    $teacher = materialUser('guru');
    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id, 'class_name' => 'X RPL 1', 'subject_name' => 'Matematika',
    ]);
    $studentUser = materialUser('siswa');
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'class_name' => $assignment->class_name]);

    return [$teacher, $assignment, $studentUser, $student];
}

function attachedMaterial(TeachingAssignment $assignment, array $attributes = []): LearningMaterial
{
    $path = 'learning-materials/'.$assignment->id.'/lesson.pdf';
    Storage::disk('local')->put($path, 'private content');

    return LearningMaterial::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'file_path' => $path, 'original_filename' => 'lesson.pdf', ...$attributes,
    ]);
}

it('creates private material uploads without trusting client ownership or file paths', function () {
    [$teacher, $assignment] = materialClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.store', $assignment), [
        'title' => 'Aljabar', 'access_mode' => 'free',
        'file' => UploadedFile::fake()->create('lesson.pdf', 5, 'application/pdf'),
        'file_path' => '../.env', 'teaching_assignment_id' => 999,
    ])->assertRedirectToRoute('lms.guru.materi.index', $assignment)->assertSessionHasNoErrors();

    $material = LearningMaterial::query()->sole();
    expect($material->teaching_assignment_id)->toBe($assignment->id);
    expect($material->file_path)->toStartWith('learning-materials/'.$assignment->id.'/');
    Storage::disk('local')->assertExists($material->file_path);
    Storage::disk('public')->assertMissing($material->file_path);
});

it('does not expose filesystem paths in teacher or student props', function () {
    [$teacher, $assignment, $studentUser] = materialClass();
    attachedMaterial($assignment);
    foreach ([[$teacher, 'lms.guru.materi.index'], [$studentUser, 'lms.siswa.materi.index']] as [$user, $route]) {
        $this->actingAs($user, 'lms')->get(route($route, $assignment))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('lms/materials/index')->where('materials.data.0.hasFile', true)
            ->missing('materials.data.0.file_path')->missing('materials.data.0.original_filename'));
    }
});

it('renders empty material lists for authorized teachers and students', function (bool $teacherView) {
    [$teacher, $assignment, $studentUser] = materialClass();
    $this->actingAs($teacherView ? $teacher : $studentUser, 'lms')
        ->get(route($teacherView ? 'lms.guru.materi.index' : 'lms.siswa.materi.index', $assignment))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('materials.data', 0));
})->with([true, false]);

it('denies other teachers from browsing modifying or deleting private materials', function () {
    [, $assignment] = materialClass();
    $material = attachedMaterial($assignment);
    $this->actingAs(materialUser('guru'), 'lms');
    $this->get(route('lms.guru.materi.index', $assignment))->assertForbidden();
    $this->post(route('lms.guru.materi.store', $assignment), [])->assertForbidden();
    $this->put(route('lms.guru.materi.update', $material), [])->assertForbidden();
    $this->delete(route('lms.guru.materi.destroy', $material))->assertForbidden();
    $this->get(route('lms.materials.file', $material))->assertForbidden();
    Storage::disk('local')->assertExists($material->file_path);
    $this->assertModelExists($material);
});

it('requires LMS identity and does not elevate admin or student roles to teacher management', function () {
    [, $assignment] = materialClass();
    $this->get(route('lms.guru.materi.index', $assignment))->assertUnauthorized();
    $this->actingAs(materialUser('guru'), 'pkl')->get(route('lms.guru.materi.index', $assignment))->assertUnauthorized();
    foreach (['admin', 'siswa'] as $role) {
        $this->actingAs(materialUser($role), 'lms')->post(route('lms.guru.materi.store', $assignment), [])->assertForbidden();
    }
});

it('authorizes downloads and forces safe private attachment headers', function () {
    [, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment);
    $response = $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material));
    $response->assertOk()->assertDownload('lesson.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Type', 'application/octet-stream');
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    expect($response->streamedContent())->toBe('private content');
});

it('does not serve private attachments to guests through either file route or unsigned storage URLs', function () {
    [, $assignment] = materialClass();
    $material = attachedMaterial($assignment);
    $this->get(route('lms.materials.file', $material))->assertUnauthorized();
    $this->get('/storage/'.$material->file_path)->assertForbidden();
});

it('revokes file access when the student account is disabled or loses its LMS role', function () {
    [, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment);
    $studentUser->forceFill(['is_active' => false])->save();
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertUnauthorized();
    $studentUser->forceFill(['is_active' => true])->save();
    $studentUser->roles()->detach();
    $this->get(route('lms.materials.file', $material))->assertForbidden();
});

it('hides locked contents and rejects direct download and completion requests', function (array $attributes) {
    [, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment, [
        'description' => 'Secret description', 'link_url' => 'https://example.test/secret', ...$attributes,
    ]);
    $this->actingAs($studentUser, 'lms')->get(route('lms.siswa.materi.index', $assignment))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('materials.data.0.description', null)->where('materials.data.0.linkUrl', null)
            ->where('materials.data.0.hasFile', false)
            ->where('materials.data.0.lockReason', fn ($reason) => is_string($reason)));
    $this->get(route('lms.materials.file', $material))->assertForbidden();
    $this->post(route('lms.siswa.materi.complete', $material))->assertForbidden();
    $this->assertDatabaseCount('material_completions', 0);
})->with([
    'manual' => [['access_mode' => 'manual', 'manually_open' => false]],
    'scheduled' => [['access_mode' => 'scheduled', 'opens_at' => now()->addDay()->toDateTimeString()]],
    'missing schedule fails closed' => [['access_mode' => 'scheduled', 'opens_at' => null]],
]);

it('unlocks sequential material only after the actual students predecessor is completed', function () {
    [, $assignment, $studentUser, $student] = materialClass();
    $first = LearningMaterial::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $second = attachedMaterial($assignment, ['access_mode' => 'sequential']);
    $otherStudent = Student::factory()->create();
    MaterialCompletion::factory()->create(['learning_material_id' => $first->id, 'student_id' => $otherStudent->id]);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $second))->assertForbidden();
    $this->post(route('lms.siswa.materi.complete', $first), ['student_id' => $otherStudent->id])->assertRedirect();
    $this->get(route('lms.materials.file', $second))->assertOk();
    $this->post(route('lms.siswa.materi.complete', $second))->assertRedirect();
    $this->post(route('lms.siswa.materi.complete', $second))->assertRedirect();
    expect(MaterialCompletion::query()->where('learning_material_id', $second->id)->where('student_id', $student->id)->count())->toBe(1);
});

it('allows the first sequential material without a prerequisite', function () {
    [, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment, ['access_mode' => 'sequential']);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertOk();
});

it('opens scheduled material at the exact application-time boundary', function () {
    [, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment, ['access_mode' => 'scheduled', 'opens_at' => now()->addHour()]);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertForbidden();
    $this->travel(1)->hours();
    $this->get(route('lms.materials.file', $material))->assertOk();
});

it('lets the owner open and relock a material even after a student completed it', function () {
    [$teacher, $assignment, $studentUser] = materialClass();
    $material = attachedMaterial($assignment, ['access_mode' => 'manual']);
    $payload = ['title' => 'Manual', 'access_mode' => 'manual', 'manually_open' => true];
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.materi.update', $material), $payload)->assertRedirect();
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertOk();
    $this->post(route('lms.siswa.materi.complete', $material))->assertRedirect();
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.materi.update', $material), [...$payload, 'manually_open' => false])->assertRedirect();
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertForbidden();
});

it('limits cross-class sharing to matching subjects years and semesters and keeps it read-only', function () {
    [$teacher, $assignment, $studentUser] = materialClass();
    $otherTeacher = materialUser('guru');
    $source = TeachingAssignment::factory()->create([
        'teacher_id' => $otherTeacher->id, 'class_name' => 'XI RPL 1', 'subject_name' => $assignment->subject_name,
    ]);
    $global = attachedMaterial($source, ['is_global' => true]);
    $private = LearningMaterial::factory()->create(['teaching_assignment_id' => $source->id]);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $global))->assertOk();
    $this->get(route('lms.materials.file', $private))->assertForbidden();
    $this->get(route('lms.siswa.materi.index', $source))->assertForbidden();
    $this->get(route('lms.siswa.materi.index', $assignment))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('materials.data', 1)->where('materials.data.0.id', $global->id));
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.materi.index', $assignment))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('materials.data.0.canManage', false));
    $this->get(route('lms.materials.file', $global))->assertOk();
    $this->put(route('lms.guru.materi.update', $global), [])->assertForbidden();
    foreach ([
        ['subject_name' => 'Fisika'], ['academic_year' => '2020/2021'],
        ['semester' => $assignment->semester === 'Ganjil' ? 'Genap' : 'Ganjil'],
    ] as $difference) {
        $source->update([...$assignment->only(['subject_name', 'academic_year', 'semester']), ...$difference]);
        $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $global))->assertForbidden();
    }
});

it('does not allow sharing to bypass student access locks', function () {
    [, $assignment, $studentUser] = materialClass();
    $source = TeachingAssignment::factory()->create(['teacher_id' => materialUser('guru')->id,
        'class_name' => 'XI RPL 1', 'subject_name' => $assignment->subject_name]);
    $material = attachedMaterial($source, ['is_global' => true, 'access_mode' => 'manual']);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertForbidden();
});

it('rechecks current class membership and source teacher access on every download', function () {
    [$teacher, $assignment, $studentUser, $student] = materialClass();
    $material = attachedMaterial($assignment);
    $this->actingAs($studentUser, 'lms')->get(route('lms.materials.file', $material))->assertOk();
    $student->update(['class_name' => 'XI RPL 1']);
    $this->get(route('lms.materials.file', $material))->assertForbidden();
    $student->update(['class_name' => $assignment->class_name]);
    $teacher->forceFill(['is_active' => false])->save();
    $this->get(route('lms.materials.file', $material))->assertForbidden();
    $teacher->forceFill(['is_active' => true])->save();
    $teacher->roles()->detach();
    $this->get(route('lms.materials.file', $material))->assertForbidden();
});

it('rejects missing inactive or unassigned student memberships', function (string $state) {
    [, $assignment] = materialClass();
    $user = materialUser('siswa');
    if ($state !== 'missing') {
        Student::factory()->create([
            'user_id' => $user->id, 'is_active' => $state !== 'inactive',
            'class_name' => $state === 'unassigned' ? null : $assignment->class_name,
        ]);
    }
    $material = attachedMaterial($assignment);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.materi.index', $assignment))->assertForbidden();
    $this->get(route('lms.materials.file', $material))->assertForbidden();
})->with(['missing', 'inactive', 'unassigned']);

it('replaces removes and deletes private attachments without orphaning the old file', function () {
    [$teacher, $assignment] = materialClass();
    $material = attachedMaterial($assignment);
    $old = $material->file_path;
    $payload = ['title' => 'Updated', 'access_mode' => 'free'];
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.update', $material), [
        ...$payload, '_method' => 'PUT', 'file' => UploadedFile::fake()->create('new.pdf', 3, 'application/pdf'),
    ])->assertRedirect();
    Storage::disk('local')->assertMissing($old);
    $new = $material->refresh()->file_path;
    Storage::disk('local')->assertExists($new);
    $this->put(route('lms.guru.materi.update', $material), [...$payload, 'remove_file' => true])->assertRedirect();
    Storage::disk('local')->assertMissing($new);
    expect($material->refresh()->file_path)->toBeNull();
    $material = attachedMaterial($assignment);
    MaterialCompletion::factory()->create(['learning_material_id' => $material->id]);
    $this->delete(route('lms.guru.materi.destroy', $material))->assertRedirect();
    Storage::disk('local')->assertMissing($material->file_path);
    $this->assertModelMissing($material);
    $this->assertDatabaseCount('material_completions', 0);
});

it('cleans up a new upload when persistence fails', function () {
    [$teacher, $assignment] = materialClass();
    LearningMaterial::saving(fn () => throw new RuntimeException('Simulated persistence failure.'));
    try {
        $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.store', $assignment), [
            'title' => 'Failure', 'access_mode' => 'free',
            'file' => UploadedFile::fake()->create('new.pdf', 3, 'application/pdf'),
        ])->assertServerError();
        expect(Storage::disk('local')->allFiles())->toBeEmpty();
        $this->assertDatabaseCount('learning_materials', 0);
    } finally {
        LearningMaterial::flushEventListeners();
    }
});

it('keeps the old attachment and metadata when a replacement fails to persist', function () {
    [$teacher, $assignment] = materialClass();
    $material = attachedMaterial($assignment, ['title' => 'Original']);
    $old = $material->file_path;
    LearningMaterial::updating(fn () => throw new RuntimeException('Simulated replacement failure.'));
    try {
        $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.update', $material), [
            '_method' => 'PUT', 'title' => 'Replacement', 'access_mode' => 'free',
            'file' => UploadedFile::fake()->create('new.pdf', 3, 'application/pdf'),
        ])->assertServerError();
        expect(Storage::disk('local')->allFiles())->toBe([$old]);
        expect($material->refresh()->title)->toBe('Original');
        expect($material->file_path)->toBe($old);
    } finally {
        LearningMaterial::flushEventListeners();
    }
});

it('rejects dangerous or oversized attachments before storing anything', function (string $name, string $mime, int $size) {
    [$teacher, $assignment] = materialClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.store', $assignment), [
        'title' => 'Unsafe', 'access_mode' => 'free', 'file' => UploadedFile::fake()->create($name, $size, $mime),
    ])->assertSessionHasErrors('file');
    $this->assertDatabaseCount('learning_materials', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    ['shell.php', 'application/pdf', 1], ['page.html', 'text/html', 1],
    ['image.svg', 'image/svg+xml', 1], ['large.pdf', 'application/pdf', 10241],
]);

it('validates metadata links and access controls', function (array $overrides, string $field) {
    [$teacher, $assignment] = materialClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.materi.store', $assignment), [
        'title' => 'Valid', 'access_mode' => 'free', ...$overrides,
    ])->assertSessionHasErrors($field);
})->with([
    [['title' => ''], 'title'], [['title' => str_repeat('a', 256)], 'title'],
    [['link_url' => 'javascript:alert(1)'], 'link_url'],
    [['access_mode' => 'scheduled'], 'opens_at'],
    [['access_mode' => 'unknown'], 'access_mode'],
    [['is_global' => 'invalid'], 'is_global'],
]);

it('returns 404 for missing files or invalid stored paths without reading outside the material namespace', function (string $path) {
    [$teacher, $assignment] = materialClass();
    $material = LearningMaterial::factory()->create(['teaching_assignment_id' => $assignment->id, 'file_path' => $path]);
    Storage::disk('local')->put('private-secret.txt', 'never serve this');
    $this->actingAs($teacher, 'lms')->get(route('lms.materials.file', $material))->assertNotFound();
})->with(['../.env', 'private-secret.txt', 'learning-materials/1/missing.pdf', 'learning-materials/1/../private-secret.txt']);

it('paginates sequential materials without per-item completion queries', function () {
    [, $assignment, $studentUser] = materialClass();
    LearningMaterial::factory()->count(13)->create(['teaching_assignment_id' => $assignment->id, 'access_mode' => 'sequential']);
    $this->actingAs($studentUser, 'lms');
    DB::enableQueryLog();
    $response = $this->get(route('lms.siswa.materi.index', $assignment));
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('materials.data', 12)->where('materials.total', 13)
        ->where('materials.data.0.lockReason', null)
        ->where('materials.data.1.lockReason', 'Selesaikan materi sebelumnya terlebih dahulu.'));
    expect($queries)->toBeLessThan(15);
});
