<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#203A3A">
    <title>Masuk — Sistem Informasi Keuangan St. Martinus</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-intro">
            <div class="login-brand">
                <span class="login-logo">
                    <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus">
                </span>
                <span class="login-brand-name">Gereja St. Martinus<br><small>Selorejo</small></span>
            </div>

            <div class="login-intro-copy">
                <span class="login-overline">SISTEM INFORMASI KEUANGAN</span>
                <h1>Pengelolaan yang tertib.<br><em>Pelaporan yang transparan.</em></h1>
                <p>Ruang kerja digital untuk membantu pencatatan, pemantauan, dan pelaporan keuangan stasi secara lebih teratur.</p>
            </div>

            <div class="login-intro-foot">
                <span class="intro-rule"></span>
                <span>PENCATATAN <b>·</b> PENGAWASAN <b>·</b> PELAPORAN</span>
            </div>
            <span class="login-decoration login-decoration-one"></span>
            <span class="login-decoration login-decoration-two"></span>
        </section>

        <section class="login-form-panel">
            <div class="login-form-wrap">
                <div class="login-mobile-brand">
                    <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus">
                    <span>St. Martinus Selorejo</span>
                </div>
                <div class="login-form-heading">
                    <span class="form-overline">SELAMAT DATANG KEMBALI</span>
                    <h2>Masuk ke akun</h2>
                    <p>Gunakan akun yang telah diberikan oleh administrator.</p>
                </div>

                @if($errors->any())
                    <div class="login-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="login-form">
                    @csrf
                    <div class="login-field">
                        <label for="username">Username</label>
                        <div class="login-input-wrap">
                            <i class="fa-regular fa-user"></i>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="Masukkan username">
                        </div>
                    </div>
                    <div class="login-field">
                        <label for="password">Password</label>
                        <div class="login-input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
                            <button type="button" class="password-toggle" onclick="togglePassword()" aria-label="Tampilkan atau sembunyikan password">
                                <i id="passwordToggleIcon" class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="login-submit">
                        <span>Masuk ke sistem</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <div class="login-security-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Akses hanya untuk pengurus yang memiliki akun terdaftar. Jaga kerahasiaan informasi masuk Anda.</span>
                </div>
            </div>
            <div class="login-copyright">© {{ date('Y') }} Gereja St. Martinus Selorejo</div>
        </section>
    </main>
<script>
function togglePassword() {
    const field = document.getElementById('password');
    const icon = document.getElementById('passwordToggleIcon');
    const shouldShow = field.type === 'password';
    field.type = shouldShow ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !shouldShow);
    icon.classList.toggle('fa-eye-slash', shouldShow);
}
</script>
</body>
</html>
