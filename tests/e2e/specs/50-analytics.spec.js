// Analytics: the Settings › Analytics tab. The option is always left empty so no other spec loads PostHog.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

const TAB = '/wp-admin/admin.php?page=cic-settings&tab=analytics';

test.describe('Analytics tab', () => {
  test('saving a project API key turns analytics on, a wrong one is refused, an empty one turns it off', async ({ page }) => {
    await login(page, 'admin');
    const body = page.locator('.cic-hub-body');
    const save = async (key, project = '') => {
      await page.locator('#cic-ph-key').fill(key);
      await page.locator('#cic-ph-project').fill(project);
      await page.getByRole('button', { name: 'Save analytics settings' }).click();
    };
    try {
      await page.goto(TAB);
      await expect(page.locator('.nav-tab-active')).toHaveText('Analytics');
      await expect(body).toContainText('Analytics is off. The site loads nothing from PostHog.');

      await save('phc_e2etest');
      await expect(page.locator('.notice-success', { hasText: 'Saved.' })).toBeVisible();
      await expect(body).toContainText('Analytics is on. Recordings and events go to PostHog’s US cloud.');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php, and the Project ID.');

      await save('phc_e2etest', '12345');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php.');
      await expect(body).not.toContainText('and the Project ID');

      await save('wrong', '12345');
      await expect(page.getByText('That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.')).toHaveCount(1);
      await expect(page.locator('#cic-ph-key')).toHaveValue('phc_e2etest');
      await expect(page.locator('.notice-success', { hasText: 'Saved.' })).toHaveCount(0);

      await save('');
      await expect(body).toContainText('Analytics is off. The site loads nothing from PostHog.');
      await expect(page.locator('#cic-ph-key')).toHaveValue('');
    } finally {
      await page.goto(TAB);
      await save('');
      await expect(body).toContainText('Analytics is off.');
    }
  });
});
