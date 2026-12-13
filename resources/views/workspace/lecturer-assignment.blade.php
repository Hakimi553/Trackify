@extends('layouts.app')

@section('title', $assignment->title)
@section('breadcrumb', 'Assignment details')

@section('content')
<div class="page-heading-row lecturer-assignment-heading">
    <div>
        <a class="back-link" href="{{ route('lecturer.courses.show', $assignment->course) }}">← Back to {{ $assignment->course->name }}</a>
        <p class="eyebrow">ASSIGNMENT DETAILS</p>
        <h1>{{ $assignment->title }}</h1>
        <p class="page-subtitle">{{ $assignment->course->name }} · Due {{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</p>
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
                        <div class="group-member-task-table-wrap">
                            <table class="group-member-task-table">
                                <thead><tr><th scope="col">Student</th><th scope="col">Task</th><th scope="col">Status</th></tr></thead>
                                <tbody>
                                    @foreach($group->members as $member)
                                        @php($memberTask = $group->tasks->firstWhere('user_id', $member->id))
                                        <tr>
                                            <td>{{ $member->name }}</td>
                                            <td>{{ $memberTask?->task_description ?: 'No task added yet' }}</td>
                                            <td><span class="submission-status-pill {{ $memberTask ? 'submission-status-done' : 'submission-status-missing' }}">{{ $memberTask ? 'Completed' : 'Not completed' }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="empty-task-note">This group has no members yet.</p>
                    @endif
                    @if($group->submission)
                        <div class="lecturer-submission-review">
                            <div class="submission-current-heading"><div><strong>Submitted {{ $group->submission->submitted_at->format('d M Y, H:i') }}</strong><small>By {{ $group->submission->submitter->name ?? 'a group member' }}</small></div><a class="button button-secondary" href="{{ route('submissions.download', $group->submission) }}">Download file ↓</a></div>
                            @if($group->submission->comment)<p class="submission-comment">{{ $group->submission->comment }}</p>@endif
                            @if($group->submission->review_feedback)<div class="submission-feedback"><strong>Saved feedback</strong><small>Reviewed {{ $group->submission->reviewed_at?->format('d M Y, H:i') }}</small><p>{{ $group->submission->review_feedback }}</p></div>@endif
                            <form method="POST" action="{{ route('lecturer.submissions.review', $group->submission) }}" class="form-stack submission-review-form">@csrf @method('PUT')
                                <label class="field-label" for="feedback-group-{{ $group->id }}">Feedback for this group</label>
                                <textarea class="text-input text-area" id="feedback-group-{{ $group->id }}" name="review_feedback" maxlength="3000" required placeholder="Write feedback for the students">{{ old('review_feedback', $group->submission->review_feedback) }}</textarea>
                                @error('review_feedback')<span class="field-error">{{ $message }}</span>@enderror
                                <button class="button button-primary" type="submit">Save feedback</button>
                            </form>
                        </div>
                    @else
                        <p class="submission-review-pending">No submission received for this group yet.</p>
                    @endif
                </article>
            @empty
                <div class="empty-inline">No student groups have been created for this assignment yet.</div>
            @endforelse
        </div>
    </section>
@else
    <section class="individual-assignment-note"><span class="note-spark">✦</span><span><strong>Individual assignment</strong><small>Students complete this assignment individually.</small></span></section>
    <section class="panel lecturer-submission-panel">
        <div class="panel-heading"><div><p class="eyebrow">STUDENT WORK</p><h2>Individual submissions</h2></div><span class="panel-icon">↑</span></div>
        <p class="panel-intro">{{ $assignment->submissions->count() }} of {{ $assignment->course->students->count() }} enrolled {{ $assignment->course->students->count() === 1 ? 'student has' : 'students have' }} submitted.</p>
        <div class="lecturer-submission-list">
            @forelse($assignment->course->students as $student)
                @php($submission = $assignment->submissions->firstWhere('student_id', $student->id))
                <article class="lecturer-submission-card">
                    <div class="lecturer-submission-student"><div><strong>{{ $student->name }}</strong><small>{{ $student->email }}</small></div><span class="submission-status-pill {{ $submission ? 'submission-status-done' : 'submission-status-missing' }}">{{ $submission ? 'Submitted' : 'Not submitted' }}</span></div>
                    @if($submission)
                        <div class="submission-current-heading"><div><strong>{{ $submission->file_name }}</strong><small>Submitted {{ $submission->submitted_at->format('d M Y, H:i') }}</small></div><a class="button button-secondary" href="{{ route('submissions.download', $submission) }}">Download file ↓</a></div>
                        @if($submission->comment)<p class="submission-comment">{{ $submission->comment }}</p>@endif
                        @if($submission->review_feedback)<div class="submission-feedback"><strong>Saved feedback</strong><small>Reviewed {{ $submission->reviewed_at?->format('d M Y, H:i') }}</small><p>{{ $submission->review_feedback }}</p></div>@endif
                        <form method="POST" action="{{ route('lecturer.submissions.review', $submission) }}" class="form-stack submission-review-form">@csrf @method('PUT')
                            <label class="field-label" for="feedback-student-{{ $student->id }}">Feedback</label>
                            <textarea class="text-input text-area" id="feedback-student-{{ $student->id }}" name="review_feedback" maxlength="3000" required placeholder="Write feedback for {{ $student->name }}">{{ old('review_feedback', $submission->review_feedback) }}</textarea>
                            @error('review_feedback')<span class="field-error">{{ $message }}</span>@enderror
                            <button class="button button-primary" type="submit">Save feedback</button>
                        </form>
                    @else
                        <p class="submission-review-pending">No submission received yet.</p>
                    @endif
                </article>
            @empty
                <div class="empty-inline">No students are enrolled in this course yet.</div>
            @endforelse
        </div>
    </section>
@endif
@endsection
