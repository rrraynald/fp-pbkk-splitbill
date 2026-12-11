'use client';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import Link from 'next/link';
import Charts from '@/components/Charts';
import { PageHead, State, Stats, Table, useApi } from '@/components/kit';
import { date, money } from '@/lib/format';

export default function Dashboard() {
  const { data, error } = useApi<{ data: any }>('/dashboard');
  const d = data?.data;
  if (!d) return <State error={error} />;
  return (
    <>
      <PageHead title="Dashboard" sub={`You are in ${d.group_count} ${d.group_count === 1 ? 'group' : 'groups'}.`}>
        <Button asChild><Link href="/groups">View groups</Link></Button>
      </PageHead>
      <Stats items={[
        ['You get back', money(d.total_to_receive), 'plus'],
        ['You owe', money(d.total_to_pay), 'minus'],
        ['Your total share', money(d.total_my_share)],
      ]} />
      <Charts data={d} subject="Your share" />
      <Card className="gap-4 px-6">
        <h2>Recent expenses</h2>
        <Table rows={d.recent_expenses} empty="No expenses yet. Create a group and add your first one." columns={[
          { head: 'Title', cell: (e: any) => <Link href={`/groups/${e.group_id}/expenses/${e.id}`}>{e.title}</Link> },
          { head: 'Group', cell: (e: any) => <Link href={`/groups/${e.group_id}`}>{e.group_name}</Link> },
          { head: 'Date', cell: (e: any) => date(e.expense_date) },
          { head: 'Amount', num: true, cell: (e: any) => money(e.amount) },
        ]} />
      </Card>
    </>
  );
}
