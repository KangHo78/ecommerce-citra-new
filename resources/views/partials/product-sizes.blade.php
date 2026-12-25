{{-- Tabel ukuran untuk barang sejenis. $sizes dari ProductFamilyService::sizes(). Isi jumlah di beberapa ukuran, lalu masukkan sekaligus. --}}
<section class="product-sizes" aria-labelledby="productSizesTitle" data-testid="product-sizes">
    <div class="flex items-baseline justify-between gap-3">
        <h2 id="productSizesTitle" class="text-sm font-bold text-slate-900">{{ __('storefront.sizes.title') }}</h2>
        <span class="text-xs text-slate-600">{{ __('storefront.sizes.count', ['count' => count($sizes)]) }}</span>
    </div>
    <div class="product-sizes-scroll" tabindex="0" role="region" aria-labelledby="productSizesTitle">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('storefront.sizes.size') }}</th>
                    <th scope="col" class="text-right">{{ __('storefront.sizes.price') }}</th>
                    <th scope="col" class="text-right">{{ __('storefront.quantity') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sizes as $size)
                    <tr @if ($size['is_current']) aria-current="true" @endif>
                        <th scope="row">
                            @if ($size['is_current'])
                                {{ $size['size'] }}
                            @else
                                <a href="{{ route('frontend.detail-produk', ['slug' => $size['slug']]) }}">{{ $size['size'] }}</a>
                            @endif
                            <small>{{ $size['sku'] }}</small>
                        </th>
                        <td class="text-right">{{ $size['price'] > 0 ? 'Rp '.number_format($size['price'], 0, ',', '.') : '-' }}</td>
                        <td class="text-right">
                            @if ($size['available'] && $size['price'] > 0)
                                <input type="number" min="0" max="{{ $size['stock'] }}" step="1" inputmode="numeric" placeholder="0" data-size-qty="{{ $size['variant_id'] }}" data-size-price="{{ $size['price'] }}"
                                    aria-label="{{ __('storefront.sizes.quantity_for', ['size' => $size['size']]) }}">
                            @else
                                <span class="text-xs text-slate-500">{{ __('storefront.out_of_stock') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="product-sizes-action">
        <p id="productSizesSummary" aria-live="polite">{{ __('storefront.sizes.hint') }}</p>
        <button type="button" id="productSizesSubmit" class="ec-btn ec-btn-outline" disabled>{{ __('storefront.sizes.add') }}</button>
    </div>
</section>
