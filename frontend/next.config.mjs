const api = process.env.API_URL ?? 'http://localhost:8080';

if (process.env.VERCEL && !process.env.API_URL) {
  throw new Error('Isi environment variable API_URL di Vercel, contoh: https://api.contoh.com (tanpa garis miring di akhir).');
}

export default {
  output: process.env.VERCEL ? undefined : 'standalone',
  turbopack: { root: import.meta.dirname },
  outputFileTracingRoot: import.meta.dirname,
  async rewrites() {
    const proxy = [
      { source: '/api/:path*', destination: `${api}/api/:path*` },
      { source: '/sanctum/:path*', destination: `${api}/sanctum/:path*` },
      { source: '/groups/:id/report/pdf', destination: `${api}/groups/:id/report/pdf` },
      { source: '/groups/:id/report/csv', destination: `${api}/groups/:id/report/csv` },
      { source: '/admin/reports/expenses/pdf', destination: `${api}/admin/reports/expenses/pdf` },
    ];
    return proxy;
  },
};
