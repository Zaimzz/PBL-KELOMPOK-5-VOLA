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

test.describe('CMP-CRW — Kompatibilitas Browser, Viewport Mobile & Performa Role Crew (E2E-10)', () => {
  test('CMP-CRW: Alur utama Crew berjalan HTTP 200, responsif tanpa overflow, bebas JS error, dan muat < 10 detik', async ({ page }, testInfo) => {
    test.setTimeout(90_000);
    ensureScreenshotDir();

    const pageErrors = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));

    await page.goto('/login');
    const radio = page.locator('input[name="role"][value="volunteer"]');
    await radio.locator('xpath=ancestor::label[1]').click();
    await expect(radio).toBeChecked();
    await page.locator('form input[name="email"]').fill(CREW_EMAIL);
    await page.locator('form input[name="password"]').fill(CREW_PASSWORD);
    await page.locator('form button[type="submit"]').first().click();
    await expect.poll(() => exactPath(page.url())).toBe('/dashboard');

    const crewPages = [
      '/dashboard',
      '/search',
      '/lamaran-saya',
      '/event-saya',
      '/riwayat',
      '/profile',
      '/settings',
    ];

    for (const target of crewPages) {
      const start = Date.now();
      const resp = await page.goto(target, { waitUntil: 'domcontentloaded' });
      const elapsedMs = Date.now() - start;

      expect(resp?.status(), `Halaman ${target} harus merespons HTTP 200`).toBe(200);
      expect(elapsedMs, `Halaman ${target} terlalu lambat: ${elapsedMs}ms`).toBeLessThan(10_000);
      await expect(page.locator('body')).not.toBeEmpty();

      const layout = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
      }));
      expect(
        layout.scrollWidth,
        `Halaman ${target} overflow horizontal di ${testInfo.project.name}`,
      ).toBeLessThanOrEqual(layout.innerWidth + 2);
    }

    await page.goto('/dashboard');
    await page.waitForTimeout(300);
    const projectSlug = testInfo.project.name.replace(/\s+/g, '-');
    await page.screenshot({
      path: path.join(SCREENSHOT_DIR, `AT-CMP-CRW-${projectSlug}.png`),
      fullPage: false,
    });

    expect(pageErrors, `Tidak boleh ada uncaught JS error: ${pageErrors.join('; ')}`).toEqual([]);
  });
});
