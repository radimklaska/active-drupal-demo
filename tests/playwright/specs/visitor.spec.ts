import { expect, test } from '@playwright/test';

const pages = [
  { path: '/', title: 'Drupal on shared hosting, deployed like on a platform' },
  { path: '/how-it-works', title: 'How it works' },
  { path: '/environments', title: 'Environments' },
  { path: '/backups', title: 'Backups and recovery' },
  { path: '/get-started', title: 'Get started' },
];

for (const { path, title } of pages) {
  test(`${path} is complete`, async ({ page, baseURL }) => {
    const problems: string[] = [];
    page.on('pageerror', (error) => problems.push(`script error: ${error.message}`));
    page.on('response', (response) => {
      if (response.url().startsWith(baseURL!) && response.status() >= 400) {
        problems.push(`${response.status()} ${response.url()}`);
      }
    });

    const response = await page.goto(path);

    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
    // The theme is applied: Olivero brings its own font.
    await expect(page.locator('body')).toHaveCSS('font-family', /metropolis/i);
    await expect(page.getByRole('contentinfo')).toContainText(/Release: |does not run from a deployed release/);
    expect(problems).toEqual([]);
  });
}

test('the main menu leads to every page', async ({ page }) => {
  await page.goto('/');
  for (const { path, title } of pages.slice(1)) {
    await page.getByRole('navigation', { name: 'Main navigation' }).getByRole('link', { name: title }).click();
    await expect(page).toHaveURL(new RegExp(`${path}$`));
    await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
  }
});

test('the menu opens on a phone', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');
  const link = page.getByRole('navigation', { name: 'Main navigation' }).getByRole('link', { name: 'Environments' });
  await expect(link).toBeHidden();

  await page.locator('[data-drupal-selector="mobile-nav-button"]').click();
  await link.click();

  await expect(page.getByRole('heading', { level: 1, name: 'Environments' })).toBeVisible();
});

test('visitors cannot register or see the administration', async ({ page }) => {
  for (const path of ['/user/register', '/admin', '/node/add/page']) {
    const response = await page.goto(path);
    expect(response?.status(), path).toBe(403);
  }
});

test('an unknown address gives a proper "not found" page', async ({ page }) => {
  const response = await page.goto('/no-such-page');
  expect(response?.status()).toBe(404);
  await expect(page.getByRole('heading', { level: 1, name: 'Page not found' })).toBeVisible();
});
