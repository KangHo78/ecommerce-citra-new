@extends('layouts.user')

@section('title', __('storefront.search_results') . ' - ' . ($appStoreName ?? config('app.name')))

@section('style')
    <style>
        * { font-family: 'Inter Variable', Inter, sans-serif; }
        .card-hover { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12); }
        .filter-chip { display:inline-flex; align-items:center; gap:8px; border-radius:999px; padding:8px 12px; font-size:12px; font-weight:600; background:var(--ec-primary-100); color:var(--ec-primary-700); }
        .filter-drawer-handle { width:40px; height:5px; background:#cbd5e1; border-radius:9999px; margin:0 auto 16px; cursor:grab; touch-action:none; }
        .filter-drawer-handle:active { cursor:grabbing; }
        .flat-filter-panel { background:transparent; border:0; border-radius:0; box-shadow:none; padding:0; }
        .flat-filter-title { padding-bottom:0.75rem; border-bottom:1px solid #e2e8f0; }
        .flat-filter-section { padding:1.125rem 0; border-bottom:1px solid #e2e8f0; }
        .flat-filter-panel input[type="checkbox"] { width:16px; height:16px; border-radius:2px; }
        @media (max-width: 1023px) {
            #filterSidebar.mobile-filter-drawer { position:fixed; inset:0; z-index:60; display:flex; align-items:flex-end; background:rgba(15, 23, 42, 0); opacity:0; transition:background 0.28s ease, opacity 0.28s ease; }
            #filterSidebar.mobile-filter-drawer:not(.mobile-filter-open) { pointer-events:none; }
            #filterSidebar.mobile-filter-drawer.mobile-filter-open { background:rgba(15, 23, 42, 0.4); opacity:1; pointer-events:auto; }
            #filterPanel.mobile-filter-panel { width:100%; max-height:85vh; overflow-y:auto; overscroll-behavior:contain; border:0; border-radius:24px 24px 0 0; background:#fff; padding:1.25rem; box-shadow:0 -16px 40px rgb(15 23 42 / 0.14); position:relative; top:auto; transform:translateY(calc(100% + 24px)); transition:transform 0.32s cubic-bezier(0.22, 1, 0.36, 1); will-change:transform; }
            #filterSidebar.mobile-filter-open #filterPanel.mobile-filter-panel { transform:translateY(0); }
        }
    </style>
@endsection
@section('content')
    @include('partials.navbar-user')

    <div class="bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3">
            <nav class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('frontend.index') }}" class="hover:text-blue-600">{{ __('storefront.home') }}</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                <span class="text-slate-800 font-medium">{{ __('storefront.search_results') }}</span>
            </nav>
        </div>
    </div>

    <section class="pt-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <h1 class="text-2xl font-bold text-slate-950 md:text-3xl">{{ __('storefront.search_results') }}</h1>
            <p id="searchMeta" class="mt-1 text-sm text-slate-600"></p>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        <div id="activeFilters" class="hidden flex flex-wrap gap-2 mb-4"></div>

        <div class="flex flex-col lg:flex-row gap-8">
            <aside id="filterSidebar" class="hidden lg:block lg:w-64 flex-shrink-0">
                <div id="filterPanel" class="flat-filter-panel sticky top-20 flex max-h-[calc(100vh-6rem)] flex-col">
                    <div id="filterDrawerHandle" class="filter-drawer-handle lg:hidden"></div>
                    <div class="flat-filter-title flex flex-shrink-0 items-center justify-between">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-950">{{ __('storefront.filter') }}</h3>
                        <div class="flex items-center gap-3">
                            <button onclick="resetFilters()" class="text-xs text-blue-600 font-medium">{{ __('storefront.reset') }}</button>
                            <button onclick="closeMobileFilter()" class="lg:hidden text-xs text-slate-500 font-medium">{{ __('storefront.close') }}</button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto pr-2">
                        <div class="flat-filter-section">
                        <button type="button" class="flex w-full items-center justify-between gap-3 text-left"
                            aria-expanded="true" aria-controls="searchCategoryPanel" onclick="toggleFilterSection(this, 'searchCategoryPanel')">
                            <span class="text-sm font-medium text-slate-950">{{ __('storefront.categories') }}</span>
                            <i class="ri-arrow-down-s-line rotate-180 text-lg text-slate-400 transition-transform"></i>
                        </button>
                        <div id="searchCategoryPanel" class="pt-3">
                            <div class="relative mb-3">
                                <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                                <input id="searchCategorySearch" type="search" placeholder="{{ __('storefront.search_categories_placeholder') }}"
                                    class="w-full rounded border border-slate-300 bg-transparent py-2 pl-8 pr-3 text-sm outline-none transition focus:border-blue-500"
                                    oninput="searchCategoryOptions(this, 'categoryFilterList', 'searchCategoryEmpty')">
                            </div>
                            <div id="categoryFilterList" class="space-y-3"></div>
                            <p id="searchCategoryEmpty" class="hidden py-2 text-xs text-slate-400">{{ __('storefront.category_not_found') }}</p>
                        </div>
                    </div>

                    <div data-stock-info class="flat-filter-section">
                        <h4 class="mb-3 text-sm font-medium text-slate-950">{{ __('storefront.product_status') }}</h4>
                        <label data-stock-info class="flex items-center gap-2 text-sm text-slate-700"><input id="filterStock" type="checkbox" class="accent-blue-500" onchange="applyFilters()"> {{ __('storefront.in_stock_only') }}</label>
                    </div>

                    <div class="flat-filter-section">
                        <h4 class="mb-3 text-sm font-medium text-slate-950">{{ __('storefront.rating') }}</h4>
                        <select id="ratingMin" onchange="applyFilters()" class="w-full rounded border border-slate-300 bg-transparent px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                            <option value="0">{{ __('storefront.all_ratings') }}</option>
                            <option value="4">{{ __('storefront.rating_and_up', ['rating' => 4]) }}</option>
                            <option value="4.5">{{ __('storefront.rating_and_up', ['rating' => 4.5]) }}</option>
                            <option value="5">{{ __('storefront.rating_only', ['rating' => 5]) }}</option>
                        </select>
                    </div>

                        <div id="variantFilterList"></div>
                    </div>
                </div>
            </aside>

            <main class="flex-1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <p class="text-sm text-slate-500" id="resultCount">{{ __('storefront.showing_products', ['count' => 0]) }}</p>
                        @if (($catalogTaxNote = \App\Support\TaxNote::forCatalog()) !== '')
                            <p class="mt-0.5 text-xs text-slate-500" data-testid="catalog-tax-note">{{ $catalogTaxNote }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <div class="flex items-center gap-2 sm:hidden">
                            <button type="button" onclick="openMobileFilter()" class="w-11 h-11 rounded-xl border border-slate-200 bg-white text-slate-600 flex items-center justify-center"><i class="ri-filter-3-line"></i></button>
                        </div>
                        <select id="sortSel" onchange="applyFilters()" class="border border-slate-200 rounded-xl px-3 py-2 text-sm outline-none focus:border-blue-400 bg-white">
                            <option value="relevant">{{ __('storefront.sort_relevance') }}</option>
                            <option value="newest">{{ __('storefront.sort_newest') }}</option>
                            <option value="cheap">{{ __('storefront.sort_price_low') }}</option>
                            <option value="expensive">{{ __('storefront.sort_price_high') }}</option>
                            <option value="rating">{{ __('storefront.sort_rating') }}</option>
                            <option value="sold">{{ __('storefront.sort_best_selling') }}</option>
                        </select>
                    </div>
                </div>

                <div id="searchResultGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-4">
@foreach (($results ?? []) as $card)<x-storefront-product-card :product="$card" />
@endforeach
                </div>
                <div id="searchLoadMoreWrapper" class="hidden mt-8 flex justify-center">
                    <button type="button" id="searchLoadMoreBtn" onclick="loadMoreResults()"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-500 hover:text-white hover:border-blue-500 transition-colors disabled:opacity-50">
                        Muat Lagi
                        <i class="ri-arrow-down-s-line text-lg"></i>
                    </button>
                </div>
                <div id="emptyState" class="hidden text-center py-16 bg-white rounded-2xl border border-slate-100">
                    @php
                        $notFoundWhatsapp = \App\Support\WhatsappLink::withText($appStoreSettings['social_whatsapp'] ?? '', __('storefront.search_whatsapp_message', ['query' => $query]));
                    @endphp
                    <p class="text-lg font-semibold text-slate-800">{{ __('storefront.product_not_found') }}</p>
                    <p class="mx-auto mt-1 mb-5 max-w-md px-4 text-sm text-slate-600">{{ __('storefront.search_empty_hint') }}</p>
                    <div class="flex flex-wrap justify-center gap-3 px-4">
                        <button type="button" onclick="resetFilters()" class="ec-btn ec-btn-outline">{{ __('storefront.reset_filters') }}</button>
                        @if ($notFoundWhatsapp !== '')
                            <a href="{{ $notFoundWhatsapp }}" target="_blank" rel="noopener noreferrer" class="ec-btn ec-btn-secondary" data-testid="search-empty-whatsapp">{{ __('storefront.search_ask_whatsapp') }}</a>
                        @endif
                    </div>
                    @if (!empty($browseCategories))
                        <p class="mt-8 text-sm font-semibold text-slate-800">{{ __('storefront.search_browse_categories') }}</p>
                        <div class="mt-3 flex flex-wrap justify-center gap-2 px-4" data-testid="search-empty-categories">
                            @foreach ($browseCategories as $browseCategory)
                                <a href="{{ $browseCategory['url'] }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:border-blue-700 hover:text-blue-700">{{ $browseCategory['name'] }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </main>
        </div>
    </section>
@endsection

@section('script')
@php
    $searchText = [
        'showAll' => __('storefront.show_all'),
        'collapse' => __('storefront.collapse'),
        'inStock' => __('storefront.in_stock'),
        'showingProducts' => __('storefront.showing_products', ['count' => ':count']),
        'showingResultsFor' => __('storefront.showing_results_for', ['count' => ':count', 'query' => ':query']),
    ];
@endphp
@include('partials.product-card-script')
<script>
    const query = @json($query);
    // Hasil cari per halaman dari server (FrontendController::catalogProducts view=search).
    let allProducts = @json($results ?? []);
    let resultsTotal = @json($resultsTotal ?? 0);
    const searchMainCategories = @json($searchMainCategories ?? []);
    const searchVariantFacets = @json((object) ($searchVariantFacets ?? []));
    const catalogUrl = @json($catalogUrl ?? '');
    const searchPageSize = 24;
    let searchPage = 1;
    let searchRequest = 0;
    const searchText = @json($searchText);
    const filterOptionPreviewLimit = 4;
    let selectedVariantFilters = {};

    function normalizeFilterValue(value) {
        return String(value || '').trim().toLowerCase();
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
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
        const searchValue = normalizeFilterValue(input.value);
        let visibleCount = 0;

        options.forEach((option) => {
            const visible = !searchValue || normalizeFilterValue(option.textContent).includes(searchValue);
            option.classList.toggle('hidden', !visible);
            if (visible) visibleCount++;
        });

        document.getElementById(emptyId)?.classList.toggle('hidden', visibleCount > 0);
    }

    function renderCategoryFilters() {
        const container = document.getElementById('categoryFilterList');
        container.innerHTML = searchMainCategories.map(cat => `
            <label class="filter-category-option flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" class="filter-cat accent-blue-500" value="${cat.slug}" onchange="applyFilters()">
                <span>${cat.name}</span>
            </label>
        `).join('');
    }

    function renderVariantFilters() {
        const container = document.getElementById('variantFilterList');
        const groups = new Map(Object.entries(searchVariantFacets || {}).map(([key, group]) => [key, {
            label: group.label,
            values: new Map(Object.entries(group.values || {})),
        }]));
        container.innerHTML = Array.from(groups.entries()).map(([groupKey, group]) => {
            const name = group.label;
            const values = group.values;
            return `<div class="filter-variant-group flat-filter-section" data-variant-group="${encodeURIComponent(groupKey)}">
                <button type="button"
                    class="filter-variant-group-toggle flex w-full items-center justify-between gap-3 text-left"
                    data-variant-group="${encodeURIComponent(groupKey)}"
                    aria-expanded="false"
                    onclick="toggleVariantGroup(this)">
                    <span class="text-sm font-semibold text-slate-700">${escapeHtml(name)}</span>
                    <i class="ri-arrow-down-s-line text-lg text-slate-400 transition-transform"></i>
                </button>
                <div class="filter-variant-panel hidden pt-3" data-variant-group="${encodeURIComponent(groupKey)}">
                    <div class="filter-variant-options space-y-2" data-variant-group="${encodeURIComponent(groupKey)}">${Array.from(values.entries()).map(([key, label]) => `
                        <label class="filter-variant-option flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" class="filter-variant accent-blue-500" data-variant-name="${encodeURIComponent(groupKey)}" data-variant-value="${encodeURIComponent(key)}" onchange="updateVariantOptionVisibility(this.dataset.variantName || ''); openCheckedVariantGroups(); applyFilters();">
                            <span>${escapeHtml(label)}</span>
                        </label>`).join('')}
                    </div>
                    <button type="button"
                        class="filter-variant-toggle mt-3 text-xs font-semibold text-blue-600 hover:text-blue-700 ${values.size <= filterOptionPreviewLimit ? 'hidden' : ''}"
                        data-variant-group="${encodeURIComponent(groupKey)}"
                        data-expanded="false"
                        onclick="toggleVariantOptions(this)">
                        ${searchText.showAll}
                    </button>
                </div>
            </div>`;
        }).join('');

        document.querySelectorAll('.filter-variant-options').forEach((group) => updateVariantOptionVisibility(group.dataset.variantGroup || ''));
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

    function toggleVariantOptions(button) {
        button.dataset.expanded = button.dataset.expanded === 'true' ? 'false' : 'true';
        updateVariantOptionVisibility(button.dataset.variantGroup || '');
    }

    function updateVariantOptionVisibility(group) {
        const toggle = document.querySelector(`.filter-variant-toggle[data-variant-group="${group}"]`);
        const options = Array.from(document.querySelectorAll(`.filter-variant-options[data-variant-group="${group}"] .filter-variant-option`));
        const isExpanded = toggle?.dataset.expanded === 'true';

        options.forEach((option, index) => {
            const isChecked = option.querySelector('.filter-variant')?.checked;
            const isVisible = isExpanded || index < filterOptionPreviewLimit || isChecked;
            option.classList.toggle('hidden', !isVisible);
        });

        if (toggle) {
            toggle.classList.toggle('hidden', options.length <= filterOptionPreviewLimit);
            toggle.textContent = isExpanded ? searchText.collapse : `${searchText.showAll} (${options.length})`;
        }
    }

    function collectVariantFilters() {
        selectedVariantFilters = {};
        document.querySelectorAll('.filter-variant:checked').forEach(input => {
            const name = decodeURIComponent(input.dataset.variantName || '');
            const value = decodeURIComponent(input.dataset.variantValue || '');
            if (!selectedVariantFilters[name]) selectedVariantFilters[name] = new Set();
            selectedVariantFilters[name].add(value);
        });
    }

    async function fetchResults(append = false) {
        collectVariantFilters();
        const ticket = ++searchRequest;
        const page = append ? searchPage + 1 : 1;
        const sort = document.getElementById('sortSel').value;
        const params = new URLSearchParams({ view: 'search', q: query || '', page: String(page), per_page: String(searchPageSize),
            sort: sort === 'relevant' ? 'relevance' : sort });
        document.querySelectorAll('.filter-cat:checked').forEach((el) => params.append('parents[]', el.value));
        if (document.getElementById('filterStock').checked) params.set('stock', '1');
        const ratingMin = Number(document.getElementById('ratingMin').value || 0);
        if (ratingMin > 0) params.set('rating', String(ratingMin));
        Object.entries(selectedVariantFilters).forEach(([name, values]) => values.forEach((value) => params.append(`variants[${name}][]`, value)));
        const button = document.getElementById('searchLoadMoreBtn');
        if (button) button.disabled = true;
        try {
            const res = await fetch(`${catalogUrl}?${params}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(String(res.status));
            const json = await res.json();
            if (ticket !== searchRequest) return;
            allProducts = append ? [...allProducts, ...json.data] : json.data;
            resultsTotal = Number(json.total || 0);
            searchPage = Number(json.page || page);
            renderProducts(allProducts);
        } catch (_) {
            if (ticket === searchRequest) document.getElementById('searchMeta').textContent = 'Gagal memuat produk. Coba lagi.';
        } finally {
            if (ticket === searchRequest && button) button.disabled = false;
        }
    }

    function loadMoreResults() {
        fetchResults(true);
    }

    function renderActiveChips() {
        const wrap = document.getElementById('activeFilters');
        const chips = [];
        document.querySelectorAll('.filter-cat:checked').forEach(el => {
            const text = el.parentElement.querySelector('span')?.textContent || el.value;
            chips.push(text);
        });
        if (document.getElementById('filterStock').checked) chips.push(searchText.inStock);
        const ratingMin = document.getElementById('ratingMin').value;
        if (Number(ratingMin) > 0) chips.push(`Rating ${ratingMin}+`);
        Object.entries(selectedVariantFilters).forEach(([name, values]) => values.forEach(v => chips.push(`${name}: ${v}`)));

        wrap.innerHTML = chips.map(chip => `<span class="filter-chip">${escapeHtml(chip)}</span>`).join('');
        wrap.classList.toggle('hidden', chips.length === 0);
    }

    function renderProducts(products) {
        const grid = document.getElementById('searchResultGrid');
        const empty = document.getElementById('emptyState');
        document.getElementById('resultCount').textContent = searchText.showingProducts.replace(':count', resultsTotal);
        document.getElementById('searchMeta').textContent = query
            ? searchText.showingResultsFor.replace(':count', resultsTotal).replace(':query', query)
            : searchText.showingProducts.replace(':count', resultsTotal);
        document.getElementById('searchLoadMoreWrapper')?.classList.toggle('hidden', products.length >= resultsTotal);

        if (!products.length) {
            grid.innerHTML = '';
            empty.classList.remove('hidden');
            return;
        }
        empty.classList.add('hidden');

        grid.innerHTML = products.map((p) => storefrontProductCard(p)).join('');
    }

    function applyFilters() {
        collectVariantFilters();
        renderActiveChips();
        fetchResults();
    }

    function resetFilters() {
        document.querySelectorAll('.filter-cat, .filter-variant').forEach(el => el.checked = false);
        const categorySearch = document.getElementById('searchCategorySearch');
        if (categorySearch) {
            categorySearch.value = '';
            searchCategoryOptions(categorySearch, 'categoryFilterList', 'searchCategoryEmpty');
        }
        document.getElementById('filterStock').checked = false;
        document.getElementById('ratingMin').value = '0';
        document.getElementById('sortSel').value = 'relevant';
        selectedVariantFilters = {};
        document.querySelectorAll('.filter-variant-toggle').forEach((el) => {
            el.dataset.expanded = 'false';
        });
        document.querySelectorAll('.filter-variant-options').forEach((group) => updateVariantOptionVisibility(group.dataset.variantGroup || ''));
        document.querySelectorAll('.filter-variant-group-toggle').forEach((el) => setVariantGroupExpanded(el.dataset.variantGroup || '', false));
        applyFilters();
    }

    const mobileFilterDrawer = {
        closeTimer: null,
        isDragging: false,
        startY: 0,
        currentY: 0,
        initialized: false,
    };

    function getMobileFilterElements() {
        const sidebar = document.getElementById('filterSidebar');
        const panel = document.getElementById('filterPanel');
        const handle = document.getElementById('filterDrawerHandle');
        return { sidebar, panel, handle };
    }

    function syncMobileFilterDrawerMode() {
        const { sidebar, panel } = getMobileFilterElements();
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
        const { sidebar, panel } = getMobileFilterElements();
        if (!sidebar || !panel || window.innerWidth >= 1024) return;

        syncMobileFilterDrawerMode();
        clearTimeout(mobileFilterDrawer.closeTimer);
        sidebar.classList.remove('hidden');
        panel.style.transform = '';
        panel.style.transition = '';
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            sidebar.classList.add('mobile-filter-open');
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

    function initMobileFilterDrawer() {
        if (mobileFilterDrawer.initialized) return;

        const { panel, handle } = getMobileFilterElements();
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

        handle.addEventListener('touchstart', startDrag, { passive: true });
        window.addEventListener('touchmove', onDrag, { passive: false });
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

    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('filterSidebar');
        if (sidebar && sidebar.classList.contains('mobile-filter-open') && e.target === sidebar) closeMobileFilter();
    });

    initMobileFilterDrawer();
    syncMobileFilterDrawerMode();
    renderCategoryFilters();
    renderVariantFilters();
    renderActiveChips();
    renderProducts(allProducts);
</script>
@endsection
