@extends('layouts.app')

@section('title', 'Student dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">STUDENT WORKSPACE</p><h1>Welcome, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h1><p class="page-subtitle">Your courses and group assignment work, all in one place.</p></div><div class="student-summary"><strong>{{ $assignmentCount }}</strong><span>assignments<br>across your courses</span></div></div>
<section class="join-banner"><div class="join-banner-copy"><span class="join-banner-icon">＋</span><div><p class="eyebrow eyebrow-light">JOIN YOUR CLASS</p><h2>Have a course code?</h2><p>Enter the six-character code shared by your lecturer.</p></div></div><form method="POST" action="{{ route('student.courses.join') }}" class="join-form">@csrf<input class="text-input join-input" name="course_code" value="{{ old('course_code') }}" placeholder="ABC123" maxlength="6" minlength="6" required aria-label="Course join code"><button class="button button-light" type="submit">Join course <span>→</span></button></form>@error('course_code')<p class="join-error">{{ $message }}</p>@enderror</section>
<div class="section-heading"><div><p class="eyebrow">YOUR LEARNING</p><h2>My courses</h2></div><span class="muted-count">{{ $courses->count() }} {{ $courses->count() === 1 ? 'course' : 'courses' }}</span></div>
<section class="student-course-grid">
    @forelse($courses as $course)
        <a class="student-course-card" href="{{ route('student.courses.show', $course) }}" aria-label="Open {{ $course->name }} course workspace"><div class="student-course-top"><span class="course-symbol">{{ strtoupper(substr($course->name, 0, 1)) }}</span><span class="code-pill">{{ $course->course_code }}</span></div><h3>{{ $course->name }}</h3><p class="lecturer-line">Led by {{ $course->lecturer->name }}</p><div class="student-course-divider"></div><div class="mini-label">ASSIGNMENTS</div>
            @forelse($course->assignments as $assignment)
                <div class="mini-assignment"><span class="mini-dot"></span><span>{{ $assignment->title }}</span><small>{{ $assignment->deadlineAt()->format('d M, g:i A') }} MYT · {{ ucfirst($assignment->assignment_type) }}</small></div>
            @empty
                <div class="empty-mini">Your lecturer hasn’t added assignments yet.</div>
            @endforelse
            <span class="course-open-link">Open course workspace <span aria-hidden="true">→</span></span>
        </a>
    @empty
        <div class="empty-card student-empty"><span class="empty-icon">♧</span><h3>Your course list is empty</h3><p>Ask your lecturer for a join code, then enter it above.</p></div>
    @endforelse
</section>
<div class="student-next-note"><span class="note-spark">✦</span><span><strong>Open your course assignments</strong><small>Read the instructions, download attached files, and create a group for group assignments.</small></span><a class="text-link" href="{{ route('student.tasks') }}">View my tasks →</a></div>
@endsection
