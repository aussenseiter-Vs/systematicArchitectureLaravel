<?php

namespace App\Models;

use Database\Factories\SpmbApplicantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class SpmbApplicant extends Model
{
    /** @use HasFactory<SpmbApplicantFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const MINIMUM_ACCEPTANCE_PAYMENT = 2_000_000;

    protected $fillable = [
        'application_number',
        'applicant_name',
        'gender',
        'religion',
        'address',
        'parent_name',
        'previous_school',
        'phone',
        'intended_program',
        'status',
        'payment_amount',
        'is_paid',
        'paid_at',
        'paid_by',
        'admin_notes',
        'processed_by',
        'processed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_amount' => 'decimal:2',
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function paymentRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatePaymentAmount(float $amount): void
    {
        if ($this->is_paid) {
            throw new \LogicException('Paid applicants cannot have their payment amount changed.');
        }

        $this->payment_amount = $amount;

        if (
            $amount >= self::MINIMUM_ACCEPTANCE_PAYMENT
            && $this->status !== self::STATUS_REJECTED
        ) {
            $this->status = self::STATUS_ACCEPTED;
            $actorId = Auth::guard('spmb')->id();
            if ($actorId !== null && (int) $actorId > 0) {
                $this->processed_by = (int) $actorId;
            }
            $this->processed_at = now();
        }
    }

    public function markPaid(): void
    {
        if ((float) $this->payment_amount <= 0) {
            throw new \LogicException('A payment amount is required before marking an applicant paid.');
        }

        $this->is_paid = true;
        $this->paid_at = now();
        $actorId = Auth::guard('spmb')->id();
        if ($actorId !== null && (int) $actorId > 0) {
            $this->paid_by = (int) $actorId;
        }
    }

    public function unmarkPaid(): void
    {
        $this->is_paid = false;
        $this->paid_at = null;
        $this->paid_by = null;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACCEPTED => 'Diterima',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu',
        };
    }
}
