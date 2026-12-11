'use client';

import { Card } from '@/components/ui/card';
import { useParams } from 'next/navigation';
import { Back, Badge, Category, Net, PageHead, State, Table, useApi } from '@/components/kit';
import { date, money } from '@/lib/format';

export default function AdminGroup() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useApi<{ data: any }>(`/admin/groups/${id}`);
  const g = data?.data;
  if (!g) return <State error={error} />;
  return (
    <>
      <Back href="/admin/groups">All groups</Back>
      <PageHead title={<>{g.name} <Badge>read only</Badge></>} sub={g.description} />
      <div className="split even">
        <Card className="gap-4 px-6">
          <h2>Members</h2>
          <Table rows={g.members} columns={[
            { head: 'Name', cell: (m: any) => <>{m.name} {m.is_guest && <Badge>Guest</Badge>}<small>{m.email}</small></> },
            { head: 'Role', cell: (m: any) => m.role },
          ]} />
        </Card>
        <Card className="gap-4 px-6">
          <h2>Balances</h2>
          <Table rows={g.balances} columns={[
            { head: 'Member', cell: (b: any) => b.name },
            { head: 'Paid', num: true, cell: (b: any) => money(b.paid) },
            { head: 'Share', num: true, cell: (b: any) => money(b.share) },
            { head: 'Balance', num: true, cell: (b: any) => <Net value={b.net} /> },
          ]} />
        </Card>
      </div>
      <Card className="gap-4 px-6">
        <h2>20 latest expenses</h2>
        <Table rows={g.expenses} empty="No expenses yet." columns={[
          { head: 'Title', cell: (e: any) => e.title },
          { head: 'Category', cell: (e: any) => <Category value={e.category} /> },
          { head: 'Paid by', cell: (e: any) => e.paid_by.name },
          { head: 'Date', cell: (e: any) => date(e.expense_date) },
          { head: 'Amount', num: true, cell: (e: any) => money(e.amount) },
        ]} />
      </Card>
    </>
  );
}
