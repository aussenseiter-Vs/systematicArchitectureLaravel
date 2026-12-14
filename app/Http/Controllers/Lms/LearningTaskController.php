<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\TaskWriteRequest;
use App\Models\LearningTask;
use App\Models\Student;
use App\Models\TaskGroup;
use App\Models\TaskGroupMember;
use App\Models\TaskSubmission;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LearningTaskController extends Controller
{
    public function teacherIndex(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::forUser($this->user())->authorize('create', [LearningTask::class, $assignment]);

        return $this->index($request, $assignment, true);
    }

    public function studentIndex(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::forUser($this->user())->authorize('study', [LearningTask::class, $assignment]);

        return $this->index($request, $assignment, false);
    }

    private function index(Request $request, TeachingAssignment $assignment, bool $teacher): Response
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $tasks = LearningTask::query()->where('teaching_assignment_id', $assignment->id)
            ->orderByDesc('due_at')->orderByDesc('id')->paginate(12)->withQueryString()
            ->through(fn (LearningTask $task): array => $this->taskData($task));

        return Inertia::render('lms/tasks/index', [
            'assignment' => $assignment->only(['id', 'subject_name', 'class_name', 'academic_year', 'semester']),
            'tasks' => $tasks, 'isTeacher' => $teacher,
            'auth' => ['user' => $this->user()->only(['id', 'name', 'email'])],
        ]);
    }

    public function teacherShow(Request $request, LearningTask $task): Response
    {
        Gate::forUser($this->user())->authorize('update', $task);

        return $this->show($request, $task, true);
    }

    public function studentShow(Request $request, LearningTask $task): Response
    {
        Gate::forUser($this->user())->authorize('study', [LearningTask::class, $task->teachingAssignment]);

        return $this->show($request, $task, false);
    }

    private function show(Request $request, LearningTask $task, bool $teacher): Response
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $student = $teacher ? null : $this->user()->student()->where('is_active', true)->firstOrFail();
        $groups = $task->groups()->with('members.student:id,name')
            ->when($student !== null, fn (Builder $query) => $query->whereHas('members', fn (Builder $members) => $members->where('student_id', $student->id)))
            ->get();
        $group = $groups->first();
        $submissions = $task->submissions()->with('student:id,name', 'group:id,name')
            ->when($student !== null, fn (Builder $query) => $query->where(fn (Builder $own) => $own
                ->where('student_id', $student->id)
                ->when($group !== null, fn (Builder $shared) => $shared->orWhere('task_group_id', $group->id))))
            ->orderBy('id')->paginate(25)->withQueryString()
            ->through(fn (TaskSubmission $submission): array => $this->submissionData($submission));

        return Inertia::render('lms/tasks/show', [
            'task' => $this->taskData($task),
            'assignment' => $task->teachingAssignment->only(['id', 'subject_name', 'class_name']),
            'isTeacher' => $teacher, 'submissions' => $submissions,
            'groups' => $groups->map(fn (TaskGroup $item): array => [
                'id' => $item->id, 'name' => $item->name,
                'members' => $item->members->map(fn (TaskGroupMember $member): array => [
                    'id' => $member->student_id, 'name' => $member->student->name,
                ]),
            ]),
            'canSubmit' => ! $teacher && Gate::forUser($this->user())->allows('submit', $task) && $task->closedReason() === null,
            'peers' => ! $teacher && $task->is_group && $group === null
                ? $this->eligibleStudents($task->teachingAssignment)->where('id', '!=', $student->id)
                    ->whereNotIn('id', TaskGroupMember::query()->where('learning_task_id', $task->id)->select('student_id'))
                    ->orderBy('name')->get(['id', 'name']) : [],
            'auth' => ['user' => $this->user()->only(['id', 'name', 'email'])],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(TaskWriteRequest $request, TeachingAssignment $assignment): RedirectResponse
    {
        $task = new LearningTask(['teaching_assignment_id' => $assignment->id]);
        $this->saveTask($request, $task);

        return to_route('lms.guru.tugas.show', $task)->with('status', 'Tugas dibuat.');
    }

    public function update(TaskWriteRequest $request, LearningTask $task): RedirectResponse
    {
        $this->saveTask($request, $task);

        return to_route('lms.guru.tugas.show', $task)->with('status', 'Tugas diperbarui.');
    }

    private function saveTask(TaskWriteRequest $request, LearningTask $task): void
    {
        $upload = $this->upload($request, 'instructions/'.$task->teaching_assignment_id);
        try {
            $old = DB::transaction(function () use ($request, $task, $upload): ?string {
                $assignment = TeachingAssignment::query()->whereKey($task->teaching_assignment_id)->lockForUpdate()->firstOrFail();
                Gate::forUser($this->user())->authorize('create', [LearningTask::class, $assignment]);
                if ($task->exists) {
                    LearningTask::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
                    $task->refresh();
                    if ($task->is_group !== $request->boolean('is_group') && ($task->groups()->exists() || $task->submissions()->exists())) {
                        throw ValidationException::withMessages(['is_group' => 'Jenis tugas tidak dapat diganti setelah ada kelompok atau jawaban.']);
                    }
                }
                $old = $task->file_path;
                $data = $request->safe()->only(['title', 'instructions', 'due_at', 'opens_at', 'is_open']);
                $data['is_group'] = $request->boolean('is_group');
                if ($upload !== []) {
                    $data = [...$data, ...$upload];
                } elseif ($request->boolean('remove_file')) {
                    $data = [...$data, 'file_path' => null, 'file_name' => null];
                }
                abort_unless($task->fill($data)->save(), 500);

                return $old;
            });
        } catch (Throwable $exception) {
            $this->removeFile($upload['file_path'] ?? null);
            throw $exception;
        }
        if ($old !== $task->file_path) {
            $this->removeFile($old);
        }
    }

    public function destroy(LearningTask $task): RedirectResponse
    {
        Gate::forUser($this->user())->authorize('update', $task);
        $assignmentId = $task->teaching_assignment_id;
        $paths = DB::transaction(function () use ($task): array {
            LearningTask::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
            $task->refresh();
            Gate::forUser($this->user())->authorize('update', $task);
            $paths = $task->submissions()->whereNotNull('file_path')->pluck('file_path')->push($task->file_path)->all();
            abort_unless($task->delete(), 500);

            return $paths;
        });
        foreach ($paths as $path) {
            $this->removeFile($path);
        }

        return to_route('lms.guru.tugas.index', $assignmentId)->with('status', 'Tugas dihapus.');
    }

    public function createGroup(Request $request, LearningTask $task): RedirectResponse
    {
        Gate::forUser($this->user())->authorize('study', [LearningTask::class, $task->teachingAssignment]);
        abort_unless($task->is_group, 422);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'members' => ['required', 'array', 'min:1', 'max:7'], 'members.*' => ['required', 'integer', 'distinct']]);
        DB::transaction(function () use ($task, $data): void {
            $this->lockForStudent($task);
            abort_unless($task->is_group, 422);
            $student = $this->user()->student()->where('is_active', true)->firstOrFail();
            $ids = array_map(intval(...), $data['members']);
            $ids[] = $student->id;
            $eligibleIds = $this->eligibleStudents($task->teachingAssignment)->whereIn('id', $ids)->lockForUpdate()->pluck('id')->all();
            if (count(array_unique($ids)) !== count($ids)
                || count($eligibleIds) !== count($ids)
                || TaskGroupMember::query()->where('learning_task_id', $task->id)->whereIn('student_id', $ids)->exists()) {
                throw ValidationException::withMessages(['members' => 'Anggota harus siswa aktif kelas ini dan belum masuk kelompok tugas ini.']);
            }
            $group = $task->groups()->create(['name' => $data['name'], 'leader_id' => $student->id]);
            foreach ($eligibleIds as $id) {
                $group->members()->create(['learning_task_id' => $task->id, 'student_id' => $id]);
            }
        });

        return to_route('lms.siswa.tugas.show', $task)->with('status', 'Kelompok dibuat; Anda menjadi ketua.');
    }

    public function submit(Request $request, LearningTask $task): RedirectResponse
    {
        Gate::forUser($this->user())->authorize('submit', $task);
        $data = $request->validate([
            'answer' => ['nullable', 'required_without_all:link_url,file', 'string', 'max:10000'],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'], 'file' => TaskWriteRequest::attachmentRules(),
        ]);
        $upload = $this->upload($request, 'answers/'.$task->id);
        try {
            $old = DB::transaction(function () use ($task, $data, $upload): ?string {
                $this->lockForStudent($task);
                Gate::forUser($this->user())->authorize('submit', $task);
                $student = $this->user()->student()->where('is_active', true)->firstOrFail();
                $group = $task->is_group ? $task->groups()->where('leader_id', $student->id)->firstOrFail() : null;
                if ($group !== null) {
                    $ids = $group->members()->pluck('student_id');
                    $eligibleIds = $this->eligibleStudents($task->teachingAssignment)->whereIn('id', $ids)->lockForUpdate()->pluck('id')->all();
                    if ($ids->count() < 2 || $ids->count() > 8 || count($eligibleIds) !== $ids->count()) {
                        throw ValidationException::withMessages(['answer' => 'Keanggotaan kelompok tidak lagi valid. Hubungi guru.']);
                    }
                }
                $submission = $group === null
                    ? $task->submissions()->firstOrNew(['student_id' => $student->id])
                    : $task->submissions()->firstOrNew(['task_group_id' => $group->id]);
                $old = $submission->file_path;
                abort_unless($submission->fill([
                    'student_id' => $student->id, 'task_group_id' => $group?->id,
                    'answer' => $data['answer'] ?? null, 'link_url' => $data['link_url'] ?? null,
                    'file_path' => $upload['file_path'] ?? null, 'file_name' => $upload['file_name'] ?? null,
                    'submitted_at' => now(), 'revision' => ($submission->revision ?? 0) + 1,
                    'score' => null, 'feedback' => null, 'graded_at' => null, 'graded_by' => null,
                ])->save(), 500);

                return $old;
            });
        } catch (Throwable $exception) {
            $this->removeFile($upload['file_path'] ?? null);
            throw $exception;
        }
        if ($old !== ($upload['file_path'] ?? null)) {
            $this->removeFile($old);
        }

        return to_route('lms.siswa.tugas.show', $task)->with('status', 'Jawaban dikumpulkan; nilai sebelumnya direset.');
    }

    public function grade(Request $request, TaskSubmission $submission): RedirectResponse
    {
        Gate::forUser($this->user())->authorize('grade', [LearningTask::class, $submission]);
        $data = $request->validate(['score' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'], 'feedback' => ['nullable', 'string', 'max:500'], 'revision' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($submission, $data): void {
            LearningTask::query()->whereKey($submission->learning_task_id)->lockForUpdate()->firstOrFail();
            $submission->refresh();
            Gate::forUser($this->user())->authorize('grade', [LearningTask::class, $submission]);
            if ($submission->revision !== (int) $data['revision']) {
                throw ValidationException::withMessages(['revision' => 'Jawaban telah berubah. Muat ulang sebelum memberi nilai.']);
            }
            abort_unless($submission->fill(['score' => $data['score'], 'feedback' => $data['feedback'] ?? null, 'graded_at' => now(), 'graded_by' => $this->user()->id])->save(), 500);
        });

        return to_route('lms.guru.tugas.show', $submission->learning_task_id)->with('status', 'Nilai disimpan untuk seluruh anggota pengumpulan.');
    }

    private function lockForStudent(LearningTask $task): void
    {
        LearningTask::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
        $task->refresh();
        Gate::forUser($this->user())->authorize('study', [LearningTask::class, $task->teachingAssignment]);
        if ($task->closedReason() !== null) {
            throw ValidationException::withMessages(['answer' => $task->closedReason()]);
        }
    }

    /** @return Builder<Student> */
    private function eligibleStudents(TeachingAssignment $assignment): Builder
    {
        return Student::query()->where('class_name', $assignment->class_name)->where('is_active', true)
            ->whereHas('user', fn (Builder $user) => $user->where('is_active', true)
                ->whereHas('roles', fn (Builder $role) => $role->where('kode', 'siswa')
                    ->whereHas('module', fn (Builder $module) => $module->where('kode', 'lms'))));
    }

    public function taskFile(LearningTask $task): StreamedResponse
    {
        Gate::forUser($this->user())->authorize('view', $task);

        return $this->attachment($task->file_path, $task->file_name, 'instructions/'.$task->teaching_assignment_id);
    }

    public function submissionFile(TaskSubmission $submission): StreamedResponse
    {
        Gate::forUser($this->user())->authorize('submission', [LearningTask::class, $submission]);

        return $this->attachment($submission->file_path, $submission->file_name, 'answers/'.$submission->learning_task_id);
    }

    /** @return array{file_path: string, file_name: string}|array{} */
    private function upload(Request $request, string $directory): array
    {
        $file = $request->file('file');
        if (! $file instanceof UploadedFile) {
            return [];
        }
        $path = $file->store('task-files/'.$directory, 'local');
        abort_unless(is_string($path), 503, 'Berkas gagal disimpan.');
        $name = preg_replace('/[\x00-\x1F\x7F]/', '_', basename(str_replace('\\', '/', $file->getClientOriginalName())));

        return ['file_path' => $path, 'file_name' => Str::limit($name ?? 'lampiran', 200, '')];
    }

    private function attachment(?string $path, ?string $name, string $directory): StreamedResponse
    {
        abort_unless($path !== null && preg_match('~^task-files/'.preg_quote($directory, '~').'/[a-zA-Z0-9]+\.[a-zA-Z0-9]+$~D', $path)
            && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $name ?? 'lampiran', ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function removeFile(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'task-files/') && ! str_contains($path, '..') && ! Storage::disk('local')->delete($path)) {
            Log::warning('Failed to remove private task attachment.', ['path' => $path]);
        }
    }

    /** @return array<string, mixed> */
    private function taskData(LearningTask $task): array
    {
        return [
            'id' => $task->id, 'title' => $task->title, 'instructions' => $task->instructions,
            'dueAt' => $task->due_at->format('Y-m-d\TH:i'), 'opensAt' => $task->opens_at?->format('Y-m-d\TH:i'),
            'isOpen' => $task->is_open, 'isGroup' => $task->is_group,
            'hasFile' => $task->file_path !== null, 'closedReason' => $task->closedReason(),
        ];
    }

    /** @return array<string, mixed> */
    private function submissionData(TaskSubmission $submission): array
    {
        return [
            'id' => $submission->id, 'name' => $submission->student->name, 'groupName' => $submission->group?->name,
            'answer' => $submission->answer, 'linkUrl' => $submission->link_url, 'hasFile' => $submission->file_path !== null,
            'revision' => $submission->revision, 'score' => $submission->score, 'feedback' => $submission->feedback,
        ];
    }

    private function user(): User
    {
        $user = Auth::guard('lms')->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
