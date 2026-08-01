<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\OtpSender;
use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StudentAuth\RequestOtpRequest;
use App\Http\Requests\StudentAuth\VerifyOtpRequest;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class StudentAuthController extends Controller
{
    public function requestOtp(RequestOtpRequest $request, OtpSender $sender): JsonResponse
    {
        $rateLimitKey = 'student-otp-request:'.$request->string('phone');

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return response()->json(['message' => 'Too many OTP requests. Please try again later.'], 429);
        }

        RateLimiter::hit($rateLimitKey, 300);

        $otp = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $request->string('phone'),
            'code' => Hash::make($otp),
            'purpose' => OtpPurpose::StudentLogin,
            'expires_at' => now()->addMinutes(10),
        ]);

        $sender->send($request->string('phone'), $otp);

        return response()->json(['message' => 'OTP sent successfully.']);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        if ($this->isTestingOtp($request->string('otp')->toString())) {
            $user = User::query()->firstOrCreate(
                ['phone' => $request->string('phone')],
                [
                    'name' => $request->input('name', 'Student '.Str::random(6)),
                    'password' => Hash::make(Str::random(32)),
                    'phone_verified_at' => now(),
                    'user_type' => UserType::Student,
                ]
            );

            $user->forceFill([
                'phone_verified_at' => $user->phone_verified_at ?? now(),
            ])->save();

            return response()->json([
                'message' => 'Phone verified successfully.',
                'token' => $user->createToken('student-api')->plainTextToken,
                'user' => $user,
            ]);
        }

        $otp = OtpCode::query()
            ->where('phone', $request->string('phone'))
            ->where('purpose', OtpPurpose::StudentLogin)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        if ($otp->attempts >= 5) {
            return response()->json(['message' => 'Too many OTP attempts.'], 429);
        }

        if (! Hash::check($request->string('otp'), $otp->code)) {
            $otp->increment('attempts');

            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $otp->update(['verified_at' => now()]);

        $user = User::query()->firstOrCreate(
            ['phone' => $request->string('phone')],
            [
                'name' => $request->input('name', 'Student '.Str::random(6)),
                'password' => Hash::make(Str::random(32)),
                'phone_verified_at' => now(),
                'user_type' => UserType::Student,
            ]
        );

        $user->forceFill([
            'phone_verified_at' => $user->phone_verified_at ?? now(),
        ])->save();

        return response()->json([
            'message' => 'Phone verified successfully.',
            'token' => $user->createToken('student-api')->plainTextToken,
            'user' => $user,
        ]);
    }

    public function logout(): JsonResponse
    {
        auth()->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    private function isTestingOtp(string $otp): bool
    {
        return app()->environment(['local', 'testing']) && $otp === '00000';
    }
}
