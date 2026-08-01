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

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('student.home');
        }

        return view('student-auth.register');
    }

    public function requestLoginOtp(Request $request, OtpSender $sender): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'phone.required' => 'اكتبي رقم الهاتف.',
        ]);

        $phone = trim($data['phone']);
        $existingUser = User::query()->where('phone', $phone)->first();

        if (! $existingUser) {
            return back()
                ->withErrors(['phone' => 'لا يوجد حساب بهذا الرقم. استخدمي إنشاء حساب جديد.'])
                ->withInput();
        }

        if ($existingUser->user_type !== UserType::Student) {
            return back()
                ->withErrors(['phone' => 'هذا الرقم مسجل لحساب غير طالبة.'])
                ->withInput();
        }

        return $this->sendOtp($sender, $phone, [
            'mode' => 'login',
            'name' => null,
            'existing_name' => $existingUser->name,
            'has_application' => $existingUser->student()->exists(),
            'message' => 'تم إرسال رمز الدخول. بعد التحقق ستظهر بياناتك السابقة.',
        ]);
    }

    public function requestRegisterOtp(Request $request, OtpSender $sender): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'name.required' => 'اكتبي الاسم.',
            'phone.required' => 'اكتبي رقم الهاتف.',
        ]);

        $phone = trim($data['phone']);

        if (User::query()->where('phone', $phone)->exists()) {
            return back()
                ->withErrors(['phone' => 'يوجد حساب بهذا الرقم بالفعل. استخدمي تسجيل الدخول.'])
                ->withInput();
        }

        return $this->sendOtp($sender, $phone, [
            'mode' => 'register',
            'name' => $data['name'],
            'existing_name' => null,
            'has_application' => false,
            'message' => 'تم إرسال رمز إنشاء الحساب. أدخلي الرمز لإكمال التسجيل.',
        ]);
    }

    public function showOtp(): View|RedirectResponse
    {
        // الطالبة سجلت دخولها بالفعل (رجوع للخلف أو تبويب قديم) — لا تعيديها لصفحة الدخول
        if (Auth::check()) {
            return redirect()->route('student.home');
        }

        if (! session('student_auth_phone')) {
            return redirect()->route('student.login');
        }

        return view('student-auth.otp', [
            'phone' => session('student_auth_phone'),
            'debugOtp' => session('student_auth_debug_otp'),
            'mode' => session('student_auth_mode', 'login'),
            'existingName' => session('student_auth_existing_name'),
            'hasApplication' => session('student_auth_has_application', false),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ], [
            'otp.required' => 'اكتبي رمز التحقق.',
            'otp.size' => 'رمز التحقق يجب أن يكون 6 أرقام.',
        ]);

        // إرسال مكرر لنفس النموذج بعد نجاح التحقق: الجلسة نُظّفت بالفعل والطالبة داخلة.
        // بدون هذا الفحص كانت تُرمى لصفحة الدخول رغم نجاح تسجيل الدخول.
        if (Auth::check()) {
            return redirect()->route('student.home');
        }

        $phone = session('student_auth_phone');
        $mode = session('student_auth_mode', 'login');

        if (! $phone) {
            return redirect()
                ->route('student.login')
                ->withErrors(['phone' => 'انتهت صلاحية جلسة التحقق. أدخلي رقم الجوال من جديد.']);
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
            return back()->withErrors(['otp' => 'تم تجاوز عدد المحاولات. اطلبي رمزًا جديدًا.']);
        }

        if (! Hash::check($data['otp'], $otp->code)) {
            $otp->increment('attempts');

            return back()->withErrors(['otp' => 'رمز التحقق غير صحيح.']);
        }

        $otp->update(['verified_at' => now()]);

        $user = User::query()->where('phone', $phone)->first();

        if ($mode === 'login') {
            if (! $user || $user->user_type !== UserType::Student) {
                return redirect()
                    ->route('student.login')
                    ->withErrors(['phone' => 'لا يمكن تسجيل الدخول بهذا الرقم.']);
            }
        } else {
            if ($user) {
                return redirect()
                    ->route('student.login')
                    ->withErrors(['phone' => 'يوجد حساب بهذا الرقم بالفعل. استخدمي تسجيل الدخول.']);
            }

            $user = User::create([
                'name' => session('student_auth_name') ?: 'طالبة '.Str::random(6),
                'email' => 'student.'.preg_replace('/\D+/', '', $phone).'@example.local',
                'phone' => $phone,
                'password' => Hash::make(Str::random(32)),
                'phone_verified_at' => now(),
                'user_type' => UserType::Student,
            ]);
        }

        $user->forceFill(['phone_verified_at' => $user->phone_verified_at ?? now()])->save();

        Auth::login($user);

        session()->forget([
            'student_auth_phone',
            'student_auth_name',
            'student_auth_mode',
            'student_auth_existing_name',
            'student_auth_has_application',
            'student_auth_debug_otp',
        ]);

        return redirect()
            ->route('student.home')
            ->with('status', $mode === 'login'
                ? 'تم تسجيل الدخول. بياناتك السابقة موجودة كما هي.'
                : 'تم إنشاء الحساب. كملي بيانات طلب الترحيل.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }

    private function sendOtp(OtpSender $sender, string $phone, array $state): RedirectResponse
    {
        $rateLimitKey = 'student-web-otp-request:'.$phone;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return back()->withErrors(['phone' => 'محاولات كثيرة. حاولي بعد دقائق.'])->withInput();
        }

        RateLimiter::hit($rateLimitKey, 300);

        $otp = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $phone,
            'code' => Hash::make($otp),
            'purpose' => OtpPurpose::StudentLogin,
            'expires_at' => now()->addMinutes(10),
        ]);

        $sender->send($phone, $otp);

        session([
            'student_auth_phone' => $phone,
            'student_auth_name' => $state['name'],
            'student_auth_mode' => $state['mode'],
            'student_auth_existing_name' => $state['existing_name'],
            'student_auth_has_application' => $state['has_application'],
            'student_auth_debug_otp' => app()->isLocal() ? $otp : null,
        ]);

        return redirect()->route('student.otp')->with('status', $state['message']);
    }
}
