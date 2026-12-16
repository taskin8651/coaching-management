<?php

namespace App\Models;

use App\Traits\Auditable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_current',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    public function startsOn(): \Carbon\Carbon
    {
        if ($this->start_date) {
            return $this->start_date->copy()->startOfDay();
        }

        if (preg_match('/^(\d{4})/', $this->name, $matches)) {
            return \Carbon\Carbon::createMidnightDate((int) $matches[1], 4, 1);
        }

        return $this->end_date?->copy()->subYear()->addDay() ?? now()->startOfYear();
    }

    public function endsOn(): \Carbon\Carbon
    {
        return $this->end_date?->copy()->endOfDay() ?? $this->startsOn()->addYear()->subDay()->endOfDay();
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
