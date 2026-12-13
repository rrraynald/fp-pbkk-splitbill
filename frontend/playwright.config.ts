import { defineConfig } from '@playwright/test';

// Smoke test end-to-end. Jalankan setelah `docker compose up -d` (SEED_DEMO=true):
//   cd frontend && npx playwright install chromium && npm run e2e
export default defineConfig({
  testDir: './e2e',
  timeout: 30_000,
  use: { baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:3001' },
});
