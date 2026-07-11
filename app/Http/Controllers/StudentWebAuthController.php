<?php

namespace App\Http\Controllers;

use App\Contracts\OtpSender;
use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentWebAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('student.home');
        }

        return view('student-auth.login');
    }

    public function requestOtp(Request $request, OtpSender $sender): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $rateLimitKey = 'student-web-otp-request:'.$data['phone'];

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return back()->withErrors(['phone' => 'محاولات كثيرة. حاول بعد دقائق.'])->withInput();
        }

        RateLimiter::hit($rateLimitKey, 300);

        $otp = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $data['phone'],
            'code' => Hash::make($otp),
            'purpose' => OtpPurpose::StudentLogin,
            'expires_at' => now()->addMinutes(10),
        ]);

        $sender->send($data['phone'], $otp);

        session([
            'student_auth_phone' => $data['phone'],
            'student_auth_name' => $data['name'] ?? null,
            'student_auth_debug_otp' => app()->isLocal() ? $otp : null,
        ]);

        return redirect()->route('student.otp')->with('status', 'تم إرسال رمز التحقق.');
    }

    public function showOtp(): View|RedirectResponse
    {
        if (! session('student_auth_phone')) {
            return redirect()->route('student.login');
        }

        return view('student-auth.otp', [
            'phone' => session('student_auth_phone'),
            'debugOtp' => session('student_auth_debug_otp'),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $phone = session('student_auth_phone');

        if (! $phone) {
            return redirect()->route('student.login');
        }

        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', OtpPurpose::StudentLogin)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            return back()->withErrors(['otp' => 'رمز التحقق غير صحيح أو انتهت صلاحيته.']);
        }

        if ($otp->attempts >= 5) {
            return back()->withErrors(['otp' => 'تم تجاوز عدد المحاولات.']);
        }

        if (! Hash::check($data['otp'], $otp->code)) {
            $otp->increment('attempts');

            return back()->withErrors(['otp' => 'رمز التحقق غير صحيح.']);
        }

        $otp->update(['verified_at' => now()]);

        $user = User::query()->firstOrCreate(
            ['phone' => $phone],
            [
                'name' => session('student_auth_name') ?: 'Student '.Str::random(6),
                'email' => 'student.'.preg_replace('/\D+/', '', $phone).'@example.local',
                'password' => Hash::make(Str::random(32)),
                'phone_verified_at' => now(),
                'user_type' => UserType::Student,
            ],
        );

        $user->forceFill(['phone_verified_at' => $user->phone_verified_at ?? now()])->save();

        Auth::login($user);

        session()->forget(['student_auth_phone', 'student_auth_name', 'student_auth_debug_otp']);

        return redirect()->route('student.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
