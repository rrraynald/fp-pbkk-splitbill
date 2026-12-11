'use client';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Field, Form, PageHead, useFeedback } from '@/components/kit';
import { useUser } from '@/components/user';
import { api } from '@/lib/api';

export default function Profile() {
  const { user, reload } = useUser();
  const { toast } = useFeedback();
  return (
    <>
      <PageHead title="Profile" />
      <div className="split even">
        <Card className="gap-4 px-6">
          <h2>Your details</h2>
          <Form onSubmit={async (body) => { await api('PUT', '/auth/profile', body); toast('Profile saved.'); reload(); }}>
            <Field label="Name" name="name" required maxLength={100} defaultValue={user.name} />
            <Field label="Email" name="email" type="email" required maxLength={150} defaultValue={user.email} />
            <Button>Save</Button>
          </Form>
        </Card>
        <Card className="gap-4 px-6">
          <h2>Change password</h2>
          <Form onSubmit={async (body, form) => { await api('PUT', '/auth/password', body); form.reset(); toast('Password changed.'); }}>
            <Field label="Current password" name="current_password" type="password" required autoComplete="current-password" />
            <Field label="New password" name="password" type="password" required minLength={8} autoComplete="new-password" />
            <Field label="Repeat new password" name="password_confirmation" type="password" required minLength={8} autoComplete="new-password" />
            <Button>Change password</Button>
          </Form>
        </Card>
      </div>
    </>
  );
}
