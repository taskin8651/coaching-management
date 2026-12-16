<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentPromotion
{
    public function __construct(private AcademicSession $session)
    {
    }

    public function promote(Student $source, int $batchId, ?string $className): Student
    {
        return DB::transaction(function () use ($source, $batchId, $className) {
            $student = Student::whereKey($source->id)->lockForUpdate()->firstOrFail();
            $batch = Batch::withoutGlobalScope('academicYear')->where('branch_id', $student->branch_id)
                ->where('status', 'active')->lockForUpdate()->findOrFail($batchId);
            $year = AcademicYear::where('status', 'active')->lockForUpdate()->findOrFail($batch->academic_year_id);

            if (! $student->user_id || ! $year->startsOn()->gt($this->session->year()->startsOn())) {
                throw ValidationException::withMessages(['target_batch' => 'Select a later year for a student with a login.']);
            }

            return $this->session->within($year, function () use ($student, $batch, $year, $className) {
                $existing = Student::where('user_id', $student->user_id)
                    ->when($student->student_code, fn ($q, $code) => $q->orWhere('student_code', $code))
                    ->when($student->biometric_id, fn ($q, $id) => $q->orWhere('biometric_id', $id));
                if ($existing->exists()) {
                    throw ValidationException::withMessages(['target_batch' => 'This student or identifier is already enrolled in that year.']);
                }
                if ($batch->max_students && $batch->assignedStudents()->count() >= $batch->max_students) {
                    throw ValidationException::withMessages(['target_batch' => 'The selected batch is full.']);
                }

                $next = $student->replicate(['academic_year_id'])->unsetRelations();
                $next->fill([
                    'batch_id' => $batch->id,
                    'course_id' => $batch->course_id,
                    'class_name' => $className,
                    'admission_date' => $year->startsOn()->toDateString(),
                    'status' => 'active',
                ])->save();
                StudentBatch::create(['student_id' => $next->id, 'batch_id' => $batch->id, 'status' => 'active']);

                return $next;
            });
        });
    }
}
