<?php

namespace App\Services;

use Illuminate\Validation\DatabasePresenceVerifier;

// Laravel's exists rules use the query builder and skip Eloquent global scopes.
class AcademicPresenceVerifier extends DatabasePresenceVerifier
{
    private function constraints($table, $column, array $extra): array
    {
        if (($column === 'id' && in_array($table, AcademicSession::TABLES, true))
            || ($table === 'students' && in_array($column, ['user_id', 'student_code', 'biometric_id'], true))) {
            $extra['academic_year_id'] = app(AcademicSession::class)->year()->id;
        }

        return $extra;
    }

    public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = [])
    {
        return parent::getCount($collection, $column, $value, $excludeId, $idColumn,
            $this->constraints($collection, $column, $extra));
    }

    public function getMultiCount($collection, $column, array $values, array $extra = [])
    {
        return parent::getMultiCount($collection, $column, $values, $this->constraints($collection, $column, $extra));
    }
}
