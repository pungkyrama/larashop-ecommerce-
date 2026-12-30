<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu pesanan bisa beberapa kali mencoba bayar online. Setiap percobaan punya nomor referensi sendiri di Midtrans.
     */
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 50)->unique();
            $table->unsignedInteger('amount');
            $table->string('redirect_url')->nullable();
            $table->string('status', 20)->default('open');
            $table->string('gateway_status', 30)->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('method', 50)->nullable();
            $table->string('issue', 30)->nullable();
            $table->string('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['issue', 'resolved_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
