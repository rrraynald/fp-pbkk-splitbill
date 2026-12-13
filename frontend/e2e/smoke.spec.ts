import { expect, test } from '@playwright/test';

// Memakai akun demo dari DemoSeeder (andi@splitbill.test / password), hanya untuk lokal.
test('login, buka grup, lihat saldo dan pelunasan', async ({ page }) => {
  await page.goto('/login');
  await page.getByLabel(/email/i).fill('andi@splitbill.test');
  await page.getByLabel(/password/i).fill('password');
  await page.getByRole('button', { name: /sign in|log in|login/i }).click();

  await page.getByText('Liburan Bali').first().click();
  await expect(page.getByRole('tab', { name: 'Expenses' })).toBeVisible();

  await page.getByRole('tab', { name: 'Balances' }).click();
  await expect(page.getByText('Suggested payments')).toBeVisible();

  await page.getByRole('tab', { name: 'Payments' }).click();
  await expect(page.getByRole('tabpanel')).toBeVisible();
});
