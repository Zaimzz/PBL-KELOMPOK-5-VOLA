import { test, expect } from '@playwright/test';

async function loginAs(page, role) {
    const email = role === 'eo' ? process.env.TEST_EO_EMAIL : process.env.TEST_VOLUNTEER_EMAIL;
    const password = role === 'eo' ? process.env.TEST_EO_PASSWORD : process.env.TEST_VOLUNTEER_PASSWORD;

    if (!email || !password) {
        throw new Error(`Kredensial ${role} belum tersedia di .env.playwright`);
    }

    await page.goto('/login');

    const radio = page.locator(`input[name="role"][value="${role}"]`);
    await radio.locator('xpath=ancestor::label[1]').click();
    await expect(radio).toBeChecked();

    await page.locator('form input[name="email"]').fill(email);
    await page.locator('form input[name="password"]').fill(password);
    await page.locator('form button[type="submit"]').first().click();

    const expectedUrl = role === 'eo' ? /\/eo\/dashboard\/?$/ : /\/dashboard\/?$/;
    await expect(page).toHaveURL(expectedUrl);
}

test.describe('BIL — Modul Invoice dan Pembayaran EO (E2E-05)', () => {
    test('BIL-01: EO dapat membuka halaman Pembayaran & Tagihan beserta ringkasan finansial', async ({ page }) => {
        await loginAs(page, 'eo');

        const response = await page.goto('/eo/billing');
        expect(response?.status()).toBe(200);

        await expect(page.getByRole('heading', { name: 'Pembayaran & Tagihan' })).toBeVisible();
        await expect(page.getByText('Transaksi Berhasil')).toBeVisible();
        await expect(page.getByText('Tagihan Aktif')).toBeVisible();
        await expect(page.getByText('Total Event')).toBeVisible();
        await expect(page.getByText('Paket Tersedia')).toBeVisible();
    });

    test('BIL-02: Halaman billing menampilkan seluruh 4 paket publikasi event', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/billing');

        await expect(page.getByText('Professional', { exact: true })).toBeVisible();
        await expect(page.getByText('Business', { exact: true })).toBeVisible();
        await expect(page.getByText('Premium Business', { exact: true })).toBeVisible();
        await expect(page.getByText('Corporate', { exact: true })).toBeVisible();
    });

    test('BIL-03: Memilih event dan paket menampilkan Ringkasan Pesanan dan tombol Bayar Sekarang', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/billing');

        const eventSelect = page.locator('#pkg-event-select');
        await expect(eventSelect).toBeVisible();

        const firstEventValue = await eventSelect.locator('option:not([value=""])').first().getAttribute('value');
        expect(firstEventValue, 'Akun EO harus memiliki minimal 1 event').toBeTruthy();

        await eventSelect.selectOption(firstEventValue);
        await page.getByText('Professional', { exact: true }).click();

        await expect(page.getByText('Ringkasan Pesanan')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Bayar Sekarang' })).toBeVisible();
    });

    test('BIL-04: Filter status dan pencarian riwayat invoice berfungsi tanpa error', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/billing');

        const statusSelect = page.locator('#billing-status');
        await expect(statusSelect).toBeVisible();
        await statusSelect.selectOption('paid');

        await expect(page).toHaveURL(/\/eo\/billing\?.*status=paid/);

        const searchInput = page.locator('input[name="search"]');
        await searchInput.fill('INV-TIDAK-ADA-999');
        await searchInput.press('Enter');

        await expect(page).toHaveURL(/search=INV-TIDAK-ADA-999/);
        await expect(page.locator('body')).not.toBeEmpty();
    });

    test('BIL-05: Guest dan Volunteer ditolak mengakses halaman billing EO', async ({ page }) => {
        await page.goto('/eo/billing');
        await expect(page).toHaveURL(/\/login\/?$/);

        // Bersihkan session url.intended agar login Volunteer mengarah ke /dashboard terlebih dahulu
        await page.context().clearCookies();

        await loginAs(page, 'volunteer');
        const response = await page.goto('/eo/billing');
        expect(response?.status()).toBe(403);
    });

    test('BIL-06: Endpoint pembuatan invoice menolak paket tidak valid dan event bukan milik EO', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/billing');

        const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');

        // 1. Slug paket tidak dikenal -> 422
        const invalidPkgResp = await page.request.post('/eo/billing/invoice', {
            headers: {
                'X-CSRF-TOKEN': csrfToken ?? '',
                Accept: 'application/json',
            },
            data: {
                event_id: 1,
                package_slug: 'paket_tidak_ada',
            },
        });
        expect(invalidPkgResp.status()).toBe(422);

        // 2. Event ID tidak ditemukan / bukan milik EO -> 403
        const foreignEventResp = await page.request.post('/eo/billing/invoice', {
            headers: {
                'X-CSRF-TOKEN': csrfToken ?? '',
                Accept: 'application/json',
            },
            data: {
                event_id: 999999,
                package_slug: 'professional',
            },
        });
        expect(foreignEventResp.status()).toBe(403);
    });
});
