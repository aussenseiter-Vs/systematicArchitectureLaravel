<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JurusanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/academic/jurusans', [
            'jurusans' => Jurusan::query()->withCount('kelas')->orderBy('nama')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Jurusan::create($this->validated($request));

        return to_route('admin.jurusans.index')->with('status', 'Jurusan berhasil ditambahkan.');
    }

    public function update(Request $request, Jurusan $jurusan): RedirectResponse
    {
        $jurusan->update($this->validated($request, $jurusan));

        return to_route('admin.jurusans.index')->with('status', 'Jurusan berhasil diperbarui.');
    }

    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if ($jurusan->kelas()->exists()) {
            return back()->withErrors(['delete' => 'Jurusan masih digunakan oleh kelas.']);
        }
        $jurusan->delete();

        return to_route('admin.jurusans.index')->with('status', 'Jurusan berhasil dihapus.');
    }

    /** @return array{kode: string, nama: string, deskripsi: ?string} */
    private function validated(Request $request, ?Jurusan $jurusan = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('jurusans', 'kode')->ignore($jurusan)],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
