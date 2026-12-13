<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MataPelajaranController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/academic/mata-pelajaran', [
            'mataPelajaran' => MataPelajaran::query()->with('jurusan')->orderBy('nama')->paginate(20)->withQueryString(),
            'jurusans' => Jurusan::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MataPelajaran::create($this->validated($request));

        return to_route('admin.mata-pelajaran.index')->with('status', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->update($this->validated($request, $mataPelajaran));

        return to_route('admin.mata-pelajaran.index')->with('status', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->delete();

        return to_route('admin.mata-pelajaran.index')->with('status', 'Mata pelajaran berhasil dihapus.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            if ($output !== false) {
                fputcsv($output, ['kode', 'nama', 'jurusan_id']);
                fclose($output);
            }
        }, 'template-mata-pelajaran.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $handle = fopen($validated['file']->getRealPath(), 'r');
        abort_if($handle === false, 422, 'File tidak dapat dibaca.');
        $headers = array_map(fn (?string $header): string => strtolower(trim((string) $header)), fgetcsv($handle) ?: []);
        abort_unless(array_diff(['kode', 'nama'], $headers) === [], 422, 'CSV wajib memiliki kolom kode dan nama.');
        $inserted = 0;
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn (?string $value): bool => filled($value))) === 0) {
                continue;
            }
            $data = array_combine($headers, array_pad($row, count($headers), null));
            validator($data, [
                'kode' => ['required', 'string', 'max:20'],
                'nama' => ['required', 'string', 'max:255'],
                'jurusan_id' => ['nullable', 'integer', 'exists:jurusans,id'],
            ])->validateWithBag('import');
            MataPelajaran::query()->updateOrCreate(['kode' => $data['kode']], [
                'nama' => $data['nama'],
                'jurusan_id' => $data['jurusan_id'] ?: null,
            ]);
            $inserted++;
        }
        fclose($handle);

        return to_route('admin.mata-pelajaran.index')->with('status', "{$inserted} mata pelajaran berhasil diimpor.");
    }

    /** @return array{kode: string, nama: string, jurusan_id: ?int} */
    private function validated(Request $request, ?MataPelajaran $mataPelajaran = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('mata_pelajarans', 'kode')->ignore($mataPelajaran)],
            'nama' => ['required', 'string', 'max:255'],
            'jurusan_id' => ['nullable', 'integer', 'exists:jurusans,id'],
        ]);
    }
}
