// Browser hanya bicara ke Next.js; API, cookie Sanctum, dan PDF diteruskan ke Laravel.
const api = process.env.API_URL ?? 'http://localhost:8080';

export default {
  output: 'standalone',
  turbopack: { root: import.meta.dirname },
  outputFileTracingRoot: import.meta.dirname,
  async rewrites() {
    const proxy = [
      { source: '/api/:path*', destination: `${api}/api/:path*` },
      { source: '/sanctum/:path*', destination: `${api}/sanctum/:path*` },
      { source: '/groups/:id/report/pdf', destination: `${api}/groups/:id/report/pdf` },
      { source: '/admin/reports/expenses/pdf', destination: `${api}/admin/reports/expenses/pdf` },
    ];
    return proxy;
  },
};
