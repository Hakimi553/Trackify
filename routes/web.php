<?php

use App\Http\Controllers\AuthController;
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
    Route::get('/lecturer', [WorkspaceController::class, 'lecturerDashboard'])->name('lecturer.dashboard');
    Route::get('/lecturer/courses', [WorkspaceController::class, 'lecturerCourses'])->name('lecturer.courses.index');
    Route::post('/lecturer/courses', [WorkspaceController::class, 'storeCourse'])->name('lecturer.courses.store');
    Route::get('/lecturer/courses/{course}', [WorkspaceController::class, 'lecturerCourse'])->name('lecturer.courses.show');
    Route::post('/lecturer/courses/{course}/assignments', [WorkspaceController::class, 'storeAssignment'])->name('lecturer.assignments.store');
    Route::get('/lecturer/tasks', [WorkspaceController::class, 'lecturerTasks'])->name('lecturer.tasks');
    Route::get('/lecturer/reports', [WorkspaceController::class, 'lecturerReports'])->name('lecturer.reports');

    Route::get('/student', [WorkspaceController::class, 'studentDashboard'])->name('student.dashboard');
    Route::post('/student/courses/join', [WorkspaceController::class, 'joinCourse'])->name('student.courses.join');
    Route::get('/student/groups', [WorkspaceController::class, 'studentGroups'])->name('student.groups');
    Route::get('/student/tasks', [WorkspaceController::class, 'studentTasks'])->name('student.tasks');
    Route::get('/student/evaluations', [WorkspaceController::class, 'studentEvaluations'])->name('student.evaluations');
    Route::get('/student/contributions', [WorkspaceController::class, 'studentContributions'])->name('student.contributions');
});
