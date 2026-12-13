<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/dashboard', function () {
    return auth()->user()->role === 'lecturer'
        ? redirect()->route('lecturer.dashboard')
        : redirect()->route('student.dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/lecturer', [WorkspaceController::class, 'lecturerDashboard'])->name('lecturer.dashboard');
    Route::get('/lecturer/courses', [WorkspaceController::class, 'lecturerCourses'])->name('lecturer.courses.index');
    Route::post('/lecturer/courses', [WorkspaceController::class, 'storeCourse'])->name('lecturer.courses.store');
    Route::get('/lecturer/courses/{course}', [WorkspaceController::class, 'lecturerCourse'])->name('lecturer.courses.show');
    Route::delete('/lecturer/courses/{course}', [WorkspaceController::class, 'deleteCourse'])->name('lecturer.courses.destroy');
    Route::post('/lecturer/courses/{course}/assignments', [WorkspaceController::class, 'storeAssignment'])->name('lecturer.assignments.store');
    Route::get('/lecturer/assignments/{assignment}', [WorkspaceController::class, 'lecturerAssignment'])->name('lecturer.assignments.show');
    Route::get('/lecturer/assignments/{assignment}/edit', [WorkspaceController::class, 'editAssignment'])->name('lecturer.assignments.edit');
    Route::put('/lecturer/assignments/{assignment}', [WorkspaceController::class, 'updateAssignment'])->name('lecturer.assignments.update');
    Route::delete('/lecturer/assignments/{assignment}', [WorkspaceController::class, 'deleteAssignment'])->name('lecturer.assignments.destroy');
    Route::get('/lecturer/tasks', [WorkspaceController::class, 'lecturerTasks'])->name('lecturer.tasks');
    Route::get('/lecturer/reports', [WorkspaceController::class, 'lecturerReports'])->name('lecturer.reports');

    Route::get('/student', [WorkspaceController::class, 'studentDashboard'])->name('student.dashboard');
    Route::post('/student/courses/join', [WorkspaceController::class, 'joinCourse'])->name('student.courses.join');
    Route::get('/student/courses/{course}', [WorkspaceController::class, 'studentCourse'])->name('student.courses.show');
    Route::get('/student/assignments/{assignment}', [WorkspaceController::class, 'studentAssignment'])->name('student.assignments.show');
    Route::post('/student/assignments/{assignment}/submission', [WorkspaceController::class, 'storeSubmission'])->name('student.assignments.submission.store');
    Route::post('/student/assignments/{assignment}/groups', [WorkspaceController::class, 'createAssignmentGroup'])->name('student.assignments.groups.store');
    Route::put('/student/assignment-groups/{assignmentGroup}/my-task', [WorkspaceController::class, 'updateAssignmentGroupTask'])->name('student.assignment-groups.task.update');
    Route::delete('/student/assignment-groups/{assignmentGroup}/my-task', [WorkspaceController::class, 'deleteAssignmentGroupTask'])->name('student.assignment-groups.task.destroy');
    Route::post('/student/assignment-groups/{assignmentGroup}/join', [WorkspaceController::class, 'joinAssignmentGroup'])->name('student.assignment-groups.join');
    Route::post('/student/assignment-groups/{assignmentGroup}/leave', [WorkspaceController::class, 'leaveAssignmentGroup'])->name('student.assignment-groups.leave');
    Route::delete('/student/assignment-groups/{assignmentGroup}', [WorkspaceController::class, 'deleteAssignmentGroup'])->name('student.assignment-groups.delete');
    Route::get('/assignments/{assignment}/attachment', [WorkspaceController::class, 'downloadAssignmentAttachment'])->name('assignments.attachment');
    Route::get('/submissions/{submission}/download', [WorkspaceController::class, 'downloadSubmission'])->name('submissions.download');
    Route::put('/lecturer/submissions/{submission}/review', [WorkspaceController::class, 'reviewSubmission'])->name('lecturer.submissions.review');
    Route::get('/student/groups', [WorkspaceController::class, 'studentGroups'])->name('student.groups');
    Route::get('/student/tasks', [WorkspaceController::class, 'studentTasks'])->name('student.tasks');
    Route::get('/student/evaluations', [WorkspaceController::class, 'studentEvaluations'])->name('student.evaluations');
    Route::get('/student/contributions', [WorkspaceController::class, 'studentContributions'])->name('student.contributions');
});
