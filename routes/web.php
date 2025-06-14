<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WebhookSettingsController;
use App\Models\ActivityLog;
use App\Models\Execution;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Support\Facades\Route;

Route::get('/login', [SocialLoginController::class, 'login'])->name('login');
Route::get('/login/redirect/{provider}', [SocialLoginController::class, 'redirect'])->name('login.redirect');
Route::get('/login/callback/{provider?}', [SocialLoginController::class, 'callback'])->name('login.callback');
Route::post('/logout', [SocialLoginController::class, 'logout'])->name('logout');

Route::get('/manifest.json', [DeployController::class, 'manifest'])->name('manifest');
Route::post('/webhooks/{provider}/{webhook}', [WebhookController::class, 'handle'])
    ->whereNumber('webhook')
    ->middleware('throttle:60,1')
    ->name('webhooks.handle');

Route::middleware(['auth', 'session.fresh', 'approved'])->group(function () {
    Route::get('/login/confirm', [SocialLoginController::class, 'confirm'])->name('login.confirm');
    Route::get('/', [DeployController::class, 'index'])->name('index');
    Route::get('/commits', [DeployController::class, 'commits'])->name('commits');
    Route::get('/activity', ActivityController::class)->name('activity');
    Route::get('/activity/log', [ActivityLogController::class, 'index'])->can('viewAny', ActivityLog::class)->name('activity.index');
    Route::get('/activity/log/export', [ActivityLogController::class, 'export'])->can('export', ActivityLog::class)->name('activity.export');
    Route::get('/history', [ExecutionController::class, 'index'])->can('viewAny', Execution::class)->name('history');
    Route::get('/history/{execution}', [ExecutionController::class, 'show'])->can('view', 'execution')->name('history.show');
    Route::get('/history/{execution}/output', [ExecutionController::class, 'output'])->can('view', 'execution')->name('history.output');
    Route::post('/', [DeployController::class, 'deploy'])->can('create', Execution::class)->name('deploy');

    Route::middleware(['can:viewAny,'.Webhook::class, 'login.recent'])->prefix('/settings/webhooks')->name('webhooks.')->controller(WebhookSettingsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{webhook}', 'show')->name('show');
        Route::post('/{webhook}/secret', 'secret')->name('secret');
        Route::post('/{webhook}/toggle', 'toggle')->name('toggle');
        Route::delete('/{webhook}', 'destroy')->name('destroy');
    });

    Route::middleware(['can:viewAny,'.User::class, 'login.recent'])->prefix('/settings/users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{user}/role', 'role')->can('update', 'user')->name('role');
        Route::post('/{user}/activate', 'activate')->can('update', 'user')->name('activate');
        Route::post('/{user}/deactivate', 'deactivate')->can('update', 'user')->name('deactivate');
    });
});
