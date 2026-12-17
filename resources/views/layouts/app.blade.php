<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('page_title') | Keuangan St. Martinus Selorejo</title>
</head>
<body>
@php
    $account = auth()->user();
    $role = ['admin' => 'Administrator', 'bendahara' => 'Bendahara', 'ketua_stasi' => 'Ketua Stasi'][$account->role] ?? 'Pengguna';
    $initials = collect(preg_split('/\s+/u', trim($account->name)))->filter(fn ($s) => preg_match('/\p{L}/u', $s))
        ->take(2)->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->implode('');
    $mainLinks = [['Dashboard', 'LayoutDashboard', route('dashboard'), request()->routeIs('dashboard')]];
    if (in_array($account->role, ['admin', 'bendahara'])) {
        $mainLinks[] = ['Pemasukan', 'ArrowDownLeft', route('transactions.index', 'pemasukan'), request()->is('transaksi/pemasukan*')];
        $mainLinks[] = ['Pengeluaran', 'ArrowUpRight', route('transactions.index', 'pengeluaran'), request()->is('transaksi/pengeluaran*')];
    }
    if ($account->role === 'admin') {
        $mainLinks[] = ['Anggaran', 'Wallet', route('anggaran.index'), request()->routeIs('anggaran.*')];
    }
    $mainLinks[] = ['Laporan', 'ChartColumn', route('reports.index'), request()->routeIs('reports.*')];
    if (in_array($account->role, ['admin', 'bendahara'])) {
        $mainLinks[] = ['Impor data', 'FileUp', route('uploads.index'), request()->routeIs('uploads.*')];
    }
    $navigation = ['Menu utama' => $mainLinks];
    if ($account->role === 'admin') {
        $navigation['Administrasi'] = [
            ['Kategori', 'Tags', route('kategori.index'), request()->routeIs('kategori.*')],
            ['Pengguna', 'Users', route('pengguna.index'), request()->routeIs('pengguna.*')],
        ];
    }
@endphp
@include('partials.symbols')
<a class="skip" href="#content">Langsung ke konten</a>
<div class="shell">
    <div class="shade" data-nav-close></div>
    <aside class="sidebar" aria-label="Menu aplikasi" id="sidebar">
        <div class="side-head">
            <a class="brand" href="{{ route('dashboard') }}">
                <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" width="52" height="52">
                <span><strong>St. Martinus</strong><small>Gereja Katolik Selorejo</small></span>
            </a>
            <button type="button" class="icon-btn nav-close" data-nav-close aria-label="Tutup menu"><svg class="icon"><use href="#i-X"/></svg></button>
        </div>
        <nav class="nav" aria-label="Navigasi utama">
            @foreach($navigation as $heading => $links)
                <div class="nav-group">
                    <div class="nav-heading">{{ $heading }}</div>
                    @foreach($links as [$text, $icon, $url, $active])
                        <a class="nav-link" href="{{ $url }}" title="{{ $text }}" aria-label="{{ $text }}" @if($active) aria-current="page" @endif>
                            <svg class="icon"><use href="#i-{{ $icon }}"/></svg><span>{{ $text }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="side-foot">
            <a href="{{ route('profile.index') }}" title="Profil saya" aria-label="Profil saya" class="nav-link" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                <svg class="icon"><use href="#i-Settings"/></svg><span>Profil saya</span>
            </a>
            <form action="{{ route('logout') }}" method="post" id="logout">
                @csrf
                <button class="nav-link signout" aria-label="Keluar" title="Keluar"><svg class="icon"><use href="#i-LogOut"/></svg><span>Keluar</span></button>
            </form>
        </div>
    </aside>
    <div class="work">
        <header class="topbar">
            <button class="icon-btn nav-toggle" aria-label="Buka atau ringkas menu" aria-controls="sidebar" aria-expanded="true" type="button">
                <svg class="icon wide-nav"><use href="#i-PanelLeft"/></svg><svg class="icon narrow-nav"><use href="#i-Menu"/></svg>
            </button>
            <div class="identity"><span>Sistem Informasi Keuangan</span><strong>St. Martinus</strong></div>
            <div class="bar-right">
                <div class="date"><svg class="icon"><use href="#i-CalendarDays"/></svg>{{ now()->translatedFormat('l, j F Y') }}</div>
                <details class="account" data-menu>
                    <summary aria-label="Menu akun">
                        <span class="avatar">{{ $initials }}</span>
                        <span class="account-name"><strong>{{ $account->name }}</strong><small>{{ $role }}</small></span>
                        <svg class="icon caret"><use href="#i-ChevronDown"/></svg>
                    </summary>
                    <div class="pop">
                        <div class="pop-label"><strong>{{ $account->name }}</strong><small>{{ $role }}</small></div>
                        <a href="{{ route('profile.index') }}"><svg class="icon"><use href="#i-UserRound"/></svg>Profil saya</a>
                        <button type="submit" form="logout"><svg class="icon"><use href="#i-LogOut"/></svg>Keluar</button>
                    </div>
                </details>
            </div>
        </header>
        <main class="content" id="content">
            <div class="page-head">
                <div><h1>@yield('page_title')</h1>@hasSection('page_subtitle')<p>@yield('page_subtitle')</p>@endif</div>
                @hasSection('page_actions')<div class="actions">@yield('page_actions')</div>@endif
            </div>
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>
@include('partials.confirm')
</body>
</html>
