<?php

use App\Http\Controllers\DeployController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\WebhookController;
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
Route::post('/webhook/bitbucket', [WebhookController::class, 'bitbucket'])->name('webhook.bitbucket');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [DeployController::class, 'index'])->name('index');
    Route::post('/', [DeployController::class, 'deploy'])->name('deploy');
});
