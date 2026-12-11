'use client';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { Badge, Field, Form, Modal, Net, PageHead, Pager, State, usePaged } from '@/components/kit';
import { api } from '@/lib/api';
import { money } from '@/lib/format';

export default function Groups() {
  const router = useRouter();
  const [creating, setCreating] = useState(false);
  const list = usePaged('/groups');
  const groups = list.data?.data;

  return (
    <>
      <PageHead title="My groups">
        <Button onClick={() => setCreating(true)}>New group</Button>
      </PageHead>
      <form className="filters" role="search" onSubmit={(e) => { e.preventDefault(); list.search(Object.fromEntries(new FormData(e.currentTarget))); }}>
        <Input type="search" name="search" placeholder="Search groups" aria-label="Search groups" maxLength={100} />
        <Button variant="outline">Search</Button>
      </form>
      {!groups ? <State error={list.error} /> : !groups.length ? <State empty="No matching groups. Use New group to create one." /> : (
        <ul className="cards">
          {groups.map((g: any) => (
            <li key={g.id}>
              <Link href={`/groups/${g.id}`} className="lit flex h-full flex-col gap-2 rounded-xl border bg-card p-6 transition hover:-translate-y-0.5 hover:border-primary/50">
                <div className="row between"><h2>{g.name}</h2><Badge>{g.my_role}</Badge></div>
                <p className="muted">{g.description || 'No description'}</p>
                <p className="muted">{g.member_count} members · Total {money(g.total_expense)}</p>
                <p className="big mt-4"><Net value={g.my_net} /></p>
              </Link>
            </li>
          ))}
        </ul>
      )}
      <Pager meta={list.data?.meta} go={list.setPage} />
      <Modal open={creating} title="New group" onClose={() => setCreating(false)}>
        <Form onSubmit={async (body) => { const { data } = await api('POST', '/groups', body); router.push(`/groups/${data.id}`); }}>
          <Field label="Group name" name="name" required maxLength={100} />
          <Field label="Description (optional)" name="description" type="textarea" maxLength={255} />
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>
    </>
  );
}
