<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [SocialLoginController::class, 'login'])->name('login');
Route::get('/login/redirect/{provider}', [SocialLoginController::class, 'redirect'])->name('login.redirect');
Route::get('/login/callback/{provider?}', [SocialLoginController::class, 'callback'])->name('login.callback');

Route::get('/', [LandingController::class, 'index'])->name('index');
Route::get('/manifest.json', [LandingController::class, 'manifest'])->name('manifest');
Route::post('/webhooks/{provider}/{webhook}', [WebhookController::class, 'handle'])
    ->whereNumber('webhook')
    ->middleware('throttle:60,1')
    ->name('webhooks.handle');
