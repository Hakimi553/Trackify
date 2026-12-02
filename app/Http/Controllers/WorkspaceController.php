<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentGroup;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'course' => $course->load([
                'students' => fn ($query) => $query->orderBy('name'),
                'assignments' => fn ($query) => $query->orderBy('due_date')->with('groups.members'),
            ])->loadCount(['students', 'assignments']),
        ]);
    }

    public function deleteCourse(Request $request, Course $course): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        abort_unless((int) $course->lecturer_id === (int) $request->user()->id, 403);

        $attachmentPaths = $course->assignments()
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path');

        DB::transaction(fn () => $course->delete());

        foreach ($attachmentPaths as $attachmentPath) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return redirect()->route('lecturer.courses.index')->with('success', 'Course deleted with its assignments, groups, and student enrollments.');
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
            'assignment_type' => ['required', Rule::in(Assignment::TYPES)],
            'max_group_size' => ['nullable', 'required_if:assignment_type,group', 'integer', 'min:1', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx', 'max:10240'],
        ]);

        $attachment = $validated['attachment'] ?? null;
        unset($validated['attachment']);

        if ($attachment) {
            $validated['attachment_path'] = $attachment->store('assignment-files', 'local');
            $validated['attachment_name'] = $attachment->getClientOriginalName();
        }

        if ($validated['assignment_type'] === 'individual') {
            $validated['max_group_size'] = null;
        }

        $course->assignments()->create($validated);

        return redirect()->route('lecturer.courses.show', $course)->with('success', 'Assignment added to the course.');
    }

    public function editAssignment(Request $request, Assignment $assignment): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignment->load('course');
        abort_unless($assignment->course->lecturer_id === $request->user()->id, 403);

        return view('workspace.lecturer-assignment-edit', [
            'assignment' => $assignment,
            'hasGroups' => $assignment->groups()->exists(),
        ]);
    }

    public function lecturerAssignment(Request $request, Assignment $assignment): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignment->load('course');
        abort_unless((int) $assignment->course->lecturer_id === (int) $request->user()->id, 403);

        if ($assignment->assignment_type === 'group') {
            $assignment->load(['groups' => fn ($query) => $query->orderBy('name')->with(['members', 'creator'])]);
        }

        return view('workspace.lecturer-assignment', compact('assignment'));
    }

    public function updateAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignment->load('course');
        abort_unless($assignment->course->lecturer_id === $request->user()->id, 403);

        $hasGroups = $assignment->groups()->exists();
        $allowedTypes = $hasGroups ? [$assignment->assignment_type] : Assignment::TYPES;
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['required', 'date'],
            'assignment_type' => ['required', Rule::in($allowedTypes)],
            'max_group_size' => ['nullable', 'required_if:assignment_type,group', 'integer', 'min:1', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx', 'max:10240'],
            'remove_attachment' => ['nullable', 'boolean'],
        ]);

        if ($validated['assignment_type'] === 'group' && $hasGroups) {
            $largestGroupSize = $assignment->groups()->withCount('members')->get()->max('members_count') ?? 0;

            if ((int) $validated['max_group_size'] < $largestGroupSize) {
                return back()->withErrors([
                    'max_group_size' => "At least one existing group has {$largestGroupSize} members. Set the maximum to at least that number.",
                ])->withInput();
            }
        }

        $updates = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'],
            'assignment_type' => $validated['assignment_type'],
            'max_group_size' => $validated['assignment_type'] === 'group' ? $validated['max_group_size'] : null,
        ];
        $oldAttachmentPath = $assignment->attachment_path;
        $newAttachmentPath = $oldAttachmentPath;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $newAttachmentPath = $file->store('assignment-files', 'local');
            $updates['attachment_path'] = $newAttachmentPath;
            $updates['attachment_name'] = $file->getClientOriginalName();
        } elseif ($request->boolean('remove_attachment')) {
            $newAttachmentPath = null;
            $updates['attachment_path'] = null;
            $updates['attachment_name'] = null;
        }

        $assignment->update($updates);

        if ($oldAttachmentPath && $oldAttachmentPath !== $newAttachmentPath) {
            Storage::disk('local')->delete($oldAttachmentPath);
        }

        return redirect()->route('lecturer.courses.show', $assignment->course)->with('success', 'Assignment updated.');
    }

    public function deleteAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignment->load('course');
        abort_unless((int) $assignment->course->lecturer_id === (int) $request->user()->id, 403);

        $course = $assignment->course;
        $attachmentPath = $assignment->attachment_path;

        DB::transaction(fn () => $assignment->delete());

        if ($attachmentPath) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return redirect()->route('lecturer.courses.show', $course)->with('success', 'Assignment deleted with its student groups.');
    }

    public function downloadAssignmentAttachment(Request $request, Assignment $assignment)
    {
        $assignment->load('course');
        $user = $request->user();

        if ($user->role === 'lecturer') {
            abort_unless($assignment->course->lecturer_id === $user->id, 403);
        } elseif ($user->role === 'student') {
            abort_unless($user->courses()->whereKey($assignment->course_id)->exists(), 403);
        } else {
            abort(403);
        }

        abort_unless($assignment->attachment_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($assignment->attachment_path), 404);

        return $disk->download(
            $assignment->attachment_path,
            $assignment->attachment_name ?: basename($assignment->attachment_path),
        );
    }

    public function createAssignmentGroup(Request $request, Assignment $assignment): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        $alreadyInGroup = $assignment->groups()
            ->whereHas('members', fn ($query) => $query->where('users.id', $request->user()->id))
            ->exists();

        if ($alreadyInGroup) {
            return back()->with('error', 'You are already in a group for this assignment.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assignment_groups', 'name')->where('assignment_id', $assignment->id),
            ],
        ]);

        $created = DB::transaction(function () use ($assignment, $request, $validated) {
            $lockedAssignment = Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $alreadyGrouped = DB::table('assignment_group_members')
                ->where('assignment_id', $lockedAssignment->id)
                ->where('user_id', $request->user()->id)
                ->exists();

            if ($alreadyGrouped) {
                return false;
            }

            $group = $lockedAssignment->groups()->create([
                'name' => $validated['name'],
                'created_by' => $request->user()->id,
            ]);

            $group->members()->attach($request->user()->id, ['assignment_id' => $lockedAssignment->id]);

            return true;
        });

        if (! $created) {
            return back()->with('error', 'You are already in a group for this assignment.');
        }

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'Your group was created.');
    }

    public function joinAssignmentGroup(Request $request, AssignmentGroup $assignmentGroup): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $assignmentGroup->load('assignment');
        $assignment = $assignmentGroup->assignment;
        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        $result = DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            $lockedAssignment = Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)->lockForUpdate()->firstOrFail();

            $alreadyGrouped = DB::table('assignment_group_members')
                ->where('assignment_id', $lockedAssignment->id)
                ->where('user_id', $request->user()->id)
                ->exists();

            if ($alreadyGrouped) {
                return 'already_grouped';
            }

            $memberCount = DB::table('assignment_group_members')
                ->where('assignment_group_id', $group->id)
                ->count();

            if ($lockedAssignment->max_group_size && $memberCount >= $lockedAssignment->max_group_size) {
                return 'full';
            }

            $group->members()->attach($request->user()->id, ['assignment_id' => $lockedAssignment->id]);

            return 'joined';
        });

        if ($result === 'already_grouped') {
            return back()->with('error', 'You are already in a group for this assignment. Leave your current group before joining another one.');
        }

        if ($result === 'full') {
            return back()->with('error', 'That group has reached its maximum size. Choose another group.');
        }

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'You joined '.$assignmentGroup->name.'.');
    }

    public function leaveAssignmentGroup(Request $request, AssignmentGroup $assignmentGroup): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $assignmentGroup->load('assignment');
        $assignment = $assignmentGroup->assignment;
        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);
        abort_unless($assignmentGroup->members()->whereKey($request->user()->id)->exists(), 403);

        DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)->lockForUpdate()->firstOrFail();
            $memberCount = $group->members()->count();

            if ($memberCount <= 1) {
                $group->delete();

                return;
            }

            if ((int) $group->created_by === (int) $request->user()->id) {
                $nextCreator = $group->members()
                    ->where('users.id', '!=', $request->user()->id)
                    ->orderBy('assignment_group_members.created_at')
                    ->firstOrFail();
                $group->update(['created_by' => $nextCreator->id]);
            }

            $group->members()->detach($request->user()->id);
        });

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'You left the group.');
    }

    public function deleteAssignmentGroup(Request $request, AssignmentGroup $assignmentGroup): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $assignmentGroup->load('assignment');
        $assignment = $assignmentGroup->assignment;
        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);
        abort_unless((int) $assignmentGroup->created_by === (int) $request->user()->id, 403);

        DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $group->created_by === (int) $request->user()->id, 403);
            $group->delete();
        });

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'The group was deleted. Its members can now join or create another group.');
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

    public function studentCourse(Request $request, Course $course): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        abort_unless($request->user()->courses()->whereKey($course->id)->exists(), 403);

        $course->load([
            'lecturer',
            'assignments' => fn ($query) => $query->orderBy('due_date')->withCount('groups'),
        ]);

        return view('workspace.student-course', [
            'course' => $course,
            'groupAssignmentCount' => $course->assignments->where('assignment_type', 'group')->count(),
        ]);
    }

    public function studentAssignment(Request $request, Assignment $assignment): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        $assignment->load('course.lecturer');
        $groups = collect();
        $myGroup = null;

        if ($assignment->assignment_type === 'group') {
            $assignment->load(['groups' => fn ($query) => $query->orderBy('name')->with(['members', 'creator'])]);
            $groups = $assignment->groups;
            $myGroup = $groups->first(
                fn ($group) => $group->members->contains(fn ($member) => (int) $member->id === (int) $request->user()->id),
            );
        }

        return view('workspace.student-assignment', compact('assignment', 'groups', 'myGroup'));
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

        $courses = $request->user()->courses()->with([
            'lecturer',
            'assignments' => fn ($query) => $query->orderBy('due_date')->withCount('groups'),
        ])->get();

        return view('workspace.student-tasks', [
            'courses' => $courses,
            'assignmentCount' => $courses->sum(fn ($course) => $course->assignments->count()),
        ]);
    }

    public function lecturerTasks(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignments = Assignment::whereHas('course', fn ($query) => $query->where('lecturer_id', $request->user()->id))
            ->with('course')
            ->withCount('groups')
            ->orderBy('due_date')
            ->get();

        return view('workspace.lecturer-tasks', [
            'assignments' => $assignments,
            'individualCount' => $assignments->where('assignment_type', 'individual')->count(),
            'groupCount' => $assignments->where('assignment_type', 'group')->count(),
        ]);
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
