<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceReportRequest;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceMonitoringController extends Controller
{
    public function index(AttendanceReportRequest $request): Response
    {
        $filters = $this->filters($request);
        $date = CarbonImmutable::parse($filters['date']);
        $assignments = $this->assignments($filters);
        $sessions = AttendanceSession::query()
            ->whereDate('date', $filters['date'])
            ->whereIn('teaching_assignment_id', (clone $assignments)->select('id'))
            ->withCount('records')
            ->get()->keyBy('teaching_assignment_id');
        $studentCounts = Student::query()->where('is_active', true)
            ->selectRaw('class_name, COUNT(*) as total')->groupBy('class_name')->pluck('total', 'class_name');

        $schedules = ScheduleEntry::query()
            ->where('weekday', $date->isoWeekday())
            ->whereIn('teaching_assignment_id', $assignments->select('id'))
            ->with('teachingAssignment.teacher')
            ->orderBy('starts_at')->orderBy('id')->get()
            ->map(function (ScheduleEntry $schedule) use ($sessions, $studentCounts, $date): array {
                $assignment = $schedule->teachingAssignment;
                $session = $sessions->get($assignment->id);
                $recorded = $session->records_count ?? 0;
                $start = $date->setTimeFromTimeString($schedule->starts_at);
                $end = $date->setTimeFromTimeString($schedule->ends_at);
                $status = match (true) {
                    $session !== null => $session->closed_at === null && $session->closes_at->isFuture() ? 'Aktif' : 'Sudah dibuka',
                    now()->lt($start) => 'Belum waktunya',
                    now()->gte($end) => 'Terlewat',
                    default => 'Belum buka',
                };

                return [
                    'id' => $schedule->id, 'teacher' => $assignment->teacher->name,
                    'subject' => $assignment->subject_name, 'class_name' => $assignment->class_name,
                    'starts_at' => substr($schedule->starts_at, 0, 5), 'ends_at' => substr($schedule->ends_at, 0, 5),
                    'room' => $schedule->room, 'status' => $status,
                    'recorded' => $recorded,
                    'total' => (int) $studentCounts->get($assignment->class_name, 0),
                ];
            });

        return Inertia::render('admin/attendance/index', [
            'filters' => $filters, 'classes' => $this->classes(), 'schedules' => $schedules,
            'summary' => $schedules->countBy('status'),
        ]);
    }

    public function recap(AttendanceReportRequest $request): Response
    {
        $filters = $this->filters($request);
        $month = CarbonImmutable::parse($filters['month'].'-01');
        $students = Student::query()->where('class_name', $filters['class_name'])
            ->orderBy('name')->orderBy('id')->paginate(50)->withQueryString();
        $records = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->where('attendance_sessions.date', '>=', $month->toDateString())
            ->where('attendance_sessions.date', '<', $month->addMonth()->toDateString())
            ->whereIn('attendance_sessions.teaching_assignment_id', $this->assignments($filters)->select('id'))
            ->whereIn('student_id', $students->getCollection()->modelKeys())
            ->select(['student_id', 'attendance_sessions.date'])
            ->selectRaw("MAX(CASE status WHEN 'Hadir' THEN 4 WHEN 'Alpa' THEN 3 WHEN 'Sakit' THEN 2 ELSE 1 END) as priority")
            ->selectRaw('COUNT(DISTINCT status) as status_count')
            ->groupBy('student_id', 'attendance_sessions.date')->get()->groupBy('student_id');

        $students->through(function (Student $student) use ($records): array {
            $days = $records->get($student->id, collect())->map(fn (AttendanceRecord $record): array => [
                'date' => CarbonImmutable::parse($record->getAttribute('date'))->toDateString(),
                'status' => [1 => 'Izin', 2 => 'Sakit', 3 => 'Alpa', 4 => 'Hadir'][(int) $record->getAttribute('priority')],
                'mixed' => (int) $record->getAttribute('status_count') > 1,
            ])->sortBy('date')->values();

            return [
                'id' => $student->id, 'name' => $student->name, 'nis' => $student->nis,
                'days' => $days, 'totals' => $days->countBy('status'),
            ];
        });

        return Inertia::render('admin/attendance/recap', [
            'filters' => $filters, 'classes' => $this->classes(), 'students' => $students,
        ]);
    }

    /** @return array{date: string, month: string, academic_year: string, semester: string, class_name: string} */
    private function filters(AttendanceReportRequest $request): array
    {
        $year = now()->month >= 7 ? now()->year : now()->year - 1;

        return [
            'date' => $request->validated('date') ?? today()->toDateString(),
            'month' => $request->validated('month') ?? now()->format('Y-m'),
            'academic_year' => $request->validated('academic_year') ?? $year.'/'.($year + 1),
            'semester' => $request->validated('semester') ?? (now()->month >= 7 ? 'Ganjil' : 'Genap'),
            'class_name' => $request->validated('class_name') ?? '',
        ];
    }

    /** @param array{academic_year: string, semester: string, class_name: string} $filters
     * @return Builder<TeachingAssignment>
     */
    private function assignments(array $filters): Builder
    {
        return TeachingAssignment::query()->where('academic_year', $filters['academic_year'])
            ->where('semester', $filters['semester'])
            ->when($filters['class_name'] !== '', fn (Builder $query) => $query->where('class_name', $filters['class_name']));
    }

    /** @return list<string> */
    private function classes(): array
    {
        return array_values(TeachingAssignment::query()->select('class_name')->distinct()->orderBy('class_name')
            ->get()->map(fn (TeachingAssignment $assignment): string => $assignment->class_name)->all());
    }
}
