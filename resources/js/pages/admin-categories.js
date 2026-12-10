import { api } from '../api';
import { categoryBadge, confirmDelete, fillForm, h, icon, modal, onSubmit, paginated, toast } from '../ui';

const $ = (id) => document.getElementById(id);
const form = $('categoryForm');

const reload = paginated({
    target: $('categoryRows'),
    nav: $('categoryPager'),
    form: $('categoryFilter'),
    path: '/admin/categories',
    empty: 'Kategori tidak ditemukan.',
    render: (c) => h('tr', {},
        h('td', {}, categoryBadge(c)),
        h('td', {}, h('code', {}, c.color)),
        h('td', {}, h('span', { class: `badge ${c.is_active ? 'text-bg-success' : 'text-bg-secondary'}` }, c.is_active ? 'Aktif' : 'Nonaktif')),
        h('td', { class: 'text-end' }, `${c.expense_count} transaksi`),
        h('td', { class: 'text-end text-nowrap' },
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary ms-1', title: 'Ubah', 'aria-label': `Ubah ${c.name}`, onclick: () => open(c) }, icon('pencil')),
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-danger ms-1', title: 'Hapus', 'aria-label': `Hapus ${c.name}`, onclick: () => remove(c) }, icon('trash')))),
});

function open(category) {
    form.dataset.id = category?.id ?? '';
    $('categoryLabel').textContent = category ? 'Ubah Kategori' : 'Tambah Kategori';
    fillForm(form, { name: '', icon: '', color: '#6c757d', is_active: true, ...category });
    modal($('category')).show();
}

async function remove(category) {
    if (!(await confirmDelete(`Hapus kategori ${category.name}?`))) return;
    try {
        await api('DELETE', `/admin/categories/${category.id}`);
        toast('Kategori berhasil dihapus.');
        reload();
    } catch (err) {
        toast(err.message, 'danger');
    }
}

$('addCategoryButton').addEventListener('click', () => open(null));

onSubmit(form, async (data) => {
    const body = { ...data, is_active: form.elements.is_active.checked };
    await (form.dataset.id ? api('PUT', `/admin/categories/${form.dataset.id}`, body) : api('POST', '/admin/categories', body));
    modal($('category')).hide();
    toast('Kategori berhasil disimpan.');
    reload();
});

reload();
