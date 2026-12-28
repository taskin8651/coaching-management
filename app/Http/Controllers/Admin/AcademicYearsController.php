<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\AcademicSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AcademicYearsController extends Controller
{
    public function selectYear(Request $request)
    {
        abort_unless(auth()->user()->is_admin || Gate::allows('fee_master_access'), 403);
        $request->validate(['academic_year_id' => ['required', 'integer']]);
        $year = AcademicYear::where('status', 'active')->findOrFail($request->academic_year_id);
        if ($year->is_current) {
            $request->session()->forget('academic_year_id');
        } else {
            $request->session()->put('academic_year_id', $year->id);
        }

        return redirect()->route('admin.home')->with('message', "Academic year switched to {$year->name}.");
    }

    public function index()
    {
        abort_if(Gate::denies('fee_master_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $academicYears = AcademicYear::latest()->get();

        return view('admin.academicYears.index', compact('academicYears'));
    }

    public function create()
    {
        abort_if(Gate::denies('fee_master_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.academicYears.create');
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('fee_master_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $data = $this->validated($request);
        $data['is_current'] = $request->boolean('is_current');

        $this->saveYear(new AcademicYear(), $data);

        return redirect()->route('admin.academic-years.index')->with('message', 'Academic year created successfully.');
    }

    public function edit(AcademicYear $academicYear)
    {
        abort_if(Gate::denies('fee_master_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.academicYears.edit', compact('academicYear'));
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        abort_if(Gate::denies('fee_master_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $data = $this->validated($request, $academicYear);
        $data['is_current'] = $request->boolean('is_current');

        $this->saveYear($academicYear, $data);

        return redirect()->route('admin.academic-years.index')->with('message', 'Academic year updated successfully.');
    }

    public function destroy(AcademicYear $academicYear)
    {
        abort_if(Gate::denies('fee_master_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        abort_if(
            $academicYear->is_current || $this->inUse($academicYear),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'Current or linked academic years cannot be deleted.'
        );

        $academicYear->delete();

        return back()->with('message', 'Academic year deleted successfully.');
    }

    public function massDestroy(Request $request)
    {
        abort_if(Gate::denies('fee_master_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        foreach (AcademicYear::whereIn('id', request('ids'))->where('is_current', false)->get() as $year) {
            if (! $this->inUse($year)) {
                $year->delete();
            }
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    private function validated(Request $request, ?AcademicYear $academicYear = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'name')->ignore($academicYear?->id),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }

    private function inUse(AcademicYear $year): bool
    {
        foreach (AcademicSession::TABLES as $table) {
            if (DB::table($table)->where('academic_year_id', $year->id)->exists()) {
                return true;
            }
        }

        return DB::table('receipt_number_sequences')->where('academic_year', $year->name)->exists();
    }

    private function saveYear(AcademicYear $year, array $data): void
    {
        DB::transaction(function () use ($year, $data) {
            // Serialize changes to the current year and keep the related rows locked.
            AcademicYear::orderBy('id')->lockForUpdate()->get();

            if ($year->exists) {
                $year = AcademicYear::lockForUpdate()->findOrFail($year->id);
                if ($year->name !== $data['name'] && $this->inUse($year)) {
                    throw ValidationException::withMessages(['name' => 'A linked academic year cannot be renamed.']);
                }
            }

            if ($year->is_current && ! $data['is_current']) {
                throw ValidationException::withMessages(['is_current' => 'Set another year as current first.']);
            }
            if ($data['is_current']) {
                if ($data['status'] !== 'active') {
                    throw ValidationException::withMessages(['is_current' => 'The current year must be active.']);
                }
                AcademicYear::where('is_current', true)->when($year->exists, fn ($q) => $q->whereKeyNot($year->id))->update(['is_current' => false]);
            }

            $year->fill($data)->save();
        });
    }
}
