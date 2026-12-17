# careers-industry-core/inc/inquiries-admin.php

The Inquiries screens in the dashboard. Each inquiry gets a status (New, Replied or Closed), the list shows who wrote and about what, and one inquiry opens as a details box with a Reply by email button.

Every inquiry sent from the Start an inquiry page is kept as a private post of the post type `ci_inquiry`, made by `contact.php`. Its text is a few plain lines: the topic, name, organization and email address, then the message.

Page: `/codebase/careers-industry-core/inc/inquiries-admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/inquiries-admin.mdx`)

Documented: 4. With facts: 4.

## `cic_inq_fields`

- Id: `careers-industry-core/inc/inquiries-admin.php#cic_inq_fields`
- Page: `/codebase/careers-industry-core/inc/inquiries-admin/#fn-cic_inq_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/inquiries-admin.mdx`)

Reads an inquiry's saved text back into its parts: the topic, name, organization, email address and message.

- Runs when:
  - hook `manage_ci_inquiry_posts_custom_column`: the From, Topic and Status columns, from the anonymous function in this file, which reads the parts for every column it draws
  - filter `post_row_actions`: the Reply by email link under each inquiry's row
  - admin `meta box Inquiry (cic-inq)`: added on `add_meta_boxes_ci_inquiry`
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the From column shows the organization; the details box shows the message and a Reply by email button
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_inquiry`: `post_content`, through `get_post`
- Assumes:
  - The text is the shape `contact.php`'s route writes: `Interest:`, `Name:`, `Organization:` and `Email:` lines, a blank line, then the message.
  - Only the first blank line splits details from message; lines before it that match none of the four names are ignored.
  - With no post, every part is an empty string.

Known quirks:

- **question, open** (`inquiry-followups-not-on-staff-screen`, found batch 4 (rest of the plugin)): Follow-ups a partner adds from their account are saved on the inquiry but never shown on the staff Inquiry screen, and they leave its status as it was.

  The `/me/inquiry/followup` route in `accounts/manage.php` appends to the post meta `ci_followups` and emails Industry Relations the "Follow-up to an inquiry" email (`partner_inquiry_followup`), whose "Open the inquiry" link goes to the inquiry's edit screen. That screen's Inquiry box is built only from `cic_inq_fields`, which reads `post_content`, so the follow-up isn't there. Only `cic_me_inquiries` in `accounts/rest.php` reads `ci_followups`. The route also leaves `ci_inq_status` alone, so an inquiry marked Replied or Closed doesn't go back to New when the person writes again. Is that intended?

  Evidence: grep -rn ci_followups careers-industry-core: written only in inc/accounts/manage.php (the /me/inquiry/followup route, update_post_meta( $id, 'ci_followups', $f )), read only in inc/accounts/rest.php (cic_me_inquiries). The add_meta_boxes_ci_inquiry box in inc/inquiries-admin.php uses cic_inq_fields( $post ) and cic_inq_status only; the route never calls cic_inq_set_status.

## `cic_inq_status`

- Id: `careers-industry-core/inc/inquiries-admin.php#cic_inq_status`
- Page: `/codebase/careers-industry-core/inc/inquiries-admin/#fn-cic_inq_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/inquiries-admin.mdx`)

Gives an inquiry's status: `new`, `replied` or `closed`. An inquiry with no status, or an unknown one, is `new`.

- Runs when:
  - hook `manage_ci_inquiry_posts_custom_column`: the Status column
  - filter `post_row_actions`: to leave out the "Mark" link for the status it already has
  - admin `meta box Inquiry (cic-inq)`: the checked status radio button
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the Status column reads New, then Replied
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `ci_inq_status`
- Assumes:
  - No status, or one that isn't a key of `CIC_INQ_STATUS`, is `new`.

## `cic_inq_new_count`

- Id: `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`
- Page: `/codebase/careers-industry-core/inc/inquiries-admin/#fn-cic_inq_new_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/inquiries-admin.mdx`)

Counts the inquiries that are still New, keeping the count for up to 5 minutes.

- Runs when:
  - hook `admin_menu`: the badge on the Inquiries menu entry, at priority 99, for `manage_options` only
  - filter `views_edit-ci_inquiry`: the count beside New above the list
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the menu badge is shown for a new inquiry
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
- Reads:
  - transient `cic_inq_new`
  - table `wp_posts`: `ci_inquiry` posts that are `private` or `publish`, in one SQL count
  - table `wp_postmeta`: `ci_inq_status`, joined: no row or `new` counts
- Writes:
  - transient `cic_inq_new`: the count, for 5 minutes, when it had to count afresh
- Assumes:
  - The saved count is cleared on every save of an inquiry, every status change and every delete for good (`deleted_post`), so it lags only a change made some other way, such as a status written straight into the database.

Known quirks:

- **question, open** (`inquiries-views-drop-trash`, found batch 4 (rest of the plugin)): The status links above the Inquiries list replace WordPress's own links instead of adding to them. The Trash, Mine and Private links disappear, so staff can reach trashed inquiries only by typing `post_status=trash` into the address.

  Merging WordPress's `trash` entry back (`$out + array_intersect_key( $views, [ 'trash' => 1 ] )`) would keep the Trash reachable. The note sits on cic_inq_new_count, which that filter calls, because the filter itself is an anonymous function.

  Evidence: careers-industry-core/inc/inquiries-admin.php:197-209: the `views_edit-ci_inquiry` filter builds `$out` (All, New, Replied, Closed) and returns it without `$views`. Administrators can still trash inquiries (`delete_posts` maps to `manage_options` through cic_admin_only_caps, careers-industry-core/inc/helpers.php:262-270).

## `cic_inq_set_status`

- Id: `careers-industry-core/inc/inquiries-admin.php#cic_inq_set_status`
- Page: `/codebase/careers-industry-core/inc/inquiries-admin/#fn-cic_inq_set_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/inquiries-admin.mdx`)

Saves an inquiry's new status, if it is a real status and the post is an inquiry, and forgets the saved count of new inquiries.

- Runs when:
  - admin `admin_post_cic_inq_status`: a "Mark …" link under a row, after `check_admin_referer` and `edit_post`
  - filter `handle_bulk_actions-edit-ci_inquiry`: the "Mark …" bulk actions, for each chosen inquiry the person may edit
  - hook `save_post_ci_inquiry`: priority 20, from the details box's radio buttons, after its nonce `cic_inq_save` and `edit_post`
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: marks an inquiry Replied from its row
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_inquiry`: the post's type, through `get_post_type`
- Writes:
  - post-meta `ci_inq_status`: `new`, `replied` or `closed`
  - transient `cic_inq_new`: deleted
- Assumes:
  - The caller has checked the nonce and that the person may edit the inquiry.
  - An unknown status, or a post that isn't an inquiry, is ignored without an error.
