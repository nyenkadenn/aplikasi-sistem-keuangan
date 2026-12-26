<div class="quick-period" role="group" aria-labelledby="filter-cepat" data-quick>
    <span id="filter-cepat">Filter cepat</span>
    <select aria-label="Hari" data-part="day" @disabled(!$pilihan['bulan'])>
        <option value="">Hari</option>
        @for($i = 1; $i <= $pilihan['jumlah_hari']; $i++)<option @selected($pilihan['hari'] === $i)>{{ $i }}</option>@endfor
    </select>
    <select aria-label="Bulan" data-part="month">
        <option value="">Bulan</option>
        @for($i = 1; $i <= 12; $i++)<option value="{{ $i }}" @selected($pilihan['bulan'] === $i)>{{ \Carbon\Carbon::create(2000, $i)->translatedFormat('F') }}</option>@endfor
    </select>
    <select aria-label="Tahun" data-part="year">
        <option value="">Tahun</option>
        @foreach($pilihan['daftar_tahun'] as $y)<option @selected($pilihan['tahun'] === $y)>{{ $y }}</option>@endforeach
    </select>
</div>
