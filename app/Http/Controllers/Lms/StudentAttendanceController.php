<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentAttendanceController extends Controller
{
    public function camera(): Response
    {
        $student = $this->studentForCurrentUser();

        return Inertia::render('lms/attendance/camera', [
            'student' => [
                'name' => $student->name,
                'className' => $student->class_name,
            ],
        ]);
    }

    public function scan(string $token): RedirectResponse
    {
        $student = $this->studentForCurrentUser();
        $session = AttendanceSession::findFromDynamicToken($token);
        $failure = $this->scanFailure($student, $session);

        if ($failure !== null) {
            return to_route('lms.student.attendance.result')
                ->with('attendanceResult', ['success' => false, 'message' => $failure]);
        }

        /** @var AttendanceSession $session */
        $assignment = $session->teachingAssignment;
        $record = DB::transaction(fn (): AttendanceRecord => AttendanceRecord::query()->updateOrCreate(
            [
                'attendance_session_id' => $session->id,
                'student_id' => $student->id,
            ],
            [
                'status' => AttendanceRecord::STATUS_PRESENT,
                'recorded_at' => now(),
                'source' => AttendanceRecord::SOURCE_QR,
                'note' => null,
                'recorded_by' => $student->user_id,
            ],
        ));

        return to_route('lms.student.attendance.result')
            ->with('attendanceResult', [
                'success' => true,
                'message' => 'Kehadiran tercatat untuk '.$assignment->subject_name.'.',
                'recordedAt' => $record->updated_at?->toIso8601String(),
            ]);
    }

    public function result(Request $request): Response
    {
        $this->studentForCurrentUser();

        return Inertia::render('lms/attendance/result', [
            'result' => $request->session()->get('attendanceResult'),
        ]);
    }

    public function history(Request $request): Response
    {
        $student = $this->studentForCurrentUser();
        $assignments = TeachingAssignment::query()
            ->where('class_name', $student->class_name)
            ->with('teacher:id,name')
            ->orderBy('subject_name')
            ->get(['id', 'teacher_id', 'subject_name', 'class_name', 'academic_year', 'semester']);
        $validated = $request->validate([
            'status' => ['nullable', 'in:present,excused,sick,absent'],
            'assignment_id' => ['nullable', 'integer'],
        ]);
        $assignmentId = isset($validated['assignment_id']) ? (int) $validated['assignment_id'] : null;

        abort_if(
            $assignmentId !== null && ! $assignments->contains('id', $assignmentId),
            404,
        );

        $baseQuery = AttendanceRecord::query()->where('student_id', $student->id);
        $totals = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalRecords = (int) $totals->sum();
        $statusMap = [
            'present' => AttendanceRecord::STATUS_PRESENT,
            'excused' => AttendanceRecord::STATUS_EXCUSED,
            'sick' => AttendanceRecord::STATUS_SICK,
            'absent' => AttendanceRecord::STATUS_ABSENT,
        ];
        $query = (clone $baseQuery)
            ->with('session.teachingAssignment.teacher:id,name')
            ->when(
                $validated['status'] ?? null,
                fn ($builder, string $status) => $builder->where('status', $statusMap[$status]),
            )
            ->when(
                $assignmentId,
                fn ($builder) => $builder->whereHas(
                    'session',
                    fn ($sessionQuery) => $sessionQuery->where('teaching_assignment_id', $assignmentId),
                ),
            )
            ->orderByDesc('recorded_at');

        $attendance = $query->paginate(20)->withQueryString();
        $attendance->through(fn (AttendanceRecord $record): array => [
            'id' => $record->id,
            'attendance_date' => $record->session->date->toDateString(),
            'status' => array_search($record->status, $statusMap, true) ?: 'absent',
            'source' => $record->source,
            'note' => $record->note,
            'updated_at' => $record->recorded_at->toIso8601String(),
            'teaching_assignment' => [
                'subject_name' => $record->session->teachingAssignment->subject_name,
                'class_name' => $record->session->teachingAssignment->class_name,
                'teacher' => $record->session->teachingAssignment->teacher === null
                    ? null
                    : ['name' => $record->session->teachingAssignment->teacher->name],
            ],
        ]);

        return Inertia::render('lms/attendance/history', [
            'statistics' => [
                'total' => $totalRecords,
                'present' => (int) ($totals[AttendanceRecord::STATUS_PRESENT] ?? 0),
                'excused' => (int) ($totals[AttendanceRecord::STATUS_EXCUSED] ?? 0),
                'sick' => (int) ($totals[AttendanceRecord::STATUS_SICK] ?? 0),
                'absent' => (int) ($totals[AttendanceRecord::STATUS_ABSENT] ?? 0),
                'qr' => (clone $baseQuery)->where('source', AttendanceRecord::SOURCE_QR)->count(),
            ],
            'filters' => [
                'status' => $validated['status'] ?? null,
                'assignmentId' => $assignmentId,
            ],
            'assignments' => $assignments->map(fn (TeachingAssignment $assignment): array => [
                'id' => $assignment->id,
                'subjectName' => $assignment->subject_name,
            ]),
            'attendance' => $attendance,
        ]);
    }

    private function studentForCurrentUser(): Student
    {
        return Student::query()
            ->where('user_id', Auth::guard('lms')->id())
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function scanFailure(Student $student, ?AttendanceSession $session): ?string
    {
        if ($session === null) {
            return 'Kode QR tidak dikenali atau sudah kedaluwarsa. Minta guru menampilkan QR terbaru.';
        }

        if (! $session->isOpen() || ! $session->date->isToday()) {
            return 'Sesi presensi ini sudah ditutup.';
        }

        if ($session->teachingAssignment->class_name !== $student->class_name) {
            return 'Kode QR ini bukan untuk kelas Anda.';
        }

        return null;
    }
}
