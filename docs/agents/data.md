# Data

The tables, options, meta, transients, files, request fields and other data the documented functions read and write, from the facts. By kind, then name. Only functions with facts are here (see README.md).

## cookie

### `PostHog's cookie`

- Read by: `careers-industry/assets/js/analytics.js#loaded`

### `WordPress auth cookies`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`

### `cic_lc`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_lc_end`, `careers-industry-core/inc/accounts/external.php#cic_lc_put`

### `ph_<project API key>_posthog`

- Read by: `careers-industry-core/inc/analytics.php#cic_analytics_cookie_id`, `careers-industry-core/inc/analytics.php#cic_analytics_who`

### `ph_phc_e2etest_posthog`

- Written by: `tests/e2e/specs/50-analytics.spec.js#visitor`

### `wordpress_*`

- Read by: `tests/e2e/helpers.js#saveLogin`
- Written by: `tests/e2e/helpers.js#formLogin`, `tests/e2e/helpers.js#login`, `tests/e2e/specs/38-career-interests.spec.js#signInAs`

### `wordpress_logged_in_*`

- Read by: `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`

### `wp-postpass_`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_password_shown`

## dom

### `#<id> .wp-submenu a`

- Read by: `tests/e2e/specs/06-admin.spec.js#sub`

### `#ac-attn`

- Read by: `tests/e2e/specs/60-account-overview.spec.js#openOverview`

### `#ac-body`

- Written by: `careers-industry/assets/js/account.js#loadAdmin`, `careers-industry/assets/js/account.js#renderTab`

### `#ac-body inputs, textareas and selects`

- Read by: `careers-industry/assets/js/account.js#unsaved`

### `#ac-ci`

- Written by: `careers-industry/assets/js/account.js#ciRedraw`

### `#ac-modal`

- Written by: `careers-industry/assets/js/account.js#closeModal`

### `#ac-modal [role=dialog], #pal .box, #drawer-panel`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.trapTab`

### `#adminmenu li.wp-has-current-submenu .wp-submenu li.current a`

- Read by: `tests/e2e/specs/06-admin.spec.js#current`

### `#app-<id>`

- Written by: `careers-industry/assets/js/account.js#renderTab`

### `#ax-dir`

- Written by: `careers-industry/assets/js/account.js#drawDir`

### `#ax-dir .ac-item`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#item`

### `#ax-job`

- Read by: `tests/e2e/specs/40-job-pay.spec.js#openForm`

### `#ax-m-body`

- Written by: `careers-industry/assets/js/account.js#modalBody`

### `#ax-partner`

- Read by: `careers-industry/assets/js/account.js#siRender`
- Written by: `careers-industry/assets/js/account.js#siRender`

### `#bf-format`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `#bk-form`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `#bk-formats`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `#bk-times`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.advType`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `#bk-topics`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `#cd-d, #cd-h, #cd-m, #cd-s`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`

### `#ci-snap-msg, tr[data-id] .st`

- Written by: `careers-industry/inc/snapshot.php#ci_snapshots_page`

### `#ci-snap-stale, #ci-snap-all, #ci-snap-msg, tr[data-id] .st`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshots_page`

### `#ci-tour`

- Read by: `careers-industry/assets/js/tour.js#busy`
- Written by: `careers-industry/assets/js/tour.js#drawPanel`, `careers-industry/assets/js/tour.js#place`, `careers-industry/assets/js/tour.js#removePanel`

### `#ci-tour .ci-tour-acts`

- Read by: `tests/e2e/specs/07-accessibility.spec.js#dur`

### `#ci-tour and .ci-tour-resume`

- Read by: `careers-industry/assets/js/tour.js#pad`

### `#ci-tour and the target`

- Read by: `tests/e2e/specs/62-site-tour.spec.js#aboveSheet`, `tests/e2e/specs/62-site-tour.spec.js#overlaps`

### `#ci-tour-n, #ci-tour-h, #ci-tour-t, #ci-tour`

- Read by: `tests/e2e/specs/62-site-tour.spec.js#walkAll`

### `#ci-tour-n, #ci-tour-h, #ci-tour-t, .ci-tour-acts`

- Written by: `careers-industry/assets/js/tour.js#fill`

### `#ci-tour-n, #ci-tour-h, .ci-tour-on, #ci-tour`

- Read by: `tests/e2e/specs/07-accessibility.spec.js#stop`, `tests/e2e/specs/62-site-tour.spec.js#onStop`

### `#cic-ev-date`

- Read by: `tests/e2e/specs/33-site-events.spec.js#newEventEditor`, `tests/e2e/specs/34-event-sign-ups.spec.js#openDetails`, `tests/e2e/specs/35-review-events-on-events.spec.js#detailsBox`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`

### `#cic-pathway_gd`

- Written by: `tests/e2e/specs/37-pathways.spec.js#save`

### `#cic-rel-bars`

- Written by: `careers-industry-core/assets/relationships.js#drawBars`

### `#cic-rel-bulk`

- Written by: `careers-industry-core/assets/relationships-bulk.js#sync`

### `#cic-rel-bulk (hidden), #cic-rel-pick-all, #cic-rel-bulk-n and its live region, #cic-rel-bulk-every, the rows' .cic-rel__pick`

- Written by: `careers-industry-core/assets/relationships-bulk.js#update`

### `#cic-rel-bulk-action, #cic-rel-bulk-value`

- Read by: `careers-industry-core/assets/relationships-bulk.js#apply`, `careers-industry-core/assets/relationships-bulk.js#field`, `careers-industry-core/assets/relationships-bulk.js#sync`

### `#cic-rel-bulk-msg (role=alert)`

- Written by: `careers-industry-core/assets/relationships-bulk.js#say`

### `#cic-rel-count`

- Read by: `tests/e2e/specs/41-relationships.spec.js#listRow`, `tests/e2e/specs/42-contacts.spec.js#openContacts`, `tests/e2e/specs/43-relationships-page.spec.js#openPage`, `tests/e2e/specs/43-relationships-page.spec.js#search`
- Written by: `careers-industry-core/assets/relationships-people.js#draw`, `careers-industry-core/assets/relationships-people.js#show`

### `#cic-rel-count text (role=status, announced; set only when the words change) and #cic-rel-list (not announced)`

- Written by: `careers-industry-core/assets/relationships.js#render`

### `#cic-rel-feed-url`

- Read by: `tests/e2e/specs/45-staff-tasks.spec.js#feedLink`

### `#cic-rel-knowledge`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#frame`

### `#cic-rel-kp-count and #cic-rel-kp-list`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#drawList`

### `#cic-rel-kp-home and #cic-rel-kp-view`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#view`

### `#cic-rel-kp-main`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#openForm`, `careers-industry-core/assets/relationships-knowledge.js#openPage`

### `#cic-rel-kp-status`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#say`

### `#cic-rel-list`

- Read by: `tests/e2e/specs/47-people-known.spec.js#axeOk`, `tests/e2e/specs/47-people-known.spec.js#buttonNames`
- Written by: `careers-industry-core/assets/relationships-people.js#draw`, `careers-industry-core/assets/relationships-people.js#show`

### `#cic-rel-list .cic-rel__name`

- Read by: `tests/e2e/specs/43-relationships-page.spec.js#listed`

### `#cic-rel-list and the count line "Something went wrong. Reload the page and try again."`

- Written by: `careers-industry-core/assets/relationships.js#R.load`

### `#cic-rel-list button, summary`

- Read by: `tests/e2e/specs/47-people-known.spec.js#targetsOk`

### `#cic-rel-notice (aria-live=polite), its Undo button and the focus`

- Written by: `careers-industry-core/assets/relationships-bulk.js#notice`

### `#cic-rel-p-scroll`

- Written by: `careers-industry-core/assets/relationships-panel.js#drawBody`, `careers-industry-core/assets/relationships-panel.js#sorry`

### `#cic-rel-p-status`

- Written by: `careers-industry-core/assets/relationships-panel.js#say`

### `#cic-rel-panel`

- Read by: `careers-industry-core/assets/relationships-bulk.js#panelOpen`

### `#cic-rel-panel and #cic-rel-scrim hidden`

- Written by: `careers-industry-core/assets/relationships-panel.js#close`

### `#cic-rel-panel and #cic-rel-scrim shown`

- Written by: `careers-industry-core/assets/relationships-panel.js#open`

### `#cic-rel-panel and its heading`

- Read by: `tests/e2e/specs/45-staff-tasks.spec.js#openPanel`

### `#cic-rel-q`

- Written by: `tests/e2e/specs/43-relationships-page.spec.js#search`

### `#cic-rel-saved`

- Written by: `careers-industry-core/assets/relationships-saved.js#frame`

### `#cic-rel-saved button`

- Read by: `tests/e2e/specs/48-saved-jobs.spec.js#small`

### `#cic-rel-sj-count text and #cic-rel-sj-list`

- Written by: `careers-industry-core/assets/relationships-saved.js#draw`

### `#cic_event_details`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#unlink`

### `#confirm`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`

### `#drawer`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.closeDrawer`, `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`

### `#drawer-panel`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`

### `#elig-result`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`

### `#ev-list`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`

### `#ev-list article.ev`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#onAll`

### `#expo-attend-email`

- Written by: `tests/e2e/specs/26-expo-attendees.spec.js#add`

### `#expo-date`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#moveExpo`
- Written by: `tests/e2e/specs/35-review-events-on-events.spec.js#moveExpo`

### `#expo-early-from and #expo-early-to`

- Written by: `tests/e2e/specs/31-expo-return.spec.js#setEarly`

### `#expo-entries tbody tr`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#row`

### `#expo-entries tr[data-kind="item"]`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#itemEntry`

### `#expo-find value`

- Read by: `careers-industry-core/assets/admin.js#run`

### `#expo-panel-pick optgroup`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#groups`

### `#expo-pitch-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepPitch`

### `#expo-pitch-form [name=…]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepPitch.v`

### `#expo-pitch-list tbody tr`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#pitchRow`

### `#expo-reg-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepDraft`

### `#expo-regs tbody tr`

- Read by: `tests/e2e/specs/24-expo-registrations.spec.js#acme`

### `#expo-returns`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#send`

### `#expo-returns [data-grp] label.cic-ret__who`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#names`

### `#expo-survey-questions tr`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#q`

### `#expo-sv-form`

- Read by: `careers-industry/assets/js/sections/expo-live.js#keepSurvey`

### `#f-<id>`

- Read by: `careers-industry/assets/js/account.js#val`

### `#f-confirm`

- Written by: `careers-industry/assets/js/account.js#openDelete`

### `#fair-panel`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`

### `#fair-tabs [role=tab]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`

### `#feed-status`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`

### `#ff-<key> or [data-err="<key>"] in the form`

- Read by: `careers-industry/assets/js/account.js#showBad`

### `#hj-k`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`

### `#hj-list`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`

### `#hj-n`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`

### `#home-chips`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`

### `#home-find`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`, `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.step`

### `#job-count`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `#job-count-l`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `#job-list`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~3`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `#job-pager`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `#login_error`

- Read by: `tests/e2e/helpers.js#formLogin`, `tests/e2e/specs/38-career-interests.spec.js#signInAs`

### `#menu-btn`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `#message`

- Read by: `tests/e2e/specs/37-pathways.spec.js#save`

### `#nav .ng`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`, `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `#nav a`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `#pal`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.closePal`, `careers-industry/assets/js/site.js#window.CI_SITE.openPal`

### `#pal-list`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `#pal-list [data-pi]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.markPal`

### `#pal-q`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.markPal`, `careers-industry/assets/js/site.js#window.CI_SITE.openPal`

### `#pd-page`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`

### `#pd-page .mk, #pd-page .hl`

- Written by: `tools/guide-capture.js#measure`

### `#pd-page .pin`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`, `tools/guide-capture.js#measure`

### `#pd-page .rd-sec`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`, `tools/guide-capture.js#measure`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`

### `#pd-page style.transform`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`

### `#pg`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`

### `#pg --rgtop`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`

### `#pg .rg-step, #pg-top, #pg-stage`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`

### `#pg-count, #pg-bar, #pg-steps`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`

### `#pnum`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`

### `#progress`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`

### `#pw-count`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `#pw-empty`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `#pw-pick`

- Written by: `careers-industry/assets/js/sections/pathways.js#pickSync`

### `#pw-q`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `#pwhen`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`

### `#rail`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`

### `#rd-b1 .b1t`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`

### `#rd-page .rd-sec`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`

### `#rd-page style.transform`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`

### `#rev-book`

- Read by: `careers-industry/assets/js/sections/review-event.js#keepDraft`

### `#rev-box`

- Written by: `careers-industry/assets/js/sections/review-event.js#draw`, `careers-industry/assets/js/sections/review-event.js#load`

### `#rev-box .rev-err`

- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `#rev-box .rev-slots input:checked`

- Read by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `#rev-box form[id]`

- Read by: `careers-industry/assets/js/sections/review-event.js#formState`
- Written by: `careers-industry/assets/js/sections/review-event.js#putFormState`

### `#rev-form`

- Read by: `careers-industry/assets/js/sections/review-event.js#q`

### `#rev-grid tbody tr td[data-label]`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#cell`

### `#rev-reviewers tbody tr`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#row`

### `#rev-survey`

- Written by: `careers-industry/assets/js/sections/review-event.js#svDraw`

### `#rg --rgtop`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`

### `#rg .rg-step, #rg-top, #rg-stage`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`

### `#rg-count, #rg-bar, #rg-steps`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`

### `#saved-n`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `#scroller`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupScroller`

### `#sec-<name>, or the section in `ANCHORS``

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`

### `#slot-sum`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`

### `#sp-count`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

### `#sp-grid`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

### `#steps .step`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`

### `#steps-line`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`

### `#theme-btn`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`

### `#toast`

- Read by: `careers-industry/assets/js/account.js#toast`
- Written by: `careers-industry/assets/js/account.js#toast`, `careers-industry/assets/js/site.js#window.CI_SITE.toast`, `careers-industry/assets/js/tour.js#decline`

### `#toplevel_page_cic-orgs .wp-submenu a`

- Read by: `tests/e2e/specs/43-relationships-page.spec.js#menu`

### `#ts-<id>`

- Read by: `careers-industry/assets/js/account.js#tsMount`
- Written by: `careers-industry/assets/js/account.js#tsMount.go`

### `#user_login, #user_pass`

- Read by: `tests/e2e/helpers.js#formLogin`
- Written by: `tests/e2e/helpers.js#formLogin`, `tests/e2e/specs/38-career-interests.spec.js#signInAs`, `tests/e2e/specs/56-coming-soon.spec.js#sendLoginForm`

### `#user_login, #user_pass, #login_error`

- Read by: `tests/e2e/specs/56-coming-soon.spec.js#sendLoginForm`

### `#view`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`, `careers-industry/assets/js/tour.js#view`, `tests/e2e/specs/15-convert.spec.js#layout`
- Written by: `careers-industry/assets/js/account.js#loadAccount`, `careers-industry/assets/js/account.js#renderAccount`, `careers-industry/assets/js/account.js#renderAgree`, `careers-industry/assets/js/account.js#renderBlocked`, `careers-industry/assets/js/account.js#renderInterestsAsk`, `careers-industry/assets/js/account.js#renderJoin`, `careers-industry/assets/js/account.js#renderSetup`, `careers-industry/assets/js/account.js#renderSignin`, `careers-industry/assets/js/account.js#renderWaiting`, `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `#view .ev-list article.ev`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#onType`

### `#view .ev-others li a`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#othersOf`

### `#view a[href*="/events/portfolio-reviews/"][href*="-20"]`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#firstSlug`, `tests/e2e/specs/22-portfolio-reviews.spec.js#subLinks`

### `#view article.ev`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#nightRow`, `tests/e2e/specs/34-event-sign-ups.spec.js#inList`

### `#view article.ev [data-action=ev-signup]`

- Read by: `tests/e2e/specs/33-site-events.spec.js#signUp`

### `#view h1`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#visit`

### `#view h2`

- Read by: `tests/e2e/specs/15-convert.spec.js#layout`

### `#view.ci-event [data-ev-signup]`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#mount`

### `.ac-item`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#account`

### `.ac-tabs`

- Written by: `careers-industry/assets/js/account.js#refreshTabs`

### `.ac-tabs a`

- Read by: `careers-industry/assets/js/account.js#refreshTabs`
- Written by: `careers-industry/assets/js/account.js#refreshTabs`

### `.acct-btn`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.set~2`

### `.acct-btn .ac-av, .nav-acct .ac-av`

- Written by: `careers-industry/assets/js/account.js#syncHeaderAvatar`

### `.acct-pop`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.set~2`

### `.ax-x`

- Written by: `careers-industry/assets/js/account.js#openModal`

### `.chapter`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`

### `.ci-expo-review a.wp-block-button__link`

- Read by: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `.ci-expo-review a.wp-block-button__link href`

- Written by: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `.ci-mount`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`

### `.ci-steps-live`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`

### `.ci-sw-row th, .ci-sw-row input`

- Read by: `tests/e2e/specs/09-editing.spec.js#field`

### `.ci-tour-offer`

- Written by: `careers-industry/assets/js/tour.js#dropCard`

### `.ci-tour-on`

- Read by: `tests/e2e/specs/07-accessibility.spec.js#outlineRatio`
- Written by: `careers-industry/assets/js/tour.js#unhighlight`

### `.ci-tour-on / is-fallback`

- Written by: `careers-industry/assets/js/tour.js#show`

### `.ci-tour-resume`

- Written by: `careers-industry/assets/js/tour.js#drawResume`

### `.cic-em-t a`

- Read by: `tests/e2e/specs/10-emails.spec.js#openEmail`

### `.cic-hours-text`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `.cic-jobs-table tbody td:first-child b`

- Read by: `tests/e2e/specs/53-jobs-admin.spec.js#titles`

### `.cic-rel-p__err under the field, aria-invalid and aria-describedby`

- Written by: `careers-industry-core/assets/relationships-panel.js#showErrors`

### `.cic-rel-sj__feed`

- Written by: `careers-industry-core/assets/relationships-saved.js#bars`

### `.cic-rel__bulk-val`

- Written by: `careers-industry-core/assets/relationships-bulk.js#field`

### `.cic-rel__row`

- Read by: `tests/e2e/specs/41-relationships.spec.js#listRow`, `tests/e2e/specs/42-contacts.spec.js#contactRow`

### `.cic-sv__opts hidden`

- Written by: `careers-industry-core/assets/admin.js#sync`

### `.cic-track-sum li`

- Read by: `tests/e2e/specs/54-application-tracking.spec.js#sum`

### `.cic-track-table tbody tr`

- Read by: `tests/e2e/specs/54-application-tracking.spec.js#rows`

### `.cic-trends-panel .cic-trends-bars dd`

- Read by: `tests/e2e/specs/55-trends.spec.js#bar`

### `.cic-trends-tiles li b`

- Read by: `tests/e2e/specs/55-trends.spec.js#tiles`

### `.cs-card a.btn.solid`

- Read by: `tests/e2e/specs/56-coming-soon.spec.js#signinTo`

### `.editor-header, .edit-post-header`

- Read by: `tests/e2e/specs/33-site-events.spec.js#save`, `tests/e2e/specs/34-event-sign-ups.spec.js#save`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#publish`

### `.editor-header, .edit-post-header, .editor-post-publish-panel`

- Read by: `tests/e2e/specs/33-site-events.spec.js#publish`

### `.editor-post-publish-panel`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#publish`

### `.ev-dates a`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#datesOf`

### `.expo-cd [data-at]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#tick`

### `.expo-cd [data-u]`

- Written by: `careers-industry/assets/js/sections/expo-live.js#tick`

### `.expo-menu-my hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `.expo-reg-box, .expo-pk-box, .expo-ex-box, .expo-st-box, .expo-su-box, .expo-at-box, .expo-rp-box, .expo-pg-box, .expo-my-box, .expo-pi-box, .expo-pn-box, .expo-sv-box, .expo-oo-box`

- Read by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `.field.bad, .ac-err and [data-err] in the form`

- Written by: `careers-industry/assets/js/account.js#clearBad`

### `.hdr`

- Read by: `careers-industry/assets/js/tour.js#headerBottom`

### `.ind`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.moveInd`

### `.magnetic`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`

### `.nav-tab-active`

- Read by: `tests/e2e/specs/54-application-tracking.spec.js#go`, `tests/e2e/specs/55-trends.spec.js#go`

### `.nav-tab-wrapper .nav-tab`

- Read by: `tests/e2e/helpers.js#openTab`

### `.notice-success`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#moveExpo`

### `.notice-success, .notice-error`

- Read by: `tests/e2e/specs/15-convert.spec.js#adminForm`

### `.pin`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`

### `.pin, .rd-tx, [data-ai], .mk, .hl`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear`

### `.pt-card b`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#cardNames`

### `.pw li`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `.pw, .pw-g, .pw li, .pw-ind, .pw-grid`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `.pw-n`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`

### `.pw-tick`

- Read by: `careers-industry/assets/js/sections/pathways.js#pickSync`
- Written by: `careers-industry/assets/js/sections/pathways.js#pickSync`

### `.rd-page .hl`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`

### `.rd-sec`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`

### `.rev-reviewer .rev-time`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#shown`

### `.stack .scard`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`

### `.tablenav-pages a`

- Read by: `tests/e2e/specs/33-site-events.spec.js#titles`, `tests/e2e/specs/34-event-sign-ups.spec.js#rowIn`, `tests/e2e/specs/34-event-sign-ups.spec.js#titlesIn`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#rows`

### `.ticks button`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`

### `.ts-box`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`

### `.wp-block-group.is-style-section`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#around`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`

### `.wp-block-group.is-style-section hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `.wrap`

- Read by: `tests/e2e/specs/18-layout.spec.js#content`

### `<script>`

- Written by: `tests/e2e/specs/15-convert.spec.js#axe`

### `[data-action="sp-f"]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

### `[data-action=ev-signup] with the same key and time`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`

### `[data-ci-private]`

- Read by: `careers-industry/assets/js/analytics.js#checkPrivate`

### `[data-ci-sec="contact.form"] .eyebrow`

- Read by: `tests/e2e/specs/13-features-in-blocks.spec.js#num`

### `[data-ci-sec="expo.<id>"]`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#sec`, `tests/e2e/specs/27-expo-site.spec.js#sec~2`, `tests/e2e/specs/29-expo-day.spec.js#sec`

### `[data-ci-sec="expo.menu"] a.chip`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#myLink`

### `[data-ci-sec="expo.my"] .expo-day-e`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#dayRows`

### `[data-ci-sec="expo.program"] .expo-item`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#card`

### `[data-ci-sec="expo.register"]`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `[data-ci-sec="expo.status"] .expo-line`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#open`

### `[data-ci-sec="expo.survey"] fieldset.rev-sq`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#q~2`

### `[data-ci-show]`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`, `tests/e2e/specs/27-expo-site.spec.js#shown`

### `[data-ci-tick]`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`

### `[data-cic-ret-send] text and disabled`

- Written by: `careers-industry-core/assets/admin.js#count`

### `[data-cic-survey] [data-sv="label"]`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#labels`

### `[data-cic-sv-add] and the last survey row`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#add`

### `[data-cic-sv-list] children`

- Read by: `careers-industry-core/assets/admin.js#rows`

### `[data-cic-sv-row]`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#rowOf`

### `[data-dirn]`

- Read by: `careers-industry/assets/js/account.js#dirCount`
- Written by: `careers-industry/assets/js/account.js#dirCount`

### `[data-ev-booking]`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`

### `[data-ev-signup]`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`

### `[data-kp-form]`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#values`

### `[data-kp-seg]`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#bars`

### `[data-motion]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`

### `[data-reveal]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`

### `[data-reveal], [data-count], #timeline, .timeline`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`

### `[data-seg] and [data-type] aria-pressed, button-primary and counts; #cic-rel-bars.is-idle`

- Written by: `careers-industry-core/assets/relationships.js#syncBars`

### `[data-sv="label"] value`

- Read by: `careers-industry-core/assets/admin.js#names`

### `[data-sv="type"]`

- Read by: `careers-industry-core/assets/admin.js#sync`

### `[name="cic_org_level"], [name="cic_org_listed"], [name="cic_org_strip"], [name="cic_org_ticks[]"], #publish, #save-post`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#staffSet`

### `[name="cic_org_listed"], #publish, #save-post`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#staffList`

### `[name="cic_pub[site]"], #publish, #save-post`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#save`

### ``[data-k]` on the step's pages in the canvas`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rolesHere`

### `a`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#signInLink`

### `a .spinner after the button pressed; aria-disabled on it and Apply; aria-busy on its area`

- Written by: `careers-industry-core/assets/relationships-bulk.js#busy`

### `a <script> in <head>`

- Written by: `careers-industry/assets/js/editor.js#loadGuideEditor`

### `a copy of the box`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.clean`

### `a detached copy of the block`

- Written by: `careers-industry/assets/js/guide-editor.js#snapshot.swap`

### `a form field`

- Read by: `careers-industry/assets/js/sections/review-event.js#fieldKey`

### `a hidden a[download]`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `a hidden element in the canvas's body`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`

### `a hidden toolbar in the overlay layer`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.bar`

### `a new button`

- Written by: `careers-industry/assets/js/editor.js#RichText.b`

### `a new element`

- Written by: `careers-industry/assets/js/field-editor.js#el`

### `a scratch `div``

- Written by: `careers-industry/assets/js/guide-editor.js#cleanInline.walk`

### `a script tag`

- Written by: `tests/e2e/specs/30-expo-after.spec.js#axe`

### `a script tag holding axe-core`

- Written by: `tests/e2e/specs/29-expo-day.spec.js#axe`

### `a toolbar button`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`

### `a[href^="#"]`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`

### `aria-disabled`

- Read by: `careers-industry/assets/js/tour.js#button`

### `aria-label of [data-cic-sv-up], [data-cic-sv-down], [data-cic-sv-del]`

- Written by: `careers-industry-core/assets/admin.js#names`

### `body`

- Read by: `tests/e2e/specs/07-admin-look.spec.js#bg`
- Written by: `careers-industry/assets/js/account.js#closeModal`, `careers-industry/assets/js/account.js#openDelete`, `careers-industry/assets/js/account.js#openModal`, `careers-industry/assets/js/site.js#window.CI_SITE.burst`, `careers-industry/assets/js/site.js#window.CI_SITE.closeDrawer`, `careers-industry/assets/js/site.js#window.CI_SITE.closePal`, `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`, `careers-industry/assets/js/site.js#window.CI_SITE.openPal`

### `box.ciHtml`

- Read by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `button named "Meta Boxes"`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#openDetails`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`

### `button[data-action=ev-aud][data-v="<v>"]`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#chip`

### `checkbox named exactly `name``

- Read by: `tests/e2e/specs/38-career-interests.spec.js#tick`

### `children`

- Read by: `tools/guide-capture.js#measure.walk`

### `data-it`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.listOf`

### `data-q on each card`

- Read by: `careers-industry/assets/js/editor.js#FieldsPanel`

### `data-theme on <html>`

- Written by: `careers-industry/assets/js/block-options.js#apply`

### `disabled of [data-cic-sv-up] and [data-cic-sv-down]`

- Written by: `careers-industry-core/assets/admin.js#edges`

### `document.activeElement`

- Read by: `careers-industry-core/assets/relationships-bulk.js#settle`, `careers-industry/assets/js/account.js#openDelete`, `careers-industry/assets/js/account.js#openModal`, `careers-industry/assets/js/sections/expo-live.js#focusOf`

### `document.documentElement.style.scrollPaddingBottom`

- Read by: `tests/e2e/specs/62-site-tour.spec.js#padding`
- Written by: `careers-industry/assets/js/tour.js#pad`

### `document.getAnimations()`

- Read by: `tests/e2e/helpers.js#watchQuiet.quiet`

### `document.scripts`

- Read by: `tests/e2e/specs/01-public.spec.js#scripts`

### `each box's innerHTML and hidden`

- Written by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

### `each frame's element`

- Written by: `tools/guide-capture.js#measure.walk`

### `element and preview positions`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.rel`

### `focus`

- Written by: `careers-industry/assets/js/sections/expo-live.js#sendPitch`, `careers-industry/assets/js/sections/expo-live.js#sendSurvey`, `careers-industry/assets/js/tour.js#exit`, `careers-industry/assets/js/tour.js#landed`

### `focus and caret`

- Written by: `careers-industry/assets/js/sections/expo-live.js#focusBack`

### `form.cic-sub`

- Read by: `tests/e2e/specs/40-job-pay.spec.js#queued`

### `getComputedStyle`

- Read by: `tools/guide-capture.js#measure.plainBox`

### `guide lines `.ge-g` in the canvas's layer`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.guides`

### `h1, meta[name=robots], script`

- Read by: `tests/e2e/specs/56-coming-soon.spec.js#isSoonPage`

### `h2`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#staffSees`

### `h2.cic-rel__h + ul .cic-rel__name`

- Read by: `tests/e2e/specs/43-relationships-page.spec.js#namesUnder`

### `h2.title`

- Read by: `tests/e2e/specs/10-emails.spec.js#openEmail`

### `heading "Your sign-ups"`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#account`

### `hidden on each card`

- Written by: `careers-industry/assets/js/editor.js#FieldsPanel`

### `html`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme`

### `html[data-theme]`

- Read by: `careers-industry/assets/js/account.js#tsMount.go`, `careers-industry/assets/js/site.js#window.CI_SITE.effTheme`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE`, `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`

### `iframe[name="editor-canvas"]`

- Read by: `careers-industry/assets/js/block-options.js#apply`

### `input, textarea, select, button, a`

- Read by: `careers-industry/assets/js/sections/expo-live.js#focusBack`

### `input[data-sv="label"]`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#labels`

### `input[name="cic_acct[live]"]`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#setLive`

### `input[name="cic_adv[hours][n]"]`

- Read by: `tests/e2e/specs/11-admin-workflow.spec.js#day`

### `input[name="q"] value`

- Written by: `careers-industry-core/assets/admin.js#run`

### `input[name="u[]"]:checked`

- Read by: `careers-industry-core/assets/admin.js#count`

### `input[name=<kind>]:checked in the form`

- Read by: `careers-industry/assets/js/account.js#ciAskPicked.ids`

### `input[name=_wpnonce]`

- Read by: `tests/e2e/specs/24-expo-registrations.spec.js#nonce`

### `is-inset`

- Written by: `careers-industry/assets/js/tour.js#inset`

### `is-moving`

- Written by: `careers-industry/assets/js/tour.js#moving`

### `lastFocus`

- Written by: `careers-industry/assets/js/account.js#closeModal`

### `link#ci-tour-css`

- Written by: `careers-industry/assets/js/tour.js#css`

### `link[rel=canonical], link[rel=shortlink], meta[name=description], meta[name=robots]`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#shape`

### `main`

- Read by: `tests/e2e/specs/15-convert.spec.js#axe`, `tests/e2e/specs/27-expo-site.spec.js#axe`, `tests/e2e/specs/29-expo-day.spec.js#axe`, `tests/e2e/specs/30-expo-after.spec.js#axe`

### `main section.pp-part`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#part`

### `meta[name=description]`

- Read by: `tests/e2e/specs/09-editing.spec.js#desc`

### `p.ax-formerr`

- Written by: `careers-industry/assets/js/account.js#siErr`

### `script#cf-ts`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`

### `script[src$="/static/array.js"]`

- Written by: `careers-industry/assets/js/analytics.js#ph.init`

### `script[src]`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#shape`

### `select[name="over[directory]"]`

- Written by: `tests/e2e/specs/26-expo-attendees.spec.js#setDir`

### `select[name=pay]`

- Written by: `tests/e2e/specs/24-expo-registrations.spec.js#pay`

### `span.particle`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.burst.anim.onfinish`

### `span.rd-tx`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`

### `svg.pd-art:not(.pd-sketch)`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgFit`

### `svg.pd-art[preserveAspectRatio]`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgFit`

### `table.cic-people tbody tr .description`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#staffSees`

### `table.widefat tbody tr`

- Read by: `tests/e2e/specs/33-site-events.spec.js#rows`, `tests/e2e/specs/34-event-sign-ups.spec.js#rowIn`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#rows`

### `table.widefat tbody tr td:nth-child(2) strong`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#titlesIn`

### `table.widefat tbody tr td:nth-child(5)`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#count`

### `tag name and class`

- Read by: `tools/guide-capture.js#measure.kind`

### `td:first-child`

- Read by: `tests/e2e/specs/54-application-tracking.spec.js#row`

### `td:nth-child(2) strong`

- Read by: `tests/e2e/specs/33-site-events.spec.js#titles`

### `td:nth-child(5) a`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#staffSees`

### `textContent`

- Read by: `tools/guide-capture.js#measure.sig`

### `textarea`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText.fb`

### `the "Meta Boxes" button`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#detailsBox`

### `the Import and export tab`

- Read by: `tests/e2e/specs/44-relationships-import.spec.js#openIo`

### `the Repeats select`

- Read by: `careers-industry-core/assets/relationships-panel.js#relTaskRepeat`

### `the Wording panel's box`

- Written by: `careers-industry/assets/js/editor.js#FieldsCards.redraw`

### `the Wording panel's cards`

- Written by: `careers-industry/assets/js/editor.js#FieldsCards`

### `the block being edited`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`

### `the blocks of a page built from blocks`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`

### `the box's HTML`

- Written by: `careers-industry/assets/js/editor.js#RichText`, `careers-industry/assets/js/editor.js#RichText.cmd`

### `the box's innerHTML`

- Written by: `careers-industry/assets/js/editor.js#useLive`

### `the box's text`

- Written by: `careers-industry/assets/js/editor.js#EditableText`

### `the box's text or HTML`

- Read by: `careers-industry/assets/js/editor.js#readBack`

### `the bullet toolbar`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`

### `the button`

- Written by: `careers-industry/assets/js/account.js#busy`, `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`

### `the button named exactly "Move"`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#moveButton`

### `the button off and the row busy while the request is out`

- Written by: `careers-industry-core/assets/relationships-saved.js#add`

### `the button's aria-expanded and its box's hidden`

- Written by: `careers-industry-core/assets/relationships-saved.js#toggle`

### `the canvas and thumbnail iframes`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

### `the canvas iframe's document`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

### `the canvas's layer `#ly``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`

### `the chosen file`

- Read by: `careers-industry-core/assets/relationships-import.js#bytes`

### `the chosen file, kind and Overwrite`

- Read by: `careers-industry-core/assets/relationships-import.js#preview`

### `the clicked button`

- Written by: `tests/e2e/specs/28-expo-program.spec.js#submit`

### `the dragged blocks' inline styles and their boxes`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.place`

### `the drawn block and its parents up to the page section`

- Read by: `careers-industry/assets/js/guide-editor.js#snapshot`

### `the drawn box`

- Read by: `careers-industry/assets/js/editor.js#process`
- Written by: `careers-industry/assets/js/editor.js#process`

### `the edited block's HTML`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`

### `the element`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.countTo`, `careers-industry/assets/js/site.js#window.CI_SITE.countTo.f`, `careers-industry/assets/js/site.js#window.CI_SITE.fire`

### `the element given`

- Read by: `careers-industry/assets/js/guide-editor.js#sig`

### `the element's and `#wrap`'s rectangles`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rel`

### `the element's bounding box`

- Read by: `tests/e2e/specs/18-layout.spec.js#box`

### `the element's position and the window's scrollY`

- Read by: `tests/e2e/specs/21-motion.spec.js#scrollTo`

### `the element's text`

- Read by: `tests/e2e/specs/18-layout.spec.js#textCentre`

### `the employer's row, and the focus on its status line`

- Written by: `careers-industry-core/assets/relationships-saved.js#redrawRow`

### `the entry toolbar and the entry's outline`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`

### `the example drawn into a `<template>``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`

### `the example's sections`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.here`

### `the field`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.bad`

### `the field's box`

- Written by: `careers-industry/assets/js/sections/review-event.js#badField`

### `the fields it builds`

- Written by: `careers-industry/assets/js/field-editor.js#editor`

### `the first box or choice in the card`

- Written by: `careers-industry/assets/js/account.js#siRender`

### `the focus`

- Written by: `careers-industry-core/assets/relationships-bulk.js#back`

### `the form's Role, Best for, Kind of job, Location, Region and Where students apply fields`

- Read by: `tests/e2e/specs/40-job-pay.spec.js#fillJob`

### `the form's fields`

- Written by: `careers-industry/assets/js/account.js#markSaved`

### `the ghost pin`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`

### `the ghost pin in the overlay layer`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.dmove`

### `the group`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.set`

### `the hidden state of #cic-rel-body, #cic-rel-io, #cic-rel-tasks, #cic-rel-plans, #cic-rel-saved and #cic-rel-knowledge`

- Written by: `careers-industry-core/assets/relationships.js#showTab`

### `the kind select and the file input`

- Written by: `tests/e2e/specs/44-relationships-import.spec.js#chooseFile`

### `the last survey row`

- Written by: `tests/e2e/specs/30-expo-after.spec.js#add`

### `the matching fields`

- Written by: `careers-industry/assets/js/account.js#showBad`

### `the menu group`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.openGroup`

### `the page section's computed padding`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.targets`

### `the page shown`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`

### `the page shown (`R.current.sec`)`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`

### `the page shown and its blocks' rectangles`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.measure`

### `the page shown, its padding and its children's rectangles`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`

### `the panel's form fields`

- Read by: `careers-industry-core/assets/relationships-panel.js#typed`

### `the pressed button`

- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `the preview iframe's document`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow`

### `the preview's selection`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.richHost`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.selInfo`

### `the repeat box's hidden and the unit text`

- Written by: `careers-industry-core/assets/relationships-panel.js#relTaskRepeat`

### `the root given, or the document`

- Read by: `careers-industry/assets/js/account.js#$`, `careers-industry/assets/js/account.js#$$`

### `the row's status line`

- Written by: `careers-industry-core/assets/relationships-people.js#act`

### `the section and tagged part under the pointer`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`

### `the section's boxes`

- Written by: `careers-industry/assets/js/editor.js#SectionEdit`

### `the section's class `on``

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.lit`

### `the selected wording`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.fmt`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi.apply`

### `the selection`

- Written by: `careers-industry/assets/js/editor.js#RichText.apply`, `careers-industry/assets/js/editor.js#useLive.key`

### `the selection and focus`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.key`

### `the selection bar`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi.apply`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`

### `the selector given`

- Read by: `careers-industry/assets/js/tour.js#waitFor`

### `the snapshot iframe`

- Written by: `careers-industry/assets/js/editor.js#done`

### `the step's box and its side-panel box`

- Written by: `careers-industry/assets/js/editor.js#StepEdit`

### `the step's side-panel box`

- Written by: `careers-industry/assets/js/editor.js#StepEdit.build`

### `the tag beside the pointer`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.mv`

### `the task form's controls`

- Read by: `careers-industry-core/assets/relationships-panel.js#relTaskBody`

### `the thumbnail iframe's `#tv``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`

### `the whole page`

- Read by: `tests/e2e/specs/07-accessibility.spec.js#axe`, `tests/e2e/specs/07-accessibility.spec.js#axe~2`

### `the width of the example's column`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.r.fit`

### `tr`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#convert`

### `tr[data-find]`

- Read by: `careers-industry-core/assets/admin.js#run`, `tests/e2e/specs/30-expo-after.spec.js#findRow`

### `tr[data-find] hidden`

- Written by: `careers-industry-core/assets/admin.js#run`

### `whether the focus is in the box`

- Read by: `careers-industry/assets/js/editor.js#FieldsCards`

### `window scroll position`

- Written by: `tests/e2e/specs/29-expo-day.spec.js#axe`

### `window scroll position and a script tag`

- Written by: `tests/e2e/specs/27-expo-site.spec.js#axe`

### `window.CI.site.pathways`

- Read by: `tests/e2e/specs/37-pathways.spec.js#pageGroups`, `tests/e2e/specs/52-pathways-admin.spec.js#publicPage`

### `window.wp.data`

- Read by: `tests/e2e/specs/33-site-events.spec.js#newEventEditor`, `tests/e2e/specs/33-site-events.spec.js#publish`, `tests/e2e/specs/33-site-events.spec.js#save`, `tests/e2e/specs/35-review-events-on-events.spec.js#detailsBox`

### `zoom on the example`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.r.fit`

## env

### `CLOUDFLARE_ACCOUNT_ID`

- Read by: `.github/workflows/docs.yml#jobs.deploy`

### `CLOUDFLARE_API_TOKEN`

- Read by: `.github/workflows/docs.yml#jobs.deploy`

### `COMPOSE_PROJECT_NAME`

- Written by: `tests/e2e/sites.sh#site`

### `E2E_PORT`

- Read by: `tests/e2e/sites.sh#setup`, `tests/e2e/sites.sh#specs`
- Written by: `tests/e2e/sites.sh#site`

### `GH_TOKEN`

- Read by: `.github/workflows/release.yml#jobs.plan`, `.github/workflows/release.yml#jobs.release`

### `HEAD_REF`

- Read by: `.github/workflows/docs.yml#jobs.deploy`

### `PAGES_HOST`

- Read by: `.github/workflows/docs.yml#jobs.deploy`

### `PLAYWRIGHT`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `TREE`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`, `.github/workflows/e2e.yml#jobs.e2e`

### `WP_IMAGE`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`

## file

### `$file`

- Read by: `dev/checks.php#fn_body`, `dev/checks.php#fn_calls`, `dev/checks.php#lift`

### `.htaccess`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `.phpcs.xml.dist`

- Read by: `.github/workflows/ci.yml#jobs.phpcs`

### `/var/www/html/wp-content/debug.log`

- Read by: `tests/e2e/sites.sh#logs`

### `<candidate>/cic-private`

- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `<folder>/.cic-private`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`

### `<path>`

- Read by: `tests/e2e/specs/40-copy-migration.spec.js#json`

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

### `SHA256SUMS`

- Written by: `.github/workflows/release.yml#jobs.release`

### `VERSION`

- Read by: `.github/workflows/release.yml#jobs.plan`, `.github/workflows/release.yml#jobs.release`

### `a temporary zip`

- Written by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`, `careers-industry/inc/updater.php#CI_GitHub_Updater::download`

### `careers-industry`

- Read by: `dev/wp_shim.php#get_template_directory`

### `careers-industry-core/careers-industry-core.php`

- Read by: `.github/workflows/ci.yml#jobs.site`
- Written by: `.github/workflows/release.yml#jobs.release`

### `careers-industry-core/data/pathways.json`

- Read by: `careers-industry-core/inc/seed.php#cic_seed_data`

### `careers-industry-core/inc/updater.php`

- Read by: `.github/workflows/ci.yml#jobs.site`

### `careers-industry.zip`

- Written by: `.github/workflows/release.yml#jobs.release`

### `careers-industry/**/*.php`

- Read by: `.github/workflows/ci.yml#jobs.php`, `.github/workflows/ci.yml#jobs.phpcs`

### `careers-industry/<rel>`

- Read by: `careers-industry/inc/setup.php#ci_asset`

### `careers-industry/assets/**/*.min.js`

- Written by: `.github/workflows/ci.yml#jobs.site`, `.github/workflows/e2e-suite.yml#jobs.shards`

### `careers-industry/assets/css/tokens.css`

- Read by: `careers-industry/inc/setup.php#ci_tokens_css`

### `careers-industry/assets/data/pg-examples.json`

- Read by: `careers-industry/inc/guide-layout.php#ci_pg_words`

### `careers-industry/assets/data/pg-layout-*.json`

- Read by: `.github/workflows/ci.yml#jobs.site`, `careers-industry/inc/guide-layout.php#ci_gl_front`

### `careers-industry/assets/data/pg-layout-<type>.json`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_default`

### `careers-industry/assets/fonts/InterTight-Variable.woff2`

- Read by: `careers-industry/inc/setup.php#ci_has_local_inter`, `careers-industry/inc/setup.php#ci_local_inter_css`

### `careers-industry/assets/js/**/*.js`

- Read by: `.github/workflows/ci.yml#jobs.site`

### `careers-industry/assets/lockup-inner.svg`

- Read by: `careers-industry/inc/chrome.php#ci_lockup`

### `careers-industry/assets/patterns/placeholder.svg`

- Read by: `careers-industry/inc/convert-drawn.php#ci_b_cover`, `careers-industry/inc/convert-drawn.php#ci_b_gallery`, `careers-industry/inc/convert-drawn.php#ci_b_img`

### `careers-industry/functions.php`

- Written by: `.github/workflows/release.yml#jobs.release`

### `careers-industry/inc/copy-migration.json`

- Read by: `.github/workflows/ci.yml#jobs.site`, `.github/workflows/release.yml#jobs.release`, `careers-industry/inc/copy-migration.php#ci_copy_map`

### `careers-industry/inc/pages.php`

- Read by: `tools/copy-migration.js#inTheme`

### `careers-industry/inc/section-patterns.php`

- Read by: `careers-industry/inc/section-patterns.php#ci_section_patterns`

### `careers-industry/inc/site-text.json`

- Read by: `.github/workflows/ci.yml#jobs.site`, `.github/workflows/release.yml#jobs.release`, `careers-industry/inc/convert-admin.php#ci_conv_screen`, `careers-industry/inc/convert-features.php#ci_conv_feature_framing`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/expo-pages.php#ci_page_blocks_for`, `careers-industry/inc/section-patterns.php#ci_section_patterns`, `careers-industry/inc/sections.php#ci_page_blocks`, `careers-industry/inc/sections.php#ci_page_sections`, `careers-industry/inc/sections.php#ci_section_keys`, `careers-industry/inc/sections.php#ci_sections_json`, `careers-industry/inc/site-text.php#ci_text_fields`, `tests/e2e/specs/09-editing.spec.js#def`, `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`, `tools/copy-migration.js#defaults`

### `careers-industry/inc/updater.php`

- Read by: `.github/workflows/ci.yml#jobs.site`, `.github/workflows/release.yml#jobs.release`

### `careers-industry/patterns/*.php`

- Read by: `.github/workflows/ci.yml#jobs.site`

### `careers-industry/patterns/<n>.php`

- Read by: `tests/e2e/specs/18-layout.spec.js#pattern`

### `careers-industry/patterns/<name>.php`

- Read by: `tools/patterns.py#read`

### `careers-industry/patterns/<slug>.php`

- Written by: `tools/patterns.py#pattern`

### `careers-industry/style.css`

- Read by: `.github/workflows/ci.yml#jobs.site`, `.github/workflows/e2e-suite.yml#jobs.shards`
- Written by: `.github/workflows/release.yml#jobs.release`

### `composer.json`

- Read by: `.github/workflows/ci.yml#jobs.phpcs`

### `composer.lock`

- Read by: `.github/workflows/ci.yml#jobs.audit`, `.github/workflows/ci.yml#jobs.phpcs`

### `debug-<shard>.log`

- Written by: `tests/e2e/sites.sh#logs`

### `dev/checks.php`

- Read by: `.github/workflows/ci.yml#jobs.php`

### `docs/agents/`

- Read by: `.github/workflows/ci.yml#jobs.docs`

### `docs/site/coverage.config.json`

- Read by: `.github/workflows/ci.yml#jobs.docs`

### `docs/site/dist`

- Written by: `.github/workflows/docs.yml#jobs.deploy`

### `docs/site/package-lock.json`

- Read by: `.github/workflows/ci.yml#jobs.docs`, `.github/workflows/docs.yml#jobs.deploy`

### `e2e-results*/`

- Written by: `tests/e2e/sites.sh#specs`

### `e2e-results/.auth/<who>.json`

- Read by: `tests/e2e/helpers.js#login`
- Written by: `tests/e2e/helpers.js#saveLogin`, `tests/e2e/helpers.js#saveLogins`

### `package-lock.json`

- Read by: `.github/workflows/ci.yml#jobs.audit`, `.github/workflows/ci.yml#jobs.site`, `.github/workflows/e2e-suite.yml#jobs.shards`, `.github/workflows/release.yml#jobs.release`

### `tests/e2e/docker-compose.yml`

- Read by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `tests/e2e/fixtures/trends/<f>`

- Read by: `tests/e2e/specs/55-trends.spec.js#FIX`

### `tests/e2e/shard.sh`

- Read by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `tests/e2e/specs/*.spec.js`

- Read by: `tests/e2e/shard.sh#all`

### `tests/e2e/specs/<name>.spec.js`

- Read by: `tests/e2e/shard.sh#pick`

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

### `tools/data/site-text-before-copy-2026-12.json`

- Read by: `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`, `tools/copy-migration.js#defaults`

### `wordpress-<shard>.log`

- Written by: `tests/e2e/sites.sh#logs`

### `wp-admin/includes/upgrade.php`

- Read by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp-content/debug.log`

- Read by: `tests/e2e/global-teardown.js#module.exports`, `tests/e2e/helpers.js#ourPhpErrors`

### `wp-version.txt`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`, `.github/workflows/e2e.yml#jobs.e2e`

## global

### `$GLOBALS['__acting']`

- Read by: `dev/checks.php#cic_acting_admin`

### `$GLOBALS['__cache_del']`

- Written by: `dev/checks.php#wp_cache_delete`

### `$GLOBALS['__hooks']`

- Read by: `dev/wp_shim.php#do_action`
- Written by: `dev/wp_shim.php#add_action`, `dev/wp_shim.php#add_filter`

### `$GLOBALS['__http']`

- Read by: `dev/wp_shim.php#wp_remote_get`

### `$GLOBALS['__log']`

- Written by: `dev/checks.php#cic_log`

### `$GLOBALS['__mail']`

- Written by: `dev/wp_shim.php#wp_mail`

### `$GLOBALS['__meta']`

- Read by: `dev/wp_shim.php#get_post_meta`
- Written by: `dev/checks.php#delete_post_meta`, `dev/wp_shim.php#update_post_meta`

### `$GLOBALS['__meta_write']`

- Read by: `dev/wp_shim.php#update_post_meta`

### `$GLOBALS['__opt']`

- Read by: `dev/checks.php#add_option`, `dev/wp_shim.php#get_option`
- Written by: `dev/checks.php#add_option`, `dev/wp_shim.php#delete_option`, `dev/wp_shim.php#update_option`

### `$GLOBALS['__post_res']`

- Read by: `dev/checks.php#wp_remote_post`

### `$GLOBALS['__post_type']`

- Read by: `dev/wp_shim.php#get_post_type`

### `$GLOBALS['__posts']`

- Written by: `dev/checks.php#wp_remote_post`

### `$GLOBALS['__rev']`

- Read by: `dev/checks.php#cic_event_rev`

### `$GLOBALS['__rev_people']`

- Read by: `dev/checks.php#cic_event_rev_counts`

### `$GLOBALS['__routes']`

- Written by: `dev/wp_shim.php#register_rest_route`

### `$GLOBALS['__settings_errors']`

- Written by: `dev/checks.php#add_settings_error`

### `$GLOBALS['__single']`

- Written by: `dev/checks.php#wp_schedule_single_event`

### `$GLOBALS['__sl_blocked']`

- Read by: `dev/checks.php#cic_org_list_blocked`

### `$GLOBALS['__sl_bust']`

- Written by: `dev/checks.php#cic_bust_site_data`

### `$GLOBALS['__sl_decide']`

- Written by: `dev/checks.php#cic_org_list_decide`

### `$GLOBALS['__sl_decide_ret']`

- Read by: `dev/checks.php#cic_org_list_decide`

### `$GLOBALS['__sl_req']`

- Read by: `dev/checks.php#cic_org_list_requests`

### `$GLOBALS['__tr']`

- Read by: `dev/wp_shim.php#get_transient`
- Written by: `dev/wp_shim.php#delete_transient`, `dev/wp_shim.php#set_transient`

### `$GLOBALS['__um']`

- Read by: `dev/checks.php#get_user_meta`
- Written by: `dev/checks.php#delete_user_meta`

### `$GLOBALS['__users']`

- Read by: `dev/checks.php#get_userdata`

### `$GLOBALS['__view']`

- Read by: `dev/wp_shim.php#get_queried_object`, `dev/wp_shim.php#get_the_excerpt`, `dev/wp_shim.php#get_the_title`, `dev/wp_shim.php#has_excerpt`, `dev/wp_shim.php#is_front_page`

### `$GLOBALS['atN']`

- Written by: `dev/checks.php#cic_account_tabs`

### `$GLOBALS['blk7']`

- Read by: `dev/checks.php#cic_adv_opts`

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

### `$GLOBALS['cic_contact_erasing']`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_contact_deleting`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_contact_deleting`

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

### `$GLOBALS['p1_built']`

- Read by: `dev/checks.php#cic_expo_front_build`
- Written by: `dev/checks.php#cic_expo_front_build`

### `$GLOBALS['p1_rows']`

- Read by: `dev/checks.php#cic_expo_all`

### `$GLOBALS['who13']`

- Read by: `dev/checks.php#cic_expo_attendee`
- Written by: `dev/checks.php#cic_expo_attendee`

### `$GLOBALS[cic_email_defs]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_defs`
- Written by: `careers-industry-core/inc/emails.php#cic_email_def`

### `$_SERVER[HTTPS]`

- Read by: `careers-industry-core/inc/security.php#cic_security_headers`

### `$_SERVER[REMOTE_ADDR]`

- Read by: `careers-industry-core/inc/security.php#cic_login_key`

### `$_SERVER[SERVER_SOFTWARE]`

- Read by: `careers-industry-core/inc/security.php#cic_htaccess_ok_server`

### `$admin_page_hooks`

- Read by: `careers-industry/inc/site-text.php#ci_admin_tool_page`

### `$cache`

- Read by: `careers-industry/inc/pages.php#ci_page_url`
- Written by: `careers-industry/inc/pages.php#ci_page_url`

### `$ci_copy_def`

- Read by: `dev/checks.php#ci_pattern_stale_headings`

### `$css`

- Read by: `careers-industry/inc/setup.php#ci_tokens_css`
- Written by: `careers-industry/inc/setup.php#ci_tokens_css`

### `$f`

- Read by: `careers-industry/inc/site-text.php#ci_text_fields`
- Written by: `careers-industry/inc/site-text.php#ci_text_fields`

### `$fails`

- Read by: `dev/checks.php#check`
- Written by: `dev/checks.php#check`

### `$held`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`

### `$id`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_request`

### `$lifted`

- Read by: `dev/checks.php#lift`
- Written by: `dev/checks.php#lift`

### `$memo`

- Read by: `careers-industry/inc/shared-text.php#ci_shared_borrowed`, `careers-industry/inc/snapshot.php#ci_snapshot_get`, `careers-industry/inc/snapshot.php#ci_snapshot_memo`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Written by: `careers-industry/inc/shared-text.php#ci_shared_borrowed`, `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_get`, `careers-industry/inc/snapshot.php#ci_snapshot_put`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`

### `$n`

- Read by: `dev/checks.php#check`
- Written by: `dev/checks.php#check`

### `$ok`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`

### `$out`

- Read by: `careers-industry/inc/shared-text.php#ci_shared_text`
- Written by: `careers-industry/inc/shared-text.php#ci_shared_text`

### `$plugin_page`

- Read by: `careers-industry-core/inc/admin-ui.php#cic_ui_here`

### `$s`

- Read by: `careers-industry/inc/site-text.php#ci_t`
- Written by: `careers-industry/inc/site-text.php#ci_t`

### `$sent`

- Read by: `careers-industry/inc/chrome.php#ci_lockup`
- Written by: `careers-industry/inc/chrome.php#ci_lockup`

### `$submenu`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_menu_current`

### `$wp_filter`

- Read by: `careers-industry-core/inc/admin.php#cic_smtp_ready`, `careers-industry-core/inc/relationships/import.php#cic_imp_batch`

### `$wp_meta_keys`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wp_post_types`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wp_taxonomies`

- Written by: `careers-industry-core/inc/collections.php#cic_register_collections`

### `$wpdb`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_tables`, `careers-industry-core/inc/accounts/invites.php#cic_invite_find`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/schema.php#cic_expo_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_option_where`, `dev/checks.php#wp_insert_post`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_db_error`
- Written by: `dev/checks.php#wp_delete_post`, `dev/checks.php#wp_insert_post`

### `$wpdb->prefix`

- Read by: `careers-industry-core/inc/helpers.php#cic_lock_name`

### `A`

- Read by: `careers-industry/assets/js/account.js#adminTab`, `careers-industry/assets/js/account.js#loadAdmin`, `careers-industry/assets/js/account.js#renderTab`, `careers-industry/assets/js/account.js#tabCount`
- Written by: `careers-industry/assets/js/account.js#loadAdmin`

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

### `ACCT`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.ACCT`

### `ADV`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`

### `ADV.days`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.advDays`

### `ADV_DONE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.ADV_DONE`

### `ADV_LABEL`

- Read by: `careers-industry/assets/js/account.js#advItem`

### `ADV_SEL`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`

### `ADV_SEL.ts`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.slotLabel`

### `ADV_STATE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`

### `AFTER_Q`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#ooQ`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/sections/expo-live.js#svQ`

### `ALUMNI`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.ALUMNI`

### `ARR`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.ARR`

### `ATT`

- Read by: `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.list`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `ATT.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadAtt`

### `AXE`

- Read by: `tests/e2e/specs/15-convert.spec.js#axe`, `tests/e2e/specs/27-expo-site.spec.js#axe`, `tests/e2e/specs/29-expo-day.spec.js#axe`, `tests/e2e/specs/30-expo-after.spec.js#axe`

### `A_LOADING`

- Read by: `careers-industry/assets/js/account.js#loadAdmin`
- Written by: `careers-industry/assets/js/account.js#loadAdmin`

### `B.sel`

- Read by: `careers-industry-core/assets/relationships-bulk.js#isPicked`, `careers-industry-core/assets/relationships-bulk.js#picked`
- Written by: `careers-industry-core/assets/relationships-bulk.js#clear`, `careers-industry-core/assets/relationships-bulk.js#pick`

### `BLOCKS`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsAll`, `careers-industry/assets/js/site.js#window.CI_SITE.blockSteps`, `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `BODY_ONLY`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.split`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`

### `CANCELLED`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#cancelMails`

### `CI`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.CI`

### `CI.acct`

- Read by: `careers-industry/assets/js/account.js#partnerCard`, `careers-industry/assets/js/account.js#renderAccount`, `careers-industry/assets/js/account.js#renderJoin`, `careers-industry/assets/js/account.js#renderSignin`

### `CI.acct.account`

- Read by: `careers-industry/assets/js/account.js#signinTo`, `careers-industry/assets/js/site.js#window.CI_SITE.trackHref`

### `CI.acct.admin`

- Read by: `careers-industry/assets/js/account.js#adminTab`, `careers-industry/assets/js/account.js#overviewTab`

### `CI.acct.local`

- Read by: `careers-industry/assets/js/account.js#localUrl`

### `CI.acct.logout`

- Read by: `careers-industry/assets/js/account.js#renderBlocked`, `careers-industry/assets/js/account.js#renderSetup`, `careers-industry/assets/js/account.js#renderWaiting`

### `CI.acct.netid`

- Read by: `careers-industry/assets/js/account.js#netidUrl`

### `CI.acct.pwRules`

- Read by: `careers-industry/assets/js/account.js#pwChecks`

### `CI.acct.review`

- Read by: `careers-industry/assets/js/account.js#adminTab`

### `CI.acct.signin`

- Read by: `careers-industry/assets/js/account.js#loadAccount`, `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`

### `CI.acct.soon`

- Read by: `careers-industry/assets/js/account.js#localUrl`, `careers-industry/assets/js/account.js#signinTo`, `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`

### `CI.acct.terms`

- Read by: `careers-industry/assets/js/account.js#jobsTab`

### `CI.acct.tsKey`

- Read by: `careers-industry/assets/js/account.js#tsBox`, `careers-industry/assets/js/account.js#tsMount`, `careers-industry/assets/js/site.js#window.CI_SITE.tsBox`

### `CI.acct.visible`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`, `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`

### `CI.advisingBackup`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `CI.bodyOnly`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.split`

### `CI.calendar`

- Read by: `careers-industry/assets/js/sections/events.js#evSubscribe`

### `CI.demo`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.fail`, `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `CI.editor`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attBox`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#canChoose`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#loadMy`, `careers-industry/assets/js/sections/expo-live.js#loadTimes`, `careers-industry/assets/js/sections/expo-live.js#myBox`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#optoutBox`, `careers-industry/assets/js/sections/expo-live.js#optoutInner`, `careers-industry/assets/js/sections/expo-live.js#panelBox`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchBox`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#repBox`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#reviewLinks`, `careers-industry/assets/js/sections/expo-live.js#signupBox`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/sections/expo-live.js#surveyBox`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`, `careers-industry/assets/js/sections/review-event.js#load`

### `CI.events`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `CI.expo`

- Read by: `careers-industry/assets/js/account.js#expoOver`, `careers-industry/assets/js/account.js#myExpoCard`, `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#canAgain`, `careers-industry/assets/js/sections/expo-live.js#canChoose`, `careers-industry/assets/js/sections/expo-live.js#dayList`, `careers-industry/assets/js/sections/expo-live.js#exInner`, `careers-industry/assets/js/sections/expo-live.js#expo`, `careers-industry/assets/js/sections/expo-live.js#formHtml`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgsInner`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#reviewLinks`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/sections/expo-live.js#summaryHtml`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#refresh`

### `CI.expoMenu`

- Read by: `careers-industry/assets/js/sections/expo-live.js#menuHtml`

### `CI.feedRaw`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`

### `CI.home`

- Read by: `careers-industry/assets/js/account.js#phead`, `careers-industry/assets/js/account.js#signinTo`

### `CI.lock`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.mark`

### `CI.mark`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.TD`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`, `careers-industry/assets/js/site.js#window.CI_SITE.mark`

### `CI.me`

- Read by: `careers-industry/assets/js/account.js#loadAccount`, `careers-industry/assets/js/account.js#renderJoin`, `careers-industry/assets/js/account.js#renderSignin`, `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`, `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.needs`, `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`, `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`

### `CI.me.canEvents`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`

### `CI.me.canTrack`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`

### `CI.me.careerInterests`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`

### `CI.me.id`

- Read by: `careers-industry/assets/js/tour.js#load`, `tests/e2e/specs/62-site-tour.spec.js#atStop`

### `CI.me.kind`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.canAdvising`, `careers-industry/assets/js/site.js#window.CI_SITE.canInquire`, `careers-industry/assets/js/site.js#window.CI_SITE.canMeeting`, `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`

### `CI.me.signups`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`, `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`

### `CI.me.status`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`

### `CI.me.tracked`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`

### `CI.me.trackedIds`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.trackHref`

### `CI.nonce`

- Read by: `careers-industry/assets/js/account.js#api`, `careers-industry/assets/js/sections/expo-live.js#rest`, `careers-industry/assets/js/sections/expo-live.js#saveIcs`, `careers-industry/assets/js/sections/review-event.js#rest`, `careers-industry/assets/js/site.js#window.CI_SITE.api`, `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`, `careers-industry/assets/js/tour.js#api`

### `CI.page`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`

### `CI.page.raw`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`

### `CI.page.title`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`

### `CI.palPages`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `CI.pgLayout`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`

### `CI.pgLayout.saved`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayData`

### `CI.pgLayout.saved._master`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster`

### `CI.pgWords`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES`

### `CI.rest`

- Read by: `careers-industry/assets/js/account.js#api`, `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#optoutInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#surveyInner`, `careers-industry/assets/js/site.js#window.CI_SITE.api`, `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`, `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`, `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`

### `CI.resumeLayout`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsAll`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`

### `CI.rev`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `CI.revEvent`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#peopleHtml`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#studentHtml`, `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`

### `CI.revs`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`

### `CI.routes`

- Read by: `careers-industry/assets/js/account.js#advisingTab`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#renderWaiting`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`, `careers-industry/assets/js/site.js#window.CI_SITE.routeUrl`, `careers-industry/assets/js/tour.js#pageOf`

### `CI.routes.contact`

- Read by: `careers-industry/assets/js/account.js#orgTab`, `careers-industry/assets/js/account.js#renderBlocked`, `careers-industry/assets/js/account.js#renderJoin`, `careers-industry/assets/js/sections/expo-live.js#contactHref`

### `CI.routes.events`

- Read by: `careers-industry/assets/js/account.js#eventsTab`

### `CI.routes.expo`

- Read by: `careers-industry/assets/js/sections/expo-live.js#onLanding`

### `CI.routes.expo-my`

- Read by: `careers-industry/assets/js/account.js#loadMyExpo`, `careers-industry/assets/js/account.js#myExpoCard`

### `CI.routes.jobs`

- Read by: `careers-industry/assets/js/account.js#jobsTab`, `careers-industry/assets/js/account.js#savedTab`

### `CI.routes.pathways`

- Read by: `careers-industry/assets/js/account.js#ciMine`

### `CI.routes.reviews`

- Read by: `careers-industry/assets/js/account.js#reviewsTab`, `careers-industry/assets/js/sections/expo-live.js#reviewLinks`

### `CI.site.email`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.contactEmail`

### `CI.site.majors`

- Read by: `careers-industry/assets/js/sections/expo-live.js#disciplines`

### `CI.snapshot`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.get`, `careers-industry/assets/js/site.js#window.CI_SITE.mount`

### `CI.snapshot.id`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`

### `CI.text`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/tour.js#T`

### `CI.tour.css`

- Read by: `careers-industry/assets/js/tour.js#css`

### `CI.tour.offer`

- Read by: `careers-industry/assets/js/tour.js#offerCard`
- Written by: `careers-industry/assets/js/tour.js#decline`, `careers-industry/assets/js/tour.js#start`

### `CI.tour.stops`

- Read by: `tests/e2e/specs/62-site-tour.spec.js#stopsNow`

### `CIC_ACCT_MAJORS`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`

### `CIC_EXT_LOGIN`

- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`

### `CIC_EXT_ROLES`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`

### `CIC_PLAN_CHECKS`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`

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

### `CI_INTERESTS.NOTE`

- Read by: `careers-industry/assets/js/account.js#ciMine`

### `CI_RESUME_SECS`

- Read by: `careers-industry/inc/sections.php#ci_clean_rlayout`

### `CI_SECTION_FILES`

- Read by: `careers-industry/inc/sections.php#ci_section_files`

### `CI_SECTION_SITE`

- Read by: `careers-industry/inc/sections.php#ci_site_keys`

### `CI_SHARED_TEXT`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`

### `CI_SITE.ACCT.account`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`, `careers-industry/assets/js/sections/contact.js#meetDone`, `careers-industry/assets/js/sections/expo-live.js#profileHref`

### `CI_SITE.ACCT.join`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repInner`

### `CI_SITE.ACCT.signin`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#signinHref`, `careers-industry/assets/js/sections/expo-live.js#signinLink`

### `CI_SITE.ACCT.visible`

- Read by: `careers-industry/assets/js/sections/contact.js#meetBody`

### `CI_SITE.ADV_DONE`

- Read by: `careers-industry/assets/js/sections/contact.js#meetBody`, `careers-industry/assets/js/sections/contact.js#meetDone`

### `CI_SITE.CI.editor`

- Read by: `careers-industry/assets/js/sections/pathways.js#mine`

### `CI_SITE.FOLLOWUP`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.HINTS`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.INTERESTS`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.ME`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`, `careers-industry/assets/js/sections/contact.js#meetBody`, `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attBox`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#freshDraft`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#kind`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchBox`, `careers-industry/assets/js/sections/expo-live.js#pitchForm`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#signupBox`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `CI_SITE.ME.careerInterests`

- Read by: `careers-industry/assets/js/sections/pathways.js#mine`

### `CI_SITE.S.interest`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.S.sent`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.SITE.email`

- Read by: `careers-industry/assets/js/sections/contact.js#inquiry`

### `CI_SITE.SITE.majors`

- Read by: `careers-industry/assets/js/sections/alumni.js#alumniCards`

### `CI_SITE.SITE.pathwayPick`

- Read by: `careers-industry/assets/js/sections/pathways.js#pickEntry`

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

### `CI_VOICE_STAFF_GROUPS`

- Read by: `dev/voice.php#ci_voice_problems`

### `COMMUNITY`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.COMMUNITY`

### `CORE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.split`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`

### `CUR`

- Read by: `careers-industry/assets/js/editor.js#valueAt`
- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow`, `careers-industry/assets/js/editor.js#useLive`

### `CUT`

- Read by: `careers-industry/assets/js/analytics.js#clean`

### `D`

- Read by: `careers-industry/assets/js/account.js#loadAdmin`, `careers-industry/assets/js/account.js#loadJobs`, `careers-industry/assets/js/account.js#saveNotes`
- Written by: `careers-industry/assets/js/account.js#done`, `careers-industry/assets/js/account.js#loadAccount`

### `D.advising`

- Read by: `careers-industry/assets/js/account.js#advisingTab`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`

### `D.alumni`

- Read by: `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#profile2`

### `D.apps`

- Read by: `careers-industry/assets/js/account.js#appsTab`, `careers-industry/assets/js/account.js#jobRow`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#savedTab`, `careers-industry/assets/js/account.js#tabCount`
- Written by: `careers-industry/assets/js/account.js#saveApps`, `careers-industry/assets/js/account.js#saveNotes`

### `D.can`

- Read by: `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#propsTab`, `careers-industry/assets/js/account.js#tabsFor`, `careers-industry/assets/js/account.js#tabsFor2`

### `D.can.invite`

- Read by: `careers-industry/assets/js/account.js#inviteTab`, `careers-industry/assets/js/account.js#orgTab`

### `D.careerInterests`

- Read by: `careers-industry/assets/js/account.js#ciAskNow`, `careers-industry/assets/js/account.js#ciList`, `careers-industry/assets/js/account.js#ciSection`

### `D.ciOptions`

- Read by: `careers-industry/assets/js/account.js#ciGroups`, `careers-industry/assets/js/account.js#ciMine`, `careers-industry/assets/js/account.js#dirNames`, `careers-industry/assets/js/account.js#dirOpts`

### `D.empReq`

- Read by: `careers-industry/assets/js/account.js#overview2`

### `D.events`

- Read by: `careers-industry/assets/js/account.js#eventsTab`

### `D.fileSlots`

- Read by: `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#profileTab.fileRow`

### `D.files`

- Read by: `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#profileTab.fileRow`, `careers-industry/assets/js/account.js#revSessionItem`

### `D.inquiries`

- Read by: `careers-industry/assets/js/account.js#advisingTab`

### `D.invites`

- Read by: `careers-industry/assets/js/account.js#inviteTab`, `careers-industry/assets/js/account.js#overview2`

### `D.jobs`

- Read by: `careers-industry/assets/js/account.js#jobsTab`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#tabCount`

### `D.opts`

- Read by: `careers-industry/assets/js/account.js#jobsTab`

### `D.opts.subLabels`

- Read by: `careers-industry/assets/js/account.js#propsTab`

### `D.org`

- Read by: `careers-industry/assets/js/account.js#deleteSec`, `careers-industry/assets/js/account.js#heroSub`, `careers-industry/assets/js/account.js#inviteTab`, `careers-industry/assets/js/account.js#jobsTab`, `careers-industry/assets/js/account.js#orgTab`, `careers-industry/assets/js/account.js#profile2`, `careers-industry/assets/js/account.js#propsTab`, `careers-industry/assets/js/account.js#tabsFor2`

### `D.privacy`

- Read by: `careers-industry/assets/js/account.js#renderAgree`, `careers-industry/assets/js/account.js#renderSetup`

### `D.profile`

- Read by: `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#profile2`, `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#renderTab`

### `D.proposals`

- Read by: `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#propsTab`, `careers-industry/assets/js/account.js#tabCount`

### `D.reviews`

- Read by: `careers-industry/assets/js/account.js#reviewsTab`, `careers-industry/assets/js/account.js#tabsFor2`

### `D.saved`

- Read by: `careers-industry/assets/js/account.js#jobRow`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#savedTab`, `careers-industry/assets/js/account.js#tabCount`
- Written by: `careers-industry/assets/js/account.js#saveSaved`

### `D.share`

- Read by: `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#profileTab`

### `D.shareItems`

- Read by: `careers-industry/assets/js/account.js#profileTab`

### `D.signups`

- Read by: `careers-industry/assets/js/account.js#eventsTab`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#tabCount`

### `D.studentTerms`

- Read by: `careers-industry/assets/js/account.js#dirCount`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#studentsTab`

### `D.tabs`

- Read by: `careers-industry/assets/js/account.js#tabsFor`

### `D.terms`

- Read by: `careers-industry/assets/js/account.js#renderAgree`, `careers-industry/assets/js/account.js#renderSetup`

### `D.user`

- Read by: `careers-industry/assets/js/account.js#ciAskNow`, `careers-industry/assets/js/account.js#overview2`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#profile2`, `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#propsTab`, `careers-industry/assets/js/account.js#renderAccount`, `careers-industry/assets/js/account.js#renderBlocked`, `careers-industry/assets/js/account.js#renderSetup`, `careers-industry/assets/js/account.js#renderTab`, `careers-industry/assets/js/account.js#renderWaiting`, `careers-industry/assets/js/account.js#securityTab`

### `D.user.expoInvites`

- Read by: `careers-industry/assets/js/account.js#expoInvitesCard`

### `D.user.external`

- Read by: `careers-industry/assets/js/account.js#tabsFor2`

### `D.user.kind`

- Read by: `careers-industry/assets/js/account.js#advisingTab`, `careers-industry/assets/js/account.js#dirCount`, `careers-industry/assets/js/account.js#expoInvitesCard`, `careers-industry/assets/js/account.js#inviteTab`, `careers-industry/assets/js/account.js#studentsTab`, `careers-industry/assets/js/account.js#tabCount`

### `D.user.major`

- Read by: `careers-industry/assets/js/account.js#renderInterestsAsk`

### `D.user.name`

- Read by: `careers-industry/assets/js/account.js#jobsTab`

### `DEEP_DONE`

- Read by: `careers-industry/assets/js/account.js#openDeep`
- Written by: `careers-industry/assets/js/account.js#openDeep`

### `DICT`

- Read by: `careers-industry/assets/js/field-editor.js#human`

### `DIR`

- Read by: `careers-industry/assets/js/account.js#drawDir`, `careers-industry/assets/js/account.js#studentsTab`

### `DIR.err`

- Read by: `careers-industry/assets/js/account.js#openDeep`
- Written by: `careers-industry/assets/js/account.js#loadDir`

### `DIR.list`

- Read by: `careers-industry/assets/js/account.js#dirCount`, `careers-industry/assets/js/account.js#loadDir`
- Written by: `careers-industry/assets/js/account.js#loadDir`

### `E2E`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#schedule`, `tests/e2e/specs/30-expo-after.spec.js#surveyData`, `tests/e2e/specs/30-expo-after.spec.js#surveyOf`, `tests/e2e/specs/30-expo-after.spec.js#surveyRows`, `tests/e2e/specs/30-expo-after.spec.js#tick`, `tests/e2e/specs/31-expo-return.spec.js#state`, `tests/e2e/specs/31-expo-return.spec.js#state~2`

### `EDIT_SETUP`

- Read by: `careers-industry/assets/js/account.js#ciAskNow`, `careers-industry/assets/js/account.js#renderAccount`

### `EMPLOYERS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.EMPLOYERS`

### `EVENTS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.EVENTS`, `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`, `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`, `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `EXPO_ADMIN`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#checkinUrl`, `tests/e2e/specs/31-expo-return.spec.js#setEarly`

### `EXT_ROLES`

- Read by: `careers-industry/assets/js/account.js#heroSub`, `careers-industry/assets/js/account.js#renderJoin.roleCard`

### `FAIR_TS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.FAIR_TS`, `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`

### `FEED_NEW`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`

### `FEED_STATE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`, `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`, `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`

### `FIELDS`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.fieldDefault`, `careers-industry/assets/js/editor.js#isHtml`, `tests/e2e/specs/09-editing.spec.js#def`

### `FIELD_LIST`

- Read by: `careers-industry/assets/js/editor.js#keysFor`

### `FOCUS_APP`

- Read by: `careers-industry/assets/js/account.js#renderTab`
- Written by: `careers-industry/assets/js/account.js#renderTab`, `careers-industry/assets/js/account.js#tabFromHash`

### `FOLLOWUP`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.FOLLOWUP`

### `FU_OPEN`

- Read by: `careers-industry/assets/js/account.js#inqItem`

### `G`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.G`

### `G.PF_CUR`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgSmartDef`

### `G.PGP`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgPages`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.processSteps`

### `G.PGP_KEY`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`

### `G.PGT_BASE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`

### `G.PGT_HIDE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`

### `G.PG_TYPES`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.progs`

### `G.RS_KEYS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`

### `G.RS_NAMES`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`

### `GUIDE_SLOT`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`

### `HINTS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.HINTS`

### `HOME_N`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.HN`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `ICS`

- Read by: `careers-industry/assets/js/sections/expo-live.js#icsButton`

### `IMG`

- Read by: `tools/patterns.py#cover`, `tools/patterns.py#gallery`, `tools/patterns.py#image`

### `INTENTS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.matchIntents`

### `INTERESTS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.INTERESTS`

### `INV_LABEL`

- Read by: `careers-industry/assets/js/account.js#inviteTab`

### `INV_STATUS`

- Read by: `careers-industry/assets/js/account.js#inviteTab`

### `ITEM`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#itemEntry`

### `JF`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.chipRow`

### `JN`

- Read by: `careers-industry/assets/js/account.js#renderJoin`
- Written by: `careers-industry/assets/js/account.js#renderJoin`

### `JOBS`

- Read by: `careers-industry/assets/js/account.js#jobByKey`, `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#renderTab`, `careers-industry/assets/js/account.js#tabCount`, `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`, `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`, `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`, `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`, `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Written by: `careers-industry/assets/js/account.js#loadJobs`, `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`

### `JOBS_LOADED`

- Read by: `careers-industry/assets/js/account.js#overviewTab`, `careers-industry/assets/js/account.js#savedTab`, `careers-industry/assets/js/account.js#tabCount`
- Written by: `careers-industry/assets/js/account.js#loadJobs`

### `JOB_OPEN`

- Read by: `careers-industry/assets/js/account.js#jobsTab`

### `KEEP_HASH`

- Read by: `careers-industry/assets/js/analytics.js#cleanUrl`

### `KEYLOG`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.log`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mark`

### `KIND_LABEL`

- Read by: `careers-industry/assets/js/account.js#renderAccount`

### `LAST_EDIT`

- Read by: `careers-industry/assets/js/editor.js#useLive.input`
- Written by: `careers-industry/assets/js/editor.js#useLive.input`

### `LIMITS`

- Read by: `careers-industry/assets/js/interests.js#over`

### `M`

- Read by: `careers-industry/assets/js/qr.js#R`

### `MAJORS`

- Read by: `careers-industry/assets/js/account.js#heroSub`, `careers-industry/assets/js/account.js#renderInterestsAsk`

### `MAJOR_OPTS`

- Read by: `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#renderSetup`, `careers-industry/assets/js/account.js#studentsTab`

### `ME`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`, `careers-industry/assets/js/site.js#window.CI_SITE.ME`

### `ME.signups`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`

### `ME.tracked`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`

### `ME.trackedIds`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`

### `MEET_KINDS`

- Read by: `careers-industry/assets/js/account.js#advisingTab`, `careers-industry/assets/js/account.js#tabsFor2`

### `MEM`

- Read by: `careers-industry/assets/js/tour.js#load`
- Written by: `careers-industry/assets/js/tour.js#clear`, `careers-industry/assets/js/tour.js#save`

### `META.keys`

- Read by: `careers-industry/assets/js/editor.js#keysFor`

### `META.resumeParts`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow`

### `ME_ONCE`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
- Written by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`

### `MODES`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.MODES`

### `MOVE`

- Read by: `careers-industry/assets/js/account.js#advItem`, `careers-industry/assets/js/account.js#movePanel`

### `MSGS`

- Read by: `careers-industry/assets/js/account.js#loadAccount`, `careers-industry/assets/js/account.js#renderSignin`

### `MY`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadMy`, `careers-industry/assets/js/sections/expo-live.js#myInner`

### `MY.data`

- Read by: `careers-industry/assets/js/sections/expo-live.js#myEntry`, `careers-industry/assets/js/sections/expo-live.js#panelMine`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `MY.err`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `MY.loading`

- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMy`

### `MYX`

- Read by: `careers-industry/assets/js/account.js#loadMyExpo`, `careers-industry/assets/js/account.js#myExpoCard`
- Written by: `careers-industry/assets/js/account.js#loadMyExpo`

### `MYX_LOADING`

- Read by: `careers-industry/assets/js/account.js#loadMyExpo`
- Written by: `careers-industry/assets/js/account.js#loadMyExpo`

### `M['QR8bitByte'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn`

### `M['QRBitBuffer'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~2`

### `M['QRErrorCorrectLevel'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~3`

### `M['QRMaskPattern'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~4`

### `M['QRMath'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~5`

### `M['QRMode'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~6`

### `M['QRPolynomial'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~7`

### `M['QRRSBlock'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~8`

### `M['QRUtil'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~9`

### `M['index'].m.exports`

- Written by: `careers-industry/assets/js/qr.js#fn~10`

### `M[n].done`

- Written by: `careers-industry/assets/js/qr.js#R`

### `NEW_Q`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#add`

### `NEXT`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#setEarly`, `tests/e2e/specs/31-expo-return.spec.js#state`, `tests/e2e/specs/31-expo-return.spec.js#state~2`

### `NUMBERED`

- Read by: `careers-industry/assets/js/editor.js#isNumbered`
- Written by: `careers-industry/assets/js/editor.js#isNumbered`

### `NUM_FIX`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.HN`, `careers-industry/assets/js/site.js#window.CI_SITE.SN`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`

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

### `OPEN`

- Read by: `careers-industry/assets/js/field-editor.js#editor`
- Written by: `careers-industry/assets/js/field-editor.js#editor`

### `OUT`

- Read by: `tools/patterns.py#pattern`

### `OUTCOMES`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.OUTCOMES`

### `P`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`

### `P.data.tasks`

- Read by: `careers-industry-core/assets/relationships-panel.js#taskById`

### `P.tedit and window.cicRel.me`

- Read by: `careers-industry-core/assets/relationships-panel.js#taskRow`

### `PAGE`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#shown`

### `PAGE_NAMES`

- Read by: `careers-industry/assets/js/editor.js#secTitle`

### `PAGE_NUM`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.SN`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `PARTNERS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.PARTNERS`, `careers-industry/assets/js/site.js#window.CI_SITE.marquee`

### `PATH`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.PATH`, `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`

### `PERF.draw`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

### `PERF.moves and PERF.moveMs`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`

### `PF_CUR`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PF_CUR`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgBlockOf`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PF_CUR~2`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`

### `PF_SMART`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`

### `PG`

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadTimes`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`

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

### `PGL_DATA`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayData`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`

### `PGL_ON`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`

### `PGL_WAIT`

- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`

### `PGP`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGP`

### `PGP_KEY`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGP_KEY`

### `PGT_BASE`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGT_BASE`

### `PGT_HIDE`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGT_HIDE`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOk`

### `PG_CLOSE`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_CLOSE`

### `PG_OPEN`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_OPEN`

### `PG_PAGE_KEYS`

- Read by: `careers-industry/assets/js/editor.js#FieldsCards`

### `PG_SHOW`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`

### `PG_TYPES`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_TYPES`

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

### `PITCH`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#pitchBody`

### `PK`

- Read by: `tests/e2e/specs/24-expo-registrations.spec.js#holdExpo`, `tests/e2e/specs/24-expo-registrations.spec.js#post`, `tests/e2e/specs/25-expo-pages.spec.js#active`, `tests/e2e/specs/25-expo-pages.spec.js#end`, `tests/e2e/specs/26-expo-attendees.spec.js#end`, `tests/e2e/specs/26-expo-attendees.spec.js#reg`, `tests/e2e/specs/28-expo-program.spec.js#drop`, `tests/e2e/specs/30-expo-after.spec.js#checkinUrl`, `tests/e2e/specs/30-expo-after.spec.js#rate`, `tests/e2e/specs/30-expo-after.spec.js#schedule`, `tests/e2e/specs/30-expo-after.spec.js#surveyData`, `tests/e2e/specs/30-expo-after.spec.js#surveyRows`
- Written by: `tests/e2e/specs/26-expo-attendees.spec.js#seed`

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

### `PROG_KEY`

- Read by: `careers-industry/assets/js/account.js#tag`

### `PROJECTS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.PROJECTS`

### `PROJ_STEPS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.PROJ_STEPS`

### `PROP_KIND`

- Read by: `careers-industry/assets/js/account.js#propsTab`
- Written by: `careers-industry/assets/js/account.js#propsTab`

### `PUBLIC`

- Read by: `tests/e2e/specs/08-security.spec.js#isPublic`

### `PURE`

- Read by: `tools/prune-sections.js#effects`

### `QRMath.EXP_TABLE`

- Read by: `careers-industry/assets/js/qr.js#fn.gexp`
- Written by: `careers-industry/assets/js/qr.js#fn~5`

### `QRMath.LOG_TABLE`

- Read by: `careers-industry/assets/js/qr.js#fn.glog`
- Written by: `careers-industry/assets/js/qr.js#fn~5`

### `QRRSBlock.RS_BLOCK_TABLE`

- Read by: `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRsBlockTable`

### `QRUtil.PATTERN_POSITION_TABLE`

- Read by: `careers-industry/assets/js/qr.js#fn.getPatternPosition`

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

### `REST`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#api`, `tests/e2e/specs/30-expo-after.spec.js#surveyUrl`, `tests/e2e/specs/31-expo-return.spec.js#api`, `tests/e2e/specs/31-expo-return.spec.js#out`

### `REVEDIT`

- Read by: `careers-industry/assets/js/account.js#revSessionItem`

### `REV_STATUS`

- Read by: `careers-industry/assets/js/account.js#reviewsTab.item`

### `RG`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RG`

### `RGP`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`, `careers-industry/assets/js/site.js#window.CI_SITE.RGP`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.exHtml`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.progs`, `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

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

### `RS.seq`

- Written by: `careers-industry/assets/js/sections/review-event.js#load`

### `RS.ticks`

- Read by: `careers-industry/assets/js/sections/review-event.js#availHtml`
- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes.done`

### `RS_KEYS`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_KEYS`

### `RS_NAMES`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_NAMES`

### `RS_PARTS`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_PARTS`

### `S`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.S`, `careers-industry/assets/js/site.js#window.CI_SITE.chipRow`, `careers-industry/assets/js/site.js#window.CI_SITE.matchJob`, `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `S.elig`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`

### `S.evAud`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`

### `S.fairTab`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`

### `S.interest`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`

### `S.jq`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`

### `S.level`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`

### `S.page`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

### `S.per`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`

### `S.pg`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`

### `S.pgFmt`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`

### `S.pgType`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`

### `S.prog`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`

### `S.region`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`

### `S.remind`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.evRows`, `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`, `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`

### `S.rg`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`

### `S.rgEx`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`

### `S.rgProg`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`

### `S.saved`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`, `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`

### `S.spF`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

### `S.week`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`

### `SCRIPT_DEBUG`

- Read by: `careers-industry/inc/setup.php#ci_asset`

### `SEC`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.SECTION`

### `SEC.setup`

- Read by: `careers-industry/assets/js/account.js#securityTab`

### `SECS`

- Read by: `careers-industry/assets/js/editor.js#isNumbered`, `careers-industry/assets/js/editor.js#secTitle`

### `SEC_API.expoMe`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`

### `SEC_KEYS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi`

### `SEC_LIST`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.SECTION`

### `SEC_MISSING`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`

### `SEC_N`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.SN`, `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`, `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`, `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `SELF_TEST`

- Read by: `tools/prune-sections.js#selfTest`

### `SHARED_FROM`

- Read by: `careers-industry/assets/js/editor.js#FieldsCards`

### `SHARE_LABEL`

- Read by: `careers-industry/assets/js/account.js#drawDir`

### `SI`

- Read by: `careers-industry/assets/js/account.js#partnerCard`
- Written by: `careers-industry/assets/js/account.js#renderSignin`

### `SI.msg`

- Written by: `careers-industry/assets/js/account.js#siRestart`

### `SI.step`

- Read by: `careers-industry/assets/js/account.js#siRender`
- Written by: `careers-industry/assets/js/account.js#siRestart`

### `SITE`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.SITE`

### `SITE.portfolios`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`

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

### `STAGES`

- Read by: `careers-industry/assets/js/account.js#appsTab`

### `STEP_MATCH`

- Read by: `tools/copy-migration.js#pairSteps`

### `STEP_TOTAL`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`

### `SUBJECT`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#invites`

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

### `TAB`

- Read by: `careers-industry/assets/js/account.js#loadAdmin`, `careers-industry/assets/js/account.js#loadJobs`, `careers-industry/assets/js/account.js#loadMyExpo`, `careers-industry/assets/js/account.js#refreshTabs`, `careers-industry/assets/js/account.js#renderTab`
- Written by: `careers-industry/assets/js/account.js#renderAccount`

### `TABLE / IDS`

- Read by: `careers-industry/assets/js/tour.js#stop`

### `TAGL`

- Read by: `careers-industry/assets/js/account.js#tag`, `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`, `careers-industry/assets/js/site.js#window.CI_SITE.tag`

### `TALK_ID`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#rate`, `tests/e2e/specs/30-expo-after.spec.js#rate.send`

### `THIS_YEAR`

- Read by: `careers-industry/assets/js/account.js#profile2`, `careers-industry/assets/js/account.js#profileTab`, `careers-industry/assets/js/account.js#studentsTab`

### `TOK`

- Read by: `careers-industry/assets/js/sections/review-event.js#load`, `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`, `careers-industry/assets/js/sections/review-event.js#roleOf`, `careers-industry/assets/js/sections/review-event.js#saveTimes`

### `TS`

- Read by: `careers-industry/assets/js/account.js#tsReset`, `careers-industry/assets/js/account.js#tsToken`

### `TSK`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.tsMissing`

### `TSW`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.tsToken`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`, `careers-industry/assets/js/site.js#window.CI_SITE.tsReset`

### `TS[id]`

- Written by: `careers-industry/assets/js/account.js#tsMount.go`

### `TS[id].token`

- Written by: `careers-industry/assets/js/account.js#tsReset`

### `TUPLES`

- Read by: `careers-industry/assets/js/field-editor.js#editor`

### `TXO`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.T`, `careers-industry/assets/js/site.js#window.CI_SITE.TD`, `careers-industry/assets/js/site.js#window.CI_SITE.TR`, `careers-industry/assets/js/site.js#window.CI_SITE.raw`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`

### `TZ`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#chicagoDay`

### `URGENCY`

- Read by: `careers-industry/assets/js/account.js#taskRow`

### `URL_KEY`

- Read by: `careers-industry/assets/js/analytics.js#cleanProps`

### `USERS`

- Read by: `tests/e2e/helpers.js#formLogin`, `tests/e2e/helpers.js#login`, `tests/e2e/helpers.js#saveLogins`

### `V`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.render`, `careers-industry/assets/js/site.js#window.CI_SITE.route`

### `VIEW`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`

### `WAYS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.WAYS`

### `WHO`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#shown`

### `X.GUIDE_SLOT`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`

### `X.STEP_TOTAL`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`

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

- Read by: `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Written by: `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#refresh`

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

### `__cron`

- Read by: `dev/checks.php#wp_doing_cron`

### `activeCh`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupPath`

### `admin`

- Read by: `tests/e2e/specs/24-expo-registrations.spec.js#acme`, `tests/e2e/specs/24-expo-registrations.spec.js#nonce`, `tests/e2e/specs/24-expo-registrations.spec.js#pay`, `tests/e2e/specs/24-expo-registrations.spec.js#post`, `tests/e2e/specs/27-expo-site.spec.js#convert`, `tests/e2e/specs/28-expo-program.spec.js#groups`

### `book`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#cap`

### `btn`

- Read by: `careers-industry/assets/js/account.js#done`, `careers-industry/assets/js/account.js#fail`

### `c`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#f`

### `cdTimer`

- Read by: `careers-industry/assets/js/sections/expo-live.js#tick`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Written by: `careers-industry/assets/js/sections/expo-live.js#tick`, `careers-industry/assets/js/sections/expo-live.js#whenHtml`

### `chain`

- Written by: `careers-industry/assets/js/interests.js#sender.change`

### `cicRel.data.orgs`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#choices`, `careers-industry-core/assets/relationships-knowledge.js#links`

### `cicRel.kp.events and cicRel.kp.expos`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#choices`

### `cicRel.kp.kinds`

- Read by: `careers-industry-core/assets/relationships-panel.js#knowledge`

### `cicRel.ready`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#show`

### `cic_contact_erasing`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_deleting`

### `cic_contact_syncing`

- Read by: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_keep_title`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`

### `cic_people_memo`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_contacts`, `careers-industry-core/inc/relationships/people.php#cic_people_sources`, `careers-industry-core/inc/relationships/people.php#cic_people_values`
- Written by: `careers-industry-core/inc/relationships/people.php#cic_people_contacts`, `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`, `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`, `careers-industry-core/inc/relationships/people.php#cic_people_sources`, `careers-industry-core/inc/relationships/people.php#cic_people_values`

### `contexts`

- Written by: `tests/e2e/specs/16-privacy.spec.js#register`, `tests/e2e/specs/24-expo-registrations.spec.js#newContext`, `tests/e2e/specs/26-expo-attendees.spec.js#newContext`, `tests/e2e/specs/28-expo-program.spec.js#newContext`, `tests/e2e/specs/32-partner-orgs.spec.js#newContext`

### `copyText`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText~2`

### `current`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~3`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `current user`

- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`

### `expoMeOnce`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`

### `f2`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#ratings`

### `fields`

- Written by: `tools/site-text.js#add`

### `first`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`, `careers-industry/assets/js/site.js#window.CI_SITE.render`

### `h`

- Read by: `tests/e2e/specs/21-motion.spec.js#drop`, `tests/e2e/specs/21-motion.spec.js#makePage`
- Written by: `tests/e2e/specs/21-motion.spec.js#admin`

### `id, row, useful, stars`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#rate.send`

### `io`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`

### `lastFocus`

- Read by: `careers-industry/assets/js/account.js#closeModal`
- Written by: `careers-industry/assets/js/account.js#openDelete`, `careers-industry/assets/js/account.js#openModal`

### `location.hash, window.cicRel.panel and window.cicRel.opener`

- Read by: `careers-industry-core/assets/relationships.js#fromHash`

### `ms`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#ics`, `tests/e2e/specs/30-expo-after.spec.js#to`, `tests/e2e/specs/31-expo-return.spec.js#to`

### `n`

- Read by: `careers-industry/assets/js/interests.js#sender.change.busy`
- Written by: `careers-industry/assets/js/interests.js#sender.change`, `careers-industry/assets/js/interests.js#sender.change.done`

### `noteT`

- Written by: `careers-industry/assets/js/account.js#saveNotes`

### `noteV`

- Read by: `careers-industry/assets/js/account.js#saveNotes`
- Written by: `careers-industry/assets/js/account.js#saveNotes`

### `pages`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#as`, `tests/e2e/specs/30-expo-after.spec.js#as`, `tests/e2e/specs/31-expo-return.spec.js#as`
- Written by: `tests/e2e/specs/29-expo-day.spec.js#as`, `tests/e2e/specs/30-expo-after.spec.js#as`, `tests/e2e/specs/31-expo-return.spec.js#as`

### `palIdx`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `palItems`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`

### `pathIO`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.setupPath`

### `paused`

- Read by: `careers-industry/assets/js/analytics.js#A.paused`, `careers-industry/assets/js/analytics.js#clean`
- Written by: `careers-industry/assets/js/analytics.js#checkPrivate`

### `pendingAnchor`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`, `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`

### `pfSmartDef`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartDef~2`

### `pg`

- Read by: `tests/e2e/specs/27-expo-site.spec.js#open`, `tests/e2e/specs/29-expo-day.spec.js#asLanding`, `tests/e2e/specs/29-expo-day.spec.js#withMenu`

### `pgDocL`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL~2`

### `pgGo`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgGo~2`

### `pgMaster`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster~2`

### `pgSection`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection~2`

### `pgSetFmt`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt~2`

### `pgSetProg`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg~2`

### `pgStepHtml`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml~2`

### `plainName`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName~2`

### `problems`

- Written by: `tests/e2e/specs/07-accessibility.spec.js#axe`, `tests/e2e/specs/07-accessibility.spec.js#axe~2`

### `renderPG`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG~2`

### `renderRG`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG~2`

### `rgBullet`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet~2`

### `rgCamera`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera~2`

### `rgDoc`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc~2`

### `rgGo`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgGo~2`

### `rgP`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP~2`

### `rgPinClear`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear~2`

### `rgPins`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins~2`

### `rgSection`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection~2`

### `rgSetProg`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg~2`

### `rgStepHtml`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml~2`

### `routed`

- Read by: `tests/e2e/specs/29-expo-day.spec.js#withMenu`
- Written by: `tests/e2e/specs/29-expo-day.spec.js#withMenu`

### `rsLayout`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout~2`

### `scrollY`

- Read by: `tests/e2e/specs/15-convert.spec.js#layout.top`

### `seen`

- Read by: `tools/site-text.js#add`
- Written by: `tools/site-text.js#add`

### `sig`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#out`

### `snapFrame`

- Written by: `careers-industry/assets/js/editor.js#done`

### `snapSent`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`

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

### `static `$n``

- Read by: `dev/wp_shim.php#wp_unique_id`
- Written by: `dev/wp_shim.php#wp_unique_id`

### `stu`

- Read by: `tests/e2e/specs/28-expo-program.spec.js#mySession`

### `t`

- Read by: `tests/e2e/specs/30-expo-after.spec.js#dayBefore.hour`

### `the tab's list of pages (S.pages)`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#drop`

### `toastT`

- Written by: `careers-industry/assets/js/account.js#toast`

### `today`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.countdownDays`, `careers-industry/assets/js/site.js#window.CI_SITE.evRows`, `careers-industry/assets/js/site.js#window.CI_SITE.isoDay`, `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`, `careers-industry/assets/js/site.js#window.CI_SITE.normalize`

### `typeT, typeIO, typeGo`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`

### `u`

- Read by: `tests/e2e/specs/31-expo-return.spec.js#out`

### `upcoming`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.upcoming`

### `window.CI`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`, `tests/e2e/specs/56-coming-soon.spec.js#ciKeys`, `tests/e2e/specs/56-coming-soon.spec.js#isSoonPage`, `tests/e2e/specs/56-coming-soon.spec.js#noSiteData`

### `window.CI.site.pathwayPick.pathways`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#pick`

### `window.CIAnalytics`

- Read by: `careers-industry/assets/js/analytics.js#loaded`, `careers-industry/assets/js/analytics.js#ph.init`

### `window.CIGuideEditor`

- Read by: `careers-industry/assets/js/editor.js#loadGuideEditor`, `careers-industry/assets/js/editor.js#loadGuideEditor.sc.onload`

### `window.CIQR`

- Read by: `careers-industry/assets/js/account.js#partnerCard`, `careers-industry/assets/js/account.js#securityTab`, `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgQr`

### `window.CI_ED`

- Read by: `careers-industry/assets/js/editor.js#FieldsCards`, `careers-industry/assets/js/editor.js#ResumeGuideWindow`, `careers-industry/assets/js/editor.js#SectionEdit`, `careers-industry/assets/js/editor.js#lib`, `careers-industry/assets/js/editor.js#loadGuideEditor`, `careers-industry/assets/js/editor.js#useEditorInfo`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.head`

### `window.CI_EDITOR`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/editor.js#lib`

### `window.CI_ED_API`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

### `window.CI_ED_API.META`

- Read by: `careers-industry/assets/js/guide-editor.js#ArtPicker`

### `window.CI_ED_API.META.pgSmartDef`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`

### `window.CI_GUIDES`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `window.CI_INTERESTS`

- Read by: `careers-industry/assets/js/account.js#ciAskNow`, `careers-industry/assets/js/account.js#ciSection`, `careers-industry/assets/js/sections/pathways.js#mine`, `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`

### `window.CI_INTERESTS.NOTE`

- Read by: `careers-industry/assets/js/sections/pathways.js#pickLine`

### `window.CI_SECS`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `window.CI_TOUR`

- Read by: `careers-industry/assets/js/account.js#overview2`

### `window.__ph`

- Read by: `tests/e2e/specs/50-analytics.spec.js#calls`, `tests/e2e/specs/50-analytics.spec.js#starts`, `tests/e2e/specs/50-analytics.spec.js#stops`

### `window.ciE2eQuiet`

- Read by: `tests/e2e/helpers.js#watchQuiet.quiet`
- Written by: `tests/e2e/helpers.js#watchQuiet.quiet`

### `window.ciRestUrl`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `window.cicRel.bulk`

- Read by: `careers-industry-core/assets/relationships.js#bulkOn`

### `window.cicRel.data`

- Read by: `careers-industry-core/assets/relationships-bulk.js#field`, `careers-industry-core/assets/relationships-bulk.js#nameOf`, `careers-industry-core/assets/relationships-bulk.js#relBulkOptions`, `careers-industry-core/assets/relationships-panel.js#contactDetails`, `careers-industry-core/assets/relationships-panel.js#orgOptions`
- Written by: `careers-industry-core/assets/relationships.js#R.load`

### `window.cicRel.data.tags`

- Read by: `careers-industry-core/assets/relationships-bulk.js#hasTags`

### `window.cicRel.data.toLink`

- Written by: `careers-industry-core/assets/relationships-people.js#act`

### `window.cicRel.events`

- Read by: `careers-industry-core/assets/relationships-tasks.js#drawAdd`, `careers-industry-core/assets/relationships-tasks.js#eventById`

### `window.cicRel.expos`

- Read by: `careers-industry-core/assets/relationships-tasks.js#drawAdd`, `careers-industry-core/assets/relationships-tasks.js#expoById`

### `window.cicRel.feed`

- Read by: `careers-industry-core/assets/relationships-tasks.js#drawFeed`

### `window.cicRel.full`

- Read by: `careers-industry-core/assets/relationships-bulk.js#bar`, `careers-industry-core/assets/relationships.js#showTab`

### `window.cicRel.io.columns`

- Read by: `careers-industry-core/assets/relationships-import.js#drawColumns`

### `window.cicRel.io.kinds`

- Read by: `careers-industry-core/assets/relationships-import.js#draw`

### `window.cicRel.me and window.cicRel.staff`

- Read by: `careers-industry-core/assets/relationships-panel.js#tasks`

### `window.cicRel.nonce`

- Read by: `tests/e2e/specs/58-contact-bulk-actions.spec.js#bulk`

### `window.cicRel.opener`

- Written by: `careers-industry-core/assets/relationships-panel.js#close`, `careers-industry-core/assets/relationships.js#R.open`

### `window.cicRel.plans.templates`

- Written by: `careers-industry-core/assets/relationships-plans.js#sync`

### `window.cicRel.rest and window.cicRel.nonce`

- Read by: `careers-industry-core/assets/relationships.js#R.api`

### `window.cicRel.staff`

- Read by: `careers-industry-core/assets/relationships-tasks.js#drawAdd`, `careers-industry-core/assets/relationships-tasks.js#frame`

### `window.cicRel.staff and window.cicRel.plans.checks`

- Read by: `careers-industry-core/assets/relationships-plans.js#stepHtml`

### `window.posthog`

- Written by: `careers-industry/assets/js/analytics.js#ph.init`

### `window.turnstile`

- Read by: `careers-industry/assets/js/account.js#tsMount.go`, `careers-industry/assets/js/account.js#tsReset`, `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`, `careers-industry/assets/js/site.js#window.CI_SITE.tsReset`

### `window.wp`

- Read by: `tests/e2e/specs/20-patterns.spec.js#editor`

### `wp.data`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#openDetails`, `tests/e2e/specs/34-event-sign-ups.spec.js#openEditor`, `tests/e2e/specs/34-event-sign-ups.spec.js#save`, `tests/e2e/specs/34-event-sign-ups.spec.js#saved`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#editing`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#publish`

### `wp.media`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickImage`

## option

### `$name`

- Read by: `careers-industry/inc/setup.php#ci_flag`
- Written by: `careers-industry/inc/setup.php#ci_flag`

### `admin_email`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_opts`, `careers-industry-core/inc/coming-soon.php#cic_soon_ir_email`, `careers-industry-core/inc/contact.php#cic_inquiry_recipients`, `careers-industry-core/inc/contact.php#cic_site_opts`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_notify_to`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `blogdescription`

- Read by: `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/setup.php#ci_meta_description`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `blogname`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`, `careers-industry/inc/pages.php#ci_create_pages`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `ci_e2e_m_<i>`

- Read by: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_mail_list`
- Written by: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_mail_clear`

### `ci_e2e_ph_<i>`

- Read by: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_list`, `tests/e2e/specs/62-site-tour.spec.js#tourEvents`
- Written by: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_clear`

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

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_account_url`, `careers-industry-core/inc/accounts/signin.php#cic_signin_url`, `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`, `careers-industry-core/inc/admin-menu.php#cic_content_edit`, `careers-industry-core/inc/coming-soon.php#cic_soon_gate`, `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`, `careers-industry-core/inc/pathway-pages.php#cic_pp_base`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/convert-drawn.php#ci_conv_ways`, `careers-industry/inc/convert-sections.php#ci_conv_tiles`, `careers-industry/inc/convert.php#ci_conv_inquire`, `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/convert.php#ci_conv_url`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/expo-pages.php#ci_page_blocks_for`, `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/menus.php#ci_view_for_page`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/pages.php#ci_current_view`, `careers-industry/inc/pages.php#ci_page_url`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/setup.php#ci_front_data`, `careers-industry/inc/shared-text.php#ci_shared_migrate`, `careers-industry/inc/shared-text.php#ci_shared_text`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
- Written by: `careers-industry/inc/pages.php#ci_create_pages`

### `ci_parts_v`

- Read by: `careers-industry/inc/parts.php#ci_parts_migrate`
- Written by: `careers-industry/inc/parts.php#ci_parts_migrate`

### `ci_shared_frozen`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/shared-text.php#ci_shared_freeze`, `careers-industry/inc/shared-text.php#ci_shared_text`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/shared-text.php#ci_shared_freeze`

### `ci_site_text`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/copy-migration.php#ci_copy_eyebrow_labels`, `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`, `careers-industry/inc/parts.php#ci_part_text`, `careers-industry/inc/parts.php#ci_parts_migrate`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/sections.php#ci_view_to_sections`, `careers-industry/inc/site-text.php#ci_t`, `careers-industry/inc/site-text.php#ci_text_save`, `careers-industry/inc/site-text.php#ci_text_saved`
- Written by: `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/site-text.php#ci_text_save`

### `ci_site_text_hist`

- Read by: `careers-industry/inc/site-text.php#ci_text_save`
- Written by: `careers-industry/inc/site-text.php#ci_text_save`

### `ci_snippet_v1`

- Read by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Written by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`

### `cic_%`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `cic_acct`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`, `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`, `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`, `careers-industry-core/inc/accounts/core.php#cic_acct_opts`, `careers-industry-core/inc/accounts/core.php#cic_acct_visible`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`, `careers-industry-core/inc/accounts/external.php#cic_ext_open`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`, `careers-industry-core/inc/accounts/signin.php#cic_acct_front`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`, `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`, `careers-industry-core/inc/coming-soon.php#cic_soon_on`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
- Written by: `tests/e2e/specs/34-event-sign-ups.spec.js#setLive`

### `cic_acct_db`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`

### `cic_acct_roles`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_install_roles`

### `cic_activated_at`

- Written by: `careers-industry-core/careers-industry-core.php#cic_activate`

### `cic_adv`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_fetch`, `careers-industry-core/inc/advising.php#cic_adv_formats`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_ics`, `careers-industry-core/inc/advising.php#cic_adv_opts`, `careers-industry-core/inc/advising.php#cic_adv_org`, `careers-industry-core/inc/advising.php#cic_adv_public`, `careers-industry-core/inc/advising.php#cic_adv_slots`, `careers-industry-core/inc/advising.php#cic_adv_topics`, `careers-industry-core/inc/advising.php#cic_adv_tz`, `careers-industry-core/inc/coming-soon.php#cic_soon_ir_email`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_notify_to`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_adv_log`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_stale`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `cic_adv_v`

- Written by: `careers-industry-core/careers-industry-core.php#cic_activate`

### `cic_analytics`

- Read by: `careers-industry-core/inc/analytics.php#cic_analytics_erase`, `careers-industry-core/inc/analytics.php#cic_analytics_flush`, `careers-industry-core/inc/analytics.php#cic_analytics_front_config`, `careers-industry-core/inc/analytics.php#cic_analytics_on`, `careers-industry-core/inc/analytics.php#cic_analytics_opts`, `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`, `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
- Written by: `tests/e2e/specs/50-analytics.spec.js#setKey`

### `cic_analytics_del_%`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_waiting_erasures`

### `cic_analytics_del_<Analytics ID>`

- Read by: `careers-industry-core/careers-industry-core.php#cic_schedule_cron`, `careers-industry-core/inc/analytics.php#cic_analytics_erase`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`
- Written by: `careers-industry-core/inc/analytics.php#cic_analytics_erase`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_clear`

### `cic_analytics_q_<uuid>`

- Read by: `careers-industry-core/inc/analytics.php#cic_analytics_flush`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`
- Written by: `careers-industry-core/inc/analytics.php#cic_analytics_capture`, `careers-industry-core/inc/analytics.php#cic_analytics_flush`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_clear`

### `cic_contact_told`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_tell`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_told_notice`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_tell`, `careers-industry-core/inc/relationships/connect.php#cic_contact_told_seen_post`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_deleting`

### `cic_convert_last`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_run`

### `cic_dummy_hash`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_dummy_hash`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_dummy_hash`

### `cic_emails`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_content_recent`, `careers-industry-core/inc/emails.php#cic_email`, `careers-industry-core/inc/emails.php#cic_email_edit_page`, `careers-industry-core/inc/emails.php#cic_email_queue`, `careers-industry-core/inc/emails.php#cic_email_render`, `careers-industry-core/inc/emails.php#cic_email_save`, `careers-industry-core/inc/emails.php#cic_email_saved`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/emails.php#cic_email_text`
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

- Read by: `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`, `careers-industry-core/inc/jobs-trends.php#cic_trends_last`, `careers-industry-core/inc/jobs-trends.php#cic_trends_line`, `careers-industry-core/inc/jobs-trends.php#cic_trends_read`, `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_key`, `careers-industry-core/inc/jobs.php#cic_jobs_opts`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`

### `cic_jobs_import`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`, `careers-industry-core/inc/jobs-store.php#cic_jobs_state`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`, `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_jobs_clear`

### `cic_jobs_last_error`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/jobs-store.php#cic_jobs_state`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`, `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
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

### `cic_people_done`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_erase`, `careers-industry-core/inc/relationships/people.php#cic_people_finish`, `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`, `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Written by: `careers-industry-core/inc/relationships/people.php#cic_people_erase`, `careers-industry-core/inc/relationships/people.php#cic_people_finish`, `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`

### `cic_people_held`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_create`, `careers-industry-core/inc/relationships/people.php#cic_people_erase`, `careers-industry-core/inc/relationships/people.php#cic_people_finish`, `careers-industry-core/inc/relationships/people.php#cic_people_held_count`, `careers-industry-core/inc/relationships/people.php#cic_people_held_rows`, `careers-industry-core/inc/relationships/people.php#cic_people_later`, `careers-industry-core/inc/relationships/people.php#cic_people_link`, `careers-industry-core/inc/relationships/people.php#cic_people_resolve`, `careers-industry-core/inc/relationships/people.php#cic_people_run`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
- Written by: `careers-industry-core/inc/relationships/people.php#cic_people_erase`, `careers-industry-core/inc/relationships/people.php#cic_people_finish`, `careers-industry-core/inc/relationships/people.php#cic_people_later`, `careers-industry-core/inc/relationships/people.php#cic_people_resolve`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`

### `cic_perms`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`, `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`, `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/perms.php#cic_perms`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Written by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `cic_policy_pages`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_url`, `careers-industry-core/inc/coming-soon.php#cic_soon_gate`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `cic_policy_version`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_version`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `cic_private_dir_used`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `cic_rel_on`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_page`, `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Written by: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`

### `cic_rel_v`

- Read by: `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`
- Written by: `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`

### `cic_rev_areas`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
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

### `cic_task_spawn_{id}`

- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`

### `cic_test_event_ts`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`
- Written by: `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`

### `cic_trends_read`

- Read by: `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`, `careers-industry-core/inc/jobs-trends.php#cic_trends_due`, `careers-industry-core/inc/jobs-trends.php#cic_trends_last`, `careers-industry-core/inc/jobs-trends.php#cic_trends_line`, `careers-industry-core/inc/jobs-trends.php#cic_trends_read`
- Written by: `careers-industry-core/inc/jobs-trends.php#cic_trends_read`

### `cic_trends_skills, cic_trends_timing, cic_trends_pay`

- Read by: `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`, `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
- Written by: `careers-industry-core/inc/jobs-trends.php#cic_trends_read`

### `cic_uninstall_wipe`

- Read by: `careers-industry-core/inc/privacy.php#cic_privacy_settings`

### `cron`

- Read by: `careers-industry-core/careers-industry-core.php#cic_schedule_cron`, `careers-industry-core/inc/jobs-trends.php#cic_trends_due`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Written by: `careers-industry-core/careers-industry-core.php#cic_deactivate`, `careers-industry-core/careers-industry-core.php#cic_schedule_cron`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/jobs-trends.php#cic_trends_due`, `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_clear`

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

### `the analytics Project API key`

- Written by: `tests/e2e/specs/62-site-tour.spec.js#setKey`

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

### `#cic-rel-pl-status`

- Written by: `careers-industry-core/assets/relationships-plans.js#say`

### `$html`

- Read by: `dev/checks.php#ci_pattern_stale_headings`

### `$look`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`

### `$src`

- Read by: `dev/checks.php#ph_ungated`

### `ABSPATH`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`

### `AUTH_KEY and AUTH_SALT`

- Read by: `careers-industry-core/inc/helpers.php#cic_sign`, `careers-industry-core/inc/helpers.php#cic_verify`

### `CIC_PEOPLE_DAYS`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_in_window`

### `CIC_PEOPLE_ROLES`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_summary`

### `CIC_PRIVATE_DIR`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`, `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`

### `CIC_REL_APP_TABS`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`

### `CIC_SJ_JOB_SITES`

- Read by: `careers-industry-core/inc/relationships/saved.php#cic_sj_job_site`

### `CIC_STUDENT_TERMS_VERSION`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `CIC_TP_KINDS, CIC_REL_VALUES, CIC_ACCT_MAJORS, CIC_PLAN_CHECKS, CIC_KP_KINDS`

- Read by: `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`

### `CI_GITHUB_REPO`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`, `careers-industry/inc/updater.php#CI_GitHub_Updater::repo`

### `CI_GITHUB_TOKEN`

- Read by: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::token`, `careers-industry/inc/updater.php#CI_GitHub_Updater::token`

### `CI_POSTHOG_PERSONAL_KEY`

- Read by: `careers-industry-core/inc/analytics.php#cic_analytics_erase`, `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`, `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`

### `CI_THEME_VERSION`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_state`

### `CI_TURNSTILE_SECRET`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`, `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`

### `Cloudflare Pages project careers-industry-learn`

- Written by: `.github/workflows/docs.yml#jobs.deploy`

### `DISALLOW_FILE_EDIT and CI_TURNSTILE_SECRET`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`

### `EMPTY_TRASH_DAYS`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_trash_one`

### `GET /ci/v1/me/admin`

- Read by: `tests/e2e/specs/61-account-tabs.spec.js#openTab`

### `GitHub release v<version>`

- Read by: `.github/workflows/release.yml#jobs.plan`, `.github/workflows/release.yml#jobs.release`
- Written by: `.github/workflows/release.yml#jobs.release`

### `LIST`

- Read by: `careers-industry/assets/js/sections/pathways.js#pickBox`, `careers-industry/assets/js/sections/pathways.js#pickLine`, `careers-industry/assets/js/sections/pathways.js#pickSync`
- Written by: `careers-industry/assets/js/sections/pathways.js#mine`

### `MySQL GET_LOCK`

- Read by: `careers-industry-core/inc/helpers.php#cic_lock`

### `MySQL RELEASE_LOCK`

- Written by: `careers-industry-core/inc/helpers.php#cic_unlock`

### `Node.js's output`

- Read by: `dev/checks.php#js_run`

### `Organization`

- Read by: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`

### `P.busy`

- Written by: `careers-industry-core/assets/relationships-panel.js#send`

### `React refs `last`, `n` and `typed``

- Written by: `careers-industry/assets/js/editor.js#useKey`

### `React state `asking``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.k`

### `React state `edits``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`

### `React state `exK``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`

### `React state `foc` and `link`, ref `keep``

- Written by: `careers-industry/assets/js/editor.js#RichText`

### `React state `geErr``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.openGE`

### `React state `ge``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.openGE`

### `React state `link``

- Written by: `careers-industry/assets/js/editor.js#RichText.apply`

### `React state `over` and ref `drag``

- Written by: `careers-industry/assets/js/editor.js#ResumeLayoutPanel.row`

### `React state `pbox``

- Written by: `careers-industry/assets/js/editor.js#StepEdit.pref`

### `React state `pick``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.key`

### `React state `redraws``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`

### `React state `sel``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`

### `React state `si``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`

### `React state `tick``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.bump`

### `React state `ws``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.h`

### `React state `wst``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.h`

### `React state: the filter text`

- Written by: `careers-industry/assets/js/editor.js#FieldsPanel`

### `S.busy and S.said`

- Written by: `careers-industry-core/assets/relationships-saved.js#add`

### `S.cur, S.rev, S.picks, S.names and S.base`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#openForm`

### `S.data`

- Written by: `careers-industry-core/assets/relationships-saved.js#load`

### `S.data and S.seg`

- Read by: `careers-industry-core/assets/relationships-saved.js#bars`

### `S.emp`

- Read by: `careers-industry-core/assets/relationships-saved.js#add`
- Written by: `careers-industry-core/assets/relationships-saved.js#draw`

### `S.events`

- Read by: `careers-industry-core/assets/relationships-people.js#people`

### `S.labels`

- Read by: `careers-industry-core/assets/relationships-people.js#row`
- Written by: `careers-industry-core/assets/relationships-people.js#draw`

### `S.last`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#row`

### `S.names`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#nameOf`

### `S.pages`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#pageOf`
- Written by: `careers-industry-core/assets/relationships-knowledge.js#keep`, `careers-industry-core/assets/relationships-knowledge.js#load`

### `S.picks`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#picker`, `careers-industry-core/assets/relationships-knowledge.js#values`

### `S.q`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#words`

### `S.said`

- Read by: `careers-industry-core/assets/relationships-people.js#open`, `careers-industry-core/assets/relationships-people.js#row`, `careers-industry-core/assets/relationships-saved.js#employers`

### `S.said and S.busy`

- Read by: `careers-industry-core/assets/relationships-saved.js#empRow`

### `S.seg`

- Read by: `careers-industry-core/assets/relationships-saved.js#frame`

### `S.view`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#view`

### `WordPress accounts`

- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_retention`

### `WordPress roles`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### ``CHK``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`

### ``CLIP``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`

### ``LIB.current.stg``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`

### ``LIB``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`

### ``Portfolio guide|Design types` in the wording `TT``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.baseOf`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`

### ``R.current.marks`, what each callout marks`

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`

### ``R.current.pending` (emptied) and `R.current.lastPid``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`

### ``R.current.pending` and `R.current.stepIds``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`

### ``R.current.scale`, `ox`, `oy`, `badKey`; the `over` state`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`

### ``core/editor` data store`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.loadHist`

### ``drag``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`

### ``partName`, from `META.resumeParts``

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`

### ``selRef``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`

### ``selRef`, `editRef`, `pickRef``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`

### ``selRef`, `editRef`, `pickRef`, `R.current.lastDown``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`

### ``selRef`, `editRef`, `pickRef`, `mdRef`, `R.current.pins``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`

### ``stale``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`

### `a Blob URL`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `a History version`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`

### `a WordPress user`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `accounts`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`

### `accounts per role`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_accounts`

### `actions cache chromium-<os>-<arch>-playwright-<version>`

- Read by: `.github/workflows/e2e-suite.yml#jobs.shards`
- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `an account with the email`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`

### `analytics_erase`

- Written by: `careers-industry-core/inc/analytics.php#cic_analytics_erase`

### `analytics_flush`

- Written by: `careers-industry-core/inc/analytics.php#cic_analytics_flush`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`

### `artifact e2e-report-<wp>-<job>`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `artifact wp-shard-<tree>-<wp>-<job>`

- Written by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `artifact wp-tested-<tree>-newest`

- Read by: `.github/workflows/release.yml#jobs.release`
- Written by: `.github/workflows/e2e.yml#jobs.e2e`

### `artifacts wp-shard-<tree>-newest-*`

- Read by: `.github/workflows/e2e.yml#jobs.e2e`

### `artifacts wp-tested-<tree>-newest`

- Read by: `.github/workflows/release.yml#jobs.plan`

### `auth salt`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_link_make`, `careers-industry-core/inc/accounts/external.php#cic_link_use`

### `bad`

- Written by: `tests/e2e/specs/20-patterns.spec.js#walk`

### `block attribute `step``

- Written by: `careers-industry/assets/js/editor.js#StepEdit`, `careers-industry/assets/js/editor.js#StepEdit.build`, `careers-industry/assets/js/editor.js#StepEdit.onEdit`

### `block attribute `t``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.reset`, `careers-industry/assets/js/editor.js#SectionEdit.set`

### `block attributes`

- Written by: `careers-industry/assets/js/editor.js#SectionEdit`

### `capabilities `cic_directory` and `manage_options``

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`

### `capabilities `cic_events`, `cic_directory`, `cic_propose` and `cic_invite``

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `capability `cic_directory``

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`

### `capability `manage_options``

- Read by: `careers-industry-core/inc/accounts/files.php#cic_file_can_view`

### `ci_contact_tag`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`

### `ci_contact_tag terms`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
- Written by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`, `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`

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

### `contact_invited`

- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`

### `core/block-editor store`

- Read by: `careers-industry/assets/js/editor.js#SectionEdit`, `careers-industry/assets/js/editor.js#StepEdit`, `careers-industry/assets/js/editor.js#useEditorInfo`

### `core/editor store`

- Read by: `careers-industry/assets/js/editor.js#useEditorInfo`

### `cron event cic_adv_refresh`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_fetch`

### `current user`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`, `careers-industry/inc/site-text.php#ci_text_save`

### `display_name`

- Read by: `careers-industry/inc/guide-layout.php#ci_gl_history`

### `document.hidden`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`

### `expo_<id>`

- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`

### `expo_survey_<id>`

- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `form`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#post`

### `get_current_screen()`

- Read by: `careers-industry-core/inc/admin-ui.php#cic_ui_here`

### `git diff --no-renames --name-only HEAD^1 HEAD`

- Read by: `.github/workflows/e2e.yml#jobs.changes`

### `html.cic-rel-locked`

- Written by: `careers-industry-core/assets/relationships-panel.js#open`

### `job outputs publish, tree, run`

- Written by: `.github/workflows/release.yml#jobs.plan`

### `layouts handed to `onChange``

- Written by: `careers-industry/assets/js/editor.js#ResumeLayoutPanel`, `careers-industry/assets/js/editor.js#ResumeLayoutPanel.save`

### `localStorage cicRelFolds`

- Read by: `careers-industry-core/assets/relationships-panel.js#saved`
- Written by: `careers-industry-core/assets/relationships-panel.js#remember`

### `location.hash`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#route`, `careers-industry/assets/js/tour.js#tab`
- Written by: `careers-industry/assets/js/tour.js#show`

### `location.hash #org-{id} or #contact-{id}`

- Written by: `careers-industry-core/assets/relationships.js#R.open`

### `location.hash removed with history.replaceState`

- Written by: `careers-industry-core/assets/relationships-panel.js#close`

### `lock adv_book`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_create`

### `lock adv_req_<id>`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status`

### `matchMedia`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `nav_menu`

- Read by: `careers-industry/inc/menus.php#ci_menus_seed`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_menus_seed`

### `needs.plan.outputs tree, run`

- Read by: `.github/workflows/release.yml#jobs.release`

### `object cache post_meta/<id>`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status`

### `open, net`

- Read by: `tests/e2e/helpers.js#watchQuiet.quiet`

### `org_list_<organization id>`

- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`

### `orgs_move`

- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `out`

- Written by: `tests/e2e/specs/12-blocks.spec.js#walk`, `tests/e2e/specs/15-convert.spec.js#walk`

### `out.names, out.bad`

- Written by: `tests/e2e/specs/14-site-parts.spec.js#walk`

### `output test`

- Written by: `.github/workflows/e2e.yml#jobs.changes`

### `p.rev`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#openForm`

### `page.url()`

- Read by: `tests/e2e/specs/14-site-parts.spec.js#fresh`

### `pageerror`

- Read by: `tests/e2e/helpers.js#watchErrors`

### `prefers-color-scheme: dark`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.effTheme`

### `prefers-reduced-motion`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.countTo`, `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`

### `props`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

### `props.defaults`

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`

### `ref `focusAnn``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`

### `ref `selfTitle``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.onEdit`

### `ref `softT`, the waiting timer`

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`

### `ref `tNow``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.reset`

### `refs `stepNow` and `self``

- Written by: `careers-industry/assets/js/editor.js#StepEdit.onEdit`

### `refs `tNow` and `self``

- Written by: `careers-industry/assets/js/editor.js#SectionEdit.set`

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

### `settings errors`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_hub`

### `site.base`

- Read by: `tests/e2e/global-setup.js#module.exports`, `tests/e2e/global-teardown.js#module.exports`

### `step outputs present, alias`

- Written by: `.github/workflows/docs.yml#jobs.deploy`

### `term meta ci_degree`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `the Member's account`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`

### `the Members' accounts`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`

### `the REST server's routes`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_rest_gate`

### `the WordPress account`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`

### `the `asking` and `picking` states`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.k`

### `the `editing` state and `editRef``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`

### `the `editing` state and the draft `D``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`

### `the `editing` state, `editRef`, `R.current.editHost`/`editEl`/`focusNext``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`

### `the `fmt`, `stp` and `pid` states, the selection and `picking``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`

### `the `histNote` state`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`

### `the `hist` state`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.loadHist`

### `the `pathways_convert` lock`

- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`

### `the `pid` state and the selection`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`

### `the `stp`, `picking`, `rmAsk` and `pid` states, and the selection`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`

### `the `type`, `pid`, `editing` and `cpFrom` states, and the selection`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`

### `the `wordpress` container's log`

- Read by: `tests/e2e/sites.sh#logs`

### `the account`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`, `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `the account in `subject_id``

- Read by: `careers-industry-core/inc/accounts/core.php#cic_log_subject`

### `the account's email`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`

### `the account's password`

- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `the account's role`

- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `the account's roles`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`

### `the account's roles and capabilities`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`

### `the accounts in `subject_id` and `actor_id``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_log_table`

### `the activity log: people_logged`

- Written by: `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`

### `the address`

- Written by: `careers-industry-core/assets/relationships-knowledge.js#address`, `careers-industry/assets/js/account.js#openDeep`

### `the address bar and history entry`

- Written by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`

### `the alum's account`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

### `the answer's page`

- Read by: `tests/e2e/specs/47-people-known.spec.js#post`

### `the answer's status, headers and body`

- Read by: `tests/e2e/specs/56-coming-soon.spec.js#isRefused`, `tests/e2e/specs/56-coming-soon.spec.js#isSoonResponse`

### `the author's account (display name)`

- Read by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_by`

### `the block editor preference core/edit-post welcomeGuide`

- Written by: `tests/e2e/specs/33-site-events.spec.js#newEventEditor`, `tests/e2e/specs/35-review-events-on-events.spec.js#detailsBox`

### `the block editor's undo history`

- Written by: `careers-industry/assets/js/editor.js#useLive.input`

### `the captured mail, GET /wp-json/ci-e2e/v1/mail`

- Read by: `tests/e2e/specs/45-staff-tasks.spec.js#mailsTo`

### `the clock`

- Read by: `careers-industry/assets/js/sections/expo-live.js#now`, `careers-industry/assets/js/sections/expo-live.js#tick`, `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`

### `the current Expo`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

### `the current screen`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_menu_current`

### `the draft `D``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.slugOf`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`

### `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.backward`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt.put`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setHeight`

### `the draft `D`: `[type][F].order``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`

### `the draft `D`: `[type][fmt].order``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setOrder`

### `the draft `D`: `_master[fmt]``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setMaster`

### `the drag in progress, `drag``

- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.down`

### `the editor’s form`

- Read by: `careers-industry-core/assets/relationships-plans.js#readForm`

### `the event it is given`

- Written by: `careers-industry/assets/js/analytics.js#clean`

### `the guide's steps `SH``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.groupOf`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`

### `the inviter's and the new person's accounts`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_event`

### `the list of people`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`

### `the message`

- Read by: `careers-industry/assets/js/editor.js#onMsg`

### `the object cache: options cic_people_held and cic_people_done, and notoptions`

- Written by: `careers-industry-core/inc/relationships/people.php#cic_people_lock`

### `the page selection`

- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.selectText`

### `the page's address`

- Written by: `careers-industry-core/assets/relationships-tasks.js#setUrl`

### `the panel's React state`

- Written by: `careers-industry/assets/js/block-options.js#apply`

### `the panel's full`

- Read by: `careers-industry-core/assets/relationships-panel.js#plain`

### `the properties object it is given`

- Written by: `careers-industry/assets/js/analytics.js#cleanProps`

### `the request's method and route`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_rest_gate`

### `the requester's account`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `the run's functions`

- Written by: `dev/checks.php#lift`

### `the section's inner blocks`

- Written by: `careers-industry/assets/js/editor.js#SectionEdit`

### `the selection (`sel` and `selRef`), `drag`, `R.current.lastDown``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`

### `the selection (`sel`)`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.dbl`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`

### `the selection (`sel`) and the `editing` state`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`

### `the selection (`sel`) and the `picking` state`

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`

### `the sender's account`

- Read by: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`

### `the sending account`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `the signed-in account`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_front_data`, `careers-industry-core/inc/coming-soon.php#cic_soon_no_oembed_discovery`, `careers-industry-core/inc/coming-soon.php#cic_soon_rest_gate`

### `the signed-in user`

- Read by: `careers-industry-core/inc/accounts/signin.php#cic_me_front`, `careers-industry/inc/chrome.php#ci_account_button`

### `the signed-in user's email`

- Read by: `careers-industry-core/inc/emails.php#cic_email_edit_page`

### `the site's containers and its `wp` volume`

- Written by: `tests/e2e/sites.sh#down`

### `the student's account`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_card`

### `the student's user`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`

### `the tab's address`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#leaveFor`

### `the tab’s list of templates (S.tpls)`

- Written by: `careers-industry-core/assets/relationships-plans.js#keep`

### `the template_redirect backstop`

- Written by: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`

### `the test mailbox`

- Read by: `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp`

### `the test page's HTML, in the browser`

- Written by: `tests/e2e/specs/29-expo-day.spec.js#asLanding`, `tests/e2e/specs/29-expo-day.spec.js#withMenu`

### `the user`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`

### `the value `v``

- Written by: `careers-industry/assets/js/field-editor.js#editor`

### `the window's draft `D``

- Read by: `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
- Written by: `careers-industry/assets/js/editor.js#ResumeGuideWindow`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.lay`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`, `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`

### `the wording `TT``

- Read by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editRow`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`

### `the wp_head hook`

- Written by: `careers-industry-core/inc/coming-soon.php#cic_soon_no_oembed_discovery`

### `this.dataCache`

- Written by: `careers-industry/assets/js/qr.js#fn.makeImpl`

### `this.dataList`

- Written by: `careers-industry/assets/js/qr.js#fn.addData`

### `this.moduleCount`

- Written by: `careers-industry/assets/js/qr.js#fn.makeImpl`

### `this.modules`

- Written by: `careers-industry/assets/js/qr.js#fn.make`, `careers-industry/assets/js/qr.js#fn.makeImpl`, `careers-industry/assets/js/qr.js#fn.mapData`, `careers-industry/assets/js/qr.js#fn.setupPositionAdjustPattern`, `careers-industry/assets/js/qr.js#fn.setupPositionProbePattern`, `careers-industry/assets/js/qr.js#fn.setupTimingPattern`, `careers-industry/assets/js/qr.js#fn.setupTypeInfo`, `careers-industry/assets/js/qr.js#fn.setupTypeNumber`

### `this.typeNumber`

- Written by: `careers-industry/assets/js/qr.js#fn.make`

### `undo history `H``

- Written by: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`, `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`

### `uploads folder`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir`

### `user accounts`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_staff`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`

### `user by email`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`

### `user's user_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`

### `user_login`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_user_netid`

### `users`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/admin-menu.php#cic_content_recent`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`, `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/privacy.php#cic_priv_person`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`

### `users with the role `ci_alumni``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`

### `users with the role `ci_pending``

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_users`

### `users with the role ci_student`

- Read by: `careers-industry-core/inc/accounts/convert.php#cic_seniors`

### `welcomeGuide`

- Written by: `tests/e2e/specs/34-event-sign-ups.spec.js#openDetails`, `tests/e2e/specs/34-event-sign-ups.spec.js#openEditor`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`

### `what `cic_expo_front_build` reads`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front`

### `whether anyone is signed in`

- Read by: `careers-industry-core/inc/accounts/core.php#cic_acct_visible`

### `whether the person takes part`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`

### `workflow runs`

- Read by: `.github/workflows/release.yml#jobs.plan`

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

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_account_links`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/rest.php#cic_me_advising`, `careers-industry-core/inc/admin-menu.php#cic_menu_counts`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`

### `ci_adv_request, ci_inquiry`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_adv_request, ci_inquiry, ci_job_sub, ci_proposal`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_posts`

### `ci_contact`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`, `careers-industry-core/inc/relationships/import.php#cic_imp_contact_cell`, `careers-industry-core/inc/relationships/import.php#cic_imp_ids`, `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/people.php#cic_people_contacts`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`, `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`
- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`, `careers-industry-core/inc/relationships/import.php#cic_imp_write`, `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`, `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`

### `ci_contact, ci_touchpoint and the options cic_people_held and cic_people_done`

- Written by: `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`

### `ci_conv_before`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_before_delete`, `careers-industry/inc/convert-admin.php#ci_conv_before_get`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`, `careers-industry/inc/convert-admin.php#ci_conv_restore`

### `ci_employer, ci_community`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`

### `ci_employer, ci_community, ci_alumni`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`, `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_delete`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `ci_event`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`, `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`, `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`, `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`, `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`, `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_event_by_key`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/relationships/import.php#cic_imp_event_name`, `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`, `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`, `careers-industry-core/inc/relationships/tasks.php#cic_task_events`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`, `careers-industry-core/inc/reviews/events.php#cic_rev_front`, `careers-industry-core/inc/reviews/events.php#cic_rev_url`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry/inc/event-page.php#ci_render_event`, `careers-industry/inc/setup.php#ci_meta_description`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `ci_industry`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_industry_choices`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/collections.php#cic_render_field`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_industry, ci_pathway, ci_role, ci_portfolio`

- Read by: `careers-industry-core/inc/site-data.php#cic_site_data`

### `ci_inquiry`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`, `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`, `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_fields`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`

### `ci_job`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`, `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`, `careers-industry-core/inc/jobs-store.php#cic_jobs_active`, `careers-industry-core/inc/jobs-store.php#cic_jobs_import`, `careers-industry-core/inc/jobs-store.php#cic_jobs_records`, `careers-industry-core/inc/jobs-store.php#cic_jobs_stored`, `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`, `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_jobs_clear`

### `ci_job_sub`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `ci_job_sub or ci_proposal`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`

### `ci_job_sub, ci_proposal`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_knowledge`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_delete`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`

### `ci_org`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_org_select`, `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/invites.php#cic_invite_allows`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`, `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`, `careers-industry-core/inc/accounts/orgs.php#cic_user_org`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_job_data`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`, `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`, `careers-industry-core/inc/relationships/import.php#cic_imp_ids`, `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`, `careers-industry-core/inc/relationships/import.php#cic_imp_own`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_is`, `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`, `careers-industry-core/inc/relationships/saved.php#cic_sj_look`, `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`, `careers-industry-core/inc/relationships/trash.php#cic_org_trash_refusal`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_create`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`, `careers-industry-core/inc/relationships/import.php#cic_imp_write`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_prospect`, `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `ci_org, ci_contact`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`, `careers-industry-core/inc/relationships/trash.php#cic_rel_untrash_status`
- Written by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_trash_one`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`

### `ci_pathway`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/collections.php#cic_clean_field`, `careers-industry-core/inc/collections.php#cic_pick_options`, `careers-industry-core/inc/collections.php#cic_render_field`, `careers-industry-core/inc/pathways.php#cic_pathway_in_use`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/pathways.php#cic_pathways_convert`, `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_pathway, ci_industry`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_address`, `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`, `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`, `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`, `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`, `careers-industry-core/inc/pathway-pages.php#cic_pp_staff_link`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `ci_pathway, ci_role, ci_industry`

- Read by: `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`, `careers-industry-core/inc/pathways-admin.php#cic_pw_state`

### `ci_plan_tpl`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_ids`, `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`, `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`, `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/import.php#cic_imp_write`, `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`, `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`, `careers-industry-core/inc/relationships/plans.php#cic_plan_save`

### `ci_portfolio`

- Written by: `careers-industry-core/inc/seed.php#cic_seed_samples`

### `ci_portfolio, ci_pathway, ci_role, ci_industry`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_content_page`

### `ci_portfolio, ci_pathway, ci_role, ci_industry, ci_org`

- Read by: `careers-industry-core/inc/collections.php#cic_is_collection_post`

### `ci_proposal`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`

### `ci_rel_note`

- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`, `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`, `careers-industry-core/inc/relationships/touchpoints.php#cic_note_update`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_contact_deleting`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_erase_for_contact`

### `ci_role`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/pathways.php#cic_pathway_role_count`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_pathways`

### `ci_snap`

- Read by: `careers-industry/inc/blocks.php#ci_render_view`, `careers-industry/inc/snapshot.php#ci_snapshot_infos`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_posts`, `careers-industry/inc/snapshot.php#ci_snapshot_put`, `careers-industry/inc/snapshot.php#ci_snapshot_read_post`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_put`

### `ci_task`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_home_task_rows`, `careers-industry-core/inc/relationships/admin.php#cic_plan_step_rows`, `careers-industry-core/inc/relationships/import.php#cic_imp_ids`, `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_open_steps`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`, `careers-industry-core/inc/relationships/plans.php#cic_plan_tasks`, `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`, `careers-industry-core/inc/relationships/tasks.php#cic_task_list`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`, `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`, `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`, `careers-industry-core/inc/relationships/import.php#cic_imp_write`, `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`, `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`, `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`, `careers-industry-core/inc/relationships/plans.php#cic_plan_start`, `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_contact_deleting`, `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`, `careers-industry-core/inc/relationships/tasks.php#cic_task_erase_for_contact`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `ci_touchpoint`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_ids`, `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_posts`
- Written by: `careers-industry-core/inc/relationships/import.php#cic_imp_write`, `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_contact_deleting`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_erase_for_contact`

### `nav_menu_item`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_tree_build`
- Written by: `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/menus.php#ci_menus_seed`

### `page`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/accounts/policies.php#cic_policy_url`, `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/pathway-pages.php#cic_pp_base`, `careers-industry-core/inc/pathway-pages.php#cic_pp_view`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/blocks.php#ci_render_view`, `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_can`, `careers-industry/inc/convert-admin.php#ci_conv_candidates`, `careers-industry/inc/convert-admin.php#ci_conv_preview_url`, `careers-industry/inc/convert.php#ci_conv_page`, `careers-industry/inc/convert.php#ci_conv_wording`, `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/guide-layout.php#ci_gl_history`, `careers-industry/inc/menus.php#ci_expo_menu_seed`, `careers-industry/inc/menus.php#ci_expo_menu_v2`, `careers-industry/inc/menus.php#ci_menu_add_page_item`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/pages.php#ci_current_view`, `careers-industry/inc/pages.php#ci_page_url`, `careers-industry/inc/sections.php#ci_is_section_page`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/sections.php#ci_page_blocks`, `careers-industry/inc/sections.php#ci_page_blocks_build`, `careers-industry/inc/sections.php#ci_page_intro`, `careers-industry/inc/sections.php#ci_parsed_blocks`, `careers-industry/inc/sections.php#ci_view_to_sections`, `careers-industry/inc/setup.php#ci_front_data`, `careers-industry/inc/setup.php#ci_needs_guides`, `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`, `careers-industry/inc/shared-text.php#ci_shared_freeze`, `careers-industry/inc/shared-text.php#ci_shared_migrate`, `careers-industry/inc/shared-text.php#ci_shared_text`, `careers-industry/inc/snapshot.php#ci_snapshot_pages`, `careers-industry/inc/snapshot.php#ci_snapshot_sig`, `careers-industry/inc/snapshot.php#ci_snapshot_url`, `careers-industry/inc/snapshot.php#ci_snapshots_page`, `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`, `tests/e2e/specs/09-editing.spec.js#setWording`
- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`, `careers-industry/assets/js/editor.js#SectionEdit.onEdit`, `careers-industry/inc/convert-admin.php#ci_conv_apply`, `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/pages.php#ci_create_pages`, `careers-industry/inc/sections.php#ci_migrate_sections`, `careers-industry/inc/shared-text.php#ci_shared_migrate`, `tests/e2e/specs/09-editing.spec.js#mk`, `tests/e2e/specs/09-editing.spec.js#restore`, `tests/e2e/specs/09-editing.spec.js#setWording`, `tests/e2e/specs/12-blocks.spec.js#make`, `tests/e2e/specs/13-features-in-blocks.spec.js#makePage`, `tests/e2e/specs/19-features.spec.js#copyOf`, `tests/e2e/specs/21-motion.spec.js#drop`, `tests/e2e/specs/21-motion.spec.js#makePage`

### `page, ci_role, ci_industry and the collections' post types`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_content_recent`

### `post`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`, `careers-industry/inc/setup.php#ci_meta_description`

### `post_title`

- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`

### `revision`

- Read by: `careers-industry/inc/convert-admin.php#ci_conv_restore`, `careers-industry/inc/guide-layout.php#ci_gl_history`
- Written by: `careers-industry/inc/convert-admin.php#ci_conv_apply`

### `the Event's or Expo's tasks`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`

### `the Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`

### `the My Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`

### `the given post type`

- Read by: `careers-industry-core/inc/seed.php#cic_seed_post`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_post`

### `the queried post`

- Read by: `careers-industry/inc/menus.php#ci_expo_menu_wanted`, `careers-industry/inc/sections.php#ci_section_files`

### `wp_block`

- Read by: `careers-industry/inc/sections.php#ci_section_files`

### `wp_template_part`

- Read by: `careers-industry/inc/parts.php#ci_parts_save`
- Written by: `careers-industry/inc/parts.php#ci_parts_migrate`, `careers-industry/inc/parts.php#ci_parts_save`, `tests/e2e/specs/14-site-parts.spec.js#revert`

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

- Read by: `careers-industry/assets/js/editor.js#SectionEdit`, `careers-industry/inc/guide-layout.php#ci_gl_history`, `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`
- Written by: `careers-industry/assets/js/editor.js#SectionEdit`

### `_ci_snapshot`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_load`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_delete`, `careers-industry/inc/snapshot.php#ci_snapshot_load`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`, `careers-industry/inc/snapshot.php#ci_snapshot_put`

### `_ci_snapshot_info`

- Read by: `careers-industry/inc/snapshot.php#ci_snapshot_infos`, `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`
- Written by: `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`

### `_ci_snapshot_info, _ci_snapshot, _ci_conv_before`

- Written by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `_ci_snippet`

- Read by: `careers-industry/inc/setup.php#ci_meta_description`, `careers-industry/inc/snippet.php#ci_snippet`, `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`, `tests/e2e/specs/09-editing.spec.js#meta`
- Written by: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`, `tests/e2e/specs/09-editing.spec.js#mk`, `tests/e2e/specs/09-editing.spec.js#restore`

### `_cic_ev_dup_of`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_cic_ev_first`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_status`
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

### `_cic_plan_declined`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
- Written by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`

### `_cic_policy_adopted`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Written by: `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`

### `_edit_last`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_content_recent`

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

### `ci_blurb`

- Read by: `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`

### `ci_blurb, ci_about`

- Read by: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

### `ci_created`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_link`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`
- Written by: `careers-industry-core/inc/advising.php#cic_adv_create_locked`

### `ci_decided`

- Written by: `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`

### `ci_email`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_account_links`, `careers-industry-core/inc/accounts/manage.php#cic_me_owns`, `careers-industry-core/inc/accounts/rest.php#cic_me_advising`, `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`, `careers-industry-core/inc/privacy.php#cic_priv_posts`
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

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_status`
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

### `ci_pathway_gd, ci_pathway_id`

- Read by: `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`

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

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`, `careers-industry-core/inc/admin-menu.php#cic_menu_counts`, `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/advising.php#cic_adv_expire_pending`, `careers-industry-core/inc/advising.php#cic_adv_holds`, `careers-industry-core/inc/advising.php#cic_adv_open_for`, `careers-industry-core/inc/advising.php#cic_adv_req`, `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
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

### `cic_contact_*`

- Read by: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`, `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`, `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`

### `cic_contact_address`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_class_year`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_connected`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`, `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`

### `cic_contact_degree`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_email`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_invite_form`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/people.php#cic_people_contacts`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_invite`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_for_invite`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`

### `cic_contact_kept`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`

### `cic_contact_linkedin`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_maybe`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_maybe_list`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`, `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`, `careers-industry-core/inc/relationships/connect.php#cic_contact_drop_maybe`, `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`

### `cic_contact_not`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`

### `cic_contact_org`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`, `careers-industry-core/inc/relationships/people.php#cic_people_fill`

### `cic_contact_org, cic_contact_past_orgs`

- Written by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`

### `cic_contact_past_orgs`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`, `careers-industry-core/inc/relationships/import.php#cic_imp_set_past`

### `cic_contact_phone`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`

### `cic_contact_title`

- Read by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`, `careers-industry-core/inc/relationships/people.php#cic_people_fill`

### `cic_contact_user`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`, `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`, `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`, `careers-industry-core/inc/relationships/connect.php#cic_contact_for_invite`, `careers-industry-core/inc/relationships/connect.php#cic_contact_ids_for_user`, `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`, `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`, `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_boxes`, `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_keep_title`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Written by: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`, `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`

### `cic_decided`

- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_domains`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`, `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_create`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`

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

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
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

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_box`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_unlink`

### `cic_ev_signup`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_start`

- Read by: `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`, `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`, `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`, `careers-industry-core/inc/relationships/tasks.php#cic_task_events`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_type`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_expo_logo`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
- Written by: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`

### `cic_job`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`

### `cic_job_closed`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`

### `cic_job_first`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`

### `cic_job_hidden`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`

### `cic_job_key`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`

### `cic_job_state`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`

### `cic_kind`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_kp_by`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`

### `cic_kp_event`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`

### `cic_kp_expo`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`

### `cic_kp_kind`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`

### `cic_kp_org`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`

### `cic_kp_rev`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Written by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`

### `cic_live_at`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_note_contact`

- Read by: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`

### `cic_note_org`

- Read by: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`

### `cic_org`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`, `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`

### `cic_org_employer`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`

### `cic_org_focus`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_industries`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_level`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/relationships/admin.php#cic_rel_box`, `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`, `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_org_list_req`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/rest.php#cic_rel_listed`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_link`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_org_listed`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/relationships/rest.php#cic_rel_listed`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_listed, _thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`

### `cic_org_listed, cic_org_level`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`

### `cic_org_listed, cic_org_list_req, cic_org_strip`

- Written by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`

### `cic_org_listed, cic_org_strip and the other details`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`

### `cic_org_loc`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Written by: `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_majors`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_site`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`, `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`, `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors`

- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks, cic_org_list_req, _thumbnail_id`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`

### `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks, cic_org_list_req`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `cic_org_strip`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/seed.php#cic_seed_employers`

### `cic_org_summary`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`

### `cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Written by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_pay_min`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_relationship`

- Read by: `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_default`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_changed`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_deleted`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Written by: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`, `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`

### `cic_reply`

- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_status`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`, `careers-industry-core/inc/accounts/submissions.php#cic_job_status`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_task_auto`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_check`

- Read by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`

### `cic_task_checklist`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_contact`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_done_by`

- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_done_on`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_due`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Written by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`, `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_event`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`, `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`, `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_event, cic_task_expo`

- Read by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`

### `cic_task_event, cic_task_expo, cic_task_tpl, cic_task_status, cic_task_check`

- Read by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_open_steps`

### `cic_task_expo`

- Read by: `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_links`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_next`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`

### `cic_task_offset`

- Read by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Written by: `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`

### `cic_task_offset, cic_task_check`

- Written by: `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`

### `cic_task_org`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_overdue_mailed`

- Read by: `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Written by: `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_owner`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_repeat`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_series`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`

### `cic_task_status`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Written by: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_status, cic_task_done_on, cic_task_done_by`

- Written by: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`

### `cic_task_step`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`

### `cic_task_tpl`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`, `careers-industry-core/inc/relationships/plans.php#cic_plan_of`, `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`, `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

### `cic_task_tpl, cic_task_step`

- Written by: `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`

### `cic_task_tpl, cic_task_step, cic_task_event, cic_task_expo`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`

### `cic_tp_contact`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`

### `cic_tp_date`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`

### `cic_tp_kind`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`

### `cic_tp_org`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
- Written by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`

### `cic_tp_source`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_sources`
- Written by: `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`

### `cic_tpl_dropped`

- Read by: `careers-industry-core/inc/relationships/plans.php#cic_plan_drop`, `careers-industry-core/inc/relationships/plans.php#cic_plan_dropped`
- Written by: `careers-industry-core/inc/relationships/plans.php#cic_plan_drop`, `careers-industry-core/inc/relationships/plans.php#cic_plan_start`, `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`

### `cic_tpl_steps`

- Read by: `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`, `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`, `careers-industry-core/inc/relationships/import.php#cic_imp_values`, `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
- Written by: `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`, `careers-industry-core/inc/relationships/plans.php#cic_plan_save`

### `cic_type`

- Read by: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`, `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_org_create`

### `cic_type, cic_domains`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Written by: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`

## request

### `$_GET`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_search`

### `$_GET['program']`

- Read by: `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`

### `$_GET['program'], $_GET['stage'], $_GET['view']`

- Read by: `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`

### `$_GET['s'], $_GET['paged']`

- Read by: `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`, `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`

### `$_GET['view'], $_GET['program'], $_GET['industry'], $_GET['kind']`

- Read by: `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`

### `$_GET[cic_<field key>]`

- Read by: `careers-industry-core/inc/collections.php#cic_render_field`

### `$_GET[email]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_settings_page`

### `$_GET[major]`

- Read by: `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`

### `$_GET[move]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`

### `$_GET[msg]`

- Read by: `careers-industry-core/inc/emails.php#cic_email_edit_page`

### `$_GET[page]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_menu_current`

### `$_GET[paged]`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_pager`, `careers-industry-core/inc/helpers.php#cic_list_q`

### `$_GET[post_type]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_contacts_table_moved`, `careers-industry-core/inc/pathways-admin.php#cic_pathways_lists_moved`

### `$_GET[s]`

- Read by: `careers-industry-core/inc/helpers.php#cic_list_q`

### `$_GET[settings-updated]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_hub`

### `$_GET[tab]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_hub`, `careers-industry-core/inc/admin-menu.php#cic_menu_current`, `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`

### `$_GET[user]`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_menu_current`

### `$_SERVER[DOCUMENT_ROOT]`

- Read by: `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`

### `$_SERVER[REMOTE_ADDR]`

- Read by: `careers-industry-core/inc/helpers.php#cic_client_ip`, `careers-industry-core/inc/helpers.php#cic_rate_key`

### `$_SERVER[REQUEST_METHOD]`

- Read by: `careers-industry-core/inc/helpers.php#cic_is_post`

### `$in`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`

### `GET ci/v1/rel/tasks`

- Read by: `careers-industry-core/assets/relationships-tasks.js#load`

### `GET ci/v1/rel/tasks/feed`

- Read by: `careers-industry-core/assets/relationships-tasks.js#drawFeed`

### `GET ci/v1/rel/templates`

- Read by: `careers-industry-core/assets/relationships-plans.js#load`, `tests/e2e/specs/46-event-plans.spec.js#templatesNow`

### `Gamma Studio's saved fields`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#meta`

### `HTTP referer`

- Read by: `careers-industry-core/inc/helpers.php#cic_flash_back`

### `HTTP_HOST`

- Read by: `careers-industry/inc/chrome.php#ci_render_header`, `careers-industry/inc/menus.php#ci_expo_menu_front`

### `HTTP_HOST and REQUEST_URI`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_render`

### `REMOTE_ADDR`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`

### `REQUEST_URI`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`, `careers-industry/inc/chrome.php#ci_render_header`, `careers-industry/inc/menus.php#ci_expo_menu_front`

### `[{ id, kind, name, status, page, slug, old, url }]`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#state`

### `_wpnonce`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`, `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### ``id`, the newest post of that type, or 0`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#latest`

### ``ids`, every organization with that name`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#orgIds`

### ``student2`'s card in the list and the full card`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#cards`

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

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`, `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry-core/inc/reviews/events.php#cic_rev_requested`, `careers-industry/inc/snapshot.php#ci_snapshot_html`, `careers-industry/inc/snapshot.php#ci_snapshot_mount`, `careers-industry/inc/snapshot.php#ci_snapshot_request`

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

### `cic_org_level`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`

### `cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_people_kind, cic_people_id`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`

### `cic_perms_do`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `cic_plan_box_nonce`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`

### `cic_plan_offered`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`

### `cic_plan_tpl`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`, `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`

### `cic_plan_tpl, cic_plan_expo, cic_plan_event`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`

### `cic_pub`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`

### `cic_rel_manage`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`

### `cic_rel_nonce`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`

### `cic_rel_on`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`

### `cic_rel_perm_do`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`

### `cic_rel_settings_do`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`

### `cic_relationship`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`

### `cic_rev_do`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `cic_tasks`

- Read by: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`

### `cic_type`

- Read by: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`

### `cid, role, _wpnonce`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`

### `cid, uid, _wpnonce`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect_post`, `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`

### `copy, copy_schedule, copy_from`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`

### `csv`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`

### `date, open, close, status, reg_close, signup_close, pitch_close, early_from, early_to, title, venue, address, intro`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`

### `delete`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `each Reviewer's `times` labels`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#timesOf`

### `each answer's status, and the booking's message`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#publicly`

### `email`

- Read by: `careers-industry/assets/js/account.js#renderSignin`

### `ev`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`

### `ev, id, what, to, undo, slot, email, q, areas`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `event`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`

### `expo`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`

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

### `id, and whichever of title, kind, text, events, expos, orgs were sent`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`

### `interest`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.mount`

### `invite`

- Read by: `careers-industry/assets/js/account.js#renderJoin`

### `is_feed(), is_embed()`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`

### `item`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`

### `key`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`

### `key, email, name`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`

### `key, ts`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_signups_page`

### `kind`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`

### `kind, action, value, ids`

- Read by: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`

### `kp_event, kp_expo and kp_org`

- Read by: `careers-industry-core/assets/relationships-knowledge.js#route`

### `list`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#signUp`

### `location.hash`

- Read by: `careers-industry/assets/js/account.js#tabFromHash`, `careers-industry/assets/js/site.js#window.CI_SITE.mount`, `careers-industry/assets/js/site.js#window.CI_SITE.route`

### `location.href`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`

### `location.search`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `login`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`

### `m`

- Read by: `careers-industry/assets/js/account.js#loadAccount`, `careers-industry/assets/js/account.js#renderSignin`

### `mode, room, tbl, public`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`

### `name`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_prospect`

### `name and the fields in CIC_REL_CONTACT_KEYS`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`

### `name, capacity, sort`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`

### `name, price, benefits, tables, qty, sort, active`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`

### `name, relationship, site, loc, domains`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`

### `netid, first, last`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `on, email`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`

### `org`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`

### `org and contact`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_about`

### `overwrite`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`

### `p, page_id, name, pagename, post_type, attachment, attachment_id, subpost, subpost_id, author, author_name`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_gate`

### `package_id, looking, disciplines, website, reps`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

### `paged`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `panel, do, sig`

- Read by: `careers-industry/assets/js/sections/expo-live.js#panelQuery`

### `pathways[].status`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#status`

### `perm`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `pglayout`

- Read by: `careers-industry/assets/js/guides.js#window.CI_GUIDES`

### `post_date`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_date_gmt`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_status`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `preview`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry/inc/snapshot.php#ci_snapshot_html`, `careers-industry/inc/snapshot.php#ci_snapshot_mount`

### `q`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_from_post`, `careers-industry/assets/js/site.js#window.CI_SITE.mount`

### `r`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`

### `r, t, survey, w, sig, rep, panel, do, optout`

- Read by: `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`

### `rep, t`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repQuery`

### `rev`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`

### `rid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`

### `role`

- Read by: `careers-industry/assets/js/account.js#renderJoin`

### `s`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `saved`

- Read by: `careers-industry-core/inc/privacy.php#cic_privacy_settings`, `careers-industry/inc/site-text.php#ci_footer_page`

### `series`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `show`

- Read by: `careers-industry-core/inc/advising.php#cic_adv_admin_page`

### `shown`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#ticked`

### `sid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`

### `site, loc, summary, focus, industries, majors`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`

### `status`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_form`, `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`

### `student`

- Read by: `careers-industry/assets/js/account.js#openDeep`

### `survey, sig`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`

### `t`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`, `careers-industry/assets/js/account.js#renderSignin`

### `tab`

- Read by: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_told_notice`, `careers-industry-core/inc/relationships/page.php#cic_rel_app_here`

### `tab, user, msg`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`

### `the Expo's public start and end, and its Review Event row`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#moveExpo`

### `the HTML it ends on`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#forge`

### `the IDs of the old entries it made`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#legacySeed`

### `the `event-rev` answer`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#rev`

### `the account data`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#me`

### `the address's event and #task-id`

- Read by: `careers-industry-core/assets/relationships-tasks.js#show`

### `the final status and the answer's text`

- Read by: `tests/e2e/specs/33-site-events.spec.js#nothing`

### `the list of Events`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#listed`, `tests/e2e/specs/34-event-sign-ups.spec.js#row`

### `the list of upcoming Events`

- Read by: `tests/e2e/specs/33-site-events.spec.js#listed`

### `the main query`

- Read by: `careers-industry/inc/blocks.php#ci_render_page_area`

### `the named parameters`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_body`

### `the organization's saved fields`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#meta~2`

### `the page address`

- Read by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`, `careers-industry/assets/js/sections/expo-live.js#isMyExpo`, `careers-industry/assets/js/sections/expo-live.js#onLanding`, `careers-industry/assets/js/sections/expo-live.js#samePage`, `careers-industry/assets/js/sections/expo-live.js#signinHref`

### `the public list of Events`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#kept`

### `the request's body`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_body`

### `the reset organization's `id``

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#reset`

### `the response and its text`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#calendar`

### `the route's status and JSON body`

- Read by: `tests/e2e/specs/32-partner-orgs.spec.js#api`, `tests/e2e/specs/32-partner-orgs.spec.js#postLogo`

### `the status and the JSON answer`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#rest`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#rest`

### `the status and the JSON body`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#rest`

### `the status and the `Location` header`

- Read by: `tests/e2e/specs/33-site-events.spec.js#head`

### `the status, the title and the `Cache-Control` header`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#shape`

### `title`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`

### `title, kind, text, events, expos, orgs`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`

### `title, start, end, space_id, audience, fixed`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`

### `to`

- Read by: `careers-industry/assets/js/account.js#signinTo`

### `token`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_token`

### `tour=menu`

- Read by: `careers-industry/assets/js/tour.js#boot`

### `turnstile`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`

### `type`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `u`

- Read by: `careers-industry/assets/js/account.js#renderSignin`

### `user`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `user, over`

- Read by: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`

### `user, users[], role, org, note, ext[], bulk_decision, major, major_other, grad_year, title, confirm, to, alumni_ok, sub, e_title, e_company, e_location, e_term, e_pay, e_pay_min, e_pay_max, e_pay_period, e_benefits, e_note, email`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`

### `view`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `w`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

### `website`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_bot_check`

### `whether the answer was a success`

- Read by: `tests/e2e/specs/37-pathways.spec.js#set`

### `who`

- Read by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`

### `wp`

- Read by: `.github/workflows/e2e-suite.yml#jobs.shards`

### `{ error }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#save~2`

### `{ events, reviewers, sessions, waitlist, answers, all }`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#carried`

### `{ exists }`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#exists`

### `{ gone, cancelled, mailed, start, series, rows, all }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#signups`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#signups`

### `{ id }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#userId`

### `{ id, key } or { error }`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#duplicate`

### `{ id, key, url, slug, thumb, error }`

- Read by: `tests/e2e/specs/33-site-events.spec.js#event`, `tests/e2e/specs/34-event-sign-ups.spec.js#event`, `tests/e2e/specs/35-review-events-on-events.spec.js#save`, `tests/e2e/specs/36-series-and-site-calendar.spec.js#event`

### `{ id, kind, name, status, page, slug, old, url }`

- Read by: `tests/e2e/specs/39-pathway-pages.spec.js#set`

### `{ id, login, kind, stored, shown, asked, share, options }`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#person`

### `{ id, login, password }`

- Read by: `tests/e2e/specs/38-career-interests.spec.js#setPerson`

### `{ jobs, text }`

- Read by: `tests/e2e/specs/40-job-pay.spec.js#feed`

### `{ key, row, counts, reviewers, sessions, live, dates }`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#rev`

### `{ mailed } or { error }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#cancel`, `tests/e2e/specs/35-review-events-on-events.spec.js#cancelEvent`

### `{ nonce }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#nonceOf`

### `{ ok } or { error }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#restore`

### `{ ok: true } or { error }`

- Read by: `tests/e2e/specs/35-review-events-on-events.spec.js#restoreEvent`

### `{ series }`

- Read by: `tests/e2e/specs/36-series-and-site-calendar.spec.js#seriesOf`

### `{ status, body }`

- Read by: `tests/e2e/specs/40-job-pay.spec.js#submit`

### `{ v, similar, pathways, roles }`

- Read by: `tests/e2e/specs/37-pathways.spec.js#state`

### `{ was }`

- Read by: `tests/e2e/specs/34-event-sign-ups.spec.js#remind`

## storage

### `any key it is given`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.get`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.set`

### `ci-pg-fmt`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`

### `ci-pg-type`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`, `careers-industry/assets/js/site.js#window.CI_SITE`

### `ci-remind`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `ci-rg-jump`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE`, `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`

### `ci-rg-prog`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`

### `ci-saved-roles-v2`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/account.js#saveSaved`, `careers-industry/assets/js/site.js#window.CI_SITE`

### `ci-saved-roles-who`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE`, `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`

### `ci-theme`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`

### `ci-tour`

- Read by: `careers-industry/assets/js/tour.js#load`
- Written by: `careers-industry/assets/js/tour.js#clear`, `careers-industry/assets/js/tour.js#save`, `careers-industry/assets/js/tour.js#start`, `tests/e2e/specs/62-site-tour.spec.js#atStop`

### `ci-tour-done`

- Read by: `careers-industry/assets/js/tour.js#landed`
- Written by: `careers-industry/assets/js/tour.js#finish`

### `ci-xyz`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`

### `ijb-filters`

- Read by: `careers-industry/assets/js/site.js#window.CI_SITE`
- Written by: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`

## table

### `SHOW TABLES`

- Read by: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`

### `cic_expo_expos`

- Read by: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`, `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`, `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`, `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`, `careers-industry-core/inc/relationships/tasks.php#cic_task_expos`, `careers-industry-core/inc/relationships/tasks.php#cic_task_row`

### `cic_expo_regs`

- Read by: `careers-industry-core/inc/relationships/people.php#cic_people_exhibitors`

### `cic_invites`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_for_invite`, `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`

### `postmeta`

- Read by: `careers-industry-core/inc/relationships/tasks.php#cic_task_open_counts`, `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_last_dates`

### `posts`

- Read by: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_last_dates`

### `users`

- Read by: `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`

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

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`, `careers-industry-core/inc/expo/expos.php#cic_expo_all`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_current`, `careers-industry-core/inc/expo/expos.php#cic_expo_front`, `careers-industry-core/inc/expo/expos.php#cic_expo_get`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`, `careers-industry-core/inc/expo/returns.php#cic_expo_previous`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_events`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`

### `wp_cic_expo_items`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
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

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`, `careers-industry-core/inc/expo/program.php#cic_expo_item_people`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_get`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`, `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_pitches`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_pitches, wp_cic_expo_people, wp_cic_expo_choices`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_csv`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`, `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_taken`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `wp_cic_expo_regs, wp_cic_expo_expos`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `wp_cic_expo_reps`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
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
- Written by: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`, `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/admin.php#cic_signups_page`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`, `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_run`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_log`, `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`, `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/invites.php#cic_invite_event`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`, `careers-industry-core/inc/accounts/orgs.php#cic_org_create`, `careers-industry-core/inc/accounts/orgs.php#cic_org_link`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`, `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`, `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`, `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`, `careers-industry-core/inc/analytics.php#cic_analytics_erase`, `careers-industry-core/inc/analytics.php#cic_analytics_forget`, `careers-industry-core/inc/emails.php#cic_email_save`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`, `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`

### `wp_cic_mailq`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`, `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_mailq_add`, `careers-industry-core/inc/accounts/core.php#cic_mailq_run`, `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`, `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`, `careers-industry-core/inc/emails.php#cic_email_queue`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_answers`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `wp_cic_rev_events`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_account_reviews`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/booking.php#cic_event_rev`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/relationships/people.php#cic_people_events`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reviewer_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/events.php#cic_rev_event`, `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`, `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`

### `wp_cic_rev_reviewers`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_account_reviews`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`, `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reviewer_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers, wp_cic_rev_events`

- Read by: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`

### `wp_cic_rev_reviewers, wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_save`

### `wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_account_reviews`, `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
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

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`, `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`, `careers-industry/inc/convert-admin.php#ci_conv_before_get`, `careers-industry/inc/convert-admin.php#ci_conv_before_posts`, `careers-industry/inc/convert-admin.php#ci_conv_before_put`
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

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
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
- Written by: `careers-industry-core/inc/accounts/signups.php#cic_signup_move`, `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events.php#cic_events_for_site`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`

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

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`
- Written by: `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`, `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`

### `cic_jobs_<md5 of the feed address>`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobs_active`

- Read by: `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
- Written by: `careers-industry-core/inc/jobs-store.php#cic_jobs_active`, `careers-industry-core/inc/jobs-store.php#cic_jobs_import`, `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_jobs_clear`

### `cic_jobs_fail`

- Read by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`, `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Written by: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`

### `cic_jobsub_public`

- Read by: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Written by: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`

### `cic_lc_<sha256 of the token>`

- Read by: `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_lc_end`, `careers-industry-core/inc/accounts/external.php#cic_lc_put`

### `cic_lf_<md5 of the client address>`

- Read by: `careers-industry-core/inc/security.php#cic_login_limit`
- Written by: `careers-industry-core/inc/security.php#cic_login_limit`

### `cic_menu_counts`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_menu_counts`
- Written by: `careers-industry-core/inc/admin-menu.php#cic_menu_counts`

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
- Written by: `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`, `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`, `careers-industry-core/inc/accounts/convert.php#cic_convert_run`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`, `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`, `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`, `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`, `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`, `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`, `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`, `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/pathways.php#cic_pathways_convert`, `careers-industry-core/inc/privacy.php#cic_priv_groups`, `careers-industry-core/inc/seed.php#cic_seed_all`, `careers-industry-core/inc/site-data.php#cic_bust_site_data`, `careers-industry-core/inc/site-data.php#cic_site_data`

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

### `cic_admin_mode`

- Read by: `careers-industry-core/inc/admin-ui.php#cic_admin_mode`

### `cic_agreed`

- Read by: `careers-industry-core/inc/accounts/policies.php#cic_user_needs_agreement`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`

### `cic_agreed_at`

- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`

### `cic_alum_company`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`

### `cic_alum_program`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_alum_program, cic_alum_year`

- Read by: `careers-industry-core/inc/jobs-tracking.php#cic_track_people`

### `cic_alum_program, cic_alum_year, cic_grad_year`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`

### `cic_alum_year`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_ext_create`

### `cic_analytics_id`

- Read by: `careers-industry-core/inc/analytics.php#cic_analytics_forget`, `careers-industry-core/inc/analytics.php#cic_analytics_front_config`, `careers-industry-core/inc/analytics.php#cic_analytics_id`, `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Written by: `careers-industry-core/inc/analytics.php#cic_analytics_forget`, `careers-industry-core/inc/analytics.php#cic_analytics_front_config`, `careers-industry-core/inc/analytics.php#cic_analytics_id`, `careers-industry-core/inc/analytics.php#cic_analytics_who`

### `cic_approved_at`

- Read by: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_accounts`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`

### `cic_apps`

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`, `careers-industry-core/inc/jobs-tracking.php#cic_track_people`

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

- Read by: `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/manage.php#cic_email_verified`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`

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

- Read by: `careers-industry-core/inc/accounts/external.php#cic_current_pw_check`, `careers-industry-core/inc/accounts/external.php#cic_lock_active`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
- Written by: `careers-industry-core/inc/accounts/external.php#cic_current_pw_check`, `careers-industry-core/inc/accounts/external.php#cic_lock_clear`, `careers-industry-core/inc/accounts/external.php#cic_lock_hit`

### `cic_files`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/files.php#cic_files`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Written by: `careers-industry-core/inc/accounts/files.php#cic_file_remove`, `careers-industry-core/inc/accounts/files.php#cic_file_store`, `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`

### `cic_files, cic_photo`

- Written by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_grad_year`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`, `careers-industry-core/inc/accounts/convert.php#cic_seniors`, `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`, `careers-industry-core/inc/accounts/core.php#cic_is_senior`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`, `careers-industry-core/inc/relationships/saved.php#cic_sj_students`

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

### `cic_major, cic_grad_year`

- Read by: `careers-industry-core/inc/jobs-tracking.php#cic_track_people`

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

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/invites.php#cic_invite_send`, `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`, `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/orgs.php#cic_org_link`, `careers-industry-core/inc/accounts/orgs.php#cic_org_members`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/orgs.php#cic_user_org`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`, `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`, `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/trash.php#cic_org_trash_refusal`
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

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`, `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`, `careers-industry-core/inc/accounts/convert.php#cic_seniors`, `careers-industry-core/inc/accounts/core.php#cic_profile`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`, `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_profile, cic_files, cic_photo, cic_emp_req, cic_saved, cic_apps, cic_expo_no_invites`

- Read by: `careers-industry-core/inc/privacy.php#cic_priv_groups`

### `cic_profile, cic_files, cic_share, cic_org`

- Read by: `careers-industry-core/inc/accounts/reports.php#cic_report`

### `cic_public`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`, `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`

### `cic_rel_manage`

- Read by: `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`, `careers-industry-core/inc/admin-menu.php#cic_knowledge_hub`, `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_section`, `careers-industry-core/inc/relationships/core.php#cic_rel_can`, `careers-industry-core/inc/relationships/core.php#cic_rel_role_changed`, `careers-industry-core/inc/relationships/core.php#cic_rel_set_permission`, `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
- Written by: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`, `careers-industry-core/inc/relationships/core.php#cic_rel_role_changed`, `careers-industry-core/inc/relationships/core.php#cic_rel_set_permission`, `tests/e2e/specs/57-bulk-actions.spec.js#permission`, `tests/e2e/specs/58-contact-bulk-actions.spec.js#permission`, `tests/e2e/specs/60-account-overview.spec.js#givePermission`

### `cic_req_role`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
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

- Read by: `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/accounts/signin.php#cic_me_front`, `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved`, `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`

### `cic_senior_mailed`

- Read by: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
- Written by: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`

### `cic_share`

- Read by: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`, `careers-industry-core/inc/accounts/directory.php#cic_dir_card`, `careers-industry-core/inc/accounts/directory.php#cic_student_shares`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
- Written by: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`

### `cic_site_tour`

- Read by: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`, `tests/e2e/specs/62-site-tour.spec.js#setting`

### `cic_status`

- Read by: `careers-industry-core/inc/accounts/admin.php#cic_pending_users`, `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`, `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`, `careers-industry-core/inc/accounts/core.php#cic_acct_retention`, `careers-industry-core/inc/accounts/core.php#cic_user_status`, `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`, `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`, `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`, `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`, `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
- Written by: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`, `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/external.php#cic_ext_create`, `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`, `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`

### `cic_status, cic_prev_role, cic_req_role, cic_emp_req`

- Read by: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`

### `cic_student_terms`

- Read by: `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`, `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `cic_task_feed`

- Read by: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`, `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_token`
- Written by: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_feed`, `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_token`

### `cic_task_week_mailed`

- Read by: `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Written by: `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`

### `cic_title`

- Read by: `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`, `careers-industry-core/inc/accounts/orgs.php#cic_org_front`, `careers-industry-core/inc/accounts/rest.php#cic_me_data`, `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`, `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`, `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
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

- Read by: `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`, `careers-industry-core/inc/accounts/core.php#cic_user_kind`, `careers-industry-core/inc/accounts/perms.php#cic_can`, `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/accounts/reports.php#cic_report`, `careers-industry-core/inc/admin-menu.php#cic_content_edit`, `careers-industry-core/inc/admin-menu.php#cic_content_page`, `careers-industry-core/inc/admin-menu.php#cic_content_recent`, `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`, `careers-industry-core/inc/admin-menu.php#cic_hub`, `careers-industry-core/inc/admin-menu.php#cic_menu_counts`, `careers-industry-core/inc/advising.php#cic_adv_can_book`, `careers-industry-core/inc/contact.php#cic_inquiry_allowed`, `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`, `careers-industry-core/inc/emails.php#cic_email_settings_page`, `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`, `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`, `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`, `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`, `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`, `careers-industry-core/inc/pathways-admin.php#cic_pw_edit_link`, `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`, `careers-industry-core/inc/relationships/admin.php#cic_rel_admins`, `careers-industry/inc/snapshot.php#ci_snapshot_can`, `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Written by: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`, `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`, `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`, `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
