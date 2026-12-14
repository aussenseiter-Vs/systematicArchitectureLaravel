<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', Rule::in(['yes', 'no'])],
        ]);

        return Inertia::render('pkl/admin/students/index', [
            'students' => Student::query()
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")))
                ->when($filters['class_name'] ?? null, fn ($query, string $className) => $query
                    ->where('class_name', $className))
                ->when($filters['active'] ?? null, fn ($query, string $active) => $query
                    ->where('is_active', $active === 'yes'))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'classes' => Student::query()->whereNotNull('class_name')
                ->distinct()->orderBy('class_name')->pluck('class_name'),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'class_name' => $filters['class_name'] ?? '',
                'active' => $filters['active'] ?? '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Student::create($this->validatedData($request));

        return to_route('pkl.admin.students.index')->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validatedData($request, $student);
        $user = $student->user;

        if ($user && blank($data['email'])) {
            $data['email'] = $user->email;
        }

        DB::transaction(function () use ($data, $student, $user): void {
            $student->update($data);
            $user?->forceFill([
                'name' => $data['name'],
                'email' => $data['email'] ?? $user->email,
                'is_active' => $data['is_active'],
            ])->save();
        });

        return to_route('pkl.admin.students.index')->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return to_route('pkl.admin.students.index')->with('status', 'Data siswa berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?Student $student = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($student?->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($student->user_id ?? 0),
            ],
            'class_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'string', Rule::in(['L', 'P'])],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
