<script setup>
import { computed } from 'vue';
import { useImageFallback } from '../services/images';

const props = defineProps({
    product: { type: Object, required: true },
    eager: { type: Boolean, default: false },
});

const formatPrice = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
const hasRange = computed(() => props.product.price_max !== null && props.product.price_max !== undefined && props.product.price_max > props.product.price_min);
const hasPrice = computed(() => props.product.price_min !== null && props.product.price_min !== undefined);
const callToAction = computed(() => {
    if (props.product.size_count > 1) return 'Pilih Ukuran';
    return props.product.in_stock && props.product.variants_count > 1 ? 'Pilih Varian' : 'Lihat Detail';
});
</script>

<template>
    <RouterLink :to="{ name: 'product', params: { slug: product.slug } }" :class="['mobile-product-card', { 'is-out': !product.in_stock }]">
        <div class="mobile-product-image-wrap">
            <img
                :src="product.image || '/imgs/product-placeholder.svg'"
                :alt="product.name"
                :class="['mobile-product-image', { 'is-illustration': product.is_illustration }]"
                :loading="eager ? 'eager' : 'lazy'"
                @error="useImageFallback"
            />
            <span v-if="product.is_illustration" class="mobile-illustration-label">Foto ilustrasi</span>
            <span v-if="!product.in_stock" class="mobile-stock-badge is-empty">Stok habis</span>
        </div>
        <div class="mobile-product-body">
            <strong>{{ product.name }}</strong>
            <span class="mobile-product-variant">{{ product.size_summary || product.variant_summary || product.category?.name || product.sku }}</span>
            <span class="mobile-product-price">
                <small v-if="hasRange">Mulai</small>
                {{ hasPrice ? formatPrice(product.price_min) : 'Hubungi kami' }}
            </span>
            <span v-if="product.seller?.name" class="mobile-product-seller">{{ product.seller.name }}</span>
            <span class="mobile-product-cta" aria-hidden="true">{{ callToAction }}</span>
        </div>
    </RouterLink>
</template>
