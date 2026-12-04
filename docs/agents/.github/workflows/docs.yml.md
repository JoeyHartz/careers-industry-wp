# .github/workflows/docs.yml

The Docs site workflow. Builds this Learn site and uploads it to Cloudflare Pages, live from main and as a preview for each pull request, but only after checking that Cloudflare Access makes visitors sign in.

This file is the workflow GitHub calls Docs site. It puts the Learn site you are reading online. It builds the site from `docs/site/` and uploads it to Cloudflare Pages, a service that hosts websites. Each push to `main` replaces the live site, and each pull request gets a preview at an address of its own.

Page: `/codebase/checking-and-shipping/github/workflows/docs/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/docs.mdx`)

Documented: 1. With facts: 1.

## `jobs.deploy`

- Id: `.github/workflows/docs.yml#jobs.deploy`
- Page: `/codebase/checking-and-shipping/github/workflows/docs/#fn-jobs-deploy` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/docs.mdx`)

Builds the Learn site and, when the Cloudflare secrets are set and Cloudflare Access guards every address, uploads it: to the live site for `main`, or to a preview for a pull request.

- Runs when:
  - workflow `on: push`: to `main`: the live site; a running deploy is never cancelled, but a waiting one is when a newer push queues behind it
  - workflow `on: pull_request`: a preview; skipped for a fork's pull request; a newer commit cancels the older run
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - env `CLOUDFLARE_API_TOKEN`: a repository secret; given only to the `Look for the Cloudflare secrets` step and the two deploy steps
  - env `CLOUDFLARE_ACCOUNT_ID`: a repository secret; given only to the `Look for the Cloudflare secrets` step and the two deploy steps
  - env `PAGES_HOST`: `careers-industry-learn.pages.dev`, set at the top of the file
  - env `HEAD_REF`: `github.head_ref`, the pull request's branch; passed as an environment variable, never pasted into the script
  - file `docs/site/package-lock.json`
- Writes:
  - other `step outputs present, alias`: `present` from the secrets check; `alias` (the preview's branch alias) from the Access check, on a pull request
  - file `docs/site/dist`: `npm run build`, after its `prebuild` (index, coverage report, theme and plugin zips)
  - other `Cloudflare Pages project careers-industry-learn`: branch `main` (the live site) on a push; the pull request's branch (a preview) on a pull request
- Sends:
  - http `https://<host>/ on each checked address`: `node scripts/access-gate.mjs`: each must redirect to a sign-in page on `cloudflareaccess.com`, or the job fails before any upload
  - http `Cloudflare Pages`: `npx wrangler pages deploy dist --project-name=careers-industry-learn`
  - log `Preview: https://<alias>.careers-industry-learn.pages.dev`: on the run's summary page, for a pull request
  - log `the Cloudflare secrets are not set`: a notice on the summary page and in the log; the job passes and deploys nothing
- Assumes:
  - Cloudflare Access already guards the live address, every `*.careers-industry-learn.pages.dev` address and each branch's preview address (docs/site/DEPLOY.md, step 4).
  - The preview alias Pages makes is the branch name lowercased, with each run of other characters turned into one dash and dashes trimmed from the ends; the step computes it that way and does not shorten it.
  - It does not check the site: the `docs` job of ci.yml does, on pull requests. A push to `main` deploys whatever builds.

Known quirks:

- **comment-mismatch, open** (`docs-deploy-pending-main-cancelled`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The concurrency comment says a deploy of main is never cancelled, but a main deploy that is waiting behind a running one is cancelled when a newer push queues.

  With `cancel-in-progress: false`, GitHub doesn't stop the running deploy, but it keeps only one pending run per concurrency group and cancels the older pending one when another is queued. So with three quick pushes to `main`, the middle one's deploy is cancelled. The newest push still deploys, so the live site ends up right; only the comment overstates. The docs.yml page says this.

  Evidence: .github/workflows/docs.yml:14 comment "a deploy of main is never cancelled"; :15 group `docs-${{ github.event_name }}-${{ github.event.pull_request.number || github.ref_name }}` is `docs-push-main` for every push; :16 `cancel-in-progress` false for pushes.
- **question, open** (`docs-preview-alias-length`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The preview alias is worked out from the branch name without any length limit; if Cloudflare Pages shortens long branch aliases, the Access check and the preview link in the summary name a different address from the one deployed.

  To confirm against Cloudflare's documentation: Pages has been documented to truncate branch aliases (to 28 characters). If so, a long branch name gives a wrong preview link, and the Access check tests an address no deploy uses (it would still pass if the Access application covers every `*.pages.dev` subdomain, so the gate isn't weakened, but the link is wrong).

  Evidence: .github/workflows/docs.yml:69 `ALIAS="$(printf '%s' "$HEAD_REF" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/-/g; s/^-+|-+$//g')"`, added to HOSTS at :71 and checked by `node scripts/access-gate.mjs` at :74, and used at :91 for the `Preview: https://${ALIAS}.${PAGES_HOST}` summary line.
