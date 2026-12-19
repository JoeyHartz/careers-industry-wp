# careers-industry/assets/js/account.js

The third part of account.js. Loading the account, choosing what to draw for each kind of account, the tab row and its counts, drawing one tab, and refreshing quietly when someone comes back to the page.

Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Documented: 130. With facts: 130.

## `tabsFor`

- Id: `careers-industry/assets/js/account.js#tabsFor`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-tabsFor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Decides which tabs a person sees, in order, as `[hash, label]` pairs.

- Runs when:
  - js-event `hashchange`: to check the tab in the address is one of the person's
- Calls:
  - `careers-industry/assets/js/account.js#tabsFor2`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.tabs`
  - global `D.can`

Known quirks:

- **dead-code, open** (`account-fallback-tab-lists-unused-and-drifted`, found batch 6 (theme JavaScript)): The fallback tab lists in tabsFor and tabsFor2 run only when D.tabs is empty, which cic_me_data never sends for a signed-in account. They have also drifted from cic_account_tabs: the student fallback has no Portfolio reviews tab, and tabsFor2 adds Portfolio reviews for booked sessions without the approved-Reviewer check.

  Evidence: careers-industry/assets/js/account.js:105-109 and 1070-1085. careers-industry-core/inc/accounts/rest.php:13-91 (cic_account_tabs) and rest.php:109 (`'tabs' => array_map(..., cic_account_tabs( $uid ))`, empty only when the user can't be found).

## `tabFromHash`

- Id: `careers-industry/assets/js/account.js#tabFromHash`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-tabFromHash` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Reads which tab to open from the part of the address after `#`. A link to one application, `#app-<id>`, opens Applications and remembers which one.

- Runs when:
  - js-event `hashchange`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - request `location.hash`
- Writes:
  - global `FOCUS_APP`: for `#app-<id>`

## `loadAccount`

- Id: `careers-industry/assets/js/account.js#loadAccount`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-loadAccount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Starts Your Account: sends someone signed out to Sign In, and otherwise asks the server for the account and draws it.

- Runs when:
  - js-event `click on [data-ac]`
  - page-load `Your Account`: the file's last line, by the `#view` element's `data-view`
- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#toast`
  - `careers-industry/assets/js/account.js#renderAccount`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.me`
  - global `CI.acct.signin`
  - request `m`
  - global `MSGS`
- Writes:
  - global `D`: with empty saved keys dropped
  - dom `#view`
- Sends:
  - redirect `Sign In`: `location.replace`, with `?to=` this page, when nobody is signed in
  - http `GET /ci/v1/me`

## `renderAccount`

- Id: `careers-industry/assets/js/account.js#renderAccount`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-renderAccount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Draws the whole account page: whichever step a new or blocked account is at, or the heading, the person's name and photo or badge, the tab row, and the open tab.

- Runs when:
  - js-event `visibilitychange (coming back)`
  - js-event `click on [data-ac]`
  - js-event `submit on ac- forms`
  - js-event `change on [data-ax-photo]`: after the photo is saved
  - js-event `click on [data-ax]`: `photo-del`, after the photo is removed
- Calls:
  - `careers-industry/assets/js/account.js#renderBlocked`
  - `careers-industry/assets/js/account.js#renderWaiting`
  - `careers-industry/assets/js/account.js#renderSetup`
  - `careers-industry/assets/js/account.js#ciAskNow`
  - `careers-industry/assets/js/account.js#renderInterestsAsk`
  - `careers-industry/assets/js/account.js#renderAgree`
  - `careers-industry/assets/js/account.js#tabsFor`
  - `careers-industry/assets/js/account.js#tabFromHash`
  - `careers-industry/assets/js/account.js#heroSub`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#avatar`
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#tabCount`
  - `careers-industry/assets/js/account.js#renderTab`
- Called by:
  - `careers-industry/assets/js/account.js#loadAccount`
- Reads:
  - global `D.user`
  - global `EDIT_SETUP`
  - global `CI.acct`: `admin`, `logout`
  - global `KIND_LABEL`
- Writes:
  - global `TAB`
  - dom `#view`

## `tabCount`

- Id: `careers-industry/assets/js/account.js#tabCount`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-tabCount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Works out the small number beside a tab's name: how many things there wait or are active.

- Calls:
  - `careers-industry/assets/js/account.js#jobByKey`
- Called by:
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user.kind`
  - global `A`
  - global `D.saved`
  - global `JOBS`
  - global `JOBS_LOADED`
  - global `D.apps`
  - global `D.signups`
  - global `D.jobs`
  - global `D.proposals`
- Sends:
  - output `returned HTML`: " <span class=\"ac-n\">3</span>", or ''

## `refreshTabs`

- Id: `careers-industry/assets/js/account.js#refreshTabs`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-refreshTabs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Updates the tab row without drawing it again: which tab is open, each count, and scrolls the row so the open tab shows on a narrow screen.

- Runs when:
  - js-event `submit on ac- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#$$`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#tabCount`
- Called by:
  - `careers-industry/assets/js/account.js#done`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#renderTab`
  - `careers-industry/assets/js/account.js#saveApps`
  - `careers-industry/assets/js/account.js#saveSaved`
- Reads:
  - dom `.ac-tabs a`
  - global `TAB`
- Writes:
  - dom `.ac-tabs a`: `aria-current` and the count
  - dom `.ac-tabs`: scrolled sideways to the current tab

## `renderTab`

- Id: `careers-industry/assets/js/account.js#renderTab`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-renderTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Draws the open tab into `#ac-body`, choosing the function that draws it from `TAB` and the kind of account.

- Runs when:
  - js-event `visibilitychange (coming back)`
  - js-event `hashchange`
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `change (join role, proposal kind, directory filters)`
  - js-event `change on a photo box`
  - js-event `change on a logo box`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#studentsTab`
  - `careers-industry/assets/js/account.js#jobsTab`
  - `careers-industry/assets/js/account.js#propsTab`
  - `careers-industry/assets/js/account.js#inviteTab`
  - `careers-industry/assets/js/account.js#orgTab`
  - `careers-industry/assets/js/account.js#securityTab`
  - `careers-industry/assets/js/account.js#savedTab`
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#eventsTab`
  - `careers-industry/assets/js/account.js#reviewsTab`
  - `careers-industry/assets/js/account.js#advisingTab`
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#loadJobs`
- Called by:
  - `careers-industry/assets/js/account.js#done`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#loadJobs`
  - `careers-industry/assets/js/account.js#loadMyExpo`
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user`
  - global `D.profile`
  - global `TAB`
  - global `FOCUS_APP`
  - global `A`
  - global `JOBS`
- Writes:
  - dom `#ac-body`
  - global `FOCUS_APP`: cleared
  - dom `#app-<id>`: `ac-flash`, scrolled to, its stage menu focused

## `unsaved`

- Id: `careers-industry/assets/js/account.js#unsaved`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-unsaved` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Says whether any form on the open tab holds a change that hasn't been saved yet.

- Runs when:
  - js-event `visibilitychange (coming back)`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ac-body inputs, textareas and selects`: against their default values

## `markSaved`

- Id: `careers-industry/assets/js/account.js#markSaved`
- Page: `/codebase/careers-industry/assets/js/account/account-and-tabs/#fn-markSaved` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/account-and-tabs.mdx`)

Makes what a form holds now count as its starting values, so `unsaved` no longer sees a change.

- Runs when:
  - js-event `submit on ac- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the form's fields`: default value, checked or selected set to what they hold

## `loadAdmin`

- Id: `careers-industry/assets/js/account.js#loadAdmin`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-loadAdmin` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Asks the server for the Administrator's dashboard, keeps it in `A`, and draws the tab again.

- Runs when:
  - js-event `visibilitychange (coming back)`
  - js-event `click on [data-ac]`
- Calls:
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#renderTab`
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `A`
  - global `A_LOADING`
  - global `D`
  - global `TAB`
- Writes:
  - global `A`
  - global `A_LOADING`
  - dom `#ac-body`: a banner when it fails
- Sends:
  - http `GET /ci/v1/me/admin`

## `ago`

- Id: `careers-industry/assets/js/account.js#ago`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-ago` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Says how long ago something happened: "today", "yesterday", "5 days ago", or the date once it is two weeks old.

- Calls:
  - `careers-industry/assets/js/account.js#fmtDate`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#inqRow`
  - `careers-industry/assets/js/account.js#qRow`
- Assumes:
  - Reads the clock.

## `waitClass`

- Id: `careers-industry/assets/js/account.js#waitClass`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-waitClass` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Makes "Waiting since" orange and bold when a request has waited three days or more.

- Called by:
  - `careers-industry/assets/js/account.js#qRow`
- Assumes:
  - Reads the clock.

## `qRow`

- Id: `careers-industry/assets/js/account.js#qRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-qRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one request waiting for a decision: its kind, how long it has waited, its name, and a Review link.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ago`
  - `careers-industry/assets/js/account.js#waitClass`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Sends:
  - output `returned HTML`: div.ac-item

## `advRow`

- Id: `careers-industry/assets/js/account.js#advRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-advRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one advising request or meeting: when, who, the topic and email, and Confirm and Decline when it is waiting.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Sends:
  - output `returned HTML`: div.ac-item

## `evRow`

- Id: `careers-industry/assets/js/account.js#evRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-evRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one upcoming Event with its sign-ups: how many of how many, the waitlist, whether it is full, and a link to its people and check-in.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Sends:
  - output `returned HTML`: div.ac-item

## `comingRow`

- Id: `careers-industry/assets/js/account.js#comingRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-comingRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one row of the Overview's Coming up: when, what kind, its title as a link, and how many people.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Sends:
  - output `returned HTML`: div.ac-item
- Assumes:
  - The row's title comes decoded from the server: it is escaped here.

## `taskRow`

- Id: `careers-industry/assets/js/account.js#taskRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-taskRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one of the Overview's My tasks: a pill saying when it is due, what it is about, and its title as a link to the task on Partners › Tasks.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Reads:
  - global `URGENCY`: the pill class for each `urgency`
- Sends:
  - output `returned HTML`: div.ac-item
- Assumes:
  - The task's title and what it is about come decoded from the server: they are escaped here.

## `inqRow`

- Id: `careers-industry/assets/js/account.js#inqRow`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-inqRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws one recent inquiry: a New pill when nobody has answered it yet, how long ago, its title, and an Open link.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ago`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
- Sends:
  - output `returned HTML`: div.ac-item, with a `New` pill (`.ac-pill.pending`) when `q.new`, and an Open link named "Open" and the title

## `adminTab`

- Id: `careers-industry/assets/js/account.js#adminTab`
- Page: `/codebase/careers-industry/assets/js/account/administrator-dashboard/#fn-adminTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/administrator-dashboard.mdx`)

Draws whichever tab of the Administrator's dashboard is open, from `A`.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#qRow`
  - `careers-industry/assets/js/account.js#advRow`
  - `careers-industry/assets/js/account.js#inqRow`
  - `careers-industry/assets/js/account.js#evRow`
  - `careers-industry/assets/js/account.js#comingRow`
  - `careers-industry/assets/js/account.js#taskRow`
  - `careers-industry/assets/js/account.js#ago`
  - `careers-industry/assets/js/account.js#stat`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `A`: the `GET /me/admin` answer, with Home’s `attention`, `coming` and `tasks` (`null` without Manage relationships) for the Overview; Advising & inquiries says `A.inquiries.new`, the New count
  - global `CI.acct.review`: Accounts › Needs review, for the "Everything in Needs review" link; `CI.acct.admin` when missing
  - global `CI.acct.admin`
- Sends:
  - output `returned HTML`: the tab

## `renderJoin`

- Id: `careers-industry/assets/js/account.js#renderJoin`
- Page: `/codebase/careers-industry/assets/js/account/join/#fn-renderJoin` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/join.mdx`)

Draws the Create an account page: signed in, check your email, checking an invitation, opening soon, or the join form.

- Runs when:
  - js-event `submit on ax- forms`
  - page-load `the Create an account page`: the file's last line, by the `#view` element's `data-view`
- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#tsBox`
  - `careers-industry/assets/js/account.js#trap`
  - `careers-industry/assets/js/account.js#tsMount`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#renderJoin.roleCard`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#years`
  - `careers-industry/assets/js/account.js#pwField`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#get`
- Called by:
  - `careers-industry/assets/js/account.js#renderJoin`
- Reads:
  - global `CI.me`
  - request `invite`
  - request `role`
  - global `CI.acct`: `extOpen`, `account`, `logout`, `signin`, `privacy`, `terms`
  - global `JN`
  - global `CI.routes.contact`
- Writes:
  - global `JN`: `invite`, `token`, `inviteErr`
  - dom `#view`
- Sends:
  - http `GET /ci/v1/auth/invite`: with `t`, once per page

## `renderJoin.roleCard`

- Id: `careers-industry/assets/js/account.js#renderJoin.roleCard`
- Page: `/codebase/careers-industry/assets/js/account/join/#fn-renderJoin-roleCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/join.mdx`)

Draws one role's choice on the join form: a radio button with a label, the role's name and what it is for.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#renderJoin`
- Reads:
  - global `EXT_ROLES`
- Sends:
  - output `returned HTML`: label.ac-role with a radio button

## `loadJobs`

- Id: `careers-industry/assets/js/account.js#loadJobs`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-loadJobs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Loads the job board's roles once, keeps the ones still open in `JOBS`, and draws the tab again.

- Calls:
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#safeUrl`
  - `careers-industry/assets/js/account.js#renderTab`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `TAB`
  - global `D`
- Writes:
  - global `JOBS`
  - global `JOBS_LOADED`
- Sends:
  - http `GET /ci/v1/jobs`
- Assumes:
  - A role's key is its link, title, company and place joined with `|`; roles past their apply-by date are left out. A failure leaves `JOBS` empty.

## `jobByKey`

- Id: `careers-industry/assets/js/account.js#jobByKey`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-jobByKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Finds a role on the job board by its key.

- Runs when:
  - js-event `click on [data-ac]`
- Called by:
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#savedTab`
  - `careers-industry/assets/js/account.js#tabCount`
- Reads:
  - global `JOBS`

## `tag`

- Id: `careers-industry/assets/js/account.js#tag`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-tag` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Makes a role's small program badge: ID, GD, UI/UX or ID+GD.

- Called by:
  - `careers-industry/assets/js/account.js#jobRow`
- Reads:
  - global `PROG_KEY`
  - global `TAGL`
- Sends:
  - output `returned HTML`: span.tag

## `avatar`

- Id: `careers-industry/assets/js/account.js#avatar`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-avatar` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws a person's photo as a circle, or a badge with their initials when they have no photo.

- Calls:
  - `careers-industry/assets/js/account.js#initials`
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#photoSec`
  - `careers-industry/assets/js/account.js#renderAccount`
- Sends:
  - output `returned HTML`: an `img.ac-av.lg`, or a `span.ac-av.lg` with the initials

## `syncHeaderAvatar`

- Id: `careers-industry/assets/js/account.js#syncHeaderAvatar`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-syncHeaderAvatar` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Swaps the small circle on the header's account button, and on the mobile menu's account link, for the person's new photo, or back to their initials.

- Runs when:
  - js-event `change on [data-ax-photo]`: after the photo is saved
  - js-event `click on [data-ax]`: `photo-del`, after the photo is removed
- Calls:
  - `careers-industry/assets/js/account.js#$$`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#initials`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `.acct-btn .ac-av, .nav-acct .ac-av`

## `photoSec`

- Id: `careers-industry/assets/js/account.js#photoSec`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-photoSec` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws the Your photo section of the Profile tab: the photo or initials, Upload photo or Replace photo, and Remove.

- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#avatar`
- Called by:
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#profileTab`
- Sends:
  - output `returned HTML`: the Your photo section

## `sec`

- Id: `careers-industry/assets/js/account.js#sec`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-sec` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Wraps part of a tab in a section with a heading and an optional line of introduction.

- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#advisingTab`
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#ciSection`
  - `careers-industry/assets/js/account.js#deleteSec`
  - `careers-industry/assets/js/account.js#eventsTab`
  - `careers-industry/assets/js/account.js#expoInvitesCard`
  - `careers-industry/assets/js/account.js#inviteTab`
  - `careers-industry/assets/js/account.js#jobsTab`
  - `careers-industry/assets/js/account.js#myExpoCard`
  - `careers-industry/assets/js/account.js#orgPublic`
  - `careers-industry/assets/js/account.js#orgTab`
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#photoSec`
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#propsTab`
  - `careers-industry/assets/js/account.js#reviewsTab`
  - `careers-industry/assets/js/account.js#savedTab`
  - `careers-industry/assets/js/account.js#securityTab`
  - `careers-industry/assets/js/account.js#studentsTab`
- Sends:
  - output `returned HTML`: section.ac-sec; with `priv` set, also `ph-no-capture` and `data-ci-private`
- Assumes:
  - The heading and intro go in as HTML; callers escape.
  - A caller showing other people's Personal Data passes `priv`, so analytics pauses while the section is on the page.

## `empty`

- Id: `careers-industry/assets/js/account.js#empty`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-empty` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws a box for "nothing here yet", with an explanation and a button when there are.

- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#advisingTab`
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#drawDir`
  - `careers-industry/assets/js/account.js#eventsTab`
  - `careers-industry/assets/js/account.js#orgTab`
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#reviewsTab`
  - `careers-industry/assets/js/account.js#savedTab`
- Sends:
  - output `returned HTML`: div.ac-empty
- Assumes:
  - Its words go in as HTML.

## `stat`

- Id: `careers-industry/assets/js/account.js#stat`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-stat` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws one of the big numbers at the top of an Overview, as a link to the tab or list it counts.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#overviewTab`
- Sends:
  - output `returned HTML`: a.ac-stat, with `is-due` when `due` is true

Known quirks:

- **dead-code, open** (`account-css-weights-overridden`, found batch 7 (theme styles, data, templates and patterns)): `account.css`'s block 'weights: big numbers light, titles medium' uses `!important` to set font-weight 300 on `.ac-stat .v` and 500 on `.ac-item h3`, `.ac-sec h2` and `.ac-empty b`. So the 800 and 700 weights the same file sets earlier never apply.

  CSS files have no units, so this note sits on `stat`, which draws `.ac-stat .v`.

  Evidence: account.css's block at the end (`.ac-stat .v { font-weight: 300 !important; }`, `.ac-item h3, .ac-sec h2 { font-weight: 500 !important; }`, `.ac-empty b { font-weight: 500 !important; }`) overrides the weights in the earlier font shorthands of `.ac-sec > h2` (800), `.ac-stat .v` (800), `.ac-item h3` (700) and `.ac-empty b` (700); account.js#stat draws `.ac-stat .v`.

## `expoOver`

- Id: `careers-industry/assets/js/account.js#expoOver`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-expoOver` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Says whether there is no current Expo, or it has ended.

- Called by:
  - `careers-industry/assets/js/account.js#loadMyExpo`
  - `careers-industry/assets/js/account.js#myExpoCard`
- Reads:
  - global `CI.expo`

## `loadMyExpo`

- Id: `careers-industry/assets/js/account.js#loadMyExpo`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-loadMyExpo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Asks the server once whether this person takes part in the current Expo, and draws Overview again if they do.

- Calls:
  - `careers-industry/assets/js/account.js#expoOver`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#renderTab`
- Called by:
  - `careers-industry/assets/js/account.js#myExpoCard`
- Reads:
  - global `MYX`
  - global `MYX_LOADING`
  - global `CI.routes.expo-my`
  - global `TAB`
- Writes:
  - global `MYX`
  - global `MYX_LOADING`
- Sends:
  - http `GET /ci/v1/expo/me`

## `myExpoCard`

- Id: `careers-industry/assets/js/account.js#myExpoCard`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-myExpoCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws the My Expo card for someone taking part in the current Expo, with a button to their My Expo page.

- Calls:
  - `careers-industry/assets/js/account.js#loadMyExpo`
  - `careers-industry/assets/js/account.js#expoOver`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#overviewTab`
- Reads:
  - global `MYX`
  - global `CI.expo`
  - global `CI.routes.expo-my`
- Sends:
  - output `returned HTML`: div#ac-myexpo, or ''

## `expoInvitesCard`

- Id: `careers-industry/assets/js/account.js#expoInvitesCard`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-expoInvitesCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws the tick box "Don't invite me to future Illinois Design Expos", ticked when Return Invitations are off.

- Calls:
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#overviewTab`
- Reads:
  - global `D.user.kind`
  - global `D.user.expoInvites`
- Sends:
  - output `returned HTML`: the #f-expo-inv tick box

## `overviewTab`

- Id: `careers-industry/assets/js/account.js#overviewTab`
- Page: `/codebase/careers-industry/assets/js/account/overview/#fn-overviewTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/overview.mdx`)

Draws a student's Overview: the Site tour's offer card when it is due, four numbers, the My Expo and Return Invitations cards, Next steps with Take the tour, and New roles they haven't saved.

- Calls:
  - `careers-industry/assets/js/account.js#stat`
  - `careers-industry/assets/js/account.js#myExpoCard`
  - `careers-industry/assets/js/account.js#expoInvitesCard`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#jobByKey`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#jobRow`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user`
  - global `D.signups`
  - global `D.advising`
  - global `D.profile`
  - global `D.files`
  - global `D.apps`
  - global `D.share`
  - global `D.saved`
  - global `JOBS`
  - global `JOBS_LOADED`
  - global `CI.routes`
  - global `CI.acct.admin`: the Administrator tools' links, in a branch that never runs
- Sends:
  - output `returned HTML`: the Overview tab

Known quirks:

- **dead-code, open** (`account-overview-tab-faculty-admin-branches-unused`, found batch 6 (theme JavaScript)): overviewTab's Administrator cases never run. renderTab calls it only for a student or an Administrator, and an Administrator always gets adminTab first. (Its faculty branch, which never ran either, was removed in Site tour phase 1, Decision 16.)

  Two Administrator cases are left in overviewTab: the empty list of Next steps (`steps = k === 'admin' ? [] : [...]`) and the Administrator tools section drawn when there are no steps. For the same reason, expoInvitesCard's Administrator check never matches from either caller (overviewTab is student-only in practice, overview2 is never for an Administrator), and profileTab's `std` never covers an Administrator.

  Evidence: renderTab in careers-industry/assets/js/account.js (`std` is student or admin; an Administrator returns adminTab unless TAB is students), overviewTab's `k === 'admin' ? []` and its `sec('Administrator <i>tools</i>', …)` when `steps` is empty. The faculty branch (`if (k === 'faculty') { … 'Coming next' … }`) is gone, and `dev/checks.php` checks it stays gone.

## `openModal`

- Id: `careers-industry/assets/js/account.js#openModal`
- Page: `/codebase/careers-industry/assets/js/account/partner-actions/#fn-openModal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-actions.mdx`)

Opens a dialog with a Close button and the given content, closing any dialog already open.

- Calls:
  - `careers-industry/assets/js/account.js#closeModal`
  - `careers-industry/assets/js/account.js#$`
- Called by:
  - `careers-industry/assets/js/account.js#openStudent`
- Reads:
  - dom `document.activeElement`
- Writes:
  - global `lastFocus`
  - dom `body`: #ac-modal added, scrolling stopped
  - dom `.ax-x`: focused 30 ms later

## `modalBody`

- Id: `careers-industry/assets/js/account.js#modalBody`
- Page: `/codebase/careers-industry/assets/js/account/partner-actions/#fn-modalBody` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-actions.mdx`)

Replaces the open dialog's content.

- Calls:
  - `careers-industry/assets/js/account.js#$`
- Called by:
  - `careers-industry/assets/js/account.js#openStudent`
- Writes:
  - dom `#ax-m-body`

## `fail`

- Id: `careers-industry/assets/js/account.js#fail`
- Page: `/codebase/careers-industry/assets/js/account/partner-actions/#fn-fail` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-actions.mdx`)

The `submit` listener's usual answer to an error: turn the button back on and show the error.

- Runs when:
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#busy`
  - `careers-industry/assets/js/account.js#siErr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `btn`: the form's submit button, in the listener

## `done`

- Id: `careers-industry/assets/js/account.js#done`
- Page: `/codebase/careers-industry/assets/js/account/partner-actions/#fn-done` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-actions.mdx`)

Makes the `submit` listener's answer to a signed-in form that saved: keep the new account data, show a message, and draw the tab again.

- Runs when:
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#toast`
  - `careers-industry/assets/js/account.js#busy`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#renderTab`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `btn`: the form's submit button, in the listener
- Writes:
  - global `D`

## `tabsFor2`

- Id: `careers-industry/assets/js/account.js#tabsFor2`
- Page: `/codebase/careers-industry/assets/js/account/partner-overview/#fn-tabsFor2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-overview.mdx`)

Works out the tabs for faculty, partners and alumni from what they may do, when the server didn't send a list.

- Called by:
  - `careers-industry/assets/js/account.js#tabsFor`
- Reads:
  - global `D.can`
  - global `D.org`
  - global `D.reviews`
  - global `D.user.external`
  - global `MEET_KINDS`

## `heroSub`

- Id: `careers-industry/assets/js/account.js#heroSub`
- Page: `/codebase/careers-industry/assets/js/account/partner-overview/#fn-heroSub` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-overview.mdx`)

Writes the short line under a person's name: their major and class, program and year, job title and organization, or Faculty or Administrator.

- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `MAJORS`
  - global `D.org`
  - global `EXT_ROLES`

## `renderBlocked`

- Id: `careers-industry/assets/js/account.js#renderBlocked`
- Page: `/codebase/careers-industry/assets/js/account/partner-overview/#fn-renderBlocked` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-overview.mdx`)

Draws the page for an account that can't be used: suspended, removed from its organization, or waiting for its email to be confirmed.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#phead`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user`
  - global `CI.routes.contact`
  - global `CI.acct.logout`
- Writes:
  - dom `#view`

## `overview2`

- Id: `careers-industry/assets/js/account.js#overview2`
- Page: `/codebase/careers-industry/assets/js/account/partner-overview/#fn-overview2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-overview.mdx`)

Draws the Overview tab for faculty, partners and alumni: the Site tour's offer card while it is due, their numbers, the My Expo cards, Next steps with Take the tour, and Hiring at your company? for an alum or What's new for the rest.

- Calls:
  - `careers-industry/assets/js/account.js#stat`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#dirCount`
  - `careers-industry/assets/js/account.js#myExpoCard`
  - `careers-industry/assets/js/account.js#expoInvitesCard`
  - `careers-industry/assets/js/tour.js#offerCard`
  - `careers-industry/assets/js/tour.js#link`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user`
  - global `D.can`
  - global `D.signups`
  - global `D.jobs`
  - global `D.proposals`
  - global `D.saved`
  - global `D.advising`
  - global `D.profile`
  - global `D.alumni`
  - global `D.studentTerms`
  - global `D.invites`
  - global `D.empReq`
  - global `CI.routes`
  - global `window.CI_TOUR`: left by `tour.js` only for an account with a Site tour
- Sends:
  - output `returned HTML`: the Overview tab

## `get`

- Id: `careers-industry/assets/js/account.js#get`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-get` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

A stand-in for reading the page's query, for a browser that can't: every name reads as missing.

- Runs when:
  - js-event `submit on ax- forms`: `ax-reset` reads `u` and `t` through `QS.get`
- Called by:
  - `careers-industry/assets/js/account.js#loadAccount`
  - `careers-industry/assets/js/account.js#openDeep`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderSignin`
- Assumes:
  - PURE. Only when `URLSearchParams` throws; always `null`.

## `tsBox`

- Id: `careers-industry/assets/js/account.js#tsBox`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-tsBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the empty place for a bot check, and a place for its error.

- Called by:
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#renderJoin`
- Reads:
  - global `CI.acct.tsKey`
- Sends:
  - output `returned HTML`: div#ts-<id> and a turnstile error line, or ''

## `tsMount`

- Id: `careers-industry/assets/js/account.js#tsMount`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-tsMount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the Turnstile check into its box once the Turnstile script has loaded.

- Calls:
  - `careers-industry/assets/js/account.js#tsMount.go`
- Called by:
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderSignin`
  - `careers-industry/assets/js/account.js#siRender`
- Reads:
  - global `CI.acct.tsKey`
  - dom `#ts-<id>`

## `tsMount.go`

- Id: `careers-industry/assets/js/account.js#tsMount.go`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-tsMount-go` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the Turnstile widget, or tries again in a quarter of a second while the script is still loading.

- Runs when:
  - timer `setTimeout, 250 ms`: again until `window.turnstile` exists; never stops
- Called by:
  - `careers-industry/assets/js/account.js#tsMount`
- Reads:
  - global `window.turnstile`
  - dom `html[data-theme]`
- Writes:
  - global `TS[id]`: the widget and its token, set and cleared by Turnstile's callbacks
  - dom `#ts-<id>`: the widget
- Sends:
  - other `Cloudflare Turnstile`: `turnstile.render` with the site key

Known quirks:

- **performance, open** (`account-turnstile-mount-retries-forever`, found batch 6 (theme JavaScript)): When the Turnstile script never loads (blocked, or offline), go tries again every 250 ms for as long as the page is open. Each siRender or renderJoin drawing starts another such loop for the box it shows. Loops for replaced cards keep their old, detached box and draw a widget into it if the script ever arrives.

  Evidence: careers-industry/assets/js/account.js:904-907 (`if (!window.turnstile) return setTimeout(go, 250);`), 903 (tsMount stops when the step has no #ts-<id> box), 985 (siRender calls tsMount for si, fg and rs, and only the box on the card mounts), 99, 1003 and 1036.

## `tsToken`

- Id: `careers-industry/assets/js/account.js#tsToken`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-tsToken` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Hands back the bot check's token for a form, or an empty string.

- Runs when:
  - js-event `submit on ax- forms`
  - js-event `click on [data-ax="resend-verify"]`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `TS`

## `tsReset`

- Id: `careers-industry/assets/js/account.js#tsReset`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-tsReset` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Starts a form's bot check over, so the next try gets a fresh token.

- Runs when:
  - js-event `submit on ax- forms`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `TS`
  - global `window.turnstile`
- Writes:
  - global `TS[id].token`
- Sends:
  - other `Cloudflare Turnstile`: `turnstile.reset`

## `trap`

- Id: `careers-industry/assets/js/account.js#trap`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-trap` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the hidden `website` box that only bots fill in.

- Called by:
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#renderJoin`
- Sends:
  - output `returned HTML`: div.ax-trap with the `website` box

## `pwChecks`

- Id: `careers-industry/assets/js/account.js#pwChecks`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-pwChecks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Checks a password against the site's rules: length, a capital letter, a lowercase letter, a number and a symbol.

- Runs when:
  - js-event `input in a password box`
  - js-event `submit on ax- forms`
- Called by:
  - `careers-industry/assets/js/account.js#pwField`
- Reads:
  - global `CI.acct.pwRules`: as `PW`; 12 characters and all four kinds when missing

## `pwField`

- Id: `careers-industry/assets/js/account.js#pwField`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-pwField` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws a new-password box with Show, and the list of rules under it.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#pwChecks`
- Called by:
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#securityTab`
- Sends:
  - output `returned HTML`: div.field#ff-<id> with a password box, Show, and ul#rules-<id>

## `partnerCard`

- Id: `careers-industry/assets/js/account.js#partnerCard`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-partnerCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the Email and password card for the step `SI.step` names.

- Calls:
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#tsBox`
  - `careers-industry/assets/js/account.js#trap`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/qr.js#window.CIQR`
  - `careers-industry/assets/js/account.js#pwField`
- Called by:
  - `careers-industry/assets/js/account.js#renderSignin`
  - `careers-industry/assets/js/account.js#siRender`
- Reads:
  - global `SI`
  - global `CI.acct`: `join`, `extOpen`
  - global `window.CIQR`
- Sends:
  - output `returned HTML`: div#ax-partner for `SI.step`
- Assumes:
  - `SI.msg` goes in as HTML; whatever sets it escapes.

## `siRender`

- Id: `careers-industry/assets/js/account.js#siRender`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-siRender` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Draws the Email and password card again for its current step, starts its bot checks, and moves focus into it.

- Runs when:
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
  - js-event `click on [data-ax="resend-verify"]`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#tsMount`
- Called by:
  - `careers-industry/assets/js/account.js#siRestart`
- Reads:
  - dom `#ax-partner`
  - global `SI.step`
- Writes:
  - dom `#ax-partner`: replaced
  - dom `the first box or choice in the card`: focused, except on the first step

Known quirks:

- **dead-code, open** (`account-si-render-focus-unused`, found batch 6 (theme JavaScript)): No caller ever passes siRender's `focus` parameter.

  Evidence: careers-industry/assets/js/account.js:982 and 986. All 11 calls in the file are `siRender()`.

## `siRestart`

- Id: `careers-industry/assets/js/account.js#siRestart`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-siRestart` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Goes back to the card's first step, with an optional message.

- Runs when:
  - js-event `click on [data-ax]`
- Calls:
  - `careers-industry/assets/js/account.js#siRender`
- Called by:
  - `careers-industry/assets/js/account.js#siErr`
- Writes:
  - global `SI.step`
  - global `SI.msg`

## `siErr`

- Id: `careers-industry/assets/js/account.js#siErr`
- Page: `/codebase/careers-industry/assets/js/account/partner-sign-in/#fn-siErr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-sign-in.mdx`)

Shows an error from the server on a partner form: start over, mark the fields, or show the message at the top of the form.

- Runs when:
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#siRestart`
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#showBad`
- Called by:
  - `careers-industry/assets/js/account.js#fail`
- Writes:
  - dom `p.ax-formerr`: made at the top of the form when missing

## `jobsTab`

- Id: `careers-industry/assets/js/account.js#jobsTab`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-jobsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Jobs tab: the form to post a job, with its pay, how it is paid and its benefits (or a button to open it), and the jobs their organization posted, with their status.

- Calls:
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.opts`
  - global `D.jobs`
  - global `D.org`
  - global `D.user.name`
  - global `JOB_OPEN`
  - global `CI.acct.terms`
  - global `CI.routes.jobs`
- Sends:
  - output `returned HTML`: the Jobs tab

Known quirks:

- **question, open** (`account-opts-sub-labels-unguarded`, found batch 6 (theme JavaScript)): jobsTab and propsTab read `D.opts.subLabels` without checking D.opts, which cic_me_data sends as null when CIC_JOB_PROGRAMS isn't defined. The form lines guard with `D.opts || {}`.

  This only matters if submissions.php isn't loaded while the person still has a job or proposal. That is unlikely in practice, but the two guards disagree.

  Evidence: careers-industry/assets/js/account.js:1215 vs 1227, and 1254. careers-industry-core/inc/accounts/rest.php:192 (`'opts' => defined( 'CIC_JOB_PROGRAMS' ) ? [...] : null`). The constant is defined in submissions.php:15.

## `propsTab`

- Id: `careers-industry/assets/js/account.js#propsTab`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-propsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Proposals tab: a form whose fields follow the kind chosen (an Event, an Event idea, or a sponsored project), and what they have sent.

- Calls:
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.can`
  - global `D.user`
  - global `D.proposals`
  - global `D.org`
  - global `D.opts.subLabels`
  - global `PROP_KIND`
- Writes:
  - global `PROP_KIND`
- Sends:
  - output `returned HTML`: the Proposals tab

## `inviteTab`

- Id: `careers-industry/assets/js/account.js#inviteTab`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-inviteTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Invite tab: who they can invite, the invitation form, and the invitations they sent with their status.

- Runs when:
  - test `dev/checks.php`: checks its source passes `true` to `sec` for this section
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.can.invite`
  - global `D.user.kind`
  - global `D.org`
  - global `D.invites`
  - global `INV_LABEL`
  - global `INV_STATUS`
- Sends:
  - output `returned HTML`: the Invite tab; Your invitations is marked `ph-no-capture` and `data-ci-private`, Invite someone is not

## `orgTab`

- Id: `careers-industry/assets/js/account.js#orgTab`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-orgTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Organization tab: its name, kind and email domains, its people, and its public details for those who may change them.

- Runs when:
  - test `dev/checks.php`: checks its source passes `true` to `sec` for this section
- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#orgPublic`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.org`
  - global `D.can.invite`
  - global `CI.routes.contact`
- Sends:
  - output `returned HTML`: the Organization tab; the section with its Members is marked `ph-no-capture` and `data-ci-private`, "Not linked yet" and the public details are not

## `orgPublic`

- Id: `careers-industry/assets/js/account.js#orgPublic`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-orgPublic` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the organization's public side: whether it is Listed on the Employers or Community page, with a button to ask or to come off, and its logo and details.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: sends the #ax-org form
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#initials`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#orgPublic.grp`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#orgTab`
- Sends:
  - output `returned HTML`: the listing status, logo and #ax-org form

## `orgPublic.grp`

- Id: `careers-industry/assets/js/account.js#orgPublic.grp`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-orgPublic-grp` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws a group of tick boxes with a legend, ticking those already chosen.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#orgPublic`
- Sends:
  - output `returned HTML`: fieldset.ac-grp

## `profile2`

- Id: `careers-industry/assets/js/account.js#profile2`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-profile2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Profile tab for anyone but a student: a photo and a short form for faculty and partners, and for an alum, a photo, a full profile and the public profile choices.

- Calls:
  - `careers-industry/assets/js/account.js#photoSec`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#deleteSec`
  - `careers-industry/assets/js/account.js#years`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user`
  - global `D.profile`
  - global `D.org`
  - global `D.alumni`
  - global `THIS_YEAR`
- Sends:
  - output `returned HTML`: the Profile or Your details tab

## `deleteSec`

- Id: `careers-industry/assets/js/account.js#deleteSec`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-deleteSec` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Delete account section for faculty, partners and alumni.

- Calls:
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#profile2`
- Reads:
  - global `D.org`
- Sends:
  - output `returned HTML`: the Delete account section

## `securityTab`

- Id: `careers-industry/assets/js/account.js#securityTab`
- Page: `/codebase/careers-industry/assets/js/account/partner-tabs/#fn-securityTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/partner-tabs.mdx`)

Draws the Security tab for password accounts: how they get their code now, a form to switch, and Change password.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/qr.js#window.CIQR`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#pwField`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user`
  - global `SEC.setup`
  - global `window.CIQR`
- Sends:
  - output `returned HTML`: the Security tab

## `saveApps`

- Id: `careers-industry/assets/js/account.js#saveApps`
- Page: `/codebase/careers-industry/assets/js/account/saving-and-student-actions/#fn-saveApps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/saving-and-student-actions.mdx`)

Saves the whole application tracker: it changes it on the page first, then sends it, and keeps what the server sends back, or puts the old list back when the save fails.

- Runs when:
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `submit on ac- forms`
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#toast`
  - `careers-industry/assets/js/account.js#refreshTabs`
- Called by:
  - `careers-industry/assets/js/account.js#saveNotes`
- Writes:
  - global `D.apps`: before the answer, then the server's list, or the old list back on a failure
- Sends:
  - http `POST /ci/v1/me/apps`
- Assumes:
  - The promise always resolves, to `true` when saved and `false` on a failure. Callers hand in a new list, never the objects in `D.apps` changed in place, so the old list can be put back.

## `saveSaved`

- Id: `careers-industry/assets/js/account.js#saveSaved`
- Page: `/codebase/careers-industry/assets/js/account/saving-and-student-actions/#fn-saveSaved` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/saving-and-student-actions.mdx`)

Saves the list of saved jobs: on the page, in the browser's own copy, and on the server.

- Runs when:
  - js-event `click on [data-ac]`
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#toast`
  - `careers-industry/assets/js/account.js#refreshTabs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `D.saved`: the old list back on a failure
  - storage `ci-saved-roles-v2`: the old list back on a failure
- Sends:
  - http `POST /ci/v1/me/saved`
- Assumes:
  - The promise always resolves, to `true` when saved and `false` on a failure.

## `saveNotes`

- Id: `careers-industry/assets/js/account.js#saveNotes`
- Page: `/codebase/careers-industry/assets/js/account/saving-and-student-actions/#fn-saveNotes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/saving-and-student-actions.mdx`)

Saves the tracker notes typed since the last save, normally through saveApps, or in one last request when the page is being left.

- Runs when:
  - timer `setTimeout, 700 ms`: after typing in a note stops (the `input` listener)
  - js-event `visibilitychange (hidden)`
  - js-event `pagehide`
- Calls:
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#saveApps`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `noteV`
  - global `D`
- Writes:
  - global `noteT`
  - global `noteV`
  - global `D.apps`
- Sends:
  - http `POST /ci/v1/me/apps`: with `keepalive` when leaving, errors ignored; otherwise through saveApps

## `openDelete`

- Id: `careers-industry/assets/js/account.js#openDelete`
- Page: `/codebase/careers-industry/assets/js/account/saving-and-student-actions/#fn-openDelete` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/saving-and-student-actions.mdx`)

Opens the Delete your account dialog, with a box to type DELETE.

- Runs when:
  - js-event `click on [data-ac]`
- Calls:
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `document.activeElement`
- Writes:
  - global `lastFocus`
  - dom `body`: #ac-modal added, scrolling stopped
  - dom `#f-confirm`: focused 30 ms later

## `closeModal`

- Id: `careers-industry/assets/js/account.js#closeModal`
- Page: `/codebase/careers-industry/assets/js/account/saving-and-student-actions/#fn-closeModal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/saving-and-student-actions.mdx`)

Closes the open dialog, lets the page scroll again, and gives focus back.

- Runs when:
  - js-event `click on [data-ac]`
  - js-event `keydown Escape`
- Calls:
  - `careers-industry/assets/js/account.js#$`
- Called by:
  - `careers-industry/assets/js/account.js#openModal`
- Reads:
  - global `lastFocus`
- Writes:
  - dom `#ac-modal`: removed
  - dom `body`: scrolling allowed
  - dom `lastFocus`: focused

## `renderSetup`

- Id: `careers-industry/assets/js/account.js#renderSetup`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-renderSetup` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws the setup form: Student or Faculty, a student's major and graduation year, and the agree box when it is needed.

- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#years`
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user`
  - global `D.privacy`
  - global `D.terms`
  - global `CI.acct.logout`
  - global `MAJOR_OPTS`
- Writes:
  - dom `#view`

## `ciList`

- Id: `careers-industry/assets/js/account.js#ciList`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Copies the student's Career Interests as two plain lists of ids, so they can be changed without touching `D`.

- Runs when:
  - js-event `click on [data-ac]`
- Called by:
  - `careers-industry/assets/js/account.js#ciBoxes`
  - `careers-industry/assets/js/account.js#ciMine`
- Reads:
  - global `D.careerInterests`

## `ciAskNow`

- Id: `careers-industry/assets/js/account.js#ciAskNow`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciAskNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Says whether to ask a student about their Career Interests now: once, straight after setup, while they wait for approval.

- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `window.CI_INTERESTS`: as `CII`
  - global `D.user`
  - global `D.careerInterests`
  - global `EDIT_SETUP`

## `ciBoxes`

- Id: `careers-industry/assets/js/account.js#ciBoxes`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciBoxes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Makes one tick box per Pathway or Industry, named so the form can read them back, ticked when the student's list holds it already.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ciList`
- Called by:
  - `careers-industry/assets/js/account.js#ciGroups`
- Sends:
  - output `returned HTML`: a label.ac-check with a tick box per option, ticked when the student's list holds it

## `ciGroups`

- Id: `careers-industry/assets/js/account.js#ciGroups`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciGroups` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Makes one major's two groups of tick boxes, its Pathways and its Industries, leaving out a group with nothing in it.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ciBoxes`
- Called by:
  - `careers-industry/assets/js/account.js#renderInterestsAsk`
- Reads:
  - global `D.ciOptions`
- Sends:
  - output `returned HTML`: up to two fieldsets

## `renderInterestsAsk`

- Id: `careers-industry/assets/js/account.js#renderInterestsAsk`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-renderInterestsAsk` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws the one-time question "What are you interested in?": the student's own major's Pathways and Industries, and the other major's one click away.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ciGroups`
  - `careers-industry/assets/js/account.js#renderInterestsAsk.has`
  - `careers-industry/assets/js/account.js#phead`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user.major`
  - global `MAJORS`
- Writes:
  - dom `#view`

## `renderInterestsAsk.has`

- Id: `careers-industry/assets/js/account.js#renderInterestsAsk.has`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-renderInterestsAsk-has` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Makes a test that says whether a Pathway or Industry belongs to one major.

- Called by:
  - `careers-industry/assets/js/account.js#renderInterestsAsk`
- Assumes:
  - PURE.

## `ciAskPicked`

- Id: `careers-industry/assets/js/account.js#ciAskPicked`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciAskPicked` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Reads the ticked boxes of the Career Interests question as two lists of ids.

- Runs when:
  - js-event `change in #ac-ci-ask`
  - js-event `submit on ac- forms`
- Calls:
  - `careers-industry/assets/js/account.js#ciAskPicked.ids`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `ciAskPicked.ids`

- Id: `careers-industry/assets/js/account.js#ciAskPicked.ids`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciAskPicked-ids` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Reads the ids of the ticked boxes of one kind in a form.

- Calls:
  - `careers-industry/assets/js/account.js#$$`
- Called by:
  - `careers-industry/assets/js/account.js#ciAskPicked`
- Reads:
  - dom `input[name=<kind>]:checked in the form`

## `ciMine`

- Id: `careers-industry/assets/js/account.js#ciMine`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciMine` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws My interests: the student's ticked Pathways and Industries as chips with a Remove button each, and a link to add more on the Pathways page.

- Calls:
  - `careers-industry/assets/js/account.js#ciList`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#ciMine.chips`
  - `careers-industry/assets/js/interests.js#over`
- Called by:
  - `careers-industry/assets/js/account.js#ciRedraw`
  - `careers-industry/assets/js/account.js#ciSection`
- Reads:
  - global `D.ciOptions`
  - global `CI.routes.pathways`
  - global `CI_INTERESTS.NOTE`
- Sends:
  - output `returned HTML`: the chips, or a line and a link to the Pathways page

## `ciMine.chips`

- Id: `careers-industry/assets/js/account.js#ciMine.chips`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciMine-chips` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws one kind's ticked entries as a list of chips, each a link when it has a page, with a Remove button.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#safeUrl`
- Called by:
  - `careers-industry/assets/js/account.js#ciMine`
- Sends:
  - output `returned HTML`: div.ci-set with a chip and a Remove button per ticked option

## `ciSection`

- Id: `careers-industry/assets/js/account.js#ciSection`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciSection` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Wraps My interests in its own section on the Profile tab, only for someone with Career Interests to change.

- Calls:
  - `careers-industry/assets/js/account.js#ciMine`
  - `careers-industry/assets/js/account.js#sec`
- Called by:
  - `careers-industry/assets/js/account.js#profileTab`
- Reads:
  - global `D.careerInterests`
  - global `window.CI_INTERESTS`
- Sends:
  - output `returned HTML`: My interests, or ''

## `ciRedraw`

- Id: `careers-industry/assets/js/account.js#ciRedraw`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-ciRedraw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws My interests again, and nothing else, so anything half-typed in the profile form stays.

- Runs when:
  - js-event `click on [data-ac]`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#ciMine`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#ac-ci`

## `renderWaiting`

- Id: `careers-industry/assets/js/account.js#renderWaiting`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-renderWaiting` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws the page for an account waiting for approval, or one that wasn't approved: what the person told us, and things to do meanwhile.

- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.user`
  - global `CI.routes`
  - global `CI.acct.logout`
- Writes:
  - dom `#view`

## `renderAgree`

- Id: `careers-industry/assets/js/account.js#renderAgree`
- Page: `/codebase/careers-industry/assets/js/account/setup-and-career-interests/#fn-renderAgree` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/setup-and-career-interests.mdx`)

Draws the page that asks someone to agree to a changed privacy notice and terms of use before they go on.

- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#renderAccount`
- Reads:
  - global `D.privacy`
  - global `D.terms`
- Writes:
  - dom `#view`

## `$`

- Id: `careers-industry/assets/js/account.js#$`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Finds the first thing on the page that matches a selector.

- Runs when:
  - js-event `visibilitychange (coming back)`
  - js-event `hashchange`
  - js-event `change in #ac-ci-ask`
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `input (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `keydown Escape`
  - js-event `change (join role, proposal kind, directory filters)`
  - js-event `change on a photo box`
  - js-event `change on a logo box`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
- Called by:
  - `careers-industry/assets/js/account.js#ciRedraw`
  - `careers-industry/assets/js/account.js#clearBad`
  - `careers-industry/assets/js/account.js#closeModal`
  - `careers-industry/assets/js/account.js#dirCount`
  - `careers-industry/assets/js/account.js#drawDir`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#loadMyExpo`
  - `careers-industry/assets/js/account.js#modalBody`
  - `careers-industry/assets/js/account.js#openDelete`
  - `careers-industry/assets/js/account.js#openModal`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#renderTab`
  - `careers-industry/assets/js/account.js#showBad`
  - `careers-industry/assets/js/account.js#siErr`
  - `careers-industry/assets/js/account.js#siRender`
  - `careers-industry/assets/js/account.js#toast`
  - `careers-industry/assets/js/account.js#unsaved`
  - `careers-industry/assets/js/account.js#val`
- Reads:
  - dom `the root given, or the document`: `querySelector`
- Assumes:
  - Kept in a variable; the first match, or null.

## `$$`

- Id: `careers-industry/assets/js/account.js#$$`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Finds everything on the page that matches a selector, as a list.

- Runs when:
  - js-event `submit on ac- forms`
  - js-event `submit on ax- forms`
- Called by:
  - `careers-industry/assets/js/account.js#ciAskPicked.ids`
  - `careers-industry/assets/js/account.js#clearBad`
  - `careers-industry/assets/js/account.js#markSaved`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#syncHeaderAvatar`
  - `careers-industry/assets/js/account.js#unsaved`
- Reads:
  - dom `the root given, or the document`: `querySelectorAll`, as an array

## `esc`

- Id: `careers-industry/assets/js/account.js#esc`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-esc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Makes text safe to put in a page: the five characters that mean something in HTML become their codes.

- Runs when:
  - js-event `change on #f-expo-inv`
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `input in a password box`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
  - js-event `click on [data-ax="resend-verify"]`
- Called by:
  - `careers-industry/assets/js/account.js#adminTab`
  - `careers-industry/assets/js/account.js#advItem`
  - `careers-industry/assets/js/account.js#advRow`
  - `careers-industry/assets/js/account.js#advisingTab`
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#avatar`
  - `careers-industry/assets/js/account.js#ciBoxes`
  - `careers-industry/assets/js/account.js#ciGroups`
  - `careers-industry/assets/js/account.js#ciMine`
  - `careers-industry/assets/js/account.js#ciMine.chips`
  - `careers-industry/assets/js/account.js#comingRow`
  - `careers-industry/assets/js/account.js#dirNames`
  - `careers-industry/assets/js/account.js#drawDir`
  - `careers-industry/assets/js/account.js#evRow`
  - `careers-industry/assets/js/account.js#eventsTab`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#inqItem`
  - `careers-industry/assets/js/account.js#inqRow`
  - `careers-industry/assets/js/account.js#inviteTab`
  - `careers-industry/assets/js/account.js#jobRow`
  - `careers-industry/assets/js/account.js#jobsTab`
  - `careers-industry/assets/js/account.js#loadAccount`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#movePanel`
  - `careers-industry/assets/js/account.js#myExpoCard`
  - `careers-industry/assets/js/account.js#openStudent`
  - `careers-industry/assets/js/account.js#orgPublic`
  - `careers-industry/assets/js/account.js#orgPublic.grp`
  - `careers-industry/assets/js/account.js#orgTab`
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#profileTab.fileRow`
  - `careers-industry/assets/js/account.js#propsTab`
  - `careers-industry/assets/js/account.js#pwField`
  - `careers-industry/assets/js/account.js#qRow`
  - `careers-industry/assets/js/account.js#refreshTabs`
  - `careers-industry/assets/js/account.js#renderAccount`
  - `careers-industry/assets/js/account.js#renderAgree`
  - `careers-industry/assets/js/account.js#renderBlocked`
  - `careers-industry/assets/js/account.js#renderInterestsAsk`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderJoin.roleCard`
  - `careers-industry/assets/js/account.js#renderSetup`
  - `careers-industry/assets/js/account.js#renderSignin`
  - `careers-industry/assets/js/account.js#renderWaiting`
  - `careers-industry/assets/js/account.js#revSessionItem`
  - `careers-industry/assets/js/account.js#reviewsTab`
  - `careers-industry/assets/js/account.js#reviewsTab.booked`
  - `careers-industry/assets/js/account.js#reviewsTab.item`
  - `careers-industry/assets/js/account.js#saveApps`
  - `careers-industry/assets/js/account.js#saveSaved`
  - `careers-industry/assets/js/account.js#savedTab`
  - `careers-industry/assets/js/account.js#securityTab`
  - `careers-industry/assets/js/account.js#siErr`
  - `careers-industry/assets/js/account.js#stat`
  - `careers-industry/assets/js/account.js#syncHeaderAvatar`
  - `careers-industry/assets/js/account.js#taskRow`
- Assumes:
  - PURE. Escapes & < > " and ' for HTML; null and undefined become an empty string.

## `safeUrl`

- Id: `careers-industry/assets/js/account.js#safeUrl`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-safeUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Checks that a web address is one the page may link to, and hands back an empty string for anything else, such as a `javascript:` address.

- Called by:
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#ciMine.chips`
  - `careers-industry/assets/js/account.js#dirNames`
  - `careers-industry/assets/js/account.js#jobRow`
  - `careers-industry/assets/js/account.js#loadJobs`
- Assumes:
  - PURE. Keeps http(s), mailto:, tel:, #, / and ? addresses and relative ones; drops any other scheme, control characters, and a start of two slashes or backslashes.

## `api`

- Id: `careers-industry/assets/js/account.js#api`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-api` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Sends one request to the plugin's REST API and hands back its answer, or an error carrying the server's message.

- Runs when:
  - js-event `visibilitychange (coming back)`
  - js-event `change on #f-expo-inv`
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `change on a photo box`
  - js-event `change on a logo box`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
  - js-event `click on [data-ax="resend-verify"]`
- Calls:
  - `careers-industry/assets/js/site.js#ciRestUrl`
- Called by:
  - `careers-industry/assets/js/account.js#loadAccount`
  - `careers-industry/assets/js/account.js#loadAdmin`
  - `careers-industry/assets/js/account.js#loadDir`
  - `careers-industry/assets/js/account.js#loadJobs`
  - `careers-industry/assets/js/account.js#loadMyExpo`
  - `careers-industry/assets/js/account.js#openStudent`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#saveApps`
  - `careers-industry/assets/js/account.js#saveNotes`
  - `careers-industry/assets/js/account.js#saveSaved`
- Reads:
  - global `CI.rest`: kept as `REST`
  - global `CI.nonce`: sent as `X-WP-Nonce`
- Sends:
  - http `the REST API, ci/v1`: `fetch` through `window.ciRestUrl`: GET without a body, POST with one, or `opts.method`; JSON or FormData; `cache: no-store`, same-origin credentials, `keepalive` when asked
- Assumes:
  - A status that is not OK rejects with an Error carrying the answer's `message`, its `data` (or `{}`) and `status`; an answer that is not JSON reads as `{}`.
  - Also handed to `CI_INTERESTS.sender` (interests.js) on the file's top level, which calls it for one Career Interest change at a time.

## `toast`

- Id: `careers-industry/assets/js/account.js#toast`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-toast` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Shows a short message at the edge of the screen for about three seconds.

- Runs when:
  - js-event `change on #f-expo-inv`
  - js-event `click on [data-ac]`
  - js-event `change (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `change on a photo box`
  - js-event `change on a logo box`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
  - js-event `click on [data-ax="resend-verify"]`
- Calls:
  - `careers-industry/assets/js/account.js#$`
- Called by:
  - `careers-industry/assets/js/account.js#done`
  - `careers-industry/assets/js/account.js#loadAccount`
  - `careers-industry/assets/js/account.js#saveApps`
  - `careers-industry/assets/js/account.js#saveSaved`
- Reads:
  - dom `#toast`: printed by careers-industry/inc/parts.php
- Writes:
  - dom `#toast`: its HTML and the `show` class, taken off 3.2 seconds later
  - global `toastT`: the timer
- Assumes:
  - The message is HTML: callers escape what came from outside.

## `isoDay`

- Id: `careers-industry/assets/js/account.js#isoDay`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-isoDay` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Writes a date as `YYYY-MM-DD` in the person's own time zone, today's when none is given.

- Runs when:
  - js-event `click on [data-ac]`
  - js-event `submit on ac- forms`
- Called by:
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#jobRow`
- Assumes:
  - Reads the clock when no date is given; the browser's own time zone.

## `fmtDate`

- Id: `careers-industry/assets/js/account.js#fmtDate`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-fmtDate` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Writes a date the short way, like "Feb 9", adding the year only when it isn't this year.

- Called by:
  - `careers-industry/assets/js/account.js#ago`
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#inqItem`
  - `careers-industry/assets/js/account.js#inviteTab`
  - `careers-industry/assets/js/account.js#jobRow`
  - `careers-industry/assets/js/account.js#jobsTab`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#profileTab.fileRow`
  - `careers-industry/assets/js/account.js#propsTab`
- Assumes:
  - A number is a Unix timestamp; text is read as its first 10 characters, at noon. The year shows only when it is not this year.

## `size`

- Id: `careers-industry/assets/js/account.js#size`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-size` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Writes a file's size in KB, or in MB once it is over one megabyte.

- Called by:
  - `careers-industry/assets/js/account.js#profileTab.fileRow`
- Assumes:
  - PURE.

## `initials`

- Id: `careers-industry/assets/js/account.js#initials`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-initials` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Makes a person's or organization's initials, for the round badge shown when there is no picture.

- Called by:
  - `careers-industry/assets/js/account.js#avatar`
  - `careers-industry/assets/js/account.js#orgPublic`
  - `careers-industry/assets/js/account.js#syncHeaderAvatar`
- Assumes:
  - PURE.

## `phead`

- Id: `careers-industry/assets/js/account.js#phead`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-phead` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Builds the top of each page: the trail back to Home, a small line above the title, the title and an introduction.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#loadAccount`
  - `careers-industry/assets/js/account.js#renderAccount`
  - `careers-industry/assets/js/account.js#renderAgree`
  - `careers-industry/assets/js/account.js#renderBlocked`
  - `careers-industry/assets/js/account.js#renderInterestsAsk`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderSetup`
  - `careers-industry/assets/js/account.js#renderSignin`
  - `careers-industry/assets/js/account.js#renderWaiting`
- Reads:
  - global `CI.home`
- Sends:
  - output `returned HTML`: section.phead: crumbs, eyebrow, h1, lede and any extra HTML

## `field`

- Id: `careers-industry/assets/js/account.js#field`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-field` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Builds one form field: its label, its box (a text box, a menu or a larger text area) and an empty place for its error.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#appsTab`
  - `careers-industry/assets/js/account.js#inqItem`
  - `careers-industry/assets/js/account.js#inviteTab`
  - `careers-industry/assets/js/account.js#jobsTab`
  - `careers-industry/assets/js/account.js#movePanel`
  - `careers-industry/assets/js/account.js#openDelete`
  - `careers-industry/assets/js/account.js#orgPublic`
  - `careers-industry/assets/js/account.js#overview2`
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#propsTab`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderSetup`
  - `careers-industry/assets/js/account.js#revSessionItem`
  - `careers-industry/assets/js/account.js#securityTab`
  - `careers-industry/assets/js/account.js#studentsTab`
- Sends:
  - output `returned HTML`: div.field#ff-<id> with a label, a select, textarea or input #f-<id>, and an empty .err
- Assumes:
  - The id, `o.type`, `o.rows`, `o.ac` and `o.extra` go in as they are; callers pass the file's own text. The label, hint, value, `ph` and the menu's choices are escaped.

## `val`

- Id: `careers-industry/assets/js/account.js#val`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-val` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Reads what is typed or chosen in the field `f-<id>`, without spaces at the ends.

- Runs when:
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `change (join role, proposal kind, directory filters)`
  - js-event `click on [data-ax]`
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#f-<id>`: its value, trimmed

## `clearBad`

- Id: `careers-industry/assets/js/account.js#clearBad`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-clearBad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Clears every error shown in a form before it is checked again.

- Runs when:
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `.field.bad, .ac-err and [data-err] in the form`: marks and messages cleared

## `showBad`

- Id: `careers-industry/assets/js/account.js#showBad`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-showBad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Shows each error beside its field and moves focus to the first field with one.

- Runs when:
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `submit on ax- forms`
- Calls:
  - `careers-industry/assets/js/account.js#$`
- Called by:
  - `careers-industry/assets/js/account.js#siErr`
- Reads:
  - dom `#ff-<key> or [data-err="<key>"] in the form`
- Writes:
  - dom `the matching fields`: `bad` class and message; focus on the first
- Assumes:
  - An empty or missing `fields` shows nothing; callers show the server's message themselves when `fields` has no keys.

## `busy`

- Id: `careers-industry/assets/js/account.js#busy`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-busy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Turns a button off while something is sent, with words like "Saving…", and back on afterwards with its own label.

- Runs when:
  - js-event `change (student forms)`
  - js-event `submit on #rev-edit-f`
  - js-event `submit on ac- forms`
  - js-event `change on a photo box`
  - js-event `change on a logo box`
  - js-event `submit on ax- forms`
- Called by:
  - `careers-industry/assets/js/account.js#done`
  - `careers-industry/assets/js/account.js#fail`
- Writes:
  - dom `the button`: `disabled`, its text, and `data-label` to put it back

## `years`

- Id: `careers-industry/assets/js/account.js#years`
- Page: `/codebase/careers-industry/assets/js/account/shared/#fn-years` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/shared.mdx`)

Makes a list of years for a menu, from one year to another.

- Called by:
  - `careers-industry/assets/js/account.js#profile2`
  - `careers-industry/assets/js/account.js#profileTab`
  - `careers-industry/assets/js/account.js#renderJoin`
  - `careers-industry/assets/js/account.js#renderSetup`
  - `careers-industry/assets/js/account.js#studentsTab`
- Assumes:
  - PURE.

## `signinTo`

- Id: `careers-industry/assets/js/account.js#signinTo`
- Page: `/codebase/careers-industry/assets/js/account/sign-in/#fn-signinTo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/sign-in.mdx`)

Works out where to send a person once they are signed in: the page named in `?to=`, if it is on this site, or else Your Account. While Coming Soon mode is on, the fallback is the home page instead.

- Runs when:
  - js-event `submit on ax- forms`
- Called by:
  - `careers-industry/assets/js/account.js#renderSignin`
- Reads:
  - request `to`: from `location.search`
  - global `CI.acct.account`: the fallback with Coming Soon mode off
  - global `CI.acct.soon`
  - global `CI.home`: the fallback while Coming Soon mode is on

## `netidUrl`

- Id: `careers-industry/assets/js/account.js#netidUrl`
- Page: `/codebase/careers-industry/assets/js/account/sign-in/#fn-netidUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/sign-in.mdx`)

Makes the Illinois Login link, asking it to come back to a given page.

- Called by:
  - `careers-industry/assets/js/account.js#renderSignin`
- Reads:
  - global `CI.acct.netid`

## `localUrl`

- Id: `careers-industry/assets/js/account.js#localUrl`
- Page: `/codebase/careers-industry/assets/js/account/sign-in/#fn-localUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/sign-in.mdx`)

Makes the "sign in with a site account" link, asking WordPress's own sign-in page to come back to a given page while Coming Soon mode is on.

- Called by:
  - `careers-industry/assets/js/account.js#renderSignin`
- Reads:
  - global `CI.acct.local`
  - global `CI.acct.soon`

## `renderSignin`

- Id: `careers-industry/assets/js/account.js#renderSignin`
- Page: `/codebase/careers-industry/assets/js/account/sign-in/#fn-renderSignin` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/sign-in.mdx`)

Draws the Sign In page: the NetID card, the email-and-password card, and the links under them. Someone already signed in sees a Continue button instead.

- Runs when:
  - page-load `the Sign In page`: the file's last line, by the `#view` element's `data-view`
- Calls:
  - `careers-industry/assets/js/account.js#phead`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#signinTo`
  - `careers-industry/assets/js/account.js#netidUrl`
  - `careers-industry/assets/js/account.js#localUrl`
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#tsMount`
  - `careers-industry/assets/js/account.js#get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.me`
  - request `m`
  - request `u`
  - request `t`
  - request `email`
  - global `CI.acct`: `logout`, `shib`, `privacy`, `terms`, `local`
  - global `MSGS`
- Writes:
  - global `SI`: `step`, `welcome`, `email`, `msg`
  - dom `#view`

## `jobRow`

- Id: `careers-industry/assets/js/account.js#jobRow`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-jobRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one role from the job board: its badge, kind, apply-by date, title, company and place, a link to the posting, and its buttons.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#isoDay`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#tag`
  - `careers-industry/assets/js/account.js#safeUrl`
- Called by:
  - `careers-industry/assets/js/account.js#overviewTab`
  - `careers-industry/assets/js/account.js#savedTab`
- Reads:
  - global `D.saved`
  - global `D.apps`
- Sends:
  - output `returned HTML`: div.ac-item

## `savedTab`

- Id: `careers-industry/assets/js/account.js#savedTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-savedTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws Saved jobs: the saved roles still on the job board, and, apart, the ones no longer listed.

- Calls:
  - `careers-industry/assets/js/account.js#jobByKey`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#jobRow`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.saved`
  - global `D.apps`
  - global `JOBS_LOADED`
  - global `CI.routes.jobs`
- Sends:
  - output `returned HTML`: the Saved jobs tab

## `appsTab`

- Id: `careers-industry/assets/js/account.js#appsTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-appsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws the application tracker: a count per stage, a small form to add one, and each application with its note, its stage and Remove.

- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#isoDay`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#safeUrl`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#empty`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.apps`
  - global `STAGES`
- Sends:
  - output `returned HTML`: the Applications tab

Known quirks:

- **dead-code, open** (`account-apps-tab-order-unused`, found batch 6 (theme JavaScript)): appsTab builds `order`, the list of stage keys, and never uses it.

  Evidence: careers-industry/assets/js/account.js:486 (`var order = STAGES.map(...)`); nothing in appsTab (483-497) reads `order`.

## `eventsTab`

- Id: `careers-industry/assets/js/account.js#eventsTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-eventsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws Events: the person's sign-ups with Cancel, the Events still open for sign-up, and their Past ones.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: reads the Your sign-ups items through their `ev-cancel` button
- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#empty`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.signups`
  - global `D.events`
  - global `CI.routes.events`
- Sends:
  - output `returned HTML`: the Events tab

## `revSessionItem`

- Id: `careers-industry/assets/js/account.js#revSessionItem`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-revSessionItem` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one of a student's Review Sessions: who, when and where, what they share, the Reviewer's notes, and Edit and Cancel, with the Edit form under it when it is open.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "a student books and cancels a Slot from the Event's page" presses `.rev-cancel`
- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#field`
- Called by:
  - `careers-industry/assets/js/account.js#reviewsTab`
- Reads:
  - global `REVEDIT`
  - global `D.files`
- Sends:
  - output `returned HTML`: div.ac-item.rev-session, and the #rev-edit-f form when open

## `reviewsTab`

- Id: `careers-industry/assets/js/account.js#reviewsTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-reviewsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws Portfolio reviews: a student's own Review Sessions, and a Reviewer's Review Events with the students booked with them.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a reviewer's account lists their sign-ups on a Portfolio reviews tab"
  - test `tests/e2e/specs/50-analytics.spec.js`: "a Reviewer with a booked Review Session is paused on the Reviews tab"
- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#revSessionItem`
  - `careers-industry/assets/js/account.js#reviewsTab.item`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.reviews`
  - global `CI.routes.reviews`
- Sends:
  - output `returned HTML`: the Portfolio reviews tab

## `reviewsTab.booked`

- Id: `careers-industry/assets/js/account.js#reviewsTab.booked`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-reviewsTab-booked` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws the students booked with a Reviewer at one Review Event: when, who, their areas and note, Zoom, their link and portfolio, and Cancel this review.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
- Called by:
  - `careers-industry/assets/js/account.js#reviewsTab.item`
- Sends:
  - output `returned HTML`: div.rev-booked marked `ph-no-capture` and `data-ci-private`, or ''

## `reviewsTab.item`

- Id: `careers-industry/assets/js/account.js#reviewsTab.item`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-reviewsTab-item` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one Review Event a Reviewer signed up for: their status, when, how many times they offered, who is booked, and a link to choose times.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#reviewsTab.booked`
- Called by:
  - `careers-industry/assets/js/account.js#reviewsTab`
- Reads:
  - global `REV_STATUS`
- Sends:
  - output `returned HTML`: div.ac-item

Known quirks:

- **question, open** (`account-pill-withdrawn-uncolored`, found batch 7 (theme styles, data, templates and patterns)): `account.css` colors `.ac-pill` for only eight statuses: pending, waitlist, approved, confirmed, declined, cancelled, expired and closed. A Reviewer's offer can be 'withdrawn', and that pill has the pill's shape but no background or color of its own.

  `reviewsTab.item` builds the pill's class straight from the server's status. CSS files have no units, so the note sits here.

  Evidence: account.css:62-65; account.js:516 (REV_STATUS includes withdrawn: 'Withdrawn') and 569 ('<span class="ac-pill ' + esc(x.status) + '">'). The Core plugin sets Reviewer status 'withdrawn' (careers-industry-core/inc/reviews/change.php:612).

## `advItem`

- Id: `careers-industry/assets/js/account.js#advItem`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-advItem` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one advising appointment or meeting: its status, kind, topic and format, its time, notes and Industry Relations' reply, and Change time and Cancel.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#movePanel`
- Called by:
  - `careers-industry/assets/js/account.js#advisingTab`
- Reads:
  - global `MOVE`
  - global `ADV_LABEL`
- Sends:
  - output `returned HTML`: div.ac-item#adv-<id>

## `movePanel`

- Id: `careers-industry/assets/js/account.js#movePanel`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-movePanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws the Change time panel: a day and a time from the open times, or "No other times are open right now".

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#field`
- Called by:
  - `careers-industry/assets/js/account.js#advItem`
- Reads:
  - global `MOVE`: `slots`, `day`, `err`
- Sends:
  - output `returned HTML`: div.ac-move, or the #ac-move-f form

## `inqItem`

- Id: `careers-industry/assets/js/account.js#inqItem`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-inqItem` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one inquiry a partner or alum sent: when, its subject and message, their follow-ups, and Add a follow-up.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#field`
- Called by:
  - `careers-industry/assets/js/account.js#advisingTab`
- Reads:
  - global `FU_OPEN`
- Sends:
  - output `returned HTML`: div.ac-item#inq-<id>

## `advisingTab`

- Id: `careers-industry/assets/js/account.js#advisingTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-advisingTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws the Advising tab: a student's career advising appointments, or a partner's or alum's meetings and inquiries.

- Runs when:
  - test `tests/e2e/specs/23-meetings.spec.js`: an employer partner or alum sees Your inquiries, not Career advising
- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#empty`
  - `careers-industry/assets/js/account.js#advItem`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#inqItem`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user.kind`
  - global `D.advising`
  - global `D.inquiries`
  - global `MEET_KINDS`
  - global `CI.routes`
- Sends:
  - output `returned HTML`: the Advising tab

Known quirks:

- **comment-mismatch, open** (`account-advising-tab-comment-says-faculty-inquiries`, found batch 6 (theme JavaScript)): The comment says faculty see inquiries, but the function returns before the inquiries part for faculty, and faculty have no Advising tab at all.

  Evidence: careers-industry/assets/js/account.js:614 ("faculty: inquiries"), 616 and 625 (`if (k === 'student' || k === 'faculty') return out;`). careers-industry-core/inc/accounts/rest.php (`if ( 'faculty' !== $k )` before the advising tab).

## `profileTab`

- Id: `careers-industry/assets/js/account.js#profileTab`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-profileTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws a student's Profile tab: their photo, their profile form, their resume and portfolio files, My interests, what they share with partners, and Delete account.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: counts the five sharing boxes and ticks the Career Interests one
- Calls:
  - `careers-industry/assets/js/account.js#photoSec`
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#years`
  - `careers-industry/assets/js/account.js#profileTab.fileRow`
  - `careers-industry/assets/js/account.js#ciSection`
  - `careers-industry/assets/js/account.js#fmtDate`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.user`
  - global `D.profile`
  - global `D.files`
  - global `D.fileSlots`
  - global `D.share`
  - global `D.shareItems`
  - global `MAJOR_OPTS`
  - global `THIS_YEAR`
- Sends:
  - output `returned HTML`: the student Profile tab

Known quirks:

- **text-mismatch, open** (`account-sharing-form-says-partners-open-soon`, found batch 6 (theme JavaScript)): The sharing form always says "Partner and alumni accounts open soon. Until then, only ID and GD faculty and Industry Relations can see what you share.", whatever CI.acct.extOpen says. Invited partners and alumni with directory access can already see shared profiles.

  Evidence: careers-industry/assets/js/account.js:663. careers-industry-core/inc/accounts/perms.php:32 (directory is on by default for faculty, employer, community and alumni), rest.php (Students tab for any approved user with cic_directory), and renderJoin's invitation path at account.js:1005-1016.

## `profileTab.fileRow`

- Id: `careers-industry/assets/js/account.js#profileTab.fileRow`
- Page: `/codebase/careers-industry/assets/js/account/student-tabs/#fn-profileTab-fileRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/student-tabs.mdx`)

Draws one file's row on the Profile tab: its name, size and date, Open, Upload or Replace, and Remove.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#fmtDate`
  - `careers-industry/assets/js/account.js#size`
- Called by:
  - `careers-industry/assets/js/account.js#profileTab`
- Reads:
  - global `D.files`
  - global `D.fileSlots`
- Sends:
  - output `returned HTML`: div.ac-file

## `dirCount`

- Id: `careers-industry/assets/js/account.js#dirCount`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-dirCount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Fills in the Students sharing number on the Overview tab.

- Runs when:
  - timer `setTimeout, 0`: from overview2
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#loadDir`
- Called by:
  - `careers-industry/assets/js/account.js#overview2`
- Reads:
  - dom `[data-dirn]`
  - global `D.studentTerms`
  - global `D.user.kind`
  - global `DIR.list`
- Writes:
  - dom `[data-dirn]`

## `loadDir`

- Id: `careers-industry/assets/js/account.js#loadDir`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-loadDir` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Loads the list of students sharing, once per page load, then runs what was waiting for it.

- Calls:
  - `careers-industry/assets/js/account.js#api`
- Called by:
  - `careers-industry/assets/js/account.js#dirCount`
  - `careers-industry/assets/js/account.js#studentsTab`
- Reads:
  - global `DIR.list`
- Writes:
  - global `DIR.list`
  - global `DIR.err`
- Sends:
  - http `GET /ci/v1/directory`

## `studentsTab`

- Id: `careers-industry/assets/js/account.js#studentsTab`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-studentsTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Draws the Students tab: the terms to agree to first, or the search, the filters and a place for the list.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: "a partner on the Students tab…": the list is inside `[data-ci-private]`
- Calls:
  - `careers-industry/assets/js/account.js#sec`
  - `careers-industry/assets/js/account.js#loadDir`
  - `careers-industry/assets/js/account.js#drawDir`
  - `careers-industry/assets/js/account.js#openDeep`
  - `careers-industry/assets/js/account.js#field`
  - `careers-industry/assets/js/account.js#years`
  - `careers-industry/assets/js/account.js#dirOpts`
- Called by:
  - `careers-industry/assets/js/account.js#renderTab`
- Reads:
  - global `D.studentTerms`
  - global `D.user.kind`
  - global `DIR`
  - global `MAJOR_OPTS`
  - global `THIS_YEAR`
- Sends:
  - output `returned HTML`: the Students tab; the directory's section is marked `data-ci-private` and `ph-no-capture`, the terms screen is not
- Assumes:
  - The terms' HTML from the server goes in as it is.

## `dirOpts`

- Id: `careers-industry/assets/js/account.js#dirOpts`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-dirOpts` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Lists the Pathways or Industries for a filter menu, in order of name.

- Called by:
  - `careers-industry/assets/js/account.js#studentsTab`
- Reads:
  - global `D.ciOptions`

## `dirHas`

- Id: `careers-industry/assets/js/account.js#dirHas`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-dirHas` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Checks whether a student's list of ids holds the one a filter wants, or whether the filter is off.

- Called by:
  - `careers-industry/assets/js/account.js#drawDir`
- Assumes:
  - PURE.

## `dirNames`

- Id: `careers-industry/assets/js/account.js#dirNames`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-dirNames` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Writes a student's Pathways or Industries as a list of names, each a link to its page when it has one.

- Calls:
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#safeUrl`
- Called by:
  - `careers-industry/assets/js/account.js#dirInterests`
  - `careers-industry/assets/js/account.js#openStudent`
- Reads:
  - global `D.ciOptions`
- Sends:
  - output `returned HTML`: the names, linked where they have a page

## `dirInterests`

- Id: `careers-industry/assets/js/account.js#dirInterests`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-dirInterests` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Writes the Pathways and Industries lines on a student's card.

- Calls:
  - `careers-industry/assets/js/account.js#dirNames`
- Called by:
  - `careers-industry/assets/js/account.js#drawDir`
- Sends:
  - output `returned HTML`: the Pathways and Industries lines

## `drawDir`

- Id: `careers-industry/assets/js/account.js#drawDir`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-drawDir` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Draws the list of students that match the search and the filters, with a count and Open profile on each.

- Runs when:
  - timer `setTimeout, 150 ms`: after typing in #f-dir-q pauses
  - js-event `change (join role, proposal kind, directory filters)`
  - js-event `input in #f-dir-q`
- Calls:
  - `careers-industry/assets/js/account.js#$`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#dirHas`
  - `careers-industry/assets/js/account.js#dirInterests`
  - `careers-industry/assets/js/account.js#empty`
- Called by:
  - `careers-industry/assets/js/account.js#studentsTab`
- Reads:
  - global `DIR`
  - global `SHARE_LABEL`
- Writes:
  - dom `#ax-dir`

## `openDeep`

- Id: `careers-industry/assets/js/account.js#openDeep`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-openDeep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Opens the student named by `?student=` in the address, once, then takes it out of the address.

- Runs when:
  - timer `setTimeout, 0`: from studentsTab, once the list is loaded
- Calls:
  - `careers-industry/assets/js/account.js#openStudent`
  - `careers-industry/assets/js/account.js#get`
- Called by:
  - `careers-industry/assets/js/account.js#studentsTab`
- Reads:
  - request `student`
  - global `DEEP_DONE`
  - global `DIR.err`
- Writes:
  - global `DEEP_DONE`
  - other `the address`: `student` taken out with `history.replaceState`

## `openStudent`

- Id: `careers-industry/assets/js/account.js#openStudent`
- Page: `/codebase/careers-industry/assets/js/account/students-directory/#fn-openStudent` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/account/students-directory.mdx`)

Opens a student's profile in a dialog: their files, email and phone, Career Interests, portfolio link, and about, experience and education.

- Runs when:
  - js-event `click on [data-ax]`
- Calls:
  - `careers-industry/assets/js/account.js#openModal`
  - `careers-industry/assets/js/account.js#api`
  - `careers-industry/assets/js/account.js#esc`
  - `careers-industry/assets/js/account.js#dirNames`
  - `careers-industry/assets/js/account.js#modalBody`
- Called by:
  - `careers-industry/assets/js/account.js#openDeep`
- Sends:
  - http `GET /ci/v1/directory/<id>`: the server records the view
