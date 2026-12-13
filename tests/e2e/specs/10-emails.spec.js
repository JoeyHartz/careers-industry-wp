// Emails: every automatic email is listed on Settings › Email; its wording can be edited, previewed, tested and reset;
// an email can't lose the link or code it needs; alerts go to the address set for them.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail, linkIn } = require('../helpers');

const EMAILS = '/wp-admin/admin.php?page=cic-settings&tab=email';
test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });

async function openEmail(page, label) {
  await page.goto(EMAILS);
  await page.locator('.cic-em-t a', { hasText: new RegExp('^' + label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$') }).click();
  await expect(page.locator('h2.title')).toHaveText(label);
}
const act = (page, name) => page.locator('input[name="cic_email_act_' + name + '"]').click();

test('every email is listed, and the list can be searched', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EMAILS);
  expect(await page.locator('.cic-em-t tbody tr').count()).toBeGreaterThan(40);
  for (const g of ['Accounts', 'Advising', 'Sign-in', 'Partners', 'Events', 'Portfolio reviews']) await expect(page.locator('h3.cic-em-g', { hasText: g }).first()).toBeVisible();
  // the Portfolio reviews group holds all seventeen of its emails
  const group = page.locator('h3.cic-em-g', { hasText: 'Portfolio reviews' }).first();
  expect(await group.locator('xpath=following-sibling::table[1]').locator('tbody tr').count()).toBe(17);
  await page.fill('#cic-em-q', 'password');
  const shown = await page.locator('.cic-em-t tbody tr:not([hidden])').count();
  expect(shown).toBeGreaterThan(0);
  expect(shown).toBeLessThan(10);
});

test('an edited email is the one sent; a test goes to you; back to the original restores it', async ({ page, request }) => {
  await login(page, 'admin');
  await openEmail(page, 'Request received (to the student)');
  await page.fill('#cic-em-sub', 'Thanks {first}, your request is in');
  await page.fill('#cic-em-body', '# Hello {first}\n\nWe’ll confirm soon.\n\n{details}\n\n~ [Cancel]({cancel_url})');
  await act(page, 'preview');
  await expect(page.locator('#cic-email-preview + p')).toContainText('Thanks');
  // a test, with example details, to the person editing
  await clearMail(request);
  await act(page, 'test');
  await expect(page.locator('.notice-success')).toContainText('Test sent');
  const t = await waitForMail(request, (m) => /^\[Test\] Thanks /.test(m.subject));
  expect(t.to).toContain('admin@example.com');
  expect(t.message).toContain('We’ll confirm soon.');
  await act(page, 'save');
  await expect(page.locator('.notice-success')).toContainText('Saved');

  // a real request sends the edited wording
  await clearMail(request);
  const adv = await (await request.get('/wp-json/ci/v1/advising')).json();
  const open = adv.days.flatMap((d) => d.slots).filter((s) => s.open);
  expect(open.length, 'an open advising time').toBeGreaterThan(0);
  const slot = open[Math.min(5, open.length - 1)]; // fewer are open late in the week
  const email = 'edit.check.' + Date.now() + '@illinois.edu';
  const r = await request.post('/wp-json/ci/v1/advising/request', { data: { ts: slot.ts, name: 'Edie Check', email, topic: 'Resume', format: 'in-person' } });
  expect(r.status()).toBe(201);
  const m = await waitForMail(request, (x) => x.to.includes(email));
  expect(m.subject).toBe('Thanks Edie, your request is in');
  expect(m.message).toContain('Hello Edie');
  expect(linkIn(m, /cic_adv=|adv_cancel|action=cancel|cancel/)).toBeTruthy();

  // back to the original
  await openEmail(page, 'Request received (to the student)');
  page.once('dialog', (d) => d.accept());
  await page.locator('button', { hasText: 'Back to the original' }).click();
  await expect(page.locator('.notice-success')).toContainText('original');
  await expect(page.locator('#cic-em-sub')).toHaveValue('We got your advising request');
});

test('an email can’t be saved without the code or link it needs', async ({ page }) => {
  await login(page, 'admin');
  await openEmail(page, (await (async () => { await page.goto(EMAILS); return (await page.locator('.cic-em-t tbody tr', { hasText: /code/i }).first().locator('a b').textContent()).trim(); })()));
  const before = await page.locator('#cic-em-body').inputValue();
  expect(before).toContain('{code}');
  await page.fill('#cic-em-body', before.replace(/\{code\}/g, 'your code'));
  await page.fill('#cic-em-sub', 'Your sign-in code');
  await act(page, 'save');
  await expect(page.locator('.notice-error')).toContainText('{code}');
  // nothing saved: the list still says Original
  await page.goto(EMAILS);
  await expect(page.locator('.cic-em-t tbody tr', { hasText: /code/i }).first()).toContainText('Original');
});

test('alerts about new partner accounts go to the address set for them', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EMAILS);
  await page.fill('#cic-notify-accounts', 'accounts-desk@example.com');
  await page.locator('form[action="options.php"] #submit').click();
  await expect(page.locator('.notice-success')).toBeVisible();
  try {
    // a partner signs up, confirms their email and sets up two-step verification: then they're ready for review
    await clearMail(request);
    const pass = 'Partner-e2e-Pass1!', email = 'notify.' + Date.now() + '@acme-e2e.example';
    expect((await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'employer', first: 'Nia', last: 'Notify', email, title: 'Lead', org: 'Acme', password: pass, agree: true } })).status()).toBe(201);
    await request.post(linkIn(await waitForMail(request, (x) => x.to.includes(email) && /cic_verify=/.test(x.message)), /cic_verify=/)) // the button: opening the link only asks;
    await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: pass } });
    await request.post('/wp-json/ci/v1/auth/setup', { data: { method: 'email' } });
    const codeMail = await waitForMail(request, (x) => x.to.includes(email) && /\b\d{6}\b/.test(x.subject + x.message.replace(/<[^>]+>/g, ' ')) && !/cic_verify=/.test(x.message));
    const code = (codeMail.subject + ' ' + codeMail.message.replace(/<[^>]+>/g, ' ')).match(/\b(\d{6})\b/)[1];
    expect((await request.post('/wp-json/ci/v1/auth/setup/confirm', { data: { code } })).status()).toBe(200);
    const alert = await waitForMail(request, (x) => x.to.includes('accounts-desk@example.com'));
    expect(alert.message).toContain('Nia');
  } finally {
    await page.goto(EMAILS);
    await page.fill('#cic-notify-accounts', '');
    await page.locator('form[action="options.php"] #submit').click();
  }
});
