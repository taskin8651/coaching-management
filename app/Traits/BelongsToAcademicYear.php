<?php

namespace App\Traits;

use App\Models\AcademicYear;
use App\Services\AcademicSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToAcademicYear
{
    public static function bootBelongsToAcademicYear(): void
    {
        static::addGlobalScope('academicYear', function (Builder $query) {
            $query->where($query->qualifyColumn('academic_year_id'), app(AcademicSession::class)->year()->id);
        });

        static::creating(function ($record) {
            $record->academic_year_id = app(AcademicSession::class)->year()->id;
        });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
