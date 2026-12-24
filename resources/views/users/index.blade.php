@extends('layouts.app')
@section('page_title', 'Pengguna')
@section('page_actions')
    <button class="btn primary" data-open="user-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah pengguna</button>
@endsection
@section('content')
<section class="panel records">
    <div class="panel-head">
        <h2>Daftar pengguna</h2>
        <span class="count">{{ $users->total() }} akun</span>
    </div>
    <div class="table-scroll">
        <table class="responsive tags">
            <thead><tr><th>Nama lengkap</th><th>Nama pengguna</th><th>Email</th><th>Peran</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td class="lead"><div class="row-title"><span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>{{ $u->name }}</div></td>
                    <td data-label="Nama pengguna">{{ $u->username }}</td>
                    <td data-label="Email">{{ $u->email }}</td>
                    <td data-label="Peran"><span class="badge">{{ $u->role === 'admin' ? 'Administrator' : ucwords(str_replace('_', ' ', $u->role)) }}</span></td>
                    <td class="manage">
                        @include('partials.controls', [
                            'label' => $u->name, 'modal' => 'user-edit', 'fields' => $u->only(['name','username','role','email']),
                            'update' => route('pengguna.update', $u->id), 'destroy' => $u->id === auth()->id() ? null : route('pengguna.destroy', $u->id),
                            'warning' => 'Hapus akun '.$u->name.'? Transaksi dan riwayat unggahan yang terkait dengan akun ini juga akan terhapus.',
                        ])
                    </td>
                </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['items' => $users])
</section>
@foreach(['create' => 'Tambah pengguna', 'edit' => 'Ubah pengguna'] as $mode => $title)
<dialog id="user-{{ $mode }}" aria-labelledby="user-title-{{ $mode }}">
    <div class="dialog-head">
        <h2 id="user-title-{{ $mode }}">{{ $title }}</h2>
        @include('partials.close')
    </div>
    <form action="{{ route('pengguna.store') }}" method="post" class="dialog-body form-stack">
        @csrf
        @if($mode === 'edit')
            @method('PUT')
        @endif
        <label class="field">Nama lengkap<input name="name" required maxlength="100"></label>
        <label class="field">Nama pengguna<input name="username" required maxlength="50" autocapitalize="none" autocomplete="off"></label>
        <label class="field">Alamat email<input type="email" name="email" required></label>
        <label class="field">Peran
            <select name="role" required>
                <option value="bendahara">Bendahara</option>
                <option value="ketua_stasi">Ketua Stasi</option>
                <option value="admin">Administrator</option>
            </select>
        </label>
        @include('partials.password', [
            'name' => 'password', 'required' => $mode === 'create',
            'label' => $mode === 'create' ? 'Kata sandi' : 'Kata sandi baru (opsional)', 'placeholder' => 'Minimal 6 karakter'
        ])
        @include('partials.submit', ['submit' => 'Simpan pengguna'])
    </form>
</dialog>
@endforeach
@endsection
