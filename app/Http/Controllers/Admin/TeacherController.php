<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeroomAssignment;
use App\Models\Role;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/teachers/index', [
            'teachers' => User::query()->whereHas('roles', fn ($query) => $query
                ->where('kode', 'guru')
                ->whereHas('module', fn ($module) => $module->where('kode', 'lms')))
                ->with(['teachingAssignments', 'homeroomAssignments'])
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'unique:users,email'],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? Str::lower(Str::slug($data['name'], '.')).'@teacher.local',
            'password' => Str::password(16),
        ]);
        $user->forceFill(['must_change_password' => true])->save();
        $role = Role::query()->where('kode', 'guru')->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id => ['assigned_at' => now()]]);

        return to_route('admin.teachers.index')->with('status', 'Guru berhasil ditambahkan.');
    }

    public function update(Request $request, User $teacher): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$teacher->id],
        ]);
        $teacher->update($data);

        return to_route('admin.teachers.index')->with('status', 'Data guru diperbarui.');
    }

    public function destroy(User $teacher): RedirectResponse
    {
        $teacher->delete();

        return to_route('admin.teachers.index')->with('status', 'Guru dihapus.');
    }

    public function assign(Request $request, User $teacher): RedirectResponse
    {
        $data = $request->validate([
            'subject_name' => ['required', 'string', 'max:255'],
            'class_name' => ['required', 'string', 'max:100'],
            'academic_year' => ['required', 'string', 'size:9'],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ]);
        TeachingAssignment::create(['teacher_id' => $teacher->id, ...$data]);

        return to_route('admin.teachers.index')->with('status', 'Penugasan mengajar ditambahkan.');
    }

    public function assignHomeroom(Request $request, User $teacher): RedirectResponse
    {
        $data = $request->validate([
            'class_name' => ['required', 'string', 'max:100'],
            'academic_year' => ['required', 'string', 'size:9'],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ]);
        HomeroomAssignment::updateOrCreate(
            ['class_name' => $data['class_name'], 'academic_year' => $data['academic_year'], 'semester' => $data['semester']],
            ['teacher_id' => $teacher->id],
        );

        return to_route('admin.teachers.index')->with('status', 'Wali kelas berhasil diatur.');
    }

    public function removeAssignment(TeachingAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return back()->with('status', 'Penugasan mengajar dihapus.');
    }

    public function removeHomeroom(HomeroomAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return back()->with('status', 'Penugasan wali kelas dihapus.');
    }
}
