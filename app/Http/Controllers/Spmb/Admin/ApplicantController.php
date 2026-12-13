<?php

namespace App\Http\Controllers\Spmb\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpmbApplicant;
use App\Support\XlsxDownload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApplicantController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,accepted,rejected'],
            'paid' => ['nullable', 'in:yes,no'],
            'program' => ['nullable', 'string', 'max:150'],
        ]);

        return Inertia::render('spmb/admin/applicants/index', [
            'applicants' => SpmbApplicant::query()
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                    ->where(fn (Builder $query) => $query
                        ->where('applicant_name', 'like', "%{$search}%")
                        ->orWhere('application_number', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($filters['paid'] ?? null, fn (Builder $query, string $paid) => $query->where('is_paid', $paid === 'yes'))
                ->when($filters['program'] ?? null, fn (Builder $query, string $program) => $query->where('intended_program', $program))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'programs' => SpmbApplicant::query()
                ->whereNotNull('intended_program')
                ->distinct()
                ->orderBy('intended_program')
                ->pluck('intended_program'),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'paid' => $filters['paid'] ?? '',
                'program' => $filters['program'] ?? '',
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('spmb/admin/applicants/create');
    }

    public function store(Request $request): RedirectResponse
    {
        $applicant = SpmbApplicant::query()->create([
            ...$this->validatedApplicant($request),
            'application_number' => 'SPMB-'.Str::upper(Str::random(12)),
            'status' => SpmbApplicant::STATUS_PENDING,
            'created_by' => Auth::guard('spmb')->id(),
        ]);

        return to_route('spmb.admin.applicants.show', $applicant)
            ->with('status', 'Data pendaftar berhasil ditambahkan.');
    }

    public function show(SpmbApplicant $applicant): Response
    {
        return Inertia::render('spmb/admin/applicants/show', [
            'applicant' => $applicant->load(['creator:id,name', 'processor:id,name', 'paymentRecorder:id,name']),
            'minimumAcceptancePayment' => SpmbApplicant::MINIMUM_ACCEPTANCE_PAYMENT,
        ]);
    }

    public function edit(SpmbApplicant $applicant): Response
    {
        return Inertia::render('spmb/admin/applicants/edit', [
            'applicant' => $applicant,
        ]);
    }

    public function update(Request $request, SpmbApplicant $applicant): RedirectResponse
    {
        $applicant->update($this->validatedApplicant($request));

        return to_route('spmb.admin.applicants.show', $applicant)
            ->with('status', 'Data pendaftar berhasil diperbarui.');
    }

    public function destroy(SpmbApplicant $applicant): RedirectResponse
    {
        $applicant->delete();

        return to_route('spmb.admin.applicants.index')
            ->with('status', 'Data pendaftar berhasil dihapus.');
    }

    public function updatePayment(Request $request, SpmbApplicant $applicant): RedirectResponse
    {
        if ($applicant->is_paid) {
            return back()->with('error', 'Nominal tidak dapat diubah setelah pembayaran ditandai lunas.');
        }

        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ]);
        $applicant->updatePaymentAmount((float) $data['payment_amount']);
        $applicant->save();

        return back()->with(
            'status',
            (float) $applicant->payment_amount >= SpmbApplicant::MINIMUM_ACCEPTANCE_PAYMENT
                ? 'Pembayaran disimpan dan pendaftar diterima otomatis.'
                : 'Nominal pembayaran berhasil diperbarui.'
        );
    }

    public function markPaid(SpmbApplicant $applicant): RedirectResponse
    {
        if ((float) $applicant->payment_amount <= 0) {
            return back()->with('error', 'Isi nominal pembayaran sebelum menandai lunas.');
        }

        $applicant->markPaid();
        $applicant->save();

        return back()->with('status', 'Pembayaran ditandai lunas.');
    }

    public function unmarkPaid(SpmbApplicant $applicant): RedirectResponse
    {
        $applicant->unmarkPaid();
        $applicant->save();

        return back()->with('status', 'Tanda lunas dibatalkan; nominal pembayaran dapat diubah.');
    }

    public function updateStatus(Request $request, SpmbApplicant $applicant): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $applicant->update([
            ...$data,
            'processed_by' => Auth::guard('spmb')->id(),
            'processed_at' => now(),
        ]);

        return back()->with('status', 'Status pendaftar berhasil diperbarui.');
    }

    public function exportExcel(XlsxDownload $xlsx): BinaryFileResponse
    {
        $rows = SpmbApplicant::query()
            ->orderBy('intended_program')
            ->orderBy('applicant_name')
            ->get()
            ->map(fn (SpmbApplicant $applicant): array => [
                $applicant->application_number,
                $applicant->applicant_name,
                $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan',
                $applicant->religion,
                $applicant->address,
                $applicant->parent_name,
                $applicant->previous_school,
                $applicant->phone,
                $applicant->intended_program,
                number_format((float) $applicant->payment_amount, 2, '.', ''),
                $applicant->statusLabel,
                $applicant->is_paid ? 'Ya' : 'Belum',
                $applicant->admin_notes,
                $applicant->created_at?->format('d-m-Y H:i'),
            ]);

        return $xlsx->response(
            $rows,
            [
                'Nomor Pendaftaran',
                'Nama Lengkap',
                'Jenis Kelamin',
                'Agama',
                'Alamat',
                'Nama Orang Tua',
                'Asal Sekolah',
                'No. HP',
                'Program Pilihan',
                'Nominal Pembayaran',
                'Status',
                'Lunas',
                'Catatan Admin',
                'Tanggal Daftar',
            ],
            'Pendaftar SPMB',
            'data-pendaftar-spmb-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function exportPdf(): Response
    {
        $summary = DB::table('spmb_applicants')
            ->selectRaw('intended_program as program, COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as accepted', [SpmbApplicant::STATUS_ACCEPTED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [SpmbApplicant::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as rejected', [SpmbApplicant::STATUS_REJECTED])
            ->groupBy('intended_program')
            ->orderBy('intended_program')
            ->get()
            ->map(fn (object $row): array => [
                'program' => $row->program ?: 'Belum memilih',
                'total' => (int) $row->total,
                'accepted' => (int) $row->accepted,
                'pending' => (int) $row->pending,
                'rejected' => (int) $row->rejected,
            ]);

        return Inertia::render('spmb/admin/applicants/summary', [
            'summary' => $summary,
            'totalApplicants' => $summary->sum('total'),
            'totalAccepted' => $summary->sum('accepted'),
            'issuedAt' => now()->translatedFormat('d F Y'),
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedApplicant(Request $request): array
    {
        return $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:L,P'],
            'religion' => ['required', 'in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu'],
            'address' => ['required', 'string', 'max:2000'],
            'parent_name' => ['required', 'string', 'max:255'],
            'previous_school' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\- ]+$/'],
            'intended_program' => ['required', 'in:Perhotelan,Pengembangan Perangkat Lunak Dan Gim,Akuntansi'],
        ]);
    }
}
