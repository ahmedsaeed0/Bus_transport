<?php

namespace App\Http\Controllers\Api\V1\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\AssignDriverRequest;
use App\Models\Driver;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StudentAssignmentController extends Controller
{
    public function assignDriver(Student $student, AssignDriverRequest $request): JsonResponse
    {
        $driver = Driver::query()->with('vehicle')->findOrFail($request->integer('driver_id'));

        if (! $driver->vehicle) {
            return response()->json(['message' => 'Driver has no vehicle assigned.'], 422);
        }

        // السائق يخدم جامعة واحدة
        if ($driver->university_id !== $student->university_id) {
            return response()->json(['message' => 'Driver belongs to a different university.'], 422);
        }

        if (! $driver->hasCapacityFor($student->id)) {
            return response()->json(['message' => 'Vehicle capacity reached.'], 422);
        }

        DB::transaction(function () use ($student, $driver) {
            $student->forceFill(['driver_id' => $driver->id])->save();
        });

        return response()->json([
            'message' => 'Driver assigned successfully.',
            'student' => $student->fresh(),
        ]);
    }
}
