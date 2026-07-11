<?php

namespace App\Http\Controllers\Api\V1\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\StoreVehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;

class VehicleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Vehicle::query()->with('driver.user')->orderByDesc('id')->get(),
        ]);
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        return response()->json([
            'data' => Vehicle::create($request->validated()),
        ], 201);
    }
}
