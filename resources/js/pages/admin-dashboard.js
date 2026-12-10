import { get } from '../api';
import { renderCharts } from '../charts';
import { fillText, h, load, money, status } from '../ui';

const root = document.getElementById('adminDashboard');
const rows = document.getElementById('topGroupRows');

status(rows, 'loading');
get('/admin/dashboard').then(({ data }) => {
    fillText(root, {
        total_users: data.total_users, active_users: data.active_users, total_groups: data.total_groups,
        total_expenses: data.total_expenses, total_amount: money(data.total_amount),
    });
    renderCharts(root, data);
    load(rows, async () => data.top_groups, (groups) => groups.map((g) => h('tr', {},
        h('td', {}, h('a', { href: `/admin/groups/${g.id}` }, g.name)),
        h('td', { class: 'text-end' }, money(g.total)),
    )), 'Belum ada grup.');
}).catch((err) => {
    status(rows, 'error', err.message);
    root.querySelectorAll('[data-chart]').forEach((box) => status(box, 'error', err.message));
});
