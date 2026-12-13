@extends('layouts.app')

@section('title', 'Assignment monitor')
@section('breadcrumb', 'Assignment monitor')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">COURSE WORK</p><h1>Assignment monitor</h1><p class="page-subtitle">Review assignment types, due dates, attached files, and student groups across your courses.</p></div></div>

<section class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue">▤</span><span class="stat-trend">ALL COURSES</span></div><strong>{{ $assignments->count() }}</strong><span>Assignments</span></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue-soft">♙</span><span class="stat-trend">SOLO WORK</span></div><strong>{{ $individualCount }}</strong><span>Individual assignments</span></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-amber">♧</span><span class="stat-trend">TEAM WORK</span></div><strong>{{ $groupCount }}</strong><span>Group assignments</span></article>
</section>

<div class="section-heading"><div><p class="eyebrow">YOUR COURSES</p><h2>Assignments</h2></div></div>
<section class="task-card-list">
    @forelse($assignments as $assignment)
        <article class="lecturer-monitor-assignment">
            <div class="lecturer-monitor-copy"><div class="task-card-top"><span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span><span class="task-due">Due {{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</span></div><h2><a class="lecturer-assignment-title-link" href="{{ route('lecturer.assignments.show', $assignment) }}">{{ $assignment->title }}</a></h2><p>{{ $assignment->course->name }}</p>
                <div class="assignment-completion">
                    <div class="assignment-completion-label"><strong>Completion</strong><span>@if($assignment->enrolled_students_count > 0){{ $assignment->completed_students_count }} of {{ $assignment->enrolled_students_count }} students · {{ $assignment->completion_percentage }}%@else No students enrolled · 0%@endif</span></div>
                    <div class="assignment-progress-track" role="progressbar" aria-label="{{ $assignment->title }} completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $assignment->completion_percentage }}"><span style="width: {{ $assignment->completion_percentage }}%"></span></div>
                </div>
            </div>
            <div class="lecturer-monitor-actions">
                @if($assignment->attachment_path)
                    <a class="attachment-link" href="{{ route('assignments.attachment', $assignment) }}">↓ {{ $assignment->attachment_name }}</a>
                @endif
                @if($assignment->assignment_type === 'group')
                    <span class="muted-count">{{ $assignment->groups_count }} {{ $assignment->groups_count === 1 ? 'group' : 'groups' }} · max {{ $assignment->max_group_size ?? '∞' }} each</span>
                @endif
                <a class="button button-secondary" href="{{ route('lecturer.assignments.show', $assignment) }}">View details <span>→</span></a>
                <a class="button button-secondary" href="{{ route('lecturer.assignments.edit', $assignment) }}">Edit</a>
                <form method="POST" action="{{ route('lecturer.assignments.destroy', $assignment) }}" class="inline-delete-form" onsubmit="return confirm('Delete this assignment and all its student groups?')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete</button></form>
            </div>
        </article>
    @empty
        <div class="empty-card task-empty"><span class="empty-icon">▤</span><h3>No assignments yet</h3><p>Create an assignment in one of your course workspaces to see it here.</p><a class="text-link" href="{{ route('lecturer.courses.index') }}">Open courses <span>→</span></a></div>
    @endforelse
</section>
@endsection
