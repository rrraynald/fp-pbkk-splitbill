'use client';

import { money } from '@/lib/format';
import { State, useApi } from './kit';

const SIZE = 520;
const R = 190;

/** Peta "siapa bayar siapa": anggota melingkar, garis bergerak dari yang berutang ke penerima. */
export default function MoneyMap({ groupId }: { groupId: number }) {
  const { data, error } = useApi<{ data: any }>(`/groups/${groupId}/balances`);
  if (!data) return <State error={error} />;
  const { members, suggestions } = data.data;
  const id = (m: any) => m.member_id ?? m.id;
  const spot = new Map<number, { x: number; y: number }>(members.map((m: any, i: number) => {
    const angle = (i / members.length) * Math.PI * 2 - Math.PI / 2;
    return [id(m), { x: SIZE / 2 + Math.cos(angle) * R, y: SIZE / 2 + Math.sin(angle) * R }];
  }));
  const node = Math.max(30, Math.min(56, 400 / members.length));

  return (
    <div className="map">
      <svg viewBox={`0 0 ${SIZE} ${SIZE}`} role="img" aria-label={suggestions.length ? 'Who pays whom; details are in the list' : 'Everyone is settled up'}>
        <defs>
          <marker id="tip" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto"><path d="M0 0L10 5L0 10z" fill="#5b9bf5" /></marker>
        </defs>
        {suggestions.map((s: any) => {
          const a = spot.get(s.from.id), b = spot.get(s.to.id);
          if (!a || !b) return null;
          const length = Math.hypot(b.x - a.x, b.y - a.y);
          const ux = (b.x - a.x) / length, uy = (b.y - a.y) / length;
          return <line key={`${s.from.id}-${s.to.id}`} className="flow" markerEnd="url(#tip)"
            x1={a.x + ux * node} y1={a.y + uy * node} x2={b.x - ux * (node + 8)} y2={b.y - uy * (node + 8)} />;
        })}
        {members.map((m: any) => {
          const p = spot.get(id(m))!;
          return (
            <g key={id(m)} transform={`translate(${p.x} ${p.y})`}>
              <circle r={node} className={m.net > 0 ? 'in' : m.net < 0 ? 'out' : 'even'} />
              <text textAnchor="middle" dy="5">{m.name.split(' ')[0].slice(0, 9)}</text>
            </g>
          );
        })}
      </svg>
      <ul className="map-list">
        {suggestions.length ? suggestions.map((s: any) => (
          <li key={`${s.from.id}-${s.to.id}`}><span><b>{s.from.name}</b> pays <b>{s.to.name}</b></span><strong>{money(s.amount)}</strong></li>
        )) : <li><span>Everyone is settled up.</span></li>}
      </ul>
    </div>
  );
}
