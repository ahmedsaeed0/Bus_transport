<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\ApplicationIntake;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
    /**
     * العلاقات المطلوبة لعرض بيانات الطالبة كاملة.
     *
     * @var array<int, string>
     */
    private const RELATIONS = ['user', 'university', 'branch', 'area', 'transportSchedule', 'driver.user', 'driver.vehicle'];

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = Student::create([
            'user_id' => auth()->id(),
            ...$request->validated(),
            'application_status' => ApplicationStatus::Draft,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        return response()->json([
            'message' => 'Student application created successfully.',
            'student' => StudentResource::make($student->load(self::RELATIONS)),
        ], 201);
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'student' => auth()->user()?->student
                ? StudentResource::make(auth()->user()->student->load(self::RELATIONS))
                : null,
        ]);
    }

    public function submit(ApplicationIntake $intake): JsonResponse
    {
        $student = auth()->user()?->student;

        if (! $student) {
            return response()->json(['message' => 'Student application not found.'], 404);
        }

        if ($student->application_status !== ApplicationStatus::Draft) {
            return response()->json(['message' => 'Only draft applications can be submitted.'], 422);
        }

        // سياسة الجامعة تُطبَّق لحظة الإرسال، لا لحظة إنشاء المسودة
        $student->update($intake->initialStateFor($student->university));
        $intake->assignDriverIfAutoApproved($student);

        return response()->json([
            'message' => 'Student application submitted successfully.',
            'student' => StudentResource::make($student->fresh()->load(self::RELATIONS)),
        ]);
    }
}
