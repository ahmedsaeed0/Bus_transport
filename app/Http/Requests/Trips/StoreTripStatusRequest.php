<?php

namespace App\Http\Requests\Trips;

use Illuminate\Foundation\Http\FormRequest;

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
            'direction' => ['required', 'in:outbound,return'],
            'period' => ['required', 'in:morning,evening'],
            'status' => ['required', 'in:pending,picked_up,arrived_at_university,picked_up_from_university,dropped_off_home,absent,not_found'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
