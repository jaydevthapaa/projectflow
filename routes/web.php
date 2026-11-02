<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskSubmissionController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AttachmentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('projects', ProjectController::class);
    Route::put('/projects/{project}/members', [ProjectMemberController::class, 'update'])
        ->name('projects.members.update');

    Route::resource('tasks', TaskController::class);
    Route::put('/tasks/{task}/status', [TaskStatusController::class, 'update'])
        ->name('tasks.status.update');
    Route::post('/tasks/{task}/comments', [TaskCommentController::class, 'store'])
        ->name('tasks.comments.store');
    Route::post('/tasks/{task}/submissions', [TaskSubmissionController::class, 'store'])
        ->name('tasks.submissions.store');

    Route::post('/projects/{project}/attachments', [AttachmentController::class, 'storeForProject'])
        ->name('projects.attachments.store');
    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'storeForTask'])
        ->name('tasks.attachments.store');
    Route::post('/comments/{comment}/attachments', [AttachmentController::class, 'storeForComment'])
        ->name('comments.attachments.store');
    Route::post('/submissions/{submission}/attachments', [AttachmentController::class, 'storeForSubmission'])
        ->name('submissions.attachments.store');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
        ->name('attachments.download');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])
        ->name('attachments.destroy');

    Route::get('/approvals/pending', [ApprovalController::class, 'index'])
        ->name('approvals.pending');
    Route::post('/approvals/{submission}/approve', [ApprovalController::class, 'approve'])
        ->name('approvals.approve');
    Route::post('/approvals/{submission}/request-changes', [ApprovalController::class, 'requestChanges'])
        ->name('approvals.request-changes');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('departments', DepartmentController::class);
        Route::resource('users', UserController::class);
    });

require __DIR__ . '/auth.php';
