<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\HomeroomAssignment;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeroomAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $teacher */
        $teacher = $request->user('lms');
        $assignments = HomeroomAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get(['id', 'class_name', 'academic_year', 'semester']);

        abort_if($assignments->isEmpty(), 403, 'Anda belum memiliki penugasan wali kelas.');

        $assignmentId = $request->integer('assignment_id');
        $assignment = $assignments->firstWhere('id', $assignmentId) ?? $assignments->first();
        $attendanceDates = AttendanceRecord::query()
            ->whereHas('teachingAssignment', fn (Builder $query) => $query
                ->where('class_name', $assignment->class_name)
                ->where('academic_year', $assignment->academic_year)
                ->where('semester', $assignment->semester))
            ->distinct()
            ->pluck('attendance_date');
        $months = $attendanceDates
            ->map(fn ($date): string => CarbonImmutable::parse($date)->format('Y-m'))
            ->unique()
            ->sort()
            ->values();

        $month = $request->query('month');
        $selectedMonth = is_string($month) && $months->contains($month) ? $month : $months->last();
        $monthStart = $selectedMonth ? CarbonImmutable::parse($selectedMonth.'-01')->startOfMonth() : null;

        $students = Student::query()
            ->where('class_name', $assignment->class_name)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nis']);

        $records = AttendanceRecord::query()
            ->with('student:id,name,nis', 'teachingAssignment:id,subject_name')
            ->whereHas('teachingAssignment', fn (Builder $query) => $query
                ->where('class_name', $assignment->class_name)
                ->where('academic_year', $assignment->academic_year)
                ->where('semester', $assignment->semester))
            ->whereIn('student_id', $students->modelKeys())
            ->when($monthStart, fn (Builder $query) => $query->whereBetween('attendance_date', [
                $monthStart->toDateString(),
                $monthStart->endOfMonth()->toDateString(),
            ]))
            ->orderBy('attendance_date')
            ->get();
        $totalDays = $records->pluck('attendance_date')
            ->map(fn ($date): string => CarbonImmutable::parse($date)->toDateString())
            ->unique()
            ->count();

        $dailyAttendance = $records
            ->groupBy(fn (AttendanceRecord $record): string => $record->student_id.'|'.CarbonImmutable::parse($record->attendance_date)->toDateString())
            ->map(function ($dayRecords): array {
                $statuses = $dayRecords->pluck('status');
                $status = $statuses->contains('Hadir')
                    ? 'Hadir'
                    : (collect(['Alpa', 'Sakit', 'Izin'])->first(fn (string $candidate): bool => $statuses->contains($candidate)) ?? null);

                return [
                    'status' => $status,
                    'subjects' => $dayRecords->map(fn (AttendanceRecord $record): array => [
                        'name' => $record->teachingAssignment->subject_name,
                        'status' => $record->status,
                    ])->values()->all(),
                ];
            });

        $summaries = $students->map(function (Student $student) use ($dailyAttendance, $totalDays): array {
            $studentDays = $dailyAttendance->filter(fn (array $day, string $key): bool => str_starts_with($key, $student->id.'|'));
            $counts = collect(['Hadir', 'Izin', 'Sakit', 'Alpa'])
                ->mapWithKeys(fn (string $status): array => [$status => $studentDays->where('status', $status)->count()]);

            return [
                'id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis,
                'counts' => $counts,
                'totalDays' => $studentDays->count(),
                'attendanceRate' => $totalDays === 0
                    ? null
                    : round($studentDays->where('status', 'Hadir')->count() / $totalDays * 100, 1),
            ];
        });

        return Inertia::render('lms/homeroom-attendance', [
            'assignments' => $assignments,
            'selectedAssignment' => $assignment,
            'months' => $months,
            'selectedMonth' => $selectedMonth,
            'summaries' => $summaries,
            'totalDays' => $totalDays,
            'dates' => $records->pluck('attendance_date')
                ->map(fn ($date): string => CarbonImmutable::parse($date)->toDateString())
                ->unique()
                ->values(),
            'classAttendanceRate' => $dailyAttendance->isEmpty()
                ? null
                : round($dailyAttendance->where('status', 'Hadir')->count() / max($totalDays * $students->count(), 1) * 100, 1),
            'dailyAttendance' => $dailyAttendance->mapWithKeys(fn (array $day, string $key): array => [$key => $day]),
        ]);
    }
}
