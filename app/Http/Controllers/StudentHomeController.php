<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentHomeController extends Controller
{
    public function __invoke(): View
    {
        return view('student-auth.home', [
            'user' => Auth::user(),
            'student' => Auth::user()?->student?->load(['university', 'branch', 'area', 'driver.user', 'driver.vehicle']),
        ]);
    }
}
