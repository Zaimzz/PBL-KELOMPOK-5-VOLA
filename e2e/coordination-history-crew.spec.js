import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '@playwright/test';

const CREW_EMAIL = process.env.TEST_VOLUNTEER_EMAIL || 'adhew10@gmail.net';
const CREW_PASSWORD = process.env.TEST_VOLUNTEER_PASSWORD;
if (!CREW_PASSWORD) {
  throw new Error('TEST_VOLUNTEER_PASSWORD belum diisi di .env.playwright.');
}

const SCREENSHOT_DIR = path.resolve(
  'C:/Users/Lenovo/.gemini/antigravity/brain/aff4027d-1a80-4163-a6e6-b8a863a76bab/scratch/crew-e2e-screenshots',
);

function ensureScreenshotDir() {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

function exactPath(urlString) {
  return new URL(urlString).pathname;
}

async function saveShot(page, name) {
  ensureScreenshotDir();
  await page.waitForTimeout(250);
  await page.screenshot({
    path: path.join(SCREENSHOT_DIR, `${name}.png`),
    fullPage: false,
  });
}

async function loginCrew(page) {
  await page.goto('/login');
  const radio = page.locator('input[name="role"][value="volunteer"]');
  await radio.locator('xpath=ancestor::label[1]').click();
  await expect(radio).toBeChecked();
  await page.locator('form input[name="email"]').fill(CREW_EMAIL);
  await page.locator('form input[name="password"]').fill(CREW_PASSWORD);
  await page.locator('form button[type="submit"]').first().click();
  await expect.poll(() => exactPath(page.url())).toBe('/dashboard');
}

test.describe('HIS — Modul Koordinasi Event Saya & Riwayat Pengalaman Crew (E2E-09)', () => {
  test.beforeAll(() => {
    ensureScreenshotDir();
  });

  test('HIS-01: Membuka halaman Event Saya, memverifikasi kode CRW, dan memfilter tab jadwal event', async ({ page }) => {
    await loginCrew(page);
    const resp = await page.goto('/event-saya');
    expect(resp?.status()).toBe(200);

    await expect(page.getByRole('heading', { name: /Event Saya/i })).toBeVisible();
    await expect(page.getByText(/CRW-00351/).first()).toBeVisible();

    await page.getByRole('button', { name: /Akan Datang/i }).first().click();
    await page.getByRole('button', { name: /Selesai/i }).first().click();
    await expect(page.getByText('Konser Malang').first()).toBeVisible();
    await page.getByRole('button', { name: /Semua/i }).first().click();
    await saveShot(page, 'AT-HIS-01');
  });

  test('HIS-02: Melihat informasi titik kumpul dan koordinasi event diterima dari menu Event Saya', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/event-saya');

    const detailLink = page.locator('a:has-text("Lihat Detail Event"):visible').first();
    await expect(detailLink).toBeVisible();
    await detailLink.click();

    await expect.poll(() => exactPath(page.url())).toMatch(/^\/events\/\d+$/);
    await page.getByRole('button', { name: 'Tentang Event' }).click();
    await expect(page.getByText(/Titik Kumpul & Koordinasi/i)).toBeVisible();
    await saveShot(page, 'AT-HIS-02');
  });

  test('HIS-03: Membuka halaman Riwayat Pengalaman, melihat ringkasan sertifikat, dan memfilter kategori', async ({ page }) => {
    await loginCrew(page);
    const resp = await page.goto('/riwayat');
    expect(resp?.status()).toBe(200);

    await expect(page.getByRole('heading', { name: /Riwayat Pengalaman/i })).toBeVisible();
    await expect(page.getByText(/Sertifikat Tersedia/i)).toBeVisible();

    await page.getByRole('button', { name: /Semua/i }).first().click();
    await expect(page.locator('a:has-text("Unduh Sertifikat"):visible').first()).toBeVisible();
    await saveShot(page, 'AT-HIS-03');
  });

  test('HIS-04: Mengunduh Rekap Pengalaman Volunteer pada menu Riwayat berisi identitas Crew', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/riwayat');

    const rekapBtn = page.locator('a:has-text("Unduh Rekap PDF")').first();
    await expect(rekapBtn).toBeVisible();
    const rekapHref = await rekapBtn.getAttribute('href');
    expect(rekapHref).toBeTruthy();

    const rekapResp = await page.request.get(rekapHref);
    expect(rekapResp.status()).toBe(200);
    expect(rekapResp.headers()['content-type']).toContain('text/html');
    expect(await rekapResp.text()).toContain('adheeee');

    await page.goto(rekapHref);
    await saveShot(page, 'AT-HIS-04');
  });

  test('HIS-05: Mengunduh Sertifikat Event dan memeriksa respons endpoint Notifikasi Crew', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/riwayat');

    const certBtn = page.locator('a:has-text("Unduh Sertifikat"):visible').first();
    await expect(certBtn).toBeVisible();
    const certHref = await certBtn.getAttribute('href');
    expect(certHref).toBeTruthy();

    const certResp = await page.request.get(certHref);
    expect(certResp.status()).toBe(200);
    expect(certResp.headers()['content-type']).toContain('text/html');
    expect(await certResp.text()).toContain('adheeee');

    const notifResp = await page.request.get('/api/notifications');
    expect(notifResp.status()).toBe(200);

    await page.goto(certHref);
    await saveShot(page, 'AT-HIS-05');
  });
});
