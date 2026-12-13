<?php

namespace App\Models;

use Database\Factories\PklSupervisorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PklSupervisor extends Model
{
    /** @use HasFactory<PklSupervisorFactory> */
    use HasFactory;

    protected $fillable = ['employee_number', 'name', 'phone', 'email'];
}
