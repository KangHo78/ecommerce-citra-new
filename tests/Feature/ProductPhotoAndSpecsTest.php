<?php

namespace Tests\Feature;

use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Variant;
use App\Support\ProductNameSpecs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Barang ERP sering tanpa foto dan atribut: pakai foto pengganti yang ditandai jelas dan data yang tertulis di nama. */
class ProductPhotoAndSpecsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile-spa.enabled' => true]);
        $this->withSession(['locale' => 'id']);
    }

    private function product(string $name, ?string $image = null, ?string $categoryImage = null): Product
    {
        $category = MainCategory::query()->firstOrCreate(['slug' => 'flange'], ['name' => 'FLANGE', 'image' => $categoryImage]);
        $product = Product::query()->create(['name' => $name, 'slug' => str($name)->slug().'-'.uniqid(), 'status' => 'active', 'main_category_id' => $category->id]);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'SKU-'.$product->id, 'price' => 1000, 'stock' => 5, 'image' => $image]);

        return $product;
    }

    private function card(string $name): array
    {
        return collect($this->getJson(route('frontend.catalog.products', ['q' => $name, 'view' => 'search']))->assertOk()->json('data'))->first();
    }

    public function test_photo_of_another_size_is_used_and_marked_as_illustration(): void
    {
        $this->product('BLIND FLANGE JIS 10K 2"', 'products/flange.webp', 'categories/flange.webp');
        $other = $this->product('BLIND FLANGE JIS 10K 3"');

        $card = $this->card('flange 3"');
        $this->assertStringEndsWith('products/flange.webp', $card['image']);
        $this->assertTrue($card['isIllustration']);
        $this->assertFalse($this->card('flange 2"')['isIllustration']);

        $this->get(route('frontend.detail-produk', $other->slug))->assertOk()->assertSee('Foto ilustrasi. Bentuk dan ukuran barang bisa berbeda.');
        $mobile = $this->getJson('/api/mobile/v1/products/'.$other->slug)->assertOk()->assertJsonPath('data.is_illustration', true)->json('data.image');
        $this->assertStringEndsWith('products/flange.webp', $mobile);
    }

    public function test_category_image_then_placeholder(): void
    {
        $this->product('GASKET RUBBER', null, 'categories/flange.webp');
        $this->assertStringEndsWith('categories/flange.webp', $this->card('gasket')['image']);

        MainCategory::query()->update(['image' => null]);
        $card = $this->card('gasket');
        $this->assertStringEndsWith('product-placeholder.svg', $card['image']);
        $this->assertFalse($card['isIllustration']);
    }

    public function test_technical_data_is_read_from_the_name_without_guessing(): void
    {
        $specs = fn (string $name) => collect(ProductNameSpecs::parse($name))->pluck('value', 'key')->all();

        $this->assertSame(['size' => '2"', 'material' => 'A182-F304', 'standard' => 'ANSI', 'pressure' => '#150'], $specs('BLIND FLANGE ANSI #150 A182-F304 BLRF 2"'));
        $this->assertSame(['size' => '1-1/2"', 'material' => 'SS304', 'schedule' => 'SCH40', 'connection' => 'Las tumpul (BW)'], $specs('CAP SS304 SCH40 WELDED  1-1/2" BW'));
        $this->assertSame(['size' => '3"', 'standard' => 'JIS', 'pressure' => '10K', 'material' => 'SS400'], collect($specs('FLANGE JIS 10K CS SS400 FF 3"'))->only(['size', 'standard', 'pressure', 'material'])->sortKeysUsing(fn ($a, $b) => array_search($a, ['size', 'standard', 'pressure', 'material']) <=> array_search($b, ['size', 'standard', 'pressure', 'material']))->all());
        $this->assertSame([], $specs('SWAY BRACE FITTING'));

        $product = $this->product('BLIND FLANGE ANSI #150 A182-F304 BLRF 2"');
        $this->get(route('frontend.detail-produk', $product->slug))->assertOk()->assertSee('Kelas tekanan')->assertSee('#150')->assertDontSee('0 terjual');
        $this->getJson('/api/mobile/v1/products/'.$product->slug)->assertOk()->assertJsonPath('data.name_specs.1', ['label' => 'Material', 'value' => 'A182-F304']);
    }

    public function test_availability_note_only_when_stock_is_not_tracked(): void
    {
        $product = $this->product('BLIND FLANGE 2"');
        $this->get(route('frontend.detail-produk', $product->slug))->assertOk()->assertDontSee('data-testid="product-availability"', false);

        config(['storefront.stock_tracking' => false]);
        $this->get(route('frontend.detail-produk', $product->slug))->assertOk()->assertSee('Stok dikonfirmasi tim kami setelah pesanan masuk.');
    }
}
