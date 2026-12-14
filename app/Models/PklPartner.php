<?php

namespace App\Models;

use Database\Factories\PklPartnerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PklPartner extends Model
{
    /** @use HasFactory<PklPartnerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'business_field',
        'address',
        'contact_name',
        'phone',
        'maximum_capacity',
    ];

    /** @return HasMany<PklMemorandum, $this> */
    public function memoranda(): HasMany
    {
        return $this->hasMany(PklMemorandum::class);
    }
}
