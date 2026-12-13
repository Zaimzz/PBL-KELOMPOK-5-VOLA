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

test.describe('APP — Modul Pemantauan Status Lamaran & Hasil Seleksi Crew (E2E-07)', () => {
  test.beforeAll(() => {
    ensureScreenshotDir();
  });

  test('APP-01: Membuka halaman Lamaran Saya dan memverifikasi ringkasan daftar lamaran', async ({ page }) => {
    await loginCrew(page);
    const resp = await page.goto('/lamaran-saya');
    expect(resp?.status()).toBe(200);

    await expect(page.getByRole('heading', { name: /Lamaran Saya/i })).toBeVisible();
    await expect(page.getByText('Status Rekrutmen Real-Time')).toBeVisible();
    await expect(page.locator('h2:visible').first()).toBeVisible();
    await saveShot(page, 'AT-APP-01');
  });

  test('APP-02: Memfilter lamaran berdasarkan tab status dan mencari nama event', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/lamaran-saya');

    await page.getByRole('button', { name: /Menunggu Seleksi/i }).first().click();
    await expect(page.getByText(/Parade Musik Akustik|Bakti Sosial|Seminar Nasional/i).first()).toBeVisible();

    await page.getByRole('button', { name: /Semua/i }).first().click();
    const searchInput = page.getByPlaceholder('Cari nama event, penyelenggara, posisi, atau lokasi');
    await searchInput.fill('Konser');
    await expect(page.locator('h2:visible', { hasText: 'Konser Malang' }).first()).toBeVisible();
    await saveShot(page, 'AT-APP-02');
  });

  test('APP-03: Memverifikasi tampilan lamaran berstatus Diterima beserta aksi Unduh Bukti Penerimaan', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/lamaran-saya');

    await page.getByRole('button', { name: /Diterima/i }).first().click();
    await expect(page.locator('a:has-text("Unduh Bukti Penerimaan"):visible').first()).toBeVisible();
    await expect(page.getByText(/Selamat! Kamu lolos seleksi/i).first()).toBeVisible();
    await saveShot(page, 'AT-APP-03');
  });

  test('APP-04: Mengakses dokumen Bukti Penerimaan lamaran Diterima berisi nama dan kode CRW', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/lamaran-saya');

    await page.getByRole('button', { name: /Diterima/i }).first().click();
    const downloadLink = page.locator('a:has-text("Unduh Bukti Penerimaan"):visible').first();
    const href = await downloadLink.getAttribute('href');
    expect(href).toBeTruthy();

    const resp = await page.request.get(href);
    expect(resp.status()).toBe(200);
    expect(resp.headers()['content-type']).toContain('text/html');
    const html = await resp.text();
    expect(html).toContain('adheeee');
    expect(html).toMatch(/CRW-\d+/);

    await page.goto(href);
    await saveShot(page, 'AT-APP-04');
  });

  test('APP-05: Memverifikasi tampilan lamaran berstatus Ditolak (Tidak Lolos) beserta catatan EO', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/lamaran-saya');

    await page.getByRole('button', { name: /Ditolak/i }).first().click();
    await expect(page.locator('h2:visible', { hasText: 'Konser Malang' }).first()).toBeVisible();
    await expect(page.getByText('Tidak Lolos').first()).toBeVisible();
    await expect(page.getByText(/Penerimaan dibatalkan oleh EO\.|Kuota telah terpenuhi/i).first()).toBeVisible();
    await saveShot(page, 'AT-APP-05');
  });
});
