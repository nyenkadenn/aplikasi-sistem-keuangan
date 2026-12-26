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
        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" width="112" height="112">
        <h1>Sistem Informasi Keuangan</h1>
        <p>Gereja St. Martinus Selorejo</p>
    </section>
    <section class="login-main">
        <div class="login-box">
            <h2>Masukkan username dan kata sandi</h2>
            @include('partials.alerts')
            <form action="{{ route('login') }}" method="post" class="form-stack">
                @csrf
                <label class="field">Username
                    <input name="username" value="{{ old('username') }}" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan username">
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
