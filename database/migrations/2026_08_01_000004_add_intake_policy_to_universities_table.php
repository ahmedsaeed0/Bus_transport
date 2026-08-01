<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * سياسة استقبال الطلبات على مستوى الجامعة:
     * - auto_approve: أي طلب جديد على هذه الجامعة يُقبل فورًا ويُسند له سائق تلقائيًا.
     * - deferred_payment: الطلبات الجديدة تبدأ بحالة «دفع آجل» بدل «غير مدفوع».
     * المفتاحان مستقلان تمامًا.
     */
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->boolean('auto_approve')->default(false)->after('return_time');
            $table->boolean('deferred_payment')->default(false)->after('auto_approve');
        });
    }

    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropColumn(['auto_approve', 'deferred_payment']);
        });
    }
};
