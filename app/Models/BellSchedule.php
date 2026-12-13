<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BellSchedule extends Model
{
    protected $fillable = [
        'school_starts_at',
        'minutes_per_period',
        'break_minutes',
        'periods_per_day',
    ];

    protected function casts(): array
    {
        return [
            'minutes_per_period' => 'integer',
            'break_minutes' => 'integer',
            'periods_per_day' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(['id' => 1], [
            'school_starts_at' => '06:30:00',
            'minutes_per_period' => 45,
            'break_minutes' => 20,
            'periods_per_day' => 11,
        ]);
    }

    /**
     * @return list<array{period: int|null, starts_at: string, ends_at: string, is_break: bool}>
     */
    public function grid(): array
    {
        $time = Carbon::createFromFormat('H:i', substr($this->school_starts_at, 0, 5));
        $grid = [];
        $breakAfter = [4, 7];

        for ($period = 1; $period <= $this->periods_per_day; $period++) {
            $startsAt = $time->copy();
            $time->addMinutes($this->minutes_per_period);
            $grid[] = [
                'period' => $period,
                'starts_at' => $startsAt->format('H:i'),
                'ends_at' => $time->format('H:i'),
                'is_break' => false,
            ];

            if ($this->break_minutes > 0 && in_array($period, $breakAfter, true) && $period < $this->periods_per_day) {
                $breakStart = $time->copy();
                $time->addMinutes($this->break_minutes);
                $grid[] = [
                    'period' => null,
                    'starts_at' => $breakStart->format('H:i'),
                    'ends_at' => $time->format('H:i'),
                    'is_break' => true,
                ];
            }
        }

        return $grid;
    }

    /** @return array{starts_at: string, ends_at: string}|null */
    public function block(int $periodStart, int $periodCount): ?array
    {
        $periods = collect($this->grid())->whereNotNull('period')->keyBy('period');
        $periodEnd = $periodStart + $periodCount - 1;

        if ($periodCount < 1 || ! $periods->has($periodStart) || ! $periods->has($periodEnd)) {
            return null;
        }

        return [
            'starts_at' => $periods[$periodStart]['starts_at'],
            'ends_at' => $periods[$periodEnd]['ends_at'],
        ];
    }
}
