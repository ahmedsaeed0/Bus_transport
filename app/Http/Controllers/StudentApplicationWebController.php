<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Enums\UserType;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use App\Services\ApplicationIntake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StudentApplicationWebController extends Controller
{
    public function store(Request $request, ApplicationIntake $intake): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->user_type !== UserType::Student) {
            return redirect()
                ->route('student.login')
                ->withErrors(['application' => 'هذه الصفحة مخصصة للطالبات فقط.']);
        }

        $student = $user->student;

        if ($student) {
            return back()->withErrors([
                'application' => 'لديك طلب محفوظ بالفعل. افتحي لوحة الطالبة لمتابعة حالة الطلب بدل إنشاء طلب جديد.',
            ]);
        }

        $data = $request->validate([
            'university_id' => ['required', Rule::exists('universities', 'id')->where('is_active', true)],
            'university_branch_id' => ['required', Rule::exists('university_branches', 'id')->where('is_active', true)],
            'area_id' => ['required', Rule::exists('areas', 'id')->where('is_active', true)],
            'transport_schedule_id' => ['nullable', 'integer', Rule::exists('university_transport_schedules', 'id')->where('is_active', true)],
            'service_type' => ['nullable', Rule::in(array_column(ServiceType::cases(), 'value'))],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'landmark_image' => ['required', 'image', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'university_id.required' => 'اختاري الجامعة.',
            'university_branch_id.required' => 'اختاري فرع الجامعة.',
            'area_id.required' => 'اختاري منطقة السكن.',
            'service_type.required' => 'اختاري نوع الترحيل.',
            'transport_schedule_id.exists' => 'موعد الترحيل المختار غير متاح.',
            'address.required' => 'اكتبي وصف البيت أو أقرب معلم.',
            'latitude.required' => 'حددي موقع البيت على الخريطة.',
            'longitude.required' => 'حددي موقع البيت على الخريطة.',
            'landmark_image.required' => 'ارفعي صورة للمعلم أو المستند.',
            'landmark_image.image' => 'الملف المرفوع يجب أن يكون صورة.',
            'landmark_image.max' => 'حجم الصورة يجب ألا يتجاوز 4 ميجابايت.',
        ]);

        $branchBelongsToUniversity = UniversityBranch::query()
            ->whereKey($data['university_branch_id'])
            ->where('university_id', $data['university_id'])
            ->exists();

        if (! $branchBelongsToUniversity) {
            return back()
                ->withErrors(['university_branch_id' => 'الفرع المختار لا يتبع الجامعة المحددة.'])
                ->withInput();
        }

        $university = University::query()->find($data['university_id']);

        $schedule = isset($data['transport_schedule_id'])
            ? UniversityTransportSchedule::query()
                ->whereKey($data['transport_schedule_id'])
                ->where('university_id', $data['university_id'])
                ->where('is_active', true)
                ->first()
            : null;

        if ($university?->transportSchedules()->where('is_active', true)->exists() && ! $schedule) {
            return back()
                ->withErrors(['transport_schedule_id' => 'اختاري موعد الترحيل المناسب.'])
                ->withInput();
        }

        if ($schedule) {
            $data['service_type'] = $schedule->service_type->value;
        }

        if (! $university || ! isset($data['service_type']) || (! $schedule && ! in_array($data['service_type'], $university->allowedServiceTypes(), true))) {
            return back()
                ->withErrors(['service_type' => 'نوع الترحيل المختار غير متاح في هذه الجامعة.'])
                ->withInput();
        }

        $data['landmark_image_path'] = $request->file('landmark_image')->store('student-landmarks', 'public');

        unset($data['landmark_image']);

        $student = Student::query()->create([
            ...$data,
            'user_id' => $user->id,
            ...$intake->initialStateFor($university),
            'rejection_reason' => null,
        ]);

        // القبول التلقائي (إعداد على الجامعة) يعيّن السائق فورًا
        $intake->assignDriverIfAutoApproved($student);

        return redirect()
            ->route('student.home')
            ->with('status', $intake->statusMessageFor($student));
    }
}
