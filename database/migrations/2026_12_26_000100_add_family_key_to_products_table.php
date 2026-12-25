<?php

use App\Support\ProductFamily;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kunci jenis barang (nama tanpa ukuran) supaya katalog menampilkan satu kartu per jenis, bukan per ukuran. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->char('family_key', 40)->nullable()->after('slug')->index();
        });

        DB::table('products')->orderBy('id')->select(['id', 'company_id', 'main_category_id', 'name'])->chunkById(500, function ($products) {
            $idsByKey = [];
            foreach ($products as $product) {
                $key = ProductFamily::key($product->company_id, $product->main_category_id, (string) $product->name);
                if ($key !== null) {
                    $idsByKey[$key][] = $product->id;
                }
            }
            foreach ($idsByKey as $key => $ids) {
                DB::table('products')->whereIn('id', $ids)->update(['family_key' => $key]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['family_key']);
            $table->dropColumn('family_key');
        });
    }
};
