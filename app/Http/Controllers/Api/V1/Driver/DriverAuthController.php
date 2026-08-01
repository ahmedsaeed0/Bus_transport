<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Contracts\OtpSender;
use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\DriverRequestOtpRequest;
use App\Http\Requests\Driver\DriverVerifyOtpRequest;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class DriverAuthController extends Controller
{
    public function requestOtp(DriverRequestOtpRequest $request, OtpSender $sender): JsonResponse
    {
        $user = User::query()->where('phone', $request->string('phone'))->first();

        if (! $user || $user->user_type !== UserType::Driver || ! $user->driver) {
            return response()->json(['message' => 'Driver account not found.'], 404);
        }

        $rateLimitKey = 'driver-otp-request:'.$request->string('phone');

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return response()->json(['message' => 'Too many OTP requests. Please try again later.'], 429);
        }

        RateLimiter::hit($rateLimitKey, 300);

        $otp = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $request->string('phone'),
            'code' => Hash::make($otp),
            'purpose' => OtpPurpose::DriverLogin,
            'expires_at' => now()->addMinutes(10),
        ]);

        $sender->send($request->string('phone'), $otp);

        return response()->json(['message' => 'OTP sent successfully.']);
    }

    public function verifyOtp(DriverVerifyOtpRequest $request): JsonResponse
    {
        if ($this->isTestingOtp($request->string('otp')->toString())) {
            $user = User::query()->where('phone', $request->string('phone'))->first();

            if (! $user || $user->user_type !== UserType::Driver || ! $user->driver) {
                return response()->json(['message' => 'Driver account not found.'], 404);
            }

            $user->forceFill([
                'phone_verified_at' => $user->phone_verified_at ?? now(),
            ])->save();

            return response()->json([
                'message' => 'Phone verified successfully.',
                'token' => $user->createToken('driver-api')->plainTextToken,
                'user' => $user,
            ]);
        }

        $otp = OtpCode::query()
            ->where('phone', $request->string('phone'))
            ->where('purpose', OtpPurpose::DriverLogin)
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

        $user = User::query()->where('phone', $request->string('phone'))->first();

        if (! $user || $user->user_type !== UserType::Driver || ! $user->driver) {
            return response()->json(['message' => 'Driver account not found.'], 404);
        }

        $user->forceFill([
            'phone_verified_at' => $user->phone_verified_at ?? now(),
        ])->save();

        return response()->json([
            'message' => 'Phone verified successfully.',
            'token' => $user->createToken('driver-api')->plainTextToken,
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    private function isTestingOtp(string $otp): bool
    {
        return app()->environment(['local', 'testing']) && $otp === '00000';
    }
}
