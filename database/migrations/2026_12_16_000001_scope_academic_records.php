<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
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

    private const PARENTS = [
        'fee_structure_items' => ['fee_structure_id', 'fee_structures'],
        'fee_structure_installments' => ['fee_structure_id', 'fee_structures'],
        'student_fee_ledgers' => ['fee_structure_id', 'fee_structures'],
        'fee_installments' => ['fee_structure_id', 'fee_structures'],
        'fee_installment_items' => ['fee_installment_id', 'fee_installments'],
        'fee_payments' => ['fee_structure_id', 'fee_structures'],
        'fee_payment_allocations' => ['fee_payment_id', 'fee_payments'],
        'concessions' => ['student_fee_ledger_id', 'student_fee_ledgers'],
        'refunds' => ['student_fee_ledger_id', 'student_fee_ledgers'],
        'student_credit_transactions' => ['student_fee_ledger_id', 'student_fee_ledgers'],
    ];

    public function up(): void
    {
        $current = DB::table('academic_years')->where('status', 'active')
            ->orderByDesc('is_current')->orderByDesc('name')->first();
        if (! $current) {
            throw new RuntimeException('Activate an academic year before migrating.');
        }

        if (DB::table('students')->whereNotNull('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Resolve duplicate student logins before migrating academic years.');
        }

        foreach (self::TABLES as $name) {
            if (! Schema::hasColumn($name, 'academic_year_id')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->foreignId('academic_year_id')->nullable()->index()->constrained()->restrictOnDelete();
                });
            }

            // Existing student and batch records have no reliable session marker.
            // Preserve their links together. Prefer recorded year names for finance.
            $rows = DB::table($name)->whereNull('academic_year_id');
            if (isset(self::PARENTS[$name])) {
                [$key, $parent] = self::PARENTS[$name];
                (clone $rows)->whereNotNull($key)->update([
                    'academic_year_id' => DB::raw("(SELECT academic_year_id FROM $parent WHERE $parent.id = $name.$key)"),
                ]);
            }

            $label = ['fee_structures' => 'academic_year', 'fee_payments' => 'receipt_academic_year'][$name] ?? null;
            if ($label) {
                (clone $rows)->whereNotNull($label)->update([
                    'academic_year_id' => DB::raw("(SELECT id FROM academic_years WHERE academic_years.name = $name.$label)"),
                ]);
            }

            $rows->update(['academic_year_id' => $current->id]);
        }

        Schema::table('students', function (Blueprint $table) {
            foreach (['student_code', 'biometric_id'] as $column) {
                $table->dropUnique([$column]);
                $table->unique(['academic_year_id', $column]);
            }
            $table->unique(['academic_year_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['student_code', 'biometric_id'] as $column) {
            if (DB::table('students')->whereNotNull($column)->groupBy($column)->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Resolve repeated student codes and biometric IDs before rollback.');
            }
        }

        Schema::table('students', function (Blueprint $table) {
            foreach (['student_code', 'biometric_id', 'user_id'] as $column) {
                $table->dropUnique(['academic_year_id', $column]);
            }
            $table->unique('student_code');
            $table->unique('biometric_id');
        });

        foreach (array_reverse(self::TABLES) as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['academic_year_id']);
                $table->dropConstrainedForeignId('academic_year_id');
            });
        }
    }
};
