<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SocialController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('feed') : view('social.welcome'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/feed', [SocialController::class, 'feed'])->name('feed');
    Route::get('/users/{user}', [SocialController::class, 'profile'])->name('users.show');
    Route::put('/profile', [SocialController::class, 'updateProfile'])->name('profile.update');
    Route::post('/users/{user}/follow', [SocialController::class, 'follow'])->name('users.follow');
    Route::delete('/users/{user}/follow', [SocialController::class, 'unfollow'])->name('users.unfollow');
    Route::post('/users/{user}/report', [SocialController::class, 'reportUser'])->name('users.report');
    Route::post('/posts', [SocialController::class, 'storePost'])->name('posts.store');
    Route::delete('/posts/{post}', [SocialController::class, 'destroyPost'])->name('posts.destroy');
    Route::post('/posts/{post}/like', [SocialController::class, 'toggleLike'])->name('posts.like');
    Route::post('/posts/{post}/comments', [SocialController::class, 'storeComment'])->name('comments.store');
    Route::delete('/comments/{comment}', [SocialController::class, 'destroyComment'])->name('comments.destroy');
    Route::post('/posts/{post}/report', [SocialController::class, 'reportPost'])->name('posts.report');
});
