@extends('layouts.app')

@section('title', 'Bidang Proyek')

@section('content')
    <main class="flex-1 p-4 sm:p-6 mt-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Bidang Proyek</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar bidang yang tampil di bagian "Bantuan Proyek" pada beranda toko.</p>
            </div>
            @if (auth()->user()?->hasAdminPermission('project_sectors.create'))
                <a href="{{ route('project-sectors.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700 dark:shadow-blue-900/40">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Tambah Bidang
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-mobile-cards data-mobile-primary-column="2">
                    <thead class="bg-slate-50 dark:bg-slate-700/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-500 dark:text-slate-400">Urutan</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-500 dark:text-slate-400">Bidang</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-500 dark:text-slate-400">Nama (English)</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-500 dark:text-slate-400" title="Produk yang atribut Project-nya berisi nama bidang ini (diisi di ERP)">Produk</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-500 dark:text-slate-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @forelse ($sectors as $sector)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                                <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400">{{ $sector->sort_order }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-lg text-blue-700 dark:bg-blue-500/10 dark:text-blue-300" aria-hidden="true">
                                            <i class="{{ $sector->icon }}"></i>
                                        </span>
                                        <div>
                                            <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $sector->name }}</div>
                                            <div class="mt-0.5 text-xs text-slate-400">{{ $sector->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400">{{ $sector->name_en ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ number_format($sector->products_count ?? 0, 0, ',', '.') }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $sector->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $sector->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        @if (auth()->user()?->hasAdminPermission('project_sectors.edit'))
                                            <a href="{{ route('project-sectors.edit', $sector) }}"
                                                class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-blue-200 hover:text-blue-600 dark:border-slate-600 dark:text-slate-300 dark:hover:border-blue-500/50 dark:hover:text-blue-300">
                                                Edit
                                            </a>
                                        @endif
                                        @if (auth()->user()?->hasAdminPermission('project_sectors.delete'))
                                            <form action="{{ route('project-sectors.destroy', $sector) }}" method="POST" onsubmit="return confirm('Hapus bidang proyek ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-400 dark:text-slate-500">Belum ada bidang proyek. Bagian "Bantuan Proyek" di beranda tidak menampilkan kartu bidang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
@endsection
