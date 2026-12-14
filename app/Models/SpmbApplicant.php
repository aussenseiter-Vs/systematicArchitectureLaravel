<?php

namespace App\Models;

use Database\Factories\SpmbApplicantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpmbApplicant extends Model
{
    /** @use HasFactory<SpmbApplicantFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'application_number', 'applicant_name', 'gender', 'religion',
        'address', 'parent_name', 'previous_school', 'phone', 'intended_program', 'status',
    ];
}
