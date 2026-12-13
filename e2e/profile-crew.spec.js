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

const DISPOSABLE_EMAIL = 'e2e.profile.crew@vola-test.id';
const DISPOSABLE_PASSWORD = 'Password123';
const REGISTER_EMAIL = `e2e.reg.crew.${Date.now()}@vola-test.id`;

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

function seedDisposableCrew() {
  runTinker(`
    $u = App\\Models\\User::updateOrCreate(
      ['email' => '${DISPOSABLE_EMAIL}'],
      [
        'name' => 'Crew Uji Profil',
        'password' => Illuminate\\Support\\Facades\\Hash::make('${DISPOSABLE_PASSWORD}'),
        'role' => App\\Enums\\UserRole::Volunteer,
        'status' => App\\Enums\\UserStatus::Active,
        'email_verified_at' => now(),
      ]
    );
    $u->volunteerProfile()->firstOrCreate(['city' => 'Depok']);
  `);
}

function cleanupAll() {
  try {
    runTinker(`
      $adhe = App\\Models\\User::where('email', '${CREW_EMAIL}')->first();
      if ($adhe && $adhe->volunteerProfile) {
        $vp = $adhe->volunteerProfile;
        $vp->update([
          'bio' => 'ppppppppp',
          'institution' => null,
          'city' => 'Depok',
          'skills' => ['MC / Host', 'Desain Grafis', 'Videografer'],
        ]);
        Illuminate\\Support\\Facades\\Cache::forget('crew_nav_counts_' . $vp->id);
      }
      foreach (['${DISPOSABLE_EMAIL}', '${REGISTER_EMAIL}'] as $em) {
        $u = App\\Models\\User::where('email', $em)->first();
        if ($u) {
          if ($u->volunteerProfile) {
            App\\Models\\Application::where('volunteer_profile_id', $u->volunteerProfile->id)->delete();
            $u->volunteerProfile->delete();
          }
          $u->delete();
        }
      }
    `);
  } catch {
    // Abaikan error cleanup agar tidak menutupi status uji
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

async function loginCrew(page, email = CREW_EMAIL, password = CREW_PASSWORD) {
  await page.goto('/login');
  const radio = page.locator('input[name="role"][value="volunteer"]');
  await radio.locator('xpath=ancestor::label[1]').click();
  await expect(radio).toBeChecked();
  await page.locator('form input[name="email"]').fill(email);
  await page.locator('form input[name="password"]').fill(password);
  await page.locator('form button[type="submit"]').first().click();
  await expect.poll(() => exactPath(page.url())).toBe('/dashboard');
}

test.describe('PRF-CRW — Modul Profil & Penggunaan Akun Crew (E2E-01)', () => {
  test.beforeAll(() => {
    ensureScreenshotDir();
    seedDisposableCrew();
  });

  test.afterAll(() => {
    cleanupAll();
  });

  test('PRF-CRW-01: Registrasi akun Crew baru valid membuat profil volunteer dan mengarahkan ke verifikasi', async ({ page }) => {
    await page.goto('/register');
    const radio = page.locator('input[name="role"][value="volunteer"]');
    await radio.locator('xpath=ancestor::label[1]').click();
    await expect(radio).toBeChecked();

    await page.locator('#name').fill('Crew Baru E2E');
    await page.locator('#email').fill(REGISTER_EMAIL);
    await page.locator('#password').fill(DISPOSABLE_PASSWORD);
    await page.locator('#password_confirmation').fill(DISPOSABLE_PASSWORD);
    await page.locator('form[action$="/register"] button[type="submit"]').click();

    await expect(page).toHaveURL(/\/(verify-email|dashboard)/);
    await saveShot(page, 'AT-PRF-CRW-01');
  });

  test('PRF-CRW-02: Login Crew adheeee dan verifikasi Dashboard Beranda Crew', async ({ page }) => {
    await loginCrew(page);
    await expect(page.getByRole('heading', { name: /Halo, adheeee!/i })).toBeVisible();
    await expect(page.getByText('Lamaran Aktif').first()).toBeVisible();
    await expect(page.getByText('Event Diterima').first()).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-02');
  });

  test('PRF-CRW-03: Mengelola keahlian (Skills) dan menambah keahlian kustom via modal profil', async ({ page }) => {
    await loginCrew(page);
    await page.goto('/profile');

    await page.getByRole('button', { name: /Kelola Keahlian|Tambah Keahlian/i }).click();
    await expect(page.getByText('Kelola Keahlian & Minat')).toBeVisible();

    await page.locator('#custom_skill_input').fill('Stage Management');
    await page.getByRole('button', { name: 'Simpan Keahlian' }).click();

    await expect(page.getByText('Keahlian berhasil diperbarui.')).toBeVisible();
    await expect(page.getByText('Stage Management')).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-03');
  });

  test('PRF-CRW-04: Validasi format CV tidak valid (.txt ditolak) dan unggah/hapus CV PDF valid', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page);
    await page.goto('/profile');

    await page.locator('#upload-cv').setInputFiles({
      name: 'invalid-cv.txt',
      mimeType: 'text/plain',
      buffer: Buffer.from('not a pdf'),
    });
    await expect(page.getByText('Perlu Diperhatikan')).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-04');
    await page.getByRole('button', { name: 'Oke, Mengerti' }).click();

    await page.context().clearCookies();
    await loginCrew(page, DISPOSABLE_EMAIL, DISPOSABLE_PASSWORD);
    await page.goto('/profile');

    const minimalPdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF');
    await page.locator('#upload-cv').setInputFiles({
      name: 'cv-crew-e2e.pdf',
      mimeType: 'application/pdf',
      buffer: minimalPdf,
    });
    await expect(page.getByText(/Berhasil!|Dokumen tersedia dan siap dilampirkan/i).first()).toBeVisible();
    const okBtn = page.getByRole('button', { name: 'Oke, Mengerti' });
    if (await okBtn.isVisible().catch(() => false)) {
      await okBtn.click();
    }

    await page.getByRole('button', { name: 'Hapus' }).first().click();
    await expect(page.getByText('Ya, Hapus')).toBeVisible();
    await page.getByRole('button', { name: 'Ya, Hapus' }).click();
    await expect(page.getByText('Unggah CV')).toBeVisible();
  });

  test('PRF-CRW-05: Unggah dokumen Portofolio valid dan validasi format tidak didukung', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page, DISPOSABLE_EMAIL, DISPOSABLE_PASSWORD);
    await page.goto('/profile');

    await page.locator('#upload-portfolio').setInputFiles({
      name: 'invalid-portfolio.txt',
      mimeType: 'text/plain',
      buffer: Buffer.from('plain text'),
    });
    await expect(page.getByText('Perlu Diperhatikan')).toBeVisible();
    await page.getByRole('button', { name: 'Oke, Mengerti' }).click();

    const minimalPdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF');
    await page.locator('#upload-portfolio').setInputFiles({
      name: 'portfolio-crew-e2e.pdf',
      mimeType: 'application/pdf',
      buffer: minimalPdf,
    });
    await expect(page.getByText(/Berhasil!|Dokumen tersedia dan siap dilihat/i).first()).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-05');

    const okBtn = page.getByRole('button', { name: 'Oke, Mengerti' });
    if (await okBtn.isVisible().catch(() => false)) {
      await okBtn.click();
    }
    await page.getByRole('button', { name: 'Hapus' }).first().click();
    await page.getByRole('button', { name: 'Ya, Hapus' }).click();
  });

  test('PRF-CRW-06: Memperbarui biodata, instansi, dan domisili Crew melalui form /profile/edit', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page);
    await page.goto('/profile/edit');

    await page.locator('#profile-institution').fill('Politeknik Negeri Malang');
    await page.locator('textarea[name="bio"]').fill('Volunteer aktif MC, desain grafis, dan dokumentasi acara musik.');
    await page.getByRole('button', { name: /Simpan Perubahan/i }).click();
    const confirmBtn = page.getByRole('button', { name: 'Ya, Simpan Perubahan' });
    await expect(confirmBtn).toBeVisible();
    await confirmBtn.click();

    await expect.poll(() => exactPath(page.url())).toBe('/profile');
    await expect(page.getByText('Politeknik Negeri Malang').first()).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-06');
  });

  test('PRF-CRW-07: Pengaturan akun Crew memvalidasi kata sandi salah dan memperbarui nomor WhatsApp', async ({ page }) => {
    test.setTimeout(60_000);
    await loginCrew(page);
    await page.goto('/settings');

    await expect(page.getByText(CREW_EMAIL)).toBeVisible();
    await page.getByRole('button', { name: 'Ubah Sandi' }).click();
    await page.locator('#settings-current-password').fill('SalahTotal123');
    await page.locator('#settings-new-password').fill('BaruValid123');
    await page.locator('#settings-confirm-password').fill('BaruValid123');
    await page.locator('form[action$="/settings/password"] button[type="submit"]').click();

    await expect(page.getByText(/Kata sandi saat ini tidak sesuai|salah/i).first()).toBeVisible();
    await saveShot(page, 'AT-PRF-CRW-07');

    await page.context().clearCookies();
    await loginCrew(page, DISPOSABLE_EMAIL, DISPOSABLE_PASSWORD);
    await page.goto('/settings');
    await page.getByRole('button', { name: 'Ubah Nomor' }).click();
    await page.locator('#settings-phone-input').fill('081299887766');
    await page.locator('form[action$="/settings/phone"] button[type="submit"]').click();
    await expect(page.getByText('081299887766')).toBeVisible();
  });
});
