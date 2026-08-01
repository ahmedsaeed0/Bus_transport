<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إلغاء تقسيم صباحي/مسائي وجدول فترات الترحيل بالكامل.
     * البديل: مواعيد الذهاب/العودة على الجامعة + service_type على الطالبة
     * (ذهاب فقط | عودة فقط | ذهاب وعودة).
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transport_period_id');
            $table->dropColumn('study_period');
        });

        Schema::table('student_trip_statuses', function (Blueprint $table) {
            $table->dropColumn('period');
        });

        Schema::dropIfExists('transport_periods');
    }

    public function down(): void
    {
        Schema::create('transport_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('period_type')->default('morning');
            $table->time('outbound_time')->nullable();
            $table->time('return_time')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('study_period')->default('morning')->after('driver_id');
            $table->foreignId('transport_period_id')
                ->nullable()
                ->after('study_period')
                ->constrained('transport_periods')
                ->nullOnDelete();
        });

        Schema::table('student_trip_statuses', function (Blueprint $table) {
            $table->string('period')->default('morning')->after('direction');
        });
    }
};
