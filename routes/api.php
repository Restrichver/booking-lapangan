<?php

use App\Http\Controllers\Api\MobileAuthController;
use Illuminate\Support\Facades\Route;

Route::post('/mobile/login', [MobileAuthController::class, 'login']);
Route::post('/mobile/google-login', [MobileAuthController::class, 'googleLogin']);
