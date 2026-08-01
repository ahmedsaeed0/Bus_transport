<?php

namespace App\Http\Requests\Trips;

use App\Enums\TripDirection;
use App\Enums\TripStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'trip_date' => ['required', 'date'],
            'direction' => ['required', Rule::in(array_column(TripDirection::cases(), 'value'))],
            'status' => ['required', Rule::in(array_column(TripStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string'],
        ];
    }
}
