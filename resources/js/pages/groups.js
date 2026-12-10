import { api } from '../api';
import { h, money, net, onSubmit, paginated } from '../ui';

const card = (g) => h('div', { class: 'col-md-6 col-lg-4' },
    h('a', { href: `/groups/${g.id}`, class: 'card h-100 border-0 shadow-sm text-decoration-none text-body' },
        h('div', { class: 'card-body' },
            h('div', { class: 'd-flex justify-content-between gap-2' },
                h('h2', { class: 'h6 mb-1' }, g.name),
                h('span', { class: `badge ${g.my_role === 'owner' ? 'text-bg-primary' : 'text-bg-secondary'}` }, g.my_role)),
            h('p', { class: 'text-muted small mb-2' }, g.description || 'Tanpa deskripsi'),
            h('div', { class: 'small' }, `${g.member_count} anggota · Total ${money(g.total_expense)}`),
            h('div', { class: 'small' }, 'Saldo saya: ', net(g.my_net)))));

paginated({
    target: document.getElementById('groupList'),
    nav: document.getElementById('groupPager'),
    form: document.getElementById('searchForm'),
    path: '/groups',
    render: card,
    empty: 'Belum ada grup yang cocok. Buat grup baru dengan tombol Buat Grup.',
})();

onSubmit(document.getElementById('createGroupForm'), async (data) => {
    const { data: group } = await api('POST', '/groups', data);
    location.href = `/groups/${group.id}`;
});
