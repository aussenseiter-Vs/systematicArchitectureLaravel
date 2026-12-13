<?php

namespace App\Models;

use Database\Factories\MaterialCompletionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialCompletion extends Model
{
    /** @use HasFactory<MaterialCompletionFactory> */
    use HasFactory;

    protected $fillable = ['learning_material_id', 'student_id'];
}
