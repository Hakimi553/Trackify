<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function lecturerDashboard(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $courses = $request->user()->coursesTaught()->withCount(['students', 'assignments'])->latest()->get();
        $assignments = Assignment::whereHas('course', fn ($query) => $query->where('lecturer_id', $request->user()->id))
            ->with('course')->orderBy('due_date')->take(5)->get();

        return view('workspace.lecturer-dashboard', [
            'courses' => $courses,
            'assignments' => $assignments,
            'courseCount' => $courses->count(),
            'studentCount' => $courses->sum('students_count'),
            'assignmentCount' => $courses->sum('assignments_count'),
        ]);
    }

    public function lecturerCourses(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        return view('workspace.lecturer-courses', [
            'courses' => $request->user()->coursesTaught()->withCount(['students', 'assignments'])->latest()->get(),
        ]);
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        do {
            $code = Str::upper(Str::random(6));
        } while (Course::where('course_code', $code)->exists());

        $request->user()->coursesTaught()->create([
            ...$validated,
            'course_code' => $code,
        ]);

        return redirect()->route('lecturer.courses.index')->with('success', 'Course created. Share its join code with your students.');
    }

    public function lecturerCourse(Request $request, Course $course): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        abort_unless($course->lecturer_id === $request->user()->id, 403);

        return view('workspace.lecturer-course', [
            'course' => $course->load(['assignments' => fn ($query) => $query->orderBy('due_date')])->loadCount(['students', 'assignments']),
        ]);
    }

    public function storeAssignment(Request $request, Course $course): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        abort_unless($course->lecturer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $course->assignments()->create($validated);

        return redirect()->route('lecturer.courses.show', $course)->with('success', 'Assignment added to the course.');
    }

    public function studentDashboard(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $courses = $request->user()->courses()->with(['lecturer', 'assignments' => fn ($query) => $query->orderBy('due_date')])->get();

        return view('workspace.student-dashboard', [
            'courses' => $courses,
            'assignmentCount' => $courses->sum(fn ($course) => $course->assignments->count()),
        ]);
    }

    public function joinCourse(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $validated = $request->validate([
            'course_code' => ['required', 'string', 'size:6'],
        ]);

        $course = Course::where('course_code', Str::upper($validated['course_code']))->first();

        if (! $course) {
            return back()->withErrors(['course_code' => 'No course was found for that join code.'])->withInput();
        }

        if ($course->lecturer_id === $request->user()->id) {
            return back()->withErrors(['course_code' => 'Lecturers cannot join their own course as a student.'])->withInput();
        }

        if (! $request->user()->courses()->whereKey($course->id)->exists()) {
            $request->user()->courses()->attach($course->id);
        }

        return redirect()->route('student.dashboard')->with('success', 'You joined '.$course->name.'.');
    }

    public function studentGroups(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        return view('workspace.student-groups', [
            'courses' => $request->user()->courses()->with(['lecturer', 'assignments'])->get(),
        ]);
    }

    public function studentTasks(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        return $this->stagePage('My tasks', 'Keep track of the work assigned to you and update its progress.', 'Task tracking is planned for the next build stage.');
    }

    public function lecturerTasks(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        return $this->stagePage('Task monitor', 'Follow task progress across courses and assignment groups.', 'Task tracking is planned for the next build stage.');
    }

    public function studentEvaluations(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        return $this->stagePage('Peer evaluation', 'Share structured feedback about each group member’s contribution.', 'Peer evaluation forms are planned for a later build stage.');
    }

    public function studentContributions(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        return $this->stagePage('My contributions', 'Review your recorded activity and contribution scores.', 'Contribution records and scoring are planned for a later build stage.');
    }

    public function lecturerReports(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        return $this->stagePage('Contribution reports', 'Review group activity and prepare fair assignment grades.', 'Contribution reporting and grading are planned for a later build stage.');
    }

    private function stagePage(string $title, string $description, string $status): View
    {
        return view('workspace.stage-page', compact('title', 'description', 'status'));
    }

    private function requireRole(Request $request, string $role): ?RedirectResponse
    {
        if ($request->user()->role !== $role) {
            return redirect()->route('dashboard')->with('error', 'That page is not available for your account role.');
        }

        return null;
    }
}
