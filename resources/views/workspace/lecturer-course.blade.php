@extends('layouts.app')

@section('title', $course->name)
@section('breadcrumb', 'Course details')

@section('content')
<div class="page-heading-row"><div><a class="back-link" href="{{ route('lecturer.courses.index') }}">← All courses</a><p class="eyebrow">COURSE WORKSPACE</p><h1>{{ $course->name }}</h1><p class="page-subtitle">{{ $course->description ?: 'Manage assignments and share your course with students.' }}</p></div><div class="lecturer-detail-actions"><div class="join-code-card"><small>STUDENT JOIN CODE</small><strong>{{ $course->course_code }}</strong><span>Share this code with your class</span></div><form method="POST" action="{{ route('lecturer.courses.destroy', $course) }}" class="inline-delete-form" onsubmit="return confirm('Delete this course? Its assignments, groups, and student enrollments will also be removed.')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete course</button></form></div></div>

<section class="stats-grid stats-grid-two"><article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue-soft">♧</span><span class="stat-trend">ENROLLED</span></div><strong>{{ $course->students_count }}</strong><span>Students in this course</span></article><article class="stat-card"><div class="stat-top"><span class="stat-icon stat-amber">☷</span><span class="stat-trend">COURSE WORK</span></div><strong>{{ $course->assignments_count }}</strong><span>Assignments</span></article></section>

<div class="content-columns course-detail-columns">
    <section class="panel form-panel"><div class="panel-heading"><div><p class="eyebrow">COURSE WORK</p><h2>Add an assignment</h2></div><span class="panel-icon">＋</span></div><p class="panel-intro">Add an assignment brief, choose individual or group work, and attach a supporting file if needed.</p>
        <form method="POST" action="{{ route('lecturer.assignments.store', $course) }}" enctype="multipart/form-data" class="form-stack">@csrf
            <label class="field-label" for="title">Assignment title</label><input class="text-input" id="title" name="title" value="{{ old('title') }}" placeholder="e.g. Group research report" required maxlength="180">@error('title')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="description">Instructions <span class="optional">Optional</span></label><textarea class="text-input text-area" id="description" name="description" placeholder="Write the assignment instructions" maxlength="2000">{{ old('description') }}</textarea>@error('description')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="assignment_type">Assignment type</label><select class="text-input" id="assignment_type" name="assignment_type" required><option value="individual" @selected(old('assignment_type', 'individual') === 'individual')>Individual assignment</option><option value="group" @selected(old('assignment_type') === 'group')>Group assignment</option></select>@error('assignment_type')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="max_group_size">Maximum students per group <span class="optional">Required for group assignments</span></label><input class="text-input" id="max_group_size" name="max_group_size" type="number" min="1" max="255" value="{{ old('max_group_size') }}" placeholder="e.g. 5">@error('max_group_size')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="due_date">Due date</label><input class="text-input" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" min="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}" required>@error('due_date')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="due_time">Submission deadline time <span class="optional">Malaysia Time (MYT)</span></label><input class="text-input" id="due_time" name="due_time" type="time" value="{{ old('due_time', '23:59') }}" required>@error('due_time')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="attachment">Instruction file <span class="optional">Optional · PDF, Word, or PowerPoint · max 10 MB</span></label><input class="text-input file-input" id="attachment" name="attachment" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx">@error('attachment')<span class="field-error">{{ $message }}</span>@enderror
            <button class="button button-primary" type="submit">Add assignment <span>→</span></button>
        </form>
    </section>

    <section><div class="section-heading section-heading-tight"><div><p class="eyebrow">COURSE PLAN</p><h2>Assignments</h2></div></div>
        <div class="assignment-work-list">
            @forelse($course->assignments as $assignment)
                <article class="assignment-work-item">
                    <div class="assignment-work-head"><span class="assignment-mark">A</span><span class="assignment-copy"><strong><a class="lecturer-assignment-title-link" href="{{ route('lecturer.assignments.show', $assignment) }}">{{ $assignment->title }}</a></strong><small>{{ $assignment->description ?: 'No written instructions provided.' }}</small></span><span class="due-date"><small>DUE</small>{{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</span></div>
                    <div class="lecturer-assignment-meta">
                        <span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span>
                        @if($assignment->attachment_path)
                            <a class="attachment-link" href="{{ route('assignments.attachment', $assignment) }}">↓ {{ $assignment->attachment_name }}</a>
                        @else
                            <span class="attachment-missing">No file attached</span>
                        @endif
                        <div class="lecturer-assignment-actions"><a class="button button-secondary assignment-edit-button" href="{{ route('lecturer.assignments.show', $assignment) }}">View details</a><a class="button button-secondary assignment-edit-button" href="{{ route('lecturer.assignments.edit', $assignment) }}">Edit assignment</a><form method="POST" action="{{ route('lecturer.assignments.destroy', $assignment) }}" class="inline-delete-form" onsubmit="return confirm('Delete this assignment and all its student groups?')">@csrf @method('DELETE')<button class="button button-danger assignment-edit-button" type="submit">Delete</button></form></div>
                    </div>
                    @if($assignment->assignment_type === 'group')
                        <div class="lecturer-group-summary"><div class="task-list-heading"><strong>Student groups · up to {{ $assignment->max_group_size ?? 'no limit' }} per group</strong><span>{{ $assignment->groups->count() }}</span></div>
                            @forelse($assignment->groups as $group)
                                <div class="lecturer-group-row"><strong>{{ $group->name }} · {{ $group->members->count() }}/{{ $assignment->max_group_size ?? '∞' }} students</strong><small>{{ $group->members->pluck('name')->join(', ') }}</small></div>
                            @empty
                                <p class="empty-task-note">No student groups have been created for this assignment yet.</p>
                            @endforelse
                        </div>
                    @endif
                </article>
            @empty
                <div class="panel empty-inline">No assignments in this course yet. Add the first one with the form.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
