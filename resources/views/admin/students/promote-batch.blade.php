@extends('layouts.admin')
@section('page-title', 'Bulk promote students')
@section('content')
<div class="admin-page-head">
    <div>
        <a class="admin-back-link" href="{{ route('admin.students.index') }}">Back to students</a>
        <h2 class="admin-page-title">Bulk promote students</h2>
        <p class="admin-page-subtitle">Choose a current batch, select the students to promote, then choose their new year and batch.</p>
    </div>
</div>

<form method="GET" action="{{ route('admin.students.batch-promotion') }}" class="form-card" style="margin-bottom:20px;">
    <div class="form-card-body">
        <div class="field-group">
            <label for="source_batch" class="field-label">Current batch</label>
            <select id="source_batch" name="source_batch" class="field-input" required>
                <option value="">Choose a batch</option>
                @foreach($batches as $batch)
                    <option value="{{ $batch->id }}" @selected($sourceBatch?->id == $batch->id)>{{ $batch->name }} — {{ $batch->branch->name ?? 'Branch' }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="form-actions"><button class="btn-primary" type="submit">Show students</button></div>
</form>

@if($sourceBatch)
    <form method="POST" action="{{ route('admin.students.batch-promote') }}" class="form-card">
        @csrf
        <input type="hidden" name="source_batch" value="{{ $sourceBatch->id }}">
        <div class="form-card-body">
            <h3 class="form-card-title">Students in {{ $sourceBatch->name }}</h3>
            @if($students->isEmpty())
                <p>No active students with login accounts were found in this batch.</p>
            @else
                @if($targetBatches->isEmpty())
                    <div class="field-group"><p class="field-hint">Is branch ke liye next academic year ka active batch nahi mila. Pehle next year ka batch banayein, phir yahan promote karein.</p></div>
                @else
                    <div class="field-group">
                        <label for="target_batch" class="field-label">New academic year and batch</label>
                        <select id="target_batch" name="target_batch" required class="field-input">
                            <option value="">Choose a batch</option>
                            @foreach($years as $year)
                                @foreach($targetBatches->get($year->id, []) as $batch)
                                    <option value="{{ $batch->id }}" @selected(old('target_batch') == $batch->id)>{{ $year->name }} / {{ $batch->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('target_batch') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field-group">
                        <label for="class_name" class="field-label">New class</label>
                        <input class="field-input" id="class_name" name="class_name" maxlength="255" value="{{ old('class_name') }}">
                        @error('class_name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="field-group">
                    <label style="display:flex;align-items:center;gap:9px;font-weight:700;">
                        <input type="checkbox" id="select-all-students"> Select all {{ $students->count() }} students
                    </label>
                </div>
                <div style="display:grid;gap:9px;margin-bottom:22px;">
                    @foreach($students as $student)
                        <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;">
                            <input type="checkbox" class="promotion-student" name="student_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, old('student_ids', $students->modelKeys())))>
                            <span>{{ $student->user->name ?? $student->student_code ?? 'Student #' . $student->id }}</span>
                            @if($student->student_code)<small style="color:#64748b;">{{ $student->student_code }}</small>@endif
                        </label>
                    @endforeach
                </div>
                @error('student_ids') <p class="field-error">{{ $message }}</p> @enderror
                @error('student_ids.*') <p class="field-error">{{ $message }}</p> @enderror
            @endif
        </div>
        @if($students->isNotEmpty() && $targetBatches->isNotEmpty())
            <div class="form-actions"><button class="btn-primary" type="submit">Promote selected students</button></div>
        @endif
    </form>
@endif

<script>
    document.getElementById('select-all-students')?.addEventListener('change', function () {
        document.querySelectorAll('.promotion-student').forEach((checkbox) => checkbox.checked = this.checked);
    });
</script>
@endsection
