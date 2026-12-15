<?php

use App\Http\Controllers\Member\DashboardController;
use App\Http\Controllers\Member\BookingController;
use App\Http\Controllers\Member\CommunityController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'member.profile'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/booking/create', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('booking.show');
    Route::post('/booking/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
    Route::get('/history', [BookingController::class, 'history'])->name('booking.history');
    Route::get('/communities', [CommunityController::class, 'index'])->name('communities.index');
    Route::get('/communities/create', [CommunityController::class, 'create'])->name('communities.create');
    Route::post('/communities', [CommunityController::class, 'store'])->name('communities.store');
    Route::get('/communities/{community}/edit', [CommunityController::class, 'edit'])->name('communities.edit');
    Route::put('/communities/{community}', [CommunityController::class, 'update'])->name('communities.update');
    Route::delete('/communities/{community}', [CommunityController::class, 'destroy'])->name('communities.destroy');
    Route::post('/communities/{community}/join', [CommunityController::class, 'join'])->name('communities.join');
    Route::post('/communities/{community}/leave', [CommunityController::class, 'leave'])->name('communities.leave');
    Route::post('/communities/{community}/members/{member}/approve', [CommunityController::class, 'approveMember'])->name('communities.members.approve');
    Route::post('/communities/{community}/members/{member}/reject', [CommunityController::class, 'rejectMember'])->name('communities.members.reject');
    Route::post('/communities/{community}/posts', [CommunityController::class, 'storePost'])->name('communities.posts.store');
    Route::get('/communities/{community}', [CommunityController::class, 'show'])->name('communities.show');
    Route::post('/community-posts/{post}/like', [CommunityController::class, 'likePost'])->name('community-posts.like');
    Route::delete('/community-posts/{post}/like', [CommunityController::class, 'unlikePost'])->name('community-posts.unlike');
    Route::post('/community-posts/{post}/comments', [CommunityController::class, 'storeComment'])->name('community-posts.comments.store');
    Route::post('/community-comments/{comment}/reply', [CommunityController::class, 'storeReply'])->name('community-comments.reply');


    Route::get('/transaction/{transaction}/payment', [PaymentController::class, 'showTransaction'])
        ->name('transaction.payment');
});

Route::post('/midtrans/callback', [PaymentController::class, 'callback']);  

Route::get('/auth/google', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

require __DIR__.'/auth.php';
