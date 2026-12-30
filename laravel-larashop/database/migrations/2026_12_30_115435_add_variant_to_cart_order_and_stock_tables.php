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
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->cascadeOnDelete();
            // Dua NULL dianggap berbeda oleh kendala unik, jadi barang tanpa varian memakai 0.
            $table->unsignedBigInteger('variant_key')->virtualAs('coalesce(variant_id, 0)');
        });

        // Kunci baru dibuat lebih dulu, karena kunci lama masih dipakai sebagai indeks cart_id.
        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_id', 'variant_key']);
        });
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['cart_id', 'product_id']);
        });

        // SKU, pilihan, dan berat disalin saat checkout. Pesanan lama dibiarkan kosong karena nilainya dulu tidak dicatat.
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $table->string('sku')->nullable()->after('product_name');
            $table->json('variant_options')->nullable()->after('sku');
            $table->unsignedInteger('weight')->nullable()->after('price');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $table->string('variant_name')->nullable()->after('product_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Salinan SKU, pilihan, dan berat di pesanan ikut hilang.
     */
    public function down(): void
    {
        // Gagal di sini, sebelum ada yang berubah, jika satu keranjang berisi dua varian dari produk yang sama.
        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['cart_id', 'product_id', 'variant_key']);
            $table->dropColumn('variant_key');
        });
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['sku', 'variant_options', 'weight']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn('variant_name');
        });
    }
};
