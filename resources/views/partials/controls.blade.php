<div class="row-actions">
    <button type="button" class="icon-btn" data-edit="{{ $modal }}" data-url="{{ $update }}" data-fields="{{ json_encode($fields) }}" title="Ubah" aria-label="Ubah {{ $label }}">
        <svg class="icon"><use href="#i-Pencil"/></svg>
    </button>
    @if($destroy)
    <form method="post" action="{{ $destroy }}" data-confirm="{{ $warning }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="icon-btn red" title="Hapus" aria-label="Hapus {{ $label }}"><svg class="icon"><use href="#i-Trash2"/></svg></button>
    </form>
    @endif
</div>
