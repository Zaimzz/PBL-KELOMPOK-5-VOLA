# VOLA

**VOLA** adalah aplikasi web berbasis Laravel untuk menghubungkan **Event Organizer (EO)** dengan **Crew / Relawan** dalam pengelolaan event, rekrutmen posisi, koordinasi crew, pembayaran invoice (Midtrans), serta kurasi dan moderasi oleh **Admin**.

## Prasyarat

Pastikan perangkat Anda sudah terpasang:

- **PHP** `>= 8.3`
- **Composer**
- **Node.js** & **npm**
- **Database** (SQLite secara default, atau MySQL/PostgreSQL)

## Cara Menjalankan Produk

### 1. Clone Repository

```bash
git clone <url-repository>
cd PBL-KELOMPOK-5-VOLA
```

### 2. Install Dependensi

```bash
composer install
npm install
```

### 3. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`, lalu buat application key:

```bash
cp .env.example .env
php artisan key:generate
```

> **Windows (PowerShell):** gunakan `Copy-Item .env.example .env` sebagai pengganti `cp`.

Sesuaikan konfigurasi di `.env` bila diperlukan:

- **Database:** Secara default menggunakan `DB_CONNECTION=sqlite`. Pastikan file `database/database.sqlite` tersedia (buat file kosong jika belum ada), atau ubah konfigurasi `DB_*` jika menggunakan MySQL/PostgreSQL.
- **Layanan Opsional:** Konfigurasikan variabel `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` (login Google), `MIDTRANS_*` (pembayaran sandbox), `MAIL_*` (email), dan `SUPABASE_STORAGE_*` jika fitur tersebut digunakan.

### 4. Migrasi Database, Seeder, dan Storage Link

```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Jalankan Aplikasi

**Opsi A — Satu perintah (direkomendasikan):**

```bash
composer run dev
```

**Opsi B — Jalankan secara terpisah (dua terminal):**

Terminal 1 (Backend Laravel):

```bash
php artisan serve
```

Terminal 2 (Frontend Vite):

```bash
npm run dev
```

Atau build aset frontend terlebih dahulu jika tidak menjalankan Vite dev server:

```bash
npm run build
```

Setelah berjalan, buka aplikasi di browser melalui:

```text
http://localhost:8000
```

## Akun Uji

Gunakan akun berikut untuk menguji aplikasi sesuai perannya:

| Role | Halaman Login | Email | Password |
| :--- | :--- | :--- | :--- |
| **Crew (Volunteer)** | `/login` | `ujicrew@gmail.com` | `ujicrew321` |
| **Event Organizer (EO)** | `/login` | `ujieo@gmail.com` | `ujieo321` |
| **Admin** *(dari seeder)* | `/admin/login` | `admin@vola.id` | `password` |

> **Catatan:** Jika menjalankan seeder lokal (`php artisan migrate --seed`), tersedia pula akun contoh Crew dan EO tambahan yang didefinisikan pada `database/seeders/VolaSampleDataSeeder.php` dengan password default `password`.

## Menjalankan Pengujian

Untuk menjalankan suite pengujian otomatis (Pest):

```bash
php artisan test
```
