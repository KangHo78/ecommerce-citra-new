<?php

namespace Tests\Feature;

use App\Models\CategoryDetail;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Di dalam satu kategori, pembeli melihat subkategorinya, bukan daftar semua kategori lagi. */
class CategoryPageLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_category_shows_its_subcategories_instead_of_all_categories(): void
    {
        $this->withSession(['locale' => 'id']);
        $fitting = MainCategory::query()->create(['name' => 'FITTING', 'slug' => 'fitting']);
        foreach (['Elbow', 'Reducer'] as $name) {
            $detail = CategoryDetail::query()->create(['main_category_id' => $fitting->id, 'name' => $name, 'slug' => str($name)->slug()->toString()]);
            $product = Product::query()->create(['name' => "{$name} PVC", 'slug' => str($name)->slug().'-pvc', 'status' => 'active', 'main_category_id' => $fitting->id, 'category_detail_id' => $detail->id]);
            ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar'])->id, 'sku' => $name, 'price' => 1000, 'stock' => 5]);
        }

        $this->get(route('frontend.kategori'))->assertOk()->assertSee('id="allCategoriesSection"', false)->assertDontSee('data-testid="subcategories"', false);

        $this->get(route('frontend.kategori', ['parent' => 'fitting']))->assertOk()
            ->assertDontSee('id="allCategoriesSection"', false)
            ->assertSee(e(route('frontend.kategori', ['parent' => 'fitting', 'category' => 'elbow'])), false);

        $html = $this->get(route('frontend.kategori', ['parent' => 'fitting', 'category' => 'elbow']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/category=elbow"\s+aria-current="page"/', $html);
        $this->assertStringContainsString('Elbow PVC', $html);
        $this->assertStringNotContainsString('Reducer PVC', $html);
    }
}
