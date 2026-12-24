{{-- Hitungan buku kas: suku-suku di kiri, hasil di kanan. $terms = [[label, nominal, tanda, kelas, catatan]] --}}
<section class="neraca panel" aria-label="{{ $title }}">
    @foreach($terms as [$label, $amount, $sign, $tone, $note])
    <div class="term {{ $tone }}">
        @if($sign)<i class="sign">{{ $sign }}</i>@endif
        <span>{{ $label }}@if($note)<small>{{ $note }}</small>@endif</span>
        <strong data-money>{{ $amount < 0 ? '−' : '' }}Rp {{ number_format(abs($amount), 0, ',', '.') }}</strong>
    </div>
    @endforeach
    <div class="result {{ ($art ?? false) ? 'art' : '' }}">
        <i class="sign">=</i>
        <span>{{ $result[0] }}
            @if($art ?? false)
            <button type="button" id="hide-amounts" aria-label="Sembunyikan nominal" title="Sembunyikan nominal" aria-pressed="false" class="icon-btn"><svg class="icon"><use href="#i-Eye"/></svg></button>
            @endif
        </span>
        <strong data-money>{{ $result[1] < 0 ? '−' : '' }}Rp {{ number_format(abs($result[1]), 0, ',', '.') }}</strong>
    </div>
</section>
