<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeachingModule;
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
        $modules = TeachingModule::query()
            ->with(['teachingAssignment.teacher:id,name'])
            ->select(['id', 'teaching_assignment_id', 'title', 'description', 'file_path', 'created_at'])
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
            'modules' => $modules->through(fn (TeachingModule $module): array => [
                ...$module->toArray(),
                'file_url' => route('admin.teaching-modules.download', $module),
            ]),
            'filters' => ['q' => $search ?? ''],
        ]);
    }

    public function download(TeachingModule $teachingModule): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($teachingModule->file_path), 404);

        return Storage::disk('public')->download($teachingModule->file_path);
    }
}
