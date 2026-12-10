import { api, get } from '../api';
import { categoryBadge, confirmDelete, date, fillText, h, load, money, toast } from '../ui';

const root = document.getElementById('expense');
const groupPath = `/groups/${root.dataset.groupId}`;
const path = `${groupPath}/expenses/${root.dataset.expenseId}`;
const SPLIT_LABELS = { equal: 'Rata', exact: 'Nominal pasti', percentage: 'Persentase' };

load(document.getElementById('splitRows'), async () => {
    const { data: e } = await get(path);
    fillText(root, {
        title: e.title, amount: money(e.amount), expense_date: date(e.expense_date),
        paid_by: e.paid_by.name, split_type: SPLIT_LABELS[e.split_type], notes: e.notes || '-',
    });
    document.getElementById('category').replaceChildren(categoryBadge(e.category));
    document.getElementById('editButton').classList.toggle('d-none', !e.can.update);
    document.getElementById('deleteButton').classList.toggle('d-none', !e.can.delete);
    return e.splits;
}, (splits) => splits.map((s) => h('tr', {},
    h('td', {}, s.name),
    h('td', { class: 'text-end' }, s.percentage === null ? '-' : `${s.percentage}%`),
    h('td', { class: 'text-end' }, money(s.amount)),
)));

document.getElementById('deleteButton').addEventListener('click', async () => {
    if (!(await confirmDelete('Hapus pengeluaran ini?'))) return;
    try {
        await api('DELETE', path);
        location.href = groupPath;
    } catch (err) {
        toast(err.message, 'danger');
    }
});
