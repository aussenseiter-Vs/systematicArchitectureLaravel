<?php

namespace App\Models;

use Database\Factories\PklWorkplaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $maximum_capacity
 * @property int $active_placements_count
 */
class PklWorkplace extends Model
{
    /** @use HasFactory<PklWorkplaceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'address', 'industry', 'contact_name', 'phone', 'maximum_capacity'];

    /** @return HasMany<PklMemorandum, $this> */
    public function memorandums(): HasMany
    {
        return $this->hasMany(PklMemorandum::class);
    }

    /** @return HasMany<PklPlacement, $this> */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class);
    }
}
