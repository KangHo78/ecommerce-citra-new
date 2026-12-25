<script setup>
import { computed, nextTick, ref, watch } from 'vue';

// Ukuran lain dari barang yang sama; tiap ukuran adalah produk sendiri, jadi memilih ukuran = membuka produknya.
const props = defineProps({
    sizes: { type: Array, required: true },
    formatPrice: { type: Function, required: true },
});

const LIMIT = 12;
const expanded = ref(false);
const list = ref(null);
const visible = computed(() => {
    if (expanded.value || props.sizes.length <= LIMIT) return props.sizes;
    const current = props.sizes.findIndex((size) => size.is_current);
    const start = Math.min(Math.max(0, current - LIMIT / 2), props.sizes.length - LIMIT);
    return props.sizes.slice(start, start + LIMIT);
});

const expand = async () => {
    expanded.value = true;
    await nextTick();
    list.value?.querySelector('a, [aria-current]')?.focus();
};
watch(() => props.sizes, () => { expanded.value = false; });
</script>

<template>
    <section class="mobile-variant-picker" aria-labelledby="mobile-size-heading" data-testid="mobile-size-picker">
        <h2 id="mobile-size-heading">Pilih ukuran</h2>
        <div ref="list" class="mobile-variant-chips">
            <RouterLink
                v-for="size in visible"
                :key="size.id"
                :to="{ name: 'product', params: { slug: size.slug } }"
                replace
                :aria-current="size.is_current ? 'true' : undefined"
                :class="['mobile-variant-chip', { 'is-selected': size.is_current, 'is-unavailable': !size.available }]"
            >
                <strong>{{ size.size }}</strong>
                <small>{{ size.price > 0 ? formatPrice(size.price) : 'Tanya harga' }}</small>
            </RouterLink>
        </div>
        <button v-if="!expanded && sizes.length > visible.length" type="button" class="mobile-variant-more" @click="expand">Lihat semua {{ sizes.length }} ukuran</button>
    </section>
</template>
