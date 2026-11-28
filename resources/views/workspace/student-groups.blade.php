@extends('layouts.app')

@section('title', 'Group workspace')
@section('breadcrumb', 'Group workspace')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">COLLABORATION</p><h1>Group workspace</h1><p class="page-subtitle">A shared space for group members, assignment tasks, and progress.</p></div></div>
<div class="notice-card"><span class="notice-icon">✦</span><div><strong>Group tools are part of the next build stage</strong><p>Your joined courses are ready below. Group creation and membership controls will be connected next.</p></div></div>
<div class="section-heading"><div><p class="eyebrow">YOUR COURSES</p><h2>Course workspaces</h2></div></div>
<section class="course-grid">
    @forelse($courses as $course)
        <article class="course-card"><div class="course-card-top"><span class="course-symbol">{{ strtoupper(substr($course->name, 0, 1)) }}</span><span class="code-pill">{{ $course->course_code }}</span></div><h3>{{ $course->name }}</h3><p>Lecturer: {{ $course->lecturer->name }}</p><div class="course-meta"><span>▤ {{ $course->assignments->count() }} assignments</span></div></article>
    @empty
        <div class="empty-card"><span class="empty-icon">♧</span><h3>Join a course first</h3><p>Use a code from your lecturer to find your class workspace.</p><a class="text-link" href="{{ route('student.dashboard') }}">Go to dashboard <span>→</span></a></div>
    @endforelse
</section>
@endsection
