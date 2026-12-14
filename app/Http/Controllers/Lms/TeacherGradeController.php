<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\LessonPlanModule;
use App\Models\LmsGradeWeight;
use App\Models\LmsStudentGrade;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Support\XlsxDownload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherGradeController extends Controller
{
    public function index(): Response
    {
        $assignments = TeachingAssignment::query()
            ->where('teacher_id', Auth::guard('lms')->id())
            ->orderBy('academic_year')
            ->orderBy('semester')
            ->orderBy('class_name')
            ->orderBy('subject_name')
            ->get(['id', 'subject_name', 'class_name', 'academic_year', 'semester']);

        return Inertia::render('lms/teacher/grades/index', [
            'assignments' => $assignments,
        ]);
    }

    public function show(TeachingAssignment $teachingAssignment): Response
    {
        $this->authorizeAssignment($teachingAssignment);

        $students = Student::query()
            ->where('class_name', $teachingAssignment->class_name)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'nis', 'name']);
        $grades = LmsStudentGrade::query()
            ->where('teaching_assignment_id', $teachingAssignment->id)
            ->get()
            ->keyBy('student_id');
        $taskAverages = $this->taskAverages(
            $teachingAssignment,
            array_values(array_map('intval', $students->modelKeys())),
        );
        $weights = LmsGradeWeight::query()->firstOrNew(
            ['teaching_assignment_id' => $teachingAssignment->id],
            ['task_weight' => 40, 'midterm_weight' => 20, 'final_weight' => 20, 'conduct_weight' => 20],
        );
        $weightData = [
            'task_weight' => $weights->task_weight,
            'midterm_weight' => $weights->midterm_weight,
            'final_weight' => $weights->final_weight,
            'conduct_weight' => $weights->conduct_weight,
        ];

        $gradeRows = $students->map(function (Student $student) use ($grades, $taskAverages, $weightData): array {
            $grade = $grades->get($student->id, new LmsStudentGrade);
            $taskAverage = $taskAverages[$student->id]['average'] ?? null;
            $midtermScore = $grade->midterm_score;
            $finalScore = $grade->final_score;
            $conductRating = $grade->conduct_rating;
            $conductScore = $conductRating === null
                ? null
                : (LmsStudentGrade::CONDUCT_SCORES[$conductRating] ?? null);
            $weightedFinalScore = round((
                ((float) ($taskAverage ?? 0) * $weightData['task_weight'])
                + ((float) ($midtermScore ?? 0) * $weightData['midterm_weight'])
                + ((float) ($finalScore ?? 0) * $weightData['final_weight'])
                + ((float) ($conductScore ?? 0) * $weightData['conduct_weight'])
            ) / 100, 1);

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'task_average' => $taskAverage === null ? null : round((float) $taskAverage, 1),
                'graded_tasks' => $taskAverages[$student->id]['count'] ?? 0,
                'midterm_score' => $midtermScore,
                'final_score' => $finalScore,
                'conduct_rating' => $conductRating,
                'conduct_notes' => $grade->conduct_notes,
                'final_score_weighted' => $weightedFinalScore,
                'complete' => $taskAverage !== null
                    && $midtermScore !== null
                    && $finalScore !== null
                    && $conductRating !== null,
            ];
        });

        return Inertia::render('lms/teacher/grades/show', [
            'assignment' => $teachingAssignment,
            'weights' => $weightData,
            'students' => $gradeRows,
            'conductRatings' => array_keys(LmsStudentGrade::CONDUCT_SCORES),
            'modules' => LessonPlanModule::query()
                ->where('teaching_assignment_id', $teachingAssignment->id)
                ->latest()
                ->get(['id', 'title', 'description', 'original_filename', 'created_at']),
        ]);
    }

    public function updateWeights(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $this->authorizeAssignment($teachingAssignment);
        $weights = $request->validate([
            'task_weight' => ['required', 'integer', 'between:0,100'],
            'midterm_weight' => ['required', 'integer', 'between:0,100'],
            'final_weight' => ['required', 'integer', 'between:0,100'],
            'conduct_weight' => ['required', 'integer', 'between:0,100'],
        ]);
        $total = array_sum($weights);

        if ($total !== 100) {
            return back()->withErrors([
                'task_weight' => "Total bobot harus tepat 100% (saat ini {$total}%).",
            ]);
        }

        LmsGradeWeight::query()->updateOrCreate(
            ['teaching_assignment_id' => $teachingAssignment->id],
            $weights,
        );

        return back()->with('status', 'Bobot nilai berhasil disimpan.');
    }

    public function updateGrades(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $this->authorizeAssignment($teachingAssignment);
        $data = $request->validate([
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.midterm_score' => ['nullable', 'numeric', 'between:0,100'],
            'grades.*.final_score' => ['nullable', 'numeric', 'between:0,100'],
            'grades.*.conduct_rating' => ['nullable', 'in:Sangat Baik,Baik,Cukup,Kurang'],
            'grades.*.conduct_notes' => ['nullable', 'string', 'max:255'],
        ]);
        $studentIds = Student::query()
            ->where('class_name', $teachingAssignment->class_name)
            ->where('is_active', true)
            ->pluck('id')
            ->all();
        $submittedIds = array_map('intval', array_keys($data['grades']));

        abort_if(array_diff($submittedIds, $studentIds) !== [], 403, 'Nilai hanya dapat diubah untuk siswa pada kelas tugas mengajar Anda.');

        DB::transaction(function () use ($data, $teachingAssignment): void {
            foreach ($data['grades'] as $studentId => $grade) {
                LmsStudentGrade::query()->updateOrCreate(
                    [
                        'teaching_assignment_id' => $teachingAssignment->id,
                        'student_id' => (int) $studentId,
                    ],
                    [
                        ...$grade,
                        'updated_by' => Auth::guard('lms')->id(),
                    ],
                );
            }
        });

        return back()->with('status', 'Nilai ujian dan sikap berhasil disimpan.');
    }

    public function export(TeachingAssignment $teachingAssignment, XlsxDownload $xlsx): BinaryFileResponse
    {
        $this->authorizeAssignment($teachingAssignment);
        $students = Student::query()
            ->where('class_name', $teachingAssignment->class_name)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'nis', 'name']);
        $grades = LmsStudentGrade::query()
            ->where('teaching_assignment_id', $teachingAssignment->id)
            ->get()
            ->keyBy('student_id');
        $averages = $this->taskAverages(
            $teachingAssignment,
            array_values(array_map('intval', $students->modelKeys())),
        );
        $weights = LmsGradeWeight::query()->firstOrNew(
            ['teaching_assignment_id' => $teachingAssignment->id],
            ['task_weight' => 40, 'midterm_weight' => 20, 'final_weight' => 20, 'conduct_weight' => 20],
        );
        $weightData = [
            'task_weight' => $weights->task_weight,
            'midterm_weight' => $weights->midterm_weight,
            'final_weight' => $weights->final_weight,
            'conduct_weight' => $weights->conduct_weight,
        ];
        $rows = $students->map(function (Student $student) use ($averages, $grades, $weightData): array {
            $grade = $grades->get($student->id, new LmsStudentGrade);
            $conduct = $grade->conduct_rating;
            $midtermScore = $grade->midterm_score;
            $finalScore = $grade->final_score;
            $score = round((
                ((float) ($averages[$student->id]['average'] ?? 0) * $weightData['task_weight'])
                + ((float) ($midtermScore ?? 0) * $weightData['midterm_weight'])
                + ((float) ($finalScore ?? 0) * $weightData['final_weight'])
                + ((LmsStudentGrade::CONDUCT_SCORES[$conduct] ?? 0) * $weightData['conduct_weight'])
            ) / 100, 1);

            return [
                $student->nis,
                $student->name,
                isset($averages[$student->id]['average']) ? round((float) $averages[$student->id]['average'], 1) : '',
                $midtermScore,
                $finalScore,
                $conduct,
                $grade->conduct_notes,
                $score,
            ];
        });

        return $xlsx->response(
            $rows,
            ['NIS', 'Nama Siswa', 'Rata-rata Tugas', 'STS', 'SAS', 'Predikat Sikap', 'Catatan', 'Nilai Akhir'],
            'Rekap Nilai',
            'rekap-nilai-'.str($teachingAssignment->class_name)->slug().'-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function storeModule(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $this->authorizeAssignment($teachingAssignment);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:20480'],
        ]);
        $file = $request->file('file');
        $path = $file->store('lesson-plan-modules', 'local');

        if (! is_string($path)) {
            return back()->withErrors(['file' => 'Berkas tidak dapat disimpan.']);
        }

        LessonPlanModule::query()->create([
            'teaching_assignment_id' => $teachingAssignment->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'uploaded_by' => Auth::guard('lms')->id(),
        ]);

        return back()->with('status', 'Modul ajar berhasil diunggah ke arsip privat.');
    }

    public function downloadModule(LessonPlanModule $module): StreamedResponse
    {
        $this->authorizeAssignment($module->teachingAssignment);
        abort_unless(Storage::disk('local')->exists($module->file_path), 404);

        return Storage::disk('local')->download($module->file_path, $module->original_filename);
    }

    public function destroyModule(LessonPlanModule $module): RedirectResponse
    {
        $this->authorizeAssignment($module->teachingAssignment);
        Storage::disk('local')->delete($module->file_path);
        $module->delete();

        return back()->with('status', 'Modul ajar berhasil dihapus.');
    }

    private function authorizeAssignment(TeachingAssignment $teachingAssignment): void
    {
        abort_unless($teachingAssignment->teacher_id === Auth::guard('lms')->id(), 403);
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, array{average: float, count: int}>
     */
    private function taskAverages(TeachingAssignment $teachingAssignment, array $studentIds): array
    {
        if (
            $studentIds === []
            || ! Schema::hasTable('task_submissions')
            || ! Schema::hasTable('learning_tasks')
            || ! Schema::hasTable('task_group_members')
        ) {
            return [];
        }

        return DB::table('task_submissions')
            ->join('learning_tasks', 'learning_tasks.id', '=', 'task_submissions.learning_task_id')
            ->leftJoin('task_group_members', function ($join): void {
                $join->on('task_group_members.task_group_id', '=', 'task_submissions.task_group_id')
                    ->on('task_group_members.learning_task_id', '=', 'task_submissions.learning_task_id');
            })
            ->where('learning_tasks.teaching_assignment_id', $teachingAssignment->id)
            ->where(function ($query): void {
                $query->whereNull('task_submissions.task_group_id')
                    ->orWhereNotNull('task_group_members.student_id');
            })
            ->whereIn(DB::raw('CASE WHEN task_submissions.task_group_id IS NULL THEN task_submissions.student_id ELSE task_group_members.student_id END'), $studentIds)
            ->whereNotNull('task_submissions.graded_at')
            ->whereNotNull('task_submissions.score')
            ->groupByRaw('CASE WHEN task_submissions.task_group_id IS NULL THEN task_submissions.student_id ELSE task_group_members.student_id END')
            ->selectRaw('CASE WHEN task_submissions.task_group_id IS NULL THEN task_submissions.student_id ELSE task_group_members.student_id END as student_id')
            ->selectRaw('AVG(task_submissions.score) as average')
            ->selectRaw('COUNT(*) as count')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->student_id => [
                    'average' => (float) $row->average,
                    'count' => (int) $row->count,
                ],
            ])
            ->all();
    }
}
