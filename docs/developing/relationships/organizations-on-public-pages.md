# Organizations on the public pages (1.47.0)

- `inc/accounts/org-public.php` (loaded right after `orgs.php`) owns the public details (`cic_org_*` meta), Listed, In the Strip, Partnership level, Ways engaged, Members' edits and listing requests, and the data the Employers, Community and strip sections read through `inc/site-data.php`. Drafts and private organizations never reach the site data.
- `inc/accounts/org-move.php` is the one-time move of the old `ci_employer`, `ci_community` and `ci_alumni` entries (option `cic_orgs_moved`). It can be removed in a later release; the three post types stay in `CIC_WIPE_POST_TYPES`.
- `32-partner-orgs` covers it end to end.
