<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Informasi Keuangan - Gereja St. Martinus Selorejo')</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-[#F7F9FA] font-sans text-[#293744]">
    @php
        $user = auth()->user();
        $roleLabel = $user->role === 'admin' ? 'Admin' : ($user->role === 'bendahara' ? 'Bendahara' : 'Ketua Stasi');
    @endphp
    <div class="flex flex-col md:flex-row min-h-screen">
        <!-- Sidebar Abu-Abu Kebiruan Terang (#E1E5EC) Identik Mockup -->
        <aside class="w-full md:w-64 bg-[#E1E5EC] text-[#293744] flex flex-col justify-between border-r border-[#CFD6DF] flex-shrink-0">
            <div>
                <!-- Brand Logo Atas Sidebar -->
                <div class="px-5 pt-6 pb-5 text-center border-b border-[#CFD6DF]/70 flex md:block items-center justify-between">
                    <a href="{{ route('dashboard') }}" class="flex md:block items-center space-x-3 md:space-x-0 text-left md:text-center">
                        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" class="w-11 h-11 md:w-16 md:h-16 md:mx-auto md:mb-2 object-contain drop-shadow-sm">
                        <div>
                            <div class="text-xs font-bold text-[#293744] leading-snug">Sistem Informasi Keuangan</div>
                            <div class="text-[11px] font-medium text-[#606B76]">Gereja St. Martinus Selorejo</div>
                        </div>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                        @csrf
                        <button type="submit" class="p-2 text-[#4E5A64] hover:text-rose-600" title="Keluar">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </button>
                    </form>
                </div>

                <!-- Menu Navigasi Utama Sesuai Peran & Mockup -->
                <nav class="p-3 space-y-1.5 flex md:block overflow-x-auto">
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('dashboard') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-house w-5 mr-2.5 text-[#606B76]"></i> Dashboard
                    </a>

                    @if($user->role === 'admin')
                    <a href="{{ route('kategori.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('kategori.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-folder-tree w-5 mr-2.5 text-[#606B76]"></i> Kelola Kategori
                    </a>
                    <a href="{{ route('anggaran.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('anggaran.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-coins w-5 mr-2.5 text-[#606B76]"></i> Kelola Anggaran
                    </a>
                    <a href="{{ route('pengguna.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('pengguna.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-user-gear w-5 mr-2.5 text-[#606B76]"></i> Kelola Pengguna
                    </a>
                    @endif

                    @if(in_array($user->role, ['admin', 'bendahara']))
                    <a href="{{ route('transactions.index', 'pemasukan') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->is('transaksi/pemasukan*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-arrow-trend-up w-5 mr-2.5 text-[#606B76]"></i> Arus Pemasukan
                    </a>
                    <a href="{{ route('transactions.index', 'pengeluaran') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->is('transaksi/pengeluaran*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-arrow-trend-down w-5 mr-2.5 text-[#606B76]"></i> Arus Pengeluaran
                    </a>
                    <a href="{{ route('uploads.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('uploads.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-file-arrow-up w-5 mr-2.5 text-[#606B76]"></i> Upload File Keuangan
                    </a>
                    @endif

                    <a href="{{ route('reports.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('reports.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-solid fa-file-lines w-5 mr-2.5 text-[#606B76]"></i> Laporan
                    </a>

                    <a href="{{ route('profile.index') }}"
                        class="flex items-center px-4 py-2.5 text-xs sm:text-sm rounded-xl whitespace-nowrap transition {{ request()->routeIs('profile.*') ? 'bg-white text-[#293744] font-bold shadow-sm' : 'text-[#4E5A64] hover:bg-white/60 font-medium' }}">
                        <i class="fa-regular fa-id-badge w-5 mr-2.5 text-[#606B76]"></i> Profile
                    </a>
                </nav>
            </div>

            <!-- Tombol Keluar di Bawah Sidebar -->
            <div class="p-3 border-t border-[#CFD6DF]/70 hidden md:block">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center px-4 py-2.5 text-xs sm:text-sm font-semibold text-[#4E5A64] hover:bg-white/70 rounded-xl transition">
                        <i class="fa-solid fa-right-from-bracket w-5 mr-2.5 text-[#606B76]"></i> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Area Konten Kanan -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Header Putih Atas Identik Mockup -->
            <header class="bg-white border-b border-[#E1E5EC] px-6 py-4 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="{{ route('app.logo') }}" alt="Logo St. Martinus" class="w-8 h-8 object-contain hidden sm:block">
                    <div>
                        <div class="text-sm sm:text-base font-bold text-[#293744] leading-tight">Sistem Informasi Keuangan</div>
                        <div class="text-xs font-medium text-[#606B76]">Gereja St. Martinus Selorejo</div>
                    </div>
                </div>

                <div class="flex items-center space-x-4">
                    @if(in_array($user->role, ['admin', 'bendahara']))
                    <a href="{{ route('uploads.index') }}"
                        class="hidden sm:inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('uploads.*') ? 'bg-[#4E5A64] text-white' : 'bg-[#E6EFF3] text-[#293744] hover:bg-[#A3BCD6]/60 border border-[#C4CFDA]' }}">
                        <i class="fa-solid fa-file-arrow-up mr-1.5"></i> Upload File Keuangan
                    </a>
                    @endif

                    <a href="{{ route('profile.index') }}" class="flex items-center space-x-3 hover:opacity-90">
                        <span class="text-xs sm:text-sm font-semibold text-[#293744]">Hi, {{ $roleLabel }}</span>
                        <div class="w-9 h-9 rounded-full bg-[#293744] text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    </a>
                </div>
            </header>

            <!-- Sub-Header Halaman (#F7F9FA) -->
            <div class="bg-[#F7F9FA] px-6 pt-5 pb-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-[#293744]">@yield('page_title', 'Dashboard')</h2>
                    @hasSection('page_subtitle')
                        <p class="text-xs text-[#606B76] mt-0.5">@yield('page_subtitle')</p>
                    @endif
                </div>
                <div>
                    @yield('page_actions')
                </div>
            </div>

            <!-- Konten Utama -->
            <main class="px-6 pb-8 pt-2 flex-1">
                @if(session('success'))
                <div class="mb-4 bg-[#D8F2E4] border border-emerald-300 px-4 py-3 rounded-xl text-emerald-900 text-xs sm:text-sm flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="font-bold text-lg leading-none">&times;</button>
                </div>
                @endif

                @if(session('error'))
                <div class="mb-4 bg-[#FFDADF] border border-[#FD6176] px-4 py-3 rounded-xl text-rose-900 text-xs sm:text-sm flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-xmark mr-2"></i>{{ session('error') }}</span>
                    <button onclick="this.parentElement.remove()" class="font-bold text-lg leading-none">&times;</button>
                </div>
                @endif

                @if($errors->any())
                <div class="mb-4 bg-[#FFDADF] border border-[#FD6176] px-4 py-3 rounded-xl text-rose-900 text-xs sm:text-sm">
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i>{{ $errors->first() }}
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
