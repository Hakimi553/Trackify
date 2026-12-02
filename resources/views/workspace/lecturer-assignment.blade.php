@extends('layouts.app')

@section('title', $assignment->title)
@section('breadcrumb', 'Assignment details')

@section('content')
<div class="page-heading-row lecturer-assignment-heading">
    <div>
        <a class="back-link" href="{{ route('lecturer.courses.show', $assignment->course) }}">← Back to {{ $assignment->course->name }}</a>
        <p class="eyebrow">ASSIGNMENT DETAILS</p>
        <h1>{{ $assignment->title }}</h1>
        <p class="page-subtitle">{{ $assignment->course->name }} · Due {{ $assignment->due_date->format('d M Y') }}</p>
    </div>
    <div class="lecturer-assignment-heading-actions">
        <span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span>
        <a class="button button-secondary" href="{{ route('lecturer.assignments.edit', $assignment) }}">Edit assignment</a>
        <form method="POST" action="{{ route('lecturer.assignments.destroy', $assignment) }}" class="inline-delete-form" onsubmit="return confirm('Delete this assignment and all its student groups?')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete assignment</button></form>
    </div>
</div>

<section class="panel assignment-brief-panel">
    <div class="panel-heading"><div><p class="eyebrow">BRIEF</p><h2>Instructions</h2></div><span class="panel-icon">▤</span></div>
    <p class="assignment-full-description">{{ $assignment->description ?: 'No written instructions were added for this assignment.' }}</p>
    @if($assignment->attachment_path)
        <a class="assignment-file-card" href="{{ route('assignments.attachment', $assignment) }}"><span class="file-type-icon">{{ strtoupper(pathinfo($assignment->attachment_name, PATHINFO_EXTENSION)) }}</span><span><strong>{{ $assignment->attachment_name }}</strong><small>Download the instruction file</small></span><span class="file-download-icon">↓</span></a>
    @else
        <p class="attachment-missing">No instruction file attached.</p>
    @endif
</section>

@if($assignment->assignment_type === 'group')
    <section class="panel lecturer-assignment-groups">
        <div class="panel-heading"><div><p class="eyebrow">GROUP WORK</p><h2>Student groups</h2></div><span class="panel-icon">♧</span></div>
        <p class="panel-intro">{{ $assignment->groups->count() }} {{ $assignment->groups->count() === 1 ? 'group' : 'groups' }} · Maximum {{ $assignment->max_group_size ?? 'unlimited' }} students per group.</p>
        <div class="lecturer-group-detail-list">
            @forelse($assignment->groups as $group)
                <article class="lecturer-group-detail-card">
                    <div class="lecturer-group-detail-heading"><div><h3>{{ $group->name }}</h3><small>Created by {{ $group->creator->name ?? 'a student' }}</small></div><span class="assignment-type-badge type-group">{{ $group->members->count() }}/{{ $assignment->max_group_size ?? '∞' }} students</span></div>
                    @if($group->members->isNotEmpty())
                        <div class="assignment-group-members">@foreach($group->members as $member)<span>{{ $member->name }}</span>@endforeach</div>
                    @else
                        <p class="empty-task-note">This group has no members yet.</p>
                    @endif
                </article>
            @empty
                <div class="empty-inline">No student groups have been created for this assignment yet.</div>
            @endforelse
        </div>
    </section>
@else
    <section class="individual-assignment-note"><span class="note-spark">✦</span><span><strong>Individual assignment</strong><small>Students complete this assignment individually.</small></span></section>
@endif
@endsection
