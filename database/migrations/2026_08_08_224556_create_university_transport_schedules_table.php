<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('university_transport_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('service_type');
            $table->string('label')->nullable();
            $table->time('outbound_time')->nullable();
            $table->time('return_time')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['university_id', 'is_active', 'sort_order'], 'university_schedule_active_sort_index');
            $table->index(['service_type', 'outbound_time', 'return_time'], 'schedule_service_times_index');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('transport_schedule_id')
                ->nullable()
                ->after('service_type')
                ->constrained('university_transport_schedules')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transport_schedule_id');
        });

        Schema::dropIfExists('university_transport_schedules');
    }
};
