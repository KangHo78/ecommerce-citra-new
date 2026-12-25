{{-- Kartu produk toko (versi JavaScript) untuk beranda, kategori, dan cari. Versi server-nya: x-storefront-product-card. Ubah keduanya bersamaan. --}}
@php
    $cardText = [
        'url' => url('/detail-produk'),
        'viewProduct' => __('storefront.view_product', ['product' => '__VALUE__']),
        'addToWishlist' => __('storefront.add_to_wishlist', ['product' => '__VALUE__']),
        'illustration' => __('storefront.illustration_photo'),
        'newBadge' => __('storefront.new_badge'),
        'bestBadge' => __('storefront.best_selling_badge'),
        'priceFrom' => __('storefront.price_from'),
        'stock' => __('storefront.stock', ['count' => '__VALUE__']),
        'outOfStock' => __('storefront.out_of_stock'),
        'sold' => __('storefront.sold', ['count' => '__VALUE__']),
    ];
@endphp
<script>
    window.storefrontProductCard = (() => {
        const text = @json($cardText);
        const esc = (value) => String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
        const number = (value) => Number(value || 0).toLocaleString('id-ID');
        const fill = (template, value) => template.replaceAll('__VALUE__', String(value));

        /** @param wishlist nama fungsi global untuk tombol wishlist; kosong = tanpa tombol. */
        return (p, { wishlist = '' } = {}) => {
            const url = `${text.url}/${encodeURIComponent(p.slug)}`;
            const price = Number(p.price || 0);
            const original = Number(p.originalPrice ?? p.origPrice ?? 0);
            const unit = esc(p.unit || 'pcs');
            const reviews = Number(p.reviews || 0);
            const sold = Number(p.sold || 0);
            const badge = p.isFlashSale && original > price
                ? `<span class="store-product-badge is-sale">-${Math.round((1 - price / original) * 100)}%</span>`
                : p.badge === 'new' ? `<span class="store-product-badge is-new">${esc(text.newBadge)}</span>`
                : p.badge === 'best' ? `<span class="store-product-badge is-best">${esc(text.bestBadge)}</span>` : '';
            const heart = wishlist ? `<button type="button" onclick="${wishlist}(${Number(p.id)})" data-wishlist-btn data-product-id="${Number(p.id)}" class="store-wishlist-button" aria-label="${esc(fill(text.addToWishlist, p.name))}">
                    <svg class="h-4 w-4" fill="${p.isWishlisted ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                </button>` : '';
            const rating = reviews > 0 ? `<span class="store-product-rating"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.7 2.83 5.73 6.32.92-4.58 4.46 1.08 6.3L12 17.14l-5.65 2.97 1.08-6.3-4.58-4.46 6.32-.92L12 2.7Z"/></svg>${Number(p.rating || 0).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} (${number(reviews)})</span>` : '';
            const soldText = sold > 0 ? `<span>${esc(fill(text.sold, number(sold)))}</span>` : '';

            return `<article class="store-product-card" data-id="${Number(p.id)}">
                <div class="store-product-media">
                    <a href="${url}" class="block h-full" aria-label="${esc(fill(text.viewProduct, p.name))}"><img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy" class="${p.isIllustration ? 'is-illustration' : ''}" /></a>
                    ${p.isIllustration ? `<span class="store-product-illustration">${esc(text.illustration)}</span>` : ''}
                    ${badge}${heart}
                </div>
                <div class="store-product-body">
                    <a href="${url}" class="store-product-name line-clamp-2">${esc(p.name)}</a>
                    <p class="store-product-variant truncate">${esc(p.subtitle)}</p>
                    <p class="store-product-price">${Number(p.priceMax || 0) > price ? `<small>${esc(text.priceFrom)}</small> ` : ''}Rp ${number(price)} <small>/ ${unit}</small></p>
                    <p data-stock-info class="mt-1 text-xs text-slate-600">${Number(p.stock || 0) > 0 ? `${esc(fill(text.stock, number(p.stock)))} ${unit}` : esc(text.outOfStock)}</p>
                    ${p.storeName ? `<p class="store-product-seller"><i class="fi fi-rr-building shrink-0 text-[.85rem] leading-none text-blue-800" aria-hidden="true"></i><span>${esc(p.storeName)}</span></p>` : ''}
                    ${rating || soldText ? `<div class="store-product-meta">${rating}${soldText}</div>` : ''}
                </div>
            </article>`;
        };
    })();
</script>
