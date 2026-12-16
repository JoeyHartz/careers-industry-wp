# careers-industry-core/inc/coming-soon.php

Coming Soon mode. While it is on, only Approved accounts, Administrators and Editors can use the site, and everyone else gets a coming-soon page with a link to sign in.

Coming Soon mode lets Industry Relations & Careers try the site with a small group before it opens to everyone. An Administrator turns it on with the Coming soon box in Settings › Accounts. While it is on, this file answers almost every page of the site with one small coming-soon page instead, for anyone who isn't let in.

Page: `/codebase/careers-industry-core/inc/coming-soon/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Documented: 15. With facts: 15.

## `cic_soon_is_on`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_is_on`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_is_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether Coming Soon mode is on in a given set of account settings.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_on`
- Assumes:
  - `$opts` is the account settings array, as `cic_acct_opts()` gives it.

## `cic_soon_on`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_on`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether Coming Soon mode is on now, from the saved account settings.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_is_on`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Reads:
  - option `cic_acct`: `soon`

## `cic_soon_admits`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_admits`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_admits` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

The rule for who is let in, on its own: an Approved account, or someone who can edit posts.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`

## `cic_soon_lets_in`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_lets_in` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether one person is let in while Coming Soon mode is on. No one, a visitor who isn't signed in, is never let in.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_admits`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Reads:
  - user-meta `cic_status`: through `cic_user_status`
  - other `the account's roles and capabilities`: `cic_user_status` and `user_can( $u, 'edit_posts' )`

Known quirks:

- **text-mismatch, open** (`coming-soon-edit-posts-lets-in-authors`, found Coming Soon mode phase 1 docs (2026-12-16)): The Coming soon setting says only Approved accounts, Administrators and Editors can use the site, but the code lets in anyone who can `edit_posts`, which in WordPress also includes the Author and Contributor roles.

  The rule follows the program's Decision 1 ("anyone with `edit_posts` (Editors…)"), and the plugin removes neither role, so an account given Author or Contributor in Users would see the site while the mode is on, though the setting's words don't name them. Either the words or the rule may want to change; the owner decides.

  Evidence: careers-industry-core/inc/coming-soon.php#cic_soon_lets_in (`user_can( $u, 'edit_posts' )`) and careers-industry-core/inc/accounts/admin.php#cic_accounts_settings ("On: only Approved accounts, Administrators and Editors can use the site.").

## `cic_soon_back`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_back`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_back` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Takes an address and removes every part that could carry a token or a private link's identity, so it can be passed on safely as the page to come back to after signing in.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`

## `cic_soon_handler_link`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_handler_link`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_handler_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether a request is one of the email links that the site's own handlers answer on the home page.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`

## `cic_soon_link_kind`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_link_kind`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_link_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says which kind of private link a request is, by the names in its query, for the links whose page checks them itself.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`

## `cic_soon_other_query`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_other_query`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_other_query` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether a request's query asks WordPress for other content than the page at its address.

- Runs when:
  - test `dev/checks.php`: the `coming soon other query` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Assumes:
  - `$get` is the request's query (`$_GET`); only which names are present counts, not their values.

## `cic_soon_front_keys`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_front_keys`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_front_keys` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

The list of `window.CI` keys a page keeps when the gate lets it through to someone who isn't let in.

- Runs when:
  - test `dev/checks.php`: the `coming soon front data` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`

## `cic_soon_front_data`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_front_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Trims a page's `window.CI` to the keys in `cic_soon_front_keys` for someone who isn't let in while Coming Soon mode is on.

- Runs when:
  - filter `ci_front_data`: priority 100, after `inc/snapshot.php`'s at 99
- Calls:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_on`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_front_keys`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the signed-in account`: `get_current_user_id()`, through `cic_soon_lets_in`
- Assumes:
  - Runs while `ci_front_data()` builds `window.CI`, on `wp_enqueue_scripts`, after the gate has let the page through: so for someone not let in it is an open page, their account page, or a private link that checks out.

## `cic_soon_ir_email`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_ir_email`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_ir_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

The email address the coming-soon page gives for Industry Relations.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Reads:
  - option `cic_adv`: `notify`, through `cic_adv_opts`
  - option `admin_email`: when Advising's notify address is empty

## `cic_soon_page_html`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_page_html`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_page_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Builds the whole coming-soon page as one piece of HTML: a centered card with the logo, the heading, a line for the person, one button and how to reach Industry Relations.

- Runs when:
  - test `dev/checks.php`: the `coming soon` checks
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Assumes:
  - `head` and `logo` are the theme's own trusted markup: they go into the page as they are.

## `cic_soon_render`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_render` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Sends the coming-soon page in place of the page asked for, with the headers that keep it out of caches and search engines, and stops.

- Runs when:
  - hook `template_redirect`: at `PHP_INT_MAX`, added by `cic_soon_gate` as the backstop for an email link on the home page
- Calls:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_back`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_page_html`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_ir_email`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
  - `careers-industry-core/inc/helpers.php#cic_no_store`
  - `careers-industry/inc/setup.php#ci_asset`
  - `careers-industry/inc/setup.php#ci_has_local_inter`
  - `careers-industry/inc/setup.php#ci_local_inter_css`
  - `careers-industry/inc/setup.php#ci_tokens_css`
  - `careers-industry/inc/chrome.php#ci_lockup`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Reads:
  - request `HTTP_HOST and REQUEST_URI`: the address asked for, for the Sign in button's `to=`
- Sends:
  - header `Cache-Control`: no-store, through `cic_no_store`
  - header `X-Robots-Tag`: `noindex, nofollow`
  - output `the coming-soon page`: status 200, `text/html`; then `exit`

## `cic_soon_link_ok`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_link_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

Says whether the request is a private link that checks out, on its own kind of page: a Reviewer's link or a Session Survey link on an Event's or a Review Event's page, or an Expo link on the Expo page or a page under it.

- Calls:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_kind`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_page`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_check`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Reads:
  - request `r, t, survey, w, sig, rep, panel, do, optout`: the names `cic_soon_link_kind` asks for; a value that isn't a string fails the link
- Assumes:
  - Runs on `template_redirect`, after WordPress has worked out the page asked for.

Known quirks:

- **comment-mismatch, open** (`coming-soon-link-ok-comment-review-event-page`, found Coming Soon mode phase 1 docs (2026-12-16)): The comment over `cic_soon_link_ok` says a Reviewer's or Session Survey link opens on a Review Event's page, but the code also opens it on any single Event's page, whether or not that Event has a Review Event.

  The token or signature must still check out, so this lets in no one without a good link; the comment is narrower than the code. The comment inside the function says it right ("an Event's page, or a Review Event's own page").

  Evidence: careers-industry-core/inc/coming-soon.php#cic_soon_link_ok (`is_singular( 'ci_event' ) || ( $rp && … cic_rev_requested() … )`).

## `cic_soon_gate`

- Id: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
- Page: `/codebase/careers-industry-core/inc/coming-soon/#fn-cic_soon_gate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/coming-soon.mdx`)

The page gate. While Coming Soon mode is on, it sends the coming-soon page to anyone not let in, except on the few pages and links that stay open.

- Runs when:
  - hook `template_redirect`: priority 0
- Calls:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_on`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_handler_link`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_other_query`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
  - `careers-industry-core/inc/helpers.php#cic_no_store`
  - `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`: `signin`, `join` and `account`
  - option `cic_policy_pages`: `privacy` and `terms`
  - request `REQUEST_URI`: its path, to tell the home page
  - request `ci_rev`: an open page drawing a Review Event isn't open
  - request `p, page_id, name, pagename, post_type, attachment, attachment_id, subpost, subpost_id, author, author_name`: any of them makes an open page or the account page count as any other page (`cic_soon_other_query`)
- Writes:
  - other `the template_redirect backstop`: `add_action( 'template_redirect', 'cic_soon_render', PHP_INT_MAX )` for an email link on the home page
- Sends:
  - header `Cache-Control`: no-store, for a private link that checks out
