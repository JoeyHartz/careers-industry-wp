# Data

The tables, options, meta, transients, files, request fields and other data the documented functions read and write, from the facts. By kind, then name. Only functions with facts are here (see README.md).

## cookie

### `WordPress auth cookies`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`

### `cic_lc`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_lc_end`, `careers-industry-core/inc/accounts/external.php#cic_lc_put`

### `wordpress_logged_in_*`

- Read by: `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`

### `wp-postpass_`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_password_shown`

## dom

### `#ci-snap-msg, tr[data-id] .st`

- Written by: `careers-industry/inc/snapshot.php#ci_snapshots_page`

### `#ci-snap-stale, #ci-snap-all, #ci-snap-msg, tr[data-id] .st`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshots_page`

### `#expo-find value`

- Read by: `careers-industry-core/assets/admin.js#run`

### `#expo-pitch-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepPitch`

### `#expo-pitch-form [name=…]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepPitch.v`

### `#expo-reg-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepDraft`

### `#expo-sv-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepSurvey`

### `#rev-book`

- Read by: `careers-industry/assets/js/sections/review-event.js#keepDraft`

### `#rev-box`

- Written by: `careers-industry/assets/js/sections/review-event.js#draw`

### `#rev-box .rev-err`

- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `#rev-box .rev-slots input:checked`

- Read by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `#rev-box form[id]`

- Read by: `careers-industry/assets/js/sections/review-event.js#formState`
- Written by: `careers-industry/assets/js/sections/review-event.js#putFormState`

### `#rev-form`

- Read by: `careers-industry/assets/js/sections/review-event.js#q`

### `#rev-survey`

- Written by: `careers-industry/assets/js/sections/review-event.js#svDraw`

### `.ci-expo-review a.wp-block-button__link`

- Read by: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `.ci-expo-review a.wp-block-button__link href`

- Written by: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `.cic-hours-text`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `.cic-sv__opts hidden`

- Written by: `careers-industry-core/assets/admin.js#sync`

### `.expo-cd [data-at]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#tick`

### `.expo-cd [data-u]`

- Written by: `careers-industry/assets/js/sections/expo-live.js#tick`

### `.expo-menu-my hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `.expo-reg-box, .expo-pk-box, .expo-ex-box, .expo-st-box, .expo-su-box, .expo-at-box, .expo-rp-box, .expo-pg-box, .expo-my-box, .expo-pi-box, .expo-pn-box, .expo-sv-box, .expo-oo-box`

- Read by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `.wp-block-group.is-style-section hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `[data-ci-sec="expo.register"]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `[data-cic-ret-send] text and disabled`

- Written by: `careers-industry-core/assets/admin.js#count`

### `[data-cic-sv-list] children`

- Read by: `careers-industry-core/assets/admin.js#rows`

### `[data-sv="label"] value`

- Read by: `careers-industry-core/assets/admin.js#names`

### `[data-sv="type"]`

- Read by: `careers-industry-core/assets/admin.js#sync`

### `a form field`

- Read by: `careers-industry/assets/js/sections/review-event.js#fieldKey`

### `a hidden a[download]`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `aria-label of [data-cic-sv-up], [data-cic-sv-down], [data-cic-sv-del]`

- Written by: `careers-industry-core/assets/admin.js#names`

### `box.ciHtml`

- Read by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `disabled of [data-cic-sv-up] and [data-cic-sv-down]`

- Written by: `careers-industry-core/assets/admin.js#edges`

### `document.activeElement`

- Read by: `careers-industry/assets/js/sections/expo-live.js#focusOf`

### `each box's innerHTML and hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `focus`

- Written by: `careers-industry/assets/js/sections/expo-live.js#sendPitch`, `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `focus and caret`

- Written by: `careers-industry/assets/js/sections/expo-live.js#focusBack`

### `input, textarea, select, button, a`

- Read by: `careers-industry/assets/js/sections/expo-live.js#focusBack`

### `input[name="q"] value`

- Written by: `careers-industry-core/assets/admin.js#run`

### `input[name="u[]"]:checked`

- Read by: `careers-industry-core/assets/admin.js#count`

### `the field's box`

- Written by: `careers-industry/assets/js/sections/review-event.js#badField`

### `the pressed button`

- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `tr[data-find]`

- Read by: `careers-industry-core/assets/admin.js#run`

### `tr[data-find] hidden`

- Written by: `careers-industry-core/assets/admin.js#run`

## file

### `.htaccess`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `<candidate>/cic-private`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `<folder>/.cic-private`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`

### `<private folder>/.cic-private`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `<private folder>/.htaccess`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `<private folder>/<user ID>/<photo file>`

- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`

### `<private folder>/<user ID>/photo-<16 hex>.jpg`

- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`

### `<private folder>/<user id>`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`

### `<private folder>/<user id>/*`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`

### `<private folder>/<user id>/<file>`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_remove`

### `<private folder>/<user id>/<old file>`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_store`

### `<private folder>/<user id>/<slot>-<24 hex>.pdf`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_store`

### `<private folder>/index.php`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `ABSPATH/.htaccess`

- Read by: `careers-industry-core/inc/security.php#cic_htaccess_apply`
- Written by: `careers-industry-core/inc/security.php#cic_htaccess_apply`

### `a temporary zip`

- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`, `careers-industry/inc/updater.php#CI_GitHub_Updater::download`

### `careers-industry-core/data/pathways.json`

- Read by: `careers-industry-core/inc/seed.php#cic_seed_data`

### `careers-industry/<rel>`

- Read by: `careers-industry/inc/setup.php#ci_asset`

### `careers-industry/assets/css/tokens.css`

- Read by: `careers-industry/inc/setup.php#ci_tokens_css`

### `careers-industry/assets/data/pg-examples.json`

- Read by: `careers-industry/inc/guide-layout.php#ci_pg_words`

### `careers-industry/assets/data/pg-layout-*.json`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_front`

### `careers-industry/assets/data/pg-layout-<type>.json`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_default`

### `careers-industry/assets/fonts/InterTight-Variable.woff2`

- Read by: `careers-industry/inc/setup.php#ci_has_local_inter`, `careers-industry/inc/setup.php#ci_local_inter_css`

### `careers-industry/assets/lockup-inner.svg`

- Read by: `careers-industry/inc/chrome.php#ci_lockup`

### `careers-industry/assets/patterns/placeholder.svg`

- Read by: `careers-industry/inc/convert-drawn.php#ci_b_cover`, `careers-industry/inc/convert-drawn.php#ci_b_gallery`, `careers-industry/inc/convert-drawn.php#ci_b_img`

### `careers-industry/inc/section-patterns.php`

- Read by: `careers-industry/inc/section-patterns.php#ci_section_patterns`

### `careers-industry/inc/site-text.json`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_screen`, `careers-industry/inc/convert-features.php#ci_conv_feature_framing`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/expo-pages.php#ci_page_blocks_for`, `careers-industry/inc/section-patterns.php#ci_section_patterns`, `careers-industry/inc/sections.php#ci_page_blocks`, `careers-industry/inc/sections.php#ci_page_sections`, `careers-industry/inc/sections.php#ci_section_keys`, `careers-industry/inc/sections.php#ci_sections_json`, `careers-industry/inc/site-text.php#ci_text_fields`

### `the account's private upload folder`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `the downloaded zip`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::verified`, `careers-industry/inc/updater.php#CI_GitHub_Updater::verified`
- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::verified`, `careers-industry/inc/updater.php#CI_GitHub_Updater::verified`

### `the given folder`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_rmdir`

### `the old photo file`

- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`

### `the private files folder`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `the uploaded file`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`

### `the uploaded file (`tmp_name`)`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`

### `the uploaded temporary file`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_file_store`

### `the uploads folder`

- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`

### `wp-admin/includes/upgrade.php`

- Read by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

## global

### `$GLOBALS['ci_header_attrs']`

- Written by: `careers-industry/inc/chrome.php#ci_render_header`

### `$GLOBALS['ci_in_part']`

- Read by: `careers-industry/inc/parts.php#ci_part_text`

### `$GLOBALS['ci_in_synced']`

- Read by: `careers-industry/inc/sections.php#ci_section_mount`

### `$GLOBALS['ci_native_render']`

- Read by: `careers-industry/inc/sections.php#ci_section_mount`
- Written by: `careers-industry/inc/blocks.php#ci_render_page_area`

### `$GLOBALS['ci_view_rendered']`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`
- Written by: `careers-industry/inc/blocks.php#ci_render_view`

### `$GLOBALS['cic_event_bases']`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`
- Written by: `careers-industry-core/inc/events/routes.php#cic_event_bases`

### `$GLOBALS['cic_event_restore_form']`

- Written by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`

### `$GLOBALS['cic_event_series_forms']`

- Written by: `careers-industry-core/inc/events/series.php#cic_event_series_box`

### `$GLOBALS['cic_expo_memo']`

- Written by: `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`, `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`

### `$GLOBALS['cic_expo_memo']['current']`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_current`
- Written by: `careers-industry-core/inc/expo/expos.php#cic_expo_current`

### `$GLOBALS['cic_expo_memo']['get']`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_get`
- Written by: `careers-industry-core/inc/expo/expos.php#cic_expo_get`

### `$GLOBALS['cic_expo_memo']['who']`

- Read by: `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Written by: `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`

### `$GLOBALS['cic_ext_creating']`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `$GLOBALS[cic_email_defs]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_defs`
- Written by: `careers-industry-core/inc/emails.php#cic_email_def`

### `$_SERVER[HTTPS]`

- Read by: `careers-industry-core/inc/security.php#cic_security_headers`

### `$_SERVER[REMOTE_ADDR]`

- Read by: `careers-industry-core/inc/security.php#cic_login_key`

### `$_SERVER[SERVER_SOFTWARE]`

- Read by: `careers-industry-core/inc/security.php#cic_htaccess_ok_server`

### `$cache`

- Read by: `careers-industry/inc/pages.php#ci_page_url`
- Written by: `careers-industry/inc/pages.php#ci_page_url`

### `$css`

- Read by: `careers-industry/inc/setup.php#ci_tokens_css`
- Written by: `careers-industry/inc/setup.php#ci_tokens_css`

### `$f`

- Read by: `careers-industry/inc/site-text.php#ci_text_fields`
- Written by: `careers-industry/inc/site-text.php#ci_text_fields`

### `$held`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`

### `$id`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_request`

### `$memo`

- Read by: `careers-industry/inc/shared-text.php#ci_shared_borrowed`, `careers-industry/inc/snapshot.php#ci_snapshot_get`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Written by: `careers-industry/inc/shared-text.php#ci_shared_borrowed`, `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_get`, `careers-industry/inc/snapshot.php#ci_snapshot_put`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`

### `$ok`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`

### `$out`

- Read by: `careers-industry/inc/shared-text.php#ci_shared_text`
- Written by: `careers-industry/inc/shared-text.php#ci_shared_text`

### `$s`

- Read by: `careers-industry/inc/site-text.php#ci_t`
- Written by: `careers-industry/inc/site-text.php#ci_t`

### `$sent`

- Read by: `careers-industry/inc/chrome.php#ci_lockup`
- Written by: `careers-industry/inc/chrome.php#ci_lockup`

### `$wp_filter`

- Read by: `careers-industry-core/inc/admin.php#cic_smtp_ready`

### `$wp_meta_keys`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wp_post_types`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wp_taxonomies`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wpdb`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_tables`, `careers-industry-core/inc/accounts/invites.php#cic_invite_find`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/schema.php#cic_expo_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_option_where`

### `$wpdb->prefix`

- Read by: `careers-industry-core/inc/helpers.php#cic_lock_name`

### `A.ACCT.account`

- Read by: `careers-industry/assets/js/sections/review-event.js#studentHtml`

### `A.ACCT.join`

- Read by: `careers-industry/assets/js/sections/review-event.js#thanksHtml`

### `A.ACCT.signin`

- Read by: `careers-industry/assets/js/sections/review-event.js#formHtml`, `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`

### `A.ARR`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`, `careers-industry/assets/js/sections/review-event.js#formHtml`, `careers-industry/assets/js/sections/review-event.js#volunteerHtml`

### `A.ME`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#roleOf`

### `AFTER_Q`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#ooQ`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/sections/expo-live.js#svQ`

### `ATT`

- Read by: `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.list`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `CI.calendar`

- Read by: `careers-industry/assets/js/sections/events.js#evSubscribe`

### `CI.editor`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attBox`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#canChoose`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#loadMy`, `careers-industry/assets/js/sections/expo-live.js#loadTimes`, `careers-industry/assets/js/sections/expo-live.js#myBox`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#optoutBox`, `careers-industry/assets/js/sections/expo-live.js#optoutInner`, `careers-industry/assets/js/sections/expo-live.js#panelBox`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchBox`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#repBox`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#reviewLinks`, `careers-industry/assets/js/sections/expo-live.js#signupBox`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/sections/expo-live.js#surveyBox`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`, `careers-industry/assets/js/sections/review-event.js#load`

### `CI.expo`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#canAgain`, `careers-industry/assets/js/sections/expo-live.js#canChoose`, `careers-industry/assets/js/sections/expo-live.js#dayList`, `careers-industry/assets/js/sections/expo-live.js#exInner`, `careers-industry/assets/js/sections/expo-live.js#expo`, `careers-industry/assets/js/sections/expo-live.js#formHtml`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgsInner`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#reviewLinks`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/sections/expo-live.js#summaryHtml`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#refresh`

### `CI.expoMenu`

- Read by: `careers-industry/assets/js/sections/expo-live.js#menuHtml`

### `CI.nonce`

- Read by: `careers-industry/assets/js/sections/expo-live.js#rest`, `careers-industry/assets/js/sections/expo-live.js#saveIcs`, `careers-industry/assets/js/sections/review-event.js#rest`

### `CI.rest`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#optoutInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`

### `CI.revEvent`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#peopleHtml`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#studentHtml`, `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`

### `CI.revs`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`

### `CI.routes`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `CI.routes.contact`

- Read by: `careers-industry/assets/js/sections/expo-live.js#contactHref`

### `CI.routes.expo`

- Read by: `careers-industry/assets/js/sections/expo-live.js#onLanding`

### `CI.routes.reviews`

- Read by: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `CI.site.majors`

- Read by: `careers-industry/assets/js/sections/expo-live.js#disciplines`

### `CIC_ACCT_MAJORS`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`

### `CIC_EXT_LOGIN`

- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`

### `CIC_EXT_ROLES`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`

### `CIC_TS_SITEKEY`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`

### `CI_CONV_HN`

- Read by: `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/section-patterns.php#ci_section_patterns`

### `CI_CONV_PAGE_NUMS`

- Read by: `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/section-patterns.php#ci_section_patterns`, `careers-industry/inc/sections.php#ci_add_meeting_section`

### `CI_CONV_SN`

- Read by: `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/section-patterns.php#ci_section_patterns`, `careers-industry/inc/sections.php#ci_add_meeting_section`

### `CI_EVENT_VIEWS`

- Read by: `careers-industry/inc/convert-features.php#ci_conv_feature_generators`, `careers-industry/inc/convert-features.php#ci_feature_list`, `careers-industry/inc/section-patterns.php#ci_section_patterns`, `careers-industry/inc/sections.php#ci_page_sections`, `careers-industry/inc/sections.php#ci_section_keys`

### `CI_FEATURE_ONLY`

- Read by: `careers-industry/inc/sections.php#ci_page_sections`

### `CI_GitHub_Updater::$registered`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_plugins`, `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_themes`, `careers-industry-core/inc/updater.php#CI_GitHub_Updater::plugin_info`, `careers-industry/inc/updater.php#CI_GitHub_Updater::inject_plugins`, `careers-industry/inc/updater.php#CI_GitHub_Updater::inject_themes`, `careers-industry/inc/updater.php#CI_GitHub_Updater::plugin_info`
- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::register`, `careers-industry/inc/updater.php#CI_GitHub_Updater::register`

### `CI_RESUME_SECS`

- Read by: `careers-industry/inc/sections.php#ci_clean_rlayout`

### `CI_SECTION_FILES`

- Read by: `careers-industry/inc/sections.php#ci_section_files`

### `CI_SECTION_SITE`

- Read by: `careers-industry/inc/sections.php#ci_site_keys`

### `CI_SHARED_TEXT`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`

### `CI_SITE.ACCT.account`

- Read by: `careers-industry/assets/js/sections/expo-live.js#profileHref`

### `CI_SITE.ACCT.join`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repInner`

### `CI_SITE.ACCT.signin`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#signinHref`, `careers-industry/assets/js/sections/expo-live.js#signinLink`

### `CI_SITE.ME`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attBox`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#freshDraft`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#kind`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchBox`, `careers-industry/assets/js/sections/expo-live.js#pitchForm`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#signupBox`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `CI_SITEWIDE_TEXT`

- Read by: `careers-industry/inc/site-text.php#ci_footer_page`, `careers-industry/inc/site-text.php#ci_text_sitewide`

### `CI_STEP_DEFAULT`

- Read by: `careers-industry/inc/sections.php#ci_page_blocks_build`

### `CI_THEME_DIR`

- Read by: `careers-industry/inc/setup.php#ci_local_inter_css`

### `CI_THEME_URI`

- Read by: `careers-industry/inc/event-page.php#ci_event_default_img`

### `CI_THEME_VERSION`

- Read by: `careers-industry/inc/sections.php#ci_page_blocks`, `careers-industry/inc/sections.php#ci_section_keys`, `careers-industry/inc/setup.php#ci_asset`

### `ICS`

- Read by: `careers-industry/assets/js/sections/expo-live.js#icsButton`

### `ME`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`

### `ME_ONCE`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
- Written by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`

### `MY`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadMy`, `careers-industry/assets/js/sections/expo-live.js#myInner`

### `MY.data`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myEntry`, `careers-industry/assets/js/sections/expo-live.js#panelMine`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `MY.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `MY.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `OO`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadOptout`, `careers-industry/assets/js/sections/expo-live.js#optoutInner`

### `OO.bad`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadOptout`

### `OO.data`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadOptout`

### `OO.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadOptout`

### `OO.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadOptout`

### `PG`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadTimes`

### `PG.busy`

- Read by: `careers-industry/assets/js/sections/expo-live.js#dayList`, `careers-industry/assets/js/sections/expo-live.js#itemButton`

### `PG.err`

- Read by: `careers-industry/assets/js/sections/expo-live.js#dayList`, `careers-industry/assets/js/sections/expo-live.js#itemCard`

### `PG.failed`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadTimes`

### `PG.filter`

- Read by: `careers-industry/assets/js/sections/expo-live.js#progInner`

### `PG.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadTimes`

### `PG.notes`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemCard`

### `PG.pos`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemState`

### `PG.times`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemCard`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadTimes`, `careers-industry/assets/js/sections/expo-live.js#progInner`

### `PI`

- Read by: `careers-industry/assets/js/sections/expo-live.js#pitchForm`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Written by: `careers-industry/assets/js/sections/expo-live.js#sendPitch`

### `PI.busy`

- Read by: `careers-industry/assets/js/sections/expo-live.js#sendPitch`

### `PI.draft`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepPitch`, `careers-industry/assets/js/sections/expo-live.js#sendPitch`
- Written by: `careers-industry/assets/js/sections/expo-live.js#keepPitch`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`

### `PI.edit`

- Read by: `careers-industry/assets/js/sections/expo-live.js#pitchList`, `careers-industry/assets/js/sections/expo-live.js#sendPitch`

### `PI.fields`

- Read by: `careers-industry/assets/js/sections/expo-live.js#pbad`, `careers-industry/assets/js/sections/expo-live.js#pfield`

### `PI.list`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`, `careers-industry/assets/js/sections/expo-live.js#pitchList`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`

### `PI.loadErr`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`

### `PI.loading`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPitches`

### `PN`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadPanel`, `careers-industry/assets/js/sections/expo-live.js#panelLink`

### `PN.data`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPanel`

### `PN.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPanel`

### `PN.inv`

- Read by: `careers-industry/assets/js/sections/expo-live.js#panelMine`

### `PN.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadPanel`

### `PN_Q`

- Read by: `careers-industry/assets/js/sections/expo-live.js#panelQuery`
- Written by: `careers-industry/assets/js/sections/expo-live.js#panelQuery`

### `REP`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadRep`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`

### `REP.data`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRep`

### `REP.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRep`

### `REP.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRep`

### `REP_Q`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repQuery`
- Written by: `careers-industry/assets/js/sections/expo-live.js#repQuery`

### `RS`

- Written by: `careers-industry/assets/js/sections/review-event.js#scope`

### `RS.areas`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#studentHtml`

### `RS.bad`

- Read by: `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#load`

### `RS.bookErr`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`

### `RS.bookFields`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`

### `RS.booking`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`

### `RS.data`

- Read by: `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#load`

### `RS.data.book`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`

### `RS.data.book.portfolio`

- Read by: `careers-industry/assets/js/sections/review-event.js#sharePdf`

### `RS.data.mine`

- Read by: `careers-industry/assets/js/sections/review-event.js#mineBase`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes.done`

### `RS.done`

- Read by: `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`

### `RS.done.email`

- Read by: `careers-industry/assets/js/sections/review-event.js#thanksHtml`

### `RS.draft`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#keepDraft`

### `RS.draft.pdf`

- Read by: `careers-industry/assets/js/sections/review-event.js#sharePdf`

### `RS.err`

- Read by: `careers-industry/assets/js/sections/review-event.js#formHtml`

### `RS.failed`

- Read by: `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#load`

### `RS.form`

- Read by: `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`, `careers-industry/assets/js/sections/review-event.js#volunteerHtml`

### `RS.loading`

- Read by: `careers-industry/assets/js/sections/review-event.js#draw`
- Written by: `careers-industry/assets/js/sections/review-event.js#load`

### `RS.pick`

- Read by: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`, `careers-industry/assets/js/sections/review-event.js#timesHtml`

### `RS.saved`

- Read by: `careers-industry/assets/js/sections/review-event.js#availHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`, `careers-industry/assets/js/sections/review-event.js#saveTimes.done`

### `RS.ticks`

- Read by: `careers-industry/assets/js/sections/review-event.js#availHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes.done`

### `SCRIPT_DEBUG`

- Read by: `careers-industry/inc/setup.php#ci_asset`

### `SS`

- Read by: `careers-industry/assets/js/sections/review-event.js#svHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#scope`

### `SS.bad`

- Written by: `careers-industry/assets/js/sections/review-event.js#svLoad`

### `SS.data`

- Written by: `careers-industry/assets/js/sections/review-event.js#svLoad`

### `SS.draft`

- Read by: `careers-industry/assets/js/sections/review-event.js#svQuestion`

### `SS.errs`

- Read by: `careers-industry/assets/js/sections/review-event.js#svQuestion`

### `SV`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/sections/review-event.js#bookingParts`, `careers-industry/assets/js/sections/review-event.js#svPath`

### `SV.bad`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`, `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `SV.busy`

- Read by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`, `careers-industry/assets/js/sections/expo-live.js#surveyForm`
- Written by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `SV.data`

- Read by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`, `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `SV.draft`

- Read by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`, `careers-industry/assets/js/sections/expo-live.js#svQuestion`, `careers-industry/assets/js/sections/expo-live.js#svRadios`
- Written by: `careers-industry/assets/js/sections/expo-live.js#keepSurvey`

### `SV.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`

### `SV.errs`

- Read by: `careers-industry/assets/js/sections/expo-live.js#svQuestion`
- Written by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `SV.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`

### `SV.msg`

- Read by: `careers-industry/assets/js/sections/expo-live.js#surveyForm`
- Written by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `SV.rFailed`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadRates`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRates`

### `SV.rLoading`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadRates`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRates`

### `SV.rates`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadRates`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadRates`

### `SV.thanks`

- Written by: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

### `TOK`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#roleOf`, `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `X.again`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadMe`
- Written by: `careers-industry/assets/js/sections/expo-live.js#refresh`

### `X.attBusy`

- Read by: `careers-industry/assets/js/sections/expo-live.js#attendButton`, `careers-industry/assets/js/sections/expo-live.js#signupInner`

### `X.attErr`

- Read by: `careers-industry/assets/js/sections/expo-live.js#signupInner`

### `X.attNote`

- Read by: `careers-industry/assets/js/sections/expo-live.js#signupInner`

### `X.busy`

- Read by: `careers-industry/assets/js/sections/expo-live.js#formHtml`

### `X.draft`

- Read by: `careers-industry/assets/js/sections/expo-live.js#formHtml`, `careers-industry/assets/js/sections/expo-live.js#keepDraft`, `careers-industry/assets/js/sections/expo-live.js#regInner`
- Written by: `careers-industry/assets/js/sections/expo-live.js#keepDraft`, `careers-industry/assets/js/sections/expo-live.js#regInner`

### `X.edit`

- Read by: `careers-industry/assets/js/sections/expo-live.js#regInner`

### `X.err`

- Read by: `careers-industry/assets/js/sections/expo-live.js#formHtml`, `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#showErrors`

### `X.failed`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMe`

### `X.fields`

- Read by: `careers-industry/assets/js/sections/expo-live.js#bad`, `careers-industry/assets/js/sections/expo-live.js#formHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#showErrors`

### `X.filter`

- Read by: `careers-industry/assets/js/sections/expo-live.js#exInner`

### `X.loading`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadMe`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMe`

### `X.logo`

- Read by: `careers-industry/assets/js/sections/expo-live.js#formHtml`

### `X.me`

- Read by: `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#canChoose`, `careers-industry/assets/js/sections/expo-live.js#editing`, `careers-industry/assets/js/sections/expo-live.js#exInner`, `careers-industry/assets/js/sections/expo-live.js#formHtml`, `careers-industry/assets/js/sections/expo-live.js#freshDraft`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#itemState`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#panelMine`, `careers-industry/assets/js/sections/expo-live.js#pitchForm`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/sections/expo-live.js#takingPart`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#reMe`, `careers-industry/assets/js/sections/expo-live.js#refresh`

### `X.saved`

- Read by: `careers-industry/assets/js/sections/expo-live.js#summaryHtml`

### `cdTimer`

- Read by: `careers-industry/assets/js/sections/expo-live.js#tick`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#tick`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`

### `current user`

- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`

### `static $dir`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `static $map`

- Read by: `careers-industry/inc/menus.php#ci_view_for_page`
- Written by: `careers-industry/inc/menus.php#ci_view_for_page`

### `static $memo`

- Read by: `careers-industry/inc/menus.php#ci_menu_tree`, `careers-industry/inc/sections.php#ci_is_section_page`, `careers-industry/inc/sections.php#ci_parsed_blocks`
- Written by: `careers-industry/inc/menus.php#ci_menu_tree`

### `static $n`

- Read by: `careers-industry/inc/sections.php#ci_section_mount`

### `static $note`

- Read by: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
- Written by: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`

### `static $on_event`

- Read by: `careers-industry-core/inc/reviews/events.php#cic_rev_front`

### `static $r`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
- Written by: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`

### `static $slow`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`
- Written by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`

### `static $tz`

- Written by: `careers-industry-core/inc/events.php#cic_ev_tz`

### `static $w`

- Read by: `careers-industry/inc/guide-layout.php#ci_pg_words`
- Written by: `careers-industry/inc/guide-layout.php#ci_pg_words`

## option

### `$name`

- Read by: `careers-industry/inc/setup.php#ci_flag`
- Written by: `careers-industry/inc/setup.php#ci_flag`

### `admin_email`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_opts`, `careers-industry-core/inc/contact.php#cic_inquiry_recipients`, `careers-industry-core/inc/contact.php#cic_site_opts`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_notify_to`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `blogdescription`

- Read by: `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/setup.php#ci_meta_description`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `blogname`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`, `careers-industry/inc/pages.php#ci_create_pages`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `ci_expo_menu_seeded`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_seed`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`

### `ci_expo_menu_v2`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_v2`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_v2`

### `ci_expo_my_v2`

- Read by: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
- Written by: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`

### `ci_guide_layouts`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_mode`

### `ci_pages`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_account_url`, `careers-industry-core/inc/accounts/signin.php#cic_signin_url`, `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`, `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`, `careers-industry-core/inc/pathway-pages.php#cic_pp_base`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/convert-drawn.php#ci_conv_ways`, `careers-industry/inc/convert-sections.php#ci_conv_tiles`, `careers-industry/inc/convert.php#ci_conv_inquire`, `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/convert.php#ci_conv_url`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/expo-pages.php#ci_page_blocks_for`, `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/menus.php#ci_view_for_page`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/pages.php#ci_current_view`, `careers-industry/inc/pages.php#ci_page_url`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/setup.php#ci_front_data`, `careers-industry/inc/shared-text.php#ci_shared_migrate`, `careers-industry/inc/shared-text.php#ci_shared_text`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `ci_parts_v`

- Read by: `careers-industry/inc/parts.php#ci_parts_migrate`
- Written by: `careers-industry/inc/parts.php#ci_parts_migrate`

### `ci_shared_frozen`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/shared-text.php#ci_shared_freeze`, `careers-industry/inc/shared-text.php#ci_shared_text`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/shared-text.php#ci_shared_freeze`

### `ci_site_text`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/parts.php#ci_part_text`, `careers-industry/inc/parts.php#ci_parts_migrate`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/sections.php#ci_view_to_sections`, `careers-industry/inc/site-text.php#ci_t`, `careers-industry/inc/site-text.php#ci_text_saved`
- Written by: `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/site-text.php#ci_text_save`

### `ci_site_text_hist`

- Read by: `careers-industry/inc/site-text.php#ci_text_save`
- Written by: `careers-industry/inc/site-text.php#ci_text_save`

### `ci_snippet_v1`

- Read by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Written by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`

### `cic_%`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `cic_acct`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`, `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`, `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`, `careers-industry-core/inc/accounts/core.php#cic_acct_opts`, `careers-industry-core/inc/accounts/core.php#cic_acct_visible`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`, `careers-industry-core/inc/accounts/external.php#cic_ext_open`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`, `careers-industry-core/inc/accounts/signin.php#cic_acct_front`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`, `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`

### `cic_acct_db`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`

### `cic_acct_roles`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_roles`

### `cic_activated_at`

- Written by: `careers-industry-core/careers-industry-core.php#cic_activate`

### `cic_adv`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_fetch`, `careers-industry-core/inc/advising.php#cic_adv_formats`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_ics`, `careers-industry-core/inc/advising.php#cic_adv_opts`, `careers-industry-core/inc/advising.php#cic_adv_org`, `careers-industry-core/inc/advising.php#cic_adv_public`, `careers-industry-core/inc/advising.php#cic_adv_slots`, `careers-industry-core/inc/advising.php#cic_adv_topics`, `careers-industry-core/inc/advising.php#cic_adv_tz`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_notify_to`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_adv_log`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_stale`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_v`

- Written by: `careers-industry-core/careers-industry-core.php#cic_activate`

### `cic_convert_last`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_run`

### `cic_dummy_hash`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_dummy_hash`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_dummy_hash`

### `cic_emails`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`, `careers-industry-core/inc/emails.php#cic_email`, `careers-industry-core/inc/emails.php#cic_email_edit_page`, `careers-industry-core/inc/emails.php#cic_email_queue`, `careers-industry-core/inc/emails.php#cic_email_render`, `careers-industry-core/inc/emails.php#cic_email_save`, `careers-industry-core/inc/emails.php#cic_email_saved`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_email_text`
- Written by: `careers-industry-core/inc/emails.php#cic_email_save`

### `cic_events`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `cic_events_v`

- Read by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`

### `cic_expo_db`

- Written by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `cic_expo_survey`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`

### `cic_htaccess`

- Read by: `careers-industry-core/inc/security.php#cic_htaccess_status_html`
- Written by: `careers-industry-core/inc/security.php#cic_htaccess_apply`

### `cic_jobs`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_key`, `careers-industry-core/inc/jobs.php#cic_jobs_opts`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`

### `cic_jobs_last_error`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobs_last_ok`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobs_stale`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_lock_<md5 of name>`

- Read by: `careers-industry-core/inc/helpers.php#cic_lock`
- Written by: `careers-industry-core/inc/helpers.php#cic_lock`, `careers-industry-core/inc/helpers.php#cic_unlock`

### `cic_lock_<md5>`

- Written by: `careers-industry-core/inc/helpers.php#cic_rate_ok`

### `cic_mail_from`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_org`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/helpers.php#cic_mail`

### `cic_majors_v`

- Read by: `careers-industry-core/inc/collections.php#cic_ensure_majors`
- Written by: `careers-industry-core/inc/collections.php#cic_ensure_majors`

### `cic_notify`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_notify_to`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_orgs_moved`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `cic_pathways_similar`

- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `cic_pathways_v`

- Read by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`, `careers-industry-core/inc/site-data.php#cic_site_data`
- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `cic_perms`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`, `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`, `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/perms.php#cic_perms`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Written by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `cic_policy_pages`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_url`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `cic_policy_version`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_version`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `cic_private_dir_used`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `cic_rev_areas`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`

### `cic_rev_db`

- Written by: `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `cic_rev_survey`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`, `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

### `cic_seeded`

- Read by: `careers-industry-core/careers-industry-core.php#cic_activate`, `careers-industry-core/inc/seed.php#cic_seed_all`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_all`

### `cic_site`

- Read by: `careers-industry-core/inc/contact.php#cic_inquiry_recipients`, `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`, `careers-industry-core/inc/contact.php#cic_interest_map`, `careers-industry-core/inc/contact.php#cic_site_opts`

### `cic_test_event_ts`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`
- Written by: `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`

### `cic_uninstall_wipe`

- Read by: `careers-industry-core/inc/privacy.php#cic_privacy_settings`

### `cron`

- Read by: `careers-industry-core/careers-industry-core.php#cic_schedule_cron`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Written by: `careers-industry-core/careers-industry-core.php#cic_deactivate`, `careers-industry-core/careers-industry-core.php#cic_schedule_cron`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `home`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry/inc/blocks.php#ci_phead`

### `page_on_front`

- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `permalink_structure`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`, `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry/inc/pages.php#ci_create_pages`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `rewrite_rules`

- Written by: `careers-industry-core/careers-industry-core.php#cic_activate`, `careers-industry/inc/pages.php#ci_create_pages`

### `shibboleth_create_accounts`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`

### `show_on_front`

- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `siteurl`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir_mark`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`

### `stylesheet`

- Read by: `careers-industry/inc/parts.php#ci_parts_save`

### `theme_mods_careers-industry`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_tree_build`, `careers-industry/inc/menus.php#ci_menus_seed`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_menus_seed`

### `timezone_string`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report_range`, `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`, `careers-industry-core/inc/accounts/submissions.php#cic_job_status`, `careers-industry/inc/pages.php#ci_create_pages`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `wp_page_for_privacy_policy`

- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `wp_user_roles`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_roles`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

## other

### `ABSPATH`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`

### `AUTH_KEY and AUTH_SALT`

- Read by: `careers-industry-core/inc/helpers.php#cic_sign`, `careers-industry-core/inc/helpers.php#cic_verify`

### `CIC_PRIVATE_DIR`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`

### `CIC_STUDENT_TERMS_VERSION`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `CI_GITHUB_REPO`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`, `careers-industry/inc/updater.php#CI_GitHub_Updater::repo`

### `CI_GITHUB_TOKEN`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::token`, `careers-industry/inc/updater.php#CI_GitHub_Updater::token`

### `CI_THEME_VERSION`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_state`

### `CI_TURNSTILE_SECRET`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`, `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`

### `DISALLOW_FILE_EDIT and CI_TURNSTILE_SECRET`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`

### `MySQL GET_LOCK`

- Read by: `careers-industry-core/inc/helpers.php#cic_lock`

### `MySQL RELEASE_LOCK`

- Written by: `careers-industry-core/inc/helpers.php#cic_unlock`

### `Partner Organization`

- Read by: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`

### `WordPress accounts`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_retention`

### `WordPress roles`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `a Blob URL`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `a WordPress user`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `accounts`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`

### `accounts per role`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_accounts`

### `an account with the email`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`

### `auth salt`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_link_make`, `careers-industry-core/inc/accounts/external.php#cic_link_use`

### `capabilities `cic_directory` and `manage_options``

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`

### `capabilities `cic_events`, `cic_directory`, `cic_propose` and `cic_invite``

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `capability `cic_directory``

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`

### `capability `manage_options``

- Read by: `careers-industry-core/inc/accounts/files.php#cic_file_can_view`

### `ci_degree term meta`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_majors`

### `ci_major`

- Read by: `careers-industry-core/inc/collections.php#cic_ensure_majors`, `careers-industry-core/inc/collections.php#cic_pick_options`
- Written by: `careers-industry-core/inc/collections.php#cic_ensure_majors`, `careers-industry-core/inc/collections.php#cic_role_sync_majors`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `ci_major term relationships`

- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_delete`, `careers-industry-core/inc/seed.php#cic_seed_pathways`, `careers-industry-core/inc/seed.php#cic_seed_post`

### `ci_major terms`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`, `careers-industry-core/inc/admin-menu.php#cic_content_page`, `careers-industry-core/inc/seed.php#cic_seed_majors`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_majors`

### `ci_major terms and their description`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `ci_major terms of the post`

- Read by: `careers-industry-core/inc/site-data.php#cic_majors_of`

### `cron event cic_adv_refresh`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `current user`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`, `careers-industry/inc/site-text.php#ci_text_save`

### `display_name`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_history`

### `expo_<id>`

- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`

### `expo_survey_<id>`

- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `lock adv_book`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_create`

### `lock adv_req_<id>`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status`

### `nav_menu`

- Read by: `careers-industry/inc/menus.php#ci_menus_seed`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_menus_seed`

### `object cache post_meta/<id>`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status`

### `org_list_<organization id>`

- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`

### `orgs_move`

- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `rev_book_<event id>`

- Written by: `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`

### `rev_daily`

- Written by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`

### `rev_survey_<sid><who>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `role ci_pending`

- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`

### `roles`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `secure_auth salt`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_seal`, `careers-industry-core/inc/accounts/external.php#cic_unseal`

### `term meta ci_degree`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `the Member's account`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`

### `the Members' accounts`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`

### `the WordPress account`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `the `pathways_convert` lock`

- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `the account`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `the account's email`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`

### `the account's password`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `the account's role`

- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `the account's roles`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`

### `the accounts in `subject_id` and `actor_id``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_log_table`

### `the address bar and history entry`

- Written by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`

### `the alum's account`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

### `the clock`

- Read by: `careers-industry/assets/js/sections/expo-live.js#now`, `careers-industry/assets/js/sections/expo-live.js#tick`

### `the current Expo`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

### `the inviter's and the new person's accounts`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_event`

### `the list of people`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`

### `the requester's account`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `the sender's account`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`

### `the sending account`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `the signed-in user`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_me_front`, `careers-industry/inc/chrome.php#ci_account_button`

### `the signed-in user's email`

- Read by: `careers-industry-core/inc/emails.php#cic_email_edit_page`

### `the student's account`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_card`

### `the student's user`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`

### `the user`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`

### `uploads folder`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `user by email`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`

### `user's user_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`

### `user_login`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_user_netid`

### `users`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`, `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/privacy.php#cic_priv_person`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`

### `users with the role `ci_alumni``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`

### `users with the role `ci_pending``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_users`

### `users with the role ci_student`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_seniors`

### `what `cic_expo_front_build` reads`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front`

### `whether anyone is signed in`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_visible`

### `whether the person takes part`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`

### `wp_mail_smtp(), PostmanOptions, FLUENTMAIL, EasyWPSMTP`

- Read by: `careers-industry-core/inc/admin.php#cic_smtp_ready`

### `wp_theme, wp_template_part_area`

- Written by: `careers-industry/inc/parts.php#ci_parts_save`

### `wp_users.user_email`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

## post

### `$pt`

- Read by: `careers-industry-core/inc/site-data.php#cic_q`

### `any post type`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_ptitle`

### `attachment`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`

### `ci_adv_request`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/rest.php#cic_me_advising`, `careers-industry-core/inc/admin-menu.php#cic_advising_hub`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`

### `ci_adv_request, ci_inquiry`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_adv_request, ci_inquiry, ci_job_sub, ci_proposal`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_posts`

### `ci_conv_before`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_before_delete`, `careers-industry/inc/convert-admin.php#ci_conv_before_get`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`, `careers-industry/inc/convert-admin.php#ci_conv_restore`

### `ci_employer, ci_community`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`

### `ci_employer, ci_community, ci_alumni`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`, `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_delete`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `ci_event`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`, `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`, `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`, `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`, `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_event_by_key`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`, `careers-industry-core/inc/reviews/events.php#cic_rev_front`, `careers-industry-core/inc/reviews/events.php#cic_rev_url`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry/inc/event-page.php#ci_render_event`, `careers-industry/inc/setup.php#ci_meta_description`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `ci_industry`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_industry_choices`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/collections.php#cic_render_field`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_industry, ci_pathway, ci_role, ci_portfolio`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `ci_inquiry`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`, `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`, `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_fields`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`

### `ci_job_sub`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `ci_job_sub or ci_proposal`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`

### `ci_job_sub, ci_proposal`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_org`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_org_select`, `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/invites.php#cic_invite_allows`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`, `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`, `careers-industry-core/inc/accounts/orgs.php#cic_user_org`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_create`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `ci_pathway`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/collections.php#cic_clean_field`, `careers-industry-core/inc/collections.php#cic_pick_options`, `careers-industry-core/inc/collections.php#cic_render_field`, `careers-industry-core/inc/pathways.php#cic_pathway_in_use`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`, `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_pathway, ci_industry`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_address`, `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`, `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`, `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`, `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`, `careers-industry-core/inc/pathway-pages.php#cic_pp_staff_link`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_portfolio`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_samples`

### `ci_portfolio, ci_pathway, ci_role, ci_industry`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_content_page`

### `ci_portfolio, ci_pathway, ci_role, ci_industry, ci_org`

- Read by: `careers-industry-core/inc/collections.php#cic_is_collection_post`

### `ci_proposal`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`

### `ci_role`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/pathways.php#cic_pathway_role_count`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_snap`

- Read by: `careers-industry/inc/blocks.php#ci_render_view`, `careers-industry/inc/snapshot.php#ci_snapshot_infos`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_posts`, `careers-industry/inc/snapshot.php#ci_snapshot_put`, `careers-industry/inc/snapshot.php#ci_snapshot_read_post`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_put`

### `nav_menu_item`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_tree_build`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/menus.php#ci_menus_seed`

### `page`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_url`, `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/pathway-pages.php#cic_pp_base`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/blocks.php#ci_render_view`, `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_can`, `careers-industry/inc/convert-admin.php#ci_conv_candidates`, `careers-industry/inc/convert-admin.php#ci_conv_preview_url`, `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/guide-layout.php#ci_gl_history`, `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/pages.php#ci_current_view`, `careers-industry/inc/pages.php#ci_page_url`, `careers-industry/inc/sections.php#ci_is_section_page`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/sections.php#ci_page_blocks`, `careers-industry/inc/sections.php#ci_page_blocks_build`, `careers-industry/inc/sections.php#ci_page_intro`, `careers-industry/inc/sections.php#ci_parsed_blocks`, `careers-industry/inc/sections.php#ci_view_to_sections`, `careers-industry/inc/setup.php#ci_front_data`, `careers-industry/inc/setup.php#ci_needs_guides`, `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`, `careers-industry/inc/shared-text.php#ci_shared_freeze`, `careers-industry/inc/shared-text.php#ci_shared_migrate`, `careers-industry/inc/shared-text.php#ci_shared_text`, `careers-industry/inc/snapshot.php#ci_snapshot_pages`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`, `careers-industry/inc/snapshot.php#ci_snapshot_url`, `careers-industry/inc/snapshot.php#ci_snapshots_page`, `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`, `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/shared-text.php#ci_shared_migrate`

### `page, ci_role, ci_industry and the collections' post types`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`

### `post`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/setup.php#ci_meta_description`

### `revision`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/guide-layout.php#ci_gl_history`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`

### `the Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`

### `the My Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`

### `the given post type`

- Read by: `careers-industry-core/inc/seed.php#cic_seed_post`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_post`

### `the queried post`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_wanted`, `careers-industry/inc/sections.php#ci_section_files`

### `wp_template_part`

- Read by: `careers-industry/inc/parts.php#ci_parts_save`
- Written by: `careers-industry/inc/parts.php#ci_parts_migrate`, `careers-industry/inc/parts.php#ci_parts_save`

## post-meta

### `_ci_blocks_cache`

- Read by: `careers-industry/inc/sections.php#ci_page_blocks`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/sections.php#ci_page_blocks`

### `_ci_conv_before`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_before_get`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_before_delete`, `careers-industry/inc/convert-admin.php#ci_conv_before_get`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`

### `_ci_conv_from`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_candidates`, `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_restore`

### `_ci_gl_clean_cache`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`
- Written by: `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`

### `_ci_guide_layout`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_history`, `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`

### `_ci_snapshot`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_load`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_put`

### `_ci_snapshot_info`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_infos`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`

### `_ci_snapshot_info, _ci_snapshot, _ci_conv_before`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `_ci_snippet`

- Read by: `careers-industry/inc/setup.php#ci_meta_description`, `careers-industry/inc/snippet.php#ci_snippet`, `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Written by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`

### `_cic_ev_first`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`

### `_cic_ev_refused`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_record`

### `_cic_ev_refused_in`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_cic_ev_rev_settings`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_cic_ev_touched`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `_edit_last`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`

### `_thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/site-data.php#cic_q`, `careers-industry-core/inc/site-data.php#cic_thumb`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_wp_attachment_image_alt`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_<field key>`

- Read by: `careers-industry-core/inc/collections.php#cic_render_field`

### `ci_<key>`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_post`

### `ci_area_<major key>`

- Read by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `ci_blurb, ci_about`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_created`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_link`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_decided`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`

### `ci_email`

- Read by: `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/rest.php#cic_me_advising`, `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`, `careers-industry-core/inc/privacy.php#cic_priv_posts`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_end`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_followups`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`

### `ci_format`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_grad_year, ci_format, ci_length, ci_focus, ci_url`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_samples`

### `ci_grad_year, ci_url, ci_format, ci_length, ci_focus`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `ci_industries`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_inq_status`

- Read by: `careers-industry-core/inc/inquiries-admin.php#cic_inq_status`
- Written by: `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`

### `ci_interest`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`

### `ci_interest, ci_email, ci_inq_status`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_level`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_major`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_name`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_name, ci_email, ci_type, ci_org, ci_major, ci_year, ci_topic, ci_format, ci_notes, ci_start, ci_status, ci_reply`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_notes`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_old_slugs`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`, `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
- Written by: `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`

### `ci_org`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_page`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`, `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`

### `ci_pathway_<major key>`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/pathways.php#cic_pathway_role_count`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `ci_pathway_<major>`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `ci_pathway_gd`

- Read by: `careers-industry-core/inc/collections.php#cic_role_sync_majors`

### `ci_pathway_id`

- Read by: `careers-industry-core/inc/collections.php#cic_role_sync_majors`

### `ci_pathway_id, ci_pathway_gd`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_reply`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`

### `ci_seq`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_slug`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
- Written by: `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`

### `ci_slug_set`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_address`, `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`, `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`, `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
- Written by: `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`

### `ci_start`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_start, ci_status`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report`

### `ci_status`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/admin-menu.php#cic_advising_hub`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`, `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`, `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`

### `ci_summary, ci_work, ci_skills`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_topic`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_type`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_url_shown`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`
- Written by: `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`

### `ci_user`

- Read by: `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/rest.php#cic_me_advising`, `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`, `careers-industry-core/inc/privacy.php#cic_priv_posts`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_website, ci_location, ci_summary, ci_focus, ci_semesters, ci_level, ci_marquee, ci_engaged, ci_industries, _thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`

### `ci_year`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `cic_apply_by`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_status`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_by`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_company`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_decided`

- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_domains`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_create`

### `cic_ev_*`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_facts`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`

### `cic_ev_allday`

- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_aud`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_booking`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_cancel_mailed`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `cic_ev_cancelled`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `cic_ev_cap`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_desc`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_end`

- Read by: `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_key`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/store.php#cic_event_by_key`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `cic_ev_link`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_link_label`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_loc`

- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_old_slugs`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`

### `cic_ev_series`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_box`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_unlink`

### `cic_ev_signup`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_start`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_type`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_expo_logo`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`

### `cic_kind`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_live_at`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_org`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`

### `cic_org_employer`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `cic_org_focus`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_industries`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_level`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_org_list_req`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_org_listed`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_listed, _thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`

### `cic_org_listed, cic_org_list_req, cic_org_strip`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`

### `cic_org_listed, cic_org_strip and the other details`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`

### `cic_org_loc`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_majors`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_site`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors`

- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks, cic_org_list_req, _thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks, cic_org_list_req`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `cic_org_strip`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_summary`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_reply`

- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_status`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`, `careers-industry-core/inc/accounts/submissions.php#cic_job_status`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_type`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_create`

### `cic_type, cic_domains`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

## request

### `$_GET`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_search`

### `$_GET[email]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_settings_page`

### `$_GET[msg]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_edit_page`

### `$_GET[paged]`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_pager`, `careers-industry-core/inc/helpers.php#cic_list_q`

### `$_GET[s]`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_q`

### `$_GET[settings-updated]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_hub`

### `$_GET[tab]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_hub`

### `$_SERVER[REMOTE_ADDR]`

- Read by: `careers-industry-core/inc/helpers.php#cic_client_ip`, `careers-industry-core/inc/helpers.php#cic_rate_key`

### `$_SERVER[REQUEST_METHOD]`

- Read by: `careers-industry-core/inc/helpers.php#cic_is_post`

### `$in`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`

### `HTTP referer`

- Read by: `careers-industry-core/inc/helpers.php#cic_flash_back`

### `HTTP_HOST`

- Read by: `careers-industry/inc/chrome.php#ci_render_header`, `careers-industry/inc/menus.php#ci_expo_menu_front`

### `REMOTE_ADDR`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`

### `REQUEST_URI`

- Read by: `careers-industry/inc/chrome.php#ci_render_header`, `careers-industry/inc/menus.php#ci_expo_menu_front`

### `_wpnonce`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `act, note, pay, tbl, space_id, email, q, u, rate, person`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`

### `act, paged`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`

### `answers`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `answers, ratings`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `cancel`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `ci_conv_preview`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_preview_request`

### `ci_event`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`

### `ci_ind`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`

### `ci_pw`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`

### `ci_rev`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry-core/inc/reviews/events.php#cic_rev_requested`, `careers-industry/inc/snapshot.php#ci_snapshot_html`, `careers-industry/inc/snapshot.php#ci_snapshot_mount`, `careers-industry/inc/snapshot.php#ci_snapshot_request`

### `ci_snapshot`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_request`

### `cic_acct_do`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `cic_adm_do`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `cic_checkin, undo, _wpnonce`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_signups_page`

### `cic_conv_do`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`

### `cic_expo_do`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`

### `cic_new`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`

### `cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_perms_do`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `cic_pub`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_rev_do`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `copy, copy_schedule, copy_from`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`

### `date, open, close, status, reg_close, signup_close, pitch_close, early_from, early_to, title, venue, address, intro`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`

### `delete`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `ev`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`

### `ev, id, what, to, undo, slot, email, q, areas`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `expo`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`

### `expo, id, view`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`

### `expo, new, survey, checkin`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`

### `f, s, paged`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`

### `file`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_file_store`

### `force-check`

- Read by: `careers-industry/inc/updater.php#CI_GitHub_Updater::register`

### `format, len, gap, per_student, book_days, close_hours, approve_all, zoom`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`

### `format, title, descr, audience, capacity, image_id, status`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`

### `format, title, descr, audience, length, copresenters, needs`

- Read by: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`

### `from, to`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`, `careers-industry-core/inc/accounts/reports.php#cic_report_range`

### `id`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_history`

### `item`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`

### `key`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`

### `key, email, name`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`

### `key, ts`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_signups_page`

### `login`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`

### `mode, room, tbl, public`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`

### `move`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`

### `name, capacity, sort`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`

### `name, price, benefits, tables, qty, sort, active`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`

### `netid, first, last`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `on, email`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`

### `package_id, looking, disciplines, website, reps`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

### `paged`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `panel, do, sig`

- Read by: `careers-industry/assets/js/sections/expo-live.js#panelQuery`

### `perm`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `post_date`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_date_gmt`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_status`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `preview`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry/inc/snapshot.php#ci_snapshot_html`, `careers-industry/inc/snapshot.php#ci_snapshot_mount`

### `q`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_from_post`

### `r`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`

### `rep, t`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repQuery`

### `rid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`

### `s`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `saved`

- Read by: `careers-industry-core/inc/privacy.php#cic_privacy_settings`, `careers-industry/inc/site-text.php#ci_footer_page`

### `series`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `show`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `sid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`

### `site, loc, summary, focus, industries, majors`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`

### `status`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_form`, `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`

### `survey, sig`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`

### `t`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

### `tab, user, msg`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`

### `the main query`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`

### `the page address`

- Read by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`, `careers-industry/assets/js/sections/expo-live.js#isMyExpo`, `careers-industry/assets/js/sections/expo-live.js#onLanding`, `careers-industry/assets/js/sections/expo-live.js#samePage`, `careers-industry/assets/js/sections/expo-live.js#signinHref`

### `the request's body`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_body`

### `title`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`

### `title, start, end, space_id, audience, fixed`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`

### `token`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_token`

### `turnstile`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`

### `type`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `user`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `user, over`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `user, users[], role, org, note, ext[], bulk_decision, major, major_other, grad_year, title, confirm, to, alumni_ok, sub, e_title, e_company, e_location, e_term, e_pay, e_note, email`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `view`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `w`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

### `website`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_bot_check`

## table

### `SHOW TABLES`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_cic_* (CIC_WIPE_TABLES)`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_cic_consent`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_answers`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_item_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `wp_cic_expo_attendees`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`, `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`, `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_counts`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_attendees, wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`

### `wp_cic_expo_attendees, wp_cic_expo_regs, wp_cic_expo_items, wp_cic_expo_choices, wp_cic_expo_pitches`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`

### `wp_cic_expo_choices`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_interest`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_entries`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_item_times`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_outside`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_entries, wp_cic_expo_choices`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`

### `wp_cic_expo_entries, wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`

### `wp_cic_expo_expos`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`, `careers-industry-core/inc/expo/expos.php#cic_expo_all`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_current`, `careers-industry-core/inc/expo/expos.php#cic_expo_front`, `careers-industry-core/inc/expo/expos.php#cic_expo_get`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`, `careers-industry-core/inc/expo/returns.php#cic_expo_previous`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`

### `wp_cic_expo_items`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_items, wp_cic_expo_entries, wp_cic_expo_choices`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`

### `wp_cic_expo_items, wp_cic_expo_people, wp_cic_expo_entries, wp_cic_expo_choices, wp_cic_expo_spaces`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`

### `wp_cic_expo_items, wp_cic_expo_people, wp_cic_expo_reps, wp_cic_expo_choices`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`

### `wp_cic_expo_packages`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`, `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_packages`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_people`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`, `careers-industry-core/inc/expo/program.php#cic_expo_item_people`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_get`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`, `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_pitches`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_pitches, wp_cic_expo_people, wp_cic_expo_choices`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_csv`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`, `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_taken`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_regs, wp_cic_expo_expos`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `wp_cic_expo_reps`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_reps, wp_cic_expo_attendees`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`

### `wp_cic_expo_returns`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`, `careers-industry-core/inc/expo/returns.php#cic_expo_org_invited`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_sent_counts`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`

### `wp_cic_expo_spaces`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_spaces, wp_cic_expo_entries`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`

### `wp_cic_expo_surveys`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`

### `wp_cic_expo_surveys, wp_cic_expo_answers, wp_cic_expo_returns`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_invites`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`, `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`, `careers-industry-core/inc/accounts/invites.php#cic_invite_event`, `careers-industry-core/inc/accounts/invites.php#cic_invite_find`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/invites.php#cic_invites_by`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`, `careers-industry-core/inc/accounts/invites.php#cic_invite_claim`, `careers-industry-core/inc/accounts/invites.php#cic_invite_event`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/invites.php#cic_invite_unclaim`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_log`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`, `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`, `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/admin.php#cic_signups_page`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_run`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_log`, `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`, `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/invites.php#cic_invite_event`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_create`, `careers-industry-core/inc/accounts/orgs.php#cic_org_link`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/emails.php#cic_email_save`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`, `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`

### `wp_cic_mailq`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_mailq_add`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/emails.php#cic_email_queue`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_answers`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `wp_cic_rev_events`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/booking.php#cic_event_rev`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/events.php#cic_rev_event`, `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`, `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers, wp_cic_rev_events`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `wp_cic_rev_reviewers, wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_save`

### `wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_waitlist`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`

### `wp_cic_signups`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`, `careers-industry-core/inc/accounts/admin.php#cic_signups_page`, `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`, `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`, `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`, `careers-industry-core/inc/accounts/signups.php#cic_signup_get`, `careers-industry-core/inc/accounts/signups.php#cic_signup_list`, `careers-industry-core/inc/accounts/signups.php#cic_signup_live`, `careers-industry-core/inc/accounts/signups.php#cic_signup_map`, `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_people`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_signups_page`, `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`, `careers-industry-core/inc/accounts/signups.php#cic_signup_move`, `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_options`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_postmeta`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_count_by_org`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_reqs_by`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/registrations.php#cic_expo_logo_in_use`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`

### `wp_posts`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`, `careers-industry/inc/convert-admin.php#ci_conv_before_get`, `careers-industry/inc/convert-admin.php#ci_conv_before_posts`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`

### `wp_posts, wp_postmeta, wp_term_relationships`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_term_relationships, wp_term_taxonomy, wp_terms, wp_termmeta`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_term_taxonomy`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_usermeta`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_members_by_org`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `wp_users`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`
- Written by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

## transient

### `ci_conv_msg_<user id>`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_screen`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_screen`

### `ci_gh_release`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`, `careers-industry/inc/updater.php#CI_GitHub_Updater::release`
- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::register`, `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`, `careers-industry/inc/updater.php#CI_GitHub_Updater::register`, `careers-industry/inc/updater.php#CI_GitHub_Updater::release`

### `ci_sec_patterns_<md5>`

- Read by: `careers-industry/inc/section-patterns.php#ci_section_patterns`
- Written by: `careers-industry/inc/section-patterns.php#ci_section_patterns`

### `ci_section_keys`

- Read by: `careers-industry/inc/sections.php#ci_section_keys`
- Written by: `careers-industry/inc/sections.php#ci_section_keys`

### `ci_snap_due`

- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`

### `cic_adv_<md5(feed|window)>`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_err`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_expiry_ran`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_expire_pending_throttled`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_expire_pending_throttled`

### `cic_adv_purged`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_expire_pending`

### `cic_dash_measures`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_measures`
- Written by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_measures`

### `cic_email_draft_<user id>`

- Read by: `careers-industry-core/inc/emails.php#cic_email_edit_page`

### `cic_ev_cal`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`

### `cic_ev_flash_<user ID>`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_flash`, `careers-industry-core/inc/events/admin.php#cic_event_flash_show`

### `cic_ev_old_miss`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`

### `cic_ev_site`

- Read by: `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`, `careers-industry-core/inc/accounts/signups.php#cic_signup_event`, `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`, `careers-industry-core/inc/events.php#cic_events_for_site`
- Written by: `careers-industry-core/inc/accounts/signups.php#cic_signup_move`, `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events.php#cic_events_for_site`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`

### `cic_ev_site, cic_ev_cal, cic_ev_old_miss`

- Written by: `careers-industry-core/inc/expo/review.php#cic_expo_review_create`

### `cic_ev_site, cic_ev_cal, cic_ev_old_miss, cic_expo_front`

- Written by: `careers-industry-core/inc/expo/review.php#cic_expo_review_move`

### `cic_ev_site, cic_expo_front`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`

### `cic_expo_front`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_front`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`

### `cic_expo_survey_draft_<user id>_0`

- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`

### `cic_expo_survey_draft_<user id>_<Expo id>`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`

### `cic_flash_<user ID>`

- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/helpers.php#cic_flash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `cic_flash_<user id>`

- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_inq_new`

- Read by: `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`
- Written by: `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`

### `cic_jobs_<md5 of the feed address>`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobs_fail`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobsub_public`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_lc_<sha256 of the token>`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_lc_end`, `careers-industry-core/inc/accounts/external.php#cic_lc_put`

### `cic_org_legacy_left`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_forget`, `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `cic_rev_survey_draft_<user ID>`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`

### `cic_rev_survey_draft_<user id>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

### `cic_rl_<bucket>_<md5 of the client address>`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_bot_check`

### `cic_rl_<bucket>_…`

- Read by: `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Written by: `careers-industry-core/inc/helpers.php#cic_rate_ok`

### `cic_rl_expo_optout_bad_<ip hash>`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
- Written by: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`

### `cic_rl_expo_panel_bad_<md5 of the IP>`

- Written by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`

### `cic_rl_expo_rereg_<Expo id>_u<organization id>`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`

### `cic_rl_expo_survey_bad_<md5 of the IP address>`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`

### `cic_rl_expo_w_u<uid>`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_rate`
- Written by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_rate`

### `cic_rl_invite_u<id>`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
- Written by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`

### `cic_sc_<bucket>_<md5 of address and day>`

- Read by: `careers-industry-core/inc/helpers.php#cic_send_cap`
- Written by: `careers-industry-core/inc/helpers.php#cic_send_cap`

### `cic_sc_<bucket>_all_<day>`

- Read by: `careers-industry-core/inc/helpers.php#cic_send_cap`
- Written by: `careers-industry-core/inc/helpers.php#cic_send_cap`

### `cic_sc_pemail_…`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`

### `cic_site_data`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`
- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`, `careers-industry-core/inc/accounts/convert.php#cic_convert_run`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/seed.php#cic_seed_all`, `careers-industry-core/inc/site-data.php#cic_bust_site_data`, `careers-industry-core/inc/site-data.php#cic_site_data`

### `update_plugins`

- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_plugins`, `careers-industry/inc/updater.php#CI_GitHub_Updater::inject_plugins`

### `update_themes`

- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_themes`, `careers-industry/inc/updater.php#CI_GitHub_Updater::inject_themes`

## user-meta

### `$key`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`

### `cic_%`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `cic_2fa`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_2fa_method`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`

### `cic_2fa, cic_2fa_secret, cic_2fa_step`

- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `cic_agreed`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_user_needs_agreement`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`

### `cic_agreed_at`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`

### `cic_alum_company`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`

### `cic_alum_program`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_alum_program, cic_alum_year, cic_grad_year`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`

### `cic_alum_year`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_approved_at`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_accounts`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`

### `cic_apps`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`

### `cic_career_interests`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_counts`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_forget`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_forget`

### `cic_ci_asked`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `cic_converted`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `cic_decision_note`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`

### `cic_declined_at`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`

### `cic_ecode`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_email_code_check`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_email_code_check`, `careers-industry-core/inc/accounts/external.php#cic_email_code_send`

### `cic_email_ok`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/manage.php#cic_email_verified`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`

### `cic_email_ok, cic_2fa, cic_2fa_secret`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_email_ok, cic_title, cic_req_role, cic_alum_program, cic_alum_year, cic_last_signin, cic_agreed_at, cic_invite_org, cic_org_name, cic_personal_email, cic_decision_note, cic_major, cic_major_other, cic_grad_year, cic_share`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`

### `cic_emp_req`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`, `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`, `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

### `cic_expo_no_invites`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`, `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`
- Written by: `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`

### `cic_ext`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_role_choices`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_ext, cic_status, cic_req_role, cic_alum_program, cic_alum_year, cic_netid_email, cic_converted, cic_approved_at`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_fails`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_lock_active`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_lock_clear`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`

### `cic_files`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/files.php#cic_files`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`

### `cic_files, cic_photo`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_grad_year`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/convert.php#cic_seniors`, `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`, `careers-industry-core/inc/accounts/core.php#cic_is_senior`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`

### `cic_grad_year, cic_major`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report`

### `cic_invite_org`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`

### `cic_invited_by`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`

### `cic_last_signin`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`

### `cic_link_<purpose>`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_link_use`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_link_make`, `careers-industry-core/inc/accounts/external.php#cic_link_use`

### `cic_link_pemail`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`

### `cic_link_verify`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`

### `cic_link_welcome`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_major`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/core.php#cic_user_major_label`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`

### `cic_major, cic_grad_year, cic_share`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_major, cic_major_other, cic_grad_year, cic_title`

- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `cic_major_other`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_user_major_label`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `cic_onboarded`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`

### `cic_org`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_org_members`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_user_org`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_link`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`

### `cic_org, cic_expo_no_invites`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`

### `cic_org_name`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_pemail_ok`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`, `careers-industry-core/inc/accounts/convert.php#cic_seniors`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`

### `cic_perm_over`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`, `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`, `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Written by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `cic_personal_email`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_photo`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/alumni.php#cic_photo`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`

### `cic_prev_role`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `cic_prev_role, cic_req_role`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`, `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`

### `cic_profile`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`, `careers-industry-core/inc/accounts/convert.php#cic_seniors`, `careers-industry-core/inc/accounts/core.php#cic_profile`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_profile, cic_files, cic_photo, cic_emp_req, cic_saved, cic_apps, cic_expo_no_invites`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_profile, cic_files, cic_share, cic_org`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report`

### `cic_public`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`

### `cic_req_role`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_req_role, cic_alum_program, cic_alum_year, cic_title, cic_org_name, cic_personal_email, cic_grad_year`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`

### `cic_req_role, cic_approved_at, cic_onboarded, cic_converted`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report`

### `cic_req_role, cic_personal_email, cic_invite_org, cic_invited_by, cic_org_name`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_queue_external`

### `cic_req_role, cic_status`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `cic_saved`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`

### `cic_senior_mailed`

- Read by: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
- Written by: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`

### `cic_share`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/directory.php#cic_student_shares`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_status`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_users`, `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_user_status`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`, `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `cic_status, cic_prev_role, cic_req_role, cic_emp_req`

- Read by: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`

### `cic_student_terms`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`, `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `cic_title`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

### `every `cic_` key`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `first_name`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`, `careers-industry/inc/chrome.php#ci_account_button`

### `first_name, last_name`

- Written by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `session_tokens`

- Read by: `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`

### `shibboleth_account`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`

### `the `cic_` keys of CIC_PRIV_LABELS`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_capabilities`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`, `careers-industry-core/inc/accounts/core.php#cic_user_kind`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/admin-menu.php#cic_content_page`, `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`, `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`, `careers-industry-core/inc/admin-menu.php#cic_hub`, `careers-industry-core/inc/advising.php#cic_adv_can_book`, `careers-industry-core/inc/contact.php#cic_inquiry_allowed`, `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`, `careers-industry/inc/snapshot.php#ci_snapshot_can`, `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
