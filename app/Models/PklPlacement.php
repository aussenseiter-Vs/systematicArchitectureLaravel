<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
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
        return $this->status === self::STATUS_APPROVED;
    }

    /** @param Builder<PklPlacement> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [self::STATUS_DRAFT, self::STATUS_SUBMITTED, self::STATUS_APPROVED]);
    }
}
