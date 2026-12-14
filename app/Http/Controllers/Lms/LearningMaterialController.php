<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\SaveLearningMaterialRequest;
use App\Models\LearningMaterial;
use App\Models\MaterialCompletion;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LearningMaterialController extends Controller
{
    public function teacher(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::forUser($this->user())->authorize('create', [LearningMaterial::class, $assignment]);

        return $this->index($request, $assignment, true);
    }

    public function student(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::forUser($this->user())->authorize('study', [LearningMaterial::class, $assignment]);

        return $this->index($request, $assignment, false);
    }

    private function index(Request $request, TeachingAssignment $assignment, bool $teacher): Response
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $user = $this->user();
        $student = $teacher ? null : $user->student()->where('is_active', true)->firstOrFail();
        $materials = LearningMaterial::query()->select('learning_materials.*')->visibleFor($assignment)
            ->withPreviousId()->with('teachingAssignment:id,teacher_id,class_name')
            ->orderBy('id')->paginate(12)->withQueryString();
        $ids = $materials->getCollection()->pluck('id')->merge($materials->getCollection()->pluck('previous_id'))->filter()->unique();
        $completedIds = array_values(MaterialCompletion::query()->where('student_id', $student?->id)
            ->whereIn('learning_material_id', $ids)->get(['learning_material_id'])
            ->map(fn (MaterialCompletion $completion): int => $completion->learning_material_id)->all());
        $materials->through(function (LearningMaterial $material) use ($teacher, $student, $user, $completedIds): array {
            $reason = $student instanceof Student ? $material->lockReason($student, $completedIds) : null;

            return [
                'id' => $material->id, 'title' => $material->title,
                'className' => $material->teachingAssignment->class_name,
                'description' => $reason === null ? $material->description : null,
                'linkUrl' => $reason === null ? $material->link_url : null,
                'hasFile' => $reason === null && $material->file_path !== null,
                'accessMode' => $material->access_mode, 'manuallyOpen' => $material->manually_open,
                'opensAt' => $teacher ? $material->opens_at?->format('Y-m-d\TH:i') : null,
                'isGlobal' => $material->is_global, 'lockReason' => $reason,
                'completed' => in_array($material->id, $completedIds, true),
                'canManage' => $teacher && $material->teachingAssignment->teacher_id === $user->id,
            ];
        });

        return Inertia::render('lms/materials/index', [
            'assignment' => $assignment->only(['id', 'class_name', 'subject_name', 'academic_year', 'semester']),
            'materials' => $materials, 'isTeacher' => $teacher,
            'auth' => ['user' => $user->only(['id', 'name', 'email'])],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(SaveLearningMaterialRequest $request, TeachingAssignment $assignment): RedirectResponse
    {
        $material = new LearningMaterial(['teaching_assignment_id' => $assignment->id]);
        $this->save($request, $material);

        return to_route('lms.guru.materi.index', $assignment)->with('status', 'Materi ditambahkan.');
    }

    public function update(SaveLearningMaterialRequest $request, LearningMaterial $material): RedirectResponse
    {
        $this->save($request, $material);

        return to_route('lms.guru.materi.index', $material->teaching_assignment_id)->with('status', 'Materi diperbarui.');
    }

    private function save(SaveLearningMaterialRequest $request, LearningMaterial $material): void
    {
        $data = $request->safe()->only(['title', 'description', 'link_url', 'access_mode']);
        $data['is_global'] = $request->boolean('is_global');
        $data['manually_open'] = $data['access_mode'] === 'manual' && $request->boolean('manually_open');
        $data['opens_at'] = $data['access_mode'] === 'scheduled' ? $request->validated('opens_at') : null;
        $newPath = null;
        $upload = $request->file('file');
        if ($upload instanceof UploadedFile) {
            $newPath = $upload->store('learning-materials/'.$material->teaching_assignment_id, 'local');
            abort_unless(is_string($newPath), 503, 'Berkas gagal disimpan.');
            $data['file_path'] = $newPath;
            $name = basename(str_replace('\\', '/', $upload->getClientOriginalName()));
            $data['original_filename'] = Str::limit(preg_replace('/[\x00-\x1F\x7F]/', '_', $name) ?? 'materi', 200, '');
        } elseif ($request->boolean('remove_file')) {
            $data['file_path'] = null;
            $data['original_filename'] = null;
        }

        try {
            $oldPath = DB::transaction(function () use ($material, $data): ?string {
                $assignment = TeachingAssignment::query()->whereKey($material->teaching_assignment_id)->lockForUpdate()->firstOrFail();
                Gate::forUser($this->user())->authorize('create', [LearningMaterial::class, $assignment]);
                if ($material->exists) {
                    $material->refresh();
                }
                $oldPath = $material->file_path;
                if (! $material->fill($data)->save()) {
                    throw new RuntimeException('Learning material could not be saved.');
                }

                return $oldPath;
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $this->deleteAttachment($newPath);
            }
            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $material->file_path) {
            $this->deleteAttachment($oldPath);
        }
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        Gate::forUser($this->user())->authorize('delete', $material);
        $assignmentId = $material->teaching_assignment_id;
        $path = DB::transaction(function () use ($material, $assignmentId): ?string {
            $assignment = TeachingAssignment::query()->whereKey($assignmentId)->lockForUpdate()->firstOrFail();
            Gate::forUser($this->user())->authorize('create', [LearningMaterial::class, $assignment]);
            $material->refresh();
            $path = $material->file_path;
            abort_unless($material->delete(), 500);

            return $path;
        });
        if ($path !== null) {
            $this->deleteAttachment($path);
        }

        return to_route('lms.guru.materi.index', $assignmentId)->with('status', 'Materi dihapus.');
    }

    public function complete(LearningMaterial $material): RedirectResponse
    {
        $user = $this->user();
        Gate::forUser($user)->authorize('complete', $material);
        $student = $user->student()->where('is_active', true)->firstOrFail();
        MaterialCompletion::query()->firstOrCreate(['learning_material_id' => $material->id, 'student_id' => $student->id]);

        return back()->with('status', 'Materi ditandai selesai.');
    }

    public function download(LearningMaterial $material): StreamedResponse
    {
        Gate::forUser($this->user())->authorize('view', $material);
        $path = $material->file_path;
        abort_unless($path !== null && preg_match('~^learning-materials/'.$material->teaching_assignment_id.'/[a-zA-Z0-9]+\.[a-zA-Z0-9]+$~D', $path)
            && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $material->original_filename ?? 'materi', [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function deleteAttachment(string $path): void
    {
        if (str_starts_with($path, 'learning-materials/') && ! str_contains($path, '..')
            && ! Storage::disk('local')->delete($path)) {
            Log::warning('Failed to remove a private learning material attachment.', ['path' => $path]);
        }
    }

    private function user(): User
    {
        $user = Auth::guard('lms')->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
