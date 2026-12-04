# careers-industry-core/inc/accounts/alumni.php

Public Alumni Profiles. What an alum chose to show, when a profile is complete enough to be public, the cards on the Alumni page, and the profile photo, stored privately and served only while the profile is public.

An alum with an account can show their profile on the site's Alumni page: a Public Alumni Profile. They switch it on from their account page, once it has a name, a program, a graduation year and a photo. They also choose which other details show, and the ways they will help students. Nobody reviews it first. Partners' profiles are never public.

Page: `/codebase/careers-industry-core/inc/accounts/alumni/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Documented: 8. With facts: 8.

## `cic_public_prefs`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_public_prefs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Reads an alum's choices for their public profile, filling in the defaults for anything not saved: off, with every detail shown and no ways to help.

- Runs when:
  - rest `POST /ci/v1/me/public`: from the route callback, to see whether `on` changed
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_public`
- Assumes:
  - Defaults: `on` false, `title`, `about` and `portfolio` true, `ways` empty.

## `cic_photo`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_photo`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_photo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Reads what is saved about an account's photo, or says there is none.

- Runs when:
  - hook `template_redirect`: the photo server in this file, for `?cic_photo=`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
- Reads:
  - user-meta `cic_photo`: `{ file, at }`; null unless `file` is set

## `cic_alum_missing`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_alum_missing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Lists what an alum still needs before their profile can be public: a name, a program, a graduation year and a photo.

- Runs when:
  - rest `POST /ci/v1/me/public`: from the route callback, before turning a profile on
- Calls:
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - other `users`: the account’s `display_name`
  - user-meta `cic_alum_program`
  - user-meta `cic_alum_year`
  - user-meta `cic_photo`: through `cic_photo`
- Assumes:
  - Returns a list of words (`name`, `program`, `graduation year`, `photo`); an empty array means complete. The docblock says `''`.

Known quirks:

- **comment-mismatch, open** (`alum-missing-docblock-says-string`, found batch 3 (Accounts)): The docblock says the function returns `''` when the profile is complete. It returns an array of missing parts, which is empty when the profile is complete.

  Evidence: careers-industry-core/inc/accounts/alumni.php:40 ("What's missing before an alum can go public: '' when complete."), 43 (`$m = [];`), 56 (`return $m;`). Callers treat the result as an array: alumni.php:284-285 (`implode( ', ', $m )`), accounts/admin.php:815, accounts/rest.php:180.

## `cic_alum_is_public`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_alum_is_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Says whether an account's profile shows on the Alumni page right now: an approved alum who switched it on and has nothing missing.

- Runs when:
  - hook `template_redirect`: the photo server in this file: whether anyone may see the photo, and its `Cache-Control`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - other `users`: the account’s role, through `cic_user_kind` and `cic_user_status`
  - user-meta `cic_public`: through `cic_public_prefs`: `on`
  - user-meta `cic_alum_program`: through `cic_alum_missing`
  - user-meta `cic_alum_year`: through `cic_alum_missing`
  - user-meta `cic_photo`: through `cic_alum_missing`

## `cic_photo_url`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_photo_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Makes the web address of an account's photo, or an empty string when there is no photo.

- Calls:
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo`
- Called by:
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_photo`: through `cic_photo`
- Assumes:
  - `v` is the first 8 characters of the md5 of the file name, so it changes only with a new photo, not when the profile goes private.

Known quirks:

- **question, open** (`public-photo-cached-after-private`, found batch 3 (Accounts)): A public profile's photo is served with `Cache-Control: public, max-age=86400`, and its address changes only when the photo changes. After an alum makes the profile private, browsers and shared caches may keep serving the photo for up to a day.

  Question for the owner: is a lag of up to a day acceptable after a profile is made private? The alternatives are serving the photo as `private`, or putting the public state into `v`.

  Evidence: careers-industry-core/inc/accounts/alumni.php:66 (`v` is the md5 of the file name only), 125 (`public, max-age=86400` while public), 116 (later requests are refused, but nothing asks a cached copy).

## `cic_alumni_public`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_alumni_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Builds the cards for the Alumni page: one for each alum whose profile is public, with only the details they chose to show.

- Calls:
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `users`: `ci_alumni` accounts’ `display_name`
  - user-meta `cic_public`: the `ci_alumni` accounts that have it, at most 1000, by display name
  - user-meta `cic_profile`: `about` (cut to 45 words) and `portfolio`, through `cic_profile`
  - user-meta `cic_alum_program`: `majors`: only `id` or `gd`
  - user-meta `cic_alum_year`
  - user-meta `cic_title`
  - user-meta `cic_alum_company`: only when the alum is not a Member
  - user-meta `cic_org`: through `cic_user_org`: a Member's company is the organization's title
  - post `ci_org`: a Member’s organization’s title, through `cic_ptitle`
  - user-meta `cic_photo`: through `cic_photo_url`
- Assumes:
  - Its result is saved inside the `cic_site_data` transient (12 hours) by `cic_site_data`. This file’s hooks throw that away when an alum’s details are updated, but not when `cic_public`, `cic_profile`, `cic_title`, `cic_alum_company`, `cic_alum_program` or `cic_alum_year` is saved for the first time (`added_user_meta`).

Known quirks:

- **bug, open** (`alumni-first-save-not-busted`, found batch 3 (Accounts)): When a public alum saves a detail for the first time, the Alumni page doesn't refresh. The cache hook joins only `updated_user_meta`, and WordPress runs `added_user_meta` for a new value, so the card can lag by up to 12 hours.

  An alum who joined with email and password gets `cic_title`, `cic_alum_program` and `cic_alum_year` rows at sign-up. That account has no `cic_alum_company` row, and usually no `cic_profile` row, until the first save. A converted alum (convert.php) has no `cic_title` or `cic_alum_company` row either. Example: a public alum adds a company for the first time. `update_user_meta( $uid, 'cic_alum_company', … )` creates the row and fires `added_user_meta`, not `updated_user_meta`. The saved site data is kept, so the Alumni page shows the card without the company until the transient expires or something else clears it. Joining `added_user_meta` too, as the `cic_org` hook does, would fix it.

  Evidence: careers-industry-core/inc/accounts/alumni.php:198-207 (only `updated_user_meta`, for `cic_public`, `cic_profile`, `cic_title`, `cic_alum_company`, `cic_alum_program`, `cic_alum_year`); the `cic_org` hook at 209-220 joins both actions. careers-industry-core/inc/accounts/rest.php:458-479 (`/me/profile` saves them with `update_user_meta` and no `cic_bust_site_data`). careers-industry-core/inc/site-data.php:139-145 saves `cic_site_data` for 12 hours. external.php:405-416 (rows at sign-up).

## `cic_photo_store`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_photo_store` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Saves an uploaded photo: checks it is a real image of a sensible size, crops it to a 600-pixel square from the middle, and saves it as a JPEG in the private folder, replacing the old one.

- Runs when:
  - rest `POST /ci/v1/me/photo`: from the route callback, after the alumni check and the rate limit
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `the uploaded file`: `tmp_name`, `size`, `error`: at most 8 MB, JPEG, PNG or WebP by its content, at most 40 million pixels
  - user-meta `cic_photo`: the old file, through `cic_photo`
- Writes:
  - file `<private folder>/<user ID>/photo-<16 hex>.jpg`: a 600 x 600 JPEG at quality 85, cropped square from the middle
  - file `the old photo file`: deleted, after the new one is saved
  - user-meta `cic_photo`: `{ file, at }`
  - table `wp_cic_log`: `photo_uploaded`, through `cic_log`
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
- Assumes:
  - The caller has checked that the account is an alum's and applied the rate limit.

Known quirks:

- **question, open** (`photo-metadata-imagick`, found batch 3 (Accounts)): The comment says re-saving as JPEG drops camera metadata, but the function has no step of its own that removes metadata. It relies on WordPress's image editor (GD or Imagick, chosen by the host), whose code isn't in this repository, so the claim is unconfirmed.

  Worth confirming on the production host: upload a photo with GPS EXIF data and check that the served file has none. A public photo can be fetched by anyone.

  Evidence: careers-industry-core/inc/accounts/alumni.php:131 ("re-saved as JPEG (drops camera metadata)"), 147-154 (`wp_get_image_editor`, `crop( …, 600, 600 )`, `set_quality`), 164 (`save`). Nothing in the function calls a strip step.

## `cic_photo_remove`

- Id: `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`
- Page: `/codebase/careers-industry-core/inc/accounts/alumni/#fn-cic_photo_remove` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/alumni.mdx`)

Deletes an account's photo: the file and what is saved about it.

- Runs when:
  - hook `delete_user`: this file's hook
  - rest `POST /ci/v1/me/photo`: from the route callback, with `remove`
- Calls:
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo`
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_photo`: through `cic_photo`
- Writes:
  - file `<private folder>/<user ID>/<photo file>`: deleted; the folder is left
  - user-meta `cic_photo`: deleted
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
