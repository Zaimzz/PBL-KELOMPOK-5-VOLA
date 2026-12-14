import { test, expect } from '@playwright/test';

const PNG_1X1_BUFFER = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
    'base64'
);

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

async function createDraftNews(page, title) {
    await page.goto('/eo/news/create');
    await expect(page.getByRole('heading', { name: /Buat Berita/i })).toBeVisible();

    await page.locator('#cover_image').setInputFiles({
        name: 'e2e-news-cover.png',
        mimeType: 'image/png',
        buffer: PNG_1X1_BUFFER,
    });

    await page.locator('#title').fill(title);
    await page.locator('#summary').fill('Ringkasan berita E2E untuk pengujian fitur publikasi berita EO.');
    await page.locator('#body').fill('Isi lengkap berita kegiatan dan syarat pendaftaran volunteer dari pengujian E2E Playwright.');
    await page.locator('#activity_date').fill('2027-06-20');
    await page.locator('#open_volunteer_date').fill('2027-06-10');

    await page.getByRole('button', { name: 'Simpan Draft' }).click();
    await expect(page).toHaveURL(/\/eo\/news\/?$/);
    await expect(page.getByText('Draft berita berhasil disimpan').first()).toBeVisible();
}

test.describe('NEWS — Modul Manajemen Berita EO', () => {
    test('NEWS-01: EO dapat membuka halaman daftar Berita Organisasi dan form Tambah Berita', async ({ page }) => {
        await loginAs(page, 'eo');

        const indexResp = await page.goto('/eo/news');
        expect(indexResp?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: /Berita\s+Organisasi/i })).toBeVisible();

        const createResp = await page.goto('/eo/news/create');
        expect(createResp?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: /Buat Berita/i })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Simpan Draft' })).toBeVisible();
    });

    test('NEWS-02: EO berhasil membuat draft berita valid beserta unggah sampul gambar', async ({ page }) => {
        await loginAs(page, 'eo');

        const uniqueTitle = `E2E Draft Berita ${Date.now()}`;
        await createDraftNews(page, uniqueTitle);

        const card = page.locator('article').filter({ hasText: uniqueTitle });
        await expect(card).toBeVisible();
        await expect(card.getByText('Draft', { exact: true })).toBeVisible();
        await expect(card.getByRole('button', { name: 'Ajukan' })).toBeVisible();
        await expect(card.getByRole('link', { name: 'Edit' })).toBeVisible();
    });

    test('NEWS-03: Sistem menolak pembuatan berita jika tanggal open volunteer setelah hari acara', async ({ page }) => {
        await loginAs(page, 'eo');
        await page.goto('/eo/news/create');

        await page.locator('#cover_image').setInputFiles({
            name: 'e2e-invalid-date.png',
            mimeType: 'image/png',
            buffer: PNG_1X1_BUFFER,
        });

        await page.locator('#title').fill(`E2E Tanggal Invalid ${Date.now()}`);
        await page.locator('#summary').fill('Ringkasan uji validasi tanggal open volunteer.');
        await page.locator('#body').fill('Isi berita uji validasi tanggal yang tidak valid.');
        await page.locator('#activity_date').fill('2027-06-10');
        await page.locator('#open_volunteer_date').fill('2027-06-20');

        await page.getByRole('button', { name: 'Simpan Draft' }).click();

        await expect(page).toHaveURL(/\/eo\/news\/create\/?$/);
        await expect(page.getByText('Tanggal open volunteer harus sebelum atau sama dengan hari acara.').first()).toBeVisible();
    });

    test('NEWS-04: EO berhasil mengedit berita draft lalu mengajukan untuk tinjauan Admin', async ({ page }) => {
        test.setTimeout(60_000);
        await loginAs(page, 'eo');

        const initialTitle = `E2E Edit & Submit ${Date.now()}`;
        const updatedTitle = `${initialTitle} Updated`;
        await createDraftNews(page, initialTitle);

        const card = page.locator('article').filter({ hasText: initialTitle });
        await card.getByRole('link', { name: 'Edit' }).click();
        await expect(page).toHaveURL(/\/eo\/news\/\d+\/edit\/?$/);
        await expect(page.getByRole('heading', { name: /Edit Berita/i })).toBeVisible();

        await page.locator('#title').fill(updatedTitle);
        await page.getByRole('button', { name: 'Simpan Draft' }).click();

        await expect(page).toHaveURL(/\/eo\/news\/?$/);
        await expect(page.getByText('Draft berita berhasil diperbarui').first()).toBeVisible();

        const updatedCard = page.locator('article').filter({ hasText: updatedTitle });
        await expect(updatedCard).toBeVisible();

        await updatedCard.getByRole('button', { name: 'Ajukan' }).click();
        await page.getByRole('button', { name: 'Ya, Ajukan Berita' }).click();

        await expect(page).toHaveURL(/\/eo\/news\/?$/);
        await expect(page.getByText('Berita diajukan dan menunggu tinjauan admin.').first()).toBeVisible();
        await expect(updatedCard.getByText('Dalam Tinjauan Admin')).toBeVisible();
    });

    test('NEWS-05: EO berhasil menghapus berita draft melalui modal konfirmasi', async ({ page }) => {
        await loginAs(page, 'eo');

        const titleToDelete = `E2E Hapus Berita ${Date.now()}`;
        await createDraftNews(page, titleToDelete);

        const card = page.locator('article').filter({ hasText: titleToDelete });
        await expect(card).toBeVisible();

        await card.locator('button[aria-label="Hapus"]').click();
        await page.getByRole('button', { name: 'Ya, Hapus', exact: true }).click();

        await expect(page).toHaveURL(/\/eo\/news\/?$/);
        await expect(page.getByText('Berita berhasil dihapus.').first()).toBeVisible();
        await expect(page.locator('article').filter({ hasText: titleToDelete })).toHaveCount(0);
    });

    test('NEWS-06: Guest dan Volunteer ditolak mengakses halaman Manajemen Berita EO', async ({ browser }) => {
        // 1. Guest diarahkan ke /login
        const guestContext = await browser.newContext();
        const guestPage = await guestContext.newPage();
        await guestPage.goto('/eo/news');
        await expect(guestPage).toHaveURL(/\/login\/?$/);
        await guestContext.close();

        // 2. Volunteer ditolak dengan 403 Forbidden
        const volContext = await browser.newContext();
        const volPage = await volContext.newPage();
        await loginAs(volPage, 'volunteer');
        const response = await volPage.goto('/eo/news');
        expect(response?.status()).toBe(403);
        await volContext.close();
    });
});
