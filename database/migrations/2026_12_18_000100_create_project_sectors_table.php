<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_sectors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('name_en', 100)->nullable();
            $table->string('slug', 120)->unique();
            $table->string('icon', 60);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        // Seed the sectors that were previously hard-coded on the storefront homepage.
        $now = now();
        $defaults = [
            ['Minyak & Gas', 'Oil & Gas', 'minyak-gas', 'ri-oil-line'],
            ['Pertambangan', 'Mining', 'pertambangan', 'ri-hammer-line'],
            ['Pembangkit Listrik', 'Power Plant', 'pembangkit-listrik', 'ri-flashlight-line'],
            ['Infrastruktur Air', 'Water Infrastructure', 'infrastruktur-air', 'ri-drop-line'],
            ['Jaringan Gas', 'Gas Network', 'jaringan-gas', 'ri-gas-station-line'],
            ['Kimia & Petrokimia', 'Chemical & Petrochemical', 'kimia-petrokimia', 'ri-flask-line'],
            ['Makanan, Minuman & Farmasi', 'Food, Beverage & Pharmaceutical', 'makanan-minuman-farmasi', 'ri-capsule-line'],
            ['Sirkulasi HVAC', 'HVAC Circulation', 'sirkulasi-hvac', 'ri-windy-line'],
            ['Hidran', 'Hydrant', 'hidran', 'ri-fire-line'],
        ];

        DB::table('project_sectors')->insert(collect($defaults)->values()->map(fn (array $row, int $index) => [
            'name' => $row[0],
            'name_en' => $row[1],
            'slug' => $row[2],
            'icon' => $row[3],
            'sort_order' => $index + 1,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('project_sectors');
    }
};
