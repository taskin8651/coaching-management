@extends('layouts.admin')
@section('page-title', 'Promote student')
@section('content')
<div class="admin-page-head">
    <div>
        <a class="admin-back-link" href="{{ route('admin.students.index') }}">Back to students</a>
        <h2 class="admin-page-title">Promote {{ $student->user?->name ?? $student->student_code }}</h2>
        <p class="admin-page-subtitle">The new admission keeps the same login. Fees, attendance and results stay in the original year.</p>
    </div>
</div>
<form method="POST" action="{{ route('admin.students.promote', $student) }}" class="form-card">
    @csrf
    <div class="form-card-body">
        @if($batches->isEmpty())
            <p>Create an active batch in a later academic year for this branch, then return here.</p>
        @else
            <div class="field-group">
                <label for="target_batch" class="field-label">New academic year and batch</label>
                <select id="target_batch" name="target_batch" required class="field-input">
                    <option value="">Choose a batch</option>
                    @foreach($years as $year)
                        @foreach($batches->get($year->id, []) as $batch)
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
    </div>
    @if($batches->isNotEmpty())
        <div class="form-actions"><button class="btn-primary" type="submit">Promote student</button></div>
    @endif
</form>
@endsection
