# careers-industry-core/inc/seed.php

The starter content the plugin adds the first time it is turned on. The majors' descriptions, the Pathways with their Role Titles, the Industries, five Partner Organizations and sample Student Portfolio Drafts.

A brand-new site would open with empty pages: no Pathways, no Role Titles, no partners. This file fills in a starting set the first time staff turn the plugin on, so the site has something to show and staff have examples to edit.

Page: `/codebase/careers-industry-core/inc/seed/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Documented: 7. With facts: 7.

## `cic_seed_all`

- Id: `careers-industry-core/inc/seed.php#cic_seed_all`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Runs each part of the starter content that hasn't run on this site yet, and records that it has.

- Calls:
  - `careers-industry-core/inc/collections.php#cic_ensure_majors`
  - `careers-industry-core/inc/seed.php#cic_seed_majors`
  - `careers-industry-core/inc/seed.php#cic_seed_pathways`
  - `careers-industry-core/inc/seed.php#cic_seed_employers`
  - `careers-industry-core/inc/seed.php#cic_seed_samples`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cic_seeded`: which parts already ran
- Writes:
  - option `cic_seeded`: each part's name (`majors`, `pathways`, `employers`, `samples`) with the time it ran; not autoloaded; written on every call
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
- Assumes:
  - Each part runs once per site, ever: a part already in `cic_seeded` is skipped even if what it made was deleted.
  - The parts are called by name (`call_user_func( 'cic_seed_' . $part )`), so renaming one needs the list changed too.
  - The `ci_major` taxonomy and the plugin's post types are registered (`cic_activate` calls `cic_register_collections` first).

## `cic_seed_data`

- Id: `careers-industry-core/inc/seed.php#cic_seed_data`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Reads the starter list of majors, Pathways, Role Titles and Industries from `data/pathways.json`.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route that compares the Role Titles with the shipped file
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_majors`
  - `careers-industry-core/inc/seed.php#cic_seed_pathways`
- Reads:
  - file `careers-industry-core/data/pathways.json`
- Assumes:
  - Gives an empty array when the file is missing.
  - The file is valid JSON: a broken one gives `null`, and the callers' `foreach` loops then do nothing (with a PHP warning).

## `cic_seed_majors`

- Id: `careers-industry-core/inc/seed.php#cic_seed_majors`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_majors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Gives each major its description and degree, from the starter list.

- Calls:
  - `careers-industry-core/inc/seed.php#cic_seed_data`
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Reads:
  - other `ci_major terms`: each major in the file, by its slug (`gd`, `id`); a missing one is skipped
- Writes:
  - other `ci_major terms`: the description: the major's `summary` list joined with ` · `
  - other `ci_degree term meta`: the major's `degree`

## `cic_seed_post`

- Id: `careers-industry-core/inc/seed.php#cic_seed_post`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Finds a post of a given type by its title, or makes it, then sets its fields and adds it to the given majors. The other parts use it for every post they add.

- Calls:
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_pathways`
  - `careers-industry-core/inc/seed.php#cic_seed_samples`
- Reads:
  - post `the given post type`: the first post with exactly this title, in any status except Trash
- Writes:
  - post `the given post type`: a new post with this title, status and `menu_order`, only when none was found
  - post-meta `ci_<key>`: each `$meta` entry with `ci_` added to its key, written over any value an existing post had
  - other `ci_major term relationships`: the given majors added to the post's own (merged, never removed)
- Assumes:
  - Returns the post's ID, or 0 when inserting failed.

Known quirks:

- **comment-mismatch, open** (`seed-header-says-never-overwrites`, found batch 4 (rest of the plugin)): The file header says each seed part "never overwrites edits", but when a post with the same title already exists, `cic_seed_post` writes every given field over it with `update_post_meta` (for Role Titles, their `ci_pathway_id` / `ci_pathway_gd` links).

  Only matters for a site where staff made a same-titled post before the part ran. Majors passed in are merged, not overwritten (:65-67).

  Evidence: careers-industry-core/inc/seed.php:3 ("Each part runs once and never overwrites edits"), :42-51 (finds an existing post by title), :62-64 (`update_post_meta( $id, 'ci_' . $k, $v )` regardless), :111 (Role Titles seeded with Pathway meta, then `cic_role_sync_majors` replaces their majors).

## `cic_seed_pathways`

- Id: `careers-industry-core/inc/seed.php#cic_seed_pathways`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_pathways` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Makes the starter Industries, Pathways and Role Titles from `data/pathways.json`, and points each Role Title at its Pathway for each major.

- Calls:
  - `careers-industry-core/inc/seed.php#cic_seed_data`
  - `careers-industry-core/inc/seed.php#cic_seed_post`
  - `careers-industry-core/inc/pathways.php#cic_pathway_plan`
  - `careers-industry-core/inc/collections.php#cic_role_sync_majors`
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Writes:
  - post `ci_industry`: one Published post per Industry in the file, in the order first met, with its majors
  - post `ci_pathway`: one Published post per Pathway `cic_pathway_plan` makes from the file's areas, with its majors and order
  - post `ci_role`: one Published post per Role Title, in the order first met
  - post-meta `ci_pathway_id, ci_pathway_gd`: each Role Title's Pathway for that major
  - other `ci_major term relationships`: on Industries and Pathways through `cic_seed_post`; on Role Titles through `cic_role_sync_majors`
- Assumes:
  - The Role Titles' names are their ids in the plan: two Role Titles with one name are one Role Title.
  - `dev/checks.php` runs `cic_pathway_plan` on the shipped file the same way and expects 20 Pathways, one in both majors.

## `cic_seed_employers`

- Id: `careers-industry-core/inc/seed.php#cic_seed_employers`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_employers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Adds the five partners the program started with as employer Partner Organizations, each Listed and In the Strip.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Writes:
  - post `ci_org`: five employer Partner Organizations, through `cic_org_create` (which also writes the activity log); never checks for one of the same name
  - post-meta `cic_org_loc`: the city
  - post-meta `cic_org_majors`: `id`, `gd` or both
  - post-meta `cic_org_listed`: the time: Listed
  - post-meta `cic_org_strip`: 1: In the Strip

## `cic_seed_samples`

- Id: `careers-industry-core/inc/seed.php#cic_seed_samples`
- Page: `/codebase/careers-industry-core/inc/seed/#fn-cic_seed_samples` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/seed.mdx`)

Adds a few sample Student Portfolios as Drafts, clearly titled to be replaced.

- Calls:
  - `careers-industry-core/inc/seed.php#cic_seed_post`
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Writes:
  - post `ci_portfolio`: Drafts titled `Sample student N (replace)`, each with one major
  - post-meta `ci_grad_year, ci_format, ci_length, ci_focus, ci_url`: through `cic_seed_post`; `ci_url` empty

Known quirks:

- **comment-mismatch, open** (`readme-says-one-sample-portfolio`, found batch 4 (rest of the plugin)): careers-industry-core/README.md says "A sample draft is added for Student Portfolios" (one), and careers-industry/README.md says activation adds "a sample Student Portfolios draft", but `cic_seed_samples` adds a Draft for each of the eight entries in its list.

  Evidence: careers-industry-core/README.md, Collections › Starter content: "A sample draft is added for Student Portfolios. … replace its details"; careers-industry/README.md:14 ("plus a sample Student Portfolios draft"). careers-industry-core/inc/seed.php:139-148 (eight entries) and :149-164 (one `cic_seed_post` per entry, status `draft`).
