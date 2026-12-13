@extends('layouts.app')

@section('title', 'Lecturer dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">LECTURER WORKSPACE</p><h1>Good day, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h1><p class="page-subtitle">Here’s what’s happening across your courses.</p></div><a class="button button-primary" href="{{ route('lecturer.courses.index') }}"><span>＋</span> Create course</a></div>

<section class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue">▤</span><span class="stat-trend">THIS TERM</span></div><strong>{{ $courseCount }}</strong><span>Active courses</span></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-blue-soft">♧</span><span class="stat-trend">ENROLLED</span></div><strong>{{ $studentCount }}</strong><span>Students</span></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-icon stat-amber">☷</span><span class="stat-trend">ACROSS COURSES</span></div><strong>{{ $assignmentCount }}</strong><span>Assignments</span></article>
</section>

<div class="section-heading"><div><p class="eyebrow">YOUR TEACHING</p><h2>Courses</h2></div><a class="text-link" href="{{ route('lecturer.courses.index') }}">View all <span>→</span></a></div>
<section class="course-grid">
    @forelse($courses->take(3) as $course)
        <a class="course-card" href="{{ route('lecturer.courses.show', $course) }}"><div class="course-card-top"><span class="course-symbol">{{ strtoupper(substr($course->name, 0, 1)) }}</span><span class="code-pill">{{ $course->course_code }}</span></div><h3>{{ $course->name }}</h3><p>{{ $course->description ?: 'Course workspace and assignment tracking' }}</p><div class="course-meta"><span>♧ {{ $course->students_count }} students</span><span>▤ {{ $course->assignments_count }} assignments</span></div></a>
    @empty
        <div class="empty-card"><span class="empty-icon">▤</span><h3>Your courses start here</h3><p>Create a course, then share its join code with your students.</p><a class="text-link" href="{{ route('lecturer.courses.index') }}">Set up a course <span>→</span></a></div>
    @endforelse
</section>

<div class="section-heading section-heading-lower"><div><p class="eyebrow">UP NEXT</p><h2>Assignments</h2></div><a class="text-link" href="{{ route('lecturer.courses.index') }}">Manage assignments <span>→</span></a></div>
<section class="panel assignment-panel">
    @forelse($assignments as $assignment)
        <a class="assignment-row" href="{{ route('lecturer.assignments.show', $assignment) }}"><span class="assignment-mark">A</span><span class="assignment-copy"><strong>{{ $assignment->title }}</strong><small>{{ $assignment->course->name }}</small></span><span class="due-date"><small>DUE</small>{{ $assignment->deadlineAt()->format('d M Y, g:i A') }} MYT</span><span class="row-arrow">→</span></a>
    @empty
        <div class="empty-inline"><span>No assignments yet.</span> Create one from a course workspace to give students a clear target.</div>
    @endforelse
</section>
@endsection
