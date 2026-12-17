<label class="field">
    <span>{{ $label }}</span>
    <span class="password-box">
        <input type="password" name="{{ $name }}" autocomplete="{{ $autocomplete ?? 'new-password' }}"
               @if(($autocomplete ?? '') !== 'current-password') minlength="6" @endif
               @if($required ?? true) required @endif placeholder="{{ $placeholder ?? 'Masukkan kata sandi' }}">
        <button class="icon-btn" type="button" data-reveal aria-label="Tampilkan kata sandi" aria-pressed="false">
            <svg class="icon"><use href="#i-Eye"/></svg>
        </button>
    </span>
</label>
