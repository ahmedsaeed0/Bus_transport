<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'automatic_intake_enabled',
    ];

    protected $casts = [
        'automatic_intake_enabled' => 'boolean',
    ];

    public static function automaticIntakeEnabled(): bool
    {
        return static::query()->find(1)?->automatic_intake_enabled ?? true;
    }

    public static function setAutomaticIntakeEnabled(bool $enabled): void
    {
        static::query()->updateOrCreate(
            ['id' => 1],
            ['automatic_intake_enabled' => $enabled],
        );
    }

    public static function toggleAutomaticIntake(): bool
    {
        $enabled = ! static::automaticIntakeEnabled();

        static::setAutomaticIntakeEnabled($enabled);

        return $enabled;
    }
}
