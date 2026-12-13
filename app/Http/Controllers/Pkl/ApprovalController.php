<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklPlacement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    private const array APPROVER_ROLES = [
        'wali_kelas',
        'guru_bk',
        'kesiswaan',
        'kepala_jurusan',
    ];

    public function index(Request $request): Response
    {
        $user = $request->user('pkl');
        abort_unless($user instanceof User, 401);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $roles = array_values(array_filter(
            self::APPROVER_ROLES,
            fn (string $role): bool => $user->hasModuleRole('pkl', $role)
        ));

        $query = PklPlacement::query()
            ->with([
                'student:id,nis,name,class_name',
                'workplace:id,name,address',
                'supervisor:id,name',
                'approverWaliKelas:id,name',
                'approverGuruBk:id,name',
                'approverKesiswaan:id,name',
                'approverKepalaJurusan:id,name',
            ])
            ->where('status', PklPlacement::STATUS_SUBMITTED)
            ->where(function (Builder $query) use ($roles): void {
                if (in_array('wali_kelas', $roles, true)) {
                    $query->orWhere('approval_wali_kelas_status', 'pending');
                }
                if (in_array('guru_bk', $roles, true)) {
                    $query->orWhere(function (Builder $query): void {
                        $query->where('approval_wali_kelas_status', 'approved')
                            ->where('approval_guru_bk_status', 'pending');
                    });
                }
                if (in_array('kesiswaan', $roles, true)) {
                    $query->orWhere(function (Builder $query): void {
                        $query->where('approval_wali_kelas_status', 'approved')
                            ->where('approval_guru_bk_status', 'approved')
                            ->where('approval_kesiswaan_status', 'pending');
                    });
                }
                if (in_array('kepala_jurusan', $roles, true)) {
                    $query->orWhere(function (Builder $query): void {
                        $query->where('approval_wali_kelas_status', 'approved')
                            ->where('approval_guru_bk_status', 'approved')
                            ->where('approval_kesiswaan_status', 'approved')
                            ->where('approval_kepala_jurusan_status', 'pending');
                    });
                }
            })
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->whereHas('student', fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")))
            ->latest();

        $perPage = 15;
        $allAuthorized = $query->get()
            ->filter(fn (PklPlacement $placement): bool => $placement->canApproveBy($user))
            ->map(fn (PklPlacement $placement): array => [
                ...$placement->toArray(),
                'active_stage' => $placement->approvalStageFor($user),
                'approval_progress' => $placement->approvalProgress(),
            ])
            ->values();
        $page = LengthAwarePaginator::resolveCurrentPage();

        return Inertia::render('pkl/approval/index', [
            'placements' => new LengthAwarePaginator(
                $allAuthorized->forPage($page, $perPage)->values(),
                $allAuthorized->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ],
            ),
            'filters' => ['search' => $filters['search'] ?? ''],
            'approverRoles' => $roles,
        ]);
    }

    public function approve(Request $request, PklPlacement $placement): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);

        $this->processDecision($request, $placement, 'approved', $data['notes'] ?? null);

        return to_route('pkl.approval.index')->with('status', 'Persetujuan berhasil dicatat.');
    }

    public function reject(Request $request, PklPlacement $placement): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:500']]);

        $this->processDecision($request, $placement, 'rejected', $data['notes']);

        return to_route('pkl.approval.index')->with('status', 'Penempatan ditolak dan alasan dicatat.');
    }

    private function processDecision(Request $request, PklPlacement $placement, string $decision, ?string $notes): void
    {
        $user = $request->user('pkl');
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($placement, $user, $decision, $notes): void {
            $lockedPlacement = PklPlacement::query()
                ->lockForUpdate()
                ->findOrFail($placement->id);
            $stage = $lockedPlacement->approvalStageFor($user);

            if ($stage === null) {
                throw ValidationException::withMessages([
                    'placement' => 'Anda tidak berwenang memproses tahap persetujuan ini atau tahapnya telah berubah.',
                ]);
            }

            $lockedPlacement->update([
                "approval_{$stage}_status" => $decision,
                "approval_{$stage}_notes" => $notes,
                "approval_{$stage}_at" => now(),
                "approval_{$stage}_by" => $user->id,
                'status' => $decision === 'rejected'
                    ? PklPlacement::STATUS_REJECTED
                    : $lockedPlacement->status,
            ]);

            if (
                $decision === 'approved'
                && $lockedPlacement->approval_wali_kelas_status === 'approved'
                && $lockedPlacement->approval_guru_bk_status === 'approved'
                && $lockedPlacement->approval_kesiswaan_status === 'approved'
                && $lockedPlacement->approval_kepala_jurusan_status === 'approved'
            ) {
                $lockedPlacement->update(['status' => PklPlacement::STATUS_APPROVED]);
            }
        });
    }
}
