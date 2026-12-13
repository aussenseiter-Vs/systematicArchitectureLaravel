<?php

namespace App\Models;

use Database\Factories\PklMemorandumFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PklMemorandum extends Model
{
    /** @use HasFactory<PklMemorandumFactory> */
    use HasFactory;

    protected $table = 'pkl_memorandums';

    protected $fillable = [
        'pkl_workplace_id',
        'title',
        'agreement_number',
        'valid_from',
        'valid_until',
        'notes',
        'file_path',
        'original_filename',
        'file_size',
        'is_public',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<PklWorkplace, $this> */
    public function workplace(): BelongsTo
    {
        return $this->belongsTo(PklWorkplace::class, 'pkl_workplace_id');
    }
}
