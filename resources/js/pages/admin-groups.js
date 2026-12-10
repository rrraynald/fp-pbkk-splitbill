import { date, h, money, paginated } from '../ui';

paginated({
    target: document.getElementById('groupRows'),
    nav: document.getElementById('groupPager'),
    form: document.getElementById('groupFilter'),
    path: '/admin/groups',
    empty: 'Grup tidak ditemukan.',
    render: (g) => h('tr', {},
        h('td', {}, h('a', { href: `/admin/groups/${g.id}` }, g.name)),
        h('td', {}, g.owner ?? '-'),
        h('td', { class: 'text-end' }, g.member_count),
        h('td', { class: 'text-end text-nowrap' }, money(g.total_expense)),
        h('td', { class: 'text-nowrap' }, date(g.created_at))),
})();
