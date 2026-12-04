# careers-industry-core/inc/helpers.php

Documented: 0. With facts: 0.

## `cic_rate_ok`

- Id: `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Page: not documented yet.

- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_bot_check`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_rate`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
- Facts: none recorded yet.

Known quirks:

- **question, open** (`rate-ok-window-restarts-each-try`, found batch 2 (Expo)): Each counted try sets the transient again with the full window, so the count only expires after a whole window with no tries. It doesn't count "N tries in the last window", as the callers' comments say.

  Suppose bad survey links come in from one connection less than an hour apart. Then they add up past 30 even when no hour holds 30 of them. The survey answering page says the count is kept in a transient that lasts an hour, and the facts say "kept for an hour from the last one". `cic_rate_ok` also returns false when its own lock is busy, so a caller can answer 429 below the limit.

  Evidence: cic_rate_ok runs set_transient( $key, $n + 1, $window ) on every try it allows, which restarts the expiry. The docblock of cic_expo_survey_find (survey.php) says "once 30 have failed in an hour the answer is 429".
