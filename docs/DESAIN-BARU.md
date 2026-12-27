# Keuangan Gereja St. Martinus Selorejo

## Memperbarui instalasi yang sudah berjalan

1. Buat salinan proyek yang sedang dipakai dan cadangkan basis data. Uji perubahan di salinan lokal atau staging lebih dulu.
2. Salin folder `resources/views` dan `public/martinus` beserta seluruh isinya. Pertahankan logo dan favicon asli di folder `public`.
3. Gabungkan perubahan pada `routes/web.php`, `app/Providers/AppServiceProvider.php`, serta tiga berkas di `app/Http/Controllers` yaitu `DashboardController.php`, `TransactionController.php`, dan `ReportController.php`. Dasbor baru memerlukan data dari controller baru. Rute aset melayani CSS, JavaScript, font dan gambar ketika semua URL diarahkan ke Laravel.
4. Kerangka proyek mengikuti susunan resmi Laravel 13. Middleware dan rute didaftarkan di `bootstrap/app.php`, jadi berkas `Kernel.php`, `Handler.php`, dan `RouteServiceProvider.php` dari salinan lama tidak dipakai lagi.
5. Pertahankan konfigurasi lokal, termasuk `.env`, kunci aplikasi, dependensi yang sudah sesuai, dan koneksi basis data. Desain ini tidak memerlukan perubahan skema. Untuk pembaruan tampilan, jangan jalankan ulang SQL penyiapan, seeder atau migrasi yang menghapus data.
6. Jika instalasi memakai cache, setelah proses penggabungan jalankan `php artisan view:clear` dan `php artisan route:clear` pada salinan yang akan diuji. Tidak ada proses kompilasi frontend yang diperlukan.

## Cara memakai tampilan baru

- Di dasbor, pilih **Catat transaksi**, lalu tentukan pemasukan atau pengeluaran. Jenis transaksi menentukan daftar kategori.
- Baris teratas menghitung sisa kas tahun lalu + pemasukan − pengeluaran tahun berjalan = saldo kas. Rincian per kategori juga mengikuti tahun berjalan. Tab grafik arus kas mencakup tujuh hari terakhir, dua belas bulan tahun berjalan, atau lima tahun termasuk tahun berjalan.
- Klik grafik lingkaran untuk melihat seluruh kategori dan nominal. Tombol mata menyamarkan nominal pada dasbor selama sesi tab. Bentuk grafik dan persentase tetap terlihat.
- Tanggal awal dan akhir di halaman transaksi bisa dipakai terpisah. Di laporan, terapkan filter sebelum mengunduh CSV atau mencetak PDF. Keduanya mengikuti jenis transaksi yang sedang ditampilkan.
- Untuk meninjau file tanpa mencatatnya ke kas, pilih **Tinjau dulu sebelum masuk buku kas** sebelum memproses file. Pilihan awal mengikuti aplikasi lama yang langsung mencatat transaksi.
- Kategori atau pengguna yang masih dipakai transaksi tidak dapat dihapus.

## Batas pengujian dan penerapan

Pengujian awal memakai Laravel 10.50.5 dan SQLite sementara dengan data rekaan. Pengujian meliputi peran admin, bendahara dan ketua stasi, transaksi, anggaran, kategori, pengelolaan akun, impor baris uji, filter, CSV dan tampilan cetak. Aplikasi belum diuji dengan server Supabase atau Vercel milik gereja. Periksa juga penyimpanan permanen lampiran pada hosting tujuan.

Sebelum memakai data sungguhan, perhatikan hal berikut.

- Akun bawaan memakai kata sandi `password123`. Segera ganti lewat halaman profil; kata sandi baru tidak lagi disetel ulang oleh sistem.
- Aplikasi kini memakai Laravel 13. `composer.lock` wajib ikut diunggah karena Vercel mengabaikan pemeriksaan versi PHP saat memasang paket.

## Aset desain

Logo dan favicon berasal dari proyek. Ilustrasi gereja berupa gambar garis dekoratif yang terinspirasi dari logo. Aset lokal mencakup DM Sans, Lora, ikon Lucide, dan SheetJS CE 0.20.3. Lisensinya tersedia di `docs/licenses`. Gaya antarmuka berada di `public/martinus/app.css`.
