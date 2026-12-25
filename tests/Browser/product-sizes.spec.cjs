const { test, expect } = require('@playwright/test');

const product = '/detail-produk/elbow-90-pvc-e2e-34';

async function login(page) {
    await page.locator('input[name=email]').fill('aliefadam21@gmail.com');
    await page.locator('input[name=password]').fill('123123');
    await page.getByRole('button', { name: /Masuk|Sign In/ }).click({ noWaitAfter: true });
}

async function clearCart(page) {
    await page.evaluate(() => fetch('/cart', {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'X-Requested-With': 'XMLHttpRequest' },
    }));
}

const cartItems = (page) => page.evaluate(async () => (await (await fetch('/cart/items', { headers: { Accept: 'application/json' } })).json()).items
    .map((item) => `${item.name} = ${item.qty ?? item.quantity}`).sort());

const quantity = (page, size) => page.getByRole('spinbutton', { name: `Jumlah untuk ukuran ${size}`, exact: true });

test('sizes are grouped, survive the login step, and go to the cart at once', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));

    await page.goto('/pencarian?q=elbow%20e2e', { waitUntil: 'domcontentloaded' });
    const card = page.locator('#searchResultGrid .store-product-card');
    await expect(card).toHaveCount(1);
    await expect(card).toContainText('4 ukuran: 1/2" - 1-1/2"');
    await expect(card.locator('.store-product-price')).toContainText('Mulai Rp 5.000');

    // Tamu: jumlah yang sudah diisi tidak hilang setelah login.
    await page.goto(product, { waitUntil: 'domcontentloaded' });
    const add = page.locator('#productSizesSubmit');
    await expect(add).toBeDisabled();
    await quantity(page, '3/4"').fill('4');
    await add.click();
    await page.waitForURL(/\/login/);
    await login(page);
    await page.waitForURL((url) => url.pathname === product);
    await expect(page.locator('#toast-msg')).toHaveText('1 ukuran ditambahkan ke keranjang.');
    expect(await cartItems(page)).toEqual(expect.arrayContaining(['ELBOW 90 PVC E2E 3/4" = 4']));

    // Member: beberapa ukuran sekaligus.
    await clearCart(page);
    await quantity(page, '1/2"').fill('3');
    await quantity(page, '1"').fill('2');
    await expect(page.locator('#productSizesSummary')).toHaveText('2 ukuran, 5 pcs, Rp 35.000');
    await add.click();
    await expect(page.locator('#toast-msg')).toHaveText('2 ukuran ditambahkan ke keranjang.');
    await expect(quantity(page, '1"')).toHaveValue('');
    expect(await cartItems(page)).toEqual(['ELBOW 90 PVC E2E 1" = 2', 'ELBOW 90 PVC E2E 1/2" = 3']);

    await page.getByTestId('product-sizes').getByRole('link', { name: '1-1/2"' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('ELBOW 90 PVC E2E 1-1/2"');
    expect(pageErrors).toEqual([]);
});

test('mobile app switches between sizes', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/app/products/elbow-90-pvc-e2e-34', { waitUntil: 'domcontentloaded' });
    const picker = page.getByTestId('mobile-size-picker');
    await expect(picker.locator('[aria-current=true]')).toContainText('3/4"');
    await picker.getByRole('link', { name: /^1"/ }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('ELBOW 90 PVC E2E 1"');
    await expect(page.locator('.mobile-detail-price')).toContainText('10.000');
});
