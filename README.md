# Careers & Industry: WordPress theme + Core plugin

Industry Relations & Careers, School of Art & Design, University of Illinois Urbana-Champaign.

| Folder | What it is |
|---|---|
| `careers-industry/` | Block theme: design, page sections, header and footer. See its README. |
| `careers-industry-core/` | Plugin: Organizations, collections, jobs feed, Events (made and kept on the site, with a Site calendar to subscribe to), advising scheduler, inquiries, NetID accounts. See its README. |
| `dev/` | `checks.php`: pass/fail checks run by CI, with a small WordPress stand-in (`wp_shim.php`). Not shipped. |
| `docs/` | How to edit the site (`editing.md`) and how to work on the code (`developing.md`). |
| `tests/e2e/` | End-to-end tests in a real WordPress (Docker + Playwright). Required before every release. See its README. |

## Releasing an update

1. Make the changes.
2. Put the new version number in `VERSION`, e.g. `1.1.1`.
3. Push to `main`.

The **Release** GitHub Action then does the rest. It first runs the Checks workflow (PHP syntax on 8.0 and 8.3, `dev/checks.php`, the WordPress coding and security standards, and `npm audit`/`composer audit` for known vulnerabilities) and the end-to-end tests (`tests/e2e`: the theme and plugin in a real WordPress, including the security tests). The end-to-end tests aren't run again when the pull request's run already passed on exactly this code. If any fail, nothing is released:
- stamps that version into the theme and plugin, with `Tested up to` set to the newest WordPress the tests passed on (Dashboard › Updates shows it as the compatibility)
- checks the PHP
- builds the two zips
- publishes release `v1.1.1`

Pushes that don't change `VERSION` don't release or test anything: pull requests are tested as they're opened and updated.

The site sees the release within an hour. To see it right away, click **Dashboard › Updates › Check again**. Update with one click there, or turn on **Enable auto-updates** for the theme and plugin.

## Site setup

The repository is public, so the site reads its releases with no setup. Check the **Updates** line under "Is everything working?" on **Home**. It should say "Connected".

A GitHub token is optional. It's needed only if the repository is made private again. Without one, GitHub allows a server 60 checks an hour, and the site checks at most once an hour; on shared hosting, other sites on the same server count towards that limit, and Home then says it was reached. To add one:

1. Create a fine-grained token at github.com › Settings › Developer settings › Fine-grained tokens, with these settings:
   - **Repository access:** only `JoeyHartz/careers-industry-wp`
   - **Permissions:** Contents: *Read-only*
   - **Expiration:** up to a year, then repeat this step
2. Add it to `wp-config.php`, above "That's all, stop editing!":
   ```php
   define( 'CI_GITHUB_TOKEN', 'github_pat_…' );
   ```

## Code style

PHP follows the WordPress coding standards, set in `.phpcs.xml.dist`: the formatting rules, plus the security rules (output is escaped, input is sanitized, form handlers check a nonce, redirects stay on the site). The Checks workflow runs it on every pull request, and a release won't publish until it passes. A deliberate exception carries a `phpcs:ignore` comment saying why.

```bash
composer install
```

```bash
composer lint
```

`composer format` fixes what can be fixed automatically. `.git-blame-ignore-revs` lists the commit that reformatted everything, so `git blame` (and GitHub's blame view) skips it: run `git config blame.ignoreRevsFile .git-blame-ignore-revs` once.
