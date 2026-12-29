<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Concerns\AppliesErpScope;
use App\Models\Branch;
use App\Models\Staff;
use App\Models\StaffTimetable;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffTimetablesController extends Controller
{
    use AppliesErpScope;

    public function index()
    {
        abort_if(Gate::denies('staff_timetable_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $scope = $this->erpScope();

        $timetables = StaffTimetable::with(['branch', 'staff.user']);

        if ($scope['is_staff'] && $scope['staff_id']) {
            $timetables->where('staff_id', $scope['staff_id']);
        } elseif (! $scope['is_admin']) {
            $this->scopeBranchQuery($timetables);
        }

        $timetables = $timetables->latest()->get();

        $scheduleGroups = $timetables->groupBy(function ($item) {
            if ($item->schedule_date) {
                return 'date:' . $item->id;
            }

            return 'weekly:' . sha1(implode('|', [
                $item->staff_id,
                $item->branch_id,
                $item->start_time,
                $item->end_time,
                $item->location ?? '',
                $item->status,
                $item->remarks ?? '',
            ]));
        })->map(function ($items) {
            $item = $items->first();
            $daysOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $days = $items->pluck('day_of_week')->filter()->unique()->sortBy(fn ($day) => array_search($day, $daysOrder, true))->values();

            return compact('item', 'days');
        })->values();

        $staffWiseTimetables = $timetables->groupBy('staff_id');

        $staffList = $this->scopeBranchQuery(Staff::with('user'))
            ->get()
            ->mapWithKeys(fn ($member) => [$member->id => $member->user->name ?? 'Staff #' . $member->id])
            ->prepend('All Staff', '');

        return view('admin.staffTimetables.index', compact('timetables', 'scheduleGroups', 'staffWiseTimetables', 'staffList'));
    }

    public function create()
    {
        abort_if(Gate::denies('staff_timetable_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.staffTimetables.create', $this->formData());
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('staff_timetable_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $data = $this->validated($request);
        $staff = Staff::findOrFail($data['staff_id']);
        $this->assertBranchAccess($staff);
        $data['branch_id'] = $staff->branch_id;

        $days = array_values(array_unique($data['days_of_week'] ?? []));
        unset($data['days_of_week']);

        if (empty($data['schedule_date']) && empty($days) && ! empty($data['day_of_week'])) {
            $days = [$data['day_of_week']];
        }

        if (empty($data['schedule_date']) && empty($days)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'days_of_week' => 'Select at least one weekly day, or choose a specific date.',
            ]);
        }

        if (empty($data['schedule_date']) && ! empty($days)) {
            foreach ($days as $day) {
                StaffTimetable::create(array_merge($data, ['day_of_week' => $day, 'schedule_date' => null]));
            }
        } else {
            StaffTimetable::create($data);
        }

        return redirect()
            ->route('admin.staff-timetables.index')
            ->with('message', 'Staff duty schedule saved successfully.');
    }

    public function edit(StaffTimetable $staffTimetable)
    {
        abort_if(Gate::denies('staff_timetable_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $this->assertBranchAccess($staffTimetable);

        $weeklyDays = $staffTimetable->schedule_date ? collect() : StaffTimetable::where('staff_id', $staffTimetable->staff_id)
            ->where('branch_id', $staffTimetable->branch_id)
            ->whereNull('schedule_date')
            ->where('start_time', $staffTimetable->start_time)
            ->where('end_time', $staffTimetable->end_time)
            ->where('location', $staffTimetable->location)
            ->where('status', $staffTimetable->status)
            ->where('remarks', $staffTimetable->remarks)
            ->pluck('day_of_week')->unique()->values();

        return view('admin.staffTimetables.edit', $this->formData() + compact('staffTimetable', 'weeklyDays'));
    }

    public function update(Request $request, StaffTimetable $staffTimetable)
    {
        abort_if(Gate::denies('staff_timetable_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $this->assertBranchAccess($staffTimetable);

        $existingWeeklyRows = $this->weeklyScheduleQuery($staffTimetable)->get();
        $data = $this->validated($request);
        $staff = Staff::findOrFail($data['staff_id']);
        $this->assertBranchAccess($staff);
        $data['branch_id'] = $staff->branch_id;

        $days = array_values(array_unique($data['days_of_week'] ?? []));
        unset($data['days_of_week']);

        if (empty($data['schedule_date']) && empty($days) && ! empty($data['day_of_week'])) {
            $days = [$data['day_of_week']];
        }

        if (empty($data['schedule_date']) && empty($days)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'days_of_week' => 'Select at least one weekly day, or choose a specific date.',
            ]);
        }

        if (empty($data['schedule_date'])) {
            $data['schedule_date'] = null;
            $usedIds = [];
            foreach ($days as $day) {
                $row = $existingWeeklyRows->first(fn ($existing) => $existing->day_of_week === $day && ! in_array($existing->id, $usedIds, true));
                $attributes = array_merge($data, ['day_of_week' => $day]);
                if ($row) {
                    $row->update($attributes);
                    $usedIds[] = $row->id;
                } else {
                    $row = StaffTimetable::create($attributes);
                    $usedIds[] = $row->id;
                }
            }

            foreach ($existingWeeklyRows->whereNotIn('id', $usedIds) as $unusedRow) {
                $unusedRow->delete();
            }
        } else {
            $data['day_of_week'] = null;
            $staffTimetable->update($data);
            foreach ($existingWeeklyRows->where('id', '!=', $staffTimetable->id) as $otherRow) {
                $otherRow->delete();
            }
        }

        return redirect()
            ->route('admin.staff-timetables.index')
            ->with('message', 'Staff duty schedule updated successfully.');
    }

    public function destroy(StaffTimetable $staffTimetable)
    {
        abort_if(Gate::denies('staff_timetable_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $this->assertBranchAccess($staffTimetable);

        $this->weeklyScheduleQuery($staffTimetable)->delete();

        return back()->with('message', 'Staff duty schedule deleted successfully.');
    }

    public function massDestroy(Request $request)
    {
        abort_if(Gate::denies('staff_timetable_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = StaffTimetable::whereIn('id', request('ids'));

        $scope = $this->erpScope();

        if (! $scope['is_admin']) {
            $this->scopeBranchQuery($query);
        }

        foreach ($query->get() as $staffTimetable) {
            $this->weeklyScheduleQuery($staffTimetable)->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    private function formData(): array
    {
        $staff = $this->scopeBranchQuery(Staff::with('user'))->get();

        return [
            'branches' => $this->scopeBranchQuery(Branch::query(), 'id')
                ->pluck('name', 'id')
                ->prepend('Optional', ''),

            'staffMembers' => $staff
                ->mapWithKeys(fn ($member) => [$member->id => $member->user->name ?? 'Staff #' . $member->id])
                ->prepend(trans('global.pleaseSelect'), ''),
            'staffBranchIds' => $staff->mapWithKeys(fn ($member) => [$member->id => $member->branch_id]),
        ];
    }

    private function weeklyScheduleQuery(StaffTimetable $staffTimetable)
    {
        if ($staffTimetable->schedule_date) {
            return StaffTimetable::whereKey($staffTimetable->id);
        }

        return StaffTimetable::where('staff_id', $staffTimetable->staff_id)
            ->where('branch_id', $staffTimetable->branch_id)
            ->whereNull('schedule_date')
            ->where('start_time', $staffTimetable->start_time)
            ->where('end_time', $staffTimetable->end_time)
            ->where('location', $staffTimetable->location)
            ->where('status', $staffTimetable->status)
            ->where('remarks', $staffTimetable->remarks);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'staff_id' => ['required', 'exists:staff,id'],
            'day_of_week' => ['nullable', 'string', 'max:20'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'schedule_date' => ['nullable', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,cancelled'],
            'remarks' => ['nullable', 'string'],
        ]);
    }
}
