# dev/voice.php

The voice check. It reads every wording default and lists the ones that break the site's voice guide, so dev/checks.php can fail a new problem.

`docs/voice.md` says how the site's words should read: no "Careers staff", no `[TBA]`, no "tick", no em-dashes, no italic accent words in headings, sentence case instead of all capitals, times like "10 a.m.", phone numbers like "123-456-7890", and so on. This file turns those rules into code. `ci_voice_problems` takes the wording fields from `site-text.json` and says which rules each default breaks.

Page: `/codebase/checking-and-shipping/dev/voice/` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Documented: 3. With facts: 0.

## `ci_voice_texts`

- Id: `dev/voice.php#ci_voice_texts`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_texts` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Collects every piece of text inside a default, whether the default is a string, a list or nested lists, in order.

- Facts: none recorded yet.

## `ci_voice_step_heads`

- Id: `dev/voice.php#ci_voice_step_heads`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_step_heads` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Collects the `h` (heading) of every guide step inside a default, at any depth.

- Facts: none recorded yet.

## `ci_voice_problems`

- Id: `dev/voice.php#ci_voice_problems`
- Page: `/codebase/checking-and-shipping/dev/voice/#fn-ci_voice_problems` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/voice.mdx`)

Says which voice rules each wording field breaks, as a list of keys, each with the names of the rules it breaks.

- Facts: none recorded yet.
