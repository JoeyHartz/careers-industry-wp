# careers-industry/assets/js/block-options.js

The block editor's extra settings for every block. It removes WordPress's own block styles, adds Reveal on scroll, Magnetic, No arrow, Floating shapes and Show to, draws the Breadcrumbs, site header and site footer blocks, and adds a "Preview in dark mode" switch.

Staff build pages in the block editor. This file changes what that editor offers for every block, not only the theme's own:

Page: `/codebase/careers-industry/assets/js/block-options/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/block-options.mdx`)

Documented: 2. With facts: 2.

## `showLabel`

- Id: `careers-industry/assets/js/block-options.js#showLabel`
- Page: `/codebase/careers-industry/assets/js/block-options/#fn-showLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/block-options.mdx`)

Gives the name to show for a group's Show to value, like "Students" for `students`, or nothing for Everyone or an unknown value.

- Runs when:
  - filter `editor.BlockEdit`: the `ci/options-panel` wrapper, to pick the **Show to** choice of a selected group
  - filter `editor.BlockListBlock`: the `ci/options-class` wrapper, for a group's "Shown to: …" tag in the canvas
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `SHOW_TO` matches `CI_SHOW_TO` in `inc/block-styles.php`; an empty value (Everyone) and an unknown value both give `''`.

## `apply`

- Id: `careers-industry/assets/js/block-options.js#apply`
- Page: `/codebase/careers-industry/assets/js/block-options/#fn-apply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/block-options.mdx`)

Turns the editor's dark-mode preview on or off, on the editor's own page and on the page being edited inside it.

- Runs when:
  - js-event `change of **Preview in dark mode** in the page settings' Appearance panel`: the `ci-dark-preview` plugin, registered only when `PluginDocumentSettingPanel` exists
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `iframe[name="editor-canvas"]`: the canvas's own document, when it has one
- Writes:
  - other `the panel's React state`: on or off; never saved
  - dom `data-theme on <html>`: set to `dark` or removed, on the editor's page and the canvas's
- Assumes:
  - Only the documents present at the moment are changed; nothing is stored, so the site keeps following each visitor's own setting.

Known quirks:

- **question, open** (`block-options-dark-preview-new-iframe`, found batch 6 (theme JavaScript)): Preview in dark mode sets data-theme only on the documents present at the click; a canvas iframe made later (for example after switching device preview) lacks it while the switch stays on.

  Evidence: careers-industry/assets/js/block-options.js:100-105 - `apply` runs only from the toggle's onChange; nothing applies it again when the editor-canvas iframe is made again.
