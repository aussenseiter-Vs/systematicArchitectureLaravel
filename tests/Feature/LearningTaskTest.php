<?php

use App\Models\LearningTask;
use App\Models\Role;
use App\Models\Student;
use App\Models\TaskGroup;
use App\Models\TaskGroupMember;
use App\Models\TaskSubmission;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(now()->startOfSecond());
    Storage::fake('local');
    Storage::fake('public');
});

function taskUser(string $role = 'siswa'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());

    return $user;
}

function taskClass(): array
{
    $teacher = taskUser('guru');
    $assignment = TeachingAssignment::factory()->create(['teacher_id' => $teacher->id, 'class_name' => 'X RPL 1']);
    $user = taskUser();
    $student = Student::factory()->create(['user_id' => $user->id, 'class_name' => $assignment->class_name]);

    return [$teacher, $assignment, $user, $student];
}

function taskPayload(array $overrides = []): array
{
    return ['title' => 'Latihan', 'instructions' => 'Jawab pertanyaan.', 'is_open' => true,
        'is_group' => false, 'due_at' => now()->addDay()->toDateTimeString(), ...$overrides];
}

function taskPeer(TeachingAssignment $assignment): Student
{
    return Student::factory()->create(['user_id' => taskUser()->id, 'class_name' => $assignment->class_name]);
}

function taskGroupFor(LearningTask $task, Student $leader, Student $member): TaskGroup
{
    $group = TaskGroup::factory()->create(['learning_task_id' => $task->id, 'leader_id' => $leader->id]);
    foreach ([$leader, $member] as $student) {
        TaskGroupMember::factory()->create(['task_group_id' => $group->id, 'student_id' => $student->id]);
    }

    return $group;
}

it('creates teacher tasks with private attachments and ignores spoofed ownership', function () {
    [$teacher, $assignment] = taskClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.tugas.store', $assignment), taskPayload([
        'teaching_assignment_id' => 999, 'file_path' => '../.env',
        'file' => UploadedFile::fake()->create('instructions.pdf', 2, 'application/pdf'),
    ]))->assertRedirect()->assertSessionHasNoErrors();
    $task = LearningTask::query()->sole();
    expect($task->teaching_assignment_id)->toBe($assignment->id);
    Storage::disk('local')->assertExists($task->file_path);
    Storage::disk('public')->assertMissing($task->file_path);
});

it('requires the correct guard role and teacher ownership for task management', function () {
    [, $assignment] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $this->get(route('lms.guru.tugas.index', $assignment))->assertUnauthorized();
    $this->actingAs(taskUser('guru'), 'pkl')->get(route('lms.guru.tugas.index', $assignment))->assertUnauthorized();
    $this->actingAs(taskUser('guru'), 'lms');
    $this->get(route('lms.guru.tugas.index', $assignment))->assertForbidden();
    $this->get(route('lms.guru.tugas.show', $task))->assertForbidden();
    $this->get(route('lms.tasks.file', $task))->assertForbidden();
    $this->post(route('lms.guru.tugas.store', $assignment), taskPayload())->assertForbidden();
    $this->put(route('lms.guru.tugas.update', $task), taskPayload())->assertForbidden();
    $this->delete(route('lms.guru.tugas.destroy', $task))->assertForbidden();
    foreach (['admin', 'siswa'] as $role) {
        $this->actingAs(taskUser($role), 'lms')->post(route('lms.guru.tugas.store', $assignment), taskPayload())->assertForbidden();
    }
});

it('shows only tasks from the authorized course and paginates them', function () {
    [$teacher, $assignment] = taskClass();
    LearningTask::factory()->count(13)->create(['teaching_assignment_id' => $assignment->id]);
    LearningTask::factory()->create(['title' => 'Foreign task']);
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.tugas.index', $assignment))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('lms/tasks/index')->has('tasks.data', 12)->where('tasks.total', 13)
        ->missing('tasks.data.0.file_path'));
});

it('requires a current active student membership and active source teacher', function (string $state) {
    [$teacher, $assignment, $user, $student] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    match ($state) {
        'moved' => $student->update(['class_name' => 'XI RPL 1']),
        'inactive' => $student->update(['is_active' => false]),
        'teacher-disabled' => $teacher->forceFill(['is_active' => false])->save(),
        'teacher-revoked' => $teacher->roles()->detach(),
        'unlinked' => $student->update(['user_id' => null]),
    };
    $this->actingAs($user, 'lms')->get(route('lms.siswa.tugas.show', $task))->assertForbidden();
    $this->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Spoof'])->assertForbidden();
})->with(['moved', 'inactive', 'teacher-disabled', 'teacher-revoked', 'unlinked']);

it('creates individual submissions without trusting client student group or grade fields', function () {
    [, $assignment, $user, $student] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), [
        'answer' => 'My answer', 'student_id' => 999, 'task_group_id' => 999, 'score' => 100,
    ])->assertRedirect()->assertSessionHasNoErrors();
    $submission = TaskSubmission::query()->sole();
    expect($submission->student_id)->toBe($student->id);
    expect($submission->task_group_id)->toBeNull();
    expect($submission->score)->toBeNull();
    expect($submission->revision)->toBe(1);
});

it('enforces manual opening scheduled start and deadline on submission', function (array $attributes) {
    [, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, ...$attributes]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Too early or late'])
        ->assertSessionHasErrors('answer');
    $this->assertDatabaseCount('task_submissions', 0);
})->with([
    [['is_open' => false]],
    [['opens_at' => now()->addDay()->toDateTimeString(), 'due_at' => now()->addDays(2)->toDateTimeString()]],
    [['due_at' => now()->subDay()->toDateTimeString()]],
]);

it('accepts at the exact deadline and rejects after it', function () {
    [, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'due_at' => now()]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'On time'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->travel(1)->seconds();
    $this->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Late'])->assertSessionHasErrors('answer');
    expect(TaskSubmission::query()->sole()->answer)->toBe('On time');
});

it('requires a real answer and rejects unsafe answer links or files', function (array $payload, string $field) {
    [, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), $payload)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('task_submissions', 0);
})->with([
    [[], 'answer'], [['link_url' => 'javascript:alert(1)'], 'link_url'],
    [['answer' => str_repeat('a', 10001)], 'answer'],
]);

it('forms groups only from active ungrouped students in the same class including the leader', function () {
    [, $assignment, $user, $student] = taskClass();
    $peer = taskPeer($assignment);
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.groups', $task), ['name' => 'Tim A', 'members' => [$peer->id]])
        ->assertRedirect()->assertSessionHasNoErrors();
    $group = TaskGroup::query()->sole();
    expect($group->leader_id)->toBe($student->id);
    expect($group->members()->pluck('student_id')->sort()->values()->all())->toBe(collect([$student->id, $peer->id])->sort()->values()->all());
    $this->post(route('lms.siswa.tugas.groups', $task), ['name' => 'Duplicate', 'members' => [$peer->id]])->assertSessionHasErrors('members');
    $this->assertDatabaseCount('task_groups', 1);
});

it('rejects forged or ineligible group memberships transactionally', function (string $state) {
    [, $assignment, $user, $student] = taskClass();
    $peer = taskPeer($assignment);
    match ($state) {
        'foreign' => $peer->update(['class_name' => 'XI RPL 1']),
        'inactive' => $peer->update(['is_active' => false]),
        'disabled-user' => $peer->user->forceFill(['is_active' => false])->save(),
        'wrong-role' => $peer->user->roles()->detach(),
        default => null,
    };
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    $ids = $state === 'self' ? [$student->id] : ($state === 'duplicate' ? [$peer->id, $peer->id] : [$peer->id]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.groups', $task), ['name' => 'Invalid', 'members' => $ids])
        ->assertSessionHasErrors();
    $this->assertDatabaseCount('task_groups', 0);
    $this->assertDatabaseCount('task_group_members', 0);
})->with(['foreign', 'inactive', 'disabled-user', 'wrong-role', 'self', 'duplicate']);

it('allows only the group leader to submit and gives every member the same answer and grade', function () {
    [$teacher, $assignment, $user, $student] = taskClass();
    $peer = taskPeer($assignment);
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    $group = taskGroupFor($task, $student, $peer);
    $this->actingAs($peer->user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Not leader'])->assertForbidden();
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), [
        'answer' => 'Shared answer', 'file' => UploadedFile::fake()->create('team.pdf', 1, 'application/pdf'),
    ])->assertRedirect();
    $submission = TaskSubmission::query()->sole();
    expect($submission->task_group_id)->toBe($group->id);
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.grade', $submission), ['score' => 88.5, 'revision' => 1])->assertRedirect();
    foreach ([$user, $peer->user] as $member) {
        $this->actingAs($member, 'lms')->get(route('lms.siswa.tugas.show', $task))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('submissions.data', 1)->where('submissions.data.0.answer', 'Shared answer')
            ->where('submissions.data.0.score', '88.50'));
        $this->get(route('lms.submissions.file', $submission))->assertOk()->assertDownload('team.pdf');
    }
    $this->actingAs(taskPeer($assignment)->user, 'lms')->get(route('lms.submissions.file', $submission))->assertForbidden();
    $this->assertDatabaseCount('task_submissions', 1);
});

it('blocks group submission after a member has moved away', function () {
    [, $assignment, $user, $student] = taskClass();
    $peer = taskPeer($assignment);
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    taskGroupFor($task, $student, $peer);
    $peer->update(['class_name' => 'XI RPL 1']);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Invalid group'])->assertSessionHasErrors('answer');
    $this->assertDatabaseCount('task_submissions', 0);
});

it('does not let students see other individual answers or private submission attachments', function () {
    [, $assignment, $user, $student] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    TaskSubmission::factory()->create(['learning_task_id' => $task->id, 'student_id' => $student->id, 'answer' => 'Mine']);
    $other = TaskSubmission::factory()->create(['learning_task_id' => $task->id, 'student_id' => taskPeer($assignment)->id, 'answer' => 'Secret']);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.tugas.show', $task))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('submissions.data', 1)->where('submissions.data.0.answer', 'Mine')->missing('submissions.data.0.file_path'));
    $this->get(route('lms.submissions.file', $other))->assertForbidden();
    $this->put(route('lms.guru.tugas.grade', $other), ['score' => 100, 'revision' => 1])->assertForbidden();
});

it('resubmission increments revision clears grades and rejects stale grading', function () {
    [$teacher, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), [
        'file' => UploadedFile::fake()->create('answer.pdf', 1, 'application/pdf'),
    ])->assertRedirect();
    $submission = TaskSubmission::query()->sole();
    $old = $submission->file_path;
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.grade', $submission), ['score' => 0, 'revision' => 1, 'feedback' => 'Try again'])->assertRedirect();
    expect($submission->refresh()->score)->toBe('0.00');
    expect($submission->graded_by)->toBe($teacher->id);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'New answer'])->assertRedirect();
    expect($submission->refresh()->revision)->toBe(2);
    expect($submission->score)->toBeNull();
    expect($submission->feedback)->toBeNull();
    expect($submission->graded_by)->toBeNull();
    Storage::disk('local')->assertMissing($old);
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.grade', $submission), ['score' => 90, 'revision' => 1])->assertSessionHasErrors('revision');
    $this->put(route('lms.guru.tugas.grade', $submission), ['score' => 90, 'revision' => 2])->assertRedirect()->assertSessionHasNoErrors();
});

it('validates grading range and restricts grading to the assigned teacher', function (mixed $score) {
    [$teacher, $assignment, $user, $student] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $submission = TaskSubmission::factory()->create(['learning_task_id' => $task->id, 'student_id' => $student->id]);
    $this->actingAs(taskUser('guru'), 'lms')->put(route('lms.guru.tugas.grade', $submission), ['score' => 90, 'revision' => 1])->assertForbidden();
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.grade', $submission), ['score' => $score, 'revision' => 1])->assertSessionHasErrors('score');
})->with([-1, 101, 'invalid', 99.999]);

it('serves attachments only through authorized non-cacheable downloads and cleans them when deleting the task', function () {
    [$teacher, $assignment, $user] = taskClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.tugas.store', $assignment), taskPayload([
        'file' => UploadedFile::fake()->create('instructions.pdf', 1, 'application/pdf'),
    ]))->assertRedirect();
    $task = LearningTask::query()->sole();
    $this->actingAs($user, 'lms')->get(route('lms.tasks.file', $task))->assertOk()->assertDownload('instructions.pdf');
    $this->post(route('lms.siswa.tugas.submit', $task), ['file' => UploadedFile::fake()->create('answer.pdf', 1, 'application/pdf')])->assertRedirect();
    $submission = TaskSubmission::query()->sole();
    $response = $this->get(route('lms.submissions.file', $submission));
    $response->assertOk()->assertDownload('answer.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
    $this->actingAs($teacher, 'lms')->delete(route('lms.guru.tugas.destroy', $task))->assertRedirect();
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->assertDatabaseCount('task_submissions', 0);
});

it('rejects unsafe attachments without saving artifacts', function (string $name, string $mime, int $size) {
    [$teacher, $assignment] = taskClass();
    $this->actingAs($teacher, 'lms')->post(route('lms.guru.tugas.store', $assignment), taskPayload([
        'file' => UploadedFile::fake()->create($name, $size, $mime),
    ]))->assertSessionHasErrors('file');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([['shell.php', 'application/pdf', 1], ['page.html', 'text/html', 1], ['large.pdf', 'application/pdf', 10241]]);

it('prevents task type changes after a group exists and validates schedule dates', function () {
    [$teacher, $assignment, , $student] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    taskGroupFor($task, $student, taskPeer($assignment));
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.update', $task), taskPayload())->assertSessionHasErrors('is_group');
    $this->post(route('lms.guru.tugas.store', $assignment), taskPayload(['opens_at' => now()->addDays(2)->toDateTimeString()]))->assertSessionHasErrors('due_at');
});

it('cleans newly uploaded answers if persistence fails without replacing the old submission', function () {
    [, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Original'])->assertRedirect();
    TaskSubmission::updating(fn () => throw new RuntimeException('Simulated failure.'));
    try {
        $this->post(route('lms.siswa.tugas.submit', $task), ['file' => UploadedFile::fake()->create('new.pdf', 1, 'application/pdf')])->assertServerError();
        expect(Storage::disk('local')->allFiles())->toBeEmpty();
        expect(TaskSubmission::query()->sole()->answer)->toBe('Original');
    } finally {
        TaskSubmission::flushEventListeners();
    }
});

it('opens at the scheduled boundary and respects teacher closure updates', function () {
    [$teacher, $assignment, $user] = taskClass();
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id,
        'opens_at' => now()->addHour(), 'due_at' => now()->addHours(2)]);
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Early'])->assertSessionHasErrors('answer');
    $this->travel(1)->hours();
    $this->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Open'])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($teacher, 'lms')->put(route('lms.guru.tugas.update', $task), taskPayload(['is_open' => false]))->assertRedirect();
    $this->actingAs($user, 'lms')->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'Closed'])->assertSessionHasErrors('answer');
    expect(TaskSubmission::query()->sole()->answer)->toBe('Open');
});

it('returns useful empty lists and prevents leaderless group submissions', function () {
    [$teacher, $assignment, $user] = taskClass();
    $this->actingAs($teacher, 'lms')->get(route('lms.guru.tugas.index', $assignment))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('tasks.data', 0));
    $task = LearningTask::factory()->create(['teaching_assignment_id' => $assignment->id, 'is_group' => true]);
    $this->actingAs($user, 'lms')->get(route('lms.siswa.tugas.show', $task))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('submissions.data', 0)->has('groups', 0)->where('canSubmit', false));
    $this->post(route('lms.siswa.tugas.submit', $task), ['answer' => 'No group'])->assertForbidden();
});

it('cleans task uploads when metadata cannot be saved', function () {
    [$teacher, $assignment] = taskClass();
    LearningTask::saving(fn () => throw new RuntimeException('Simulated task failure.'));
    try {
        $this->actingAs($teacher, 'lms')->post(route('lms.guru.tugas.store', $assignment), taskPayload([
            'file' => UploadedFile::fake()->create('task.pdf', 1, 'application/pdf'),
        ]))->assertServerError();
        expect(Storage::disk('local')->allFiles())->toBeEmpty();
        $this->assertDatabaseCount('learning_tasks', 0);
    } finally {
        LearningTask::flushEventListeners();
    }
});
