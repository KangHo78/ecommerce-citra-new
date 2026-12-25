<?php

namespace Tests\Feature;

use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Variant;
use App\Support\ProductFamily;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Barang yang hanya beda ukuran tampil sebagai satu jenis dengan pilihan ukuran. */
class ProductFamilyTest extends TestCase
{
    use RefreshDatabase;

    private MainCategory $fitting;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile-spa.enabled' => true]);
        $this->withSession(['locale' => 'id']);
        $this->fitting = MainCategory::query()->create(['name' => 'FITTING', 'slug' => 'fitting']);
    }

    private function product(string $name, int $price = 1000, array $attributes = []): Product
    {
        $product = Product::query()->create(['name' => $name, 'slug' => str($name)->slug().'-'.uniqid(), 'status' => 'active', 'main_category_id' => $this->fitting->id, ...$attributes]);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'SKU-'.$product->id, 'price' => $price, 'stock' => 50]);

        return $product;
    }

    /** Nama asli dari katalog BOQ. */
    public static function names(): array
    {
        return [
            ['ELBOW 90 AW PVC 3"', 'ELBOW 90 AW PVC', '3"'],
            ['ELBOW 90 CL3000 SS316 1-1/2" SW', 'ELBOW 90 CL3000 SS316 SW', '1-1/2"'],
            ['REDUCER ECC A234 SCH40 1-1/2"X3/4" BW', 'REDUCER ECC A234 SCH40 BW', '1-1/2" x 3/4"'],
            ['GATE VALVE SCR BZ KITZ 150# E SIZE 2"', 'GATE VALVE SCR BZ KITZ 150# E', '2"'],
            ['BLIND FLANGE ANSI #150 A182-F304 BLRF 1"', 'BLIND FLANGE ANSI #150 A182-F304 BLRF', '1"'],
            ['BLIND FLANGE ANSI #150 A182-F304 BLRF', 'BLIND FLANGE ANSI #150 A182-F304 BLRF', ''],
            ['FLANGE JIS 10K A182-F316 FF STD 2-1/2"', 'FLANGE JIS 10K A182-F316 FF STD', '2-1/2"'],
            ['HEAVY HEX NUT ASTM A194-2H M12', 'HEAVY HEX NUT ASTM A194-2H', 'M12'],
            ['HOSE CLAMP TW 1-1/2', 'HOSE CLAMP TW', '1-1/2'],
            ['GASKET RUBBER ANSI #150 THK5MM 4"', 'GASKET RUBBER ANSI #150 THK5MM', '4"'],
            ['CHECK VALVE FL CI KITZ 10K FCO SIZE 8"', 'CHECK VALVE FL CI KITZ 10K FCO', '8"'],
            ['PIPE GALVANIZED 1"X3.2MMX6000MM', 'PIPE GALVANIZED', '1" x 3.2MM x 6000MM'],
            ['PLUG CL10000 SS316 1/2" NPT', 'PLUG CL10000 SS316 NPT', '1/2"'],
        ];
    }

    #[DataProvider('names')]
    public function test_size_is_separated_from_the_name_without_touching_ratings(string $name, string $family, string $size): void
    {
        $this->assertSame(['name' => $family, 'size' => $size], ProductFamily::parse($name));
    }

    public function test_catalog_shows_one_card_per_family_with_size_range_and_lowest_price(): void
    {
        $this->product('ELBOW 90 AW PVC 3"', 9000);
        $this->product('ELBOW 90 AW PVC 1/2"', 3000);
        $this->product('ELBOW 90 AW PVC 1-1/2"', 5000);
        $this->product('ELBOW 45 AW PVC 1"', 4000);

        $json = $this->getJson(route('frontend.catalog.products', ['sort' => 'cheap']))->assertOk()->assertJsonPath('total', 2)->json('data');
        $this->assertSame(['ELBOW 90 AW PVC', 'ELBOW 45 AW PVC 1"'], array_column($json, 'name'));
        $this->assertSame([3000, 9000, 3], [$json[0]['price'], $json[0]['priceMax'], $json[0]['sizeCount']]);
        $this->assertSame('3 ukuran: 1/2" - 3"', $json[0]['subtitle']);

        $mobile = collect($this->getJson('/api/mobile/v1/products?sort=price_asc')->assertOk()->assertJsonPath('meta.total', 2)->json('data'));
        $this->assertSame(['ELBOW 90 AW PVC', 3000, 3], [$mobile[0]['name'], $mobile[0]['price_min'], $mobile[0]['size_count']]);
        $this->assertSame(2, $this->getJson('/api/mobile/v1/categories')->assertOk()->json('data.0.products_count'));
    }

    public function test_search_for_one_size_shows_that_exact_size(): void
    {
        foreach (['1/2"' => 3000, '2"' => 6000, '3"' => 9000] as $size => $price) {
            $this->product('ELBOW 90 AW PVC '.$size, $price);
        }

        $this->getJson(route('frontend.catalog.products', ['q' => 'elbow 2 inch', 'view' => 'search', 'sort' => 'relevance']))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.price', 6000)
            ->assertJsonPath('data.0.name', 'ELBOW 90 AW PVC 2"')->assertJsonPath('data.0.subtitle', '2 ukuran lain tersedia');
        $this->getJson('/api/mobile/v1/products?q='.urlencode('elbow 2"'))->assertOk()->assertJsonPath('data.0.name', 'ELBOW 90 AW PVC 2"');
    }

    public function test_product_page_lists_sizes_in_order_and_ignores_inactive_or_other_products(): void
    {
        $current = $this->product('ELBOW 90 AW PVC 2"', 6000);
        $this->product('ELBOW 90 AW PVC 1/2"', 3000);
        $this->product('ELBOW 90 AW PVC 1-1/2"', 5000);
        $this->product('ELBOW 90 AW PVC 4"', 1, ['status' => 'inactive']);
        $this->product('ELBOW 45 AW PVC 3"', 1);

        $response = $this->get(route('frontend.detail-produk', $current->slug))->assertOk()->assertSee('data-testid="product-sizes"', false);
        $sizes = $response->viewData('productData')['sizes'];
        $this->assertSame(['1/2"', '1-1/2"', '2"'], array_column($sizes, 'size'));
        $this->assertSame([false, false, true], array_column($sizes, 'is_current'));
        $this->assertNotContains($current->family_key, collect($response->viewData('relatedProductsJson'))->pluck('id')->map(fn ($id) => Product::find($id)->family_key));

        $this->assertSame(['1/2"', '1-1/2"', '2"'], array_column($this->getJson('/api/mobile/v1/products/'.$current->slug)->assertOk()->json('data.sizes'), 'size'));
    }

    public function test_product_without_other_sizes_has_no_size_table(): void
    {
        $product = $this->product('ELBOW 45 AW PVC 1"');

        $this->get(route('frontend.detail-produk', $product->slug))->assertOk()->assertDontSee('data-testid="product-sizes"', false);
    }

    public function test_family_follows_renames(): void
    {
        $product = $this->product('ELBOW 90 AW PVC 3"');
        $other = $this->product('ELBOW 90 AW PVC 4"');
        $this->assertSame($product->family_key, $other->family_key);

        $other->update(['name' => 'ELBOW 90 AW PVC']);
        $this->assertNull($other->fresh()->family_key);
    }
}
