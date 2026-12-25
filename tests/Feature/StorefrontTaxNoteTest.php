<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Harga katalog belum termasuk pajak, jadi pembeli harus tahu sebelum checkout. */
class StorefrontTaxNoteTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile-spa.enabled' => true]);
        $this->seed();
        app()->setLocale('id');
        $this->withSession(['locale' => 'id']);
        $this->product = Product::query()->storefrontVisible()->whereNotNull('slug')->whereHas('productVariants')->firstOrFail();
        $this->product->productVariants()->update(['price' => 13000]);
    }

    public function test_product_page_shows_price_before_and_after_tax(): void
    {
        $this->get(route('frontend.detail-produk', $this->product->slug))->assertOk()
            ->assertSee('Belum termasuk PPN 11%')
            ->assertSee('Rp 14.430 termasuk pajak');
        $this->getJson('/api/mobile/v1/products/'.$this->product->slug)->assertOk()->assertJsonPath('data.tax.label', 'Belum termasuk PPN 11%');
    }

    public function test_catalog_pages_mention_tax(): void
    {
        foreach (['/', route('frontend.kategori'), route('frontend.search', ['q' => 'a'])] as $url) {
            $this->get($url)->assertOk()->assertSee('Harga belum termasuk PPN');
        }
    }

    public function test_note_is_hidden_when_no_company_charges_tax(): void
    {
        foreach (Company::query()->pluck('id') as $companyId) {
            CompanySetting::query()->updateOrCreate(['company_id' => $companyId, 'key' => 'tax_enabled'], ['value' => '0']);
        }

        $this->get(route('frontend.detail-produk', $this->product->slug))->assertOk()->assertDontSee('data-testid="product-tax-note"', false);
        $this->get(route('frontend.kategori'))->assertOk()->assertDontSee('data-testid="catalog-tax-note"', false);
        $this->getJson('/api/mobile/v1/products/'.$this->product->slug)->assertOk()->assertJsonPath('data.tax', null);
    }
}
