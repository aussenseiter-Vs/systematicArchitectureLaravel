<?php

namespace App\Models;

use Database\Factories\TeachingAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TeachingAssignment extends Model
{
    /** @use HasFactory<TeachingAssignmentFactory> */
    use HasFactory;

    protected $fillable = ['teacher_id', 'subject_name', 'class_name', 'academic_year', 'semester'];

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return HasMany<LmsStudentGrade, $this> */
    public function studentGrades(): HasMany
    {
        return $this->hasMany(LmsStudentGrade::class);
    }

    /** @return HasMany<LessonPlanModule, $this> */
    public function lessonPlanModules(): HasMany
    {
        return $this->hasMany(LessonPlanModule::class);
    }

    /** @return HasOne<LmsGradeWeight, $this> */
    public function gradeWeight(): HasOne
    {
        return $this->hasOne(LmsGradeWeight::class);
    }
}
