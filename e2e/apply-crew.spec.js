import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const CREW_EMAIL = process.env.TEST_VOLUNTEER_EMAIL || 'adhew10@gmail.net';
const CREW_PASSWORD = process.env.TEST_VOLUNTEER_PASSWORD;
if (!CREW_PASSWORD) {
  throw new Error('TEST_VOLUNTEER_PASSWORD belum diisi di .env.playwright.');
}

const SCREENSHOT_DIR = path.resolve(
  'C:/Users/Lenovo/.gemini/antigravity/brain/aff4027d-1a80-4163-a6e6-b8a863a76bab/scratch/crew-e2e-screenshots',
);

const OPEN_EVENT_ID = 459;
const OPEN_POSITION_NAME = 'Consumption Staff';
const OPEN_POSITION_ID = 352;

function ensureScreenshotDir() {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

function exactPath(urlString) {
  return new URL(urlString).pathname;
}

function cleanupAppliedPosition() {
  try {
    const php = `
      $adhe = App\\Models\\User::where('email', '${CREW_EMAIL}')->first();
      if ($adhe && $adhe->volunteerProfile) {
        $vp = $adhe->volunteerProfile;
        App\\Models\\Application::where('volunteer_profile_id', $vp->id)
          ->where('position_id', ${OPEN_POSITION_ID})
          ->delete();
        Illuminate\\Support\\Facades\\Cache::forget('crew_nav_counts_' . $vp->id);
      }
    `.replace(/\s+/g, ' ');
    execFileSync('php', ['artisan', 'tinker', '--execute', php], {
      cwd: process.cwd(),
      stdio: 'ignore',
    });
  } catch {
    // Abaikan error cleanup agar tidak menutupi hasil uji
  }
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

test.describe('APL — Modul Katalog, Pencarian Event & Pendaftaran Crew (E2E-06)', () => {
  test.beforeAll(() => {
    ensureScreenshotDir();
    cleanupAppliedPosition();
  });

  test.afterAll(() => {
    cleanupAppliedPosition();
  });

  test('APL-01: Pencarian cepat event melalui Global Search Navbar Crew dan akses Cari Event', async ({ page }) => {
    await loginCrew(page);

    const globalSearch = page.getByPlaceholder('Cari event, posisi volunteer, lamaran, kota, atau menu Crew');
    await expect(globalSearch).toBeVisible();
    await globalSearch.fill('Lentera');

    await expect(page.getByText(/Hasil untuk "Lentera"/i)).toBeVisible();
    await expect(page.getByText(/Yayasan Lentera Edukasi Nusantara/i).first()).toBeVisible();
    await saveShot(page, 'AT-APL-01');
  });

  test('APL-02: Pencarian kata kunci, filter kategori event di /search, serta tombol Reset', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/search');

    await expect(page.getByRole('heading', { name: /Temukan Event Terbuka/i })).toBeVisible();

    const searchInput = page.locator('#crew-content-container input[name="q"]');
    await searchInput.fill('Yayasan Lentera');
    await expect(page.locator('h3:visible', { hasText: /Yayasan Lentera Edukasi Nusantara/i }).first()).toBeVisible();
    await searchInput.fill('');

    const categoryButtons = page.locator('aside .grid button');
    if ((await categoryButtons.count()) > 1) {
      await categoryButtons.nth(1).click();
      const resetBtn = page.getByRole('button', { name: 'Reset' });
      await expect(resetBtn).toBeVisible();
      await saveShot(page, 'AT-APL-02');
      await resetBtn.click();
    } else {
      await saveShot(page, 'AT-APL-02');
    }
  });

  test('APL-03: Membuka Detail Event aktif dan menavigasi tab informasi lengkap', async ({ page }) => {
    await loginCrew(page);
    await page.goto(`/events/${OPEN_EVENT_ID}`);

    await expect(page.getByRole('heading', { name: /Yayasan Lentera Edukasi Nusantara/i })).toBeVisible();
    await expect(page.getByText('Posisi Volunteer yang Tersedia')).toBeVisible();

    await page.getByRole('button', { name: 'Tentang Event' }).click();
    await expect(page.getByRole('heading', { name: 'Tentang Event' })).toBeVisible();

    await page.getByRole('button', { name: 'Benefit & Fasilitas' }).click();
    await expect(page.getByRole('heading', { name: /Benefit & Fasilitas/i })).toBeVisible();

    await page.getByRole('button', { name: 'Syarat & Ketentuan' }).click();
    await expect(page.getByRole('heading', { name: /Syarat & Ketentuan/i })).toBeVisible();

    await page.getByRole('button', { name: /Posisi Dibuka/i }).click();
    await saveShot(page, 'AT-APL-03');
  });

  test('APL-04: Validasi klik Ajukan Lamaran Volunteer sebelum memilih posisi', async ({ page }) => {
    await loginCrew(page);
    await page.goto(`/events/${OPEN_EVENT_ID}`);

    const applyBtn = page.getByRole('button', { name: /Ajukan Lamaran Volunteer/i });
    await expect(applyBtn).toBeVisible();
    await applyBtn.click();

    await expect(
      page.getByText(/Pilih salah satu posisi terlebih dahulu di bawah ini sebelum mengajukan lamaran ya!/i),
    ).toBeVisible();
    await saveShot(page, 'AT-APL-04');
  });

  test('APL-05: Validasi penolakan lamaran jika motivasi kurang dari 20 karakter', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page);
    await page.goto(`/events/${OPEN_EVENT_ID}`);

    await page.getByRole('heading', { name: OPEN_POSITION_NAME }).click();
    await page.getByRole('button', { name: /Ajukan Lamaran Volunteer/i }).click();

    await expect(page.locator('#application-form')).toBeVisible();
    await page.locator('#application-form textarea[name="motivation"]').fill('Terlalu singkat');
    await page.locator('#application-form input[type="checkbox"]').check();
    await page.getByRole('button', { name: /Kirim Lamaran/i }).click();

    const confirmBtn = page.getByRole('button', { name: 'Ya, Ajukan Lamaran' });
    await expect(confirmBtn).toBeVisible();
    await confirmBtn.click();

    await expect(page.getByRole('heading', { name: 'Perlu Diperhatikan' })).toBeVisible();
    await expect(page.locator('p:visible', { hasText: 'Motivasi melamar minimal 20 karakter.' }).first()).toBeVisible();
    await saveShot(page, 'AT-APL-05');
  });

  test('APL-06: Pengajuan lamaran Crew valid pada posisi terbuka tersimpan ke sistem', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page);
    await page.goto(`/events/${OPEN_EVENT_ID}`);

    await page.getByRole('heading', { name: OPEN_POSITION_NAME }).click();
    await page.getByRole('button', { name: /Ajukan Lamaran Volunteer/i }).click();

    await expect(page.locator('#application-form')).toBeVisible();
    await page
      .locator('#application-form textarea[name="motivation"]')
      .fill('Saya antusias berkontribusi aktif dalam operasional tim konsumsi serta menjaga kelancaran logistik acara.');
    await page.locator('#application-form textarea[name="experience"]').fill('Panitia konsumsi acara kampus dan festival.');
    await page.locator('#application-form input[type="checkbox"]').check();
    await page.getByRole('button', { name: /Kirim Lamaran/i }).click();

    const confirmBtn = page.getByRole('button', { name: 'Ya, Ajukan Lamaran' });
    await expect(confirmBtn).toBeVisible();
    await confirmBtn.click();

    await expect(page.getByRole('heading', { name: 'Lamaran Berhasil Diajukan!' })).toBeVisible();
    await saveShot(page, 'AT-APL-06');
    await page.getByRole('button', { name: 'Oke, Mengerti' }).click();
  });

  test('APL-07: Pencegahan pendaftaran ganda pada posisi yang sudah dilamar setelah halaman dimuat ulang', async ({ page }) => {
    await loginCrew(page);
    await page.goto(`/events/${OPEN_EVENT_ID}`);

    await page.getByRole('heading', { name: OPEN_POSITION_NAME }).click();
    await expect(page.getByText('Anda sudah melamar posisi ini')).toBeVisible();
    await saveShot(page, 'AT-APL-07');
  });
});
