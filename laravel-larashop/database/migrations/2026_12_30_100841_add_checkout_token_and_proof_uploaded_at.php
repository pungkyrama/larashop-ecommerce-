<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('checkout_id')->nullable()->after('invoice_number');
            // checkout_id di depan, supaya index untuk foreign key user_id tidak ikut tergantikan.
            $table->unique(['checkout_id', 'user_id']);
            $table->index('created_at');
            $table->index('paid_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('proof_uploaded_at')->nullable()->after('proof');
        });

        // Waktu unggah bukti lama diambil dari riwayat pesanan.
        DB::table('payments')->whereNotNull('proof')->orderBy('id')->each(function (object $payment) {
            $uploadedAt = DB::table('order_status_histories')
                ->where('order_id', $payment->order_id)
                ->where('note', 'like', 'Bukti pembayaran diunggah%')
                ->max('created_at');

            DB::table('payments')->where('id', $payment->id)->update(['proof_uploaded_at' => $uploadedAt ?? $payment->updated_at]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('proof_uploaded_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['paid_at']);
            $table->dropUnique(['checkout_id', 'user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('checkout_id');
        });
    }
};
