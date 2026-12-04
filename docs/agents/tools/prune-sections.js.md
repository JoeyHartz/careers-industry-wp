# tools/prune-sections.js

The tool that finds variables a section's drawing function sets up but never uses, in site.js and the section files, and removes them, or with --check fails if any are left.

Each section of the site's pages is drawn by a function handed to `SECTION('page.id', 'Title', function () { … })`, in `site.js` or one of the section files. This page calls such a function a renderer. A renderer builds its HTML in variables, then hands back the result.

Page: `/codebase/checking-and-shipping/tools/prune-sections/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Documented: 11. With facts: 11.

## `root`

- Id: `tools/prune-sections.js#root`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-root` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Finds the variable a write lands on: `x` for `x`, for `x[k]` and for `x.a.b`.

- Called by:
  - `tools/prune-sections.js#writes`
- Assumes:
  - PURE. Follows `.object` through member expressions; `null` when the innermost part isn't an `Identifier`.

## `writes`

- Id: `tools/prune-sections.js#writes`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-writes` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Says whether a part of the syntax tree is a write to a given variable: an assignment or `++`/`--` whose target is the variable or something inside it.

- Calls:
  - `tools/prune-sections.js#root`
- Called by:
  - `tools/prune-sections.js#onlyWrites`
  - `tools/prune-sections.js#reads`
- Assumes:
  - PURE. Only `AssignmentExpression` (any operator) and `UpdateExpression` count as writes.

## `effects`

- Id: `tools/prune-sections.js#effects`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-effects` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Says whether an expression could do more than work out a value: it calls a function not in `PURE`, makes something with `new`, or writes any variable.

- Called by:
  - `tools/prune-sections.js#onlyWrites`
  - `tools/prune-sections.js#removable`
- Reads:
  - global `PURE`: the set of call names that don't count as effects
- Assumes:
  - PURE. A call counts as pure by its last name alone (`esc`, `A.esc`, `list.map`), whatever it is called on and whatever function it is handed.
  - Walks into nested functions too, so a function expression containing a call counts as an effect.

## `reads`

- Id: `tools/prune-sections.js#reads`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-reads` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Counts how many times a renderer's body reads a variable, leaving out property names, object keys, the declaration itself and every use inside a write to that variable.

- Calls:
  - `tools/prune-sections.js#writes`
- Called by:
  - `tools/prune-sections.js#removable`
- Assumes:
  - PURE. No scope analysis: every `Identifier` with the name counts, including one that belongs to an inner function's own variable of the same name.
  - A use anywhere inside a write to the name (target or value) is not a read.
  - Its checks for a property name after a dot and for an object key never skip anything: acorn-walk never visits those names, so they are never counted in the first place.

Known quirks:

- **dead-code, open** (`prune-reads-property-checks-never-run`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `reads` checks for a property name after a dot and for an object key, but acorn-walk never visits either, so those two checks never skip anything.

  acorn-walk 8.3.5's base visitor walks a `MemberExpression`'s `property` only when it is computed (`x[k]`), and a `Property`/`MethodDefinition`'s `key` only when it is computed. So in `walk.fullAncestor`, the `Identifier` in `a.x` or in `{ x: 1 }` is never handed to the callback, and the two `return`s meant for them never fire. For a shorthand `{ x }`, acorn stores a copy of the key as the value; the walker visits that copy, `p.key === x` is false, and it counts as a read, which is correct. The outcome matches the top comment ("a property named x is not x"), but it comes from acorn-walk, not from these lines. For the same reason `mentions` doesn't count property names either. Verified by running acorn 8.18.0 and acorn-walk 8.3.5 on `a.x; o={x:1}; q={x}; class C{x(){}}`: only `a`, `o`, `q`, the shorthand value `x` and `C` were visited.

  Evidence: tools/prune-sections.js:62-63; acorn-walk `base.MemberExpression` and `base.Property` (computed-only key/property visits).

## `onlyWrites`

- Id: `tools/prune-sections.js#onlyWrites`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-onlyWrites` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Says whether a statement does nothing but write a given variable, so removing the statement removes nothing else.

- Calls:
  - `tools/prune-sections.js#onlyWrites`
  - `tools/prune-sections.js#writes`
  - `tools/prune-sections.js#effects`
- Called by:
  - `tools/prune-sections.js#onlyWrites`
  - `tools/prune-sections.js#removable`
- Assumes:
  - PURE. Accepts only blocks, `if` without `else`, plain writes and a one-callback `forEach` whose block body only writes the name.

## `mentions`

- Id: `tools/prune-sections.js#mentions`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-mentions` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Says whether a name appears anywhere in a part of the syntax tree.

- Called by:
  - `tools/prune-sections.js#writesOf`
- Assumes:
  - PURE. Any `Identifier` with the name that acorn-walk visits counts. acorn-walk never visits a non-computed property name (`a.x`) or object key (`{ x: 1 }`), so those don't count; a shorthand `{ x }` does.

## `writesOf`

- Id: `tools/prune-sections.js#writesOf`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-writesOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Lists the statements directly in a renderer's body, other than the variable's own declaration, that mention the variable.

- Calls:
  - `tools/prune-sections.js#mentions`
- Called by:
  - `tools/prune-sections.js#prune`
  - `tools/prune-sections.js#removable`
- Assumes:
  - PURE. Looks only at statements directly in the body; a mention nested deeper is part of its enclosing top-level statement.

## `removable`

- Id: `tools/prune-sections.js#removable`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-removable` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Decides whether one declared variable can go: nothing reads it, its starting value has no effect, and every other statement that mentions it only writes it.

- Calls:
  - `tools/prune-sections.js#effects`
  - `tools/prune-sections.js#reads`
  - `tools/prune-sections.js#writesOf`
  - `tools/prune-sections.js#onlyWrites`
- Called by:
  - `tools/prune-sections.js#prune`
- Assumes:
  - PURE. `d.id` is an `Identifier` (the caller checks).

## `prune`

- Id: `tools/prune-sections.js#prune`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-prune` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Takes one file's text and hands back that text with its renderers' unused variables removed, the list of what it removed, and how many renderers it found.

- Runs when:
  - call `tools/prune-sections.js`: once per file in `FILES`, in write mode and with `--check`
  - cli `node tools/prune-sections.js`: add `--check` to change nothing; the Checks workflow's `site` job runs it so
- Calls:
  - `tools/prune-sections.js#removable`
  - `tools/prune-sections.js#writesOf`
  - `tools/prune-sections.js#prune.line`
- Called by:
  - `tools/prune-sections.js#selfTest`
- Assumes:
  - PURE: hands back the new text, the removal list and the renderer count; the caller saves the file.
  - A renderer is a `SECTION(…)` call whose third argument is a `function` expression (not an arrow function).
  - Any `VariableDeclaration` directly in the renderer's body is considered, whatever its kind (`var`, `let` or `const`).
  - Stops after 10 passes even if more could be removed.

Known quirks:

- **comment-mismatch, open** (`prune-touches-let-and-const`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The top comment says only `var` declarations directly in a renderer's body are touched. `prune` actually considers every `VariableDeclaration` there, including `let` and `const`.

  `prune` skips a statement only when `st.type !== 'VariableDeclaration'`, which is true for `var`, `let` and `const` alike. When it rewrites a partly kept declaration, it keeps the original keyword (`st.kind`). Nothing in it checks `st.kind === 'var'`. Today the renderers use `var`, so the outcome is the same. But a renderer that uses `let`/`const` would be pruned even though the comment says it would not be.

  Evidence: tools/prune-sections.js:11 (comment: "Only `var` declarations directly in a renderer's body are touched"), :113 (`if (st.type !== 'VariableDeclaration') continue;`), :120 (`st.kind + ' ' + kept…`).

## `prune.line`

- Id: `tools/prune-sections.js#prune.line`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-prune-line` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Makes a cut that removes a whole statement, with the spaces before it and the line break after it, so no blank line is left.

- Called by:
  - `tools/prune-sections.js#prune`
- Assumes:
  - PURE. Reads the enclosing `src`; widens the cut over spaces and tabs before the statement and one `\n` after it.

## `selfTest`

- Id: `tools/prune-sections.js#selfTest`
- Page: `/codebase/checking-and-shipping/tools/prune-sections/#fn-selfTest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/prune-sections.mdx`)

Runs the tool on a made-up renderer with one case of each rule, and stops it if the variables removed aren't exactly `d`, `f`, `h` and `s`.

- Runs when:
  - call `tools/prune-sections.js`: before the real files, only with `--check`
  - cli `node tools/prune-sections.js --check`
- Calls:
  - `tools/prune-sections.js#prune`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `SELF_TEST`: the made-up renderer
- Sends:
  - log `prune-sections.js self-test: removed <names>, expected d,f,h,s`: to standard error, then `process.exit(1)`
