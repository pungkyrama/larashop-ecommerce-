<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu pesanan bisa punya beberapa retur, misalnya barang kedua baru ketahuan rusak setelah yang pertama selesai.
     */
    public function up(): void
    {
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30)->unique();
            $table->string('status', 20)->default('requested')->index();
            $table->string('reason', 30);
            $table->text('description');
            $table->json('photos');
            $table->string('bank_name', 50);
            $table->text('account_number');
            $table->string('account_name', 100);
            $table->unsignedInteger('refund_amount');
            $table->unsignedInteger('shipping_refund')->default(0);
            $table->string('staff_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable()->index();
            $table->string('refund_reference', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('refund_amount');
            $table->unsignedInteger('restocked_quantity')->nullable();
            $table->timestamps();

            $table->unique(['order_return_id', 'order_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
    }
};
