@extends('layouts.app')

@section('title', 'My tasks')
@section('breadcrumb', 'My tasks')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">MY WORK</p><h1>My tasks</h1><p class="page-subtitle">Assignments from every course you have joined. Open one to read the full brief and see its work type.</p></div><div class="student-summary"><strong>{{ $assignmentCount }}</strong><span>assignments<br>across your courses</span></div></div>

<div class="section-heading"><div><p class="eyebrow">YOUR ENROLLED COURSES</p><h2>Course assignments</h2></div></div>
<section class="task-card-list">
    @forelse($courses as $course)
        @if($course->assignments->isEmpty())
            <article class="course-task-empty"><div><strong>{{ $course->name }}</strong><small>Lecturer: {{ $course->lecturer->name }}</small></div><p>Your lecturer hasn’t added assignments to this course yet.</p></article>
        @else
            @foreach($course->assignments as $assignment)
                <article class="task-card course-assignment-task-card">
                    <div class="task-card-main">
                        <div class="task-card-top"><span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span><span class="task-due">Due {{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</span></div>
                        <h2><a class="task-open-link" href="{{ route('student.assignments.show', $assignment) }}">{{ $assignment->title }} <span aria-hidden="true">↗</span></a></h2>
                        <p class="task-card-context"><a href="{{ route('student.courses.show', $course) }}">{{ $course->name }}</a><span>·</span>Lecturer: {{ $course->lecturer->name }}</p>
                        <p class="task-description">{{ $assignment->description ?: 'Open this assignment to see the details.' }}</p>
                    </div>
                    <div class="student-assignment-actions">
                        @if($assignment->attachment_path)<a class="attachment-link" href="{{ route('assignments.attachment', $assignment) }}">↓ {{ $assignment->attachment_name }}</a>@endif
                        @if($assignment->assignment_type === 'group')<span class="muted-count">{{ $assignment->groups_count }} {{ $assignment->groups_count === 1 ? 'group' : 'groups' }} · max {{ $assignment->max_group_size ?? '∞' }} each</span>@endif
                        <a class="button button-secondary" href="{{ route('student.assignments.show', $assignment) }}">Open assignment <span>→</span></a>
                    </div>
                </article>
            @endforeach
        @endif
    @empty
        <div class="empty-card task-empty"><span class="empty-icon">☷</span><h3>No courses joined yet</h3><p>Join a course with the code from your lecturer. Its assignments will appear here.</p><a class="text-link" href="{{ route('student.dashboard') }}">Go to my courses <span>→</span></a></div>
    @endforelse
</section>
@endsection
