<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request, int $teachingAssignment): Response
    {
        $assignment = $this->assignmentForCurrentTeacher($teachingAssignment);
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $date = $validated['date'] ?? today()->toDateString();
        $isToday = $date === today()->toDateString();
        $students = Student::query()
            ->where('is_active', true)
            ->where('class_name', $assignment->class_name)
            ->orderBy('name')
            ->get(['id', 'nis', 'name']);
        $records = AttendanceRecord::query()
            ->whereHas('session', fn ($query) => $query
                ->where('teaching_assignment_id', $assignment->id)
                ->whereDate('date', $date))
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->keyBy('student_id');
        $session = $isToday
            ? AttendanceSession::query()
                ->where('teaching_assignment_id', $assignment->id)
                ->whereDate('date', $date)
                ->first()
            : null;
        $qrUrl = $session?->isOpen()
            ? route('lms.student.attendance.scan', $session->dynamicToken())
            : null;

        return Inertia::render('lms/attendance/teacher', [
            'assignment' => $assignment->only([
                'id', 'subject_name', 'class_name', 'academic_year', 'semester',
            ]),
            'date' => $date,
            'isToday' => $isToday,
            'session' => $session === null ? null : [
                'isOpen' => $session->isOpen(),
                'closesAt' => $session->closes_at->toIso8601String(),
                'qrUrl' => $qrUrl,
            ],
            'students' => $students->map(fn (Student $student): array => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'status' => $records->get($student->id) instanceof AttendanceRecord
                    ? $this->statusToUi($records->get($student->id)->status)
                    : 'absent',
                'source' => $records->get($student->id)?->source,
                'note' => $records->get($student->id) instanceof AttendanceRecord
                    ? ($records->get($student->id)->note ?? '')
                    : '',
            ])->values(),
            'statusMessage' => $request->session()->get('status'),
        ]);
    }

    public function open(int $teachingAssignment): RedirectResponse
    {
        $assignment = $this->assignmentForCurrentTeacher($teachingAssignment);
        $session = AttendanceSession::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->whereDate('date', today()->toDateString())
            ->first() ?? new AttendanceSession([
                'teaching_assignment_id' => $assignment->id,
                'date' => today()->toDateString(),
            ]);
        $session->token = (string) Str::uuid();
        $session->opened_at = now();
        $session->closes_at = now()->addHour();
        $session->closed_at = null;
        $session->created_by = (int) Auth::guard('lms')->id();
        $session->save();

        return back()->with('status', 'Sesi presensi dibuka selama satu jam.');
    }

    public function close(int $teachingAssignment): RedirectResponse
    {
        $assignment = $this->assignmentForCurrentTeacher($teachingAssignment);
        AttendanceSession::query()
            ->where(function ($query) use ($assignment): void {
                $query->where('teaching_assignment_id', $assignment->id)
                    ->whereDate('date', today()->toDateString())
                    ->whereNull('closed_at')
                    ->where('closes_at', '>', now());
            })
            ->update(['closed_at' => now()]);

        return back()->with('status', 'Sesi presensi ditutup.');
    }

    public function qr(int $teachingAssignment): JsonResponse
    {
        $assignment = $this->assignmentForCurrentTeacher($teachingAssignment);
        $session = AttendanceSession::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->whereDate('date', today()->toDateString())
            ->first();

        if ($session === null || ! $session->isOpen()) {
            return response()->json(['active' => false])
                ->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'active' => true,
            'url' => route('lms.student.attendance.scan', $session->dynamicToken()),
            'secondsUntilRefresh' => AttendanceSession::secondsUntilTokenRefresh(),
        ])->header('Cache-Control', 'no-store');
    }

    public function saveManual(Request $request, int $teachingAssignment): RedirectResponse
    {
        $assignment = $this->assignmentForCurrentTeacher($teachingAssignment);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => ['required', Rule::in(['present', 'excused', 'sick', 'absent'])],
            'notes' => ['sometimes', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ]);
        $roster = Student::query()
            ->where('is_active', true)
            ->where('class_name', $assignment->class_name)
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
        $date = $data['date'];

        DB::transaction(function () use ($assignment, $data, $roster, $date): void {
            $session = AttendanceSession::query()
                ->where('teaching_assignment_id', $assignment->id)
                ->whereDate('date', $date)
                ->first();

            if ($session === null) {
                $session = AttendanceSession::query()->create([
                    'teaching_assignment_id' => $assignment->id,
                    'date' => $date,
                    'opened_at' => now(),
                    'closes_at' => now(),
                    'closed_at' => now(),
                    'created_by' => (int) Auth::guard('lms')->id(),
                ]);
            }

            foreach ($roster as $studentId) {
                AttendanceRecord::query()->updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $this->statusFromUi($data['status'][$studentId] ?? 'absent'),
                        'recorded_at' => now(),
                        'source' => AttendanceRecord::SOURCE_MANUAL,
                        'note' => $data['notes'][$studentId] ?? null,
                        'recorded_by' => Auth::guard('lms')->id(),
                    ],
                );
            }
        });

        return back()->with('status', 'Presensi manual berhasil disimpan.');
    }

    private function assignmentForCurrentTeacher(int $id): TeachingAssignment
    {
        return TeachingAssignment::query()
            ->where('teacher_id', Auth::guard('lms')->id())
            ->findOrFail($id);
    }

    private function statusToUi(string $status): string
    {
        return match ($status) {
            AttendanceRecord::STATUS_PRESENT => 'present',
            AttendanceRecord::STATUS_EXCUSED => 'excused',
            AttendanceRecord::STATUS_SICK => 'sick',
            default => 'absent',
        };
    }

    private function statusFromUi(string $status): string
    {
        return match ($status) {
            'present' => AttendanceRecord::STATUS_PRESENT,
            'excused' => AttendanceRecord::STATUS_EXCUSED,
            'sick' => AttendanceRecord::STATUS_SICK,
            default => AttendanceRecord::STATUS_ABSENT,
        };
    }
}
