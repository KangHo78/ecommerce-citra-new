<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Produk per bidang proyek (industri). Diisi otomatis dari atribut "Project" barang (lihat ProjectSectorLinks). */
    public function up(): void
    {
        Schema::create('product_project_sector', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_sector_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'project_sector_id']);
            $table->index('project_sector_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_project_sector');
    }
};
