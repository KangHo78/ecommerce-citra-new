<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\ProductSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    private Product $twoInch;

    private Product $twoAndHalfInch;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mobile-spa.enabled' => true]);
        $this->seed();

        [$this->twoInch, $this->twoAndHalfInch] = Product::query()
            ->storefrontVisible()
            ->whereNotNull('slug')
            ->whereHas('productVariants')
            ->orderBy('id')
            ->take(2)
            ->get()
            ->all();

        // Yang 2-1/2" dibuat lebih baru supaya urutan "terbaru" saja tidak cukup untuk lolos tes.
        $this->twoInch->update(['name' => 'BLIND FLANGE STL A105 #150 RF 2"']);
        $this->twoAndHalfInch->update(['name' => 'BLIND FLANGE STL A105 #150 RF 2-1/2"']);
    }

    public function test_terms_split_words_and_normalize_inch_notation(): void
    {
        $this->assertSame(['blind', 'flange', '2"'], ProductSearch::terms('  Blind  FLANGE 2 inch '));
        $this->assertSame(['flange', '3/4"'], ProductSearch::terms('flange 3/4in'));
        $this->assertSame(['flange', '2"'], ProductSearch::terms('flange 2”'));
        $this->assertSame(['flange', '2"'], ProductSearch::terms("flange 2''"));
        $this->assertSame(['flange', 'in'], ProductSearch::terms('flange in'));
    }

    public function test_everyday_indonesian_terms_find_catalog_terms_on_web_and_mobile(): void
    {
        $this->twoInch->update(['name' => 'XHEX BOLT SS304 M99', 'description' => '']);

        foreach (['baut m99', 'BAUT XHEX', 'xhex bolt'] as $term) {
            $this->getJson(route('frontend.search.suggestions', ['q' => $term]))->assertOk()->assertJsonPath('data.0.name', 'XHEX BOLT SS304 M99');
            $this->getJson('/api/mobile/v1/products?q='.urlencode($term))->assertOk()->assertJsonPath('data.0.slug', $this->twoInch->slug);
            $this->getJson(route('frontend.catalog.products', ['q' => $term, 'view' => 'search', 'sort' => 'relevance']))
                ->assertOk()->assertJsonPath('data.0.name', 'XHEX BOLT SS304 M99');
        }
        $this->getJson(route('frontend.search.suggestions', ['q' => 'flens blind 2']))->assertOk()->assertJsonPath('data.0.name', $this->twoAndHalfInch->name);
        // Padanan tidak melonggarkan kata lain: semua kata tetap wajib cocok.
        $this->getJson(route('frontend.catalog.products', ['q' => 'baut tidakada', 'view' => 'search']))->assertOk()->assertJsonPath('total', 0);
    }

    public function test_empty_search_page_offers_categories_and_whatsapp(): void
    {
        $response = $this->get(route('frontend.search', ['q' => 'barangtidakada']))->assertOk()
            ->assertSee('data-testid="search-empty-categories"', false)
            ->assertSee('data-testid="search-empty-whatsapp"', false);
        $this->assertStringContainsString(rawurlencode('"barangtidakada"'), $response->getContent());
    }

    public function test_web_suggestions_match_words_that_are_not_adjacent(): void
    {
        $names = collect($this->getJson(route('frontend.search.suggestions', ['q' => 'Blind flange 2']))->assertOk()->json('data'))->pluck('name');

        $this->assertSame($this->twoInch->name, $names->first());
        $this->assertTrue($names->contains($this->twoAndHalfInch->name));

        $this->getJson(route('frontend.search.suggestions', ['q' => 'flange blind 2 inch']))
            ->assertOk()
            ->assertJsonPath('data.0.name', $this->twoInch->name);
    }

    public function test_mobile_suggestions_and_product_list_match_words_that_are_not_adjacent(): void
    {
        $this->getJson('/api/mobile/v1/search/suggestions?q='.urlencode('Blind flange 2'))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $this->twoInch->slug);

        $this->getJson('/api/mobile/v1/products?q='.urlencode('flange A105 2"'))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $this->twoInch->slug);
    }

    public function test_search_page_matches_words_that_are_not_adjacent(): void
    {
        // Hasil dikirim ke halaman sebagai data JSON (@json), jadi bandingkan dengan bentuk JSON-nya.
        $asJson = fn (string $name): string => trim(json_encode($name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), '"');

        $this->get(route('frontend.search', ['q' => 'Blind flange 2']))
            ->assertOk()
            ->assertSeeInOrder([$asJson($this->twoInch->name), $asJson($this->twoAndHalfInch->name)], false);
    }

    public function test_every_word_must_match(): void
    {
        $this->getJson(route('frontend.search.suggestions', ['q' => 'blind flange zzqxw']))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
