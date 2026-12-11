'use client';

import { Checkbox } from '@/components/ui/checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { useState } from 'react';
import { Category, Field, Form, Modal, PageHead, Pager, Table, useFeedback, usePaged } from '@/components/kit';
import { api } from '@/lib/api';

export default function Categories() {
  const list = usePaged('/admin/categories');
  const { toast, confirm } = useFeedback();
  const [editing, setEditing] = useState<any>(null);

  async function remove(c: any) {
    if (!(await confirm(`Delete the category ${c.name}?`))) return;
    try {
      await api('DELETE', `/admin/categories/${c.id}`);
      toast('Category deleted.');
      list.reload();
    } catch (err) {
      toast((err as Error).message, true);
    }
  }

  return (
    <>
      <PageHead title="Manage categories"><Button onClick={() => setEditing({})}>Add category</Button></PageHead>
      <Card className="gap-4 px-6">
        <form className="filters" role="search" onSubmit={(e) => { e.preventDefault(); list.search(Object.fromEntries(new FormData(e.currentTarget))); }}>
          <Input type="search" name="search" placeholder="Search categories" aria-label="Search categories" maxLength={50} />
          <Button variant="outline">Search</Button>
        </form>
        <Table rows={list.data?.data} error={list.error} empty="No categories found." columns={[
          { head: 'Category', cell: (c: any) => <Category value={c} /> },
          { head: 'Status', cell: (c: any) => <span className={c.is_active ? 'plus' : 'muted'}>{c.is_active ? 'Active' : 'Inactive'}</span> },
          { head: 'Used in', num: true, cell: (c: any) => `${c.expense_count} transactions` },
          { head: 'Actions', num: true, cell: (c: any) => (
            <>
              <Button variant="outline" size="sm" onClick={() => setEditing(c)}>Edit</Button>
              <Button variant="outline" size="sm" onClick={() => remove(c)}>Delete</Button>
            </>
          ) },
        ]} />
        <Pager meta={list.data?.meta} go={list.setPage} />
      </Card>
      <Modal open={!!editing} title={editing?.id ? 'Edit category' : 'Add category'} onClose={() => setEditing(null)}>
        <Form onSubmit={async (data) => {
          const body = { ...data, is_active: 'is_active' in data };
          await (editing.id ? api('PUT', `/admin/categories/${editing.id}`, body) : api('POST', '/admin/categories', body));
          setEditing(null);
          toast('Category saved.');
          list.reload();
        }}>
          <Field label="Name" name="name" required maxLength={50} defaultValue={editing?.name} />
          <Field label="Bootstrap Icons name (optional)" name="icon" maxLength={50} pattern="[a-z0-9\-]+" placeholder="e.g. cup-hot" defaultValue={editing?.icon ?? ''} />
          <Field label="Colour" name="color" type="color" required defaultValue={editing?.color ?? '#6c757d'} />
          <label className="check"><Checkbox name="is_active" defaultChecked={editing?.is_active ?? true} /> Active</label>
          <Button className="w-full">Save</Button>
        </Form>
      </Modal>
    </>
  );
}
