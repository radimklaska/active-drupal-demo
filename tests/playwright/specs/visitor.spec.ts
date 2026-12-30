import { expect, test, type Page } from '@playwright/test';

const pages: { path: string; title: string; menu?: string }[] = [
  { path: '/', title: 'Drupal on shared hosting, deployed like on a platform' },
  { path: '/how-it-works', title: 'How it works' },
  { path: '/environments', title: 'Environments' },
  { path: '/backups', title: 'Backups and recovery', menu: 'Backups' },
  { path: '/automatic-updates', title: 'Automatic updates', menu: 'Updates' },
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

/** Olivero folds the menu behind a button whenever its items do not fit on one line. */
async function followMenu(page: Page, title: string): Promise<void> {
  const link = page.getByRole('navigation', { name: 'Main navigation' }).getByRole('link', { name: title });
  await expect(async () => {
    if (!(await link.isVisible())) {
      await page.locator('[data-drupal-selector="mobile-nav-button"]').click({ timeout: 1000 });
    }
    await link.click({ timeout: 2000 });
  }).toPass({ timeout: 15_000 });
}

test('the main menu leads to every page', async ({ page }) => {
  await page.goto('/');
  for (const { path, title, menu } of pages.slice(1)) {
    await followMenu(page, menu ?? title);
    await expect(page).toHaveURL(new RegExp(`${path}$`));
    await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
  }
});

test('the front page leads on to the next steps', async ({ page }) => {
  for (const { path, title } of pages.filter(({ path }) => ['/how-it-works', '/get-started'].includes(path))) {
    await page.goto('/');
    await page.getByRole('main').getByRole('link', { name: title }).click();
    await expect(page).toHaveURL(new RegExp(`${path}$`));
  }
});

test('the page about automatic updates is linked from the front page and leads to GitHub', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('main').getByRole('link', { name: 'See them at work' }).click();
  await expect(page).toHaveURL(/\/automatic-updates$/);

  const demo = 'https://github.com/radimklaska/active-drupal-demo';
  const links = {
    'The repository of this site': demo,
    'Open pull requests': `${demo}/pulls`,
    'Closed pull requests': `${demo}/pulls?q=is%3Apr+is%3Aclosed`,
    'GitHub Actions': `${demo}/actions`,
    'The tests of this site': `${demo}/tree/main/tests/playwright/specs`,
  };
  for (const [name, address] of Object.entries(links)) {
    await expect(page.getByRole('main').getByRole('link', { name, exact: true })).toHaveAttribute('href', address);
  }
});

test('the front page leads to the text about the browser tests', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('main').getByRole('link', { name: 'What the tests check' }).click();
  await expect(page).toHaveURL(/\/automatic-updates#tests$/);
  await expect(page.getByRole('heading', { name: 'The tests that decide' })).toBeInViewport();
});

test('the footer links to the source code and the documentation', async ({ page }) => {
  await page.goto('/');
  const footer = page.getByRole('contentinfo');
  const links = {
    'Source code': 'https://github.com/radimklaska/active-drupal',
    'Documentation': 'https://github.com/radimklaska/active-drupal/wiki',
    'Source of this site': 'https://github.com/radimklaska/active-drupal-demo',
  };
  for (const [name, address] of Object.entries(links)) {
    await expect(footer.getByRole('link', { name, exact: true })).toHaveAttribute('href', address);
  }
});

test('the main menu fits on one line on a desktop', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('/');
  // Olivero decides this in a script, so give it the time to fold the menu.
  await page.waitForTimeout(500);
  await expect(page.locator('[data-drupal-selector="mobile-nav-button"]')).toBeHidden();
  await expect(page.getByRole('navigation', { name: 'Main navigation' }).getByRole('link', { name: 'Get started' })).toBeVisible();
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

test('visitors find no contact form, no comments and no text formats to write with', async ({ page }) => {
  for (const path of ['/contact', '/comment/reply/node/1/comment']) {
    const response = await page.goto(path);
    expect(response?.status(), path).toBe(404);
  }
  await page.goto('/filter/tips');
  // Plain text is the fallback of Drupal and open to everybody. It allows no HTML.
  await expect(page.getByRole('main')).toContainText('No HTML tags allowed');
  await expect(page.getByRole('main')).not.toContainText('Allowed HTML tags');
});

test('an unknown address gives a proper "not found" page', async ({ page }) => {
  const response = await page.goto('/no-such-page');
  expect(response?.status()).toBe(404);
  await expect(page.getByRole('heading', { level: 1, name: 'Page not found' })).toBeVisible();
});
