<?php

namespace App\Http\Controllers\Spmb\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpmbApplicant;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $summary = DB::table('spmb_applicants')
            ->select('intended_program')
            ->selectRaw('COUNT(*) as applicants_count')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as accepted_count',
                [SpmbApplicant::STATUS_ACCEPTED],
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count',
                [SpmbApplicant::STATUS_PENDING],
            )
            ->groupBy('intended_program')
            ->orderBy('intended_program')
            ->get()
            ->map(fn (object $program): array => [
                'program' => $program->intended_program ?: 'Belum memilih',
                'applicants' => (int) $program->applicants_count,
                'accepted' => (int) $program->accepted_count,
                'pending' => (int) $program->pending_count,
            ]);

        return Inertia::render('spmb/admin/dashboard', [
            'statistics' => [
                'totalApplicants' => $summary->sum('applicants'),
                'acceptedApplicants' => $summary->sum('accepted'),
                'pendingApplicants' => $summary->sum('pending'),
                'rejectedApplicants' => max(0, $summary->sum('applicants') - $summary->sum('accepted') - $summary->sum('pending')),
            ],
            'programSummary' => $summary,
        ]);
    }
}
