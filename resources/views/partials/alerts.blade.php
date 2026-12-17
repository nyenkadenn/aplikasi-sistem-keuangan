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
    <div class="notice error" role="alert">
        <svg class="icon"><use href="#i-CircleAlert"/></svg>
        <span>{{ $errors->first() }}</span>
        <button type="button" class="icon-btn" aria-label="Tutup pesan" data-dismiss><svg class="icon"><use href="#i-X"/></svg></button>
    </div>
@endif
