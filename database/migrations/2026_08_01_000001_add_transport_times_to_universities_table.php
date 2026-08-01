<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * مواعيد الترحيل صارت خاصية للجامعة نفسها: وقت الذهاب ووقت العودة.
     * حلّت محل جدول transport_periods وتقسيم صباحي/مسائي.
     */
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->time('outbound_time')->nullable()->after('name');
            $table->time('return_time')->nullable()->after('outbound_time');
        });
    }

    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropColumn(['outbound_time', 'return_time']);
        });
    }
};
