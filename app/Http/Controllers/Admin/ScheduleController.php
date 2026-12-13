<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BellSchedule;
use App\Models\ScheduleEntry;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScheduleController extends Controller
{
    private const WEEKDAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function index(Request $request): Response
    {
        $filters = $this->periodFilters($request);
        $validated = $request->validate([
            'hari' => ['nullable', 'integer', 'between:1,6'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $schedules = ScheduleEntry::query()
            ->with(['teachingAssignment.teacher'])
            ->whereHas('teachingAssignment', fn (Builder $query) => $query
                ->where('academic_year', $filters['academic_year'])
                ->where('semester', $filters['semester']))
            ->when($validated['hari'] ?? null, fn (Builder $query, int $weekday) => $query->where('weekday', $weekday))
            ->when($validated['q'] ?? null, fn (Builder $query, string $search) => $query->whereHas(
                'teachingAssignment',
                fn (Builder $assignment) => $assignment
                    ->where('class_name', 'like', '%'.$search.'%')
                    ->orWhere('subject_name', 'like', '%'.$search.'%')
                    ->orWhereHas('teacher', fn (Builder $teacher) => $teacher->where('name', 'like', '%'.$search.'%')),
            ))
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/schedules/index', [
            'schedules' => $schedules,
            'filters' => [...$filters, 'hari' => $validated['hari'] ?? '', 'q' => $validated['q'] ?? ''],
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function create(Request $request): Response
    {
        $filters = $this->periodFilters($request);

        return Inertia::render('admin/schedules/form', [
            'schedule' => null,
            'assignments' => $this->assignments($filters),
            'filters' => $filters,
            'weekdays' => self::WEEKDAYS,
            'periods' => BellSchedule::current()->grid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $filters = $this->periodFilters($request);
        $data = $this->validatedSchedule($request, $filters);
        $assignment = TeachingAssignment::query()->findOrFail($data['teaching_assignment_id']);
        $block = BellSchedule::current()->block($data['period_start'], $data['period_count']);

        if ($block === null) {
            return back()->withInput()->withErrors(['period_count' => 'Rentang JP melebihi jumlah JP per hari.']);
        }
        if ($message = $this->conflict($assignment, $data['weekday'], $block['starts_at'], $block['ends_at'])) {
            return back()->withInput()->withErrors(['period_start' => $message]);
        }

        ScheduleEntry::create([...$data, ...$block]);

        return to_route('admin.schedules.index', $filters)->with('status', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Request $request, ScheduleEntry $schedule): Response
    {
        $filters = $this->periodFilters($request);
        abort_unless(
            $schedule->teachingAssignment()->where('academic_year', $filters['academic_year'])->where('semester', $filters['semester'])->exists(),
            404,
        );

        return Inertia::render('admin/schedules/form', [
            'schedule' => $schedule->load('teachingAssignment.teacher'),
            'assignments' => $this->assignments($filters),
            'filters' => $filters,
            'weekdays' => self::WEEKDAYS,
            'periods' => BellSchedule::current()->grid(),
        ]);
    }

    public function update(Request $request, ScheduleEntry $schedule): RedirectResponse
    {
        $filters = $this->periodFilters($request);
        abort_unless(
            $schedule->teachingAssignment()->where('academic_year', $filters['academic_year'])->where('semester', $filters['semester'])->exists(),
            404,
        );
        $data = $this->validatedSchedule($request, $filters);
        $assignment = TeachingAssignment::query()->findOrFail($data['teaching_assignment_id']);
        $block = BellSchedule::current()->block($data['period_start'], $data['period_count']);

        if ($block === null) {
            return back()->withInput()->withErrors(['period_count' => 'Rentang JP melebihi jumlah JP per hari.']);
        }
        if ($message = $this->conflict($assignment, $data['weekday'], $block['starts_at'], $block['ends_at'], $schedule->id)) {
            return back()->withInput()->withErrors(['period_start' => $message]);
        }

        $schedule->update([...$data, ...$block]);

        return to_route('admin.schedules.index', $filters)->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Request $request, ScheduleEntry $schedule): RedirectResponse
    {
        $filters = $this->periodFilters($request);
        abort_unless(
            $schedule->teachingAssignment()->where('academic_year', $filters['academic_year'])->where('semester', $filters['semester'])->exists(),
            404,
        );
        $schedule->delete();

        return to_route('admin.schedules.index', $filters)->with('status', 'Jadwal berhasil dihapus.');
    }

    public function bellSchedule(): Response
    {
        $settings = BellSchedule::current();

        return Inertia::render('admin/schedules/bell-schedule', [
            'settings' => $settings,
            'grid' => $settings->grid(),
        ]);
    }

    public function updateBellSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_starts_at' => ['required', 'date_format:H:i'],
            'minutes_per_period' => ['required', 'integer', 'between:10,120'],
            'break_minutes' => ['required', 'integer', 'between:0,120'],
            'periods_per_day' => ['required', 'integer', 'between:1,16'],
        ]);
        [$hour, $minute] = array_map('intval', explode(':', $data['school_starts_at']));
        $breakCount = count(array_filter([4, 7], fn (int $afterPeriod): bool => $data['periods_per_day'] > $afterPeriod));
        $minutesUntilMidnight = 1440 - ($hour * 60 + $minute);
        $schoolDayDuration = ($data['minutes_per_period'] * $data['periods_per_day'])
            + ($data['break_minutes'] * $breakCount);

        if ($schoolDayDuration > $minutesUntilMidnight) {
            return back()->withInput()->withErrors([
                'periods_per_day' => 'Total durasi jam pelajaran dan istirahat harus berakhir sebelum tengah malam.',
            ]);
        }

        BellSchedule::current()->update($data);

        return to_route('admin.bell-schedule.edit')
            ->with('status', 'Pengaturan jam tersimpan. Jadwal yang ada tidak berubah sampai diedit atau diimpor ulang.');
    }

    public function importPage(Request $request): Response
    {
        $filters = $this->periodFilters($request);

        return Inertia::render('admin/schedules/import', [
            'filters' => $filters,
            'grid' => BellSchedule::current()->grid(),
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        $filters = $this->periodFilters($request);
        $assignments = $this->assignments($filters);
        $rows = $assignments->map(fn (TeachingAssignment $assignment): array => [
            '',
            $assignment->teacher->email,
            $assignment->subject_name,
            $assignment->class_name,
            '',
            '',
            '',
        ])->all();

        return $this->downloadCsv('template-jadwal.csv', $rows);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->periodFilters($request);
        $schedules = ScheduleEntry::query()
            ->with('teachingAssignment.teacher')
            ->whereHas('teachingAssignment', fn (Builder $query) => $query
                ->where('academic_year', $filters['academic_year'])
                ->where('semester', $filters['semester']))
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->get();
        $rows = $schedules->map(fn (ScheduleEntry $schedule): array => [
            self::WEEKDAYS[$schedule->weekday],
            $schedule->teachingAssignment->teacher->email,
            $schedule->teachingAssignment->subject_name,
            $schedule->teachingAssignment->class_name,
            $schedule->period_start,
            $schedule->period_count,
            $schedule->room,
        ])->all();

        return $this->downloadCsv('jadwal-'.str_replace('/', '-', $filters['academic_year']).'-'.$filters['semester'].'.csv', $rows);
    }

    public function import(Request $request): RedirectResponse
    {
        $filters = $this->periodFilters($request);
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'replace' => ['nullable', 'boolean'],
        ]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        $headers = array_map(
            fn (?string $header): string => Str::lower(trim((string) $header)),
            fgetcsv($handle) ?: [],
        );
        $requiredHeaders = ['weekday', 'teacher_email', 'subject_name', 'class_name', 'period_start', 'period_count', 'room'];
        if (count(array_diff($requiredHeaders, $headers)) > 0
            || count($headers) !== count(array_unique($headers))
            || in_array('', $headers, true)) {
            fclose($handle);

            return back()->withErrors(['file' => 'Header CSV tidak sesuai template jadwal.']);
        }

        $grid = BellSchedule::current();
        $candidates = [];
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($line > 1001) {
                fclose($handle);

                return back()->withErrors(['file' => 'CSV dibatasi maksimal 1.000 baris jadwal.']);
            }
            if (count(array_filter($row, fn (?string $value): bool => filled($value))) === 0) {
                continue;
            }
            if (count($row) !== count($headers)) {
                $errors[] = "Baris {$line}: jumlah kolom tidak sesuai header CSV.";

                continue;
            }

            $input = array_combine($headers, $row);
            if (blank($input['weekday'] ?? null)
                && blank($input['period_start'] ?? null)
                && blank($input['period_count'] ?? null)) {
                continue;
            }
            $weekdayText = Str::lower(trim((string) ($input['weekday'] ?? '')));
            $weekday = array_search($weekdayText, array_map(Str::lower(...), self::WEEKDAYS), true);
            $input['weekday'] = $weekday ?: $weekdayText;
            $validator = Validator::make($input, [
                'weekday' => ['required', 'integer', 'between:1,6'],
                'teacher_email' => ['required', 'email'],
                'subject_name' => ['required', 'string', 'max:255'],
                'class_name' => ['required', 'string', 'max:100'],
                'period_start' => ['required', 'integer', 'between:1,'.$grid->periods_per_day],
                'period_count' => ['required', 'integer', 'between:1,'.$grid->periods_per_day],
                'room' => ['nullable', 'string', 'max:50'],
            ]);
            if ($validator->fails()) {
                $errors[] = "Baris {$line}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $data = $validator->validated();
            $assignment = TeachingAssignment::query()
                ->with('teacher')
                ->where('academic_year', $filters['academic_year'])
                ->where('semester', $filters['semester'])
                ->where('subject_name', $data['subject_name'])
                ->where('class_name', $data['class_name'])
                ->whereHas('teacher', fn (Builder $query) => $query->where('email', $data['teacher_email']))
                ->first();
            if (! $assignment) {
                $errors[] = "Baris {$line}: penugasan guru, mapel, dan kelas tidak ditemukan pada periode yang dipilih.";

                continue;
            }
            $block = $grid->block((int) $data['period_start'], (int) $data['period_count']);
            if ($block === null) {
                $errors[] = "Baris {$line}: rentang JP melebihi jumlah JP per hari.";

                continue;
            }
            $candidates[] = [
                'teaching_assignment_id' => $assignment->id,
                'weekday' => (int) $data['weekday'],
                'period_start' => (int) $data['period_start'],
                'period_count' => (int) $data['period_count'],
                'starts_at' => $block['starts_at'],
                'ends_at' => $block['ends_at'],
                'room' => $data['room'] ?: null,
                'assignment' => $assignment,
            ];
        }
        fclose($handle);

        $imported = [];
        $conflicts = [];
        DB::transaction(function () use ($request, $filters, $candidates, &$imported, &$conflicts): void {
            if ($request->boolean('replace') && $candidates !== []) {
                ScheduleEntry::query()->whereHas('teachingAssignment', fn (Builder $query) => $query
                    ->where('academic_year', $filters['academic_year'])
                    ->where('semester', $filters['semester']))
                    ->delete();
            }

            foreach ($candidates as $candidate) {
                /** @var TeachingAssignment $assignment */
                $assignment = $candidate['assignment'];
                $message = $this->conflict(
                    $assignment,
                    $candidate['weekday'],
                    $candidate['starts_at'],
                    $candidate['ends_at'],
                );
                if ($message !== null) {
                    $conflicts[] = $message;

                    continue;
                }

                unset($candidate['assignment']);
                ScheduleEntry::create($candidate);
                $imported[] = $assignment->teacher->name.' · '.$assignment->subject_name.' · '.$assignment->class_name;
            }
        });

        return to_route('admin.schedules.import-results')
            ->with('schedule_import_result', ['imported' => $imported, 'errors' => [...$errors, ...$conflicts]]);
    }

    public function importResults(): Response
    {
        return Inertia::render('admin/schedules/import-results', [
            'result' => session('schedule_import_result', ['imported' => [], 'errors' => []]),
        ]);
    }

    /**
     * @param  array{academic_year: string, semester: string}  $filters
     * @return Collection<int, TeachingAssignment>
     */
    private function assignments(array $filters): Collection
    {
        return TeachingAssignment::query()
            ->with('teacher:id,name,email')
            ->where('academic_year', $filters['academic_year'])
            ->where('semester', $filters['semester'])
            ->orderBy('class_name')
            ->orderBy('subject_name')
            ->get();
    }

    /**
     * @return array{academic_year: string, semester: string}
     */
    private function periodFilters(Request $request): array
    {
        $validated = $request->validate([
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['nullable', Rule::in(['Ganjil', 'Genap'])],
        ]);
        $now = now();
        $year = (int) $now->format('Y');
        $academicYear = $now->month >= 7 ? "{$year}/".($year + 1) : ($year - 1)."/{$year}";

        return [
            'academic_year' => $validated['academic_year'] ?? $academicYear,
            'semester' => $validated['semester'] ?? ($now->month >= 7 && $now->month <= 12 ? 'Ganjil' : 'Genap'),
        ];
    }

    /**
     * @param  array{academic_year: string, semester: string}  $filters
     * @return array{teaching_assignment_id: int, weekday: int, period_start: int, period_count: int, room: ?string}
     */
    private function validatedSchedule(Request $request, array $filters): array
    {
        $validated = $request->validate([
            'teaching_assignment_id' => [
                'required',
                'integer',
                Rule::exists('teaching_assignments', 'id')
                    ->where('academic_year', $filters['academic_year'])
                    ->where('semester', $filters['semester']),
            ],
            'weekday' => ['required', 'integer', 'between:1,6'],
            'period_start' => ['required', 'integer', 'between:1,'.BellSchedule::current()->periods_per_day],
            'period_count' => ['required', 'integer', 'between:1,'.BellSchedule::current()->periods_per_day],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        return [
            'teaching_assignment_id' => (int) $validated['teaching_assignment_id'],
            'weekday' => (int) $validated['weekday'],
            'period_start' => (int) $validated['period_start'],
            'period_count' => (int) $validated['period_count'],
            'room' => $validated['room'] ?? null,
        ];
    }

    private function conflict(
        TeachingAssignment $assignment,
        int $weekday,
        string $startsAt,
        string $endsAt,
        ?int $ignoreId = null,
    ): ?string {
        $overlapQuery = ScheduleEntry::query()
            ->where('weekday', $weekday)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->whereHas('teachingAssignment', fn (Builder $query) => $query
                ->where('academic_year', $assignment->academic_year)
                ->where('semester', $assignment->semester));

        if ((clone $overlapQuery)->whereHas('teachingAssignment', fn (Builder $query) => $query
            ->where('teacher_id', $assignment->teacher_id))->exists()) {
            return 'Guru ini sudah memiliki jadwal pada waktu yang beririsan.';
        }

        if ($overlapQuery->whereHas('teachingAssignment', fn (Builder $query) => $query
            ->where('class_name', $assignment->class_name))->exists()) {
            return 'Kelas ini sudah memiliki jadwal pada waktu yang beririsan.';
        }

        return null;
    }

    /**
     * @param  array<int, array<int, int|string|null>>  $rows
     */
    private function downloadCsv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['weekday', 'teacher_email', 'subject_name', 'class_name', 'period_start', 'period_count', 'room']);
            foreach ($rows as $row) {
                fputcsv($handle, array_map(function (int|string|null $value): int|string|null {
                    if (! is_string($value)) {
                        return $value;
                    }

                    return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
                        ? "'".$value
                        : $value;
                }, $row));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
