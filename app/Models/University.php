<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class University extends Model
{
    protected $fillable = [
        'name',
        'outbound_time',
        'return_time',
        'auto_approve',
        'deferred_payment',
        'is_active',
    ];

    protected $casts = [
        'outbound_time' => 'datetime:H:i',
        'return_time' => 'datetime:H:i',
        'auto_approve' => 'boolean',
        'deferred_payment' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(UniversityBranch::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * مواعيد الترحيل بصيغة عربية مختصرة، أو null لو الجامعة بلا مواعيد.
     */
    public function scheduleLabel(): ?string
    {
        $times = collect([
            $this->outbound_time ? 'ذهاب '.$this->outbound_time->format('H:i') : null,
            $this->return_time ? 'عودة '.$this->return_time->format('H:i') : null,
        ])->filter();

        return $times->isEmpty() ? null : $times->implode(' · ');
    }
}
