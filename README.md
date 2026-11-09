# Careers & Industry: WordPress theme + Core plugin

Industry Relations & Careers, School of Art & Design, University of Illinois Urbana-Champaign.

| Folder | What it is |
|---|---|
| `careers-industry/` | Block theme: design, page sections, header and footer. See its README. |
| `careers-industry-core/` | Plugin: collections, jobs feed, events calendar, advising scheduler, inquiries. See its README. |
| `dev/` | Local test harness (a WordPress stand-in, mock data, browser checks). Not shipped. |

## Releasing an update

1. Commit the changes to `main`.
2. Tag a new version and push the tag:
   ```
   git tag v1.1.1
   git push origin v1.1.1
   ```

The **Release** GitHub Action then does the rest:
- stamps the version into the theme and plugin
- checks the PHP
- builds the two zips
- publishes a GitHub release

The site sees the release within an hour. To see it right away, click **Dashboard › Updates › Check again**. Update with one click there, or turn on **Enable auto-updates** for the theme and plugin.

## One-time site setup

The site needs read access to this private repository.

1. Create a fine-grained token at github.com › Settings › Developer settings › Fine-grained tokens, with these settings:
   - **Repository access:** only `JoeyHartz/careers-industry-wp`
   - **Permissions:** Contents: *Read-only*
   - **Expiration:** up to a year, then repeat this step
2. Add it to `wp-config.php`, above "That's all, stop editing!":
   ```php
   define( 'CI_GITHUB_TOKEN', 'github_pat_…' );
   ```
3. Check **Careers & Industry › Overview › Updates**. It should say "Connected".
