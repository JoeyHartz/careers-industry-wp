# Review standards

Reviewers hold every change to these rules. Each one says what must be true, then the trigger that shows a change is in its scope. A rule a check could enforce belongs in a check instead.

- When a default's wording changes, every place that echoes the old words changes with it: code-drawn text beside it (counts, typed examples, empty lines), the end-to-end assertions, and the Learn site's quotes of it. Trigger: a changed default in `T()`, `TD()`, `TR()`, `ci_t()` or a `CI_*` default constant; grep the repo for the old words.
- A new element in a page head or section is spaced and styled on both the drawn page (`site.css`) and the converted page (`blocks.css`), next to the elements it follows. Trigger: new markup in a section's draw function or in a `ci_conv_*` converter.
- A new test or check is described where its file is documented: a new `test()` in a spec gets its numbered item under "The tests" on the spec's Codebase page, and a new check call in `dev/checks.php` gets its paragraph on the checks page, each saying what the test presses or reads and what it expects, in the code's own names. The docs coverage check tracks functions, not tests, so only a reader sees this. Trigger: a new `test(` in `tests/e2e/specs/` or a new check call in `dev/checks.php`.
