<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklMemorandum;
use App\Models\PklPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkplaceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return Inertia::render('pkl/admin/workplaces/index', [
            'workplaces' => PklPartner::query()
                ->withCount('memoranda as memorandums_count')
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query
                    ->where(fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('business_field', 'like', "%{$search}%")))
                ->orderBy('name')->paginate(15)->withQueryString(),
            'search' => $filters['search'] ?? '',
        ]);
    }

    public function show(PklPartner $workplace): Response
    {
        return Inertia::render('pkl/admin/workplaces/show', [
            'workplace' => $workplace->load('memoranda'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PklPartner::create($this->validatedWorkplace($request));

        return to_route('pkl.admin.workplaces.index')->with('status', 'Tempat PKL berhasil ditambahkan.');
    }

    public function update(Request $request, PklPartner $workplace): RedirectResponse
    {
        $workplace->update($this->validatedWorkplace($request));

        return to_route('pkl.admin.workplaces.index')->with('status', 'Data tempat PKL berhasil diperbarui.');
    }

    public function destroy(PklPartner $workplace): RedirectResponse
    {
        $paths = $workplace->memoranda()->pluck('file_path');
        DB::transaction(fn () => $workplace->delete());
        foreach ($paths as $path) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        return to_route('pkl.admin.workplaces.index')->with('status', 'Tempat PKL dan arsip MoU berhasil dihapus.');
    }

    public function storeMemorandum(Request $request, PklPartner $workplace): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'agreement_number' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'is_public' => ['sometimes', 'boolean'],
        ]);
        $file = $request->file('file');
        $path = $file->store('pkl/mou', 'local');

        try {
            $workplace->memoranda()->create([
                ...$data,
                'file_path' => $path,
                'original_file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'is_public' => $request->boolean('is_public'),
                'uploaded_by' => $request->user('pkl')?->id,
            ]);
        } catch (\Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return to_route('pkl.admin.workplaces.show', $workplace)->with('status', 'Arsip MoU berhasil diunggah.');
    }

    public function destroyMemorandum(PklMemorandum $memorandum): RedirectResponse
    {
        $workplaceId = $memorandum->pkl_partner_id;
        $path = $memorandum->file_path;
        $memorandum->delete();
        Storage::disk('local')->delete($path);

        return to_route('pkl.admin.workplaces.show', $workplaceId)->with('status', 'Arsip MoU berhasil dihapus.');
    }

    public function updateMemorandumVisibility(Request $request, PklMemorandum $memorandum): RedirectResponse
    {
        $data = $request->validate(['is_public' => ['required', 'boolean']]);
        $memorandum->update($data);

        return to_route('pkl.admin.workplaces.show', $memorandum->pkl_partner_id)
            ->with('status', $memorandum->is_public ? 'Arsip MoU ditandai publik.' : 'Arsip MoU ditandai privat.');
    }

    public function downloadMemorandum(PklMemorandum $memorandum): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($memorandum->file_path), 404);

        return Storage::disk('local')->download(
            $memorandum->file_path,
            $memorandum->original_file_name ?? 'memorandum',
        );
    }

    /** @return array<string, mixed> */
    private function validatedWorkplace(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'business_field' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'maximum_capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
    }
}
