'use client';

import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { money } from '@/lib/format';

/** Kalkulator bagi rata, rumusnya sama dengan server: floor, sisa Rp1 dari orang pertama. */
export default function Calculator() {
  const [total, setTotal] = useState('250000');
  const [count, setCount] = useState(4);
  const amount = Math.min(Math.max(parseInt(total, 10) || 0, 0), 1e9);
  return (
    <div className="grid gap-5">
      <div className="grid gap-4 sm:grid-cols-2">
        <label className="grid gap-2 text-sm">
          Bill total (Rp)
          <Input type="number" inputMode="numeric" min={0} step={1000} value={total} onChange={(e) => setTotal(e.target.value)} className="h-12 text-xl tabular-nums md:text-xl" />
        </label>
        <label className="grid gap-2 text-sm">
          Split between {count} people
          <input type="range" min={2} max={8} value={count} onChange={(e) => setCount(Number(e.target.value))} className="h-12 w-full accent-[var(--primary)]" />
        </label>
      </div>
      <ul className="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-live="polite">
        {Array.from({ length: count }, (_, i) => (
          <li key={i} className="rise rounded-lg border bg-white/[.03] px-3 py-3">
            <span className="muted block text-xs">Person {i + 1}</span>
            <span className="font-medium tabular-nums">{money(Math.floor(amount / count) + (i < amount % count ? 1 : 0))}</span>
          </li>
        ))}
      </ul>
    </div>
  );
}
