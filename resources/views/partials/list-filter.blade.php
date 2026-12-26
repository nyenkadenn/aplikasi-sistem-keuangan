{{-- Pencarian dan jumlah baris per halaman. --}}
<form method="get" action="{{ $action }}" class="panel filters list-filter">
    @if(request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
    <label class="field search">Pencarian<input type="search" name="q" placeholder="{{ $placeholder }}" value="{{ request('q') }}"></label>
    <button class="btn"><svg class="icon"><use href="#i-Search"/></svg>Cari</button>
    <label class="field rows">Baris per halaman
        <select name="per_page" data-submit>
            @foreach([10, 25, 50] as $n)<option @selected($n === $perPage)>{{ $n }}</option>@endforeach
        </select>
    </label>
</form>
