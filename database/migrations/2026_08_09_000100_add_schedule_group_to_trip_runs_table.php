<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_runs', function (Blueprint $table) {
            $table->string('schedule_key')->nullable()->after('transport_schedule_id');
            $table->json('transport_schedule_ids')->nullable()->after('schedule_key');
            $table->unique(['driver_id', 'university_branch_id', 'schedule_key', 'trip_date', 'direction'], 'trip_runs_unique_schedule_group');
        });
    }

    public function down(): void
    {
        Schema::table('trip_runs', function (Blueprint $table) {
            $table->dropUnique('trip_runs_unique_schedule_group');
            $table->dropColumn(['schedule_key', 'transport_schedule_ids']);
        });
    }
};
