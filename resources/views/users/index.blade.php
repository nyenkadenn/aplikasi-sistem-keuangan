@extends('layouts.app')
@section('page_title', 'Kelola Pengguna Sistem')
@section('page_actions')
    <button class="btn primary" data-open="user-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah Pengguna</button>
@endsection
@section('content')
<div class="stack">
@include('partials.list-filter', ['action' => route('pengguna.index'), 'placeholder' => 'Cari nama atau username'])
<section class="panel records">
    <div class="panel-head">
        <h2>Daftar pengguna</h2>
        <span class="count">{{ $users->total() }} akun</span>
    </div>
    <div class="table-scroll">
        <table class="responsive tags ledger">
            <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Edit</th><th>Hapus</th></tr></thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td class="lead"><div class="row-title"><span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><span><strong>{{ $u->name }}</strong><small>{{ $u->email }}</small></span></div></td>
                    <td data-label="Username">{{ $u->username }}</td>
                    <td data-label="Peran"><span class="badge">{{ $u->role === 'admin' ? 'Administrator' : ucwords(str_replace('_', ' ', $u->role)) }}</span></td>
                    <td class="manage" colspan="2">
                        @include('partials.controls', [
                            'label' => $u->name, 'modal' => 'user-edit', 'fields' => $u->only(['name','username','role','email']),
                            'update' => route('pengguna.update', $u->id), 'destroy' => $u->id === auth()->id() ? null : route('pengguna.destroy', $u->id),
                            'warning' => 'Hapus akun '.$u->name.'? Riwayat unggahan akun ini juga akan terhapus.',
                        ])
                    </td>
                </tr>
                @empty
                    <tr><td colspan="5" class="empty">Tidak ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['items' => $users])
</section>
</div>
@foreach(['create' => 'Tambah pengguna', 'edit' => 'Edit pengguna'] as $mode => $title)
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
        <label class="field">Username<input name="username" required maxlength="50" autocapitalize="none" autocomplete="off"></label>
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
