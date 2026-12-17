<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Masuk | Keuangan St. Martinus Selorejo</title>
</head>
<body class="login">
@include('partials.symbols')
<main class="login-shell">
    <section class="login-art">
        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" width="88" height="88">
        <div><p>Gereja Katolik</p><h1>St. Martinus<br> Selorejo</h1></div>
        <p class="motto">Beriman <i></i> Berbagi <i></i> Mengasihi</p>
    </section>
    <section class="login-main">
        <div class="login-box">
            <div class="eyebrow">Sistem Informasi Keuangan</div>
            <h2>Selamat datang</h2>
            <p class="muted">Masuk dengan akun pengurus gereja.</p>
            @include('partials.alerts')
            <form action="{{ route('login') }}" method="post" class="form-stack">
                @csrf
                <label class="field">Nama pengguna
                    <input name="username" value="{{ old('username') }}" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan nama pengguna">
                </label>
                @include('partials.password', ['label' => 'Kata sandi', 'name' => 'password', 'autocomplete' => 'current-password'])
                <button class="btn primary">Masuk</button>
            </form>
            <p class="login-help">Lupa kata sandi? Hubungi administrator gereja.</p>
        </div>
    </section>
</main>
</body>
</html>
