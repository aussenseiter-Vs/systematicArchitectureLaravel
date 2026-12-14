<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonPlanModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeachingModuleController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $validated['q'] ?? null;
        $modules = LessonPlanModule::query()
            ->with(['teachingAssignment:id,teacher_id,subject_name,class_name', 'teachingAssignment.teacher:id,name'])
            ->select(['id', 'teaching_assignment_id', 'title', 'description', 'created_at'])
            ->when($search, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('teachingAssignment.teacher', fn (Builder $teacher) => $teacher
                        ->where('name', 'like', '%'.$search.'%')),
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/teaching-modules/index', [
            'modules' => $modules->through(fn (LessonPlanModule $module): array => [
                ...$module->toArray(),
                'file_url' => route('admin.teaching-modules.download', $module),
            ]),
            'filters' => ['q' => $search ?? ''],
        ]);
    }

    public function download(LessonPlanModule $teachingModule): StreamedResponse
    {
        abort_unless(preg_match('/\Alesson-plan-modules\/[a-zA-Z0-9_-]+\.(pdf|doc|docx)\z/i', $teachingModule->file_path) === 1, 404);
        abort_unless(Storage::disk('local')->exists($teachingModule->file_path), 404);

        return Storage::disk('local')->download($teachingModule->file_path, $teachingModule->original_filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
