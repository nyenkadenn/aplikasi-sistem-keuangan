{{-- Dipakai semua halaman galat bawaan Laravel (403, 404, 419, 500, dan lainnya). --}}
@php
    $kode = $exception->getStatusCode();
    [$judul, $pesan] = [
        403 => ['Halaman ini tidak dapat dibuka', 'Akun Anda tidak memiliki izin untuk membuka halaman ini.'],
        404 => ['Halaman tidak ditemukan', 'Alamatnya salah, atau datanya sudah dihapus.'],
        419 => ['Halaman sudah terlalu lama terbuka', 'Isian terakhir belum tersimpan. Buka kembali aplikasi, lalu isi ulang.'],
        429 => ['Terlalu banyak percobaan', 'Tunggu satu menit, lalu coba lagi.'],
        503 => ['Aplikasi sedang tidak tersedia', 'Coba lagi beberapa menit lagi.'],
    ][$kode] ?? ['Terjadi gangguan', 'Coba lagi sebentar lagi. Bila tadi sedang menyimpan, periksa dulu datanya agar tidak tercatat dua kali.'];
@endphp
<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>{{ $judul }} | Keuangan St. Martinus Selorejo</title>
</head>
<body class="login">
<main class="login-shell">
    <section class="login-art"><img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" width="112" height="112"></section>
    <section class="login-main">
        <div class="login-box">
            <h2>{{ $judul }}</h2>
            <p class="galat">{{ $pesan }}</p>
            <a class="btn primary" href="{{ route('dashboard') }}">Kembali ke aplikasi</a>
            <p class="login-help">Kode {{ $kode }}</p>
        </div>
    </section>
</main>
</body>
</html>
