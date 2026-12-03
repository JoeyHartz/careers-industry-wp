# careers-industry-core/inc/reviews/sessions.php

Review Sessions. The Slots of a Review Event, the rules for booking one, booking, editing, cancelling and moving a session, the waitlist, who may open a student's portfolio, and what each side is shown of its sessions.

A Review Session is one student meeting one Reviewer for one Slot. This file holds the rules and the doors for them. It works out a Review Event's Slots, says whether a student may book one, and takes a student's booking, edit or cancel. It keeps the waitlist of a full Review Event, decides who may open a student's portfolio, and builds the list of sessions each side sees on their page.

Page: `/codebase/careers-industry-core/inc/reviews/sessions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Documented: 28. With facts: 0.

## `cic_rev_slots`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Lists the start of every Slot in a Review Event: from its start, one Slot length plus the gap apart, keeping only Slots that end in time.

- Facts: none recorded yet.

## `cic_rev_rank`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_rank`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_rank` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Puts Reviewers in the order a student sees them: most matching Expertise Areas first, then most open times, then by name. Reviewers with no open time go last.

- Facts: none recorded yet.

## `cic_rev_book_check`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_check`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Checks every rule for booking a Slot, in order, and names the first one broken. An empty answer means the booking may go ahead.

- Facts: none recorded yet.

## `cic_rev_book_message`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_message`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Turns each answer of `cic_rev_book_check` into the sentence a student reads, like "That time overlaps another review you booked."

- Facts: none recorded yet.

## `cic_rev_has_portfolio_file`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_has_portfolio_file` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a student has a portfolio PDF uploaded to their account.

- Facts: none recorded yet.

## `cic_rev_share_clean`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_share_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Cleans and checks what a student shares with their Reviewer: their Expertise Areas, a note, a link to their portfolio, and whether to share their portfolio PDF.

- Facts: none recorded yet.

## `cic_rev_session`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_session` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Reads one Review Session from the database by its ID.

- Facts: none recorded yet.

## `cic_rev_student_slots`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_student_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Lists the Slot starts of a student's booked sessions at one Review Event.

- Facts: none recorded yet.

## `cic_rev_is_student`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_is_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a person is an approved student, the only kind of account that books a Review Session.

- Facts: none recorded yet.

## `cic_rev_book`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Books a Slot with a Reviewer for a student. It checks who is booking and cleans what they share, then hands the booking to a Session Change, so two students choosing the same Slot at once get exactly one booking.

- Facts: none recorded yet.

## `cic_rev_session_update`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_session_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Changes what a student shares with their Reviewer in a booked session: areas, note, link and PDF. Only the session's own student may, and only until the Slot starts.

- Facts: none recorded yet.

## `cic_rev_cancel`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Cancels a Review Session for its student, its Reviewer or staff. It checks that the person asking is allowed, then hands the cancel to a Session Change.

- Facts: none recorded yet.

## `cic_rev_rebook_url`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_rebook_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The link a student follows to book another time after their Reviewer cancelled: the Review Event's page, at its booking part.

- Facts: none recorded yet.

## `cic_rev_wait_has`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_has` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a student is on a Review Event's waitlist.

- Facts: none recorded yet.

## `cic_rev_wait_join`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_join` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Puts a student on a full Review Event's waitlist, so they hear when a time opens. Only while booking is open and no time is free.

- Facts: none recorded yet.

## `cic_rev_wait_leave`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_leave` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Takes a student off a Review Event's waitlist.

- Facts: none recorded yet.

## `cic_rev_slot_opened`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slot_opened` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

When a time may have opened at a Review Event, tells the students on its waitlist, at most once an hour each.

- Facts: none recorded yet.

## `cic_rev_portfolio_open`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_portfolio_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a session still shares the student's portfolio PDF: it is booked, the student chose to share the PDF, and its Slot ended no more than 14 days ago or is still to come.

- Facts: none recorded yet.

## `cic_rev_terms_ok`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_terms_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a Reviewer has agreed to the current version of the student information terms: through their account, or once on their sign-up when they have no account.

- Facts: none recorded yet.

## `cic_rev_token_portfolio_ok`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_token_portfolio_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_token_portfolio_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a Reviewer without an account may open the portfolio of a student booked with them.

- Facts: none recorded yet.

## `cic_rev_can_view_portfolio`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_can_view_portfolio` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a signed-in Reviewer may open a student's portfolio: the student booked them, shared the PDF, the window is open, and the Reviewer agreed to the student information terms.

- Facts: none recorded yet.

## `cic_rev_portfolio_link`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_link`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_portfolio_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Makes a link, good for 10 minutes, that opens a session's student's portfolio for its Reviewer without an account.

- Facts: none recorded yet.

## `cic_rev_slot_label`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slot_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Writes a Slot's start as a short line in Chicago time, like `Thu, Dec 3 · 5:20 pm`.

- Facts: none recorded yet.

## `cic_rev_where_page`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_where_page`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_where_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says where a Review Session happens, as pages show it: on Zoom in the Reviewer's room, or at the Review Event's place. It never holds the Event Zoom Link.

- Facts: none recorded yet.

## `cic_rev_zoom_for`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_zoom_for`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_zoom_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The Event Zoom Link for one person's own session on Zoom, or nothing for a session in the room.

- Facts: none recorded yet.

## `cic_rev_student_sessions`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_student_sessions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

A student's own Review Sessions, soonest first, as their pages show them: the booked ones, and the upcoming ones a Reviewer cancelled, so they can see why and book another time.

- Facts: none recorded yet.

## `cic_rev_reviewer_sessions`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_reviewer_sessions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The booked sessions of one Reviewer's sign-up, as the Reviewer sees them: each student's name, what they share, and a link to their portfolio when it is the Reviewer's to open.

- Facts: none recorded yet.

## `cic_rev_move`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Moves a booked session to another free cell of the staff grid: another time, another Reviewer, or both. A Session Change does the checking and the emails.

- Facts: none recorded yet.
