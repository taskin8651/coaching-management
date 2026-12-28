<?php

namespace App\Services;

use App\Models\ExtraClass;
use App\Models\FacultyLogBook;
use App\Models\SalaryPayment;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffTimetable;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\TimetableSubstitution;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class SalaryCalculationService
{
    public function __construct(private WorkingDaysCalculator $workingDaysCalculator)
    {
    }

    public function calculateTeacher(Teacher $teacher, string $salaryMonth): array
    {
        return $teacher->salary_type === 'hourly'
            ? $this->calculateHourlyTeacher($teacher, $salaryMonth)
            : $this->calculateMonthlyTeacher($teacher, $salaryMonth);
    }

    private function calculateHourlyTeacher(Teacher $teacher, string $salaryMonth): array
    {
        $start = Carbon::parse($salaryMonth . '-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();
        $workingDays = $this->workingDaysCalculator->workingDays($teacher->branch_id, $start, $end);
        $minuteRate = (float) ($teacher->minute_rate ?: (($teacher->salary ?: 0) / max(1, $workingDays * 60)));

        $logs = FacultyLogBook::with(['batch', 'subject'])->where('teacher_id', $teacher->id)
            ->whereBetween('lecture_date', [$start->toDateString(), $end->toDateString()])
            ->get();
        $attendanceSummary = $this->attendanceSummary('teacher_id', $teacher->id, $start, $end);

        $approvedExtraClasses = ExtraClass::where('teacher_id', $teacher->id)
            ->where('approval_status', 'approved')
            ->whereBetween('class_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $scheduledMinutes = (int) $logs->sum('scheduled_minutes');
        $regularMinutes = (int) $logs->where('is_salary_eligible', true)->sum('salary_minutes');
        $extraMinutes = (int) $approvedExtraClasses->sum('salary_minutes');
        $grossSalary = ($regularMinutes * $minuteRate);
        $extraAmount = $approvedExtraClasses->sum('salary_amount') ?: ($extraMinutes * $minuteRate);
        $deductedMinutes = max($scheduledMinutes - $regularMinutes, 0);

        return [
            'employee_type' => 'teacher',
            'salary_type' => 'hourly',
            'teacher_id' => $teacher->id,
            'user_id' => $teacher->user_id,
            'branch_id' => $teacher->branch_id,
            'salary_month' => $salaryMonth,
            'basic_salary' => round($grossSalary, 2),
            'bonus' => round($extraAmount, 2),
            'deduction' => 0,
            'net_salary' => round($grossSalary + $extraAmount, 2),
            'paid_amount' => 0,
            'due_amount' => round($grossSalary + $extraAmount, 2),
            'payment_status' => 'due',
            'total_scheduled_lectures' => $logs->count(),
            'attended_lectures' => $logs->where('is_salary_eligible', true)->count(),
            'missed_lectures' => $logs->whereIn('log_status', ['missed', 'late_entry'])->where('is_salary_eligible', false)->count(),
            'late_joined_lectures' => $logs->filter(fn ($log) => $log->actual_start_time && $log->scheduled_start_time && $log->actual_start_time > $log->scheduled_start_time)->count(),
            'total_scheduled_minutes' => $scheduledMinutes,
            'total_payable_regular_minutes' => $regularMinutes,
            'approved_extra_class_minutes' => $extraMinutes,
            'deducted_minutes' => $deductedMinutes,
            'gross_salary' => round($grossSalary, 2),
            'extra_class_amount' => round($extraAmount, 2),
            'salary_calculation_payload' => [
                'salary_type' => 'hourly',
                'minute_rate' => $minuteRate,
                'working_days_in_month' => $workingDays,
                'attendance' => $attendanceSummary,
                'lectures' => $logs->map(fn (FacultyLogBook $log) => [
                    'date' => Carbon::parse($log->lecture_date)->toDateString(),
                    'status' => $log->log_status,
                    'approval_status' => $log->approval_status,
                    'scheduled_start_time' => $log->scheduled_start_time,
                    'scheduled_end_time' => $log->scheduled_end_time,
                    'actual_start_time' => $log->actual_start_time,
                    'actual_end_time' => $log->actual_end_time,
                    'scheduled_minutes' => (int) $log->scheduled_minutes,
                    'salary_minutes' => (int) $log->salary_minutes,
                    'salary_eligible' => (bool) $log->is_salary_eligible,
                    'batch' => $log->batch->name ?? null,
                    'subject' => $log->subject->name ?? null,
                ])->values()->all(),
                'extra_class_ids' => $approvedExtraClasses->pluck('id')->all(),
            ],
        ];
    }

    private function calculateMonthlyTeacher(Teacher $teacher, string $salaryMonth): array
    {
        $start = Carbon::parse($salaryMonth . '-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();

        // Monthly pay is flat, but lecture-count stats are still useful context on the payslip.
        $logs = FacultyLogBook::where('teacher_id', $teacher->id)
            ->whereBetween('lecture_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $approvedExtraClasses = ExtraClass::where('teacher_id', $teacher->id)
            ->where('approval_status', 'approved')
            ->whereBetween('class_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $grossSalary = (float) ($teacher->salary ?: 0);
        $extraAmount = (float) $approvedExtraClasses->sum('salary_amount');
        $attendance = $this->absentDeduction($grossSalary, 'teacher_id', $teacher->id, $start, $end, $teacher->branch_id);
        $netSalary = max($grossSalary + $extraAmount - $attendance['deduction_amount'], 0);

        return [
            'employee_type' => 'teacher',
            'salary_type' => 'monthly',
            'teacher_id' => $teacher->id,
            'user_id' => $teacher->user_id,
            'branch_id' => $teacher->branch_id,
            'salary_month' => $salaryMonth,
            'basic_salary' => round($grossSalary, 2),
            'bonus' => round($extraAmount, 2),
            'deduction' => $attendance['deduction_amount'],
            'net_salary' => round($netSalary, 2),
            'paid_amount' => 0,
            'due_amount' => round($netSalary, 2),
            'payment_status' => 'due',
            'total_scheduled_lectures' => $logs->count(),
            'attended_lectures' => $logs->where('is_salary_eligible', true)->count(),
            'missed_lectures' => $logs->whereIn('log_status', ['missed', 'late_entry'])->where('is_salary_eligible', false)->count(),
            'late_joined_lectures' => $logs->filter(fn ($log) => $log->actual_start_time && $log->scheduled_start_time && $log->actual_start_time > $log->scheduled_start_time)->count(),
            'total_scheduled_minutes' => (int) $logs->sum('scheduled_minutes'),
            'total_payable_regular_minutes' => (int) $logs->where('is_salary_eligible', true)->sum('salary_minutes'),
            'approved_extra_class_minutes' => (int) $approvedExtraClasses->sum('salary_minutes'),
            'deducted_minutes' => 0,
            'gross_salary' => round($grossSalary, 2),
            'extra_class_amount' => round($extraAmount, 2),
            'salary_calculation_payload' => [
                'salary_type' => 'monthly',
                'flat_salary' => $grossSalary,
                'extra_class_ids' => $approvedExtraClasses->pluck('id')->all(),
                'absent_days' => $attendance['absent_days'],
                'half_days' => $attendance['half_days'],
                'per_day_rate' => $attendance['per_day_rate'],
                'working_days_in_month' => $attendance['working_days_in_month'],
                'attendance_deduction' => $attendance['deduction_amount'],
                'attendance' => $attendance['summary'],
            ],
        ];
    }

    public function calculateAndStoreTeacher(Teacher $teacher, string $salaryMonth): SalaryPayment
    {
        return DB::transaction(function () use ($teacher, $salaryMonth) {
            $data = $this->calculateTeacher($teacher, $salaryMonth);
            $payment = SalaryPayment::firstOrNew([
                'teacher_id' => $teacher->id,
                'salary_month' => $salaryMonth,
                'employee_type' => 'teacher',
            ]);

            if (! $payment->slip_no) {
                $payment->slip_no = $this->generateSlipNo();
            }

            $this->preservePaymentRecord($payment, $data);

            $payment->fill($data);
            $payment->save();

            return $payment;
        });
    }

    public function calculateStaff(Staff $staff, string $salaryMonth): array
    {
        return $staff->salary_type === 'hourly'
            ? $this->calculateHourlyStaff($staff, $salaryMonth)
            : $this->calculateMonthlyStaff($staff, $salaryMonth);
    }

    private function calculateHourlyStaff(Staff $staff, string $salaryMonth): array
    {
        $start = Carbon::parse($salaryMonth . '-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();
        $hourlyRate = (float) ($staff->hourly_rate ?: 0);

        $attendances = StaffAttendance::where('staff_id', $staff->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $attendanceSummary = $this->attendanceSummary('staff_id', $staff->id, $start, $end, $attendances);

        $totalMinutes = (int) $attendances->whereIn('status', ['present', 'late', 'half_day'])->sum('worked_minutes');
        $grossSalary = ($totalMinutes / 60) * $hourlyRate;

        return [
            'employee_type' => 'staff',
            'salary_type' => 'hourly',
            'staff_id' => $staff->id,
            'user_id' => $staff->user_id,
            'branch_id' => $staff->branch_id,
            'salary_month' => $salaryMonth,
            'basic_salary' => round($grossSalary, 2),
            'bonus' => 0,
            'deduction' => 0,
            'net_salary' => round($grossSalary, 2),
            'paid_amount' => 0,
            'due_amount' => round($grossSalary, 2),
            'payment_status' => 'due',
            'total_scheduled_lectures' => 0,
            'attended_lectures' => $attendances->whereIn('status', ['present', 'late', 'half_day'])->where('worked_minutes', '>', 0)->count(),
            'missed_lectures' => 0,
            'late_joined_lectures' => 0,
            'total_scheduled_minutes' => 0,
            'total_payable_regular_minutes' => $totalMinutes,
            'approved_extra_class_minutes' => 0,
            'deducted_minutes' => 0,
            'gross_salary' => round($grossSalary, 2),
            'extra_class_amount' => 0,
            'salary_calculation_payload' => [
                'salary_type' => 'hourly',
                'hourly_rate' => $hourlyRate,
                'total_worked_minutes' => $totalMinutes,
                'attendance' => $attendanceSummary,
                'attendance_ids' => $attendances->pluck('id')->all(),
            ],
        ];
    }

    private function calculateMonthlyStaff(Staff $staff, string $salaryMonth): array
    {
        $start = Carbon::parse($salaryMonth . '-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $attendances = StaffAttendance::where('staff_id', $staff->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $grossSalary = (float) ($staff->salary ?: 0);
        $attendanceDeduction = $this->absentDeduction($grossSalary, 'staff_id', $staff->id, $start, $end, $staff->branch_id);
        $netSalary = max($grossSalary - $attendanceDeduction['deduction_amount'], 0);

        return [
            'employee_type' => 'staff',
            'salary_type' => 'monthly',
            'staff_id' => $staff->id,
            'user_id' => $staff->user_id,
            'branch_id' => $staff->branch_id,
            'salary_month' => $salaryMonth,
            'basic_salary' => round($grossSalary, 2),
            'bonus' => 0,
            'deduction' => $attendanceDeduction['deduction_amount'],
            'net_salary' => round($netSalary, 2),
            'paid_amount' => 0,
            'due_amount' => round($netSalary, 2),
            'payment_status' => 'due',
            'total_scheduled_lectures' => 0,
            'attended_lectures' => $attendances->whereIn('status', ['present', 'late', 'half_day'])->count(),
            'missed_lectures' => 0,
            'late_joined_lectures' => 0,
            'total_scheduled_minutes' => 0,
            'total_payable_regular_minutes' => (int) $attendances->whereIn('status', ['present', 'late', 'half_day'])->sum('worked_minutes'),
            'approved_extra_class_minutes' => 0,
            'deducted_minutes' => 0,
            'gross_salary' => round($grossSalary, 2),
            'extra_class_amount' => 0,
            'salary_calculation_payload' => [
                'salary_type' => 'monthly',
                'flat_salary' => $grossSalary,
                'absent_days' => $attendanceDeduction['absent_days'],
                'half_days' => $attendanceDeduction['half_days'],
                'per_day_rate' => $attendanceDeduction['per_day_rate'],
                'working_days_in_month' => $attendanceDeduction['working_days_in_month'],
                'attendance_deduction' => $attendanceDeduction['deduction_amount'],
                'attendance' => $attendanceDeduction['summary'],
            ],
        ];
    }

    public function calculateAndStoreStaff(Staff $staff, string $salaryMonth): SalaryPayment
    {
        return DB::transaction(function () use ($staff, $salaryMonth) {
            $data = $this->calculateStaff($staff, $salaryMonth);
            $payment = SalaryPayment::firstOrNew([
                'staff_id' => $staff->id,
                'salary_month' => $salaryMonth,
                'employee_type' => 'staff',
            ]);

            if (! $payment->slip_no) {
                $payment->slip_no = $this->generateSlipNo();
            }

            $this->preservePaymentRecord($payment, $data);

            $payment->fill($data);
            $payment->save();

            return $payment;
        });
    }

    public function calculateAndStoreAllForMonth(string $salaryMonth): int
    {
        $count = 0;

        Teacher::where('status', 'active')->orderBy('id')->chunkById(100, function ($teachers) use ($salaryMonth, &$count) {
            foreach ($teachers as $teacher) {
                $this->calculateAndStoreTeacher($teacher, $salaryMonth);
                $count++;
            }
        });

        Staff::where('status', 'active')->orderBy('id')->chunkById(100, function ($staffMembers) use ($salaryMonth, &$count) {
            foreach ($staffMembers as $staff) {
                $this->calculateAndStoreStaff($staff, $salaryMonth);
                $count++;
            }
        });

        return $count;
    }

    /**
     * calculateTeacher()/calculateStaff() always return paid_amount=0/payment_status='due' since
     * they only compute what is OWED, not what has been PAID. Re-running "Calculate Salary" on a
     * payment that was already recorded as paid/partial must not blow that away — so once a
     * SalaryPayment row already exists, its actual payment-tracking fields are preserved here and
     * due_amount/payment_status are re-derived against the freshly calculated net_salary instead
     * of being overwritten with the calculator's due-only defaults.
     */
    private function preservePaymentRecord(SalaryPayment $payment, array &$data): void
    {
        if (! $payment->exists) {
            return;
        }

        $paidAmount = (float) $payment->paid_amount;

        $data['paid_amount'] = $paidAmount;
        $data['payment_mode'] = $payment->payment_mode;
        $data['payment_date'] = $payment->payment_date;
        $data['paid_by_id'] = $payment->paid_by_id;
        $data['remarks'] = $payment->remarks;

        if ($payment->payment_status === 'cancelled') {
            $data['payment_status'] = 'cancelled';
            $data['due_amount'] = 0;

            return;
        }

        $netSalary = (float) $data['net_salary'];
        $data['due_amount'] = round(max($netSalary - $paidAmount, 0), 2);
        $data['payment_status'] = $paidAmount >= $netSalary && $netSalary > 0
            ? 'paid'
            : ($paidAmount > 0 ? 'partial' : 'due');
    }

    public function payableMinutes(?string $scheduledStart, ?string $scheduledEnd, ?string $actualStart, ?string $actualEnd): array
    {
        if (! $scheduledStart || ! $scheduledEnd || ! $actualStart) {
            return ['scheduled_minutes' => 0, 'salary_minutes' => 0];
        }

        $scheduledStartAt = Carbon::parse($scheduledStart);
        $scheduledEndAt = Carbon::parse($scheduledEnd);
        $actualStartAt = Carbon::parse($actualStart);
        $actualEndAt = $actualEnd ? Carbon::parse($actualEnd) : $scheduledEndAt;

        $payableStart = $actualStartAt->greaterThan($scheduledStartAt) ? $actualStartAt : $scheduledStartAt;
        $payableEnd = $actualEndAt->lessThan($scheduledEndAt) ? $actualEndAt : $scheduledEndAt;

        return [
            'scheduled_minutes' => max($scheduledStartAt->diffInMinutes($scheduledEndAt), 0),
            'salary_minutes' => $payableEnd->greaterThan($payableStart) ? $payableStart->diffInMinutes($payableEnd) : 0,
        ];
    }

    /**
     * Monthly (flat-salary) employees still lose pay for days they were marked absent — a
     * half_day counts as half an absence. Per-day rate uses the branch's actual working-day
     * count for the month (calendar days minus that branch's weekly-off day minus mandatory
     * holidays — see WorkingDaysCalculator), not a fixed 26-day assumption.
     */
    private function absentDeduction(float $monthlySalary, string $employeeColumn, int $employeeId, Carbon $start, Carbon $end, ?int $branchId): array
    {
        $summary = $this->attendanceSummary($employeeColumn, $employeeId, $start, $end, null, true, $branchId);
        $dailyStatuses = collect($summary['records'])->groupBy('date')->map(fn ($records) => $records->pluck('status')->unique()->values());
        $absentDays = $dailyStatuses->filter(fn ($statuses) => ! $statuses->contains(fn ($status) => in_array($status, ['present', 'late', 'half_day', 'leave'], true)))->count();
        $halfDays = $dailyStatuses->filter(fn ($statuses) => ! $statuses->contains(fn ($status) => in_array($status, ['present', 'late', 'leave'], true)) && $statuses->contains('half_day'))->count();

        $workingDays = $this->workingDaysCalculator->workingDays($branchId, $start, $end);
        $perDayRate = $monthlySalary / $workingDays;
        $deductibleDays = $absentDays + ($halfDays * 0.5);

        return [
            'absent_days' => $absentDays,
            'half_days' => $halfDays,
            'working_days_in_month' => $workingDays,
            'per_day_rate' => round($perDayRate, 2),
            'deduction_amount' => round($deductibleDays * $perDayRate, 2),
            'summary' => $summary,
        ];
    }

    private function attendanceSummary(
        string $employeeColumn,
        int $employeeId,
        Carbon $start,
        Carbon $end,
        ?\Illuminate\Support\Collection $rows = null,
        bool $inferMissing = false,
        ?int $branchId = null
    ): array
    {
        $rows ??= StaffAttendance::with('batch')->where($employeeColumn, $employeeId)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('attendance_date')
            ->get();

        if ($inferMissing) {
            $rows = $rows->concat($this->inferredAbsences($employeeColumn, $employeeId, $start, $end, $branchId));
        }

        $statuses = ['present', 'absent', 'late', 'half_day', 'leave'];
        $counts = collect($statuses)->mapWithKeys(fn ($status) => [$status => $rows->where('status', $status)->count()])->all();

        return [
            'counts' => $counts,
            'record_count' => $rows->count(),
            'worked_minutes' => (int) $rows->whereIn('status', ['present', 'late', 'half_day'])->sum('worked_minutes'),
            'records' => $rows->map(fn ($row) => [
                'date' => is_array($row) ? $row['date'] : Carbon::parse($row->attendance_date)->toDateString(),
                'status' => is_array($row) ? $row['status'] : $row->status,
                'first_in_time' => is_array($row) ? $row['first_in_time'] : $row->first_in_time,
                'last_out_time' => is_array($row) ? $row['last_out_time'] : $row->last_out_time,
                'worked_minutes' => (int) (is_array($row) ? $row['worked_minutes'] : $row->worked_minutes),
                'late_minutes' => (int) (is_array($row) ? $row['late_minutes'] : $row->late_minutes),
                'early_leave_minutes' => (int) (is_array($row) ? $row['early_leave_minutes'] : $row->early_leave_minutes),
                'batch' => is_array($row) ? $row['batch'] : ($row->batch_id ? ($row->batch->name ?? ('Batch #' . $row->batch_id)) : null),
                'remarks' => is_array($row) ? $row['remarks'] : $row->remarks,
                'source' => is_array($row) ? $row['source'] : $row->source,
            ])->values()->all(),
        ];
    }

    private function inferredAbsences(string $employeeColumn, int $employeeId, Carbon $start, Carbon $end, ?int $branchId): \Illuminate\Support\Collection
    {
        $through = $end->copy()->min(now()->startOfDay());
        if ($through->lt($start)) {
            return collect();
        }

        $expected = collect();
        if ($employeeColumn === 'teacher_id') {
            $timetables = Timetable::with('batch')->where('teacher_id', $employeeId)
                ->where('status', 'scheduled')
                ->where(function ($query) use ($start, $through) {
                    $query->whereBetween('schedule_date', [$start->toDateString(), $through->toDateString()])
                        ->orWhereNull('schedule_date');
                })->get();

            foreach (CarbonPeriod::create($start, $through) as $date) {
                foreach ($timetables as $timetable) {
                    $matchesDate = $timetable->schedule_date
                        ? Carbon::parse($timetable->schedule_date)->isSameDay($date)
                        : strtolower((string) $timetable->day_of_week) === strtolower($date->format('l'));
                    if ($matchesDate) {
                        $expected->push(['date' => $date->toDateString(), 'batch_id' => $timetable->batch_id, 'batch' => $timetable->batch->name ?? null, 'timetable_id' => $timetable->id]);
                    }
                }
            }
        } else {
            $staffTimetables = StaffTimetable::where('staff_id', $employeeId)
                ->where('status', 'scheduled')
                ->where(function ($query) use ($start, $through) {
                    $query->whereBetween('schedule_date', [$start->toDateString(), $through->toDateString()])
                        ->orWhereNull('schedule_date');
                })->get();

            if ($staffTimetables->isNotEmpty()) {
                foreach (CarbonPeriod::create($start, $through) as $date) {
                    if ($staffTimetables->contains(fn ($timetable) => $timetable->schedule_date
                        ? Carbon::parse($timetable->schedule_date)->isSameDay($date)
                        : strtolower((string) $timetable->day_of_week) === strtolower($date->format('l')))) {
                        $expected->push(['date' => $date->toDateString(), 'batch_id' => null]);
                    }
                }
            } else {
                $breakdown = $this->workingDaysCalculator->breakdown($branchId, $start, $through);
                $branch = $branchId ? \App\Models\Branch::find($branchId) : null;
                $weeklyOff = (int) ($branch->weekly_off_day ?? Carbon::SUNDAY);
                $holidays = $breakdown['holiday_dates'];
                foreach (CarbonPeriod::create($start, $through) as $date) {
                    if ($date->dayOfWeek !== $weeklyOff && ! in_array($date->toDateString(), $holidays, true)) {
                        $expected->push(['date' => $date->toDateString(), 'batch_id' => null]);
                    }
                }
            }
        }

        $existing = StaffAttendance::where($employeeColumn, $employeeId)
            ->whereBetween('attendance_date', [$start->toDateString(), $through->toDateString()])
            ->get()
            ->mapWithKeys(fn ($row) => [Carbon::parse($row->attendance_date)->toDateString() . ':' . ($row->batch_id ?? 'none') => true]);

        return $expected->unique(fn ($item) => $item['date'] . ':' . ($item['batch_id'] ?? 'none'))
            ->reject(function ($item) use ($existing, $employeeColumn, $employeeId) {
                $key = $item['date'] . ':' . ($item['batch_id'] ?? 'none');
                if ($existing->has($key)) {
                    return true;
                }

                if ($employeeColumn === 'teacher_id') {
                    $hasApprovedLecture = FacultyLogBook::where('teacher_id', $employeeId)
                        ->where('batch_id', $item['batch_id'])
                        ->whereDate('lecture_date', $item['date'])
                        ->where('is_salary_eligible', true)
                        ->exists();
                    $hasSubstitute = TimetableSubstitution::where('timetable_id', $item['timetable_id'])
                        ->whereDate('substitution_date', $item['date'])
                        ->whereNotNull('substitute_teacher_id')
                        ->exists();

                    return $hasApprovedLecture || $hasSubstitute;
                }

                return false;
            })
            ->map(fn ($item) => [
                'date' => $item['date'],
                'status' => 'absent',
                'first_in_time' => null,
                'last_out_time' => null,
                'worked_minutes' => 0,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'batch' => $item['batch'] ?? null,
                'remarks' => 'No attendance recorded for scheduled workday.',
                'source' => 'inferred',
            ])->values();
    }

    private function generateSlipNo(): string
    {
        $lastPayment = SalaryPayment::latest('id')->first();
        $nextId = $lastPayment ? $lastPayment->id + 1 : 1;

        return 'SAL-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
    }
}
