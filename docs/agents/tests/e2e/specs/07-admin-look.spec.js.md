# tests/e2e/specs/07-admin-look.spec.js

The end-to-end test of the dashboard's look. Administrators get the Careers & Industry color scheme once, the design system is on Careers & Industry screens only, each person's light or dark choice works, and 36 staff screens and the Relationships app's screens pass WCAG 2 A and AA in both modes.

`admin-ui.php` gives the staff screens the site's look, in light and dark mode, and `admin-ui.css` draws it. This file holds the end-to-end tests that check it in a real browser: what the code sets on each screen, the colors that come out, and that every screen stays readable for people using a screen reader, a keyboard or strong contrast.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-admin-lookspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-admin-look.spec.mdx`)

Documented: 2. With facts: 2.

## `setMode`

- Id: `tests/e2e/specs/07-admin-look.spec.js#setMode`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-admin-lookspec/#fn-setMode` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-admin-look.spec.mdx`)

Chooses Match my device, Light or Dark on the profile screen and saves it, the way a person would.

- Runs when:
  - test `tests/e2e/specs/07-admin-look.spec.js`: the light or dark test, and its finally block
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/profile.php`: the profile form, with cic_admin_mode ticked
- Assumes:
  - The Light or dark row (.cic-admin-mode) is on the profile: the person can manage_options.

## `bg`

- Id: `tests/e2e/specs/07-admin-look.spec.js#bg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-admin-lookspec/#fn-bg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-admin-look.spec.mdx`)

Reads the page's background color, as the browser draws it.

- Runs when:
  - test `tests/e2e/specs/07-admin-look.spec.js`: the light or dark test, after each change of mode
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `body`: its computed backgroundColor
