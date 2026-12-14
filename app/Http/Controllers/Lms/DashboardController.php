<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('lms')->user();

        if ($user->isSuperAdmin()) {
            return to_route('admin.dashboard');
        }

        if ($user->hasModuleRole('lms', 'admin')) {
            return $this->adminDashboard();
        }

        if ($user->hasModuleRole('lms', 'guru')) {
            return $this->teacherDashboard($user);
        }

        if ($user->hasModuleRole('lms', 'siswa')) {
            return $this->studentDashboard($user);
        }

        abort(403);
    }

    private function adminDashboard(): Response
    {
        $recentAssignments = TeachingAssignment::query()
            ->with('teacher:id,name')
            ->latest()
            ->limit(5)
            ->get(['id', 'teacher_id', 'subject_name', 'class_name', 'academic_year', 'semester']);

        return Inertia::render('lms/dashboard/admin', [
            'statistics' => [
                'students' => Student::query()->where('is_active', true)->count(),
                'teachers' => User::query()->whereHas('roles', fn ($query) => $query
                    ->where('kode', 'guru')
                    ->whereHas('module', fn ($module) => $module->where('kode', 'lms')))->count(),
                'subjects' => TeachingAssignment::query()->distinct()->count('subject_name'),
                'classes' => TeachingAssignment::query()->distinct()->count('class_name'),
                'teachingAssignments' => TeachingAssignment::query()->count(),
                'scheduledClasses' => ScheduleEntry::query()->count(),
            ],
            'recentAssignments' => $recentAssignments,
        ]);
    }

    private function teacherDashboard(User $user): Response
    {
        $assignments = TeachingAssignment::query()
            ->where('teacher_id', $user->id)
            ->orderBy('class_name')
            ->orderBy('subject_name')
            ->get(['id', 'subject_name', 'class_name', 'academic_year', 'semester']);
        $classNames = $assignments->pluck('class_name')->unique()->values();

        return Inertia::render('lms/dashboard/teacher', [
            'teacher' => ['name' => $user->name],
            'statistics' => [
                'classes' => $classNames->count(),
                'students' => Student::query()
                    ->where('is_active', true)
                    ->whereIn('class_name', $classNames)
                    ->count(),
                'subjects' => $assignments->pluck('subject_name')->unique()->count(),
            ],
            'assignments' => $assignments,
        ]);
    }

    private function studentDashboard(User $user): Response
    {
        $student = Student::query()->where('user_id', $user->id)->where('is_active', true)->first();
        $assignments = $student?->class_name
            ? TeachingAssignment::query()
                ->with('teacher:id,name')
                ->where('class_name', $student->class_name)
                ->orderBy('subject_name')
                ->get(['id', 'teacher_id', 'subject_name', 'class_name', 'academic_year', 'semester'])
            : collect();

        return Inertia::render('lms/dashboard/student', [
            'student' => $student === null ? null : [
                'name' => $student->name,
                'nis' => $student->nis,
                'className' => $student->class_name,
            ],
            'statistics' => [
                'subjects' => $assignments->pluck('subject_name')->unique()->count(),
            ],
            'assignments' => $assignments,
        ]);
    }
}
