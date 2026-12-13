@extends('layouts.app')

@section('title', $course->name)
@section('breadcrumb', 'Course workspace')

@section('content')
<div class="page-heading-row student-course-heading">
    <div><a class="back-link" href="{{ route('student.dashboard') }}">← Back to dashboard</a><p class="eyebrow">COURSE WORKSPACE</p><h1>{{ $course->name }}</h1><p class="page-subtitle">{{ $course->description ?: 'View the assignment briefs for this course.' }} Open an assignment to read its instructions and work type.</p><p class="course-lecturer-detail">Lecturer: <strong>{{ $course->lecturer->name }}</strong></p></div>
    <div class="join-code-card"><small>COURSE CODE</small><strong>{{ $course->course_code }}</strong><span>Your enrolled course</span></div>
</div>

<section class="stats-grid stats-grid-two student-course-stats">
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue-soft">▤</span><span class="stat-trend">COURSE WORK</span></div><strong>{{ $course->assignments->count() }}</strong><span>{{ $course->assignments->count() === 1 ? 'Assignment' : 'Assignments' }}</span></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue">♧</span><span class="stat-trend">GROUP WORK</span></div><strong>{{ $groupAssignmentCount }}</strong><span>{{ $groupAssignmentCount === 1 ? 'Group assignment' : 'Group assignments' }}</span></article>
</section>

<div class="section-heading"><div><p class="eyebrow">COURSE CONTENT</p><h2>Assignments</h2></div><a class="text-link" href="{{ route('student.tasks') }}">View all my assignments <span>→</span></a></div>
<section class="course-assignment-list">
    @forelse($course->assignments as $assignment)
        <article class="course-assignment-card">
            <div class="course-assignment-heading"><span class="assignment-mark">A</span><div class="course-assignment-title"><h3><a class="task-open-link" href="{{ route('student.assignments.show', $assignment) }}">{{ $assignment->title }} <span aria-hidden="true">↗</span></a></h3><span>Due {{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</span></div></div>
            <p class="course-assignment-description">{{ $assignment->description ?: 'Open this assignment to see its details.' }}</p>
            <div class="student-course-assignment-footer">
                <span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span>
                @if($assignment->attachment_path)
                    <a class="attachment-link" href="{{ route('assignments.attachment', $assignment) }}">↓ {{ $assignment->attachment_name }}</a>
                @endif
                @if($assignment->assignment_type === 'group')
                    <span class="muted-count">{{ $assignment->groups_count }} {{ $assignment->groups_count === 1 ? 'group' : 'groups' }} · max {{ $assignment->max_group_size ?? '∞' }} each</span>
                @endif
                <a class="text-link" href="{{ route('student.assignments.show', $assignment) }}">Open details →</a>
            </div>
        </article>
    @empty
        <div class="empty-card task-empty"><span class="empty-icon">▤</span><h3>No assignments yet</h3><p>Your lecturer’s assignments will appear here when they are added to the course.</p></div>
    @endforelse
</section>
@endsection
