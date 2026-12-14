<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AttendanceSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property CarbonImmutable $date
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable $closes_at
 * @property CarbonImmutable|null $closed_at
 * @property string|null $token
 * @property int|null $created_by
 */
class AttendanceSession extends Model
{
    /** @use HasFactory<AttendanceSessionFactory> */
    use HasFactory;

    public const TOKEN_TTL_SECONDS = 30;

    public const TOKEN_GRACE_SLOTS = 4;

    protected $fillable = [
        'teaching_assignment_id',
        'date',
        'opened_at',
        'closes_at',
        'closed_at',
        'token',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'opened_at' => 'datetime',
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $session): void {
            $session->token ??= (string) Str::uuid();
        });
    }

    /** @return BelongsTo<TeachingAssignment, $this> */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null && $this->closes_at->isFuture();
    }

    public function dynamicToken(?int $slot = null): string
    {
        $slot ??= intdiv((int) now()->timestamp, self::TOKEN_TTL_SECONDS);

        return $this->token.'.'.$slot.'.'.$this->signature($slot);
    }

    public static function secondsUntilTokenRefresh(): int
    {
        return self::TOKEN_TTL_SECONDS - ((int) now()->timestamp % self::TOKEN_TTL_SECONDS);
    }

    public static function findFromDynamicToken(string $dynamicToken): ?self
    {
        $parts = explode('.', $dynamicToken);

        if (count($parts) !== 3 || ! ctype_digit($parts[1])) {
            return null;
        }

        [$token, $slot, $signature] = $parts;
        $slotNumber = (int) $slot;
        $currentSlot = intdiv((int) now()->timestamp, self::TOKEN_TTL_SECONDS);

        if ($slotNumber > $currentSlot || $currentSlot - $slotNumber > self::TOKEN_GRACE_SLOTS) {
            return null;
        }

        $session = self::query()->where('token', $token)->first();

        if ($session === null || ! hash_equals($session->signature($slotNumber), $signature)) {
            return null;
        }

        return $session;
    }

    private function signature(int $slot): string
    {
        return substr(hash_hmac('sha256', $this->token.'|'.$slot, (string) config('app.key')), 0, 16);
    }
}
