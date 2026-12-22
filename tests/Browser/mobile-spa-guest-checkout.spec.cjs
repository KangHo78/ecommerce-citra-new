const { test, expect } = require('@playwright/test');

test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

test('guest buys now in the mobile app and converts the order into an account', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));
    await page.route('**/checkout/locations/**', async (route) => {
        const pathname = new URL(route.request().url()).pathname;
        const data = [
            ['/provinces', [{ id: 6, label: 'DKI Jakarta' }]],
            ['/cities', [{ id: 152, label: 'Jakarta Selatan' }]],
            ['/subdistricts', [{ id: 101, destination_id: 101, label: 'Karet', zip_code: '12920' }]],
            ['/districts', [{ id: 2112, label: 'Setiabudi' }]],
        ].find(([suffix]) => pathname.endsWith(suffix))?.[1] || [];
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data }) });
    });

    await page.goto('/app/products/baut-hex-m8-x-25mm-galvanis');
    await page.getByRole('button', { name: 'Tambah jumlah' }).click();
    if (process.env.SHOT_DIR) await page.screenshot({ path: `${process.env.SHOT_DIR}/1.png` });
    await page.getByRole('button', { name: 'Beli Sekarang' }).click();
    await expect(page).toHaveURL(/\/app\/checkout\?source=buy_now/);
    await expect(page.getByText('Checkout tanpa akun.')).toBeVisible();
    await expect(page.getByText('Baut Hex M8 x 25mm Galvanis × 2')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Buat Pesanan' })).toBeDisabled();

    await page.getByLabel('Nama penerima').fill('Tamu Mobile');
    await page.getByLabel('Email').fill('tamu-mobile@example.test');
    await page.getByLabel('Nomor telepon').fill('081234567890');
    await page.getByLabel('Provinsi').selectOption({ label: 'DKI Jakarta' });
    await page.getByLabel('Kota/Kabupaten').selectOption({ label: 'Jakarta Selatan' });
    await page.getByLabel('Kecamatan').selectOption({ label: 'Setiabudi' });
    await page.getByLabel('Kelurahan').selectOption({ label: 'Karet' });
    await expect(page.getByLabel('Kode pos')).toHaveValue('12920');
    await page.getByLabel('Alamat lengkap').fill('Jl. Tamu Mobile No. 1');
    await expect(page.getByText('JNE REG')).toBeVisible();
    if (process.env.SHOT_DIR) await page.screenshot({ path: `${process.env.SHOT_DIR}/2.png`, fullPage: true });
    await page.getByRole('button', { name: 'Buat Pesanan' }).click();

    await expect(page).toHaveURL(/\/app\/orders\/MAN-.+\/payment/);
    await expect(page.getByTestId('mobile-guest-account')).toContainText('tamu-mobile@example.test');
    if (process.env.SHOT_DIR) await page.screenshot({ path: `${process.env.SHOT_DIR}/3.png`, fullPage: true });
    await page.getByLabel('Password', { exact: true }).fill('rahasia123');
    await page.getByLabel('Ulangi password').fill('rahasia123');
    await page.getByRole('button', { name: 'Buat Akun' }).click();
    await page.getByRole('status').getByRole('link', { name: 'Transaksi' }).click();
    await expect(page.locator('.mobile-order-card')).toHaveCount(1);
    expect(pageErrors).toEqual([]);
});

test('guest cart and direct checkout still ask for login', async ({ page }) => {
    await page.goto('/app/cart');
    await expect(page).toHaveURL(/\/app\/auth\/login/);
    await page.goto('/app/checkout');
    await expect(page).toHaveURL(/\/app\/auth\/login/);
    await page.goto('/app/checkout?source=buy_now');
    await expect(page).toHaveURL(/\/app\/auth\/login/);
});
