import Link from 'next/link';
import { ArrowRight, BedDouble, Car, Gift, GraduationCap, House, Plane, ShoppingBasket, Ticket, UtensilsCrossed } from 'lucide-react';
import LightRays from '@/components/reactbits/LightRays';
import Particles from '@/components/reactbits/Particles';
import { Button } from '@/components/ui/button';
import PhoneMockup from './PhoneMockup';

/* Kartu contoh grup di belakang ponsel: biru dominan, sesekali oranye. */
const CARDS = [
  { title: 'Bali trip', total: 'Rp1.150.000', icon: Plane, art: 'from-[#8ec5ff] via-[#2f6fd6] to-[#0b1b3f]' },
  { title: 'Flat rent', total: 'Rp2.400.000', icon: House, art: 'from-[#5b7fd9] via-[#25346e] to-[#0a0f24]' },
  { title: 'Dinner out', total: 'Rp325.000', icon: UtensilsCrossed, art: 'from-[#ffc58f] via-[#c2622d] to-[#1a1530]' },
  { title: 'Fuel and tolls', total: 'Rp480.000', icon: Car, art: 'from-[#a7d8ff] via-[#3b82c4] to-[#0c2236]' },
  { title: 'Concert tickets', total: 'Rp1.500.000', icon: Ticket, art: 'from-[#9db0ff] via-[#4b45b8] to-[#110d2e]' },
  { title: 'Birthday gift', total: 'Rp270.000', icon: Gift, art: 'from-[#ffd9a8] via-[#5b86d6] to-[#0b1b3f]' },
];

const USES = [
  [Plane, 'Trips'], [House, 'Flatmates'], [UtensilsCrossed, 'Dinners'], [Car, 'Road trips'],
  [GraduationCap, 'Class events'], [ShoppingBasket, 'Groceries'], [BedDouble, 'Villa rentals'], [Gift, 'Group gifts'],
] as const;

export default function Hero() {
  return (
    <section className="relative overflow-hidden pt-32 text-center sm:pt-36">
      {/* Cahaya biru dari atas, sinar (React Bits LightRays), dan bintang (React Bits Particles). */}
      <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 h-[620px]">
        <div className="absolute inset-0 bg-[radial-gradient(42%_62%_at_50%_-6%,rgb(150_195_255/.85),rgb(60_105_200/.35)_45%,transparent_75%)]" />
        <div className="absolute inset-0 bg-[radial-gradient(26%_34%_at_82%_72%,rgb(255_130_40/.28),transparent_70%),radial-gradient(22%_30%_at_14%_58%,rgb(255_130_40/.18),transparent_70%)]" />
        <LightRays className="absolute inset-0" raysOrigin="top-center" raysColor="#9cc4ff" raysSpeed={0.7} lightSpread={0.8} rayLength={1.5} followMouse={false} opacity={0.65} />
        <Particles className="absolute inset-0" particleCount={130} particleColors={['#ffffff', '#a9ccff', '#ffc79a']} particleBaseSize={55} speed={0.04} alphaParticles />
      </div>

      <div className="rise relative px-4">
        <h1 className="mx-auto text-[clamp(2.75rem,7vw,5.75rem)] leading-[1.02] font-semibold tracking-[-0.045em]">
          Split bills without<br /><span className="bg-gradient-to-b from-[#ffd7b0] to-[#ff8a33] bg-clip-text text-transparent">doing the math</span>
        </h1>
        <p className="mx-auto mt-5 max-w-md text-lg text-[#aeb9cf]">Log who paid, and see exactly who needs to send money to whom.</p>
        <Button asChild size="lg" className="mt-7 h-12 rounded-full border-2 border-white/40 bg-gradient-to-b from-[#ffab63] to-[#f2711c] px-8 text-base text-[#1a0d03] shadow-[0_0_45px_rgb(255_130_40/.5)] hover:brightness-110">
          <Link href="/register">Get started <ArrowRight /></Link>
        </Button>
      </div>

      {/* Deretan kartu berjalan dengan ponsel di depannya. */}
      <div className="relative mt-10 h-[540px] sm:h-[660px]">
        <div className="absolute inset-x-0 top-1/2 -translate-y-1/2 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_12%,#000_88%,transparent)]">
          <ul className="marquee !gap-4" aria-label="Example groups">
            {[...CARDS, ...CARDS].map(({ title, total, icon: Icon, art }, i) => (
              <li key={i} aria-hidden={i >= CARDS.length} className={`relative flex h-52 w-48 shrink-0 flex-col justify-between overflow-hidden rounded-2xl border border-white/15 bg-gradient-to-b p-4 text-left sm:h-60 sm:w-56 ${art}`}>
                <Icon aria-hidden="true" className="size-8 text-white/90" strokeWidth={1.5} />
                <div className="relative z-10 pb-12">
                  <p className="text-sm text-white/75">{title}</p>
                  <p className="text-xl font-semibold text-white tabular-nums">{total}</p>
                </div>
                <Icon aria-hidden="true" className="absolute -top-4 -right-8 size-40 text-white/10" strokeWidth={1} />
              </li>
            ))}
          </ul>
        </div>
        <div className="rise pointer-events-none absolute top-3 left-1/2 w-[240px] -translate-x-1/2 [animation-delay:.2s] sm:w-[290px]">
          <PhoneMockup />
        </div>
      </div>

      <div className="overflow-hidden py-10 [mask-image:linear-gradient(90deg,transparent,#000_20%,#000_80%,transparent)]">
        <ul className="marquee !gap-14" aria-label="Great for">
          {[...USES, ...USES].map(([Icon, label], i) => (
            <li key={i} aria-hidden={i >= USES.length} className="flex items-center gap-2 text-lg font-semibold whitespace-nowrap text-white/40"><Icon className="size-5 text-warm/80" />{label}</li>
          ))}
        </ul>
      </div>
    </section>
  );
}
