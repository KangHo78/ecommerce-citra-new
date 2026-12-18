@php
    $inputClass = 'w-full px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:text-slate-200';
    $selectedIcon = old('icon', $sector->icon ?: array_key_first(\App\Models\ProjectSector::ICONS));
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="sectorName" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Bidang (Indonesia)</label>
            <input id="sectorName" type="text" name="name" maxlength="100" value="{{ old('name', $sector->name) }}"
                class="{{ $inputClass }}" placeholder="Contoh: Minyak & Gas" required>
            @error('name')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="sectorNameEn" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Bidang (English)</label>
            <input id="sectorNameEn" type="text" name="name_en" maxlength="100" value="{{ old('name_en', $sector->name_en) }}"
                class="{{ $inputClass }}" placeholder="Contoh: Oil & Gas">
            <p class="mt-1.5 text-xs text-slate-400">Opsional. Jika kosong, versi bahasa Inggris memakai nama Indonesia.</p>
            @error('name_en')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div x-data="{ icon: @js($selectedIcon) }">
        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ikon</span>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4" role="radiogroup" aria-label="Ikon bidang proyek">
            @foreach (\App\Models\ProjectSector::ICONS as $iconClass => $iconLabel)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-sm transition"
                    :class="icon === @js($iconClass) ? 'border-blue-500 bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300' : 'border-slate-200 text-slate-600 hover:border-slate-300 dark:border-slate-600 dark:text-slate-300'">
                    <input type="radio" name="icon" value="{{ $iconClass }}" class="sr-only" x-model="icon" @checked($selectedIcon === $iconClass)>
                    <i class="{{ $iconClass }} text-lg" aria-hidden="true"></i>
                    <span class="truncate">{{ $iconLabel }}</span>
                </label>
            @endforeach
        </div>
        @error('icon')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="sectorSort" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Urutan Tampil</label>
            <input id="sectorSort" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $sector->sort_order ?? 0) }}"
                class="{{ $inputClass }}" placeholder="1">
            <p class="mt-1.5 text-xs text-slate-400">Angka kecil tampil lebih dulu.</p>
            @error('sort_order')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex items-center md:pt-8">
            <label class="inline-flex items-center gap-3 text-sm font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="is_active" value="1" @checked(old('_token') !== null ? (bool) old('is_active') : ($sector->exists ? $sector->is_active : true))
                    class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                Tampilkan di beranda
            </label>
        </div>
    </div>
</div>
