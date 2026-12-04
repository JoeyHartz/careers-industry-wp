# tools/site-text.js

The tool that reads every default piece of wording out of the theme's code and writes the list of them, careers-industry/inc/site-text.json, or checks that the saved list is current.

The site's default wording lives in the theme's code, next to the code that shows it: `T('Group|Label', 'Default text')` in the JavaScript, `ci_t( 'Group|Label', 'Default text' )` in the PHP. Staff can change most of it in the block editor. For that, the server needs one list of every piece of wording, its key and its default.

Page: `/codebase/checking-and-shipping/tools/site-text/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Documented: 5. With facts: 5.

## `exprEnd`

- Id: `tools/site-text.js#exprEnd`
- Page: `/codebase/checking-and-shipping/tools/site-text/#fn-exprEnd` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Finds where one argument of a call ends in the code's text: at the next comma or closing bracket that isn't inside quotes or inner brackets.

- Runs when:
  - call `tools/site-text.js`: the top-level loop over `T(`, `TD(` and `TR(` calls, once per argument
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `i` is the first character of an argument inside a call.
  - No comment, regular expression literal or `${…}` inside a template literal holds an unmatched quote or bracket: it skips only quoted strings (with `\` escapes) and counts `(`, `[` and `{`.
  - Throws `Unclosed call` when the text ends first.

## `evalLit`

- Id: `tools/site-text.js#evalLit`
- Page: `/codebase/checking-and-shipping/tools/site-text/#fn-evalLit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Turns a piece of code's text, like `'Default text'` or `['a', 'b']`, into the value it stands for, or stops the tool with a clear error if it is anything more than a plain value.

- Runs when:
  - call `tools/site-text.js`: for each key, default and label list, each `SECTION` title, and `SEC_KEYS`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The text comes from the repository's own files: it is run as code with `Function('"use strict";return (' + src + ');')()`.
  - Anything that throws (a name that doesn't exist, a syntax error) is reported as `<where>: not a plain value: <first 80 characters>`.

## `add`

- Id: `tools/site-text.js#add`
- Page: `/codebase/checking-and-shipping/tools/site-text/#fn-add` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Adds one piece of wording to the list, after checking its key, or skips it if the same key and default are already there.

- Runs when:
  - call `tools/site-text.js`: for each `T`/`TD`/`TR` call in the JavaScript and each `ci_t` in the PHP
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `seen`: a `Map` of each key added so far to its default
- Writes:
  - global `seen`
  - global `fields`: appends `{ k, d }`, with `m` when labels are given
- Assumes:
  - A key must match `Group|Label` (`/^[^|]+\|.+$/`), or it throws.
  - A repeated key is skipped when its default is the same (compared as JSON text) and throws when it differs.

## `lines`

- Id: `tools/site-text.js#lines`
- Page: `/codebase/checking-and-shipping/tools/site-text/#fn-lines` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Counts the line breaks in some text, so the tool knows how many lines of `site.js` come before each piece it reads.

- Runs when:
  - call `tools/site-text.js`: twice, for the line offsets of the two later pieces of `site.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Counts `\n` characters.

## `unq`

- Id: `tools/site-text.js#unq`
- Page: `/codebase/checking-and-shipping/tools/site-text/#fn-unq` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/site-text.mdx`)

Takes the escaping out of PHP text in single quotes: `\'` becomes `'` and `\\` becomes `\`.

- Runs when:
  - call `tools/site-text.js`: for the key and default of each `ci_t( '…', '…' )` match in `PHP`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Undoes only `\'` and `\\`, the escapes of a PHP single-quoted string.
