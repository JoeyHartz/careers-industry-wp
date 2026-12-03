# careers-industry-core/inc/reviews/reviewers.php

Staff's decision on a Reviewer, a Reviewer withdrawing, saving the times a Reviewer offers, and changing their profile, each made safe against a booking landing at the same moment.

Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Functions: 43. Documented: 43. With facts: 0.

## `cic_rev_areas`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Lines: 12–15, hash `fa45b23f99`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Gives the list of Expertise Areas a Reviewer can pick: the one staff saved, or the starting list when they haven't saved one.

- Facts: none recorded yet.

## `cic_rev_areas_default`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas_default`
- Lines: 18–20, hash `c777efb957`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_areas_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

The twelve Expertise Areas a new site starts with, from Industrial Design to Grad school.

- Facts: none recorded yet.

## `cic_rev_line`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_line`
- Lines: 23–27, hash `7db7a30573`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Cleans a piece of text down to one plain line: no markup, no line breaks, no hidden control characters, and no longer than a given length.

- Facts: none recorded yet.

## `cic_rev_reviewer_clean`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_clean`
- Lines: 34–71, hash `7c12515c91`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_reviewer_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Cleans and checks a Reviewer sign-up. It hands back the cleaned profile and a list of problems, one for each field that needs fixing.

- Facts: none recorded yet.

## `cic_rev_account_ok`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
- Lines: 74–76, hash `1f71bd9535`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_account_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Says whether an account is one that may review: an approved faculty, employer, community or alumni account.

- Facts: none recorded yet.

## `cic_rev_person_where`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_person_where`
- Lines: 85–98, hash `dca25866af`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_person_where` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Writes the part of a SQL search that finds one person's Reviewer sign-ups: those with their account, or with their email address.

- Facts: none recorded yet.

## `cic_rev_signups_of`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
- Lines: 101–110, hash `36266c2ac8`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_signups_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Reads one person's Reviewer sign-ups, found by their account or their email, at one Review Event or at all of them, oldest first.

- Facts: none recorded yet.

## `cic_rev_token_ok`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ok`
- Lines: 113–115, hash `8ba53f27f1`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether a token someone sent is this sign-up's own token.

- Facts: none recorded yet.

## `cic_rev_token_live`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_live`
- Lines: 122–124, hash `6d61c9fe9c`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether a sign-up's private link still works: it has no account, it is pending or approved, and its Review Event ended no more than 14 days ago.

- Facts: none recorded yet.

## `cic_rev_token_ends`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
- Lines: 127–130, hash `0f5986e594`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_ends` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Works out when a Review Event ends, for its Reviewers' private links: its own end, or the end of its last Slot when that is later.

- Facts: none recorded yet.

## `cic_rev_actor`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_actor`
- Lines: 133–138, hash `f1ea16050e`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_actor` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says who is acting on a Review Session: its student, staff, or its Reviewer.

- Facts: none recorded yet.

## `cic_rev_session_can`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`
- Lines: 141–144, hash `0ceef5207f`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_session_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether someone may act on a Review Session: its student, its Reviewer (by account or token), or staff.

- Facts: none recorded yet.

## `cic_rev_agree_terms`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`
- Lines: 147–151, hash `111c0457fa`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_agree_terms` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Records that a Reviewer without an account agreed to the student information terms, and writes it to the activity log.

- Facts: none recorded yet.

## `cic_rev_next_room`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
- Lines: 157–167, hash `c852f0e7ee`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_next_room` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Finds the lowest Reviewer Room number not yet taken by a Reviewer on Zoom at a Review Event.

- Facts: none recorded yet.

## `cic_rev_signup`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
- Lines: 175–228, hash `af89e093a7`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_signup` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Saves a new Reviewer at a Review Event, approved or pending, and hands back their ID.

- Facts: none recorded yet.

## `cic_rev_reviewer`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
- Lines: 231–236, hash `f1e5a3f2cd`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Reads one Reviewer's row by its ID, or nothing when there is no such row.

- Facts: none recorded yet.

## `cic_rev_approved`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
- Lines: 239–244, hash `534ab3faf6`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_approved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Reads every approved Reviewer at a Review Event, in order of name.

- Facts: none recorded yet.

## `cic_rev_event_areas`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`
- Lines: 247–256, hash `6f3cb66348`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists the Expertise Areas a Review Event offers: every area any of its approved Reviewers picked, once each.

- Facts: none recorded yet.

## `cic_rev_card`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_card`
- Lines: 259–271, hash `ea644db5db`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_card` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Picks what a signed-in visitor is shown of one Reviewer: their name, job, organization, bio, areas, how they take part, and how many times are open.

- Facts: none recorded yet.

## `cic_rev_open`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
- Lines: 274–277, hash `9efe9d9da5`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists a Reviewer's open times: the Slots they offer that no student has booked.

- Facts: none recorded yet.

## `cic_rev_offered`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
- Lines: 280–284, hash `c9ab77f8cb`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_offered` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads a Reviewer's Availability: the Slot starts they offer, each once, earliest first.

- Facts: none recorded yet.

## `cic_rev_event_open`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
- Lines: 287–294, hash `6103d3d220`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Counts the open times at a Review Event: every approved Reviewer's offered Slots that aren't booked.

- Facts: none recorded yet.

## `cic_rev_event_offered`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`
- Lines: 297–303, hash `dc4e6db35e`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_offered` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Counts every time the approved Reviewers offer at a Review Event, booked or not. 0 means nobody has offered a time yet.

- Facts: none recorded yet.

## `cic_rev_booked_at`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`
- Lines: 306–315, hash `fbdb1b611d`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_booked_at` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads every booked Slot at a Review Event in one query, grouped by Reviewer.

- Facts: none recorded yet.

## `cic_rev_booked`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
- Lines: 318–323, hash `476b689683`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_booked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads the booked Slot starts of one Reviewer, straight from the Review Sessions.

- Facts: none recorded yet.

## `cic_rev_event_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
- Lines: 326–328, hash `2d6f6b4e47`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists every Slot start of a Review Event, from its times and its Slot length and gap.

- Facts: none recorded yet.

## `cic_rev_mine`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
- Lines: 331–342, hash `c3d1508703`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_mine` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Finds a signed-in person's own sign-up at a Review Event and gives what they see of it, or nothing when they haven't signed up there.

- Facts: none recorded yet.

## `cic_rev_claim`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
- Lines: 348–370, hash `ef8606dcd6`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_claim` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Hands a sign-up made without an account to the account with the same email address, once that address is proven to be theirs. The private link stops working.

- Facts: none recorded yet.

## `cic_rev_manage_view`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
- Lines: 377–409, hash `7da87093da`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_manage_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Builds what a Reviewer sees of their own sign-up. With the times grid, it adds every Slot of the Review Event, which ones they offer and which are booked, their booked Review Sessions, and how many other dates they could copy to.

- Facts: none recorded yet.

## `cic_rev_event_mail`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
- Lines: 412–420, hash `d8a17bc9fb`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_event_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Gives a Review Event's name, time, place and page address in the form the Reviewer emails show them.

- Facts: none recorded yet.

## `cic_rev_reviewer_can`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Lines: 423–433, hash `769a7515a5`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_reviewer_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Says whether someone may see or change a sign-up: staff, the account it belongs to, or whoever holds its token while the token still works.

- Facts: none recorded yet.

## `cic_rev_manage_link`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
- Lines: 436–445, hash `37c9e77d9f`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_manage_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Makes a Reviewer's own link to choose their times: the Review Event's page, with the sign-up's ID and token added for a Reviewer without an account.

- Facts: none recorded yet.

## `cic_rev_set_status`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Lines: 453–503, hash `14fd4331eb`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Carries out staff's decision on a sign-up: approved, declined or pending. It refuses to decline a Reviewer who still has reviews booked, and emails the Reviewer when they are approved or declined.

- Facts: none recorded yet.

## `cic_rev_withdraw`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`
- Lines: 510–517, hash `c1365dc441`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_withdraw` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

A Reviewer withdraws from a Review Event: they can no longer be booked, their upcoming Review Sessions are cancelled, each student is told and can book again, and staff are told once.

- Facts: none recorded yet.

## `cic_rev_set_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
- Lines: 524–569, hash `26ba379747`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Saves the times a Reviewer offers. It keeps only real Slots of the Review Event, refuses to drop a time a student has booked, and tells the waitlist when a new time appears.

- Facts: none recorded yet.

## `cic_rev_set_profile`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
- Lines: 576–628, hash `d5d66fd8b6`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_profile` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Saves a change to a Reviewer's profile: name, organization, job title, bio, areas, whether they are listed, and their Reviewer Mode. The email address can't change.

- Facts: none recorded yet.

## `cic_rev_other_dates_pick`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_pick`
- Lines: 640–665, hash `2c50b27b49`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates_pick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

From a list of Review Events, picks the other dates of one: those still to come that belong to the same Series (or, for a Review Event that isn't an Event's, have the same `uid`), earliest first.

- Facts: none recorded yet.

## `cic_rev_other_dates_event`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`
- Lines: 668–676, hash `4c4e97fcb9`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Gathers the four facts about an Event that `cic_rev_other_dates_pick` needs: its Series, its post status, whether it is Cancelled, and whether booking is on.

- Facts: none recorded yet.

## `cic_rev_other_dates`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Lines: 684–713, hash `7b4c91fd93`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Reads the other dates of a Review Event as full rows: for an Event's, the Review Events of the other Events in its Series; for any other, the Review Events with the same `uid`.

- Facts: none recorded yet.

## `cic_rev_series_targets`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
- Lines: 716–732, hash `8de902a14c`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_series_targets` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Lists the other dates a Reviewer could still join: open to the public, still taking Reviewer sign-ups, and not joined with this email address yet.

- Facts: none recorded yet.

## `cic_rev_copy_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
- Lines: 740–781, hash `5281b40cd1`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_copy_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Signs a Reviewer up for every other date they could join, with the same profile and the same times of day, and approves each copy if staff already approved them.

- Facts: none recorded yet.

## `cic_rev_reviewing`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Lines: 784–820, hash `7398ee8e9c`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see/#fn-cic_rev_reviewing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see.mdx`)

Lists every sign-up a person has made as a Reviewer, with their account or its email address, soonest Review Event first, as the account's Portfolio reviews tab shows them.

- Facts: none recorded yet.

## `cic_rev_viewer_data`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Lines: 829–872, hash `a13f505add`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see/#fn-cic_rev_viewer_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see.mdx`)

Builds what only a signed-in person gets on a Review Event's page: the Reviewers they may see, best match first, and their own sign-up. A student also gets their Review Sessions, the times they could book with each Reviewer, and whether booking is open.

- Facts: none recorded yet.
