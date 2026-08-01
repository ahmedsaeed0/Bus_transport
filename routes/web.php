<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\StudentApplicationWebController;
use App\Http\Controllers\StudentHomeController;
use App\Http\Controllers\StudentWebAuthController;
use Illuminate\Support\Facades\Route;

/*
 | دخول لوحة التحكم — على مسار سري يقرأ من config/panel.php.
 | مقصود ألا يظهر في أي واجهة للطالبة، والمسار القديم /admin غير مسجل إطلاقًا.
 | يجب أن تبقى هذه المسارات مسجلة قبل مسارات Filament كي تعمل صفحة الدخول المخصصة.
 */
Route::prefix(config('panel.path'))->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('filament.admin.auth.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.custom.submit');
});

Route::get('/', [StudentWebAuthController::class, 'showLogin'])->name('student.login');
Route::get('/register', [StudentWebAuthController::class, 'showRegister'])->name('student.register');
Route::post('/login/otp/request', [StudentWebAuthController::class, 'requestLoginOtp'])->name('student.login.otp.request');
Route::post('/register/otp/request', [StudentWebAuthController::class, 'requestRegisterOtp'])->name('student.register.otp.request');
Route::get('/otp', [StudentWebAuthController::class, 'showOtp'])->name('student.otp');
Route::post('/otp/verify', [StudentWebAuthController::class, 'verifyOtp'])->name('student.otp.verify');

Route::middleware('auth')->group(function () {
    Route::get('/home', StudentHomeController::class)->name('student.home');
    Route::post('/student/application', [StudentApplicationWebController::class, 'store'])->name('student.application.store');
    Route::post('/logout', [StudentWebAuthController::class, 'logout'])->name('student.logout');
});
