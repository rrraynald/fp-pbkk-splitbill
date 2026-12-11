'use client';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import Link from 'next/link';
import { useParams, useRouter } from 'next/navigation';
import { Back, Category, PageHead, State, Table, useApi, useFeedback } from '@/components/kit';
import { api } from '@/lib/api';
import { date, money, SPLIT_LABELS } from '@/lib/format';

export default function ExpensePage() {
  const { id, expenseId } = useParams<{ id: string; expenseId: string }>();
  const router = useRouter();
  const { toast, confirm } = useFeedback();
  const path = `/groups/${id}/expenses/${expenseId}`;
  const { data, error } = useApi<{ data: any }>(path);
  const e = data?.data;
  if (!e) return <State error={error} />;

  async function remove() {
    if (!(await confirm('Delete this expense?'))) return;
    try {
      await api('DELETE', path);
      router.push(`/groups/${id}`);
    } catch (err) {
      toast((err as Error).message, true);
    }
  }

  return (
    <>
      <Back href={`/groups/${id}`}>Back to group</Back>
      <PageHead title={e.title} sub={`Paid by ${e.paid_by.name} on ${date(e.expense_date)}`}>
        {e.can.delete && <Button variant="outline" onClick={remove}>Delete</Button>}
        {e.can.update && <Button asChild><Link href={`${path}/edit`}>Edit</Link></Button>}
      </PageHead>
      <dl className="stats">
        <div><dt>Amount</dt><dd>{money(e.amount)}</dd></div>
        <div><dt>Category</dt><dd><Category value={e.category} /></dd></div>
        <div><dt>Split method</dt><dd>{SPLIT_LABELS[e.split_type]}</dd></div>
      </dl>
      <Card className="gap-4 px-6">
        <h2>Share per person</h2>
        <Table rows={e.splits} columns={[
          { head: 'Person', cell: (s: any) => s.name },
          { head: 'Percentage', num: true, cell: (s: any) => (s.percentage === null ? '–' : `${s.percentage}%`) },
          { head: 'Share', num: true, cell: (s: any) => money(s.amount) },
        ]} />
        {e.notes && <p className="muted">Note: {e.notes}</p>}
      </Card>
    </>
  );
}
