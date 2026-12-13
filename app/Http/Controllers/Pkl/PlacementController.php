<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklPlacement;
use App\Models\PklSupervisor;
use App\Models\PklWorkplace;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlacementController extends Controller
{
    public function application(Request $request): Response
    {
        $student = $this->authenticatedStudent($request);

        $workplaces = PklWorkplace::query()
            ->withCount(['placements as active_placements_count' => fn (Builder $query) => $query->whereIn(
                'status',
                [PklPlacement::STATUS_DRAFT, PklPlacement::STATUS_SUBMITTED, PklPlacement::STATUS_APPROVED]
            )])
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'industry', 'maximum_capacity'])
            ->filter(fn (PklWorkplace $workplace) => $workplace->maximum_capacity === null
                || $workplace->active_placements_count < $workplace->maximum_capacity)
            ->values();

        return Inertia::render('pkl/applications/index', [
            'student' => $student->only(['id', 'nis', 'name', 'class_name']),
            'placements' => $student->placements()
                ->with([
                    'workplace:id,name,address,industry',
                    'supervisor:id,name',
                    'approverWaliKelas:id,name',
                    'approverGuruBk:id,name',
                    'approverKesiswaan:id,name',
                    'approverKepalaJurusan:id,name',
                ])
                ->latest()
                ->get()
                ->map(fn (PklPlacement $placement): array => [
                    ...$placement->toArray(),
                    'approval_progress' => $placement->approvalProgress(),
                ]),
            'workplaces' => $workplaces,
            'supervisors' => PklSupervisor::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function submitApplication(Request $request): RedirectResponse
    {
        $student = $this->authenticatedStudent($request);
        $data = $request->validate([
            'pkl_workplace_id' => ['required', 'integer', 'exists:pkl_workplaces,id'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'academic_year' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $student): void {
            $workplace = PklWorkplace::query()
                ->lockForUpdate()
                ->whereKey((int) $data['pkl_workplace_id'])
                ->firstOrFail();

            $hasActiveApplication = $student->placements()->active()->exists();

            if ($hasActiveApplication) {
                throw ValidationException::withMessages([
                    'pkl_workplace_id' => 'Anda masih memiliki pengajuan atau penempatan PKL aktif.',
                ]);
            }

            $activeCount = PklPlacement::query()
                ->where('pkl_workplace_id', $workplace->id)
                ->active()
                ->count();

            if ($workplace->maximum_capacity !== null && $activeCount >= $workplace->maximum_capacity) {
                throw ValidationException::withMessages([
                    'pkl_workplace_id' => 'Kuota tempat PKL ini sudah penuh.',
                ]);
            }

            $student->placements()->create([
                ...$data,
                'status' => PklPlacement::STATUS_SUBMITTED,
            ]);
        });

        return to_route('pkl.applications.index')->with('status', 'Pengajuan PKL berhasil dikirim.');
    }

    public function adminIndex(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,diajukan,approved,rejected'],
        ]);

        return Inertia::render('pkl/admin/placements/index', [
            'placements' => PklPlacement::query()
                ->with(['student:id,nis,name,class_name', 'workplace:id,name', 'supervisor:id,name'])
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                    ->whereHas('student', fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function recommendation(Request $request, PklPlacement $placement): Response
    {
        abort_unless($placement->isApproved(), 403, 'Surat rekomendasi hanya tersedia setelah penempatan disetujui.');

        return Inertia::render('pkl/admin/placements/recommendation', [
            'placement' => $placement->load(['student', 'workplace', 'supervisor']),
            'letterNumber' => sprintf('%03d/PKL-REKOM/%s/%s', $placement->id, now()->format('Y'), now()->format('m')),
            'issuedAt' => now()->translatedFormat('d F Y'),
        ]);
    }

    private function authenticatedStudent(Request $request): Student
    {
        $user = $request->user('pkl');
        abort_unless($user !== null, 401);

        return $user->student()->firstOrFail();
    }
}
