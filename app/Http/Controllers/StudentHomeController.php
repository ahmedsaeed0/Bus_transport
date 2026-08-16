<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\University;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentHomeController extends Controller
{
    public function __invoke(): View
    {
        return view('student-auth.home', [
            'user' => Auth::user(),
            'student' => Auth::user()?->student?->load(['university', 'branch', 'area', 'transportSchedule', 'driver.user', 'driver.vehicle']),
            'universities' => University::query()
                ->where('is_active', true)
                ->with([
                    'branches' => fn ($query) => $query->where('is_active', true)->orderBy('name'),
                    'transportSchedules' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                ])
                ->orderBy('name')
                ->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
