<?php

namespace App\Policies;

use App\Models\LearningTask;
use App\Models\TaskGroup;
use App\Models\TaskGroupMember;
use App\Models\TaskSubmission;
use App\Models\TeachingAssignment;
use App\Models\User;

class LearningTaskPolicy
{
    public function create(User $user, TeachingAssignment $assignment): bool
    {
        return $user->is_active && $user->hasModuleRole('lms', 'guru') && $assignment->teacher_id === $user->id;
    }

    public function study(User $user, TeachingAssignment $assignment): bool
    {
        if (! $user->is_active || ! $user->hasModuleRole('lms', 'siswa')) {
            return false;
        }
        $student = $user->student()->where('is_active', true)->first();
        $teacher = $assignment->teacher;

        return $student !== null && filled($student->class_name) && $student->class_name === $assignment->class_name
            && $teacher->is_active && $teacher->hasModuleRole('lms', 'guru');
    }

    public function update(User $user, LearningTask $task): bool
    {
        return $this->create($user, $task->teachingAssignment);
    }

    public function view(User $user, LearningTask $task): bool
    {
        return $this->update($user, $task) || $this->study($user, $task->teachingAssignment);
    }

    public function submit(User $user, LearningTask $task): bool
    {
        if (! $this->study($user, $task->teachingAssignment)) {
            return false;
        }
        if (! $task->is_group) {
            return true;
        }

        return TaskGroup::query()->where('learning_task_id', $task->id)->where('leader_id', $user->student()->value('id'))->exists();
    }

    public function submission(User $user, TaskSubmission $submission): bool
    {
        if ($this->update($user, $submission->task)) {
            return true;
        }
        if (! $this->study($user, $submission->task->teachingAssignment)) {
            return false;
        }
        $studentId = $user->student()->value('id');

        return $submission->task_group_id === null
            ? $submission->student_id === $studentId
            : TaskGroupMember::query()->where('task_group_id', $submission->task_group_id)->where('student_id', $studentId)->exists();
    }

    public function grade(User $user, TaskSubmission $submission): bool
    {
        return $this->update($user, $submission->task);
    }
}
