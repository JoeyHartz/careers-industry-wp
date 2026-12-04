# careers-industry/assets/js/sections/expo-live.js

The second part of expo-live.js. The Expo's date with its countdown, and the Sponsorship Packages with their Register buttons.

Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Documented: 139. With facts: 139.

## `tick`

- Id: `careers-industry/assets/js/sections/expo-live.js#tick`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/#fn-tick` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Moves every countdown on the page on by one second, and stops itself when no countdown is left.

- Runs when:
  - timer `setTimeout 0, then setInterval every 1000 ms`: started by `whenHtml`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Reads:
  - dom `.expo-cd [data-at]`
  - other `the clock`
  - global `cdTimer`
- Writes:
  - dom `.expo-cd [data-u]`: the days, hours, minutes and seconds
  - global `cdTimer`: cleared when no countdown is left

## `whenHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/#fn-whenHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Draws the Expo's date: its day, hours and place with a countdown, "Date to be announced" when there is none ahead, or the cancelled notice.

- Runs when:
  - page-load `the expo.when section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledNotice`
  - `careers-industry/assets/js/sections/expo-live.js#attr`
  - `careers-industry/assets/js/sections/expo-live.js#tick`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml.t`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `CI.editor`: true in the block editor
  - global `cdTimer`
- Writes:
  - global `cdTimer`
- Sends:
  - output `div.expo-when`: returned HTML

## `whenHtml.t`

- Id: `careers-industry/assets/js/sections/expo-live.js#whenHtml.t`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/#fn-whenHtml-t` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Writes one moment as a Chicago clock time, like "10:00 AM".

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Facts: checked, nothing to record.

## `pkgButton`

- Id: `careers-industry/assets/js/sections/expo-live.js#pkgButton`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/#fn-pkgButton` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Draws a package's button: Sign in to register for visitors, Register for a partner who may register now, or nothing.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#now`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#editing`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Sends:
  - output `the package's button`: returned HTML

## `pkgsInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages/#fn-pkgsInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/date-and-packages.mdx`)

Draws the Sponsorship Packages: a card for each with its name, price, tables, places left, benefits and button, then the invoice note.

- Runs when:
  - page-load `the expo.packages section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#invoiceNote`
  - `careers-industry/assets/js/sections/expo-live.js#money`
  - `careers-industry/assets/js/sections/expo-live.js#tablesText`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
- Sends:
  - output `the Sponsorship Packages`: returned HTML

## `exInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#exInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-exInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws the Exhibitors: a filter by program, then a card for each organization, with its table number for those allowed to see it.

- Runs when:
  - page-load `the expo.exhibitors section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#disciplines`
  - `careers-industry/assets/js/sections/expo-live.js#discLabel`
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#attr`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#host`
  - `careers-industry/assets/js/sections/expo-live.js#initials`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.filter`
- Sends:
  - output `the Exhibitors`: returned HTML

## `box`

- Id: `careers-industry/assets/js/sections/expo-live.js#box`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-box` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Wraps a feature's content in its box, hidden while there is nothing in it yet.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attBox`
  - `careers-industry/assets/js/sections/expo-live.js#myBox`
  - `careers-industry/assets/js/sections/expo-live.js#optoutBox`
  - `careers-industry/assets/js/sections/expo-live.js#panelBox`
  - `careers-industry/assets/js/sections/expo-live.js#pitchBox`
  - `careers-industry/assets/js/sections/expo-live.js#progBox`
  - `careers-industry/assets/js/sections/expo-live.js#repBox`
  - `careers-industry/assets/js/sections/expo-live.js#signupBox`
  - `careers-industry/assets/js/sections/expo-live.js#statusBox`
  - `careers-industry/assets/js/sections/expo-live.js#surveyBox`
- Facts: checked, nothing to record.

## `line`

- Id: `careers-industry/assets/js/sections/expo-live.js#line`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-line` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Writes one bold line, the shape every "where you stand" message takes.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#answerLine`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Facts: checked, nothing to record.

## `acts`

- Id: `careers-industry/assets/js/sections/expo-live.js#acts`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-acts` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Puts buttons in a row, or draws nothing when there are none.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Facts: checked, nothing to record.

## `dayText`

- Id: `careers-industry/assets/js/sections/expo-live.js#dayText`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-dayText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Writes a day and its hours in words, like "Thursday, March 4, 2027, 10:00 AM – 4:00 PM".

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#dayText.t`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`

## `dayText.t`

- Id: `careers-industry/assets/js/sections/expo-live.js#dayText.t`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-dayText-t` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Writes one moment as a Chicago clock time, like "10:00 AM".

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#dayText`
- Facts: checked, nothing to record.

## `isAttendeeKind`

- Id: `careers-industry/assets/js/sections/expo-live.js#isAttendeeKind`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-isAttendeeKind` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Says whether the person is a student, faculty member or alum, the kinds of account that sign up to attend.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#kind`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#signupBox`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`

## `attendWhy`

- Id: `careers-industry/assets/js/sections/expo-live.js#attendWhy`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-attendWhy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Gives the words for why a person can't sign up to attend: the account isn't approved, sign-up has closed, or the Expo is over.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`

Known quirks:

- **comment-mismatch, open** (`expo-live-attend-why-not-same-words`, found batch 2 (Expo)): The comment says `attendWhy` uses the same words as the server's `cic_expo_attend_message`. It doesn't: `over` has no full stop, only three codes are covered, and no caller asks for `over`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:345 (comment), 350; careers-industry-core/inc/expo/rules.php:352-361 ('This Expo is over.' and seven codes); callers at expo-live.js:383, 384, 408, 409.

## `contactUs`

- Id: `careers-industry/assets/js/sections/expo-live.js#contactUs`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-contactUs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws a Contact us button to the Contact page, with "Career fair" chosen.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#contactHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`

## `attendButton`

- Id: `careers-industry/assets/js/sections/expo-live.js#attendButton`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-attendButton` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws the Sign up to attend button, disabled while a sign-up is being sent.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Reads:
  - global `X.attBusy`

## `reviewButton`

- Id: `careers-industry/assets/js/sections/expo-live.js#reviewButton`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-reviewButton` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws "Book a portfolio review", to the Expo's Review Event, when it has one.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`

## `statusInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-statusInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Decides the one line that says where this person stands at the Expo, and the buttons for their next step.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledNotice`
  - `careers-industry/assets/js/sections/expo-live.js#contactHref`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#contactLink`
  - `careers-industry/assets/js/sections/expo-live.js#line`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#attendWhy`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#attendButton`
  - `careers-industry/assets/js/sections/expo-live.js#reviewButton`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#statusBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.failed`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.routes`
  - dom `[data-ci-sec="expo.register"]`: whether the Table registration feature is on this page, for the Register button
- Sends:
  - output `the status`: returned HTML

## `statusBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#statusBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-statusBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Starts loading `/expo/me` and draws the status feature's box.

- Runs when:
  - page-load `the expo.status section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `signupInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#signupInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-signupInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws the sign-up for students, faculty and alumni: a sign-in prompt, Sign up to attend, Cancel my sign-up, or why they can't.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#line`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#isAttendeeKind`
  - `careers-industry/assets/js/sections/expo-live.js#attendWhy`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#attendButton`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#signupBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.failed`
  - global `X.attErr`
  - global `X.attNote`
  - global `X.attBusy`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Sends:
  - output `the sign-up`: returned HTML

## `signupBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#signupBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up/#fn-signupBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/exhibitors-status-and-sign-up.mdx`)

Draws the sign-up feature's box, or nothing for partners and staff.

- Runs when:
  - page-load `the expo.signup section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#isAttendeeKind`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor

Known quirks:

- **question, open** (`expo-live-signup-heading-without-body`, found batch 2 (Expo)): The full (non-feature) version of `expo.signup` draws its heading "Sign up to attend" even when `signupBox` returns nothing, so partners and staff would see a heading with no body.

  This happens only for a block drawn without its `core` version, which the feature-only list should prevent.

  Evidence: careers-industry/assets/js/sections/expo-live.js:412-416; drawAll hides the group around a box only inside [data-ci-core] (117); every expo section is feature-only (careers-industry/inc/sections.php:33, CI_FEATURE_ONLY).

## `dropAfterFromUrl`

- Id: `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-dropAfterFromUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Takes `survey`, `optout` and `sig` out of the address without loading the page again.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadOptout`
  - `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
- Reads:
  - request `the page address`
- Writes:
  - other `the address bar and history entry`: `history.replaceState` without `survey`, `optout` and `sig`

## `sub`

- Id: `careers-industry/assets/js/sections/expo-live.js#sub`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-sub` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Puts values into a wording's `{name}` places, like `{expo}` and `{email}`.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
- Facts: checked, nothing to record.

## `svQ`

- Id: `careers-industry/assets/js/sections/expo-live.js#svQ`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svQ` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Gives the Expo Survey link, or `null` when the page wasn't opened from one.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
  - `careers-industry/assets/js/sections/expo-live.js#svPath`
- Reads:
  - global `AFTER_Q`: read from `survey` and `sig` in the address when the file starts

## `svPath`

- Id: `careers-industry/assets/js/sections/expo-live.js#svPath`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svPath` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Makes the REST address for the survey link: `expo/survey?survey=…&sig=…`.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#svQ`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#sendSurvey`

## `loadSurvey`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-loadSurvey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Asks the server, once, for the survey the link is for, then takes the link out of the address and draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`
  - `careers-industry/assets/js/sections/expo-live.js#svPath`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
- Reads:
  - global `SV`
- Writes:
  - global `SV.data`
  - global `SV.bad`
  - global `SV.err`
  - global `SV.loading`
- Sends:
  - http `GET ci/v1/expo/survey?survey=…&sig=…`

## `fieldsNamed`

- Id: `careers-industry/assets/js/sections/expo-live.js#fieldsNamed`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-fieldsNamed` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Finds every field of a form with a given name, such as all the radio buttons of one question.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#keepSurvey`
- Facts: checked, nothing to record.

## `keepSurvey`

- Id: `careers-industry/assets/js/sections/expo-live.js#keepSurvey`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-keepSurvey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Reads every answer in the survey form into `SV.draft`, by field name, so drawing the form again keeps them.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#fieldsNamed`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
- Reads:
  - dom `#expo-sv-form`: its fields
- Writes:
  - global `SV.draft`

## `svRadios`

- Id: `careers-industry/assets/js/sections/expo-live.js#svRadios`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svRadios` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws one row of radio buttons, ticking the one in the draft.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#svItem`
  - `careers-industry/assets/js/sections/expo-live.js#svQuestion`
- Reads:
  - global `SV.draft`

## `svHint`

- Id: `careers-industry/assets/js/sections/expo-live.js#svHint`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svHint` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws the hint under a rating: "1 is low and 5 is high."

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
  - `careers-industry/assets/js/sections/expo-live.js#svQuestion`

## `svQuestion`

- Id: `careers-industry/assets/js/sections/expo-live.js#svQuestion`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svQuestion` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws one survey question: a text box for short and long answers, or a row of choices for yes/no, rating and choice questions, with "(required)" and its error.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#svRadios`
  - `careers-industry/assets/js/sections/expo-live.js#svHint`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
- Reads:
  - global `SV.errs`
  - global `SV.draft`

## `svItem`

- Id: `careers-industry/assets/js/sections/expo-live.js#svItem`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-svItem` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws one Program Item to rate, 1 to 5, with its title and format.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#svRadios`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`

## `surveyForm`

- Id: `careers-industry/assets/js/sections/expo-live.js#surveyForm`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-surveyForm` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws the survey form: a greeting, the questions, the Program Items to rate, the form's error and Send answers.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#sub`
  - `careers-industry/assets/js/sections/expo-live.js#svHint`
  - `careers-industry/assets/js/sections/expo-live.js#svQuestion`
  - `careers-industry/assets/js/sections/expo-live.js#svItem`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
- Reads:
  - global `SV.msg`
  - global `SV.busy`
- Sends:
  - output `form#expo-sv-form`: returned HTML

## `loadRates`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadRates`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-loadRates` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Loads a presenter's averages once, then draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
- Reads:
  - global `SV.rates`
  - global `SV.rLoading`
  - global `SV.rFailed`
- Writes:
  - global `SV.rates`
  - global `SV.rFailed`
  - global `SV.rLoading`
- Sends:
  - http `GET ci/v1/expo/survey/ratings`

## `ratingsHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-ratingsHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws "How people rated what you presented": each item a signed-in presenter presented, with its average and how many ratings.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#sub`
  - `careers-industry/assets/js/sections/expo-live.js#loadRates`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `SV.rates`
- Sends:
  - output `ul.expo-ratings`: returned HTML

## `surveyInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#surveyInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-surveyInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Decides what the Expo Survey feature shows: a presenter's averages, the link's error, Loading, thanks, already answered, closed, or the form.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#svQ`
  - `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#surveyForm`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#surveyBox`
- Reads:
  - global `SV`
  - global `AFTER_Q`
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
- Sends:
  - output `the Expo Survey`: returned HTML

## `sendSurvey`

- Id: `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-sendSurvey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Sends the survey's answers and ratings, then shows thanks, or what the server said, and moves focus to it.

- Runs when:
  - js-event `submit of #expo-sv-form`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#svQ`
  - `careers-industry/assets/js/sections/expo-live.js#svPath`
  - `careers-industry/assets/js/sections/expo-live.js#keepSurvey`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `SV.data`
  - global `SV.draft`
  - global `SV.busy`
- Writes:
  - global `SV.busy`
  - global `SV.msg`
  - global `SV.errs`
  - global `SV.data`
  - global `SV.thanks`
  - global `SV.bad`
  - dom `focus`: the first refused field, or the line that took the form's place; `tabindex="-1"` on a line
- Sends:
  - http `POST ci/v1/expo/survey?survey=…&sig=…`: `{ answers, ratings }`

Known quirks:

- **bug, open** (`expo-live-survey-error-focus-greeting`, found batch 2 (Expo)): When sending fails without a refused field (a network error or a 429), focus moves to the survey's greeting, not to the error message.

  The error has `role="alert"`, so a screen reader still reads it out. Focus, though, lands on the greeting above the questions.

  Evidence: careers-industry/assets/js/sections/expo-live.js:997 (falls back to '.expo-sv-box [role=status], .expo-sv-box .expo-line'), 943 (the greeting is p.expo-line.expo-sv-hi, first in the box), 946 (the error is p.err after the questions).

## `surveyBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#surveyBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/expo-survey/#fn-surveyBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/expo-survey.mdx`)

Draws the Expo Survey's box, outside the editor.

- Runs when:
  - page-load `the expo.survey section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.editor`: true in the block editor

## `mineChip`

- Id: `careers-industry/assets/js/sections/expo-live.js#mineChip`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-mineChip` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Draws the chip that says what an entry of the day is to this person: Added, Your place, Waitlist, Presenting, Panelist, Reviewing or Your table.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#dayList`

## `dayList`

- Id: `careers-industry/assets/js/sections/expo-live.js#dayList`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-dayList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Draws a day as an ordered list: each entry's time, title, format and Space, with its chip and, where allowed, a Remove button.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#slotText`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#mineChip`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `PG.busy`
  - global `PG.err`
- Sends:
  - output `the day's list`: returned HTML

## `icsButton`

- Id: `careers-industry/assets/js/sections/expo-live.js#icsButton`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-icsButton` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Draws the Add to calendar button, and the error when a download failed.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
- Reads:
  - global `ICS`

## `onLanding`

- Id: `careers-industry/assets/js/sections/expo-live.js#onLanding`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-onLanding` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Says whether this page is the Expo's landing page.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#samePage`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
- Reads:
  - global `CI.routes.expo`
  - request `the page address`

## `myInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#myInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-myInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Decides what My Expo shows: a Representative's day, the person's own day, a sign-in prompt, a way to start taking part, or nothing.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#line`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#attendButton`
  - `careers-industry/assets/js/sections/expo-live.js#repQuery`
  - `careers-industry/assets/js/sections/expo-live.js#loadRep`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#icsButton`
  - `careers-industry/assets/js/sections/expo-live.js#onLanding`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#myBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.failed`
  - global `MY`
  - global `REP`
  - global `AFTER_Q`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
  - global `CI.routes`
  - dom `[data-ci-sec="expo.register"]`: whether the Table registration feature is on this page, for the Register button
- Sends:
  - output `My Expo`: returned HTML

## `myBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#myBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/my-expo/#fn-myBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/my-expo.mdx`)

Draws My Expo's box, outside the editor.

- Runs when:
  - page-load `the expo.my section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.editor`: true in the block editor

## `ooQ`

- Id: `careers-industry/assets/js/sections/expo-live.js#ooQ`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-ooQ` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Gives the opt-out link, or `null` when the page wasn't opened from one.

- Runs when:
  - js-event `click on [data-action=expo-optout], [data-action=expo-optout-undo]`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#ooPath`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
- Reads:
  - global `AFTER_Q`: read from `optout` and `sig` in the address when the file starts

## `ooPath`

- Id: `careers-industry/assets/js/sections/expo-live.js#ooPath`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-ooPath` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Makes the REST address for the opt-out link, with `on=1` to turn invitations back on.

- Runs when:
  - js-event `click on [data-action=expo-optout], [data-action=expo-optout-undo]`: `ooPath(true)` for Undo
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#ooQ`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadOptout`

## `loadOptout`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadOptout`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-loadOptout` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Asks the server, once, whose opt-out the link is for, then takes the link out of the address and draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#dropAfterFromUrl`
  - `careers-industry/assets/js/sections/expo-live.js#ooPath`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
- Reads:
  - global `OO`
- Writes:
  - global `OO.data`
  - global `OO.bad`
  - global `OO.err`
  - global `OO.loading`
- Sends:
  - http `GET ci/v1/expo/optout?u=…&sig=…`

## `optoutInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#optoutInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-optoutInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Decides what Expo invitations shows: nothing, the link's error, Loading, "Done" with Undo, or the question with Stop inviting me.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#sub`
  - `careers-industry/assets/js/sections/expo-live.js#ooQ`
  - `careers-industry/assets/js/sections/expo-live.js#loadOptout`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#optoutBox`
- Reads:
  - global `OO`
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
- Sends:
  - output `the opt-out`: returned HTML

## `optoutBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#optoutBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-optoutBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Draws Expo invitations' box, outside the editor.

- Runs when:
  - page-load `the expo.optout section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.editor`: true in the block editor

## `samePage`

- Id: `careers-industry/assets/js/sections/expo-live.js#samePage`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-samePage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Says whether two links go to the same page, comparing only their paths, with or without a closing `/`.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#onLanding`
  - `careers-industry/assets/js/sections/expo-live.js#reviewLinks`
- Reads:
  - request `the page address`: to read relative links

## `reviewLinks`

- Id: `careers-industry/assets/js/sections/expo-live.js#reviewLinks`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band/#fn-reviewLinks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/opt-out-and-review-band.mdx`)

Points the portfolio review band's button at the Expo's Review Event, while it still points at the Portfolio Reviews page.

- Runs when:
  - js-event `DOMContentLoaded`: when the page is still loading as the file starts
  - file-load `careers-industry/assets/js/sections/expo-live.js`: at once, when the page has been read already
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#samePage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `CI.routes.reviews`: the Portfolio Reviews page
  - global `CI.editor`: true in the block editor
  - dom `.ci-expo-review a.wp-block-button__link`
- Writes:
  - dom `.ci-expo-review a.wp-block-button__link href`: only on buttons that go to the Portfolio Reviews page

## `panelQuery`

- Id: `careers-industry/assets/js/sections/expo-live.js#panelQuery`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-panelQuery` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Reads the Panel invitation link's `panel`, `do` and `sig` from the address, once, and keeps them.

- Runs when:
  - js-event `click on [data-action=expo-panel-answer]`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
- Reads:
  - request `panel, do, sig`: from the page address, the first time only
  - global `PN_Q`
- Writes:
  - global `PN_Q`

## `dropPanelFromUrl`

- Id: `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-dropPanelFromUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Takes `panel`, `do` and `sig` out of the address without loading the page again.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadPanel`
- Reads:
  - request `the page address`
- Writes:
  - other `the address bar and history entry`: `history.replaceState` without `panel`, `do` and `sig`

## `loadPanel`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadPanel`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-loadPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Asks the server, once, what the Panel invitation link is for, then takes the link out of the address and draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#dropPanelFromUrl`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
- Reads:
  - global `PN`
- Writes:
  - global `PN.data`
  - global `PN.err`
  - global `PN.loading`
- Sends:
  - http `GET ci/v1/expo/panel?panel=…&do=…&sig=…`

## `answerLine`

- Id: `careers-industry/assets/js/sections/expo-live.js#answerLine`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-answerLine` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Gives the line that says how an invitation was answered: accepted or declined.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#line`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`

## `panelLink`

- Id: `careers-industry/assets/js/sections/expo-live.js#panelLink`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-panelLink` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Draws the invitation from its link: who it is for, the Panel, the Expo's day and place, and the one button the link offers, or the answer that stands.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#dayText`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#loadPanel`
  - `careers-industry/assets/js/sections/expo-live.js#answerLine`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
- Reads:
  - global `PN`
- Sends:
  - output `div.expo-invite`: returned HTML

Known quirks:

- **bug, open** (`expo-live-panel-link-error-loses-invite`, found batch 2 (Expo)): Answering a Panel invitation from its link can fail for a reason other than an answer already given. Then the invitation and its button disappear, and the link has already left the address.

  A network failure or a 429 shows only the message. Nothing clears `PN.err`. The address no longer holds `panel`, `do` and `sig`, so reloading shows nothing from the link. A signed-in invitee who takes part may still see the invitation among their open ones (`panelMine`). Anyone else has to open the email link again.

  Evidence: careers-industry/assets/js/sections/expo-live.js:1138 (the click handler sets PN.err), 822 (panelLink then shows only PN.err), 809 (loadPanel never reloads once PN.err is set), 813 (dropPanelFromUrl already ran).

## `panelMine`

- Id: `careers-industry/assets/js/sections/expo-live.js#panelMine`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-panelMine` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Draws a signed-in invitee's open Panel invitations, each with Accept and Decline, and the ones they answered on this page.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#answerLine`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `MY.data`: its `invitations`
  - global `PN.inv`
- Sends:
  - output `ul.expo-invites`: returned HTML

## `panelInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#panelInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-panelInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Decides what Panel invitations shows: nothing, the cancelled notice, the invitation from a link, or a signed-in invitee's invitations.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#panelQuery`
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#panelBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `AFTER_Q`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.rest`

## `panelBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#panelBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations/#fn-panelBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/panel-invitations.mdx`)

Draws Panel invitations' box, outside the editor.

- Runs when:
  - page-load `the expo.panel section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.editor`: true in the block editor

## `loadPitches`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadPitches`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-loadPitches` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Loads the person's pitches once, then draws everything again.

- Runs when:
  - js-event `click on [data-action=expo-pitch-withdraw]`: after the withdrawal, with the list emptied
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
- Reads:
  - global `PI.loading`
  - global `PI.list`
  - global `PI.loadErr`
- Writes:
  - global `PI.list`
  - global `PI.loadErr`
  - global `PI.loading`
- Sends:
  - http `GET ci/v1/expo/pitches`

## `blankPitch`

- Id: `careers-industry/assets/js/sections/expo-live.js#blankPitch`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-blankPitch` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Makes an empty pitch for the form to start from.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Facts: checked, nothing to record.

## `keepPitch`

- Id: `careers-industry/assets/js/sections/expo-live.js#keepPitch`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-keepPitch` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Reads what is typed and chosen in the pitch form into `PI.draft`, so drawing the form again keeps it.

- Runs when:
  - js-event `click on [data-action=expo-cp-add], [data-action=expo-cp-rm]`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#keepPitch.v`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
- Reads:
  - dom `#expo-pitch-form`: its fields
  - global `PI.draft`
- Writes:
  - global `PI.draft`

## `keepPitch.v`

- Id: `careers-industry/assets/js/sections/expo-live.js#keepPitch.v`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-keepPitch-v` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Reads the value of one field of the pitch form, found by its name.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#keepPitch`
- Reads:
  - dom `#expo-pitch-form [name=…]`

## `pbad`

- Id: `careers-industry/assets/js/sections/expo-live.js#pbad`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pbad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Writes the place for one pitch field's error message.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pfield`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
- Reads:
  - global `PI.fields`

## `pfield`

- Id: `careers-industry/assets/js/sections/expo-live.js#pfield`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pfield` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Draws one labelled field of the pitch form, with its hint and its error place.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#pbad`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
- Reads:
  - global `PI.fields`

## `pitchForm`

- Id: `careers-industry/assets/js/sections/expo-live.js#pitchForm`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pitchForm` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Draws the pitch form from the draft: format, title, description, audience, length, co-presenters and needs, with Send or Send it again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#pbad`
  - `careers-industry/assets/js/sections/expo-live.js#pfield`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Reads:
  - global `PI`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
- Sends:
  - output `form#expo-pitch-form`: returned HTML

## `pitchStatus`

- Id: `careers-industry/assets/js/sections/expo-live.js#pitchStatus`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pitchStatus` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Gives the words for a pitch's status: Withdrawn by you, Waiting for staff, Changes asked for, Approved or Declined.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`

## `pitchList`

- Id: `careers-industry/assets/js/sections/expo-live.js#pitchList`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pitchList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Draws the person's pitches: each with its status, format, length, title, staff's note, and the buttons that apply.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#pitchStatus`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Reads:
  - global `PI.list`
  - global `PI.edit`
- Sends:
  - output `ul.expo-pitches`: returned HTML

## `pitchInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pitchInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Decides what Program Pitch shows: nothing, the closed line, or the person's pitches and the form.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#line`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#loadPitches`
  - `careers-industry/assets/js/sections/expo-live.js#blankPitch`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#pitchBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `PI`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Writes:
  - global `PI.draft`: a blank one when there is none, while pitches are open
- Sends:
  - output `Program Pitch`: returned HTML

## `pitchBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#pitchBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program-pitch/#fn-pitchBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program-pitch.mdx`)

Draws Program Pitch's box, for signed-in people outside the editor.

- Runs when:
  - page-load `the expo.pitch section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor

## `hm`

- Id: `careers-industry/assets/js/sections/expo-live.js#hm`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-hm` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Writes a timestamp as a Chicago clock time, like "2:30 PM".

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#slotText`
- Facts: checked, nothing to record.

## `slotText`

- Id: `careers-industry/assets/js/sections/expo-live.js#slotText`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-slotText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Writes a stretch of time, like "2:30 PM – 3:15 PM".

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#hm`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`

## `fmtLabel`

- Id: `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-fmtLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Gives the words for a Program Format: Workshop, Talk or Panel.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#panelLink`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#pitchList`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#svItem`

## `textHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#textHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-textHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Gets text ready to draw and keeps its line breaks, by escaping it and turning each new line into `<br>`.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`

## `takingPart`

- Id: `careers-industry/assets/js/sections/expo-live.js#takingPart`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-takingPart` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Says whether the person takes part in the Expo, as `/expo/me` says: signed up to attend, a Member of an organization whose registration is pending, confirmed or waiting to withdraw, presenting or an accepted Panelist, an approved Reviewer, or staff.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#loadTimes`
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer

## `canChoose`

- Id: `careers-industry/assets/js/sections/expo-live.js#canChoose`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-canChoose` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Says whether the person may add items to My Expo now: signed up to attend, the Expo ahead, and not in the editor.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `CI.editor`: true in the block editor
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`

## `loadMy`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadMy`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-loadMy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Loads the person's day from `GET /expo/my` into `MY.data`, once, or again when asked, then draws everything.

- Runs when:
  - js-event `click on [data-action=expo-choose], [data-action=expo-unchoose], [data-action=expo-inv]`: again (`loadMy(true)`) once the answer is in
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#takingPart`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelMine`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
- Reads:
  - global `MY`
  - global `CI.editor`: true in the block editor
- Writes:
  - global `MY.data`
  - global `MY.err`
  - global `MY.loading`
- Sends:
  - http `GET ci/v1/expo/my`

## `reMe`

- Id: `careers-industry/assets/js/sections/expo-live.js#reMe`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-reMe` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Asks `GET /expo/me` again after a change, keeping the old answer drawn until the new one comes.

- Runs when:
  - js-event `click on [data-action=expo-choose], [data-action=expo-unchoose]`: on an error
  - js-event `click on [data-action=expo-inv]`: after accepting
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
- Writes:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
- Sends:
  - http `GET ci/v1/expo/me`

## `myEntry`

- Id: `careers-industry/assets/js/sections/expo-live.js#myEntry`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-myEntry` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Finds the line of the person's day that belongs to one Program Item.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#itemState`
- Reads:
  - global `MY.data`

## `saveIcs`

- Id: `careers-industry/assets/js/sections/expo-live.js#saveIcs`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-saveIcs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Downloads a calendar file from the plugin, sending the page's nonce, and saves it under the name the server gives.

- Runs when:
  - js-event `click on [data-action=expo-ics], [data-action=expo-rep-ics]`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.nonce`
- Writes:
  - dom `a hidden a[download]`: added, clicked and removed
  - other `a Blob URL`: revoked after 10 seconds
- Sends:
  - http `GET a calendar file from the REST API`: `expo/my.ics`, or `expo/rep?rep=…&t=…&ics=1`

## `loadTimes`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadTimes`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-loadTimes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Loads the Program's times and Spaces once, for a person taking part, then draws everything.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#takingPart`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
- Reads:
  - global `PG`
  - global `CI.editor`: true in the block editor
- Writes:
  - global `PG.times`
  - global `PG.failed`
  - global `PG.loading`
- Sends:
  - http `GET ci/v1/expo/program-times`

## `itemState`

- Id: `careers-industry/assets/js/sections/expo-live.js#itemState`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-itemState` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Draws the chip that says where the person stands with one item: presenting, added, a place, or a waitlist position.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#myEntry`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `PG.pos`

## `itemButton`

- Id: `careers-industry/assets/js/sections/expo-live.js#itemButton`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-itemButton` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Draws an item's button: a sign-in link, Add to My Expo, Reserve a place, Join the waitlist, Remove from My Expo, or nothing.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#signinHref`
  - `careers-industry/assets/js/sections/expo-live.js#canChoose`
  - `careers-industry/assets/js/sections/expo-live.js#myEntry`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `PG.busy`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `CI_SITE.ACCT.signin`: the sign-in page; no link without it

## `itemCard`

- Id: `careers-industry/assets/js/sections/expo-live.js#itemCard`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-itemCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Draws one Program Item's card: its picture, format, title, time and Space for people taking part, description, audience, presenters, chip and button.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#slotText`
  - `careers-industry/assets/js/sections/expo-live.js#fmtLabel`
  - `careers-industry/assets/js/sections/expo-live.js#textHtml`
  - `careers-industry/assets/js/sections/expo-live.js#takingPart`
  - `careers-industry/assets/js/sections/expo-live.js#itemState`
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
- Reads:
  - global `PG.times`
  - global `PG.notes`
  - global `PG.err`
- Sends:
  - output `article.expo-item`: returned HTML

## `progInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#progInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-progInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Draws the Program: a prompt to sign up first when that is the next step, the format filter, and the cards.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#attr`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#attendButton`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#loadTimes`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#progBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `PG.filter`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Writes:
  - global `PG.times`
- Sends:
  - output `the Program`: returned HTML

## `progBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#progBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/program/#fn-progBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/program.mdx`)

Draws the Program's box, or nothing when there is no Program.

- Runs when:
  - page-load `the expo.program section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `disciplines`

- Id: `careers-industry/assets/js/sections/expo-live.js#disciplines`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-disciplines` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Makes the list of programs a partner can recruit from, each as its key, its name, and its name ready to draw.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Reads:
  - global `CI.site.majors`: through `A.CI.site`; the program list, as `CIC_MAJORS`

## `discLabel`

- Id: `careers-industry/assets/js/sections/expo-live.js#discLabel`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-discLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Gets a program's name ready to draw on an Exhibitor's card.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#exInner`

## `expo`

- Id: `careers-industry/assets/js/sections/expo-live.js#expo`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-expo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Hands back the Expo's public details from the page's facts, or nothing when there is no Expo.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
  - `careers-industry/assets/js/sections/expo-live.js#attBox`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#canAgain`
  - `careers-industry/assets/js/sections/expo-live.js#canChoose`
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#freshDraft`
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#reviewButton`
  - `careers-industry/assets/js/sections/expo-live.js#reviewLinks`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`

## `now`

- Id: `careers-industry/assets/js/sections/expo-live.js#now`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-now` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Gives the time now as a timestamp in seconds, the same unit the server uses.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
- Reads:
  - other `the clock`: `Date.now()`

## `isPast`

- Id: `careers-industry/assets/js/sections/expo-live.js#isPast`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-isPast` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Says whether an Expo has nothing ahead of it: there is none, it isn't Published, or it has ended.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#now`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#canAgain`
  - `careers-industry/assets/js/sections/expo-live.js#canChoose`
  - `careers-industry/assets/js/sections/expo-live.js#dayList`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Assumes:
  - A missing, unpublished (draft or cancelled) Expo counts as past, as does one whose `end` has gone by.

## `isCancelled`

- Id: `careers-industry/assets/js/sections/expo-live.js#isCancelled`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-isCancelled` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Says whether the Expo is Cancelled.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#ratingsHtml`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Facts: checked, nothing to record.

## `cancelledNotice`

- Id: `careers-industry/assets/js/sections/expo-live.js#cancelledNotice`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-cancelledNotice` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

The words "This year's Expo is cancelled", which staff can change.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`

## `cancelledClosed`

- Id: `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-cancelledClosed` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Writes the line "The Expo is cancelled, so this is closed." that takes a form's place when the Expo is cancelled.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
- Sends:
  - output `p.expo-line.expo-closed`: returned HTML

## `attr`

- Id: `careers-industry/assets/js/sections/expo-live.js#attr`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-attr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Makes text safe to put between the quotation marks of an attribute, by turning each `"` into `&quot;`.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#whenHtml`
- Facts: checked, nothing to record.

## `webUrl`

- Id: `careers-industry/assets/js/sections/expo-live.js#webUrl`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-webUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Keeps a web address only when it starts `http://` or `https://`; anything else becomes empty.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#itemCard`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
  - `careers-industry/assets/js/sections/expo-live.js#reviewButton`
  - `careers-industry/assets/js/sections/expo-live.js#reviewLinks`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Facts: checked, nothing to record.

## `host`

- Id: `careers-industry/assets/js/sections/expo-live.js#host`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-host` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Shortens a web address to its site's name, like `acme.com`, for a link's words.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Facts: checked, nothing to record.

## `initials`

- Id: `careers-industry/assets/js/sections/expo-live.js#initials`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-initials` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Makes up to two capital letters from an organization's name, shown when it has no logo.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
- Facts: checked, nothing to record.

## `invoiceNote`

- Id: `careers-industry/assets/js/sections/expo-live.js#invoiceNote`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-invoiceNote` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Writes "We'll invoice you after we confirm your table." when any of the packages costs something, and nothing when all are free.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Sends:
  - output `p.expo-invoice`: returned HTML; `''` when every package is free

## `money`

- Id: `careers-industry/assets/js/sections/expo-live.js#money`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-money` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Writes a price in dollars, like `$1,500`.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Facts: checked, nothing to record.

## `tablesText`

- Id: `careers-industry/assets/js/sections/expo-live.js#tablesText`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-tablesText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Writes how many tables a package includes, like `1 table` or `2 tables`.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`

## `contactHref`

- Id: `careers-industry/assets/js/sections/expo-live.js#contactHref`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-contactHref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Makes the address of the Contact page with "Career fair" already chosen as the reason for writing.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#contactLink`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Reads:
  - global `CI.routes.contact`: through `A.CI.routes`; `/contact/` when missing

## `signinHref`

- Id: `careers-industry/assets/js/sections/expo-live.js#signinHref`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-signinHref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Makes the sign-in address that comes back to this page afterwards, without any secret part of an emailed link in it.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#itemButton`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
- Reads:
  - global `CI_SITE.ACCT.signin`: the sign-in page
  - request `the page address`: its query, to drop `rep`, `t`, `panel`, `do`, `sig`, `survey` and `optout`

## `signinLink`

- Id: `careers-industry/assets/js/sections/expo-live.js#signinLink`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-signinLink` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Writes a sign-in button with the label it is given, or nothing when the site has no sign-in page.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#signinHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Reads:
  - global `CI_SITE.ACCT.signin`
- Sends:
  - output `a.expo-signin`: returned HTML; `''` without a sign-in page

## `kind`

- Id: `careers-industry/assets/js/sections/expo-live.js#kind`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-kind` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Says what kind of account is looking: `student`, `faculty`, `employer`, `community`, `alumni`, `pending`, `admin`, or `''` when signed out.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attBox`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#isAttendeeKind`
  - `careers-industry/assets/js/sections/expo-live.js#neverPartner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchForm`
  - `careers-industry/assets/js/sections/expo-live.js#signupBox`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Reads:
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out

## `neverPartner`

- Id: `careers-industry/assets/js/sections/expo-live.js#neverPartner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-neverPartner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Says whether the person is a student or faculty member, who never registers a table.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#kind`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`

## `rest`

- Id: `careers-industry/assets/js/sections/expo-live.js#rest`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-rest` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Sends one request to the plugin's REST API and hands back its answer, or an error with the server's message.

- Runs when:
  - js-event `click on [data-action=expo-attend], [data-action=expo-unattend], [data-action=expo-choose], [data-action=expo-unchoose], [data-action=expo-pitch-withdraw], [data-action=expo-panel-answer], [data-action=expo-inv], [data-action=expo-optout], [data-action=expo-optout-undo], [data-action=expo-withdraw]`
  - js-event `submit of #expo-reg-form`: `POST`/`PATCH expo/registration`, then `POST expo/registration/logo`, and `GET expo` when the logo fails
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
  - `careers-industry/assets/js/sections/expo-live.js#loadAtt`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#loadOptout`
  - `careers-industry/assets/js/sections/expo-live.js#loadPanel`
  - `careers-industry/assets/js/sections/expo-live.js#loadPitches`
  - `careers-industry/assets/js/sections/expo-live.js#loadRates`
  - `careers-industry/assets/js/sections/expo-live.js#loadRep`
  - `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#loadTimes`
  - `careers-industry/assets/js/sections/expo-live.js#reMe`
  - `careers-industry/assets/js/sections/expo-live.js#refresh`
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
  - `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
- Reads:
  - global `CI.nonce`: through `A.CI.nonce`; sent as `X-WP-Nonce`
- Sends:
  - http `the REST API, ci/v1`: `fetch` with `cache: no-store` and same-origin credentials; JSON body, or a `FormData` as it is
- Assumes:
  - A failed answer rejects with an `Error` whose message is the server's `message` (or "Something went wrong.") and whose `data` is the whole answer. A network failure rejects with the browser's own error.

Known quirks:

- **question, open** (`expo-live-fallback-messages-not-editable`, found batch 2 (Expo)): The fallback messages "Something went wrong." and "Please try again." don't go through `T()`, so staff can't change them. A network failure shows the browser's own message, such as "Failed to fetch".

  `fetch` rejects with a `TypeError` whose message is set, so `er.message || 'Please try again.'` shows the browser's wording, not the fallback.

  Evidence: careers-industry/assets/js/sections/expo-live.js:69 ('Something went wrong.'); grep for 'Please try again.' in expo-live.js for the places that use it (about 19 lines, from 501 to 1238).

## `A.expoMe`

- Id: `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-A-expoMe` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Asks `GET /expo/me` once for the whole page and hands everyone the same answer.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#rest`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/site.js#window.CI_SITE.expoMe`
- Reads:
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `ME_ONCE`: the one shared promise
- Writes:
  - global `ME_ONCE`
- Sends:
  - http `GET ci/v1/expo/me`: once per page
- Assumes:
  - `site.js` calls it, through its own `expoMe`, for the "Show to" groups when this file is on the page, so they share one request.
  - Signed out, in the editor, with no Expo or no REST address, it hands back a rejected promise, and keeps handing back the same one.

## `loadMe`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadMe`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-loadMe` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Loads the `/expo/me` answer into `X.me`, once, then draws every feature again.

- Runs when:
  - page-load `the expo.packages section`: each time `site.js` draws it, in its full and its `core` (feature) version
  - page-load `the expo.exhibitors section`: each time `site.js` draws it, in its full and its `core` (feature) version
  - js-event `click on [data-action=expo-attend], [data-action=expo-unattend]`: after signing up or cancelling, with `X.me` emptied
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#A.expoMe`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attBox`
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#refresh`
  - `careers-industry/assets/js/sections/expo-live.js#regBox`
  - `careers-industry/assets/js/sections/expo-live.js#signupBox`
  - `careers-industry/assets/js/sections/expo-live.js#statusBox`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.loading`
  - global `X.again`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
- Writes:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.loading`
  - global `X.failed`
- Sends:
  - http `GET ci/v1/expo/me`: a new request when `X.again` is set, else the shared one from `A.expoMe`
- Assumes:
  - It does not look at `X.failed`: after a failed answer, the next `drawAll` calls it again (see the code note).

Known quirks:

- **bug, open** (`expo-live-loadme-drawall-loop`, found batch 2 (Expo)): When `GET /expo/me` fails, `loadMe` and `drawAll` keep calling each other, and the tab can freeze.

  The guard at line 79 doesn't check `X.failed`. After a failed answer, the `.then` at line 82 calls `drawAll`. That calls the drawing function of every Program, My Expo, Program Pitch and Panel invitations box on the page: `progInner` (613), `myInner` (670, 681), `pitchInner` (770) and `panelInner` (859, 864). Each of them calls `loadMe` again. With `X.again` false, `A.expoMe` hands back the same rejected `ME_ONCE` promise (75), so the cycle repeats as microtasks and never yields to the browser. With `X.again` true (after any change), each pass sends a new request instead. It needs one of those four boxes on the page. `regInner`, `statusInner` and the other boxes don't call `loadMe` from inside `drawAll`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:75, 78-83, 108-121, 613, 670, 681, 770, 859, 864.

## `refresh`

- Id: `careers-industry/assets/js/sections/expo-live.js#refresh`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-refresh` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

After a registration changes, asks for the Expo's public details again (for the places left) and for the person's `/expo/me` again, then draws everything.

- Runs when:
  - js-event `click on [data-action=expo-withdraw]`: once the withdrawal is sent
  - js-event `submit of #expo-reg-form`: once the registration (and its logo) is saved
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `CI.expo`: through `A.CI.expo`, with the fresh `GET /expo` answer
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.again`
- Sends:
  - http `GET ci/v1/expo`

## `focusOf`

- Id: `careers-industry/assets/js/sections/expo-live.js#focusOf`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-focusOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Notes which field or button inside a feature has focus, and where the text cursor is, before the feature is drawn again.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - dom `document.activeElement`: only when it is inside the box
- Assumes:
  - It records the field's `id`, `name`, value (for a choice), `data-action`, `data-id` and caret; other `data-` attributes are not recorded.

## `focusBack`

- Id: `careers-industry/assets/js/sections/expo-live.js#focusBack`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-focusBack` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Puts focus back on the same field or button after a feature is drawn again, with the text cursor where it was.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - dom `input, textarea, select, button, a`: inside the box
- Writes:
  - dom `focus and caret`: on the first match

Known quirks:

- **bug, open** (`expo-live-focus-back-wrong-button`, found batch 2 (Expo)): After a redraw, focus can land on the wrong button. `focusOf` sees no difference between buttons told apart by `data-pkg`, `data-i`, `data-v`, `data-item` or `data-do`.

  For example, pressing the Talks filter chip moves focus back to All, the first `expo-pfilter` button, because none of the chips has a `data-id`. Pressing Decline on a signed-in invitee's invitation moves focus to Accept, which has the same `data-action` and `data-id`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:93, 100 (focusOf records only data-action and data-id); buttons without data-id at 164, 233, 315-316, 588, 591, 621-622, 654, 735; Accept and Decline share data-action and data-id at 848-849.

## `drawAll`

- Id: `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/shared/#fn-drawAll` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/shared.mdx`)

Fills every Expo feature on the page again from what is known now, keeping what people typed and where their focus was, and hides any feature with nothing to show.

- Runs when:
  - js-event `click on [data-action=expo-filter], [data-action=expo-pick], [data-action=expo-rep-add], [data-action=expo-rep-rm], [data-action=expo-again], [data-action=expo-edit], [data-action=expo-logo-clear], [data-action=expo-cancel], [data-action=expo-attend], [data-action=expo-unattend], [data-action=expo-pfilter], [data-action=expo-choose], [data-action=expo-unchoose], [data-action=expo-ics], [data-action=expo-rep-ics], [data-action=expo-cp-add], [data-action=expo-cp-rm], [data-action=expo-pitch-edit], [data-action=expo-pitch-cancel], [data-action=expo-pitch-withdraw], [data-action=expo-panel-answer], [data-action=expo-inv], [data-action=expo-optout], [data-action=expo-optout-undo], [data-action=expo-withdraw]`
  - js-event `change on #expo-logo`
  - js-event `submit of #expo-reg-form`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#focusOf`
  - `careers-industry/assets/js/sections/expo-live.js#focusBack`
  - `careers-industry/assets/js/sections/expo-live.js#keepDraft`
  - `careers-industry/assets/js/sections/expo-live.js#takingPart`
  - `careers-industry/assets/js/sections/expo-live.js#keepPitch`
  - `careers-industry/assets/js/sections/expo-live.js#keepSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#pkgsInner`
  - `careers-industry/assets/js/sections/expo-live.js#exInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
  - `careers-industry/assets/js/sections/expo-live.js#signupInner`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
  - `careers-industry/assets/js/sections/expo-live.js#progInner`
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#pitchInner`
  - `careers-industry/assets/js/sections/expo-live.js#panelInner`
  - `careers-industry/assets/js/sections/expo-live.js#surveyInner`
  - `careers-industry/assets/js/sections/expo-live.js#optoutInner`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadAtt`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#loadMy`
  - `careers-industry/assets/js/sections/expo-live.js#loadOptout`
  - `careers-industry/assets/js/sections/expo-live.js#loadPanel`
  - `careers-industry/assets/js/sections/expo-live.js#loadPitches`
  - `careers-industry/assets/js/sections/expo-live.js#loadRates`
  - `careers-industry/assets/js/sections/expo-live.js#loadRep`
  - `careers-industry/assets/js/sections/expo-live.js#loadSurvey`
  - `careers-industry/assets/js/sections/expo-live.js#loadTimes`
  - `careers-industry/assets/js/sections/expo-live.js#reMe`
  - `careers-industry/assets/js/sections/expo-live.js#refresh`
  - `careers-industry/assets/js/sections/expo-live.js#sendPitch`
  - `careers-industry/assets/js/sections/expo-live.js#sendSurvey`
- Reads:
  - dom `.expo-reg-box, .expo-pk-box, .expo-ex-box, .expo-st-box, .expo-su-box, .expo-at-box, .expo-rp-box, .expo-pg-box, .expo-my-box, .expo-pi-box, .expo-pn-box, .expo-sv-box, .expo-oo-box`
  - dom `box.ciHtml`: the HTML last drawn in each box
- Writes:
  - dom `each box's innerHTML and hidden`: only when the HTML changed
  - dom `.wp-block-group.is-style-section hidden`: around a box inside `[data-ci-core]`
  - dom `.expo-menu-my hidden`
- Assumes:
  - `kept === true` skips reading the registration form, and `kept === 'pitch'` the pitch form, because the caller just changed that draft.

## `SHARES`

- Id: `careers-industry/assets/js/sections/expo-live.js#SHARES`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-SHARES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Gives the words for what a student shares: Resume, Portfolio, Contact or Profile.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attInner`

## `profileHref`

- Id: `careers-industry/assets/js/sections/expo-live.js#profileHref`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-profileHref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Makes the address of a student's profile, which opens on the account page's Students tab.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
- Reads:
  - global `CI_SITE.ACCT.account`: the account page

## `loadAtt`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadAtt`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-loadAtt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Asks for the attending students once, keeps them or the error, then draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
- Reads:
  - global `ATT`
- Writes:
  - global `ATT.list`
  - global `ATT.err`: with the code, message and terms link
  - global `ATT.loading`
- Sends:
  - http `GET ci/v1/expo/attendees`

## `attInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#attInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-attInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Draws the attending students for those allowed to see them: a card per student, or why they can't see them yet.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#SHARES`
  - `careers-industry/assets/js/sections/expo-live.js#profileHref`
  - `careers-industry/assets/js/sections/expo-live.js#loadAtt`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#attBox`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `ATT`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Sends:
  - output `the attending students`: returned HTML

## `attBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#attBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-attBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Draws the attending students' box, or nothing for visitors and students.

- Runs when:
  - page-load `the expo.attendees section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#kind`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#attInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor

## `isMyExpo`

- Id: `careers-industry/assets/js/sections/expo-live.js#isMyExpo`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-isMyExpo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Says whether an address is a My Expo page: its path ends in `/my-expo/`.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#menuHtml`
- Reads:
  - request `the page address`: `location.href`, to read a relative link against
- Assumes:
  - A path ending `/my-expo` or `/my-expo/` is the My Expo page (its slug in `careers-industry/inc/pages.php`).

## `menuHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#menuHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-menuHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Draws the Expo menu: a chip per page, the current one marked, and the My Expo link hidden from people not taking part.

- Runs when:
  - page-load `the expo.menu section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#attr`
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#isMyExpo`
  - `careers-industry/assets/js/sections/expo-live.js#takingPart`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.expoMenu`: the Expo menu's links
- Sends:
  - output `nav of chips`: returned HTML

## `repQuery`

- Id: `careers-industry/assets/js/sections/expo-live.js#repQuery`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-repQuery` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Reads a Representative's link from the address once, `?rep=…&t=…`, and keeps it in memory.

- Runs when:
  - js-event `click on [data-action=expo-ics], [data-action=expo-rep-ics]`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#repBox`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
- Reads:
  - request `rep, t`: from the page address, the first time only
  - global `REP_Q`
- Writes:
  - global `REP_Q`

## `dropRepFromUrl`

- Id: `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-dropRepFromUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Takes `rep` and `t` out of the address bar, so the token stays out of the browser's history and out of the addresses this page sends to others.

- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#loadRep`
- Reads:
  - request `the page address`
- Writes:
  - other `the address bar and history entry`: `history.replaceState` without `rep` and `t`

Known quirks:

- **comment-mismatch, open** (`expo-live-rep-token-comment-stays`, found batch 2 (Expo)): The section comment says a Representative's token stays in the address, but `dropRepFromUrl` removes it once the link has loaded.

  Evidence: careers-industry/assets/js/sections/expo-live.js:478 (comment), 480, 488-496, called at 502.

## `loadRep`

- Id: `careers-industry/assets/js/sections/expo-live.js#loadRep`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-loadRep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Asks the server once what a Representative's link shows, then takes the link out of the address and draws everything again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#dropRepFromUrl`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#myInner`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
- Reads:
  - global `REP`
- Writes:
  - global `REP.data`
  - global `REP.err`
  - global `REP.loading`
- Sends:
  - http `GET ci/v1/expo/rep?rep=…&t=…`

## `repInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#repInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-repInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Draws a Representative's table: their name and organization, their table number or a note that it isn't assigned yet, the Expo's day and place, and a Create an account button.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#acts`
  - `careers-industry/assets/js/sections/expo-live.js#dayText`
  - `careers-industry/assets/js/sections/expo-live.js#repQuery`
  - `careers-industry/assets/js/sections/expo-live.js#loadRep`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#repBox`
- Reads:
  - global `REP`
  - global `CI.editor`: true in the block editor
  - global `CI.rest`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI_SITE.ACCT.join`
- Sends:
  - output `the Representative's table`: returned HTML

## `repBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#repBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives/#fn-repBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/students-menu-and-representatives.mdx`)

Draws the Representative's table box, only on a page opened from a Representative's link.

- Runs when:
  - page-load `the expo.rep section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#box`
  - `careers-industry/assets/js/sections/expo-live.js#repQuery`
  - `careers-industry/assets/js/sections/expo-live.js#repInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.editor`: true in the block editor

## `STATUS`

- Id: `careers-industry/assets/js/sections/expo-live.js#STATUS`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-STATUS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Gives the words for a registration's status, like "Pending" for `pending`.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`

## `PAY`

- Id: `careers-industry/assets/js/sections/expo-live.js#PAY`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-PAY` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Gives the words for whether a registration has been invoiced or paid.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`

## `editing`

- Id: `careers-industry/assets/js/sections/expo-live.js#editing`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-editing` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Hands back the registration the form would change: the organization's, unless it was withdrawn.

- Runs when:
  - js-event `submit of #expo-reg-form`: PATCH when there is a registration to change
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#keepDraft`
  - `careers-industry/assets/js/sections/expo-live.js#pkgButton`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer

## `canAgain`

- Id: `careers-industry/assets/js/sections/expo-live.js#canAgain`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-canAgain` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Says whether a withdrawn registration may be made again now.

- Runs when:
  - js-event `click on [data-action=expo-pick]`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`

## `contactLink`

- Id: `careers-industry/assets/js/sections/expo-live.js#contactLink`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-contactLink` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Draws the button "Ask us to link your organization", to the Contact page.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#contactHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
  - `careers-industry/assets/js/sections/expo-live.js#statusInner`
- Sends:
  - output `a link to the contact page`: returned HTML

## `freshDraft`

- Id: `careers-industry/assets/js/sections/expo-live.js#freshDraft`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-freshDraft` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Makes what the form starts with: the saved registration, the old details when registering again, or a blank form with the signed-in person as the first Representative.

- Runs when:
  - js-event `click on [data-action=expo-pick], [data-action=expo-again], [data-action=expo-edit]`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
- Reads:
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out

## `keepDraft`

- Id: `careers-industry/assets/js/sections/expo-live.js#keepDraft`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-keepDraft` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Reads what is typed and chosen in the registration form into `X.draft`, so drawing the form again keeps it.

- Runs when:
  - js-event `click on [data-action=expo-pick], [data-action=expo-rep-add], [data-action=expo-rep-rm]`
  - js-event `submit of #expo-reg-form`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#editing`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
- Reads:
  - dom `#expo-reg-form`: its fields
  - global `X.draft`
- Writes:
  - global `X.draft`

## `bad`

- Id: `careers-industry/assets/js/sections/expo-live.js#bad`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-bad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Writes the place for one field's error message, filled when the server refused that field.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
- Reads:
  - global `X.fields`

## `formHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#formHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-formHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Draws the registration form from the draft: the packages, what they are looking for, the Disciplines, the website, the logo, the Representatives and the buttons.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#disciplines`
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#invoiceNote`
  - `careers-industry/assets/js/sections/expo-live.js#money`
  - `careers-industry/assets/js/sections/expo-live.js#tablesText`
  - `careers-industry/assets/js/sections/expo-live.js#editing`
  - `careers-industry/assets/js/sections/expo-live.js#bad`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
- Reads:
  - global `X.draft`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.fields`
  - global `X.logo`
  - global `X.err`
  - global `X.busy`
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
- Sends:
  - output `form#expo-reg-form`: returned HTML

## `summaryHtml`

- Id: `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-summaryHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Draws a registration's summary: its status, payment, package, table, staff's note, what they are looking for, website and Representatives, with Edit, Withdraw and Register again.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#disciplines`
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#webUrl`
  - `careers-industry/assets/js/sections/expo-live.js#host`
  - `careers-industry/assets/js/sections/expo-live.js#invoiceNote`
  - `careers-industry/assets/js/sections/expo-live.js#money`
  - `careers-industry/assets/js/sections/expo-live.js#tablesText`
  - `careers-industry/assets/js/sections/expo-live.js#STATUS`
  - `careers-industry/assets/js/sections/expo-live.js#PAY`
  - `careers-industry/assets/js/sections/expo-live.js#canAgain`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
- Reads:
  - global `X.saved`
  - global `X.err`
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
- Sends:
  - output `div.expo-sum`: returned HTML

## `regInner`

- Id: `careers-industry/assets/js/sections/expo-live.js#regInner`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-regInner` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Decides what the Table registration feature shows this person, and draws it: nothing, a sign-in button, a reason they can't register, the summary, or the form.

- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#expo`
  - `careers-industry/assets/js/sections/expo-live.js#isPast`
  - `careers-industry/assets/js/sections/expo-live.js#isCancelled`
  - `careers-industry/assets/js/sections/expo-live.js#cancelledClosed`
  - `careers-industry/assets/js/sections/expo-live.js#contactHref`
  - `careers-industry/assets/js/sections/expo-live.js#signinLink`
  - `careers-industry/assets/js/sections/expo-live.js#neverPartner`
  - `careers-industry/assets/js/sections/expo-live.js#canAgain`
  - `careers-industry/assets/js/sections/expo-live.js#contactLink`
  - `careers-industry/assets/js/sections/expo-live.js#freshDraft`
  - `careers-industry/assets/js/sections/expo-live.js#formHtml`
  - `careers-industry/assets/js/sections/expo-live.js#summaryHtml`
  - `careers-industry/assets/js/sections/expo-live.js#earlyText`
  - `careers-industry/assets/js/sections/expo-live.js#contactUs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#regBox`
- Reads:
  - global `CI.expo`: through `A.CI.expo`; set by `ci_front_data` from `cic_expo_front()`
  - global `X.me`: this file's copy of the `GET /expo/me` answer
  - global `X.failed`
  - global `X.edit`
  - global `X.draft`
  - global `CI_SITE.ME`: the signed-in person from `site.js`, or empty when signed out
  - global `CI.editor`: true in the block editor
- Writes:
  - global `X.draft`: a fresh one when the form opens with none
- Sends:
  - output `Table Registration`: returned HTML

## `earlyText`

- Id: `careers-industry/assets/js/sections/expo-live.js#earlyText`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-earlyText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Writes the early window's message with its date: "Until May 1, only organizations we invited can register. Everyone can register from then."

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/expo-live.js#regInner`

## `regBox`

- Id: `careers-industry/assets/js/sections/expo-live.js#regBox`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/table-registration/#fn-regBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/table-registration.mdx`)

Starts loading `/expo/me` and draws the Table registration feature's content.

- Runs when:
  - page-load `the expo.register section`: each time `site.js` draws it, in its full and its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#loadMe`
  - `careers-industry/assets/js/sections/expo-live.js#regInner`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `showErrors`

- Id: `careers-industry/assets/js/sections/expo-live.js#showErrors`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/what-people-do/#fn-showErrors` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/what-people-do.mdx`)

Keeps the registration form's errors from the server: one per field, and a message for the form.

- Runs when:
  - js-event `submit of #expo-reg-form`: when sending fails
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `X.fields`
  - global `X.err`

## `sendPitch`

- Id: `careers-industry/assets/js/sections/expo-live.js#sendPitch`
- Page: `/codebase/careers-industry/assets/js/sections/expo-live/what-people-do/#fn-sendPitch` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/what-people-do.mdx`)

Sends a new pitch, or a changed one again, then shows thanks and loads the list again, or shows the server's errors.

- Runs when:
  - js-event `submit of #expo-pitch-form`
- Calls:
  - `careers-industry/assets/js/sections/expo-live.js#rest`
  - `careers-industry/assets/js/sections/expo-live.js#drawAll`
  - `careers-industry/assets/js/sections/expo-live.js#reMe`
  - `careers-industry/assets/js/sections/expo-live.js#loadPitches`
  - `careers-industry/assets/js/sections/expo-live.js#keepPitch`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PI.busy`
  - global `PI.draft`
  - global `PI.edit`
- Writes:
  - global `PI`
  - dom `focus`: the first refused field
- Sends:
  - http `POST ci/v1/expo/pitches, or PATCH ci/v1/expo/pitches/<id>`
