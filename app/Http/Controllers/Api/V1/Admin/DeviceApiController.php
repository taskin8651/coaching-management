<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use App\Models\Student;
use App\Models\Staff;
use App\Models\Teacher;
use App\Models\StudentBatch;
use App\Models\Timetable;
use App\Models\StudentAttendance;
use App\Models\BiometricDeviceLog;
use App\Services\BiometricAttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DeviceApiController extends Controller
{
    public function heartbeat(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 1
        ]);
    }

    public function attendance(Request $request, BiometricAttendanceService $service): JsonResponse
    {
        $payload = $this->decode($request);
        $transactions = $payload['trans'] ?? null;

        if (! is_array($transactions)) {
            $transactions = isset($payload['punchId']) || isset($payload['txnId']) ? [$payload] : [];
        }

        $response = [];

        foreach ($transactions as $txn) {
            try {
                $punchId = $txn['punchId'] ?? null;
                $deviceId = trim((string) ($txn['dvcId'] ?? ''));
                $txnTime = Carbon::parse($txn['txnDateTime'] ?? now());
                $mode = $service->normalizePunchType($txn['mode'] ?? 'IN');

                if ($punchId === null || $deviceId === '') {
                    $response[] = [
                        'txnId' => $txn['txnId'] ?? null,
                        'status' => 0,
                    ];
                    continue;
                }

                // Detect user type only when the biometric ID belongs to this device.
                $userType = $this->detectUserType((string) $punchId, $deviceId);

                if (!$userType) {
                    $response[] = [
                        'txnId' => $txn['txnId'] ?? null,
                        'status' => 0,
                    ];
                    continue;
                }

                // Create device log with correct user type
                $deviceLog = BiometricDeviceLog::create([
                    'biometric_user_id' => $punchId,
                    'user_type'         => $userType,
                    'punch_time'        => $txnTime,
                    'punch_type'        => $mode,
                    'device_id'         => $deviceId,
                    'raw_payload'       => $txn,
                    'processed_status'  => 'pending',
                ]);

                // Process using BiometricAttendanceService
                $service->process($deviceLog);
                $processed = $deviceLog->fresh()->processed_status === 'processed';

                $response[] = [
                    'txnId' => $txn['txnId'] ?? null,
                    'status' => $processed ? 1 : 0,
                ];

            } catch (\Throwable $e) {
                \Log::error('BIOMETRIC ATTENDANCE ERROR', [
                    'txn' => $txn,
                    'message' => $e->getMessage(),
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                ]);

                $response[] = [
                    'txnId' => $txn['txnId'] ?? 0,
                    'status' => 0,
                ];
            }
        }

        return response()->json([
            'transStatus' => $response
        ]);
    }

    /**
     * Detect user type by checking biometric_id and device_id together.
     */
    private function detectUserType(string $biometricId, string $deviceId): ?string
    {
        if (Student::where('biometric_id', $biometricId)->where('device_id', $deviceId)->exists()) {
            return 'student';
        }

        if (Staff::where('biometric_id', $biometricId)->where('device_id', $deviceId)->exists()) {
            return 'staff';
        }

        if (Teacher::where('biometric_id', $biometricId)->where('device_id', $deviceId)->exists()) {
            return 'teacher';
        }

        return null;
    }

    private function decode(Request $request): array
    {
        $payload = $request->all();

        if (!empty($payload)) {
            return $payload;
        }

        $json = json_decode($request->getContent(), true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }

        return [];
    }
}