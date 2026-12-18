const { test, expect } = require('@playwright/test');

const baseUrl = process.env.APP_BASE_URL || 'http://127.0.0.1:8000';

test('landing page renders and links to login', async ({ page }) => {
  await page.goto(baseUrl);
  await expect(page).toHaveTitle(/SIDANG/i);
  await expect(page.locator('a[href*="/auth"]').first()).toBeVisible();
});

test('login rejects invalid credentials', async ({ page }) => {
  await page.goto(`${baseUrl}/auth`);
  await page.fill('#identifier', 'invalid-user');
  await page.fill('#password', 'invalid-password');
  await page.click('button[type="submit"]');
  await expect(page.locator('.alert-danger')).toContainText(/salah/i);
});

test('protected route redirects unauthenticated user', async ({ page }) => {
  await page.goto(`${baseUrl}/mahasiswa/pengajuan-materi`);
  await expect(page).toHaveURL(/\/auth/);
});
