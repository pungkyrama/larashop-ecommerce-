<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ZONES = ['local', 'java', 'sumatra', 'bali_nusa', 'kalimantan', 'sulawesi', 'maluku_papua'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('couriers', function (Blueprint $table) {
            $table->json('rates')->nullable()->after('service');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('courier_name')->nullable()->after('courier_id');
            $table->string('shipping_estimate')->nullable()->after('shipping_cost');
        });

        // Tarif lama berlaku sama untuk semua wilayah sampai petugas mengubahnya. Pesanan lama menyalin nama dan estimasi kurirnya.
        foreach (DB::table('couriers')->get() as $courier) {
            $rate = ['cost' => (int) $courier->cost, 'estimate' => $courier->estimate];

            DB::table('couriers')->where('id', $courier->id)->update(['rates' => json_encode(array_fill_keys(self::ZONES, $rate))]);
            DB::table('orders')->where('courier_id', $courier->id)->update([
                'courier_name' => "{$courier->name} {$courier->service}",
                'shipping_estimate' => $courier->estimate,
            ]);
        }

        Schema::table('couriers', function (Blueprint $table) {
            $table->dropColumn(['cost', 'estimate']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * Kurir kembali memakai satu tarif, yaitu tarif wilayah pertama yang dilayaninya. Tarif wilayah lain hilang.
     */
    public function down(): void
    {
        Schema::table('couriers', function (Blueprint $table) {
            $table->unsignedInteger('cost')->default(0)->after('service');
            $table->string('estimate')->default('')->after('cost');
        });

        foreach (DB::table('couriers')->get() as $courier) {
            $rates = json_decode($courier->rates ?? '[]', true);
            $zone = collect(self::ZONES)->first(fn (string $zone) => isset($rates[$zone]));

            if ($zone) {
                DB::table('couriers')->where('id', $courier->id)->update(['cost' => $rates[$zone]['cost'], 'estimate' => $rates[$zone]['estimate']]);
            }
        }

        Schema::table('couriers', function (Blueprint $table) {
            $table->dropColumn('rates');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['courier_name', 'shipping_estimate']);
        });
    }
};
