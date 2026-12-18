<?php

namespace App\Models;

use App\Support\BoqiFaq;
use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function defaults(): array
    {
        return [
            'store_name' => (string) config('app.name'),
            'store_logo_path' => '',
            'store_favicon_path' => '',
            'store_app_icons' => '',
            'seo_home_title' => 'BOQ | Baut, Fastener, Piping dan Perkakas Teknik',
            'seo_home_description' => 'Pengadaan baut, mur, fastener, anchor, perkakas teknik, pipa, fitting, flange, gasket, dan valve. Stok lengkap serta layanan suplai dan instalasi proyek.',
            'seo_default_image_url' => '',
            'google_site_verification' => '',
            'manual_payment_bank_name' => 'BCA',
            'manual_payment_account_number' => '1234567890',
            'manual_payment_account_name' => (string) config('app.name'),
            'manual_payment_instruction' => 'Transfer sesuai nominal pesanan, lalu upload bukti pembayaran agar admin bisa memverifikasi.',
            'tax_enabled' => '1',
            'tax_name' => 'PPN',
            'tax_rate' => '11.00',
            'social_instagram' => '',
            'social_tiktok' => '',
            'social_facebook' => '',
            'social_twitter' => '',
            'social_youtube' => '',
            'social_whatsapp' => 'https://wa.me/6281389365955',
            'social_shopee' => '',
            'social_tokopedia' => '',
            'social_lazada' => '',
            'wa_gateway_store_id' => 'boq-ecommerce',
            'wa_gateway_per_minute' => '10',
            'wa_gateway_per_day' => '200',
            'wa_gateway_per_month' => '3000',
            ...BoqiFaq::defaults(),
        ];
    }

    public static function values(): array
    {
        $values = array_merge(
            static::defaults(),
            static::query()->pluck('value', 'key')->all()
        );

        // APP_NAME is the authoritative application identity on every surface.
        $values['store_name'] = (string) config('app.name');

        return $values;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }

    private static ?array $faviconCache = null;

    /**
     * Favicon links for the <head>. Uses the uploaded favicon when set,
     * otherwise null so views fall back to the bundled default icons.
     *
     * @return array{url: string, type: string}|null
     */
    public static function favicon(): ?array
    {
        if (static::$faviconCache !== null) {
            return static::$faviconCache ?: null;
        }

        try {
            $path = (string) (static::query()->where('key', 'store_favicon_path')->value('value') ?? '');
        } catch (\Throwable) {
            $path = '';
        }

        if ($path === '') {
            static::$faviconCache = [];

            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = match ($extension) {
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/png',
        };

        static::$faviconCache = [
            'url' => asset('storage/'.ltrim($path, '/')).'?v='.substr(md5($path), 0, 8),
            'type' => $type,
        ];

        return static::$faviconCache;
    }

    private static ?array $appIconsCache = null;

    /**
     * App icon URLs (apple-touch + PWA manifest). Falls back to the bundled BOQ icons.
     *
     * @return array{apple: string, icon192: string, icon512: string, maskable512: string, custom: bool}
     */
    public static function appIcons(): array
    {
        if (static::$appIconsCache !== null) {
            return static::$appIconsCache;
        }

        $defaults = [
            'apple' => asset('pwa/boq-apple-touch-icon-v2.png').'?v=4',
            'icon192' => asset('pwa/boq-icon-192-v2.png'),
            'icon512' => asset('pwa/boq-icon-512-v2.png'),
            'maskable512' => asset('pwa/boq-icon-maskable-512-v2.png'),
            'custom' => false,
        ];

        try {
            $raw = (string) (static::query()->where('key', 'store_app_icons')->value('value') ?? '');
        } catch (\Throwable) {
            $raw = '';
        }

        $paths = $raw !== '' ? json_decode($raw, true) : null;

        if (! is_array($paths) || array_diff(['apple', 'icon192', 'icon512', 'maskable512'], array_keys($paths))) {
            return static::$appIconsCache = $defaults;
        }

        $icons = ['custom' => true];
        foreach (['apple', 'icon192', 'icon512', 'maskable512'] as $key) {
            $icons[$key] = asset('storage/'.ltrim((string) $paths[$key], '/'));
        }

        return static::$appIconsCache = $icons;
    }

    /**
     * Manifest "icons" entries built from appIcons().
     */
    public static function manifestIcons(): array
    {
        $icons = static::appIcons();

        return [
            ['src' => $icons['icon192'], 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icons['icon512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icons['maskable512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
    }

    public static function manualPayment(): array
    {
        $settings = static::values();

        return [
            'bank_name' => (string) $settings['manual_payment_bank_name'],
            'account_number' => (string) $settings['manual_payment_account_number'],
            'account_name' => (string) $settings['manual_payment_account_name'],
            'instruction' => (string) $settings['manual_payment_instruction'],
        ];
    }

    public static function taxSettings(): array
    {
        $settings = static::values();

        return [
            'enabled' => filter_var($settings['tax_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'name' => (string) ($settings['tax_name'] ?? 'PPN'),
            'rate' => (float) ($settings['tax_rate'] ?? 11),
        ];
    }
}
