// Page snapshots (inc/snapshot.php): server-rendered content, rebuilt from Appearance › Page snapshots and after editor saves.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

/** The <main> the server sends, read without running any script. */
async function serverMain(request, path) {
  const html = await (await request.get(path, { headers: { 'Cache-Control': 'no-cache' } })).text();
  const m = html.match(/<main id="view"[\s\S]*?<\/main>/);
  return m ? m[0] : '';
}

test('rebuilding every snapshot gives visitors real content without JavaScript', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  const h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  // a new page made only of sections (before 1.28.0 it drew nothing, and its snapshot failed)
  const mine = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Sections only ' + Date.now(), status: 'publish', content: '<!-- wp:ci/section {"s":"credit.faq"} /-->\n\n<!-- wp:ci/section {"s":"partners.levels"} /-->' } })).json();
  // a page whose only live part draws nothing (no community partners yet), as a converted Community page: before
  // 1.32.1 its snapshot was refused as empty
  const quiet = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Quiet feature ' + Date.now(), status: 'publish', content: '<!-- wp:paragraph -->\n<p>Partners soon.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:ci/section {"s":"community.partners","c":true} /-->' } })).json();
  try {
    await page.goto('/wp-admin/themes.php?page=ci-snapshots');
    // the account pages never get one
    for (const t of ['Your Account', 'Sign In', 'Create an Account']) await expect(page.locator('table').getByText(t, { exact: true })).toHaveCount(0);
    const rows = await page.locator('tbody tr').count();
    expect(rows).toBeGreaterThan(15);
    await page.click('#ci-snap-all');
    await expect(page.locator('#ci-snap-msg')).toHaveText(new RegExp('Done: ' + rows + ' of ' + rows + ' rebuilt'), { timeout: rows * 15000 });
    await page.reload();
    await expect(page.locator('tbody .st').filter({ hasNotText: 'Up to date' })).toHaveCount(0);

    for (const path of ['/', '/resume/', '/jobs/', '/internship-credit/']) {
      const main = await serverMain(request, path);
      expect(main, path).toContain('data-snapshot="1"');
      expect(main, path).not.toContain('needs JavaScript');
      expect(main.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').length, path + ' has text').toBeGreaterThan(400);
    }
    // nothing personal in a snapshot taken while signed in as an Administrator
    expect(await serverMain(request, '/')).not.toMatch(/admin@example\.com|Ada Student/);
    // the account pages keep their plain shell
    expect(await serverMain(request, '/sign-in/')).not.toContain('data-snapshot');
    // the new page's sections are printed in their places
    const own = await serverMain(request, new URL(mine.link).pathname);
    expect(own).toContain('class="ci-native"');
    expect(own).toContain('faq-item');
    expect(own).toContain('class="tiers"');
    expect(await serverMain(request, new URL(quiet.link).pathname)).toContain('Partners soon.');
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + mine.id + '?force=true', { headers: h });
    await page.request.delete('/wp-json/wp/v2/pages/' + quiet.id + '?force=true', { headers: h });
  }
});

test('saving a page in the editor takes a new snapshot', async ({ page, request }) => {
  await login(page, 'admin');
  const [contact] = await (await request.get('/wp-json/wp/v2/pages?slug=contact&_fields=id')).json();
  await page.goto('/wp-admin/post.php?post=' + contact.id + '&action=edit');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  const title = 'Contact us (e2e ' + Date.now() + ')';
  await page.evaluate(async (title) => {
    wp.data.dispatch('core/editor').editPost({ title });
    await wp.data.dispatch('core/editor').savePost();
  }, title);
  // the hidden frame draws the page and stores it; the server then prints the new title
  await expect.poll(async () => serverMain(request, '/contact/'), { timeout: 30000 }).toContain(title.replace(/&/g, '&amp;'));
});
