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

    <body class="@yield('body_class', 'bg-stone-50 text-slate-800') {{ \App\Support\StockTracking::enabled() ? '' : 'stock-hidden' }} {{ $showMobileTaskNavigation ? 'ec-has-bottom-nav pb-20 md:pb-0' : '' }}">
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

        <!-- WhatsApp Floating Button -->
        @if (!empty($appStoreSettings['social_whatsapp']))
            <a href="{{ $appStoreSettings['social_whatsapp'] }}" target="_blank" rel="noopener noreferrer"
                class="ec-chat hidden md:flex fixed bottom-6 left-6 items-center justify-center w-14 h-14 bg-green-700 hover:bg-green-800 active:scale-95 text-white rounded-xl shadow-lg transition-all duration-200"
                aria-label="{{ __('storefront.whatsapp_consultation') }}">
                <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
            </a>
        @endif

        @include('partials.file-dropzone')
        @yield('script')
    </body>

</html>
