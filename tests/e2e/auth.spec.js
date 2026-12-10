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
    email: process.env.E2E_EO_EMAIL || 'kontak@aremamuda.id',
    password: process.env.E2E_EO_PASSWORD || 'password',
    name: 'Ahmad Fauzi',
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
      await expect(page.getByRole('heading', { name: /Halo, Aditya!/i })).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-002');
    }
  });

  test('TC-AUTH-E2E-003: Login EO berhasil dan diarahkan ke dashboard EO', async ({ page }) => {
    try {
      await loginAsEo(page);
      await expect(page).toHaveURL(/\/eo\/dashboard\/?$/);
      await expect(page.getByText(ACCOUNTS.eo.name).first()).toBeVisible();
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

  test('TC-AUTH-E2E-005: Login gagal saat password salah atau email belum terdaftar', async ({ page }) => {
    try {
      await loginAsCrew(page, ACCOUNTS.crew.email, 'PasswordSalah123!');
      await expect(page).toHaveURL(/\/login\/?$/);
      await expect(page.getByText('Email atau kata sandi tidak valid.').first()).toBeVisible();

      await loginAsCrew(page, 'tidak.terdaftar@vola.id', 'PasswordSalah123!');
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

  test('TC-AUTH-E2E-007: Login akun ditangguhkan dan otorisasi role salah ditolak', async ({ page }) => {
    try {
      // Crew memilih role EO -> ditolak
      await loginAsEo(page, ACCOUNTS.crew.email, ACCOUNTS.crew.password);
      await expect(page).toHaveURL(/\/login\/?$/);
      await expect(page.getByText('Role akun tidak sesuai dengan pilihan login.')).toBeVisible();

      // Non-admin mencoba login di /admin/login -> ditolak
      await loginAsAdmin(page, ACCOUNTS.crew.email, ACCOUNTS.crew.password);
      await expect(page).toHaveURL(/\/admin\/login\/?$/);
      await expect(page.getByText('Akses ditolak. Hanya admin yang dapat masuk.')).toBeVisible();

      // Akun suspended mencoba login -> ditolak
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
      await expect(page.getByRole('heading', { name: /Halo, Relawan!/i })).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-008');
    }
  });

  test('TC-AUTH-E2E-009: Registrasi akun EO baru berhasil melalui form /register', async ({ page }) => {
    const uniqueEmail = `e2e.eo.${Date.now()}@vola.id`;
    try {
      await page.goto('/register', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await selectRole(page, 'eo');
      await page.locator('#name').fill('Organisasi E2E Playwright');
      await page.locator('#email').fill(uniqueEmail);
      await page.locator('#password').fill('VolaTest123');
      await page.locator('#password_confirmation').fill('VolaTest123');
      await page.locator('form[action$="/register"] button[type="submit"]').click();

      await expect(page).toHaveURL(/\/eo\/dashboard\/?$/);
      await expect(page.getByText('Organisasi E2E Playwright').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-AUTH-E2E-009');
    }
  });

  test('TC-AUTH-E2E-010: Validasi input kosong dan email duplikat pada halaman registrasi', async ({ page }) => {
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
      await snap(page, 'TC-AUTH-E2E-010');
    }
  });

  test('TC-AUTH-E2E-011: Logout Crew melalui menu profil mengakhiri sesi dan mengarahkan ke beranda', async ({ page }) => {
    try {
      await loginAsCrew(page);
      await expect(page).toHaveURL(/\/dashboard\/?$/);
      await waitForAlpine(page);

      await page.locator('header div[x-data] > button').last().click();
      await page.locator('form[action$="/logout"] button[type="submit"]').first().click();

      await expect(page).toHaveURL(/\/$/);
      await page.goto('/dashboard');
      await expect(page).toHaveURL(/\/login\/?$/);
    } finally {
      await snap(page, 'TC-AUTH-E2E-011');
    }
  });

  test('TC-AUTH-E2E-012: Logout EO melalui dropdown profil mengakhiri sesi dan melindungi /eo/dashboard', async ({ page }) => {
    try {
      await loginAsEo(page);
      await expect(page).toHaveURL(/\/eo\/dashboard\/?$/);
      await waitForAlpine(page);

      await page.locator('header div[x-data] > button').last().click();
      await page.locator('form[action$="/eo/logout"] button[type="submit"]').first().click();

      await expect(page).toHaveURL(/\/$/);
      await page.goto('/eo/dashboard');
      await expect(page).toHaveURL(/\/login\/?$/);
    } finally {
      await snap(page, 'TC-AUTH-E2E-012');
    }
  });

  test('TC-AUTH-E2E-013: Logout Admin melalui modal konfirmasi mengakhiri sesi ke /admin/login', async ({ page }) => {
    try {
      await loginAsAdmin(page);
      await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
      await waitForAlpine(page);

      await page.locator('header button', { hasText: 'Admin' }).first().click();
      await page.getByRole('button', { name: /Keluar/i }).first().click();
      await expect(page.getByText('Konfirmasi Keluar Sesi')).toBeVisible();

      await page.locator('form[action$="/admin/logout"] button[type="submit"]').click();
      await expect(page).toHaveURL(/\/admin\/login\/?$/);
    } finally {
      await snap(page, 'TC-AUTH-E2E-013');
    }
  });

  test('TC-AUTH-E2E-014: Proteksi role lengkap (Guest, Crew, EO, Admin) dan login multi-tab lintas role', async ({ browser }) => {
    test.setTimeout(120_000);
    // 1. Uji isolasi masing-masing role pada browser context terpisah
    const eoSoloCtx = await browser.newContext();
    const eoSoloPage = await eoSoloCtx.newPage();
    await loginAsEo(eoSoloPage);
    await expect(eoSoloPage).toHaveURL(/\/eo\/dashboard\/?$/);
    expect((await eoSoloPage.goto('/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    expect((await eoSoloPage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    await eoSoloCtx.close();

    const adminSoloCtx = await browser.newContext();
    const adminSoloPage = await adminSoloCtx.newPage();
    await loginAsAdmin(adminSoloPage);
    await expect(adminSoloPage).toHaveURL(/\/admin\/dashboard\/?$/);
    expect((await adminSoloPage.goto('/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    expect((await adminSoloPage.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    await adminSoloCtx.close();

    // 2. Uji Guest + Crew 403 + Multi-tab 3 role bersamaan dalam 1 browser context
    const context = await browser.newContext();
    const tabCrew = await context.newPage();
    try {
      // Guest -> redirect ke /login
      await tabCrew.goto('/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabCrew).toHaveURL(/\/login\/?$/);
      await tabCrew.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabCrew).toHaveURL(/\/login\/?$/);
      await tabCrew.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabCrew).toHaveURL(/\/login\/?$/);

      // Crew ditolak 403 di /eo/dashboard & /admin/dashboard
      await loginAsCrew(tabCrew);
      await expect(tabCrew).toHaveURL(/\/dashboard\/?$/);
      expect((await tabCrew.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
      expect((await tabCrew.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);

      // Multi-tab: Tab 2 login EO, Tab 3 login Admin dalam context yang sama
      const tabEo = await context.newPage();
      await loginAsEo(tabEo);
      await expect(tabEo).toHaveURL(/\/eo\/dashboard\/?$/);

      const tabAdmin = await context.newPage();
      await loginAsAdmin(tabAdmin);
      await expect(tabAdmin).toHaveURL(/\/admin\/dashboard\/?$/);

      // Ketiga tab masih aktif bersamaan pada dashboard masing-masing
      await tabCrew.goto('/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabCrew).toHaveURL(/\/dashboard\/?$/);
      await tabEo.goto('/eo/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabEo).toHaveURL(/\/eo\/dashboard\/?$/);
      await tabAdmin.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(tabAdmin).toHaveURL(/\/admin\/dashboard\/?$/);
    } finally {
      await snap(tabCrew, 'TC-AUTH-E2E-014');
      await context.close();
    }
  });

  test('TC-AUTH-E2E-015: Validasi keamanan dasar XSS dan SQL Injection pada form autentikasi', async ({ page }) => {
    const xssEmail = `e2e.xss.${Date.now()}@vola.id`;
    try {
      // Uji SQL Injection pada form login (disable native email validation agar terkirim ke server)
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await page.evaluate(() => {
        document.querySelector('form')?.setAttribute('novalidate', 'novalidate');
      });
      await page.locator('input[name="email"]').fill("' OR '1'='1");
      await page.locator('input[name="password"]').fill("' OR '1'='1");
      await page.locator('form button[type="submit"]').first().click();

      await expect(page).toHaveURL(/\/login\/?$/);
      await expect(page.getByText('Format email tidak valid.')).toBeVisible();

      // Uji XSS payload pada registrasi Crew -> tidak boleh dieksekusi di dashboard
      await page.goto('/register', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await selectRole(page, 'volunteer');
      await page.locator('#name').fill('<script>window.__xssExecuted=true</script>');
      await page.locator('#email').fill(xssEmail);
      await page.locator('#password').fill('VolaTest123');
      await page.locator('#password_confirmation').fill('VolaTest123');
      await page.locator('form[action$="/register"] button[type="submit"]').click();

      await expect(page).toHaveURL(/\/dashboard\/?$/);
      const xssTriggered = await page.evaluate(() => Boolean(window.__xssExecuted));
      expect(xssTriggered).toBe(false);
    } finally {
      await snap(page, 'TC-AUTH-E2E-015');
    }
  });

  test('TC-AUTH-E2E-016: Uji kompatibilitas tampilan responsif mobile (390x844) untuk halaman Auth', async ({ browser }) => {
    const mobileContext = await browser.newContext({
      viewport: { width: 390, height: 844 },
      isMobile: true,
    });
    const mobilePage = await mobileContext.newPage();
    try {
      await mobilePage.goto('/login', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(mobilePage);
      await expect(mobilePage.getByText('Selamat Datang Kembali')).toBeVisible();

      const hasHorizontalOverflow = await mobilePage.evaluate(
        () => document.documentElement.scrollWidth > window.innerWidth + 2
      );
      expect(hasHorizontalOverflow).toBe(false);

      await loginAsCrew(mobilePage);
      await expect(mobilePage).toHaveURL(/\/dashboard\/?$/);
      await expect(mobilePage.locator('header')).toBeVisible();
    } finally {
      await snap(mobilePage, 'TC-AUTH-E2E-016');
      await mobileContext.close();
    }
  });
});
