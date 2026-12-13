<?php

namespace App\Models;

use Database\Factories\HomeroomAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeroomAssignment extends Model
{
    /** @use HasFactory<HomeroomAssignmentFactory> */
    use HasFactory;

    protected $fillable = ['teacher_id', 'class_name', 'academic_year', 'semester'];

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
