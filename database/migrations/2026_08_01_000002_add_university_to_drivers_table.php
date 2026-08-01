<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * كل سائق يخدم جامعة واحدة. القبول التلقائي يختار السائق من نفس جامعة الطالبة.
     * nullable لأن السائقين القدامى ليس لهم جامعة بعد — تُسند من لوحة التحكم.
     */
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->foreignId('university_id')
                ->nullable()
                ->after('user_id')
                ->constrained('universities')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('university_id');
        });
    }
};
