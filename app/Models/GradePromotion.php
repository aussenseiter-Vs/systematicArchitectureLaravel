<?php

namespace App\Models;

use Database\Factories\GradePromotionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradePromotion extends Model
{
    /** @use HasFactory<GradePromotionFactory> */
    use HasFactory;

    protected $fillable = [
        'executed_by',
        'source_class',
        'academic_year',
        'affected_students',
        'graduated_students',
        'skipped_students',
        'executed_at',
    ];

    protected function casts(): array
    {
        return ['executed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
