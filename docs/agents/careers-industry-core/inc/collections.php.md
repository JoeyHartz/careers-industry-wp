# careers-industry-core/inc/collections.php

The four collections staff keep in the dashboard (Featured portfolios, Pathways, Role Titles and Industries), their Details fields, the Major list, and the code that clears the saved site data when one changes.

Staff keep four lists in the dashboard: Featured portfolios, Pathways, Role Titles and Industries. The plugin calls them collections. Each one is a post type of its own, so each entry is a WordPress post.

Page: `/codebase/careers-industry-core/inc/collections/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Documented: 8. With facts: 8.

## `cic_fields`

- Id: `careers-industry-core/inc/collections.php#cic_fields`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

The list of every collection's Details fields: for each post type, each field's label, kind, help text and choices.

- Runs when:
  - filter `use_block_editor_for_post_type`: this file's anonymous function: a post type with fields gets the plain edit screen, not the block editor
  - hook `add_meta_boxes`: this file's anonymous function, to find the fields of the Details box for the post type
  - hook `save_post`: this file's anonymous function (priority 10), to know which fields to clean and store
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `pp-set` route, to clean each field it is sent
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_content_recent`
  - `careers-industry-core/inc/collections.php#cic_is_collection_post`
  - `careers-industry-core/inc/collections.php#cic_register_collections`
- Assumes:
  - PURE. It builds the same array on every call: post type => field key => { label, type, help?, options?, post_type?, major? }.
  - A field of type `note` is help text only: nothing registers, stores or cleans it.

## `cic_register_collections`

- Id: `careers-industry-core/inc/collections.php#cic_register_collections`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_register_collections` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Tells WordPress about the four collections, the Major list and every Details field, so the dashboard has a screen for each and the fields can be saved.

- Runs when:
  - hook `init`: priority 10
- Calls:
  - `careers-industry-core/inc/collections.php#cic_fields`
  - `careers-industry-core/inc/collections.php#cic_clean_field`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Writes:
  - global `$wp_post_types`: registers `ci_portfolio`, `ci_pathway`, `ci_role` and `ci_industry`: private, with an admin screen under the menu `cic-content`, in the REST API, no address of their own
  - global `$wp_taxonomies`: registers `ci_major` on the four post types, with tick boxes and an admin column
  - global `$wp_meta_keys`: registers the post meta `ci_<field key>` of every field but `note`, single, `show_in_rest`, with `cic_clean_field` as its sanitize callback and `edit_post` as its auth check
- Assumes:
  - The menu page `cic-content` that the post types sit under is added elsewhere (`admin-menu.php`).
  - The post types don't support `custom-fields`, so WordPress leaves the fields out of the REST API despite `show_in_rest`.
  - Every `update_post_meta` of a field's meta runs `cic_clean_field`: the edit screen's own `save_post` code cleans each value first, so there it is cleaned twice.

Known quirks:

- **comment-mismatch, open** (`collections-meta-rest-comment-unreachable`, found batch 4 (rest of the plugin)): The comment on `sanitize_callback` says REST saves skip the edit screen's cleaning, but the collections' fields are never in the REST API: the post types don't support `custom-fields`, so `show_in_rest` on their meta has no effect.

  `supports` is `[ 'title', 'thumbnail', 'page-attributes' ]` (collections.php:149). WordPress's posts controller adds the `meta` field only for post types that support `custom-fields`, so `show_in_rest` (collections.php:211-216) and `auth_callback` (218) are never reached through REST. The end-to-end test says so itself: "the collections' fields aren't in the REST API (no custom-fields support)" (tests/e2e/specs/37-pathways.spec.js:159). The sanitize callback still matters, because every `update_post_meta` runs it (for example `cic_pathways_convert` relies on it at pathways.php:238-241, and `cic_seed_post` in seed.php stores `ci_pathway_<major>` through it). Either the comment and the REST settings should go, or `custom-fields` support is missing.

  Evidence: careers-industry-core/inc/collections.php:149, 211-218; tests/e2e/specs/37-pathways.spec.js:159

## `cic_render_field`

- Id: `careers-industry-core/inc/collections.php#cic_render_field`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_render_field` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Draws one row of the Details box: the field's label, the right kind of box or list for its type, filled with what is stored, and its help text.

- Runs when:
  - admin `Details meta box (`cic_fields`)`: on the edit screen of a Featured portfolio, Pathway, Role Title or Industry: the box's anonymous callback calls it once per field
- Calls:
  - `careers-industry-core/inc/collections.php#cic_pick_options`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `ci_<field key>`: the field's stored value
  - request `$_GET[cic_<field key>]`: a new entry's `pick` field only: its starting value (`absint`), from Site Content › Pathways' "+ Add a Role Title here"
  - post `ci_industry`: a `relation` field: every published and draft entry of its post type, by title
  - post `ci_pathway`: a `pick` field: through `cic_pick_options`
- Sends:
  - output `one table row`: the label, the control for the field's type, and its help text
- Assumes:
  - The caller has printed the nonce field and the opening `<table>`.
  - A `select` or `checks` field has `options`; a `pick` field has `post_type` and `major`; a `relation` field has `post_type`.

Known quirks:

- **dead-code, open** (`collections-checks-type-and-default-unused`, found batch 4 (rest of the plugin)): The `checks` field type and the `default` key are handled but never used: no field in `cic_fields` has type `checks` or a `default`, and the type list in `cic_fields`'s docblock leaves out `note`, which is used.

  `cic_render_field` has a `default` branch for new entries (lines 278-280) and a `checks` case (299-306); `cic_clean_field` (371) and `cic_register_collections` (205) handle `checks` too. `cic_fields` (16-139) defines only text, url, number, textarea, select, bool, pick, relation and note fields. The docblock on line 15 lists `checks` but not `note`. (The starting value from the address that IA phase 3 added beside the `default` branch, lines 281-284, is for `pick` fields and is used.)

  Evidence: careers-industry-core/inc/collections.php:15, 16-139, 205, 278-284, 299-306, 371

## `cic_pick_options`

- Id: `careers-industry-core/inc/collections.php#cic_pick_options`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_pick_options` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Lists what a `pick` field offers: the published and draft entries of its post type that have its major.

- Calls:
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
- Called by:
  - `careers-industry-core/inc/collections.php#cic_render_field`
- Reads:
  - post `ci_pathway`: the field's post type, published and draft, by order then title
  - other `ci_major`: each entry's Major terms, through `cic_majors_of`

## `cic_clean_field`

- Id: `careers-industry-core/inc/collections.php#cic_clean_field`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_clean_field` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Cleans one value for a field by its type, so only a value of the right shape is ever stored.

- Runs when:
  - hook `save_post`: this file's anonymous function (priority 10), once per field, after the nonce and permission checks
  - filter `sanitize_post_meta_ci_<field key>_for_<post type>`: the sanitize callback `cic_register_collections` gives each field's meta: every `update_post_meta` of it, from any code
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `pp-set` route
- Calls:
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
- Called by:
  - `careers-industry-core/inc/collections.php#cic_register_collections`
- Reads:
  - post `ci_pathway`: a `pick` value: the post it names, its type, status and Major terms
- Assumes:
  - PURE for every type but `pick`.
  - `url` goes through WordPress's `esc_url_raw`, which keeps any protocol WordPress allows (not only http, https and mailto) and adds `http://` to an address without one.

Known quirks:

- **comment-mismatch, open** (`clean-field-url-comment-protocols`, found batch 4 (rest of the plugin)): The comment on the `url` case says "http(s) and mailto only", but `esc_url_raw` called with no protocol list keeps every protocol WordPress allows (`ftp`, `tel`, `sms` and more), and adds `http://` to an address without one.

  `return esc_url_raw( (string) $v ); // http(s) and mailto only; javascript: and data: come back empty`. With no second argument, `esc_url_raw` uses `wp_allowed_protocols()`. So `javascript:` and `data:` do come back empty, but `ftp:`, `tel:`, `sms:`, `news:` and the rest are kept. Compare `cic_job_fields` in accounts/submissions.php, which passes `[ 'http', 'https', 'mailto' ]` explicitly.

  Evidence: careers-industry-core/inc/collections.php:359, cic_clean_field, case 'url': `esc_url_raw( (string) $v )` with no protocols argument; inc/accounts/submissions.php cic_job_fields: `esc_url_raw( $link, [ 'http', 'https', 'mailto' ] )`.

## `cic_role_sync_majors`

- Id: `careers-industry-core/inc/collections.php#cic_role_sync_majors`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_role_sync_majors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Sets a Role Title's majors to match its Pathways: it is in each major it has a Pathway for.

- Runs when:
  - hook `save_post`: this file's anonymous function, for a Role Title, after its fields are stored
- Called by:
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/seed.php#cic_seed_pathways`
- Reads:
  - post-meta `ci_pathway_id`
  - post-meta `ci_pathway_gd`
- Writes:
  - other `ci_major`: replaces the Role Title's Major terms with the keys whose `ci_pathway_<key>` is above 0
- Assumes:
  - A stored Pathway ID above 0 is enough: it does not check that the Pathway still exists or has that Major.

Known quirks:

- **question, open** (`role-major-box-editable`, found batch 4 (rest of the plugin)): A Role Title's Major box is still shown and can be ticked, though its major is meant to follow its Pathways: on the edit screen the ticks are silently replaced on Update, and from Quick Edit (or Bulk Edit) they stick, so the major can disagree with the Pathway fields until the next full save.

  `ci_major` is registered with `show_ui` and `hierarchical` on `ci_role` (collections.php:181-197), so the Major box and Quick Edit's Majors list appear; nothing removes them for Role Titles. The `save_post` code calls `cic_role_sync_majors` only when the Details box's nonce `cic_fields_nonce` is present (lines 384, 401-403), which Quick Edit and Bulk Edit don't send. The Role Title screen's help says "Major is set automatically from the two Pathway fields" (line 109). Should the Major box be hidden for Role Titles, or the sync run on every Role Title save?

  Evidence: careers-industry-core/inc/collections.php:106-110, 181-197, 384, 401-403

## `cic_is_collection_post`

- Id: `careers-industry-core/inc/collections.php#cic_is_collection_post`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_is_collection_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Says whether a post is one the site data is made from: a collection entry or an Organization.

- Runs when:
  - hook `transition_post_status`: this file's anonymous function, when the old or the new status is `publish`
  - hook `trashed_post`: this file's anonymous function
  - hook `untrashed_post`: this file's anonymous function
  - hook `deleted_post`: this file's anonymous function, given the deleted post when WordPress passes it
- Calls:
  - `careers-industry-core/inc/collections.php#cic_fields`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_portfolio, ci_pathway, ci_role, ci_industry, ci_org`: the post or ID it is given, for its post type

## `cic_ensure_majors`

- Id: `careers-industry-core/inc/collections.php#cic_ensure_majors`
- Page: `/codebase/careers-industry-core/inc/collections/#fn-cic_ensure_majors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/collections.mdx`)

Makes sure both majors exist in the Major list, and remembers that it checked, so it doesn't check again on every request.

- Runs when:
  - hook `init`: priority 20, after the collections are registered
- Called by:
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Reads:
  - option `cic_majors_v`: an md5 of the keys of `CIC_MAJORS`; when it matches, nothing else runs
  - other `ci_major`: whether a term with each key as its slug exists
- Writes:
  - other `ci_major`: a term for each missing major: the name from `CIC_MAJORS`, the key as its slug
  - option `cic_majors_v`: autoloaded
- Assumes:
  - It never sets a major's degree or summary: `cic_seed_majors` in `seed.php` does that.
  - The `delete_ci_major` code in this file deletes `cic_majors_v`, so a deleted major is made again on the next request.

Known quirks:

- **comment-mismatch, open** (`ensure-majors-docblock-term-meta`, found batch 4 (rest of the plugin)): The docblock says it makes both majors "with degree + typical roles as term meta", but it only creates the two terms; `cic_seed_majors` in seed.php sets the degree (term meta `ci_degree`) and the typical roles (the term's description, not term meta).

  Evidence: careers-industry-core/inc/collections.php:458-471; careers-industry-core/inc/seed.php:30-39
