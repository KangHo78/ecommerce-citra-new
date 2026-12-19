<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProjectSector;
use App\Models\User;
use App\Services\Erp\ErpCatalogSync;
use App\Services\Erp\ErpConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** EDK-325: produk per bidang proyek (industri) dari atribut "Project" ERP, disaring di katalog dan dibuka dari beranda. */
class ProjectSectorProductsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->withoutVite();
        $this->company = Company::query()->where('slug', 'boq')->firstOrFail();
        ErpConnection::save($this->company->id, ['erp_enabled' => true, 'erp_base_url' => 'https://erp.test/api/v1', 'erp_api_key' => 'erpdk_kunci', 'erp_webhook_secret' => 'rahasia',
            'erp_price_level_id' => 2, 'erp_warehouse_codes' => '']);
        Http::fake([
            'erp.test/api/v1/products*' => Http::response(['data' => [
                $this->item(50, 'Flange WN 2 inch', 'Oil & Gas; hidran'),
                $this->item(60, 'Baut hex M10', 'Sirkulasi HVAC'),
                $this->item(70, 'Ring plat', 'Food Grade'),
            ], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 3, 'last_page' => 1]]),
            'erp.test/api/v1/stock*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'last_page' => 1]]),
        ]);
    }

    private function item(int $id, string $name, ?string $project): array
    {
        return ['id' => $id, 'code' => "BRG-{$id}", 'name' => $name, 'category' => 'Fitting', 'base_unit' => 'PCS', 'active' => true, 'weight' => null,
            'attributes' => $project ? [['id' => 9, 'name' => 'Project', 'unit' => null, 'value' => $project]] : [],
            'variants' => [['id' => $id + 1, 'sku' => "SKU-{$id}", 'options' => [], 'base_price' => '10000', 'active' => true, 'prices' => [], 'attributes' => []]]];
    }

    private function sector(string $slug): ProjectSector
    {
        return ProjectSector::query()->where('slug', $slug)->firstOrFail();
    }

    public function test_sync_links_products_to_sectors_by_name_english_name_or_slug(): void
    {
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $flange = Product::query()->where('erp_product_id', 50)->firstOrFail();
        $this->assertEqualsCanonicalizing(['minyak-gas', 'hidran'], $flange->projectSectors->pluck('slug')->all());
        $this->assertSame(['sirkulasi-hvac'], Product::query()->where('erp_product_id', 60)->firstOrFail()->projectSectors->pluck('slug')->all());
        // "Food Grade" belum ada bidangnya: tidak tertaut.
        $this->assertCount(0, Product::query()->where('erp_product_id', 70)->firstOrFail()->projectSectors);
    }

    public function test_catalog_filters_by_sector_and_homepage_opens_the_sector_catalog(): void
    {
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $names = $this->getJson(route('frontend.catalog.products', ['sector' => 'minyak-gas']))->assertOk()->json('data.*.name');
        $this->assertSame(['Flange WN 2 inch'], $names);

        $this->get(route('frontend.kategori', ['sektor' => 'minyak-gas']))->assertOk()
            ->assertSee('data-sector-chip', false)->assertSee('Flange WN 2 inch')->assertDontSee('Baut hex M10');

        // Bidang berproduk = tautan katalog; bidang tanpa produk tetap konsultasi.
        $this->get(route('frontend.index'))->assertOk()
            ->assertSee(route('frontend.kategori', ['sektor' => 'minyak-gas']), false)
            ->assertDontSee(route('frontend.kategori', ['sektor' => 'pertambangan']), false);
    }

    public function test_new_sector_links_existing_products_and_admin_shows_counts(): void
    {
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);
        $admin = User::factory()->create(['role' => 'admin']);

        // Bidang baru yang namanya sama dengan nilai atribut barang langsung menautkan barang itu tanpa sinkron ulang.
        $this->actingAs($admin)->post(route('project-sectors.store'), [
            'name' => 'Food Grade', 'name_en' => '', 'icon' => 'ri-capsule-line', 'sort_order' => 20, 'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame(['Ring plat'], $this->sector('food-grade')->products->pluck('name')->all());

        $this->get(route('project-sectors.index'))->assertOk()->assertSee('Produk');
    }
}
