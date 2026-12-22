<script setup>
import { computed, inject, onMounted, reactive, ref, watch } from 'vue';
import { request } from '../services/api';

// Data pengiriman tamu: hanya dipakai untuk pesanan ini, tidak disimpan sebagai alamat.
const emit = defineEmits(['update:modelValue', 'destination-change']);
defineProps({ modelValue: { type: Object, default: null } });

const config = inject('mobileConfig');
const error = ref('');
const locations = reactive({ provinces: [], cities: [], districts: [], subdistricts: [] });
const form = reactive({ name: '', email: '', phone: '', province_id: null, city_id: null, district_id: null, subdistrict_id: null, province: '', city: '', district: '', postal_code: '', destination_id: null, address_line: '' });
const itemName = (item) => String(item?.label || item?.name || '');
const find = (type, id) => locations[type].find((entry) => Number(entry.id) === Number(id));

const fetchLocations = async (type, query = '') => {
    error.value = '';
    try {
        const response = await request(`${config.apiBase}/checkout/locations/${type}${query}`);
        locations[type] = response.data || [];
    } catch (exception) {
        error.value = exception.message || 'Daftar wilayah belum dapat dimuat.';
    }
};

// Mengganti wilayah atas mengosongkan pilihan di bawahnya agar tujuan ongkir tidak tertinggal.
const levels = ['cities', 'districts', 'subdistricts'];
const fields = { cities: 'city_id', districts: 'district_id', subdistricts: 'subdistrict_id' };
const resetFrom = (type) => {
    levels.slice(levels.indexOf(type)).forEach((level) => {
        locations[level] = [];
        form[fields[level]] = null;
    });
    form.destination_id = null;
    form.postal_code = '';
};

const selectProvince = async () => {
    form.province = itemName(find('provinces', form.province_id));
    form.city = '';
    form.district = '';
    resetFrom('cities');
    if (form.province_id) await fetchLocations('cities', `?province_id=${form.province_id}`);
};
const selectCity = async () => {
    form.city = itemName(find('cities', form.city_id));
    form.district = '';
    resetFrom('districts');
    if (form.city_id) await fetchLocations('districts', `?city_id=${form.city_id}`);
};
const selectDistrict = async () => {
    form.district = itemName(find('districts', form.district_id));
    resetFrom('subdistricts');
    if (form.district_id) await fetchLocations('subdistricts', `?district_id=${form.district_id}`);
};
const selectSubdistrict = () => {
    const item = find('subdistricts', form.subdistrict_id);
    form.destination_id = Number(item?.destination_id || item?.id || 0) || null;
    form.postal_code = String(item?.zip_code || item?.postal_code || '');
};

const payload = computed(() => {
    const data = {
        guest_name: form.name.trim(),
        guest_email: form.email.trim().toLowerCase(),
        guest_phone: form.phone.trim(),
        shipping_address_line: form.address_line.trim(),
        shipping_city: form.city,
        shipping_district: form.district,
        shipping_province: form.province,
        shipping_postal_code: form.postal_code.trim(),
        shipping_destination_id: form.destination_id,
    };
    let issue = '';
    if (!Object.entries(data).every(([key, value]) => key === 'shipping_district' || Boolean(value))) issue = 'Lengkapi data penerima dan alamat.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.guest_email)) issue = 'Format email belum benar.';
    else if (!/^[0-9+().\s-]{8,20}$/.test(data.guest_phone)) issue = 'Format nomor telepon belum benar.';

    return { data, issue };
});

watch(payload, (value) => emit('update:modelValue', value), { immediate: true });
watch(() => form.destination_id, (value) => emit('destination-change', value));
onMounted(() => fetchLocations('provinces'));
</script>

<template>
    <div class="mobile-tax-form mobile-guest-form" data-testid="mobile-guest-form">
        <label>Nama penerima<input v-model="form.name" type="text" maxlength="255" autocomplete="name" required /></label>
        <label>Email<input v-model="form.email" type="email" maxlength="255" autocomplete="email" inputmode="email" required /></label>
        <label>Nomor telepon<input v-model="form.phone" type="tel" maxlength="20" autocomplete="tel" inputmode="tel" required /></label>
        <p v-if="error" class="mobile-inline-error" role="alert">{{ error }} <button v-if="!locations.provinces.length" type="button" class="mobile-text-button" @click="fetchLocations('provinces')">Coba lagi</button></p>
        <label>Provinsi<select v-model="form.province_id" required @change="selectProvince"><option :value="null">Pilih provinsi</option><option v-for="item in locations.provinces" :key="item.id" :value="item.id">{{ itemName(item) }}</option></select></label>
        <label>Kota/Kabupaten<select v-model="form.city_id" required :disabled="!locations.cities.length" @change="selectCity"><option :value="null">Pilih kota</option><option v-for="item in locations.cities" :key="item.id" :value="item.id">{{ itemName(item) }}</option></select></label>
        <label>Kecamatan<select v-model="form.district_id" required :disabled="!locations.districts.length" @change="selectDistrict"><option :value="null">Pilih kecamatan</option><option v-for="item in locations.districts" :key="item.id" :value="item.id">{{ itemName(item) }}</option></select></label>
        <label>Kelurahan<select v-model="form.subdistrict_id" required :disabled="!locations.subdistricts.length" @change="selectSubdistrict"><option :value="null">Pilih kelurahan</option><option v-for="item in locations.subdistricts" :key="item.id" :value="item.id">{{ itemName(item) }}</option></select></label>
        <label>Kode pos<input v-model="form.postal_code" type="text" maxlength="20" inputmode="numeric" autocomplete="postal-code" required /></label>
        <label>Alamat lengkap<textarea v-model="form.address_line" rows="3" maxlength="2000" autocomplete="street-address" required></textarea></label>
    </div>
</template>
