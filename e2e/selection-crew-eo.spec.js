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

test.describe('SEL — Modul Seleksi dan Koordinasi Crew EO (E2E-07, E2E-09)', () => {
    test('SEL-01: EO dapat membuka halaman Seleksi Pendaftar Crew beserta kartu statistik', async ({ page }) => {
        await loginAs(page, 'eo');

        const response = await page.goto('/eo/pendaftar');
        expect(response?.status()).toBe(200);

        await expect(page.getByRole('heading', { name: 'Seleksi Pendaftar Crew' })).toBeVisible();
        await expect(page.getByText('Total Pendaftar')).toBeVisible();
        await expect(page.getByText('Menunggu Seleksi')).toBeVisible();
        await expect(page.getByText('Diterima').first()).toBeVisible();
    });

    test('SEL-02: Pencarian pendaftar dan filter status di halaman Seleksi Pendaftar berjalan normal', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/pendaftar');

        const searchInput = page.locator('input[name="search"]');
        await expect(searchInput).toBeVisible();

        await searchInput.fill('nama_tidak_ditemukan_xyz_999');
        await page.locator('#filter-status').selectOption('pending');
        await page.getByRole('button', { name: 'Cari', exact: true }).click();

        await expect(page).toHaveURL(/search=nama_tidak_ditemukan_xyz_999/);
        await expect(page.getByRole('heading', { name: 'Tidak Ada Hasil' })).toBeVisible();
    });

    test('SEL-03: Guest dan Volunteer ditolak mengakses halaman Seleksi Pendaftar EO', async ({ page }) => {
        await page.goto('/eo/pendaftar');
        await expect(page).toHaveURL(/\/login\/?$/);

        await page.context().clearCookies();

        await loginAs(page, 'volunteer');
        const response = await page.goto('/eo/pendaftar');
        expect(response?.status()).toBe(403);
    });

    test('SEL-04: EO dapat membuka halaman Koordinasi Crew Diterima', async ({ page }) => {
        await loginAs(page, 'eo');

        const response = await page.goto('/eo/crew');
        expect(response?.status()).toBe(200);

        await expect(page.getByRole('heading', { name: 'Koordinasi Crew Diterima' })).toBeVisible();
    });

    test('SEL-05: Guest dan Volunteer ditolak mengakses halaman Koordinasi Crew dan Export CSV', async ({ page }) => {
        await page.goto('/eo/crew');
        await expect(page).toHaveURL(/\/login\/?$/);

        await page.goto('/eo/crew/export');
        await expect(page).toHaveURL(/\/login\/?$/);

        await page.context().clearCookies();

        await loginAs(page, 'volunteer');

        const crewResp = await page.goto('/eo/crew');
        expect(crewResp?.status()).toBe(403);

        const exportResp = await page.goto('/eo/crew/export');
        expect(exportResp?.status()).toBe(403);
    });

    test('SEL-06: Manipulasi event_id tidak dikenal pada halaman Koordinasi Crew ditolak', async ({ page }) => {
        await loginAs(page, 'eo');

        await page.goto('/eo/crew?event_id=999999');

        await expect(page).toHaveURL(/\/eo\/crew\/?$/);
        await expect(page.getByText('Event tidak ditemukan atau bukan milik Anda.')).toBeVisible();
    });
});
