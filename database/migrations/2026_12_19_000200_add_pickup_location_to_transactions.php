<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kode gudang ERP tempat pembeli mengambil pesanannya (ambil sendiri, EDK-327; daftar dari GET /api/v1/pickup-locations). */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('pickup_location_code', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('pickup_location_code');
        });
    }
};
