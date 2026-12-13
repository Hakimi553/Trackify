<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentGroup;
use App\Models\AssignmentGroupTask;
use App\Models\Course;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
            ->with('course')->orderBy('due_date')->orderBy('due_time')->take(5)->get();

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
                'assignments' => fn ($query) => $query->orderBy('due_date')->orderBy('due_time')->with('groups.members'),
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
        $submissionPaths = Submission::whereHas('assignment', fn ($query) => $query->where('course_id', $course->id))
            ->pluck('file_path');

        DB::transaction(fn () => $course->delete());

        foreach ($attachmentPaths as $attachmentPath) {
            Storage::disk('local')->delete($attachmentPath);
        }
        foreach ($submissionPaths as $submissionPath) {
            Storage::disk('local')->delete($submissionPath);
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
            'due_date' => ['required', 'date'],
            'due_time' => ['required', 'date_format:H:i'],
            'assignment_type' => ['required', Rule::in(Assignment::TYPES)],
            'max_group_size' => ['nullable', 'required_if:assignment_type,group', 'integer', 'min:1', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx', 'max:10240'],
        ]);

        if (Carbon::parse($validated['due_date'].' '.$validated['due_time'], Assignment::DEADLINE_TIMEZONE)->isPast()) {
            return back()->withErrors(['due_time' => 'The submission deadline must be in the future.'])->withInput();
        }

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
            'hasStudentWork' => $assignment->groups()->exists() || $assignment->submissions()->exists(),
        ]);
    }

    public function lecturerAssignment(Request $request, Assignment $assignment): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $assignment->load(['course.students' => fn ($query) => $query->orderBy('name')]);
        abort_unless((int) $assignment->course->lecturer_id === (int) $request->user()->id, 403);

        $assignment->load(['submissions.student', 'submissions.submitter']);

        if ($assignment->assignment_type === 'group') {
            $assignment->load(['groups' => fn ($query) => $query->orderBy('name')->with(['members', 'creator', 'submission.submitter', 'tasks.user'])]);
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
        $hasStudentWork = $hasGroups || $assignment->submissions()->exists();
        $allowedTypes = $hasStudentWork ? [$assignment->assignment_type] : Assignment::TYPES;
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['required', 'date'],
            'due_time' => ['required', 'date_format:H:i'],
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
            'due_time' => $validated['due_time'],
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
        $submissionPaths = $assignment->submissions()->pluck('file_path');

        DB::transaction(fn () => $assignment->delete());

        if ($attachmentPath) {
            Storage::disk('local')->delete($attachmentPath);
        }
        foreach ($submissionPaths as $submissionPath) {
            Storage::disk('local')->delete($submissionPath);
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

    public function downloadSubmission(Request $request, Submission $submission)
    {
        $submission->load(['assignment.course', 'group']);
        $user = $request->user();

        if ($user->role === 'lecturer') {
            abort_unless((int) $submission->assignment->course->lecturer_id === (int) $user->id, 403);
        } elseif ($user->role === 'student') {
            abort_unless($user->courses()->whereKey($submission->assignment->course_id)->exists(), 403);

            if ($submission->assignment_group_id) {
                abort_unless($submission->group->members()->whereKey($user->id)->exists(), 403);
            } else {
                abort_unless((int) $submission->student_id === (int) $user->id, 403);
            }
        } else {
            abort(403);
        }

        $disk = Storage::disk('local');
        abort_unless($disk->exists($submission->file_path), 404);

        return $disk->download($submission->file_path, $submission->file_name);
    }

    public function reviewSubmission(Request $request, Submission $submission): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'lecturer')) {
            return $redirect;
        }

        $submission->load('assignment.course');
        abort_unless((int) $submission->assignment->course->lecturer_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'review_feedback' => ['required', 'string', 'max:3000'],
        ]);

        $submission->update([
            'review_feedback' => $validated['review_feedback'],
            'reviewed_at' => now(),
        ]);

        return redirect()->route('lecturer.assignments.show', $submission->assignment)->with('success', 'Feedback saved.');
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

    public function updateAssignmentGroupTask(Request $request, AssignmentGroup $assignmentGroup): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $assignmentGroup->load('assignment');
        $assignment = $assignmentGroup->assignment;
        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        $validated = $request->validate([
            'task_description' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($assignment, $assignmentGroup, $request, $validated) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)
                ->where('assignment_id', $assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($group->members()->whereKey($request->user()->id)->exists(), 403);

            $group->tasks()->updateOrCreate(
                ['user_id' => $request->user()->id],
                [
                    'task_description' => $validated['task_description'],
                    'completed' => true,
                ],
            );
        });

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'Your group task was updated.');
    }

    public function deleteAssignmentGroupTask(Request $request, AssignmentGroup $assignmentGroup): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $assignmentGroup->load('assignment');
        $assignment = $assignmentGroup->assignment;
        abort_unless($assignment->assignment_type === 'group', 404);
        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)
                ->where('assignment_id', $assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($group->members()->whereKey($request->user()->id)->exists(), 403);

            $group->tasks()->where('user_id', $request->user()->id)->delete();
        });

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'Your group task was removed.');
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

        $submissionPath = DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)->lockForUpdate()->firstOrFail();
            AssignmentGroupTask::where('assignment_group_id', $group->id)
                ->where('user_id', $request->user()->id)
                ->delete();
            $memberCount = $group->members()->count();

            if ($memberCount <= 1) {
                $submissionPath = $group->submission()->value('file_path');
                $group->delete();

                return $submissionPath;
            }

            if ((int) $group->created_by === (int) $request->user()->id) {
                $nextCreator = $group->members()
                    ->where('users.id', '!=', $request->user()->id)
                    ->orderBy('assignment_group_members.created_at')
                    ->firstOrFail();
                $group->update(['created_by' => $nextCreator->id]);
            }

            $group->members()->detach($request->user()->id);

            return null;
        });

        if ($submissionPath) {
            Storage::disk('local')->delete($submissionPath);
        }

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

        $submissionPath = DB::transaction(function () use ($assignment, $assignmentGroup, $request) {
            Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $group = AssignmentGroup::whereKey($assignmentGroup->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $group->created_by === (int) $request->user()->id, 403);
            $submissionPath = $group->submission()->value('file_path');
            $group->delete();

            return $submissionPath;
        });

        if ($submissionPath) {
            Storage::disk('local')->delete($submissionPath);
        }

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'The group was deleted. Its members can now join or create another group.');
    }

    public function studentDashboard(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        $courses = $request->user()->courses()->with(['lecturer', 'assignments' => fn ($query) => $query->orderBy('due_date')->orderBy('due_time')])->get();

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
            'assignments' => fn ($query) => $query->orderBy('due_date')->orderBy('due_time')->withCount('groups'),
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
        $myGroupTask = null;
        $submission = null;

        if ($assignment->assignment_type === 'group') {
            $assignment->load(['groups' => fn ($query) => $query->orderBy('name')->with(['members', 'creator', 'tasks.user'])]);
            $groups = $assignment->groups;
            $myGroup = $groups->first(
                fn ($group) => $group->members->contains(fn ($member) => (int) $member->id === (int) $request->user()->id),
            );

            if ($myGroup) {
                $myGroupTask = $myGroup->tasks->firstWhere('user_id', $request->user()->id);
                $submission = $assignment->submissions()
                    ->where('assignment_group_id', $myGroup->id)
                    ->with('submitter')
                    ->first();
            }
        } else {
            $submission = $assignment->submissions()
                ->where('student_id', $request->user()->id)
                ->with('submitter')
                ->first();
        }

        $submissionOpen = ! $assignment->deadlineAt()->isPast();

        return view('workspace.student-assignment', compact('assignment', 'groups', 'myGroup', 'myGroupTask', 'submission', 'submissionOpen'));
    }

    public function storeSubmission(Request $request, Assignment $assignment): RedirectResponse
    {
        if ($redirect = $this->requireRole($request, 'student')) {
            return $redirect;
        }

        abort_unless($request->user()->courses()->whereKey($assignment->course_id)->exists(), 403);

        $validated = $request->validate([
            'submission_file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,jpg,jpeg,png', 'max:10240'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $validated['submission_file'];
        $newPath = $file->store('submission-files', 'local');

        try {
            $result = DB::transaction(function () use ($assignment, $request, $validated, $file, $newPath) {
                $lockedAssignment = Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();

                if ($lockedAssignment->deadlineAt()->isPast()) {
                    return ['error' => 'closed'];
                }

                $identity = ['assignment_id' => $lockedAssignment->id];
                $ownership = [
                    'student_id' => $request->user()->id,
                    'assignment_group_id' => null,
                ];

                if ($lockedAssignment->assignment_type === 'group') {
                    $group = AssignmentGroup::where('assignment_id', $lockedAssignment->id)
                        ->whereHas('members', fn ($query) => $query->whereKey($request->user()->id))
                        ->lockForUpdate()
                        ->first();

                    if (! $group) {
                        return ['error' => 'group'];
                    }

                    $identity['assignment_group_id'] = $group->id;
                    $ownership = ['student_id' => null, 'assignment_group_id' => $group->id];
                } else {
                    $identity['student_id'] = $request->user()->id;
                }

                $submission = Submission::where($identity)->lockForUpdate()->first();
                $oldPath = $submission?->file_path;
                $values = [
                    ...$ownership,
                    'submitted_by' => $request->user()->id,
                    'file_path' => $newPath,
                    'file_name' => $file->getClientOriginalName(),
                    'comment' => $validated['comment'] ?? null,
                    'submitted_at' => now(),
                    'review_feedback' => null,
                    'reviewed_at' => null,
                ];

                if ($submission) {
                    $submission->update($values);
                } else {
                    $submission = Submission::create([...$identity, ...$values]);
                }

                return ['submission' => $submission, 'old_path' => $oldPath];
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        if (isset($result['error'])) {
            Storage::disk('local')->delete($newPath);

            return back()->with('error', $result['error'] === 'closed'
                ? 'The submission deadline has passed.'
                : 'Join or create a group before submitting this assignment.');
        }

        if ($result['old_path']) {
            Storage::disk('local')->delete($result['old_path']);
        }

        return redirect()->route('student.assignments.show', $assignment)->with('success', 'Your submission was saved.');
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
            'assignments' => fn ($query) => $query->orderBy('due_date')->orderBy('due_time')->withCount('groups'),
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
            ->with([
                'course' => fn ($query) => $query->withCount('students'),
                'submissions',
                'groups.members',
                'groups.submission',
            ])
            ->withCount('groups')
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->get();

        $assignments->each(function (Assignment $assignment) {
            $enrolledStudents = (int) $assignment->course->students_count;

            if ($assignment->assignment_type === 'group') {
                $completedStudents = $assignment->groups->sum(
                    fn ($group) => $group->submission ? $group->members->count() : 0,
                );
            } else {
                $completedStudents = $assignment->submissions
                    ->filter(fn ($submission) => $submission->student_id !== null)
                    ->pluck('student_id')
                    ->unique()
                    ->count();
            }

            $completedStudents = min($completedStudents, $enrolledStudents);
            $assignment->setAttribute('enrolled_students_count', $enrolledStudents);
            $assignment->setAttribute('completed_students_count', $completedStudents);
            $assignment->setAttribute(
                'completion_percentage',
                $enrolledStudents > 0 ? (int) round(($completedStudents / $enrolledStudents) * 100) : 0,
            );
        });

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
