# tests/e2e/specs/10-emails.spec.js

The emails spec. Settings › Emails lists every automatic email and can be searched; an edited email is the one sent, a test goes to the editor and Back to the original restores it; an email can't lose the code it needs; and alerts about new partner accounts go to the address set for them.

The plugin sends many automatic emails, and staff can change the wording of each on Settings › Emails without touching code. This file's four end-to-end tests check that screen and what it controls: the list, an edit reaching real emails, the guard that keeps an email working, and where staff alerts go.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/10-emailsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/10-emails.spec.mdx`)

Documented: 2. With facts: 2.

## `openEmail`

- Id: `tests/e2e/specs/10-emails.spec.js#openEmail`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/10-emailsspec/#fn-openEmail` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/10-emails.spec.mdx`)

Opens one email's edit form on Settings › Emails, by the email's name.

- Runs when:
  - test `tests/e2e/specs/10-emails.spec.js`: "an edited email is the one sent" (twice) and "an email can't be saved without the code"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-em-t a`: the list's link whose text is exactly the label
  - dom `h2.title`: must be the label once the form is open
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-settings&tab=email`: then the click on the email's link
- Assumes:
  - The page is signed in as an Administrator, and no two emails share a name.

Known quirks:

- **question, open** (`spec10-edited-email-restore-not-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 10's "an edited email is the one sent" puts "Request received (to the student)" back to the original only as its last step, outside any finally. A failure before that leaves the edited wording on the shard's site.

  The test saves a new subject and body, books an advising request, then presses Back to the original. If any check before that fails (for example, when no advising time is open), the saved edit stays in the emails option. No later spec in shard 2 reads that email today: 50-analytics books advising but checks only the analytics events it sends, and spec 23's meeting requests use their own email (`cic_adv_ek` turns `adv_new_student` into `mtg_new_student`, "We got your meeting request"). So the leak is harmless now, but a new spec in shard 2 that books advising and reads its email would get "Thanks …, your request is in". The fourth test in the same file uses try/finally for its own setting.

  Evidence: tests/e2e/specs/10-emails.spec.js:44 `act(page, 'save')` and :61-66 restore with no finally; compare :89-106; careers-industry-core/inc/advising.php:114-116 (cic_adv_ek)

## `act`

- Id: `tests/e2e/specs/10-emails.spec.js#act`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/10-emailsspec/#fn-act` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/10-emails.spec.mdx`)

Presses one of the edit form's buttons: Save, Preview or Send me a test.

- Runs when:
  - test `tests/e2e/specs/10-emails.spec.js`: Preview, Send me a test and Save in "an edited email is the one sent", and Save in "an email can't be saved without the code"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `click on input[name="cic_email_act_<name>"]`: the button's `onclick` sets the form's hidden `cic_email_act` to its action, and the form is sent to `admin_init` in `emails.php`
- Assumes:
  - An email's edit form is open; `name` is `save`, `preview` or `test`.
