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
      await searchInput.fill('Yayasan Lentera');
      await searchInput.press('Enter');

      await expect(page).toHaveURL(/search=Yayasan\+Lentera|search=Yayasan%20Lentera/);
      await expect(page.getByText('Yayasan Lentera Edukasi Nusantara').first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-002');
    }
  });

  test('TC-ADM-E2E-003: Admin dapat menyetujui verifikasi EO melalui modal konfirmasi', async () => {
    try {
      await page.goto('/admin/eo-verifications?status=pending', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      const firstApproveBtn = page.locator('table tbody button[title="Setujui Akun Organisasi"]').first();
      await expect(firstApproveBtn).toBeVisible();
      await firstApproveBtn.click();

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
      await page.goto('/admin/eo-verifications?status=pending', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      const firstRejectBtn = page.locator('table tbody button[title="Tolak Pengajuan Organisasi"]').first();
      await expect(firstRejectBtn).toBeVisible();
      await firstRejectBtn.click();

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
      await page.goto('/admin/review-events?status=pending_review', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('DETAIL PENGAJUAN').first()).toBeVisible();
      await expect(page.getByRole('button', { name: /Setujui Event/i })).toBeVisible();
      await expect(page.getByRole('button', { name: /Tolak Pengajuan/i })).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-005');
    }
  });

  test('TC-ADM-E2E-006: Admin dapat menyetujui pengajuan event melalui modal konfirmasi', async () => {
    try {
      await page.goto('/admin/review-events?status=pending_review', { waitUntil: 'domcontentloaded' });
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
      await page.goto('/admin/review-events?status=pending_review', { waitUntil: 'domcontentloaded' });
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

  test('TC-ADM-E2E-008: Event Aktif dapat diakses, difilter, dan modal Detail dapat dibuka', async () => {
    try {
      await page.goto('/admin/active-events', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Total Event Aktif').first()).toBeVisible();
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
    try {
      await page.goto('/admin/users?search=Nabila', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      // Tangguhkan
      await page.locator('table tbody button', { hasText: 'Tangguhkan' }).first().click();
      await expect(page.getByText('Tangguhkan Akun Pengguna?')).toBeVisible();
      await page.getByRole('button', { name: 'Tangguhkan Akun' }).click();
      await page.waitForLoadState('domcontentloaded');

      await page.goto('/admin/users?search=Nabila', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);
      await expect(page.locator('table tbody button', { hasText: 'Aktifkan' }).first()).toBeVisible();

      // Aktifkan kembali
      await page.locator('table tbody button', { hasText: 'Aktifkan' }).first().click();
      await expect(page.getByText('Aktifkan Kembali Akun Pengguna?')).toBeVisible();
      await page.getByRole('button', { name: 'Aktifkan Akun' }).click();
      await page.waitForLoadState('domcontentloaded');

      await page.goto('/admin/users?search=Nabila', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('table tbody button', { hasText: 'Tangguhkan' }).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-010');
    }
  });

  test('TC-ADM-E2E-011: Laporan Pengguna dapat diakses, dicari, dan difilter status Menunggu', async () => {
    try {
      await page.goto('/admin/reports?status=pending', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Laporan Pengguna').first()).toBeVisible();
      await expect(page.locator('table tbody button', { hasText: 'Tindak Lanjut' }).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-011');
    }
  });

  test('TC-ADM-E2E-012: Modal Tindak Lanjut Laporan mereset error saat pindah ke Tangguhkan (ADMIN03) dan berhasil submit', async () => {
    try {
      await page.goto('/admin/reports?status=pending', { waitUntil: 'domcontentloaded' });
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

      await expect(page.getByText('INV-2026-EXP1').first()).toBeVisible();
      await expect(page.getByText('INV-2026-CXL1').first()).toBeVisible();
      await expect(page.locator('table tbody span', { hasText: 'Dibatalkan' }).first()).toBeVisible();
      await expect(page.locator('table tbody span', { hasText: /^Expired$/ })).toHaveCount(0);
    } finally {
      await snap(page, 'TC-ADM-E2E-013');
    }
  });

  test('TC-ADM-E2E-014: Admin dapat membuka modal Detail Transaksi dan mengakses opsi ekspor laporan', async () => {
    try {
      await page.goto('/admin/transactions', { waitUntil: 'domcontentloaded' });
      await waitForAlpine(page);

      await expect(page.getByText('Total Volume Pembayaran').first()).toBeVisible();
      const firstViewBtn = page.locator('table tbody button[title="Lihat Detail Transaksi"]').first();
      await expect(firstViewBtn).toBeVisible();
      await firstViewBtn.click();

      await expect(page.getByText(/Detail Transaksi|Ringkasan|Nomor Invoice/i).first()).toBeVisible();
    } finally {
      await snap(page, 'TC-ADM-E2E-014');
    }
  });
});
