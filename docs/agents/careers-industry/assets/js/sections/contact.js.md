# careers-industry/assets/js/sections/contact.js

The Contact page's sections, drawn in the browser. The inquiry form, or what each kind of visitor gets instead, and the meeting booker for partners and alumni.

The Contact page, "Start an inquiry", is drawn in the browser by the theme's JavaScript. This file holds its three sections: the page heading, the inquiry form, and a meeting booker.

Page: `/codebase/careers-industry/assets/js/sections/contact/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/contact.mdx`)

Documented: 3. With facts: 3.

## `inquiry`

- Id: `careers-industry/assets/js/sections/contact.js#inquiry`
- Page: `/codebase/careers-industry/assets/js/sections/contact/#fn-inquiry` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/contact.mdx`)

Draws the inquiry area: a note for faculty or students, who can't send inquiries, the thank-you after sending, or the form itself.

- Runs when:
  - page-load `the contact.form section`: in full, and in its `core` (feature) version, which keeps only the copy box and the form
  - test `tests/e2e/specs/23-meetings.spec.js`: a student and a faculty member get the note instead of the form `#inq`
  - test `tests/e2e/specs/03-forms.spec.js`: an inquiry reaches Industry Relations
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.canInquire`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.SN`
  - `careers-industry/assets/js/site.js#window.CI_SITE.tsBox`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ME`: the signed-in person: their kind, and the name, organization and email that fill the form
  - global `CI_SITE.ACCT.account`: the account page: faculty's Your account button, and the thank-you's See it in your account link
  - global `CI_SITE.S.sent`: set by `site.js` once an inquiry is sent: `first`, `interest`, `email`
  - global `CI_SITE.S.interest`: the interest chosen; `Recruiting` at first
  - global `CI_SITE.INTERESTS`: the interest buttons, from `CI.site.interests` or a built-in list
  - global `CI_SITE.HINTS`: the hint shown beside Message for the chosen interest
  - global `CI_SITE.SITE.email`: the office's public email, shown with a Copy button when set
  - global `CI_SITE.FOLLOWUP`: how soon Industry Relations follows up, in the thank-you
- Sends:
  - output `the inquiry area`: returned HTML, one of four: faculty's note with a link to their account; students' note with a Book career advising link; the thank-you after sending; or the Write to us heading with the form `#inq`
- Assumes:
  - `site.js` sends the form: its `submit` listener on `#inq` checks the name and email, posts to the `inquiry` route and sets `S.sent`, then draws the page again.
  - The server checks again who may send an inquiry; this function only decides what to show.

## `meetBody`

- Id: `careers-industry/assets/js/sections/contact.js#meetBody`
- Page: `/codebase/careers-industry/assets/js/sections/contact/#fn-meetBody` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/contact.mdx`)

Decides what the meeting section shows: the booker for a signed-in partner or alum, "done" once they have asked for a time, a sign-in box for anyone signed out, or nothing.

- Runs when:
  - page-load `the contact.meeting section`: in full and in its `core` (feature) version
  - test `tests/e2e/specs/23-meetings.spec.js`: an employer partner and an alum book a meeting from the booker; a student and a faculty member get no `#bk-times`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.canMeeting`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.signinHref`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ADV_DONE`: the request just sent, if any; its `type` is `meeting` for a meeting
  - global `CI_SITE.ME`: the signed-in person's name, email and organization fill the form
  - global `CI_SITE.ACCT.visible`: whether sign-in is offered to the public yet
- Sends:
  - output `the meeting booker`: returned: the string `done` after a meeting request; the booker's HTML (`#bk-times` with `data-type="meeting"` and the form `#bk-form`); a sign-in box; or `''`
- Assumes:
  - `site.js` fills `#bk-times`, `#bk-topics` and `#bk-formats` (`renderAdv`) and sends `#bk-form`; this function only writes the empty places.

## `meetDone`

- Id: `careers-industry/assets/js/sections/contact.js#meetDone`
- Page: `/codebase/careers-industry/assets/js/sections/contact/#fn-meetDone` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/contact.mdx`)

Draws "Request sent." after a partner or alum asks for a meeting: the time held for them, that it isn't confirmed yet, and a link to their account.

- Runs when:
  - page-load `the contact.meeting section`: when `meetBody` answers `done`, in full and in its `core` version
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.ADV_DONE`: `when` (the time asked for) and `first` (the first name)
  - global `CI_SITE.ACCT.account`: the account page, for See it in your account
- Sends:
  - output `div.wrap.done#meeting`: returned HTML: Request sent, the time held, that it is not confirmed yet, and a link to the account's `#advising` tab
