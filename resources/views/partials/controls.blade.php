<div class="row-actions">
    <button type="button" class="text-btn edit" data-edit="{{ $modal }}" data-url="{{ $update }}" data-fields="{{ json_encode($fields) }}" aria-label="Edit {{ $label }}">Edit</button>
    @if($destroy)
    <form method="post" action="{{ $destroy }}" data-confirm="{{ $warning }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-btn delete" aria-label="Hapus {{ $label }}">Hapus</button>
    </form>
    @endif
</div>
