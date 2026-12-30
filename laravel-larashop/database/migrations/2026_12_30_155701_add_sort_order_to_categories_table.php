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
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('image');
        });

        // Urutan awalnya menurut nama, sama dengan yang tampil di toko selama ini.
        foreach (DB::table('categories')->orderBy('name')->orderBy('id')->pluck('id') as $index => $id) {
            DB::table('categories')->where('id', $id)->update(['sort_order' => $index + 1]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('sort_order'));
    }
};
