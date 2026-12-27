<?php

use App\Http\Controllers\AttentionFeedController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\ProjectWipLimitsController;
use App\Http\Controllers\SprintController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::resource('projects', ProjectController::class)->except(['destroy']);
    Route::post('/projects/{project}/activate', [ProjectController::class, 'activate'])->name('projects.activate');
    Route::patch('/projects/{project}/profile', [ProjectController::class, 'updateProfile'])->name('projects.profile.update');
    Route::patch('/projects/{project}/wip-limits', [ProjectWipLimitsController::class, 'update'])->name('projects.wip.update');
    Route::get('/projects/{project}/sprints', [SprintController::class, 'index'])->name('projects.sprints');
    Route::get('/projects/{project}/sprints/create', [SprintController::class, 'create'])->name('projects.sprints.create');
    Route::post('/projects/{project}/sprints', [SprintController::class, 'store'])->name('projects.sprints.store');
    Route::get('/projects/{project}/sprints/{sprint}', [SprintController::class, 'show'])->name('projects.sprints.show');
    Route::get('/projects/{project}/sprints/{sprint}/start', [SprintController::class, 'startChecklist'])->name('projects.sprints.start');
    Route::post('/projects/{project}/sprints/{sprint}/start', [SprintController::class, 'start'])->name('projects.sprints.start.store');
    Route::post('/projects/{project}/sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('projects.sprints.complete');
    Route::delete('/projects/{project}/sprints/{sprint}', [SprintController::class, 'destroy'])->name('projects.sprints.destroy');
    Route::post('/projects/{project}/sprints/{sprint}/items', [SprintController::class, 'addItems'])->name('projects.sprints.items');
    Route::post('/projects/{project}/members', [ProjectMemberController::class, 'store'])->name('projects.members.store');
    Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');

    Route::get('/projects/{project}/bug-reports/create', [BugReportController::class, 'create'])->name('projects.bug_reports.create');
    Route::post('/projects/{project}/bug-reports', [BugReportController::class, 'store'])->name('projects.bug_reports.store');
    Route::get('/projects/{project}/bug-reports/{bug}', [BugReportController::class, 'show'])->name('projects.bug_reports.show');

    Route::get('/projects/{project}/backlog', [BacklogController::class, 'index'])->name('projects.backlog');
    Route::get('/projects/{project}/board', [BoardController::class, 'index'])->name('projects.board');
    Route::get('/projects/{project}/attention-feed', [AttentionFeedController::class, 'index'])->name('projects.attention_feed');
    Route::patch('/projects/{project}/backlog/{backlog_item}/move', [BoardController::class, 'move'])->name('projects.backlog.move');
    Route::patch('/projects/{project}/backlog/{backlog_item}/block', [BoardController::class, 'block'])->name('projects.backlog.block');
    Route::patch('/projects/{project}/backlog/{backlog_item}/unblock', [BoardController::class, 'unblock'])->name('projects.backlog.unblock');
    Route::patch('/projects/{project}/backlog/reorder', [BacklogController::class, 'reorder'])->name('projects.backlog.reorder');
    Route::post('/projects/{project}/backlog', [BacklogController::class, 'store'])->name('projects.backlog.store');
    Route::patch('/projects/{project}/backlog/{backlog_item}', [BacklogController::class, 'update'])->name('projects.backlog.update');
    Route::delete('/projects/{project}/backlog/{backlog_item}', [BacklogController::class, 'destroy'])->name('projects.backlog.destroy');
});
