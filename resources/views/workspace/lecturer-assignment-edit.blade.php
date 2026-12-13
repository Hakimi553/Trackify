@extends('layouts.app')

@section('title', 'Edit assignment')
@section('breadcrumb', 'Edit assignment')

@section('content')
<div class="page-heading-row"><div><a class="back-link" href="{{ route('lecturer.courses.show', $assignment->course) }}">← Back to {{ $assignment->course->name }}</a><p class="eyebrow">ASSIGNMENT SETTINGS</p><h1>Edit assignment</h1><p class="page-subtitle">Update the assignment details, work type, due date, or supporting file.</p></div></div>

<section class="panel form-panel assignment-edit-panel">
    <form method="POST" action="{{ route('lecturer.assignments.update', $assignment) }}" enctype="multipart/form-data" class="form-stack">
        @csrf
        @method('PUT')
        <label class="field-label" for="title">Assignment title</label><input class="text-input" id="title" name="title" value="{{ old('title', $assignment->title) }}" required maxlength="180">@error('title')<span class="field-error">{{ $message }}</span>@enderror
        <label class="field-label" for="description">Instructions <span class="optional">Optional</span></label><textarea class="text-input text-area" id="description" name="description" maxlength="2000">{{ old('description', $assignment->description) }}</textarea>@error('description')<span class="field-error">{{ $message }}</span>@enderror
        <label class="field-label" for="assignment_type">Assignment type</label>
        @if($hasStudentWork)
            <input type="hidden" name="assignment_type" value="{{ $assignment->assignment_type }}"><div class="locked-type-note"><span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span><span>Type is locked because students have started this assignment.</span></div>
        @else
            <select class="text-input" id="assignment_type" name="assignment_type" required><option value="individual" @selected(old('assignment_type', $assignment->assignment_type) === 'individual')>Individual assignment</option><option value="group" @selected(old('assignment_type', $assignment->assignment_type) === 'group')>Group assignment</option></select>
        @endif
        @error('assignment_type')<span class="field-error">{{ $message }}</span>@enderror
        <label class="field-label" for="max_group_size">Maximum students per group <span class="optional">Required for group assignments</span></label><input class="text-input" id="max_group_size" name="max_group_size" type="number" min="1" max="255" value="{{ old('max_group_size', $assignment->max_group_size ?? ($assignment->assignment_type === 'group' ? 5 : '')) }}" placeholder="e.g. 5">@error('max_group_size')<span class="field-error">{{ $message }}</span>@enderror
        <label class="field-label" for="due_date">Due date</label><input class="text-input" id="due_date" name="due_date" type="date" value="{{ old('due_date', $assignment->due_date->format('Y-m-d')) }}" required>@error('due_date')<span class="field-error">{{ $message }}</span>@enderror
        <label class="field-label" for="due_time">Submission deadline time <span class="optional">Malaysia Time (MYT)</span></label><input class="text-input" id="due_time" name="due_time" type="time" value="{{ old('due_time', substr($assignment->due_time ?: '23:59:00', 0, 5)) }}" required>@error('due_time')<span class="field-error">{{ $message }}</span>@enderror
        <div class="current-attachment"><span class="field-label">Instruction file</span>@if($assignment->attachment_path)<a class="attachment-link" href="{{ route('assignments.attachment', $assignment) }}">↓ {{ $assignment->attachment_name }}</a><label class="check-label"><input type="checkbox" name="remove_attachment" value="1"> Remove the current file</label>@else<p class="panel-intro">No file is attached yet.</p>@endif</div>
        <label class="field-label" for="attachment">Upload a new file <span class="optional">Optional · PDF, Word, or PowerPoint · max 10 MB</span></label><input class="text-input file-input" id="attachment" name="attachment" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx">@error('attachment')<span class="field-error">{{ $message }}</span>@enderror
        @error('remove_attachment')<span class="field-error">{{ $message }}</span>@enderror
        <div class="form-actions"><a class="button button-secondary" href="{{ route('lecturer.courses.show', $assignment->course) }}">Cancel</a><button class="button button-primary" type="submit">Save changes <span>→</span></button></div>
    </form>
</section>
@endsection
