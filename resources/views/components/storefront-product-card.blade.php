@props(['product', 'wishlist' => null])
{{-- Kartu produk toko (versi server). Versi JavaScript-nya: partials/product-card-script. Ubah keduanya bersamaan. --}}
@php
    $url = url('/detail-produk/'.rawurlencode((string) $product['slug']));
    $price = (int) ($product['price'] ?? 0);
    $original = (int) ($product['originalPrice'] ?? $product['origPrice'] ?? 0);
    $unit = (string) ($product['unit'] ?? 'pcs');
    $stock = (int) ($product['stock'] ?? 0);
    $reviews = (int) ($product['reviews'] ?? 0);
    $sold = (int) ($product['sold'] ?? 0);
    $badge = $product['badge'] ?? null;
@endphp
<article {{ $attributes->class('store-product-card') }} data-id="{{ $product['id'] }}">
    <div class="store-product-media">
        <a href="{{ $url }}" class="block h-full" aria-label="{{ __('storefront.view_product', ['product' => $product['name']]) }}">
            <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy" @class(['is-illustration' => !empty($product['isIllustration'])]) />
        </a>
        @if (!empty($product['isIllustration']))<span class="store-product-illustration">{{ __('storefront.illustration_photo') }}</span>@endif
        @if (!empty($product['isFlashSale']) && $original > $price)
            <span class="store-product-badge is-sale">-{{ round((1 - $price / $original) * 100) }}%</span>
        @elseif ($badge === 'new')
            <span class="store-product-badge is-new">{{ __('storefront.new_badge') }}</span>
        @elseif ($badge === 'best')
            <span class="store-product-badge is-best">{{ __('storefront.best_selling_badge') }}</span>
        @endif
        @if ($wishlist)
            <button type="button" onclick="{{ $wishlist }}({{ (int) $product['id'] }})" data-wishlist-btn data-product-id="{{ $product['id'] }}" class="store-wishlist-button" aria-label="{{ __('storefront.add_to_wishlist', ['product' => $product['name']]) }}">
                <svg class="h-4 w-4" fill="{{ !empty($product['isWishlisted']) ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </button>
        @endif
    </div>
    <div class="store-product-body">
        <a href="{{ $url }}" class="store-product-name line-clamp-2">{{ $product['name'] }}</a>
        <p class="store-product-variant truncate">{{ $product['subtitle'] ?? '' }}</p>
        <p class="store-product-price">@if ((int) ($product['priceMax'] ?? 0) > $price)<small>{{ __('storefront.price_from') }}</small> @endif Rp {{ number_format($price, 0, ',', '.') }} <small>/ {{ $unit }}</small></p>
        <p data-stock-info class="mt-1 text-xs text-slate-600">{{ $stock > 0 ? __('storefront.stock', ['count' => number_format($stock, 0, ',', '.')]).' '.$unit : __('storefront.out_of_stock') }}</p>
        @if (!empty($product['storeName']))
            <p class="store-product-seller"><i class="fi fi-rr-building shrink-0 text-[.85rem] leading-none text-blue-800" aria-hidden="true"></i><span>{{ $product['storeName'] }}</span></p>
        @endif
        @if ($reviews > 0 || $sold > 0)
            <div class="store-product-meta">
                @if ($reviews > 0)
                    <span class="store-product-rating"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.7 2.83 5.73 6.32.92-4.58 4.46 1.08 6.3L12 17.14l-5.65 2.97 1.08-6.3-4.58-4.46 6.32-.92L12 2.7Z"/></svg>{{ number_format((float) $product['rating'], 1, ',', '.') }} ({{ number_format($reviews, 0, ',', '.') }})</span>
                @endif
                @if ($sold > 0)<span>{{ __('storefront.sold', ['count' => number_format($sold, 0, ',', '.')]) }}</span>@endif
            </div>
        @endif
    </div>
</article>
