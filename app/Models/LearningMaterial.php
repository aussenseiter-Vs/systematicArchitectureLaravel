<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonInterface|null $opens_at */
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use HasFactory;

    protected $fillable = [
        'teaching_assignment_id', 'title', 'description', 'link_url', 'file_path',
        'original_filename', 'access_mode', 'manually_open', 'opens_at', 'is_global',
    ];

    protected function casts(): array
    {
        return ['manually_open' => 'boolean', 'opens_at' => 'datetime', 'is_global' => 'boolean'];
    }

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /** @return Builder<TeachingAssignment> */
    public static function activeAssignments(): Builder
    {
        return TeachingAssignment::query()->whereHas('teacher', fn (Builder $teacher) => $teacher
            ->where('is_active', true)->whereHas('roles', fn (Builder $roles) => $roles
            ->where('kode', 'guru')->whereHas('module', fn (Builder $module) => $module->where('kode', 'lms'))));
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     * @return Builder<LearningMaterial>
     */
    public function scopeVisibleFor(Builder $query, TeachingAssignment $assignment): Builder
    {
        return $query->whereIn('teaching_assignment_id', static::activeAssignments()->select('id'))
            ->where(fn (Builder $visible) => $visible
                ->where('teaching_assignment_id', $assignment->id)
                ->orWhere(fn (Builder $global) => $global->where('is_global', true)
                    ->whereHas('teachingAssignment', fn (Builder $source) => $source
                        ->where('subject_name', $assignment->subject_name)
                        ->where('academic_year', $assignment->academic_year)
                        ->where('semester', $assignment->semester))));
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     * @return Builder<LearningMaterial>
     */
    public function scopeWithPreviousId(Builder $query): Builder
    {
        return $query->addSelect(['previous_id' => static::query()->from('learning_materials as previous_materials')
            ->select('previous_materials.id')
            ->whereColumn('previous_materials.teaching_assignment_id', 'learning_materials.teaching_assignment_id')
            ->whereColumn('previous_materials.id', '<', 'learning_materials.id')
            ->orderByDesc('previous_materials.id')->limit(1)]);
    }

    public function previousId(): ?int
    {
        if (array_key_exists('previous_id', $this->getAttributes())) {
            $id = $this->getAttribute('previous_id');
        } else {
            $id = static::query()->where('teaching_assignment_id', $this->teaching_assignment_id)
                ->where('id', '<', $this->id)->orderByDesc('id')->value('id');
        }

        return $id === null ? null : (int) $id;
    }

    /** @param list<int>|null $completedIds */
    public function lockReason(Student $student, ?array $completedIds = null): ?string
    {
        return match ($this->access_mode) {
            'free' => null,
            'manual' => $this->manually_open ? null : 'Menunggu dibuka oleh guru.',
            'scheduled' => $this->opens_at !== null && $this->opens_at->lte(now()) ? null : 'Jadwal akses belum dimulai.',
            'sequential' => $this->previousCompleted($student, $completedIds) ? null : 'Selesaikan materi sebelumnya terlebih dahulu.',
        };
    }

    /** @param list<int>|null $completedIds */
    private function previousCompleted(Student $student, ?array $completedIds): bool
    {
        $previousId = $this->previousId();

        if ($previousId === null) {
            return true;
        }

        return $completedIds !== null
            ? in_array($previousId, $completedIds, true)
            : MaterialCompletion::query()->where('student_id', $student->id)->where('learning_material_id', $previousId)->exists();
    }
}
