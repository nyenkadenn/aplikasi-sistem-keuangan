@foreach(['success', 'error'] as $status)
    @if(session($status))
    <div class="notice {{ $status }}" role="status">
        <svg class="icon"><use href="#i-{{ $status === 'success' ? 'CircleCheck' : 'CircleAlert' }}"/></svg>
        <span>{{ session($status) }}</span>
        <button type="button" class="icon-btn" aria-label="Tutup pesan" data-dismiss><svg class="icon"><use href="#i-X"/></svg></button>
    </div>
    @endif
@endforeach
@if($errors->any())
    <div class="notice error" role="alert" id="form-notice">
        <svg class="icon"><use href="#i-CircleAlert"/></svg>
        <span>{{ $errors->first() }}</span>
        <button type="button" class="icon-btn" aria-label="Tutup pesan" data-dismiss><svg class="icon"><use href="#i-X"/></svg></button>
    </div>
    @php
        $gagal = [
            'errors' => collect($errors->messages())->map(fn ($pesan) => $pesan[0]),
            'old' => collect(old())->except('_token', '_method')->filter(fn ($isi) => is_scalar($isi)),
        ];
    @endphp
    {{-- Dibaca app.js: buka lagi formulir yang gagal, isi ulang, dan taruh pesan di kolomnya. --}}
    <script type="application/json" id="form-failed">@json($gagal)</script>
@endif
