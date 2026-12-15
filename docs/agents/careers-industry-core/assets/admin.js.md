# careers-industry-core/assets/admin.js

The plugin's one script for staff screens. It runs the image picker, the question editor of the survey screens, the search box of the Expo's check-in, the count on the Send button of Return Invitations, and the Show Role Titles button of Site Content › Pathways.

Most Careers & Industry staff screens work without any JavaScript: a form is sent, the server does the work, and the screen comes back. This file adds the few things that are easier in the browser. It has five independent parts, and each one looks for its own elements and does nothing on a screen without them:

Page: `/codebase/careers-industry-core/assets/admin-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Documented: 6. With facts: 6.

## `rows`

- Id: `careers-industry-core/assets/admin.js#rows`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-rows` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Gives the question editor's rows, in order, as a plain list.

- Runs when:
  - page-load `a staff screen with a survey question editor`: once, through the start-up code
- Called by:
  - `careers-industry-core/assets/admin.js#edges`
- Reads:
  - dom `[data-cic-sv-list] children`

## `sync`

- Id: `careers-industry-core/assets/admin.js#sync`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-sync` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Shows a question's box of choices only when its kind is "choice".

- Runs when:
  - page-load `a staff screen with a survey question editor`: for every row
  - js-event `change in [data-cic-survey]`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-sv="type"]`
- Writes:
  - dom `.cic-sv__opts hidden`

## `names`

- Id: `careers-industry-core/assets/admin.js#names`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-names` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Gives a question's Move up, Move down and Delete buttons names that say which question they act on, like "Delete: How prepared was the student?".

- Runs when:
  - js-event `input in a [data-sv="label"] field`
- Called by:
  - `careers-industry-core/assets/admin.js#edges`
- Reads:
  - dom `[data-sv="label"] value`
- Writes:
  - dom `aria-label of [data-cic-sv-up], [data-cic-sv-down], [data-cic-sv-del]`

## `edges`

- Id: `careers-industry-core/assets/admin.js#edges`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-edges` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Updates every row's buttons after the list changes: names them, and turns off Move up on the first question and Move down on the last.

- Runs when:
  - page-load `a staff screen with a survey question editor`
  - js-event `click on Add question, Delete, Move up or Move down`
  - js-event `dragend in [data-cic-sv-list]`
- Calls:
  - `careers-industry-core/assets/admin.js#rows`
  - `careers-industry-core/assets/admin.js#names`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `disabled of [data-cic-sv-up] and [data-cic-sv-down]`

## `run`

- Id: `careers-industry-core/assets/admin.js#run`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-run` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Filters the Expo's check-in list as staff type: it hides every row that doesn't hold the words, and copies the words into each row's form so the search is kept after a check-in.

- Runs when:
  - page-load `Expo check-in (#expo-find)`
  - js-event `input in #expo-find`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-find value`
  - dom `tr[data-find]`
- Writes:
  - dom `tr[data-find] hidden`
  - dom `input[name="q"] value`

## `count`

- Id: `careers-industry-core/assets/admin.js#count`
- Page: `/codebase/careers-industry-core/assets/admin-js/#fn-count` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/admin-js.mdx`)

Writes how many people are ticked on the Return Invitations Send button, like "Send 3 Return Invitations", and turns the button off when none are.

- Runs when:
  - page-load `Expo Return Invitations (#expo-returns-form)`
  - js-event `change in #expo-returns-form`
  - js-event `click on [data-cic-ret-all]`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `input[name="u[]"]:checked`
- Writes:
  - dom `[data-cic-ret-send] text and disabled`
