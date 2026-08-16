<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('universities')
            ->whereNull('available_service_types')
            ->orderBy('id')
            ->each(function (object $university): void {
                $types = match ($university->transport_service) {
                    'outbound' => ['outbound'],
                    'return' => ['return'],
                    default => ['outbound', 'return', 'round_trip'],
                };

                DB::table('universities')
                    ->where('id', $university->id)
                    ->update(['available_service_types' => json_encode($types)]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('universities')->update(['available_service_types' => null]);
    }
};
