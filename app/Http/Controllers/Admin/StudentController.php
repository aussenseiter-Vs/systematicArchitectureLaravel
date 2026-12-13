<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Module;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/students/index', [
            'students' => Student::query()->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        DB::transaction(fn (): Student => $this->createStudent($request->validated()));

        return to_route('admin.students.index')->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $this->updateStudent($student, $request->validated());

        return to_route('admin.students.index')->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return to_route('admin.students.index')->with('status', 'Data siswa berhasil dihapus.');
    }

    public function resetPassword(Student $student): RedirectResponse
    {
        $student->user?->forceFill([
            'password' => Str::password(16),
            'must_change_password' => true,
        ])->save();

        return to_route('admin.students.index')->with('status', 'Sandi siswa berhasil direset.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['nis', 'name', 'email', 'class_name', 'is_active']);
            fclose($handle);
        }, 'template-siswa.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            abort(422, 'Berkas CSV tidak dapat dibaca.');
        }

        $headers = array_map(
            fn (?string $header): string => strtolower(trim((string) $header)),
            fgetcsv($handle) ?: [],
        );
        abort_unless(count(array_diff(['nis', 'name'], $headers)) === 0, 422, 'Header CSV harus memuat nis dan name.');
        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn (?string $value): bool => filled($value))) > 0) {
                $rows[] = array_combine($headers, array_pad($row, count($headers), null));
            }
        }
        fclose($handle);

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $data = Validator::make($row, [
                    'nis' => ['required', 'string', 'max:30'],
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'class_name' => ['nullable', 'string', 'max:100'],
                    'is_active' => ['nullable', 'boolean'],
                ])->validate();
                $student = Student::query()->where('nis', $data['nis'])->first();
                $student instanceof Student ? $this->updateStudent($student, $data) : $this->createStudent($data);
            }
        });

        return to_route('admin.students.index')->with('status', count($rows).' data siswa berhasil diimpor.');
    }

    /** @param array<string, mixed> $data */
    private function createStudent(array $data): Student
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? $data['nis'].'@student.local',
            'password' => Str::password(16),
        ]);
        $user->forceFill(['must_change_password' => true])->save();
        $role = Module::query()->where('kode', 'lms')->firstOrFail()->roles()->where('kode', 'siswa')->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id => ['assigned_at' => now()]]);

        return Student::create([...$data, 'user_id' => $user->id]);
    }

    /** @param array<string, mixed> $data */
    private function updateStudent(Student $student, array $data): void
    {
        $student->update($data);
        $student->user?->forceFill([
            'name' => $data['name'],
            'email' => $data['email'] ?? $student->user->email,
            'is_active' => $data['is_active'] ?? true,
        ])->save();
    }
}
