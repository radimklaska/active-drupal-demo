import { expect, test, type Page } from '@playwright/test';

const user = process.env.DRUPAL_ADMIN_USER ?? 'admin';
const password = process.env.DRUPAL_ADMIN_PASSWORD;

async function signIn(page: Page): Promise<void> {
  await page.goto('/user/login');
  await page.locator('#edit-name').fill(user);
  await page.locator('#edit-pass').fill(password!);
  await page.locator('#user-login-form #edit-submit').click();
  await expect(page).toHaveURL(/\/user\/\d+/);
}

test('a wrong password is refused', async ({ page }) => {
  await page.goto('/user/login');
  await page.locator('#edit-name').fill('nobody');
  await page.locator('#edit-pass').fill('wrong');
  await page.locator('#user-login-form #edit-submit').click();
  await expect(page.getByText('Unrecognized username or password')).toBeVisible();
});

test.describe('signed in as an administrator', () => {
  test.skip(!password, 'Set DRUPAL_ADMIN_PASSWORD to run these tests.');

  test('a page can be written, read by visitors and deleted', async ({ page, browser }) => {
    const title = `Browser test ${Date.now()}`;
    await signIn(page);

    await page.goto('/node/add/page');
    await page.getByLabel('Title', { exact: true }).fill(title);
    const editor = page.locator('.ck-editor__editable');
    await editor.click();
    await editor.pressSequentially('Written in the editor.');
    await page.locator('#edit-submit').click();
    await expect(page.getByText(`${title} has been created`)).toBeVisible();
    const address = page.url();

    const visitor = await browser.newContext();
    const visitorPage = await visitor.newPage();
    await visitorPage.goto(address);
    await expect(visitorPage.getByRole('heading', { level: 1, name: title })).toBeVisible();
    await expect(visitorPage.getByRole('main')).toContainText('Written in the editor.');

    await page.goto(`${address}/delete`);
    await page.locator('#edit-submit').click();
    await expect(page.getByText(`${title} has been deleted`)).toBeVisible();
    expect((await visitorPage.goto(address))?.status()).toBe(404);
    await visitor.close();
  });

  test('the administration works', async ({ page }) => {
    await signIn(page);
    for (const path of ['/admin/content', '/admin/structure/block', '/admin/modules', '/admin/reports/status', '/admin/config/development/configuration']) {
      const response = await page.goto(path);
      expect(response?.status(), path).toBe(200);
      await expect(page.getByRole('heading', { level: 1 }).first(), path).toBeVisible();
    }
  });
});
