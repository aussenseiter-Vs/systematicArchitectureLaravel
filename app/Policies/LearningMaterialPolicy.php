<?php

namespace App\Policies;

use App\Models\LearningMaterial;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;

class LearningMaterialPolicy
{
    public function create(User $user, TeachingAssignment $assignment): bool
    {
        return $user->is_active && $user->hasModuleRole('lms', 'guru') && $assignment->teacher_id === $user->id;
    }

    public function study(User $user, TeachingAssignment $assignment): bool
    {
        return $this->studentAccess($user, $assignment, false) !== null;
    }

    public function update(User $user, LearningMaterial $material): bool
    {
        return $this->create($user, $material->teachingAssignment);
    }

    public function delete(User $user, LearningMaterial $material): bool
    {
        return $this->update($user, $material);
    }

    public function view(User $user, LearningMaterial $material): bool
    {
        if ($this->update($user, $material)) {
            return true;
        }

        $assignment = $material->teachingAssignment;
        if ($user->is_active && $user->hasModuleRole('lms', 'guru') && $material->is_global
            && LearningMaterial::activeAssignments()->whereKey($assignment->id)->exists()
            && LearningMaterial::activeAssignments()->where('teacher_id', $user->id)
                ->where('subject_name', $assignment->subject_name)
                ->where('academic_year', $assignment->academic_year)->where('semester', $assignment->semester)->exists()) {
            return true;
        }

        return $this->complete($user, $material);
    }

    public function complete(User $user, LearningMaterial $material): bool
    {
        $student = $this->studentAccess($user, $material->teachingAssignment, $material->is_global);

        return $student !== null && $material->lockReason($student) === null;
    }

    private function studentAccess(User $user, TeachingAssignment $assignment, bool $shared): ?Student
    {
        if (! $user->is_active || ! $user->hasModuleRole('lms', 'siswa')) {
            return null;
        }

        $student = $user->student()->where('is_active', true)->first();
        if ($student === null || blank($student->class_name)
            || ! LearningMaterial::activeAssignments()->whereKey($assignment->id)->exists()) {
            return null;
        }

        if ($student->class_name === $assignment->class_name) {
            return $student;
        }

        if ($shared && LearningMaterial::activeAssignments()->where('class_name', $student->class_name)
            ->where('subject_name', $assignment->subject_name)->where('academic_year', $assignment->academic_year)
            ->where('semester', $assignment->semester)->exists()) {
            return $student;
        }

        return null;
    }
}
