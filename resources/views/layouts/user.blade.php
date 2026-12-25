<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

    <head>
        @php
            $seoTitle = trim($__env->yieldContent('title', $appStoreName ?? config('app.name')));
            $seoDescription = trim($__env->yieldContent('meta_description', $appStoreSettings['seo_home_description'] ?? __('storefront.online_shopping_description')));
            $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
            $seoImage = trim($__env->yieldContent('og_image', $appStoreSettings['seo_default_image_url'] ?: ($appStoreLogoUrl ?? '')));
            $privatePage = request()->routeIs(
                'frontend.search',
                'frontend.cart*',
                'frontend.checkout*',
                'frontend.profil*',
                'frontend.wishlist*',
                'frontend.notifications*',
                'frontend.order-tracking*'
            );
            $seoRobots = trim($__env->yieldContent('robots', $privatePage ? 'noindex, follow' : 'index, follow, max-image-preview:large'));
            $showMobileTaskNavigation = request()->routeIs(
                'frontend.index',
                'frontend.kategori',
                'frontend.flash-sale',
                'frontend.profil'
            );
            $mobileChatOffset = request()->routeIs('frontend.detail-produk')
                ? '132px'
                : (request()->routeIs('frontend.cart', 'frontend.checkout*') ? '104px' : ($showMobileTaskNavigation ? '86px' : '16px'));
        @endphp
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        @include('partials.pwa-meta')
        <title>{{ $seoTitle }}</title>
        <meta name="description" content="{{ $seoDescription }}" />
        <meta name="robots" content="{{ $seoRobots }}" />
        <link rel="canonical" href="{{ $seoCanonical }}" />
        <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'id_ID' }}" />
        <meta property="og:type" content="@yield('og_type', 'website')" />
        <meta property="og:site_name" content="{{ $appStoreName ?? config('app.name') }}" />
        <meta property="og:title" content="{{ $seoTitle }}" />
        <meta property="og:description" content="{{ $seoDescription }}" />
        <meta property="og:url" content="{{ $seoCanonical }}" />
        @if ($seoImage !== '')
            <meta property="og:image" content="{{ $seoImage }}" />
            <meta name="twitter:card" content="summary_large_image" />
            <meta name="twitter:image" content="{{ $seoImage }}" />
        @else
            <meta name="twitter:card" content="summary" />
        @endif
        <meta name="twitter:title" content="{{ $seoTitle }}" />
        <meta name="twitter:description" content="{{ $seoDescription }}" />
        @if (!empty($appStoreSettings['google_site_verification']))
            <meta name="google-site-verification" content="{{ $appStoreSettings['google_site_verification'] }}" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @yield('style')
        @stack('structured_data')
        @unless (\App\Support\StockTracking::enabled())
            <style>.stock-hidden [data-stock-info] { display: none !important; }</style>
        @endunless
    </head>

    <body class="storefront @yield('body_class', 'bg-stone-50 text-slate-800') {{ \App\Support\StockTracking::enabled() ? '' : 'stock-hidden' }} {{ $showMobileTaskNavigation ? 'ec-has-bottom-nav pb-20 md:pb-0' : '' }}">
        <div class="min-h-screen">
            @yield('content')
        </div>
        @include('partials.footer-user')
        <x-storefront-ai-chat :mobile-chat-offset="$mobileChatOffset" />

        <div id="ecToastRegion" class="ec-toast-region" aria-live="polite" aria-atomic="true"></div>

        @if ($showMobileTaskNavigation)
            <!-- Mobile task navigation -->
            @php
                $mobileCartCount = (int) ($customerNavigation['cartCount'] ?? 0);
                $navIsHome     = request()->routeIs('frontend.index');
                $navIsKategori = request()->routeIs('frontend.kategori');
                $navIsPromo    = request()->routeIs('frontend.flash-sale');
                $navIsCart     = request()->routeIs('frontend.cart');
                $navIsAkun     = request()->routeIs('frontend.profil');
            @endphp
            <nav class="ec-bottom-nav md:hidden" aria-label="{{ __('storefront.quick_navigation') }}">
                <div class="ec-bottom-nav-track">

                {{-- Home --}}
                <a href="{{ route('frontend.index') }}"
                    class="ec-bottom-link" @if($navIsHome) aria-current="page" @endif>
                    <i class="fi fi-rr-home text-[1.1rem] leading-none flex-shrink-0"></i>
                    <span class="ec-bottom-label">{{ __('storefront.home') }}</span>
                </a>

                {{-- Kategori --}}
                <a href="{{ route('frontend.kategori') }}"
                    class="ec-bottom-link" @if($navIsKategori) aria-current="page" @endif>
                    <i class="fi fi-rr-apps text-[1.1rem] leading-none flex-shrink-0"></i>
                    <span class="ec-bottom-label">{{ __('storefront.categories') }}</span>
                </a>

                {{-- Promo --}}
                <a href="{{ route('frontend.flash-sale') }}"
                    class="ec-bottom-link" @if($navIsPromo) aria-current="page" @endif>
                    <i class="fi fi-rr-bolt text-[1.1rem] leading-none flex-shrink-0"></i>
                    <span class="ec-bottom-label">{{ __('storefront.promotion') }}</span>
                </a>

                {{-- Keranjang --}}
                <a href="{{ route('frontend.cart') }}"
                    class="ec-bottom-link relative" @if($navIsCart) aria-current="page" @endif>
                    <span class="relative flex-shrink-0">
                        <i class="fi fi-rr-shopping-cart text-[1.1rem] leading-none"></i>
                        <span id="mobileCartBadge" class="absolute -right-2 -top-2 grid min-h-4 min-w-4 place-items-center rounded-full bg-orange-600 px-1 text-[9px] font-bold text-white" @if($mobileCartCount <= 0) hidden @endif>{{ $mobileCartCount > 99 ? '99+' : $mobileCartCount }}</span>
                    </span>
                    <span class="ec-bottom-label">{{ __('storefront.cart') }}</span>
                </a>

                {{-- Akun --}}
                <a href="{{ route('frontend.profil') }}"
                    class="ec-bottom-link" @if($navIsAkun) aria-current="page" @endif>
                    <i class="fi fi-rr-user text-[1.1rem] leading-none flex-shrink-0"></i>
                    <span class="ec-bottom-label">{{ __('storefront.account') }}</span>
                </a>

                </div>
            </nav>
        @endif

        @include('partials.file-dropzone')
        @yield('script')
    </body>

</html>
