<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Informasi Keuangan Gereja St. Martinus Selorejo</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-[#F7F9FA] min-h-screen flex flex-col items-center justify-center p-4 text-[#293744]">
    <div class="w-full max-w-md text-center mb-6">
        <div class="w-24 h-24 mx-auto mb-3 rounded-full bg-[#E1E5EC] p-1.5 shadow-sm flex items-center justify-center">
            <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" class="w-full h-full object-contain">
        </div>
        <h1 class="text-xl font-bold text-[#293744] tracking-tight">Sistem Informasi Keuangan</h1>
        <p class="text-sm font-semibold text-[#4E5A64] mt-0.5">Gereja St. Martinus Selorejo</p>
    </div>

    <div class="w-full max-w-md bg-white rounded-2xl border border-[#D8DCDF] shadow-sm px-7 py-8">
        <p class="text-center text-xs font-medium text-[#798897] mb-6">
            Silahkan Login Untuk Mengakses Sistem
        </p>

        @if($errors->any())
        <div class="mb-4 bg-[#FFDADF] border border-[#FD6176] text-[#9f1239] text-xs p-3 rounded-lg flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2"></i>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-3.5">
            @csrf
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#798897]">
                    <i class="fa-solid fa-user text-sm"></i>
                </span>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus
                    class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#C4CFDA] rounded-lg text-sm text-[#293744] placeholder-[#9FADBA] focus:outline-none focus:border-[#798897]"
                    placeholder="Username">
            </div>

            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#798897]">
                    <i class="fa-solid fa-lock text-sm"></i>
                </span>
                <input type="password" name="password" required
                    class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#C4CFDA] rounded-lg text-sm text-[#293744] placeholder-[#9FADBA] focus:outline-none focus:border-[#798897]"
                    placeholder="Password">
            </div>

            <button type="submit"
                class="w-full flex items-center pl-3.5 pr-4 py-2.5 bg-[#E1E5EC] hover:bg-[#CBD2DC] border border-[#C4CFDA] text-[#293744] font-semibold rounded-lg text-sm transition">
                <i class="fa-solid fa-right-to-bracket text-[#798897] mr-3"></i>
                <span>Masuk</span>
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-[#F0F3F5] text-center text-[11px] text-[#798897]">
            Akun Default: <strong>admin</strong> / <strong>bendahara</strong> / <strong>ketua</strong> &bull; Password: <strong>password123</strong>
        </div>
    </div>
</body>
</html>
