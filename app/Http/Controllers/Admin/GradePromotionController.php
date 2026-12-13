<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradePromotion;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradePromotionController extends Controller
{
    private const PREVIEW_SESSION_KEY = 'grade_promotion_preview';

    public function index(): Response
    {
        return Inertia::render('admin/grade-promotions/index', [
            'classes' => Student::query()
                ->where('is_active', true)
                ->whereNotNull('class_name')
                ->select('class_name')
                ->distinct()
                ->orderBy('class_name')
                ->pluck('class_name'),
            'promotions' => GradePromotion::query()->latest('id')->limit(10)->get(),
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'source_class' => ['required', 'string', 'max:100'],
        ]);
        $students = Student::query()
            ->where('is_active', true)
            ->where('class_name', $data['source_class'])
            ->orderBy('nis')
            ->get(['nis', 'name', 'class_name']);

        return response()->streamDownload(function () use ($students): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['nis', 'name', 'current_class', 'new_class', 'status']);
            foreach ($students as $student) {
                fputcsv($handle, [$student->nis, $student->name, $student->class_name, '', 'aktif']);
            }
            fclose($handle);
        }, 'template-kenaikan-kelas.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request): Response|RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return to_route('admin.grade-promotions.index')->withErrors(['file' => 'Berkas tidak dapat dibaca.']);
        }

        $headers = array_map(
            fn (?string $header): string => Str::lower(trim((string) $header)),
            fgetcsv($handle) ?: [],
        );
        $requiredHeaders = ['nis', 'current_class', 'new_class', 'status'];
        if (count(array_diff($requiredHeaders, $headers)) > 0
            || count($headers) !== count(array_unique($headers))
            || in_array('', $headers, true)) {
            fclose($handle);

            return to_route('admin.grade-promotions.index')->withErrors([
                'file' => 'Header CSV harus memuat nis, current_class, new_class, dan status.',
            ]);
        }

        $rows = [];
        $errors = [];
        $skipped = [];
        $seenNis = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($line > 1001) {
                fclose($handle);

                return to_route('admin.grade-promotions.index')->withErrors([
                    'file' => 'Template dibatasi maksimal 1.000 baris siswa.',
                ]);
            }
            if (count(array_filter($row, fn (?string $value): bool => filled($value))) === 0) {
                continue;
            }

            $input = array_combine($headers, array_pad($row, count($headers), null));
            $validator = Validator::make($input, [
                'nis' => ['required', 'string', 'max:30'],
                'current_class' => ['required', 'string', 'max:100'],
                'new_class' => ['nullable', 'string', 'max:100'],
                'status' => ['required', 'in:aktif,lulus,keluar'],
            ]);
            if ($validator->fails()) {
                $errors[] = "Baris {$line}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $data = $validator->validated();
            $data['status'] = Str::lower(trim($data['status']));
            $nis = trim($data['nis']);
            if (isset($seenNis[$nis])) {
                $errors[] = "Baris {$line}: NIS {$nis} muncul lebih dari sekali.";

                continue;
            }
            $seenNis[$nis] = true;
            $student = Student::query()->where('nis', $nis)->first();
            if (! $student || ! $student->is_active || $student->class_name !== trim($data['current_class'])) {
                $skipped[] = ['nis' => $nis, 'reason' => 'Siswa tidak ditemukan, tidak aktif, atau kelas asal tidak sesuai.'];

                continue;
            }
            if ($data['status'] === 'aktif' && blank($data['new_class'])) {
                $errors[] = "Baris {$line}: new_class wajib diisi untuk siswa aktif.";

                continue;
            }
            if ($data['status'] !== 'aktif' && filled($data['new_class'])) {
                $errors[] = "Baris {$line}: new_class harus kosong untuk status lulus atau keluar.";

                continue;
            }
            $rows[] = [
                'student_id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'current_class' => $student->class_name,
                'new_class' => $data['status'] === 'aktif' ? trim($data['new_class']) : null,
                'status' => $data['status'],
            ];
        }
        fclose($handle);

        $previewKey = Str::uuid()->toString();
        $request->session()->put(self::PREVIEW_SESSION_KEY, [
            'key' => $previewKey,
            'user_id' => $request->user()->id,
            'rows' => $rows,
            'skipped' => $skipped,
            'errors' => $errors,
            'created_at' => now()->timestamp,
        ]);

        return Inertia::render('admin/grade-promotions/preview', [
            'previewKey' => $previewKey,
            'rows' => $rows,
            'skipped' => $skipped,
            'errors' => $errors,
            'counts' => [
                'promoted' => collect($rows)->where('status', 'aktif')->count(),
                'graduated' => collect($rows)->whereIn('status', ['lulus', 'keluar'])->count(),
            ],
        ]);
    }

    public function execute(Request $request): RedirectResponse
    {
        $data = $request->validate(['preview_key' => ['required', 'uuid']]);
        $preview = $request->session()->get(self::PREVIEW_SESSION_KEY);
        abort_unless(
            is_array($preview)
            && ($preview['key'] ?? null) === $data['preview_key']
            && ($preview['user_id'] ?? null) === $request->user()->id
            && now()->timestamp - ($preview['created_at'] ?? 0) <= 1800,
            409,
            'Preview tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.',
        );
        abort_if($preview['rows'] === [], 422, 'Tidak ada siswa valid untuk diproses.');

        DB::transaction(function () use ($request, $preview): void {
            foreach ($preview['rows'] as $row) {
                $student = Student::query()->lockForUpdate()->find($row['student_id']);
                abort_unless(
                    $student instanceof Student
                    && $student->is_active
                    && $student->class_name === $row['current_class']
                    && $student->nis === $row['nis'],
                    409,
                    'Data siswa berubah sejak preview. Tidak ada perubahan yang disimpan; unggah ulang berkas.',
                );

                if ($row['status'] === 'aktif') {
                    $student->update(['class_name' => $row['new_class']]);
                } else {
                    $student->update(['is_active' => false]);
                }
            }

            GradePromotion::create([
                'executed_by' => $request->user()->id,
                'source_class' => count(array_unique(array_column($preview['rows'], 'current_class'))) === 1
                    ? $preview['rows'][0]['current_class']
                    : null,
                'academic_year' => now()->format('Y').'/'.now()->addYear()->format('Y'),
                'affected_students' => count(array_filter(
                    $preview['rows'],
                    fn (array $row): bool => $row['status'] === 'aktif',
                )),
                'graduated_students' => count(array_filter(
                    $preview['rows'],
                    fn (array $row): bool => in_array($row['status'], ['lulus', 'keluar'], true),
                )),
                'skipped_students' => count($preview['skipped']),
                'executed_at' => now(),
            ]);
        });

        $request->session()->forget(self::PREVIEW_SESSION_KEY);

        return to_route('admin.grade-promotions.index')->with('status', count($preview['rows']).' siswa berhasil diproses.');
    }
}
