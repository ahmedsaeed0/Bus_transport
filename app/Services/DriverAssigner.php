<?php

namespace App\Services;

use App\Enums\DriverStatus;
use App\Models\Driver;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * المصدر الوحيد لقواعد أهلية السائق واختياره.
 * تستخدمه إجراءات لوحة التحكم والقبول التلقائي معًا — لا تكرر هذا المنطق في مكان آخر.
 */
class DriverAssigner
{
    /**
     * السائقون المؤهلون لطالبة: نفس الجامعة + نشط + لديه مركبة.
     *
     * @return Collection<int, Driver>
     */
    public function eligibleFor(Student $student): Collection
    {
        if (! $student->university_id) {
            return collect();
        }

        return Driver::query()
            ->with(['user', 'vehicle'])
            ->withCount('students')
            ->where('university_id', $student->university_id)
            ->where('status', DriverStatus::Active)
            ->whereHas('vehicle')
            ->orderBy('id')
            ->get();
    }

    /**
     * أنسب سائق: الأقل حملًا بين من لديهم سعة شاغرة. null لو لا يوجد.
     */
    public function pickFor(Student $student): ?Driver
    {
        return $this->eligibleFor($student)
            ->filter(fn (Driver $driver): bool => $driver->hasCapacityFor($student->id))
            ->sortBy(fn (Driver $driver): int => (int) $driver->students_count)
            ->first();
    }

    /**
     * خيارات القائمة المنسدلة في لوحة التحكم مع بيان السعة المتبقية.
     *
     * @return array<int, string>
     */
    public function optionsFor(Student $student): array
    {
        return $this->eligibleFor($student)
            ->mapWithKeys(fn (Driver $driver) => [$driver->id => $this->label($driver)])
            ->all();
    }

    public function label(Driver $driver): string
    {
        $name = $driver->user?->name ?: "سائق رقم {$driver->id}";
        $phone = $driver->user?->phone;
        $capacity = (int) ($driver->vehicle?->capacity ?? 0);
        $used = (int) ($driver->students_count ?? $driver->students()->count());
        $remaining = max(0, $capacity - $used);

        $label = $phone ? "{$name} - {$phone}" : $name;

        return "{$label} - متبقٍ {$remaining} من {$capacity}";
    }
}
