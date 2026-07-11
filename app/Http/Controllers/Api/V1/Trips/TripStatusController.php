<?php

namespace App\Http\Controllers\Api\V1\Trips;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trips\StoreTripStatusRequest;
use App\Http\Resources\TripStatusResource;
use App\Models\Student;
use App\Models\StudentTripStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TripStatusController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => TripStatusResource::collection(StudentTripStatus::query()->with(['student.user', 'driver.user', 'updater'])->latest('trip_date')->get()),
        ]);
    }

    public function store(StoreTripStatusRequest $request): JsonResponse
    {
        $student = Student::query()->findOrFail($request->integer('student_id'));

        $tripStatus = DB::transaction(function () use ($request, $student) {
            return StudentTripStatus::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'trip_date' => $request->date('trip_date')->toDateString(),
                    'direction' => $request->string('direction'),
                ],
                [
                    'driver_id' => $student->driver_id,
                    'period' => $request->string('period'),
                    'status' => $request->string('status'),
                    'notes' => $request->input('notes'),
                    'updated_by' => auth()->id(),
                ]
            );
        });

        return response()->json([
            'data' => TripStatusResource::make($tripStatus->load(['student.user', 'driver.user', 'updater'])),
        ], 201);
    }
}
