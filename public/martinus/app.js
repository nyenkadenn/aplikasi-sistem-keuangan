(() => {
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];
    const shell = $('.shell');
    const mobile = window.matchMedia('(max-width: 960px)');
    if (shell) {
        const toggle = $('.nav-toggle');
        const side = $('#sidebar');
        const update = open => {
            const small = mobile.matches;
            shell.classList.toggle('drawer', small && open);
            document.body.classList.toggle('locked', small && open);
            $('.work').inert = small && open;
            side.inert = small && !open;
            toggle.setAttribute('aria-expanded', small ? String(open) : String(!shell.classList.contains('folded')));
            if (small && open) $('.nav-close').focus();
        };
        const close = () => { update(false); toggle.focus(); };
        toggle.addEventListener('click', () => {
            if (!mobile.matches) shell.classList.toggle('folded');
            update(true);
        });
        all('[data-nav-close]').forEach(el => el.addEventListener('click', close));
        mobile.addEventListener('change', () => update(false));
        update(false);
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                if (shell.classList.contains('drawer')) close();
                all('[data-menu][open]').forEach(el => { el.open = false; $('summary', el).focus(); });
            }
            if (e.key === 'Tab' && shell.classList.contains('drawer')) {
                const nodes = all('a,button', side).filter(el => el.getClientRects().length);
                const last = nodes[nodes.length - 1];
                if (e.shiftKey && document.activeElement === nodes[0]) { last.focus(); e.preventDefault(); }
                else if (!e.shiftKey && document.activeElement === last) { nodes[0].focus(); e.preventDefault(); }
            }
        });
    }
    // Nominal ditulis dengan titik ribuan, misalnya 250.000. Koma hanya untuk sen, paling banyak dua angka.
    const rupiah = text => {
        let [whole, ...rest] = text.replace(/[^\d,]/g, '').split(',');
        let cents = rest.join('');
        const comma = rest.length && cents.length <= 2;
        if (!comma) whole += cents;
        whole = whole.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+$)/g, '.');
        return comma ? whole + ',' + cents : whole;
    };
    // Isi dari server memakai titik sebagai tanda sen, misalnya 250000.00.
    const setRupiah = input => { input.value = rupiah(input.value.replace(/^(\d+)\.(\d{1,2})$/, (_, a, b) => +b ? a + ',' + b : a)); };
    all('[data-rupiah]').forEach(setRupiah);
    document.addEventListener('input', e => {
        const input = e.target;
        if (!input.matches('[data-rupiah]')) return;
        const count = s => s.replace(/\./g, '').length;
        const after = count(input.value.slice(input.selectionEnd));
        input.value = rupiah(input.value);
        let at = input.value.length;
        while (at > 0 && count(input.value.slice(at)) < after) at--;
        input.setSelectionRange(at, at);
    });
    // Mulai di isian pertama, bukan di tombol Tutup.
    const openDialog = dialog => {
        dialog.showModal();
        $('form :is(button,select,input:not([type=hidden]))', dialog)?.focus();
    };

    // Pesan per kolom. Tampil di bawah kolom dan hilang saat isinya diperbaiki.
    const clearNote = input => {
        const note = input.id && document.getElementById(input.id + '-note');
        if (!note) return;
        note.remove();
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
    };
    const clearNotes = form => [...form.elements].forEach(clearNote);
    const addNote = (input, text, isError) => {
        const form = input.form;
        input.id = input.id || (form.closest('dialog')?.id || 'form' + [...document.forms].indexOf(form)) + '-' + input.name;
        clearNote(input);
        const note = document.createElement('p');
        note.id = input.id + '-note';
        note.className = 'field-note' + (isError ? ' error' : '');
        note.textContent = text;
        input.closest('.field').after(note);
        input.setAttribute('aria-describedby', note.id);
        if (isError) input.setAttribute('aria-invalid', 'true');
    };
    ['input', 'change'].forEach(type => document.addEventListener(type, e => {
        if (e.target.form) clearNote(e.target);
    }));

    document.addEventListener('click', e => {
        all('[data-menu][open]').forEach(el => { if (!el.contains(e.target)) el.open = false; });
        const btn = e.target.closest('button');
        if (!btn) return;
        if (btn.hasAttribute('data-reveal')) {
            const inp = $('input', btn.parentElement);
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            $('use', btn).setAttribute('href', show ? '#i-EyeOff' : '#i-Eye');
        }
        if (btn.hasAttribute('data-fold')) btn.setAttribute('aria-expanded', String(btn.closest('.foldable').classList.toggle('open')));
        if (btn.hasAttribute('data-dismiss')) btn.closest('.notice').remove();
        if (btn.hasAttribute('data-close')) btn.closest('dialog').close('cancel');
        if (btn.dataset.open) openDialog(document.getElementById(btn.dataset.open));
        if (btn.dataset.edit) {
            const dialog = document.getElementById(btn.dataset.edit);
            const form = $('form', dialog);
            form.reset();
            clearNotes(form);
            form.action = btn.dataset.url;
            for (const [key,value] of Object.entries(JSON.parse(btn.dataset.fields))) {
                if (form.elements.namedItem(key)) form.elements.namedItem(key).value = value ?? '';
            }
            all('[data-rupiah]', form).forEach(setRupiah);
            openDialog(dialog);
        }
        if (btn.dataset.type) {
            const form = btn.form;
            if (btn.getAttribute('aria-pressed') === 'true') return;
            all('[data-type]', form).forEach(el => el.setAttribute('aria-pressed', String(el === btn)));
            all('[data-kind]', form).forEach(opt => opt.disabled = opt.hidden = opt.dataset.kind !== btn.dataset.type);
            form.elements.category_id.value = '';
            clearNote(form.elements.category_id);
            form.action = btn.dataset.url;
        }
    });

    // Catat formulir mana yang dikirim, agar dapat dibuka lagi bila ditolak server.
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.matches('form.form-stack[method="post"]')) return;
        const retype = [...form.elements].filter(el => ['file', 'password'].includes(el.type) && el.value).map(el => el.name);
        const values = {_form: form.closest('dialog')?.id || '', _url: form.getAttribute('action'), _retype: retype.join()};
        for (const [name, value] of Object.entries(values)) {
            let field = form.elements.namedItem(name);
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = name;
                form.append(field);
            }
            field.value = value;
        }
    });

    const failed = $('#form-failed');
    if (failed) {
        const {errors, old} = JSON.parse(failed.textContent);
        const dialog = old._form ? document.getElementById(old._form) : null;
        let form = null;
        if (dialog) {
            // Alamat hanya diambil dari tombol yang ada di halaman ini.
            const edit = all('[data-edit]').find(el => el.dataset.edit === dialog.id && el.dataset.url === old._url);
            const kind = all('[data-type]', dialog).find(el => el.dataset.url === old._url);
            if (edit) edit.click();
            else if (kind) kind.click();
            if (edit || $('form', dialog).getAttribute('action') === old._url) form = $('form', dialog);
            if (form && !dialog.open) dialog.showModal();
        } else if (old._url) {
            form = all('form.form-stack').find(el => el.getAttribute('action') === old._url) || null;
        }
        if (form) {
            const inputs = [...form.elements].filter(el => el.name && el.type !== 'hidden');
            const retype = (old._retype || '').split(',');
            inputs.forEach(el => {
                const secret = ['file', 'password'].includes(el.type);
                if (!secret && !el.disabled) el.value = old[el.name] ?? '';
                if (el.matches('[data-rupiah]')) setRupiah(el);
                if (errors[el.name]) addNote(el, errors[el.name], true);
                else if (retype.includes(el.name)) addNote(el, el.type === 'file' ? 'Pilih ulang file ini.' : 'Ketik ulang kata sandi ini.', false);
            });
            const names = inputs.map(el => el.name);
            if (Object.keys(errors).every(name => names.includes(name))) $('#form-notice').remove();
            inputs.find(el => errors[el.name])?.focus();
        }
    }

    const confirm = $('#confirm');
    if (confirm) all('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (form.dataset.approved) { delete form.dataset.approved; return; }
            event.preventDefault();
            $('#confirm-title').textContent = form.dataset.title || 'Hapus data?';
            $('#confirm-text').textContent = form.dataset.confirm;
            const ok = $('button[value="yes"]', confirm);
            ok.textContent = form.dataset.action || 'Hapus';
            ok.className = 'btn ' + (form.dataset.action ? 'primary' : 'danger');
            confirm.returnValue = '';
            confirm.addEventListener('close', () => {
                if (confirm.returnValue !== 'yes') return;
                form.dataset.approved = 'yes';
                form.requestSubmit();
            }, {once:true});
            confirm.showModal();
        });
    });

    $('[data-submit]')?.addEventListener('change', e => e.target.form.submit());

    // Isian yang belum disimpan tidak hilang diam-diam saat pindah halaman.
    const guard = $('form[data-guard]');
    if (guard) {
        let dirty = false;
        guard.addEventListener('input', () => { dirty = true; });
        guard.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
    }

    const quick = $('[data-quick]');
    if (quick) {
        quick.addEventListener('change', e => {
            const part = name => $(`[data-part=${name}]`, quick);
            if (e.target !== part('day')) part('day').value = '';
            if (e.target === part('year') && !part('year').value) part('month').value = '';
            const year = part('year').value || (part('month').value && String(new Date().getFullYear()));
            const month = part('month').value;
            const day = part('day').value;
            const date = (m, d) => [year.padStart(4, '0'), String(m).padStart(2, '0'), String(d).padStart(2, '0')].join('-');
            const form = quick.closest('form');
            form.elements.start_date.value = year && date(month || 1, day || 1);
            form.elements.end_date.value = year && date(month || 12, day || new Date(year, month || 12, 0).getDate());
            form.submit();
        });
    }
    all('[data-dates]').forEach(form => {
        const start = form.elements.start_date;
        const end = form.elements.end_date;
        const sync = () => {
            end.setCustomValidity(start.value && end.value && end.value < start.value
                ? 'Tanggal akhir harus sama atau setelah tanggal awal.' : '');
        };
        form.addEventListener('input', sync);
        sync();
    });
})();
