<?php

use App\Http\Controllers\DeployController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'login'])->name('login');
Route::get('/login/redirect', [LoginController::class, 'redirectToProvider'])->name('login.redirect');
Route::get('/login/callback', [LoginController::class, 'callback']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/manifest.json', [DeployController::class, 'manifest'])->name('manifest');
Route::post('/webhooks/{provider}/{webhook}', [WebhookController::class, 'handle'])
    ->whereNumber('webhook')
    ->middleware('throttle:60,1')
    ->name('webhooks.handle');
Route::post('/webhook/bitbucket', [WebhookController::class, 'bitbucket'])->name('webhook.bitbucket');

Route::middleware('auth.simple')->group(function () {
    Route::get('/', [DeployController::class, 'index'])->name('index');
    Route::post('/', [DeployController::class, 'deploy'])->name('deploy');
});
