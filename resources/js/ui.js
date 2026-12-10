import { get } from './api';

// Helper DOM bersama. Data user selalu masuk lewat text node (aman dari XSS), tidak pernah innerHTML.
const rupiah = new Intl.NumberFormat('id-ID');

export const money = (n) => `${n < 0 ? '-' : ''}Rp${rupiah.format(Math.abs(n))}`;

/** 2026-12-03 -> 03/12/2026 */
export const date = (ymd) => ymd.split('-').reverse().join('/');

export const today = () => new Date().toLocaleDateString('en-CA');

export function h(tag, attrs = {}, ...children) {
    const el = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs ?? {})) {
        if (value == null || value === false) continue;
        if (key.startsWith('on')) el.addEventListener(key.slice(2), value);
        else if (key === 'class') el.className = value;
        else el.setAttribute(key, value === true ? '' : value);
    }
    el.append(...children.flat().filter((c) => c != null && c !== false).map((c) => (c instanceof Node ? c : String(c))));
    return el;
}

export const icon = (name) => h('i', { class: `bi bi-${name}`, 'aria-hidden': 'true' });

/** Saldo hijau (menerima) / merah (berutang). */
export const net = (n) => h('span', { class: n > 0 ? 'text-success fw-semibold' : n < 0 ? 'text-danger fw-semibold' : 'text-muted' }, money(n));

/** Isi elemen [data-field] di dalam root. */
export function fillText(root, values) {
    for (const [field, value] of Object.entries(values)) {
        const el = root.querySelector(`[data-field="${field}"]`);
        if (el) el.textContent = value ?? '';
    }
}

/** State loading / kosong / gagal untuk tbody (satu baris colspan) atau container biasa. */
export function status(target, kind, message) {
    const text = message ?? { loading: 'Memuat...', empty: 'Belum ada data.', error: 'Gagal memuat data.' }[kind];
    const content = h('div', { class: `text-center py-4 ${kind === 'error' ? 'text-danger' : 'text-muted'}`, role: kind === 'error' ? 'alert' : null },
        kind === 'loading' ? h('span', { class: 'spinner-border spinner-border-sm me-2', 'aria-hidden': 'true' }) : null, text);
    const node = target.tagName === 'TBODY'
        ? h('tr', {}, h('td', { colspan: target.closest('table').querySelectorAll('thead th').length }, content))
        : h('div', { class: 'col-12' }, content);
    target.replaceChildren(node);
}

/** Muat data ke target dengan state loading/kosong/gagal. render() mengembalikan daftar node. */
export async function load(target, fetcher, render, emptyText) {
    status(target, 'loading');
    try {
        const nodes = render(await fetcher());
        nodes.length ? target.replaceChildren(...nodes) : status(target, 'empty', emptyText);
    } catch (err) {
        status(target, 'error', err.message);
    }
}

export function toast(message, type = 'success') {
    const el = h('div', { class: `toast align-items-center text-bg-${type} border-0`, role: 'status', 'aria-live': 'polite', 'aria-atomic': 'true' },
        h('div', { class: 'd-flex' }, h('div', { class: 'toast-body' }, message),
            h('button', { type: 'button', class: 'btn-close btn-close-white me-2 m-auto', 'data-bs-dismiss': 'toast', 'aria-label': 'Tutup' })));
    document.getElementById('toastContainer').append(el);
    el.addEventListener('hidden.bs.toast', () => el.remove());
    window.bootstrap.Toast.getOrCreateInstance(el).show();
}

export const modal = (el) => window.bootstrap.Modal.getOrCreateInstance(el);

/** Modal konfirmasi hapus; resolve true jika user menekan Hapus. */
export function confirmDelete(message) {
    const el = document.getElementById('confirmModal');
    el.querySelector('[data-field="message"]').textContent = message;
    return new Promise((resolve) => {
        let confirmed = false;
        const ok = el.querySelector('[data-confirm]');
        const onOk = () => { confirmed = true; modal(el).hide(); };
        ok.addEventListener('click', onOk, { once: true });
        el.addEventListener('hidden.bs.modal', () => { ok.removeEventListener('click', onOk); resolve(confirmed); }, { once: true });
        modal(el).show();
    });
}

export function clearErrors(form) {
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('[data-error]').forEach((el) => el.remove());
}

/** 422: pesan di bawah field terkait (name atau data-field). Lainnya: toast. */
export function showErrors(form, err) {
    if (err.status !== 422) return toast(err.message, 'danger');
    for (const [field, messages] of Object.entries(err.errors)) {
        const input = form.querySelector(`[name="${field}"], [data-field="${field}"]`) ?? form.querySelector('[data-field="form"]');
        if (!input) {
            toast(messages[0], 'danger');
            continue;
        }
        input.classList.add('is-invalid');
        input.parentElement.append(h('div', { class: 'invalid-feedback d-block', 'data-error': true }, messages[0]));
    }
}

/** Submit form lewat JS: cegah submit ganda, tampilkan error, handler menerima isi form. */
export function onSubmit(form, handler) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors(form);
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            await handler(Object.fromEntries(new FormData(form)));
        } catch (err) {
            showErrors(form, err);
        } finally {
            button.disabled = false;
        }
    });
}

/** Isi field form dari objek; checkbox memakai boolean, radio dicentang sesuai nilai. */
export function fillForm(form, values) {
    clearErrors(form);
    for (const el of form.elements) {
        if (!el.name || !(el.name in values)) continue;
        if (el.type === 'checkbox') el.checked = Boolean(values[el.name]);
        else if (el.type === 'radio') el.checked = el.value === String(values[el.name]);
        else el.value = values[el.name] ?? '';
    }
}

/** Isi <select>; pilihan yang sedang aktif dipertahankan jika masih ada. */
export function options(select, items, placeholder) {
    const current = select.value;
    select.replaceChildren(...(placeholder ? [h('option', { value: '' }, placeholder)] : []),
        ...items.map((item) => h('option', { value: item.id }, item.name)));
    select.value = current;
    if (select.selectedIndex < 0) select.selectedIndex = 0;
}

/** Navigasi halaman sederhana dari meta paginator Laravel. */
export function pager(nav, meta, go) {
    nav.replaceChildren();
    if (!meta || meta.last_page <= 1) return;
    const item = (label, page, disabled, aria) => h('li', { class: `page-item${disabled ? ' disabled' : ''}` },
        h('button', { type: 'button', class: 'page-link', 'aria-label': aria, disabled, onclick: () => go(page) }, label));
    nav.append(h('ul', { class: 'pagination pagination-sm mb-0' },
        item('«', meta.current_page - 1, meta.current_page === 1, 'Sebelumnya'),
        h('li', { class: 'page-item disabled' }, h('span', { class: 'page-link' }, `${meta.current_page} / ${meta.last_page}`)),
        item('»', meta.current_page + 1, meta.current_page === meta.last_page, 'Berikutnya')));
}

export const categoryBadge = (c) => h('span', { class: 'badge rounded-pill', style: `background:${c.color}` }, c.icon ? icon(c.icon) : null, ` ${c.name}`);

/**
 * Daftar berhalaman dengan state loading/kosong/gagal. Jika `form` diberikan, isinya jadi filter
 * dan submit form memuat ulang dari halaman 1. Mengembalikan fungsi reload(page).
 */
export function paginated({ target, nav, path, form, render, empty, onData }) {
    let page = 1;
    async function reload(p = page) {
        page = p;
        status(target, 'loading');
        try {
            const res = await get(path, { ...(form ? Object.fromEntries(new FormData(form)) : {}), page });
            onData?.(res);
            res.data.length ? target.replaceChildren(...res.data.map(render)) : status(target, 'empty', empty);
            pager(nav, res.meta, reload);
        } catch (err) {
            status(target, 'error', err.message);
        }
    }
    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        reload(1);
    });
    return reload;
}
