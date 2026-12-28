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

async function writePage(page: Page, title: string, body: string, published = true): Promise<void> {
  await page.goto('/node/add/page');
  await page.getByLabel('Title', { exact: true }).fill(title);
  const editor = page.locator('.ck-editor__editable');
  await editor.click();
  await editor.pressSequentially(body);
  await page.getByLabel('Published', { exact: true }).setChecked(published);
  await page.locator('#edit-submit').click();
  await expect(page.getByText(`${title} has been created`)).toBeVisible();
}

async function deletePage(page: Page, address: string): Promise<void> {
  await page.goto(`${address}/delete`);
  await page.locator('#edit-submit').click();
  await expect(page.getByText('has been deleted')).toBeVisible();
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

  test('a page can be written, changed and deleted, and visitors see each step', async ({ page, browser }) => {
    const title = `Browser test ${Date.now()}`;
    await signIn(page);
    await writePage(page, title, 'Written in the editor.');
    const address = page.url();

    const visitor = await browser.newContext();
    const visitorPage = await visitor.newPage();
    await visitorPage.goto(address);
    await expect(visitorPage.getByRole('heading', { level: 1, name: title })).toBeVisible();
    await expect(visitorPage.getByRole('main')).toContainText('Written in the editor.');

    // The visitor's page is in the page cache by now. A change has to clear it.
    await page.goto(`${address}/edit`);
    await page.getByLabel('Title', { exact: true }).fill(`${title}, changed`);
    await page.locator('#edit-submit').click();
    await expect(page.getByText(`${title}, changed has been updated`)).toBeVisible();
    await visitorPage.goto(address);
    await expect(visitorPage.getByRole('heading', { level: 1, name: `${title}, changed` })).toBeVisible();

    await deletePage(page, address);
    expect((await visitorPage.goto(address))?.status()).toBe(404);
    await visitor.close();
  });

  test('visitors cannot read a page that is not published', async ({ page, browser }) => {
    await signIn(page);
    await writePage(page, `Browser test draft ${Date.now()}`, 'Not ready yet.', false);
    const address = page.url();

    const visitor = await browser.newContext();
    expect((await (await visitor.newPage()).goto(address))?.status()).toBe(403);
    await visitor.close();

    await deletePage(page, address);
  });

  test('signing out ends the session', async ({ page }) => {
    await signIn(page);
    await page.goto('/user/logout');
    // Drupal asks for a confirmation when the address is opened without its token.
    await page.locator('#edit-submit').click();
    await expect(page).toHaveURL(/\/$/);
    expect((await page.goto('/admin'))?.status()).toBe(403);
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
