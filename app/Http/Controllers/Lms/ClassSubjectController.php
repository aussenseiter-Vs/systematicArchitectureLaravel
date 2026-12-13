<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\ClassSubjectRequest;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ClassSubjectController extends Controller
{
    public function teacher(ClassSubjectRequest $request): Response
    {
        $user = $this->user();
        $assignments = $this->assignments($request)->where('teacher_id', $user->id)
            ->addSelect(['student_count' => Student::query()->selectRaw('COUNT(*)')
                ->whereColumn('students.class_name', 'teaching_assignments.class_name')->where('is_active', true)]);

        return $this->render($request, $assignments, $user, 'teacher');
    }

    public function student(ClassSubjectRequest $request): Response
    {
        $user = $this->user();
        $student = $user->student()->where('is_active', true)->first();
        abort_unless($student instanceof Student, 403, 'Akun belum terhubung ke data siswa aktif.');

        $assignments = $this->assignments($request)
            ->where('class_name', $student->class_name)
            ->whereHas('teacher', fn (Builder $query) => $query->where('is_active', true)
                ->whereHas('roles', fn (Builder $roles) => $roles->where('kode', 'guru')
                    ->whereHas('module', fn (Builder $module) => $module->where('kode', 'lms'))));

        if (blank($student->class_name)) {
            $assignments->whereIn('id', []);
        }

        return $this->render($request, $assignments, $user, 'student', $student->class_name);
    }

    /** @return Builder<TeachingAssignment> */
    private function assignments(ClassSubjectRequest $request): Builder
    {
        $filters = $request->filters();

        return TeachingAssignment::query()->select('teaching_assignments.*')
            ->where('academic_year', $filters['academic_year'])->where('semester', $filters['semester'])
            ->when($filters['search'] !== '', fn (Builder $query) => $query
                ->where(fn (Builder $search) => $search
                    ->where('class_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('subject_name', 'like', '%'.$filters['search'].'%')));
    }

    /** @param Builder<TeachingAssignment> $assignments */
    private function render(
        ClassSubjectRequest $request,
        Builder $assignments,
        User $user,
        string $audience,
        ?string $className = null,
    ): Response {
        $page = $assignments->with('teacher:id,name')
            ->orderBy('class_name')->orderBy('subject_name')->orderBy('id')
            ->paginate(12)->withQueryString()
            ->through(fn (TeachingAssignment $assignment): array => [
                'id' => $assignment->id,
                'className' => $assignment->class_name,
                'subjectName' => $assignment->subject_name,
                'teacherName' => $assignment->teacher->name,
                'studentCount' => $audience === 'teacher' ? (int) $assignment->getAttribute('student_count') : null,
            ]);

        return Inertia::render('lms/classes/index', [
            'audience' => $audience, 'className' => $className,
            'filters' => $request->filters(), 'assignments' => $page,
            'auth' => ['user' => $user->only(['id', 'name', 'email'])],
        ]);
    }

    private function user(): User
    {
        $user = Auth::guard('lms')->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
