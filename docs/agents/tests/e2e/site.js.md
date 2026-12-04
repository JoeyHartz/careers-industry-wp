# tests/e2e/site.js

Which test site an end-to-end run uses, and where its results go. It turns the E2E_PORT and E2E_URL settings into an address and two folders.

Usually there is one test site, at `http://localhost:8888`. Sometimes there are two or more on one computer, so that several shards of the suite can run side by side. Each site then needs its own address, and each run its own folders for results, or the runs would overwrite each other's.

Page: `/codebase/checking-and-shipping/tests/e2e/site/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/site.mdx`)

Documented: 0. With facts: 0.
