// Every Careers & Industry admin screen opens without errors (PHP notices are caught by the debug-log check at the end).
const { test, expect } = require('@playwright/test');
const { login, ourPhpErrors } = require('../helpers');

const SCREENS = [
  'admin.php?page=cic-collections',
  'admin.php?page=cic-accounts',
  'admin.php?page=cic-accounts&tab=all',
  'admin.php?page=cic-accounts&tab=pending',
  'admin.php?page=cic-orgs',
  'admin.php?page=cic-orgs&tab=subs',
  'admin.php?page=cic-orgs&tab=settings',
  'admin.php?page=cic-advising',
  'admin.php?page=cic-advising&tab=settings',
  'admin.php?page=cic-events',
  'admin.php?page=cic-events&tab=events&view=all',
  'admin.php?page=cic-events&tab=events&view=past',
  'admin.php?page=cic-events&tab=events&view=drafts&type=workshops',
  'edit.php?post_type=ci_event&post_status=trash',
  'admin.php?page=cic-events&tab=reviews',
  'admin.php?page=cic-events&tab=review-areas',
  'admin.php?page=cic-events&tab=review-survey',
  'admin.php?page=cic-reports',
  'admin.php?page=cic-settings',
  'admin.php?page=cic-settings&tab=team',
  'admin.php?page=cic-content',
  'admin.php?page=ci-snapshots',
  'admin.php?page=ci-convert',
  'edit.php?post_type=ci_inquiry',
  'admin.php?page=cic-inquiries',
  'admin.php?page=cic-orgs&move=1',
  'edit.php?post_type=page',
  'index.php',
];

test('every admin screen opens', async ({ page, request }) => {
  await login(page, 'admin');
  for (const s of SCREENS) {
    const r = await page.goto('/wp-admin/' + s);
    expect(r.status(), s).toBe(200);
    await expect(page.locator('body'), s).not.toContainText(/critical error|Fatal error|not allowed to access/i);
    await expect(page.locator('#wpbody-content'), s).toBeVisible();
  }
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('the admin screens’ tabs open too', async ({ page }) => {
  await login(page, 'admin');
  for (const s of ['admin.php?page=cic-settings', 'admin.php?page=cic-accounts', 'admin.php?page=cic-orgs', 'admin.php?page=cic-advising', 'admin.php?page=cic-events', 'admin.php?page=cic-events&tab=reviews', 'admin.php?page=cic-reports']) {
    await page.goto('/wp-admin/' + s);
    const tabs = await page.locator('.nav-tab-wrapper a.nav-tab, .cic-subnav a').evaluateAll((as) => as.map((a) => a.href));
    for (const href of tabs) {
      const r = await page.goto(href);
      expect(r.status(), href).toBe(200);
      await expect(page.locator('body'), href).not.toContainText(/critical error|Fatal error/i);
    }
  }
});

test('the Portfolio reviews tabs are listed, with no PHP errors', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-events');
  await expect(page.locator('.nav-tab-wrapper a.nav-tab', { hasText: 'Portfolio reviews' })).toBeVisible();
  await page.goto('/wp-admin/admin.php?page=cic-events&tab=reviews');
  await expect(page.locator('#rev-events')).toBeVisible();
  // Expertise Areas and the Session Survey sit under Portfolio reviews, in a row of their own
  await expect(page.locator('.cic-subnav a')).toHaveText(['Review Events', 'Expertise Areas', 'Session Survey']);
  await expect(page.locator('.cic-subnav a[aria-current="page"]')).toHaveText('Review Events');
  await page.locator('.cic-subnav a', { hasText: 'Expertise Areas' }).click();
  await expect(page.locator('.nav-tab-wrapper a.nav-tab-active')).toHaveText('Portfolio reviews');
  await expect(page.locator('#adminmenu li.wp-has-current-submenu .wp-submenu li.current a')).toHaveText('Portfolio reviews');
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('the menus: one per job, in the order of the work, then WordPress’s own', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-collections');
  const names = (await page.locator('#adminmenu > li.menu-top > a .wp-menu-name').allInnerTexts()).map((t) => t.replace(/\s*\d+$/, '').trim());
  expect(names.slice(0, 10)).toEqual(['Home', 'Accounts', 'Partners', 'Jobs', 'Events', 'Advising', 'Inquiries', 'Site Content', 'Reports', 'Settings']);
  expect(names[10]).toBe('Dashboard'); // WordPress's own, after the divider
  expect(names).toContain('WordPress settings');
  expect(names).not.toContain('Posts');
  expect(names).not.toContain('Comments');
  expect(names.filter((n) => n === 'Pages')).toEqual([]); // Pages is in Site Content
  await expect(page.locator('#adminmenu > li.wp-menu-separator').first()).toBeAttached();
  await expect(page.locator('#wp-admin-bar-new-post, #wp-admin-bar-comments')).toHaveCount(0);
  const sub = async (id) => (await page.locator(`#${id} .wp-submenu a`).allInnerTexts()).map((t) => t.replace(/\s*\d+$/, '').trim());
  expect(await sub('toplevel_page_cic-accounts')).toEqual(['All accounts', 'Needs review', 'Invitations', 'Graduating']);
  expect(await sub('toplevel_page_cic-events')).toEqual(['All events', 'Sign-ups and check-in', 'Portfolio reviews', 'Illinois Design Expo']);
  expect(await sub('toplevel_page_cic-advising')).toEqual(['Requests', 'Settings']);
  expect(await sub('menu-posts-ci_inquiry')).toEqual(['Inbox', 'Settings']);
  expect(await sub('toplevel_page_cic-settings')).toEqual(['Accounts', 'Administration', 'Emails', 'Analytics', 'Personal data', 'Guides']);
  const content = await sub('toplevel_page_cic-content');
  expect(content.slice(-2)).toEqual(['Page snapshots', 'Convert pages']);
  expect(await sub('toplevel_page_cic-orgs')).toEqual(['Organizations', 'Proposals', 'Settings']); // without Manage relationships
  expect(names).not.toContain('Knowledge'); // Knowledge is for Manage relationships only
  // without Manage relationships Jobs is Active, Closed, Application tracking, Trends and Settings, and the menu opens Active
  expect(await sub('toplevel_page_cic-jobs')).toEqual(['Active', 'Closed', 'Application tracking', 'Trends', 'Settings']);
  await page.locator('#toplevel_page_cic-jobs > a').click();
  await expect(page).toHaveURL(/admin\.php\?page=cic-jobs$/);
  await expect(page.locator('#wpbody-content h1')).toHaveText('Jobs');
  await expect(page.locator('.nav-tab-active')).toHaveText('Active');
  await expect(page.locator('.cic-jobs-table')).toBeVisible();
  // a tab's item links to its tab: no menu item is a page named after another address (admin.php?page=admin.php?…)
  for (const h of await page.locator('#adminmenu .wp-submenu a').evaluateAll((as) => as.map((x) => x.getAttribute('href')))) expect(h).not.toMatch(/page=admin\.php/);
  for (const tab of ['Closed', 'Application tracking', 'Trends', 'Settings']) {
    await page.locator('#toplevel_page_cic-jobs .wp-submenu a', { hasText: tab }).click();
    await expect(page.locator('.nav-tab-active')).toHaveText(tab);
    await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText(tab);
  }
});

test('a tab’s own menu item is the current one, and one account opens under Accounts', async ({ page }) => {
  await login(page, 'admin');
  const current = () => page.locator('#adminmenu li.wp-has-current-submenu .wp-submenu li.current a');
  await page.goto('/wp-admin/admin.php?page=cic-settings&tab=team');
  await expect(current()).toHaveText('Administration');
  await expect(page.locator('.nav-tab-active')).toHaveText('Administration');
  await expect(page.locator('#wpbody-content h2', { hasText: 'Administrators' })).toBeVisible();
  await expect(page.locator('#wpbody-content h2', { hasText: 'Permissions' })).toBeVisible();
  await page.goto('/wp-admin/admin.php?page=cic-advising&tab=settings');
  await expect(current()).toHaveText('Settings');
  await page.goto('/wp-admin/admin.php?page=cic-events');
  await expect(current()).toHaveText('All events');
  await page.goto('/wp-admin/admin.php?page=cic-accounts&user=1');
  await expect(current()).toHaveText('All accounts');
  // Accounts opens on All accounts; Needs review is its own item
  await page.goto('/wp-admin/admin.php?page=cic-accounts');
  await expect(current()).toHaveText('All accounts');
  await expect(page.locator('#wpbody-content h1')).toHaveText('Accounts');
  await expect(page.locator('.nav-tab-active')).toHaveText('All accounts');
  await page.goto('/wp-admin/admin.php?page=cic-accounts&tab=pending');
  await expect(current()).toHaveText(/^Needs review/);
  await expect(page.locator('.nav-tab-active')).toHaveText(/^Needs review/);
  // an Organization's edit screen and Add Organization open under Partners › Organizations
  await page.goto('/wp-admin/post-new.php?post_type=ci_org');
  await expect(page.locator('#adminmenu li.wp-has-current-submenu > a .wp-menu-name')).toHaveText('Partners');
  await expect(current()).toHaveText('Organizations');
  await page.goto('/wp-admin/edit.php?post_type=page');
  await expect(page.locator('#adminmenu li.wp-has-current-submenu > a .wp-menu-name')).toHaveText('Site Content');
  await expect(current()).toHaveText('Pages');
  await page.goto('/wp-admin/admin.php?page=ci-convert');
  await expect(page.locator('#adminmenu li.wp-has-current-submenu > a .wp-menu-name')).toHaveText('Site Content');
  // Advising has two tabs now; Inquiries' settings page alone draws no tab row
  await page.goto('/wp-admin/admin.php?page=cic-inquiries');
  await expect(page.locator('.nav-tab-wrapper')).toHaveCount(0);
  await expect(page.locator('#wpbody-content h1')).toHaveText('Inquiry settings');
});

test('every older admin address opens its new place', async ({ page }) => {
  await login(page, 'admin');
  for (const [from, to] of [
    ['admin.php?page=cic-settings&tab=perms', /page=cic-settings&tab=team$/],
    ['admin.php?page=cic-accounts&tab=admins', /page=cic-settings&tab=team$/],
    ['admin.php?page=cic-accounts&tab=orgs&move=1', /page=cic-orgs&move=1$/],
    ['admin.php?page=cic-accounts&tab=subs', /page=cic-orgs&tab=subs$/],
    ['admin.php?page=cic-settings&tab=relationships', /page=cic-orgs&tab=settings$/],
    ['admin.php?page=cic-relationships', /page=cic-orgs$/],
    ['admin.php?page=cic-relationships&tab=orgs', /page=cic-orgs&tab=orgs$/],
    ['admin.php?page=cic-relationships&tab=contacts&seg=tolink', /page=cic-orgs&tab=contacts&seg=tolink$/],
    ['admin.php?page=cic-relationships&tab=knowledge&kp_org=5', /page=cic-orgs&kp_org=5$/], // no Manage relationships: Partners
    ['admin.php?page=cic-orgs&tab=knowledge&kp_event=7', /page=cic-orgs&kp_event=7$/],
    ['admin.php?page=cic-relationships&tab=plans', /page=cic-events&tab=plans$/],
    ['admin.php?page=cic-orgs&tab=list', /page=cic-orgs$/],
    ['admin.php?page=cic-settings&tab=advising', /page=cic-advising&tab=settings$/],
    ['admin.php?page=cic-settings&tab=inquiries', /page=cic-inquiries$/],
    ['admin.php?page=cic-settings&tab=review-areas', /page=cic-events&tab=review-areas$/],
    ['admin.php?page=cic-settings&tab=review-survey', /page=cic-events&tab=review-survey$/],
    ['admin.php?page=cic-signups', /page=cic-events&tab=signups$/],
    ['admin.php?page=cic-settings&tab=jobs', /page=cic-jobs&tab=settings$/], // 2026-12-15: the job board feed is Jobs › Settings
    ['admin.php?page=cic-orgs&tab=saved', /page=cic-jobs&tab=saved$/], // Saved jobs is Jobs › Saved (Settings without the permission)
    ['admin.php?page=cic-relationships&tab=saved&seg=employers', /page=cic-jobs&tab=prospects$/],
    ['themes.php?page=ci-convert', /admin\.php\?page=ci-convert$/],
    ['themes.php?page=ci-snapshots', /admin\.php\?page=ci-snapshots$/],
  ]) {
    const r = await page.goto('/wp-admin/' + from);
    expect(r.status(), from).toBe(200);
    expect(page.url(), from).toMatch(to);
    await expect(page.locator('body'), from).not.toContainText(/critical error|Fatal error|not allowed to access|Cannot load/i);
  }
});
