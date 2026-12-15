# tests/e2e/specs/06-admin.spec.js

The admin screens spec. Every staff screen in the dashboard, and every tab on its tabbed screens, opens without an error; the menus come one per job, in order; the open tab's menu item is highlighted; and every old address opens its new place.

Staff do most of their work in the dashboard, on screens the plugin and theme add. This file's six end-to-end tests open those screens as the Administrator. The first three check that each screen and each tab draws: they catch a screen that crashes, or one that WordPress refuses to show. The last three check the menus themselves: their names and order, which item is highlighted, and that every old address leads to the screen's new place.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/06-adminspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/06-admin.spec.mdx`)

Documented: 2. With facts: 2.

## `sub`

- Id: `tests/e2e/specs/06-admin.spec.js#sub`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/06-adminspec/#fn-sub` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/06-admin.spec.mdx`)

Reads the names of one menu's items, without their badge numbers.

- Runs when:
  - test `tests/e2e/specs/06-admin.spec.js`: the menus test, once per menu checked
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#<id> .wp-submenu a`: the menu items' text, a badge number at the end taken off

## `current`

- Id: `tests/e2e/specs/06-admin.spec.js#current`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/06-adminspec/#fn-current` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/06-admin.spec.mdx`)

Finds the highlighted item of the open menu.

- Runs when:
  - test `tests/e2e/specs/06-admin.spec.js`: the current-item test, after each screen opens
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#adminmenu li.wp-has-current-submenu .wp-submenu li.current a`
