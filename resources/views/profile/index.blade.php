@extends('layouts.app')
@section('page_title', auth()->user()->role === 'ketua_stasi' ? 'Akun saya' : 'Pengaturan')
@section('content')
<div class="profile-grid">
    @if($penanggungJawab)
    <section class="panel signers">
        <div class="panel-head">
            <div><h2>Penanggung jawab laporan</h2><p>Nama ini akan tampil pada laporan yang dicetak. Kosongkan bila ingin diisi dengan tangan.</p></div>
        </div>
        <form action="{{ route('profile.signers') }}" method="post" class="form-stack">
            @csrf
            @method('PUT')
            @foreach($penanggungJawab as $kunci => $p)
            <label class="field">Nama {{ $p['jabatan'] }}<input name="{{ $kunci }}" maxlength="100" value="{{ $p['nama'] }}" autocomplete="off"></label>
            @endforeach
            <div class="actions"><button class="btn primary">Simpan nama</button></div>
        </form>
    </section>
    @endif
    <section class="panel">
        <div class="panel-head">
            <div class="row-title"><span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><h2>Informasi akun</h2></div>
        </div>
        <form action="{{ route('profile.update') }}" method="post" class="form-stack">
            @csrf
            @method('PUT')
            <label class="field">Nama lengkap<input name="name" maxlength="100" value="{{ old('name', $user->name) }}" autocomplete="name" required></label>
            <label class="field">Username<input name="username" maxlength="50" value="{{ old('username', $user->username) }}" autocomplete="username" autocapitalize="none" required></label>
            <label class="field">Alamat email<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></label>
            <label class="field">Peran<input disabled value="{{ $user->role === 'admin' ? 'Administrator' : ucwords(str_replace('_', ' ', $user->role)) }}"></label>
            <div class="actions"><button class="btn primary">Simpan perubahan</button></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-head">
            <div class="row-title"><span class="avatar"><svg class="icon"><use href="#i-LockKeyhole"/></svg></span><h2>Ganti kata sandi</h2></div>
        </div>
        <form action="{{ route('profile.password') }}" method="post" class="form-stack">
            @csrf
            @method('PUT')
            @include('partials.password', ['name' => 'current_password', 'label' => 'Kata sandi saat ini', 'autocomplete' => 'current-password'])
            @include('partials.password', ['name' => 'password', 'label' => 'Kata sandi baru', 'placeholder' => 'Minimal 6 karakter'])
            @include('partials.password', ['name' => 'password_confirmation', 'label' => 'Konfirmasi kata sandi baru', 'placeholder' => 'Ulangi kata sandi baru'])
            <div class="actions"><button class="btn primary">Ganti kata sandi</button></div>
        </form>
    </section>
</div>
@endsection
