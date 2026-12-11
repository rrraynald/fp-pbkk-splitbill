'use client';

import Link from 'next/link';
import { useState } from 'react';
import { ArrowDownLeft, ArrowRight, ArrowUpRight, Users } from 'lucide-react';
import { State, useApi } from '@/components/kit';
import MoneyMap from '@/components/MoneyMap';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useUser } from '@/components/user';
import { date, money } from '@/lib/format';

export default function Home() {
  const { user } = useUser();
  const summary = useApi<{ data: any }>('/dashboard');
  const groups = useApi<{ data: any[] }>('/groups');
  const [picked, setPicked] = useState<number | null>(null);

  const d = summary.data?.data;
  const list = groups.data?.data;
  if (!d || !list) return <State error={summary.error || groups.error} />;

  const net = d.total_to_receive - d.total_to_pay;
  const active = picked ?? list[0]?.id;
  const hour = new Date().getHours();
  const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
  const stats = [
    { label: 'You get back', value: money(d.total_to_receive), icon: ArrowDownLeft },
    { label: 'You owe', value: money(d.total_to_pay), icon: ArrowUpRight },
    { label: 'Your groups', value: d.group_count, icon: Users },
  ];

  return (
    <>
      <section className="relative isolate overflow-hidden rounded-[32px] border bg-card px-5 pt-12 text-center">
        <div className="rise">
          <p className="muted">{greeting}, {user.name.split(' ')[0]}</p>
          <h1 className="mt-2 text-3xl sm:text-4xl">
            {net > 0 ? <>Your friends <span className="text-warm">owe you</span></> : net < 0 ? <>You need to <span className="text-warm">pay</span></> : <>You are <span className="text-warm">all settled</span></>}
          </h1>
          <p className="mt-3 text-[clamp(3rem,10vw,7rem)] leading-none font-medium tracking-[-0.05em] tabular-nums">{money(Math.abs(net))}</p>
          <div className="mt-7 flex flex-wrap justify-center gap-3">
            <Button asChild size="lg" className="rounded-full px-7 shadow-[0_0_40px_rgb(91_155_245/.5)]"><Link href="/dashboard">Open dashboard <ArrowRight /></Link></Button>
            <Button asChild size="lg" variant="outline" className="rounded-full px-7"><Link href="/groups">{list.length ? 'See all groups' : 'Create your first group'}</Link></Button>
          </div>
        </div>
        <div className="relative mt-10 h-52">
          <div aria-hidden="true" className="horizon top-4" />
          <dl className="relative mx-auto grid max-w-3xl grid-cols-3 gap-2 pt-20 text-left sm:gap-3">
            {stats.map(({ label, value, icon: Icon }) => (
              <div key={label} className="glass rounded-2xl p-3 sm:p-4">
                <dt className="muted flex items-center gap-1.5 text-xs sm:text-sm"><Icon className="hidden size-4 text-primary sm:block" />{label}</dt>
                <dd className="mt-1 text-sm font-medium tabular-nums sm:text-xl">{value}</dd>
              </div>
            ))}
          </dl>
        </div>
      </section>

      {list.length > 0 && (
        <Card className="lit gap-4 px-6">
          <div className="row between flex-wrap">
            <h2>Who pays whom</h2>
            <Tabs value={String(active)} onValueChange={(v) => setPicked(Number(v))} className="max-w-full">
              <TabsList className="max-w-full justify-start overflow-x-auto rounded-full">
                {list.slice(0, 6).map((g) => <TabsTrigger key={g.id} value={String(g.id)} className="rounded-full px-4">{g.name}</TabsTrigger>)}
              </TabsList>
            </Tabs>
          </div>
          <MoneyMap key={active} groupId={active} />
          <Button asChild variant="outline" className="self-start rounded-full"><Link href={`/groups/${active}#balances`}>Record a payment</Link></Button>
        </Card>
      )}

      <div className="split">
        <Card className="gap-2 px-6">
          <h2>Your groups</h2>
          {!list.length && <State empty="No groups yet." />}
          <ul>
            {list.slice(0, 6).map((g) => (
              <li key={g.id} className="border-t first:border-0">
                <Link href={`/groups/${g.id}`} className="flex items-center justify-between gap-3 py-3 transition hover:text-primary">
                  <span>{g.name}<small className="text-xs">{g.member_count} members</small></span>
                  <span className={`font-medium ${g.my_net > 0 ? 'plus' : g.my_net < 0 ? 'minus' : 'muted'}`}>{money(g.my_net)}</span>
                </Link>
              </li>
            ))}
          </ul>
        </Card>
        <Card className="gap-2 px-6">
          <h2>Recent expenses</h2>
          {!d.recent_expenses.length && <State empty="No expenses yet." />}
          <ul>
            {d.recent_expenses.map((e: any) => (
              <li key={e.id} className="border-t first:border-0">
                <Link href={`/groups/${e.group_id}/expenses/${e.id}`} className="flex items-center justify-between gap-3 py-3 transition hover:text-primary">
                  <span>{e.title}<small className="text-xs">{e.group_name}, {date(e.expense_date)}</small></span>
                  <span className="font-medium tabular-nums">{money(e.amount)}</span>
                </Link>
              </li>
            ))}
          </ul>
        </Card>
      </div>
    </>
  );
}
