import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const SCREENSHOT_DIR = path.resolve(
  process.cwd(),
  'storage/app/public/playwright-screenshots/auth'
);

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

const ACCOUNTS = {
  crew: {
    email: process.env.E2E_CREW_EMAIL || 'aditya.pratama@gmail.com',
    password: process.env.E2E_CREW_PASSWORD || 'password',
    name: 'Aditya Pratama',
  },
  suspendedCrew: {
    email: process.env.E2E_SUSPENDED_EMAIL || 'bayu.kusuma@gmail.com',
    password: process.env.E2E_SUSPENDED_PASSWORD || 'password',
  },
  eo: {
    email: process.env.E2E_EO_EMAIL || 'corporate@sinergikarya.co.id',
    password: process.env.E2E_EO_PASSWORD || 'password',
  },
  admin: {
    email: process.env.E2E_ADMIN_EMAIL || 'admin@vola.id',
    password: process.env.E2E_ADMIN_PASSWORD || 'password',
  },
};

async function snap(page, id) {
  await page.waitForTimeout(250);
  await page.screenshot({
    path: path.join(SCREENSHOT_DIR, `${id}.png`),
    fullPage: false,
  });
}

async function selectRole(page, role) {
  const radio = page.locator(`input[name="role"][value="${role}"]`);
  await radio.locator('xpath=ancestor::label[1]').click();
  await expect(radio).toBeChecked();
}

async function waitForAlpine(page) {
  await page.waitForFunction(() => Boolean(window.Alpine));
}

async function loginAsCrew(page, email = ACCOUNTS.crew.email, password = ACCOUNTS.crew.password) {
  await page.goto('/login', { waitUntil: 'domcontentloaded' });
  await waitForAlpine(page);
  await selectRole(page, 'volunteer');
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('form button[type="submit"]').first().click();
}

async function loginAsEo(page, email = ACCOUNTS.eo.email, password = ACCOUNTS.eo.password) {
  await page.goto('/login', { waitUntil: 'domcontentloaded' });
  await waitForAlpine(page);
  await selectRole(page, 'eo');
  await expect(page.locator('input[name="email"]')).toHaveAttribute(
    'placeholder',
    'Masukkan email organisasi'
  );
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('form button[type="submit"]').first().click();
}

async function loginAsAdmin(page, email = ACCOUNTS.admin.email, password = ACCOUNTS.admin.password) {
  await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });
  await waitForAlpine(page);
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('form button[type="submit"]').first().click();
}

test.describe('Modul Autentikasi dan Otorisasi (Playwright E2E)', () => {
  test('TC-AUTH-E2E-001: Halaman Login, Register, dan Login Admin tampil dengan benar', async ({ page }) => {
    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await expect(page.getByText('Selamat Datang Kembali')).toBeVisible();

      await page.goto('/register', { waitUntil: 'domcontentloaded' });
      await expect(page.getByText('Gabung di VOLA')).toBeVisible();

      await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });
      await expect(page.getByText('Portal Administrator')).toBeVisible();
      await expect(page.getByText('Lupa kata sandi?')).toHaveCount(0);
    } finally {
      await snap(page, 'TC-AUTH-E2E-001');
    }
  });

  test('TC-AUTH-E2E-002: Login Crew berhasil dan diarahkan ke dashboard Crew', async ({ page }) => {
    try {
      await loginAsCrew(page);
      await expect(page).toHaveURL(/\/dashboard\/?$/);
      await expect(page.getByText(ACCOUNTS.crew.name).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-002');
    }
  });

  test('TC-AUTH-E2E-003: Login EO berhasil dan diarahkan ke dashboard EO', async ({ page }) => {
    try {
      await loginAsEo(page);
      await expect(page).toHaveURL(/\/eo\/dashboard\/?$/);
      await expect(page.getByText('Indra Gunawan').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-003');
    }
  });

  test('TC-AUTH-E2E-004: Login Admin berhasil menggunakan kredensial admin@vola.id', async ({ page }) => {
    try {
      await loginAsAdmin(page);
      await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
      await expect(page.getByText('PUSAT KONTROL UTAMA')).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-004');
    }
  });

  test('TC-AUTH-E2E-005: Login gagal saat password salah menampilkan pesan error kredensial', async ({ page }) => {
    try {
      await loginAsCrew(page, ACCOUNTS.crew.email, 'PasswordSalah123!');
      await expect(page).toHaveURL(/\/login\/?$/);
      await expect(page.getByText('Email atau kata sandi tidak valid.').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-005');
    }
  });

  test('TC-AUTH-E2E-006: Validasi input kosong pada form login menampilkan pesan wajib diisi', async ({ page }) => {
    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await page.locator('form button[type="submit"]').first().click();

      await expect(page.getByText('Email wajib diisi.', { exact: true })).toBeVisible();
      await expect(page.getByText('Kata sandi wajib diisi.', { exact: true })).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-006');
    }
  });

  test('TC-AUTH-E2E-007: Login akun berstatus ditangguhkan ditolak dengan pesan error akun ditangguhkan', async ({ page }) => {
    try {
      await loginAsCrew(page, ACCOUNTS.suspendedCrew.email, ACCOUNTS.suspendedCrew.password);
      await expect(page).toHaveURL(/\/login\/?$/);
      await expect(
        page.getByText('Akun ini ditangguhkan. Silakan hubungi administrator untuk informasi lebih lanjut.')
      ).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-007');
    }
  });

  test('TC-AUTH-E2E-008: Registrasi akun Crew baru berhasil melalui form /register', async ({ page }) => {
    const uniqueEmail = `e2e.crew.${Date.now()}@vola.id`;
    try {
      await page.goto('/register', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await selectRole(page, 'volunteer');
      await page.locator('#name').fill('Relawan E2E Playwright');
      await page.locator('#email').fill(uniqueEmail);
      await page.locator('#password').fill('VolaTest123');
      await page.locator('#password_confirmation').fill('VolaTest123');
      await page.locator('form[action$="/register"] button[type="submit"]').click();

      await expect(page).toHaveURL(/\/dashboard\/?$/);
      await expect(page.getByText('Relawan E2E Playwright').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-008');
    }
  });

  test('TC-AUTH-E2E-009: Validasi input kosong dan email duplikat pada halaman registrasi', async ({ page }) => {
    try {
      await page.goto('/register', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await page.locator('form[action$="/register"] button[type="submit"]').click();

      await expect(page.getByText('Nama lengkap wajib diisi.', { exact: true })).toBeVisible();
      await expect(page.getByText('Email wajib diisi.', { exact: true })).toBeVisible();
      await expect(page.getByText('Kata sandi wajib diisi.', { exact: true })).toBeVisible();

      await page.locator('#name').fill('Duplikat Crew');
      await page.locator('#email').fill(ACCOUNTS.crew.email);
      await page.locator('#password').fill('VolaTest123');
      await page.locator('#password_confirmation').fill('VolaTest123');
      await page.locator('form[action$="/register"] button[type="submit"]').click();

      await expect(page.getByText('Email sudah terdaftar.', { exact: true })).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-009');
    }
  });

  test('TC-AUTH-E2E-010: Logout Crew melalui menu profil mengakhiri sesi dan mengarahkan ke beranda', async ({ page }) => {
    try {
      await loginAsCrew(page);
      await expect(page).toHaveURL(/\/dashboard\/?$/);
      await waitForAlpine(page);

      await page.locator('header button', { hasText: ACCOUNTS.crew.name }).first().click();
      await page.locator('form[action$="/logout"] button[type="submit"]').first().click();

      await expect(page).toHaveURL(/\/$/);
      await page.goto('/dashboard');
      await expect(page).toHaveURL(/\/login\/?$/);
    } finally {
      await snap(page, 'TC-AUTH-E2E-010');
    }
  });

  test('TC-AUTH-E2E-011: Logout Admin melalui modal konfirmasi mengakhiri sesi ke /admin/login', async ({ page }) => {
    try {
      await loginAsAdmin(page);
      await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);

      await page.locator('header button', { hasText: 'Admin' }).first().click();
      await page.getByRole('button', { name: /Keluar/i }).first().click();
      await expect(page.getByText('Konfirmasi Keluar Sesi')).toBeVisible();

      await page.locator('form[action$="/admin/logout"] button[type="submit"]').click();
      await expect(page).toHaveURL(/\/admin\/login\/?$/);
    } finally {
      await snap(page, 'TC-AUTH-E2E-011');
    }
  });

  test('TC-AUTH-E2E-012: Proteksi role Guest, Crew, EO, dan Admin serta login multi-tab lintas role', async ({ browser }) => {
    test.setTimeout(90_000);
    const guestContext = await browser.newContext();
    const guestPage = await guestContext.newPage();
    try {
      await guestPage.goto('/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(guestPage).toHaveURL(/\/login\/?$/);
      await guestPage.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(guestPage).toHaveURL(/\/login\/?$/);
      await guestPage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(guestPage).toHaveURL(/\/login\/?$/);

      // Login Crew -> ditolak 403 di /eo/dashboard & /admin/dashboard
      await loginAsCrew(guestPage);
      await expect(guestPage).toHaveURL(/\/dashboard\/?$/);

      const eoForbidden = await guestPage.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' });
      expect(eoForbidden?.status()).toBe(403);

      const adminForbidden = await guestPage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      expect(adminForbidden?.status()).toBe(403);

      // Multi-tab pada browser context yang sama: Tab 2 login Admin, Tab 3 login EO
      const tabAdmin = await guestContext.newPage();
      await loginAsAdmin(tabAdmin);
      await expect(tabAdmin).toHaveURL(/\/admin\/dashboard\/?$/);

      const tabEo = await guestContext.newPage();
      await loginAsEo(tabEo);
      await expect(tabEo).toHaveURL(/\/eo\/dashboard\/?$/);

      // Pastikan ketiga tab masih aktif mengakses dashboard masing-masing
      await guestPage.goto('/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(guestPage).toHaveURL(/\/dashboard\/?$/);
      await tabAdmin.reload({ waitUntil: 'domcontentloaded' });
      await expect(tabAdmin).toHaveURL(/\/admin\/dashboard\/?$/);
      await tabEo.reload({ waitUntil: 'domcontentloaded' });
      await expect(tabEo).toHaveURL(/\/eo\/dashboard\/?$/);
    } finally {
      await snap(guestPage, 'TC-AUTH-E2E-012');
      await guestContext.close();
    }
  });
});
