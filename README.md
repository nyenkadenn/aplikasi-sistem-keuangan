Pembaruan desain St. Martinus Selorejo

Baca docs/DESAIN-BARU.md sebelum menerapkan pembaruan. Proyek lama memuat jalur login bawaan dan konfigurasi debug aktif. Tinjau juga dependensi Laravel sebelum penggunaan produksi. Basis data yang sudah berisi transaksi tidak perlu diinisialisasi ulang.

Dokumentasi asal proyek

# Sistem Informasi Keuangan — Gereja St. Martinus Selorejo

Aplikasi berbasis web (Laravel 13 + PostgreSQL Supabase + Vercel Serverless) untuk pengelolaan kas masuk, kas keluar, Rencana Anggaran Biaya (RAB), pembacaan/impor file keuangan (Excel/CSV/JSON), serta pelaporan kas Gereja Katolik St. Martinus Selorejo.

## Fitur Utama
- **Multi-Role Login:** `admin`, `bendahara`, dan `ketua_stasi` (Password bawaan: `password123`).
- **Dashboard Interaktif:** Kartu ringkasan Pemasukan & Pengeluaran serta grafik gelombang arus kas (*Mingguan*, *Bulanan*, *Tahunan*).
- **Arus Pemasukan & Pengeluaran:** Tambah, edit, hapus, filter tanggal/kategori, dan lampiran bukti transaksi.
- **Upload & Baca File Keuangan (Navbar):** Unggah file `.xlsx`, `.xls`, `.csv`, atau `.json` untuk langsung dibaca di tabel aplikasi dan diimpor otomatis ke Kas Utama & Laporan.
- **Master Data (Khusus Admin):** Kelola Kategori Kas, Kelola Anggaran (RAB + pantauan realisasi), dan Kelola Pengguna Sistem.
- **Laporan & Printout PDF:** Filter periode cepat (*Hari Ini, Minggu Ini, Bulan Ini, Tahun Ini*), ekspor CSV, dan cetak PDF resmi berlogo Gereja St. Martinus.
- **Profile / Pengaturan Akun:** Ubah nama & jabatan pengguna serta pembaruan kata sandi.

## Cara Deploy Cepat (GitHub -> Vercel + Supabase)
1. Buka **SQL Editor** di Supabase, jalankan seluruh isi file `SUPABASE_SETUP.sql`.
2. Upload seluruh isi proyek ini ke repositori **GitHub** Anda (pastikan `composer.json`, `vercel.json`, `api/`, `app/`, `public/`, `resources/`, `routes/` berada di root repositori).
3. Import repositori GitHub tersebut di **Vercel**, lalu tambahkan 2 *Environment Variables*:
   - `APP_KEY` = *`App Key`*
   - `DB_PASSWORD` = *(password database Supabase Anda)*
4. Klik **Deploy**.

## Menjalankan di Komputer Sendiri
Perlu PHP 8.3, Composer, dan PostgreSQL yang sudah diisi `SUPABASE_SETUP.sql`.
1. `composer install`
2. Salin `.env.example` menjadi `.env`, lalu isi data PostgreSQL lokal.
3. `php artisan key:generate`
4. `php artisan serve`

Tes dijalankan dengan `composer test` dan hanya mau memakai basis data lokal.
