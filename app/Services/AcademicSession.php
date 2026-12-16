<?php

namespace App\Services;

use App\Models\AcademicYear;
use Closure;

class AcademicSession
{
    public const TABLES = [
        'batches', 'students', 'student_batches',
        'student_attendances', 'exams', 'exam_results',
        'exam_self_assessments', 'report_cards', 'teacher_assignments',
        'timetables', 'timetable_substitutions', 'faculty_log_books',
        'extra_classes', 'homeworks', 'homework_submissions',
        'study_materials', 'student_remarks', 'notices',
        'enquiries', 'enquiry_follow_ups', 'events',
        'event_fee_rules', 'event_enrollments', 'fee_structures',
        'fee_structure_items', 'fee_structure_installments', 'student_fee_ledgers',
        'fee_installments', 'fee_installment_items', 'fee_payments',
        'fee_payment_allocations', 'concessions', 'refunds',
        'student_credit_transactions', 'expenses', 'salary_payments',
    ];

    private ?AcademicYear $selected = null;

    public function year(): AcademicYear
    {
        if ($this->selected) {
            return $this->selected;
        }

        $request = request();
        $id = $request->hasSession() ? $request->session()->get('academic_year_id') : null;
        $active = AcademicYear::where('status', 'active');
        if ($id && ($year = (clone $active)->find($id))) {
            return $this->selected = $year;
        }

        if ($id) {
            $request->session()->forget('academic_year_id');
        }

        return $this->selected = $active->orderByDesc('is_current')->orderByDesc('name')->firstOrFail();
    }

    public function within(AcademicYear $year, Closure $operation): mixed
    {
        $previous = $this->selected;
        $this->selected = $year;
        try {
            return $operation();
        } finally {
            $this->selected = $previous;
        }
    }
}
