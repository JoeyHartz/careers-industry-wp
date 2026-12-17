# tests/e2e/specs/59-profile-photos.spec.js

The profile photo spec. Students, faculty and partners add and remove a photo that shows on their own account page and header button, nobody else can open it, and an account waiting for approval can't add one.

Every Approved account can add one photo from its Profile tab. The photo shows at the top of the person's own account page and on the header's account button, in place of the round badge with their initials. Only that person sees either. An alum's photo is also the one on their Public Alumni Profile, which other specs check. This file's three end-to-end tests check a student, a faculty member and a partner can add and remove a photo, that a student's photo opens for nobody else, and that an account still waiting for approval is refused.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photosspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photos.spec.mdx`)

Documented: 3. With facts: 3.

## `upload`

- Id: `tests/e2e/specs/59-profile-photos.spec.js#upload`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photosspec/#fn-upload` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photos.spec.mdx`)

Uploads the test picture from the Profile tab's Upload photo button, and waits until the photo is saved and shown.

- Runs when:
  - test `tests/e2e/specs/59-profile-photos.spec.js`: the first two tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/me/photo`: from the account page's file box

## `remove`

- Id: `tests/e2e/specs/59-profile-photos.spec.js#remove`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photosspec/#fn-remove` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photos.spec.mdx`)

Presses Remove on the Your photo section, accepts the question it asks, and waits until the photo is gone.

- Runs when:
  - test `tests/e2e/specs/59-profile-photos.spec.js`: the first two tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/me/photo`: with `remove`, from the account page's Remove button

## `pend`

- Id: `tests/e2e/specs/59-profile-photos.spec.js#pend`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photosspec/#fn-pend` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/59-profile-photos.spec.mdx`)

Puts `employer5` back to waiting for approval, or approves it again, through the test site's `pending-account` route.

- Runs when:
  - test `tests/e2e/specs/59-profile-photos.spec.js`: an account waiting for approval can’t add a photo
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/pending-account`
