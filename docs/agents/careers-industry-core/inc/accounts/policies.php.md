# careers-industry-core/inc/accounts/policies.php

The privacy notice and terms of use. Making them as ordinary pages with their first wording, finding their addresses, and recording who agreed to which version, so everyone can be asked to agree again after a change.

Everyone with an account agrees to two pages: the privacy notice and the terms of use. This file makes those pages, the first time the site runs, as ordinary WordPress pages that staff then edit under Pages. It gives their addresses to the rest of the site. And it keeps track of who agreed to which version.

Page: `/codebase/careers-industry-core/inc/accounts/policies/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Documented: 11. With facts: 11.

## `cic_policy_url`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_url`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Gives the web address of the privacy notice or the terms of use.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry/inc/chrome.php#ci_render_footer`
- Reads:
  - option `cic_policy_pages`: the page ID under `privacy` or `terms`
  - post `page`: that page's status, and its permalink when it is `publish`
- Assumes:
  - `$which` is `privacy` or `terms`; anything but `privacy` falls back to `/terms-of-use/`.
  - When the page is missing or not published it hands back `home_url( '/privacy-notice/' )` or `home_url( '/terms-of-use/' )` without checking that a page is there.

## `cic_policy_version`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_version`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_version` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Gives the current version of the privacy notice and terms: the one everyone must have agreed to.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route that makes a temporary account, to mark it as having agreed
- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`
  - `careers-industry-core/inc/accounts/policies.php#cic_user_needs_agreement`
- Reads:
  - option `cic_policy_version`: `2026-11-11` when it is missing; "Ask everyone to agree again" in `admin.php` sets it to `wp_date( 'Y-m-d-His' )`
- Assumes:
  - Any change to the stored text counts as a new version: it is compared with `!==`, not as a date.

Known quirks:

- **comment-mismatch, open** (`policy-header-wrong-menu-path`, found batch 3 (Accounts)): The file's header comment says to choose Accounts › Settings › "Ask everyone to agree again", and that this applies "at their next sign-in". The button is under Careers & Industry › Settings › Accounts and sign-in, and people are asked to agree on their next visit to the account page.

  Evidence: careers-industry-core/inc/accounts/policies.php:3-5. The menu: careers-industry-core/inc/admin-menu.php:59 and 63 (Settings is a sibling of Accounts), 289 (its Accounts and sign-in tab is cic_accounts_settings). The button: careers-industry-core/inc/accounts/admin.php:905-907. Staff's message: admin.php:266 ("at their next visit to their account"). account.js:129.

## `cic_user_needs_agreement`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_user_needs_agreement`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_user_needs_agreement` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Says whether a person still has to agree to the current privacy notice and terms.

- Runs when:
  - rest `POST /ci/v1/me/onboard`: from the route callback in `rest.php`: to require `agree`, then to decide whether to record it
  - rest `POST /ci/v1/me/agree`: from the route callback in `rest.php`
- Calls:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_version`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_agreed`
- Assumes:
  - It does not look at the kind of account: `cic_me_data` leaves Administrators out itself.
  - Only the account page acts on the answer: no route refuses a request from someone who hasn't agreed to the current version.

Known quirks:

- **question, open** (`agreement-checked-only-by-account-page`, found batch 3 (Accounts)): Only the account page's script asks people to agree to a new privacy notice or terms version. No server route checks `cic_user_needs_agreement`, so someone who hasn't agreed again can keep using every other route (saving jobs, Event sign-ups, submissions, the directory).

  The notice's own wording says people will be told "when you next sign in" and asked to agree again. Is anything on the server meant to wait until they do?

  Evidence: Its only callers are careers-industry-core/inc/accounts/rest.php:125 (needsAgreement in the account data), 398 and 418 (onboard) and 438 (agree). careers-industry/assets/js/account.js:129, 207 and 210 show the agree screen. site.js and signin.php's cic_me_front never look at it. policies.php:157, 204 (the notice's wording).

## `cic_record_agreement`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_record_agreement` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Records that a person agreed to the current privacy notice and terms, and when, and writes it in the activity log.

- Runs when:
  - rest `POST /ci/v1/me/onboard`: from the route callback in `rest.php`, when `agree` is sent and the person needs to agree
  - rest `POST /ci/v1/me/agree`: from the route callback in `rest.php`, when the person needs to agree
- Calls:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_version`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
- Writes:
  - user-meta `cic_agreed`: the current version
  - user-meta `cic_agreed_at`: the time, as a timestamp
  - table `wp_cic_log`: an `agreed` line, "Version …", with the person as both subject and actor (through `cic_log`, which names the Administrator as actor while one acts on the person's behalf)
- Assumes:
  - The caller decides when to record: `/me/onboard` only when `agree` was sent, `/me/agree` whenever the person still needs to agree. It checks nothing itself.

Known quirks:

- **question, open** (`acting-admin-can-agree-to-policies`, found batch 3 (Accounts)): An Administrator acting on someone's behalf can agree to the privacy notice and terms for them, through `/me/agree` or the `agree` box on `/me/onboard`. `actas.php` blocks agreeing to the student information terms (`/ci/v1/directory/terms`) and changing sharing (`/me/share`) while acting, but not these two routes.

  The log does show who did it. But a person's agreement to the policies is a consent much like the student information terms, which this rule says only the person may give. Is it meant to be allowed?

  Evidence: careers-industry-core/inc/accounts/actas.php:108 (the blocked list: me/password, me/2fa, me/delete, me/share, directory/terms). rest.php:430-443 (/me/agree) and 418-420 (/me/onboard) call cic_record_agreement. cic_log in core.php:337-340 then records the Administrator as the actor.

## `cic_policy_pages_install`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_pages_install` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Makes the Privacy Notice and Terms of Use pages if they don't exist yet, remembers their IDs, and points WordPress's own privacy setting at the notice. It never changes a page that is already there.

- Runs when:
  - hook `init`: through a closure at priority 20, only while the option `cic_policy_pages_v` is not `1`; the closure then sets it to `1`
- Calls:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_terms_html`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cic_policy_pages`
  - post `page`: the stored page (it must exist and not be in the Trash), else a page at the address `privacy-notice` or `terms-of-use`
  - option `cic_policy_version`
- Writes:
  - post `page`: a published "Privacy Notice" or "Terms of Use" page with its first wording and the excerpt "Effective November 11, 2026.", only when neither the stored ID nor the address finds one
  - post-meta `_cic_policy_adopted`: set to 1 on a page found at the address, so the data wipe keeps it
  - option `cic_policy_pages`: `{ privacy: ID, terms: ID }`, saved every time
  - option `cic_policy_version`: `2026-11-11`, only when it is empty
  - option `wp_page_for_privacy_policy`: WordPress's own privacy-policy page setting, pointed at the privacy notice every time it runs
- Assumes:
  - It never changes an existing page's wording: once a page exists, staff edit it under Pages.
  - A failed `wp_insert_post` leaves that key out, silently; the `init` closure still marks the install as done, so only reactivating the plugin tries again.

Known quirks:

- **question, open** (`policy-pages-flag-set-on-failure`, found batch 3 (Accounts)): The `init` closure sets `cic_policy_pages_v` to `1` whether or not `cic_policy_pages_install` made both pages. If `wp_insert_post` fails, that page isn't tried again until someone reactivates the plugin, and `cic_policy_url` points at an address with no page.

  Evidence: careers-industry-core/inc/accounts/policies.php:61-63 (a failed insert is skipped silently) and 74-82 (the closure sets cic_policy_pages_v to '1' every time). The fallback is in cic_policy_url at policies.php:19.

## `cic_policy_h`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_h`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_h` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Wraps a heading's text in the HTML of a WordPress heading block.

- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_terms_html`
- Assumes:
  - PURE. `$t` is trusted HTML: it is not escaped.

## `cic_policy_p`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_p`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_p` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Wraps a paragraph's text in the HTML of a WordPress paragraph block.

- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_terms_html`
- Assumes:
  - PURE. `$t` is trusted HTML: it is not escaped.

## `cic_policy_ul`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_ul`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_ul` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Turns a list of items into the HTML of a WordPress list block.

- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_terms_html`
- Assumes:
  - PURE. Each item is trusted HTML: none is escaped.

## `cic_policy_table`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_table`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_table` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Turns a row of headings and a list of rows into the HTML of a WordPress table block.

- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
- Assumes:
  - PURE. Every heading and cell is trusted HTML: none is escaped.

## `cic_policy_privacy_html`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_privacy_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Writes the privacy notice's first wording, as WordPress blocks: what the site collects, who can see it, the services it uses, cookies, how long it keeps things, the choices people have, and who to ask.

- Calls:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_p`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_h`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_table`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_ul`
- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`
- Assumes:
  - PURE. It is only the first wording of the page: once the page exists, staff edit it under Pages and this text is not used again.

Known quirks:

- **text-mismatch, open** (`privacy-notice-omits-posthog`, found PostHog analytics phase 1 docs close-out): The privacy notice's "Services we use" and "Cookies" parts don't mention PostHog, which the site loads on front-end pages, with its cookie, once a Project API key is saved in Settings › Analytics.

  Services we use names the university's hosting and mail, Cloudflare Turnstile and Google Fonts; Cookies says the site's cookies keep you signed in and remember settings. With a key saved, `careers-industry/inc/setup.php` loads `analytics.js`, which starts PostHog with `persistence: 'cookie'`. The analytics design (docs/superpowers/specs/2026-12-11-posthog-analytics-design.md, Decision 14) adds the PostHog wording in phase 3, and analytics stays off until the owner saves a key, so the notice is only untrue if a key is saved before then.

  Evidence: careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html ("cic_policy_h( 'Services we use' )", "The site uses cookies to keep you signed in and to remember settings such as dark mode.") against careers-industry-core/inc/analytics.php#cic_analytics_front_config and careers-industry/assets/js/analytics.js ("persistence: 'cookie'").

## `cic_policy_terms_html`

- Id: `careers-industry-core/inc/accounts/policies.php#cic_policy_terms_html`
- Page: `/codebase/careers-industry-core/inc/accounts/policies/#fn-cic_policy_terms_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/policies.mdx`)

Writes the terms of use's first wording, as WordPress blocks: who accounts are for, what people may not do, what happens to what they submit, how Organizations share their accounts, and how access ends.

- Calls:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_p`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_h`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_ul`
- Called by:
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`
- Assumes:
  - PURE. It is only the first wording of the page: once the page exists, staff edit it under Pages and this text is not used again.
