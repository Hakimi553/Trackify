@extends('layouts.app')

@section('title', 'Courses')
@section('breadcrumb', 'Courses')

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">COURSE MANAGEMENT</p><h1>Courses & assignments</h1><p class="page-subtitle">Organize your classes and give students a place to start.</p></div></div>
<div class="content-columns">
    <section class="panel form-panel"><div class="panel-heading"><div><p class="eyebrow">NEW COURSE</p><h2>Create a course</h2></div><span class="panel-icon">＋</span></div><p class="panel-intro">Trackify will create a six-character join code to share with your class.</p>
        <form method="POST" action="{{ route('lecturer.courses.store') }}" class="form-stack">@csrf
            <label class="field-label" for="name">Course name</label><input class="text-input" id="name" name="name" value="{{ old('name') }}" placeholder="e.g. Information Systems Project" required maxlength="140">
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
            <label class="field-label" for="description">Short description <span class="optional">Optional</span></label><textarea class="text-input text-area" id="description" name="description" placeholder="What will students work on?" maxlength="1000">{{ old('description') }}</textarea>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
            <button class="button button-primary" type="submit">Create course <span>→</span></button>
        </form>
    </section>
    <section class="course-list-section"><div class="section-heading section-heading-tight"><div><p class="eyebrow">YOUR CLASSES</p><h2>{{ $courses->count() }} {{ $courses->count() === 1 ? 'course' : 'courses' }}</h2></div></div>
        @forelse($courses as $course)
            <div class="lecturer-course-list-item">
                <a class="list-course-card" href="{{ route('lecturer.courses.show', $course) }}"><span class="course-symbol">{{ strtoupper(substr($course->name, 0, 1)) }}</span><span class="list-course-copy"><strong>{{ $course->name }}</strong><small>{{ $course->students_count }} students · {{ $course->assignments_count }} assignments</small></span><span class="code-pill">{{ $course->course_code }}</span><span class="row-arrow">→</span></a>
                <form method="POST" action="{{ route('lecturer.courses.destroy', $course) }}" class="inline-delete-form" onsubmit="return confirm('Delete this course? Its assignments, groups, and student enrollments will also be removed.')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete course</button></form>
            </div>
        @empty
            <div class="empty-card empty-card-small"><span class="empty-icon">▤</span><h3>No courses yet</h3><p>Use the form to create your first class.</p></div>
        @endforelse
    </section>
</div>
@endsection
