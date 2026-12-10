import { get } from '../api';
import { categoryBadge, date, fillText, h, load, money, net } from '../ui';

const root = document.getElementById('adminGroup');
const $ = (id) => document.getElementById(id);
const request = get(`/admin/groups/${root.dataset.groupId}`).then(({ data }) => {
    fillText(root, { name: data.name, description: data.description });
    return data;
});
request.catch((err) => fillText(root, { name: err.message }));

load($('memberRows'), async () => (await request).members, (members) => members.map((m) => h('tr', {},
    h('td', {}, m.name, m.is_guest ? h('span', { class: 'badge text-bg-light border ms-1' }, 'Tamu') : null),
    h('td', { class: 'text-muted' }, m.email ?? '-'),
    h('td', {}, m.role))), 'Belum ada anggota.');

load($('balanceRows'), async () => (await request).balances, (rows) => rows.map((b) => h('tr', {},
    h('td', {}, b.name),
    h('td', { class: 'text-end text-nowrap' }, money(b.paid)),
    h('td', { class: 'text-end text-nowrap' }, money(b.share)),
    h('td', { class: 'text-end text-nowrap' }, net(b.net)))), 'Belum ada saldo.');

load($('expenseRows'), async () => (await request).expenses, (expenses) => expenses.map((e) => h('tr', {},
    h('td', { class: 'text-nowrap' }, date(e.expense_date)),
    h('td', {}, e.title),
    h('td', {}, categoryBadge(e.category)),
    h('td', {}, e.paid_by.name),
    h('td', { class: 'text-end text-nowrap' }, money(e.amount)))), 'Belum ada pengeluaran.');
