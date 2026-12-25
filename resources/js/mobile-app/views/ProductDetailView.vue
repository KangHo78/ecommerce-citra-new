<script setup>
import { computed, inject, nextTick, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import MobileCatalogState from '../components/MobileCatalogState.vue';
import MobileIcon from '../components/MobileIcon.vue';
import MobileProductCard from '../components/MobileProductCard.vue';
import MobileProductGallery from '../components/MobileProductGallery.vue';
import MobileSizePicker from '../components/MobileSizePicker.vue';
import MobileVariantSelector from '../components/MobileVariantSelector.vue';
import { request } from '../services/api';
import { sanitizeHtml } from '../services/html';
import { attributeText, differingCodes, usableAttributes } from '../services/variants';
import { useCommerceStore } from '../stores/commerce';
import { trackMobileEvent } from '../services/telemetry';
import { useSessionStore } from '../stores/session';

const config = inject('mobileConfig');
const route = useRoute();
const router = useRouter();
const session = useSessionStore();
const commerce = useCommerceStore();
const product = ref(null);
const selectedVariantId = ref(null);
const loading = ref(true);
const error = ref('');
const shareStatus = ref('');
const actionStatus = ref('');
const quantity = ref(1);
const headingElement = ref(null);
const relatedProducts = ref([]);
const relatedLoading = ref(false);

const selectedVariant = computed(() => product.value?.variants.find((variant) => variant.id === selectedVariantId.value) || product.value?.variants[0]);
const descriptionHtml = computed(() => sanitizeHtml(product.value?.description));
const variantDiffCodes = computed(() => differingCodes(product.value?.variants || []));
const selectedVariantSpecs = computed(() => usableAttributes(selectedVariant.value));
const galleryImages = computed(() => {
    if (!product.value) return [];
    const images = [
        product.value.image,
        ...(product.value.images || []),
        ...product.value.variants.map((variant) => variant.image),
        product.value.specification_image,
    ].filter((image) => typeof image === 'string' && image !== '');
    const unique = [...new Set(images)];
    return unique.length ? unique : ['/imgs/product-placeholder.svg'];
});
const formatPrice = (value) => value === null || value === undefined
    ? 'Hubungi kami'
    : new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

const priceWithTax = computed(() => {
    const price = selectedVariant.value?.price ?? product.value?.price_min;
    return product.value?.tax && price ? Math.round(price * (1 + product.value.tax.rate / 100)) : null;
});

const stockUrl = computed(() => {
    if (!config?.supportWhatsapp || !product.value) return '';
    try {
        const url = new URL(config.supportWhatsapp, window.location.origin);
        url.searchParams.set('text', `Halo, saya ingin menanyakan stok dan estimasi kirim ${product.value.name} (SKU ${selectedVariant.value?.sku || '-'}).`);
        return url.toString();
    } catch {
        return config.supportWhatsapp;
    }
});

const load = async () => {
    loading.value = true;
    error.value = '';
    quantity.value = 1;
    try {
        const response = await request(`/api/mobile/v1/products/${encodeURIComponent(route.params.slug)}`);
        product.value = response.data;
        loadRelated(route.params.slug);
        selectedVariantId.value = response.data.variants.find((variant) => variant.in_stock)?.id || response.data.variants[0]?.id;
        if (session.user) await commerce.fetchWishlist().catch(() => {});
        await nextTick();
        requestAnimationFrame(() => headingElement.value?.focus({ preventScroll: true }));
    } catch (exception) {
        error.value = exception.status === 404 ? 'Produk tidak ditemukan atau sudah tidak tersedia.' : exception.message;
    } finally {
        loading.value = false;
    }
};

const loadRelated = async (slug) => {
    relatedLoading.value = true;
    relatedProducts.value = [];
    try {
        const response = await request(`/api/mobile/v1/products/${encodeURIComponent(slug)}/related`);
        if (route.params.slug === slug) relatedProducts.value = response.data || [];
    } catch {
        relatedProducts.value = [];
    } finally {
        if (route.params.slug === slug) relatedLoading.value = false;
    }
};

const requireLogin = async () => {
    if (session.user) return true;
    await router.push({ name: 'login', query: { return: route.fullPath } });
    return false;
};

const normalizeQuantity = () => {
    quantity.value = Math.max(1, Math.floor(Number(quantity.value) || 1));

    return quantity.value;
};

const buyNow = async () => {
    actionStatus.value = '';
    try {
        await commerce.buyNow(selectedVariant.value.id, normalizeQuantity());
        await router.push({ name: 'checkout', query: { source: 'buy_now', product: product.value.slug } });
    } catch (exception) {
        actionStatus.value = exception.message;
    }
};

const addToCart = async () => {
    if (!await requireLogin()) return;
    actionStatus.value = '';
    try {
        await commerce.addCartItem(selectedVariant.value.id, normalizeQuantity());
        trackMobileEvent('cart_item_added', { item_count: quantity.value }, route.name);
        actionStatus.value = 'Produk ditambahkan ke keranjang.';
    } catch (exception) {
        actionStatus.value = exception.message;
    }
};

const toggleWishlist = async () => {
    if (!await requireLogin()) return;
    const wished = !commerce.isWished(product.value.slug);
    try {
        await commerce.setWishlist(product.value.slug, wished);
        actionStatus.value = wished ? 'Produk disimpan ke wishlist.' : 'Produk dihapus dari wishlist.';
    } catch (exception) {
        actionStatus.value = exception.message;
    }
};

const share = async () => {
    const data = { title: product.value.name, text: product.value.name, url: window.location.href };
    try {
        if (navigator.share) await navigator.share(data);
        else await navigator.clipboard.writeText(window.location.href);
        shareStatus.value = navigator.share ? 'Produk dibagikan.' : 'Tautan disalin.';
    } catch (exception) {
        if (exception.name !== 'AbortError') shareStatus.value = 'Tautan belum dapat dibagikan.';
    }
};

watch(() => route.params.slug, load, { immediate: true });
</script>

<template>
    <section class="mobile-screen mobile-product-detail" aria-labelledby="mobile-route-heading">
        <RouterLink :to="{ name: 'categories' }" class="mobile-back-link">← Katalog</RouterLink>

        <div v-if="loading" class="mobile-detail-skeleton" aria-label="Memuat detail produk" aria-busy="true"></div>
        <MobileCatalogState v-else-if="error" title="Detail produk gagal dimuat" :message="error" :retry="load" />

        <template v-else-if="product">
            <MobileProductGallery
                :images="galleryImages"
                :alt="product.name"
                :focus-image="selectedVariant?.image || ''"
            />
            <p v-if="product.is_illustration" class="mobile-tax-note">Foto ilustrasi. Bentuk dan ukuran barang bisa berbeda.</p>
            <div class="mobile-detail-heading">
                <div>
                    <span class="mobile-eyebrow">{{ product.category.name || 'Produk' }}</span>
                    <h1 id="mobile-route-heading" ref="headingElement" tabindex="-1">{{ product.name }}</h1>
                </div>
                <button type="button" class="mobile-share-button" aria-label="Bagikan produk" @click="share">↗</button>
            </div>
            <p class="mobile-share-status" aria-live="polite">{{ shareStatus }}</p>
            <p class="mobile-detail-price">{{ formatPrice(selectedVariant?.price ?? product.price_min) }}</p>
            <p v-if="product.tax" class="mobile-tax-note">{{ product.tax.label }}<template v-if="priceWithTax !== null"> | {{ formatPrice(priceWithTax) }} termasuk pajak</template></p>
            <p class="mobile-detail-seller">Dijual oleh <strong>{{ product.seller.name }}</strong></p>

            <MobileSizePicker v-if="product.sizes?.length" :sizes="product.sizes" :format-price="formatPrice" />

            <section v-if="product.variants.length > 1" class="mobile-variant-picker" aria-labelledby="mobile-variant-heading">
                <h2 id="mobile-variant-heading">Pilih varian</h2>
                <MobileVariantSelector
                    v-model="selectedVariantId"
                    :variants="product.variants"
                    :format-price="formatPrice"
                    @select="trackMobileEvent('variant_selected', {}, route.name)"
                />
            </section>

            <section class="mobile-quantity-picker" aria-label="Jumlah pembelian">
                <span id="mobile-quantity-label">Jumlah</span>
                <div>
                    <button type="button" :disabled="quantity <= 1" aria-label="Kurangi jumlah" @click="quantity = Math.max(1, normalizeQuantity() - 1)">−</button>
                    <input v-model="quantity" type="number" min="1" step="1" inputmode="numeric" aria-labelledby="mobile-quantity-label" @change="normalizeQuantity" />
                    <button type="button" aria-label="Tambah jumlah" @click="quantity = normalizeQuantity() + 1">+</button>
                </div>
            </section>

            <p v-if="product.availability_note" class="mobile-tax-note">{{ product.availability_note }} <a v-if="stockUrl" :href="stockUrl" target="_blank" rel="noopener noreferrer">Tanya stok dulu</a></p>

            <section v-if="selectedVariantSpecs.length || product.name_specs?.length || selectedVariant?.sku" class="mobile-detail-section">
                <h2>{{ product.variants.length > 1 ? 'Detail varian terpilih' : 'Detail produk' }}</h2>
                <dl class="mobile-specifications">
                    <template v-if="selectedVariant?.sku">
                        <dt>SKU</dt>
                        <dd>{{ selectedVariant.sku }}</dd>
                    </template>
                    <template v-for="spec in product.name_specs || []" :key="spec.label">
                        <dt>{{ spec.label }}</dt>
                        <dd>{{ spec.value }}</dd>
                    </template>
                    <template v-for="attribute in selectedVariantSpecs" :key="attribute.code">
                        <dt>{{ attribute.name }}</dt>
                        <dd :class="{ 'is-highlight': variantDiffCodes.includes(attribute.code) }">{{ attributeText(attribute) }}</dd>
                    </template>
                </dl>
            </section>

            <section class="mobile-detail-section">
                <h2>Deskripsi</h2>
                <div v-if="descriptionHtml" class="mobile-rich-text" v-html="descriptionHtml"></div>
                <p v-else>Deskripsi produk belum tersedia.</p>
            </section>

            <section v-if="product.specifications.length" class="mobile-detail-section">
                <h2>Spesifikasi</h2>
                <dl class="mobile-specifications">
                    <template v-for="specification in product.specifications" :key="specification.code">
                        <dt>{{ specification.name }}</dt>
                        <dd>{{ specification.values.join(', ') }}{{ specification.unit ? ` ${specification.unit}` : '' }}</dd>
                    </template>
                </dl>
            </section>

            <section
                v-if="relatedLoading || relatedProducts.length"
                class="mobile-related-products"
                aria-labelledby="mobile-related-heading"
                data-testid="mobile-related-products"
            >
                <div class="mobile-section-heading">
                    <h2 id="mobile-related-heading">Produk yang mungkin kamu suka</h2>
                </div>
                <div v-if="relatedLoading" class="mobile-product-grid" aria-label="Memuat rekomendasi produk" aria-busy="true">
                    <div v-for="item in 4" :key="item" class="mobile-product-skeleton"></div>
                </div>
                <div v-else class="mobile-product-grid">
                    <MobileProductCard v-for="related in relatedProducts" :key="related.id" :product="related" />
                </div>
            </section>

            <div class="mobile-detail-action">
                <p aria-live="polite">{{ actionStatus }}</p>
                <div>
                    <button type="button" class="mobile-secondary-button mobile-wishlist-toggle" :disabled="commerce.loading" :aria-pressed="commerce.isWished(product.slug)" :aria-label="commerce.isWished(product.slug) ? 'Tersimpan di Wishlist' : 'Wishlist'" @click="toggleWishlist">
                        <MobileIcon name="heart" :size="18" :filled="commerce.isWished(product.slug)" />
                    </button>
                    <button type="button" class="mobile-secondary-button" :disabled="!selectedVariant?.in_stock || commerce.loading" aria-label="Tambah ke Keranjang" @click="addToCart">
                        + Keranjang
                    </button>
                    <button type="button" class="mobile-primary-button" :disabled="!selectedVariant?.in_stock || commerce.loading" @click="buyNow">
                        Beli Sekarang
                    </button>
                </div>
            </div>
        </template>
    </section>
</template>
