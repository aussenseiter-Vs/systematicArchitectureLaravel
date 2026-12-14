<?php

namespace App\Models;

use Database\Factories\TaskSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskSubmission extends Model
{
    /** @use HasFactory<TaskSubmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'learning_task_id', 'student_id', 'task_group_id', 'answer', 'link_url',
        'file_path', 'file_name', 'submitted_at', 'revision', 'score', 'feedback', 'graded_at', 'graded_by',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'graded_at' => 'datetime', 'score' => 'decimal:2', 'revision' => 'integer'];
    }

    /** @return BelongsTo<LearningTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(LearningTask::class, 'learning_task_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<TaskGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class, 'task_group_id');
    }
}
