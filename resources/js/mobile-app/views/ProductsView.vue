<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import MobileCatalogState from '../components/MobileCatalogState.vue';
import MobileProductCard from '../components/MobileProductCard.vue';
import MobileSearchLauncher from '../components/MobileSearchLauncher.vue';
import { request } from '../services/api';
import { trackMobileEvent } from '../services/telemetry';

const config = inject('mobileConfig');
const route = useRoute();
const router = useRouter();
const products = ref([]);
const meta = ref(null);
const loading = ref(true);
const loadingMore = ref(false);
const error = ref('');
const loadMoreError = ref('');
const sentinel = ref(null);
let controller;
let observer;

// Simpan daftar terakhir di memori agar saat kembali dari detail produk
// item yang sudah dimuat (dan posisi scroll) tetap ada.
let listCache = null;
const hasMore = computed(() => Boolean(meta.value && meta.value.current_page < meta.value.last_page));

const isCategory = computed(() => route.name === 'category-products');
// Nama kategori diambil dari produk pertama, supaya judul langsung menyebut kategorinya.
const categoryName = computed(() => {
    const category = products.value[0]?.category;
    if (!category) return '';
    return category.slug === route.params.slug ? category.name : (category.parent_slug === route.params.slug ? category.parent_name : '');
});
const title = computed(() => isCategory.value ? (categoryName.value || 'Produk kategori') : (route.query.q ? `Hasil “${route.query.q}”` : 'Semua Produk'));
const askUrl = computed(() => {
    if (!config?.supportWhatsapp) return '';
    try {
        const url = new URL(config.supportWhatsapp, window.location.origin);
        const wanted = route.query.q ? `"${route.query.q}"` : 'produk';
        url.searchParams.set('text', `Halo, saya mencari ${wanted} di BOQ tapi belum menemukannya. Apakah barangnya tersedia?`);
        return url.toString();
    } catch {
        return config.supportWhatsapp;
    }
});
const filters = ref({
    sort: String(route.query.sort || 'newest'),
    in_stock: route.query.in_stock === '1',
    min_price: String(route.query.min_price || ''),
    max_price: String(route.query.max_price || ''),
});

const buildParams = (page) => {
    const params = new URLSearchParams();
    if (route.query.q) params.set('q', String(route.query.q));
    if (route.params.slug) params.set('category', String(route.params.slug));
    ['sort', 'in_stock', 'min_price', 'max_price'].forEach((key) => {
        if (route.query[key]) params.set(key, String(route.query[key]));
    });
    if (page > 1) params.set('page', String(page));
    return params;
};

const load = async () => {
    controller?.abort();
    controller = new AbortController();
    error.value = '';
    loadMoreError.value = '';
    loadingMore.value = false;

    if (listCache && listCache.key === route.fullPath) {
        products.value = listCache.products;
        meta.value = listCache.meta;
        loading.value = false;
        return;
    }

    loading.value = true;
    products.value = [];
    meta.value = null;

    try {
        const response = await request(`/api/mobile/v1/products?${buildParams(1).toString()}`, { signal: controller.signal });
        products.value = response.data || [];
        meta.value = response.meta || null;
        listCache = { key: route.fullPath, products: products.value, meta: meta.value };
        if (route.query.q) trackMobileEvent('search_results_viewed', { result_count: meta.value?.total ?? products.value.length }, route.name);
    } catch (exception) {
        if (exception.name !== 'AbortError') error.value = exception.message || 'Produk belum dapat dimuat.';
    } finally {
        loading.value = false;
    }
};

const loadMore = async () => {
    if (loading.value || loadingMore.value || !hasMore.value) return;
    loadingMore.value = true;
    loadMoreError.value = '';
    const signal = controller?.signal;

    try {
        const response = await request(`/api/mobile/v1/products?${buildParams(meta.value.current_page + 1).toString()}`, { signal });
        const seen = new Set(products.value.map((product) => product.id));
        products.value = [...products.value, ...(response.data || []).filter((product) => !seen.has(product.id))];
        meta.value = response.meta || meta.value;
        listCache = { key: route.fullPath, products: products.value, meta: meta.value };
    } catch (exception) {
        if (exception.name !== 'AbortError') loadMoreError.value = exception.message || 'Produk berikutnya gagal dimuat.';
    } finally {
        loadingMore.value = false;
    }
};

const applyFilters = () => {
    const query = { ...route.query };
    delete query.page;
    ['sort', 'min_price', 'max_price'].forEach((key) => {
        if (filters.value[key]) query[key] = filters.value[key];
        else delete query[key];
    });
    if (filters.value.in_stock) query.in_stock = '1';
    else delete query.in_stock;
    router.replace({ query });
};

const resetFilters = () => {
    filters.value = { sort: 'newest', in_stock: false, min_price: '', max_price: '' };
    router.replace({ query: route.query.q ? { q: route.query.q } : {} });
};

onMounted(() => {
    if (!('IntersectionObserver' in window)) return;
    observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting) && !loadMoreError.value) loadMore();
    }, { rootMargin: '600px 0px' });
    watch(sentinel, (element, previous) => {
        if (previous) observer.unobserve(previous);
        if (element) observer.observe(element);
    }, { immediate: true });
});

onBeforeUnmount(() => {
    observer?.disconnect();
    controller?.abort();
});

watch(() => route.fullPath, () => {
    filters.value = {
        sort: String(route.query.sort || 'newest'),
        in_stock: route.query.in_stock === '1',
        min_price: String(route.query.min_price || ''),
        max_price: String(route.query.max_price || ''),
    };
    load();
}, { immediate: true });
</script>

<template>
    <section class="mobile-screen" aria-labelledby="mobile-route-heading">
        <RouterLink v-if="isCategory" :to="{ name: 'categories' }" class="mobile-back-link">← Semua kategori</RouterLink>
        <h1 id="mobile-route-heading" tabindex="-1">{{ title }}</h1>
        <div class="mobile-search-sticky"><MobileSearchLauncher :value="String(route.query.q || '')" /></div>

        <details class="mobile-filter-panel">
            <summary>Filter & urutkan <span v-if="meta">{{ meta.total }} produk</span></summary>
            <div class="mobile-filter-fields">
                <label>Urutkan
                    <select v-model="filters.sort">
                        <option value="newest">Terbaru</option>
                        <option value="best_selling">Terlaris</option>
                        <option value="price_asc">Harga terendah</option>
                        <option value="price_desc">Harga tertinggi</option>
                        <option value="name_asc">Nama A–Z</option>
                        <option value="name_desc">Nama Z–A</option>
                        <option value="size_asc">Ukuran terkecil</option>
                        <option value="size_desc">Ukuran terbesar</option>
                    </select>
                </label>
                <div class="mobile-price-filter">
                    <label>Harga minimum<input v-model="filters.min_price" type="number" min="0" inputmode="numeric" /></label>
                    <label>Harga maksimum<input v-model="filters.max_price" type="number" min="0" inputmode="numeric" /></label>
                </div>
                <label class="mobile-check"><input v-model="filters.in_stock" type="checkbox" /> Hanya stok tersedia</label>
                <div class="mobile-filter-actions">
                    <button type="button" class="mobile-secondary-button" @click="resetFilters">Reset</button>
                    <button type="button" class="mobile-primary-button" @click="applyFilters">Terapkan</button>
                </div>
            </div>
        </details>
        <p v-if="!loading && !error && products.length && config.taxNote" class="mobile-tax-note">{{ config.taxNote }}</p>

        <div v-if="loading" class="mobile-product-grid" aria-label="Memuat produk" aria-busy="true">
            <div v-for="item in 6" :key="item" class="mobile-product-skeleton"></div>
        </div>
        <MobileCatalogState v-else-if="error" title="Produk gagal dimuat" :message="error" :retry="load" />
        <MobileCatalogState v-else-if="!products.length" title="Produk tidak ditemukan" message="Periksa ejaan, pakai kata yang lebih umum, atau tanyakan ke tim kami.">
            <div class="mobile-empty-actions">
                <a v-if="askUrl" :href="askUrl" target="_blank" rel="noopener noreferrer" class="mobile-primary-button">Tanya via WhatsApp</a>
                <RouterLink :to="{ name: 'categories' }" class="mobile-secondary-button">Lihat semua kategori</RouterLink>
            </div>
        </MobileCatalogState>
        <div v-else class="mobile-product-grid">
            <MobileProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>

        <div v-if="!loading && !error && products.length" class="mobile-infinite-status" aria-live="polite">
            <template v-if="hasMore">
                <div v-if="loadingMore" class="mobile-product-grid" aria-label="Memuat produk berikutnya" aria-busy="true">
                    <div v-for="item in 2" :key="item" class="mobile-product-skeleton"></div>
                </div>
                <template v-else-if="loadMoreError">
                    <p>{{ loadMoreError }}</p>
                    <button type="button" class="mobile-secondary-button" @click="loadMore">Coba lagi</button>
                </template>
                <template v-else>
                    <!-- Dipasang ulang setiap selesai memuat agar observer memicu halaman berikutnya bila masih terlihat. -->
                    <div ref="sentinel" class="mobile-infinite-sentinel" aria-hidden="true"></div>
                    <button type="button" class="mobile-secondary-button" @click="loadMore">Muat lebih banyak</button>
                </template>
            </template>
            <p v-else-if="meta && meta.last_page > 1">Semua {{ meta.total }} produk sudah ditampilkan</p>
        </div>
    </section>
</template>
