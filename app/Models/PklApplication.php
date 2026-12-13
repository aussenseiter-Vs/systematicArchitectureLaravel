<?php

namespace App\Models;

use Database\Factories\PklApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PklApplication extends Model
{
    /** @use HasFactory<PklApplicationFactory> */
    use HasFactory;

    protected $fillable = [
        'pkl_partner_id', 'applicant_name', 'email', 'phone', 'class_name',
        'proposed_partner_name', 'proposed_partner_business_field', 'proposed_partner_address',
        'note', 'status',
    ];

    /** @return BelongsTo<PklPartner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(PklPartner::class, 'pkl_partner_id');
    }
}
