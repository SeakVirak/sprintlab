<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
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
    Route::get('/projects/{project}/sprints', [ProjectController::class, 'sprints'])->name('projects.sprints');
    Route::post('/projects/{project}/members', [ProjectMemberController::class, 'store'])->name('projects.members.store');
    Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');

    Route::get('/projects/{project}/backlog', [BacklogController::class, 'index'])->name('projects.backlog');
    Route::patch('/projects/{project}/backlog/reorder', [BacklogController::class, 'reorder'])->name('projects.backlog.reorder');
    Route::post('/projects/{project}/backlog', [BacklogController::class, 'store'])->name('projects.backlog.store');
    Route::patch('/projects/{project}/backlog/{backlog_item}', [BacklogController::class, 'update'])->name('projects.backlog.update');
    Route::delete('/projects/{project}/backlog/{backlog_item}', [BacklogController::class, 'destroy'])->name('projects.backlog.destroy');
});
