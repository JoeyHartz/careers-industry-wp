# Review standards

Reviewers hold every change to these rules. Each one says what must be true, then the trigger that shows a change is in its scope. A rule a check could enforce belongs in a check instead.

- When a default's wording changes, every place that echoes the old words changes with it: code-drawn text beside it (counts, typed examples, empty lines), the end-to-end assertions, and the Learn site's quotes of it. Trigger: a changed default in `T()`, `TD()`, `TR()`, `ci_t()` or a `CI_*` default constant; grep the repo for the old words.
