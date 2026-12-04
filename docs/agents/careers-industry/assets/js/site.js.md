# careers-industry/assets/js/site.js

The seventh part of site.js. Who may book what, the advising and meeting booker and its form, and the search box on the Pathways page.

Page: `/codebase/careers-industry/assets/js/site/advising/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Documented: 210. With facts: 210.

## `window.CI_SITE.canAdvising`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.canAdvising`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-canAdvising` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Says whether the person may book career advising: anyone signed out, and any account that isn't a partner, an alum or faculty.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.me.kind`

## `window.CI_SITE.canMeeting`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.canMeeting`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-canMeeting` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Says whether the person may book a meeting: signed-in employer partners, community partners and alumni.

- Called by:
  - `careers-industry/assets/js/sections/contact.js#meetBody`
- Reads:
  - global `CI.me.kind`

## `window.CI_SITE.canInquire`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.canInquire`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-canInquire` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Says whether the person may send the contact form: anyone signed out, and any account that isn't a student or faculty.

- Called by:
  - `careers-industry/assets/js/sections/contact.js#inquiry`
- Reads:
  - global `CI.me.kind`

## `window.CI_SITE.advType`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.advType`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-advType` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Says which booker is on the page: `meeting` or `advising`.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - dom `#bk-times`: `data-type`

## `window.CI_SITE.loadAdvising`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-loadAdvising` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Asks the plugin for the open times and draws them, or draws "Live times unavailable" after 15 seconds or an error.

- Runs when:
  - page-load `a page with `#bk-times``: from `setupWidgets`, when the times held are for the other type
  - js-event `submit of #bk-form answered 409`: the time was taken
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.advType`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - global `ADV`
  - global `ADV_STATE`
  - global `ADV_SEL`
- Sends:
  - http `GET /ci/v1/advising`: or `advising?type=meeting`
  - log `console.warn`: when the times fail to load
- Assumes:
  - After 15 seconds without an answer it shows the error; a later answer is ignored.

## `window.CI_SITE.opts`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.opts`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-opts` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Turns a list of words into `<option>` tags for a menu.

- Runs when:
  - page-load `a section file reads `A.opts``: through `SEC_API`, the toolbox `site.js` hands every section file
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.advDays`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.advDays`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-advDays` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Gives the days that have open times, each with only its open times.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.slotLabel`
- Reads:
  - global `ADV.days`
- Assumes:
  - Keeps only open times, and only days that still have one.

## `window.CI_SITE.renderAdv`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-renderAdv` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Draws the booker: loading lines, a "Book on Microsoft Bookings instead" box when the times can't be had, or five days of open times with their topics and formats.

- Runs when:
  - js-event `click on [data-action=week]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.advType`
  - `careers-industry/assets/js/site.js#window.CI_SITE.advDays`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fill`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `ADV`
  - global `ADV_STATE`
  - global `ADV_SEL`
  - global `S.week`
  - global `CI.advisingBackup`
- Writes:
  - dom `#bk-times`
  - dom `#bk-topics`
  - dom `#bk-formats`
  - dom `#bf-format`: `hidden` with fewer than two formats
  - dom `#bk-form`: or its section, hidden when the times are unavailable
  - global `S.week`

Known quirks:

- **text-mismatch, open** (`booking-page-says-times-are-central`, found batch 4 (rest of the plugin)): The booking page always says "Times are Central.", but the advising time zone can be changed in Settings › Advising, and the times and emails follow that setting.

  `cic_adv_slots` labels times in `cic_adv_tz()`, made from the `tz` setting, and `cic_adv_when` names that zone through `cic_adv_tz_label`. A `dev/checks.php` check (Q26) makes sure another zone is named by its city, not as Central. `renderAdv` writes the fixed words "Times are Central." under the times. `cic_adv_public` doesn't send the zone, so the page can't name it. On a site set to another zone, the page and the emails disagree.

  Evidence: site.js renderAdv: `'. Times are Central. Book at least ' + (ADV.lead || 24) + ' hours ahead.'`. advising.php: CIC_ADV_DEFAULTS `'tz' => 'America/Chicago'`, checked against `timezone_identifiers_list()` in the settings sanitize callback. `cic_adv_public`'s answer has no time zone field.
- **dead-code, open** (`site-render-adv-taken-times-branch-unused`, found batch 6 (theme JavaScript)): renderAdv draws taken times as disabled buttons labeled "unavailable", but the plugin sends only open times, each with `open => true`, so that branch never runs.

  Evidence: site.js renderAdv: `(s.open ? '' : 'disabled aria-label="' + esc(s.label) + ' unavailable"')`; careers-industry-core/inc/advising.php cic_adv_public (~449-457) adds only open slots with `'open' => true`.

## `window.CI_SITE.slotLabel`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.slotLabel`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-slotLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Writes the chosen time as words, like "Tuesday, Feb 10 at 10:00 AM".

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.advDays`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`
- Reads:
  - global `ADV_SEL.ts`

## `window.CI_SITE.updateSlotSum`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-updateSlotSum` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Writes the chosen time under the booker, or "Pick a time to continue", and turns the Confirm button on or off.

- Runs when:
  - js-event `click on [data-action=slot]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.slotLabel`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Writes:
  - dom `#slot-sum`
  - dom `#confirm`: `disabled` until a time is chosen

## `window.CI_SITE.filterPW`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`
- Page: `/codebase/careers-industry/assets/js/site/advising/#fn-window-CI_SITE-filterPW` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/advising.mdx`)

Filters the Pathways page's lists of roles and industries by what's typed in its search box, and says how many match.

- Runs when:
  - js-event `input in #pw-q`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#pw-q`
  - dom `.pw li`: `data-r`, the lowercase name
- Writes:
  - dom `.pw, .pw-g, .pw li, .pw-ind, .pw-grid`: `hidden`
  - dom `.pw-n`
  - dom `#pw-count`
  - dom `#pw-empty`

## `window.CI_SITE.setupMotion`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-setupMotion` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Gives the blocks of a page built from blocks the site's motion: rising headlines, the year-by-year path, stacking cards, timelines, steps, a names strip, counting figures, shapes, drawn pictures, and buttons that lean.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.art`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
- Writes:
  - dom `the blocks of a page built from blocks`: rising headings, the path meter, stacked cards, timelines, steps lines, marquees, counting figures, shapes, drawn placeholder art, gallery strips, reveals and magnetic buttons
  - dom `[data-motion]`: set once per root

## `window.CI_SITE.ciShowMatch`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ciShowMatch`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-ciShowMatch` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Says whether a "Show to" group is for this viewer.

- Runs when:
  - test `dev/checks.php`: every case of the "Show to" matrix, against `cic_expo_show_match`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
- Assumes:
  - PURE. Mirrors `cic_expo_show_match` in careers-industry-core/inc/expo/rules.php exactly.

## `window.CI_SITE.expoMe`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-expoMe` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Gets the viewer's Expo facts (`GET expo/me`) once per page: through the Expo's sections when they're on the page, otherwise with one request of its own.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
- Reads:
  - global `SEC_API.expoMe`: set by expo-live.js
  - global `CI.me`
  - global `CI.rest`
- Writes:
  - global `expoMeOnce`
- Sends:
  - http `GET /ci/v1/expo/me`: once, when expo-live.js is not on the page

## `window.CI_SITE.ciShow`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-ciShow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Shows or hides each "Show to" group for the person looking, asking the Expo's facts only for groups that need them.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.needs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.set`
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShowMatch`
  - `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
- Reads:
  - dom `[data-ci-show]`: not yet decided
  - global `CI.me`

## `window.CI_SITE.ciShow.set`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.set`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-ciShow-set` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Marks a group shown or hidden.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
- Writes:
  - dom `the group`: `data-ci-show-on` or `data-ci-show-off`

## `window.CI_SITE.ciShow.needs`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ciShow.needs`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-ciShow-needs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Says whether a group must wait for the Expo's facts: only Exhibitors, Expo Attendees and presenters groups, and only for viewers who could be one.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
- Reads:
  - global `CI.me`

## `window.CI_SITE.mount`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.mount`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-mount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Starts the page: decides the "Show to" groups, then either brings a page built from blocks to life or draws a page made only of sections, and asks for the job feed when the page shows roles.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: on the site only, after the editor check
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
  - `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - dom `#view`: class `ci-native` and `data-view`
  - request `interest`: from the address, the contact form's topic
  - request `q`: from the address, the job search, on a page site.js draws whole
  - request `location.hash`
  - global `CI.snapshot`
- Writes:
  - global `S.interest`
  - global `S.jq`
  - global `pendingAnchor`
  - global `first`
- Sends:
  - event `postMessage { ciSnapshot: 'skip' }`: to the opening window, when a snapshot has nothing to keep

## `window.CI_SITE.set~2`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.set~2`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-set~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Opens or closes the header's account menu.

- Runs when:
  - js-event `click on .acct-btn`
  - js-event `click outside .acct-menu, or on a link in it`
  - js-event `focusout of .acct-menu`
  - js-event `keydown Escape`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `.acct-pop`: `hidden`
  - dom `.acct-btn`: `aria-expanded`

## `window.CI_SITE.go`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.go`
- Page: `/codebase/careers-industry/assets/js/site/blocks-and-show-to/#fn-window-CI_SITE-go` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/blocks-and-show-to.mdx`)

Goes to another page of the site, with a contact-form interest when given; for the page already open with no interest, scrolls to the top.

- Runs when:
  - js-event `keydown Enter in #home-find`
  - js-event `click on [data-action=intent], [data-action=inquire], [data-action=pg-rs], [data-action=rg-pf]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.routeUrl`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~2`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~4`
- Sends:
  - redirect `the view's page`: `location.href`, with `?interest=` for a contact topic

## `window.CI_SITE.done`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.done`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-done` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Says "Copied." with the email address, once it is copied.

- Runs when:
  - js-event `click on [data-action=copy]`: once the clipboard has the address
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.selectText`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.selectText`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-selectText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Selects the text of an element and says "Selected. Press Ctrl+C to copy."

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the page selection`

## `window.CI_SITE.bad`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.bad`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-bad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Marks a form field as wrong, with a message under it.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMissing`
- Writes:
  - dom `the field`: class `bad` and its `.err` text
- Assumes:
  - The field with that id, and its `.err`, are on the page.

## `window.CI_SITE.tsBox`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsBox`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Draws the place for a form's robot check, or nothing when the check isn't on.

- Runs when:
  - page-load `a section file reads `A.tsBox``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by:
  - `careers-industry/assets/js/sections/contact.js#inquiry`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
- Reads:
  - global `CI.acct.tsKey`: kept as `TSK`, only signed out and outside the editor
- Sends:
  - output `div.ts-field`: returned HTML; `''` without a key

## `window.CI_SITE.tsLoad`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsLoad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Loads Cloudflare's robot check script once, and runs a function as soon as it is ready, trying for up to 20 seconds.

- Runs when:
  - timer `setTimeout, 250 ms`: up to 80 tries
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
- Reads:
  - global `window.turnstile`
- Writes:
  - dom `script#cf-ts`: added to the document head once
- Sends:
  - http `https://challenges.cloudflare.com/turnstile/v0/api.js`: the robot check's script

Known quirks:

- **comment-mismatch, open** (`site-turnstile-comment-overstates-fallback`, found batch 6 (theme JavaScript)): The comment says the server lets the form through if Cloudflare is down. It does so only when the server can't reach Cloudflare and a token was sent. If the visitor's browser can't load Cloudflare's script, no token comes: tsMissing stops the send in the browser, and cic_turnstile_check would reject an empty token with 400 anyway.

  Evidence: site.js:1558 `// up to 20 seconds; the server lets the form through if Cloudflare is down`; site.js tsMissing `if (!TSK || tsToken(id)) return false; bad(...); return true;`; careers-industry-core/inc/accounts/external.php cic_turnstile_check: `if ( $token === '' ) { return new WP_Error( 'cic_bot', ... 400` before `if ( is_wp_error( $r ) ) { return true; // Cloudflare unreachable`.

## `window.CI_SITE.tsMount`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsMount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Puts Cloudflare's robot check into each place for it, and keeps its answer for the form.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsLoad`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#draw`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
- Reads:
  - dom `.ts-box`
- Writes:
  - dom `.ts-box`: a Turnstile widget, `data-on`
  - global `TSW`: each widget and its answer token

## `window.CI_SITE.tsToken`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsToken`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsToken` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Gives a form's robot check answer, or `''`.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMissing`
- Reads:
  - global `TSW`

## `window.CI_SITE.tsReset`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsReset`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsReset` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Clears a form's robot check, so the person solves it again.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.turnstile`
- Writes:
  - global `TSW`: the token cleared

## `window.CI_SITE.tsMissing`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tsMissing`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-tsMissing` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Says whether the robot check is on but not yet solved, and if so marks it with "Complete the check that you're not a robot."

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsToken`
  - `careers-industry/assets/js/site.js#window.CI_SITE.bad`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `TSK`: the site key, set only for a signed-out visitor outside the editor

## `window.CI_SITE.openDrawer`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-openDrawer` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Opens the job details drawer for a role: its details, a note, the internship credit note, and its buttons.

- Runs when:
  - js-event `click on [data-action=job]`
  - js-event `a Quick find role chosen on the job board page`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.fmtD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~3`
- Reads:
  - global `JOBS`
  - global `S.saved`
  - global `CI.me.canTrack`
- Writes:
  - dom `#drawer-panel`
  - dom `#drawer`: `hidden` off
  - dom `body`: `overflow: hidden`

## `window.CI_SITE.closeDrawer`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.closeDrawer`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-closeDrawer` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Closes the job details drawer and puts focus back where it was.

- Runs when:
  - js-event `click on [data-action=close-drawer]`
  - js-event `keydown Escape`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#drawer`: `hidden`
  - dom `body`: `overflow` back

## `window.CI_SITE.openPal`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.openPal`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-openPal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Opens Quick find, empty, with the cursor in its search box.

- Runs when:
  - js-event `click on [data-action=palette]`
  - js-event `keydown Ctrl+K or Cmd+K, or / outside a text box`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#pal`: `hidden` off
  - dom `#pal-q`: emptied
  - dom `body`: `overflow: hidden`

## `window.CI_SITE.closePal`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.closePal`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-closePal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Closes Quick find and puts focus back where the person was.

- Runs when:
  - js-event `click on [data-action=close-pal]`
  - js-event `keydown Escape, Ctrl+K or Cmd+K`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#pal`: `hidden`
  - dom `body`: `overflow` back

## `window.CI_SITE.renderPal`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Draws Quick find's results for what's typed, in four groups: things to do, pages, roles and Events.

- Runs when:
  - js-event `input in #pal-q`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.matchIntents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.has`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markPal`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.openPal`
- Reads:
  - dom `#pal-q`
  - global `CI.palPages`: or the built-in list
  - global `JOBS`
  - global `EVENTS`
  - global `TAGL`
- Writes:
  - dom `#pal-list`
  - global `palItems`
  - global `palIdx`

Known quirks:

- **bug, open** (`site-quick-find-searches-sample-events`, found batch 6 (theme JavaScript)): Quick find's Events group searches the ten sample Events on pages whose facts carry no Events list. ci_front_data sends `events` only for the Event-showing views (home, events, workshops, speakers, exhibitions, reviews, field-trips, expo, alumni) and some section pages. On the jobs, credit or advising pages, EVENTS falls back to the hard-coded samples, so visitors can find Events that don't exist.

  Evidence: site.js:155 `var EVENTS = (CI.events ? CI.events.map(...) : [ ...ten sample rows... ])`; site.js:1613 `['Events', q ? EVENTS.filter(...)`; careers-industry/inc/setup.php:288 `if ( in_array( $view, [ 'home', 'events', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'expo', 'alumni' ], true ) || ...) { $data['events'] = ...`

## `window.CI_SITE.renderPal.has`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.has`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal-has` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Says whether every word typed in Quick find is in a text.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Facts: checked, nothing to record.

## `window.CI_SITE.renderPal.go`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal-go` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

A "Do something" result: goes to its page, with its contact-form interest.

- Runs when:
  - js-event `a Quick find suggestion chosen (click or Enter)`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.go`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.renderPal.go~2`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~2`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal-go~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

A "Pages" result: goes to that page.

- Runs when:
  - js-event `a Quick find page chosen`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.go`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - redirect `the menu link's address`: when it has no view

## `window.CI_SITE.renderPal.go~3`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~3`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal-go~3` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

An "Open roles" result: opens the role's drawer on the job board page, or goes to the job board searching for its title.

- Runs when:
  - js-event `a Quick find role chosen`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.routeUrl`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - redirect `the job board page with `?q=``: when the page drawn is not `jobs`

Known quirks:

- **bug, open** (`site-quick-find-job-on-block-page-loses-query`, found batch 6 (theme JavaScript)): On a job board page built from blocks, choosing a role in Quick find doesn't open its drawer. `current` is set only by render() (pages made only of sections), so this goes to `/jobs?q=title`. On that page mount()'s blocks path never reads `?q=`, so the search box stays empty.

  Evidence: site.js:1612 `go: function () { if (current === 'jobs') openDrawer(j.id); else location.href = routeUrl('jobs') + '?q=' + encodeURIComponent(j.title); }`. mount's ci-native branch (1382-1399) never sets `current` or `S.jq`; only the later path does: `if (QS.get('q') && r === 'jobs') S.jq = QS.get('q');`.

## `window.CI_SITE.renderPal.go~4`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~4`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-renderPal-go~4` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

An "Events" result: goes to the Fairs & Events page.

- Runs when:
  - js-event `a Quick find Event chosen`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.go`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.markPal`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.markPal`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-markPal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Highlights Quick find's current result, and tells screen readers which it is.

- Runs when:
  - js-event `keydown ArrowUp or ArrowDown in Quick find`
  - js-event `mousemove over #pal-list`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Writes:
  - dom `#pal-list [data-pi]`: class `act`, `aria-selected`
  - dom `#pal-q`: `aria-activedescendant`

## `window.CI_SITE.trapTab`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.trapTab`
- Page: `/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs/#fn-window-CI_SITE-trapTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/clicks-forms-and-dialogs.mdx`)

Keeps Tab and Shift+Tab inside an open dialog: an account page's dialog, Quick find, or the job details drawer.

- Runs when:
  - js-event `keydown Tab`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ac-modal [role=dialog], #pal .box, #drawer-panel`

## `window.CI_SITE.tag`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tag`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-tag` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Draws a role's small program tag: ID, GD, UI/UX or ID+GD.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Reads:
  - global `TAGL`
- Sends:
  - output `span.tag`: returned HTML

## `window.CI_SITE.dlText`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.dlText`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-dlText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Gives a role's deadline as words: "Apply by Feb 10", or "Rolling" when it has none.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.fmtD`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`

## `window.CI_SITE.urgent`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.urgent`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-urgent` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Says whether a role's apply-by date is two weeks away or less.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
- Facts: checked, nothing to record.

## `window.CI_SITE.pageHead`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-pageHead` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Draws a page's heading area: the breadcrumb, the eyebrow with the page's number and audience, the big title and the lede.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.page`
  - global `BLOCKS`
- Writes:
  - global `PAGE_NUM`
  - global `SEC_N`
- Sends:
  - output `section.wrap.phead`: returned HTML

## `window.CI_SITE.split`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.split`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-split` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Lays out a section as a heading beside its body, or only the body when the section is shown without its heading.

- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts.part`
- Reads:
  - global `CORE`
  - global `BODY_ONLY`
  - global `CI.bodyOnly`
- Sends:
  - output `div.split`: returned HTML
- Assumes:
  - `h2` and `body` are HTML already: it does not escape them.

## `window.CI_SITE.marquee`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.marquee`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-marquee` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Draws the strip of partner names that scrolls across the page, or nothing when there are none.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PARTNERS`: `SITE.strip`, or five sample company names when there is no site data
- Sends:
  - output `div.marquee`: returned HTML; `''` with no names

## `window.CI_SITE.initials`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.initials`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-initials` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Gives up to two capital initials from a name: "Acme Design Co" gives `AD`.

- Called by:
  - `careers-industry/assets/js/sections/alumni.js#alumniCards`
  - `careers-industry/assets/js/site.js#window.CI_SITE.partnerCards`
- Assumes:
  - PURE. The first letter of the first two words, in capitals.

## `window.CI_SITE.partnerCards`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.partnerCards`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-partnerCards` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Draws a grid of partner cards, each with a logo or initials, the name, a short line and, for an employer, the ways it works with the program.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.initials`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `div.pt-grid`: returned HTML

## `window.CI_SITE.countdownDays`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.countdownDays`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-countdownDays` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Says how far away a date is: "Today", "Tomorrow" or "In 5 days".

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`
- Reads:
  - global `today`

## `window.CI_SITE.art`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.art`
- Page: `/codebase/careers-industry/assets/js/site/drawing-helpers/#fn-window-CI_SITE-art` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/drawing-helpers.mdx`)

Draws one of three simple pictures, made of colored shapes, that stand in for a photo.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
- Sends:
  - output `div.art`: returned HTML: one of three drawings, with "IMAGE PLACEHOLDER"
- Assumes:
  - `i` is 0, 1 or 2.

Known quirks:

- **bug, open** (`site-art-throws-on-bad-picture-style`, found batch 6 (theme JavaScript)): `art(i)` throws when `i` is not 0, 1 or 2: `sets[i]` is undefined, and then `sets[0]` is read from it. Its callers pass staff's 'Picture style (0, 1 or 2)' column, which the field editor lets staff set to any number, so one wrong value stops the section drawing.

  The example projects' third column is a number. The field editor draws a number field (`type="number" step="any"`) with no range, and `ci_text_clean` keeps any int or float, so 3, -1 or 1.5 can be saved. `community.js` (`art(ex[2])`), `partners.js` (`art(p[2])`) and `event-pages.js` (`art(p[2])`, the Exhibitions gallery) pass it straight in. On a page made only of sections the error stops `render()`, so the page is not drawn. On a page built from blocks `mountSection` catches and logs it. Clamping or defaulting the index in `art` would fix all three.

  Evidence: careers-industry/assets/js/site.js:358-365,191; careers-industry/assets/js/field-editor.js:64; careers-industry/inc/site-text.php:137; careers-industry/assets/js/sections/community.js:27; careers-industry/assets/js/sections/partners.js:36; careers-industry/assets/js/sections/event-pages.js:56

## `window.CI_SITE.editorApi`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Hands the block editor what it needs: the list of sections, which wording each uses, and functions that draw a section, a guide or a step.

- Runs when:
  - page-load `the block editor`: `window.CI_SITE` returns it when `CI.editor` is set
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - global `SEC_LIST`
  - global `SEC_KEYS`

## `window.CI_SITE.editorApi.render`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-render` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Draws one section for the editor, with its number and wording, and lists the marks in it.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: `META.render` and `L.render`: a section block drawn
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mark`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#isNumbered`
- Reads:
  - global `CI.page.raw`
  - global `CI.text`
  - global `KEYLOG`
- Writes:
  - global `CI.page.title`
  - global `PAGE_NUM`
  - global `SEC_N`
  - global `HOME_N`
  - global `GUIDE_SLOT`
  - global `NUM_FIX`

## `window.CI_SITE.editorApi.guideDoc`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-guideDoc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Draws a whole example resume or portfolio for the editor.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: a guide drawn as one document
  - call `careers-industry/assets/js/guide-editor.js`: the portfolio layout editor
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
- Reads:
  - global `RGP`
  - global `G.PGP`
  - global `KEYLOG`

## `window.CI_SITE.editorApi.progs`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.progs`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-progs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Lists a guide's programs: for the resume guide, the example resumes; for the portfolio guide, its types.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the program list in a guide block
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - global `RGP`
  - global `G.PG_TYPES`

## `window.CI_SITE.editorApi.pgTypes`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgTypes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Lists the portfolio guide's types, with their names, whether hidden, and which built-in type each copies.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the portfolio design types
  - call `careers-industry/assets/js/guide-editor.js`: the portfolio design types
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
- Reads:
  - global `G.PG_TYPES`
  - global `G.PGT_HIDE`
  - global `G.PGT_BASE`
  - global `G.PGP_KEY`

## `window.CI_SITE.editorApi.step`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-step` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Draws one step of the resume or portfolio guide for the editor.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: a Guide step block drawn
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#StepEdit`
- Reads:
  - global `CI.mark`
  - global `KEYLOG`
- Writes:
  - global `STEP_TOTAL`
  - global `S.rgEx`

## `window.CI_SITE.editorApi.resumeSections`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-resumeSections` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Lists the resume's sections, each with its name.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the resume guide's section names
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
- Reads:
  - global `G.RS_KEYS`
  - global `G.RS_NAMES`

## `window.CI_SITE.editorApi.log`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.log`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-log` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Gives the marks made so far.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the markers of a drawing
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Reads:
  - global `KEYLOG`

## `window.CI_SITE.editorApi.art`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.art`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-art` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Draws one of the portfolio guide's pictures.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: a drawing's preview
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#ArtPicker`

## `window.CI_SITE.editorApi.artKinds`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.artKinds`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-artKinds` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Lists the kinds of picture the portfolio guide can draw.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: the list of drawings
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.artKinds`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#ArtPicker`

## `window.CI_SITE.editorApi.pgPages`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgPages`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgPages` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Names the pages of a program's example portfolio: the fixed ones and each process stage.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: the portfolio pages' names
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - global `G.PGP`

## `window.CI_SITE.editorApi.exHtml`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.exHtml`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-exHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Draws one of a resume's example bullets ("OK", "Better", "Best") with each part colored.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the resume bullet example
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Reads:
  - global `RGP`

## `window.CI_SITE.editorApi.resumeLayout`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-resumeLayout` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Works out a program's resume layout from layouts the editor is trying.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the resume layout editor
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
  - `careers-industry/assets/js/editor.js#layoutSummary`
- Writes:
  - global `CI.resumeLayout`: for the call only, then put back

## `window.CI_SITE.editorApi.pgFit`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgFit`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgFit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Fits a portfolio page's contents to its size.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: fitting a page's text
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgFit`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`

## `window.CI_SITE.editorApi.pgMaster`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgMaster`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgMaster` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Gives a portfolio format's master page.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: the master page
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.masterNow`

## `window.CI_SITE.editorApi.pgSmartDef`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgSmartDef`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgSmartDef` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Gives a smart block's default settings for a program's portfolio.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: a smart block's defaults
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartDef`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
- Writes:
  - global `G.PF_CUR`: for the call only, then put back

## `window.CI_SITE.editorApi.pgEx`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-pgEx` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Gives a copy of a program's example portfolio and the wording key it is saved under.

- Runs when:
  - call `careers-industry/assets/js/guide-editor.js`: a design type's example, as a copy
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
- Reads:
  - global `G.PGP`
  - global `G.PGP_KEY`

## `window.CI_SITE.editorApi.processSteps`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.processSteps`
- Page: `/codebase/careers-industry/assets/js/site/editor/#fn-window-CI_SITE-editorApi-processSteps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/editor.mdx`)

Lists the names of a program's portfolio process stages.

- Runs when:
  - call `careers-industry/assets/js/editor.js`: the portfolio process steps
- Called by:
  - `careers-industry/assets/js/editor.js#StepEdit`
- Reads:
  - global `G.PGP`

## `window.CI_SITE.waysGrid`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.waysGrid`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-waysGrid` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Draws a grid of tiles, each a way to work with the program: a link, or a button that opens the contact form at the right interest.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `div.now.ways`: returned HTML; `w.t` is not escaped

## `window.CI_SITE.rows`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.rows`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-rows` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Draws a list of labels and values, like "When: Spring semester".

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `dl.rows`: returned HTML; each second value is not escaped

## `window.CI_SITE.evRows`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-evRows` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Draws a list of Events, each with its date, title, place, audience and buttons, or "More dates to be announced".

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDates`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
- Called by:
  - `careers-industry/assets/js/sections/event-pages.js#revRows`
- Reads:
  - global `today`
  - global `S.remind`
- Sends:
  - output `article.ev for each Event`: returned HTML

## `window.CI_SITE.evDates`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evDates`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-evDates` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Lists a Series' dates under its entry, each linking to its own page, and how many more there are.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
- Sends:
  - output `p.ev-dates`: returned HTML; `''` for a single date

## `window.CI_SITE.nextUp`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-nextUp` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Draws the next Event from a list as a large card, or a "no next date" card with a link to the full calendar.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.countdownDays`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `today`
  - global `S.remind`
- Sends:
  - output `div.nextup`: returned HTML

## `window.CI_SITE.evLink`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-evLink` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Gives an Event's buttons: the sign-up button and the details link together, or the details link alone.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDetails`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
- Sends:
  - output `the Event's buttons`: returned HTML

## `window.CI_SITE.revLabel`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-revLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Says what a Review Event's link offers the person looking: "Book a review" to a student, "Volunteer to review" to faculty, partners and alumni, "Details" to anyone else.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/event-pages.js#revRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDetails`
- Reads:
  - global `CI.me.status`
  - global `CI.me.kind`

## `window.CI_SITE.evDetails`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evDetails`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-evDetails` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Gives an Event's details link: to a Review Event's own page with `revLabel`'s words, or to the Event's page, or nothing.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
- Sends:
  - output `a Details link`: returned HTML; `''` without an address

## `window.CI_SITE.hostBlock`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.hostBlock`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-hostBlock` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Draws a short paragraph and a button that opens the contact form at a given interest: "Offer a workshop", for example.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `p.lead-p and a button`: returned HTML; `text` is not escaped

## `window.CI_SITE.rsNorm`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-rsNorm` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Tidies an example resume into the shape the resume guide expects: older single fields become lists, and each entry's bullets are a list.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: the two example resumes, `RGP.id` and `RGP.gd`
  - call `careers-industry/assets/js/editor.js`: `META.rsNorm`, handed on by `editorApi`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm.arr`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Assumes:
  - PURE. Copies the object (one level, and one level of each entry) rather than changing it.

## `window.CI_SITE.rsNorm.arr`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm.arr`
- Page: `/codebase/careers-industry/assets/js/site/event-lists/#fn-window-CI_SITE-rsNorm-arr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/event-lists.mdx`)

Turns a value into a list: a list stays as it is, nothing becomes an empty list, anything else a list of one.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm`
- Assumes:
  - PURE. A list stays a list; `null`, `undefined` and `''` become `[]`; anything else becomes a list of one.

## `window.CI_SITE.isoDay`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.isoDay`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-isoDay` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives a date some days from today as `YYYY-MM-DD`, in the visitor's own calendar.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Reads:
  - global `today`: midnight of the visitor's own day
- Assumes:
  - Days are counted as 86,400,000 milliseconds from local midnight.

## `window.CI_SITE.parseD`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.parseD`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-parseD` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Reads a date written `YYYY-MM-DD` (with anything after it) as a date in the visitor's own calendar, or nothing.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.normalize`
- Assumes:
  - PURE. Reads only the first ten characters, `YYYY-MM-DD`, as a local date.

## `window.CI_SITE.fmtD`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.fmtD`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-fmtD` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Writes a date as a short month and day, like `Feb 10`.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.dlText`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Assumes:
  - PURE but for the browser's calendar: `Feb 10`, in US English.

## `window.CI_SITE.normalize`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.normalize`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-normalize` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Turns the job feed's list into the board's list: every field filled, the address checked, roles past their apply-by date dropped, newest first.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.parseD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`
- Reads:
  - global `today`
- Assumes:
  - A role whose apply-by date has passed is dropped; the rest are sorted newest first, then by company.

## `window.CI_SITE.loadFeed`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-loadFeed` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Asks for the job feed once per page, and gives up after 12 seconds.

- Runs when:
  - page-load `a page with `#hj-n` or `#job-list``: from `mount`
  - js-event `Quick find opening`: from `openPal`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.get`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.fail`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openPal`
- Reads:
  - global `CI.rest`
  - global `CI.feedRaw`: only without the plugin's REST API
- Sends:
  - http `GET /ci/v1/jobs`: the site's own copy of the job feed; the raw feed address when there is no REST API
- Assumes:
  - It runs once per page (`feedStarted`).

## `window.CI_SITE.loadFeed.finish`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-loadFeed-finish` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Stores the feed's roles once, counts the new ones, and draws whatever shows them.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.normalize`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onFeed`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.fail`
- Writes:
  - global `JOBS`
  - global `FEED_STATE`
  - global `FEED_NEW`
- Assumes:
  - Only the first of the answer, the failure and the 12-second timer counts.

## `window.CI_SITE.loadFeed.fail`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.fail`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-loadFeed-fail` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Finishes with no roles and the state `error`, or, when the page's facts ask for a demo, with the sample roles.

- Runs when:
  - timer `setTimeout, 12 seconds`
  - js-event `the feed request failing or answering with something that is not a list`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
- Reads:
  - global `CI.demo`: nothing in the theme or plugin sets it

Known quirks:

- **comment-mismatch, open** (`site-load-feed-sample-roles-need-demo`, found batch 6 (theme JavaScript)): Sample roles show only when `CI.demo` is set, and nothing in the theme, plugin, tests or tools sets it. On a real site a failed feed always shows the error state.

  Evidence: site.js:141 `var fail = function () { if (CI.demo) finish(SAMPLE, 'sample'); else finish([], 'error'); };`. grep for `demo` in careers-industry/, careers-industry-core/, tests/ and tools/ finds no setter.

## `window.CI_SITE.loadFeed.get`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.get`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-loadFeed-get` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Fetches an address and reads its answer as JSON, failing on an error status.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed`
- Sends:
  - http `the address it is given`: `fetch`; rejects on a status that is not OK

## `window.CI_SITE.centralTs`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.centralTs`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-centralTs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Reads a Chicago time written `YYYY-MM-DD HH:MM` and gives the moment as a timestamp in milliseconds, with daylight time worked out by hand.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.centralTs.sun`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Assumes:
  - PURE. The US daylight-time rule: from 2 am on the second Sunday of March to 2 am on the first Sunday of November.
  - A value it cannot read gives `0`.

## `window.CI_SITE.centralTs.sun`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.centralTs.sun`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-centralTs-sun` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives the day of the month of a month's first, second or later Sunday.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.centralTs`
- Assumes:
  - PURE. Counts in UTC, so the visitor's own time zone does not matter.

## `window.CI_SITE.savedLoad`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.savedLoad`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-savedLoad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Decides which saved roles to show, whether to send this browser's list to the account, and whose list this browser now holds. It is how saved roles stay private on a shared computer.

- Runs when:
  - test `dev/checks.php`: S6: every case, and a run of sign-ins and sign-outs
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Assumes:
  - PURE. `who` is `''`, `anon`, `pend:<id>` or `acct`.

## `window.CI_SITE.syncSaved`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-syncSaved` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Sends the saved roles to the signed-in person's account, and marks the list as the account's once it is saved.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: when `savedLoad` asks for it, on a first sign-in
  - js-event `click on [data-action=save]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - global `S.saved`
- Writes:
  - storage `ci-saved-roles-who`: `acct` once the account has the list
- Sends:
  - http `POST /ci/v1/me/saved`: only when signed in

## `window.CI_SITE.signinBack`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.signinBack`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-signinBack` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives the address to come back to after signing in, without any private link's secret in it.

- Runs when:
  - test `dev/checks.php`: S21: four addresses
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
- Assumes:
  - PURE. Drops `r`, `t`, `survey` and `w` from the query; an address it cannot read is handed back as it is.

## `window.CI_SITE.signinHref`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-signinHref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives the sign-in page's address, with a `to=` that brings the person back to this page.

- Runs when:
  - test `dev/checks.php`: S21: checks its source carries `signinBack( location.href )`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinBack`
- Called by:
  - `careers-industry/assets/js/sections/contact.js#meetBody`
  - `careers-industry/assets/js/sections/expo-live.js#signinHref`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Reads:
  - global `CI.acct.signin`: kept as `ACCT.signin`
  - request `location.href`

## `window.CI_SITE.trackHref`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.trackHref`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-trackHref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives the address of a tracked application on the account page, or of the tracker itself.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Reads:
  - global `CI.me.trackedIds`
  - global `CI.acct.account`

## `window.CI_SITE.trackBtn`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-trackBtn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Draws the job details drawer's tracker button: "Tracking ✓", a link to the application, once the role is tracked, or "Track application".

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackHref`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Reads:
  - global `CI.me.tracked`
- Sends:
  - output `a "Tracking ✓" link or a Track application button`: returned HTML

## `window.CI_SITE.trackJob`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-trackJob` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Adds a role to the signed-in person's application tracker as "applied", unless it is there already.

- Runs when:
  - js-event `click on [data-action=track]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
  - `careers-industry/assets/js/site.js#window.CI_SITE.isoDay`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.me`
- Writes:
  - global `ME.tracked`
  - global `ME.trackedIds`
  - dom `the button`: replaced by `trackBtn`'s link
- Sends:
  - http `GET /ci/v1/me`: for the tracker as saved
  - http `POST /ci/v1/me/apps`: the whole list, with the new application first
- Assumes:
  - Two tabs adding at once can each save a list without the other's new application: it reads, then writes the whole list.

Known quirks:

- **bug, open** (`site-track-job-already-there-leaves-button-off`, found batch 6 (theme JavaScript)): When the role is already in the tracker, trackJob shows a toast and returns, but never turns the Track application button back on. The button stays disabled until the page reloads.

  Evidence: site.js:269 `if (btn) btn.disabled = true;`; site.js:272 `if (apps.some(function (a) { return a.key === j.key; })) { toast(TR('Messages|Tracker › Already there', 'Already in your tracker.')); return; }`. Only the `.catch` (280) sets `btn.disabled = false`.

## `window.CI_SITE.evSignupKey`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evSignupKey`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-evSignupKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Gives the key the person's sign-ups are kept under: the Event's key, a colon and its start time.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
- Assumes:
  - PURE. `<event key>:<start timestamp>`, the same key `ME.signups` uses.

## `window.CI_SITE.evSignup`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-evSignup` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Draws an Event's sign-up button for the person looking: Sign up, ✓ Signed up, ✓ On the waitlist, "Sign in to sign up", or nothing.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupKey`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`
- Reads:
  - global `CI.acct.visible`: accounts are shown
  - global `CI.me.canEvents`
  - global `CI.me.signups`
  - other `the clock`: `Date.now()`: an Event that has started has no button
- Sends:
  - output `a Sign up button, or a "Sign in to sign up" link`: returned HTML; `''` when there is nothing to offer

## `window.CI_SITE.fillEvSignups`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-fillEvSignups` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Puts the sign-up button into each place an Event's own page leaves for it.

- Runs when:
  - page-load `a page with `[data-ev-signup]``: an Event's own page, from `setupWidgets`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - dom `[data-ev-signup]`: `data-key` and `data-ts`
- Writes:
  - dom `[data-ev-signup]`: its contents

## `window.CI_SITE.fillEvBooking`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-fillEvBooking` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

On an Event's own page with booking, draws its Review Event's booking area, once, into the place the page leaves for it.

- Runs when:
  - page-load `a page with `[data-ev-booking]``: an Event's own page with booking, from `setupWidgets`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - dom `[data-ev-booking]`: `data-rev`, `data-drawn`
- Writes:
  - dom `[data-ev-booking]`: its contents, `hidden` and `data-drawn`

## `window.CI_SITE.evSignupClick`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
- Page: `/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts/#fn-window-CI_SITE-evSignupClick` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/jobs-feed-and-accounts.mdx`)

Signs the person up for an Event, or cancels their sign-up after asking, and updates every button for that Event on the page.

- Runs when:
  - js-event `click on [data-action=ev-signup]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `EVENTS`
  - global `CI.page.title`
  - global `CI.me.signups`
- Writes:
  - global `ME.signups`
  - dom `[data-action=ev-signup] with the same key and time`: disabled while waiting; then its label, `aria-pressed` and title
- Sends:
  - http `POST /ci/v1/signups`: `{ key, ts, cancel }`
  - other `window.confirm`: before cancelling

## `window.CI_SITE.countTo`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.countTo`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-countTo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Counts a figure on the page up (or down) to a new number over about a second.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.countTo.f`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.fire`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Reads:
  - other `prefers-reduced-motion`: kept as `RM`
- Writes:
  - dom `the element`: its text and `data-cur`

## `window.CI_SITE.countTo.f`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.countTo.f`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-countTo-f` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Draws one frame of a count: the number partway, slowing as it nears the end.

- Runs when:
  - timer `requestAnimationFrame`: each frame for 900 ms
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.countTo`
- Writes:
  - dom `the element`: its text

## `window.CI_SITE.setupReveals`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-setupReveals` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Watches everything on the page that should move as it scrolls into view, and starts what is already in view.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fire`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Reads:
  - dom `[data-reveal], [data-count], #timeline, .timeline`
- Writes:
  - dom `[data-reveal]`: class `pending` until seen
  - global `io`: the one IntersectionObserver

## `window.CI_SITE.fire`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.fire`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-fire` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Starts one element's motion: shows it, starts a timeline's drawing, or counts its figure up.

- Runs when:
  - js-event `IntersectionObserver`: an element scrolls into view
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.countTo`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
- Writes:
  - dom `the element`: class `pending` removed, `go` on a timeline, a count started
- Assumes:
  - Its second argument, `immediate`, is not read.

Known quirks:

- **dead-code, open** (`site-fire-immediate-unused`, found batch 6 (theme JavaScript)): fire's second parameter `immediate` is never read.

  Evidence: site.js:935 `function fire(el, immediate) {`. The body never uses `immediate`.

## `window.CI_SITE.moveInd`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.moveInd`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-moveInd` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Moves a tab row's marker under the chosen tab.

- Runs when:
  - js-event `resize`: once a frame
  - js-event `document.fonts.ready`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
- Writes:
  - dom `.ind`: its `left` and `width`

## `window.CI_SITE.setupMagnetic`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-setupMagnetic` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Makes buttons marked `magnetic` lean a little toward the mouse pointer.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Writes:
  - dom `.magnetic`: `data-mag` and, as the pointer moves, `transform`
- Assumes:
  - Only with a fine pointer and motion allowed.

## `window.CI_SITE.burst`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.burst`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-burst` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Throws 26 pieces of confetti from a point on the screen.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.burst.anim.onfinish`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `body`: 26 `span.particle` elements, each removed when its animation ends

## `window.CI_SITE.burst.anim.onfinish`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.burst.anim.onfinish`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-burst-anim-onfinish` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Removes one piece of confetti once it has finished moving.

- Runs when:
  - js-event `an animation's finish`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.burst`
- Writes:
  - dom `span.particle`: removed

## `window.CI_SITE.toast`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.toast`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-toast` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Shows a short message at the bottom of the screen for 2.6 seconds.

- Runs when:
  - page-load `a section file reads `A.toast``: through `SEC_API`, the toolbox `site.js` hands every section file
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.done`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.selectText`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Writes:
  - dom `#toast`: its HTML and class `show` for 2.6 seconds
- Assumes:
  - `#toast` is on every page (`wp_footer` in inc/parts.php).
  - Its argument is HTML: callers escape anything a person typed.

## `window.CI_SITE.typewriter`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-typewriter` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Makes the home page's search box placeholder type and delete suggestions, pausing while the box is out of view or the tab is hidden.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.step`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - other `prefers-reduced-motion`
- Writes:
  - dom `#home-find`: `placeholder`
  - global `typeT, typeIO, typeGo`

## `window.CI_SITE.typewriter.step`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.step`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-typewriter-step` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Types or deletes one letter of the placeholder, then sets a timer for the next.

- Runs when:
  - timer `setTimeout`: 28 to 1600 ms between letters and phrases
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.typeGo`
- Writes:
  - dom `#home-find`: `placeholder`

Known quirks:

- **dead-code, open** (`site-typewriter-placeholder-ternary-empty`, found batch 6 (theme JavaScript)): The placeholder's ternary gives `''` on both sides, so it adds nothing.

  Evidence: site.js:987 `input.placeholder = p.slice(0, ci) + (ci < p.length || del ? '' : '');`

## `window.CI_SITE.typewriter.typeGo`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.typeGo`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-typewriter-typeGo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Starts the typewriter again after a pause, unless a timer is already waiting.

- Runs when:
  - js-event `visibilitychange`: the tab shown again
  - js-event `IntersectionObserver`: the box back on screen
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter.step`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.matchIntents`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.matchIntents`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-matchIntents` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Finds the home page's suggestions that match what's typed: every word must appear in the suggestion.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
- Reads:
  - global `INTENTS`
- Assumes:
  - Every word typed must appear in the suggestion, its page or who it is for; nothing typed gives every suggestion.

## `window.CI_SITE.renderHomeChips`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-renderHomeChips` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Draws up to six suggestion chips under the home page's search box, or "No match. Ask Industry Relations".

- Runs when:
  - js-event `input in #home-find`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.matchIntents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - dom `#home-chips`

## `window.CI_SITE.setupPath`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupPath`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-setupPath` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Gets the home page's year-by-year path ready: forgets the year shown and works it out again.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - global `pathIO`
  - global `activeCh`

## `window.CI_SITE.updatePath`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-updatePath` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Works out which year of the path is at the middle of the screen, and stretches the rail to match.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupPath`
- Reads:
  - dom `.chapter`: their positions
- Writes:
  - dom `#rail`: `transform`

## `window.CI_SITE.setChapter`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-setChapter` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Shows a year of the path as the current one: its number flips, its name shows, the other years dim, and its tick is marked.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
- Reads:
  - global `PATH`
- Writes:
  - dom `#pnum`
  - dom `#pwhen`
  - dom `.chapter`: class `dim`
  - dom `.ticks button`: `aria-current`

## `window.CI_SITE.setupScroller`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupScroller`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-setupScroller` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Lets a mouse drag the side-scrolling row of dates, and stops the drag from counting as a click.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.on`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - dom `#scroller`: `data-bound`, class `drag`, `scrollLeft`

## `window.CI_SITE.onScroll`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
- Page: `/codebase/careers-industry/assets/js/site/motion/#fn-window-CI_SITE-onScroll` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/motion.mdx`)

Updates everything that follows the scroll, once per frame: the progress bar, the home page's path, the stacking cards, and the steps' lines.

- Runs when:
  - js-event `scroll`: passive
  - js-event `resize`: once a frame
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Writes:
  - dom `#progress`: `transform`
  - dom `.stack .scard`: `transform` and `filter`
  - dom `#steps-line`: `transform`
  - dom `#steps .step`: class `lit`
  - dom `.ci-steps-live`: its line and each item's `lit`
- Assumes:
  - `#steps-line` is on the page whenever `#steps` is.

## `window.CI_SITE.pageTicks`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-pageTicks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Fills the "I'm interested" place on a Pathway's or Industry's own page: a tick for a student, a sign-in link for a signed-out visitor, or nothing.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: after `mount`, on the site only
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.on`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
  - `careers-industry/assets/js/interests.js#sender`
  - `careers-industry/assets/js/interests.js#sender.change`
  - `careers-industry/assets/js/interests.js#sender.change.busy`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - dom `[data-ci-tick]`: `data-kind` and `data-id`
  - global `CI.me.careerInterests`
  - global `window.CI_INTERESTS`
  - global `CI.acct.visible`
- Writes:
  - dom `[data-ci-tick]`: an "I'm interested" box, a sign-in link, or removed
- Sends:
  - http `POST /ci/v1/me/career-interests`: through `CI_INTERESTS.sender`, one per change

## `window.CI_SITE.saveFilters`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-saveFilters` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Remembers the job board's filters and page size in the browser, for the next visit.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `S.prog`
  - global `S.level`
  - global `S.region`
  - global `S.per`
- Writes:
  - storage `ijb-filters`: `{ disc, level, region, per }`

## `window.CI_SITE.chipRow`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.chipRow`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-chipRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Draws one row of the job board's filter chips, with the chosen one pressed.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `JF`
  - global `S`
- Sends:
  - output `div.fgroup of chips`: returned HTML

## `window.CI_SITE.matchJob`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.matchJob`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-matchJob` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Says whether a role passes the board's filters and search.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
- Reads:
  - global `S`: the filters, the search and the saved list

## `window.CI_SITE.renderFeedStatus`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderFeedStatus` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Writes the job board's status line: loading, live with counts, couldn't load, or sample listings.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fill`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
- Reads:
  - global `FEED_STATE`
  - global `JOBS`
  - global `FEED_NEW`
- Writes:
  - dom `#feed-status`

## `window.CI_SITE.pageList`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.pageList`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-pageList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Chooses which page numbers the job board's pager shows: the first, the last, and the pages either side of the current one, with gaps marked.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
- Assumes:
  - PURE. Always the first and last page and the pages beside `p`, with `null` for a gap.

## `window.CI_SITE.renderJobs`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderJobs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Draws the job board: the status line, the count, this page of roles that pass the filters, and the pager.

- Runs when:
  - js-event `click on [data-action=jf], [data-action=jpage], [data-action=save] (with "Saved only" on)`
  - js-event `input in #job-q`: 150 ms after typing pauses
  - js-event `change of #t-saved or #job-per`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
  - `careers-industry/assets/js/site.js#window.CI_SITE.matchJob`
  - `careers-industry/assets/js/site.js#window.CI_SITE.countTo`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fmtD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.urgent`
  - `careers-industry/assets/js/site.js#window.CI_SITE.dlText`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageList`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.onFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `JOBS`
  - global `FEED_STATE`
  - global `S`
- Writes:
  - dom `#job-list`
  - dom `#job-pager`
  - dom `#saved-n`
  - dom `#job-count`
  - dom `#job-count-l`
  - global `S.page`: kept inside the pages there are

Known quirks:

- **dead-code, open** (`site-css-unused-selectors`, found batch 7 (theme styles, data, templates and patterns)): `site.css` keeps rules for classes that no theme or plugin file prints: `.badge`, `.job.closed`, `.note-box`, `.ptabs`, `.guide` (`.gl`, `ol`, `li`), `.checklist`/`.check`/`.bx`, `.ring`, `.adv-cards`/`.adv`, the outcomes `.prog` block (`.pl`, `.roles`), `.xyz-f`, and `.school .btn.light:hover`.

  Attached to `renderJobs` because `site.css` has no units and `renderJobs` is the function that would add `closed` (it doesn't: roles past their apply-by date are filtered out when the feed is loaded, site.js:127). The school band's buttons are block buttons (`is-style-hot`/`is-style-light`, styled in `blocks.css`), so `.school .btn.light:hover` has nothing to match. `guide.css` also has an unused `.xyz-f` rule. Checked class attributes, `classList` calls and `className` strings in .js, .php and .html across the theme and plugin.

  Evidence: careers-industry/assets/css/site.css:203, 491, 507, 522, 605-629, 635-639, 658-664, 749; parts/footer.html:13-20; inc/parts.php:117-121,132-133.

## `window.CI_SITE.updateHomeJobs`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-updateHomeJobs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Fills the home page's job tile: where the roles came from, how many there are, and the three newest.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.countTo`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fmtD`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.onFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `JOBS`
  - global `FEED_STATE`
- Writes:
  - dom `#hj-k`
  - dom `#hj-n`
  - dom `#hj-list`
- Assumes:
  - `#hj-k` and `#hj-list` are on the page whenever `#hj-n` is.

## `window.CI_SITE.onFeed`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.onFeed`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-onFeed` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Draws whatever on the page shows the job feed, once it has arrived.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadFeed.finish`

## `window.CI_SITE.renderElig`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderElig` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Shows the internship credit check's answer: "Looks good", or "Not yet" with what's still needed.

- Runs when:
  - js-event `change of an [data-elig] box`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `S.elig`
- Writes:
  - dom `#elig-result`

## `window.CI_SITE.renderFairPanel`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderFairPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Fills the spring fair's panel with the students' checklist or the partners' details, and marks the chosen tab.

- Runs when:
  - js-event `click on [data-action=fair-tab]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.moveInd`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `S.fairTab`
- Writes:
  - dom `#fair-panel`
  - dom `#fair-tabs [role=tab]`: `aria-selected`

## `window.CI_SITE.renderEvents`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderEvents` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Draws the Fairs & Events page's list of Events for the chosen audience, grouped by month, with past ones faded.

- Runs when:
  - js-event `click on [data-action=ev-aud]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDates`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evLink`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `EVENTS`
  - global `S.evAud`
  - global `S.remind`
- Writes:
  - dom `#ev-list`

## `window.CI_SITE.tickCountdown`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-tickCountdown` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Updates the spring fair's countdown: days, hours, minutes and seconds to its start.

- Runs when:
  - timer `setInterval, every second`: started by `setupWidgets`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `FAIR_TS`
  - other `document.hidden`
- Writes:
  - dom `#cd-d, #cd-h, #cd-m, #cd-s`
- Assumes:
  - `#cd-h`, `#cd-m` and `#cd-s` are on the page whenever `#cd-d` is.

## `window.CI_SITE.renderSP`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
- Page: `/codebase/careers-industry/assets/js/site/page-widgets/#fn-window-CI_SITE-renderSP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/page-widgets.mdx`)

Draws the Portfolio page's Student portfolios section (`portfolio.students`) for the chosen major: the site's own list, or placeholders until there is one.

- Runs when:
  - js-event `click on [data-action=sp-f]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - global `SITE.portfolios`: kept as `SPD`
  - global `RGP`
  - global `S.spF`
- Writes:
  - dom `#sp-grid`
  - dom `#sp-count`
  - dom `[data-action="sp-f"]`: `aria-pressed`

Known quirks:

- **bug, open** (`site-sp-card-animation-rgin-missing`, found batch 7 (theme styles, data, templates and patterns)): The past student portfolio cards (`.sp-card`) name the animation `rgIn`, but `@keyframes rgIn` is defined nowhere, so the cards appear without their entrance animation.

  `site.css` has no units, so this note sits on the function that draws the cards. `guide.css` has `@keyframes rdIn`, a different name. The reduced-motion rule `.sp-card { animation: none; }` at site.css:223 therefore cancels nothing.

  Evidence: careers-industry/assets/css/site.css:212 `.sp-card { … animation: rgIn .5s var(--ease) both; }`; `grep -rn rgIn careers-industry careers-industry-core` finds only that line; renderSP (site.js:639, :648) prints `class="sp-card"`.

## `window.CI_SITE.SECTION`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.SECTION`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-SECTION` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Adds a section to the register: its ID, its name, the function that draws it, and its settings. The first one registered under an ID wins.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: the text section, `any.text`
  - page-load `each section file's registration function`: run by `window.CI_SITE` through `window.CI_SECS`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Writes:
  - global `SEC`
  - global `SEC_LIST`
- Assumes:
  - The first registration of an id wins; a second is ignored.

Known quirks:

- **dead-code, open** (`site-section-feature-option-unread`, found batch 6 (theme JavaScript)): SECTION stores a `feature` option on each registered section, but nothing in site.js reads `.feature`.

  Evidence: site.js:376 `SEC[id] = { ... core: (o && o.core) || null, feature: (o && o.feature) || '' };`

## `window.CI_SITE.SN`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.SN`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-SN` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Gives the next section number on a page, like `3.2`, or the number a kept section brings with it.

- Called by:
  - `careers-industry/assets/js/sections/contact.js#inquiry`
- Reads:
  - global `NUM_FIX`
  - global `PAGE_NUM`
- Writes:
  - global `SEC_N`

## `window.CI_SITE.HN`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.HN`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-HN` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Gives the next number on the home page, two digits: `01`, `02`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `NUM_FIX`
- Writes:
  - global `HOME_N`

## `window.CI_SITE.renderSection`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-renderSection` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Draws one section from its block: with the block's own wording, only its live part when asked, and marked with its ID. A section whose file isn't loaded draws nothing and warns once.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`
- Reads:
  - global `SEC`
- Writes:
  - global `TXO`: for the length of one section, with a repeated section's own wording
  - global `CORE`
  - global `SEC_MISSING`
- Sends:
  - log `console.warn`: once per missing section
- Assumes:
  - The section's HTML starts with a tag: `data-sec` (and `data-ci-core`) is added to the first one.

## `window.CI_SITE.pageHtml`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-pageHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Draws a whole page's sections: the page's blocks when it has them, or else every section of that page in the order registered.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - global `BLOCKS`
  - global `VIEW`
  - global `SEC_LIST`
  - global `CI.rev`
- Writes:
  - global `PAGE_NUM`
  - global `SEC_N`
  - global `HOME_N`

## `window.CI_SITE.blockSteps`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.blockSteps`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-blockSteps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Gives the steps an editor wrote in a guide's block, or nothing when the block has none.

- Runs when:
  - call `careers-industry/assets/js/guides.js`: handed to `CI_GUIDES` as `blockSteps`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`
- Reads:
  - global `BLOCKS`

## `window.CI_SITE.ACCT`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ACCT`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-ACCT` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `ACCT`, the account settings from `CI.acct`. Among them are whether accounts are shown yet (`visible`) and the addresses of the sign-in, join and account pages (`signin`, `join`, `account`). It is an empty object when the page has none.

- Runs when:
  - page-load `a section file reads `A.ACCT``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ACCT`: CI.acct: the account pages' addresses and whether accounts are shown

## `window.CI_SITE.ADV_DONE`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ADV_DONE`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-ADV_DONE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `ADV_DONE`: what the person has booked, set by the booking form once the server confirms it: the kind (`advising` or `meeting`), when, and their first name. `null` until then.

- Runs when:
  - page-load `a section file reads `A.ADV_DONE``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ADV_DONE`: the advising or meeting request just sent, or null

Known quirks:

- **text-mismatch, open** (`advising-email-label-says-illinois`, found batch 6 (theme JavaScript)): The Career advising form always labels the email field "illinois.edu email *" with an illinois.edu placeholder, and "Request sent." by default promises "a calendar invite at your illinois.edu email". Staff can untick "Only @illinois.edu email addresses". Then any address is accepted and the invite goes to that address.

  `advising.js` is anonymous sections only (no units), so this note sits on `ADV_DONE`, which drives the "Request sent." box. The check depends on a setting. `site.js` refuses an address outside illinois.edu only when `ADV.illinoisOnly` is set. The plugin sets it from the `illinois` option (`cic_adv[illinois]`, the Settings tick box "Only @illinois.edu email addresses", on by default), and the server checks the same option. The label, the placeholder and the prefill rule (only an @illinois.edu address of the signed-in person) are fixed in the code. The "What happens next" sentence is wording staff can change, but its default names illinois.edu.

  Evidence: careers-industry/assets/js/sections/advising.js:15,23; careers-industry/assets/js/site.js:720; careers-industry-core/inc/advising.php:47,472,1396,1870

## `window.CI_SITE.ALUMNI`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ALUMNI`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-ALUMNI` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `ALUMNI`: the alumni list from the site data (`CI.site.alumni`), or an empty list.

- Runs when:
  - page-load `a section file reads `A.ALUMNI``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ALUMNI`: SITE.alumni

## `window.CI_SITE.ARR`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ARR`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-ARR` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `ARR`: the small arrow `→` drawn after link text, hidden from screen readers.

- Runs when:
  - page-load `a section file reads `A.ARR``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ARR`: the arrow drawn after a button's label

## `window.CI_SITE.CI`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.CI`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-CI` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `CI`: the page's facts, `window.CI`, as this file read them.

- Runs when:
  - page-load `a section file reads `A.CI``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI`: the page's facts

## `window.CI_SITE.COMMUNITY`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.COMMUNITY`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-COMMUNITY` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `COMMUNITY`: the community partners from the site data (`CI.site.community`), or an empty list.

- Runs when:
  - page-load `a section file reads `A.COMMUNITY``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `COMMUNITY`: SITE.community

## `window.CI_SITE.EMPLOYERS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.EMPLOYERS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-EMPLOYERS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `EMPLOYERS`: the employer partners from the site data (`CI.site.employers`), or an empty list.

- Runs when:
  - page-load `a section file reads `A.EMPLOYERS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `EMPLOYERS`: SITE.employers

## `window.CI_SITE.EVENTS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.EVENTS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-EVENTS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `EVENTS`: the Events for the lists, each an object of fields, from `CI.events`, or ten sample Events when the page's facts carry no Events list.

- Runs when:
  - page-load `a section file reads `A.EVENTS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `EVENTS`: the Events for the lists, from CI.events

## `window.CI_SITE.FAIR_TS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.FAIR_TS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-FAIR_TS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `FAIR_TS`: the spring fair's start, in milliseconds, from `centralTs`.

- Runs when:
  - page-load `a section file reads `A.FAIR_TS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `FAIR_TS`: the spring fair's start, as milliseconds

## `window.CI_SITE.FOLLOWUP`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.FOLLOWUP`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-FOLLOWUP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `FOLLOWUP`: how soon staff reply to the contact form, from the site data (`CI.site.followup`), or "within three business days".

- Runs when:
  - page-load `a section file reads `A.FOLLOWUP``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `FOLLOWUP`: SITE.followup

## `window.CI_SITE.G`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.G`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-G` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `G`: what the resume and portfolio guides share, made by `guides.js` (`window.CI_GUIDES`), or an empty object when that file isn't loaded.

- Runs when:
  - page-load `a section file reads `A.G``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `G`: what guides.js shares, or {}

## `window.CI_SITE.HINTS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.HINTS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-HINTS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `HINTS`: a hint for each contact-form interest, shown when the person picks that interest. Hints in the site data (`CI.site.hints`) replace the built-in ones.

- Runs when:
  - page-load `a section file reads `A.HINTS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `HINTS`: the contact form's hint for each topic

## `window.CI_SITE.INTERESTS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.INTERESTS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-INTERESTS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `INTERESTS`: the interests a partner can pick on the contact form, from the site data (`CI.site.interests`), or six defaults.

- Runs when:
  - page-load `a section file reads `A.INTERESTS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `INTERESTS`: the contact form's topics

## `window.CI_SITE.ME`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.ME`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-ME` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `ME`: the signed-in person, from `CI.me`, or `null` when signed out. Its saved roles, tracked applications and sign-ups change as the person acts, which is why it is read live.

- Runs when:
  - page-load `a section file reads `A.ME``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ME`: CI.me: the signed-in person, or null

## `window.CI_SITE.MODES`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.MODES`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-MODES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `MODES`: the kinds of work that can count for internship credit, from the editable wording.

- Runs when:
  - page-load `a section file reads `A.MODES``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `MODES`: the internship credit list "What can count"

## `window.CI_SITE.OUTCOMES`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.OUTCOMES`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-OUTCOMES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `OUTCOMES`: each Pathway's outcomes (roles and employers), from the site data, or built-in examples when no Pathway has any.

- Runs when:
  - page-load `a section file reads `A.OUTCOMES``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `OUTCOMES`: SITE.pathways or the built-in list

## `window.CI_SITE.PARTNERS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.PARTNERS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-PARTNERS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `PARTNERS`: the names for the names strip, from the site data (`CI.site.strip`), or five sample company names when the page has no site data.

- Runs when:
  - page-load `a section file reads `A.PARTNERS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PARTNERS`: `SITE.strip`, or five sample company names when there is no site data

## `window.CI_SITE.PATH`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.PATH`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-PATH` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `PATH`: the home page's years for the year-by-year path, from the editable wording.

- Runs when:
  - page-load `a section file reads `A.PATH``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PATH`: the home page's years

## `window.CI_SITE.PROJECTS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.PROJECTS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-PROJECTS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `PROJECTS`: the example sponsored studio projects, from the editable wording.

- Runs when:
  - page-load `a section file reads `A.PROJECTS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PROJECTS`: the example sponsored projects

Known quirks:

- **bug, open** (`community-example-throws-on-empty-projects`, found batch 6 (theme JavaScript)): The Community page's `community.example` section throws when the shared example projects list (`A.PROJECTS`) is empty, because it reads `ex[2]` from `undefined`. The PHP converter for the same section guards against this; the JavaScript doesn't.

  `community.js` has no units in the source index (its sections are anonymous), so this note sits on `PROJECTS`, the list it reads. `var ex = A.PROJECTS.filter(...)[0] || A.PROJECTS[0];` is `undefined` when the list is empty, and `art(ex[2])` then throws a TypeError. Staff can empty the list: it is the shared wording 'Partner with us|Sponsored studios › Example projects' (inc/shared-text.php), the field editor's Remove button has no minimum, and `ci_text_clean` keeps an empty list, which `TD` then uses because it is still an array. `renderSection` has a `try`/`finally` but no `catch`, so on a page made only of sections `render()` stops and the page is not drawn. On a page built from blocks `mountSection` catches the error, logs it and leaves the section as it was. `convert-drawn.php` falls back to `[ '', '', 0 ]` for the same case. `partners.js` and `event-pages.js` map over the list, so an empty list does not break them.

  Evidence: careers-industry/assets/js/sections/community.js:26-27; careers-industry/assets/js/site.js:191,393,1148,1178-1185; careers-industry/assets/js/field-editor.js:85; careers-industry/inc/convert-drawn.php:196-205; careers-industry/inc/shared-text.php:15-18; careers-industry/inc/site-text.php:126-160

## `window.CI_SITE.PROJ_STEPS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.PROJ_STEPS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-PROJ_STEPS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `PROJ_STEPS`: the steps of a sponsored studio, from the editable wording.

- Runs when:
  - page-load `a section file reads `A.PROJ_STEPS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PROJ_STEPS`: the sponsored studio timeline

## `window.CI_SITE.RGP`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.RGP`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-RGP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `RGP`: the two example resumes the resume guide draws (see `rsNorm`).

- Runs when:
  - page-load `a section file reads `A.RGP``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RGP`: the two example resumes

## `window.CI_SITE.S`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.S`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-S` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `S`: the shared state: the job board's filters and page, the saved roles, the guides' choices, the Events list's audience, the fair's tab, the credit check's boxes, the booker's week and slot, the contact form's interest. Sections both read and change it.

- Runs when:
  - page-load `a section file reads `A.S``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `S`: the shared state

## `window.CI_SITE.SITE`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.SITE`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-SITE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `SITE`: the site data, `CI.site`, from the plugin: Pathways, partners, alumni, interests and more. `null` when the page has none.

- Runs when:
  - page-load `a section file reads `A.SITE``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `SITE`: CI.site

## `window.CI_SITE.WAYS`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.WAYS`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-WAYS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `WAYS`: the ways to partner with the program, grouped by how much time they take, from the editable wording.

- Runs when:
  - page-load `a section file reads `A.WAYS``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `WAYS`: the ways to partner

## `window.CI_SITE.restUrl`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-restUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Gives the address of one of the plugin's REST API routes, for a section file that sends its own requests.

- Runs when:
  - page-load `a section file reads `A.restUrl``: through `SEC_API`, the toolbox `site.js` hands every section file
- Calls:
  - `careers-industry/assets/js/site.js#ciRestUrl`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#saveIcs`
  - `careers-industry/assets/js/sections/review-event.js#rest`
- Reads:
  - global `CI.rest`

## `window.CI_SITE.upcoming`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.upcoming`
- Page: `/codebase/careers-industry/assets/js/site/sections/#fn-window-CI_SITE-upcoming` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/sections.mdx`)

Hands a section file `upcoming`: the Events from today on, leaving out the Expo's entry.

- Runs when:
  - page-load `a section file reads `A.upcoming``: through `SEC_API`, the toolbox `site.js` hands every section file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `upcoming`: the Events still to come, without the Expo

## `window.CI_SITE.on`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.on`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-on` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Adds an event listener, except in the block editor, where the site's copies must not answer clicks.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupScroller`
- Assumes:
  - In the editor (`CI.editor`) it adds nothing, so the editor's copies of the site never answer clicks.
  - A missing element is skipped.

## `window.CI_SITE.raw`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.raw`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-raw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Finds the saved wording for a key, as it was saved, or the default.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Reads:
  - global `TXO`: the page's wording: each block's own edits (`CI.blocks[].t`) and `CI.text`

## `window.CI_SITE.mark`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.mark`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-mark` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

In the block editor, wraps a piece of wording in invisible markers that say which key it is, so the editor can make it editable where it stands.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
- Reads:
  - global `CI.mark`
  - global `CI.lock`: wording edited on another page
- Writes:
  - global `KEYLOG`: one entry per marked text, its key, place and default
- Assumes:
  - Only the block editor marks text; on the site it hands back the text unchanged.

## `window.CI_SITE.isCode`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.isCode`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-isCode` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Guesses whether a string in a list is a short code (like `jobs` or `id`) rather than wording, so it isn't marked for editing.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
- Assumes:
  - PURE. Up to 14 lowercase letters, digits and `_#.-`, but not a number of two or more digits.

## `window.CI_SITE.markDeep`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-markDeep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Marks every piece of wording inside a list or object for editing, and leaves codes alone.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.isCode`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mark`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`

## `window.CI_SITE.fill`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.fill`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-fill` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Fills `{name}` placeholders in a message, like `{count}` in `Live feed. {count} open positions`.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
- Assumes:
  - PURE. A placeholder with no value stays as it is.

## `window.CI_SITE.hasTag`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.hasTag`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-hasTag` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Says whether a piece of wording may hold HTML: when its default has a tag, or it belongs to the resume guide.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Assumes:
  - PURE. Keys starting `Resume guide|` or `Resume|Section by section` always count as rich.

## `window.CI_SITE.plain`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.plain`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-plain` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Makes edited wording plain text by turning `<` and `>` into `&lt;` and `&gt;`, so it can't add a tag.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plainDeep`
- Assumes:
  - PURE. Turns only `<` and `>` into entities; anything not a string is handed back as it is.

## `window.CI_SITE.plainDeep`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.plainDeep`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-plainDeep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Makes every string inside a list or object plain text.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.plain`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plainDeep`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plainDeep`

## `window.CI_SITE.T`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-T` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Gives the wording for a key: the saved edit, made plain unless its default has tags, or the default. In the editor it is marked for editing in place.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.raw`
  - `careers-industry/assets/js/site.js#window.CI_SITE.hasTag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plain`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mark`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.contactEmail`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.sec`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/sections/contact.js#inquiry`
  - `careers-industry/assets/js/sections/contact.js#meetBody`
  - `careers-industry/assets/js/sections/contact.js#meetDone`
  - `careers-industry/assets/js/sections/events.js#evSubscribe`
  - `careers-industry/assets/js/sections/expo-live.js#PAY`
  - `careers-industry/assets/js/sections/expo-live.js#SHARES`
  - `careers-industry/assets/js/sections/expo-live.js#STATUS`
  - `careers-industry/assets/js/sections/expo-live.js#answerLine`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#attendButton`
  - `careers-industry/assets/js/sections/expo-live.js#attendWhy`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledNotice`
  - `careers-industry/assets/js/sections/expo-live.js#contactLink`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#earlyText`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#icsButton`
  - `careers-industry/assets/js/sections/expo-live.js#invoiceNote`
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#itemState`
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
  - `careers-industry/assets/js/sections/expo-live.js#mineChip`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`
  - `careers-industry/assets/js/sections/expo-live.js#pitchStatus`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
  - `careers-industry/assets/js/sections/expo-live.js#reviewButton`
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
  - `careers-industry/assets/js/sections/expo-live.js#svHint`
  - `careers-industry/assets/js/sections/expo-live.js#svQuestion`
  - `careers-industry/assets/js/sections/expo-live.js#tablesText`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
  - `careers-industry/assets/js/sections/home.js#homeFinder`
  - `careers-industry/assets/js/sections/pathways.js#pickLine`
  - `careers-industry/assets/js/sections/review-event.js#availHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookedHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
  - `careers-industry/assets/js/sections/review-event.js#goneHtml`
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
  - `careers-industry/assets/js/sections/review-event.js#saveTimes.done`
  - `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#studentHtml`
  - `careers-industry/assets/js/sections/review-event.js#svHtml`
  - `careers-industry/assets/js/sections/review-event.js#svQuestion`
  - `careers-industry/assets/js/sections/review-event.js#thanksHtml`
  - `careers-industry/assets/js/sections/review-event.js#timesHtml`
  - `careers-industry/assets/js/sections/review-event.js#timesText`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`
- Reads:
  - global `TXO`
- Assumes:
  - `tools/site-text.js` reads each call’s key and default from the source without running it, so each must be a plain value written in the call.

## `window.CI_SITE.TR`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-TR` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Like `T`, but never marked for editing. It is for wording that isn't drawn on the section itself: messages, link addresses, a date.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.raw`
  - `careers-industry/assets/js/site.js#window.CI_SITE.hasTag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plain`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.done`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
  - `careers-industry/assets/js/site.js#window.CI_SITE.selectText`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Reads:
  - global `TXO`
- Assumes:
  - `tools/site-text.js` reads each call’s key and default from the source without running it, so each must be a plain value written in the call.

## `window.CI_SITE.TD`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.TD`
- Page: `/codebase/careers-industry/assets/js/site/site-text/#fn-window-CI_SITE-TD` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/site-text.mdx`)

Gives a list or a set of values for a key, like the home page's years or the fair checklists: the saved one if it has the default's shape, made plain unless the default has tags.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.raw`
  - `careers-industry/assets/js/site.js#window.CI_SITE.hasTag`
  - `careers-industry/assets/js/site.js#window.CI_SITE.plainDeep`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markDeep`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
- Reads:
  - global `TXO`
  - global `CI.mark`
- Assumes:
  - `tools/site-text.js` reads each call’s key and default, and column labels, from the source without running it, so each must be a plain value written in the call.
  - A saved value of another type than the default (a list for a list, a string for a string) is ignored.

## `window.CI_SITE.effTheme`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.effTheme`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-effTheme` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Says whether the page is showing dark or light: the visitor's choice when they made one, otherwise their computer's.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme`
- Reads:
  - dom `html[data-theme]`
  - other `prefers-color-scheme: dark`

## `window.CI_SITE.syncThemeBtn`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-syncThemeBtn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Sets the dark mode button to match the page: its look, and what it says it will do.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: on the site only
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.effTheme`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onSys`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`
- Writes:
  - dom `#theme-btn`: class `is-dark`, `aria-label` and `title`

## `window.CI_SITE.toggleTheme`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-toggleTheme` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Switches between dark and light, with a circle that grows from the button where the browser can, and remembers the choice.

- Runs when:
  - js-event `click on [data-action=theme]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.effTheme`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `html`: classes `vt-theme` or `theme-fade` for the change

## `window.CI_SITE.toggleTheme.apply`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-toggleTheme-apply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Makes the switch: sets `data-theme`, remembers it, and updates the button.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme`
- Writes:
  - dom `html[data-theme]`
  - storage `ci-theme`: `dark` or `light`

## `window.CI_SITE.onSys`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.onSys`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-onSys` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Updates the dark mode button when the computer switches between light and dark.

- Runs when:
  - js-event `change of prefers-color-scheme`: on the site only
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.scrollToAnchor`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-scrollToAnchor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Scrolls to the section the address's `#` names, once, after the page is drawn.

- Runs when:
  - js-event `hashchange`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.route`
- Reads:
  - global `pendingAnchor`
  - dom `#sec-<name>, or the section in `ANCHORS``
- Writes:
  - global `pendingAnchor`: cleared

## `window.CI_SITE.closeNav`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-closeNav` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Closes every menu group, except one if given.

- Runs when:
  - js-event `click outside a menu group, or on a link in one`
  - js-event `keydown Escape`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.openGroup`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.route`
- Writes:
  - dom `#nav .ng`: class `open`; its button's `aria-expanded`

## `window.CI_SITE.openGroup`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.openGroup`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-openGroup` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Opens one menu group and closes the others.

- Runs when:
  - js-event `click on .ng-btn`
  - js-event `mouseenter on #nav .ng`: wide screens with hover
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the menu group`: class `open`; `aria-expanded`

## `window.CI_SITE.route`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.route`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-route` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Reads the page from the address's `#` and draws it. It is left from when the site was one page; nothing calls it now.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`
  - `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
  - `careers-industry/assets/js/site.js#window.CI_SITE.route.doRender`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `location.hash`
  - global `V`
- Assumes:
  - Nothing calls it.

Known quirks:

- **dead-code, open** (`site-route-never-called`, found batch 6 (theme JavaScript)): route() is never called: nothing in the theme calls it, and `V` (which it reads) is filled only at the end of the file. Pages are drawn by mount() and render() instead.

  Evidence: site.js:1127 `function route() {`; grep finds no `route(` call; `var V = {}` at 371 is filled only at 1732.

## `window.CI_SITE.route.doRender`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.route.doRender`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-route-doRender` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Draws the page `route` chose.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.route`

## `window.CI_SITE.sendSnapshot`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-sendSnapshot` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Sends the page as first drawn to the plugin, for a page snapshot, and tells the window that asked how it went.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot.tell`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
- Reads:
  - global `CI.snapshot.id`
- Writes:
  - global `snapSent`
- Sends:
  - http `POST /ci/v1/snapshot`: `{ id, html }` or `{ id, mounts }`

## `window.CI_SITE.sendSnapshot.tell`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot.tell`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-sendSnapshot-tell` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Tells the window that opened this page, the editor or Appearance › Page snapshots, how the snapshot went.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`
- Sends:
  - event `postMessage { ciSnapshot, id }`: to the opening window, same origin only

## `window.CI_SITE.render`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.render`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-render` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Draws a page made only of sections into `#view`, then sets up the menu, the live parts, and the motion.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
  - `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
  - `careers-industry/assets/js/site.js#window.CI_SITE.route.doRender`
- Reads:
  - global `V`
- Writes:
  - dom `#view`: the whole page
  - dom `#nav a`: `aria-current`
  - dom `#nav .ng`: class `cur`
  - dom `#menu-btn`
  - global `current`
  - global `first`

## `window.CI_SITE.mountSection`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-mountSection` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Draws one section into its place on a page built from blocks, with its block's wording and settings, and keeps its number when drawn again.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Reads:
  - global `BLOCKS`
  - dom `.ci-mount`: `data-ci-n`, `data-ci-sec`, `data-sec-n`, `data-home-n`
- Writes:
  - dom `.ci-mount`: its HTML, numbering attributes and class `ci-h-off`
  - dom `.wp-block-group.is-style-section`: `hidden` when a feature has nothing to show
  - global `BODY_ONLY`
  - global `NUM_FIX`
  - global `SEC_N`
  - global `HOME_N`
- Sends:
  - log `console.error`: when a section throws

## `window.CI_SITE.nativeView`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.nativeView`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-nativeView` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Gives the view when the page is built from blocks, or nothing.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.hasMount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`

## `window.CI_SITE.hasMount`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.hasMount`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-hasMount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Says whether this page, built from blocks, holds a section from another page: the contact form placed on the Employers page, say.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.nativeView`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.rerender`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-rerender` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Draws one page's sections again after a change: the whole view, or on a page built from blocks only that page's sections, in their places.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.nativeView`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mountSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `window.CI_SITE.setupWidgets`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-setupWidgets` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Fills each live part the page has: the home page's search and path, the job board, the credit check, the fair, the Events, Event sign-ups and booking, the countdown, the guides, the portfolios and the booker.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupPath`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupScroller`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.get`
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
  - `careers-industry/assets/js/site.js#window.CI_SITE.advType`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgGo`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Reads:
  - storage `ci-rg-jump`
- Writes:
  - storage `ci-rg-jump`: cleared once used

Known quirks:

- **dead-code, open** (`site-path-io-always-null`, found batch 6 (theme JavaScript)): `pathIO` is only ever null. setupPath never assigns an observer to it, so the disconnect branches never run.

  Evidence: site.js:1008 `var pathIO = null, activeCh = -1;`, 1010 `if (pathIO) { pathIO.disconnect(); pathIO = null; }`, 1203 `... else if (pathIO) { pathIO.disconnect(); pathIO = null; }`. There is no other assignment.

## `window.CI_SITE.rewriteLinks`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
- Page: `/codebase/careers-industry/assets/js/site/theme-and-router/#fn-window-CI_SITE-rewriteLinks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/theme-and-router.mdx`)

Gives old-style `#page` links in drawn sections the real page's address, unless they point at the page already open.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.routeUrl`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
- Writes:
  - dom `a[href^="#"]`: to the page's real address, except links to the page drawn

## `ciRestUrl`

- Id: `careers-industry/assets/js/site.js#ciRestUrl`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-ciRestUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Joins a path, like `me` or `expo/rep?rep=1`, to the REST API's base address, whichever kind of address the site uses.

- Runs when:
  - test `dev/checks.php`: Q31: four bases and paths, with and without `?rest_route=`
  - call `careers-industry/assets/js/account.js`: as `window.ciRestUrl`
- Called by:
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/site.js#window.CI_SITE.api`
  - `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`
- Assumes:
  - PURE. Only the first `?` of the path is turned into `&`.

## `window.CI_SITE`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

The whole script in one function. Called with the page's facts, it builds every tool, registers every section, adds the page's listeners and draws the page. In the block editor it hands back the functions the editor needs instead.

- Runs when:
  - file-load `careers-industry/assets/js/site.js`: last line: `window.CI_SITE(window.CI)` unless `window.CI_EDITOR` is set
  - call `careers-industry/assets/js/editor.js`: `lib()`, once per drawing in the block editor, with `editor: true`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.on`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
  - `careers-industry/assets/js/site.js#window.CI_SITE.isoDay`
  - `careers-industry/assets/js/site.js#window.CI_SITE.centralTs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.savedLoad`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
  - `careers-industry/assets/js/site.js#window.CI_SITE.SECTION`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.moveInd`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
- Called by:
  - `careers-industry/assets/js/editor.js#lib`
- Reads:
  - global `window.CI`: the page's facts from `ci_front_data` (or `CI_IN` from the editor)
  - global `window.CI_SECS`: each section file's registration function
  - global `window.CI_GUIDES`: from guides.js, when loaded
  - global `window.CI_EDITOR`
  - storage `ci-saved-roles-v2`
  - storage `ci-saved-roles-who`
  - storage `ci-remind`
  - storage `ci-rg-prog`
  - storage `ci-pg-fmt`
  - storage `ci-pg-type`
  - storage `ci-xyz`
  - storage `ijb-filters`
  - storage `ci-theme`
  - request `location.search`: kept as `QS`
  - other `matchMedia`: `prefers-reduced-motion`, `pointer: fine`, `prefers-color-scheme: dark`, hover width
- Writes:
  - global `window.ciRestUrl`: set beside it, on the file's first lines
  - storage `ci-saved-roles-v2`: on a signed-in page, or when the owner changed
  - storage `ci-saved-roles-who`
  - dom `html[data-theme]`: from `ci-theme`, outside the editor
  - storage `ci-rg-jump`: by the `pg-rs` button, so the resume guide opens at a step
  - storage `ci-pg-type`: by the `rg-pf` button, the resume guide’s program carried to the portfolio guide
- Sends:
  - log `console.info`: `[Careers & Industry] site.js` and the version
  - http `POST /ci/v1/advising/request`: the booking form (`#bk-form`) listener
  - http `POST /ci/v1/inquiry`: the contact form (`#inq`) listener
- Assumes:
  - In the editor it returns `editorApi()` before drawing anything; on the site it returns `null`.
  - Every listener added through `on` is skipped in the editor.

Known quirks:

- **dead-code, open** (`site-sec-api-signin-href-twice`, found batch 6 (theme JavaScript)): SEC_API lists `signinHref` twice. The second entry overwrites the first with the same function, so this is harmless.

  Evidence: site.js:417 `signinHref: signinHref,` and site.js:467 `signinHref: signinHref,`
- **dead-code, open** (`site-xyz-and-remind-never-written`, found batch 6 (theme JavaScript)): `S.xyz` and `S.remind` are read from the browser's storage (`ci-xyz`, `ci-remind`) but never written. The `on` variables built from S.remind in renderEvents, evRows and nextUp are never used.

  Evidence: site.js:225 `remind: store.get('ci-remind', [])` and `xyz: store.get('ci-...`; no store.set for either key; site.js:599, 773 `var on = S.remind.indexOf(e.id) > -1, past = ...`, 790 `var on = S.remind.indexOf(nx.id) > -1;` with `on` unused.

## `window.CI_SITE.$`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-$` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Finds the first element on the page that matches a selector, like `#job-list`.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgGo`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOrder`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgGo`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.advType`
  - `careers-industry/assets/js/site.js#window.CI_SITE.closeDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.closePal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markPal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.moveInd`
  - `careers-industry/assets/js/site.js#window.CI_SITE.nativeView`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onFeed`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openPal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFeedStatus`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.scrollToAnchor`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupScroller`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncThemeBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tickCountdown`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toast`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trapTab`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.typewriter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateSlotSum`
- Facts: checked, nothing to record.

## `window.CI_SITE.$$`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-$$` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Finds every element that matches a selector, as an ordinary array.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOrder`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.ciShow`
  - `careers-industry/assets/js/site.js#window.CI_SITE.closeNav`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvBooking`
  - `careers-industry/assets/js/site.js#window.CI_SITE.fillEvSignups`
  - `careers-industry/assets/js/site.js#window.CI_SITE.filterPW`
  - `careers-industry/assets/js/site.js#window.CI_SITE.hasMount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.markPal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.mount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.onScroll`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rerender`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setChapter`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMagnetic`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupReveals`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trapTab`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updatePath`
- Facts: checked, nothing to record.

## `window.CI_SITE.get`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.get`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-get` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Reads a value this browser saved in its local storage, or a default.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Reads:
  - storage `any key it is given`
  - global `CI.snapshot`: a page snapshot reads nothing from storage
- Assumes:
  - Anything stored that is not JSON, or storage that throws, gives the default.

## `window.CI_SITE.set`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.set`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-set` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Saves a value in this browser's local storage, as JSON.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.saveFilters`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
  - `careers-industry/assets/js/site.js#window.CI_SITE.toggleTheme.apply`
- Writes:
  - storage `any key it is given`: as JSON; a full or blocked storage is ignored

## `window.CI_SITE.esc`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-esc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Escapes text so it can go into the page's HTML as text, never as tags.

- Runs when:
  - test `dev/checks.php`: with `attr`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.contactEmail`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.exHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfImg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgJourney`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/sections/alumni.js#alumniCards`
  - `careers-industry/assets/js/sections/contact.js#inquiry`
  - `careers-industry/assets/js/sections/contact.js#meetBody`
  - `careers-industry/assets/js/sections/contact.js#meetDone`
  - `careers-industry/assets/js/sections/event-pages.js#revRows`
  - `careers-industry/assets/js/sections/events.js#evSubscribe`
  - `careers-industry/assets/js/sections/expo-live.js#PAY`
  - `careers-industry/assets/js/sections/expo-live.js#SHARES`
  - `careers-industry/assets/js/sections/expo-live.js#STATUS`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#bad`
  - `careers-industry/assets/js/sections/expo-live.js#contactLink`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#discLabel`
  - `careers-industry/assets/js/sections/expo-live.js#disciplines`
  - `careers-industry/assets/js/sections/expo-live.js#earlyText`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#icsButton`
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
  - `careers-industry/assets/js/sections/expo-live.js#mineChip`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`
  - `careers-industry/assets/js/sections/expo-live.js#pbad`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`
  - `careers-industry/assets/js/sections/expo-live.js#pitchStatus`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
  - `careers-industry/assets/js/sections/expo-live.js#reviewButton`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
  - `careers-industry/assets/js/sections/expo-live.js#svItem`
  - `careers-industry/assets/js/sections/expo-live.js#svQuestion`
  - `careers-industry/assets/js/sections/expo-live.js#svRadios`
  - `careers-industry/assets/js/sections/expo-live.js#textHtml`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
  - `careers-industry/assets/js/sections/pathways.js#pickBox`
  - `careers-industry/assets/js/sections/pathways.js#pickName`
  - `careers-industry/assets/js/sections/review-event.js#availHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml.bad`
  - `careers-industry/assets/js/sections/review-event.js#bookedHtml`
  - `careers-industry/assets/js/sections/review-event.js#chips`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
  - `careers-industry/assets/js/sections/review-event.js#studentHtml`
  - `careers-industry/assets/js/sections/review-event.js#svHtml`
  - `careers-industry/assets/js/sections/review-event.js#svQuestion`
  - `careers-industry/assets/js/sections/review-event.js#thanksHtml`
  - `careers-industry/assets/js/sections/review-event.js#timesHtml`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.chipRow`
  - `careers-industry/assets/js/site.js#window.CI_SITE.done`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.exHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDates`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDetails`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignup`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
  - `careers-industry/assets/js/site.js#window.CI_SITE.hostBlock`
  - `careers-industry/assets/js/site.js#window.CI_SITE.marquee`
  - `careers-industry/assets/js/site.js#window.CI_SITE.nextUp`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.opts`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageHead`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.partnerCards`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderElig`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderEvents`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderFairPanel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupMotion`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackBtn`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
  - `careers-industry/assets/js/site.js#window.CI_SITE.updateHomeJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.waysGrid`
- Assumes:
  - PURE. Escapes `&`, `<`, `>`, `"` and `'`; `null` and `undefined` become `''`.

## `window.CI_SITE.safeUrl`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-safeUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Checks an address before it goes into a link. Web, mail, phone, in-page and same-site addresses pass; anything that could run code, or go to another site in disguise, comes back empty.

- Runs when:
  - test `dev/checks.php`: S22: seventeen addresses, the same list as account.js's copy
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfImg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/sections/pathways.js#pickName`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDates`
  - `careers-industry/assets/js/site.js#window.CI_SITE.evDetails`
  - `careers-industry/assets/js/site.js#window.CI_SITE.normalize`
  - `careers-industry/assets/js/site.js#window.CI_SITE.openDrawer`
  - `careers-industry/assets/js/site.js#window.CI_SITE.partnerCards`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderJobs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.waysGrid`
- Assumes:
  - PURE. Keeps web, mail, phone, in-page, same-site and relative addresses; anything else is `''`.

## `window.CI_SITE.attr`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.attr`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-attr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Gets wording ready to go inside an HTML attribute, like `aria-label="…"`, escaped exactly once.

- Runs when:
  - test `dev/checks.php`: S22: with `esc`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/home.js#homeFinder`
  - `careers-industry/assets/js/sections/pathways.js#pickBox`
  - `careers-industry/assets/js/sections/pathways.js#pickName`
  - `careers-industry/assets/js/sections/review-event.js#studentHtml`
  - `careers-industry/assets/js/sections/review-event.js#timesHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.chipRow`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderHomeChips`
- Assumes:
  - PURE. Undoes only `&lt;` and `&gt;` (what `plain` adds) before escaping once.

## `window.CI_SITE.get~2`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.get~2`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-get~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

A stand-in for reading the address's query in an old browser: it always says "not there".

- Runs when:
  - page-load `a lookup in `QS` when `URLSearchParams` is missing`: stands in for `URLSearchParams.get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `null`.

## `window.CI_SITE.routeUrl`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.routeUrl`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-routeUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Turns a page's short name, like `jobs` or `partners/levels`, into that page's real address, with the second part as a `#` anchor.

- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.go`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderPal.go~3`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rewriteLinks`
- Reads:
  - global `CI.routes`: kept as `ROUTES`: each view's page address
- Assumes:
  - Only the part before the first `/` is looked up; the second part becomes a `#` anchor and any further parts are dropped.

## `window.CI_SITE.api`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.api`
- Page: `/codebase/careers-industry/assets/js/site/toolbox/#fn-window-CI_SITE-api` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/site/toolbox.mdx`)

Sends one request to the plugin's REST API and hands back its answer, or an error with the server's message.

- Calls:
  - `careers-industry/assets/js/site.js#ciRestUrl`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evSignupClick`
  - `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`
  - `careers-industry/assets/js/site.js#window.CI_SITE.loadAdvising`
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
  - `careers-industry/assets/js/site.js#window.CI_SITE.sendSnapshot`
  - `careers-industry/assets/js/site.js#window.CI_SITE.syncSaved`
  - `careers-industry/assets/js/site.js#window.CI_SITE.trackJob`
- Reads:
  - global `CI.rest`: kept as `REST`
  - global `CI.nonce`: sent as `X-WP-Nonce` when there is one
- Sends:
  - http `the REST API, ci/v1`: `fetch` with `cache: no-store` and same-origin credentials; JSON in and out
- Assumes:
  - A failed answer rejects with an `Error` whose message is the server's `message` (or `HTTP` and the status), with `data` and `status` added. An answer that is not JSON counts as `{}`.
