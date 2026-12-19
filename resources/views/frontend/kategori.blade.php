@extends('layouts.user')

@section('title', ($selectedLabel ?? __('storefront.product_categories')) . ' - ' . ($appStoreName ?? config('app.name')))
@section('meta_description', __('storefront.catalog_intro'))
@section('canonical', route('frontend.kategori'))

@section('style')
    <style>
        * {
            font-family: 'Inter Variable', Inter, sans-serif;
        }

        .card-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }

        .badge-new {
            background: linear-gradient(135deg, var(--ec-primary-600), var(--ec-primary-800));
        }

        .badge-promo {
            background: linear-gradient(135deg, var(--ec-secondary-500), var(--ec-secondary-700));
        }

        .sidebar-item {
            transition: all 0.2s;
        }

        .sidebar-item.active {
            background: var(--ec-primary-100);
            color: var(--ec-primary-700);
            border-right: 3px solid var(--ec-secondary-500);
        }

        .toast {
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 3px;
        }

        .nav-link {
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--ec-secondary-500);
            transition: width 0.3s;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .search-dropdown {
            display: none;
        }

        .search-wrapper:focus-within .search-dropdown {
            display: block;
        }

        .filter-drawer-handle {
            width: 40px;
            height: 5px;
            background: #cbd5e1;
            border-radius: 9999px;
            margin: 0 auto 16px;
            cursor: grab;
            touch-action: none;
        }

        .filter-drawer-handle:active {
            cursor: grabbing;
        }

        .filter-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            background: var(--ec-primary-100);
            color: var(--ec-primary-700);
        }

        .flat-filter-panel {
            background: transparent;
            border: 0;
            border-radius: 0;
            box-shadow: none;
            padding: 0;
        }

        .flat-filter-title {
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .flat-filter-section {
            padding: 1.125rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .flat-filter-panel input[type="checkbox"] {
            width: 16px;
            height: 16px;
            border-radius: 2px;
        }

        .visual-finder-area {
            position: absolute;
            border: 2px solid transparent;
            border-radius: .55rem;
            background: transparent;
            cursor: pointer;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }

        .visual-finder-area:hover,
        .visual-finder-area:focus-visible,
        .visual-finder-area.is-active {
            border-color: #f97316;
            background: rgb(249 115 22 / .18);
            box-shadow: 0 0 0 3px rgb(255 255 255 / .8), 0 10px 24px rgb(15 23 42 / .18);
            outline: none;
        }

        .visual-finder-area span {
            position: absolute;
            left: 50%;
            bottom: calc(100% + .4rem);
            z-index: 2;
            max-width: 10rem;
            transform: translate(-50%, .25rem);
            border-radius: 999px;
            background: #0f172a;
            padding: .35rem .65rem;
            color: #fff;
            font-size: .68rem;
            font-weight: 700;
            line-height: 1.2;
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease, transform .18s ease;
            white-space: nowrap;
        }

        .visual-finder-area:hover span,
        .visual-finder-area:focus-visible span,
        .visual-finder-area.is-active span {
            opacity: 1;
            transform: translate(-50%, 0);
        }

        @media (max-width: 1023px) {
            #filterSidebar.mobile-filter-drawer {
                position: fixed;
                inset: 0;
                z-index: 60;
                display: flex;
                align-items: flex-end;
                background: rgba(15, 23, 42, 0);
                opacity: 0;
                transition: background 0.28s ease, opacity 0.28s ease;
            }

            #filterSidebar.mobile-filter-drawer:not(.mobile-filter-open) {
                pointer-events: none;
            }

            #filterSidebar.mobile-filter-drawer.mobile-filter-open {
                background: rgba(15, 23, 42, 0.4);
                opacity: 1;
                pointer-events: auto;
            }

            #filterPanel.mobile-filter-panel {
                width: 100%;
                max-height: 85vh;
                overflow-y: auto;
                overscroll-behavior: contain;
                border: 0;
                border-radius: 24px 24px 0 0;
                background: #fff;
                padding: 1.25rem;
                box-shadow: 0 -16px 40px rgb(15 23 42 / 0.14);
                position: relative;
                top: auto;
                transform: translateY(calc(100% + 24px));
                transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
                will-change: transform;
            }

            #filterSidebar.mobile-filter-open #filterPanel.mobile-filter-panel {
                transform: translateY(0);
            }
        }
    </style>
@endsection
@section('content')
    <!-- Toast -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 hidden">
        <div class="flex items-center gap-3 bg-slate-800 text-white px-5 py-3 rounded-xl shadow-xl text-sm font-semibold">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12" />
            </svg>
            <span id="toast-msg">{{ __('storefront.success') }}</span>
        </div>
    </div>

    <!-- NAVBAR -->
    @include('partials.navbar-user')

    <!-- BREADCRUMB -->
    <div class="bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3">
            <nav class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('frontend.index') }}" class="hover:text-blue-600 transition-colors">{{ __('storefront.home') }}</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span id="breadcrumb-cat" class="text-slate-800 font-medium">{{ $selectedLabel ?? __('storefront.all_categories') }}</span>
            </nav>
        </div>
    </div>

    <!-- HERO KATEGORI -->
    <div class="ec-page-hero py-8">
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
            <h1 class="text-2xl md:text-3xl font-bold mb-2" id="pageTitle">{{ $selectedLabel ?? __('storefront.all_categories') }}</h1>
            <p class="ec-page-hero-copy text-sm">{{ __('storefront.catalog_intro') }}</p>
            @if (! empty($selectedSector))
                <a href="{{ route('frontend.kategori') }}" data-sector-chip
                    class="mt-3 inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur-sm transition hover:bg-white/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="{{ __('storefront.industry_filter_clear') }}">
                    <span>{{ __('storefront.industry_filter') }}: {{ $selectedSector['name'] }}</span>
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </a>
            @endif
            <!-- Search Mobile -->
            <form action="{{ route('frontend.search') }}" method="GET"
                class="mt-4 md:hidden flex items-center bg-white/15 border border-white/30 rounded-xl overflow-hidden backdrop-blur-sm">
                <input type="text" id="mobileSearchInput" name="q" placeholder="{{ __('storefront.search_products') }}..."
                    class="flex-1 px-4 py-2.5 text-sm outline-none bg-white/95 text-slate-800" />
                <button type="submit" class="w-14 h-full text-white flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <!-- CATEGORY GRID (All Categories) -->
    <div id="allCategoriesSection" class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 pb-4">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <div class="ec-section-marker"></div>
                <h2 class="text-base font-bold text-slate-800">{{ __('storefront.all_categories') }}</h2>
            </div>
            <span class="text-xs text-slate-400">{{ __('storefront.available_categories', ['count' => collect($categoryTree ?? [])->count()]) }}</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 mb-6">
            @foreach (($categoryTree ?? collect()) as $mainCategory)
                @php
                    $mainCategoryImage = trim((string) ($mainCategory->image ?? ''));
                    $mainCategoryImageUrl =
                        $mainCategoryImage !== '' &&
                        (str_starts_with($mainCategoryImage, 'http://') ||
                            str_starts_with($mainCategoryImage, 'https://') ||
                            str_starts_with($mainCategoryImage, '//') ||
                            str_starts_with($mainCategoryImage, 'data:'))
                            ? $mainCategoryImage
                            : ($mainCategoryImage !== '' ? asset('storage/' . ltrim($mainCategoryImage, '/')) : '');
                @endphp
                <button onclick="selectCategory('{{ $mainCategory->slug }}', '{{ $mainCategory->name }}')"
                    class="cat-card group relative flex items-center gap-3 bg-white rounded-2xl px-4 py-3.5 border border-slate-100 shadow-sm hover:shadow-md hover:border-blue-200 hover:bg-gradient-to-r hover:from-blue-50/60 hover:to-indigo-50/40 transition-all duration-300 text-left overflow-hidden">
                    <!-- Decorative corner -->
                    <div class="absolute top-0 right-0 w-12 h-12 bg-blue-100/50 rounded-bl-full opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>

                    <!-- Image -->
                    <div class="relative shrink-0 w-14 h-14 rounded-xl overflow-hidden shadow-sm group-hover:shadow-md group-hover:scale-[1.06] transition-all duration-300">
                        @if ($mainCategoryImageUrl !== '')
                            <img src="{{ $mainCategoryImageUrl }}" alt="{{ $mainCategory->name }}"
                                class="w-full h-full object-cover" />
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center">
                                <i class="ri-folder-2-line text-2xl text-blue-500"></i>
                            </div>
                        @endif
                    </div>

                    <!-- Text -->
                    <div class="flex-1 min-w-0 relative z-10">
                        <p class="text-sm font-bold text-slate-800 group-hover:text-blue-700 transition-colors truncate leading-tight">{{ $mainCategory->name }}</p>
                    </div>

                    <!-- Arrow -->
                    <i class="ri-arrow-right-s-line text-lg text-slate-300 group-hover:text-blue-500 group-hover:translate-x-0.5 transition-all duration-300 relative z-10 shrink-0"></i>
                </button>
            @endforeach
        </div>
    </div>

    @php
        $initialVisualCategory = null;
    @endphp
    @if ($selectedParent?->diagram_image && $selectedParent->diagramAreas->isNotEmpty())
        @php
            $visualFinderImage = trim((string) $selectedParent->diagram_image);
            $visualFinderImageUrl = str_starts_with($visualFinderImage, 'http://')
                || str_starts_with($visualFinderImage, 'https://')
                || str_starts_with($visualFinderImage, '//')
                || str_starts_with($visualFinderImage, 'data:')
                    ? $visualFinderImage
                    : asset('storage/'.ltrim($visualFinderImage, '/'));
            $visualFinderCategories = $selectedParent->diagramAreas
                ->pluck('categoryDetail')
                ->filter()
                ->unique('id')
                ->values();
            $initialVisualCategory = $visualFinderCategories->first();
        @endphp
        <section id="visualProductFinder" class="mx-auto max-w-7xl px-4 pb-8 sm:px-6" data-testid="visual-product-finder">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-4 sm:px-5">
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-600">Visual Product Finder</p>
                    <div class="mt-1 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Pilih komponen pada drawing {{ $selectedParent->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Arahkan kursor lalu klik bagian yang Anda butuhkan untuk melihat produknya.</p>
                        </div>
                    </div>
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1" aria-label="Komponen pada drawing">
                        @foreach ($visualFinderCategories as $category)
                            <button type="button" data-visual-category="{{ $category->slug }}"
                                onclick="activateVisualCategory('{{ $category->slug }}', '{{ addslashes($category->name) }}')"
                                class="visual-finder-tab shrink-0 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-blue-500 hover:text-blue-600">
                                {{ $category->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div class="relative overflow-hidden bg-slate-100">
                        <img src="{{ $visualFinderImageUrl }}" alt="Drawing interaktif kategori {{ $selectedParent->name }}"
                            class="block h-auto w-full" loading="eager">
                        @foreach ($selectedParent->diagramAreas as $area)
                            @continue(! $area->categoryDetail)
                            <button type="button" class="visual-finder-area"
                                data-visual-area="{{ $area->categoryDetail->slug }}"
                                onclick="activateVisualCategory('{{ $area->categoryDetail->slug }}', '{{ addslashes($area->categoryDetail->name) }}')"
                                style="left:{{ $area->x_percent }}%;top:{{ $area->y_percent }}%;width:{{ $area->width_percent }}%;height:{{ $area->height_percent }}%;"
                                aria-label="Tampilkan produk {{ $area->categoryDetail->name }}">
                                <span>{{ $area->categoryDetail->name }}</span>
                            </button>
                        @endforeach
                    </div>

                    <aside class="border-t border-slate-200 bg-white p-4 lg:border-l lg:border-t-0" aria-live="polite">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[.14em] text-slate-400">Produk terpilih</p>
                                <h3 id="visualFinderTitle" class="mt-1 text-base font-bold text-slate-900">{{ $initialVisualCategory?->name }}</h3>
                            </div>
                            <a id="visualFinderAllLink" href="{{ $initialVisualCategory ? route('frontend.kategori', ['parent' => $selectedParent->slug, 'category' => $initialVisualCategory->slug]) : '#' }}"
                                class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                        </div>
                        <div id="visualFinderProducts" class="mt-3 grid gap-2"></div>
                    </aside>
                </div>
            </div>
        </section>
    @endif

    <!-- MAIN CONTENT: SIDEBAR + PRODUCTS -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pb-10">
        <div id="activeFilters" class="hidden flex flex-wrap gap-2 mb-4"></div>
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- SIDEBAR -->
            <aside id="filterSidebar" class="hidden lg:block lg:w-64 flex-shrink-0">
                <div id="filterPanel" class="flat-filter-panel sticky top-20 flex max-h-[calc(100vh-6rem)] flex-col">
                    <div id="filterDrawerHandle" class="filter-drawer-handle lg:hidden"></div>
                    <div class="flat-filter-title flex flex-shrink-0 items-center justify-between">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-950">{{ __('storefront.filter') }}</h3>
                        <div class="flex items-center gap-3">
                            <button onclick="resetFilter()"
                                class="text-xs text-blue-600 hover:text-blue-700 font-medium">{{ __('storefront.reset') }}</button>
                            <button onclick="closeMobileFilter()"
                                class="lg:hidden text-xs text-slate-500 hover:text-slate-700 font-medium">{{ __('storefront.close') }}</button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto pr-2">
                        <div class="flat-filter-section">
                            <button type="button" class="flex w-full items-center justify-between gap-3 text-left"
                                aria-expanded="true" aria-controls="categoryPageCategoryPanel" onclick="toggleFilterSection(this, 'categoryPageCategoryPanel')">
                                <span class="text-sm font-medium text-slate-950">{{ __('storefront.categories') }}</span>
                                <i class="ri-arrow-down-s-line rotate-180 text-lg text-slate-400 transition-transform"></i>
                            </button>
                            <div id="categoryPageCategoryPanel" class="pt-3">
                                <div class="relative mb-3">
                                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                                    <input id="categoryPageCategorySearch" type="search" placeholder="{{ __('storefront.search_categories_placeholder') }}"
                                        class="w-full rounded border border-slate-300 bg-transparent py-2 pl-8 pr-3 text-sm outline-none transition focus:border-blue-500"
                                        oninput="searchCategoryOptions(this, 'filterCategoryList', 'categoryPageCategoryEmpty')">
                                </div>
                                <div class="space-y-3" id="filterCategoryList"></div>
                                <p id="categoryPageCategoryEmpty" class="hidden py-2 text-xs text-slate-400">{{ __('storefront.category_not_found') }}</p>
                            </div>
                        </div>

                        <div id="filterItemSection" class="flat-filter-section hidden">
                            <h4 class="mb-3 text-sm font-medium text-slate-950">{{ __('storefront.items') }}</h4>
                            <div id="filterItemList" class="space-y-2"></div>
                        </div>

                        <div id="filterPrimaryVariantList"></div>

                        <div id="filterAdvancedVariantSection" class="flat-filter-section hidden">
                            <button type="button" class="flex w-full items-center justify-between gap-3 text-left"
                                aria-expanded="false" aria-controls="filterVariantList"
                                onclick="toggleFilterSection(this, 'filterVariantList')">
                                <span class="text-sm font-semibold text-slate-700">{{ __('storefront.other_specifications') }}</span>
                                <i class="ri-arrow-down-s-line text-lg text-slate-400 transition-transform"></i>
                            </button>
                            <div id="filterVariantList" class="hidden pt-3"></div>
                        </div>

                        <div class="flat-filter-section">
                            <h4 class="mb-3 text-sm font-medium text-slate-950">{{ __('storefront.product_status') }}</h4>
                            <label data-stock-info class="flex items-center gap-2 text-sm text-slate-700"><input id="filterStock" type="checkbox" class="accent-blue-500" onchange="applyFilter()"> {{ __('storefront.in_stock_only') }}</label>
                        </div>

                        <div class="flat-filter-section">
                            <h4 class="mb-3 text-sm font-medium text-slate-950">{{ __('storefront.rating') }}</h4>
                            <select id="ratingMin" onchange="applyFilter()" class="w-full rounded border border-slate-300 bg-transparent px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                                <option value="0">{{ __('storefront.all_ratings') }}</option>
                                <option value="4">{{ __('storefront.rating_and_up', ['rating' => 4]) }}</option>
                                <option value="4.5">{{ __('storefront.rating_and_up', ['rating' => 4.5]) }}</option>
                                <option value="5">{{ __('storefront.rating_only', ['rating' => 5]) }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </aside>
            <!-- PRODUCT AREA -->
            <main class="flex-1">
                <!-- Toolbar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <p class="text-sm text-slate-500" id="resultCount">{{ __('storefront.showing_products', ['count' => 16]) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <div class="flex items-center gap-2 sm:hidden">
                            <button type="button" onclick="openMobileFilter()"
                                class="w-11 h-11 rounded-xl border border-slate-200 bg-white text-slate-600 flex items-center justify-center">
                                <i class="ri-filter-3-line text-base"></i>
                            </button>
                            <button type="button" onclick="cycleSortMobile()"
                                class="w-11 h-11 rounded-xl border border-slate-200 bg-white text-slate-600 flex items-center justify-center">
                                <i class="ri-arrow-up-down-line text-base"></i>
                            </button>
                        </div>
                        <select id="sortSel" onchange="sortProds()"
                            class="hidden sm:block border border-slate-200 rounded-xl px-3 py-2 text-sm outline-none focus:border-blue-400 bg-white">
                            <option value="newest">{{ __('storefront.sort_newest') }}</option>
                            <option value="cheap">{{ __('storefront.sort_price_low') }}</option>
                            <option value="expensive">{{ __('storefront.sort_price_high') }}</option>
                            <option value="rating">{{ __('storefront.sort_rating') }}</option>
                            <option value="sold">{{ __('storefront.sort_best_selling') }}</option>
                        </select>
                        <button id="gridViewBtn" onclick="toggleView('grid')"
                            class="hidden sm:block p-2 rounded-lg bg-blue-500 text-white">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </button>
                        <button id="listViewBtn" onclick="toggleView('list')"
                            class="hidden sm:block p-2 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-slate-600">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Products -->
                <div id="prodGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-4">
                </div>

                <!-- Empty State -->
                <div id="emptyState" class="hidden text-center py-20">
                    <div class="text-6xl mb-4"></div>
                    <h3 class="text-xl font-bold text-slate-700 mb-2">{{ __('storefront.product_not_found') }}</h3>
                    <p class="text-slate-500 mb-6">{{ __('storefront.adjust_search') }}</p>
                    <button onclick="resetAll()"
                        class="bg-blue-500 text-white px-6 py-2.5 rounded-xl font-medium hover:bg-blue-600 transition-colors">Reset
                        Filter</button>
                </div>

                <!-- Load More -->
                <div id="loadMoreWrapper" class="flex flex-col items-center gap-3 mt-10">
                    <p id="loadMoreInfo" class="text-xs text-slate-500"></p>
                    <button type="button" id="loadMoreBtn" onclick="loadMoreProducts()"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-500 hover:text-white hover:border-blue-500 transition-colors">
                        Muat Lagi
                        <i class="ri-arrow-down-s-line text-lg"></i>
                    </button>
                </div>
            </main>
        </div>
    </div>
@endsection

@section('script')
    @php
        $filterMainCategories = collect($categoryTree ?? [])
            ->map(function ($mainCategory) use ($parentCounts) {
                $count = (int) (($parentCounts ?? [])[$mainCategory->slug] ?? 0);
                return [
                    'slug' => $mainCategory->slug,
                    'name' => $mainCategory->name,
                    'count' => $count,
                ];
            })
            ->all();
        $catalogText = [
            'loadFailed' => 'Gagal memuat produk. Coba lagi.',
            'showingRange' => __('storefront.showing_product_range', ['visible' => ':visible', 'total' => ':total']),
            'displayedRange' => __('storefront.displayed_product_range', ['visible' => ':visible', 'total' => ':total']),
            'newBadge' => __('storefront.new_badge'),
            'bestSellingBadge' => __('storefront.best_selling_badge'),
            'details' => __('storefront.details'),
            'industrialProduct' => __('storefront.industrial_product'),
            'industrialPartner' => __('storefront.industrial_partner'),
            'viewProduct' => __('storefront.view_product', ['product' => ':product']),
            'addToWishlist' => __('storefront.add_to_wishlist', ['product' => ':product']),
            'stock' => __('storefront.stock', ['count' => ':count']),
            'outOfStock' => __('storefront.out_of_stock'),
            'unit' => __('storefront.unit'),
            'sold' => __('storefront.sold', ['count' => ':count']),
            'searchVariant' => __('storefront.search_variant_placeholder', ['variant' => ':variant']),
            'item' => __('storefront.items'),
            'showAll' => __('storefront.show_all'),
            'collapse' => __('storefront.collapse'),
            'variantNotFound' => __('storefront.variant_not_found'),
            'inStock' => __('storefront.in_stock'),
            'addedToCart' => __('storefront.added_to_cart', ['product' => ':product']),
            'wishlistFailed' => __('storefront.wishlist_failed'),
            'addedToWishlist' => __('storefront.added_to_wishlist', ['product' => ':product']),
            'removedFromWishlist' => __('storefront.removed_from_wishlist', ['product' => ':product']),
            'sortNewest' => __('storefront.sort_newest'),
            'sortPriceLow' => __('storefront.sort_price_low'),
            'sortPriceHigh' => __('storefront.sort_price_high'),
            'sortRating' => __('storefront.sort_rating'),
            'sortBestSelling' => __('storefront.sort_best_selling'),
            'sortChanged' => __('storefront.sort_changed'),
        ];
    @endphp
    <script>
        // Katalog per halaman dari server (FrontendController::catalogProducts); allProducts = produk yang sudah dimuat.
        let allProducts = @json($productsJson);
        let productsTotal = @json($productsTotal ?? 0);
        let itemFacets = @json($itemFacets ?? []);
        let variantFacets = @json((object) ($variantFacets ?? []));
        const catalogUrl = @json($catalogUrl);
        let catalogPage = 1;
        let catalogRequest = 0;
        const filterMainCategories = @json($filterMainCategories);
        const initialParentSlug = @json($selectedParentSlug ?? '');
        const initialCategorySlug = @json($selectedCategorySlug ?? '');
        const activeSectorSlug = @json($selectedSector['slug'] ?? '');
        const kategoriBaseUrl = @json(route('frontend.kategori'));
        const isAuthenticated = @json(auth()->check());
        const loginUrl = @json(route('login'));
        const cartStoreUrl = @json(route('frontend.cart.store'));
        const wishlistToggleUrl = @json(route('frontend.wishlist.toggle'));
        const wishlistStatusUrl = @json(route('frontend.wishlist.status'));
        const csrfToken = @json(csrf_token());
        const catalogText = @json($catalogText);
        const wishedProductIds = new Set();
        const catalogStateKey = `storefront-catalog-state:${window.location.pathname}${window.location.search}`;
        const visualFinderParentSlug = @json($selectedParent?->slug ?? '');
        const initialVisualCategorySlug = @json($initialVisualCategory?->slug ?? '');
        const initialVisualCategoryName = @json($initialVisualCategory?->name ?? '');

        let selectedVariantFilters = {};
        let activeCategorySlug = initialCategorySlug;
        let viewMode = 'grid';
        let searchQuery = '';
        const productPageSize = 12;
        const filterOptionPreviewLimit = 4;
        let currentRenderedProducts = [...allProducts];

        function catalogParams(page, withFacets, extra = {}) {
            const params = new URLSearchParams();
            Array.from(document.querySelectorAll('.filter-cat:checked')).forEach((input) => params.append('parents[]', input.value));
            const item = document.querySelector('.filter-item:checked')?.value || activeCategorySlug;
            if (item) params.set('item', item);
            if (activeSectorSlug) params.set('sector', activeSectorSlug);
            if (searchQuery) params.set('q', searchQuery);
            if (document.getElementById('filterStock')?.checked) params.set('stock', '1');
            const ratingMin = Number(document.getElementById('ratingMin')?.value || 0);
            if (ratingMin > 0) params.set('rating', String(ratingMin));
            Object.entries(selectedVariantFilters).forEach(([name, values]) => values.forEach((value) => params.append(`variants[${name}][]`, value)));
            params.set('sort', document.getElementById('sortSel')?.value || 'newest');
            params.set('page', String(page));
            params.set('per_page', String(productPageSize));
            if (withFacets) params.set('facets', '1');
            Object.entries(extra).forEach(([key, value]) => params.set(key, value));
            return params;
        }

        async function fetchCatalog({ append = false, facets = false } = {}) {
            const ticket = ++catalogRequest;
            const page = append ? catalogPage + 1 : 1;
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            if (loadMoreBtn) loadMoreBtn.disabled = true;
            document.getElementById('prodGrid')?.setAttribute('aria-busy', 'true');
            try {
                const res = await fetch(`${catalogUrl}?${catalogParams(page, facets)}`, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(String(res.status));
                const json = await res.json();
                if (ticket !== catalogRequest) return;
                if (facets && json.facets) {
                    itemFacets = Array.isArray(json.facets.items) ? json.facets.items : [];
                    variantFacets = json.facets.variants || {};
                    renderFilterItems();
                    renderFilterVariants();
                }
                allProducts = append ? [...allProducts, ...json.data] : json.data;
                productsTotal = Number(json.total || 0);
                catalogPage = Number(json.page || page);
                render(allProducts, false);
                initWishlistStatus();
                saveCatalogState();
            } catch (_) {
                if (ticket === catalogRequest) showToast(catalogText.loadFailed);
            } finally {
                if (ticket === catalogRequest) {
                    if (loadMoreBtn) loadMoreBtn.disabled = false;
                    document.getElementById('prodGrid')?.removeAttribute('aria-busy');
                }
            }
        }

        async function activateVisualCategory(categorySlug, categoryName) {
            const finder = document.getElementById('visualProductFinder');
            if (!finder) return;

            finder.querySelectorAll('[data-visual-area]').forEach((area) => {
                const active = area.dataset.visualArea === categorySlug;
                area.classList.toggle('is-active', active);
                area.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            finder.querySelectorAll('[data-visual-category]').forEach((tab) => {
                const active = tab.dataset.visualCategory === categorySlug;
                tab.classList.toggle('border-blue-600', active);
                tab.classList.toggle('bg-blue-600', active);
                tab.classList.toggle('text-white', active);
                tab.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            document.getElementById('visualFinderTitle').textContent = categoryName;
            document.getElementById('visualFinderAllLink').href = `${kategoriBaseUrl}?parent=${encodeURIComponent(visualFinderParentSlug)}&category=${encodeURIComponent(categorySlug)}`;

            const container = document.getElementById('visualFinderProducts');
            const products = await fetch(`${catalogUrl}?${new URLSearchParams({ item: categorySlug, per_page: '4', sort: 'sold' })}`, { headers: { Accept: 'application/json' } })
                .then((res) => res.ok ? res.json() : { data: [] }).then((json) => json.data || []).catch(() => []);
            if (!products.length) {
                container.innerHTML = '<p class="rounded-xl bg-slate-50 p-4 text-center text-xs leading-5 text-slate-500">Belum ada produk aktif pada kategori ini.</p>';
                return;
            }

            container.innerHTML = products.map((product) => {
                const productUrl = `{{ url('/detail-produk') }}/${encodeURIComponent(product.slug)}`;
                return `<a href="${productUrl}" class="grid grid-cols-[72px_minmax(0,1fr)] gap-3 rounded-xl border border-slate-200 p-2 transition hover:border-blue-300 hover:shadow-sm">
                    <img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}" class="h-[72px] w-[72px] rounded-lg bg-slate-100 object-cover">
                    <span class="min-w-0 self-center">
                        <strong class="line-clamp-2 text-xs font-bold leading-5 text-slate-800">${escapeHtml(product.name)}</strong>
                        <small class="mt-1 block truncate text-[10px] text-slate-400">${escapeHtml(product.variant || product.cat || '')}</small>
                        <b class="mt-1 block text-sm text-blue-700">Rp ${Number(product.price || 0).toLocaleString('id-ID')}</b>
                    </span>
                </a>`;
            }).join('');
        }

        function getLoginRedirectUrl() {
            return `${loginUrl}?redirect=${encodeURIComponent(window.location.href)}`;
        }

        function saveCatalogState() {
            const variants = Array.from(document.querySelectorAll('.filter-variant:checked')).map((input) => ({
                name: input.dataset.variantName || '',
                value: input.dataset.variantValue || '',
            }));
            const state = {
                categories: Array.from(document.querySelectorAll('.filter-cat:checked')).map((input) => input.value),
                item: document.querySelector('.filter-item:checked')?.value || '',
                variants,
                stockOnly: document.getElementById('filterStock')?.checked || false,
                ratingMin: document.getElementById('ratingMin')?.value || '0',
                sort: document.getElementById('sortSel')?.value || 'newest',
                viewMode,
            };
            sessionStorage.setItem(catalogStateKey, JSON.stringify(state));
        }

        function restoreCatalogState() {
            let state;
            try {
                state = JSON.parse(sessionStorage.getItem(catalogStateKey) || 'null');
            } catch (_) {
                sessionStorage.removeItem(catalogStateKey);
                return;
            }
            if (!state) return;

            document.querySelectorAll('.filter-cat').forEach((input) => {
                input.checked = Array.isArray(state.categories) && state.categories.includes(input.value);
            });
            renderFilterItems();
            document.querySelectorAll('.filter-item').forEach((input) => {
                input.checked = input.value === String(state.item || initialCategorySlug);
            });
            activeCategorySlug = document.querySelector('.filter-item:checked')?.value || '';
            renderFilterVariants();
            document.querySelectorAll('.filter-variant').forEach((input) => {
                input.checked = Array.isArray(state.variants) && state.variants.some((variant) =>
                    variant.name === (input.dataset.variantName || '') && variant.value === (input.dataset.variantValue || '')
                );
            });
            document.getElementById('filterStock').checked = Boolean(state.stockOnly);
            document.getElementById('ratingMin').value = state.ratingMin || '0';
            document.getElementById('sortSel').value = state.sort || 'newest';
            viewMode = state.viewMode === 'list' ? 'list' : 'grid';
        }

        function render(prods, resetVisible = true) {
            const grid = document.getElementById('prodGrid');
            const empty = document.getElementById('emptyState');
            const loadMoreWrapper = document.getElementById('loadMoreWrapper');
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            const loadMoreInfo = document.getElementById('loadMoreInfo');

            currentRenderedProducts = [...prods];
            const visibleProducts = currentRenderedProducts;

            document.getElementById('resultCount').textContent = catalogText.showingRange
                .replace(':visible', visibleProducts.length).replace(':total', productsTotal);

            if (prods.length === 0) {
                grid.innerHTML = '';
                empty.classList.remove('hidden');
                loadMoreWrapper.classList.add('hidden');
                return;
            }
            empty.classList.add('hidden');
            loadMoreWrapper.classList.toggle('hidden', productsTotal <= productPageSize);
            loadMoreBtn.classList.toggle('hidden', visibleProducts.length >= productsTotal);
            loadMoreInfo.textContent = catalogText.displayedRange
                .replace(':visible', visibleProducts.length).replace(':total', productsTotal);

            const gridCols = viewMode === 'grid' ? 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-4' :
                'grid grid-cols-1 gap-4';
            grid.className = gridCols;

            grid.innerHTML = visibleProducts.map(p => {
                const disc = p.origPrice > p.price ? Math.round((1 - p.price / p.origPrice) * 100) : 0;
                const priceLabel = `Rp ${Number(p.price).toLocaleString('id-ID')}`;
                const badge = p.isFlashSale ?
                    `<span class="badge-promo text-white text-[10px] font-bold px-2 py-0.5 rounded-full">-${disc}%</span>` :
                    p.badge === 'new' ?
                    `<span class="badge-new text-white text-[10px] font-bold px-2 py-0.5 rounded-full">${catalogText.newBadge}</span>` :
                    p.badge === 'best' ?
                    `<span class="bg-blue-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">${catalogText.bestSellingBadge}</span>` :
                    '';

                if (viewMode === 'list') {
                    return `<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex gap-4 p-4 card-hover">
            <a href="{{ url('/detail-produk') }}/${p.slug}" class="flex-shrink-0">
              <img src="${p.image}" alt="${p.name}" class="w-28 h-28 object-cover rounded-xl" />
            </a>
            <div class="flex-1 flex flex-col justify-between">
              <div>
                <div class="flex gap-2 mb-1">${badge}</div>
                <a href="{{ url('/detail-produk') }}/${p.slug}" class="font-semibold text-slate-800 hover:text-blue-600 transition-colors">${p.name}</a>
                <div class="flex items-center gap-1 mt-1">
                  <svg class="h-3 w-3 flex-none text-amber-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.7 2.83 5.73 6.32.92-4.58 4.46 1.08 6.3L12 17.14l-5.65 2.97 1.08-6.3-4.58-4.46 6.32-.92L12 2.7Z"/></svg>
                  <span class="text-xs font-medium text-slate-700">${p.rating}</span>
                  <span class="text-xs text-slate-400">(${p.reviews}) &bull; ${p.sold.toLocaleString()} terjual</span>
                </div>
                <p class="store-product-seller mt-1"><i class="fi fi-rr-building shrink-0 text-[.85rem] leading-none text-blue-800" aria-hidden="true"></i><span>${escapeHtml(p.storeName || catalogText.industrialPartner)}</span></p>
              </div>
              <div class="flex items-center justify-between">
                <div>
                  <span class="font-bold text-slate-900 text-lg">${priceLabel}</span>
                  ${p.origPrice > p.price ? `<span class="text-slate-400 text-sm line-through ml-2">Rp ${p.origPrice.toLocaleString('id-ID')}</span>` : ''}
                </div>
                <div class="flex items-center gap-2">
                  <a href="{{ url('/detail-produk') }}/${p.slug}" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-blue-50 px-4 py-2 text-xs font-semibold text-blue-600 transition-colors hover:border-blue-500 hover:bg-blue-500 hover:text-white">
                    ${catalogText.details}
                  </a>
                  <button onclick="toggleWishlist(${p.id})" data-wishlist-btn data-product-id="${p.id}" class="w-11 h-11 rounded-full border border-slate-200 text-pink-500 flex items-center justify-center hover:bg-pink-50">
                    <svg class="w-4 h-4" fill="${p.isWishlisted ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                  </button>
                </div>
              </div>
            </div>
          </div>`;
                }
                const productUrl = `{{ url('/detail-produk') }}/${encodeURIComponent(p.slug)}`;
                const variantValues = Array.isArray(p.variants) ? p.variants.map(v => v.value).filter(Boolean) : [];
                const variantLabel = variantValues.slice(0, 2).join(' · ') || p.cat || catalogText.industrialProduct;
                return `<article class="store-product-card group" data-id="${p.id}">
          <div class="store-product-media">
            <a href="${productUrl}" class="block h-full" aria-label="${escapeHtml(catalogText.viewProduct.replace(':product', p.name))}">
              <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" loading="lazy" />
            </a>
            <div class="absolute left-2.5 top-2.5 flex gap-1">${badge}</div>
            <button onclick="toggleWishlist(${p.id})" data-wishlist-btn data-product-id="${p.id}" class="store-wishlist-button" aria-label="${escapeHtml(catalogText.addToWishlist.replace(':product', p.name))}">
              <svg class="h-4 w-4" fill="${p.isWishlisted ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </button>
          </div>
          <div class="store-product-body">
            <a href="${productUrl}" class="store-product-name line-clamp-2 hover:text-blue-700">${escapeHtml(p.name)}</a>
            <p class="store-product-variant truncate">${escapeHtml(variantLabel)}</p>
            <p class="store-product-price">${priceLabel}</p>
            <p class="mt-1 text-[11px] font-medium text-slate-500"><span data-stock-info>${Number(p.stock || 0) > 0 ? `${catalogText.stock.replace(':count', Number(p.stock).toLocaleString())} ${escapeHtml(p.unit || 'pcs')}` : catalogText.outOfStock} &middot; </span>${catalogText.unit} ${escapeHtml(p.unit || 'pcs')}</p>
            <p class="store-product-seller"><i class="fi fi-rr-building shrink-0 text-[.85rem] leading-none text-blue-800" aria-hidden="true"></i><span>${escapeHtml(p.storeName || catalogText.industrialPartner)}</span></p>
            <div class="store-product-meta">
              <span class="store-product-rating"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.7 2.83 5.73 6.32.92-4.58 4.46 1.08 6.3L12 17.14l-5.65 2.97 1.08-6.3-4.58-4.46 6.32-.92L12 2.7Z"/></svg>${Number(p.rating || 0).toFixed(1)} <span class="font-normal text-slate-400">(${Number(p.reviews || 0).toLocaleString('id-ID')})</span></span>
              <span>${catalogText.sold.replace(':count', Number(p.sold || 0).toLocaleString())}</span>
            </div>
          </div>
        </article>`;
            }).join('');
            syncWishlistButtons();
        }

        function renderFilterCategories() {
            const container = document.getElementById('filterCategoryList');
            if (!container) return;
            const items = filterMainCategories.map((cat) => {
                const checked = initialParentSlug !== '' && cat.slug === initialParentSlug;
                return `<label class="filter-category-option flex items-center gap-2 cursor-pointer group"><input type="checkbox"
                                    class="filter-cat w-4 h-4 rounded accent-blue-500" value="${cat.slug}" ${checked ? 'checked' : ''}
                                    onchange="applyCategoryFilter()" /><span
                                    class="text-sm text-slate-700 group-hover:text-slate-950">${cat.name}</span></label>`;
            }).join('');
            container.innerHTML = items;
        }

        function renderFilterItems() {
            const section = document.getElementById('filterItemSection');
            const container = document.getElementById('filterItemList');
            if (!section || !container) return;

            const categories = Array.from(document.querySelectorAll('.filter-cat:checked')).map((input) => input.value);
            if (categories.length === 0) {
                section.classList.add('hidden');
                container.innerHTML = '';
                activeCategorySlug = '';
                return;
            }

            const previousItem = document.querySelector('.filter-item:checked')?.value || activeCategorySlug || initialCategorySlug;
            const items = new Map(itemFacets.map((item) => [item.slug, { name: item.name || item.slug, count: Number(item.count || 0) }]));
            container.innerHTML = Array.from(items.entries())
                .sort((a, b) => a[1].name.localeCompare(b[1].name, 'id'))
                .map(([slug, item]) => `<label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input type="radio" name="filter-item" class="filter-item accent-blue-500" value="${escapeHtml(slug)}"
                        ${slug === previousItem ? 'checked' : ''} onchange="applyItemFilter()">
                    <span class="min-w-0 flex-1 truncate">${escapeHtml(item.name)}</span>
                    <span class="text-xs text-slate-400">${item.count}</span>
                </label>`).join('');

            section.classList.toggle('hidden', items.size === 0);
            activeCategorySlug = document.querySelector('.filter-item:checked')?.value || '';
        }

        function normalizeFilterValue(value) {
            return String(value || '').trim().toLowerCase();
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            } [char]));
        }

        function renderFilterVariants() {
            const primaryContainer = document.getElementById('filterPrimaryVariantList');
            const advancedContainer = document.getElementById('filterVariantList');
            const advancedSection = document.getElementById('filterAdvancedVariantSection');
            if (!primaryContainer || !advancedContainer || !advancedSection) return;

            const item = document.querySelector('.filter-item:checked')?.value || activeCategorySlug;
            if (!item) {
                primaryContainer.innerHTML = '';
                advancedContainer.innerHTML = '';
                advancedSection.classList.add('hidden');
                selectedVariantFilters = {};
                return;
            }

            const groups = new Map(Object.entries(variantFacets || {}).map(([key, group]) => [key, {
                label: group.label,
                values: new Map(Object.entries(group.values || {})),
            }]));
            const renderGroup = ([groupKey, group], expanded = false) => {
                const name = group.label;
                const values = group.values;
                const valueItems = Array.from(values.entries()).map(([key, label]) => `
                    <label class="filter-variant-option flex items-center gap-2 cursor-pointer group" data-search-value="${escapeHtml(normalizeFilterValue(label))}">
                        <input type="checkbox" class="filter-variant w-4 h-4 rounded accent-blue-500"
                            ${selectedVariantFilters[groupKey]?.has(key) ? 'checked' : ''}
                            data-variant-name="${encodeURIComponent(groupKey)}"
                            data-variant-value="${encodeURIComponent(key)}"
                            onchange="applyVariantFilter()" />
                        <span class="text-sm text-slate-600 group-hover:text-slate-800">${escapeHtml(label)}</span>
                    </label>
                `).join('');

                return `<div class="filter-variant-group flat-filter-section" data-variant-group="${encodeURIComponent(groupKey)}">
                    <button type="button"
                        class="filter-variant-group-toggle flex w-full items-center justify-between gap-3 text-left"
                        data-variant-group="${encodeURIComponent(groupKey)}"
                        aria-expanded="${expanded ? 'true' : 'false'}"
                        onclick="toggleVariantGroup(this)">
                        <span class="text-sm font-semibold text-slate-700">${escapeHtml(name)}</span>
                        <i class="ri-arrow-down-s-line ${expanded ? 'rotate-180' : ''} text-lg text-slate-400 transition-transform"></i>
                    </button>
                    <div class="filter-variant-panel ${expanded ? '' : 'hidden'} pt-3" data-variant-group="${encodeURIComponent(groupKey)}">
                        <div class="relative mb-3">
                            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input type="search" placeholder="${escapeHtml(catalogText.searchVariant.replace(':variant', name))}"
                                class="filter-variant-search w-full border border-slate-200 rounded-lg pl-8 pr-3 py-2 text-sm focus:outline-none focus:border-blue-400"
                                data-variant-group="${encodeURIComponent(groupKey)}"
                                oninput="searchVariantOptions(this)" />
                        </div>
                        <div class="filter-variant-options space-y-2" data-variant-group="${encodeURIComponent(groupKey)}">${valueItems}</div>
                        <button type="button"
                            class="filter-variant-toggle mt-3 text-xs font-semibold text-blue-600 hover:text-blue-700 ${values.size <= filterOptionPreviewLimit ? 'hidden' : ''}"
                            data-variant-group="${encodeURIComponent(groupKey)}"
                            data-expanded="false"
                            onclick="toggleVariantOptions(this)">
                            ${catalogText.showAll}
                        </button>
                        <p class="filter-variant-empty hidden text-xs text-slate-400" data-variant-group="${encodeURIComponent(groupKey)}">${catalogText.variantNotFound}</p>
                    </div>
                </div>`;
            };

            const entries = Array.from(groups.entries());
            const isMaterial = ([key, group]) => /material|bahan/.test(`${key} ${normalizeFilterValue(group.label)}`);
            const isSize = ([key, group]) => /size|diameter|ukuran/.test(`${key} ${normalizeFilterValue(group.label)}`);
            const primaryEntries = entries
                .filter((entry) => isSize(entry) || isMaterial(entry))
                .sort((a, b) => Number(isMaterial(a)) - Number(isMaterial(b)));
            const primaryKeys = new Set(primaryEntries.map(([key]) => key));
            const advancedEntries = entries.filter(([key]) => !primaryKeys.has(key));

            primaryContainer.innerHTML = primaryEntries.map((entry) => renderGroup(entry, true)).join('');
            advancedContainer.innerHTML = advancedEntries.map((entry) => renderGroup(entry)).join('');
            advancedSection.classList.toggle('hidden', advancedEntries.length === 0);

            document.querySelectorAll('.filter-variant-options').forEach((group) => updateVariantOptionVisibility(group.dataset.variantGroup || ''));
        }

        function toggleFilterSection(button, panelId) {
            const panel = document.getElementById(panelId);
            if (!panel) return;

            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel.classList.toggle('hidden', expanded);
            button.querySelector('i')?.classList.toggle('rotate-180', !expanded);
        }

        function searchCategoryOptions(input, optionsId, emptyId) {
            const options = Array.from(document.querySelectorAll(`#${optionsId} .filter-category-option`));
            const query = normalizeFilterValue(input.value);
            let visibleCount = 0;

            options.forEach((option) => {
                const visible = !query || normalizeFilterValue(option.textContent).includes(query);
                option.classList.toggle('hidden', !visible);
                if (visible) visibleCount++;
            });

            document.getElementById(emptyId)?.classList.toggle('hidden', visibleCount > 0);
        }

        function toggleVariantGroup(button) {
            setVariantGroupExpanded(button.dataset.variantGroup || '', button.getAttribute('aria-expanded') !== 'true');
        }

        function setVariantGroupExpanded(group, expanded) {
            const button = document.querySelector(`.filter-variant-group-toggle[data-variant-group="${group}"]`);
            const panel = document.querySelector(`.filter-variant-panel[data-variant-group="${group}"]`);
            if (!button || !panel) return;

            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            panel.classList.toggle('hidden', !expanded);
            button.querySelector('i')?.classList.toggle('rotate-180', expanded);
        }

        function openCheckedVariantGroups() {
            document.querySelectorAll('.filter-variant:checked').forEach((input) => {
                setVariantGroupExpanded(input.dataset.variantName || '', true);
            });
        }

        function searchVariantOptions(input) {
            updateVariantOptionVisibility(input.dataset.variantGroup || '');
        }

        function toggleVariantOptions(button) {
            button.dataset.expanded = button.dataset.expanded === 'true' ? 'false' : 'true';
            updateVariantOptionVisibility(button.dataset.variantGroup || '');
        }

        function updateVariantOptionVisibility(group) {
            const searchInput = document.querySelector(`.filter-variant-search[data-variant-group="${group}"]`);
            const toggle = document.querySelector(`.filter-variant-toggle[data-variant-group="${group}"]`);
            const query = normalizeFilterValue(searchInput?.value || '');
            const options = Array.from(document.querySelectorAll(`.filter-variant-options[data-variant-group="${group}"] .filter-variant-option`));
            const matchingOptions = options.filter((option) => !query || String(option.dataset.searchValue || '').includes(query));
            const isExpanded = toggle?.dataset.expanded === 'true';
            let visibleCount = 0;

            options.forEach((option) => {
                const matchesSearch = !query || String(option.dataset.searchValue || '').includes(query);
                const isChecked = option.querySelector('.filter-variant')?.checked;
                const previewIndex = matchingOptions.indexOf(option);
                const isVisible = matchesSearch && (query || isExpanded || previewIndex < filterOptionPreviewLimit || isChecked);
                option.classList.toggle('hidden', !isVisible);
                if (isVisible) visibleCount++;
            });

            if (toggle) {
                toggle.classList.toggle('hidden', query || matchingOptions.length <= filterOptionPreviewLimit);
                toggle.textContent = isExpanded ? catalogText.collapse : `${catalogText.showAll} (${matchingOptions.length})`;
            }

            const empty = document.querySelector(`.filter-variant-empty[data-variant-group="${group}"]`);
            if (empty) empty.classList.toggle('hidden', visibleCount > 0);
        }

        function applyVariantFilter() {
            selectedVariantFilters = {};
            document.querySelectorAll('.filter-variant:checked').forEach((input) => {
                const name = decodeURIComponent(input.dataset.variantName || '');
                const value = decodeURIComponent(input.dataset.variantValue || '');
                if (!name || !value) return;
                if (!selectedVariantFilters[name]) selectedVariantFilters[name] = new Set();
                selectedVariantFilters[name].add(value);
            });
            document.querySelectorAll('.filter-variant-options').forEach((group) => updateVariantOptionVisibility(group.dataset.variantGroup || ''));
            openCheckedVariantGroups();
            applyFilter();
        }

        function selectCategory(cat, label) {
            const target = cat === 'semua' ? kategoriBaseUrl : `${kategoriBaseUrl}?parent=${encodeURIComponent(cat)}`;
            window.location.href = target;
        }

        function renderActiveChips() {
            const wrap = document.getElementById('activeFilters');
            if (!wrap) return;
            const chips = [];
            document.querySelectorAll('.filter-cat:checked').forEach((el) => {
                const text = el.parentElement.querySelector('span')?.textContent || el.value;
                chips.push(text);
            });
            const selectedItem = document.querySelector('.filter-item:checked');
            if (selectedItem) chips.push(`${catalogText.item}: ${selectedItem.parentElement.querySelector('span')?.textContent || selectedItem.value}`);
            if (document.getElementById('filterStock')?.checked) chips.push(catalogText.inStock);
            const ratingMin = document.getElementById('ratingMin')?.value;
            if (Number(ratingMin) > 0) chips.push(`Rating ${ratingMin}+`);
            Object.entries(selectedVariantFilters).forEach(([name, values]) => values.forEach(v => chips.push(`${name}: ${v}`)));
            wrap.innerHTML = chips.map(chip => `<span class="filter-chip">${escapeHtml(chip)}</span>`).join('');
            wrap.classList.toggle('hidden', chips.length === 0);
        }

        function applyFilter() {
            renderActiveChips();
            fetchCatalog();
        }

        function applyCategoryFilter() {
            activeCategorySlug = '';
            selectedVariantFilters = {};
            renderFilterItems();
            renderFilterVariants();
            renderActiveChips();
            fetchCatalog({ facets: true });
        }

        function applyItemFilter() {
            activeCategorySlug = document.querySelector('.filter-item:checked')?.value || '';
            selectedVariantFilters = {};
            renderFilterVariants();
            renderActiveChips();
            fetchCatalog({ facets: true });
        }

        function resetFilter() {
            document.querySelectorAll('.filter-cat').forEach((el) => {
                el.checked = false;
            });
            const categorySearch = document.getElementById('categoryPageCategorySearch');
            if (categorySearch) {
                categorySearch.value = '';
                searchCategoryOptions(categorySearch, 'filterCategoryList', 'categoryPageCategoryEmpty');
            }
            selectedVariantFilters = {};
            document.querySelectorAll('.filter-variant').forEach((el) => {
                el.checked = false;
            });
            document.querySelectorAll('.filter-variant-search').forEach((el) => {
                el.value = '';
            });
            document.querySelectorAll('.filter-variant-toggle').forEach((el) => {
                el.dataset.expanded = 'false';
            });
            document.querySelectorAll('.filter-variant-options').forEach((group) => updateVariantOptionVisibility(group.dataset.variantGroup || ''));
            document.querySelectorAll('.filter-variant-group-toggle').forEach((el) => setVariantGroupExpanded(el.dataset.variantGroup || '', false));
            const filterStock = document.getElementById('filterStock');
            const ratingMin = document.getElementById('ratingMin');
            if (filterStock) filterStock.checked = false;
            if (ratingMin) ratingMin.value = '0';
            activeCategorySlug = '';
            itemFacets = [];
            variantFacets = {};
            renderFilterItems();
            renderFilterVariants();
            renderActiveChips();
            fetchCatalog({ facets: true });
        }

        function sortProds() {
            fetchCatalog();
        }

        function loadMoreProducts() {
            fetchCatalog({ append: true });
        }

        function cycleSortMobile() {
            const select = document.getElementById('sortSel');
            if (!select) return;
            const order = ['newest', 'cheap', 'expensive', 'rating', 'sold'];
            const current = order.indexOf(select.value);
            select.value = order[(current + 1) % order.length];
            sortProds();
            const labels = {
                newest: catalogText.sortNewest,
                cheap: catalogText.sortPriceLow,
                expensive: catalogText.sortPriceHigh,
                rating: catalogText.sortRating,
                sold: catalogText.sortBestSelling,
            };
            showToast(labels[select.value] || catalogText.sortChanged);
        }

        function toggleView(mode) {
            viewMode = mode;
            if (mode === 'grid') {
                document.getElementById('gridViewBtn').className = 'hidden sm:block p-2 rounded-lg bg-blue-500 text-white';
                document.getElementById('listViewBtn').className =
                    'hidden sm:block p-2 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-slate-600';
            } else {
                document.getElementById('listViewBtn').className = 'hidden sm:block p-2 rounded-lg bg-blue-500 text-white';
                document.getElementById('gridViewBtn').className =
                    'hidden sm:block p-2 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-slate-600';
            }
            render(allProducts, false);
        }

        function searchProducts() {
            const val = document.getElementById('mainSearch')?.value || document.getElementById('mobileSearchInput')
                ?.value || '';
            searchQuery = val;
            applyFilter();
        }

        function resetAll() {
            searchQuery = '';
            resetFilter();
        }

        const mobileFilterDrawer = {
            closeTimer: null,
            isDragging: false,
            startY: 0,
            currentY: 0,
            initialized: false,
            returnFocus: null,
        };

        function getMobileFilterElements() {
            const sidebar = document.getElementById('filterSidebar');
            const panel = document.getElementById('filterPanel');
            const handle = document.getElementById('filterDrawerHandle');
            return {
                sidebar,
                panel,
                handle,
            };
        }

        function syncMobileFilterDrawerMode() {
            const {
                sidebar,
                panel
            } = getMobileFilterElements();
            if (!sidebar || !panel) return;

            if (window.innerWidth < 1024) {
                sidebar.classList.add('mobile-filter-drawer');
                panel.classList.add('mobile-filter-panel');
                panel.classList.remove('rounded-2xl', 'sticky', 'top-20');
                if (!sidebar.classList.contains('mobile-filter-open')) {
                    sidebar.classList.add('hidden');
                }
            } else {
                clearTimeout(mobileFilterDrawer.closeTimer);
                sidebar.classList.remove('hidden', 'mobile-filter-drawer', 'mobile-filter-open');
                panel.classList.remove('mobile-filter-panel');
                panel.style.transform = '';
                panel.style.transition = '';
                panel.classList.add('rounded-2xl', 'sticky', 'top-20');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function openMobileFilter() {
            const {
                sidebar,
                panel
            } = getMobileFilterElements();
            if (!sidebar || !panel || window.innerWidth >= 1024) return;

            mobileFilterDrawer.returnFocus = document.activeElement;
            syncMobileFilterDrawerMode();
            clearTimeout(mobileFilterDrawer.closeTimer);
            sidebar.classList.remove('hidden');
            panel.style.transform = '';
            panel.style.transition = '';
            document.body.classList.add('overflow-hidden');

            requestAnimationFrame(() => {
                sidebar.classList.add('mobile-filter-open');
                panel.querySelector('button, input, select, [tabindex]:not([tabindex="-1"])')?.focus();
            });
        }

        function closeMobileFilter(immediate = false) {
            const sidebar = document.getElementById('filterSidebar');
            const panel = document.getElementById('filterPanel');
            if (!sidebar || !panel || window.innerWidth >= 1024) return;

            clearTimeout(mobileFilterDrawer.closeTimer);
            mobileFilterDrawer.isDragging = false;
            panel.style.transform = '';
            panel.style.transition = '';
            sidebar.classList.remove('mobile-filter-open');
            document.body.classList.remove('overflow-hidden');
            if (mobileFilterDrawer.returnFocus instanceof HTMLElement) {
                mobileFilterDrawer.returnFocus.focus();
            }

            if (immediate) {
                sidebar.classList.add('hidden');
                return;
            }

            mobileFilterDrawer.closeTimer = setTimeout(() => {
                if (!sidebar.classList.contains('mobile-filter-open')) {
                    sidebar.classList.add('hidden');
                }
            }, 320);
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.getElementById('filterSidebar')?.classList.contains('mobile-filter-open')) {
                closeMobileFilter();
            }
        });

        function initMobileFilterDrawer() {
            if (mobileFilterDrawer.initialized) return;

            const {
                panel,
                handle
            } = getMobileFilterElements();

            if (!panel || !handle) return;

            const getPointY = (event) => event.touches ? event.touches[0].clientY : event.clientY;

            const startDrag = (event) => {
                if (window.innerWidth >= 1024) return;
                if (!document.getElementById('filterSidebar')?.classList.contains('mobile-filter-open')) return;

                mobileFilterDrawer.isDragging = true;
                mobileFilterDrawer.startY = getPointY(event);
                mobileFilterDrawer.currentY = mobileFilterDrawer.startY;
                clearTimeout(mobileFilterDrawer.closeTimer);
                panel.style.transition = 'none';
            };

            const onDrag = (event) => {
                if (!mobileFilterDrawer.isDragging) return;

                mobileFilterDrawer.currentY = getPointY(event);
                const deltaY = Math.max(0, mobileFilterDrawer.currentY - mobileFilterDrawer.startY);

                if (deltaY > 0) {
                    panel.style.transform = `translateY(${deltaY}px)`;
                    if (event.cancelable) event.preventDefault();
                }
            };

            const endDrag = () => {
                if (!mobileFilterDrawer.isDragging) return;

                mobileFilterDrawer.isDragging = false;
                panel.style.transition = '';
                const deltaY = Math.max(0, mobileFilterDrawer.currentY - mobileFilterDrawer.startY);

                if (deltaY > 110) {
                    closeMobileFilter();
                    return;
                }

                panel.style.transform = '';
            };

            handle.addEventListener('touchstart', startDrag, {
                passive: true
            });
            window.addEventListener('touchmove', onDrag, {
                passive: false
            });
            window.addEventListener('touchend', endDrag);
            handle.addEventListener('mousedown', startDrag);
            window.addEventListener('mousemove', onDrag);
            window.addEventListener('mouseup', endDrag);
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024) {
                    closeMobileFilter(true);
                    syncMobileFilterDrawerMode();
                }
            });

            mobileFilterDrawer.initialized = true;
        }

        async function addCart(id) {
            const p = allProducts.find(x => x.id === id);
            if (!p) return;
            if (!isAuthenticated) {
                window.location.href = getLoginRedirectUrl();
                return;
            }
            const res = await fetch(cartStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    product_variant_id: p.productVariantId,
                    quantity: 1,
                }),
            });
            if (!res.ok) return;
            showToast(catalogText.addedToCart.replace(':product', p.name));
            window.dispatchEvent(new Event('cart:updated'));
        }

        async function toggleWishlist(id) {
            if (!isAuthenticated) {
                window.location.href = getLoginRedirectUrl();
                return;
            }
            const p = allProducts.find((x) => x.id === id);
            if (!p) return;
            const res = await fetch(wishlistToggleUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    product_id: Number(id),
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                showToast(catalogText.wishlistFailed);
                return;
            }
            if (json.wished) wishedProductIds.add(Number(id));
            else wishedProductIds.delete(Number(id));
            syncWishlistButtons();
            showToast((json.wished ? catalogText.addedToWishlist : catalogText.removedFromWishlist).replace(':product', p.name));
            window.dispatchEvent(new Event('wishlist:updated'));
        }

        function syncWishlistButtons() {
            document.querySelectorAll('[data-wishlist-btn]').forEach((btn) => {
                const id = Number(btn.getAttribute('data-product-id') || 0);
                const icon = btn.querySelector('svg');
                if (!icon) return;
                icon.setAttribute('fill', wishedProductIds.has(id) ? 'currentColor' : 'none');
            });
        }

        async function initWishlistStatus() {
            if (!isAuthenticated) return;
            const ids = allProducts.map((p) => Number(p.id)).filter(Boolean);
            if (!ids.length) return;
            const res = await fetch(wishlistStatusUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    product_ids: ids,
                }),
            });
            const json = await res.json().catch(() => ({}));
            const wishedIds = Array.isArray(json.wished_product_ids) ? json.wished_product_ids : [];
            wishedIds.forEach((w) => wishedProductIds.add(Number(w)));
            syncWishlistButtons();
        }

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toast-msg').textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 3000);
        }

        renderFilterCategories();
        renderFilterItems();
        renderFilterVariants();
        if (sessionStorage.getItem(catalogStateKey)) {
            // Saringan tersimpan (kembali dari detail produk): muat ulang halaman pertama + pilihan filternya dari server.
            restoreCatalogState();
            applyVariantFilter();
            fetchCatalog({ facets: true });
        } else {
            render(allProducts, false);
            renderActiveChips();
            initWishlistStatus();
        }
        if (initialVisualCategorySlug) {
            activateVisualCategory(initialVisualCategorySlug, initialVisualCategoryName);
        }

        // Navbar mega dropdown
        function toggleCategoryMenu(event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById('category-dropdown');
            if (!menu) return;
            menu.classList.toggle('hidden');
        }
        const megaCategoryData = {
            'rumah-tangga': [{
                    title: 'Baut',
                    items: ['Baut Hex', 'Baut L', 'Baut Roofing', 'Baut Stainless']
                },
                {
                    title: 'Mur',
                    items: ['Mur Hex', 'Mur Nyloc', 'Mur Flange', 'Mur Kuping']
                },
                {
                    title: 'Sekrup',
                    items: ['Sekrup Kayu', 'Sekrup Gypsum', 'Sekrup SDS', 'Sekrup Mesin']
                },
                {
                    title: 'Ring & Washer',
                    items: ['Ring Plat', 'Ring Per', 'Washer Stainless', 'Washer Galvanis']
                }
            ],
            'fashion-pria': [{
                    title: 'Dynabolt',
                    items: ['Dynabolt M8', 'Dynabolt M10', 'Dynabolt M12', 'Drop In Anchor']
                },
                {
                    title: 'Anchor',
                    items: ['Fischer', 'Chemical Anchor', 'Sleeve Anchor', 'Anchor Bolt']
                },
                {
                    title: 'Tools',
                    items: ['Kunci Pas', 'Kunci L', 'Obeng', 'Tang']
                },
                {
                    title: 'Mata Bor',
                    items: ['Mata Bor Besi', 'Mata Bor Beton', 'Hole Saw', 'Countersink']
                }
            ],
            'fashion-wanita': [{
                    title: 'Paku',
                    items: ['Paku Beton', 'Paku Kayu', 'Paku Rivet', 'Paku Tembak']
                },
                {
                    title: 'Klem',
                    items: ['Klem Pipa', 'U Bolt', 'Clamp Stainless', 'Klem Selang']
                },
                {
                    title: 'Bracket',
                    items: ['Bracket L', 'Bracket Rak', 'Plat Sambung', 'Engsel Besi']
                },
                {
                    title: 'Tools',
                    items: ['Lem Besi', 'Sealant', 'Anti Karat', 'Threadlocker']
                }
            ],
            'elektronik': [{
                    title: 'Baut Mesin',
                    items: ['Baut M4', 'Baut M5', 'Baut M6', 'Baut M8']
                },
                {
                    title: 'Material',
                    items: ['Baja', 'Stainless 304', 'Galvanis', 'Kuningan']
                },
                {
                    title: 'Grade',
                    items: ['Grade 4.8', 'Grade 8.8', 'Grade 10.9', 'Grade 12.9']
                },
                {
                    title: 'Tools',
                    items: ['Box Baut', 'Rak Komponen', 'Label SKU', 'Organizer']
                }
            ],
            'kecantikan': [{
                    title: 'Abrasive',
                    items: ['Mata Gerinda', 'Amplas', 'Cutting Wheel', 'Flap Disc']
                },
                {
                    title: 'Safety',
                    items: ['Sarung Tangan', 'Kacamata Safety', 'Masker Kerja', 'Ear Plug']
                },
                {
                    title: 'Lem & Sealant',
                    items: ['Lem Besi', 'Lem PVC', 'Sealant', 'Epoxy']
                },
                {
                    title: 'Anti Karat',
                    items: ['WD Spray', 'Rust Remover', 'Grease', 'Lubricant']
                }
            ],
            'olahraga': [{
                    title: 'Perkakas Tangan',
                    items: ['Palu', 'Tang', 'Obeng', 'Kunci Inggris']
                },
                {
                    title: 'Perkakas Ukur',
                    items: ['Meteran', 'Jangka Sorong', 'Waterpass', 'Siku Ukur']
                },
                {
                    title: 'Power Tool',
                    items: ['Bor Listrik', 'Gerinda', 'Impact Driver', 'Blower']
                },
                {
                    title: 'Consumable',
                    items: ['Mata Bor', 'Mata Gerinda', 'Amplas', 'Kabel Ties']
                }
            ],
            'ibu-bayi': [{
                    title: 'Klem & Clamp',
                    items: ['Klem Pipa', 'Hose Clamp', 'U Bolt', 'Clamp Stainless']
                },
                {
                    title: 'Bracket',
                    items: ['Bracket L', 'Bracket U', 'Plat Sambung', 'Dudukan Rak']
                },
                {
                    title: 'Rivet',
                    items: ['Paku Rivet', 'Rivet Nut', 'Tang Rivet', 'Blind Rivet']
                },
                {
                    title: 'Accessories',
                    items: ['Cable Tie', 'Fisher', 'Spacer', 'Insert Nut']
                }
            ],
            'makanan-minuman': [{
                    title: 'Chemical',
                    items: ['Threadlocker', 'Sealant', 'Epoxy', 'Cleaner']
                },
                {
                    title: 'Lem',
                    items: ['Lem Besi', 'Lem Kayu', 'Lem PVC', 'Lem Serbaguna']
                },
                {
                    title: 'Pelumas',
                    items: ['Grease', 'Oli Serbaguna', 'Anti Karat', 'Contact Cleaner']
                },
                {
                    title: 'Packing',
                    items: ['Lakban', 'Stretch Film', 'Bubble Wrap', 'Kardus Sparepart']
                }
            ]
        };

        function renderMegaCategoryContent(key) {
            const container = document.getElementById('category-mega-content');
            if (!container) return;
            const sections = megaCategoryData[key] || megaCategoryData['rumah-tangga'];
            container.innerHTML =
                `<div class="grid grid-cols-4 gap-6">${sections.map(s => `<div><h5 class="text-sm font-semibold text-slate-800 mb-3">${s.title}</h5><ul class="space-y-2">${s.items.map(i => `<li><a href="#" class="text-sm text-slate-600 hover:text-blue-600">${i}</a></li>`).join('')}</ul></div>`).join('')}</div>`;
        }

        function setMegaCategory(key) {
            document.querySelectorAll('.mega-cat-btn').forEach(b => {
                b.classList.remove('bg-blue-50', 'text-blue-700', 'font-semibold');
                b.classList.add('text-slate-700');
            });
            const a = document.querySelector(`.mega-cat-btn[data-cat-key="${key}"]`);
            if (a) {
                a.classList.add('bg-blue-50', 'text-blue-700', 'font-semibold');
                a.classList.remove('text-slate-700');
            }
            renderMegaCategoryContent(key);
        }
        document.addEventListener('click', function(e) {
            const menu = document.getElementById('category-dropdown');
            const trigger = document.getElementById('category-trigger');
            if (menu && trigger && !menu.contains(e.target) && !trigger.contains(e.target)) menu.classList.add(
                'hidden');

            const sidebar = document.getElementById('filterSidebar');
            const panel = document.getElementById('filterPanel');
            if (sidebar && panel && window.innerWidth < 1024 && sidebar.classList.contains('mobile-filter-open')) {
                if (e.target === sidebar) closeMobileFilter();
            }
        });

        initMobileFilterDrawer();
        syncMobileFilterDrawerMode();

        function toggleMobileSearch() {
            document.getElementById('mobileSearch').classList.toggle('hidden');
        }
        setMegaCategory('rumah-tangga');
    </script>
@endsection
