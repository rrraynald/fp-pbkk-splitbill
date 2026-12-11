import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowRight, FileDown, ReceiptText, UserPlus, Users } from 'lucide-react';
import Hero from '@/components/site/Hero';
import SiteNav from '@/components/site/SiteNav';
import Calculator from '@/components/site/Calculator';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';

export const metadata: Metadata = { title: 'SplitBill: split bills with your group' };

const STEPS = [
  { icon: Users, title: 'Create a group', text: 'Name it, then add friends by email.' },
  { icon: UserPlus, title: 'Add guests', text: 'Friends without an account only need a name.' },
  { icon: ReceiptText, title: 'Log a bill', text: 'Say who paid and who joined in.' },
  { icon: FileDown, title: 'Get a report', text: 'A PDF summary of the group for any date range.' },
];

const FAQ = [
  ['Does everyone need an account?', 'No. The group owner can add guests with just their name.'],
  ['Does SplitBill send money?', 'No. You transfer as usual, then record the payment in the group.'],
  ['Can a bill be split unevenly?', 'Yes. Enter an amount for each person, or split by percentage.'],
  ['What if a bill does not divide evenly?', 'The remainder is shared out Rp1 per person, so the total stays exact.'],
];

const Heading = ({ children, text }: { children: React.ReactNode; text: string }) => (
  <div className="mx-auto mb-12 max-w-2xl text-center">
    <h2 className="text-4xl leading-tight sm:text-5xl">{children}</h2>
    <p className="muted mt-4 text-lg">{text}</p>
  </div>
);

export default function Landing() {
  return (
    <>
      <SiteNav />

      <main>
        <Hero />

        {/* Bento fitur */}
        <section id="fitur" className="wrap scroll-mt-24 py-24">
          <Heading text="Three ways to split, one list of who pays whom.">The math is <span className="text-warm">done for you</span></Heading>
          <div className="grid gap-4 md:grid-cols-5">
            <Card className="lit gap-5 p-7 md:col-span-3">
              <div><h3>Try splitting a bill</h3><p className="muted mt-1">Enter the total, then slide the number of people.</p></div>
              <Calculator />
            </Card>
            <Card className="lit gap-5 p-7 md:col-span-2">
              <div><h3>As few transfers as possible</h3><p className="muted mt-1">Debts inside the group are simplified into just a few payments.</p></div>
              <svg viewBox="0 0 320 240" className="map w-full" role="img" aria-label="Budi and Citra each send money to Andi">
                <line className="flow" x1="82" y1="178" x2="142" y2="82" />
                <line className="flow" x1="238" y1="178" x2="178" y2="82" />
                <circle className="in" cx="160" cy="54" r="36" /><circle cx="66" cy="200" r="32" /><circle cx="254" cy="200" r="32" />
                <text x="160" y="60" textAnchor="middle">Andi</text><text x="66" y="206" textAnchor="middle">Budi</text><text x="254" y="206" textAnchor="middle">Citra</text>
              </svg>
            </Card>
          </div>
        </section>

        {/* Cara kerja */}
        <section id="cara" className="wrap scroll-mt-24 py-24">
          <Heading text="From an empty group to everyone settled up.">How it <span className="text-warm">works</span></Heading>
          <ol className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {STEPS.map(({ icon: Icon, title, text }, i) => (
              <li key={title}>
                <Card className={`h-full gap-3 p-6 transition hover:-translate-y-1 ${i % 2 ? 'hover:border-warm/60' : 'hover:border-primary/50'}`}>
                  <span className={`mb-8 grid size-11 place-items-center rounded-xl border ${i % 2 ? 'border-warm/30 bg-warm/10 text-warm' : 'border-primary/30 bg-primary/10 text-primary'}`}><Icon className="size-5" /></span>
                  <h3>{title}</h3>
                  <p className="muted text-sm">{text}</p>
                </Card>
              </li>
            ))}
          </ol>
        </section>

        {/* Tanya jawab */}
        <section id="tanya" className="wrap scroll-mt-24 py-24">
          <Heading text="What people ask before creating a group.">Common <span className="text-warm">questions</span></Heading>
          <Accordion type="single" collapsible defaultValue={FAQ[0][0]} className="mx-auto max-w-2xl">
            {FAQ.map(([q, a]) => (
              <AccordionItem key={q} value={q}>
                <AccordionTrigger className="text-base">{q}</AccordionTrigger>
                <AccordionContent className="muted text-base">{a}</AccordionContent>
              </AccordionItem>
            ))}
          </Accordion>
        </section>

        {/* Ajakan di atas garis cahaya */}
        <section className="relative overflow-hidden px-4 py-32">
          <div aria-hidden="true" className="streaks"><i /><i /><i /></div>
          <div className="glass relative mx-auto max-w-xl rounded-3xl p-10 text-center">
            <h2 className="text-3xl sm:text-4xl">Start your first group</h2>
            <p className="muted mt-3">Sign up, create a group, and add your people.</p>
            <Button asChild size="lg" className="mt-7 rounded-full bg-warm px-8 text-[#1a0d03] hover:bg-warm/90"><Link href="/register">Create account</Link></Button>
          </div>
        </section>
      </main>

      <footer className="overflow-hidden pt-8">
        <p aria-hidden="true" className="giant-word">SplitBill</p>
        <p className="muted border-t py-6 text-center text-sm">© 2026 SplitBill · Shared expense tracker</p>
      </footer>
    </>
  );
}
