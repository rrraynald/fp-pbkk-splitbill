import { api, get } from '../api';
import { fillForm, h, money, onSubmit, options, toast, today } from '../ui';

const form = document.getElementById('expenseForm');
const { groupId, expenseId } = form.dataset;
const base = `/groups/${groupId}`;
const summary = document.getElementById('previewSummary');
const HEADINGS = { equal: '-', exact: 'Nominal (Rp)', percentage: 'Persen (%)' };
let participants = [];

const splitType = () => form.elements.split_type.value;
const valueKey = (type) => (type === 'exact' ? 'amount' : 'percentage');

function buildRows(members, splits) {
    participants = members.map((m) => {
        const split = splits?.find((s) => s.member_id === m.id);
        const check = h('input', { type: 'checkbox', class: 'form-check-input', checked: splits ? Boolean(split) : true, 'aria-label': `Ikutkan ${m.name}` });
        const input = h('input', { type: 'number', class: 'form-control form-control-sm', 'aria-label': `Nilai untuk ${m.name}`, value: split ? (split.percentage ?? split.amount) : null });
        const preview = h('td', { class: 'text-end text-nowrap' }, '-');
        document.getElementById('participantRows').append(h('tr', {}, h('td', {}, check), h('td', {}, m.name), h('td', {}, input), preview));
        return { id: m.id, check, input, preview };
    });
}

/** Pratinjau meniru SplitCalculator: floor lalu sisa Rp1 per orang dari member_id terkecil. */
function update() {
    const type = splitType();
    const amount = parseInt(form.elements.amount.value, 10) || 0;
    document.getElementById('valueHead').textContent = HEADINGS[type];
    const chosen = participants.filter((p) => p.check.checked);

    for (const p of participants) {
        Object.assign(p.input, { hidden: type === 'equal', disabled: type === 'equal' || !p.check.checked, required: p.check.checked && type !== 'equal', min: type === 'percentage' ? '0.01' : '1', step: type === 'percentage' ? '0.01' : '1' });
    }

    const shares = new Map(chosen.map((p) => [p.id, {
        equal: () => Math.floor(amount / chosen.length),
        exact: () => parseInt(p.input.value, 10) || 0,
        percentage: () => Math.floor((amount * Math.round((parseFloat(p.input.value) || 0) * 100)) / 10000),
    }[type]()]));
    const totalBp = chosen.reduce((sum, p) => sum + Math.round((parseFloat(p.input.value) || 0) * 100), 0);
    if (type === 'equal' || (type === 'percentage' && totalBp === 10000)) {
        let remainder = amount - [...shares.values()].reduce((a, b) => a + b, 0);
        for (const p of chosen) {
            if (remainder-- <= 0) break;
            shares.set(p.id, shares.get(p.id) + 1);
        }
    }
    participants.forEach((p) => { p.preview.textContent = shares.has(p.id) ? money(shares.get(p.id)) : '-'; });

    const total = [...shares.values()].reduce((a, b) => a + b, 0);
    let message = `${chosen.length} peserta, total bagian ${money(total)} dari ${money(amount)}.`;
    let valid = chosen.length > 0;
    if (type === 'equal' && amount < chosen.length) [message, valid] = ['Nominal minimal sama dengan jumlah peserta.', false];
    if (type === 'exact' && total !== amount) [message, valid] = [`Total nominal peserta ${money(total)}, harus ${money(amount)}.`, false];
    if (type === 'percentage' && totalBp !== 10000) [message, valid] = [`Total persentase ${totalBp / 100}%, harus tepat 100%.`, false];
    if (!chosen.length) message = 'Pilih minimal 1 peserta.';
    summary.textContent = message;
    summary.className = `small mb-3 ${valid ? 'text-muted' : 'text-danger'}`;
}

form.addEventListener('input', update);
form.addEventListener('change', update);

onSubmit(form, async (data) => {
    const type = data.split_type;
    const chosen = participants.filter((p) => p.check.checked);
    participants.forEach((p) => delete p.input.dataset.field);
    chosen.forEach((p, i) => { p.input.dataset.field = `participants.${i}.${valueKey(type)}`; });

    const body = {
        ...data,
        participants: chosen.map((p) => (type === 'equal' ? { member_id: p.id } : { member_id: p.id, [valueKey(type)]: p.input.value })),
    };
    const { data: expense } = expenseId
        ? await api('PUT', `${base}/expenses/${expenseId}`, body)
        : await api('POST', `${base}/expenses`, body);
    location.href = `${base}/expenses/${expense.id}`;
});

Promise.all([get(base), get('/categories'), expenseId ? get(`${base}/expenses/${expenseId}`) : null])
    .then(([{ data: group }, { data: categories }, expense]) => {
        const e = expense?.data;
        // Kategori lama yang sudah dinonaktifkan tetap bisa dipakai saat mengubah.
        if (e && !categories.some((c) => c.id === e.category.id)) categories.push(e.category);
        options(form.elements.category_id, categories, 'Pilih kategori');
        options(form.elements.paid_by_member_id, group.members, 'Pilih pembayar');
        buildRows(group.members, e?.splits);
        fillForm(form, e
            ? { ...e, category_id: e.category.id, paid_by_member_id: e.paid_by.id }
            : { expense_date: today(), paid_by_member_id: group.my_member_id, split_type: 'equal' });
        update();
    })
    .catch((err) => toast(err.message, 'danger'));
