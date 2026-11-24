# Pathways step 2: Career Interests. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Students tick the Pathways and Industries they want to work in; staff see every student's ticks and a report of them; faculty, partners and alumni see them only when the student turns on a fifth sharing item.

**Architecture:** A student's Career Interests are one user meta value holding Pathway and Industry post IDs, read through one function that drops anything not currently published. All server logic lives in a new `inc/accounts/career-interests.php`; its two pieces that can be wrong without WordPress (cleaning a submitted list, tallying the report) are pure functions checked in `dev/checks.php`. The front end gets one small shared script, `assets/js/interests.js`, used by both the Pathways page and the account page, so the two pickers cannot drift.

**Tech Stack:** PHP (WordPress plugin `careers-industry-core`, theme `careers-industry`), plain JavaScript drawn from strings (`site.js`, `account.js`, `sections/pathways.js`), `dev/checks.php`, Playwright in Docker (`tests/e2e`).

**Spec:** [`docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md`](../specs/2026-11-23-pathways-career-interests-design.md), points 10 to 33. Terms: [`CONTEXT.md`](../../../CONTEXT.md), Pathways. Step 1 is built: [`2026-11-23-pathways-step-1-pathway-record.md`](2026-11-23-pathways-step-1-pathway-record.md).

## Global Constraints

- **The word.** In code, data and file names it is `career_interests` / `careerInterests` / `cic_ci_*`, never bare `interests`: `interests` in site data and `cic_interests()` are the contact form's topics and must not change. On screen students see "My interests".
- **Names fixed by this plan:**
  - user meta `cic_career_interests` = `[ 'pathways' => int[], 'industries' => int[] ]`; user meta `cic_ci_asked` = a timestamp once the after-onboarding screen has been saved or skipped;
  - REST route `POST /ci/v1/me/career-interests`;
  - sharing item key `career_interests`, label **"My career interests"**;
  - site data key `pathwayPick`; script `careers-industry/assets/js/interests.js`, global `window.CI_INTERESTS`.
- **Wording fixed by the spec** (copy exactly):
  - after-onboarding screen intro: "While you wait for approval, tell us what you’re interested in."
  - signed-out prompt: "Sign in to save your interests"
  - over-limit note, shown with more than 5 Pathways or more than 8 Industries ticked: "The fewer you pick, the more useful this is to the people helping you."
  - directory filter note: "Pathway and Industry find only students who share their interests."
- **No line saying who sees the ticks** anywhere ticks are made (spec point 18). The nudge and the screens must not mention staff, faculty or partners.
- **Only the student edits.** No staff control changes a student's ticks.
- **Nothing is emailed** by any part of this step, and tick changes are not written to the account log.
- **No one is asked to agree again.** Do not change `cic_policy_version` or call "Ask everyone to agree again".
- `CIC_CONSENT_VERSION` becomes `'2026-11-24'` (the list of items offered changed). Existing consent rows keep their version. If the release date differs, the owner changes this one constant.
- Read a Pathway's name with `cic_pathway_name()`; an Industry's name is its `post_title` as the Pathways page already shows it.
- New wording drawn by `site.js` or a section file goes through `T('Pathways|…', '…')`; then run `node tools/site-text.js` and commit `inc/site-text.json`. A section that reads a new part of site data lists it in `CI_SECTION_SITE` (`careers-industry/inc/sections.php:119`).
- Run before every commit: `php dev/checks.php` (summary line, exit 0), `vendor/bin/phpcs`, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(interests): …`).

## Review Focus

1. **Quick ticks in a row, or two tabs open.** Each change sends the whole list; a slower earlier save must not overwrite a later one, and no tick may be lost. Expect: saves from one page go out one at a time in order. Test in Task 3.
2. **A Pathway in both majors** ("Leadership & independent work") appears under both programs. Ticking it under one shows it ticked under the other, and it is stored once. Test in Task 3.
3. **A student who shares "My career interests" but has ticked nothing.** The directory card shows no Pathways or Industries lines and the filters never match them. Test in Task 5.
4. **A declined, suspended or removed account** sits in the Pending role like a student awaiting approval. It must not be able to save ticks. Test in Task 1.
5. **A Pathway or Industry that goes away while ticked** (draft, trash, permanent delete), and **an ID that is not a Pathway or Industry**. The ticks are hidden, then back, then gone, with no error on the account page, the directory, the staff screen or the report; a wrong ID is never stored. Test in Tasks 1 and 6.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/accounts/career-interests.php` | Create | Reading, cleaning, saving, counting and forgetting Career Interests; the REST route; the report. |
| `careers-industry-core/careers-industry-core.php` | Modify | Load the new file with the other `inc/accounts/` files. |
| `careers-industry-core/inc/accounts/rest.php` | Modify | `/me` payload gains `careerInterests` and `ciOptions`. |
| `careers-industry-core/inc/accounts/signin.php` | Modify | `cic_me_front()` gains `careerInterests`. |
| `careers-industry-core/inc/site-data.php` | Modify | New key `pathwayPick`. |
| `careers-industry-core/inc/accounts/policies.php` | Modify | Fifth sharing item; consent version; the privacy notice's default text. |
| `careers-industry-core/inc/accounts/directory.php` | Modify | The card carries shared Career Interests. |
| `careers-industry-core/inc/accounts/admin.php` | Modify | The staff account screen. |
| `careers-industry-core/inc/accounts/reports.php` | Modify | The Career Interests report; the sharing report's new column. |
| `careers-industry-core/inc/pathways.php` | Modify | The trash warning; forgetting ticks on permanent delete. |
| `careers-industry-core/inc/privacy.php` | Modify | Export label. |
| `careers-industry/assets/js/interests.js` | Create | The shared picker piece. |
| `careers-industry/inc/setup.php`, `inc/sections.php` | Modify | Load `interests.js` on the Pathways and account pages; `pathwayPick` in `CI_SECTION_SITE`. |
| `careers-industry/assets/js/sections/pathways.js` | Modify | Tick boxes, prompt, nudge, own major first. |
| `careers-industry/assets/js/account.js` | Modify | After-onboarding screen; "My interests"; directory lines and filters. |
| `careers-industry/assets/css/site.css` | Modify | Styles for the ticks and chips. |
| `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/38-career-interests.spec.js` | Modify / Create | Tests. |
| `careers-industry-core/README.md`, `docs/developing.md`, `docs/editing.md` | Modify | Documentation, including the privacy-notice sentence staff add by hand. |

---

### Task 1: Storing and reading Career Interests

**Files:**
- Create: `careers-industry-core/inc/accounts/career-interests.php`
- Modify: `careers-industry-core/careers-industry-core.php`, `inc/accounts/rest.php` (`cic_me_data`'s returned array, near `'share'`), `inc/accounts/signin.php:168` (`cic_me_front()`), `inc/site-data.php`, `inc/pathways.php`
- Test: `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Produces:
  - `cic_ci_clean( $in, array $pathway_ids, array $industry_ids ): array` (pure). `$in` is anything a request sent. Returns `[ 'pathways' => int[], 'industries' => int[] ]`: only IDs present in the two allowed lists, each once, in the allowed lists' order. Anything else (strings, nested arrays, missing keys, a non-array) gives empty lists.
  - `cic_ci_options(): array`. `[ 'pathways' => [ [ 'id', 'name', 'majors' ], … ], 'industries' => [ … same … ] ]`: published Pathways and Industries in Pathways-page order (`cic_q()`).
  - `cic_career_interests( int $uid ): array`. The stored IDs that are published now, as `[ 'pathways' => int[], 'industries' => int[] ]`.
  - `cic_ci_names( int $uid ): array`. The same, as names: `[ 'pathways' => string[], 'industries' => string[] ]`.
  - `cic_ci_can_edit( int $uid ): bool`. True for a `student`; true for a `pending` account whose `cic_req_role` is `student`, that has onboarded, is not external, and whose `cic_status` is `''` or `'pending'`. False for everyone else, administrators included.
  - `POST /ci/v1/me/career-interests`, permission `cic_rest_user()`. Body: `pathways` (IDs), `industries` (IDs), optional `asked` (truthy). Refuses with `cic_bad( 'Career interests are for student accounts.' )` unless `cic_ci_can_edit()`. Saves `cic_ci_clean()` of the body against `cic_ci_options()` **merged with the stored IDs that are hidden right now** (so a save while a Pathway is in the trash does not drop the tick for it); sets `cic_ci_asked` when `asked` is sent. With `asked` and neither list in the body, it only sets `cic_ci_asked`. Writes no log line. Returns `cic_ok( $uid )`.
  - `/me` payload: `careerInterests` = `[ 'pathways' => ids, 'industries' => ids, 'asked' => bool, 'canEdit' => bool ]` when `cic_ci_can_edit()`, else `null`; `ciOptions` = `cic_ci_options()` for everyone.
  - `cic_me_front()`: `careerInterests` = `[ 'pathways' => ids, 'industries' => ids ]` when `cic_ci_can_edit()`, else `null`.
  - Site data `pathwayPick` = `cic_ci_options()`.
  - `cic_ci_forget( string $kind, int $id ): int` (`$kind` is `'pathways'` or `'industries'`). Removes the ID from every user's stored list; returns how many users changed. Hooked on `deleted_post` for `ci_pathway` and `ci_industry` (permanent delete only).
  - Test routes under `/wp-json/ci-e2e/v1/`:
    - `POST ci-person`, JSON `{ who, as, major?, year?, picks?: { pathways: [names], industries: [names] }, share?: [items] }`. `who` is a fixture login (`student`, `student2`, `student3`) or `"new"`, which creates a throwaway NetID-style account and returns `{ id, login, password }`. `as` is one of `student`, `pending-student` (onboarded, awaiting approval), `declined`, `suspended`, `alumni` (through the real `cic_convert_to_alumni()`, giving the account a confirmed personal email first). `picks` and `share` are written straight to the meta. Read the existing `pending-account` route first and reuse what it does.
    - `GET ci-person?who=…` (a fixture login or a throwaway's login) returns `{ id, kind, stored: { pathways, industries }, shown: { pathways: [names], industries: [names] }, asked, share, options }`, where `options` is `cic_ci_options()`.
    - `POST ci-reset` clears `cic_career_interests`, `cic_ci_asked` and the `career_interests` share item for the three fixture students and deletes every throwaway account.

- [ ] **Step 1: Write the failing checks** (append to the Pathways section of `dev/checks.php`)

```php
lift( "$core/accounts/career-interests.php", 'cic_ci_clean' );
check( 'career interests: only allowed IDs are kept, once each, in page order', [ 'pathways' => [ 7, 9 ], 'industries' => [ 30 ] ] === cic_ci_clean( [ 'pathways' => [ '9', 7, 9, 99, 30 ], 'industries' => [ 30, 7 ] ], [ 7, 8, 9 ], [ 30, 31 ] ) );
check( 'career interests: nothing sensible sent is nothing saved', [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( 'x', [ 7 ], [ 30 ] ) && [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( [ 'pathways' => [ [ 7 ], 'seven', null ], 'industries' => 30 ], [ 7 ], [ 30 ] ) );
check( 'career interests: an Industry ID is not a Pathway', [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( [ 'pathways' => [ 30 ], 'industries' => [ 7 ] ], [ 7 ], [ 30 ] ) );
```

- [ ] **Step 2: Run to verify it fails**

Run: `php dev/checks.php`
Expected: stops with `cic_ci_clean not found` (or the file missing).

- [ ] **Step 3: Write the failing end-to-end tests** in `tests/e2e/specs/38-career-interests.spec.js` (serial; `R = '/wp-json/ci-e2e/v1/'`, `REST = '/wp-json/ci/v1/'`; `afterAll` calls `ci-reset`, then `pathways-old` and `pathways-convert` as spec 37 does). Helpers: `person(request, who)` (GET `ci-person`), `signInAs(page, { login, password })` (clears the sign-in cookies and signs a throwaway account in through `wp-login.php`, as `formLogin()` in `helpers.js` does for fixtures), `ids(request, names)` from `pathways-state` plus the Industries in `ciOptions`, `save(page, body)` posting to `me/career-interests` with the page's nonce and returning the response.

```js
test('a student saves Career Interests and reads them back', async ({ page, request }) => {
  await login(page, 'student');
  const me = await (await page.request.get(REST + 'me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
  expect(me.careerInterests).toEqual({ pathways: [], industries: [], asked: false, canEdit: true });
  expect(me.ciOptions.pathways).toHaveLength(20);
  expect(me.ciOptions.industries).toHaveLength(48);
  const brand = me.ciOptions.pathways.find((p) => p.name === 'Brand & identity');
  expect(brand.majors).toEqual(['gd']);
  const type = me.ciOptions.pathways.find((p) => p.name === 'Type & lettering');
  const ind = me.ciOptions.industries[0];
  const r = await save(page, { pathways: [type.id, brand.id, brand.id, 999999, ind.id], industries: [ind.id, brand.id] });
  expect(r.ok()).toBeTruthy();
  expect((await r.json()).careerInterests.pathways).toEqual([brand.id, type.id]); // page order, once each, nothing that isn't a Pathway
  expect((await person(request, 'student')).shown).toEqual({ pathways: ['Brand & identity', 'Type & lettering'], industries: [ind.name] });
});

test('only students can save: faculty, partners, alumni and staff are refused', async ({ page, request }) => {
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    const r = await save(page, { pathways: [], industries: [] });
    expect(r.status(), who).toBe(400);
    expect((await r.json()).message, who).toBe('Career interests are for student accounts.');
    const me = await (await page.request.get(REST + 'me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
    expect(me.careerInterests, who).toBeNull();
    expect(me.ciOptions.pathways, who).toHaveLength(20);
  }
});

test('a student awaiting approval can save; a declined or suspended account cannot', async ({ page, request }) => {
  for (const [as, ok] of [['pending-student', true], ['declined', false], ['suspended', false]]) {
    const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as, major: 'gd', year: new Date().getFullYear() + 1 } })).json();
    await signInAs(page, p); // the throwaway account's login and password, through wp-login.php
    const o = await (await request.get(R + 'pathways-state')).json();
    const r = await save(page, { pathways: [o.pathways[0].id], industries: [] });
    expect(r.ok(), as).toBe(ok);
    expect((await person(request, p.login)).stored.pathways, as).toEqual(ok ? [o.pathways[0].id] : []);
  }
});

test('a Pathway set to draft or trashed hides the tick, restoring brings it back, deleting removes it', async ({ page, request }) => {
  // student ticked Brand & identity and Type & lettering above; use a Pathway with no Role Titles so it can be trashed
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const made = await (await page.request.post('/wp-json/wp/v2/ci_pathway', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Passing fancy', status: 'publish' } })).json();
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Passing fancy'], industries: [] } } });
  const set = (data) => page.request.post('/wp-json/wp/v2/ci_pathway/' + made.id, { headers: { 'X-WP-Nonce': nonce }, data });
  await set({ status: 'draft' });
  expect((await person(request, 'student')).shown.pathways).toEqual(['Brand & identity']);
  await set({ status: 'publish' });
  expect((await person(request, 'student')).shown.pathways).toEqual(['Brand & identity', 'Passing fancy']);
  await page.request.delete('/wp-json/wp/v2/ci_pathway/' + made.id, { headers: { 'X-WP-Nonce': nonce } }); // to the trash
  let s = await person(request, 'student');
  expect(s.shown.pathways).toEqual(['Brand & identity']);
  expect(s.stored.pathways).toContain(made.id); // kept while it can still be restored
  // a save while it is in the trash doesn't drop the tick for it
  await login(page, 'student');
  await save(page, { pathways: s.stored.pathways.filter((x) => x !== made.id), industries: [] });
  expect((await person(request, 'student')).stored.pathways).toContain(made.id);
  await login(page, 'admin');
  await page.request.delete('/wp-json/wp/v2/ci_pathway/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  s = await person(request, 'student');
  expect(s.stored.pathways).not.toContain(made.id);
  expect(s.shown.pathways).toEqual(['Brand & identity']);
});

test('the Pathways page is given what a picker needs, and a signed-in student their ticks', async ({ page }) => {
  await page.context().clearCookies();
  await page.goto('/pathways/');
  expect(await page.evaluate(() => [window.CI.site.pathwayPick.pathways.length, window.CI.site.pathwayPick.industries.length, window.CI.me || null])).toEqual([20, 48, null]);
  await login(page, 'student');
  await page.goto('/pathways/');
  expect(await page.evaluate(() => window.CI.me.careerInterests.pathways.length)).toBe(1);
  await login(page, 'faculty2');
  await page.goto('/pathways/');
  expect(await page.evaluate(() => window.CI.me.careerInterests)).toBeNull();
});
```

- [ ] **Step 4: Add the three test routes**, then run to verify the tests fail

Run: `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: the first test fails (`careerInterests` is undefined).

- [ ] **Step 5: Implement** `career-interests.php` as the Interfaces block says, load it, and add the payload, `cic_me_front()` and site-data keys. Add `'pathwayPick'` to `CI_SECTION_SITE['pathways']` in `careers-industry/inc/sections.php` (the theme passes only listed keys to a page).

- [ ] **Step 6: Run to verify everything passes**

Run: `php dev/checks.php` then `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/37-pathways.spec.js tests/e2e/specs/04-accounts.spec.js`
Expected: checks exit 0; all specs pass (5 in spec 38).

- [ ] **Step 7: Commit**

```bash
git add careers-industry-core careers-industry/inc dev/checks.php tests/e2e
git commit -m "feat(interests): a student's Career Interests are stored, read back and kept in step with the Pathways and Industries"
```

---

### Task 2: The fifth sharing item, the directory card and the privacy notice

**Files:**
- Modify: `inc/accounts/policies.php:207-213` and its privacy text (`cic_policy_privacy_html()`, the "What we collect" Students row and the "Who can see it" list), `inc/accounts/directory.php:58` (`cic_dir_card()`), `inc/accounts/reports.php:281` (the `sharing` case), `inc/privacy.php` (`CIC_PRIV_LABELS` and the account export)
- Test: `dev/checks.php`, `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Consumes: `cic_career_interests()`, `cic_ci_names()` (Task 1).
- Produces:
  - `CIC_SHARE_ITEMS['career_interests'] = 'My career interests'`, last in the list; `CIC_CONSENT_VERSION = '2026-11-24'`.
  - `cic_dir_card()` (list and full): when `career_interests` is in the student's shares, the card has `pathways` and `industries` (names) and `pathwayIds` and `industryIds`. When it is not shared, none of the four keys is present.
  - The privacy notice's default text, in "Who can see it", directly after the Student profiles line:
    > `<strong>Career interests</strong> a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them.`

    and "What we collect" for Students gains ", the Pathways and Industries you tick as career interests".
  - The "Profiles and sharing" report: a new column "Sharing interests" after "Sharing": students whose shares include `career_interests`.
  - Export: "Career interests" in the account's exported data, as "Pathways: a, b. Industries: c." (the stored list, hidden ones included by name where the post still exists). Erasure already removes every `cic_` user meta not on the keep list; confirm `cic_career_interests` and `cic_ci_asked` are not on it.

- [ ] **Step 1: Write the failing checks**

```php
$pol = (string) file_get_contents( "$core/accounts/policies.php" );
check( 'sharing: Career Interests are the fifth item, last, and the consent wording is dated', (bool) preg_match( "/'profile'\s+=> 'My profile details[^\n]+\n\s+'career_interests' => 'My career interests',\n\];/", $pol ) && str_contains( $pol, "const CIC_CONSENT_VERSION = '2026-11-24';" ) );
check( 'privacy notice: says who sees career interests', str_contains( $pol, '<strong>Career interests</strong> a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them.' ) && str_contains( $pol, 'the Pathways and Industries you tick as career interests' ) );
check( 'privacy notice: nobody is asked to agree again', str_contains( $pol, "get_option( 'cic_policy_version', '2026-11-11' )" ) );
```

- [ ] **Step 2: Write the failing end-to-end tests**

```js
test('Career Interests reach faculty, partners and alumni only when the student shares them', async ({ page, request }) => {
  await request.post(R + 'ci-person', { data: { who: 'student2', as: 'student', picks: { pathways: ['Type & lettering'], industries: [] }, share: ['profile'] } });
  const card = async (who) => {
    await login(page, who);
    await request.post(R + 'dir-terms', { data: { who } }); // read the existing route for its parameters
    const h = { 'X-WP-Nonce': await restNonce(page) };
    const id = (await person(request, 'student2')).id;
    const list = await (await page.request.get(REST + 'directory', { headers: h })).json();
    return [list.find((c) => c.id === id), await (await page.request.get(REST + 'directory/' + id, { headers: h })).json()];
  };
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    for (const c of await card(who)) {
      expect(c.name, who).toBe('Sam student2');
      for (const k of ['pathways', 'industries', 'pathwayIds', 'industryIds']) expect(c, who + ' ' + k).not.toHaveProperty(k);
    }
  }
  await request.post(R + 'ci-person', { data: { who: 'student2', as: 'student', share: ['profile', 'career_interests'] } });
  for (const who of ['faculty2', 'employer2', 'alum2']) {
    for (const c of await card(who)) {
      expect(c.pathways, who).toEqual(['Type & lettering']);
      expect(c.industries, who).toEqual([]);
      expect(c.pathwayIds, who).toHaveLength(1);
    }
  }
});

test('the student turns the fifth sharing item on from their profile, and it is recorded', async ({ page, request }) => {
  await login(page, 'student3');
  await page.goto('/account/#profile');
  const box = page.locator('#ac-share input[name=share][value=career_interests]');
  await expect(box).not.toBeChecked(); // off to start, for someone who shares nothing
  await expect(page.locator('#ac-share label', { has: box })).toHaveText('My career interests');
  await expect(page.locator('#ac-share input[name=share]')).toHaveCount(5);
  await box.check();
  await page.locator('#ac-share button[type=submit]').click();
  await expect.poll(async () => (await person(request, 'student3')).share).toEqual(['career_interests']);
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + (await person(request, 'student3')).id); // use the account screen's real address
  await expect(page.locator('body')).toContainText('career_interests');
  await expect(page.locator('body')).toContainText('wording 2026-11-24');
});

test('someone already sharing does not start sharing Career Interests', async ({ request }) => {
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', share: ['resume', 'profile'] } });
  expect((await person(request, 'student')).share).toEqual(['resume', 'profile']);
});

test('Profiles and sharing counts students sharing their interests', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-reports&r=sharing'); // use the Reports screen's real address
  await expect(page.locator('table thead')).toContainText('Sharing interests');
});
```

- [ ] **Step 3: Run to verify they fail**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: three failing checks; the four new tests fail.

- [ ] **Step 4: Implement.** In `account.js`, add `career_interests: 'Interests'` to `SHARE_LABEL` (the pills on a directory card); the sharing form draws its boxes from `D.shareItems`, so it needs nothing else. Confirm the consent table's `items` column (`varchar(255)`, `core.php:52`) holds all five keys joined by commas.

- [ ] **Step 5: Run to verify they pass**, with the specs that exercise sharing and personal data:

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/04-accounts.spec.js tests/e2e/specs/05-permissions.spec.js tests/e2e/specs/16-privacy.spec.js`
Expected: all pass (9 in spec 38). Add to spec 16's export test one assertion that the export of a student with ticks contains "Career interests", and to its erase test that `ci-person` then shows nothing stored.

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core careers-industry/assets/js/account.js dev/checks.php tests/e2e
git commit -m "feat(interests): a fifth sharing item, My career interests; the directory card carries them only when shared"
```

---

### Task 3: Ticking on the Pathways page

**Files:**
- Create: `careers-industry/assets/js/interests.js`
- Modify: `careers-industry/inc/setup.php` (enqueue `interests.js` before `site.js` on a page that loads the `pathways` section file and on the account page; follow how `account.js` is loaded at `:135`, using `ci_asset()`), `careers-industry/assets/js/sections/pathways.js` (`pathways.programs`), `careers-industry/assets/css/site.css`
- Test: `dev/checks.php` (through `js_run()`), `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Consumes: `CI.site.pathwayPick`, `CI.me.careerInterests`, `POST me/career-interests` (Task 1).
- Produces `window.CI_INTERESTS`, the one shared piece (no DOM of its own beyond the strings it returns):
  - `LIMITS = { pathways: 5, industries: 8 }`
  - `over(list): boolean`. True when `list.pathways.length > 5 || list.industries.length > 8`.
  - `NOTE = 'The fewer you pick, the more useful this is to the people helping you.'`
  - `toggle(list, kind, id, on): list`. A new `{ pathways, industries }` with `id` added to or removed from `kind`, never twice.
  - `saver(api): function(list): Promise`. Returns a `save(list)` that sends `{ pathways, industries }` to `me/career-interests` through the caller's `api(path, { body })`. Saves go out **one at a time**: while one is in flight, later calls replace a single queued list, which is sent when the flight lands; the promise of every call resolves with the last response. This is what makes quick ticks safe.
  - `order(programs, major): programs`. The programs with the one whose slug is `major` first; unchanged for `'other'`, `''` or no match.
- The Pathways page, in `pathways.programs`:
  - **A student who can edit** (`CI.me.careerInterests` not null): a tick box in each Pathway's `<h3>` and in each Industry's `<li>`, each `<input type="checkbox" class="pw-tick" data-kind="pathways|industries" data-id="…">` inside a `<label>` with the name, checked from the list. Their own major's program comes first, with a link above the programs to the other one: "Also see <other program>" (to `#pw-h<i>`). A change calls `toggle` then `save`; a failed save unticks the box again and shows the site's toast with the error. Ticking a Pathway that is under both programs ticks its other box too.
  - Above the programs, one status line `<p class="pw-pick" id="pw-pick" aria-live="polite">`: with no ticks, "Tick the Pathways and Industries you’re interested in."; with ticks, "N Pathways and M Industries ticked." (singular when 1); when `over()`, that line followed by `NOTE`.
  - **Signed out:** in that place, a link "Sign in to save your interests" to the sign-in page with `to=` the current address (as `loadAccount()` in `account.js` builds it). No tick boxes.
  - **Anyone else signed in:** no tick boxes, no line.
  - The role and industry search (`li[data-r]`, `#pw-q`) keeps working with the boxes present.
- A Pathway's or Industry's ID is found in `pathwayPick` by name and, for a Pathway, by having that program's major.

- [ ] **Step 1: Write the failing checks** for the shared piece (pure JavaScript, run with `js_run()`):

```php
$ij = (string) @file_get_contents( "$ROOT/careers-industry/assets/js/interests.js" );
$ci = js_run( 'var window = {}; ' . $ij . '; var I = window.CI_INTERESTS; var a = { pathways: [1], industries: [] };
  var sent = [], land = []; var api = function (p, o) { sent.push([p, o.body.pathways.slice()]); return new Promise(function (ok) { land.push(function () { ok({ n: sent.length }); }); }); };
  var save = I.saver(api); var got = [];
  [[1], [1, 2], [1, 2, 3]].forEach(function (l) { save({ pathways: l, industries: [] }).then(function (r) { got.push(r.n); }); });
  land[0](); setTimeout(function () { land[1](); setTimeout(function () {
    console.log(JSON.stringify({ limits: I.LIMITS, note: I.NOTE, over: [I.over({ pathways: [1,2,3,4,5], industries: [1,2,3,4,5,6,7,8] }), I.over({ pathways: [1,2,3,4,5,6], industries: [] }), I.over({ pathways: [], industries: [1,2,3,4,5,6,7,8,9] })],
      on: I.toggle(a, "pathways", 2, true), twice: I.toggle(a, "pathways", 1, true), off: I.toggle(a, "pathways", 1, false), same: a,
      sent: sent, got: got, order: [I.order([["A",0,0,0,0,"id"],["B",0,0,0,0,"gd"]], "gd").map(function (o) { return o[5]; }), I.order([["A",0,0,0,0,"id"],["B",0,0,0,0,"gd"]], "other").map(function (o) { return o[5]; })] }));
  }, 5); }, 5);' );
check( 'interests.js: the limits and the note', [ 'pathways' => 5, 'industries' => 8 ] === ( $ci['limits'] ?? null ) && 'The fewer you pick, the more useful this is to the people helping you.' === ( $ci['note'] ?? '' ) );
check( 'interests.js: over only above 5 Pathways or 8 Industries', [ false, true, true ] === ( $ci['over'] ?? null ) );
check( 'interests.js: toggle adds once, removes, and leaves the list it was given alone', [ 1, 2 ] === ( $ci['on']['pathways'] ?? null ) && [ 1 ] === ( $ci['twice']['pathways'] ?? null ) && [] === ( $ci['off']['pathways'] ?? null ) && [ 1 ] === ( $ci['same']['pathways'] ?? null ) );
check( 'interests.js: saves go out one at a time and the last list wins', [ [ 'me/career-interests', [ 1 ] ], [ 'me/career-interests', [ 1, 2, 3 ] ] ] === ( $ci['sent'] ?? null ) && [ 2, 2, 2 ] === ( $ci['got'] ?? null ) );
check( 'interests.js: the student\'s own program comes first; Other leaves the order', [ [ 'gd', 'id' ], [ 'id', 'gd' ] ] === ( $ci['order'] ?? null ) );
```

(`js_run()` returns `null` where node is missing; these checks then fail, as the other `js_run()` checks do. The first save resolves with the last response too: `got` is `[2, 2, 2]`.)

- [ ] **Step 2: Write the failing end-to-end tests**

```js
test('a student ticks Pathways and Industries on the Pathways page and they are saved', async ({ page, request }) => {
  await request.post(R + 'ci-reset');
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', major: 'gd' } });
  await login(page, 'student');
  const errs = watchErrors(page);
  await page.goto('/pathways/');
  await expect(page.locator('#pw-pick')).toHaveText('Tick the Pathways and Industries you’re interested in.');
  await expect(page.locator('.pw h2').first()).toHaveText('Graphic Design'); // their own major first
  await expect(page.getByRole('link', { name: 'Also see Industrial Design' })).toBeVisible();
  await page.getByRole('checkbox', { name: 'Brand & identity' }).check();
  await page.locator('.pw').first().locator('.pw-ind').getByRole('checkbox').first().check();
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry ticked.');
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Brand & identity']);
  expect((await person(request, 'student')).shown.industries).toHaveLength(1);
  await page.reload();
  await expect(page.getByRole('checkbox', { name: 'Brand & identity' })).toBeChecked();
  await page.getByRole('checkbox', { name: 'Brand & identity' }).uncheck();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual([]);
  expect(errs).toEqual([]);
});

test('a Pathway under both majors is one tick', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  const both = page.getByRole('checkbox', { name: 'Leadership & independent work' });
  await expect(both).toHaveCount(2);
  await both.first().check();
  await expect(both.nth(1)).toBeChecked();
  await expect.poll(async () => (await person(request, 'student')).stored.pathways).toHaveLength(1);
  await both.nth(1).uncheck();
  await expect(both.first()).not.toBeChecked();
});

test('quick ticks in a row are all saved', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  const names = ['Brand & identity', 'Advertising & marketing', 'Editorial & publishing', 'Type & lettering', 'Motion, film & media', 'Production & print'];
  await page.evaluate((ns) => { ns.forEach((n) => { [...document.querySelectorAll('.pw-g h3 label')].find((l) => l.textContent.trim() === n).querySelector('input').click(); }); }, names);
  await expect.poll(async () => (await person(request, 'student')).shown.pathways.length).toBe(6);
  await expect(page.locator('#pw-pick')).toContainText('The fewer you pick, the more useful this is to the people helping you.'); // more than 5 Pathways
  await page.getByRole('checkbox', { name: 'Production & print' }).uncheck();
  await expect(page.locator('#pw-pick')).not.toContainText('The fewer you pick');
});

test('a save that fails puts the box back and says so', async ({ page }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  await page.route('**/ci/v1/me/career-interests', (r) => r.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Try again."}' }));
  const box = page.getByRole('checkbox', { name: 'Illustration & information' });
  await box.check();
  await expect(box).not.toBeChecked();
});

test('signed out, the page asks you to sign in; faculty, partners, alumni and staff see no ticks', async ({ page }) => {
  await page.context().clearCookies();
  await page.goto('/pathways/');
  await expect(page.getByRole('link', { name: 'Sign in to save your interests' })).toHaveAttribute('href', /to=.*pathways/);
  await expect(page.locator('.pw-tick')).toHaveCount(0);
  await expect(page.locator('.pw h2').first()).toHaveText('Industrial Design'); // the page's own order
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    await page.goto('/pathways/');
    await expect(page.locator('.pw').first(), who).toBeVisible();
    await expect(page.locator('.pw-tick'), who).toHaveCount(0);
    await expect(page.locator('#pw-pick'), who).toHaveCount(0);
    await expect(page.getByText('Sign in to save your interests'), who).toHaveCount(0);
  }
});

test('the role search still filters with the tick boxes there', async ({ page }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  await page.fill('#pw-q', 'packaging');
  await expect(page.locator('.pw-g li:visible').first()).toContainText(/packaging/i);
  await expect(page.locator('#pw-count')).not.toBeEmpty();
});
```

- [ ] **Step 3: Run to verify they fail**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: five failing checks; the six new tests fail.

- [ ] **Step 4: Implement** `interests.js`, its loading, the section and its styles (tick boxes at least 24px to hit, visible focus, using the tokens in `tokens.css`). Run `node tools/site-text.js` for the new `T()` wording and `npm run build`.

- [ ] **Step 5: Run to verify they pass**, with every spec that draws the Pathways page or checks scripts and layout:

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/01-public.spec.js tests/e2e/specs/02-snapshots.spec.js tests/e2e/specs/07-accessibility.spec.js tests/e2e/specs/15-convert.spec.js tests/e2e/specs/17-scripts.spec.js tests/e2e/specs/18-layout.spec.js tests/e2e/specs/37-pathways.spec.js`
Expected: all pass (15 in spec 38). The signed-out Pathways page has one new line; if a snapshot or layout spec fails only because of that line, it is a real difference to look at, not a baseline to refresh without reading it.

- [ ] **Step 6: Add the accessibility check.** In `07-accessibility.spec.js`, follow how it scans a signed-in page and add the Pathways page as `student`, so the tick boxes and the status line are scanned. Run it.

- [ ] **Step 7: Commit**

```bash
git add careers-industry tests/e2e dev/checks.php
git commit -m "feat(interests): students tick Pathways and Industries on the Pathways page"
```

---

### Task 4: "My interests" in the account, and the screen after onboarding

**Files:**
- Modify: `careers-industry/assets/js/account.js` (`renderAccount()` at `:118`, a new `renderInterestsAsk()` beside `renderSetup()`, the student profile tab near `:591`, the click and submit handlers), `careers-industry/assets/css/site.css`
- Test: `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Consumes: `D.careerInterests`, `D.ciOptions` (Task 1); `window.CI_INTERESTS` (Task 3); `ROUTES.pathways`.
- Produces:
  - **The after-onboarding screen.** `renderAccount()` shows it when `u.kind === 'pending' && !u.external && u.requestedRole === 'student' && u.onboarded && u.status === 'pending' && D.careerInterests && !D.careerInterests.asked && !EDIT_SETUP`, before `renderWaiting()`.
    - Heading "What are you interested in?", intro "While you wait for approval, tell us what you’re interested in."
    - A form `#ac-ci-ask`: the Pathways of the student's own major, then its Industries, as check boxes (`name="pathways"` / `name="industries"`, value the ID); the other major's inside a closed `<details>` titled "Also see <other program>". A student whose major is Other sees both majors open, Industrial Design first. An Industry or Pathway under both majors is listed once, with the student's own major.
    - The over-limit note appears under the lists when `over()`.
    - Buttons "Save" and "Skip". Save posts the ticked IDs with `asked: true`; Skip posts only `asked: true`. Either way the waiting screen follows, and the screen is not shown again.
  - **"My interests"**, a section of the student's profile tab, directly before "Share your profile":
    - with ticks: two groups, "Pathways" and "Industries", each a list of chips, each chip a name and a button "Remove <name>" (`data-ac="ci-remove" data-kind data-id`); then a link "Add more on the Pathways page" to `ROUTES.pathways`;
    - with none: "Tick the Pathways and Industries you’re interested in." with the link "Choose on the Pathways page";
    - the over-limit note when `over()`.
    - Remove saves through `CI_INTERESTS.saver(api)` and redraws the section; a failure redraws it unchanged and toasts the error.
  - Nothing is drawn for anyone whose `D.careerInterests` is `null`.

- [ ] **Step 1: Write the failing tests**

```js
test('after onboarding, a new student is asked once and can save', async ({ page, request }) => {
  const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'pending-student', major: 'gd', year: new Date().getFullYear() + 2 } })).json();
  await signInAs(page, p);
  await page.goto('/account/');
  await expect(page.locator('h1')).toHaveText('What are you interested in?');
  await expect(page.locator('#view')).toContainText('While you wait for approval, tell us what you’re interested in.');
  const f = page.locator('#ac-ci-ask');
  await expect(f.locator('input[name=pathways]:visible')).toHaveCount(10); // Graphic Design's ten
  await expect(f.locator('details')).not.toHaveAttribute('open', '');
  await expect(f.locator('details summary')).toHaveText('Also see Industrial Design');
  await f.getByRole('checkbox', { name: 'Brand & identity' }).check();
  await f.locator('details summary').click();
  await f.getByRole('checkbox', { name: 'Product design' }).check();
  await expect(f.getByRole('checkbox', { name: 'Leadership & independent work' })).toHaveCount(1); // once, with their own major
  await f.getByRole('button', { name: 'Save' }).click();
  await expect(page.locator('h1')).toContainText('Thanks');
  const s = await person(request, p.login);
  expect(s.shown.pathways.sort()).toEqual(['Brand & identity', 'Product design']);
  expect(s.asked).toBe(true);
  await page.reload();
  await expect(page.locator('h1')).toContainText('Thanks'); // not asked again
});

test('Skip saves nothing and is not asked again; a major of Other sees both majors open', async ({ page, request }) => {
  const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'pending-student', major: 'other', year: new Date().getFullYear() + 1 } })).json();
  await signInAs(page, p);
  await page.goto('/account/');
  const f = page.locator('#ac-ci-ask');
  await expect(f.locator('details')).toHaveCount(0);
  await expect(f.locator('input[name=pathways]:visible')).toHaveCount(20);
  await f.getByRole('button', { name: 'Skip' }).click();
  await expect(page.locator('h1')).toContainText('Thanks');
  const s = await person(request, p.login);
  expect(s.stored).toEqual({ pathways: [], industries: [] });
  expect(s.asked).toBe(true);
});

test('faculty setting up, and "Change my answers", are not shown the interests screen in the way', async ({ page, request }) => {
  const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'pending-student', major: 'id', year: new Date().getFullYear() + 1 } })).json();
  await signInAs(page, p);
  await page.goto('/account/');
  await page.locator('#ac-ci-ask').getByRole('button', { name: 'Skip' }).click();
  await page.getByRole('button', { name: 'Change my answers' }).click();
  await expect(page.locator('#ac-setup')).toBeVisible();
});

test('My interests in the account lists the ticks, removes one, and links to the Pathways page', async ({ page, request }) => {
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Type & lettering'], industries: [] } } });
  await login(page, 'student');
  await page.goto('/account/#profile');
  const sec = page.locator('.ac-sec', { has: page.getByRole('heading', { name: 'My interests' }) });
  await expect(sec.locator('.ci-chip')).toHaveText([/Brand & identity/, /Type & lettering/]);
  await expect(sec.getByRole('link', { name: 'Add more on the Pathways page' })).toHaveAttribute('href', /\/pathways\//);
  await sec.getByRole('button', { name: 'Remove Brand & identity' }).click();
  await expect(sec.locator('.ci-chip')).toHaveText([/Type & lettering/]);
  expect((await person(request, 'student')).shown.pathways).toEqual(['Type & lettering']);
  await sec.getByRole('button', { name: 'Remove Type & lettering' }).click();
  await expect(sec).toContainText('Tick the Pathways and Industries you’re interested in.');
  await expect(sec.getByRole('link', { name: 'Choose on the Pathways page' })).toBeVisible();
  // the section sits before sharing, and says nothing about who sees it
  const titles = await page.locator('#ac-body .ac-sec h2').allInnerTexts();
  expect(titles.findIndex((t) => /My interests/.test(t))).toBe(titles.findIndex((t) => /Share your profile/.test(t)) - 1);
  await expect(sec).not.toContainText(/staff|faculty|partner|Industry Relations/i);
});

test('faculty, partners and alumni have no My interests section', async ({ page }) => {
  for (const who of ['faculty2', 'employer2', 'alum2']) {
    await login(page, who);
    await page.goto('/account/#profile');
    await expect(page.locator('#ac-body')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'My interests' }), who).toHaveCount(0);
  }
});
```

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: the five new tests fail.

- [ ] **Step 3: Implement** the screen, the section, their handlers and styles.

- [ ] **Step 4: Run to verify they pass**

Run: `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/04-accounts.spec.js tests/e2e/specs/07-accessibility.spec.js`
Expected: all pass (20 in spec 38).

- [ ] **Step 5: Commit**

```bash
git add careers-industry tests/e2e
git commit -m "feat(interests): My interests in the account, and an optional screen after onboarding"
```

---

### Task 5: The directory: lines on the card and two filters

**Files:**
- Modify: `careers-industry/assets/js/account.js` (`DIR`, `studentsTab()`, `drawDir()`, the opened profile, the filter change handler near `:1055`)
- Test: `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Consumes: the card's `pathways`, `industries`, `pathwayIds`, `industryIds` (Task 2); `D.ciOptions` (Task 1).
- Produces:
  - `DIR.pathway` and `DIR.industry` (an ID as a string, `''` for Any), with two fields after "Class of": `dir-pathway` "Pathway" and `dir-industry` "Industry", each "Any" then every option by name.
  - Under the filters: "Pathway and Industry find only students who share their interests."
  - `drawDir()` keeps a student only if, for each filter set, the student's `pathwayIds` / `industryIds` contains it. A card without those keys never matches a set filter.
  - On a card in the list and in the opened profile, when the card has them and the list is not empty: a line "Pathways: a, b" and a line "Industries: c". No line for an empty or absent list.

- [ ] **Step 1: Write the failing tests**

```js
test('the directory shows shared Career Interests and filters by Pathway and Industry', async ({ page, request }) => {
  const ind = (await person(request, 'student')).options.industries[0].name;
  await request.post(R + 'ci-reset');
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Brand & identity'], industries: [ind] }, share: ['profile', 'career_interests'] } });
  await request.post(R + 'ci-person', { data: { who: 'student2', as: 'student', picks: { pathways: ['Brand & identity'], industries: [] }, share: ['profile'] } }); // ticked, not shared
  await request.post(R + 'ci-person', { data: { who: 'student3', as: 'student', share: ['profile', 'career_interests'] } }); // shared, nothing ticked
  await login(page, 'faculty2');
  await request.post(R + 'dir-terms', { data: { who: 'faculty2' } });
  await page.goto('/account/#students');
  const item = (name) => page.locator('#ax-dir .ac-item', { has: page.getByRole('heading', { name }) });
  await expect(item('Ada Student')).toContainText('Pathways: Brand & identity');
  await expect(item('Ada Student')).toContainText('Industries: ' + ind);
  await expect(item('Sam student2')).not.toContainText('Pathways:');
  await expect(item('Sam student3')).not.toContainText('Pathways:');
  await expect(item('Sam student3')).not.toContainText('Industries:');
  await expect(page.locator('#ac-body')).toContainText('Pathway and Industry find only students who share their interests.');
  await page.selectOption('#f-dir-pathway', { label: 'Brand & identity' }); // use the id field() gives a field named dir-pathway
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']);
  await page.selectOption('#f-dir-pathway', { label: 'Type & lettering' });
  await expect(page.locator('#ax-dir .ac-item')).toHaveCount(0);
  await page.selectOption('#f-dir-pathway', '');
  await page.selectOption('#f-dir-industry', { label: ind });
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']);
  await page.selectOption('#f-dir-industry', '');
  await item('Ada Student').getByRole('button', { name: 'Open profile' }).click();
  await expect(page.locator('#ac-modal')).toContainText('Pathways: Brand & identity');
});

test('staff get the same directory: an unshared tick is not found by the filter', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/account/#students');
  await page.selectOption('#f-dir-pathway', { label: 'Brand & identity' });
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']);
});
```

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: the two new tests fail (no lines, no `dir-pathway` field).

- [ ] **Step 3: Implement.**

- [ ] **Step 4: Run to verify they pass**

Run: `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/04-accounts.spec.js tests/e2e/specs/05-permissions.spec.js`
Expected: all pass (22 in spec 38).

- [ ] **Step 5: Commit**

```bash
git add careers-industry tests/e2e
git commit -m "feat(interests): the directory shows shared Career Interests and filters by Pathway and Industry"
```

---

### Task 6: Staff: the account screen, the report, and the warning before trashing

**Files:**
- Modify: `careers-industry-core/inc/accounts/career-interests.php`, `inc/accounts/admin.php` (after the "Profile and files" table near `:765`), `inc/accounts/reports.php` (`CIC_REPORTS`, `cic_report()`), `inc/pathways.php`
- Test: `dev/checks.php`, `tests/e2e/specs/38-career-interests.spec.js`

**Interfaces:**
- Consumes: Task 1's functions; `cic_user_major_label()`, `cic_student_shares()`.
- Produces:
  - `cic_ci_tally( array $people, array $names ): array` (pure).
    - `$people`: `[ [ 'major' => label, 'year' => int|string, 'pathways' => int[], 'industries' => int[] ], … ]`.
    - `$names`: `[ 'pathways' => [ id => name ], 'industries' => [ id => name ] ]`, in page order.
    - Returns rows `[ kind, name, major, year, students ]`, in this order: every `Pathway` with at least one student, by page order then major then year; every `Industry` likewise; then one `No interests ticked` row per major and year that has such students; then one `All students` row per major and year. A student counts once per thing ticked. An ID missing from `$names` is ignored, and a student with only such IDs counts as having ticked nothing.
  - `cic_ci_report(): array`. `[ 'Career Interests', description, [ 'Kind', 'Name', 'Major', 'Class of', 'Students' ], rows ]`. People are approved students (`ci_student`), and alumni who were converted from students (`cic_converted` set), with their major label and graduation year (`cic_grad_year`, kept at conversion). Students awaiting approval are left out. The description: "What students want to go into: students per Pathway and Industry, by major and class. Approved students and past classes; every student counts, shared or not. The dates above don’t apply."
  - `CIC_REPORTS['interests'] = 'Career Interests'`, after `sharing`; `cic_report( 'interests', … )` returns `cic_ci_report()`. The CSV comes from the existing export.
  - `cic_ci_counts(): array`. `[ 'pathways' => [ id => n ], 'industries' => [ id => n ] ]`: how many people who can edit (students, and students awaiting approval) have each ID stored. One pass over the users that have the meta.
  - **Account screen:** for a student, a student awaiting approval, or a converted alumnus/alumna with anything stored, a row "Career Interests" in the profile table: "Pathways: a, b" and "Industries: c" (or "None ticked"), then "(shared)" or "(not shared)" for a student, "(as a student; kept for staff)" for an alumnus/alumna. No form control.
  - **Before trashing** (spec point 30): on the Pathways and Industries lists and edit screens, the "Trash" / "Move to Trash" link of an entry that `cic_ci_counts()` says N ≥ 1 people ticked asks first, with the browser's confirm:
    > N students ticked this as a Career Interest. In the trash it is hidden from their lists and comes back if you restore it. Deleting it permanently removes it from their lists. Move it to the trash?

    ("1 student" in the singular.) Cancelling leaves it. This is a small inline script printed on those four screens with the counts; it changes nothing for an entry nobody ticked. Deleting permanently from the trash keeps WordPress's own behaviour (Task 1's hook removes the ticks).

- [ ] **Step 1: Write the failing checks**

```php
lift( "$core/accounts/career-interests.php", 'cic_ci_tally' );
$tn = [ 'pathways' => [ 7 => 'Brand', 9 => 'Type' ], 'industries' => [ 30 => 'Toys' ] ];
$tp = [
	[ 'major' => 'Graphic Design', 'year' => 2027, 'pathways' => [ 9, 7 ], 'industries' => [ 30 ] ],
	[ 'major' => 'Graphic Design', 'year' => 2027, 'pathways' => [ 7 ], 'industries' => [] ],
	[ 'major' => 'Graphic Design', 'year' => 2028, 'pathways' => [], 'industries' => [] ],
	[ 'major' => 'Industrial Design', 'year' => 2027, 'pathways' => [ 404 ], 'industries' => [] ],
];
check( 'career interests report: per Pathway and Industry by major and class, then who ticked nothing, then everyone', [
	[ 'Pathway', 'Brand', 'Graphic Design', 2027, 2 ],
	[ 'Pathway', 'Type', 'Graphic Design', 2027, 1 ],
	[ 'Industry', 'Toys', 'Graphic Design', 2027, 1 ],
	[ 'No interests ticked', '', 'Graphic Design', 2028, 1 ],
	[ 'No interests ticked', '', 'Industrial Design', 2027, 1 ],
	[ 'All students', '', 'Graphic Design', 2027, 2 ],
	[ 'All students', '', 'Graphic Design', 2028, 1 ],
	[ 'All students', '', 'Industrial Design', 2027, 1 ],
] === cic_ci_tally( $tp, $tn ) );
check( 'career interests report: nobody at all is no rows', [] === cic_ci_tally( [], $tn ) );
```

- [ ] **Step 2: Write the failing end-to-end tests**

```js
test('the Career Interests report counts approved students and past classes, shared or not', async ({ page, request }) => {
  const y = new Date().getFullYear();
  await request.post(R + 'ci-reset');
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity'], industries: [] }, share: [] } });
  await request.post(R + 'ci-person', { data: { who: 'student2', as: 'student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity', 'Type & lettering'], industries: [] }, share: ['career_interests'] } });
  await request.post(R + 'ci-person', { data: { who: 'student3', as: 'student', major: 'gd', year: y + 1 } });
  await request.post(R + 'ci-person', { data: { who: 'new', as: 'pending-student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity'], industries: [] } } }); // not approved: left out
  const alum = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student', major: 'gd', year: y - 1, picks: { pathways: ['Type & lettering'], industries: [] } } })).json();
  await request.post(R + 'ci-person', { data: { who: alum.login, as: 'alumni' } });
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-reports&r=interests'); // the Reports screen's real address
  const row = (kind, name, year) => page.locator('table tbody tr').filter({ hasText: kind }).filter({ hasText: name || 'Graphic Design' }).filter({ hasText: String(year) });
  await expect(row('Pathway', 'Brand & identity', y + 1).locator('td').last()).toHaveText('2');
  await expect(row('Pathway', 'Type & lettering', y + 1).locator('td').last()).toHaveText('1');
  await expect(row('Pathway', 'Type & lettering', y - 1).locator('td').last()).toHaveText('1'); // the class that graduated
  await expect(row('No interests ticked', '', y + 1).locator('td').last()).toHaveText('1');
  await expect(row('All students', '', y + 1).locator('td').last()).toHaveText('3');
  const dl = page.waitForEvent('download');
  await page.getByRole('link', { name: /CSV/ }).click();
  const csv = require('fs').readFileSync(await (await dl).path(), 'utf8');
  expect(csv).toContain('Kind,Name,Major,"Class of",Students');
  expect(csv).toContain('Pathway,"Brand & identity","Graphic Design",' + (y + 1) + ',2');
});

test('after conversion to alumni the ticks are kept for staff only and cannot be changed', async ({ page, request }) => {
  const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student', major: 'id', year: new Date().getFullYear(), picks: { pathways: ['Product design'], industries: [] }, share: ['profile', 'career_interests'] } })).json();
  const a = await (await request.post(R + 'ci-person', { data: { who: p.login, as: 'alumni' } })).json(); // returns the login and password the alumnus/alumna now has
  let s = await person(request, a.login);
  expect(s.kind).toBe('alumni');
  expect(s.shown.pathways).toEqual(['Product design']);
  expect(s.share).toEqual([]);
  await signInAs(page, a);
  expect((await save(page, { pathways: [], industries: [] })).status()).toBe(400);
  expect((await person(request, a.login)).shown.pathways).toEqual(['Product design']);
  await page.goto('/account/#profile');
  await expect(page.locator('#ac-body')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'My interests' })).toHaveCount(0);
  await page.goto('/pathways/');
  await expect(page.locator('.pw-tick')).toHaveCount(0);
  await login(page, 'faculty2');
  expect((await page.request.get(REST + 'directory/' + s.id, { headers: { 'X-WP-Nonce': await restNonce(page) } })).status()).toBe(404);
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + s.id);
  await expect(page.locator('tr', { hasText: 'Career Interests' })).toContainText('Pathways: Product design');
  await expect(page.locator('tr', { hasText: 'Career Interests' })).toContainText('(as a student; kept for staff)');
});

test('the staff account screen shows a student\'s Career Interests and whether they are shared, with nothing to edit', async ({ page, request }) => {
  await login(page, 'admin');
  for (const [who, shared] of [['student', '(not shared)'], ['student2', '(shared)']]) {
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + (await person(request, who)).id);
    const row = page.locator('tr', { hasText: 'Career Interests' });
    await expect(row).toContainText('Pathways: Brand & identity');
    await expect(row).toContainText(shared);
    await expect(row.locator('input, select, button, textarea')).toHaveCount(0);
  }
  await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + (await person(request, 'student3')).id);
  await expect(page.locator('tr', { hasText: 'Career Interests' })).toContainText('None ticked');
});

test('trashing a Pathway or Industry students ticked asks first, with the number', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const made = await (await page.request.post('/wp-json/wp/v2/ci_pathway', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Soon gone', status: 'publish' } })).json();
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Soon gone'], industries: [] } } });
  await request.post(R + 'ci-person', { data: { who: 'student2', as: 'student', picks: { pathways: ['Soon gone'], industries: [] } } });
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Soon');
  let said = '';
  page.once('dialog', (d) => { said = d.message(); d.dismiss(); });
  await page.locator('#post-' + made.id).hover();
  await page.locator('#post-' + made.id + ' .row-actions .trash a').click();
  expect(said).toBe('2 students ticked this as a Career Interest. In the trash it is hidden from their lists and comes back if you restore it. Deleting it permanently removes it from their lists. Move it to the trash?');
  expect((await (await request.get(R + 'pathways-state')).json()).pathways.find((p) => p.id === made.id).status).toBe('publish'); // cancelled
  await page.goto('/wp-admin/post.php?action=edit&post=' + made.id);
  page.once('dialog', (d) => d.accept());
  await page.locator('#delete-action a').click();
  await expect(page).toHaveURL(/edit\.php/);
  expect((await person(request, 'student')).shown.pathways).toEqual([]);
  // an entry nobody ticked is trashed without a question
  const quiet = await (await page.request.post('/wp-json/wp/v2/ci_industry', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Nobody ticked this', status: 'publish' } })).json();
  await page.goto('/wp-admin/edit.php?post_type=ci_industry&s=Nobody');
  let asked = false;
  page.once('dialog', (d) => { asked = true; d.accept(); });
  await page.locator('#post-' + quiet.id).hover();
  await page.locator('#post-' + quiet.id + ' .row-actions .trash a').click();
  await expect(page.locator('#message')).toBeVisible();
  expect(asked).toBe(false);
});
```

- [ ] **Step 3: Run to verify they fail**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js`
Expected: `cic_ci_tally not found`; then the four new tests fail.

- [ ] **Step 4: Implement.**

- [ ] **Step 5: Run to verify they pass**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/37-pathways.spec.js tests/e2e/specs/06-admin.spec.js tests/e2e/specs/11-admin-workflow.spec.js`
Expected: all pass (26 in spec 38).

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core dev/checks.php tests/e2e
git commit -m "feat(interests): staff see each student's Career Interests and a report of them; trashing something students ticked asks first"
```

---

### Task 7: Documentation and the full run

**Files:**
- Modify: `careers-industry-core/README.md`, `docs/developing.md`, `docs/editing.md`, `tests/e2e/shard.sh` (only its comment, if spec 38 unbalances the third shard)

- [ ] **Step 1: `docs/editing.md`**, for staff, a "Career Interests" part under "Pathways, Role Titles and Industries":
  - what students see and where they tick; that it is optional;
  - where staff see them (the account screen; Reports › Career Interests, with CSV) and that only the student can change them;
  - the fifth sharing item and that it starts off for everyone;
  - what trashing, restoring and deleting a Pathway or Industry does to students' ticks;
  - what happens at the June conversion;
  - **"Add this to the Privacy Notice by hand."** The plugin never overwrites an edited notice. Under "Who can see it", after the line about student profiles, add: "**Career interests** a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them." Under "What we collect", add to the Students row: "the Pathways and Industries you tick as career interests". Do not press "Ask everyone to agree again".

- [ ] **Step 2: `docs/developing.md`**, a "Career Interests" section: the meta and its shape; `cic_career_interests()` as the only reader (it hides what is not published); `cic_ci_can_edit()`; the route; `pathwayPick`, `careerInterests` and `ciOptions`; `interests.js` and why saves are queued; `CIC_CONSENT_VERSION`; that "interests" alone is the contact form's word; the test routes.

- [ ] **Step 3: `careers-industry-core/README.md`**: a line in the accounts section and in the reports list.

- [ ] **Step 4: Run everything**

Run: `php dev/checks.php && vendor/bin/phpcs && node tools/site-text.js --check && node tools/prune-sections.js --check && python3 tools/patterns.py --check && npm run build`
Expected: all exit 0.

Run: `npm run e2e:stop && npm run e2e:start && npm run e2e -- --trace off`
Expected: the whole suite passes on a fresh site.

- [ ] **Step 5: Commit**

```bash
git add careers-industry-core/README.md docs tests/e2e/shard.sh
git commit -m "docs: Career Interests, and the sentence to add to the Privacy Notice by hand"
```

---

## Things to know

- **The Pathways page is the only place a student adds ticks after onboarding.** The account lists and removes them (spec point 12).
- **"Own major first" on the Pathways page** puts the student's program first with a link to the other; nothing is hidden there, because the page is also where everyone reads both programs. The after-onboarding screen is where the other major sits behind one click.
- **The report ignores the date range** the Reports screen shows: Career Interests are a current list, not dated events. The description says so.
- **Past classes in the report** are alumni who were converted from students. A class is its own rows; there is no separate year picker.
- **The trash warning is a browser confirm**, because WordPress trashes with one click and has no confirmation screen. Bulk "Move to Trash" is not asked; the ticks are only hidden and come back on restore.
- **Throwaway accounts.** Tests that need a student awaiting approval or a conversion to alumni use accounts the `ci-person` route makes and `ci-reset` deletes, so the fixture students keep their sign-ins.

## Spec coverage

| Spec point | Task |
|---|---|
| 10. Students only, including one awaiting approval | 1 |
| 11. Any Pathway and Industry; none is fine | 1, 3 |
| 12. Four places to tick (the fourth, on each page, is step 3) | 3, 4 |
| 13. One list, saved as each tick changes | 1, 3, 4 |
| 14. Own major first; Other sees both | 3, 4 |
| 15. No limit; the note above 5 and 8 | 3, 4 |
| 16. Nudge on the Pathways page and in My interests; no email | 3, 4 |
| 17. Signed-out prompt; nobody else sees ticks | 3 |
| 18. No line saying who sees them | 3, 4 |
| 19. Staff see everyone's | 6 |
| 20. Fifth sharing item, off to start | 2 |
| 21. Consent record and version | 2 |
| 22. Only the student edits | 1, 6 |
| 23. Staff account screen | 6 |
| 24. Directory card lines (links are step 3) | 2, 5 |
| 25. Directory filters and their note | 5 |
| 26. The report, with CSV | 6 |
| 27. Profiles and sharing gains the item | 2 |
| 28. June conversion | 6 |
| 29. Renaming keeps ticks | 1 (IDs are stored, not names) |
| 30. Trash, restore, delete; the count | 1, 6 |
| 31. Privacy notice | 2, 7 |
| 32. Export and erasure | 2 |
| 33. Ticks not logged; sharing logged | 1, 2 |
