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
        if (btn.dataset.open) document.getElementById(btn.dataset.open).showModal();
        if (btn.dataset.edit) {
            const dialog = document.getElementById(btn.dataset.edit);
            const form = $('form', dialog);
            form.reset();
            form.action = btn.dataset.url;
            for (const [key,value] of Object.entries(JSON.parse(btn.dataset.fields))) {
                if (form.elements.namedItem(key)) form.elements.namedItem(key).value = value ?? '';
            }
            dialog.showModal();
        }
        if (btn.dataset.type) {
            const form = btn.form;
            if (btn.getAttribute('aria-pressed') === 'true') return;
            all('[data-type]', form).forEach(el => el.setAttribute('aria-pressed', String(el === btn)));
            all('[data-kind]', form).forEach(opt => opt.disabled = opt.hidden = opt.dataset.kind !== btn.dataset.type);
            form.elements.category_id.value = '';
            form.action = btn.dataset.url;
        }
    });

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
