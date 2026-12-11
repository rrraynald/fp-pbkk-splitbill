'use client';

import Link from 'next/link';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { api, csrfCookie } from '@/lib/api';
import { goHome } from '@/lib/home';
import { Field, Form } from './kit';
import Brand from './site/Brand';

export default function AuthForm({ mode }: { mode: 'login' | 'register' }) {
  const login = mode === 'login';
  // Sudah login (cookie sesi juga dipakai bersama tampilan lama di port 8080): langsung ke beranda.
  useEffect(() => {
    goHome().catch(() => {});
  }, []);
  return (
    <main className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-10">
      <div aria-hidden="true" className="streaks"><i /><i /><i /></div>
      <div aria-hidden="true" className="giant-word absolute inset-x-0 bottom-0">SplitBill</div>
      <div className="rise relative grid w-full max-w-md gap-5">
        <div className="mx-auto"><Brand /></div>
        <h1 className="text-center text-4xl">{login ? <>Welcome <span className="text-warm">back</span></> : <>Create your <span className="text-warm">account</span></>}</h1>
        <div className="glass rounded-3xl p-7">
          <Form
            onSubmit={async (data) => {
              await csrfCookie();
              if (login) data.remember = 'remember' in data;
              await api('POST', `/auth/${mode}`, data);
              await goHome();
            }}
          >
            {!login && <Field label="Name" name="name" required maxLength={100} autoComplete="name" />}
            <Field label="Email" name="email" type="email" required maxLength={150} autoComplete="email" />
            <Field label="Password" name="password" type="password" required minLength={login ? undefined : 8} autoComplete={login ? 'current-password' : 'new-password'} />
            {!login && <Field label="Repeat password" name="password_confirmation" type="password" required minLength={8} autoComplete="new-password" />}
            {login && <label className="check"><Checkbox name="remember" /> Remember me</label>}
            <Button type="submit" size="lg" className="w-full rounded-full">{login ? 'Log in' : 'Sign up'}</Button>
          </Form>
        </div>
        <p className="muted text-center text-sm">{login ? 'No account yet? ' : 'Already have an account? '}<Link href={login ? '/register' : '/login'} className="text-foreground">{login ? 'Sign up' : 'Log in'}</Link></p>
      </div>
    </main>
  );
}
