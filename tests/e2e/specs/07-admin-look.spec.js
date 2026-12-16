// The admin's look (inc/admin-ui.php, assets/admin-ui.css): the Careers & Industry colour scheme, the design system on
// Careers & Industry screens only, light and dark mode from each person's profile, and WCAG 2 AA on every Careers &
// Industry screen in both modes.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { login } = require('../helpers');

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const SCREENS = [
  'admin.php?page=cic-collections',
  'admin.php?page=cic-accounts',
  'admin.php?page=cic-accounts&tab=all',
  'admin.php?page=cic-accounts&tab=pending',
  'admin.php?page=cic-accounts&tab=invites',
  'admin.php?page=cic-accounts&tab=graduating',
  'admin.php?page=cic-orgs',
  'admin.php?page=cic-orgs&tab=subs',
  'admin.php?page=cic-orgs&tab=settings',
  'admin.php?page=cic-events',
  'admin.php?page=cic-events&tab=signups',
  'admin.php?page=cic-events&tab=reviews',
  'admin.php?page=cic-events&tab=review-areas',
  'admin.php?page=cic-events&tab=review-survey',
  'admin.php?page=cic-events&tab=expo',
  'admin.php?page=cic-advising',
  'admin.php?page=cic-advising&tab=settings',
  'edit.php?post_type=ci_inquiry',
  'admin.php?page=cic-inquiries',
  'admin.php?page=cic-content',
  'admin.php?page=cic-pathways',
  'admin.php?page=cic-pathways&tab=industries&major=gd',
  'edit.php?post_type=page',
  'admin.php?page=ci-footer',
  'admin.php?page=ci-snapshots',
  'admin.php?page=ci-convert',
  'admin.php?page=cic-reports',
  'admin.php?page=cic-reports&tab=activity',
  'admin.php?page=cic-settings',
  'admin.php?page=cic-settings&tab=team',
  'admin.php?page=cic-settings&tab=email',
  'admin.php?page=cic-jobs',
  'admin.php?page=cic-jobs&tab=closed',
  'admin.php?page=cic-jobs&tab=tracking',
  'admin.php?page=cic-jobs&tab=trends',
  'admin.php?page=cic-jobs&tab=settings',
  'admin.php?page=cic-settings&tab=analytics',
  'admin.php?page=cic-settings&tab=data',
];
const PAPER = 'rgb(248, 246, 242)'; // --paper
const DARK = 'rgb(14, 23, 40)'; // --paper in dark mode

// choose a mode on the profile screen, as a person would
async function setMode(page, label) {
  await page.goto('/wp-admin/profile.php');
  await page.locator('.cic-admin-mode').getByLabel(label, { exact: true }).check();
  await page.locator('#submit').click();
  await expect(page.locator('#message, .notice-success').first()).toBeVisible();
}
const bg = (page) => page.evaluate(() => getComputedStyle(document.body).backgroundColor);

test('Administrators get the Careers & Industry colour scheme, and a switch back stays', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('body')).toHaveClass(/admin-color-careers-industry/);
  await expect(page.locator('#colors-css')).toHaveAttribute('href', /careers-industry-core\/assets\/admin-scheme\.css/);
  // another scheme chosen on the profile is kept: the default is given once, not on every visit
  await page.goto('/wp-admin/profile.php');
  await page.locator('input[name="admin_color"][value="modern"]').check();
  await page.locator('#submit').click();
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('body')).toHaveClass(/admin-color-modern/);
  await page.goto('/wp-admin/profile.php');
  await page.locator('input[name="admin_color"][value="careers-industry"]').check();
  await page.locator('#submit').click();
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('body')).toHaveClass(/admin-color-careers-industry/);
});

test('the design system is on Careers & Industry screens only', async ({ page }) => {
  await login(page, 'admin');
  for (const s of ['admin.php?page=cic-events', 'edit.php?post_type=ci_inquiry', 'admin.php?page=ci-snapshots', 'edit.php?post_type=page']) {
    await page.goto('/wp-admin/' + s);
    await expect(page.locator('body'), s).toHaveClass(/\bcic-ui\b/);
    await expect(page.locator('#cic-admin-ui-css'), s).toHaveCount(1);
  }
  await page.goto('/wp-admin/admin.php?page=cic-events');
  // page titles in the site's display face, the rest in its sans
  expect(await page.locator('.wrap > h1').evaluate((e) => getComputedStyle(e).fontFamily)).toMatch(/Fraunces/);
  expect(await page.locator('#wpbody-content').evaluate((e) => getComputedStyle(e).fontFamily)).toMatch(/Inter Tight/);
  // the current tab is marked in orange, the way the site marks where you are
  expect(await page.locator('.nav-tab-active').evaluate((e) => getComputedStyle(e).borderBottomColor)).toBe('rgb(255, 95, 5)');
  for (const s of ['users.php', 'plugins.php', 'profile.php', 'index.php']) {
    await page.goto('/wp-admin/' + s);
    await expect(page.locator('body'), s).not.toHaveClass(/\bcic-ui\b/);
    await expect(page.locator('#cic-admin-ui-css'), s).toHaveCount(0);
  }
});

test('light or dark: each person chooses on their profile, and Match my device follows the device', async ({ page }) => {
  await login(page, 'admin');
  try {
    await page.emulateMedia({ colorScheme: 'light' });
    await setMode(page, 'Dark');
    await page.goto('/wp-admin/admin.php?page=cic-events');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    expect(await bg(page)).toBe(DARK);
    // WordPress's own screens stay light
    await page.goto('/wp-admin/users.php');
    await expect(page.locator('html')).not.toHaveAttribute('data-theme', /./);

    await page.emulateMedia({ colorScheme: 'dark' });
    await setMode(page, 'Light');
    await page.goto('/wp-admin/admin.php?page=cic-events');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
    expect(await bg(page)).toBe(PAPER);

    await setMode(page, 'Match my device');
    await page.goto('/wp-admin/admin.php?page=cic-events');
    await expect(page.locator('html')).not.toHaveAttribute('data-theme', /./);
    expect(await bg(page)).toBe(DARK);
    await page.emulateMedia({ colorScheme: 'light' });
    expect(await bg(page)).toBe(PAPER);
  } finally {
    await setMode(page, 'Match my device');
  }
});

for (const mode of ['light', 'dark']) {
  test(`Careers & Industry screens meet WCAG 2 AA (${mode} mode)`, async ({ page }) => {
    test.setTimeout(240000); // about thirty screens, each checked
    await login(page, 'admin');
    await page.emulateMedia({ colorScheme: mode });
    const problems = [];
    for (const s of SCREENS) {
      await page.goto('/wp-admin/' + s);
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
      for (const x of v) problems.push(s + ' ' + x);
    }
    expect(problems, problems.join('\n')).toEqual([]);
  });
}

// The Relationships app's screens with Manage relationships (Organizations' tabs and Events › Plan templates), each drawn
// by its own script, in both modes. The plain Organizations list is in SCREENS.
test('the Relationships app’s screens meet WCAG 2 AA in light and dark mode', async ({ page, request }) => {
  test.setTimeout(120000);
  const R = '/wp-json/ci-e2e/v1/';
  await request.post(R + 'relp-reset');
  try {
    await request.post(R + 'relp-seed', { data: { orgs: [{ name: 'E2E Look Partner', rel: 'partner' }, { name: 'E2E Look Quiet', rel: 'dormant' }] } });
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-settings&tab=team');
    await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
    await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
    const problems = [];
    for (const mode of ['light', 'dark']) {
      await page.emulateMedia({ colorScheme: mode });
      for (const tab of ['cic-orgs&tab=tasks', 'cic-orgs', 'cic-orgs&tab=contacts', 'cic-orgs&tab=io', 'cic-events&tab=plans', 'cic-jobs&tab=saved', 'cic-jobs&tab=prospects', 'cic-knowledge']) {
        await page.goto('/wp-admin/admin.php?page=' + tab);
        // Knowledge is a menu of its own, one screen with no tab row
        await expect(tab === 'cic-knowledge' ? page.locator('#cic-rel-kp-home') : page.locator('.nav-tab-active')).toBeVisible();
        await page.waitForLoadState('networkidle');
        await page.addScriptTag({ content: AXE });
        const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
          .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
        for (const x of v) problems.push(mode + ' ' + tab + ' ' + x);
      }
    }
    expect(problems, problems.join('\n')).toEqual([]);
  } finally {
    await request.post(R + 'relp-reset');
  }
});
