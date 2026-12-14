<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AttendanceRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable $recorded_at
 */
class AttendanceRecord extends Model
{
    /** @use HasFactory<AttendanceRecordFactory> */
    use HasFactory;

    public const STATUS_PRESENT = 'Hadir';

    public const STATUS_ABSENT = 'Alpa';

    public const STATUS_SICK = 'Sakit';

    public const STATUS_EXCUSED = 'Izin';

    public const SOURCE_QR = 'qr';

    public const SOURCE_MANUAL = 'manual';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PRESENT,
        self::STATUS_ABSENT,
        self::STATUS_SICK,
        self::STATUS_EXCUSED,
    ];

    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'status',
        'recorded_at',
        'source',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
