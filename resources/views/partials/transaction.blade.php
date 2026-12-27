@php
    $quick = $quick ?? false;
    $kind = $quick ? 'pemasukan' : $type;
    $formKey = $editing ? 'transaction-edit' : 'transaction-create';
@endphp
<dialog id="{{ $formKey }}" aria-labelledby="{{ $formKey }}-heading">
    <div class="dialog-head">
        <h2 id="{{ $formKey }}-heading">{{ $quick ? 'Catat transaksi' : (($editing ? 'Edit ' : 'Tambah ').$kind) }}</h2>
        @include('partials.close')
    </div>
    <form class="dialog-body form-stack" method="post" action="{{ route('transactions.store', $kind) }}" enctype="multipart/form-data">
        @csrf
        @if($editing)
            @method('PUT')
        @endif
        @if($quick)
            <div class="kind-picker" role="group" aria-label="Jenis transaksi">
                @foreach(['pemasukan', 'pengeluaran'] as $choice)
                <button type="button" class="{{ $choice }}" data-type="{{ $choice }}" data-url="{{ route('transactions.store', $choice) }}" aria-pressed="{{ $choice === $kind ? 'true' : 'false' }}">
                    <svg class="icon"><use href="#i-{{ $choice === 'pemasukan' ? 'ArrowDownLeft' : 'ArrowUpRight' }}"/></svg>{{ ucfirst($choice) }}
                </button>
                @endforeach
            </div>
        @endif
        <label class="field">Tanggal transaksi<input type="date" name="transaction_date" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Kategori
            <select name="category_id" required>
                <option value="">Pilih kategori</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" data-kind="{{ $cat->type }}" @if($cat->type !== $kind) hidden disabled @endif>{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Nominal (Rp)<input name="amount" inputmode="numeric" autocomplete="off" data-rupiah placeholder="Contoh 250.000" required></label>
        <label class="field">Keterangan<textarea name="description" rows="2" required maxlength="255" placeholder="Tuliskan keperluan transaksi"></textarea></label>
        <div class="field-pair">
            <div><label class="field">Bidang (opsional)<input name="bidang" maxlength="50" list="{{ $formKey }}-bidang" placeholder="Contoh Liturgi" autocomplete="off"></label></div>
            <div><label class="field">Nomor bukti (opsional)<input name="bukti" maxlength="50" placeholder="Contoh 075" autocomplete="off"></label></div>
        </div>
        <datalist id="{{ $formKey }}-bidang">
            @foreach(['Bendahara', 'Liturgi', 'Sarpras', 'OMK'] as $bidang)<option value="{{ $bidang }}">@endforeach
        </datalist>
        <label class="field">Bukti transaksi (opsional)
            <input name="proof_file" type="file" accept=".jpg,.jpeg,.png,.pdf">
            <small>JPG, PNG, atau PDF hingga 2 MB.{{ $editing ? ' Kosongkan bila tidak ingin mengganti bukti.' : '' }}</small>
        </label>
        @include('partials.submit', ['submit' => $editing ? 'Simpan perubahan' : 'Simpan transaksi'])
    </form>
</dialog>
