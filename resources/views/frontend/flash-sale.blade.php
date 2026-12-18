@extends('layouts.user')

@section('title', 'Flash Sale - ' . ($appStoreName ?? config('app.name')))
@section('meta_description', 'Temukan promo dan harga spesial produk pilihan di '.($appStoreName ?? config('app.name')).'.')
@section('canonical', route('frontend.flash-sale'))

@section('style')
    <style>
        .fs-page { --fs-rule: var(--ec-steel-200); --fs-ink: var(--ec-graphite-900); --fs-meta: var(--ec-steel-500); }

        .fs-intro { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: .75rem 2rem; padding-block: 2rem 1.5rem; }
        .fs-intro h1 { color: var(--fs-ink); font-size: clamp(1.75rem, 3vw, 2.25rem); font-weight: 800; letter-spacing: -.025em; line-height: 1.1; }
        .fs-intro p { max-width: 38rem; margin-top: .5rem; color: var(--ec-steel-700); font-size: .9375rem; line-height: 1.6; }
        .fs-intro-count { color: var(--fs-meta); font-size: .875rem; font-variant-numeric: tabular-nums; }
        .fs-intro-count strong { color: var(--fs-ink); font-weight: 700; }

        .fs-campaign { overflow: hidden; border: 1px solid var(--fs-rule); border-radius: var(--ec-radius-sm); background: var(--ec-white); }
        .fs-campaign + .fs-campaign { margin-top: 2rem; }

        /* The one loud element: the countdown band. */
        .fs-band { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 2rem; background: var(--ec-primary-900); padding: 1.25rem 1.5rem; color: #fff; }
        .fs-band h2 { font-size: 1.25rem; font-weight: 750; letter-spacing: -.01em; line-height: 1.25; }
        .fs-band-meta { margin-top: .25rem; color: #b9cbe4; font-size: .8125rem; }
        .fs-clock { display: flex; align-items: baseline; gap: .75rem; }
        .fs-clock-label { color: #b9cbe4; font-size: .8125rem; }
        .fs-clock-time { color: #fff; font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -.02em; line-height: 1; }
        .fs-clock-time .fs-days { margin-right: .4rem; color: var(--ec-secondary-500); }
        .fs-clock.is-urgent .fs-clock-time { color: var(--ec-secondary-500); }

        .fs-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .fs-table th { border-bottom: 1px solid var(--fs-rule); background: var(--ec-warm-50); padding: .6rem 1rem; color: var(--fs-meta); font-size: .75rem; font-weight: 600; text-align: right; white-space: nowrap; }
        .fs-table th:first-child { text-align: left; }
        .fs-table td { border-bottom: 1px solid var(--ec-steel-100); padding: .85rem 1rem; text-align: right; vertical-align: middle; font-variant-numeric: tabular-nums; }
        .fs-table tr:last-child td { border-bottom: 0; }
        .fs-table tbody tr:hover { background: #fbfcfd; }

        .fs-item { display: flex; min-width: 0; align-items: center; gap: .9rem; text-align: left; }
        .fs-thumb { flex: 0 0 3.5rem; width: 3.5rem; height: 3.5rem; overflow: hidden; border: 1px solid var(--ec-steel-100); border-radius: 6px; background: #fff; }
        .fs-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .fs-item-name { display: -webkit-box; overflow: hidden; color: var(--fs-ink); font-weight: 600; line-height: 1.35; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
        .fs-item-name:hover { color: var(--ec-primary-700); text-decoration: underline; text-underline-offset: 2px; }
        .fs-item-meta { margin-top: .15rem; color: var(--fs-meta); font-size: .75rem; }

        .fs-was { color: var(--fs-meta); text-decoration: line-through; white-space: nowrap; }
        .fs-now { color: var(--fs-ink); font-size: 1rem; font-weight: 800; letter-spacing: -.01em; white-space: nowrap; }
        .fs-save { color: var(--ec-secondary-700); font-weight: 700; white-space: nowrap; }

        .fs-quota { min-width: 8rem; margin-left: auto; text-align: right; }
        .fs-quota-text { color: var(--ec-steel-700); font-size: .8125rem; white-space: nowrap; }
        .fs-quota-text strong { color: var(--fs-ink); font-weight: 700; }
        .fs-quota-bar { height: 4px; margin-top: .4rem; background: var(--ec-steel-100); }
        .fs-quota-bar > span { display: block; height: 100%; background: var(--ec-primary-700); }
        .fs-quota.is-low .fs-quota-bar > span { background: var(--ec-secondary-500); }
        .fs-quota.is-low .fs-quota-text strong { color: var(--ec-secondary-700); }

        .fs-open { display: inline-flex; min-height: 2.25rem; align-items: center; border: 1px solid var(--ec-steel-300); border-radius: 6px; padding: 0 .85rem; color: var(--fs-ink); font-size: .8125rem; font-weight: 700; white-space: nowrap; }
        .fs-open:hover { border-color: var(--ec-primary-700); color: var(--ec-primary-700); }
        .fs-open:focus-visible, .fs-item-name:focus-visible, .fs-thumb:focus-visible { outline: 2px solid var(--ec-primary-600); outline-offset: 2px; }

        .fs-empty { border: 1px solid var(--fs-rule); border-radius: var(--ec-radius-sm); background: var(--ec-white); padding: 2.5rem 1.5rem; }
        .fs-empty h2 { color: var(--fs-ink); font-size: 1.125rem; font-weight: 750; }
        .fs-empty p { max-width: 34rem; margin-top: .4rem; color: var(--ec-steel-700); font-size: .9375rem; line-height: 1.6; }
        .fs-empty-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.25rem; }

        /* Mobile: each row becomes a compact two-line entry. */
        @media (max-width: 767px) {
            .fs-band { padding: 1rem; }
            .fs-clock { width: 100%; justify-content: space-between; }
            .fs-table thead { display: none; }
            .fs-table, .fs-table tbody, .fs-table tr, .fs-table td { display: block; }
            .fs-table tr { display: grid; grid-template-columns: 1fr auto; gap: .5rem 1rem; border-bottom: 1px solid var(--ec-steel-100); padding: .9rem 1rem; }
            .fs-table tr:last-child { border-bottom: 0; }
            .fs-table td { border: 0; padding: 0; }
            .fs-table td.fs-col-item { grid-column: 1 / -1; }
            .fs-table td.fs-col-was, .fs-table td.fs-col-open { display: none; }
            .fs-table td.fs-col-price { grid-column: 1; text-align: left; padding-left: 4.4rem; }
            .fs-table td.fs-col-save { grid-column: 2; grid-row: 2; align-self: center; }
            .fs-table td.fs-col-quota { grid-column: 1 / -1; padding-left: 4.4rem; }
            .fs-quota { margin-left: 0; text-align: left; }
            .fs-price-was-inline { display: inline !important; margin-left: .4rem; font-size: .75rem; }
        }
        .fs-price-was-inline { display: none; }

        @media (prefers-reduced-motion: reduce) { .fs-page * { transition: none !important; } }
    </style>
@endsection
@section('content')
    @include('partials.navbar-user')

    @php
        $campaigns = collect($flashSaleCampaigns ?? []);
        $totalItems = $campaigns->sum(fn ($campaign) => count($campaign['items'] ?? []));
        $rupiah = fn ($value) => 'Rp'.number_format((int) $value, 0, ',', '.');
    @endphp

    <div class="bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3">
            <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('frontend.index') }}" class="hover:text-blue-600">Beranda</a>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                <span class="text-slate-800 font-medium" aria-current="page">Flash Sale</span>
            </nav>
        </div>
    </div>

    <main class="fs-page mx-auto max-w-7xl px-4 pb-14 sm:px-6">
        <header class="fs-intro">
            <div>
                <h1>Flash Sale</h1>
                <p>Harga khusus dengan kuota terbatas. Begitu waktu habis atau kuota terjual, harga kembali normal.</p>
            </div>
            @if ($totalItems > 0)
                <p class="fs-intro-count"><strong>{{ $totalItems }}</strong> produk di {{ $campaigns->count() }} promo</p>
            @endif
        </header>

        <div id="flash-sale-list">
            @foreach ($campaigns as $campaign)
                @php $items = $campaign['items'] ?? []; @endphp
                <section class="fs-campaign" data-campaign-container aria-labelledby="fs-campaign-{{ $campaign['id'] ?? $loop->index }}">
                    <div class="fs-band" data-end-at="{{ $campaign['end_at'] ?? '' }}">
                        <div>
                            <h2 id="fs-campaign-{{ $campaign['id'] ?? $loop->index }}">{{ $campaign['name'] }}</h2>
                            <p class="fs-band-meta">
                                {{ count($items) }} produk
                                @if (! empty($campaign['end_at']))
                                    , berlaku sampai {{ \Illuminate\Support\Carbon::parse($campaign['end_at'])->timezone(config('app.timezone'))->translatedFormat('j M Y, H:i') }}
                                @endif
                            </p>
                        </div>
                        <div class="fs-clock" role="timer" aria-live="off">
                            <span class="fs-clock-label">Berakhir dalam</span>
                            <span class="fs-clock-time"><span class="fs-days" hidden></span><span class="fs-hms">--:--:--</span></span>
                        </div>
                    </div>

                    <table class="fs-table">
                        <thead>
                            <tr>
                                <th scope="col">Produk</th>
                                <th scope="col">Harga normal</th>
                                <th scope="col">Harga promo</th>
                                <th scope="col">Hemat</th>
                                <th scope="col">Sisa kuota</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $fs)
                                @php
                                    $url = url('/detail-produk/'.$fs['slug']);
                                    $quota = (int) ($fs['quota'] ?? 0);
                                    $remaining = (int) ($fs['remaining'] ?? 0);
                                    $remainingPercent = (int) ($fs['remainingPercent'] ?? 0);
                                    $saving = max(0, (int) $fs['originalPrice'] - (int) $fs['price']);
                                    $meta = array_filter([$fs['variantName'] ?? null, $fs['storeName'] ?? null]);
                                @endphp
                                <tr>
                                    <td class="fs-col-item">
                                        <div class="fs-item">
                                            <a href="{{ $url }}" class="fs-thumb" tabindex="-1" aria-hidden="true">
                                                <img src="{{ $fs['image'] }}" alt="" loading="lazy" width="56" height="56">
                                            </a>
                                            <div class="min-w-0">
                                                <a href="{{ $url }}" class="fs-item-name">{{ $fs['name'] }}</a>
                                                @if ($meta)
                                                    <p class="fs-item-meta">{{ implode(' · ', $meta) }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fs-col-was"><span class="fs-was">{{ $rupiah($fs['originalPrice']) }}</span></td>
                                    <td class="fs-col-price">
                                        <span class="fs-now">{{ $rupiah($fs['price']) }}</span>
                                        <span class="fs-was fs-price-was-inline">{{ $rupiah($fs['originalPrice']) }}</span>
                                    </td>
                                    <td class="fs-col-save">
                                        <span class="fs-save">{{ $fs['discountPercent'] }}%</span>
                                        @if ($saving > 0)
                                            <span class="sr-only">, hemat {{ $rupiah($saving) }}</span>
                                        @endif
                                    </td>
                                    <td class="fs-col-quota">
                                        <div class="fs-quota {{ $remainingPercent <= 20 ? 'is-low' : '' }}">
                                            <p class="fs-quota-text">
                                                @if ($quota > 0)
                                                    <strong>{{ number_format($remaining, 0, ',', '.') }}</strong> dari {{ number_format($quota, 0, ',', '.') }}
                                                @else
                                                    <strong>{{ $remainingPercent }}%</strong> tersisa
                                                @endif
                                            </p>
                                            <div class="fs-quota-bar" aria-hidden="true"><span style="width: {{ $remainingPercent }}%"></span></div>
                                        </div>
                                    </td>
                                    <td class="fs-col-open"><a href="{{ $url }}" class="fs-open">Lihat produk</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        </div>

        <div class="fs-empty" data-flash-sale-empty @if ($campaigns->isNotEmpty()) hidden @endif>
            <h2>Belum ada flash sale yang berjalan</h2>
            <p>Harga promo akan tampil di halaman ini begitu kampanye berikutnya dimulai. Untuk sekarang, Anda tetap bisa membandingkan harga di katalog.</p>
            <div class="fs-empty-actions">
                <a href="{{ route('frontend.kategori') }}" class="ec-btn ec-btn-primary">Buka katalog produk</a>
                <a href="{{ route('frontend.index') }}" class="ec-btn ec-btn-outline">Kembali ke beranda</a>
            </div>
        </div>
    </main>
@endsection

@section('script')
    <script>
        (function () {
            const pad = (n) => String(n).padStart(2, '0');

            function tick() {
                const now = Date.now();

                document.querySelectorAll('.fs-band[data-end-at]').forEach((band) => {
                    const campaign = band.closest('[data-campaign-container]');
                    const endAt = band.getAttribute('data-end-at');
                    const end = endAt ? new Date(endAt).getTime() : NaN;
                    if (Number.isNaN(end)) return;

                    const diff = end - now;
                    if (diff <= 0) {
                        campaign?.setAttribute('hidden', '');
                        return;
                    }

                    const days = Math.floor(diff / 86400000);
                    const h = Math.floor((diff % 86400000) / 3600000);
                    const m = Math.floor((diff % 3600000) / 60000);
                    const s = Math.floor((diff % 60000) / 1000);

                    const daysEl = band.querySelector('.fs-days');
                    if (daysEl) {
                        daysEl.hidden = days === 0;
                        daysEl.textContent = days + ' hari';
                    }
                    const hms = band.querySelector('.fs-hms');
                    if (hms) hms.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
                    band.querySelector('.fs-clock')?.classList.toggle('is-urgent', diff < 3600000);
                });

                const visible = document.querySelectorAll('[data-campaign-container]:not([hidden])').length;
                document.querySelector('[data-flash-sale-empty]')?.toggleAttribute('hidden', visible > 0);
                if (visible === 0) document.querySelector('.fs-intro-count')?.setAttribute('hidden', '');
            }

            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endsection
