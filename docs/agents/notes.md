# Code notes

Possible bugs, comments or words that disagree with the code, dead code and other findings, from `docs/site/src/data/code-notes.json`. By status, then file. A note "written for" an older hash was written before the code last changed: check it again.

## Open

### careers-industry-core/inc/events/rules.php

- `cic_event_slug`, **question, open** (`event-slug-check-expects-stand-in-output`, found pilot (Events)): One check in `dev/checks.php` expects `window-x-1clinic-2027-02-09` for the title `<script>window.__x=1</script>Clinic`, but on a real site this function gives `window-x1clinic-2027-02-09`.

  The checks run without WordPress, against the simpler `sanitize_title` stand-in in `dev/wp_shim.php`, which turns `=` into a hyphen where WordPress removes it. The function is fine; only that check's expected value differs from what a real site makes.

## Intended (kept on purpose)

None.

## Fixed

None.
