<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiometricDeviceLog;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Teacher;
use Gate;
use Symfony\Component\HttpFoundation\Response;

class BiometricLogsController extends Controller
{
    public function index()
    {
        abort_if(Gate::denies('biometric_logs_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $logs = BiometricDeviceLog::latest()->take(500)->get();
        $biometricIds = $logs->pluck('biometric_user_id')->filter()->unique()->values();
        $people = [
            'student' => Student::with('user')->whereIn('biometric_id', $biometricIds)->get()->groupBy('biometric_id'),
            'teacher' => Teacher::with('user')->whereIn('biometric_id', $biometricIds)->get()->groupBy('biometric_id'),
            'staff' => Staff::with('user')->whereIn('biometric_id', $biometricIds)->get()->groupBy('biometric_id'),
        ];

        $logs->each(function (BiometricDeviceLog $log) use ($people) {
            $candidates = $people[$log->user_type] ?? collect();
            $matches = $candidates->get($log->biometric_user_id, collect());
            $person = $matches->first(function ($candidate) use ($log) {
                return trim((string) $candidate->device_id) !== ''
                    && trim((string) $candidate->device_id) === trim((string) $log->device_id);
            }) ?? ($matches->count() === 1 ? $matches->first() : null);

            $log->setAttribute('person_name', $person?->user?->name);
        });

        return view('admin.biometricLogs.index', compact('logs'));
    }
}
