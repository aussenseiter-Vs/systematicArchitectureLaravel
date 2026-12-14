<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsGradeWeight extends Model
{
    protected $fillable = [
        'teaching_assignment_id',
        'task_weight',
        'midterm_weight',
        'final_weight',
        'conduct_weight',
    ];

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }
}
