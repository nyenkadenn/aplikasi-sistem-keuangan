# Sistem Informasi Keuangan Kas Gereja St. Martinus Selorejo

## 1. Gambaran Project

Aplikasi Laravel 10 untuk pengelolaan keuangan kas stasi gereja. Fitur utama:

- **Autentikasi** dengan tiga peran: `admin`, `bendahara`, `ketua_stasi`.
- **Master Data** (khusus admin): kategori kas, anggaran (RAB), pengguna.
- **Transaksi** (admin + bendahara): pemasukan & pengeluaran per kategori.
- **Dashboard**: ringkasan total kas, saldo, aktivitas terbaru.
- **Laporan**: filter periode dan cetak (print-friendly HTML → PDF).

Stack: Laravel 10, Blade + Tailwind (CDN), PostgreSQL/Supabase (session & DB via pooler), deploy di Vercel (`api/index.php` → `vercel-php`).

Fitur yang **belum** ada: penyimpanan bukti transaksi (nota, kuitansi, foto) secara terstruktur. Kolom `transactions.proof_file` sudah disiapkan tetapi belum dipakai.

## 2. Rekomendasi Struktur Folder — Fitur Upload File Keuangan

Tujuan: melampirkan **satu atau banyak** file bukti (JPG/PNG/PDF, maks 5 MB) per transaksi, dengan penyimpanan yang bisa berpindah backend (lokal saat dev, S3/Supabase Storage saat produksi).

```
app/
├── Http/
│   ├── Controllers/
│   │   └── TransactionController.php      # + store/show/destroy upload
│   └── Requests/
│       └── StoreTransactionRequest.php    # validasi file terpusat
├── Models/
│   ├── Transaction.php                    # + relasi attachments()
│   └── TransactionAttachment.php         # model file lampiran
└── Services/
    └── FinancialFileService.php          # logika penyimpanan & hapus

config/
└── filesystems.php                       # disk "financial" (lokal|S3|Supabase)

database/migrations/
└── 2026_01_01_000005_create_transaction_attachments_table.php

resources/views/transactions/
├── index.blade.php                       # + input file & kolom "Bukti"
└── show.blade.php                        # detail + galeri lampiran

storage/app/financial/                    # (dev lokal)
└── transactions/{YYYY}/{MM}/{trx_id}/    # path terstruktur per tahun/bulan
```

### Prinsip desain

1. **Service Layer** (`FinancialFileService`) — semua logika `put`, `delete`, `url` file terisolasi agar controller tetap tipis dan mudah diganti backend.
2. **Relasi 1-to-many** (`TransactionAttachment`) — lebih fleksibel daripada kolom tunggal `proof_file` (satu transaksi bisa punya banyak nota).
3. **FormRequest** — validasi `mimes:jpg,jpeg,png,pdf|max:5120` dan otorisasi per-role.
4. **Disk terpisah** (`financial`) — memudahkan migrasi ke object storage saat deploy Vercel, karena filesystem lambda read-only kecuali `/tmp`.
5. **Path terstruktur** `transactions/{YYYY}/{MM}/{trx_id}/{uuid}.ext` — memudahkan retensi & audit per periode.
6. **Nama file asli** disimpan di kolom `original_name`, sedangkan file fisik memakai UUID untuk menghindari tabrakan.

### Alur data

```
Form (transactions.index)
   └─ POST /transaksi/{type}  (multipart/form-data)
        └─ StoreTransactionRequest (validasi + authorize)
             └─ TransactionController@store
                  └─ Transaction::create()
                  └─ FinancialFileService@attachMany
                       └─ Storage::disk('financial')->put()
                       └─ TransactionAttachment::create()
   └─ redirect + flash success
```

## 3. Catatan Deploy Vercel

- Set `FINANCIAL_DISK_DRIVER=s3` dan kredensial bucket pada environment Vercel, **atau** gunakan Supabase Storage dengan driver `s3` menunjuk endpoint Supabase (S3-compatible).
- Jangan simpan file di `storage/app` di Vercel — hilang saat cold start. Pakai disk eksternal.
- Kolom `proof_file` tetap dibiarkan (backward-compatible), tetapi gunakan `attachments()` untuk fitur baru.
