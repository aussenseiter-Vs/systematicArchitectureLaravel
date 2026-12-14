<?php

namespace App\Models;

use Database\Factories\TaskGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskGroup extends Model
{
    /** @use HasFactory<TaskGroupFactory> */
    use HasFactory;

    protected $fillable = ['learning_task_id', 'leader_id', 'name'];

    /** @return HasMany<TaskGroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(TaskGroupMember::class);
    }
}
