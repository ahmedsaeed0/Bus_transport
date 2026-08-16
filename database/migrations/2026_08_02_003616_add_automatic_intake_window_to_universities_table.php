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
            $table->date('automatic_intake_starts_at')->nullable()->after('deferred_payment');
            $table->date('automatic_intake_ends_at')->nullable()->after('automatic_intake_starts_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropColumn(['automatic_intake_starts_at', 'automatic_intake_ends_at']);
        });
    }
};
