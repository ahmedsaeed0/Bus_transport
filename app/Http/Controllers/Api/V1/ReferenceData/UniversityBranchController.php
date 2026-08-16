<?php

namespace App\Http\Controllers\Api\V1\ReferenceData;

use App\Http\Controllers\Controller;
use App\Models\UniversityBranch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UniversityBranchController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => UniversityBranch::query()->with('university')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'university_id' => ['required', 'integer', 'exists:universities,id'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => UniversityBranch::create($data),
        ], 201);
    }
}
