# careers-industry-core/inc/events/admin.php

The staff side of Events. The Details box on an Event's editing screen and its save, the All events list, and the Cancel, Restore and Delete permanently screens.

This file is what staff see when they look after Events in the dashboard:

Page: `/codebase/careers-industry-core/inc/events/admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Functions: 15. Documented: 15. With facts: 0.

## `cic_event_preset`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_preset`
- Lines: 19–31, hash `4b6adc2760`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_preset` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Fills in a new Event's Details box ahead of time when staff came from Add a Review Event: a Portfolio Reviews Event with booking on and sign-up off.

- Facts: none recorded yet.

## `cic_event_details_box`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_details_box`
- Lines: 33–103, hash `29dc6c33cc`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_details_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Details box: the messages about this Event, its Cancel or Restore, its Series, and the form fields for its facts.

- Facts: none recorded yet.

## `cic_event_form_typed`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_form_typed`
- Lines: 111–132, hash `804e0a2f02`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_form_typed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Works out what the Details box shows after a refused save: what was typed, laid over the facts as saved.

- Facts: none recorded yet.

## `cic_event_apply`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Lines: 158–260, hash `fe968d93c6`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Saves an Event's Details. It checks every rule first, and on a refusal keeps the facts the Event had. On success it saves, moves the sign-ups and sends the change emails, and keeps the Review Event in step.

- Facts: none recorded yet.

## `cic_event_refusal`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_refusal`
- Lines: 270–281, hash `138db71349`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Decides what a refused save does to an Event: a first publish or a scheduled Event goes back to Draft, and any other Event keeps the facts it had. It also writes the message staff see.

- Facts: none recorded yet.

## `cic_event_signup_cell`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_signup_cell`
- Lines: 370–377, hash `f45baf5dbc`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_signup_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes an Event's Sign-ups cell on All events: "3 / 10" with a limit, "3" without, ", +2 waiting" when some wait, and a dash when sign-up is off.

- Facts: none recorded yet.

## `cic_event_booking_cell`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_booking_cell`
- Lines: 380–382, hash `f15c4ce18f`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_booking_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes the Sign-ups cell of an Event with booking: "Booking: 3 Reviewers, 5 booked".

- Facts: none recorded yet.

## `cic_event_page_window`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_page_window`
- Lines: 411–419, hash `cfdbb1e52d`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_page_window` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Works out the paging of All events: which page, how many rows to show, and whether Previous and Next links are needed.

- Facts: none recorded yet.

## `cic_events_admin_page`

- Id: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Lines: 427–576, hash `549a82092a`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_events_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the All events tab: its views, its Event Type filter, a table of Events with their actions, and paging. With `?cancel=` or `?delete=` on its address it draws that confirmation instead.

- Facts: none recorded yet.

## `cic_event_cancel_screen`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
- Lines: 583–607, hash `b60ae640bd`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_cancel_screen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Cancel confirmation: the Event, when it is, how many people cancelling emails, and a button that sends the cancel.

- Facts: none recorded yet.

## `cic_event_delete_screen`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
- Lines: 615–635, hash `7ccfc763dd`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_delete_screen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Delete permanently confirmation for an Event in the Trash: what goes with it, and a button that sends the delete.

- Facts: none recorded yet.

## `cic_event_restore_fields`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_restore_fields`
- Lines: 641–643, hash `4a217ac187`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_restore_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes the hidden fields of a Restore form: the action, the Event's ID and its nonce.

- Facts: none recorded yet.

## `cic_event_restore_button`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_restore_button`
- Lines: 646–648, hash `8be9a01d97`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_restore_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes a Restore button inside a form of its own, posting to `admin-post.php`.

- Facts: none recorded yet.

## `cic_event_flash`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_flash`
- Lines: 665–675, hash `cef4ce8387`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_flash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Leaves a short message for the next screen this person opens: what a Cancel, Restore, Delete, Duplicate or Unlink did.

- Facts: none recorded yet.

## `cic_event_flash_show`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
- Lines: 676–683, hash `c07a003f65`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_flash_show` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Shows the message `cic_event_flash` left, once, when it is meant for this screen, then forgets it.

- Facts: none recorded yet.
