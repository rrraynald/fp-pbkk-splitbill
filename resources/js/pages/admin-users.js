import { api } from '../api';
import { confirmDelete, date, fillForm, h, icon, modal, onSubmit, paginated, toast } from '../ui';

const $ = (id) => document.getElementById(id);
const form = $('userForm');
const password = form.elements.password;

const reload = paginated({
    target: $('userRows'),
    nav: $('userPager'),
    form: $('userFilter'),
    path: '/admin/users',
    empty: 'User tidak ditemukan.',
    render: (u) => h('tr', {},
        h('td', {}, u.name),
        h('td', {}, u.email),
        h('td', {}, h('span', { class: `badge ${u.role === 'admin' ? 'text-bg-dark' : 'text-bg-secondary'}` }, u.role)),
        h('td', {}, h('span', { class: `badge ${u.is_active ? 'text-bg-success' : 'text-bg-danger'}` }, u.is_active ? 'Aktif' : 'Nonaktif')),
        h('td', { class: 'text-end' }, u.group_count),
        h('td', { class: 'text-nowrap' }, date(u.created_at)),
        h('td', { class: 'text-end text-nowrap' },
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary ms-1', title: 'Ubah', 'aria-label': `Ubah ${u.name}`, onclick: () => open(u) }, icon('pencil')),
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-warning ms-1', title: u.is_active ? 'Nonaktifkan' : 'Aktifkan', 'aria-label': `${u.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${u.name}`, onclick: () => toggle(u) }, icon(u.is_active ? 'person-slash' : 'person-check')),
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-danger ms-1', title: 'Hapus', 'aria-label': `Hapus ${u.name}`, onclick: () => remove(u) }, icon('trash')))),
});

function open(user) {
    form.dataset.id = user?.id ?? '';
    $('userLabel').textContent = user ? 'Ubah User' : 'Tambah User';
    // Password wajib saat tambah, opsional saat ubah.
    password.required = !user;
    password.placeholder = user ? 'Kosongkan jika tidak diubah' : '';
    fillForm(form, { name: '', email: '', password: '', role: 'user', is_active: true, ...user });
    modal($('user')).show();
}

async function toggle(user) {
    try {
        await api('PUT', `/admin/users/${user.id}`, { name: user.name, email: user.email, role: user.role, is_active: !user.is_active });
        toast(user.is_active ? 'User dinonaktifkan.' : 'User diaktifkan.');
        reload();
    } catch (err) {
        toast(err.message, 'danger');
    }
}

async function remove(user) {
    if (!(await confirmDelete(`Hapus user ${user.name}?`))) return;
    try {
        await api('DELETE', `/admin/users/${user.id}`);
        toast('User berhasil dihapus.');
        reload();
    } catch (err) {
        toast(err.message, 'danger');
    }
}

$('addUserButton').addEventListener('click', () => open(null));

onSubmit(form, async (data) => {
    const body = { ...data, is_active: form.elements.is_active.checked };
    await (form.dataset.id ? api('PUT', `/admin/users/${form.dataset.id}`, body) : api('POST', '/admin/users', body));
    modal($('user')).hide();
    toast('User berhasil disimpan.');
    reload();
});

reload();
