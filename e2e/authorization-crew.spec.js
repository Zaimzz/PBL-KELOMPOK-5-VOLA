import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const CREW_EMAIL = process.env.TEST_VOLUNTEER_EMAIL || 'adhew10@gmail.net';
const CREW_PASSWORD = process.env.TEST_VOLUNTEER_PASSWORD;
const EO_EMAIL = process.env.TEST_EO_EMAIL || 'production@panggungmusik.com';
const EO_PASSWORD = process.env.TEST_EO_PASSWORD || 'password';

if (!CREW_PASSWORD) {
  throw new Error('TEST_VOLUNTEER_PASSWORD belum diisi di .env.playwright.');
}

const SCREENSHOT_DIR = path.resolve(
  'C:/Users/Lenovo/.gemini/antigravity/brain/aff4027d-1a80-4163-a6e6-b8a863a76bab/scratch/crew-e2e-screenshots',
);

const OTHER_CREW_EMAIL = 'e2e.auth.isolation@vola-test.id';
const OTHER_CREW_PASSWORD = 'Password123';

function ensureScreenshotDir() {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

function exactPath(urlString) {
  return new URL(urlString).pathname;
}

function runTinker(phpCode) {
  execFileSync('php', ['artisan', 'tinker', '--execute', phpCode.replace(/\s+/g, ' ')], {
    cwd: process.cwd(),
    stdio: 'ignore',
  });
}

function seedIsolationCrew() {
  runTinker(`
    $u = App\\Models\\User::updateOrCreate(
      ['email' => '${OTHER_CREW_EMAIL}'],
      [
        'name' => 'Crew Isolasi Uji',
        'password' => Illuminate\\Support\\Facades\\Hash::make('${OTHER_CREW_PASSWORD}'),
        'role' => App\\Enums\\UserRole::Volunteer,
        'status' => App\\Enums\\UserStatus::Active,
        'email_verified_at' => now(),
      ]
    );
    $u->volunteerProfile()->firstOrCreate(['city' => 'Malang']);
  `);
}

function cleanupIsolationCrew() {
  try {
    runTinker(`
      $u = App\\Models\\User::where('email', '${OTHER_CREW_EMAIL}')->first();
      if ($u) {
        if ($u->volunteerProfile) {
          App\\Models\\Application::where('volunteer_profile_id', $u->volunteerProfile->id)->delete();
          $u->volunteerProfile->delete();
        }
        $u->delete();
      }
    `);
  } catch {
    // Abaikan error cleanup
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

async function loginAs(page, role, email, password) {
  await page.goto('/login');
  const radio = page.locator(`input[name="role"][value="${role}"]`);
  await radio.locator('xpath=ancestor::label[1]').click();
  await expect(radio).toBeChecked();
  await page.locator('form input[name="email"]').fill(email);
  await page.locator('form input[name="password"]').fill(password);
  await page.locator('form button[type="submit"]').first().click();

  const expected = role === 'eo' ? '/eo/dashboard' : '/dashboard';
  await expect.poll(() => exactPath(page.url())).toBe(expected);
}

test.describe('AUT — Modul Pembatasan Akses & Otorisasi Role Crew (E2E-08)', () => {
  test.beforeAll(() => {
    ensureScreenshotDir();
    seedIsolationCrew();
  });

  test.afterAll(() => {
    cleanupIsolationCrew();
  });

  test('AUT-01: Guest diarahkan ke halaman login saat mencoba mengakses seluruh menu terproteksi Crew', async ({ page }) => {
    const crewRoutes = ['/dashboard', '/search', '/lamaran-saya', '/event-saya', '/riwayat', '/profile', '/settings'];
    for (const route of crewRoutes) {
      await page.goto(route);
      await expect.poll(() => exactPath(page.url())).toBe('/login');
    }
    await saveShot(page, 'AT-AUT-01');
  });

  test('AUT-02: Crew ditolak (HTTP 403) saat mencoba mengakses halaman dan fungsi modul EO', async ({ page }) => {
    await loginAs(page, 'volunteer', CREW_EMAIL, CREW_PASSWORD);
    const eoRoutes = ['/eo/dashboard', '/eo/events', '/eo/pendaftar', '/eo/crew'];
    for (const route of eoRoutes) {
      const resp = await page.goto(route);
      expect(resp?.status(), `${route} harus ditolak 403 untuk Crew`).toBe(403);
    }
    await saveShot(page, 'AT-AUT-02');
  });

  test('AUT-03: Crew ditolak (HTTP 403) saat mencoba mengakses halaman dan fungsi modul Admin', async ({ page }) => {
    await loginAs(page, 'volunteer', CREW_EMAIL, CREW_PASSWORD);
    const adminRoutes = ['/admin/dashboard', '/admin/users', '/admin/review-events'];
    for (const route of adminRoutes) {
      const resp = await page.goto(route);
      expect(resp?.status(), `${route} harus ditolak 403 untuk Crew`).toBe(403);
    }
    await saveShot(page, 'AT-AUT-03');
  });

  test('AUT-04: EO ditolak (HTTP 403) saat mencoba mengakses halaman khusus modul Crew', async ({ page }) => {
    await loginAs(page, 'eo', EO_EMAIL, EO_PASSWORD);
    const crewOnlyRoutes = ['/lamaran-saya', '/event-saya', '/riwayat', '/profile/edit'];
    for (const route of crewOnlyRoutes) {
      const resp = await page.goto(route);
      expect(resp?.status(), `${route} harus ditolak 403 untuk EO`).toBe(403);
    }
    await saveShot(page, 'AT-AUT-04');
  });

  test('AUT-05: Isolasi data antar akun Crew mencegah akses bukti penerimaan dan sertifikat milik Crew lain', async ({ page }) => {
    await loginAs(page, 'volunteer', OTHER_CREW_EMAIL, OTHER_CREW_PASSWORD);

    const accResp = await page.goto('/lamaran-saya/351/bukti-penerimaan');
    expect([403, 404]).toContain(accResp?.status());

    const certResp = await page.goto('/riwayat/sertifikat/351');
    expect([403, 404]).toContain(certResp?.status());
    await saveShot(page, 'AT-AUT-05');
  });
});
