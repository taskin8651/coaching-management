<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AppliesErpScope;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\AttendanceSetting;
use App\Models\Branch;
use App\Models\StaffAttendance;
use App\Models\Teacher;
use Carbon\Carbon;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TeacherAttendancesController extends Controller
{
    use AppliesErpScope;

    public function index(Request $request)
    {
        abort_if(Gate::denies('teacher_attendance_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $scope = $this->erpScope();

        $filters = $request->validate([
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', 'in:present,absent,late,half_day,leave'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $attendances = StaffAttendance::with(['teacher.user', 'branch', 'batch'])
            ->whereNotNull('teacher_id')
            ->when($scope['is_teacher'] && $scope['teacher_id'], fn ($query) => $query->where('teacher_id', $scope['teacher_id']))
            ->when(! $scope['is_admin'] && ! $scope['is_teacher'], fn ($query) => $this->scopeBranchQuery($query))
            ->when(! empty($filters['batch_id']), fn ($q) => $q->where('batch_id', $filters['batch_id']))
            ->when($scope['is_admin'] && ! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('attendance_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('attendance_date', '<=', $filters['date_to']))
            ->latest('attendance_date')->latest('id')->get();

        return view('admin.teacherAttendances.index', compact('attendances', 'filters') + [
            'attendanceSetting' => AttendanceSetting::current(),
            'isAdmin' => $scope['is_admin'],
            'batches' => $this->scopeBatchQuery(Batch::query())->pluck('name', 'id')->prepend('All Batches', ''),
            'branches' => Branch::query()
                ->when(! $scope['is_admin'], fn ($q) => $q->where('id', $scope['branch_id']))
                ->pluck('name', 'id')
                ->prepend('All Branches', ''),
        ]);
    }

    public function updateTeacherAccess(Request $request)
    {
        abort_unless($this->erpScope()['is_admin'], Response::HTTP_FORBIDDEN, '403 Forbidden');
        $data = $request->validate(['teachers_can_mark_attendance' => ['required', 'boolean']]);
        $setting = AttendanceSetting::current();
        $setting->teachers_can_mark_attendance = $data['teachers_can_mark_attendance'];
        $setting->save();

        return redirect()->route('admin.teacher-attendances.index')->with('message', 'Teacher attendance access updated.');
    }

    public function create()
    {
        $scope = $this->erpScope();
        $teacherSelfService = $scope['is_teacher'] && $scope['teacher_id'] && AttendanceSetting::current()->teachers_can_mark_attendance;
        abort_if(! $teacherSelfService && Gate::denies('teacher_attendance_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if ($teacherSelfService) {
            $teacher = Teacher::with('user')->findOrFail($scope['teacher_id']);
            $batchIds = $this->teacherBatchIds($teacher->id);
            return view('admin.teacherAttendances.create', [
                'teachers' => collect([$teacher->id => $teacher->user->name ?? 'Teacher']),
                'batches' => Batch::whereIn('id', $batchIds)->pluck('name', 'id'),
                'teacherSelfService' => true,
                'fixedTeacherId' => $teacher->id,
            ]);
        }
        return view('admin.teacherAttendances.create', [
            'teachers' => $this->scopeBranchQuery(Teacher::with('user'))->get()->mapWithKeys(fn ($teacher) => [$teacher->id => $teacher->user->name ?? 'Teacher #' . $teacher->id]),
            'batches' => $this->scopeBatchQuery(Batch::query())->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        $scope = $this->erpScope();
        $teacherSelfService = $scope['is_teacher'] && $scope['teacher_id'] && AttendanceSetting::current()->teachers_can_mark_attendance;
        abort_if(! $teacherSelfService && Gate::denies('teacher_attendance_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if ($teacherSelfService) {
            $request->merge(['teacher_id' => $scope['teacher_id']]);
        }
        $data = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'], 'batch_id' => ['required', 'exists:batches,id'],
            'attendance_date' => ['required', 'date'], 'first_in_time' => ['nullable', 'date_format:H:i'],
            'last_out_time' => ['nullable', 'date_format:H:i'], 'status' => ['required', 'in:present,absent,late,half_day,leave'], 'remarks' => ['nullable', 'string'],
        ]);
        $teacher = $this->scopeBranchQuery(Teacher::query())->findOrFail($data['teacher_id']);
        $batch = $this->scopeBatchQuery(Batch::query())->findOrFail($data['batch_id']);
        abort_if($batch->branch_id !== $teacher->branch_id, Response::HTTP_UNPROCESSABLE_ENTITY, 'Teacher and batch must belong to the same branch.');
        abort_if(! $this->teacherBatchIds($teacher->id)->contains($batch->id), Response::HTTP_UNPROCESSABLE_ENTITY, 'This batch is not assigned to the selected teacher.');
        $minutes = ($data['first_in_time'] ?? null) && ($data['last_out_time'] ?? null) && Carbon::createFromFormat('H:i', $data['last_out_time'])->greaterThan(Carbon::createFromFormat('H:i', $data['first_in_time'])) ? Carbon::createFromFormat('H:i', $data['first_in_time'])->diffInMinutes(Carbon::createFromFormat('H:i', $data['last_out_time'])) : 0;
        StaffAttendance::updateOrCreate(
            ['teacher_id' => $teacher->id, 'attendance_date' => $data['attendance_date'], 'batch_id' => $batch->id],
            ['user_id' => $teacher->user_id, 'staff_id' => null, 'branch_id' => $teacher->branch_id, 'first_in_time' => $data['first_in_time'] ?? null, 'last_out_time' => $data['last_out_time'] ?? null, 'worked_minutes' => $minutes, 'status' => $data['status'], 'source' => 'manual', 'remarks' => $data['remarks'] ?? null]
        );
        return redirect()->route('admin.teacher-attendances.index')->with('message', 'Teacher attendance saved successfully.');
    }
}
