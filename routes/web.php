<?php

use App\Http\Controllers\StudentHomeController;
use App\Http\Controllers\StudentWebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudentWebAuthController::class, 'showLogin'])->name('student.login');
Route::post('/otp/request', [StudentWebAuthController::class, 'requestOtp'])->name('student.otp.request');
Route::get('/otp', [StudentWebAuthController::class, 'showOtp'])->name('student.otp');
Route::post('/otp/verify', [StudentWebAuthController::class, 'verifyOtp'])->name('student.otp.verify');

Route::middleware('auth')->group(function () {
    Route::get('/home', StudentHomeController::class)->name('student.home');
    Route::post('/logout', [StudentWebAuthController::class, 'logout'])->name('student.logout');
});
