<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PklMemorandumFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 */
class PklMemorandum extends Model
{
    /** @use HasFactory<PklMemorandumFactory> */
    use HasFactory;

    protected $fillable = [
        'pkl_partner_id',
        'uploaded_by',
        'title',
        'agreement_number',
        'starts_on',
        'ends_on',
        'description',
        'file_path',
        'original_file_name',
        'file_size',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<PklPartner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(PklPartner::class, 'pkl_partner_id');
    }
}
