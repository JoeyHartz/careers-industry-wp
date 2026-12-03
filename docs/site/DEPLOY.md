# Putting the docs site online

This page is for the repository owner. You do not need to write code. You will click through the Cloudflare and GitHub websites once. After that, every change to the docs site goes online by itself.

What you end up with:

- The site lives at `https://careers-industry-learn.pages.dev` (step 1 explains what to do if Cloudflare gives you a different address).
- Each pull request gets its own preview address.
- Only people who sign in can see any of it: anyone with an `@illinois.edu` email, plus you.

You need a Cloudflare account (the free plan is enough) and admin access to the GitHub repository.

## 1. Create the Pages project

1. Sign in at `dash.cloudflare.com`.
2. In the left menu, click **Workers & Pages**.
3. Click **Create**, then the **Pages** tab, then **Upload your static files** (this is called Direct Upload).
4. For the project name, type exactly `careers-industry-learn`.
5. Click **Create project**. Cloudflare shows the project's address, ending in `.pages.dev`. Copy it. It should be `careers-industry-learn.pages.dev`; if that name was already taken, Cloudflare adds letters or numbers to it. If yours differs, use your address everywhere this page says `careers-industry-learn.pages.dev`, and ask the developer to update `site` in `docs/site/astro.config.mjs` and `PAGES_HOST` in `.github/workflows/docs.yml`.
   Next, Cloudflare asks for files to upload. Skip that: GitHub does the uploading from now on. If the page insists on a file, drag in any small empty folder, and click **Deploy site**.

## 2. Make an API token

GitHub needs a key to upload for you.

1. Click your profile picture (top right), then **My Profile**, then **API Tokens** in the left menu.
2. Click **Create Token**, then **Create Custom Token** (click **Get started**).
3. Name it `careers-industry-learn deploy`.
4. Under **Permissions**, pick **Account**, then **Cloudflare Pages**, then **Edit**.
5. Under **Account Resources**, choose your account.
6. Click **Continue to summary**, then **Create Token**.
7. Copy the token now. Cloudflare shows it only once.

## 3. Find your Account ID

1. Go back to **Workers & Pages** in the Cloudflare dashboard.
2. Copy the **Account ID** shown on the right side of the page.

## 4. Lock the site so only the right people get in

Do this step before step 5. Nothing may be uploaded until the Access application below is saved: the site is private, and it offers the theme and plugin zips for download. The workflow checks this itself and refuses to upload while the site answers without asking visitors to sign in, but do the steps in this order anyway.

1. In Cloudflare, click **Zero Trust** in the left menu. The first time, it asks you to pick a team name and the free plan. Cloudflare asks for a payment method even for the free plan.
2. Click **Access controls**, then **Applications**, then **Add an application**, then **Self-hosted**.
3. Name it `Learn site`.
4. Under **Public hostname**, add two entries:
   - `careers-industry-learn.pages.dev` (the live site; use your own address from step 1 if it differs)
   - `*.careers-industry-learn.pages.dev` (the previews; the same address with `*.` in front). Every upload, including the live one, also gets an address of its own under this one, so leave neither entry out.
5. Add a policy. Name it `Illinois and owner`, with action **Allow**.
6. Under **Include**, add a rule: **Emails ending in**, with the value `@illinois.edu`.
7. Add a second Include rule: **Emails**, with your own email address. Type it here in the dashboard only. Do not put it in the repository.
8. Under **Login methods**, turn on **One-time PIN** (and turn off the other methods unless you use them).
9. Click **Save**.
10. Check it before going on: open a private (incognito) window and go to `https://careers-industry-learn.pages.dev`. You should see a Cloudflare sign-in page asking for your email. Nothing has been uploaded yet, but Access answers before the site does, so the sign-in page shows already.

## 5. Add the two secrets in GitHub

1. Open the repository on GitHub and click **Settings**.
2. In the left menu, click **Secrets and variables**, then **Actions**.
3. Click **New repository secret**. Name: `CLOUDFLARE_API_TOKEN`. Secret: paste the token from step 2. Click **Add secret**.
4. Click **New repository secret** again. Name: `CLOUDFLARE_ACCOUNT_ID`. Secret: paste the Account ID from step 3. Click **Add secret**.

Until both secrets exist, the "Docs site" workflow still runs and shows a green check, but it skips the upload and says so in its summary.

Once they exist, every run first asks the live address, an address under `*.careers-industry-learn.pages.dev`, and (for a pull request) the preview's address for their home page. Each must answer by sending the visitor to a `cloudflareaccess.com` sign-in page. If any answers with the site, "not found", or not at all, the run stops with a red cross before uploading anything ("Check Cloudflare Access guards the site"). That works on the very first run as well: Access answers before the site exists.

## 6. Try it

1. In GitHub, open the **Actions** tab, pick the **Docs site** workflow, and look at the latest run on `main`. A green check with "Deploy the live site" means it uploaded. If the run is older than step 5, push a small change to `main` to run it again.
2. Open a private (incognito) window and go to `https://careers-industry-learn.pages.dev`.
3. You should see a Cloudflare sign-in page asking for your email, not the site. Enter an allowed email, then the six-digit code Cloudflare sends you. The site should open.

If you see the site without signing in, step 4 did not save. Go back and check that both hostnames are listed.

## If something goes wrong

- **The workflow says the secrets are not set.** Redo step 5, and check the two names are spelled exactly as shown.
- **The upload fails with "authentication error".** The token is wrong or lacks **Cloudflare Pages: Edit**. Make a new one (step 2) and replace the secret.
- **"Check Cloudflare Access guards the site" fails with "Not deploying".** Its log names each address and what it answered. Finish step 4 (both hostnames, then **Save**), then run the workflow again. Nothing was uploaded.
- **A pull request from someone outside the repository has no preview.** That is on purpose: their changes never get your secrets.
