<?php

namespace App\Http\Controllers;

use App\Enums\UserType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && $this->canAccessAdmin()) {
            return redirect($this->panelUrl());
        }

        return view('admin-auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ]);
        }

        $request->session()->regenerate();

        if (! $this->canAccessAdmin()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب لا يملك صلاحية دخول لوحة التحكم.',
            ]);
        }

        return redirect()->intended($this->panelUrl());
    }

    private function panelUrl(): string
    {
        return '/'.ltrim((string) config('panel.path'), '/');
    }

    private function canAccessAdmin(): bool
    {
        $user = Auth::user();

        return $user
            && (
                $user->user_type === UserType::Admin
                || $user->hasAnyRole(['super_admin', 'admin', 'accountant'])
            );
    }
}
