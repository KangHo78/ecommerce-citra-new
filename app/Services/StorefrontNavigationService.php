<?php

namespace App\Services;

use App\Models\MainCategory;
use Illuminate\Support\Facades\Cache;

class StorefrontNavigationService
{
    private const CACHE_KEY = 'storefront.navigation.categories.v3';

    /**
     * @return array<int, array{key: string, name: string, imageUrl: string, url: string, columns: array<int, array{title: string, items: array<int, array{name: string, url: string}>}>}>
     */
    public function megaCategories(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(6), function (): array {
            return MainCategory::query()
                ->withStorefrontProducts()
                ->with(['categoryDetails' => fn ($query) => $query->withStorefrontProducts()->orderBy('name')])
                ->storefrontOrder()
                ->get()
                ->map(function (MainCategory $parent): array {
                    $image = trim((string) $parent->image);
                    $children = $parent->categoryDetails->values();
                    $chunkSize = max(1, (int) ceil(max(1, $children->count()) / 4));
                    $columns = $children
                        ->chunk($chunkSize)
                        ->take(4)
                        ->map(fn ($chunk): array => [
                            'title' => 'Kategori',
                            'items' => $chunk
                                ->map(fn ($child): array => [
                                    'name' => (string) $child->name,
                                    'url' => route('frontend.kategori', ['category' => $child->slug]),
                                ])
                                ->values()
                                ->all(),
                        ])
                        ->values()
                        ->all();

                    if ($columns === []) {
                        $columns[] = ['title' => 'Kategori', 'items' => []];
                    }

                    return [
                        'key' => (string) $parent->slug,
                        'name' => (string) $parent->name,
                        'imageUrl' => $image === ''
                            ? ''
                            : (preg_match('/^(?:https?:)?\/\//', $image) || str_starts_with($image, 'data:')
                                ? $image
                                : asset('storage/'.ltrim($image, '/'))),
                        'url' => route('frontend.kategori', ['parent' => $parent->slug]),
                        'columns' => $columns,
                    ];
                })
                ->values()
                ->all();
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
