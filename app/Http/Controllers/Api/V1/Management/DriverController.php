<?php

namespace App\Http\Controllers\Api\V1\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\StoreDriverRequest;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;

class DriverController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Driver::query()->with(['user', 'vehicle'])->orderByDesc('id')->get(),
        ]);
    }

    public function store(StoreDriverRequest $request): JsonResponse
    {
        return response()->json([
            'data' => Driver::create($request->validated()),
        ], 201);
    }
}
