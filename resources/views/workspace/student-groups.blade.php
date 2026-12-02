@extends('layouts.app')

@section('title', 'Group workspace')
@section('breadcrumb', 'Group workspace')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">COLLABORATION</p><h1>Group workspace</h1><p class="page-subtitle">A shared space for group members, assignment tasks, and progress.</p></div></div>
<div class="notice-card"><span class="notice-icon">✦</span><div><strong>Group work is available on group assignments</strong><p>Open a course, choose a group assignment, and create your group from its assignment page.</p></div></div>
<div class="section-heading"><div><p class="eyebrow">YOUR COURSES</p><h2>Course workspaces</h2></div></div>
<section class="course-grid">
    @forelse($courses as $course)
        <a class="course-card" href="{{ route('student.courses.show', $course) }}" aria-label="Open {{ $course->name }} course workspace"><div class="course-card-top"><span class="course-symbol">{{ strtoupper(substr($course->name, 0, 1)) }}</span><span class="code-pill">{{ $course->course_code }}</span></div><h3>{{ $course->name }}</h3><p>Lecturer: {{ $course->lecturer->name }}</p><div class="course-meta"><span>▤ {{ $course->assignments->count() }} assignments</span></div></a>
    @empty
        <div class="empty-card"><span class="empty-icon">♧</span><h3>Join a course first</h3><p>Use a code from your lecturer to find your class workspace.</p><a class="text-link" href="{{ route('student.dashboard') }}">Go to dashboard <span>→</span></a></div>
    @endforelse
</section>
@endsection
