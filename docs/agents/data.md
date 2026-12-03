# Data

The tables, options, meta, transients, files, request fields and other data the documented functions read and write, from the facts. By kind, then name. Only functions with facts are here (see README.md).

## cookie

### `wp-postpass_`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_password_shown`

## dom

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

### `a form field`

- Read by: `careers-industry/assets/js/sections/review-event.js#fieldKey`

### `a hidden a[download]`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `box.ciHtml`

- Read by: `careers-industry/assets/js/sections/expo-live.js#drawAll`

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

### `the field's box`

- Written by: `careers-industry/assets/js/sections/review-event.js#badField`

### `the pressed button`

- Written by: `careers-industry/assets/js/sections/review-event.js#saveTimes`

## file

### `careers-industry/inc/site-text.json`

- Read by: `careers-industry/inc/expo-pages.php#ci_page_blocks_for`

### `wp-admin/includes/upgrade.php`

- Read by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

## global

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

### `$held`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`

### `$ok`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`

### `$wpdb`

- Read by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/schema.php#cic_expo_tables`, `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`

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

### `CI_SITE.ACCT.account`

- Read by: `careers-industry/assets/js/sections/expo-live.js#profileHref`

### `CI_SITE.ACCT.join`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repInner`

### `CI_SITE.ACCT.signin`

- Read by: `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#signinHref`, `careers-industry/assets/js/sections/expo-live.js#signinLink`

### `CI_SITE.ME`

- Read by: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`, `careers-industry/assets/js/sections/expo-live.js#attBox`, `careers-industry/assets/js/sections/expo-live.js#attInner`, `careers-industry/assets/js/sections/expo-live.js#freshDraft`, `careers-industry/assets/js/sections/expo-live.js#itemButton`, `careers-industry/assets/js/sections/expo-live.js#kind`, `careers-industry/assets/js/sections/expo-live.js#loadMe`, `careers-industry/assets/js/sections/expo-live.js#myInner`, `careers-industry/assets/js/sections/expo-live.js#panelInner`, `careers-industry/assets/js/sections/expo-live.js#pitchBox`, `careers-industry/assets/js/sections/expo-live.js#pitchForm`, `careers-industry/assets/js/sections/expo-live.js#pitchInner`, `careers-industry/assets/js/sections/expo-live.js#pkgButton`, `careers-industry/assets/js/sections/expo-live.js#progInner`, `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`, `careers-industry/assets/js/sections/expo-live.js#regInner`, `careers-industry/assets/js/sections/expo-live.js#repInner`, `careers-industry/assets/js/sections/expo-live.js#signupBox`, `careers-industry/assets/js/sections/expo-live.js#signupInner`, `careers-industry/assets/js/sections/expo-live.js#statusInner`

### `CI_THEME_URI`

- Read by: `careers-industry/inc/event-page.php#ci_event_default_img`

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

### `static $note`

- Read by: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
- Written by: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`

### `static $on_event`

- Read by: `careers-industry-core/inc/reviews/events.php#cic_rev_front`

### `static $slow`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`
- Written by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`

### `static $tz`

- Written by: `careers-industry-core/inc/events.php#cic_ev_tz`

## option

### `admin_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `blogname`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`

### `ci_expo_my_v2`

- Read by: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
- Written by: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`

### `ci_pages`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`, `careers-industry/inc/expo-pages.php#ci_page_blocks_for`

### `cic_acct`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`

### `cic_adv`

- Read by: `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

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

### `cic_notify`

- Read by: `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_rev_areas`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`

### `cic_rev_db`

- Written by: `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `cic_rev_survey`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`, `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

### `cron`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `home`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`, `careers-industry-core/inc/expo/notify.php#cic_expo_ics`

### `permalink_structure`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`, `careers-industry-core/inc/events/routes.php#cic_event_url`

## other

### `CIC_STUDENT_TERMS_VERSION`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `Partner Organization`

- Read by: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`

### `a Blob URL`

- Written by: `careers-industry/assets/js/sections/expo-live.js#saveIcs`

### `current user`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`

### `expo_<id>`

- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`

### `expo_survey_<id>`

- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `rev_book_<event id>`

- Written by: `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`

### `rev_daily`

- Written by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`

### `rev_survey_<sid><who>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `the address bar and history entry`

- Written by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`

### `the clock`

- Read by: `careers-industry/assets/js/sections/expo-live.js#now`, `careers-industry/assets/js/sections/expo-live.js#tick`

### `the current Expo`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

### `the list of people`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`

### `the student's user`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`

### `user by email`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`

### `user's user_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`

### `users`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`, `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`

### `what `cic_expo_front_build` reads`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front`

### `whether the person takes part`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`

## post

### `attachment`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`

### `ci_event`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`, `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_event_by_key`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`, `careers-industry-core/inc/reviews/events.php#cic_rev_front`, `careers-industry-core/inc/reviews/events.php#cic_rev_url`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry/inc/event-page.php#ci_render_event`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `ci_org`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`

### `page`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`, `careers-industry-core/inc/expo/notify.php#cic_expo_page`, `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`, `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`, `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
- Written by: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`

### `the Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`

### `the My Expo page`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`

## post-meta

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

### `_thumbnail_id`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_wp_attachment_image_alt`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_view`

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

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `cic_ev_cap`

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

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_start`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_type`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_org_listed`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`

### `cic_org_site`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

## request

### `$in`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`

### `REMOTE_ADDR`

- Read by: `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`

### `_wpnonce`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `act, note, pay, tbl, space_id, email, q, u, rate, person`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`

### `answers`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `answers, ratings`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `cancel`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `ci_event`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`

### `ci_rev`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry-core/inc/reviews/events.php#cic_rev_requested`

### `cic_expo_do`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`

### `cic_new`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`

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

### `format, len, gap, per_student, book_days, close_hours, approve_all, zoom`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`

### `format, title, descr, audience, capacity, image_id, status`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`

### `format, title, descr, audience, length, copresenters, needs`

- Read by: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`

### `item`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`

### `key, email, name`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`

### `mode, room, tbl, public`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`

### `name, capacity, sort`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`

### `name, price, benefits, tables, qty, sort, active`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`

### `on, email`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`

### `package_id, looking, disciplines, website, reps`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

### `paged`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `panel, do, sig`

- Read by: `careers-industry/assets/js/sections/expo-live.js#panelQuery`

### `post_date`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_date_gmt`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_status`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `preview`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`

### `q`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_from_post`

### `rep, t`

- Read by: `careers-industry/assets/js/sections/expo-live.js#repQuery`

### `rid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`

### `series`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `sid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`

### `status`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_form`, `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`

### `survey, sig`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`

### `t`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

### `the page address`

- Read by: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`, `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`, `careers-industry/assets/js/sections/expo-live.js#isMyExpo`, `careers-industry/assets/js/sections/expo-live.js#onLanding`, `careers-industry/assets/js/sections/expo-live.js#samePage`, `careers-industry/assets/js/sections/expo-live.js#signinHref`

### `the request's body`

- Read by: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_body`

### `title, start, end, space_id, audience, fixed`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`

### `token`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_token`

### `type`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `view`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `w`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

## table

### `wp_cic_expo_answers`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_item_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
- Written by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`

### `wp_cic_expo_attendees`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`, `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`, `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_counts`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_attendees, wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`

### `wp_cic_expo_attendees, wp_cic_expo_regs, wp_cic_expo_items, wp_cic_expo_choices, wp_cic_expo_pitches`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`

### `wp_cic_expo_choices`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_interest`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_entries`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_item_times`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_outside`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_entries, wp_cic_expo_choices`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`

### `wp_cic_expo_entries, wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`

### `wp_cic_expo_expos`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin`, `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`, `careers-industry-core/inc/expo/expos.php#cic_expo_all`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_current`, `careers-industry-core/inc/expo/expos.php#cic_expo_front`, `careers-industry-core/inc/expo/expos.php#cic_expo_get`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`, `careers-industry-core/inc/expo/notify.php#cic_expo_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`, `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`, `careers-industry-core/inc/expo/returns.php#cic_expo_previous`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`

### `wp_cic_expo_items`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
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

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`, `careers-industry-core/inc/expo/program.php#cic_expo_item_people`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_get`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`, `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_pitches`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_regs`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`, `careers-industry-core/inc/expo/admin.php#cic_expo_csv`, `careers-industry-core/inc/expo/admin.php#cic_expo_dash`, `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`, `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_report`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_taken`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`, `careers-industry-core/inc/expo/day.php#cic_expo_arrived`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_reps`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`, `careers-industry-core/inc/expo/program.php#cic_expo_program_front`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_reps, wp_cic_expo_attendees`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`

### `wp_cic_expo_returns`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`, `careers-industry-core/inc/expo/returns.php#cic_expo_org_invited`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_sent_counts`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
- Written by: `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`

### `wp_cic_expo_spaces`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`, `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`, `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`, `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`, `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`

### `wp_cic_expo_spaces, wp_cic_expo_entries`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`

### `wp_cic_expo_surveys`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Written by: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`

### `wp_cic_log`

- Written by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`, `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`

### `wp_cic_mailq`

- Written by: `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`, `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_answers`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `wp_cic_rev_events`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/booking.php#cic_event_rev`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/events.php#cic_rev_event`, `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`, `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`, `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers, wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_save`

### `wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`, `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`, `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`, `careers-industry-core/inc/expo/review.php#cic_expo_review_move`, `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_waitlist`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`

### `wp_cic_signups`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_options`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_postmeta`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/registrations.php#cic_expo_logo_in_use`

### `wp_posts`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`

### `wp_users`

- Read by: `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`

## transient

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

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events.php#cic_events_for_site`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`

### `cic_ev_site, cic_ev_cal, cic_ev_old_miss`

- Written by: `careers-industry-core/inc/expo/review.php#cic_expo_review_create`

### `cic_ev_site, cic_ev_cal, cic_ev_old_miss, cic_expo_front`

- Written by: `careers-industry-core/inc/expo/review.php#cic_expo_review_move`

### `cic_ev_site, cic_expo_front`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`

### `cic_expo_front`

- Read by: `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`, `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`, `careers-industry-core/inc/expo/day.php#cic_expo_cancel`, `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`, `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`, `careers-industry-core/inc/expo/expos.php#cic_expo_front`, `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`, `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`, `careers-industry-core/inc/expo/expos.php#cic_expo_save`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`, `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`, `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`, `careers-industry-core/inc/expo/program.php#cic_expo_item_save`, `careers-industry-core/inc/expo/program.php#cic_expo_person_add`, `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`, `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`, `careers-industry-core/inc/expo/review.php#cic_expo_review_create`, `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`, `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`

### `cic_expo_survey_draft_<user id>_0`

- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`

### `cic_expo_survey_draft_<user id>_<Expo id>`

- Read by: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
- Written by: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`

### `cic_flash_<user ID>`

- Written by: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `cic_rev_survey_draft_<user ID>`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`

### `cic_rev_survey_draft_<user id>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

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

### `cic_site_data`

- Written by: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`

## user-meta

### `cic_email_ok`

- Read by: `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`, `careers-industry-core/inc/expo/program.php#cic_expo_account_for`

### `cic_emp_req`

- Read by: `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`

### `cic_expo_no_invites`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`, `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`, `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`
- Written by: `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`

### `cic_files`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`

### `cic_org`

- Read by: `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`, `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`, `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`

### `cic_org, cic_expo_no_invites`

- Read by: `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`

### `cic_prev_role, cic_req_role`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/program.php#cic_expo_person_org`, `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`, `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`

### `cic_share`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_students`

### `cic_status`

- Read by: `careers-industry-core/inc/expo/notify.php#cic_expo_mail`

### `cic_status, cic_prev_role, cic_req_role, cic_emp_req`

- Read by: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`, `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`, `careers-industry-core/inc/expo/registrations.php#cic_expo_can`

### `cic_student_terms`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `first_name`

- Read by: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`, `careers-industry-core/inc/expo/day.php#cic_expo_people`, `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_mail`, `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`, `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`, `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`, `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`, `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`
