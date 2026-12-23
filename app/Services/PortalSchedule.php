<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PortalSchedule
{
    public static function week(Builder $query, CarbonInterface $today): Collection
    {
        $start = $today->copy()->startOfWeek(CarbonInterface::MONDAY);
        $end = $start->copy()->addDays(6)->endOfDay();

        return $query->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->whereNull('schedule_date')->orWhereBetween('schedule_date', [$start->toDateString(), $end]))
            ->orderBy('start_time')->get()->map(function ($row) {
                $day = $row->schedule_date
                    ? Carbon::parse($row->schedule_date)->format('l')
                    : ucfirst(strtolower(trim((string) $row->day_of_week)));
                $row->day_of_week = $day;

                return $row;
            })->filter(fn ($row) => in_array($row->day_of_week, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], true))
            ->sortBy(fn ($row) => array_search($row->day_of_week, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], true))->values();
    }
}
