'use client';

import { Card } from '@/components/ui/card';
import Chart from 'chart.js/auto';
import { useEffect, useRef } from 'react';
import { money } from '@/lib/format';

Chart.defaults.color = '#939db2';
Chart.defaults.borderColor = 'rgba(255,255,255,0.1)';

function Canvas({ label, config }: { label: string; config: any }) {
  const ref = useRef<HTMLCanvasElement>(null);
  useEffect(() => {
    const chart = new Chart(ref.current!, config);
    return () => chart.destroy();
  }, [config]);
  return <canvas ref={ref} role="img" aria-label={label} />;
}

const month = (ym: string) => new Date(`${ym}-01T00:00:00`).toLocaleDateString('en-GB', { month: 'short', year: 'numeric' });
const tooltip = { callbacks: { label: (ctx: any) => ` ${money(ctx.parsed.y ?? ctx.parsed)}` } };

export default function Charts({ data, subject }: { data: any; subject: string }) {
  const category = {
    type: 'doughnut',
    data: {
      labels: data.by_category.map((c: any) => c.name),
      datasets: [{ data: data.by_category.map((c: any) => c.total), backgroundColor: data.by_category.map((c: any) => c.color), borderWidth: 0 }],
    },
    options: { maintainAspectRatio: false, cutout: '68%', plugins: { tooltip, legend: { position: 'right' } } },
  };
  const monthly = {
    type: 'bar',
    data: { labels: data.monthly.map((m: any) => month(m.month)), datasets: [{ data: data.monthly.map((m: any) => m.total), backgroundColor: '#5b9bf5', borderRadius: 6 }] },
    options: {
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip },
      scales: { x: { grid: { display: false } }, y: { ticks: { callback: (v: number) => money(v) } } },
    },
  };
  return (
    <div className="split">
      <Card className="gap-4 px-6">
        <h2>{subject} by category</h2>
        <div className="chart">{data.by_category.length ? <Canvas label={`${subject} by category`} config={category} /> : <p className="state">No data yet.</p>}</div>
      </Card>
      <Card className="gap-4 px-6">
        <h2>{subject}, last 6 months</h2>
        <div className="chart">{data.monthly.length ? <Canvas label={`${subject} by month`} config={monthly} /> : <p className="state">No data yet.</p>}</div>
      </Card>
    </div>
  );
}
