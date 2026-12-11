'use client';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import Link from 'next/link';
import { PageHead, Pager, Table, usePaged } from '@/components/kit';
import { date, money } from '@/lib/format';

export default function AdminGroups() {
  const list = usePaged('/admin/groups');
  return (
    <>
      <PageHead title="All groups" />
      <Card className="gap-4 px-6">
        <form className="filters" role="search" onSubmit={(e) => { e.preventDefault(); list.search(Object.fromEntries(new FormData(e.currentTarget))); }}>
          <Input type="search" name="search" placeholder="Search groups" aria-label="Search groups" maxLength={100} />
          <Button variant="outline">Search</Button>
        </form>
        <Table rows={list.data?.data} error={list.error} empty="No groups found." columns={[
          { head: 'Group', cell: (g: any) => <Link href={`/admin/groups/${g.id}`}>{g.name}</Link> },
          { head: 'Owner', cell: (g: any) => g.owner ?? '–' },
          { head: 'Created', cell: (g: any) => date(g.created_at) },
          { head: 'Members', num: true, cell: (g: any) => g.member_count },
          { head: 'Total', num: true, cell: (g: any) => money(g.total_expense) },
        ]} />
        <Pager meta={list.data?.meta} go={list.setPage} />
      </Card>
    </>
  );
}
