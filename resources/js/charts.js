import Chart from 'chart.js/auto';
import { h, money } from './ui';

const monthLabel = (ym) => new Date(`${ym}-01T00:00:00`).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
const tooltip = { callbacks: { label: (ctx) => ` ${money(ctx.parsed.y ?? ctx.parsed)}` } };

function draw(box, rows, config) {
    if (!rows.length) {
        box.replaceChildren(h('p', { class: 'text-muted text-center py-5 mb-0' }, 'Belum ada data.'));
        return;
    }
    const canvas = h('canvas', { role: 'img', 'aria-label': box.dataset.label });
    box.replaceChildren(canvas);
    new Chart(canvas, { ...config, options: { maintainAspectRatio: false, ...config.options } });
}

/** Grafik per kategori (doughnut) dan per bulan (bar) dari data dashboard. */
export function renderCharts(root, data) {
    draw(root.querySelector('[data-chart="category"]'), data.by_category, {
        type: 'doughnut',
        data: {
            labels: data.by_category.map((c) => c.name),
            datasets: [{ data: data.by_category.map((c) => c.total), backgroundColor: data.by_category.map((c) => c.color) }],
        },
        options: { plugins: { tooltip } },
    });
    draw(root.querySelector('[data-chart="monthly"]'), data.monthly, {
        type: 'bar',
        data: {
            labels: data.monthly.map((m) => monthLabel(m.month)),
            datasets: [{ data: data.monthly.map((m) => m.total), backgroundColor: '#0d6efd' }],
        },
        options: { plugins: { legend: { display: false }, tooltip }, scales: { y: { ticks: { callback: (v) => money(v) } } } },
    });
}
