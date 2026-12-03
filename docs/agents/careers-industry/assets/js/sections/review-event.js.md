# careers-industry/assets/js/sections/review-event.js

A Review Event's booking area, drawn in the browser. Students book a Review Session, Reviewers volunteer and set their times, and both answer the Session Survey, on the Expo's Review Event page and on an Event's own page.

A Review Event is a set of portfolio reviews: Reviewers offer times, and students book them. This file draws the part of the page where that happens, the booking area, in the browser, with the theme's JavaScript.

Page: `/codebase/careers-industry/assets/js/sections/review-event/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Documented: 43. With facts: 43.

## `day`

- Id: `careers-industry/assets/js/sections/review-event.js#day`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-day` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Writes a moment as a day in Chicago, like "Tuesday, March 16".

- Runs when:
  - page-load `the reviews.event section`: the heading's "Booking opens" line, from the section's drawing function
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#studentHtml`
- Assumes:
  - PURE. `ts` is in seconds; the day is written in America/Chicago, in US English, without the year.

## `fresh`

- Id: `careers-industry/assets/js/sections/review-event.js#fresh`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-fresh` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Makes an empty memory for one Review Event's booking area.

- Runs when:
  - file-load `careers-industry/assets/js/sections/review-event.js`: makes the first `RS`, with `id` `''`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#scope`
- Assumes:
  - PURE. Every part of the booking area's memory starts empty; `id` is the Review Event's ID.

## `roleOf`

- Id: `careers-industry/assets/js/sections/review-event.js#roleOf`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-roleOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Decides which layout the booking area gets: a student's, a Reviewer's, a visitor's, or a message for an account that isn't approved.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "A Review Event page is laid out for who is looking"
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Reads:
  - global `A.ME`: the signed-in person from `site.js` (`status`, `kind`), or nothing
  - global `TOK`: a Reviewer's link read from `?r=&t=`
- Assumes:
  - Every approved account that isn't a student's (faculty, partners, alumni, staff) is a `reviewer`; the plugin checks each request again.

## `mineBase`

- Id: `careers-industry/assets/js/sections/review-event.js#mineBase`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-mineBase` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Gives the start of the address for the viewer's own sign-up, like `reviews/reviewer/12`, or nothing when they have none.

- Runs when:
  - js-event `click on [data-action=rev-terms]`
  - js-event `click on [data-action=rev-withdraw]`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#saveTimes`
- Reads:
  - global `RS.data.mine`: the viewer's own sign-up from the API

## `rest`

- Id: `careers-industry/assets/js/sections/review-event.js#rest`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-rest` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Sends one request to the plugin's REST API and hands back its answer, or fails with the plugin's message.

- Runs when:
  - js-event `click on [data-action^=rev-]`: terms, withdraw, waitlist and a Reviewer's cancel
  - js-event `submit of #rev-book, #rev-form and form.rev-sv`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.restUrl`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#load`
  - `careers-industry/assets/js/sections/review-event.js#saveTimes`
  - `careers-industry/assets/js/sections/review-event.js#svLoad`
- Reads:
  - global `CI.nonce`: through `A.CI`; sent as `X-WP-Nonce` when the page has one
- Sends:
  - http `/wp-json/ci/v1/…`: `fetch` with `cache: 'no-store'` and `credentials: 'same-origin'`, JSON body when given
- Assumes:
  - A failed answer throws an `Error` with the plugin's `message` and the whole answer in `e.data` (so `e.data.data.fields` and `e.data.data.status` are the `WP_Error`'s data).

## `chips`

- Id: `careers-industry/assets/js/sections/review-event.js#chips`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-chips` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Writes a list of areas as small labels.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookedHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Assumes:
  - PURE. Each name is escaped.

## `signupOpen`

- Id: `careers-industry/assets/js/sections/review-event.js#signupOpen`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-signupOpen` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Says whether Reviewers may still sign up for this Review Event.

- Called by:
  - `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
- Assumes:
  - PURE. Uses `r.status` and `r.windows.signup_close` as the page was built, against the browser's clock; the plugin checks again when the sign-up is sent.

## `timesText`

- Id: `careers-industry/assets/js/sections/review-event.js#timesText`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-timesText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Says how many times a Reviewer has open: "1 time open" or "3 times open".

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`

## `availHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#availHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-availHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws a Reviewer's Availability: every Slot of the Review Event as a box to tick, with Save buttons.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a reviewer ticks the times they offer", "a booked time can't be unticked", "copy to the other dates in the series"
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Reads:
  - global `RS.ticks`: boxes ticked or unticked since the last save, which win over `m.slots`
  - global `RS.saved`: the message after a save
- Sends:
  - output `div.rev-avail`: one checkbox per Slot (`value` = the Slot time), Save my times and, with `m.copies`, Save and copy to the other dates

## `bookedHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#bookedHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-bookedHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the Review Sessions booked with a Reviewer, or the terms they must agree to first.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/sections/review-event.js#chips`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Sends:
  - output `div.rev-booked`: the booked sessions with the student's name, areas, note, link, portfolio and a cancel button; or, for a Reviewer without an account who hasn't agreed, the terms
- Assumes:
  - `m.terms.html` comes from the plugin and is inserted as HTML, unescaped. Everything else is escaped.

## `studentHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#studentHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-studentHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws a student's side of the area: their own sessions, a word about when booking opens or closes, the waitlist, and the area filter.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: one review per student, the waitlist of a full Review Event, rebooking after a Reviewer withdraws
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/sections/review-event.js#day`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
- Reads:
  - global `CI.revEvent`: through `A.CI`: its `windows` and `areas`
  - global `A.ACCT.account`: the account page's address
  - global `RS.areas`: the student's area filter
- Sends:
  - output `the student's side`: their sessions, when booking opens or closes, the waitlist, and the area filter buttons

## `timesHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#timesHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-timesHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws a Reviewer's open times as buttons a student presses to choose one.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Reads:
  - global `RS.pick`: the chosen Reviewer and time
- Sends:
  - output `ul.rev-times`: one `[data-action=rev-pick]` button per open time, with `data-r` and `data-ts`

## `bookFormHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-bookFormHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the booking form under the Reviewer whose time the student chose, with what they typed and any errors.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "booking needs a portfolio and a note", "a student with no portfolio PDF books with just a link"
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml.bad`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Reads:
  - global `RS.pick`
  - global `RS.data.book`: whether the student has a portfolio PDF
  - global `RS.draft`
  - global `RS.bookFields`: the fields the plugin named
  - global `RS.bookErr`
  - global `RS.booking`
  - global `A.ARR`
- Sends:
  - output `form#rev-book`: the note, the PDF box (only with a PDF) and the link, holding the draft and any errors

## `bookFormHtml.bad`

- Id: `careers-industry/assets/js/sections/review-event.js#bookFormHtml.bad`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-bookFormHtml-bad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Writes one field's error message under it, when the plugin named that field.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
- Assumes:
  - `f` is `RS.bookFields`, read by its enclosing `bookFormHtml`.

## `reviewersHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-reviewersHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the Reviewers as cards. For a student, each card also has its open times and, once one is chosen, the booking form.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a student filters by area, sees the best match first and books"
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/sections/review-event.js#chips`
  - `careers-industry/assets/js/sections/review-event.js#timesText`
  - `careers-industry/assets/js/sections/review-event.js#timesHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookFormHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
- Sends:
  - output `div.rev-reviewers`: one card per Reviewer, in the order the API gives; with `forStudent`, their times and the booking form

## `studentBoxHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-studentBoxHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws everything a student sees in the booking area.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a student sees booking first, worded for students, and nothing to volunteer for"
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#studentHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Reads:
  - global `RS.data`
  - global `RS.failed`

## `reviewerBoxHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-reviewerBoxHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws everything a Reviewer, or someone who could become one, sees: their sign-up and its state, their times and sessions, or the way to volunteer.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a Reviewer sees the volunteer and Availability side, and no booking"; a Reviewer without an account manages their sign-up from the email link
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#chips`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/sections/review-event.js#availHtml`
  - `careers-industry/assets/js/sections/review-event.js#bookedHtml`
  - `careers-industry/assets/js/sections/review-event.js#thanksHtml`
  - `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewersHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Reads:
  - global `CI.revEvent`: through `A.CI`
  - global `A.ME`
  - global `RS.data.mine`
  - global `RS.bad`
  - global `RS.done`
  - global `TOK`

## `thanksHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#thanksHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-thanksHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Thanks someone who signed up to review without an account, and offers to make one.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
- Reads:
  - global `RS.done.email`: the email typed in the volunteer form
  - global `A.ACCT.join`: the join page's address, when there is one

## `volunteerHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-volunteerHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Offers the way to volunteer: the Volunteer to review button, the form once it is pressed, or a line saying sign-up has closed.

- Calls:
  - `careers-industry/assets/js/sections/review-event.js#signupOpen`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
- Reads:
  - global `RS.form`
  - global `A.ARR`

## `visitorBoxHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-visitorBoxHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws what a signed-out visitor sees: two ways in, side by side, one for students and one for Reviewers.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a signed-out visitor is offered both ways in, side by side"
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#thanksHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
  - `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
  - `careers-industry/assets/js/sections/review-event.js#formHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Reads:
  - global `CI.revEvent`: through `A.CI`
  - global `A.ACCT.signin`
  - global `RS.done`
  - global `RS.form`

## `peopleHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-peopleHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Picks which box to draw in the booking area, by who is looking.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "an account that is waiting for approval is told so"
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#roleOf`
  - `careers-industry/assets/js/sections/review-event.js#studentBoxHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#reviewerBoxHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Reads:
  - global `CI.revEvent`: through `A.CI`

## `formHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#formHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-formHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the volunteer form: name, email, organization, job title, areas, where they will be, a bio, and whether to list their name.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsBox`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#visitorBoxHtml`
  - `careers-industry/assets/js/sections/review-event.js#volunteerHtml`
- Reads:
  - global `A.ACCT.signin`
  - global `RS.err`
  - global `A.ARR`
- Sends:
  - output `form#rev-form`: name, email (read-only when signed in), organization, job title, area chips, the mode for a hybrid Review Event, bio, public; signed out also the `website` trap field and the robot check's box

## `sharePdf`

- Id: `careers-industry/assets/js/sections/review-event.js#sharePdf`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-sharePdf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Says whether a booking shares the student's portfolio PDF: only when they have one and didn't untick it.

- Runs when:
  - js-event `submit of #rev-book`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RS.data.book.portfolio`
  - global `RS.draft.pdf`

## `keepDraft`

- Id: `careers-industry/assets/js/sections/review-event.js#keepDraft`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-keepDraft` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Copies what the student typed in the booking form into `RS.draft`, so a redraw puts it back.

- Runs when:
  - js-event `click on [data-action=rev-pick]`
  - js-event `click on [data-action=rev-unpick]`
  - js-event `submit of #rev-book`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Reads:
  - dom `#rev-book`: its `note`, `url` and `pdf` fields
- Writes:
  - global `RS.draft`

## `fieldKey`

- Id: `careers-industry/assets/js/sections/review-event.js#fieldKey`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-fieldKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Gives a field in one of the area's forms a name that stays the same when the form is drawn again.

- Called by:
  - `careers-industry/assets/js/sections/review-event.js#formState`
  - `careers-industry/assets/js/sections/review-event.js#putFormState`
- Reads:
  - dom `a form field`: its tag, `name`, `id`, `type`, `value`, `aria-pressed`, `data-action` and `data-v`
- Assumes:
  - Each form has an `id`; buttons count only with `aria-pressed` and `data-v`; hidden, submit and button inputs are skipped.

## `formState`

- Id: `careers-industry/assets/js/sections/review-event.js#formState`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-formState` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Reads what is typed and chosen in the area's open forms, and which field the keyboard is in, right before the area is drawn again.

- Calls:
  - `careers-industry/assets/js/sections/review-event.js#fieldKey`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Reads:
  - dom `#rev-box form[id]`: each field's value, ticked state or pressed state, and `document.activeElement` with its selection

## `putFormState`

- Id: `careers-industry/assets/js/sections/review-event.js#putFormState`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-putFormState` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Puts what `formState` read back into the forms once the area is drawn again, and the keyboard back where it was.

- Calls:
  - `careers-industry/assets/js/sections/review-event.js#fieldKey`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Writes:
  - dom `#rev-box form[id]`: values, ticks and `aria-pressed` put back; focus and the text cursor restored

## `draw`

- Id: `careers-industry/assets/js/sections/review-event.js#draw`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-draw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the booking area again from what the page holds now, keeping what was typed.

- Runs when:
  - js-event `click on [data-action^=rev-]`: volunteer, cancel, filter, pick, unpick, and after terms, withdraw and waitlist answers
  - js-event `submit of #rev-book and #rev-form`
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#keepDraft`
  - `careers-industry/assets/js/sections/review-event.js#formState`
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
  - `careers-industry/assets/js/sections/review-event.js#putFormState`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsMount`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
  - `careers-industry/assets/js/sections/review-event.js#load`
  - `careers-industry/assets/js/sections/review-event.js#saveTimes.done`
- Reads:
  - global `RS.loading`
- Writes:
  - dom `#rev-box`: `innerHTML` and `aria-busy`

## `load`

- Id: `careers-industry/assets/js/sections/review-event.js#load`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Asks the API for the people: the Reviewers and the viewer's own part for someone signed in, and the sign-up for someone with a Reviewer's link. Then it draws the area.

- Runs when:
  - js-event `click on [data-action^=rev-]`: filter, withdraw, waitlist and a Reviewer's cancel
  - js-event `submit of #rev-book and #rev-form`
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: a Reviewer's link and two Review Events' pages one after the other
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#rest`
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
- Reads:
  - global `CI.revEvent`: through `A.CI`: `slug` and `id`
  - global `CI.editor`
  - global `A.ME`
  - global `TOK`
  - global `RS.areas`
- Writes:
  - global `RS.data`
  - global `RS.failed`
  - global `RS.bad`
  - global `RS.loading`
- Sends:
  - http `GET /wp-json/ci/v1/reviews/<slug>`: signed in only, with `areas[]=` for each area in the filter
  - http `GET /wp-json/ci/v1/reviews/reviewer/<r>?t=<token>`: with a Reviewer's link only
- Assumes:
  - A Reviewer's link for another Review Event (`mine.event` differs from `CI.revEvent.id`) counts as a broken link.

Known quirks:

- **bug, open** (`review-event-load-filter-race`, found batch 2 (Expo)): A filter click starts a second `load` while one is still out, and whichever answer arrives last becomes `RS.data`, so a slow earlier answer can leave the Reviewers ranked for the previous filter.

  The `rev-filter` click sets `RS.loading = false` and calls `load()` again. `load` guards only against another Review Event's page (`st === RS`), not against an older request for the same one. Each request's `.then` writes `st.data = d`, and the first `Promise.all` to settle sets `loading = false` and draws while the other request is still out. Pressing two area chips quickly can leave the chips showing one filter and the cards ranked for another. A booking, a refused booking, a withdrawal and a waitlist change also reset `loading` before calling `load`.

  Evidence: careers-industry/assets/js/sections/review-event.js:269, 271-279, 307.
- **bug, open** (`review-event-load-token-signed-in-race`, found batch 2 (Expo)): When a signed-in person opens a Reviewer's emailed link, the two requests race: if `GET reviews/<slug>` answers after the token request, `st.data = d` replaces the link's sign-up with the signed-in account's own `mine` (often none).

  With both `A.ME` and `TOK`, `load` sends both requests. The token job does `st.data = st.data || {}; st.data.mine = d.mine;`, but the signed-in job does `st.data = d`, replacing the whole object, and `cic_rev_viewer_data` always puts the signed-in account's own `mine` (`cic_rev_mine`) in that answer. Which sign-up is shown depends on which answer lands last.

  Evidence: careers-industry/assets/js/sections/review-event.js:274-278; careers-industry-core/inc/reviews/reviewers.php:856-859.
- **bug, open** (`review-event-load-aria-busy-false`, found batch 2 (Expo)): The booking box is usually marked `aria-busy="false"` while its answers load: most callers run `draw()` before `load()`, and `load` sets `RS.loading = true` without drawing again.

  `bookingParts` schedules `draw(); load();`, so on the first load `draw` sets `aria-busy` from `RS.loading`, still false, and `load` then sets `loading = true` without drawing. The same order follows a booking or refused booking (`draw(); load();`), a withdrawal, a waitlist change and a signed-in sign-up. Only the filter click calls `load(); draw();` in the order that marks the box busy.

  Evidence: careers-industry/assets/js/sections/review-event.js:264, 272, 279, 325, 330, 357, 361, 381, 483.

## `saveTimes`

- Id: `careers-industry/assets/js/sections/review-event.js#saveTimes`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-saveTimes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Saves the times a Reviewer ticked, and with copy, offers the same times on the series' other dates.

- Runs when:
  - js-event `click on [data-action=rev-save]`
  - js-event `click on [data-action=rev-copy]`
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: saves times, copies them to the series, and a booked time can't be unticked
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#mineBase`
  - `careers-industry/assets/js/sections/review-event.js#rest`
  - `careers-industry/assets/js/sections/review-event.js#saveTimes.done`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#rev-box .rev-slots input:checked`
  - global `TOK`
- Writes:
  - dom `#rev-box .rev-err`: cleared, then the error message
  - global `RS.saved`: cleared on an error
  - dom `the pressed button`: `disabled` while saving; enabled again on an error (a success redraws the area)
- Sends:
  - http `PATCH /wp-json/ci/v1/reviews/reviewer/<id>`: `{ slots, token? }`
  - http `POST /wp-json/ci/v1/reviews/reviewer/<id>/copy`: with copy only

## `saveTimes.done`

- Id: `careers-industry/assets/js/sections/review-event.js#saveTimes.done`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-saveTimes-done` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Takes the saved sign-up into the page and says "Saved.", or how many other dates it was copied to.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#draw`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#saveTimes`
- Writes:
  - global `RS.data.mine`
  - global `RS.ticks`: cleared
  - global `RS.saved`: the message

## `badField`

- Id: `careers-industry/assets/js/sections/review-event.js#badField`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-badField` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Marks one field of the volunteer form as wrong and writes why under it.

- Runs when:
  - js-event `submit of #rev-form`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the field's box`: class `bad` and the message in its `.err`

## `q`

- Id: `careers-industry/assets/js/sections/review-event.js#q`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-q` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Reads one field's text from the volunteer form, or `''` when it has no such field.

- Runs when:
  - js-event `submit of #rev-form`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#rev-form`: a field's value by name

## `freshSurvey`

- Id: `careers-industry/assets/js/sections/review-event.js#freshSurvey`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-freshSurvey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Makes an empty memory for the Session Survey.

- Runs when:
  - file-load `careers-industry/assets/js/sections/review-event.js`: makes the first `SS`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#scope`
- Assumes:
  - PURE.

## `scope`

- Id: `careers-industry/assets/js/sections/review-event.js#scope`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-scope` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Starts the page's memory afresh when the Review Event drawn is another one than last time.

- Runs when:
  - page-load `the reviews.event section`: each time it is drawn, from its drawing function, on the Review Event's own page (`site.js` `pageHtml` when `CI.rev` is set), and from its `core`, which `fillEvBooking` draws into `[data-ev-booking]` on an Event's page
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#fresh`
  - `careers-industry/assets/js/sections/review-event.js#freshSurvey`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `RS`
  - global `SS`

## `svPath`

- Id: `careers-industry/assets/js/sections/review-event.js#svPath`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-svPath` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Gives the survey's address with the link's parts on it.

- Runs when:
  - js-event `submit of form.rev-sv`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#svLoad`
- Reads:
  - global `SV`: the survey link read from `?survey=&w=&t=`

## `svQuestion`

- Id: `careers-industry/assets/js/sections/review-event.js#svQuestion`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-svQuestion` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws one survey question: a box to type in, or a set of choices.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#svHtml`
- Reads:
  - global `SS.errs`
  - global `SS.draft`

## `svHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#svHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-svHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the Session Survey: the form, or a message for a broken link, loading, thanks, or answers already sent.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "Session Survey, answered": answering from a Reviewer's link, then "already" on a second visit
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/sections/review-event.js#svQuestion`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
  - `careers-industry/assets/js/sections/review-event.js#svDraw`
- Reads:
  - global `SS`

## `svDraw`

- Id: `careers-industry/assets/js/sections/review-event.js#svDraw`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-svDraw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Draws the survey again in its box.

- Runs when:
  - js-event `submit of form.rev-sv`
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#svHtml`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#svLoad`
- Writes:
  - dom `#rev-survey`: `innerHTML` and `aria-busy`

## `svLoad`

- Id: `careers-industry/assets/js/sections/review-event.js#svLoad`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-svLoad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Asks the API for the survey's questions, then draws it.

- Runs when:
  - timer `setTimeout( svLoad, 0 )`: set by `bookingParts` for a survey link
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#rest`
  - `careers-industry/assets/js/sections/review-event.js#svPath`
  - `careers-industry/assets/js/sections/review-event.js#svDraw`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
- Writes:
  - global `SS.data`
  - global `SS.bad`
- Sends:
  - http `GET /wp-json/ci/v1/reviews/survey/<sid>?w=<side>&t=<signature>`

## `bookingParts`

- Id: `careers-industry/assets/js/sections/review-event.js#bookingParts`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-bookingParts` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Writes the booking area and "How it works" for who is looking, or the survey alone for a survey link, and sets off the requests that fill them.

- Runs when:
  - page-load `the reviews.event section`: from its drawing function, on the Review Event's own page (`site.js` `pageHtml` when `CI.rev` is set), and from its `core`, which `fillEvBooking` draws into `[data-ev-booking]` on an Event's page
- Calls:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts.part`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/sections/review-event.js#svHtml`
  - `careers-industry/assets/js/sections/review-event.js#svLoad`
  - `careers-industry/assets/js/sections/review-event.js#roleOf`
  - `careers-industry/assets/js/sections/review-event.js#draw`
  - `careers-industry/assets/js/sections/review-event.js#load`
  - `careers-industry/assets/js/sections/review-event.js#peopleHtml`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `SV`
- Sends:
  - output `{ action, steps }`: the booking area (or the survey alone) and "How it works", for the viewer's role
- Assumes:
  - `draw` and `load` (or `svLoad`) run through `setTimeout( …, 0 )`, after the section's HTML is on the page.
  - The steps are staff-editable wording from `T`, inserted as they are.

Known quirks:

- **dead-code, open** (`review-event-sec-book-unused`, found batch 2 (Expo)): The booking area writes an empty `<div id="sec-book"></div>` before `#rev-box` that nothing in the theme, its styles or its tests uses.

  A grep for `sec-book` across careers-industry, careers-industry-core, dev, tests and tools finds only this line.

  Evidence: careers-industry/assets/js/sections/review-event.js:484.

## `bookingParts.part`

- Id: `careers-industry/assets/js/sections/review-event.js#bookingParts.part`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-bookingParts-part` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Lays out one piece of the booking area: a section with its heading beside it, or, on an Event's page, a plain heading over it.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.split`
- Called by:
  - `careers-industry/assets/js/sections/review-event.js#bookingParts`
- Assumes:
  - `onEvent` comes from the enclosing `bookingParts`.

## `goneHtml`

- Id: `careers-industry/assets/js/sections/review-event.js#goneHtml`
- Page: `/codebase/careers-industry/assets/js/sections/review-event/#fn-goneHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/review-event.mdx`)

Says "This portfolio review isn't available." to someone whose personal link leads to an Event's page without its Review Event.

- Runs when:
  - page-load `the reviews.event section`: from its `core`, on an Event's page whose Review Event isn't the mount's `data-rev`, when the address carries a Reviewer's or a survey link
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: after Cancel, a personal link says it is not available
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
