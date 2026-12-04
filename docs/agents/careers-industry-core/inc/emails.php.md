# careers-industry-core/inc/emails.php

Documented: 0. With facts: 0.

## `cic_notify_to`

- Id: `careers-industry-core/inc/emails.php#cic_notify_to`
- Page: not documented yet.

- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Facts: none recorded yet.

Known quirks:

- **comment-mismatch, open** (`notify-to-docblock-omits-expo`, found batch 2 (Expo)): `cic_notify_to`'s docblock lists only the keys accounts, submissions and reviews, but the code also passes 'expo', and Settings › Email has an Illinois Design Expo field for it.

  Found while checking review.php and notify.php. The code works, and only the comment is out of date.

  Evidence: The docblock of cic_notify_to in careers-industry-core/inc/emails.php names accounts, submissions and reviews. The Who gets notified loop in emails.php (around lines 230 and 322) has 'expo' => [ 'Illinois Design Expo', ... ]. cic_notify_to( 'expo' ) is called in review.php (cic_expo_review_kept_alert), notify.php, program.php and myexpo.php.
