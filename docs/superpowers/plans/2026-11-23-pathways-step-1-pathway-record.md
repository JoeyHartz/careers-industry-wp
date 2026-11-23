# Pathways step 1: the Pathway record. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn the area label typed on each Role Title into a Pathway record that Role Titles pick from a list, with the Pathways page showing exactly what it shows today.

**Architecture:** A Pathway is a new private post type, `ci_pathway`, beside `ci_role` and `ci_industry`, using the same Details-box schema (`cic_fields()`) and the `ci_major` taxonomy. A Role Title stores one Pathway ID per major in place of the two label fields. The logic that can be wrong (label matching, ordering, grouping for the page) is four pure functions in a new `inc/pathways.php`, tested in `dev/checks.php`; the WordPress wiring (conversion on upgrade, seeding, the edit screens, the delete guard) is tested end to end.

**Tech Stack:** PHP (WordPress plugin `careers-industry-core`), `dev/checks.php` (pass/fail checks without WordPress), Playwright in Docker (`tests/e2e`).

**Spec:** [`docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md`](../specs/2026-11-23-pathways-career-interests-design.md), points 1 to 9. Terms: [`CONTEXT.md`](../../../CONTEXT.md), Pathways.

## Global Constraints

- **No visible change.** `cic_site_data()['pathways']` keeps its shape: per major, `[ name, degree, summary, [ [ pathwayName, [ roleTitles ] ], … ], [ industryTitles ], slug ]`. No theme file changes in this step.
- **Names fixed by this plan:** post type `ci_pathway`; Role Title meta `ci_pathway_id` and `ci_pathway_gd` (an integer Pathway post ID, `0` for none). Here `id` and `gd` are the major keys of `CIC_MAJORS`, as in the old `ci_area_id`; `ci_pathway_id` is the Pathway **for Industrial Design**, not "the Pathway's ID".
- **Options:** `cic_pathways_v` (`'1'` once converted), `cic_pathways_similar` (pairs of similar names awaiting a staff look). Both match the uninstall pattern `cic\_%` already.
- **Screen wording** uses the glossary: "Pathway", "Role Title", "Industry". Never "area".
- A Pathway belongs to Graphic Design, Industrial Design or both through the `ci_major` taxonomy, as an Industry does.
- Labels that differ only in capitals or spacing are the same Pathway.
- Run before every commit: `php dev/checks.php` (must end with its summary line and exit 0) and `vendor/bin/phpcs` on changed PHP files.
- Do not change `VERSION`; releasing is the owner's step.
- Commit messages follow the repository's style (`feat(pathways): …`, `test(e2e): …`, `docs: …`).

## Review Focus

1. **A label used under both majors in a different position in each** (e.g. first under GD, sixth under ID). Each major's list must keep today's order where both can be kept; where they cannot, Industrial Design's order wins (it is first in `CIC_MAJORS`). Test in Task 1.
2. **Two requests arriving at once after the update.** The conversion must not create each Pathway twice. Test in Task 3 (run twice, same result) and the lock in Task 3 step 3.
3. **A Role Title in the trash or in draft that still has a label.** It must be converted too, so restoring or publishing it later does not bring back a Role Title with no Pathway. Test in Task 3.
4. **A Pathway whose major is unticked, or that is set to draft, while Role Titles point at it.** The page must leave those Role Titles out for that major without an error, and the Role Title's own Major must follow. Test in Task 2 (grouping) and Task 4.
5. **A Role Title saved through the REST API with a Pathway ID that is not a Pathway, or is a Pathway of the other major.** It must be stored as `0`. Test in Task 4.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/pathways.php` | Create | The four pure functions, the conversion, the similar-names notice, the delete guard. |
| `careers-industry-core/careers-industry-core.php` | Modify | `require_once` the new file after `inc/collections.php`. |
| `careers-industry-core/inc/collections.php` | Modify | Register `ci_pathway`; the `pick` field type; Role Title fields; Major sync; list columns. |
| `careers-industry-core/inc/site-data.php` | Modify | Build the Pathways groups from records. |
| `careers-industry-core/inc/seed.php` | Modify | A new site is seeded with Pathways. |
| `careers-industry-core/inc/admin-menu.php` | Modify | Pathways in the Site Content menu, table and search. |
| `careers-industry-core/inc/uninstall-wipe.php` | Modify | `ci_pathway` in `CIC_WIPE_POST_TYPES`. |
| `dev/checks.php` | Modify | Checks for the pure functions. |
| `tests/e2e/mu-plugins/ci-e2e.php` | Modify | Three test-only routes. |
| `tests/e2e/specs/37-pathways.spec.js` | Create | End-to-end tests. |
| `careers-industry-core/README.md`, `docs/developing.md`, `docs/editing.md` | Modify | Collections table, developer note, editor note. |

---

### Task 1: Label matching, the conversion plan and similar names (pure)

**Files:**
- Create: `careers-industry-core/inc/pathways.php`
- Modify: `careers-industry-core/careers-industry-core.php` (add `require_once CIC_DIR . 'inc/pathways.php';` after the `inc/collections.php` line)
- Test: `dev/checks.php` (append a section headed `/* Pathways: the Pathway record (step 1) */` before the summary)

**Interfaces:**
- Produces:
  - `cic_pathway_key( string $label ): string`. Trimmed, runs of whitespace collapsed to one space, lowercased with `mb_strtolower`. `''` for an empty label.
  - `cic_pathway_plan( array $roles, array $majors ): array`
    - `$roles`: list of `[ 'id' => int, 'areas' => [ majorKey => label ] ]`, already in Pathways-page order (order, then title).
    - `$majors`: major keys in `CIC_MAJORS` order.
    - Returns `[ 'pathways' => [ [ 'key' => string, 'name' => string, 'majors' => string[], 'order' => int ], … ], 'roles' => [ roleId => [ majorKey => key ] ] ]`. `pathways` is sorted by `order`, which runs 0, 1, 2…; `name` is the first spelling met; `majors` is in `$majors` order.
  - `cic_pathway_similar( array $names ): array`. List of `[ nameA, nameB ]` pairs whose keys differ and whose `similar_text` percentage on the keys is 85 or more.

- [ ] **Step 1: Write the failing checks**

```php
/* Pathways: the Pathway record (step 1) */
foreach ( [ 'cic_pathway_key', 'cic_pathway_plan', 'cic_pathway_similar' ] as $fn ) lift( "$core/pathways.php", $fn );
check( 'pathway key: capitals and spacing do not matter', 'brand & identity' === cic_pathway_key( "  Brand  &\tIdentity " ) && '' === cic_pathway_key( '   ' ) );
$pp = cic_pathway_plan( [
	[ 'id' => 1, 'areas' => [ 'gd' => 'Brand & identity' ] ],
	[ 'id' => 2, 'areas' => [ 'id' => 'Product design', 'gd' => 'brand &  Identity' ] ],
	[ 'id' => 3, 'areas' => [ 'id' => 'Leadership', 'gd' => 'Leadership' ] ],
	[ 'id' => 4, 'areas' => [ 'gd' => 'Type', 'id' => ' ' ] ],
], [ 'id', 'gd' ] );
check( 'pathway plan: one Pathway per label, first spelling kept', [ 'Brand & identity', 'Product design', 'Leadership', 'Type' ] === array_column( $pp['pathways'], 'name' ) );
check( 'pathway plan: order runs from 0', [ 0, 1, 2, 3 ] === array_column( $pp['pathways'], 'order' ) );
check( 'pathway plan: a label under both majors is one Pathway in both', [ 'id', 'gd' ] === $pp['pathways'][2]['majors'] && [ 'gd' ] === $pp['pathways'][0]['majors'] );
check( 'pathway plan: each Role Title points at its keys; an empty label is none', [ 'id' => 'product design', 'gd' => 'brand & identity' ] === $pp['roles'][2] && [ 'gd' => 'type' ] === $pp['roles'][4] );
// Review Focus 1: each major keeps its own order when both can be kept
$seq = fn( $plan, $m ) => array_values( array_column( array_filter( $plan['pathways'], fn( $p ) => in_array( $m, $p['majors'], true ) ), 'name' ) );
check( 'pathway plan: ID order kept', [ 'Product design', 'Leadership' ] === $seq( $pp, 'id' ) );
check( 'pathway plan: GD order kept', [ 'Brand & identity', 'Leadership', 'Type' ] === $seq( $pp, 'gd' ) );
$cx = cic_pathway_plan( [
	[ 'id' => 1, 'areas' => [ 'id' => 'A', 'gd' => 'B' ] ],
	[ 'id' => 2, 'areas' => [ 'id' => 'B', 'gd' => 'A' ] ],
], [ 'id', 'gd' ] );
check( 'pathway plan: orders that cannot both be kept: the first major wins', [ 'A', 'B' ] === array_column( $cx['pathways'], 'name' ) );
check( 'pathway similar: a typo is a pair, different names are not', [ [ 'Brand & identity', 'Brand & identty' ] ] === cic_pathway_similar( [ 'Brand & identity', 'Product design', 'Brand & identty' ] ) );
check( 'pathway similar: the same name twice is not a pair', [] === cic_pathway_similar( [ 'Type', 'type ' ] ) );
```

Then the shipped-data check. "Today's order" is what the page shows now, which is not the file's order for Industrial Design: a Role Title in both majors takes its position from Graphic Design, so "Leadership & independent work" is second under ID today (see "Things to know" below). The conversion keeps today's order.

```php
$seedJ = json_decode( (string) file_get_contents( "$ROOT/careers-industry-core/data/pathways.json" ), true );
$sr = []; $so = 0; // as cic_seed_pathways() orders Role Titles: by first appearance in the file
foreach ( $seedJ as $m ) foreach ( $m['groups'] as $g ) foreach ( $g['roles'] as $r ) { $sr[ $r ]['order'] ??= $so++; $sr[ $r ]['areas'][ $m['major'] ] = $g['area']; }
uasort( $sr, fn( $a, $b ) => $a['order'] <=> $b['order'] );
$sroles = []; $i = 0; foreach ( $sr as $t => $x ) $sroles[] = [ 'id' => ++$i, 'title' => $t, 'areas' => $x['areas'] ];
$sp = cic_pathway_plan( $sroles, [ 'id', 'gd' ] );
check( 'pathway plan, shipped data: 20 Pathways, one in both majors', 20 === count( $sp['pathways'] ) && 1 === count( array_filter( $sp['pathways'], fn( $p ) => 2 === count( $p['majors'] ) ) ) );
foreach ( [ 'id', 'gd' ] as $mj ) {
	$today = []; foreach ( $sroles as $r ) { $a = $r['areas'][ $mj ] ?? ''; if ( '' !== $a && ! in_array( $a, $today, true ) ) $today[] = $a; }
	check( "pathway plan, shipped data: $mj keeps today's order", $today === $seq( $sp, $mj ) );
}
check( 'pathway plan, shipped data: GD is the file\'s order; ID has Leadership second, as today', array_column( $seedJ[0]['groups'], 'area' ) === $seq( $sp, 'gd' ) && 'Leadership & independent work' === $seq( $sp, 'id' )[1] );
check( 'pathway similar, shipped data: none', [] === cic_pathway_similar( array_column( $sp['pathways'], 'name' ) ) );
```

- [ ] **Step 2: Run to verify it fails**

Run: `php dev/checks.php`
Expected: stops with `cic_pathway_key not found in …/pathways.php` (or "failed to open stream" before the file exists).

- [ ] **Step 3: Implement the three functions in `careers-industry-core/inc/pathways.php`**

File header comment: what a Pathway is, and that Role Titles point at it with `ci_pathway_<major>`.

The order in `cic_pathway_plan` is the one thing the signature and checks do not fully determine. Use this merge:

```
merged = []
for each major M in $majors order:
    seq = the keys used under M, in order of the first Role Title that uses each
    prev = null
    for each key K in seq:
        if K is not in merged:
            insert K into merged directly after prev (at the start when prev is null)
        prev = K
order of a Pathway = its index in merged
```

With the first major's sequence placed first, a later major's new Pathways slot in around the shared ones, so both sequences are kept whenever they agree; when they disagree the earlier major's order stands.

- [ ] **Step 4: Run to verify it passes**

Run: `php dev/checks.php`
Expected: the summary line, no `FAIL`, exit 0.

- [ ] **Step 5: Commit**

```bash
git add careers-industry-core/inc/pathways.php careers-industry-core/careers-industry-core.php dev/checks.php
git commit -m "feat(pathways): the plan that turns area labels into Pathways, and the similar-names list"
```

---

### Task 2: Grouping for the Pathways page (pure) and site data

**Files:**
- Modify: `careers-industry-core/inc/pathways.php`
- Modify: `careers-industry-core/inc/site-data.php:67-90` (the `/* Pathways: … */` block)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_pathway_plan()` (Task 1), in the check only.
- Produces: `cic_pathway_groups( array $pathways, array $roles, string $major ): array`
  - `$pathways`: list of `[ 'id' => int, 'name' => string, 'majors' => string[], 'order' => int ]`, in any order.
  - `$roles`: list of `[ 'title' => string, 'pathways' => [ majorKey => int ] ]`, in Pathways-page order.
  - Returns `[ [ name, [ titles ] ], … ]`: the Pathways that have `$major`, sorted by `order` then `name`, each with the titles of the Role Titles whose `pathways[$major]` is its ID, in the order given. A Pathway with no such Role Title is left out. A Role Title pointing at an unknown ID, or at a Pathway without `$major`, is left out.

- [ ] **Step 1: Write the failing checks**

```php
lift( "$core/pathways.php", 'cic_pathway_groups' );
$gp = [ [ 'id' => 9, 'name' => 'Type', 'majors' => [ 'gd' ], 'order' => 1 ], [ 'id' => 7, 'name' => 'Brand', 'majors' => [ 'gd', 'id' ], 'order' => 0 ], [ 'id' => 8, 'name' => 'Empty', 'majors' => [ 'gd' ], 'order' => 2 ] ];
$gr = [ [ 'title' => 'Typographer', 'pathways' => [ 'gd' => 9 ] ], [ 'title' => 'Brand designer', 'pathways' => [ 'gd' => 7 ] ], [ 'title' => 'Lost', 'pathways' => [ 'gd' => 99 ] ], [ 'title' => 'Wrong major', 'pathways' => [ 'id' => 9 ] ], [ 'title' => 'Strategist', 'pathways' => [ 'gd' => 7, 'id' => 7 ] ] ];
check( 'pathway groups: by Pathway order, Role Titles in their order, empty ones left out', [ [ 'Brand', [ 'Brand designer', 'Strategist' ] ], [ 'Type', [ 'Typographer' ] ] ] === cic_pathway_groups( $gp, $gr, 'gd' ) );
check( 'pathway groups: a Pathway without the major shows nothing for it', [ [ 'Brand', [ 'Strategist' ] ] ] === cic_pathway_groups( $gp, $gr, 'id' ) );
// No visible change: the old grouping (by label, in order of the first Role Title) equals the new one on the shipped data
$ids = []; foreach ( $sp['pathways'] as $k => $p ) $ids[ $p['key'] ] = 100 + $k;
$np  = array_map( fn( $p ) => [ 'id' => $ids[ $p['key'] ], 'name' => $p['name'], 'majors' => $p['majors'], 'order' => $p['order'] ], $sp['pathways'] );
$nr  = array_map( fn( $r ) => [ 'title' => $r['title'], 'pathways' => array_map( fn( $k ) => $ids[ $k ], $sp['roles'][ $r['id'] ] ) ], $sroles );
foreach ( [ 'id', 'gd' ] as $mj ) {
	$old = []; foreach ( $sroles as $r ) { $a = trim( (string) ( $r['areas'][ $mj ] ?? '' ) ); if ( '' !== $a ) $old[ $a ][] = $r['title']; }
	check( "pathway groups, shipped data: $mj is what the page shows today", array_map( null, array_keys( $old ), array_values( $old ) ) === cic_pathway_groups( $np, $nr, $mj ) );
}
check( 'site data builds the Pathways groups from records', str_contains( (string) file_get_contents( "$core/site-data.php" ), 'cic_pathway_groups(' ) && ! str_contains( (string) file_get_contents( "$core/site-data.php" ), 'ci_area_' ) );
```

- [ ] **Step 2: Run to verify it fails**

Run: `php dev/checks.php`
Expected: stops with `cic_pathway_groups not found`.

- [ ] **Step 3: Implement `cic_pathway_groups()` in `inc/pathways.php`**

- [ ] **Step 4: Use it in `cic_site_data()`**

In `inc/site-data.php`, replace the per-role `ci_area_` grouping. Read Pathways with `cic_q( 'ci_pathway' )` (published only, like the other collections) into the `$pathways` shape (`majors` from `cic_majors_of()`, `order` from `menu_order`), and Role Titles into the `$roles` shape (`pathways[$slug] = (int) get_post_meta( $p->ID, 'ci_pathway_' . $slug, true )`). Each major's fourth element becomes `cic_pathway_groups( $pw, $rl, $slug )`. Nothing else in the returned array changes.

- [ ] **Step 5: Run to verify it passes**

Run: `php dev/checks.php`
Expected: summary line, exit 0.

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core/inc/pathways.php careers-industry-core/inc/site-data.php dev/checks.php
git commit -m "feat(pathways): the Pathways page's groups come from Pathway records"
```

(The post type does not exist until Task 3, so the Pathways page is empty between this commit and Task 3's. Tasks 2 and 3 are not released apart.)

---

### Task 3: The post type, the conversion on upgrade, and seeding

**Files:**
- Modify: `careers-industry-core/inc/collections.php` (`cic_fields()`, `$types`, the `ci_major` object types, `cic_role_sync_majors()`)
- Modify: `careers-industry-core/inc/pathways.php`
- Modify: `careers-industry-core/inc/seed.php:71-103` (`cic_seed_pathways()`)
- Modify: `careers-industry-core/inc/uninstall-wipe.php:18`
- Modify: `tests/e2e/mu-plugins/ci-e2e.php`
- Create: `tests/e2e/specs/37-pathways.spec.js`

**Interfaces:**
- Consumes: `cic_pathway_plan()`, `cic_pathway_similar()`, `cic_pathway_key()` (Task 1); `cic_lock( $name, $wait )` and its release function in `inc/helpers.php:224`; `cic_seed_post( $pt, $title, $meta, $majors, $status, $order )`.
- Produces:
  - Post type `ci_pathway`: same `$common` settings as Roles and Industries; labels "Pathways" / "Pathway"; title placeholder "Pathway name"; attached to `ci_major`.
  - `cic_fields()['ci_pathway']`: only a `_note` (label "Major and order", help "Majors: the Major box on the right. Order Pathways with Order (Page Attributes)."). Being a key of `cic_fields()` is what gives it the simple form, the Details box and the site-data cache clearing.
  - `cic_pathways_convert(): array`. Returns `[ 'done' => bool, 'created' => int, 'roles' => int, 'similar' => array ]`. Hooked on `init` at priority 30.
  - `cic_role_sync_majors( $post_id )`: a major is set when `(int) get_post_meta( $post_id, 'ci_pathway_' . $k, true ) > 0`.
  - Test routes under `/wp-json/ci-e2e/v1/` (same `$open` permission as the others in that file):
    - `POST pathways-old`, optional JSON body `{ "labels": { "<Role Title>": { "gd": "…", "id": "…" } }, "status": { "<Role Title>": "draft" | "trash" } }`. Puts the site back in the pre-upgrade shape: for every Role Title in any status, writes `ci_area_<major>` from its Pathway's title, deletes `ci_pathway_<major>`; then deletes every Pathway permanently, deletes both options, applies `labels` and `status`, clears site data. Returns `{ roles: n }`.
    - `POST pathways-convert`. Returns `cic_pathways_convert()`'s result.
    - `GET pathways-state`. Returns `{ v, similar, pathways: [ { id, name, status, majors, order } ], roles: { "<Role Title>": { status, gd, id, area_gd, area_id, majors } } }` where `gd`/`id` are the Pathway **names** the Role Title points at (or `null`), and `area_*` the old label meta (or `""`).

- [ ] **Step 1: Write the failing end-to-end tests**

`tests/e2e/specs/37-pathways.spec.js`, using `login`, `watchErrors` from `../helpers` and `R = '/wp-json/ci-e2e/v1/'` as `32-partner-orgs.spec.js` does. A helper `pageGroups(page)` opens `/pathways/` and returns `CI.site.pathways` mapped to `{ [slug]: groups }` (element 5 is the slug, element 3 the groups). Tests run serially; an `afterAll` runs `pathways-old` with no body and `pathways-convert` so later specs find the seeded state.

```js
test('a new site has the 20 Pathways and the Pathways page shows the shipped groups', async ({ page, request }) => {
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.pathways).toHaveLength(20);
  expect(s.pathways.filter((p) => p.majors.length === 2).map((p) => p.name)).toEqual(['Leadership & independent work']);
  expect(s.pathways.every((p) => p.status === 'publish')).toBeTruthy();
  const seed = require('../../../careers-industry-core/data/pathways.json');
  const g = await pageGroups(page);
  expect(g.gd.map((x) => x[0])).toEqual(seed.find((m) => m.major === 'gd').groups.map((x) => x.area));
  // today's ID order: a Role Title in both majors takes its position from GD, so Leadership is second
  expect(g.id.map((x) => x[0])).toEqual(['Product design', 'Leadership & independent work', 'Digital & interaction', 'Research & strategy', 'Visualization', 'Spaces & experiences', 'Soft goods & footwear', 'CMF & trends', 'Engineering & manufacturing', 'Transportation & mobility', 'Medical, health & accessibility']);
  expect(Object.values(s.roles).every((r) => r.area_gd === '' && r.area_id === '')).toBeTruthy();
});

test('the upgrade turns labels into Pathways and the Pathways page is unchanged', async ({ page, request }) => {
  const before = await pageGroups(page);
  await request.post(R + 'pathways-old');
  expect((await (await request.get(R + 'pathways-state')).json()).pathways).toHaveLength(0);
  await page.goto('/pathways/'); // any request runs the conversion
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.v).toBe('1');
  expect(s.pathways).toHaveLength(20);
  expect(s.similar).toEqual([]);
  expect(await pageGroups(page)).toEqual(before);
  const errs = watchErrors(page); await page.goto('/employers/'); expect(errs).toEqual([]); // "Who you'll meet" reads the same data
});

test('labels that differ in capitals or spacing become one Pathway; a typo is listed for staff', async ({ request }) => {
  await request.post(R + 'pathways-old', { data: { labels: { 'Brand strategist': { gd: ' brand  &  IDENTITY ' }, 'Type designer': { gd: 'Type & letterng' } } } });
  const r = await (await request.post(R + 'pathways-convert')).json();
  expect(r.done).toBe(true);
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.roles['Brand strategist'].gd).toBe('Brand & identity');
  expect(s.pathways).toHaveLength(21);
  expect(s.similar).toEqual([['Type & lettering', 'Type & letterng']]);
});

test('a Role Title in draft or in the trash is converted too', async ({ request }) => { // Review Focus 3
  await request.post(R + 'pathways-old', { data: { status: { 'Book designer': 'draft', 'Magazine designer': 'trash' } } });
  await request.post(R + 'pathways-convert');
  const s = await (await request.get(R + 'pathways-state')).json();
  for (const t of ['Book designer', 'Magazine designer']) { expect(s.roles[t].gd).toBe('Editorial & publishing'); expect(s.roles[t].area_gd).toBe(''); }
});

test('running the conversion again changes nothing', async ({ request }) => { // Review Focus 2
  await request.post(R + 'pathways-old');
  const [a, b] = await Promise.all([request.post(R + 'pathways-convert'), request.post(R + 'pathways-convert')]);
  expect(a.ok() && b.ok()).toBeTruthy();
  await request.post(R + 'pathways-convert');
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.pathways).toHaveLength(20);
  expect(new Set(s.pathways.map((p) => p.name)).size).toBe(20);
});

test('a Role Title in both majors has the Major of each Pathway it points at', async ({ request }) => {
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.roles['UX designer'].majors.sort()).toEqual(['gd', 'id']);
  expect(s.roles['Type designer'].majors).toEqual(['gd']);
});
```

The names used were checked against `careers-industry-core/data/pathways.json` on 2026-11-23: "Brand strategist" (Brand & identity), "Type designer" (Type & lettering), "Book designer" and "Magazine designer" (Editorial & publishing) are GD only; "UX designer" is in both majors; "Visualization" is an ID Pathway; "Brand & identity" has 7 Role Titles.

- [ ] **Step 2: Add the three test routes to `tests/e2e/mu-plugins/ci-e2e.php`**, next to `site-data-old`.

- [ ] **Step 3: Run to verify the tests fail**

Run: `npm run e2e:start` then `npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js`
Expected: the first test fails with 0 Pathways (the post type is not registered).

- [ ] **Step 4: Register the post type and change the Major sync** in `inc/collections.php`, and add `'ci_pathway'` to `CIC_WIPE_POST_TYPES`.

In `$types`, also relabel Roles to the glossary's term: `'ci_role' => [ 'Role Titles', 'Role Title', 'Role title' ]`. Then `grep -rn "'Roles'\|>Roles<\|Roles\b" tests/e2e careers-industry-core docs` and update what refers to the screen name.

- [ ] **Step 5: Implement `cic_pathways_convert()`** in `inc/pathways.php`:

1. Return `[ 'done' => true, 'created' => 0, 'roles' => 0, 'similar' => [] ]` at once when `get_option( 'cic_pathways_v' ) === '1'`.
2. Take `cic_lock( 'pathways_convert', 0 )`; when it is busy return `[ 'done' => false, … ]` and let the next request try. Re-read the option after taking the lock. Release it on every path out.
3. Read every `ci_role` in every status, trash included, ordered by `menu_order` then title, with its `ci_area_<major>` labels. Build the plan with `cic_pathway_plan( $roles, array_keys( CIC_MAJORS ) )`.
4. For each planned Pathway, find an existing `ci_pathway` (any status) whose `cic_pathway_key( title )` equals the key; otherwise create it published with `menu_order` = `order` and its `ci_major` terms. An existing one keeps its own order, status and majors, and gains any planned major it lacks.
5. For each Role Title, for each major with a planned key: `update_post_meta( id, 'ci_pathway_<major>', pathwayId )`, then `delete_post_meta( id, 'ci_area_<major>' )`. Delete an empty or whitespace-only label too. Then `cic_role_sync_majors( id )`.
6. If any Pathway could not be created, leave those Role Titles' labels in place, do not set the option, and return `done => false`, so the next request retries.
7. Otherwise: `update_option( 'cic_pathways_similar', cic_pathway_similar( names of all Pathways ), false )` (delete it when the list is empty), `update_option( 'cic_pathways_v', '1', true )`, `cic_bust_site_data()`.

Hook: `add_action( 'init', 'cic_pathways_convert', 30 );` (post types register at 10, majors at 20).

- [ ] **Step 6: Seed a new site with Pathways.** In `cic_seed_pathways()`, build the `$roles` list for `cic_pathway_plan()` from the file (the function already gathers `area_<major>` per Role Title in order), create each planned Pathway with `cic_seed_post( 'ci_pathway', $name, [], $majors, 'publish', $order )`, and give each Role Title `pathway_<major>` meta holding the Pathway's ID in place of `area_<major>`. Industries are unchanged.

- [ ] **Step 7: Run to verify the tests pass**

Run: `npm run e2e:stop && npm run e2e:start && npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js` (a fresh site, so seeding runs)
Expected: 6 passed.

Run: `php dev/checks.php`
Expected: summary line, exit 0 (the "uninstall wipe: every post type" check now covers `ci_pathway`).

- [ ] **Step 8: Run the specs that read the Pathways page**

Run: `npm run e2e -- --trace off tests/e2e/specs/01-public.spec.js tests/e2e/specs/02-snapshots.spec.js tests/e2e/specs/07-accessibility.spec.js tests/e2e/specs/15-convert.spec.js tests/e2e/specs/32-partner-orgs.spec.js`
Expected: all pass with no snapshot updates. A snapshot difference on the Pathways page is a failure of this plan, not a snapshot to refresh.

- [ ] **Step 9: Commit**

```bash
git add careers-industry-core tests/e2e dev/checks.php
git commit -m "feat(pathways): a Pathway is its own record; labels are converted once on upgrade and a new site is seeded with them"
```

---

### Task 4: Role Titles pick their Pathway on the edit screen and through REST

**Files:**
- Modify: `careers-industry-core/inc/collections.php` (`cic_fields()['ci_role']`, `cic_render_field()`, `cic_clean_field()`, the meta registration's type mapping, the list columns)
- Test: `tests/e2e/specs/37-pathways.spec.js`

**Interfaces:**
- Consumes: post type `ci_pathway`, `cic_role_sync_majors()` (Task 3).
- Produces:
  - A field type `pick`: `[ 'label' => …, 'type' => 'pick', 'post_type' => 'ci_pathway', 'major' => 'id' | 'gd', 'help' => … ]`. Stored as an integer.
  - `cic_fields()['ci_role']`: `area_id` and `area_gd` are replaced by
    - `pathway_id`: label "Pathway for Industrial Design", help "Leave empty if this Role Title isn't listed for ID."
    - `pathway_gd`: label "Pathway for Graphic Design", help "Leave empty if this Role Title isn't listed for GD."
    - the `_note` reads "Major is set automatically from the two Pathway fields. Order Role Titles with Order (Page Attributes)."
  - `cic_clean_field()` for `pick`: the integer ID when it is a `ci_pathway` post, not in the trash, that has the field's major; otherwise `0`.
  - Rendering: a `<select>` with "—" (value `0`) and the published and draft Pathways of that major, by order then title. A draft is shown as "Name (draft)".
  - List columns: Role Titles show "ID Pathway" and "GD Pathway" as Pathway names; Pathways show "Role Titles" as a count.

- [ ] **Step 1: Write the failing tests**

Add to `37-pathways.spec.js`. `restNonce` and `login` come from `../helpers`; the collection is at `/wp-json/wp/v2/ci_role`. A helper `roleId(request, title)` and `pathwayId(request, name)` read IDs from `pathways-state` (add `id` to each role in that route's output).

```js
test('the Role Title screen offers each major\'s Pathways and saving sets the Major', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/post.php?action=edit&post=' + await roleId(request, 'Type designer'));
  await expect(page.locator('label[for="cic-pathway_id"]')).toHaveText('Pathway for Industrial Design');
  await expect(page.locator('label[for="cic-pathway_gd"]')).toHaveText('Pathway for Graphic Design');
  const gd = await page.locator('#cic-pathway_gd option').allInnerTexts();
  expect(gd).toContain('Type & lettering'); expect(gd).not.toContain('Product design'); expect(gd).toContain('Leadership & independent work');
  expect(await page.locator('#cic-pathway_id option').allInnerTexts()).toContain('Leadership & independent work');
  await page.selectOption('#cic-pathway_id', { label: 'Visualization' });
  await page.locator('#publish').click();
  await expect(page.locator('#message')).toBeVisible();
  const s = await (await request.get(R + 'pathways-state')).json();
  expect(s.roles['Type designer'].id).toBe('Visualization');
  expect(s.roles['Type designer'].majors.sort()).toEqual(['gd', 'id']);
  const g = await pageGroups(page);
  expect(g.id.find((x) => x[0] === 'Visualization')[1]).toContain('Type designer');
});

test('a Pathway that is not one, or is of the other major, is saved as none', async ({ page, request }) => { // Review Focus 5
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const rid = await roleId(request, 'Type designer');
  const put = (meta) => page.request.post('/wp-json/wp/v2/ci_role/' + rid, { headers: { 'X-WP-Nonce': nonce }, data: { meta } });
  expect((await (await put({ ci_pathway_gd: await pathwayId(request, 'Product design') })).json()).meta.ci_pathway_gd).toBe(0);
  expect((await (await put({ ci_pathway_gd: rid })).json()).meta.ci_pathway_gd).toBe(0);
  const ok = await pathwayId(request, 'Type & lettering');
  expect((await (await put({ ci_pathway_gd: ok })).json()).meta.ci_pathway_gd).toBe(ok);
});

test('a Pathway set to draft, or with its major unticked, leaves its Role Titles off the page without an error', async ({ page, request }) => { // Review Focus 4
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const pid = await pathwayId(request, 'Type & lettering');
  const set = (data) => page.request.post('/wp-json/wp/v2/ci_pathway/' + pid, { headers: { 'X-WP-Nonce': nonce }, data });
  await set({ status: 'draft' });
  const errs = watchErrors(page);
  expect((await pageGroups(page)).gd.map((x) => x[0])).not.toContain('Type & lettering');
  expect(errs).toEqual([]);
  await set({ status: 'publish' });
  expect((await pageGroups(page)).gd.map((x) => x[0])).toContain('Type & lettering');
});

test('the lists show Pathway names and counts', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_role&s=Brand+designer');
  await expect(page.locator('td.column-ci_pathway_gd').first()).toHaveText('Brand & identity');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Brand');
  await expect(page.locator('td.column-cic_role_count').first()).toHaveText('7');
});
```

Each test that changes a Role Title or Pathway restores it at its end (or the file's `afterAll` reset from Task 3 covers it; keep that reset last).

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js`
Expected: the four new tests fail (no `#cic-pathway_gd`).

- [ ] **Step 3: Implement the `pick` type** in `cic_render_field()` and `cic_clean_field()`, map it to `'integer'` where post meta is registered, and replace the two Role Title fields in `cic_fields()`.

- [ ] **Step 4: Implement the list columns.** Role Titles: columns `ci_pathway_id` "ID Pathway" and `ci_pathway_gd` "GD Pathway", printing the Pathway's title (empty when `0` or missing). Pathways: column `cic_role_count` "Role Titles", from `cic_pathway_role_count()` (defined in Task 5; until then count inline, and switch in Task 5). Add `ci_pathway` to the `foreach` that registers columns.

- [ ] **Step 5: Run to verify they pass**

Run: `npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js`
Expected: 10 passed.

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core/inc/collections.php tests/e2e
git commit -m "feat(pathways): a Role Title picks its Pathway for each major from a list"
```

---

### Task 5: Site Content screens, the similar-names notice and the delete guard

**Files:**
- Modify: `careers-industry-core/inc/admin-menu.php:86`, `:120`, `:392`, `:438-441`
- Modify: `careers-industry-core/inc/pathways.php`
- Test: `tests/e2e/specs/37-pathways.spec.js`

**Interfaces:**
- Consumes: option `cic_pathways_similar` (Task 3).
- Produces:
  - `cic_pathway_role_count( int $pathway_id ): int`. Role Titles not in the trash whose `ci_pathway_id` or `ci_pathway_gd` is this Pathway; one in both counts once.
  - Filters on `pre_trash_post` and `pre_delete_post`: for a `ci_pathway` with a count above 0, return `false` (WordPress then refuses), and in a wp-admin page request (not REST, not AJAX) stop with `wp_die()` and this message, a back link, status 409:
    > This Pathway still has N Role Titles. Move them to another Pathway first.

    ("1 Role Title" in the singular.)
  - The Pathways list hides the Trash row action for such a Pathway.
  - An admin notice on Site Content and on the Pathways and Role Titles lists while `cic_pathways_similar` is not empty, for users who can `edit_posts`:
    > Some Pathways have very similar names. If two are meant to be the same, move the Role Titles to one and delete the other: "A" and "B"; "C" and "D".

    with a "Dismiss" link (nonce-checked) that deletes the option.

- [ ] **Step 1: Write the failing tests**

```js
test('Site Content lists Pathways with Role Titles and Industries', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-content');
  const row = page.locator('table.widefat tr', { has: page.locator('a[href*="post_type=ci_pathway"]') });
  await expect(row.locator('td').nth(1)).toHaveText('20');
  await expect(row.locator('td').nth(3)).toHaveText('Pathways');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway');
  await expect(page.locator('#adminmenu li.current, #adminmenu li.wp-has-current-submenu').first()).toContainText('Site Content');
});

test('a Pathway with Role Titles cannot be trashed or deleted; an empty one can', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const pid = await pathwayId(request, 'Brand & identity');
  const del = await page.request.delete('/wp-json/wp/v2/ci_pathway/' + pid, { headers: { 'X-WP-Nonce': nonce } });
  expect(del.ok()).toBeFalsy();
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Brand');
  await expect(page.locator('#post-' + pid + ' .row-actions .trash')).toHaveCount(0);
  await page.goto('/wp-admin/post.php?action=edit&post=' + pid);
  await page.locator('#delete-action a').click();
  await expect(page.locator('body')).toContainText('This Pathway still has 7 Role Titles. Move them to another Pathway first.');
  expect((await (await request.get(R + 'pathways-state')).json()).pathways.find((p) => p.id === pid).status).toBe('publish');
  const made = await (await page.request.post('/wp-json/wp/v2/ci_pathway', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Empty one', status: 'publish' } })).json();
  expect((await page.request.delete('/wp-json/wp/v2/ci_pathway/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': nonce } })).ok()).toBeTruthy();
});

test('staff are told about similar Pathway names until they dismiss it', async ({ page, request }) => {
  await request.post(R + 'pathways-old', { data: { labels: { 'Type designer': { gd: 'Type & letterng' } } } });
  await request.post(R + 'pathways-convert');
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway');
  const n = page.locator('.notice', { hasText: 'very similar names' });
  await expect(n).toContainText('"Type & lettering" and "Type & letterng"');
  await n.getByRole('link', { name: 'Dismiss' }).click();
  await expect(page.locator('.notice', { hasText: 'very similar names' })).toHaveCount(0);
  expect((await (await request.get(R + 'pathways-state')).json()).similar).toEqual([]);
});
```

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js`
Expected: the three new tests fail.

- [ ] **Step 3: Add `ci_pathway` to the four places in `inc/admin-menu.php`**: the `cic-content` submenu list (`:86`, before `ci_role`), the parent-file check (`:120`), the search's post types (`:392`), and the collections table (`:438`, first of the Pathways rows: `'ci_pathway' => 'Pathways'`).

- [ ] **Step 4: Implement `cic_pathway_role_count()`, the two filters, the row-action filter and the notice** in `inc/pathways.php`. Switch Task 4's Pathways column to `cic_pathway_role_count()`.

- [ ] **Step 5: Run to verify they pass, then the whole admin and security specs**

Run: `npm run e2e -- --trace off tests/e2e/specs/37-pathways.spec.js tests/e2e/specs/06-admin.spec.js tests/e2e/specs/08-security.spec.js tests/e2e/specs/11-admin-workflow.spec.js`
Expected: all pass (13 in spec 37).

Run: `php dev/checks.php && vendor/bin/phpcs careers-industry-core`
Expected: summary line with no `FAIL`; phpcs reports nothing.

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core tests/e2e
git commit -m "feat(pathways): Pathways on Site Content; a Pathway in use can't be deleted; staff are told about similar names"
```

---

### Task 6: Documentation and the full run

**Files:**
- Modify: `careers-industry-core/README.md:94-95` (the Collections table)
- Modify: `docs/developing.md` (a short "Pathways" note)
- Modify: `docs/editing.md` (an "Upgrading" note, in the style of the 1.47.0 one at `:184`)

- [ ] **Step 1: Update the Collections table** in `careers-industry-core/README.md`:

| Collection | Shows on | Fields |
|---|---|---|
| Pathways | Pathways | name, Major (one or both), order |
| Role Titles | Pathways | title, Pathway for ID, Pathway for GD (these set the Major), level, industries |
| Industries | Pathways | name, Major, one-line description |

- [ ] **Step 2: Add to `docs/developing.md`** a "Pathways" section: `inc/pathways.php` holds the pure functions (`cic_pathway_key`, `cic_pathway_plan`, `cic_pathway_similar`, `cic_pathway_groups`), the one-time conversion (`cic_pathways_convert()`, option `cic_pathways_v`), the similar-names notice (option `cic_pathways_similar`) and the delete guard; a Role Title points at a Pathway with `ci_pathway_<major>`; `cic_pathways_convert()` can be removed in a later release once no site still has `ci_area_` meta.

- [ ] **Step 3: Add to `docs/editing.md`**, for staff, in plain words: Pathways are now their own list under Site Content; each Role Title picks its Pathway from a list for each major; updating converts the old area labels by itself and the Pathways page looks the same; if a notice about similar names appears, what to do; a Pathway with Role Titles cannot be deleted until they are moved.

- [ ] **Step 4: Run everything**

Run: `php dev/checks.php && vendor/bin/phpcs && node tools/site-text.js --check && node tools/prune-sections.js --check`
Expected: all exit 0.

Run: `npm run e2e:stop && npm run e2e:start && npm run e2e -- --trace off`
Expected: the whole suite passes on a fresh site.

- [ ] **Step 5: Commit**

```bash
git add careers-industry-core/README.md docs/developing.md docs/editing.md
git commit -m "docs: Pathways are a collection of their own; what the update does"
```

---

## Things to know

- **Industrial Design's order today is not the file's.** `data/pathways.json` lists "Leadership & independent work" last under ID, but the page shows it second, and several ID groups list their Role Titles in a different order from the file. The cause is in the seed: a Role Title in both majors gets its position from Graphic Design, which the file lists first. This plan keeps what the page shows today (the spec's "no visible change"). Once Pathways have their own Order, staff can move it; whether to change the seeded order is the owner's call and is not part of this plan.
- Between Task 2's commit and Task 3's the Pathways page is empty. They ship together.

## Spec coverage

| Spec point | Task |
|---|---|
| 1. Pathway is its own record, edited under Site Content › Pathways | 3, 5 |
| 2. One major or both, set in the Major box | 3 |
| 3. Role Titles pick their Pathway; the Role Title's major follows | 3, 4 |
| 4. Pathways show in their own order; one order for both majors | 1, 2 |
| 5. Conversion on upgrade | 1, 3 |
| 6. Near-duplicates listed for staff | 1, 3, 5 |
| 7. A new site is seeded with the 20 Pathways | 3 |
| 8. The Pathways page and "Who you'll meet" unchanged | 2, 3 |
| 9. Deleting a Pathway with Role Titles is refused | 5 |
| Anti-goal: step 1 changes nothing a visitor sees | 2 (shipped-data check), 3 (steps 7 and 8) |
