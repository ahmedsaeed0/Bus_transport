<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = Student::create([
            'user_id' => auth()->id(),
            ...$request->validated(),
            'application_status' => 'draft',
            'payment_status' => 'unpaid',
        ]);

        return response()->json([
            'message' => 'Student application created successfully.',
            'student' => StudentResource::make($student->load(['user', 'university', 'branch', 'area', 'driver.user', 'driver.vehicle'])),
        ], 201);
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'student' => auth()->user()?->student
                ? StudentResource::make(auth()->user()->student->load(['user', 'university', 'branch', 'area', 'driver.user', 'driver.vehicle']))
                : null,
        ]);
    }

    public function submit(): JsonResponse
    {
        $student = auth()->user()?->student;

        if (! $student) {
            return response()->json(['message' => 'Student application not found.'], 404);
        }

        if ($student->application_status->value !== 'draft') {
            return response()->json(['message' => 'Only draft applications can be submitted.'], 422);
        }

        $student->update(['application_status' => 'pending']);

        return response()->json([
            'message' => 'Student application submitted successfully.',
            'student' => StudentResource::make($student->fresh()->load(['user', 'university', 'branch', 'area', 'driver.user', 'driver.vehicle'])),
        ]);
    }
}
