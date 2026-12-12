// Personal data (careers-industry-core/inc/privacy.php): WordPress's export and erase tools find everything the plugin
// keeps about a person, by email; deleting an account removes the records that held its email; the privacy policy guide
// has the plugin's summary; and deleting the plugin removes its data only when that's turned on.
const { test, expect } = require('@playwright/test');
const { login, runCron, mail, clearMail, waitForMail, restNonce } = require('../helpers');

const setup = async (request, kind) => (await request.post('/wp-json/ci-e2e/v1/privacy/setup' + (kind ? '?kind=' + kind : ''))).json();
const run = async (request, what, email) => (await request.post('/wp-json/ci-e2e/v1/privacy/run?what=' + what + '&email=' + encodeURIComponent(email || ''))).json();

test('export finds everything the plugin keeps about a person, without secrets', async ({ request }) => {
  const p = await setup(request);
  const ex = await run(request, 'export', p.email);
  for (const g of ['cic-account', 'cic-consent', 'cic-files', 'cic-signups', 'cic-jobs', 'cic-advising', 'cic-email', 'cic-log']) {
    expect(ex[g], g).toHaveLength(1);
  }
  expect(ex['cic-inquiries'], 'inquiries, the one in the Trash too').toHaveLength(2);
  const all = JSON.stringify(ex);
  for (const s of ['Industrial design student', '217-555-0100', 'Pat-Resume.pdf', 'Portfolio Review Night', 'job-abc', 'Please look at my resume', 'Hello there', 'An older message, in the Trash', 'Your request']) expect(all, s).toContain(s);
  expect(all, 'Career Interests, by name').toMatch(/Career interests.{1,40}Pathways: Brand & identity\./);
  // secrets are never exported, and files are listed, not copied out
  expect(all).not.toContain('SECRET-2FA-XYZ');
  expect(all).not.toContain('%PDF');
  // an address with no account still finds the forms it sent
  const stranger = await run(request, 'export', 'nobody-' + Date.now() + '@example.com');
  expect(Object.values(stranger).every((x) => x.length === 0)).toBe(true);
  await run(request, 'delete', p.email);
});

test('erase removes the personal data and keeps the account', async ({ request }) => {
  const p = await setup(request);
  const er = await run(request, 'erase', p.email);
  expect(er['cic-account'].items_removed).toBe(true);
  expect(er['cic-account'].items_retained).toBe(true);
  expect(er['cic-account'].messages.join(' ')).toContain('account itself');
  const s = await run(request, 'state', p.email);
  expect(s.user).toBe(true);
  // only what the account needs to work: its state, and its two-step sign-in (erasing must not switch that off)
  expect(s.meta.sort()).toEqual(['cic_2fa_secret', 'cic_status']);
  expect(s).toMatchObject({ file: false, signups: 0, consent: 0, mailq: 0, logDetail: '', advising: 0, inquiries: 0 });
  // nothing left to export
  const ex = await run(request, 'export', p.email);
  for (const g of ['cic-consent', 'cic-files', 'cic-signups', 'cic-jobs', 'cic-advising', 'cic-inquiries', 'cic-email']) expect(ex[g], g).toHaveLength(0);
  await run(request, 'delete', p.email);
});

test('deleting an account also removes the advising requests, inquiries and emails tied to it', async ({ request }) => {
  const p = await setup(request);
  expect((await run(request, 'delete', p.email)).deleted).toBe(true);
  const s = await run(request, 'state', p.email);
  expect(s).toMatchObject({ user: false, advising: 0, inquiries: 0, mailq: 0, file: false });
});

test('deleting an unconfirmed sign-up that used someone else’s address leaves that person’s inquiries alone', async ({ request }) => {
  const p = await setup(request, 'unverified');
  expect((await run(request, 'delete', p.email)).deleted).toBe(true);
  const s = await run(request, 'state', p.email);
  expect(s.user).toBe(false);
  expect(s.inquiries, 'the real owner’s inquiry').toBe(1);
  // the owner can still have it erased on request
  await run(request, 'erase', p.email);
  expect((await run(request, 'state', p.email)).inquiries).toBe(0);
});

test('the privacy guide has the plugin’s summary, and deleting the plugin keeps its data unless that’s turned on', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/options-privacy.php?tab=policyguide');
  await expect(page.getByText('Careers & Industry Core').first()).toBeVisible();
  await expect(page.locator('body')).toContainText('private folder that isn’t reachable from the web');

  // Settings › Personal data: off by default, can be turned on and off
  await page.goto('/wp-admin/admin.php?page=cic-settings&tab=data');
  const box = page.getByLabel('Also delete all of its data');
  await expect(box).not.toBeChecked();
  await expect(page.locator('.wrap a', { hasText: 'Export Personal Data' }).first()).toHaveAttribute('href', /export-personal-data\.php/);
  await box.check();
  await Promise.all([page.waitForNavigation(), page.click('#submit')]);
  await expect(page.locator('.notice-success')).toContainText('Saved');
  await expect(page.getByLabel('Also delete all of its data')).toBeChecked();
  await page.getByLabel('Also delete all of its data').uncheck();
  await Promise.all([page.waitForNavigation(), page.click('#submit')]);
  await expect(page.getByLabel('Also delete all of its data')).not.toBeChecked();

  // off: uninstalling leaves every table in place
  expect((await run(request, 'uninstall-off')).tables).toBe(24);
  // what turning it on would remove (not run on the shared test site)
  const dry = await run(request, 'uninstall-dry');
  expect(dry.tables.map((t) => t.replace(/^.*?cic_/, 'cic_')).sort()).toEqual(['cic_consent', 'cic_expo_answers', 'cic_expo_attendees', 'cic_expo_choices', 'cic_expo_entries', 'cic_expo_expos', 'cic_expo_items', 'cic_expo_packages', 'cic_expo_people', 'cic_expo_pitches', 'cic_expo_regs', 'cic_expo_reps', 'cic_expo_returns', 'cic_expo_spaces', 'cic_expo_surveys', 'cic_invites', 'cic_log', 'cic_mailq', 'cic_rev_answers', 'cic_rev_events', 'cic_rev_reviewers', 'cic_rev_sessions', 'cic_rev_waitlist', 'cic_signups']);
  expect(dry.post_types).toEqual(expect.arrayContaining(['ci_adv_request', 'ci_inquiry', 'ci_job_sub', 'ci_employer', 'ci_alumni']));
  expect(dry.roles).toEqual(expect.arrayContaining(['ci_student', 'ci_employer', 'ci_alumni']));
  expect(dry.posts).toBeGreaterThan(0);
  expect(dry.options).toBeGreaterThan(5);
  expect(dry.folders.length).toBeGreaterThan(0);
  // and the dry run removed nothing
  expect((await run(request, 'uninstall-off')).tables).toBe(24);
});

test('Portfolio review sign-ups are exported and erased by email, with or without an account', async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  const email = 'rev.priv.' + Date.now() + '@example.com';
  await request.post('/wp-json/ci-e2e/v1/rev-seed'); // a new site has no Review Event until the test ones are made
  await runCron(request, 'cic_rev_hourly');
  const ev = await (await request.get('/wp-json/ci-e2e/v1/rev-event')).json();
  const r = await request.post('/wp-json/ci/v1/reviews/' + ev.id + '/reviewers', { data: { name: 'Pri Vacy', email, areas: ['Motion'], bio: 'Private bio text' } });
  expect(r.status()).toBe(201);
  const ex = await run(request, 'export', email);
  expect(ex['rev_reviewers']).toHaveLength(1);
  const all = JSON.stringify(ex['rev_reviewers']);
  expect(all).toContain('Portfolio review sign-ups');
  expect(all).toContain('Pri Vacy');
  expect(all).toContain('Private bio text');
  expect(all).not.toMatch(/[0-9a-f]{64}/); // the private link's token is a secret: never exported
  const er = await run(request, 'erase', email);
  expect(er['rev_reviewers'].items_removed).toBe(true);
  expect((await run(request, 'export', email))['rev_reviewers']).toHaveLength(0);
});

test('Portfolio review sessions are exported and erased for the student; erasing a Reviewer cancels their booked sessions', async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  await request.post('/wp-json/ci-e2e/v1/rev-seed');
  await runCron(request, 'cic_rev_hourly');
  const ev = await (await request.get('/wp-json/ci-e2e/v1/rev-event')).json();
  const email = 'rev.sess.' + Date.now() + '@example.com';
  expect((await request.post('/wp-json/ci/v1/reviews/' + ev.id + '/reviewers', { data: { name: 'Rhea Reviewer', email, areas: ['Motion'] } })).status()).toBe(201);
  const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
  // a throwaway student with a booked session (a person of their own: erasing them can't disturb the booking tests)
  const p = await setup(request);
  const slot = Math.floor(Date.now() / 1000) + 3 * 86400;
  const made = await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid + '&student=' + p.uid + '&slot=' + slot)).json();
  expect(made.id).toBeGreaterThan(0);
  // and one that already happened: history, not a cancellation
  const past = await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid + '&student=' + p.uid + '&slot=' + (slot - 6 * 86400))).json();
  expect(past.id).toBeGreaterThan(0);
  expect((await (await request.post('/wp-json/ci-e2e/v1/rev-wait?event=' + ev.id + '&student=' + p.uid)).json()).id).toBeGreaterThan(0);
  // Session Survey answers for the session that happened: one from each side (the Reviewer's notes are for the student)
  const ans = async (who, q, label, value) => expect((await (await request.post('/wp-json/ci-e2e/v1/rev-answer?session=' + past.id + '&who=' + who + '&q=' + q + '&label=' + encodeURIComponent(label) + '&value=' + encodeURIComponent(value))).json()).id).toBeGreaterThan(0);
  await ans('student', 'staff_s', 'Anything you’d like Industry Relations to know?', 'The student survey answer');
  await ans('reviewer', 'staff_r', 'Anything you’d like Industry Relations to know?', 'The Reviewer survey answer');
  await ans('reviewer', 'notes', 'Notes for the student', 'Notes written for the student');
  expect((await run(request, 'state', p.email)).revAnswers).toBe(3);
  const exS = await run(request, 'export', p.email);
  expect(exS['rev_answers']).toHaveLength(2); // what they said, and the notes written for them
  expect(JSON.stringify(exS['rev_answers'])).toContain('Portfolio review surveys');
  expect(JSON.stringify(exS['rev_answers'])).toContain('The student survey answer');
  expect(JSON.stringify(exS['rev_answers'])).toContain('Notes written for the student');
  expect(JSON.stringify(exS['rev_answers'])).not.toContain('The Reviewer survey answer');
  const exR = await run(request, 'export', email);
  expect(JSON.stringify(exR['rev_answers'])).toContain('Portfolio review surveys');
  expect(JSON.stringify(exR['rev_answers'])).toContain('The Reviewer survey answer');
  expect(JSON.stringify(exR['rev_answers'])).not.toContain('The student survey answer');
  const ex = await run(request, 'export', p.email);
  expect(ex['rev_waitlist']).toHaveLength(1);
  expect(JSON.stringify(ex['rev_waitlist'])).toContain('Portfolio review waitlists');
  expect(ex['rev_sessions']).toHaveLength(2);
  const all = JSON.stringify(ex['rev_sessions']);
  expect(all).toContain('Portfolio review sessions');
  expect(all).toContain('Private session note');
  expect(all).toContain('Rhea Reviewer');
  expect(all).toContain('booked');
  // erasing the Reviewer must not leave the student's session pointing at nothing: it is cancelled, and the student still sees it
  await clearMail(request);
  const er0 = await run(request, 'erase', email);
  expect(er0['rev_reviewers'].items_removed).toBe(true);
  expect(er0['rev_answers'].items_removed).toBe(true);
  expect((await run(request, 'export', email))['rev_answers']).toHaveLength(0);
  expect((await run(request, 'state', p.email)).revAnswers).toBe(1); // the student's own answer stays until they are erased
  const after = JSON.stringify((await run(request, 'export', p.email))['rev_sessions']);
  expect(after).toContain('cancelled'); // the upcoming one
  expect(after).toContain('booked'); // the past one is left as it was
  expect((after.match(/cancelled/g) || []).length).toBe(1);
  expect(after).not.toContain('Rhea Reviewer');
  expect(await (await run(request, 'state', p.email)).revSessions).toBe(2);
  // the student is told, with a calendar cancellation (the email was written before the sign-up was deleted)
  await runCron(request, 'cic_acct_mailq');
  const told = (await mail(request)).filter((x) => x.to.includes(p.email) && /cancel/i.test(x.subject));
  expect(told).toHaveLength(1);
  expect(told[0].message).toContain('Rhea Reviewer');
  expect((told[0].attachments || []).some((a) => /\.ics$/.test(a.name) && a.content.includes('METHOD:CANCEL'))).toBe(true);
  // a student who is erased tells their Reviewer: the upcoming session is cancelled with a calendar cancellation
  const email2 = 'rev.sess2.' + Date.now() + '@example.com';
  expect((await request.post('/wp-json/ci/v1/reviews/' + ev.id + '/reviewers', { data: { name: 'Rory Reviewer', email: email2, areas: ['Motion'] } })).status()).toBe(201);
  const rid2 = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email2) + '&event=' + ev.id)).json()).id;
  expect((await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid2 + '&student=' + p.uid + '&slot=' + slot)).json()).id).toBeGreaterThan(0);
  await clearMail(request);
  // erasing the student removes the sessions
  const er = await run(request, 'erase', p.email);
  await runCron(request, 'cic_acct_mailq');
  const toR = (await mail(request)).filter((x) => x.to.includes(email2) && /cancel/i.test(x.subject));
  expect(toR).toHaveLength(1);
  expect((toR[0].attachments || []).some((a) => /\.ics$/.test(a.name) && a.content.includes('METHOD:CANCEL'))).toBe(true);
  expect(er['rev_sessions'].items_removed).toBe(true);
  expect(er['rev_answers'].items_removed).toBe(true);
  expect((await run(request, 'state', p.email)).revAnswers).toBe(0);
  expect((await run(request, 'export', p.email))['rev_answers']).toHaveLength(0);
  expect((await run(request, 'state', p.email)).revSessions).toBe(0);
  expect((await run(request, 'export', p.email))['rev_sessions']).toHaveLength(0);
  expect(er['rev_waitlist'].items_removed).toBe(true);
  expect((await run(request, 'export', p.email))['rev_waitlist']).toHaveLength(0);
  // deleting a student's account tells their Reviewer too
  const p2 = await setup(request);
  expect((await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid2 + '&student=' + p2.uid + '&slot=' + slot)).json()).id).toBeGreaterThan(0);
  await clearMail(request);
  await run(request, 'delete', p2.email);
  await runCron(request, 'cic_acct_mailq');
  expect((await mail(request)).filter((x) => x.to.includes(email2) && /cancel/i.test(x.subject))).toHaveLength(1);
  await run(request, 'delete', p.email);
});

test('erasing a Reviewer is one withdrawal for staff: one alert, however many reviews it cancels', async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  await request.post('/wp-json/ci-e2e/v1/rev-seed');
  await runCron(request, 'cic_rev_hourly');
  const ev = await (await request.get('/wp-json/ci-e2e/v1/rev-event')).json();
  const email = 'rev.erase1.' + Date.now() + '@example.com';
  expect((await request.post('/wp-json/ci/v1/reviews/' + ev.id + '/reviewers', { data: { name: 'Ezra Erased', email, areas: ['Motion'] } })).status()).toBe(201);
  const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
  const p1 = await setup(request);
  const p2 = await setup(request);
  const slot = Math.floor(Date.now() / 1000) + 3 * 86400;
  for (const [p, at] of [[p1, slot], [p2, slot + 1800]]) {
    expect((await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid + '&student=' + p.uid + '&slot=' + at)).json()).id).toBeGreaterThan(0);
  }
  await clearMail(request);
  const er = await run(request, 'erase', email);
  expect(er['rev_reviewers'].items_removed).toBe(true);
  await runCron(request, 'cic_acct_mailq');
  const mails = await mail(request);
  // both students are told, each with a calendar cancellation
  for (const p of [p1, p2]) expect(mails.filter((x) => x.to.includes(p.email) && /cancel/i.test(x.subject))).toHaveLength(1);
  // staff hear once, as for a withdrawal
  const alerts = mails.filter((x) => /staff alert/i.test(x.subject) && x.message.includes('Ezra Erased'));
  expect(alerts).toHaveLength(1);
  expect(alerts[0].message).toMatch(/withdrew/);
  expect(alerts[0].message).toMatch(/2 booked reviews were cancelled/);
  for (const p of [p1, p2]) await run(request, 'delete', p.email);
});

test('erasing someone while their Review Event is busy changes nothing and asks to be run again', async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  await request.post('/wp-json/ci-e2e/v1/rev-seed');
  await runCron(request, 'cic_rev_hourly');
  const ev = await (await request.get('/wp-json/ci-e2e/v1/rev-event')).json();
  const email = 'rev.erase2.' + Date.now() + '@example.com';
  expect((await request.post('/wp-json/ci/v1/reviews/' + ev.id + '/reviewers', { data: { name: 'Bea Busy', email, areas: ['Motion'] } })).status()).toBe(201);
  const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
  const p = await setup(request);
  const slot = Math.floor(Date.now() / 1000) + 3 * 86400;
  expect((await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid + '&student=' + p.uid + '&slot=' + slot)).json()).id).toBeGreaterThan(0);
  await clearMail(request);
  // someone is booking at this event: its lock is held while the student and the Reviewer are erased
  const hold = request.post('/wp-json/ci-e2e/v1/rev-hold/' + ev.id + '?secs=8');
  await expect.poll(async () => (await (await request.get('/wp-json/ci-e2e/v1/rev-hold/' + ev.id)).json()).held, { timeout: 5000 }).toBe(true);
  const er = await run(request, 'erase', p.email);
  expect(er['rev_sessions'].done).toBe(false);
  const erR = await run(request, 'erase', email);
  expect(erR['rev_reviewers'].done).toBe(false);
  // nothing changed: the session is still booked, and no one was told anything
  expect((await run(request, 'state', p.email)).revSessions).toBe(1);
  expect(JSON.stringify((await run(request, 'export', p.email))['rev_sessions'])).toContain('booked');
  expect((await run(request, 'export', email))['rev_reviewers']).toHaveLength(1);
  await runCron(request, 'cic_acct_mailq');
  // (only the student's advising request still to come is cancelled, as erasing does first (Q13, privacy.php): it isn't the Review Event's)
  const told = await mail(request);
  expect(told.filter((x) => /^portfolio review/i.test(x.subject) && /cancel|staff alert/i.test(x.subject))).toHaveLength(0);
  expect(told.filter((x) => x.to.includes(p.email) && /^cancelled: career advising/i.test(x.subject))).toHaveLength(1);
  // once the event is free, WordPress runs the eraser again and it finishes
  expect((await (await hold).json()).held).toBe(true);
  const again = await run(request, 'erase', p.email);
  expect(again['rev_sessions'].done).toBe(true);
  expect(again['rev_sessions'].items_removed).toBe(true);
  expect((await run(request, 'state', p.email)).revSessions).toBe(0);
  await runCron(request, 'cic_acct_mailq');
  expect((await mail(request)).filter((x) => x.to.includes(email) && /cancel/i.test(x.subject))).toHaveLength(1);
  await run(request, 'erase', email);
  await run(request, 'delete', p.email);
});

// Table Registrations (careers-industry-core/inc/expo): a Representative's rows and the registrations a person made are
// exported by email; erasing removes the Representative rows and unlinks the registrations, and staff hear when that
// leaves an Exhibitor with no one to reach. Throwaway people stand in for the Representatives erased, so employer2 and
// employer3 stay as other specs expect them.
test.describe('Illinois Design Expo Table Registrations', () => {
  const REST = '/wp-json/ci/v1/';
  const contexts = []; // each register()'s, closed after the last test here
  test.afterAll(async () => {
    for (const ctx of contexts.splice(0)) await ctx.close();
  });
  async function register(browser, who, body) {
    const ctx = await browser.newContext();
    contexts.push(ctx);
    const page = await ctx.newPage();
    await login(page, who);
    const nonce = await restNonce(page);
    const call = async (method, path, data) => {
      const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data });
      return { status: r.status(), body: await r.json().catch(() => null) };
    };
    return { call, reg: body ? await call('POST', 'expo/registration', body) : null };
  }

  test('export lists a Representative’s rows and the registrations they made; erase removes the rows and tells no one while others remain', async ({ browser, request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const PK = await (await request.post('/wp-json/ci-e2e/v1/expo-seed')).json();
    const p = await setup(request); // the throwaway Representative
    const { reg } = await register(browser, 'employer2', {
      package_id: PK.table,
      looking: 'UX interns',
      reps: [
        { name: 'Emma Ployer', email: 'employer2@acme-e2e.example' },
        { name: 'Eve Three', email: 'employer3@acme-e2e.example' },
        { name: 'Pat Privacy', email: p.email },
      ],
    });
    expect(reg.status).toBe(201);

    // the person who registered: their Representative row and the registration they made
    const ex = await run(request, 'export', 'employer2@acme-e2e.example');
    expect(ex['cic-expo']).toHaveLength(2);
    const all = JSON.stringify(ex['cic-expo']);
    for (const t of ['Illinois Design Expo', 'Acme Labs', 'Emma Ployer', 'employer2@acme-e2e.example', 'Table', 'pending', 'Registered at']) expect(all, t).toContain(t);
    // an address that is only a Representative has just that row
    expect((await run(request, 'export', p.email))['cic-expo']).toHaveLength(1);
    expect((await run(request, 'export', 'nobody-' + Date.now() + '@example.com'))['cic-expo']).toHaveLength(0);

    await clearMail(request);
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].items_removed).toBe(true);
    expect(er['cic-expo'].done).toBe(true);
    expect((await run(request, 'export', p.email))['cic-expo']).toHaveLength(0);
    const me = await (await register(browser, 'employer3')).call('GET', 'expo/me');
    expect(me.body.reg.reps.map((x) => x.email).sort()).toEqual(['employer2@acme-e2e.example', 'employer3@acme-e2e.example']);
    // two Representatives are left: staff are not told
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((x) => /no Representatives/.test(x.subject))).toHaveLength(0);
    await run(request, 'delete', p.email);
  });

  test('erasing the only Representative of a registration alerts staff, and unlinks who registered', async ({ browser, request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const PK = await (await request.post('/wp-json/ci-e2e/v1/expo-seed')).json();
    const p = await setup(request);
    const { reg } = await register(browser, 'employer4', { package_id: PK.table, looking: 'Interns', reps: [{ name: 'Pat Privacy', email: p.email }] });
    expect(reg.status).toBe(201);
    await clearMail(request);
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].items_removed).toBe(true);
    const m = await waitForMail(request, (x) => /no Representatives/.test(x.subject));
    expect(m.subject).toBe('Illinois Design Expo: Beta Co has no Representatives');
    expect(m.message).toContain('Beta Co has no Representatives after a data erasure');
    // running it again finds nothing more to do, and says nothing more
    await clearMail(request);
    expect((await run(request, 'erase', p.email))['cic-expo'].items_removed).toBe(false);
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((x) => /no Representatives/.test(x.subject))).toHaveLength(0);
    await run(request, 'delete', p.email);
  });

  test('an Expo Attendee is exported, erased, and removed with the account', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const PK = await (await request.post('/wp-json/ci-e2e/v1/expo-seed')).json();
    const at = async (post, email) => (await request.fetch('/wp-json/ci-e2e/v1/expo-attendee?id=' + PK.id + '&email=' + encodeURIComponent(email), { method: post ? 'POST' : 'GET' })).json();
    const p = await setup(request);
    expect((await at(true, p.email)).counts.student).toBe(1);
    const all = JSON.stringify((await run(request, 'export', p.email))['cic-expo']);
    expect(all).toContain('Illinois Design Expo');
    expect(all).toContain('Expo Attendee');
    expect(all).toContain('attending');
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].items_removed).toBe(true);
    expect(er['cic-expo'].done).toBe(true);
    expect(await at(false, p.email)).toMatchObject({ rows: 0, counts: { student: 0 } });
    expect((await run(request, 'export', p.email))['cic-expo']).toHaveLength(0);
    // deleting the account removes the row too
    expect((await at(true, p.email)).rows).toBe(1);
    expect((await run(request, 'delete', p.email)).deleted).toBe(true);
    expect((await at(false, p.email)).counts.student).toBe(0);
  });

  test('erasing while the Expo is busy changes nothing and asks to run again; deleting the account goes ahead anyway', async ({ browser, request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const PK = await (await request.post('/wp-json/ci-e2e/v1/expo-seed')).json();
    const p = await setup(request);
    const { reg } = await register(browser, 'employer2', {
      package_id: PK.table,
      looking: 'UX interns',
      reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }, { name: 'Pat Privacy', email: p.email }],
    });
    expect(reg.status).toBe(201);
    const held = () => expect.poll(async () => (await (await request.get('/wp-json/ci-e2e/v1/expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
    let hold = request.post('/wp-json/ci-e2e/v1/expo-hold/' + PK.id + '?secs=14');
    await held();
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].done).toBe(false);
    expect((await run(request, 'export', p.email))['cic-expo']).toHaveLength(1);
    expect((await (await hold).json()).held).toBe(true);
    // deleting the account runs once: it waits for the Expo, then goes ahead
    hold = request.post('/wp-json/ci-e2e/v1/expo-hold/' + PK.id + '?secs=14');
    await held();
    expect((await run(request, 'delete', p.email)).deleted).toBe(true);
    expect((await run(request, 'export', p.email))['cic-expo']).toHaveLength(0);
    await hold;
  });
  test('Program Pitches, Program roles and choices are exported and erased; a Workshop Place goes to the waitlist, and a Panel left empty alerts staff', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    await request.post('/wp-json/ci-e2e/v1/expo-seed');
    await clearMail(request);
    const p = await setup(request);
    const made = await (await request.post('/wp-json/ci-e2e/v1/expo-priv-seed?uid=' + p.uid + '&waiting=student2')).json();
    expect(made).toMatchObject({ place: 'place', waits: 'waitlist' });
    const st = async () => (await request.get('/wp-json/ci-e2e/v1/expo-priv-state?uid=' + p.uid + '&item=' + made.workshop + '&waiting=' + made.waiting + '&foreign=' + made.foreign)).json();
    expect(await st()).toMatchObject({ pitches: 1, people: 1, choices: 1, waiting: 'waitlist' });
    expect((await st()).copres).toContain('Other Person');
    const all = JSON.stringify((await run(request, 'export', p.email))['cic-expo']);
    for (const s of ['Program Pitch', 'Pitched privately', 'A private description.', 'Second-year students', '60 minutes', 'A projector', 'Cleo Copresenter', 'cleo.co@example.com', 'Shorten the title, please.', 'Staff note', 'Named as a co-presenter on a Program Pitch', 'Someone else’s pitch', 'Program role', 'Privacy panel', 'Panelist', 'Accepted', 'My Expo choice', 'Privacy workshop', 'Workshop Place']) expect(all, s).toContain(s);
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].items_removed).toBe(true);
    expect(er['cic-expo'].done).toBe(true);
    expect(await st()).toMatchObject({ pitches: 0, people: 0, choices: 0, waiting: 'place' });
    const left = JSON.parse((await st()).copres); // the pitch stays; only their entry goes
    expect(left).toEqual([{ name: 'Other Person', email: 'other.person@example.com' }]);
    const ex = JSON.stringify((await run(request, 'export', p.email))['cic-expo']);
    for (const s of ['Program Pitch', 'Program role', 'My Expo choice', 'co-presenter']) expect(ex, s).not.toContain(s);
    await runCron(request, 'cic_acct_mailq');
    await waitForMail(request, (x) => /a place opened up in Privacy workshop/.test(x.subject));
    await waitForMail(request, (x) => /Privacy panel has no Panelists/.test(x.subject));
    expect((await mail(request)).filter((x) => /Privacy panel has no Panelists/.test(x.subject))).toHaveLength(1);
    await run(request, 'delete', p.email);
  });

  test('Expo Survey answers, Return Invitations and the opt-out are exported and erased; the opt-out is kept and another person\u2019s rows stay', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    await request.post('/wp-json/ci-e2e/v1/expo-seed');
    const p = await setup(request);
    const made = await (await request.post('/wp-json/ci-e2e/v1/expo-priv-seed?uid=' + p.uid + '&waiting=student2')).json();
    const st = async () => (await request.get('/wp-json/ci-e2e/v1/expo-priv-state?uid=' + p.uid + '&item=' + made.workshop + '&waiting=' + made.waiting)).json();
    expect(await st()).toMatchObject({ surveys: 1, answers: 2, returns: 1, others: 4, optout: 1700000000 });
    expect((await st()).results).toContain(p.email.toLowerCase());
    const ex = (await run(request, 'export', p.email))['cic-expo'];
    const all = JSON.stringify(ex);
    for (const s of ['Expo Survey', 'How was the day?', 'Loved the quiet corners', 'Rating of Privacy workshop', 'Return Invitation', 'Don\u2019t invite me to future Expos', 'yes, since 2023-11-1']) expect(all, s).toContain(s);
    expect(ex.map((x) => x.item_id).filter((i) => /^cic-expo-(survey|return|optout)/.test(i)).length).toBe(3);
    // Sent and Answered are in the site's zone (Chicago), to the minute, as the opt-out's date is: not raw UTC
    const chicago = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Chicago', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
    const nearNow = [-1, 0, 1].map((m) => chicago.format(new Date(Date.now() + m * 60000)));
    const times = ex.filter((x) => /^cic-expo-(survey|return)-/.test(x.item_id)).flatMap((x) => x.data.filter((d) => ['Sent', 'Answered'].includes(d.name)).map((d) => d.value));
    expect(times).toHaveLength(3);
    for (const t of times) expect(nearNow, t).toContain(t);
    const er = await run(request, 'erase', p.email);
    expect(er['cic-expo'].done).toBe(true);
    expect(await st()).toMatchObject({ surveys: 0, answers: 0, returns: 0, others: 4, optout: 1700000000 }); // the wish outlives the data
    expect((await st()).results).not.toContain(p.email.toLowerCase());
    const after = JSON.stringify((await run(request, 'export', p.email))['cic-expo']);
    for (const s of ['Expo Survey', 'Return Invitation']) expect(after, s).not.toContain(s);
    expect(after).toContain('cic-expo-optout'); // still exported
    await run(request, 'delete', p.email);
  });

  test('deleting the account removes the same, and promotes the waitlist', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    await request.post('/wp-json/ci-e2e/v1/expo-seed');
    const p = await setup(request);
    const made = await (await request.post('/wp-json/ci-e2e/v1/expo-priv-seed?uid=' + p.uid + '&waiting=student2')).json();
    expect((await run(request, 'delete', p.email)).deleted).toBe(true);
    const s = await (await request.get('/wp-json/ci-e2e/v1/expo-priv-state?uid=' + p.uid + '&item=' + made.workshop + '&waiting=' + made.waiting)).json();
    expect(s).toMatchObject({ pitches: 0, people: 0, choices: 0, waiting: 'place' });
  });
});

// A waiting request to list an organization names the Member who made it (cic_org_list_req.by): erasing or deleting
// that person removes it, and another person's request stays.
test('erasing or deleting a requester removes their organization’s waiting request', async ({ request }) => {
  const R = '/wp-json/ci-e2e/v1/org-request';
  const a = await setup(request);
  const b = await setup(request);
  const other = await setup(request);
  await request.post(R + '?name=Beta%20Co&uid=' + a.uid);
  expect((await (await request.get(R + '?name=Beta%20Co')).json()).req.by).toBe(a.uid);
  await run(request, 'erase', other.email); // someone else: the request stays
  expect((await (await request.get(R + '?name=Beta%20Co')).json()).req.by).toBe(a.uid);
  await run(request, 'erase', a.email);
  expect((await (await request.get(R + '?name=Beta%20Co')).json()).req).toBeNull();
  await request.post(R + '?name=Beta%20Co&uid=' + b.uid);
  expect((await run(request, 'delete', b.email)).deleted).toBe(true);
  expect((await (await request.get(R + '?name=Beta%20Co')).json()).req).toBeNull();
  await run(request, 'delete', a.email);
  await run(request, 'delete', other.email);
});

test('export lists a waiting request to list an organization the person made', async ({ request }) => {
  const R = '/wp-json/ci-e2e/v1/org-request';
  const a = await setup(request);
  try {
    expect((await run(request, 'export', a.email))['cic-account'].map((i) => JSON.stringify(i.data)).join(' ')).not.toContain('Request to list');
    await request.post(R + '?name=Beta%20Co&uid=' + a.uid);
    const data = (await run(request, 'export', a.email))['cic-account'][0].data;
    const row = data.find((d) => d.name === 'Request to list Beta Co');
    expect(row, JSON.stringify(data)).toBeTruthy();
    expect(row.value).toMatch(/^Asked \d{4}-\d{2}-\d{2} \d{2}:\d{2}, waiting$/);
  } finally {
    await run(request, 'delete', a.email); // deleting the account removes the request too
  }
  expect((await (await request.get(R + '?name=Beta%20Co')).json()).req).toBeNull();
});

test('the privacy notice says what PostHog collects, how long it’s kept and that deleting an account deletes it', async ({ page }) => {
  await page.goto('/privacy-notice/');
  const body = page.locator('body');
  for (const s of [
    'This notice explains what we collect when you visit this site or have an account on it, who can see it, how long we keep it and the choices you have.',
    'PostHog, an analytics service, records how people use the site so we can make it better: pages visited, clicks, forms sent and recordings of what happens on the page. What you type is hidden in recordings. If you’re signed in, PostHog gets a random ID for your account and your role, such as student or partner, but never your name, email address or NetID. PostHog stores this in the United States (PostHog privacy policy).',
    'The site uses cookies to keep you signed in, to remember settings such as dark mode, and to count visits for PostHog. It doesn’t use advertising cookies.',
    'You can delete your account from your profile. This also deletes what PostHog holds about your account. A partner’s organization submissions stay with the organization.',
  ]) await expect(body).toContainText(s);
  await expect(body).not.toContainText('when you have an account on this site');
  await expect(page.locator('a', { hasText: 'PostHog privacy policy' })).toHaveAttribute('href', 'https://posthog.com/privacy');
  const first = page.locator('table').first().locator('tbody tr').first().locator('td');
  await expect(first).toHaveText(['Everyone who visits', 'The pages you visit, what you click, the forms you send, your browser and device, and roughly where you are from your IP address. This is recorded by PostHog (see Services we use).']);
  const last = page.locator('table').nth(1).locator('tbody tr').last().locator('td');
  await expect(last).toHaveText(['Analytics in PostHog', 'Events for 1 year, recordings for 30 days']);
});
