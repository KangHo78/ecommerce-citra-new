<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToActiveCompany;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreLocation;
use App\Models\StoreSetting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\Erp\ErpCatalogSync;
use App\Services\Erp\ErpConnection;
use App\Services\Erp\ErpException;
use App\Services\ImageOptimizer;
use App\Support\BoqiFaq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BackendController extends Controller
{
    use ScopesToActiveCompany;

    private function dashboardPeriod(Request $request): array
    {
        $period = $request->query('period', 'month');
        $allowedPeriods = ['today', '7days', 'month', 'all'];

        if (! in_array($period, $allowedPeriods, true)) {
            $period = 'month';
        }

        return match ($period) {
            'today' => [
                'key' => $period,
                'label' => 'Hari Ini',
                'start' => now()->startOfDay(),
                'end' => now()->endOfDay(),
            ],
            '7days' => [
                'key' => $period,
                'label' => '7 Hari Terakhir',
                'start' => now()->subDays(6)->startOfDay(),
                'end' => now()->endOfDay(),
            ],
            'all' => [
                'key' => $period,
                'label' => 'Semua Waktu',
                'start' => null,
                'end' => null,
            ],
            default => [
                'key' => 'month',
                'label' => 'Bulan Ini',
                'start' => now()->startOfMonth(),
                'end' => now()->endOfDay(),
            ],
        };
    }

    private function applyPeriod($query, array $period)
    {
        if ($period['start'] && $period['end']) {
            $query->whereBetween('created_at', [$period['start'], $period['end']]);
        }

        return $query;
    }

    private function transactionQuery()
    {
        return Transaction::query()->where('company_id', $this->activeCompanyId());
    }

    private function monthBucketExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
    }

    private function orderStatusCards(array $period)
    {
        $cards = [
            [
                'key' => 'waiting_process',
                'label' => 'Belum Diproses',
                'description' => 'Sudah checkout dan dibayar',
                'statuses' => ['paid', 'settlement', 'capture'],
                'icon' => 'clock',
                'color' => 'amber',
            ],
            [
                'key' => 'processing',
                'label' => 'Diproses',
                'description' => 'Sedang disiapkan admin',
                'statuses' => ['process', 'processing'],
                'icon' => 'package-check',
                'color' => 'blue',
            ],
            [
                'key' => 'shipping',
                'label' => 'Sedang Dikirim',
                'description' => 'Sudah memiliki status kirim',
                'statuses' => ['kirim', 'shipping', 'shipped'],
                'icon' => 'truck',
                'color' => 'violet',
            ],
            [
                'key' => 'completed',
                'label' => 'Selesai',
                'description' => 'Transaksi sudah selesai',
                'statuses' => ['selesai', 'completed', 'delivered'],
                'icon' => 'check-circle-2',
                'color' => 'emerald',
            ],
        ];

        return collect($cards)->map(function ($card) use ($period) {
            $summary = $this->applyPeriod($this->transactionQuery(), $period)
                ->whereIn(DB::raw('LOWER(status)'), $card['statuses'])
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(grand_total), 0) as total_amount')
                ->first();

            $card['count'] = (int) ($summary->total_count ?? 0);
            $card['amount'] = (float) ($summary->total_amount ?? 0);

            return $card;
        });
    }

    private function actionCards(array $period)
    {
        $waitingProcess = $this->applyPeriod($this->transactionQuery(), $period)
            ->whereIn(DB::raw('LOWER(status)'), ['paid', 'settlement', 'capture']);
        $pendingPayment = $this->applyPeriod($this->transactionQuery(), $period)
            ->whereIn(DB::raw('LOWER(status)'), ['pending', 'menunggu']);
        $lowStockCount = ProductVariant::whereColumn('stock', '<=', 'low_stock_threshold')
            ->whereHas('product', fn ($q) => $q->where('company_id', $this->activeCompanyId()))
            ->count();

        return [
            [
                'label' => 'Perlu Diproses',
                'description' => 'Pesanan sudah dibayar',
                'count' => (clone $waitingProcess)->count(),
                'amount' => (clone $waitingProcess)->sum('grand_total'),
                'icon' => 'package-check',
                'color' => 'amber',
                'url' => route('transactions.index'),
            ],
            [
                'label' => 'Menunggu Pembayaran',
                'description' => 'Checkout belum lunas',
                'count' => (clone $pendingPayment)->count(),
                'amount' => (clone $pendingPayment)->sum('grand_total'),
                'icon' => 'credit-card',
                'color' => 'slate',
                'url' => route('transactions.index'),
            ],
            [
                'label' => 'Stok Rendah',
                'description' => 'Varian stok di bawah 10',
                'count' => $lowStockCount,
                'amount' => null,
                'icon' => 'triangle-alert',
                'color' => 'red',
                'url' => route('stocks.index'),
            ],
        ];
    }

    private function dashboardData(Request $request): array
    {
        $period = $this->dashboardPeriod($request);
        $paidStatuses = ['paid', 'settlement', 'capture', 'process', 'processing', 'kirim', 'shipping', 'shipped', 'selesai', 'completed', 'delivered'];

        $totalRevenue = $this->applyPeriod($this->transactionQuery(), $period)
            ->whereIn(DB::raw('LOWER(status)'), $paidStatuses)
            ->sum('grand_total');
        $totalOrders = $this->applyPeriod($this->transactionQuery(), $period)->count();
        $totalUsers = User::where('role', 'user')->count();
        $totalProducts = Product::where('company_id', $this->activeCompanyId())->count();

        $thisMonth = now()->startOfMonth();
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $thisMonthRevenue = $this->transactionQuery()->whereIn(DB::raw('LOWER(status)'), $paidStatuses)
            ->whereBetween('created_at', [$thisMonth, now()])->sum('grand_total');
        $lastMonthRevenue = $this->transactionQuery()->whereIn(DB::raw('LOWER(status)'), $paidStatuses)
            ->whereBetween('created_at', [$lastMonthStart, $thisMonth])->sum('grand_total');

        $pendingOrders = $this->applyPeriod($this->transactionQuery(), $period)
            ->whereIn(DB::raw('LOWER(status)'), ['paid', 'settlement', 'capture'])
            ->count();

        $monthBucket = $this->monthBucketExpression();
        $revenueByMonth = $this->transactionQuery()->whereIn(DB::raw('LOWER(status)'), $paidStatuses)
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("{$monthBucket} as month, SUM(grand_total) as total")
            ->groupBy('month')->orderBy('month')
            ->pluck('total', 'month');

        $ordersByStatus = $this->applyPeriod($this->transactionQuery(), $period)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')->pluck('count', 'status');

        $topProducts = TransactionDetail::selectRaw('product_name, SUM(quantity) as total_qty, SUM(subtotal) as total_revenue')
            ->whereHas('transaction', function ($query) use ($period, $paidStatuses) {
                $this->applyPeriod($query, $period)
                    ->where('company_id', $this->activeCompanyId())
                    ->whereIn(DB::raw('LOWER(status)'), $paidStatuses);
            })
            ->groupBy('product_name')->orderByDesc('total_qty')->take(5)->get();

        $recentTransactions = $this->applyPeriod($this->transactionQuery()->with('user'), $period)
            ->latest()->take(7)->get();

        $lowStockProducts = ProductVariant::with(['product', 'variant', 'attributeValues.definition'])
            ->whereHas('product', fn ($q) => $q->where('company_id', $this->activeCompanyId()))
            ->whereColumn('stock', '<=', 'low_stock_threshold')->orderBy('stock')->take(7)->get();

        $orderStatusCards = $this->orderStatusCards($period);
        $actionCards = $this->actionCards($period);
        $dashboardPeriod = $period;
        $dashboardPeriodOptions = [
            'today' => 'Hari Ini',
            '7days' => '7 Hari',
            'month' => 'Bulan Ini',
            'all' => 'Semua',
        ];

        return compact(
            'totalRevenue',
            'totalOrders',
            'totalUsers',
            'totalProducts',
            'thisMonthRevenue',
            'lastMonthRevenue',
            'pendingOrders',
            'revenueByMonth',
            'ordersByStatus',
            'topProducts',
            'recentTransactions',
            'lowStockProducts',
            'orderStatusCards',
            'actionCards',
            'dashboardPeriod',
            'dashboardPeriodOptions'
        );
    }

    public function index(Request $request)
    {
        return view('backend.dashboard2', $this->dashboardData($request));
    }

    public function dashboard2(Request $request)
    {
        return view('backend.dashboard2', $this->dashboardData($request));
    }

    public function charts()
    {
        return view('backend.charts');
    }

    public function components()
    {
        return view('backend.components');
    }

    public function datatables()
    {
        return view('backend.datatables');
    }

    public function settings()
    {
        $storeSettings = StoreSetting::values();
        $waGatewayStoreId = (string) ($storeSettings['wa_gateway_store_id'] ?? 'boq-ecommerce');
        foreach (['session-store-session-', 'session-store-', 'session-'] as $prefix) {
            if (str_starts_with($waGatewayStoreId, $prefix)) {
                $waGatewayStoreId = substr($waGatewayStoreId, strlen($prefix));
                break;
            }
        }

        return view('backend.settings', [
            'storeSettings' => $storeSettings,
            'companySettings' => CompanySetting::valuesWithDefaults($this->activeCompanyId()),
            'erp' => ErpConnection::settings($this->activeCompanyId()),
            'location' => StoreLocation::query()
                ->where('company_id', $this->activeCompanyId())
                ->where('is_active', true)
                ->latest('id')
                ->first(),
            'waGateway' => [
                'configured' => (bool) (config('services.wa_gateway.url') && config('services.wa_gateway.token')),
                'baseUrl' => rtrim((string) config('services.wa_gateway.url'), '/'),
                'storeId' => $waGatewayStoreId !== '' ? $waGatewayStoreId : 'boq-ecommerce',
                'limits' => [
                    'perMinute' => (int) ($storeSettings['wa_gateway_per_minute'] ?? 10),
                    'perDay' => (int) ($storeSettings['wa_gateway_per_day'] ?? 200),
                    'perMonth' => (int) ($storeSettings['wa_gateway_per_month'] ?? 3000),
                ],
            ],
        ]);
    }

    /** Tes koneksi ERP: panggil daftar barang (1 baris) dengan kunci tersimpan. */
    public function erpTest()
    {
        $erp = ErpConnection::configured($this->activeCompanyId());
        if (! $erp) {
            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('error', 'Isi alamat dan kunci API ERP dulu.');
        }
        try {
            $total = $erp->get('/products', ['per_page' => 1])['meta']['total'] ?? 0;

            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('success', "Terhubung ke ERP: {$total} barang bisa dibaca.");
        } catch (ErpException $e) {
            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('error', $e->getMessage());
        }
    }

    /** Sinkron sekarang: katalog + stok dari ERP untuk company aktif (penuh). */
    public function erpSync(ErpCatalogSync $sync)
    {
        $companyId = $this->activeCompanyId();
        $erp = ErpConnection::for($companyId);
        if (! $erp) {
            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('error', 'Nyalakan koneksi ERP dulu.');
        }
        try {
            $r = $sync->run($erp, true);

            return redirect()->route('pages.settings', ['tab' => 'erp'])
                ->with('success', "Sinkron selesai: {$r['products']} barang, {$r['variants']} varian, stok {$r['stock']} varian diperbarui, {$r['inactive']} barang dinonaktifkan.");
        } catch (ErpException $e) {
            CompanySetting::setMany($companyId, ['erp_last_error' => ['message' => $e->getMessage(), 'at' => now()->toIso8601String()]]);

            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // Data ERP yang belum bisa dipakai toko: tampilkan pesan, jangan halaman 500 (barang yang sudah tersimpan tetap).
            report($e);
            $message = 'Sinkron berhenti: '.mb_substr($e->getMessage(), 0, 300);
            CompanySetting::setMany($companyId, ['erp_last_error' => ['message' => $message, 'at' => now()->toIso8601String()]]);

            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('error', $message);
        }
    }

    public function updateSettings(Request $request, ImageOptimizer $imageOptimizer)
    {
        $section = (string) $request->input('section', 'store');

        if ($section === 'erp') {
            $validated = $request->validate([
                'erp_enabled' => ['nullable', 'boolean'],
                'erp_base_url' => ['required_if:erp_enabled,1', 'nullable', 'url:https,http', 'max:255'],
                'erp_api_key' => ['nullable', 'string', 'max:255'],
                'erp_webhook_secret' => ['nullable', 'string', 'max:255'],
                'erp_price_level_id' => ['nullable', 'integer', 'min:1'],
                'erp_warehouse_codes' => ['nullable', 'string', 'max:255'],
                'erp_trading_categories' => ['nullable', 'string', 'max:1000'],
                'erp_shipping_account_code' => ['nullable', 'string', 'max:30'],
                'erp_account_gateway' => ['nullable', 'string', 'max:30'],
                'erp_account_manual' => ['nullable', 'string', 'max:30'],
            ], ['erp_base_url.required_if' => 'Isi alamat API ERP sebelum menyalakan koneksi.']);
            $companyId = $this->activeCompanyId();
            if ($request->boolean('erp_enabled') && trim((string) ($validated['erp_api_key'] ?? '')) === '' && ! ErpConnection::settings($companyId)['has_key']) {
                return back()->withErrors(['erp_api_key' => 'Isi kunci API ERP sebelum menyalakan koneksi.'])->withInput();
            }
            ErpConnection::save($companyId, [...$validated, 'erp_enabled' => $request->boolean('erp_enabled')]);

            return redirect()->route('pages.settings', ['tab' => 'erp'])->with('success', 'Koneksi ERP disimpan.');
        }

        if ($section === 'manual_payment') {
            $validated = $request->validate([
                'manual_payment_bank_name' => ['required', 'string', 'max:80'],
                'manual_payment_account_number' => ['required', 'string', 'max:80'],
                'manual_payment_account_name' => ['required', 'string', 'max:120'],
                'manual_payment_instruction' => ['nullable', 'string', 'max:1000'],
            ]);

            CompanySetting::setMany($this->activeCompanyId(), $validated);

            return redirect()->route('pages.settings', ['tab' => 'payment'])->with('success', 'Setting pembayaran manual berhasil disimpan.');
        }

        if ($section === 'tax') {
            $validated = $request->validate([
                'tax_enabled' => ['nullable', 'boolean'],
                'tax_name' => ['required_if:tax_enabled,1', 'nullable', 'string', 'max:30'],
                'tax_rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d+(\.\d{1,2})?$/'],
            ]);

            CompanySetting::setMany($this->activeCompanyId(), [
                'tax_enabled' => $request->boolean('tax_enabled') ? '1' : '0',
                'tax_name' => trim((string) ($validated['tax_name'] ?? 'PPN')),
                'tax_rate' => number_format((float) $validated['tax_rate'], 2, '.', ''),
            ]);

            return redirect()->route('pages.settings', ['tab' => 'tax'])->with('success', 'Setting Pajak / PPN berhasil disimpan.');
        }

        if ($section === 'social_media') {
            $validated = $request->validate([
                'social_instagram' => ['nullable', 'url', 'max:255'],
                'social_tiktok' => ['nullable', 'url', 'max:255'],
                'social_facebook' => ['nullable', 'url', 'max:255'],
                'social_twitter' => ['nullable', 'url', 'max:255'],
                'social_youtube' => ['nullable', 'url', 'max:255'],
                'social_whatsapp' => ['nullable', 'url', 'max:255'],
                'social_shopee' => ['nullable', 'url', 'max:255'],
                'social_tokopedia' => ['nullable', 'url', 'max:255'],
                'social_lazada' => ['nullable', 'url', 'max:255'],
            ]);

            StoreSetting::setMany(array_map(fn ($v) => $v ?? '', $validated));

            return redirect()->route('pages.settings', ['tab' => 'social'])->with('success', 'Link social media berhasil disimpan.');
        }

        if ($section === 'boqi_faq') {
            $rules = [];
            foreach (array_keys(BoqiFaq::topics()) as $topic) {
                $rules[BoqiFaq::key($topic)] = ['nullable', 'string', 'max:'.BoqiFaq::MAX_LENGTH];
            }
            $validated = $request->validate($rules);

            StoreSetting::setMany(array_map(fn ($value) => trim((string) ($value ?? '')), $validated));

            return redirect()->route('pages.settings', ['tab' => 'boqi'])->with('success', 'FAQ IBOQ berhasil disimpan.');
        }

        if ($section === 'seo') {
            $validated = $request->validate([
                'seo_home_title' => ['nullable', 'string', 'max:70'],
                'seo_home_description' => ['required', 'string', 'max:180'],
                'seo_default_image_url' => ['nullable', 'url:http,https', 'max:2048'],
                'google_site_verification' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]*$/'],
            ]);

            StoreSetting::setMany(array_map(fn ($value) => trim((string) ($value ?? '')), $validated));

            return redirect()->route('pages.settings', ['tab' => 'seo'])->with('success', 'Pengaturan SEO berhasil disimpan.');
        }

        $request->validate([
            'store_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'store_favicon' => ['nullable', 'file', 'mimes:ico,png,webp,jpg,jpeg', 'max:1024'],
            'reset_favicon' => ['nullable', 'boolean'],
        ]);

        $values = [];

        if ($request->hasFile('store_logo')) {
            $currentLogo = (string) StoreSetting::values()['store_logo_path'];
            $values['store_logo_path'] = $imageOptimizer->storeWebp($request->file('store_logo'), 'store', 512, 512, 82);
            $imageOptimizer->deletePublicFile($currentLogo);
        }

        $currentFavicon = (string) StoreSetting::values()['store_favicon_path'];

        if ($request->hasFile('store_favicon')) {
            $favicon = $request->file('store_favicon');
            $extension = strtolower((string) $favicon->guessExtension());
            if (! in_array($extension, ['ico', 'png', 'webp', 'jpg', 'jpeg'], true)) {
                $extension = 'png';
            }
            $values['store_favicon_path'] = $favicon->storeAs('store', 'favicon-'.Str::random(10).'.'.$extension, 'public');
            $imageOptimizer->deletePublicFile($currentFavicon);

            // App icons (apple-touch + PWA) follow the favicon when GD can read it (not .ico).
            $appIcons = $imageOptimizer->storeAppIconSet($favicon, 'store/app-icons');
            $this->deleteStoreAppIcons($imageOptimizer);
            $values['store_app_icons'] = $appIcons ? json_encode($appIcons) : '';
        } elseif ($request->boolean('reset_favicon') && $currentFavicon !== '') {
            $values['store_favicon_path'] = '';
            $values['store_app_icons'] = '';
            $imageOptimizer->deletePublicFile($currentFavicon);
            $this->deleteStoreAppIcons($imageOptimizer);
        }

        StoreSetting::setMany($values);

        return redirect()->route('pages.settings', ['tab' => 'store'])->with('success', 'Profil toko berhasil disimpan.');
    }

    private function deleteStoreAppIcons(ImageOptimizer $imageOptimizer): void
    {
        $paths = json_decode((string) (StoreSetting::values()['store_app_icons'] ?? ''), true);

        if (! is_array($paths)) {
            return;
        }

        foreach ($paths as $path) {
            $imageOptimizer->deletePublicFile(is_string($path) ? $path : null);
        }

        $directory = dirname((string) reset($paths));
        if (str_starts_with($directory, 'store/app-icons/') && \Illuminate\Support\Facades\Storage::disk('public')->exists($directory)) {
            \Illuminate\Support\Facades\Storage::disk('public')->deleteDirectory($directory);
        }
    }

    public function changePassword()
    {
        return view('backend.change-password');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak valid.'])->withInput();
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
