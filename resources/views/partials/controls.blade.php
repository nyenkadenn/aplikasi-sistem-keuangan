{{-- $text: tombol bertulisan Edit dan Hapus, bukan ikon. --}}
@php $text = $text ?? false; @endphp
<div class="row-actions">
    <button type="button" class="{{ $text ? 'text-btn edit' : 'icon-btn' }}" data-edit="{{ $modal }}" data-url="{{ $update }}" data-fields="{{ json_encode($fields) }}" title="{{ $text ? 'Edit' : 'Ubah' }}" aria-label="{{ $text ? 'Edit' : 'Ubah' }} {{ $label }}">
        @if($text) Edit @else<svg class="icon"><use href="#i-Pencil"/></svg>@endif
    </button>
    @if($destroy)
    <form method="post" action="{{ $destroy }}" data-confirm="{{ $warning }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $text ? 'text-btn delete' : 'icon-btn red' }}" title="Hapus" aria-label="Hapus {{ $label }}">@if($text) Hapus @else<svg class="icon"><use href="#i-Trash2"/></svg>@endif</button>
    </form>
    @endif
</div>
