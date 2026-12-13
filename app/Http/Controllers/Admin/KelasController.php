<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/academic/kelas', [
            'kelas' => Kelas::query()->with('jurusan')->orderBy('tingkat')->orderBy('nama_kelas')->paginate(15)->withQueryString(),
            'jurusans' => Jurusan::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Kelas::create($this->validated($request));

        return to_route('admin.kelas.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kela): RedirectResponse
    {
        $kela->update($this->validated($request, $kela));

        return to_route('admin.kelas.index')->with('status', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kela): RedirectResponse
    {
        $kela->delete();

        return to_route('admin.kelas.index')->with('status', 'Kelas berhasil dihapus.');
    }

    /** @return array{nama_kelas: string, tingkat: string, jurusan_id: int} */
    private function validated(Request $request, ?Kelas $kelas = null): array
    {
        return $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100', Rule::unique('kelas', 'nama_kelas')->ignore($kelas)],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII'])],
            'jurusan_id' => ['required', 'integer', 'exists:jurusans,id'],
        ]);
    }
}
