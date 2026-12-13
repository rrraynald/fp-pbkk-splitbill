'use client';

import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Card } from '@/components/ui/card';
import Link from 'next/link';
import { useParams, useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { Back, Badge, Category, Field, Form, Modal, Net, PageHead, Pager, State, Table, useApi, useFeedback, usePaged } from '@/components/kit';
import { api } from '@/lib/api';
import { date, money, monthStart, today } from '@/lib/format';
import type { Balances, Category as CategoryRow, Group, Member, Settlement, Suggestion } from '@/lib/types';

const TABS = { expenses: 'Expenses', members: 'Members', balances: 'Balances', settlements: 'Payments', report: 'Report' };

export default function GroupPage() {
  const { id } = useParams<{ id: string }>();
  const base = `/groups/${id}`;
  const router = useRouter();
  const { toast, confirm } = useFeedback();
  const [tab, setTab] = useState('expenses');
  const [editing, setEditing] = useState(false);
  const [guest, setGuest] = useState<Member | null>(null);
  const [settle, setSettle] = useState<Partial<Suggestion> | null>(null);
  const [editPayment, setEditPayment] = useState<Settlement | null>(null);
  const [memberType, setMemberType] = useState('email');

  const group = useApi<{ data: Group }>(base);
  const categories = useApi<{ data: CategoryRow[] }>('/categories');
  const expenses = usePaged(`${base}/expenses`);
  const members = useApi<{ data: Member[] }>(`${base}/members`);
  // Saldo dan pelunasan hanya diminta saat tab-nya dibuka; dimuat ulang tiap tab dibuka lagi.
  const balances = useApi<{ data: Balances }>(tab === 'balances' ? `${base}/balances` : null);
  const settlements = usePaged<Settlement>(tab === 'settlements' ? `${base}/settlements` : null);

  useEffect(() => {
    const hash = location.hash.slice(1);
    if (hash in TABS) setTab(hash);
  }, []);

  const g = group.data?.data;
  if (!g) return <State error={group.error} />;
  const owner = g.my_role === 'owner';

  /** Saldo berubah setelah anggota atau pelunasan berubah. */
  const refresh = () => [group, members, balances, settlements].forEach((r) => r.reload());

  async function remove(message: string, path: string, done: () => void) {
    if (!(await confirm(message))) return;
    try {
      await api('DELETE', path);
      toast('Deleted.');
      done();
    } catch (err) {
      toast((err as Error).message, true);
    }
  }

  const canSettle = (s: Suggestion) => owner || [s.from.id, s.to.id].includes(g.my_member_id);

  return (
    <>
      <Back href="/groups">All groups</Back>
      <PageHead title={<>{g.name} <Badge>{g.my_role}</Badge></>} sub={g.description}>
        {owner && <Button variant="outline" onClick={() => setEditing(true)}>Edit</Button>}
        {owner && <Button variant="outline" onClick={() => remove(`Delete the group ${g.name}? All its transactions will be deleted too.`, base, () => router.push('/groups'))}>Delete</Button>}
        <Button asChild><Link href={`${base}/expenses/new`}>Add expense</Link></Button>
      </PageHead>

      <Tabs value={tab} onValueChange={(key) => { setTab(key); history.replaceState(null, '', `#${key}`); }}>
        <TabsList className="h-auto max-w-full justify-start overflow-x-auto rounded-full border bg-card p-1">
          {Object.entries(TABS).map(([key, label]) => <TabsTrigger key={key} value={key} className="rounded-full px-4 py-1.5">{label}</TabsTrigger>)}
        </TabsList>
      </Tabs>

      {tab === 'expenses' && (
        <Card className="gap-4 px-6" role="tabpanel">
          <form className="filters" role="search" onSubmit={(e) => { e.preventDefault(); expenses.search(Object.fromEntries(new FormData(e.currentTarget))); }}>
            <Input type="search" name="search" placeholder="Keyword" aria-label="Keyword" maxLength={150} />
            <NativeSelect name="category_id" aria-label="Category">
              <option value="">All categories</option>
              {categories.data?.data.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </NativeSelect>
            <NativeSelect name="paid_by" aria-label="Paid by">
              <option value="">Anyone paid</option>
              {g.members.map((m: any) => <option key={m.id} value={m.id}>{m.name}</option>)}
            </NativeSelect>
            <Input type="date" name="date_from" aria-label="From date" />
            <Input type="date" name="date_to" aria-label="To date" />
            <Button variant="outline">Filter</Button>
          </form>
          <p>Filtered total: <strong>{expenses.data ? money(expenses.data.total_amount!) : '–'}</strong></p>
          <Table rows={expenses.data?.data} error={expenses.error} empty="No matching expenses." columns={[
            { head: 'Title', cell: (e: any) => <><Link href={`${base}/expenses/${e.id}`}>{e.title}</Link><small>{e.participant_count} people</small></> },
            { head: 'Category', cell: (e: any) => <Category value={e.category} /> },
            { head: 'Paid by', cell: (e: any) => e.paid_by.name },
            { head: 'Date', cell: (e: any) => date(e.expense_date) },
            { head: 'Amount', num: true, cell: (e: any) => money(e.amount) },
          ]} />
          <Pager meta={expenses.data?.meta} go={expenses.setPage} />
        </Card>
      )}

      {tab === 'members' && (
        <Card className="gap-4 px-6" role="tabpanel">
          {owner && (
            <Form className="inline-form" onSubmit={async (body, form) => { await api('POST', `${base}/members`, body); form.reset(); setMemberType('email'); toast('Member added.'); refresh(); }}>
              <NativeSelect aria-label="Member type" value={memberType} onChange={(e) => setMemberType(e.target.value)}>
                <option value="email">Registered user (email)</option>
                <option value="name">Guest (name only)</option>
              </NativeSelect>
              {memberType === 'email'
                ? <Field key="email" label="Email" name="email" type="email" required maxLength={150} />
                : <Field key="name" label="Guest name" name="name" required maxLength={100} />}
              <Button>Add member</Button>
            </Form>
          )}
          <Table rows={members.data?.data} error={members.error} columns={[
            { head: 'Name', cell: (m: any) => <>{m.name} {m.is_guest && <Badge>Guest</Badge>}</> },
            { head: 'Email', cell: (m: any) => m.email ?? '–' },
            { head: 'Role', cell: (m: any) => m.role },
            { head: 'Balance', num: true, cell: (m: any) => <Net value={m.net} /> },
            { head: 'Actions', num: true, cell: (m: any) => (
              <>
                {owner && m.is_guest && <Button variant="outline" size="sm" onClick={() => setGuest(m)}>Edit</Button>}
                {owner && m.role !== 'owner' && <Button variant="outline" size="sm" onClick={() => remove(`Remove ${m.name} from the group?`, `${base}/members/${m.id}`, refresh)}>Delete</Button>}
              </>
            ) },
          ]} />
        </Card>
      )}

      {tab === 'balances' && (
        <div role="tabpanel" className="stack">
          <Card className="gap-4 px-6">
            <div className="row between"><h2>Suggested payments</h2><Button variant="outline" size="sm" onClick={() => setSettle({})}>Record a payment</Button></div>
            {!balances.data ? <State error={balances.error} /> : !balances.data.data.suggestions.length ? <State empty="Everyone is settled up." /> : (
              <ul className="transfers">
                {balances.data.data.suggestions.map((s: any) => (
                  <li key={`${s.from.id}-${s.to.id}`}>
                    <span><strong>{s.from.name}</strong> pays <strong>{s.to.name}</strong></span>
                    <span className="big">{money(s.amount)}</span>
                    {canSettle(s) && <Button size="sm" onClick={() => setSettle(s)}>Mark as paid</Button>}
                  </li>
                ))}
              </ul>
            )}
          </Card>
          <Card className="gap-4 px-6">
            <h2>Balance per member</h2>
            <Table rows={balances.data?.data.members} error={balances.error} columns={[
              { head: 'Member', cell: (m: any) => m.name },
              { head: 'Paid', num: true, cell: (m: any) => money(m.paid) },
              { head: 'Share', num: true, cell: (m: any) => money(m.share) },
              { head: 'Sent', num: true, cell: (m: any) => money(m.sent) },
              { head: 'Received', num: true, cell: (m: any) => money(m.received) },
              { head: 'Balance', num: true, cell: (m: any) => <Net value={m.net} /> },
            ]} />
          </Card>
        </div>
      )}

      {tab === 'settlements' && (
        <Card className="gap-4 px-6" role="tabpanel">
          <Table rows={settlements.data?.data} error={settlements.error} empty="No payments yet." columns={[
            { head: 'Date', cell: (s: any) => date(s.paid_at) },
            { head: 'From', cell: (s: any) => s.from.name },
            { head: 'To', cell: (s: any) => s.to.name },
            { head: 'Note', cell: (s: any) => s.note ?? '–' },
            { head: 'Amount', num: true, cell: (s: any) => money(s.amount) },
            { head: 'Actions', num: true, cell: (s: Settlement) => (
              <div className="flex justify-end gap-2">
                {s.can.update && <Button variant="outline" size="sm" onClick={() => setEditPayment(s)}>Edit</Button>}
                {s.can.delete && <Button variant="outline" size="sm" onClick={() => remove(`Delete the payment of ${money(s.amount)} from ${s.from.name} to ${s.to.name}?`, `${base}/settlements/${s.id}`, refresh)}>Delete</Button>}
              </div>
            ) },
          ]} />
          <Pager meta={settlements.data?.meta} go={settlements.setPage} />
        </Card>
      )}

      {tab === 'report' && (
        <Card className="gap-4 px-6" role="tabpanel">
          <h2>Download report</h2>
          <form className="inline-form" method="GET" action={`${base}/report/pdf`}>
            <Field label="From date" name="date_from" type="date" required defaultValue={monthStart()} />
            <Field label="To date" name="date_to" type="date" required defaultValue={today()} />
            <Button>Download PDF</Button>
            <Button type="submit" variant="outline" formAction={`${base}/report/csv`}>Download CSV</Button>
          </form>
        </Card>
      )}

      <Modal open={editing} title="Edit group" onClose={() => setEditing(false)}>
        <Form onSubmit={async (body) => { await api('PUT', base, body); setEditing(false); toast('Group updated.'); group.reload(); }}>
          <Field label="Group name" name="name" required maxLength={100} defaultValue={g.name} />
          <Field label="Description (optional)" name="description" type="textarea" maxLength={255} defaultValue={g.description ?? ''} />
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>

      <Modal open={!!guest} title="Rename guest" onClose={() => setGuest(null)}>
        <Form onSubmit={async (body) => { await api('PUT', `${base}/members/${guest.id}`, body); setGuest(null); toast('Guest renamed.'); refresh(); }}>
          <Field label="Guest name" name="name" required maxLength={100} defaultValue={guest?.name} />
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>

      <Modal open={!!editPayment} title="Edit payment" onClose={() => setEditPayment(null)}>
        <Form onSubmit={async (body) => { await api('PUT', `${base}/settlements/${editPayment!.id}`, body); setEditPayment(null); toast('Payment updated.'); refresh(); }}>
          <p className="muted">{editPayment?.from.name} to {editPayment?.to.name}. To change who pays whom, delete this payment and record a new one.</p>
          <Field label="Amount (Rp)" name="amount" type="number" required min={1} step={1} defaultValue={editPayment?.amount} />
          <Field label="Payment date" name="paid_at" type="date" required defaultValue={editPayment?.paid_at} />
          <Field label="Note (optional)" name="note" maxLength={255} defaultValue={editPayment?.note ?? ''} />
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>

      <Modal open={!!settle} title="Record a payment" onClose={() => setSettle(null)}>
        <Form onSubmit={async (body) => { await api('POST', `${base}/settlements`, body); setSettle(null); toast('Payment recorded.'); refresh(); }}>
          {([['from_member_id', 'From (who owes)', settle?.from?.id], ['to_member_id', 'To', settle?.to?.id]] as const).map(([name, label, value]) => (
            <Field key={name} label={label} name={name} required defaultValue={value ?? ''}>
              <option value="">Choose a member</option>
              {g.members.map((m: any) => <option key={m.id} value={m.id}>{m.name}</option>)}
            </Field>
          ))}
          <Field label="Amount (Rp)" name="amount" type="number" required min={1} step={1} defaultValue={settle?.amount} />
          <Field label="Payment date" name="paid_at" type="date" required defaultValue={today()} />
          <Field label="Note (optional)" name="note" maxLength={255} />
          <Button className="w-full">Mark as paid</Button>
        </Form>
      </Modal>
    </>
  );
}
