# dev/voice.php

The voice check. It reads every wording default and lists the ones that break the site's voice guide, so dev/checks.php can fail a new problem.

`docs/voice.md` says how the site's words should read: no "Careers staff", no `[TBA]`, no "tick", no em-dashes, no italic accent words in headings, sentence case instead of all capitals, times like "10 a.m.", phone numbers like "123-456-7890", and so on. This file turns those rules into code. `ci_voice_problems` takes the wording fields from `site-text.json` and says which rules each default breaks.

Page: `/codebase/checking-and-shipping/dev/voice/` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Documented: 4. With facts: 4.

## `ci_voice_texts`

- Id: `dev/voice.php#ci_voice_texts`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_texts` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Collects every piece of text inside a default, whether the default is a string, a list or nested lists, in order.

- Called by:
  - `dev/voice.php#ci_voice_problems`
- Assumes:
  - PURE. An object's keys are not read, only its values.

## `ci_voice_step_heads`

- Id: `dev/voice.php#ci_voice_step_heads`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_step_heads` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Collects the `h` (heading) of every guide step inside a default, at any depth.

- Called by:
  - `dev/voice.php#ci_voice_problems`
- Assumes:
  - PURE. Any string under a key `h`, at any depth, counts as a guide step's heading.

## `ci_voice_struct_heads`

- Id: `dev/voice.php#ci_voice_struct_heads`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_struct_heads` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Collects the headings kept inside two kinds of structured default whose labels don't say "Heading": an Event page's Get involved heading and each stage title of a portfolio example.

- Called by:
  - `dev/voice.php#ci_voice_problems`
- Assumes:
  - PURE.
  - Reads `hostH` only in `Event pages|…` defaults and the third item of each `stages` entry only in `Portfolio guide|… example` defaults; any other field gives `[]`.

## `ci_voice_problems`

- Id: `dev/voice.php#ci_voice_problems`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_problems` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Says which voice rules each wording field breaks, as a list of keys, each with the names of the rules it breaks.

- Runs when:
  - test `dev/checks.php`: the `voice` checks, and once over every field of `site-text.json` against `dev/voice-baseline.json`
- Calls:
  - `dev/voice.php#ci_voice_texts`
  - `dev/voice.php#ci_voice_step_heads`
  - `dev/voice.php#ci_voice_struct_heads`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_VOICE_STAFF_GROUPS`
- Assumes:
  - PURE. Reads only the defaults it is given, never saved wording.
  - `accent` is `<i>` in a field whose label names a heading, headline or eyebrow, or in a heading inside the default (a guide step's `h`, an Event page's `hostH`, a portfolio example's stage title); italics elsewhere are fine.
