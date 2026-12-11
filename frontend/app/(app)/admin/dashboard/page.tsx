'use client';

import { Card } from '@/components/ui/card';
import Link from 'next/link';
import Charts from '@/components/Charts';
import { PageHead, State, Stats, Table, useApi } from '@/components/kit';
import { money } from '@/lib/format';

export default function AdminDashboard() {
  const { data, error } = useApi<{ data: any }>('/admin/dashboard');
  const d = data?.data;
  if (!d) return <State error={error} />;
  return (
    <>
      <PageHead title="Admin overview" />
      <Stats items={[
        ['Total users', d.total_users],
        ['Active users', d.active_users],
        ['Total groups', d.total_groups],
        ['Total transactions', d.total_expenses],
        ['Total spent', money(d.total_amount)],
      ]} />
      <Charts data={d} subject="Spending" />
      <Card className="gap-4 px-6">
        <h2>Top spending groups</h2>
        <Table rows={d.top_groups} empty="No groups yet." columns={[
          { head: 'Group', cell: (g: any) => <Link href={`/admin/groups/${g.id}`}>{g.name}</Link> },
          { head: 'Total', num: true, cell: (g: any) => money(g.total) },
        ]} />
      </Card>
    </>
  );
}
