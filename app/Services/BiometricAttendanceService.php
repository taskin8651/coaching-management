<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\Batch;
use App\Models\BiometricDeviceLog;
use App\Models\FacultyLogBook;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BiometricAttendanceService
{
    public function normalizePunchType(?string $punchType): string
    {
        $normalized = strtolower(trim((string) ($punchType ?? '')));

        return in_array($normalized, ['in', 'out'], true) ? $normalized : 'in';
    }

    public function matchesDeviceId(?string $registeredDeviceId, ?string $incomingDeviceId): bool
    {
        $registeredDeviceId = trim((string) $registeredDeviceId);
        $incomingDeviceId = trim((string) $incomingDeviceId);

        return $registeredDeviceId !== '' && $incomingDeviceId !== '' && hash_equals($registeredDeviceId, $incomingDeviceId);
    }

    public function inferStaffPunchType(StaffAttendance $attendance, ?string $punchType): string
    {
        if (! $attendance->first_in_time) {
            return 'in';
        }

        if (! $attendance->last_out_time) {
            return 'out';
        }

        return $this->normalizePunchType($punchType);
    }

    public function inferStudentPunchType(StudentAttendance $attendance, ?string $punchType): string
    {
        if (! $attendance->actual_in_time) {
            return 'in';
        }

        if (! $attendance->actual_out_time) {
            return 'out';
        }

        return $this->normalizePunchType($punchType);
    }

    public function process(BiometricDeviceLog $log): void
    {
        DB::transaction(function () use ($log) {
            match ($log->user_type) {
                'student' => $this->processStudentLog($log),
                'teacher' => $this->processTeacherLog($log),
                'staff' => $this->processStaffLog($log),
            };
        });
    }

    private function processStudentLog(BiometricDeviceLog $log): void
    {
        $student = Student::where('biometric_id', $log->biometric_user_id)
            ->get()
            ->first(fn (Student $candidate) => $this->matchesDeviceId($candidate->device_id, $log->device_id));

        if (! $student) {
            $this->fail($log, 'Student biometric id/device id combination not found.');
            return;
        }

        $batchAssignment = $this->matchStudentBatch($student, $log);

        if (! $batchAssignment) {
            $this->fail($log, 'No active batch matched the punch time.');
            return;
        }

        $batch = $batchAssignment->batch;
        $date = $log->punch_time->toDateString();
        $time = $log->punch_time->format('H:i:s');

        $attendance = StudentAttendance::firstOrNew([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'subject_id' => $batchAssignment->subject_id,
            'attendance_date' => $date,
        ]);

        $attendance->fill([
            'scheduled_start_time' => $batch->start_time,
            'scheduled_end_time' => $batch->end_time,
            'source' => 'biometric',
            'biometric_device_log_id' => $log->id,
        ]);

        $punchType = $this->inferStudentPunchType($attendance, $log->punch_type);
        $shouldSendCheckIn = $punchType === 'in' && ! $attendance->actual_in_time;

        if ($punchType === 'in') {
            if (! $attendance->actual_in_time) {
                $attendance->actual_in_time = $time;
            }
        } else {
            if (! $attendance->actual_out_time) {
                $attendance->actual_out_time = $time;
            }
        }

        $attendance->status = $this->studentStatus($batch, $attendance->actual_in_time);
        $attendance->save();

        if ($shouldSendCheckIn) {
            app(WhatsappService::class)->sendStudentBiometricCheckIn($student, $log->punch_time);
        }

        $this->processed($log, 'Student attendance processed.');
    }

    private function processTeacherLog(BiometricDeviceLog $log): void
    {
        $teacher = Teacher::where('biometric_id', $log->biometric_user_id)
            ->get()
            ->first(fn (Teacher $candidate) => $this->matchesDeviceId($candidate->device_id, $log->device_id));

        if (! $teacher) {
            $this->fail($log, 'Teacher biometric id/device id combination not found.');
            return;
        }

        $timetable = $this->matchTeacherTimetable($teacher, $log);

        $this->upsertStaffAttendance($log, $teacher->user_id, $teacher->branch_id, $teacher->id, null, $timetable);
        $this->syncTeacherFacultyLog($teacher, $log, $timetable);
        $this->processed($log, 'Teacher attendance processed.');
    }

    private function processStaffLog(BiometricDeviceLog $log): void
    {
        $staff = Staff::where('biometric_id', $log->biometric_user_id)
            ->get()
            ->first(fn (Staff $candidate) => $this->matchesDeviceId($candidate->device_id, $log->device_id));

        if (! $staff) {
            $this->fail($log, 'Staff biometric id/device id combination not found.');
            return;
        }

        $this->upsertStaffAttendance($log, $staff->user_id, $staff->branch_id, null, $staff->id);
        $this->processed($log, 'Staff attendance processed.');
    }

    private function matchStudentBatch(Student $student, BiometricDeviceLog $log)
    {
        $setting = AttendanceSetting::current();
        $date = $log->punch_time->toDateString();
        $time = $log->punch_time;

        return $student->studentBatches()
            ->with(['batch', 'subject'])
            ->where('status', 'active')
            ->where(function ($query) use ($date) {
                $query->whereNull('start_date')->orWhereDate('start_date', '<=', $date);
            })
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date);
            })
            ->get()
            ->filter(function ($assignment) use ($time, $setting) {
                if (! $assignment->batch || ! $assignment->batch->start_time || ! $assignment->batch->end_time) {
                    return false;
                }

                $graceMinutes = max(30, (int) $setting->student_grace_minutes);
                $start = Carbon::parse($time->toDateString() . ' ' . $assignment->batch->start_time)
                    ->subMinutes($graceMinutes);
                $end = Carbon::parse($time->toDateString() . ' ' . $assignment->batch->end_time)
                    ->addMinutes(180);

                return $time->betweenIncluded($start, $end);
            })
            ->sortBy(function ($assignment) use ($time) {
                $start = Carbon::parse($time->toDateString() . ' ' . $assignment->batch->start_time);
                return abs($time->diffInSeconds($start, false));
            })
            ->first();
    }

    private function studentStatus(Batch $batch, ?string $actualIn): string
    {
        if (! $actualIn) {
            return 'absent';
        }

        $setting = AttendanceSetting::current();
        $actual = Carbon::parse($actualIn);
        $start = Carbon::parse($batch->start_time)->addMinutes($setting->student_grace_minutes);

        return $actual->greaterThan($start) ? 'late' : 'present';
    }

    private function upsertStaffAttendance(BiometricDeviceLog $log, $userId, $branchId, $teacherId, $staffId, ?Timetable $timetable = null): void
    {
        if ($teacherId) {
            $setting = AttendanceSetting::current();
            $time = $log->punch_time;

            if (! $timetable) {
                $timetable = $this->matchTeacherTimetable($this->teacherFromId($teacherId), $log);
            }

            if (! $timetable) {
                return;
            }

            $graceMinutes = max(30, (int) $setting->teacher_grace_minutes);
            $windowStart = Carbon::parse($time->toDateString() . ' ' . $timetable->start_time)
                ->subMinutes($graceMinutes);
            $windowEnd = Carbon::parse($time->toDateString() . ' ' . $timetable->end_time)
                ->addMinutes(180);

            if (! $time->betweenIncluded($windowStart, $windowEnd)) {
                return;
            }
        }

        $attendanceKeys = $teacherId
            ? [
                'teacher_id' => $teacherId,
                'attendance_date' => $log->punch_time->toDateString(),
                'batch_id' => $timetable->batch_id,
            ]
            : [
                'user_id' => $userId,
                'attendance_date' => $log->punch_time->toDateString(),
            ];
        $attendance = StaffAttendance::firstOrNew($attendanceKeys);

        $punchTime = $log->punch_time;

        $attendance->fill([
            'teacher_id' => $teacherId,
            'staff_id' => $staffId,
            'branch_id' => $branchId,
            'source' => 'biometric',
            'status' => 'present',
            'batch_id' => $timetable?->batch_id,
        ]);

        if ($teacherId) {
            $teacher = $this->teacherFromId($teacherId);
            $teacherBounds = $teacher && $timetable ? $this->teacherDayScheduleBounds($log, $timetable) : null;
            $punchType = $this->inferTeacherPunchType($attendance, $punchTime, $teacherBounds, $log->punch_type);
        } else {
            $punchType = $this->inferStaffPunchType($attendance, $log->punch_type);
        }

        if ($punchType === 'in') {
            if (! $attendance->first_in_time || $punchTime->lessThan(Carbon::parse($attendance->first_in_time))) {
                $attendance->first_in_time = $punchTime->format('H:i:s');
            }
        } else {
            if (! $attendance->last_out_time || $punchTime->greaterThan(Carbon::parse($attendance->last_out_time))) {
                $attendance->last_out_time = $punchTime->format('H:i:s');
            }
        }

        if ($attendance->first_in_time && $attendance->last_out_time) {
            $attendance->worked_minutes = Carbon::parse($attendance->first_in_time)
                ->diffInMinutes(Carbon::parse($attendance->last_out_time));
        }

        $attendance->save();
    }

    private function syncTeacherFacultyLog(Teacher $teacher, BiometricDeviceLog $log, ?Timetable $timetable = null): void
    {
        $setting = AttendanceSetting::current();
        $date = $log->punch_time->toDateString();
        $time = $log->punch_time;

        if (! $timetable) {
            $timetable = $this->matchTeacherTimetable($teacher, $log);
        }

        if (! $timetable) {
            return;
        }

        $logBook = FacultyLogBook::firstOrNew([
            'teacher_id' => $teacher->id,
            'batch_id' => $timetable->batch_id,
            'subject_id' => $timetable->subject_id,
            'lecture_date' => $date,
            'scheduled_start_time' => $timetable->start_time,
            'scheduled_end_time' => $timetable->end_time,
        ]);

        $punchTime = $log->punch_time->format('H:i:s');
        $punchType = $this->normalizePunchType($log->punch_type);

        if ($punchType === 'in') {
            if (! $logBook->actual_start_time) {
                $logBook->actual_start_time = $punchTime;
            }
        } else {
            if (! $logBook->actual_end_time) {
                $logBook->actual_end_time = $punchTime;
            }
        }

        $minutes = app(SalaryCalculationService::class)->payableMinutes(
            $timetable->start_time,
            $timetable->end_time,
            $logBook->actual_start_time,
            $logBook->actual_end_time
        );

        $late = $logBook->actual_start_time && Carbon::parse($logBook->actual_start_time)->greaterThan(Carbon::parse($timetable->start_time)->addMinutes($setting->teacher_grace_minutes));

        $logBook->fill([
            'branch_id' => $teacher->branch_id,
            'log_status' => $late ? 'late_entry' : 'draft',
            'approval_status' => 'pending',
            'scheduled_minutes' => $minutes['scheduled_minutes'],
            'salary_minutes' => $minutes['salary_minutes'],
            'is_salary_eligible' => false,
        ]);

        $logBook->save();
    }

    /** Refresh every lecture log for a teacher on a date from that day's first and last punches. */
    public function refreshTeacherDayFacultyLogs(Teacher $teacher, string $date): bool
    {
        $attendances = StaffAttendance::where('teacher_id', $teacher->id)
            ->whereDate('attendance_date', $date)
            ->get();
        $firstIn = $attendances->pluck('first_in_time')->filter()->map(fn ($time) => Carbon::parse($time))->sort()->first();
        $lastOut = $attendances->pluck('last_out_time')->filter()->map(fn ($time) => Carbon::parse($time))->sort()->last();

        if (! $firstIn || ! $lastOut) {
            return false;
        }

        $logs = FacultyLogBook::where('teacher_id', $teacher->id)
            ->whereDate('lecture_date', $date)
            ->get();
        if ($logs->isEmpty()) {
            return false;
        }

        $salaryService = app(SalaryCalculationService::class);
        foreach ($logs as $logBook) {
            $actualStart = $firstIn->format('H:i:s');
            $actualEnd = $lastOut->format('H:i:s');
            $minutes = $salaryService->payableMinutes(
                $logBook->scheduled_start_time,
                $logBook->scheduled_end_time,
                $actualStart,
                $actualEnd
            );

            // A legacy duplicate faculty-log key can make the model's saving hook reject an
            // unrelated punch-time refresh. This update changes only punch/salary fields and
            // deliberately leaves the immutable unique_key untouched.
            FacultyLogBook::query()->whereKey($logBook->id)->update([
                'actual_start_time' => $actualStart,
                'actual_end_time' => $actualEnd,
                'scheduled_minutes' => $minutes['scheduled_minutes'],
                'salary_minutes' => $minutes['salary_minutes'],
                'is_salary_eligible' => $logBook->approval_status === 'approved' && $minutes['salary_minutes'] > 0,
            ]);
        }

        return true;
    }

    /** Refresh all distinct teacher/date pairs represented by faculty logs. */
    public function refreshAllTeacherFacultyLogs(): array
    {
        $days = FacultyLogBook::query()
            ->select('teacher_id', 'lecture_date')
            ->distinct()
            ->orderBy('teacher_id')
            ->orderBy('lecture_date')
            ->get();

        $refreshedDays = 0;
        $skippedDays = 0;
        foreach ($days as $day) {
            $teacher = Teacher::find($day->teacher_id);
            if ($teacher && $this->refreshTeacherDayFacultyLogs($teacher, Carbon::parse($day->lecture_date)->toDateString())) {
                $refreshedDays++;
            } else {
                $skippedDays++;
            }
        }

        return ['refreshed_days' => $refreshedDays, 'skipped_days' => $skippedDays];
    }

    public function inferTeacherPunchType(StaffAttendance $attendance, Carbon $punchTime, ?array $bounds, ?string $punchType): string
    {
        if (! $attendance->first_in_time) {
            return 'in';
        }

        if (! $attendance->last_out_time && $bounds) {
            if ($punchTime->greaterThanOrEqualTo($bounds['latest_end'])) {
                return 'out';
            }

            return 'in';
        }

        return $this->normalizePunchType($punchType);
    }

    private function teacherDayScheduleBounds(BiometricDeviceLog $log, Timetable $timetable): ?array
    {
        if (! $timetable->start_time || ! $timetable->end_time) {
            return null;
        }

        $date = $log->punch_time->toDateString();

        return [
            'earliest_start' => Carbon::parse($date . ' ' . $timetable->start_time),
            'latest_end' => Carbon::parse($date . ' ' . $timetable->end_time),
        ];
    }

    private function matchTeacherTimetable(Teacher $teacher, BiometricDeviceLog $log): ?Timetable
    {
        $setting = AttendanceSetting::current();
        $date = $log->punch_time->toDateString();
        $time = $log->punch_time;

        return Timetable::where('teacher_id', $teacher->id)
            ->where('status', 'scheduled')
            ->where(function ($query) use ($date, $time) {
                $query->whereDate('schedule_date', $date)
                    ->orWhere('day_of_week', $time->format('l'));
            })
            ->get()
            ->filter(function ($row) use ($time, $setting) {
                if (! $row->start_time || ! $row->end_time) {
                    return false;
                }

                $graceMinutes = max(30, (int) $setting->teacher_grace_minutes);
                $start = Carbon::parse($time->toDateString() . ' ' . $row->start_time)
                    ->subMinutes($graceMinutes);
                $end = Carbon::parse($time->toDateString() . ' ' . $row->end_time)
                    ->addMinutes(180);

                return $time->betweenIncluded($start, $end);
            })
            ->sortBy(function ($row) use ($time, $log) {
                $anchorTime = $log->punch_type === 'out' ? $row->end_time : $row->start_time;
                $anchor = Carbon::parse($time->toDateString() . ' ' . $anchorTime);

                return abs($time->diffInSeconds($anchor, false));
            })
            ->first();
    }

    private function teacherFromId($teacherId): ?Teacher
    {
        return $teacherId ? Teacher::find($teacherId) : null;
    }

    private function processed(BiometricDeviceLog $log, string $message): void
    {
        $log->update([
            'processed_status' => 'processed',
            'processing_message' => $message,
            'processed_at' => now(),
        ]);
    }

    private function fail(BiometricDeviceLog $log, string $message): void
    {
        $log->update([
            'processed_status' => 'failed',
            'processing_message' => $message,
            'processed_at' => now(),
        ]);
    }

}
