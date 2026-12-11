'use client';

import { Checkbox } from '@/components/ui/checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Card } from '@/components/ui/card';
import { useState } from 'react';
import { Badge, Field, Form, Modal, PageHead, Pager, Table, useFeedback, usePaged } from '@/components/kit';
import { api } from '@/lib/api';
import { date } from '@/lib/format';

export default function Users() {
  const list = usePaged('/admin/users');
  const { toast, confirm } = useFeedback();
  const [editing, setEditing] = useState<any>(null);

  async function run(action: () => Promise<unknown>, done: string) {
    try {
      await action();
      toast(done);
      list.reload();
    } catch (err) {
      toast((err as Error).message, true);
    }
  }
  const toggle = (u: any) => run(
    () => api('PUT', `/admin/users/${u.id}`, { name: u.name, email: u.email, role: u.role, is_active: !u.is_active }),
    u.is_active ? 'User deactivated.' : 'User activated.',
  );
  const remove = async (u: any) => {
    if (await confirm(`Delete the user ${u.name}?`)) run(() => api('DELETE', `/admin/users/${u.id}`), 'User deleted.');
  };

  return (
    <>
      <PageHead title="Manage users"><Button onClick={() => setEditing({})}>Add user</Button></PageHead>
      <Card className="gap-4 px-6">
        <form className="filters" role="search" onSubmit={(e) => { e.preventDefault(); list.search(Object.fromEntries(new FormData(e.currentTarget))); }}>
          <Input type="search" name="search" placeholder="Search name or email" aria-label="Search name or email" maxLength={150} />
          <NativeSelect name="role" aria-label="Role"><option value="">All roles</option><option value="admin">admin</option><option value="user">user</option></NativeSelect>
          <NativeSelect name="is_active" aria-label="Status"><option value="">All statuses</option><option value="1">Active</option><option value="0">Inactive</option></NativeSelect>
          <Button variant="outline">Search</Button>
        </form>
        <Table rows={list.data?.data} error={list.error} empty="No users found." columns={[
          { head: 'Name', cell: (u: any) => <>{u.name}<small>{u.email}</small></> },
          { head: 'Role', cell: (u: any) => <Badge>{u.role}</Badge> },
          { head: 'Status', cell: (u: any) => <span className={u.is_active ? 'plus' : 'minus'}>{u.is_active ? 'Active' : 'Inactive'}</span> },
          { head: 'Groups', num: true, cell: (u: any) => u.group_count },
          { head: 'Joined', cell: (u: any) => date(u.created_at) },
          { head: 'Actions', num: true, cell: (u: any) => (
            <>
              <Button variant="outline" size="sm" onClick={() => setEditing(u)}>Edit</Button>
              <Button variant="outline" size="sm" onClick={() => toggle(u)}>{u.is_active ? 'Deactivate' : 'Activate'}</Button>
              <Button variant="outline" size="sm" onClick={() => remove(u)}>Delete</Button>
            </>
          ) },
        ]} />
        <Pager meta={list.data?.meta} go={list.setPage} />
      </Card>
      <Modal open={!!editing} title={editing?.id ? 'Edit user' : 'Add user'} onClose={() => setEditing(null)}>
        <Form onSubmit={async (data) => {
          const body = { ...data, is_active: 'is_active' in data };
          await (editing.id ? api('PUT', `/admin/users/${editing.id}`, body) : api('POST', '/admin/users', body));
          setEditing(null);
          toast('User saved.');
          list.reload();
        }}>
          <Field label="Name" name="name" required maxLength={100} defaultValue={editing?.name} />
          <Field label="Email" name="email" type="email" required maxLength={150} defaultValue={editing?.email} />
          <Field label="Password" name="password" type="password" minLength={8} autoComplete="new-password" required={!editing?.id} placeholder={editing?.id ? 'Leave empty to keep it' : ''} />
          <Field label="Role" name="role" required defaultValue={editing?.role ?? 'user'}><option value="user">user</option><option value="admin">admin</option></Field>
          <label className="check"><Checkbox name="is_active" defaultChecked={editing?.is_active ?? true} /> Active</label>
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>
    </>
  );
}
