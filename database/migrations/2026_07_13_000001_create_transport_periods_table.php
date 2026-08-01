<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // قيمة نصية ثابتة: enum StudyPeriod حُذف لاحقًا مع إلغاء نظام الفترات
            $table->string('period_type')->default('morning');
            $table->time('outbound_time')->nullable();
            $table->time('return_time')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('transport_period_id')
                ->nullable()
                ->after('study_period')
                ->constrained('transport_periods')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transport_period_id');
        });

        Schema::dropIfExists('transport_periods');
    }
};
