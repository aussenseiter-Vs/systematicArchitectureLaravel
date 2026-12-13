<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklSupervisor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupervisorController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return Inertia::render('pkl/admin/supervisors/index', [
            'supervisors' => PklSupervisor::query()
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query
                    ->where(fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")))
                ->orderBy('name')->paginate(15)->withQueryString(),
            'search' => $filters['search'] ?? '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PklSupervisor::create($this->validatedData($request));

        return to_route('pkl.admin.supervisors.index')->with('status', 'Pembimbing berhasil ditambahkan.');
    }

    public function update(Request $request, PklSupervisor $supervisor): RedirectResponse
    {
        $supervisor->update($this->validatedData($request, $supervisor));

        return to_route('pkl.admin.supervisors.index')->with('status', 'Data pembimbing berhasil diperbarui.');
    }

    public function destroy(PklSupervisor $supervisor): RedirectResponse
    {
        $supervisor->delete();

        return to_route('pkl.admin.supervisors.index')->with('status', 'Pembimbing berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?PklSupervisor $supervisor = null): array
    {
        return $request->validate([
            'employee_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('pkl_supervisors', 'employee_number')->ignore($supervisor?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
    }
}
