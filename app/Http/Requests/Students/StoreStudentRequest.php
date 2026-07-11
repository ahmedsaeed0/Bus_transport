<?php

namespace App\Http\Requests\Students;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'university_id' => ['required', 'integer', 'exists:universities,id'],
            'university_branch_id' => ['required', 'integer', 'exists:university_branches,id'],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'study_period' => ['required', 'in:morning,evening'],
            'service_type' => ['required', 'in:outbound,return,round_trip'],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'landmark_image_path' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
