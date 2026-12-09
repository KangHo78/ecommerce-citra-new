<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Katalog toko disaring/diurutkan di database (StorefrontCatalog): indeks untuk status produk dan data terjual per produk. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('products', 'products_status_id_index')) {
            Schema::table('products', fn (Blueprint $table) => $table->index(['status', 'id']));
        }
        if (! Schema::hasIndex('transaction_details', 'transaction_details_product_id_index')) {
            Schema::table('transaction_details', fn (Blueprint $table) => $table->index('product_id'));
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropIndex(['status', 'id']));
        Schema::table('transaction_details', fn (Blueprint $table) => $table->dropIndex(['product_id']));
    }
};
