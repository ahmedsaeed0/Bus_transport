<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeDriverRequest;
use App\Http\Requests\Admin\RejectStudentRequest;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $students = Student::query()
            ->with(['user', 'university', 'branch', 'area', 'driver.user'])
            ->when($request->filled('application_status'), fn ($q) => $q->where('application_status', $request->string('application_status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->latest()
            ->get();

        return response()->json(['data' => $students]);
    }

    public function approve(Student $student): JsonResponse
    {
        $student->update(['application_status' => ApplicationStatus::Approved]);

        return response()->json(['message' => 'Student approved.', 'data' => $student->fresh()]);
    }

    public function reject(Student $student, RejectStudentRequest $request): JsonResponse
    {
        $student->update([
            'application_status' => ApplicationStatus::Rejected,
            'rejection_reason' => $request->string('rejection_reason'),
        ]);

        return response()->json(['message' => 'Student rejected.', 'data' => $student->fresh()]);
    }

    public function suspend(Student $student): JsonResponse
    {
        $student->update(['application_status' => ApplicationStatus::Suspended]);

        return response()->json(['message' => 'Student suspended.', 'data' => $student->fresh()]);
    }

    public function markPaid(Student $student): JsonResponse
    {
        $student->update(['payment_status' => PaymentStatus::Paid]);

        return response()->json(['message' => 'Student marked as paid.', 'data' => $student->fresh()]);
    }

    public function changeDriver(Student $student, ChangeDriverRequest $request): JsonResponse
    {
        $student->update(['driver_id' => $request->integer('driver_id')]);

        return response()->json(['message' => 'Driver changed.', 'data' => $student->fresh()]);
    }
}
