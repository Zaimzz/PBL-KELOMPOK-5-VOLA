import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const SCREENSHOT_DIR = path.resolve(
  process.cwd(),
  'storage/app/public/playwright-screenshots/admin'
);

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

const ADMIN_CREDENTIALS = {
  email: process.env.E2E_ADMIN_EMAIL || 'admin@vola.id',
  password: process.env.E2E_ADMIN_PASSWORD || 'password',
};

const CREW_CREDENTIALS = {
  email: process.env.E2E_CREW_EMAIL || 'aditya.pratama@gmail.com',
  password: process.env.E2E_CREW_PASSWORD || 'password',
};

const EO_CREDENTIALS = {
  email: process.env.E2E_EO_EMAIL || 'kontak@aremamuda.id',
  password: process.env.E2E_EO_PASSWORD || 'password',
};

async function snap(page, id) {
  await page.waitForTimeout(300);
  await page.screenshot({
    path: path.join(SCREENSHOT_DIR, `${id}.png`),
    fullPage: false,
  });
}

async function waitForAlpine(page) {
  await page.waitForFunction(() => Boolean(window.Alpine));
}

async function loginAsAdmin(page) {
  await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });
  await waitForAlpine(page);
  await page.locator('input[name="email"]').fill(ADMIN_CREDENTIALS.email);
  await page.locator('input[name="password"]').fill(ADMIN_CREDENTIALS.password);
  await page.locator('#remember_me').check();
  await page.locator('form button[type="submit"]').first().click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

test.describe.serial('Modul Admin VOLA (Playwright E2E)', () => {
  /** @type {import('@playwright/test').BrowserContext} */
  let context;
  /** @type {import('@playwright/test').Page} */
  let page;

  test.beforeAll(async ({ browser }) => {
    context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    page = await context.newPage();
    await loginAsAdmin(page);
  });

  test.afterAll(async () => {
    await context?.close();
  });

  test('TC-ADM-E2E-001: Dashboard Admin tampil dengan statistik utama dan navigasi lengkap', async () => {
    try {
      await page.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(page.getByText('PUSAT KONTROL UTAMA')).toBeVisible();
      await expect(page.getByText('Total Event Berjalan')).toBeVisible();
      await expect(page.locator('aside nav a[href*="/admin/eo-verifications"]').first()).toBeVisible();
      await expect(page.locator('aside nav a[href*="/admin/transactions"]').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-001');
    }
  });

  test('TC-ADM-E2E-002: Verifikasi EO dapat diakses, dicari, dan difilter berdasarkan status', async () => {
    try {
      await page.goto('/admin/eo-verifications?status=pending', { waitUntil: 'domcontentloaded' });
      await expect(page.getByRole('heading', { name: /Verifikasi EO/i }).first()).toBeVisible();

      const searchInput = page.locator('input[name="search"]').first();
      await searchInput.fill('BEM Fakultas');
      await searchInput.press('Enter');

      await expect(page).toHaveURL(/search=BEM\+Fakultas|search=BEM%20Fakultas/);
      await expect(page.getByText('BEM Fakultas Ilmu Komputer Polinema').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-002');
    }
  });

  test('TC-ADM-E2E-003: Admin dapat menyetujui verifikasi EO melalui modal konfirmasi', async () => {
    try {
      await page.goto('/admin/eo-verifications?status=pending&search=BEM+Fakultas', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      const approveBtn = page.locator('table tbody button[title="Setujui Akun Organisasi"]').first();
      await expect(approveBtn).toBeVisible();
      await approveBtn.click();

      await expect(page.getByText('Setujui Kemitraan EO?').first()).toBeVisible();
      await page.getByRole('button', { name: 'Ya, Setujui' }).first().click();

      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('text=/berhasil|disetujui|terverifikasi/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-003');
    }
  });

  test('TC-ADM-E2E-004: Admin dapat menolak verifikasi EO dengan validasi alasan wajib diisi', async () => {
    try {
      await page.goto('/admin/eo-verifications?status=pending&search=Lingkar+Hijau', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      const rejectBtn = page.locator('table tbody button[title="Tolak Pengajuan Organisasi"]').first();
      await expect(rejectBtn).toBeVisible();
      await rejectBtn.click();

      const modal = page.locator('form[action*="/reject"]:visible').first();
      await expect(modal).toBeVisible();

      // Uji validasi alasan kosong
      await modal.locator('button[type="submit"]').click();
      await expect(modal.locator('text=/wajib diisi/i').first()).toBeVisible();

      // Isi alasan valid dan kirim
      await modal.locator('textarea[name="alasan"]').fill('Dokumen legalitas NIB kurang jelas pada lampiran E2E.');
      await modal.locator('button[type="submit"]').click();

      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('text=/berhasil|ditolak/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-004');
    }
  });

  test('TC-ADM-E2E-005: Review Event dapat diakses, dicari, dan menampilkan panel detail pengajuan', async () => {
    try {
      await page.goto('/admin/review-events?status=pending_review&search=Malang+Youth', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('DETAIL PENGAJUAN').first()).toBeVisible();
      await expect(page.getByText('Malang Youth Innovation Summit 2026').first()).toBeVisible();
      await expect(page.getByRole('button', { name: /Setujui Event/i })).toBeVisible();
      await expect(page.getByRole('button', { name: /Tolak Pengajuan/i })).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-005');
    }
  });

  test('TC-ADM-E2E-006: Admin dapat menyetujui pengajuan event melalui modal konfirmasi', async () => {
    try {
      await page.goto('/admin/review-events?status=pending_review&search=Malang+Youth', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await page.getByRole('button', { name: /Setujui Event/i }).click();
      await expect(page.getByText('Setujui Pengajuan Event?')).toBeVisible();
      await page.getByRole('button', { name: /Setujui & Publikasikan/i }).click();

      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('text=/berhasil|disetujui/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-006');
    }
  });

  test('TC-ADM-E2E-007: Admin dapat menolak pengajuan event dengan validasi alasan wajib diisi', async () => {
    try {
      await page.goto('/admin/review-events?status=pending_review&search=Gerakan+Bersih', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await page.getByRole('button', { name: /Tolak Pengajuan/i }).click();
      await expect(page.getByText('Tolak Pengajuan Event?')).toBeVisible();

      // Uji validasi alasan kosong
      await page.getByRole('button', { name: /Kirim Penolakan/i }).click();
      await expect(page.getByText('Alasan penolakan wajib diisi!')).toBeVisible();

      // Isi alasan valid dan kirim
      await page.locator('#alasan_reject_event').fill('Lampiran jadwal acara dan izin lokasi belum lengkap.');
      await page.getByRole('button', { name: /Kirim Penolakan/i }).click();

      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('text=/berhasil|ditolak/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-007');
    }
  });

  test('TC-ADM-E2E-008: Event Aktif dapat diakses, dicari, difilter, dan modal Detail dapat dibuka', async () => {
    try {
      await page.goto('/admin/active-events', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Total Event Aktif').first()).toBeVisible();

      const searchInput = page.locator('input[name="search"]').first();
      await searchInput.fill('Pesta Kopi');
      await searchInput.press('Enter');
      await expect(page.getByText('Pesta Kopi Nusantara & Barista Championship').first()).toBeVisible();

      const firstDetailBtn = page.locator('table tbody button', { hasText: 'Detail' }).first();
      await expect(firstDetailBtn).toBeVisible();
      await firstDetailBtn.click();

      await expect(page.locator('text=/Penyelenggara|Kuota|Lokasi/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-008');
    }
  });

  test('TC-ADM-E2E-009: Manajemen Pengguna dapat diakses, dicari, difilter, dan modal Detail tampil', async () => {
    try {
      await page.goto('/admin/users?role=volunteer&search=Aditya', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Aditya Pratama').first()).toBeVisible();
      await page.locator('table tbody button', { hasText: 'Detail' }).first().click();

      await expect(page.getByText('aditya.pratama@gmail.com').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-009');
    }
  });

  test('TC-ADM-E2E-010: Admin dapat menangguhkan dan mengaktifkan kembali akun pengguna', async () => {
    test.setTimeout(60_000);
    try {
      await page.goto('/admin/users?search=Rizky+Firmansyah', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      // Tangguhkan
      await page.locator('table tbody button', { hasText: 'Tangguhkan' }).first().click();
      await expect(page.getByText('Tangguhkan Akun Pengguna?')).toBeVisible();
      await page.getByRole('button', { name: 'Tangguhkan Akun' }).click();
      await page.waitForLoadState('domcontentloaded');

      await page.goto('/admin/users?search=Rizky+Firmansyah', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await expect(page.locator('table tbody button', { hasText: 'Aktifkan' }).first()).toBeVisible();

      // Aktifkan kembali
      await page.locator('table tbody button', { hasText: 'Aktifkan' }).first().click();
      await expect(page.getByText('Aktifkan Kembali Akun Pengguna?')).toBeVisible();
      await page.getByRole('button', { name: 'Aktifkan Akun' }).click();
      await page.waitForLoadState('domcontentloaded');

      await page.goto('/admin/users?search=Rizky+Firmansyah', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('table tbody button', { hasText: 'Tangguhkan' }).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-010');
    }
  });

  test('TC-ADM-E2E-011: Laporan Pengguna dapat diakses, dicari, dan difilter status Menunggu', async () => {
    try {
      await page.goto('/admin/reports?status=pending&search=RPT-202611-0001', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Laporan Pengguna').first()).toBeVisible();
      await expect(page.getByText('RPT-202611-0001').first()).toBeVisible();
      await expect(page.locator('table tbody button', { hasText: 'Tindak Lanjut' }).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-011');
    }
  });

  test('TC-ADM-E2E-012: Modal Tindak Lanjut Laporan mereset error saat pindah ke Tangguhkan (ADMIN03) dan berhasil submit', async () => {
    try {
      await page.goto('/admin/reports?status=pending&search=RPT-202611-0001', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await page.locator('table tbody button', { hasText: 'Tindak Lanjut' }).first().click();
      await expect(page.getByText('Pilih Keputusan / Tindakan Moderasi')).toBeVisible();

      // Pilih Beri Peringatan tanpa catatan -> picu error merah
      await page.locator('input[name="action"][value="warning"]').check();
      await page.getByRole('button', { name: /Terapkan Tindakan/i }).click();
      const validationError = page.locator('form[action*="/action"] p.text-rose-500');
      await expect(validationError).toBeVisible();

      // Pindah ke Tangguhkan Akun Terlapor -> error merah harus langsung hilang
      await page.locator('input[name="action"][value="suspend"]').check();
      await expect(validationError).toBeHidden();

      // Submit tanpa catatan (opsional untuk suspend)
      await page.getByRole('button', { name: /Terapkan Tindakan/i }).click();
      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('text=/berhasil|ditindaklanjuti|ditangguhkan/i').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-012');
    }
  });

  test('TC-ADM-E2E-013: Filter Dibatalkan pada Data Transaksi menampilkan badge konsisten Dibatalkan (ADMIN04)', async () => {
    try {
      await page.goto('/admin/transactions?status=dibatalkan', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('INV-2026-MSF7LC6G').first()).toBeVisible();
      await expect(page.getByText('INV-2026-GC4RFV1H').first()).toBeVisible();
      await expect(page.locator('table tbody span', { hasText: 'Dibatalkan' }).first()).toBeVisible();
      await expect(page.locator('table tbody span', { hasText: /^Expired$/ })).toHaveCount(0);
    } finally {
      await snap(page, 'TC-ADM-E2E-013');
    }
  });

  test('TC-ADM-E2E-014: Admin dapat mencari invoice, membuka modal Detail Transaksi, dan melihat opsi ekspor', async () => {
    try {
      await page.goto('/admin/transactions', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Total Volume Pembayaran').first()).toBeVisible();

      const searchInput = page.locator('input[name="search"]').first();
      await searchInput.fill('INV-2026-JR2PNIWU');
      await searchInput.press('Enter');
      await expect(page.getByText('INV-2026-JR2PNIWU').first()).toBeVisible();

      const firstViewBtn = page.locator('table tbody button[title="Lihat Detail Transaksi"]').first();
      await expect(firstViewBtn).toBeVisible();
      await firstViewBtn.click();

      await expect(page.getByText(/Detail Transaksi|Ringkasan|Nomor Invoice/i).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-014');
    }
  });

  test('TC-ADM-E2E-015: Pembatasan akses modul Admin menolak Guest, Crew, dan EO (E2E-08 / NF-03)', async ({ browser }) => {
    test.setTimeout(60_000);
    const guestCtx = await browser.newContext();
    const guestPage = await guestCtx.newPage();
    try {
      await guestPage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(guestPage).toHaveURL(/\/login\/?$/);

      // Login sebagai Crew -> ditolak 403 di rute Admin
      await guestPage.locator('input[name="email"]').fill(CREW_CREDENTIALS.email);
      await guestPage.locator('input[name="password"]').fill(CREW_CREDENTIALS.password);
      await guestPage.locator('form button[type="submit"]').first().click();
      await expect(guestPage).toHaveURL(/\/dashboard\/?$/);
      expect((await guestPage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
      expect((await guestPage.goto('/admin/transactions', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    } finally {
      await snap(guestPage, 'TC-ADM-E2E-015');
      await guestCtx.close();
    }

    const eoCtx = await browser.newContext();
    const eoPage = await eoCtx.newPage();
    try {
      await eoPage.goto('/login', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(eoPage);
      const eoRadio = eoPage.locator('input[name="role"][value="eo"]');
      await eoRadio.locator('xpath=ancestor::label[1]').click();
      await eoPage.locator('input[name="email"]').fill(EO_CREDENTIALS.email);
      await eoPage.locator('input[name="password"]').fill(EO_CREDENTIALS.password);
      await eoPage.locator('form button[type="submit"]').first().click();
      await expect(eoPage).toHaveURL(/\/eo\/dashboard\/?$/);
      expect((await eoPage.goto('/admin/eo-verifications', { waitUntil: 'domcontentloaded' }))?.status()).toBe(403);
    } finally {
      await eoCtx.close();
    }
  });

  test('TC-ADM-E2E-016: Keamanan input SQL Injection dan kompatibilitas viewport mobile (390x844)', async ({ browser }) => {
    test.setTimeout(60_000);
    const mobileCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true });
    const mobilePage = await mobileCtx.newPage();
    try {
      await loginAsAdmin(mobilePage);
      await mobilePage.goto("/admin/users?search=%27%20OR%20%271%27%3D%271", { waitUntil: 'domcontentloaded' });
      await expect(mobilePage.getByText('Manajemen Pengguna').first()).toBeVisible();

      await mobilePage.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
      await expect(mobilePage.getByText('PUSAT KONTROL UTAMA')).toBeVisible();
      const overflow = await mobilePage.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 2);
      expect(overflow).toBe(false);
    } finally {
      await snap(mobilePage, 'TC-ADM-E2E-016');
      await mobileCtx.close();
    }
  });
});
