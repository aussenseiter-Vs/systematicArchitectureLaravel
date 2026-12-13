<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonImmutable;

/**
 * @property CarbonImmutable $attendance_date
 */
class AttendanceRecord extends Model
{
    public const STATUS_PRESENT = 'present';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_SICK = 'sick';

    public const STATUS_ABSENT = 'absent';

    public const SOURCE_QR = 'qr';

    public const SOURCE_MANUAL = 'manual';

    public const STATUSES = [
        self::STATUS_PRESENT,
        self::STATUS_EXCUSED,
        self::STATUS_SICK,
        self::STATUS_ABSENT,
    ];

    protected $fillable = [
        'teaching_assignment_id',
        'student_id',
        'attendance_session_id',
        'attendance_date',
        'status',
        'source',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function attendanceSession(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
