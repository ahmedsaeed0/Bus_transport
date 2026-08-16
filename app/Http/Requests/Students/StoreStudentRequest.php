<?php

namespace App\Http\Requests\Students;

use App\Enums\ServiceType;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('transport_schedule_id')) {
            return;
        }

        $serviceType = UniversityTransportSchedule::query()
            ->whereKey($this->integer('transport_schedule_id'))
            ->value('service_type');

        if ($serviceType) {
            $this->merge(['service_type' => $serviceType instanceof ServiceType ? $serviceType->value : $serviceType]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'university_id' => ['required', 'integer', Rule::exists('universities', 'id')->where('is_active', true)],
            'university_branch_id' => ['required', 'integer', Rule::exists('university_branches', 'id')->where('is_active', true)],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'transport_schedule_id' => ['nullable', 'integer', Rule::exists('university_transport_schedules', 'id')->where('is_active', true)],
            'service_type' => ['required_without:transport_schedule_id', Rule::in(array_column(ServiceType::cases(), 'value'))],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'landmark_image_path' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $university = University::query()->find($this->integer('university_id'));
            $schedule = $this->filled('transport_schedule_id')
                ? UniversityTransportSchedule::query()
                    ->whereKey($this->integer('transport_schedule_id'))
                    ->where('university_id', $this->integer('university_id'))
                    ->where('is_active', true)
                    ->first()
                : null;

            $branchBelongsToUniversity = UniversityBranch::query()
                ->whereKey($this->integer('university_branch_id'))
                ->where('university_id', $this->integer('university_id'))
                ->exists();

            if ($this->filled('university_branch_id') && ! $branchBelongsToUniversity) {
                $validator->errors()->add('university_branch_id', 'الفرع المختار لا يتبع الجامعة المحددة.');
            }

            if ($university?->transportSchedules()->where('is_active', true)->exists() && ! $schedule) {
                $validator->errors()->add('transport_schedule_id', 'اختاري موعد الترحيل المناسب.');
            }

            if (! $schedule && $university && ! in_array($this->string('service_type')->toString(), $university->allowedServiceTypes(), true)) {
                $validator->errors()->add('service_type', 'نوع الترحيل المختار غير متاح في هذه الجامعة.');
            }
        }];
    }
}
