@php($selectedYear = app(\App\Services\AcademicSession::class)->year())
@if(auth()->user()->is_admin || auth()->user()->can('fee_master_access'))
    <form method="POST" action="{{ route('admin.academic-years.switch') }}" style="margin:0">
        @csrf
        <select aria-label="Academic year" title="Switch academic year" name="academic_year_id"
                style="max-width:28vw;padding:6px;border-radius:8px;border:1px solid #cbd5e1;color:#1e293b;background:white"
                onchange="this.form.submit()">
            @foreach(\App\Models\AcademicYear::where('status', 'active')->orderByDesc('name')->get() as $year)
                <option value="{{ $year->id }}" @selected($selectedYear->is($year))>{{ $year->name }}{{ $year->is_current ? ' (current)' : '' }}</option>
            @endforeach
        </select>
        <noscript><button type="submit">Switch</button></noscript>
    </form>
@else
    <span>{{ $selectedYear->name }}</span>
@endif
