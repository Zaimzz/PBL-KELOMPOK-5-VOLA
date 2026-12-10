import { test, expect } from '@playwright/test';

test.describe('CMP — Kompatibilitas Browser dan Viewport Mobile Role EO (E2E-10)', () => {
    test('CMP-01: Alur utama EO berjalan normal tanpa error di browser desktop dan viewport mobile', async ({ page }) => {
        const email = process.env.TEST_EO_EMAIL;
        const password = process.env.TEST_EO_PASSWORD;

        if (!email || !password) {
            throw new Error('TEST_EO_EMAIL atau TEST_EO_PASSWORD belum tersedia di .env.playwright');
        }

        const pageErrors = [];
        page.on('pageerror', (err) => pageErrors.push(err.message));

        // 1. Login EO
        await page.goto('/login');
        const eoRadio = page.locator('input[name="role"][value="eo"]');
        await eoRadio.locator('xpath=ancestor::label[1]').click();
        await expect(eoRadio).toBeChecked();

        await page.locator('form input[name="email"]').fill(email);
        await page.locator('form input[name="password"]').fill(password);
        await page.locator('form button[type="submit"]').first().click();

        await expect(page).toHaveURL(/\/eo\/dashboard\/?$/);

        // 2. Cek halaman utama EO tampil tanpa error HTTP maupun uncaught JS error
        const eoPages = [
            { url: '/eo/events', heading: 'Event Saya' },
            { url: '/eo/pendaftar', heading: 'Seleksi Pendaftar Crew' },
            { url: '/eo/crew', heading: 'Koordinasi Crew Diterima' },
            { url: '/eo/billing', heading: 'Pembayaran & Tagihan' },
            { url: '/eo/organization', heading: null },
        ];

        for (const target of eoPages) {
            const response = await page.goto(target.url);
            expect(response?.status(), `Halaman ${target.url} harus merespons 200`).toBe(200);

            if (target.heading) {
                await expect(page.getByRole('heading', { name: target.heading })).toBeVisible();
            } else {
                await expect(page.locator('body')).not.toBeEmpty();
            }
        }

        expect(pageErrors, `Tidak boleh ada uncaught JS error: ${pageErrors.join('; ')}`).toEqual([]);
    });
});
