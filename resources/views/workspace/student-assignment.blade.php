@extends('layouts.app')

@section('title', $assignment->title)
@section('breadcrumb', 'Assignment details')

@section('content')
<div class="page-heading-row student-assignment-heading">
    <div><a class="back-link" href="{{ route('student.courses.show', $assignment->course) }}">← Back to {{ $assignment->course->name }}</a><p class="eyebrow">ASSIGNMENT DETAILS</p><h1>{{ $assignment->title }}</h1><p class="page-subtitle"><a class="text-link" href="{{ route('student.courses.show', $assignment->course) }}">{{ $assignment->course->name }}</a><span class="detail-separator">·</span> Lecturer: {{ $assignment->course->lecturer->name }}</p></div>
    <div class="assignment-summary-side"><span class="assignment-type-badge type-{{ $assignment->assignment_type }}">{{ ucfirst($assignment->assignment_type) }} assignment</span><div class="join-code-card assignment-due-card"><small>ASSIGNMENT DUE</small><strong>{{ $assignment->deadlineAt()->format('d M Y') }}</strong><span>{{ $assignment->deadlineAt()->format('g:i A') }} MYT · Review the instructions below</span></div></div>
</div>

<section class="panel assignment-brief-panel">
    <div class="panel-heading"><div><p class="eyebrow">BRIEF</p><h2>Instructions</h2></div><span class="panel-icon">▤</span></div>
    <p class="assignment-full-description">{{ $assignment->description ?: 'Your lecturer has not added extra written instructions for this assignment.' }}</p>
    @if($assignment->attachment_path)
        <a class="assignment-file-card" href="{{ route('assignments.attachment', $assignment) }}"><span class="file-type-icon">{{ strtoupper(pathinfo($assignment->attachment_name, PATHINFO_EXTENSION)) }}</span><span><strong>{{ $assignment->attachment_name }}</strong><small>Download the instruction file</small></span><span class="file-download-icon">↓</span></a>
    @endif
</section>

<section class="panel submission-panel">
    <div class="panel-heading"><div><p class="eyebrow">YOUR WORK</p><h2>Assignment submission</h2></div><span class="panel-icon">↑</span></div>
    <p class="panel-intro">{{ $assignment->assignment_type === 'group' ? 'One file is shared by everyone in your group. Any member can submit or replace it.' : 'Upload your work for this individual assignment.' }} Accepted files: PDF, Office files, ZIP, text, and common images · max 10 MB.</p>

    @if($assignment->assignment_type === 'group' && ! $myGroup)
        <div class="submission-state-note"><strong>Join or create a group first</strong><span>You can submit once you are a member of a group. <a class="text-link" href="#assignment-groups">Go to the group list ↓</a></span></div>
    @elseif($submission)
        <div class="submission-current-card">
            <div class="submission-current-heading"><div><strong>{{ $submission->file_name }}</strong><small>Submitted {{ $submission->submitted_at->format('d M Y, H:i') }}{{ $assignment->assignment_type === 'group' && $submission->submitter ? ' by '.$submission->submitter->name : '' }}</small></div><a class="button button-secondary" href="{{ route('submissions.download', $submission) }}">Download submission ↓</a></div>
            @if($submission->comment)<p class="submission-comment">{{ $submission->comment }}</p>@endif
        </div>
        @if($submission->review_feedback)
            <div class="submission-feedback"><strong>Lecturer feedback</strong><small>Reviewed {{ $submission->reviewed_at?->format('d M Y, H:i') }}</small><p>{{ $submission->review_feedback }}</p></div>
        @else
            <p class="submission-review-pending">Your lecturer has not added feedback yet.</p>
        @endif
    @else
        <div class="submission-state-note"><strong>No file submitted yet</strong><span>Your submitted file will be visible to your lecturer{{ $assignment->assignment_type === 'group' ? ' and group members' : '' }}.</span></div>
    @endif

    @if($submissionOpen && ($assignment->assignment_type === 'individual' || $myGroup))
        <form method="POST" action="{{ route('student.assignments.submission.store', $assignment) }}" enctype="multipart/form-data" class="form-stack submission-form">
            @csrf
            <label class="field-label" for="submission-file">{{ $submission ? 'Replace submission file' : 'Choose your submission file' }}</label>
            <input class="text-input file-input" id="submission-file" name="submission_file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt,.jpg,.jpeg,.png" required>
            @error('submission_file')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="submission-comment">Note to lecturer <span class="optional">Optional</span></label>
            <textarea class="text-input text-area" id="submission-comment" name="comment" maxlength="1000" placeholder="Add a short note about this submission">{{ old('comment', $submission?->comment) }}</textarea>
            @error('comment')<span class="field-error">{{ $message }}</span>@enderror
            @if($submission)<small class="submission-replace-hint">Replacing the file clears the previous lecturer feedback.</small>@endif
            <button class="button button-primary" type="submit">{{ $submission ? 'Replace submission' : 'Submit assignment' }} <span>→</span></button>
        </form>
    @elseif(! $submissionOpen)
        <div class="submission-deadline-closed">The submission deadline has passed. You can still view and download your saved submission.</div>
    @endif
</section>

@if($assignment->assignment_type === 'group')
    <section class="panel assignment-group-panel" id="assignment-groups">
        <div class="panel-heading"><div><p class="eyebrow">GROUP WORK</p><h2>Groups for this assignment</h2></div><span class="panel-icon">♧</span></div>
        <p class="panel-intro">Each group allows up to {{ $assignment->max_group_size ?? 'unlimited' }} members. Join an available group, or create one for classmates to join.</p>

        @if($myGroup)
            <div class="student-current-group">
                <div class="student-current-group-heading"><strong>Your group: {{ $myGroup->name }}</strong><span class="assignment-type-badge type-group">{{ $myGroup->members->count() }}/{{ $assignment->max_group_size ?? '∞' }} members</span></div>
                <div class="group-member-task-table-wrap">
                    <table class="group-member-task-table">
                        <thead><tr><th scope="col">Student</th><th scope="col">Task</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach($myGroup->members as $member)
                                @php($memberTask = $myGroup->tasks->firstWhere('user_id', $member->id))
                                <tr>
                                    <td>{{ $member->name }}{{ (int) $member->id === (int) auth()->id() ? ' (You)' : '' }}</td>
                                    <td>{{ $memberTask?->task_description ?: 'No task added yet' }}</td>
                                    <td><span class="submission-status-pill {{ $memberTask ? 'submission-status-done' : 'submission-status-missing' }}">{{ $memberTask ? 'Completed' : 'Not completed' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <form method="POST" action="{{ route('student.assignment-groups.task.update', $myGroup) }}" class="form-stack group-task-form">
                    @csrf
                    @method('PUT')
                    <label class="field-label" for="my-group-task">Your task for this project</label>
                    <textarea class="text-input text-area" id="my-group-task" name="task_description" maxlength="500" required placeholder="Write what you will work on in the group project">{{ old('task_description', $myGroupTask?->task_description) }}</textarea>
                    @error('task_description')<span class="field-error">{{ $message }}</span>@enderror
                    <button class="button button-primary" type="submit">Save task as completed <span>→</span></button>
                    <small class="submission-replace-hint">Your task is marked completed after you save it. You can edit it later.</small>
                </form>
                @if($myGroupTask)
                    <form method="POST" action="{{ route('student.assignment-groups.task.destroy', $myGroup) }}" class="group-task-remove-form" onsubmit="return confirm('Remove your saved task? Its status will return to Not completed.')">
                        @csrf
                        @method('DELETE')
                        <button class="button button-danger" type="submit">Remove my task</button>
                    </form>
                @endif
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
