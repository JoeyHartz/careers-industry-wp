# Copy revision: progress

Brief: docs/superpowers/specs/2026-12-06-copy-revision-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Foundation

- Date: 2026-12-08
- Pull request: #64
- Status: DONE

### Shipped

- The voice check: `ci_voice_problems()` in `dev/voice.php` flags the rules `staff`, `tba`, `tick`, `emdash`, `accent`, `caps`, `time`, `phone`, `thanks` and `dorm`. `php dev/checks.php` fails on a problem not in `dev/voice-baseline.json`, and on a baseline entry that's already fixed. The `accent` rule also reads Event pages' `hostH` and the Portfolio guide examples' stage titles.
- Headings without the italic accent: saved heading, headline and eyebrow values drop `<i>` and `<em>` when saved, drawn or converted (`ci_text_unitalic` in PHP, `T()` in `site.js`). CSS draws any left upright. The hero keeps its swash. The block style is now labelled "Orange accent".
- The one-time copy migration: `inc/copy-migration.php`, `tools/copy-migration.js` and `inc/copy-migration.json` (`npm run copy-map`), from the snapshot `tools/data/site-text-before-copy-2026-12.json`. It changes saved section text equal to the old default, guide steps (Resume steps paired by name), long unique strings in converted pages, and the `ci_site_text` option. It runs on `init` only for a map marked final by the `CI_COPY_FINAL` constant; until then, and after a site has migrated, a request returns before reading the map. CI checks the map is current. End-to-end spec `40-copy-migration` is in shard 1.
- The voice guide on the Learn site at `/contributing/voice/`, "Writing for visitors", built from `docs/voice.md`.

### Rulings

- Ruling: phase 1 ran on the earlier superpowers plan, before this brief; its own rulings are in pull request #64 — recorded here so later phases find them — none.

### Parked or left over

- Two italic headings the voice check can't see: `careers-industry/inc/expo-pages.php` (two `<em>` headings) goes to Phase 4; `CI_STEP_DEFAULT['h']` in `careers-industry/inc/sections.php` goes to Phase 2.
- Converted pages keep the old text where a new default only adds to it, since replacing it wouldn't be idempotent. Phase 6 reports how many such pairs it skipped.

### For the next phase

- When Resume guide steps are renamed or reordered, check the committed `steps` pairing in `tools/copy-migration.js`. If several steps change at once in a list that stays the same length, they can pair by place, wrongly; `STEP_MATCH` corrects that.
- `docs/developing.md` has a "Copy migration (1.55.0)" heading. Phase 6 sets it to the version it ships.
- Each phase now releases as a patch through ship (brief Decision 9). The earlier plan's "don't change VERSION" no longer applies.
- `15-convert`'s "converting every page" test once failed on the contact heading offset, before and after phase 1's changes, then passed. Treat one failure there as possibly unrelated, and check the base before blaming the change.
