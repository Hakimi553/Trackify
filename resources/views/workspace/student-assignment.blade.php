@extends('layouts.app')

@section('title', $assignment->title)
@section('breadcrumb', 'Assignment details')

@section('content')
<div class="page-heading-row student-assignment-heading">
    <div><a class="back-link" href="{{ route('student.courses.show', $assignment->course) }}">← Back to {{ $assignment->course->name }}</a><p class="eyebrow">ASSIGNMENT DETAILS</p><h1>{{ $assignment->title }}</h1><p class="page-subtitle"><a class="text-link" href="{{ route('student.courses.show', $assignment->course) }}">{{ $assignment->course->name }}</a><span class="detail-separator">·</span> Lecturer: {{ $assignment->course->lecturer->name }}</p></div>
    <div class="assignment-summary-side"><span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span><div class="join-code-card assignment-due-card"><small>ASSIGNMENT DUE</small><strong>{{ $assignment->due_date->format('d M Y') }}</strong><span>Review the instructions below</span></div></div>
</div>

<section class="panel assignment-brief-panel">
    <div class="panel-heading"><div><p class="eyebrow">BRIEF</p><h2>Instructions</h2></div><span class="panel-icon">▤</span></div>
    <p class="assignment-full-description">{{ $assignment->description ?: 'Your lecturer has not added extra written instructions for this assignment.' }}</p>
    @if($assignment->attachment_path)
        <a class="assignment-file-card" href="{{ route('assignments.attachment', $assignment) }}"><span class="file-type-icon">{{ strtoupper(pathinfo($assignment->attachment_name, PATHINFO_EXTENSION)) }}</span><span><strong>{{ $assignment->attachment_name }}</strong><small>Download the instruction file</small></span><span class="file-download-icon">↓</span></a>
    @endif
</section>

@if($assignment->assignment_type === 'group')
    <section class="panel assignment-group-panel">
        <div class="panel-heading"><div><p class="eyebrow">GROUP WORK</p><h2>Groups for this assignment</h2></div><span class="panel-icon">♧</span></div>
        <p class="panel-intro">Each group allows up to {{ $assignment->max_group_size ?? 'unlimited' }} members. Join an available group, or create one for classmates to join.</p>

        @if($myGroup)
            <div class="student-current-group">
                <div class="student-current-group-heading"><strong>Your group: {{ $myGroup->name }}</strong><span class="assignment-type-badge type-group">{{ $myGroup->members->count() }}/{{ $assignment->max_group_size ?? '∞' }} members</span></div>
                <div class="group-member-list">
                    @foreach($myGroup->members as $member)
                        <div class="group-member"><span class="avatar">{{ strtoupper(substr($member->name, 0, 1)) }}</span><span><strong>{{ $member->name }}</strong><small>{{ (int) $member->id === (int) auth()->id() ? 'You' : 'Group member' }}</small></span></div>
                    @endforeach
                </div>
                <div class="group-owner-actions">
                    <form method="POST" action="{{ route('student.assignment-groups.leave', $myGroup) }}" onsubmit="return confirm('Leave this group?')">@csrf<button class="button button-secondary" type="submit">Leave group</button></form>
                    @if((int) $myGroup->created_by === (int) auth()->id())
                        <form method="POST" action="{{ route('student.assignment-groups.delete', $myGroup) }}" onsubmit="return confirm('Delete this group for all its members?')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete group</button></form>
                    @endif
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('student.assignments.groups.store', $assignment) }}" class="form-stack group-create-form">
                @csrf
                <label class="field-label" for="group-name">Create a group</label>
                <div class="group-create-row"><input class="text-input" id="group-name" name="name" value="{{ old('name') }}" maxlength="120" required placeholder="Choose a group name"><button class="button button-primary" type="submit">Create group <span>→</span></button></div>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </form>
        @endif

        <div class="assignment-groups-directory">
            <div class="task-list-heading"><strong>Available groups</strong><span>{{ $groups->count() }}</span></div>
            @forelse($groups as $group)
                @php($isMyGroup = $myGroup && $myGroup->id === $group->id)
                @php($isFull = $assignment->max_group_size && $group->members->count() >= $assignment->max_group_size)
                <article class="assignment-group-card">
                    <div class="assignment-group-card-head"><div><strong>{{ $group->name }}</strong><small>Created by {{ $group->creator->name ?? 'a student' }}</small></div><span class="assignment-type-badge {{ $isFull ? 'type-full' : 'type-group' }}">{{ $group->members->count() }}/{{ $assignment->max_group_size ?? '∞' }} members</span></div>
                    <div class="assignment-group-members">@foreach($group->members as $member)<span>{{ $member->name }}</span>@endforeach</div>
                    <div class="assignment-group-card-action">
                        @if($isMyGroup)
                            <span class="group-state-label">You are in this group</span>
                        @elseif($myGroup)
                            <span class="group-state-label">Leave your current group before joining another.</span>
                        @elseif($isFull)
                            <span class="group-state-label">This group is full.</span>
                        @else
                            <form method="POST" action="{{ route('student.assignment-groups.join', $group) }}">@csrf<button class="button button-primary" type="submit">Join group <span>→</span></button></form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="empty-task-note">No groups have been created yet. Create the first one and classmates can join it.</p>
            @endforelse
        </div>
    </section>
@else
    <section class="individual-assignment-note"><span class="note-spark">✦</span><span><strong>Individual assignment</strong><small>This assignment is completed individually. Group creation and group joining are not available.</small></span></section>
@endif
@endsection
