# careers-industry/assets/js/site.js

Documented: 0. With facts: 0.

## `window.CI_SITE.renderAdv`

- Id: `careers-industry/assets/js/site.js#window.CI_SITE.renderAdv`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **text-mismatch, open** (`booking-page-says-times-are-central`, found batch 4 (rest of the plugin)): The booking page always says "Times are Central.", but the advising time zone can be changed in Settings › Advising, and the times and emails follow that setting.

  `cic_adv_slots` labels times in `cic_adv_tz()`, made from the `tz` setting, and `cic_adv_when` names that zone through `cic_adv_tz_label`. A `dev/checks.php` check (Q26) makes sure another zone is named by its city, not as Central. `renderAdv` writes the fixed words "Times are Central." under the times. `cic_adv_public` doesn't send the zone, so the page can't name it. On a site set to another zone, the page and the emails disagree.

  Evidence: site.js renderAdv: `'. Times are Central. Book at least ' + (ADV.lead || 24) + ' hours ahead.'`. advising.php: CIC_ADV_DEFAULTS `'tz' => 'America/Chicago'`, checked against `timezone_identifiers_list()` in the settings sanitize callback. `cic_adv_public`'s answer has no time zone field.
