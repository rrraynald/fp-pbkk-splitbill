'use client';

import { Checkbox } from '@/components/ui/checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { api } from '@/lib/api';
import { money, SPLIT_LABELS, today } from '@/lib/format';
import { Back, Field, FieldError, Form, OtherErrors, PageHead, State, useApi } from './kit';

type Type = 'equal' | 'exact' | 'percentage';

export default function ExpenseForm({ groupId, expenseId }: { groupId: string; expenseId?: string }) {
  const base = `/groups/${groupId}`;
  const group = useApi<{ data: any }>(base);
  const categories = useApi<{ data: any[] }>('/categories');
  const expense = useApi<{ data: any }>(expenseId ? `${base}/expenses/${expenseId}` : null);
  const error = group.error || categories.error || expense.error;

  if (!group.data || !categories.data || (expenseId && !expense.data)) return <State error={error} />;
  const e = expense.data?.data;
  if (e && !e.can.update) return <State error="You do not have access." />;
  // Kategori lama yang sudah dinonaktifkan tetap bisa dipakai saat mengubah.
  const list = categories.data.data;
  const options = e && !list.some((c) => c.id === e.category.id) ? [...list, e.category] : list;
  return <Editor base={base} group={group.data.data} categories={options} expense={e} />;
}

function Editor({ base, group, categories, expense: e }: { base: string; group: any; categories: any[]; expense?: any }) {
  const router = useRouter();
  const [amountText, setAmount] = useState<string>(e ? String(e.amount) : '');
  const [type, setType] = useState<Type>(e?.split_type ?? 'equal');
  const [rows, setRows] = useState(() => group.members.map((m: any) => {
    const split = e?.splits.find((s: any) => s.member_id === m.id);
    return { id: m.id, name: m.name, on: e ? !!split : true, value: split ? String(split.percentage ?? split.amount) : '' };
  }));
  const patch = (id: number, change: object) => setRows((list: any[]) => list.map((r) => (r.id === id ? { ...r, ...change } : r)));
  const key = type === 'exact' ? 'amount' : 'percentage';

  // Pratinjau meniru SplitCalculator: floor lalu sisa Rp1 per orang dari member_id terkecil.
  const amount = parseInt(amountText, 10) || 0;
  const chosen = rows.filter((r: any) => r.on);
  const bp = (r: any) => Math.round((parseFloat(r.value) || 0) * 100);
  const shares = new Map<number, number>(chosen.map((r: any) => [
    r.id,
    type === 'equal' ? Math.floor(amount / chosen.length) : type === 'exact' ? parseInt(r.value, 10) || 0 : Math.floor((amount * bp(r)) / 10000),
  ]));
  const totalBp = chosen.reduce((sum: number, r: any) => sum + bp(r), 0);
  if (type === 'equal' || (type === 'percentage' && totalBp === 10000)) {
    let remainder = amount - [...shares.values()].reduce((a, b) => a + b, 0);
    for (const r of [...chosen].sort((a: any, b: any) => a.id - b.id)) {
      if (remainder-- <= 0) break;
      shares.set(r.id, shares.get(r.id)! + 1);
    }
  }
  const total = [...shares.values()].reduce((a, b) => a + b, 0);
  let summary = `${chosen.length} people, ${money(total)} of ${money(amount)} assigned.`;
  let valid = true;
  if (type === 'equal' && amount < chosen.length) [summary, valid] = ['The amount must be at least the number of people.', false];
  if (type === 'exact' && total !== amount) [summary, valid] = [`The amounts add up to ${money(total)}, but must equal ${money(amount)}.`, false];
  if (type === 'percentage' && totalBp !== 10000) [summary, valid] = [`The percentages add up to ${totalBp / 100}%, but must equal 100%.`, false];
  if (!chosen.length) [summary, valid] = ['Choose at least one person.', false];

  return (
    <>
      <Back href={base}>Back to group</Back>
      <PageHead title={e ? 'Edit expense' : 'Add expense'} sub={group.name} />
      <Form
        className="rounded-xl border bg-card p-6"
        onSubmit={async (data) => {
          const body = {
            ...data,
            split_type: type,
            participants: chosen.map((r: any) => (type === 'equal' ? { member_id: r.id } : { member_id: r.id, [key]: r.value })),
          };
          const { data: saved } = e ? await api('PUT', `${base}/expenses/${e.id}`, body) : await api('POST', `${base}/expenses`, body);
          router.push(`${base}/expenses/${saved.id}`);
        }}
      >
        <div className="grid-3">
          <Field label="Title" name="title" required maxLength={150} placeholder="e.g. Dinner" defaultValue={e?.title} />
          <Field label="Amount (Rp)" name="amount" type="number" required min={1} max={1000000000} step={1} value={amountText} onChange={(ev: any) => setAmount(ev.target.value)} />
          <Field label="Date" name="expense_date" type="date" required defaultValue={e?.expense_date ?? today()} />
          <Field label="Category" name="category_id" required defaultValue={e?.category.id ?? ''}>
            <option value="">Choose a category</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </Field>
          <Field label="Paid by" name="paid_by_member_id" required defaultValue={e?.paid_by.id ?? group.my_member_id}>
            {group.members.map((m: any) => <option key={m.id} value={m.id}>{m.name}</option>)}
          </Field>
        </div>
        <Field label="Note (optional)" name="notes" type="textarea" maxLength={500} defaultValue={e?.notes ?? ''} />

        <h2>Split method</h2>
        <div className="actions" role="group" aria-label="Split method">
          {Object.entries(SPLIT_LABELS).map(([value, label]) => (
            <Button type="button" key={value} variant={type === value ? 'default' : 'outline'} aria-pressed={type === value} onClick={() => setType(value as Type)}>{label}</Button>
          ))}
        </div>
        <ul className="participants">
          {rows.map((r: any) => {
            const index = chosen.findIndex((c: any) => c.id === r.id);
            return (
              <li key={r.id}>
                <label className="check"><Checkbox checked={r.on} onCheckedChange={(on) => patch(r.id, { on: on === true })} /> {r.name}</label>
                {type !== 'equal' && (
                  <span>
                    <Input type="number" aria-label={`${type === 'exact' ? 'Amount' : 'Percentage'} for ${r.name}`} placeholder={type === 'exact' ? 'Rp' : '%'}
                      min={type === 'exact' ? 1 : 0.01} step={type === 'exact' ? 1 : 0.01} disabled={!r.on} required={r.on}
                      value={r.value} onChange={(ev) => patch(r.id, { value: ev.target.value })} />
                    {index >= 0 && <FieldError name={`participants.${index}.${key}`} />}
                  </span>
                )}
                <strong>{shares.has(r.id) ? money(shares.get(r.id)!) : '–'}</strong>
              </li>
            );
          })}
        </ul>
        <p className={valid ? 'muted' : 'error'} aria-live="polite">{summary}</p>
        <FieldError name="participants" />
        <OtherErrors prefix="split" />
        <div className="actions">
          <Button>Save</Button>
          <Button variant="outline" type="button" onClick={() => router.push(base)}>Cancel</Button>
        </div>
      </Form>
    </>
  );
}
