<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pesanan lama dibiarkan null. Tenggatnya dihitung dari created_at (lihat Order::paymentDeadline).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('payment_due_at')->nullable()->after('paid_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('rejection_reason')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payment_due_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
    }
};
