import { get } from '../api';
import { renderCharts } from '../charts';
import { date, fillText, h, load, money, status } from '../ui';

const root = document.getElementById('dashboard');
const rows = document.getElementById('recentRows');

status(rows, 'loading');
get('/dashboard').then(({ data }) => {
    fillText(root, {
        group_count: data.group_count,
        total_to_receive: money(data.total_to_receive),
        total_to_pay: money(data.total_to_pay),
        total_my_share: money(data.total_my_share),
    });
    renderCharts(root, data);
    load(rows, async () => data.recent_expenses, (list) => list.map((e) => h('tr', {},
        h('td', {}, date(e.expense_date)),
        h('td', {}, h('a', { href: `/groups/${e.group_id}/expenses/${e.id}` }, e.title)),
        h('td', {}, h('a', { href: `/groups/${e.group_id}`, class: 'text-muted' }, e.group_name)),
        h('td', { class: 'text-end' }, money(e.amount)),
    )), 'Belum ada pengeluaran. Buat grup lalu catat pengeluaran pertama.');
}).catch((err) => {
    status(rows, 'error', err.message);
    root.querySelectorAll('[data-chart]').forEach((box) => status(box, 'error', err.message));
});
