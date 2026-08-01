<?php

namespace App\Http\Requests\Students;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'service_type' => ['required', Rule::in(array_column(ServiceType::cases(), 'value'))],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'landmark_image_path' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
