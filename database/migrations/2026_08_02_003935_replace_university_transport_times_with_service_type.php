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
        Schema::table('universities', function (Blueprint $table) {
            $table->string('transport_service')->default('round_trip')->after('name');
            $table->dropColumn(['outbound_time', 'return_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->time('outbound_time')->nullable()->after('name');
            $table->time('return_time')->nullable()->after('outbound_time');
            $table->dropColumn('transport_service');
        });
    }
};
