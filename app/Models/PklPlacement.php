<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $approval_wali_kelas_status
 * @property string $approval_guru_bk_status
 * @property string $approval_kesiswaan_status
 * @property string $approval_kepala_jurusan_status
 */
class PklPlacement extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'diajukan';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'student_id',
        'pkl_workplace_id',
        'pkl_supervisor_id',
        'starts_at',
        'ends_at',
        'academic_year',
        'notes',
        'status',
        'approval_wali_kelas_status',
        'approval_wali_kelas_notes',
        'approval_wali_kelas_at',
        'approval_wali_kelas_by',
        'approval_guru_bk_status',
        'approval_guru_bk_notes',
        'approval_guru_bk_at',
        'approval_guru_bk_by',
        'approval_kesiswaan_status',
        'approval_kesiswaan_notes',
        'approval_kesiswaan_at',
        'approval_kesiswaan_by',
        'approval_kepala_jurusan_status',
        'approval_kepala_jurusan_notes',
        'approval_kepala_jurusan_at',
        'approval_kepala_jurusan_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'approval_wali_kelas_at' => 'datetime',
            'approval_guru_bk_at' => 'datetime',
            'approval_kesiswaan_at' => 'datetime',
            'approval_kepala_jurusan_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<PklWorkplace, $this> */
    public function workplace(): BelongsTo
    {
        return $this->belongsTo(PklWorkplace::class, 'pkl_workplace_id');
    }

    /** @return BelongsTo<PklSupervisor, $this> */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(PklSupervisor::class, 'pkl_supervisor_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->approval_wali_kelas_status === 'approved'
            && $this->approval_guru_bk_status === 'approved'
            && $this->approval_kesiswaan_status === 'approved'
            && $this->approval_kepala_jurusan_status === 'approved';
    }

    public function approvalStageFor(User $user): ?string
    {
        if ($this->status !== self::STATUS_SUBMITTED) {
            return null;
        }

        if ($this->approval_wali_kelas_status === 'pending') {
            return $user->hasModuleRole('pkl', 'wali_kelas')
                && $this->hasHomeroomAssignment($user)
                    ? 'wali_kelas'
                    : null;
        }

        if ($this->approval_wali_kelas_status !== 'approved') {
            return null;
        }

        if ($this->approval_guru_bk_status === 'pending') {
            return $user->hasModuleRole('pkl', 'guru_bk')
                && $this->hasGuidanceAssignment($user)
                    ? 'guru_bk'
                    : null;
        }

        if ($this->approval_guru_bk_status !== 'approved') {
            return null;
        }

        if ($this->approval_kesiswaan_status === 'pending') {
            return $user->hasModuleRole('pkl', 'kesiswaan') ? 'kesiswaan' : null;
        }

        if ($this->approval_kesiswaan_status !== 'approved') {
            return null;
        }

        if ($this->approval_kepala_jurusan_status === 'pending') {
            return $user->hasModuleRole('pkl', 'kepala_jurusan') ? 'kepala_jurusan' : null;
        }

        return null;
    }

    public function canApproveBy(User $user): bool
    {
        return $this->approvalStageFor($user) !== null;
    }

    /** @return array<int, array{key: string, label: string, status: string, notes: string|null, at: Carbon|null}> */
    public function approvalProgress(): array
    {
        return collect([
            'wali_kelas' => 'Wali Kelas',
            'guru_bk' => 'Guru BK',
            'kesiswaan' => 'Kesiswaan',
            'kepala_jurusan' => 'Kepala Jurusan',
        ])->map(function (string $label, string $stage): array {
            $approver = $this->{'approver'.Str::studly($stage)};

            return [
                'key' => $stage,
                'label' => $label,
                'status' => $this->{"approval_{$stage}_status"},
                'notes' => $this->{"approval_{$stage}_notes"},
                'at' => $this->{"approval_{$stage}_at"},
                'approver' => $approver?->name,
            ];
        })->values()->all();
    }

    /** @return BelongsTo<User, $this> */
    public function approverWaliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_wali_kelas_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approverGuruBk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_guru_bk_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approverKesiswaan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_kesiswaan_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approverKepalaJurusan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_kepala_jurusan_by');
    }

    private function hasHomeroomAssignment(User $user): bool
    {
        return $user->homeroomAssignments()
            ->where('class_name', $this->student?->class_name)
            ->where('academic_year', $this->academic_year)
            ->where('semester', self::currentSemester())
            ->exists();
    }

    private function hasGuidanceAssignment(User $user): bool
    {
        return $user->teachingAssignments()
            ->where('class_name', $this->student?->class_name)
            ->where('academic_year', $this->academic_year)
            ->where('semester', self::currentSemester())
            ->whereRaw('LOWER(subject_name) IN (?, ?)', ['bk', 'bimbingan konseling'])
            ->exists();
    }

    private static function currentSemester(): string
    {
        return now()->month >= 7 ? 'Ganjil' : 'Genap';
    }

    /** @param Builder<PklPlacement> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [self::STATUS_DRAFT, self::STATUS_SUBMITTED, self::STATUS_APPROVED]);
    }
}
