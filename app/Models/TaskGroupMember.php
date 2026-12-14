<?php

namespace App\Models;

use Database\Factories\TaskGroupMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskGroupMember extends Model
{
    /** @use HasFactory<TaskGroupMemberFactory> */
    use HasFactory;

    protected $fillable = ['learning_task_id', 'task_group_id', 'student_id'];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
