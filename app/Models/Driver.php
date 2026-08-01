<?php

namespace App\Models;

use App\Enums\DriverStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Driver extends Model
{
    protected $fillable = ['user_id', 'university_id', 'status'];

    protected $casts = ['status' => DriverStatus::class];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    /**
     * عدد الطالبات المسندات حاليًا — يُستخدم في فحص السعة والقبول التلقائي.
     */
    public function assignedStudentsCount(): int
    {
        return $this->students()->count();
    }

    public function hasCapacityFor(?int $excludeStudentId = null): bool
    {
        if (! $this->vehicle) {
            return false;
        }

        $count = $this->students()
            ->when($excludeStudentId, fn ($query) => $query->where('id', '!=', $excludeStudentId))
            ->count();

        return $count < $this->vehicle->capacity;
    }

    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
