<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\FeeInstallment;
use App\Models\FeePayment;
use App\Models\Refund;
use App\Models\SalaryPayment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;

class KarmaReports
{
    public function answer(User $user, string $question): ?string
    {
        $q = mb_strtolower(trim($question));
        $has = fn ($pattern) => preg_match("~$pattern~u", $q);
        $denied = 'You do not have access to this report.';
        $today = today();
        $month = $today->copy()->startOfMonth();
        $last = $month->copy()->subMonth();

        if ($has('batch|बैच') && $has('attendance|उपस्थिति|हाजिरी')) {
            if (! $user->is_admin || ! $user->can('student_attendance_access') || ! $user->can('batch_access')) {
                return $denied;
            }
            $previous = $has('last month|pich[h]?le mahine|पिछले महीने');
            $from = $previous ? $last : ($has('today|aaj|आज') ? $today : $month);
            $to = $previous ? $last->copy()->endOfMonth() : $today->copy()->endOfDay();
            $rows = StudentAttendance::join('batches', 'batches.id', '=', 'student_attendances.batch_id')
                ->whereBetween('attendance_date', [$from->toDateString(), $to])
                ->groupBy('batches.id', 'batches.name')->selectRaw("batches.name, count(*) as entries, 100.0 * avg(case when student_attendances.status in ('present','late') then 1 else 0 end) as rate")
                ->orderBy('rate', $has('highest|best|sabse zyada') ? 'desc' : 'asc')->limit(10)->get();

            return $from->format('d M').' – '.$to->format('d M Y')." • Batch attendance (late included)\n".
                ($rows->isEmpty() ? 'No entries.' : $rows->map(fn ($r) => $r->name.' • '.round($r->rate, 1)."% ($r->entries entries)")->implode("\n"));
        }

        if ($has('profit|cash flow|net surplus|मुनाफा|लाभ')) {
            if (! $user->is_admin || ! $user->can(['fee_payment_access', 'expense_access', 'salary_payment_access', 'refund_access'])) {
                return $denied;
            }
            $lines = ['Cash flow, all branches • Fees − refunds − paid expenses − salaries'];
            foreach ([$last, $month] as $from) {
                $range = [$from->toDateString(), $from->isSameMonth($today) ? $today->copy()->endOfDay() : $from->copy()->endOfMonth()];
                $fees = FeePayment::where('payment_status', '!=', 'cancelled')->whereBetween('payment_date', $range)->sum('paid_amount');
                $expenses = Expense::where('status', 'paid')->whereBetween('expense_date', $range)->sum('amount');
                $salary = SalaryPayment::where('payment_status', '!=', 'cancelled')->whereBetween('payment_date', $range)->sum('paid_amount');
                $refund = Refund::where('status', 'completed')->whereBetween('refund_date', $range)->sum('amount');
                $lines[] = $from->format('M Y').' through '.$range[1]->format('d M').' • ₹'.number_format($fees - $expenses - $salary - $refund, 2);
            }
            $lines[] = 'Estimate only. Salary or refunds also entered as expenses may be counted twice. Accounting profit needs reconciliation.';

            return implode("\n", $lines);
        }

        if ($has('admission|एडमिशन|दाखिल') && $has('year|saal|साल|क्यों|kyu|kyon|why')) {
            if (! $user->is_admin || ! $user->can('student_access')) {
                return $denied;
            }
            $lines = [];
            foreach ([$today->copy()->subYearNoOverflow(), $today] as $to) {
                $from = $to->copy()->startOfYear();
                $lines[] = $from->format('d M').' – '.$to->format('d M Y').' • '.Student::whereBetween('admission_date', [$from->toDateString(), $to->copy()->endOfDay()])->count().' admissions';
            }

            return implode("\n", $lines)."\nCounts alone cannot establish a cause. Compare enquiry volume and conversion by batch.";
        }

        if ($has('collection|revenue|कलेक्शन|फीस जमा') && ($has('compare|comparison|versus|\bvs\b|तुलना') || preg_match('/(\d+|six|chhe|छह)\s*(months?|mahin|मही)/u', $q, $n))) {
            if (! $user->is_admin || ! $user->can('fee_payment_access')) {
                return $denied;
            }
            preg_match('/(\d+|six|chhe|छह)\s*(months?|mahin|मही)/u', $q, $n);
            $count = isset($n[1]) ? (is_numeric($n[1]) ? (int) $n[1] : 6) : 2;
            if ($count < 1 || $count > 24) {
                return 'Choose 1–24 months.';
            }
            $end = $has('last|past|pich|पिछल|completed') && ! $has('this month|is month|इस महीने|compare|तुलना') ? $last : $month;
            $lines = ['All branches • Fee collections'];
            $sum = 0;
            for ($i = $count - 1; $i >= 0; $i--) {
                $from = $end->copy()->subMonths($i);
                $to = $from->isSameMonth($today) ? $today->copy()->endOfDay() : $from->copy()->endOfMonth();
                $value = FeePayment::where('payment_status', '!=', 'cancelled')->whereBetween('payment_date', [$from->toDateString(), $to])->sum('paid_amount');
                $sum += $value;
                $lines[] = $from->format('M Y').' through '.$to->format('d M').' • ₹'.number_format($value, 2);
            }

            return implode("\n", $lines)."\nTotal ₹".number_format($sum, 2);
        }

        if ($has('fees?|फीस') && $has('pending|baki|due|बकाया') && $user->is_admin) {
            if (preg_match('/(?:student\s*#|id\s*#?\s*)(\d+)/u', $q, $m)) {
                $students = Student::whereKey($m[1]);
            } elseif (preg_match('/^([\pL\pM ]{2,65}?)\s+(ki|की|ka)\s+/u', $q, $m)) {
                $students = Student::whereHas('user', fn ($query) => $query->whereRaw('LOWER(name) = ?', [trim($m[1])]));
            } else {
                return $has('^(pending fees?|fees? pending|outstanding fees?|बकाया फीस)( kitni hai| batao)?[? ]*$') ? null : 'To check one student, use their ID, for example “Student #42 pending fees”. For all branches, ask “Pending fees”.';
            }
            if (! $user->can(['student_access', 'fee_installment_access'])) {
                return $denied;
            }
            $rows = $students->limit(2)->get();
            if ($rows->count() !== 1) {
                return 'No unique match. Use the student ID, e.g. Student #42 pending fees.';
            }
            $student = $rows->first();
            $fees = FeeInstallment::where('student_id', $student->id);
            if (! $fees->exists()) {
                return 'No fee record for this student.';
            }

            return $student->user?->name." (#$student->id) • Pending including future dues ₹".number_format($fees->where('due_amount','>',0)->sum('due_amount'),2);
        }

        return null;
    }
}
