# Illinois Design Expo, phase 1: Expo, Sponsorship Packages, Table Registrations, Exhibitors — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff create an Expo with its Sponsorship Packages. Partners register a table for their Partner Organization by choosing a package. Staff confirm registrations and mark them invoiced or paid. Everyone sees the confirmed Exhibitors.

**Architecture:** Follow portfolio reviews:
- **Data:** the plugin's own tables (`inc/expo/schema.php`), with pure rules in `inc/expo/rules.php` checked by `dev/checks.php`.
- **Data access and state changes:** under a per-Expo lock (`inc/expo/expos.php`, `inc/expo/registrations.php`).
- **Interfaces:** REST under `ci/v1/expo`, staff screens as an Events hub tab, and emails declared with `cic_email_def`.
- **Front end:** the theme draws four new features from one section file, `assets/js/sections/expo-live.js`. Public data comes inline as `CI.expo`; personal data comes from REST with `no-store`.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, `$wpdb` + `dbDelta`, WP REST API, vanilla JS sections (`CI_SECS`), Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-19-illinois-design-expo-design.md` (points 1–17, 52–55). Vocabulary: `CONTEXT.md` › Illinois Design Expo.

## Global Constraints

- **Terms** in code comments, admin text, emails and wording are the glossary's: Expo, Sponsorship Package, Table Registration, Exhibitor, Representative. Never "booth", "tier", "vendor", or "proposal" (for these).
- **Prefixes:** functions `cic_expo_*`, tables `{$wpdb->prefix}cic_expo_*`, options `cic_expo_*`, REST `ci/v1/expo…`.
- **Time:** all times are stored as Unix timestamps. They are shown in `America/Chicago` (`cic_ev_tz()`).
- **Staff** means `manage_options`. Every admin action checks it and a nonce named `cic_expo_<action>`.
- **Personal REST responses** send `Cache-Control: no-store, private`.
- **People's data in the browser** (names, organization text, "looking for") is drawn as text with `A.esc`. It is never printed in a page's HTML: public Exhibitor data is the exception, and it is escaped.
- **Logos:** PNG, JPEG or WebP only, at most 2 MB. No SVG.
- **"Looking for"** is at most 400 characters. A table label is at most 20.
- **Price** is whole dollars, an int at least 0. **Tables** per package is an int at least 1. **Limit** is an int at least 0, where 0 means no limit.
- **Sold out:** a package's pending and confirmed registrations reach its limit.
- **Deadline default:** table registration closes 21 days before the Expo's start, at 23:59 Chicago time.
- **Upkeep:**
  - every new table is listed in `CIC_WIPE_TABLES`;
  - all personal data is in `cic_priv_groups()`;
  - wording changes are followed by `node tools/site-text.js` (rebuilds `careers-industry/inc/site-text.json`);
  - PHPCS passes (`vendor/bin/phpcs`).
- **Version:** the release is `1.42.0` (`VERSION`).

## Review Focus

1. **Two members of one organization register at the same moment.** Expect exactly one registration, and the second person sees it. *Test:* Task 3, `cic_expo_reg_create` uses the lock plus the unique key, so a second call returns `exists`.
2. **The last place in a limited package taken twice at once.** Expect one success and one "Sold out". *Test:* Task 3 counts under the lock; Task 2 checks `cic_expo_pkg_left`.
3. **A partner whose organization membership was removed** (status `removed`) still opens the registration panel. Expect no access to the old registration. *Test:* Task 5, an e2e case where `/expo/me` returns `can: "inactive"` after removal.
4. **Staff edit a package's limit below the number already sold.** Expect existing registrations to be kept, and the package to show Sold out. *Test:* Task 2, `cic_expo_pkg_left( limit 2, taken 3 ) === 0`.
5. **A logo that is really HTML or SVG, renamed to .png.** Expect it to be rejected. *Test:* Task 6 checks the content type with `wp_check_filetype_and_ext` plus `getimagesize`, and an e2e upload of `<svg>` bytes returns 400.

---

## File Structure

| File | Responsibility |
|---|---|
| `careers-industry-core/inc/expo/schema.php` (create) | Tables, `CIC_EXPO_DB`, upgrade on `plugins_loaded` |
| `careers-industry-core/inc/expo/rules.php` (create) | Pure rules: current Expo, deadlines, package availability, registration transitions, validation, eligibility |
| `careers-industry-core/inc/expo/expos.php` (create) | Expo and package storage, copy from last year, public front data |
| `careers-industry-core/inc/expo/registrations.php` (create) | Table Registrations and Representatives storage, state changes under lock, logo, Exhibitor list |
| `careers-industry-core/inc/expo/notify.php` (create) | `cic_email_def` declarations and senders |
| `careers-industry-core/inc/expo/rest.php` (create) | `ci/v1/expo` routes |
| `careers-industry-core/inc/expo/admin.php` (create) | Events › Illinois Design Expo tab |
| `careers-industry-core/careers-industry-core.php` (modify :44-46) | Load `inc/expo/*` |
| `careers-industry-core/inc/events.php` (modify :575-595, :611-624) | Remove `expo` as a calendar destination |
| `careers-industry-core/inc/emails.php` (modify :222-228, :315-318) | `expo` staff alert address |
| `careers-industry-core/inc/admin-menu.php` (modify :235-244) | Hub tab |
| `careers-industry-core/inc/uninstall-wipe.php` (modify :18) | New tables |
| `careers-industry-core/inc/privacy.php` (modify, `cic_priv_groups`) | Export and erase |
| `careers-industry/inc/sections.php` (modify :76-93) | `'expo-live' => [ 'expo' ]` |
| `careers-industry/inc/convert-features.php` (modify :148-179) | Four features in the inserter |
| `careers-industry/inc/setup.php` (modify near :238) | `CI.expo` |
| `careers-industry/assets/js/sections/expo-live.js` (create) | The four features |
| `careers-industry/assets/css/` (the sections stylesheet that holds `.rev-*`) | `.expo-*` styles from existing tokens only |
| `dev/checks.php` (modify) | Checks for `rules.php` |
| `tests/e2e/setup.sh` (modify) | Org "Acme Labs" with employer2 as member, a second member `employer3` |
| `tests/e2e/specs/24-expo-registrations.spec.js` (create) | Phase 1 flow |
| `tests/e2e/specs/16-privacy.spec.js` (modify) | Representatives and registrations in export and erase |
| `docs/editing.md`, `docs/developing.md`, `VERSION` (modify) | Docs and release |

---

### Task 1: Tables and loading

**Files:**
- Create: `careers-industry-core/inc/expo/schema.php`
- Modify: `careers-industry-core/careers-industry-core.php:44-46`, `careers-industry-core/inc/uninstall-wipe.php:18`

**Interfaces:**
- Produces: `CIC_EXPO_DB = 1`; `cic_expo_tables(): array` with keys `expos`, `packages`, `regs`, `reps`; `cic_expo_install_tables(): void`.

- [ ] **Step 1: Write the failing check.** `dev/checks.php` already verifies that each `CREATE TABLE` in the plugin is in `CIC_WIPE_TABLES`. Run `php dev/checks.php` after creating `schema.php` (step 2) without touching the wipe list. Expected: FAIL naming `cic_expo_expos`.
- [ ] **Step 2: Create `schema.php`** on the pattern of `inc/reviews/schema.php`:
  - **`cic_expo_expos`:**
    - `id` bigint auto-increment
    - `title` varchar(190)
    - `start_ts`, `end_ts` bigint
    - `venue` varchar(190), `address` varchar(255), `intro` text
    - `status` varchar(12), default `draft`: one of draft, published, cancelled, past
    - `settings` longtext (JSON: `reg_close` int)
    - `created`, `updated` datetime
    - key `start_ts`
  - **`cic_expo_packages`:**
    - `id`, `expo_id`
    - `name` varchar(120)
    - `price` int unsigned
    - `benefits` text
    - `tables` smallint unsigned, default 1
    - `qty` int unsigned, default 0
    - `sort` int
    - `active` tinyint(1), default 1
    - key `expo_id`
  - **`cic_expo_regs`:**
    - `id`, `expo_id`, `org_id` bigint, `package_id`
    - `status` varchar(20), default `pending`: pending, confirmed, declined, withdraw_req, withdrawn
    - `pay` varchar(12), default `none`: none, invoiced, paid
    - `looking` varchar(400)
    - `disciplines` varchar(190): a JSON list of `CIC_MAJORS` keys
    - `website` varchar(255)
    - `tbl` varchar(20)
    - `note` text (staff note shown to the organization on decline)
    - `created_by` bigint
    - `created`, `updated` datetime
    - `UNIQUE KEY expo_org (expo_id, org_id)`
  - **`cic_expo_reps`:**
    - `id`, `reg_id`, `user_id` bigint default 0
    - `name` varchar(190), `email` varchar(190)
    - `token` char(32)
    - key `reg_id`, key `email`

  Upgrade on `plugins_loaded` priority 5 when `get_option('cic_expo_db') < CIC_EXPO_DB`.
- [ ] **Step 3: Load the module.** Add `foreach ( [ 'schema', 'rules', 'expos', 'registrations', 'notify', 'rest', 'admin' ] as $cic_part ) require_once CIC_DIR . 'inc/expo/' . $cic_part . '.php';` after the reviews loop. Create the other six files as empty guarded stubs (`if ( ! defined( 'ABSPATH' ) ) exit;`).
- [ ] **Step 4: Add the wipe entries.** Append `'cic_expo_expos', 'cic_expo_packages', 'cic_expo_regs', 'cic_expo_reps'` to `CIC_WIPE_TABLES`.
- [ ] **Step 5: Run checks.** `php dev/checks.php && php -l careers-industry-core/inc/expo/schema.php`. Expected: all pass.
- [ ] **Step 6: Commit** `feat(expo): tables for Expos, Sponsorship Packages, Table Registrations, Representatives`.

### Task 2: Pure rules

**Files:**
- Create: `careers-industry-core/inc/expo/rules.php`
- Test: `dev/checks.php` (new block "Expo rules")

**Interfaces:**
- **Produces:**
  - `cic_expo_pick_current( array $expos, int $now ): ?array`. From rows with `status`, `start_ts`, `end_ts`, it returns the published Expo with the smallest `start_ts` whose `end_ts >= $now`. If there is none, it returns the published or past Expo with the largest `end_ts`. Otherwise `null`. Drafts and cancelled Expos are never returned.
  - `cic_expo_reg_close_default( int $start_ts, DateTimeZone $tz ): int`. Returns 23:59:00 local time, 21 days before the start date.
  - `cic_expo_pkg_left( array $pkg, int $taken ): ?int`. Returns `null` when `qty` is 0 (no limit), otherwise `max(0, qty - taken)`.
  - `cic_expo_reg_next( string $status, string $action, bool $staff ): ?string`. Returns the next status, or `null` when the move isn't allowed. The table is spec point 13:

    | From | Action | Who | To |
    |---|---|---|---|
    | pending | confirm | staff | confirmed |
    | pending | decline | staff | declined |
    | pending | withdraw | partner | withdrawn |
    | confirmed | withdraw | partner | withdraw_req |
    | withdraw_req | approve_withdraw | staff | withdrawn |
    | withdraw_req | refuse_withdraw | staff | confirmed |
    | declined, withdrawn | reopen | staff | pending |

  - `cic_expo_counts_toward_limit( string $status ): bool`. True for pending, confirmed and withdraw_req.
  - `cic_expo_reg_clean( array $in, array $pkgs, array $taken, ?array $was ): array`. Returns `[ array $clean, array $errors ]`, where `$errors` maps a field to its message.
    - **`package_id`:** must be an active package in `$pkgs`. It must have places left, unless it equals `$was['package_id']`.
    - **`looking`:** trimmed, plain text, 1–400 characters.
    - **`disciplines`:** filtered to the keys of `CIC_MAJORS`.
    - **`website`:** `esc_url_raw`, http(s) only, or empty.
    - **`reps`:** 1–6 entries of `{name, email}`. Each name is 1–190 characters and each email passes `is_email`, de-duplicated by lower-case email.
  - `cic_expo_can_register( string $kind, string $status, bool $alum_employer, int $org_id, int $now, int $close ): string`. Returns `''` when allowed, otherwise one of:

    | Code | When |
    |---|---|
    | `signin` | `$kind` is empty |
    | `inactive` | the status is not approved |
    | `not_partner` | the kind is not employer or community, and not alumni with `$alum_employer` |
    | `no_org` | `$org_id` is 0 |
    | `closed` | `$now > $close` |

- [ ] **Step 1: Write the failing checks** in `dev/checks.php` (lift each function from `$core/expo/rules.php`):

```php
$ex = [
  [ 'id' => 1, 'status' => 'past',      'start_ts' => 100,  'end_ts' => 200 ],
  [ 'id' => 2, 'status' => 'published', 'start_ts' => 1000, 'end_ts' => 1100 ],
  [ 'id' => 3, 'status' => 'draft',     'start_ts' => 900,  'end_ts' => 950 ],
  [ 'id' => 4, 'status' => 'cancelled', 'start_ts' => 800,  'end_ts' => 850 ],
];
check( 'expo current: next published', cic_expo_pick_current( $ex, 500 )['id'] === 2 );
check( 'expo current: during the day', cic_expo_pick_current( $ex, 1050 )['id'] === 2 );
check( 'expo current: after, latest ended', cic_expo_pick_current( $ex, 5000 )['id'] === 2 );
check( 'expo current: none', cic_expo_pick_current( [ $ex[2], $ex[3] ], 0 ) === null );
$tz = new DateTimeZone( 'America/Chicago' );
$s  = ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp();
check( 'expo reg close default', cic_expo_reg_close_default( $s, $tz ) === ( new DateTime( '2027-03-26 23:59', $tz ) )->getTimestamp() );
check( 'pkg no limit', cic_expo_pkg_left( [ 'qty' => 0 ], 9 ) === null );
check( 'pkg left', cic_expo_pkg_left( [ 'qty' => 5 ], 3 ) === 2 );
check( 'pkg over-sold reads 0', cic_expo_pkg_left( [ 'qty' => 2 ], 3 ) === 0 );
check( 'reg: staff confirm', cic_expo_reg_next( 'pending', 'confirm', true ) === 'confirmed' );
check( 'reg: partner cannot confirm', cic_expo_reg_next( 'pending', 'confirm', false ) === null );
check( 'reg: confirmed withdraw is a request', cic_expo_reg_next( 'confirmed', 'withdraw', false ) === 'withdraw_req' );
check( 'reg: pending withdraw is immediate', cic_expo_reg_next( 'pending', 'withdraw', false ) === 'withdrawn' );
check( 'reg: refuse withdraw', cic_expo_reg_next( 'withdraw_req', 'refuse_withdraw', true ) === 'confirmed' );
check( 'reg: withdrawn cannot confirm', cic_expo_reg_next( 'withdrawn', 'confirm', true ) === null );
check( 'counts: withdraw_req holds its place', cic_expo_counts_toward_limit( 'withdraw_req' ) && ! cic_expo_counts_toward_limit( 'declined' ) );
$pk = [ 7 => [ 'id' => 7, 'qty' => 1, 'active' => 1 ], 8 => [ 'id' => 8, 'qty' => 0, 'active' => 0 ] ];
$ok = [ 'package_id' => 7, 'looking' => ' UX interns ', 'disciplines' => [ 'gd', 'zz' ], 'website' => 'javascript:alert(1)', 'reps' => [ [ 'name' => 'Emma', 'email' => 'E@x.com' ], [ 'name' => 'Dup', 'email' => 'e@x.com' ] ] ];
[ $c, $e ] = cic_expo_reg_clean( $ok, $pk, [], null );
check( 'clean ok', $e === [] && $c['looking'] === 'UX interns' && $c['disciplines'] === [ 'gd' ] && $c['website'] === '' && count( $c['reps'] ) === 1 );
[ , $e ] = cic_expo_reg_clean( $ok, $pk, [ 7 => 1 ], null );
check( 'clean sold out', isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( $ok, $pk, [ 7 => 1 ], [ 'package_id' => 7 ] );
check( 'clean keeps own place', ! isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 8 ] + $ok, $pk, [], null );
check( 'clean inactive package', isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'looking' => str_repeat( 'a', 401 ), 'reps' => [] ] + $ok, $pk, [], null );
check( 'clean looking and reps', isset( $e['looking'], $e['reps'] ) );
check( 'can: signin', cic_expo_can_register( '', '', false, 0, 0, 9 ) === 'signin' );
check( 'can: alum employer', cic_expo_can_register( 'alumni', 'approved', true, 5, 0, 9 ) === '' );
check( 'can: alum not employer', cic_expo_can_register( 'alumni', 'approved', false, 5, 0, 9 ) === 'not_partner' );
check( 'can: no org', cic_expo_can_register( 'employer', 'approved', false, 0, 0, 9 ) === 'no_org' );
check( 'can: closed', cic_expo_can_register( 'community', 'approved', false, 5, 10, 9 ) === 'closed' );
check( 'can: removed member', cic_expo_can_register( 'employer', 'removed', false, 5, 0, 9 ) === 'inactive' );
```

  If the shim lacks `esc_url_raw`, `is_email` or `wp_strip_all_tags`, add minimal versions to `dev/wp_shim.php`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL, because `cic_expo_pick_current not found`.
- [ ] **Step 3: Implement the seven functions** in `rules.php`. They have no `$wpdb`, no options and no `time()`: everything comes in as arguments.
- [ ] **Step 4: Run** `php dev/checks.php`. Expected: no FAIL lines, exit 0.
- [ ] **Step 5: Commit** `feat(expo): pure rules for the current Expo, packages and Table Registrations`.

### Task 3: Storage and state changes

**Files:**
- Create: `careers-industry-core/inc/expo/expos.php`, `careers-industry-core/inc/expo/registrations.php`

**Interfaces:**
- **Consumes:** Task 2 rules; `cic_lock( 'expo_' . $expo_id )` and `cic_unlock` (helpers.php); `cic_user_org`, `cic_org_get`, `cic_org_members` (orgs.php).
- **Produces:**
  - **Expos and packages** (`expos.php`):
    - `cic_expo_get( int $id ): ?array` (with `settings` decoded) and `cic_expo_all(): array`.
    - `cic_expo_current(): ?array`, which is `cic_expo_pick_current( cic_expo_all(), time() )`.
    - `cic_expo_save( array $in, int $id = 0 ): int|WP_Error`. A new Expo fills `settings.reg_close` from `cic_expo_reg_close_default` unless one is given.
    - `cic_expo_copy_packages( int $from, int $to ): int`. Returns the number copied.
    - `cic_expo_packages( int $expo_id, bool $active_only = false ): array`, keyed by id and sorted by `sort` then `id`.
    - `cic_expo_package_save( int $expo_id, array $in, int $id = 0 ): int|WP_Error` and `cic_expo_package_delete( int $id ): bool`. Delete is refused (returns false) when any registration uses the package; deactivate it instead.
    - `cic_expo_taken( int $expo_id ): array`: package_id => the count of registrations where `cic_expo_counts_toward_limit`.
    - `cic_expo_front(): ?array`. The public data for `CI.expo`: `id`, `title`, `start`, `end`, `venue`, `address`, `intro`, `status`, `reg_close`, `packages` (each `id`, `name`, `price`, `benefits` as a list of lines, `tables`, `left`: null or int), and `exhibitors` (from `cic_expo_exhibitors`). It has no table labels and no people.
  - **Registrations** (`registrations.php`):
    - `cic_expo_reg_get( int $id ): ?array` and `cic_expo_reg_for_org( int $expo_id, int $org_id ): ?array`. Both include `reps` (a list of `id`, `name`, `email`, `user_id`) and `package` (its row).
    - `cic_expo_reg_create( int $expo_id, int $uid, array $in ): array|WP_Error`. Under the lock it checks:
      - `cic_expo_can_register`, giving `cic_expo_<code>` with 403 (`closed` gives 409);
      - an existing registration for the organization, giving `cic_expo_exists` with 409;
      - then cleans with `cic_expo_reg_clean` against a fresh `cic_expo_taken`, giving `cic_expo_invalid` with 400 and `data.fields`.

      It inserts the registration and its Representatives, linking `user_id` by `get_user_by('email')`, with a `token` from `wp_generate_password( 32, false )`. After the lock it sends `expo_reg_received` and alerts staff. It returns the registration.
    - `cic_expo_reg_update( int $rid, int $uid, array $in ): array|WP_Error`. Only a member of the registration's organization can update it, and only while its status is pending, confirmed or withdraw_req and the Expo hasn't ended. It cleans with `$was` set to the stored row. A package change is checked against `taken` under the lock.
    - `cic_expo_reg_act( int $rid, string $action, bool $staff, string $note = '' ): array|WP_Error`. It applies `cic_expo_reg_next` under the lock. A move that isn't allowed gives `cic_expo_bad_move` with 409. It then sends the matching email (Task 4).
    - `cic_expo_reg_set_pay( int $rid, string $pay ): bool`, where `$pay` is none, invoiced or paid. It emails on invoiced and on paid.
    - `cic_expo_reg_set_table( int $rid, string $tbl ): bool`.
    - `cic_expo_exhibitors( int $expo_id, bool $with_tables = false ): array`. For confirmed registrations it lists `org` (the organization's name), `logo` (URL or ''), `website`, `looking`, `disciplines` (labels) and, only when `$with_tables`, `tbl`. It is sorted by name, case-insensitive.
    - `cic_expo_reg_front( array $reg ): array`. What members see: status, pay, the package's name, price and tables, `looking`, `disciplines`, `website`, `logo`, `reps`, `tbl`, `note`, and `can_edit`.

- [ ] **Step 1: Write the failing e2e test** in `tests/e2e/specs/24-expo-registrations.spec.js`, describe "storage". The test REST route `ci-e2e/v1/expo-seed` creates a published Expo 40 days out with packages "Table" (price 500, qty 0) and "Sponsor" (price 2500, qty 1, tables 2). Then:

```js
test('two members registering at once make one registration', async ({ browser }) => {
  // two signed-in pages in separate contexts (helpers' login(page, who)); api(page, method, path, body) is a small helper in this spec that calls fetch in the page with the WP REST nonce
  const [a, b] = await Promise.all(['employer2', 'employer3'].map(async (who) => { const p = await (await browser.newContext()).newPage(); await login(p, who); return p; }));
  const body = { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }] };
  const [r1, r2] = await Promise.all([api(a, 'POST', 'expo/registration', body), api(b, 'POST', 'expo/registration', body)]);
  expect([r1.status, r2.status].sort()).toEqual([201, 409]);
});
test('the last limited package goes to one organization', async ({ browser }) => { /* employer4 (org Beta) and alum-employer (org Gamma) both choose Sponsor: one 201, one 400 with fields.package_id */ });
```

  Add the route to `tests/e2e/mu-plugins/ci-e2e.php` beside `rev-hold`. Add users `employer3@acme-e2e.example` and `employer4@beta-e2e.example` to `setup.sh`, and link employer2 and employer3 to org "Acme Labs" and employer4 to "Beta Co" with `cic_org_create` and `cic_org_link`.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 24-expo`. Expected: FAIL (404 on `expo/registration`, until Task 5 adds routes; Tasks 3 and 5 land together for this test).
- [ ] **Step 3: Implement `expos.php` and `registrations.php`** with the signatures above. Hold `cic_lock( 'expo_' . $expo_id )` around every read-then-write; if it's busy, return `cic_expo_busy` with 503. Log with `cic_log( 'expo_reg_<action>', $uid, $org_name )`.
- [ ] **Step 4: Commit** together with Task 5 (Step 5 there).

### Task 4: Emails and staff alert address

**Files:**
- Create: `careers-industry-core/inc/expo/notify.php`
- Modify: `careers-industry-core/inc/emails.php:222-228` (allow key `expo`) and `:315-318` (a row `'expo' => [ 'Illinois Design Expo', 'A partner registers for a table or asks to withdraw.' ]`)

**Interfaces:**
- **Consumes:** `cic_email_def`, `cic_email`, `cic_notify_to`.
- **Produces:**
  - `cic_expo_mail( string $id, array $reg, array $extra = [] ): void`. It sends to every approved member of the registration's organization (`cic_org_members`). The exception is `expo_reg_received`, which goes only to `created_by`.
  - `cic_expo_alert( string $id, array $reg ): void`. Sends to `cic_notify_to( 'expo' )`.
  - **Email ids**, all in group `'Illinois Design Expo'`:

    | Id | Sent when |
    |---|---|
    | `expo_reg_received` | a registration is made |
    | `expo_reg_confirmed` | staff confirm |
    | `expo_reg_declined` | staff decline (with `{note}`) |
    | `expo_reg_withdrawn` | a registration is withdrawn |
    | `expo_reg_withdraw_refused` | staff refuse a withdrawal |
    | `expo_reg_invoiced` | staff mark it invoiced |
    | `expo_reg_paid` | staff mark it paid |
    | `expo_alert_new` | staff alert: new registration |
    | `expo_alert_withdraw` | staff alert: withdrawal request |

  - **Placeholders** on each email: `{first}`, `{org}`, `{expo}` (title and date), `{package}`, `{price}`, `{expo_url}` (the Expo page's permalink, `get_permalink( get_page_by_path( 'events/illinois-design-expo' ) )`). Admin alerts add `{admin_url}`.

- [ ] **Step 1: Write the failing check.** Add an e2e case: after a registration, `GET ci-e2e/v1/mail` holds a message to employer2 with subject "Illinois Design Expo: we got your table registration", and one to the staff address. Expected: FAIL.
- [ ] **Step 2: Declare the emails** with real wording, written like `rev_reviewer_received` (a short markdown body, with the site's tone). For example, `expo_reg_received` reads: "# Thanks for registering.\n\nHi {first}, we got {org}'s table registration for {expo}: {package} ({price}). Staff will confirm it and send an invoice.\n\n[See your registration]({expo_url})".
- [ ] **Step 3: Call the senders** from `cic_expo_reg_create`, `cic_expo_reg_act` and `cic_expo_reg_set_pay`. Each sender is called after the lock is released.
- [ ] **Step 4: Run** the e2e case. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Table Registration emails and staff alerts`.

### Task 5: REST

**Files:**
- Create: `careers-industry-core/inc/expo/rest.php`

**Interfaces:**
- **Consumes:** Tasks 2–4; `cic_user_kind`, `cic_user_status`, `cic_is_alum_employer`, `cic_user_org`.
- **Produces** these routes, all under `ci/v1`:

  | Route | Who | Returns |
  |---|---|---|
  | `GET /expo` | public, cacheable | `cic_expo_front()`, or 404 `cic_expo_none` |
  | `GET /expo/me` | signed in, `no-store` | `{ can: '' \| code, org: {id, name} \| null, reg: cic_expo_reg_front() \| null, tables_visible: bool }` |
  | `POST /expo/registration` | signed in | 201 with `reg` |
  | `PATCH /expo/registration` | signed in | 200 with `reg`. The registration is always the caller's organization's for the current Expo: no id in the path, so no one can address another organization's |
  | `POST /expo/registration/withdraw` | signed in | 200 with `reg` |
  | `POST /expo/registration/logo` | signed in | multipart `logo`, 200 `{ logo: url }` (Task 6) |

  When `/expo/me` returns `can === 'inactive'` and a registration exists, it returns `reg: null`. Every write route is rate-limited with `cic_rate_ok( 'expo_w_' . $uid, 30, HOUR_IN_SECONDS )`.

- [ ] **Step 1: Extend the e2e spec.** Cover:
  - an anonymous `GET /expo` lists packages with `left`, and no `reps` key anywhere in the JSON;
  - a student's `GET /expo/me` gives `can: 'not_partner'`;
  - employer3 sees employer2's registration;
  - after `cic_org_remove_member( employer3 )` (test route `expo-unlink`), employer3's `/expo/me` gives `can: 'inactive'` and `reg: null` (Review Focus 3);
  - employer2 cannot PATCH after staff decline (409).
- [ ] **Step 2: Run** them. Expected: FAIL.
- [ ] **Step 3: Implement the routes.** Permission callbacks check only `is_user_logged_in()`. All eligibility checks are in the Task 3 functions.
- [ ] **Step 4: Run** `npx playwright test --config tests/e2e/playwright.config.js 24-expo`. Expected: the storage and REST cases PASS.
- [ ] **Step 5: Commit** `feat(expo): Table Registration storage and REST`.

### Task 6: Logos and website on the Partner Organization

**Files:**
- Modify: `careers-industry-core/inc/expo/registrations.php`, `careers-industry-core/inc/expo/rest.php`

**Interfaces:**
- **Produces:**
  - `cic_expo_logo_store( int $org_id, array $file ): string|WP_Error`. It validates the size (≤ 2 MB), `wp_check_filetype_and_ext` with mimes limited to png, jpg/jpeg and webp, and `getimagesize()` success. It saves with `media_handle_sideload` (parent 0) and sets the organization's `_thumbnail_id`, after deleting the previous attachment if no other post uses it. It returns the URL at the `medium` size.
  - `cic_expo_org_logo( int $org_id ): string`.
  - The registration's website is also saved to org meta `cic_org_site`. A new registration prefills `website` and `logo` from the organization.

- [ ] **Step 1: Write the failing e2e test.** Uploading a real 10×10 PNG returns a URL that loads with status 200. Uploading `<svg xmlns="http://www.w3.org/2000/svg"/>` named `x.png` returns 400 with code `cic_expo_logo_type` (Review Focus 5). A 3 MB file returns 400 with code `cic_expo_logo_size`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement**, requiring `wp-admin/includes/{file,media,image}.php` inside the function.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Exhibitor logos kept on the Partner Organization`.

### Task 7: The Expo is no longer a calendar destination

**Files:**
- Modify: `careers-industry-core/inc/events.php:575-595, :611-624`
- Test: `dev/checks.php`

**Interfaces:**
- Produces: `cic_ev_pages()` without `expo`; `CIC_EV_MAP_DEFAULTS` without `Professional Development`. `cic_ev_page_for()` returns `'calendar'` when a stored override or map says `expo`.

- [ ] **Step 1: Write the failing check.** Lift `cic_ev_page_for`, `cic_ev_type`, `cic_ev_map`, `cic_ev_key` and the constant. Then:

```php
$GLOBALS['__opt']['cic_ev_map'] = [ 'Professional Development' => 'expo' ];
check( 'expo map ignored', cic_ev_page_for( [ 'title' => 'x', 'loc' => '', 'cats' => 'Professional Development' ] ) === 'calendar' );
$GLOBALS['__opt']['cic_ev_over'] = [ cic_ev_key( [ 'title' => 'y', 'loc' => '' ] ) => [ 'page' => 'expo' ] ];
check( 'expo override ignored', cic_ev_page_for( [ 'title' => 'y', 'loc' => '', 'cats' => '' ] ) === 'calendar' );
unset( $GLOBALS['__opt']['cic_ev_map'], $GLOBALS['__opt']['cic_ev_over'] );
```

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement.** In `cic_ev_page_for`, a result that isn't a key of `cic_ev_pages()` (or `calendar` or `hide`) becomes `'calendar'`. Remove the `expo` entries. Check the settings screen's page dropdown (`:1010`) no longer offers it. Check the e2e fake feed (`ci-e2e.php:27-76`) for a "Professional Development" event, and update any spec that expected it on the Expo page.
- [ ] **Step 4: Run** `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 05-events` (or whichever spec covers event pages). Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): the Expo page no longer takes calendar events`.

### Task 8: Staff screens

**Files:**
- Create: `careers-industry-core/inc/expo/admin.php`
- Modify: `careers-industry-core/inc/admin-menu.php:235-244` (add `'expo' => [ 'Illinois Design Expo', 'cic_expo_admin_page' ]` after `reviews`)

**Interfaces:**
- **Consumes:** Tasks 3, 4, 6.
- **Produces:**
  - `cic_expo_admin_page(): void`.
  - Actions handled on `admin_init` through `cic_expo_do` with nonce `cic_expo_<do>`, redirecting back with `cic_flash`:
    - `save_expo`;
    - `new_expo`, which offers "Copy Sponsorship Packages from <last Expo>", ticked by default;
    - `save_package`, `delete_package`;
    - `reg_act` (confirm, decline with note, approve_withdraw, refuse_withdraw, reopen);
    - `reg_pay`, `reg_table`;
    - `reg_link_logo`, which sets a public partner logo entry (`ci_employer` post) for the organization and adds "Illinois Design Expo" to its Ways engaged.
  - `cic_expo_csv( int $expo_id ): void`. Columns: Organization, Package, Price, Tables, Status, Payment, Table, Looking for, Disciplines, Website, Representatives (as "name <email>; …"), Registered by, Registered at. Every cell goes through `cic_csv_safe`.
  - **Screens:**
    - **The Expo list**, where the current one is first, with links to edit or open it.
    - **One Expo:**
      - its details and deadline (date fields shown in Chicago time);
      - the Sponsorship Packages table with inline edit, showing "Sold n of qty";
      - the Table Registrations table, filterable by status, with action buttons, payment and table inputs, and the Representatives;
      - "Download CSV".
    - **A dashboard count:** "Expo: n table registrations to confirm", added beside `cic_rev_dash`.

- [ ] **Step 1: Write the failing e2e test.** Signed in as admin:
  - create an Expo (fill the title, date, 10:00–16:00, venue; Save);
  - add a package;
  - confirm employer2's registration;
  - mark it invoiced, then paid, and set table "A4".

  Assert after each step:
  - the confirmed and paid emails arrived for both Acme members;
  - an anonymous `GET /expo` lists "Acme Labs" in `exhibitors` with no `tbl`;
  - the CSV row contains `Acme Labs` and `A4`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement**, following `inc/reviews/admin.php`: `cic_rev_form`-style form helper and admin markup classes.
- [ ] **Step 4: Run.** Expected: PASS. Then run `vendor/bin/phpcs careers-industry-core/inc/expo`. Expected: no errors.
- [ ] **Step 5: Commit** `feat(expo): staff screens for Expos, packages and Table Registrations`.

### Task 9: Front-end features

**Files:**
- Create: `careers-industry/assets/js/sections/expo-live.js`
- Modify:
  - `careers-industry/inc/sections.php:76-93`;
  - `careers-industry/inc/convert-features.php:148-179`;
  - `careers-industry/inc/setup.php` near :238, printing `$data['expo'] = function_exists( 'cic_expo_front' ) ? cic_expo_front() : null;` on every page, because the date feature may sit on any page;
  - the sections stylesheet.

**Interfaces:**
- **Consumes:** `CI.expo` (Task 3 `cic_expo_front`); REST from Task 5; `A.SECTION`, `A.T`, `A.esc`, `A.ME`, `A.CI` (as in `review-event.js:4-31`).
- **Produces:** four sections, registered with `SECTION(id, title, fn, { core: fn })` so each draws only its live part in feature mode. Each one is listed in `ci_feature_list()`:

  | Id | Name | What it shows |
  |---|---|---|
  | `expo.when` | Expo date and countdown | The next Expo's date, hours, venue and a countdown to it |
  | `expo.packages` | Sponsorship packages | The Expo's packages, with prices, benefits and what's left |
  | `expo.register` | Table registration | Partners register a table and see their registration |
  | `expo.exhibitors` | Exhibitors | The organizations with a confirmed table |

- **Behaviour:**
  - **`expo.when`:** when there is no Expo or it's past, shows "Date to be announced". Uses an ISO `datetime` in a `<time>` element. The countdown reuses site.js's fair countdown markup with the Expo's `start`.
  - **`expo.packages`:** cards in the "Tiers" pattern's style (`.tiers`), each with a "Sold out" chip when `left === 0`. The button says "Register" for partners and "Sign in to register" when signed out (to the sign-in URL with a return to this page). Students, faculty and alumni without employer status see no buttons.
  - **`expo.register`:** a state per `GET /expo/me`:

    | State | What it shows |
    |---|---|
    | `signin` | A sign-in button |
    | `not_partner` | Nothing (the feature hides; spec 51) |
    | `no_org` | "Ask us to link your organization", which opens the contact form with interest "Career fair" |
    | `inactive` | The account's status message |
    | `closed` | "Registration has closed", plus the contact link |
    | No registration | The form: package radio list (sold out disabled), looking for (counter /400), disciplines checkboxes, website, logo upload, Representatives list (add/remove, up to 6, prefilled with the signed-in person) |
    | Registration exists | A summary: status and payment chips, package and price, table label, the staff note if declined, Edit (the same form), and Withdraw (confirm dialog; the wording depends on whether it's confirmed) |

    The form shows field errors from `data.fields`.
  - **`expo.exhibitors`:** a logo grid using the `employers.partners` styling, with a filter by discipline. Each tile shows the logo (or initials), the name, a link to the website, "looking for", and the table label when `/expo/me` says `tables_visible`. When the list is empty, the feature returns `''`, so the section around it hides.
- **Wording:** every visible string goes through `T('Illinois Design Expo|…', '…')`, so it appears in the feature's Wording panel.

- [ ] **Step 1: Write the failing e2e test.** On a test page built from blocks containing the four features (created by test route `expo-page`):
  - **Signed out:** sees the date, the packages with "Sign in to register", and Acme Labs. It sees no `.expo-reg form`, and no table label.
  - **employer4:** registers through the form (choose "Table", type looking-for, submit) and sees "Pending".
  - **The student:** sees no registration panel and no Register buttons.
  - **No script errors** (`watchErrors`).
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement** `expo-live.js` and the styles. Use only tokens from `assets/css/tokens.css` (spec: the design system's colors, sizes and spacing only).
- [ ] **Step 4: Run** `node tools/site-text.js` (rebuilds `site-text.json`), `node --check careers-industry/assets/js/sections/expo-live.js`, `node tools/prune-sections.js --check`, then the e2e spec. Expected: all pass.
- [ ] **Step 5: Run** `npx playwright test --config tests/e2e/playwright.config.js 19-features 20-patterns`. Expected: PASS (the feature list and patterns unaffected).
- [ ] **Step 6: Commit** `feat(expo): date, packages, table registration and Exhibitor features`.

### Task 10: Personal data

**Files:**
- Modify: `careers-industry-core/inc/privacy.php` (`cic_priv_groups`), `tests/e2e/specs/16-privacy.spec.js`

**Interfaces:**
- **Produces:** group `cic-expo` ("Illinois Design Expo").
  - **Export:** lists each Representative row matching the email (Expo, organization, name, email) and each registration the user created (Expo, organization, package, status, registered at).
  - **Erase:** deletes Representative rows with that email and sets `created_by = 0` on registrations they created. If that leaves a registration with no Representatives, it calls `cic_expo_alert( 'expo_alert_no_reps', $reg )`. That is a new staff email, declared in Task 4's file: "<org> has no Representatives after a data erasure".

- [ ] **Step 1: Write the failing test.** In `16-privacy.spec.js`, export for `employer2@acme-e2e.example` contains "Illinois Design Expo" and "Acme Labs". After erase, `GET /expo/me` as employer3 shows a `reps` list without employer2.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 16-privacy`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Table Registrations in personal data export and erasure`.

### Task 11: Docs and release

**Files:**
- Modify: `docs/editing.md` (a new section "Illinois Design Expo" after "Jobs, events, advising…"), `docs/developing.md` (a section "Illinois Design Expo" after "Portfolio reviews"), `tests/e2e/README.md` (list spec 24), `VERSION` → `1.42.0`, the plugin header and `CIC_VERSION` if the README's release steps bump them.

- [ ] **Step 1: Update `docs/editing.md`.** Explain, as editing.md does elsewhere:
  - creating an Expo and copying packages;
  - packages and sold out;
  - confirming, payment and table labels;
  - the CSV;
  - the four features and where to place them;
  - that the Expo page no longer takes calendar events.
- [ ] **Step 2: Update `docs/developing.md`.** Cover:
  - the files under `inc/expo/`;
  - the rules being pure and checked in `dev/checks.php`;
  - the per-Expo lock;
  - `CI.expo` being public only;
  - the REST routes.
- [ ] **Step 3: Run** the full pre-PR set from developing.md:

```bash
php dev/checks.php
```

```bash
vendor/bin/phpcs
```

```bash
node tools/site-text.js --check
```

```bash
npx playwright test --config tests/e2e/playwright.config.js 24-expo 16-privacy 19-features 22-portfolio-reviews
```

  Expected: all pass.
- [ ] **Step 4: Commit** `docs(expo): editing and developing notes; 1.42.0`.

---

## Later phases (planned when phase 1 ships)

- **Phase 2:**
  - Expo Attendees, and attending students for Exhibitors;
  - the Expo's Review Event (ADR 0001 amendment);
  - Representatives' signed links;
  - the six pages and the landing page conversion;
  - "Show to";
  - photo styles and patterns;
  - the Expo sub-menu;
  - the Expo status feature.
- **Phase 3:**
  - the Program, Pitches and Panels;
  - Spaces, the Expo Schedule, Fixed Entries;
  - My Expo and its .ics;
  - the run of show.
- **Phase 4:**
  - check-in and reports;
  - the Expo Survey;
  - Return Invitations and the opt-out;
  - cancelling an Expo.
