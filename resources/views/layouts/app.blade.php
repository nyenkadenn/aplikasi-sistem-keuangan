<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#203A3A">
    <title>@yield('title', 'Sistem Informasi Keuangan - Gereja St. Martinus Selorejo')</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="app-body">
    @php
        $user = auth()->user();
        $roleLabel = $user->role === 'admin' ? 'Administrator' : ($user->role === 'bendahara' ? 'Bendahara' : 'Ketua Stasi');
        $userInitial = strtoupper(substr($user->name ?? 'U', 0, 1));
    @endphp

    <div class="app-shell">
        <aside class="app-sidebar">
            <div class="sidebar-main">
                <a href="{{ route('dashboard') }}" class="sidebar-brand">
                    <span class="brand-mark">
                        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus">
                    </span>
                    <span class="brand-copy">
                        <strong>St. Martinus</strong>
                        <small>Sistem Informasi Keuangan</small>
                    </span>
                </a>

                <div class="sidebar-divider"></div>

                <div class="nav-section-label">RINGKASAN</div>
                <nav class="sidebar-nav" aria-label="Navigasi utama">
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </nav>

                @if($user->role === 'admin')
                    <div class="nav-section-label">PENGELOLAAN</div>
                    <nav class="sidebar-nav" aria-label="Pengelolaan">
                        <a href="{{ route('kategori.index') }}" class="sidebar-link {{ request()->routeIs('kategori.*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-layer-group"></i>
                            <span>Kategori</span>
                        </a>
                        <a href="{{ route('anggaran.index') }}" class="sidebar-link {{ request()->routeIs('anggaran.*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-wallet"></i>
                            <span>Anggaran</span>
                        </a>
                        <a href="{{ route('pengguna.index') }}" class="sidebar-link {{ request()->routeIs('pengguna.*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-users-gear"></i>
                            <span>Pengguna</span>
                        </a>
                    </nav>
                @endif

                @if(in_array($user->role, ['admin', 'bendahara']))
                    <div class="nav-section-label">KEUANGAN</div>
                    <nav class="sidebar-nav" aria-label="Keuangan">
                        <a href="{{ route('transactions.index', 'pemasukan') }}" class="sidebar-link {{ request()->is('transaksi/pemasukan*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-arrow-trend-up"></i>
                            <span>Pemasukan</span>
                        </a>
                        <a href="{{ route('transactions.index', 'pengeluaran') }}" class="sidebar-link {{ request()->is('transaksi/pengeluaran*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-arrow-trend-down"></i>
                            <span>Pengeluaran</span>
                        </a>
                        <a href="{{ route('uploads.index') }}" class="sidebar-link {{ request()->routeIs('uploads.*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-file-arrow-up"></i>
                            <span>Impor Data</span>
                        </a>
                    </nav>
                @endif

                <div class="nav-section-label">LAINNYA</div>
                <nav class="sidebar-nav" aria-label="Lainnya">
                    <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Laporan</span>
                    </a>
                    <a href="{{ route('profile.index') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                        <i class="fa-regular fa-circle-user"></i>
                        <span>Profil akun</span>
                    </a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <span class="sidebar-avatar">{{ $userInitial }}</span>
                    <span class="sidebar-user-copy">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $roleLabel }}</small>
                    </span>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="sidebar-logout">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Keluar dari sistem</span>
                    </button>
                </form>
                <div class="sidebar-version">ST. MARTINUS SELOREJO <span>•</span> KEUANGAN</div>
            </div>
        </aside>

        <div class="app-workspace">
            <header class="app-topbar">
                <div class="topbar-context">
                    <span class="topbar-kicker">GEREJA ST. MARTINUS SELOREJO</span>
                    <span class="topbar-caption">Pengelolaan keuangan stasi</span>
                </div>
                <a href="{{ route('profile.index') }}" class="topbar-account">
                    <span class="topbar-account-copy">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $roleLabel }}</small>
                    </span>
                    <span class="topbar-avatar">{{ $userInitial }}</span>
                </a>
            </header>

            <div class="page-heading">
                <div class="page-heading-copy">
                    <div class="page-eyebrow">RUANG KERJA / <span>@yield('page_title', 'Dashboard')</span></div>
                    <h1>@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p>@yield('page_subtitle')</p>
                    @endif
                </div>
                <div class="page-heading-actions">
                    @yield('page_actions')
                </div>
            </div>

            <main class="app-main">
                @if(session('success'))
                    <div class="app-alert app-alert-success" role="status">
                        <span><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="app-alert app-alert-error" role="alert">
                        <span><i class="fa-solid fa-circle-exclamation"></i>{{ session('error') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="app-alert app-alert-error" role="alert">
                        <span><i class="fa-solid fa-triangle-exclamation"></i>{{ $errors->first() }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
            <footer class="app-footer">
                <span>© {{ date('Y') }} Gereja St. Martinus Selorejo</span>
                <span>Sistem Informasi Keuangan</span>
            </footer>
        </div>
    </div>
</body>
</html>
