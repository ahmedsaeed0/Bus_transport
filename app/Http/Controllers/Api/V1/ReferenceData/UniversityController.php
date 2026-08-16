<?php

namespace App\Http\Controllers\Api\V1\ReferenceData;

use App\Http\Controllers\Controller;
use App\Http\Resources\UniversityResource;
use App\Models\University;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UniversityController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => UniversityResource::collection(
                University::query()
                    ->where('is_active', true)
                    ->with([
                        'branches' => fn ($query) => $query->where('is_active', true)->orderBy('name'),
                        'transportSchedules' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                    ])
                    ->orderBy('name')
                    ->get(),
            ),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'available_service_types' => ['sometimes', 'array', 'min:1'],
            'available_service_types.*' => ['required', 'distinct', Rule::in(['outbound', 'return', 'round_trip'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => UniversityResource::make(University::create($data)),
        ], 201);
    }
}
