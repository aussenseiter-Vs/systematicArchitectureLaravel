<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\LearningTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface|null $opens_at
 * @property CarbonInterface $due_at
 */
class LearningTask extends Model
{
    /** @use HasFactory<LearningTaskFactory> */
    use HasFactory;

    protected $fillable = ['teaching_assignment_id', 'title', 'instructions', 'opens_at', 'due_at', 'is_open', 'is_group', 'file_path', 'file_name'];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'due_at' => 'datetime', 'is_open' => 'boolean', 'is_group' => 'boolean'];
    }

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /** @return HasMany<TaskSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /** @return HasMany<TaskGroup, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(TaskGroup::class);
    }

    public function closedReason(): ?string
    {
        return match (true) {
            ! $this->is_open => 'Tugas ditutup oleh guru.',
            $this->opens_at !== null && $this->opens_at->isFuture() => 'Waktu pengumpulan belum dimulai.',
            $this->due_at->lt(now()) => 'Batas waktu pengumpulan sudah berakhir.',
            default => null,
        };
    }
}
