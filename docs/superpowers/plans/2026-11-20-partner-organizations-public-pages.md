# Partner Organizations on the public pages — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** The Employers and Community pages and the "Students and alumni have joined" strip read from Partner Organizations, and the Alumni page from Public Alumni Profiles. The Employers, Community Partners and Alumni collections are moved over once and removed.

**Architecture:**
- **Data:** the public details live on the `ci_org` post as meta (below). The logo is the org's featured image (`_thumbnail_id`), which the Expo logo upload already writes. The website reuses `cic_org_site`, which Expo registration already writes.
- **Rules:** pure functions in a new `inc/accounts/org-public.php`, checked by `dev/checks.php`: cleaning details, the Ways engaged window, ordering, and matching old entries to organizations.
- **Ways engaged:** worked out from the Expo `regs`, the Portfolio review `reviewers` and `ci_job_sub` tables, plus two staff ticks. It is computed inside `cic_site_data()`, so it is cached with the site data (12 hours at most; ruling R6).
- **Members:** new REST routes under `ci/v1/me/org`, and a form on the account page's Organization tab.
- **Listing requests:** a new item type in the Review queue, with emails.
- **Moving over:** a one-time screen at Accounts › Organizations. It reads the old posts by post type (WP_Query works for unregistered types), then deletes them.
- **Front end:** the section files keep their sections. `site.js` reads the new `SITE.strip`, and employer cards gain Ways engaged tags.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, post meta, WP REST, vanilla JS sections, Playwright e2e.

**Spec:** `docs/superpowers/specs/2026-11-20-partner-organizations-public-pages-design.md` (points 1–21). ADR 0004. Vocabulary: `CONTEXT.md` › Partners and alumni.

## Global Constraints

**Terms.** Use the glossary's: Partner Organization, Member, Partnership level, Listed, In the Strip, Public Alumni Profile.
- Never "partner logo", "Employers entry" or "marquee" in new wording. Code identifiers that already exist (`marquee()`, `.marquee`) stay.
- `ci_employer`, `ci_community` and `ci_alumni` are also **user role** slugs. Only the post types go; every role use stays.

**Naming.**
- New functions are `cic_org_*`. The new file is `careers-industry-core/inc/accounts/org-public.php`, loaded right after `orgs.php`.
- Org meta keys:

  | Key | Holds |
  |---|---|
  | `cic_org_site` | website (existing) |
  | `_thumbnail_id` | logo (existing) |
  | `cic_org_loc` | location, ≤ 100 chars |
  | `cic_org_summary` | summary, ≤ 300 chars |
  | `cic_org_focus` | focus area, ≤ 80 chars (community) |
  | `cic_org_industries` | array of published `ci_industry` ids (employer) |
  | `cic_org_majors` | subset of `CIC_MAJORS` keys (employer) |
  | `cic_org_level` | `''`, `Supporter`, `Studio Partner` or `Program Partner` (staff) |
  | `cic_org_listed` | Unix time it was Listed; absent = not Listed (staff) |
  | `cic_org_strip` | `1` = In the Strip (staff) |
  | `cic_org_ticks` | subset of `[ 'studio', 'trip' ]` (staff) |
  | `cic_org_list_req` | `[ 'by' => uid, 'at' => time ]`, a waiting request to be listed |

- Ways engaged tags, in this order and with this wording: `Hiring`, `Illinois Design Expo`, `Portfolio reviews`, `Sponsored studio`, `Field trip`. The spec's "Career fair / Illinois Design Expo" is the single tag `Illinois Design Expo`, because the spring fair isn't run on the site.
- Section files stay at 17 (`dev/checks.php` counts them). No section JS file is added or removed.

**Rulings** (where the spec is silent; each one has its cost):
- **R1 Who is a Member for editing.** A user whose `cic_user_org()` is the organization and whose `cic_user_status()` is `approved`. That includes approved alum Employer Partners. Anyone else gets 403 `cic_org_forbidden`.
- **R2 What Members can't touch.** Partnership level, Listed, In the Strip, the two ticks, type and domains. The REST route ignores those keys rather than refusing the request.
- **R3 Asking to be listed.** Allowed only when the organization is not Listed and has no waiting request. A second ask gets 409.
  - Staff get the email `org_listing_request` (to `cic_notify_to('accounts')`).
  - On approval, `cic_org_listed` = now, the request is removed, and the requester gets `org_listing_approved`. On decline, the request is removed and the requester gets `org_listing_declined` (with the staff note).
- **R4 Asking to be removed.** Only when Listed. The org is unlisted at once, any waiting request is removed, and staff get the FYI `org_unlisted`. It is logged as `org_unlisted`.
- **R5 Academic year.** It starts on 1 August in `cic_ev_tz()`. The Ways engaged window runs from 1 August of the *previous* academic year's start until now. For example, on 2026-11-20 it starts 2025-08-01; on 2027-03-01 it also starts 2025-08-01; on 2027-08-01 it starts 2026-08-01.
- **R6 What counts, in the window:**
  - **Illinois Design Expo:** a `regs` row for the org with status `confirmed` or `withdraw_req`, for an Expo whose `start_ts` is in the window and whose status isn't `cancelled` or `draft`.
  - **Portfolio reviews:** a `reviewers` row with status `approved` and a `user_id` whose `cic_org` is the org, for a Review Event whose `start_ts` is in the window and whose status isn't `cancelled`. The free-text `org` column is ignored.
  - **Hiring:** a `ci_job_sub` with meta `cic_org` = the org and `cic_live_at` in the window (later closing still counts).
  - **Sponsored studio, Field trip:** the staff ticks, which have no date. Staff untick them when they're stale.
  - *Cost:* the tags can lag by up to 12 hours (the site-data cache), except that saving an organization busts it.
- **R7 Order.** Listed organizations are sorted by level rank (Program Partner 0, Studio Partner 1, Supporter 2, none 3), then by name, case-insensitively, with `strnatcasecmp`. The strip is sorted by name.
- **R8 Matching old entries (spec 19).** `cic_org_match()` proposes in this order:
  1. the organization whose `cic_org_employer` meta names this entry (the old Expo link);
  2. the organization whose domains contain the entry's website host, with `www.` stripped;
  3. the organization with the same name after lowercasing and removing everything but letters and digits.

  The type must agree (Employers entry → employer org, Community entry → community org). Otherwise there's no match ("Create new").
- **R9 What moving copies.** An entry fills each organization field that is *empty*; it never overwrites. Level, Listed (published entry → Listed at the move time) and In the Strip (`ci_marquee` = 1) are always set from the entry. `ci_engaged` "Sponsored studio" → the `studio` tick. The featured image becomes the org's `_thumbnail_id` unless it already has one.
  - Then: the old posts are force-deleted (the attachments are kept), `cic_org_employer` meta is deleted from every org, and the option `cic_orgs_moved` is set to the time.
  - *Cost:* a matched org's own website or location wins over the entry's.
- **R10 Alumni entries.** The move screen offers **Download the alumni list (CSV)** with the columns `Name, Program, Class year, Title, Company, Ways involved, Status` (published or draft). When any alumni entries exist, the Move button needs a ticked "I've downloaded the alumni list" box. Moving deletes them.
- **R11 Fresh installs.** `cic_seed_employers()` creates the five organizations with no Members: Listed, In the Strip, with their location and majors and no domains. `cic_seed_samples()` stops making the alumni and community drafts. Sites that are already seeded don't re-run (`cic_seeded`).
- **R12 The old post types stay in `CIC_WIPE_POST_TYPES`**, so uninstalling a site that never moved still removes them.
- **R13 Exhibitors and listing.** When staff confirm a Table Registration whose org isn't Listed, the success notice ends with " It isn't Listed on the Employers page yet: [List it](org edit link)." Nothing else changes.
- **R14 The alum's company (spec 16).** When `cic_user_org()` is set, `cic_alumni_public()` uses the org's name for `company`. `POST ci/v1/me/profile` ignores `company`. `/me` returns `user.companyLocked: true`, and account.js draws the field read-only with "Set by your organization, {name}."

**Personal data.** Org meta isn't personal. `cic_org_list_req.by` is the only user reference: on erasure and account deletion, a request by that user is removed.

**Upkeep.**
- Styles use tokens only, in both light and dark mode.
- Run `node tools/site-text.js` after any wording change.
- PHPCS prints nothing.
- The new spec `32-partner-orgs.spec.js` runs serially and goes in shard 3 (the default).

**Version:** `1.47.0`.

## Review Focus

1. **A Member of one organization posts to another's id, or a removed or pending Member keeps a tab open.** Every `/me/org*` route acts on `cic_user_org()` of the caller only (no org id parameter) and checks the status of R1.
   - *Test:* Task 3 (a `removed` Member gets 403; the routes take no id).
2. **A logo upload that isn't an image, is too big, or replaces a logo still used elsewhere.** The existing logo-store rules apply (≤ 2 MB, png/jpg/webp, real image). The old logo is kept if anything else uses it.
   - *Test:* Task 3 (a .txt upload gets 400 and the logo is unchanged).
3. **Moving twice, or two staff in two tabs.** Only the first run moves. The second sees `cic_orgs_moved` and does nothing, and no org gets duplicated details.
   - *Test:* Task 5 (two POSTs in parallel; one org per entry, one success notice).
4. **An old entry matched to the wrong org by name** (e.g. "Acme" vs "ACME Labs"). Names only match exactly after normalizing, and staff can change any proposal to another org or "Create new" before running.
   - *Test:* Task 1 checks; Task 5 e2e (a corrected match lands on the chosen org).
5. **Unsafe values from Members:** a `javascript:` website, HTML in the summary, or an industry id that's a draft or another post type. They are stripped or dropped and never drawn.
   - *Test:* Task 1 checks; Task 3 e2e (the Employers page HTML contains no `javascript:`).

---

## File Structure

| File | Responsibility |
|---|---|
| `careers-industry-core/inc/accounts/org-public.php` (create) | Pure rules; details read and write; Ways engaged; public lists for site data; listing requests; member REST routes; the move screen |
| `careers-industry-core/inc/accounts/orgs.php` (modify) | `ci_org` supports `thumbnail`; the meta box gets the public details and staff switches; the save handler |
| `careers-industry-core/inc/accounts/admin.php`, `dashboard.php` (modify) | Organizations list columns and the move link; the Review queue item type and its actions; the front-end "To review" list |
| `careers-industry-core/inc/expo/registrations.php`, `expo/admin.php`, `expo/rest.php` (modify) | the logo functions move to `org-public.php` (Task 1); remove the partner-logo link; the R13 notice |
| `careers-industry-core/inc/site-data.php` (modify) | `employers`, `community` and `strip` from orgs; `alumni` from public profiles only |
| `careers-industry-core/inc/accounts/alumni.php`, `accounts/rest.php` (modify) | Member company (R14) |
| `careers-industry-core/inc/collections.php`, `admin-menu.php`, `seed.php` (modify) | Remove the three post types and their admin UI; seed organizations |
| `careers-industry-core/careers-industry-core.php`, `inc/privacy.php` | Load the file; erase listing requests |
| `careers-industry/assets/js/site.js`, `account.js` (modify) | `PARTNERS` from `SITE.strip`; Ways tags on employer cards; the Organization tab form |
| `careers-industry/inc/site-text.json` | Regenerated |
| `tests/e2e/specs/32-partner-orgs.spec.js` (create), `05-permissions`, `06-admin`, `24-expo-registrations`; `tests/e2e/mu-plugins/ci-e2e.php`; `dev/checks.php` | Tests |
| `careers-industry-core/README.md`, `careers-industry/README.md`, `README.md`, `docs/editing.md`, `docs/developing.md`, `tests/e2e/README.md`, `VERSION` | Docs and release |

---

### Task 1: Pure rules and org details

**Files:**
- Create: `careers-industry-core/inc/accounts/org-public.php`
- Modify: `careers-industry-core/careers-industry-core.php` (require it after `accounts/orgs.php`); `inc/expo/registrations.php`, `expo/rest.php` and every other caller (move and rename the logo functions)
- Test: `dev/checks.php` (new section `/* Partner Organizations: public details */`)

**Interfaces — produces these pure rules:**
- `CIC_ORG_LEVELS = [ 'Program Partner', 'Studio Partner', 'Supporter' ]` (rank order) and `CIC_ORG_TICKS = [ 'studio' => 'Sponsored studio', 'trip' => 'Field trip' ]`.
- `cic_org_clean_details( array $in, string $type, array $industry_ids, array $major_keys ): array`. Returns `[ $clean, $errors ]`.
  - It takes only `site`, `loc`, `summary`, `focus`, `industries` and `majors`; any other key is ignored (R2).
  - `site` must be http(s) after `esc_url_raw`, ≤ 200 characters, else the error `site` "Enter a web address starting with https://". Empty is allowed.
  - Text values are put through `sanitize_text_field` (the summary through `sanitize_textarea_field`), then trimmed to the length limits.
  - `focus` is only kept for community; `industries` and `majors` only for employer. Ids not in `$industry_ids` and keys not in `$major_keys` are dropped.
- `cic_org_ways_since( int $now, DateTimeZone $tz ): int`. Implements R5.
- `cic_org_ways_labels( array $hits, array $ticks ): array`. `$hits` holds the bools `hiring`, `expo` and `reviews`. Returns the tag wording, in the Global Constraints order.
- `cic_org_compare( array $a, array $b ): int`. `$a` and `$b` each have `name` and `level`. Implements R7.
- `cic_org_match( array $entry, array $orgs ): int`.
  - `$entry` has `id`, `kind` (`employer`|`community`), `name` and `url`.
  - Each org has `id`, `type`, `name`, `domains` and `linked` (its `cic_org_employer`, or 0).
  - Implements R8 and returns the org id, or 0.

**Interfaces — produces the logo functions**, moved from `expo/registrations.php` to `org-public.php` and renamed, with the same rules and returns:
- `cic_org_logo_store( int $org_id, array $file )` (was `cic_expo_logo_store`) and `cic_org_logo( int $org_id ): string` (was `cic_expo_org_logo`). Update every caller in `inc/expo/` and the comment at `registrations.php:69`. The attachment marker meta key `cic_expo_logo` stays (existing data).

**Interfaces — produces these readers and writers** (not pure; used by Tasks 2–5):
- `cic_org_details( int $oid ): array`. Returns `site`, `loc`, `summary`, `focus`, `industries`, `majors`, `logo` (`cic_org_logo()`), `level`, `listed` (bool), `strip` (bool), `ticks`, and `request` (array|null).
- `cic_org_save_details( int $oid, array $clean ): void`. Writes the six member fields, then calls `cic_bust_site_data()`.

- [ ] **Step 1: Write the failing checks**, lifting each function from `"$core/accounts/org-public.php"`:

```php
[ $c, $e ] = cic_org_clean_details( [ 'site' => 'javascript:alert(1)', 'summary' => '<b>Hi</b>', 'level' => 'Program Partner', 'focus' => 'Food' ], 'employer', [ 7 ], [ 'gd', 'id' ] );
check( 'org details: javascript site refused', isset( $e['site'] ) && empty( $c['site'] ) );
check( 'org details: html stripped', $c['summary'] === 'Hi' );
check( 'org details: level ignored', ! isset( $c['level'] ) );
check( 'org details: focus only for community', ! isset( $c['focus'] ) );
[ $c ] = cic_org_clean_details( [ 'industries' => [ 7, 9, 'x' ], 'majors' => [ 'gd', 'zz' ] ], 'employer', [ 7 ], [ 'gd', 'id' ] );
check( 'org details: unknown industries and majors dropped', $c['industries'] === [ 7 ] && $c['majors'] === [ 'gd' ] );
$tz = new DateTimeZone( 'America/Chicago' ); $at = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp();
check( 'ways window: November', cic_org_ways_since( $at( '2026-11-20 12:00' ), $tz ) === $at( '2025-08-01 00:00' ) );
check( 'ways window: March', cic_org_ways_since( $at( '2027-03-01 12:00' ), $tz ) === $at( '2025-08-01 00:00' ) );
check( 'ways window: 1 August', cic_org_ways_since( $at( '2027-08-01 00:00' ), $tz ) === $at( '2026-08-01 00:00' ) );
check( 'ways labels: order', cic_org_ways_labels( [ 'hiring' => true, 'expo' => true, 'reviews' => false ], [ 'trip', 'studio' ] ) === [ 'Hiring', 'Illinois Design Expo', 'Sponsored studio', 'Field trip' ] );
$l = [ [ 'name' => 'beta', 'level' => '' ], [ 'name' => 'Zed', 'level' => 'Program Partner' ], [ 'name' => 'Alpha', 'level' => '' ], [ 'name' => 'Mid', 'level' => 'Supporter' ] ];
usort( $l, 'cic_org_compare' );
check( 'org order: level then name', array_column( $l, 'name' ) === [ 'Zed', 'Mid', 'Alpha', 'beta' ] );
$orgs = [ [ 'id' => 1, 'type' => 'employer', 'name' => 'ACME Labs', 'domains' => [ 'acme.com' ], 'linked' => 0 ], [ 'id' => 2, 'type' => 'employer', 'name' => 'Wilson', 'domains' => [], 'linked' => 55 ], [ 'id' => 3, 'type' => 'community', 'name' => 'Food Bank', 'domains' => [], 'linked' => 0 ] ];
check( 'match: old Expo link first', cic_org_match( [ 'id' => 55, 'kind' => 'employer', 'name' => 'Other', 'url' => '' ], $orgs ) === 2 );
check( 'match: website host', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'X', 'url' => 'https://www.acme.com/about' ], $orgs ) === 1 );
check( 'match: normalized name', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'acme labs!', 'url' => '' ], $orgs ) === 1 );
check( 'match: not a prefix', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'Acme', 'url' => '' ], $orgs ) === 0 );
check( 'match: type must agree', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'Food Bank', 'url' => '' ], $orgs ) === 0 );
```

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL, "cic_org_clean_details not found".
- [ ] **Step 3: Implement** the constants and the five pure functions, the logo move and rename, plus `cic_org_details()` and `cic_org_save_details()`, in `org-public.php`, with the `ABSPATH` guard. Require the file in `careers-industry-core.php`.
- [ ] **Step 4: Run** `php dev/checks.php`, `composer lint` and `npx playwright test specs/24-expo-registrations.spec.js` (the logo upload after the rename). Expected: all pass, and PHPCS prints nothing.
- [ ] **Step 5: Commit** `feat(orgs): public details and their rules`.

---

### Task 2: Staff edit screen, Organizations list and Ways engaged

**Files:**
- Modify: `careers-industry-core/inc/accounts/orgs.php` (supports, meta box, save), `org-public.php`, `accounts/admin.php` (`cic_accounts_orgs()`)
- Test: `tests/e2e/specs/32-partner-orgs.spec.js` (create; `test.describe.configure({ mode: 'serial' })`), `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: Task 1's readers, rules and constants.
- Produces:
  - `cic_org_ways( int $oid, int $now = 0 ): array`. Tag wording (R6), using `cic_org_ways_since()` and `cic_org_ways_labels()`. `$now` 0 = `time()`.
  - `cic_org_ways_all( int $now = 0 ): array`. `[ oid => tags ]` for every org, in three grouped queries (one per source), not one per org.
  - The e2e route `POST ci-e2e/v1/org-reset` (`name=`). It clears every `cic_org_*` meta and `_thumbnail_id` from that org.
  - The e2e route `POST ci-e2e/v1/org-activity` (`name=`, `what=job|expo|reviewer`, `days_ago=`). It creates the matching dated row for that org. For `reviewer` it uses an approved Member's `user_id`.

**What staff see.**
- `ci_org` `supports` becomes `[ 'title', 'thumbnail' ]`, labelled "Logo" with `featured_image` / `set_featured_image` labels.
- The `cic-org` meta box gains, below Type and Email domains:
  - the Member fields of Task 1 (industries as checkboxes of published Industries; majors as checkboxes);
  - **Partnership level** (a select; employer only);
  - **Listed** ("Show on the Employers page" or "…Community page", by type);
  - **In the Strip**;
  - the ticks **Sponsored studio** and **Field trip**;
  - a read-only line, "Ways engaged (last two academic years): …", or "None yet";
  - a waiting request, if any ("{name} asked to be listed on {date}"), with Approve and Decline buttons that post to the Task 3 actions.
- The save handler (same nonce and capability) cleans through `cic_org_clean_details()`, then sets level (only a `CIC_ORG_LEVELS` value or `''`), listed (keeping the original time if it was already Listed), strip and ticks. It logs `org_public_saved` and busts site data.
- `cic_accounts_orgs()` gains the columns **Listed** ("Listed", "Asked", or "—") and **In the Strip** ("✓" or "—").

- [ ] **Step 1: Write the failing e2e tests** in `32-partner-orgs.spec.js`:
  - `staff set Beta Co's details, level, Listed and In the Strip, and they stay after saving`. It fills the edit screen's fields, saves, reloads, and expects each value back. Then `/wp-admin/admin.php?page=cic-accounts&tab=orgs` shows "Listed" and "✓" on Beta Co's row.
  - `a javascript: website from staff is not saved`. It expects the website field to be empty after saving.
  - `Ways engaged counts the last two academic years`. Using `org-activity`, Beta Co gets a job 30 days ago, a confirmed Expo registration 30 days ago and an approved Reviewer 900 days ago, and the Sponsored studio tick. The edit screen reads "Hiring, Illinois Design Expo, Sponsored studio" and not "Portfolio reviews".
- [ ] **Step 2: Run** `npx playwright test specs/32-partner-orgs.spec.js` (from `tests/e2e`). Expected: FAIL (no Partnership level field).
- [ ] **Step 3: Implement** the e2e routes, `cic_org_ways()` and `cic_org_ways_all()`, the meta box, the save handler and the list columns. `afterAll` calls `org-reset` for every org it touched.
- [ ] **Step 4: Run** the spec and `php dev/checks.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(orgs): staff edit public details, Listed, In the Strip; Ways engaged`.

---

### Task 3: Members edit, the logo, and asking to be listed or removed

**Files:**
- Modify: `org-public.php` (REST routes, requests, emails), `accounts/admin.php` (queue type and actions), `accounts/dashboard.php` (`cic_dash_queue()`), `accounts/rest.php` (`cic_me_data` org block), `inc/privacy.php`, `accounts/core.php` (account deletion), `careers-industry/assets/js/account.js` (`orgTab()`)
- Test: `32-partner-orgs.spec.js`, `16-privacy.spec.js`

**Interfaces:**
- Consumes: Task 1 (`cic_org_clean_details`, `cic_org_save_details`, `cic_org_details`, `cic_org_logo_store`); Task 2 (the meta box buttons post `cic_acct_do=list_approve|list_decline` with `org=`).
- Produces:
  - `cic_org_can_edit( int $uid ): int`. The caller's org id when R1 holds, else 0.
  - REST (namespace `ci/v1`, permission `is_user_logged_in`, then `cic_org_can_edit` → 403 `cic_org_forbidden`):
    - `POST me/org`: the Task 1 fields. Returns `{ org: cic_org_front(...) }`, or 400 with `errors`.
    - `POST me/org/logo`: multipart `logo`, or `remove=1`.
    - `POST me/org/listing`: `ask=list|remove` (R3, R4).
  - `cic_org_list_requests(): array`, `[ oid => [ 'by', 'at' ] ]` of waiting requests. It is counted in `cic_pending_count()`.
  - `cic_org_list_decide( int $oid, bool $approve, string $note = '' ): true|WP_Error`.
  - The emails `org_listing_request`, `org_listing_approved`, `org_listing_declined` and `org_unlisted`, each through `cic_email_def` in the group "Partners", with the vars `{org}`, `{first}`, `{note}`, `{review_url}` and `{org_url}` as each needs.
  - `cic_org_front()` gains `details` (= `cic_org_details()` without level, strip and ticks), `canEdit` (bool), `industryChoices` (`[ [ id, name ] ]`) and `majorChoices`.

**Queue.**
- `cic_accounts_queue()` gets a section, "Asking to be listed": organization, requester, date, a note field, and Approve or Decline (`cic_acct_do=list_approve|list_decline`, `org=`).
- `cic_dash_queue()` adds `{ type: 'Listing', name: org, detail: requester, since: at, url: org edit link }`.

**Account page.** The Organization tab shows, when `canEdit`:
- a details form (`ax-org`) with the fields of the org's type and the logo (preview, upload, remove);
- a status line: "Listed on the Employers page", "Waiting for Industry Relations", or "Not listed";
- **Ask to be listed** or **Remove us from the page** (with a `confirm()`).

Members who can't edit see the current view, unchanged.

- [ ] **Step 1: Write the failing e2e tests:**
  - `a Member edits their organization's details and logo, and they show at once`. employer4 (Beta Co) saves a location and uploads `fixtures/logo.png` (add a 64×64 PNG). Reloading the account shows them, and staff's edit screen shows the same values.
  - `level, Listed and In the Strip sent by a Member are ignored`. A POST to `me/org` with `level` and `listed` returns 200 and changes neither.
  - `a removed Member gets 403`. After `expo-unlink` of employer5, `me/org` returns 403 `cic_org_forbidden` (relink in `finally`).
  - `a .txt logo is refused and the old logo stays`.
  - `asking to be listed waits in the Review queue; approving lists it and emails the Member`. employer4 asks; a second ask gets 409; staff's Review queue shows "Beta Co"; after Approve, Beta Co's edit screen shows Listed, and the mail to employer4 matches /listed/i.
  - `asking to be removed unlists at once and tells staff`. The account shows "Not listed", and the mail to the accounts address matches /Beta Co/.
  - In `16-privacy.spec.js`: erasing a requester's data removes their waiting request.
- [ ] **Step 2: Run** the specs. Expected: FAIL (404 on `me/org`).
- [ ] **Step 3: Implement** the routes, the requests and emails, the queue section and actions, the dashboard item, the `/me` additions, the eraser and account-deletion cleanup, and `orgTab()`. Run `node tools/site-text.js` if any wording is in `site-text.json`.
- [ ] **Step 4: Run** `32`, `16`, `24-expo-registrations.spec.js` (logo upload still works) and `10-emails.spec.js`, plus `php dev/checks.php` and `composer lint`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(orgs): Members edit details and logo, ask to be listed or removed`.

---

### Task 4: The public pages read organizations and public profiles

**Files:**
- Modify: `careers-industry-core/inc/site-data.php`, `org-public.php` (`cic_org_public_lists()`), `accounts/alumni.php` (`cic_alumni_public()`, bust on `cic_org` change), `accounts/rest.php` (R14), `careers-industry/assets/js/site.js`, `account.js` (company field), `expo/admin.php` (R13 notice)
- Test: `32-partner-orgs.spec.js`, `dev/checks.php`

**Interfaces:**
- Consumes: `cic_org_details()`, `cic_org_compare()`, `cic_org_ways_all()`, `cic_org_logo()`.
- Produces:
  - `cic_org_public_lists(): array` = `[ 'employers' => [...], 'community' => [...], 'strip' => [ names ] ]`.
    - Employer items: `name`, `url`, `logo`, `level`, `loc`, `majors`, `engaged` (the tags).
    - Community items: `name`, `url`, `logo`, `focus`, `loc`, `summary`.
    - Only Listed orgs are included, sorted with `cic_org_compare()`. The strip is In the Strip orgs of either type, by name.
  - `cic_site_data()`:
    - `employers`, `community` and the new `strip` come from `cic_org_public_lists()`;
    - `alumni` = `cic_alumni_public()` only;
    - the three `cic_q()` calls for the old types go.
  - In `site.js`:
    - `PARTNERS = SITE ? SITE.strip : [the five hard-coded names]`;
    - `partnerCards()` adds `<span class="pt-ways">…</span>` from `p.engaged` for `kind === 'employer'`, the same markup `alumniCards` uses.

**Busting.** `cic_bust_site_data()` also runs on:
- the org save (Task 2);
- `me/org*` writes (Task 3);
- list decisions;
- `updated_user_meta` / `deleted_user_meta` of `cic_org` for alumni (company);
- deleting or trashing a `ci_org`.

- [ ] **Step 1: Write the failing tests:**
  - **e2e** `only Listed organizations show, strongest level first`. Using `org-reset` plus direct staff saves: Gamma Studio is Program Partner and Listed, Beta Co is Listed with no level, and Acme Labs is not Listed. `/employers/` card names are `Gamma Studio, Beta Co` in that order, Acme Labs is absent, and Gamma's card shows "Program Partner" and its tags.
  - **e2e** `the strip lists In the Strip organizations, Listed or not`. Acme Labs is In the Strip but not Listed, so `/` (home) contains "Acme Labs" in `.marquee`.
  - **e2e** `the Employers page never draws a javascript: link`. The page HTML doesn't contain `javascript:`.
  - **e2e** `an alum who is a Member shows the organization's name, and can't change it`. Using `expo-alum-employer` (approved, Acme Labs), with alum2's profile public: `/alumni/` shows "Acme Labs" on alum2's card. On the account page the company field is read-only and shows "Set by your organization". A POST of `company=Other` leaves the card unchanged.
  - **e2e** `confirming a registration for an org that isn't Listed suggests listing it`. The notice contains "isn't Listed".
  - **checks:** `site.js` source contains `SITE.strip` and no longer contains `filter(function (p) { return p.marquee; })`.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement** the changes above.
- [ ] **Step 4: Run** `32`, `19-features`, `02-snapshots`, `15-convert`, `17-scripts`, the parity spec, `php dev/checks.php` and `composer lint`. Expected: PASS. 19's "no community partners" still holds, because nothing is seeded as a Listed community org.
- [ ] **Step 5: Commit** `feat(site): Employers, Community and the strip from Partner Organizations; Alumni from public profiles`.

---

### Task 5: Moving over, then removing the three collections

**Files:**
- Modify: `org-public.php` (the move screen and its handler), `accounts/admin.php` (link from the Organizations tab), `inc/collections.php`, `inc/admin-menu.php`, `inc/accounts/dashboard.php:286`, `inc/seed.php`, `inc/expo/admin.php` (remove `cic_expo_employer_entries`, `cic_expo_do_link_logo`, the `reg_link_logo` case and the "Partner logo" column)
- Test: `32-partner-orgs.spec.js`, `05-permissions.spec.js`, `06-admin.spec.js`, `24-expo-registrations.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`, `dev/checks.php`

**Interfaces:**
- Consumes: `cic_org_match()`, `cic_org_save_details()`, `cic_org_create()`, `cic_orgs_all()`.
- Produces:
  - The screen `admin.php?page=cic-accounts&tab=orgs&move=1` (`manage_options`).
    - The Organizations tab shows a notice linking to it while `cic_orgs_moved` is unset and any `ci_employer`, `ci_community` or `ci_alumni` posts exist.
    - It lists each Employers and Community entry (name, published or draft, website), with a `<select name="to[entry id]">` of "Create new" plus every org of the matching type, preselected with `cic_org_match()`.
    - It lists the alumni count with the CSV link and the R10 checkbox.
    - It has a **Move** button.
  - The POST handler `cic_acct_do=orgs_move` (nonce `cic_acct_do`). It claims the option `cic_orgs_moved` with `add_option` (which fails if it already exists, so a second run stops there), then applies R9 and R10, logs `orgs_moved`, and redirects with "Moved N organizations; removed M alumni entries."
  - The CSV handler `?cic_orgs_alumni_csv=1` (nonce, `manage_options`).
  - The e2e route `POST ci-e2e/v1/legacy-seed`. It inserts raw posts with `wp_insert_post` (post types needn't be registered):
    - an Employers entry "acme labs" (website `https://www.acme.test`, level Studio Partner, marquee 1, published);
    - an Employers entry "Wilson Sporting Goods" (published);
    - a Community entry "Food Bank" (draft);
    - two Alumni entries.

    It also adds `acme.test` to Acme Labs' domains and deletes `cic_orgs_moved`.

**Removing.**
- `cic_fields()`, `$types`, the `ci_major` object types, the list-column loop and the Site Content submenu, `parent_file` list and Collections table lose `ci_employer`, `ci_community` and `ci_alumni`.
- The Site Content Overview gets one row: "Partner organizations · Logos and details are managed in Organizations" → `admin.php?page=cic-accounts&tab=orgs`.
- `admin-menu.php:350` and `dashboard.php:286` wording drops "partner logos, alumni cards".
- The `ci_industry` help note (`collections.php:173`) becomes "Majors: the Major box on the right."
- `CIC_WIPE_POST_TYPES` keeps them (R12).

**Seeding** (R11): `cic_seed_employers()` creates the five organizations through `cic_org_create( $name, 'employer' )`, then sets `cic_org_loc`, `cic_org_majors`, `cic_org_listed` and `cic_org_strip`. `cic_seed_samples()` drops the alumni and community drafts.

- [ ] **Step 1: Write the failing tests:**
  - **e2e** `the move proposes matches, staff correct one, and every entry lands once`:
    1. `legacy-seed`, then open the move screen.
    2. "acme labs" is preselected to Acme Labs.
    3. Change "Wilson Sporting Goods" to Beta Co.
    4. Tick the alumni box and Move.
    5. Acme Labs is Studio Partner, Listed and In the Strip, and its website is unchanged if it already had one.
    6. Beta Co is Listed.
    7. A new community org "Food Bank" exists and isn't Listed.
    8. `latest/ci_alumni` returns none.
  - **e2e** `moving twice does nothing the second time`. Two parallel POSTs of the same form leave exactly one "Food Bank" org.
  - **e2e** `the Move button needs the alumni box when alumni entries exist`.
  - **e2e** `the alumni CSV has its header and both entries`.
  - **e2e** `Site Content no longer lists Employers, Community Partners or Alumni`.
  - In `05-permissions.spec.js`, the `javascript:` test posts to `/wp-json/wp/v2/ci_portfolio` with `meta.ci_url` and checks `[name="cic[url]"]`.
  - In `06-admin.spec.js`, swap `edit.php?post_type=ci_employer` for `admin.php?page=cic-accounts&tab=orgs&move=1`.
  - In `24-expo-registrations.spec.js`, replace the "link Acme Labs to its partner logo" test with `a confirmed Exhibitor's logo shows on the Expo page without any linking step`. The registrations table has no "Partner logo" select.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement** the screen, the handlers, the e2e route, the removals and the seed changes. `afterAll` deletes the orgs the move created.
- [ ] **Step 4: Run** `32`, `05`, `06`, `24`, `16-privacy` (the wipe list still names the old types), `19-features`, `php dev/checks.php` (the wipe subset check and the 17-file count) and `composer lint`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(orgs): move partner entries to organizations once; remove the Employers, Community Partners and Alumni collections`.

---

### Task 6: Docs and release

**Files:** `careers-industry-core/README.md` (lines 13, 17, 92–109, 171, and "Emails": the count 76 → 80), `careers-industry/README.md` (7, 13, 44), `README.md` (8), `docs/editing.md` (38, 44, 126, 152: the Expo partner-logo step goes; add "Partner organizations on the site": Listed, In the Strip, Ways engaged, Members' requests, the one-time move), `docs/developing.md` (38, 68), `tests/e2e/README.md` (add `32-partner-orgs`), `VERSION`.

- [ ] **Step 1:** Update the docs to the new model, using the glossary's terms only.
- [ ] **Step 2:** Set `VERSION` to `1.47.0`.
- [ ] **Step 3: Run** `php dev/checks.php`, `composer lint`, and the full e2e suite (`npm run e2e -- --trace off` in `tests/e2e`). Expected: all pass.
- [ ] **Step 4: Commit** `docs: Partner Organizations on the public pages; 1.47.0`.
