import { api, get } from '../api';
import {
    categoryBadge, confirmDelete, date, fillForm, fillText, h, icon, load, modal, money, net, onSubmit, options, paginated, status, toast, today,
} from '../ui';

const root = document.getElementById('group');
const base = `/groups/${root.dataset.groupId}`;
const $ = (id) => document.getElementById(id);
const filter = $('expenseFilter');
const memberForm = $('memberForm');
const memberType = $('memberType');
const memberInput = $('memberInput');
const editGroupForm = $('editGroupForm');
const editMemberForm = $('editMemberForm');
const settlementForm = $('settlementForm');
let group;

const isOwner = () => group.my_role === 'owner';
const button = (label, iconName, tone, onclick) => h('button', { type: 'button', class: `btn btn-sm btn-outline-${tone} ms-1`, onclick, 'aria-label': label, title: label }, icon(iconName));

async function remove(message, path, done) {
    if (!(await confirmDelete(message))) return;
    try {
        await api('DELETE', path);
        toast('Data berhasil dihapus.');
        done();
    } catch (err) {
        toast(err.message, 'danger');
    }
}

async function loadGroup() {
    ({ data: group } = await get(base));
    fillText(root, { name: group.name, description: group.description, my_role: group.my_role });
    document.title = `${group.name} · SplitBill`;
    $('ownerActions').classList.toggle('d-none', !isOwner());
    memberForm.classList.toggle('d-none', !isOwner());
    options(filter.elements.paid_by, group.members, 'Semua pembayar');
    options(settlementForm.elements.from_member_id, group.members);
    options(settlementForm.elements.to_member_id, group.members);
}

// Tab Pengeluaran
const loadExpenses = paginated({
    target: $('expenseRows'),
    nav: $('expensePager'),
    form: filter,
    path: `${base}/expenses`,
    onData: (res) => fillText(root, { expense_total: money(res.total_amount) }),
    empty: 'Belum ada pengeluaran yang cocok.',
    render: (e) => h('tr', {},
        h('td', { class: 'text-nowrap' }, date(e.expense_date)),
        h('td', {}, h('a', { href: `${base}/expenses/${e.id}` }, e.title), h('div', { class: 'small text-muted' }, `${e.participant_count} peserta`)),
        h('td', {}, categoryBadge(e.category)),
        h('td', {}, e.paid_by.name),
        h('td', { class: 'text-end text-nowrap' }, money(e.amount))),
});

// Tab Anggota
const loadMembers = () => load($('memberRows'), async () => (await get(`${base}/members`)).data, (members) => members.map((m) => h('tr', {},
    h('td', {}, m.name, m.is_guest ? h('span', { class: 'badge text-bg-light border ms-1' }, 'Tamu') : null),
    h('td', { class: 'text-muted' }, m.email ?? '-'),
    h('td', {}, m.role),
    h('td', { class: 'text-end text-nowrap' }, net(m.net)),
    h('td', { class: 'text-end text-nowrap' },
        isOwner() && m.is_guest ? button('Ubah nama tamu', 'pencil', 'secondary', () => {
            fillForm(editMemberForm, { name: m.name });
            editMemberForm.dataset.id = m.id;
            modal($('editMember')).show();
        }) : null,
        isOwner() && m.role !== 'owner' ? button('Hapus anggota', 'trash', 'danger',
            () => remove(`Hapus ${m.name} dari grup?`, `${base}/members/${m.id}`, refresh)) : null),
)), 'Belum ada anggota.');

memberType.addEventListener('change', () => {
    const guest = memberType.value === 'name';
    Object.assign(memberInput, { name: guest ? 'name' : 'email', type: guest ? 'text' : 'email', placeholder: guest ? 'Nama tamu' : 'Email user terdaftar', maxLength: guest ? 100 : 150 });
});

onSubmit(memberForm, async (data) => {
    await api('POST', `${base}/members`, data);
    memberForm.reset();
    memberType.dispatchEvent(new Event('change'));
    toast('Anggota berhasil ditambahkan.');
    refresh();
});

onSubmit(editMemberForm, async (data) => {
    await api('PUT', `${base}/members/${editMemberForm.dataset.id}`, data);
    modal($('editMember')).hide();
    toast('Nama tamu berhasil diubah.');
    refresh();
});

// Tab Saldo
function openSettlement(suggestion) {
    fillForm(settlementForm, {
        from_member_id: suggestion?.from.id ?? '', to_member_id: suggestion?.to.id ?? '',
        amount: suggestion?.amount ?? '', paid_at: today(), note: '',
    });
    modal($('settlement')).show();
}

async function loadBalances() {
    const rows = $('balanceRows');
    const list = $('suggestionList');
    status(rows, 'loading');
    try {
        const { data } = await get(`${base}/balances`);
        rows.replaceChildren(...data.members.map((m) => h('tr', {},
            h('td', {}, m.name),
            ...[m.paid, m.share, m.sent, m.received].map((v) => h('td', { class: 'text-end text-nowrap' }, money(v))),
            h('td', { class: 'text-end text-nowrap' }, net(m.net)),
        )));
        const canSettle = (s) => isOwner() || [s.from.id, s.to.id].includes(group.my_member_id);
        list.replaceChildren(...(data.suggestions.length ? data.suggestions.map((s) => h('li', { class: 'list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2' },
            h('span', {}, h('strong', {}, s.from.name), ' bayar ', h('strong', {}, s.to.name), ` ${money(s.amount)}`),
            canSettle(s) ? h('button', { type: 'button', class: 'btn btn-success btn-sm', onclick: () => openSettlement(s) }, icon('check2'), ' Tandai Lunas') : null,
        )) : [h('li', { class: 'list-group-item text-muted' }, 'Semua saldo sudah lunas.')]));
    } catch (err) {
        status(rows, 'error', err.message);
        list.replaceChildren();
    }
}

$('newSettlementButton').addEventListener('click', () => openSettlement(null));

onSubmit(settlementForm, async (data) => {
    await api('POST', `${base}/settlements`, data);
    modal($('settlement')).hide();
    toast('Pelunasan berhasil dicatat.');
    refresh();
});

// Tab Pelunasan
const loadSettlements = paginated({
    target: $('settlementRows'),
    nav: $('settlementPager'),
    path: `${base}/settlements`,
    empty: 'Belum ada pelunasan.',
    render: (s) => h('tr', {},
        h('td', { class: 'text-nowrap' }, date(s.paid_at)),
        h('td', {}, s.from.name),
        h('td', {}, s.to.name),
        h('td', { class: 'text-end text-nowrap' }, money(s.amount)),
        h('td', { class: 'text-muted' }, s.note ?? '-'),
        h('td', { class: 'text-end' }, s.can.delete ? button('Hapus pelunasan', 'trash', 'danger',
            () => remove(`Hapus pelunasan ${s.from.name} ke ${s.to.name} ${money(s.amount)}?`, `${base}/settlements/${s.id}`, refresh)) : null)),
});

// Ubah / hapus grup (owner)
$('editGroupButton').addEventListener('click', () => {
    fillForm(editGroupForm, group);
    modal($('editGroup')).show();
});

onSubmit(editGroupForm, async (data) => {
    await api('PUT', base, data);
    modal($('editGroup')).hide();
    toast('Grup berhasil diubah.');
    loadGroup();
});

$('deleteGroupButton').addEventListener('click', async () => {
    if (!(await confirmDelete(`Hapus grup ${group.name}? Semua transaksinya ikut terhapus.`))) return;
    try {
        await api('DELETE', base);
        location.href = '/groups';
    } catch (err) {
        toast(err.message, 'danger');
    }
});

/** Saldo berubah setelah anggota/pelunasan berubah. */
function refresh() {
    loadGroup().catch(() => {});
    loadMembers();
    loadBalances();
    loadSettlements();
}

get('/categories').then(({ data }) => options(filter.elements.category_id, data, 'Semua kategori')).catch(() => {});
loadGroup().then(() => {
    loadExpenses();
    loadMembers();
    loadBalances();
    loadSettlements();
    const tab = document.getElementById(`${location.hash.slice(1)}-tab`);
    if (tab) window.bootstrap.Tab.getOrCreateInstance(tab).show();
}).catch((err) => {
    fillText(root, { name: err.message });
});
