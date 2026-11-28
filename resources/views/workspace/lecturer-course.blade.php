@extends('layouts.app')

@section('title', $course->name)
@section('breadcrumb', 'Course details')

@section('content')
<div class="page-heading-row"><div><a class="back-link" href="{{ route('lecturer.courses.index') }}">← All courses</a><p class="eyebrow">COURSE WORKSPACE</p><h1>{{ $course->name }}</h1><p class="page-subtitle">{{ $course->description ?: 'Manage assignments and share your course with students.' }}</p></div><div class="join-code-card"><small>STUDENT JOIN CODE</small><strong>{{ $course->course_code }}</strong><span>Share this code with your class</span></div></div>
<section class="stats-grid stats-grid-two"><article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue-soft">♧</span><span class="stat-trend">ENROLLED</span></div><strong>{{ $course->students_count }}</strong><span>Students in this course</span></article><article class="stat-card"><div class="stat-top"><span class="stat-icon stat-amber">☷</span><span class="stat-trend">COURSE WORK</span></div><strong>{{ $course->assignments_count }}</strong><span>Assignments</span></article></section>
<div class="content-columns course-detail-columns">
    <section class="panel form-panel"><div class="panel-heading"><div><p class="eyebrow">COURSE WORK</p><h2>Add an assignment</h2></div><span class="panel-icon">＋</span></div><p class="panel-intro">Set a title and due date. Task assignment and file submission will arrive in a later stage.</p>
        <form method="POST" action="{{ route('lecturer.assignments.store', $course) }}" class="form-stack">@csrf
            <label class="field-label" for="title">Assignment title</label><input class="text-input" id="title" name="title" value="{{ old('title') }}" placeholder="e.g. Group research report" required maxlength="180">@error('title')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="description">Instructions <span class="optional">Optional</span></label><textarea class="text-input text-area" id="description" name="description" placeholder="Add a short overview" maxlength="2000">{{ old('description') }}</textarea>@error('description')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="due_date">Due date</label><input class="text-input" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" min="{{ now()->format('Y-m-d') }}" required>@error('due_date')<span class="field-error">{{ $message }}</span>@enderror
            <button class="button button-primary" type="submit">Add assignment <span>→</span></button>
        </form>
    </section>
    <section><div class="section-heading section-heading-tight"><div><p class="eyebrow">COURSE PLAN</p><h2>Assignments</h2></div></div>
        <div class="panel assignment-panel">
            @forelse($course->assignments as $assignment)
                <div class="assignment-row"><span class="assignment-mark">A</span><span class="assignment-copy"><strong>{{ $assignment->title }}</strong><small>{{ $assignment->description ?: 'Assignment brief' }}</small></span><span class="due-date"><small>DUE</small>{{ $assignment->due_date->format('d M Y') }}</span></div>
            @empty
                <div class="empty-inline">No assignments in this course yet. Add the first one with the form.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
