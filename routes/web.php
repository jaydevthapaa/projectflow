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
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');


Route::middleware(['auth', 'can:view reports'])
    ->prefix('reports')
    ->name('reports.')
    ->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/projects', [ReportController::class, 'projects'])->name('projects');
        Route::get('/employees', [ReportController::class, 'employees'])->name('employees');
        Route::get('/departments', [ReportController::class, 'departments'])->name('departments');
        Route::get('/{report}/export/{format}', [ReportController::class, 'export'])
            ->whereIn('report', ['projects', 'employees', 'departments'])
            ->whereIn('format', ['csv', 'xlsx', 'pdf'])
            ->name('export');
    });

Route::middleware('auth')->group(function () {
    Route::get('/search', GlobalSearchController::class)
        ->middleware('throttle:60,1')
        ->name('global-search.index');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::resource('projects', ProjectController::class);
    Route::put('/projects/{project}/members', [ProjectMemberController::class, 'update'])
        ->name('projects.members.update');

    Route::resource('tasks', TaskController::class);

    Route::get('/my-time', [TimeEntryController::class, 'myTime'])->name('my-time');
    Route::get('/projects/{project}/time-entries', [TimeEntryController::class, 'projectIndex'])
        ->name('projects.time-entries.index');
    Route::post('/tasks/{task}/time-entries/start', [TimeEntryController::class, 'start'])
        ->name('tasks.time-entries.start');
    Route::post('/time-entries/manual', [TimeEntryController::class, 'storeManual'])
        ->name('time-entries.manual.store');
    Route::post('/time-entries/{timeEntry}/stop', [TimeEntryController::class, 'stop'])
        ->name('time-entries.stop');
    Route::put('/time-entries/{timeEntry}', [TimeEntryController::class, 'update'])
        ->name('time-entries.update');
    Route::delete('/time-entries/{timeEntry}', [TimeEntryController::class, 'destroy'])
        ->name('time-entries.destroy');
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
        Route::get('activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
        Route::resource('departments', DepartmentController::class);
        Route::resource('users', UserController::class);
    });

require __DIR__ . '/auth.php';
