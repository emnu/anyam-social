<?php

use Anyam\Sdk\AnyamManager;
use App\Http\Controllers\SocialController;
use App\Http\Middleware\UseSocialProfile;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (AnyamManager $anyam) => $anyam->check()
    ? redirect()->route('feed')
    : view('social.welcome'))->name('home');

Route::middleware(['anyam.auth', 'anyam.permission:social.view', UseSocialProfile::class])->group(function () {
    Route::get('/feed', [SocialController::class, 'feed'])->name('feed');
    Route::get('/users/{user}', [SocialController::class, 'profile'])->name('users.show');

    Route::middleware('anyam.permission:social.manage')->group(function () {
        Route::put('/profile', [SocialController::class, 'updateProfile'])->name('profile.update');
        Route::post('/users/{user}/follow', [SocialController::class, 'follow'])->name('users.follow');
        Route::delete('/users/{user}/follow', [SocialController::class, 'unfollow'])->name('users.unfollow');
        Route::post('/users/{user}/report', [SocialController::class, 'reportUser'])->name('users.report');
        Route::post('/posts', [SocialController::class, 'storePost'])->name('posts.store');
        Route::put('/posts/{post}', [SocialController::class, 'updatePost'])->name('posts.update');
        Route::delete('/posts/{post}', [SocialController::class, 'destroyPost'])->name('posts.destroy');
        Route::post('/posts/{post}/like', [SocialController::class, 'toggleLike'])->name('posts.like');
        Route::post('/posts/{post}/comments', [SocialController::class, 'storeComment'])->name('comments.store');
        Route::delete('/comments/{comment}', [SocialController::class, 'destroyComment'])->name('comments.destroy');
        Route::post('/posts/{post}/report', [SocialController::class, 'reportPost'])->name('posts.report');
    });
});
