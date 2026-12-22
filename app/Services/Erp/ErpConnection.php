<?php

namespace App\Services\Erp;

use App\Models\CompanySetting;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Koneksi satu company toko ke ERP DK lewat API v1 (kunci API Bearer per PT). Pengaturan di company_settings:
 * erp_enabled, erp_base_url (…/api/v1), erp_api_key (terenkripsi), erp_price_level_id (harga toko dari level ini,
 * kosong = harga dasar), erp_warehouse_codes (gudang sumber stok, kosong = semua), erp_webhook_secret (E3),
 * erp_trading_categories (nama kategori ERP barang dagang; kosong = semua barang).
 */
final class ErpConnection
{
    public function __construct(
        public readonly int $companyId,
        public readonly string $baseUrl,
        private readonly string $apiKey,
        public readonly ?int $priceLevelId = null,
        /** @var list<string> */
        public readonly array $warehouses = [],
        /** @var list<string> nama kategori ERP barang dagang (huruf kecil); kosong = semua barang dianggap barang dagang */
        public readonly array $tradingCategories = [],
    ) {}

    /**
     * Barang ERP termasuk barang dagang? Sementara API belum mengirim jenis persediaan kategori, patokannya daftar nama
     * kategori di pengaturan: cocok bila salah satu tingkat jalur kategori ("Induk > Anak") ada di daftar.
     */
    public function isTrading(string $categoryPath): bool
    {
        if ($this->tradingCategories === []) {
            return true;
        }
        foreach (explode('>', $categoryPath) as $part) {
            if (in_array(mb_strtolower(trim($part)), $this->tradingCategories, true)) {
                return true;
            }
        }

        return false;
    }

    /** Koneksi aktif company ini, atau null bila belum dinyalakan/belum lengkap. */
    public static function for(int $companyId): ?self
    {
        $s = CompanySetting::values($companyId);
        if (! filter_var($s['erp_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        return self::fromSettings($companyId, $s);
    }

    /** Koneksi dari pengaturan tersimpan walau belum dinyalakan (untuk Tes koneksi). */
    public static function configured(int $companyId): ?self
    {
        return self::fromSettings($companyId, CompanySetting::values($companyId));
    }

    public static function enabled(int $companyId): bool
    {
        return self::for($companyId) !== null;
    }

    /** Ringkasan untuk layar pengaturan (kunci tidak pernah dikirim balik). */
    public static function settings(int $companyId): array
    {
        $s = CompanySetting::values($companyId);

        return [
            'enabled' => filter_var($s['erp_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'base_url' => (string) ($s['erp_base_url'] ?? ''),
            'has_key' => ! empty($s['erp_api_key']),
            'price_level_id' => $s['erp_price_level_id'] ?? null,
            'warehouse_codes' => implode(', ', (array) ($s['erp_warehouse_codes'] ?? [])),
            'trading_categories' => implode(', ', (array) ($s['erp_trading_categories'] ?? [])),
            'has_webhook_secret' => ! empty($s['erp_webhook_secret']),
            'shipping_account_code' => (string) ($s['erp_shipping_account_code'] ?? ''),
            'account_gateway' => (string) ($s['erp_account_gateway'] ?? ''),
            'account_manual' => (string) ($s['erp_account_manual'] ?? ''),
            'synced_at' => $s['erp_catalog_synced_at'] ?? null,
            'last_error' => $s['erp_last_error'] ?? null,
            'last_result' => $s['erp_last_result'] ?? null,
        ];
    }

    /** Simpan pengaturan; kunci/rahasia kosong = tetap yang lama. */
    public static function save(int $companyId, array $data): void
    {
        $values = [
            'erp_enabled' => ! empty($data['erp_enabled']) ? '1' : '0',
            'erp_base_url' => rtrim(trim((string) ($data['erp_base_url'] ?? '')), '/'),
            'erp_price_level_id' => isset($data['erp_price_level_id']) && $data['erp_price_level_id'] !== '' ? (int) $data['erp_price_level_id'] : null,
            'erp_warehouse_codes' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['erp_warehouse_codes'] ?? ''))))),
            'erp_trading_categories' => array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($data['erp_trading_categories'] ?? '')))))),
            // Pesanan (T2): akun pendapatan ongkir, akun kas/bank penerima pembayaran gateway dan transfer manual.
            'erp_shipping_account_code' => trim((string) ($data['erp_shipping_account_code'] ?? '')),
            'erp_account_gateway' => trim((string) ($data['erp_account_gateway'] ?? '')),
            'erp_account_manual' => trim((string) ($data['erp_account_manual'] ?? '')),
        ];
        if (trim((string) ($data['erp_api_key'] ?? '')) !== '') {
            $values['erp_api_key'] = Crypt::encryptString(trim((string) $data['erp_api_key']));
        }
        if (trim((string) ($data['erp_webhook_secret'] ?? '')) !== '') {
            $values['erp_webhook_secret'] = Crypt::encryptString(trim((string) $data['erp_webhook_secret']));
        }
        CompanySetting::setMany($companyId, $values);
    }

    /** Rahasia webhook ERP untuk company ini (verifikasi tanda tangan X-Erp-Signature). */
    public static function webhookSecret(int $companyId): ?string
    {
        $secret = CompanySetting::values($companyId)['erp_webhook_secret'] ?? null;

        return $secret ? Crypt::decryptString($secret) : null;
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->get($this->url($path), $query));
    }

    public function post(string $path, array $body = [], ?string $idempotencyKey = null): array
    {
        return $this->send(fn (PendingRequest $r) => ($idempotencyKey ? $r->withHeaders(['Idempotency-Key' => $idempotencyKey]) : $r)->post($this->url($path), $body));
    }

    public function put(string $path, array $body = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->put($this->url($path), $body));
    }

    /**
     * Lokasi ambil sendiri dari ERP (gudang bertanda Melayani ambil sendiri): kode, nama, cabang, alamat, kota, telepon,
     * jam buka. Pilihan Pickup di checkout memakai ini; kode yang dipilih disimpan di `transactions.pickup_location_code`.
     * Disimpan 10 menit per perusahaan; ERP tidak bisa dihubungi = daftar kosong.
     *
     * @return list<array{code: string, name: string, branch: ?string, address: ?string, city: ?string, phone: ?string, hours: ?string}>
     */
    public function pickupLocations(): array
    {
        return Cache::remember("erp:pickup-locations:{$this->companyId}", 600, function () {
            try {
                return array_values($this->get('/pickup-locations')['data'] ?? []);
            } catch (ErpException) {
                return [];
            }
        });
    }

    /** Semua baris daftar berhalaman API v1 (`{data, meta.last_page}`). */
    public function pages(string $path, array $query = []): Generator
    {
        $page = 1;
        do {
            $res = $this->get($path, [...$query, 'page' => $page, 'per_page' => 100]);
            foreach ($res['data'] ?? [] as $row) {
                yield $row;
            }
            $last = (int) ($res['meta']['last_page'] ?? 1);
            $page++;
        } while ($page <= $last);
    }

    /** Unduh file (mis. foto barang) dari alamat ERP dengan kunci yang sama. */
    public function download(string $url): string
    {
        try {
            $res = $this->request()->accept('*/*')->get($this->url($url));
        } catch (ConnectionException $e) {
            throw new ErpException('ERP tidak bisa dihubungi: '.$e->getMessage());
        }
        if (! $res->successful()) {
            throw new ErpException("Unduh file ERP gagal ({$res->status()}).", $res->status());
        }

        return $res->body();
    }

    private function send(callable $call): array
    {
        try {
            /** @var Response $res */
            $res = $call($this->request());
        } catch (ConnectionException $e) {
            throw new ErpException('ERP tidak bisa dihubungi: '.$e->getMessage());
        }
        if ($res->successful()) {
            return (array) $res->json();
        }
        $json = (array) $res->json();
        $message = match ($res->status()) {
            401 => 'Kunci API ERP ditolak. Periksa kunci di Pengaturan › ERP.',
            403 => 'Kunci API ERP tidak punya cakupan/izin: '.($json['message'] ?? 'ditolak').'.',
            429 => 'Terlalu banyak panggilan ke ERP; dicoba lagi nanti.',
            default => (string) ($json['message'] ?? "ERP menjawab {$res->status()}."),
        };

        throw new ErpException($message, $res->status(), (array) ($json['errors'] ?? []));
    }

    private function request(): PendingRequest
    {
        return Http::withToken($this->apiKey)->acceptJson()->timeout(30)->retry(2, 500, fn ($e) => $e instanceof ConnectionException, throw: false);
    }

    /** Alamat aplikasi ERP (untuk tautan "buka di ERP"): alamat API tanpa /api/v1. */
    public static function webUrl(int $companyId): ?string
    {
        $base = trim((string) (CompanySetting::values($companyId)['erp_base_url'] ?? ''));

        return $base === '' ? null : preg_replace('#/api(/v1)?/?$#', '', rtrim($base, '/'));
    }

    private function url(string $path): string
    {
        return str_starts_with($path, 'http') ? $path : $this->baseUrl.'/'.ltrim($path, '/');
    }

    private static function fromSettings(int $companyId, array $s): ?self
    {
        $base = rtrim((string) ($s['erp_base_url'] ?? ''), '/');
        if ($base === '' || empty($s['erp_api_key'])) {
            return null;
        }

        return new self($companyId, $base, Crypt::decryptString($s['erp_api_key']),
            isset($s['erp_price_level_id']) && $s['erp_price_level_id'] !== null ? (int) $s['erp_price_level_id'] : null,
            array_values((array) ($s['erp_warehouse_codes'] ?? [])),
            array_values(array_map(fn ($name) => mb_strtolower(trim((string) $name)), (array) ($s['erp_trading_categories'] ?? []))));
    }
}
