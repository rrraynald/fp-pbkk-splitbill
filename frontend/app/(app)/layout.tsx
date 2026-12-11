'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { LogOut } from 'lucide-react';
import { State, useApi } from '@/components/kit';
import Brand from '@/components/site/Brand';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { UserContext } from '@/components/user';
import { api } from '@/lib/api';

export default function AppLayout({ children }: { children: React.ReactNode }) {
  const path = usePathname();
  const { data, error, reload } = useApi<{ data: any }>('/auth/me');
  const user = data?.data;
  const admin = user?.role === 'admin';
  const link = (href: string, label: string) => {
    const active = path.startsWith(href);
    return (
      <Link href={href} aria-current={active ? 'page' : undefined}
        className={`rounded-full px-3.5 py-1.5 text-sm whitespace-nowrap transition ${active ? 'bg-white/12 text-foreground shadow-[inset_0_1px_0_rgb(255_255_255/.15)]' : 'text-muted-foreground hover:text-foreground'}`}>
        {label}
      </Link>
    );
  };

  if (!user) return <main className="wrap pt-10"><State error={error} /></main>;

  return (
    <UserContext.Provider value={{ user, reload }}>
      <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(55%_65%_at_50%_0%,rgb(91_155_245/.13),transparent)]" />
      <header className="sticky top-3 z-40 grid justify-items-center gap-2 px-3 pt-3">
        <div className="glass flex w-full max-w-[1140px] flex-wrap items-center justify-between gap-2 rounded-[28px] py-2 pr-2 pl-3">
          <Brand href="/home" />
          <nav aria-label="Main" className="order-3 flex w-full justify-center gap-1 sm:order-none sm:w-auto">
            {link('/home', 'Home')}
            {link('/dashboard', 'Dashboard')}
            {link('/groups', 'Groups')}
          </nav>
          <div className="flex items-center gap-1">
            <Link href="/profile" aria-label={`Profile of ${user.name}`}>
              <Avatar className="border"><AvatarFallback className="bg-primary/20 text-primary">{user.name.slice(0, 1).toUpperCase()}</AvatarFallback></Avatar>
            </Link>
            <Button variant="ghost" size="icon" className="rounded-full" aria-label="Log out"
              onClick={async () => { await api('POST', '/auth/logout').catch(() => {}); location.href = '/login'; }}>
              <LogOut />
            </Button>
          </div>
        </div>
        {admin && (
          <nav aria-label="Admin" className="glass flex max-w-full gap-1 overflow-x-auto rounded-full p-1">
            {link('/admin/dashboard', 'Overview')}
            {link('/admin/users', 'Users')}
            {link('/admin/categories', 'Categories')}
            {link('/admin/groups', 'All groups')}
            {link('/admin/reports', 'Reports')}
          </nav>
        )}
      </header>
      <main className="wrap page">
        {path.startsWith('/admin') && !admin ? <State error="You do not have access." /> : children}
      </main>
    </UserContext.Provider>
  );
}
