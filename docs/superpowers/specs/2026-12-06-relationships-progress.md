# Relationships build: progress log

The handoff between sessions building [the relationships brief](2026-12-06-relationships-design.md). Each session adds one entry at the end when it finishes, or when it stops early. Read the whole log before planning.

Each entry has:

- **Phase and date**, and the pull request (draft or ready).
- **Shipped:** what the phase built, in a few lines.
- **Rulings:** every ruling from the session's ledger, as written there.
- **Parked or left over:** findings parked at the review cap, and anything unfinished.
- **For the next phase:** names, routes, keys or patterns the next session should reuse.

## Entries

### Phase 1: Pay on submitted jobs (2026-12-06)

**Pull request:** [JoeyHartz/careers-industry-wp#56](https://github.com/JoeyHartz/careers-industry-wp/pull/56) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-06-relationships-phase-1-pay.md`](../plans/2026-12-06-relationships-phase-1-pay.md). Branch `claude/eloquent-fermat-vjbkfy`.

**Shipped:**

- Pay is required on jobs sent through the site. The partner form and `POST /ci/v1/me/jobs` need a minimum ("Pay from", `payMin`), an optional maximum ("Pay to", `payMax`), a period ("Paid", `payPeriod`: `hour` or `year`) and benefits ("Benefits", `benefits`, at most 200 characters). Each missing or wrong field gets its own message, in the browser and in the 400's `data.fields`.
- The rules are two pure functions in `careers-industry-core/inc/accounts/submissions.php`: `cic_pay_fields( array $in, bool $required )` returns `[ $fields, $errors ]`, and `cic_pay_text( $min, $max, $period )` gives the pay line (`$24–28/hr`, `$60,000–75,000/yr`).
- New jobs store `cic_pay_min`, `cic_pay_max`, `cic_pay_period` and `cic_benefits`, mapped by the constant `CIC_JOB_PAY_META`. The old free-text `cic_pay` stays for jobs from before.
- `cic_job_data()` gives `payMin`, `payMax`, `payPeriod`, `benefits` and a `pay` line. The feed (`GET /ci/v1/jobs`) adds `pay_min`, `pay_max` (numbers or `null`), `pay_period` and `benefits` to partner jobs.
- The job drawer shows a BENEFITS row after PAY.
- In the review queue, staff edit the four fields (`e_pay_min`, `e_pay_max`, `e_pay_period`, `e_benefits`). A bad value refuses the approval with a message naming each bad box, and nothing is saved. A job from before can be approved with pay left blank, and its old pay shows in "Pay (as submitted)" (`e_pay`).
- Tests: checks in `dev/checks.php`, and the end-to-end spec `40-job-pay` with the helper routes `job-pay-old`, `job-pay-approve` and `job-pay-reset`. Docs: Codebase pages and facts, the "Pay on submitted jobs" section in `docs/developing.md`, and `docs/agents/`.

**Rulings:**

1. Benefits are required, like pay and period: the brief lists them as part of required pay. A partner with none writes "None".
2. Partner jobs keep a `pay` string in `cic_job_data()` and the feed, made by `cic_pay_text()`. The structured `pay_min`, `pay_max`, `pay_period` and `benefits` are added beside it, so cards, the drawer and feed readers work unchanged. If only structured fields are wanted, that is a small feed change.
3. Old jobs keep their free-text `cic_pay`, which is used only when a job has no `cic_pay_min`. In the feed their new keys are `null` or `""`.
4. In review:
   - Pay and period must stay on a job that has the new pay.
   - A job from before may stay blank, with the old `e_pay` shown, or be filled in and then checked.
   - A failed check refuses the approval.
   - Declining ignores pay edits.
   - The refusal names every bad box ("Pay from: …"), joined in one message. This last point was added after the final review.
5. Numbers: `$`, commas and spaces are ignored. Up to two decimals are allowed. The figure must be above 0 and at most 10,000,000. Dollars only.
6. The privacy export lists the new keys through its existing `cic_*` dump ("Pay min", "Pay max", "Pay period", "Benefits"). `privacy.php` is unchanged, following its policy.
7. No email changes: no job email showed pay before.
8. The work was built in a worktree branch, `relationships-phase-1-pay`, and pushed to the session's branch `claude/eloquent-fermat-vjbkfy`, because that branch was checked out in the main checkout, which the isolated session may not touch.
9. In the plan's Task 2, an end-to-end helper route `job-pay-approve` calls `cic_sub_decide( id, true, '', [] )`, because the queue UI came in Task 3.
10. PHPCS's WordPress standards weren't registered in this container's `vendor/`, so `installed_paths` was set locally with `phpcs --config-set`. This affects only this environment, not CI.
11. `job-pay-reset` also deletes test jobs by the title prefix "E2E job pay ", to clean up leftovers from failed runs. Test-only.
12. The review queue's period select has the aria-label "Paid", the plan's form label, since the plan named none for it.
13. The mapping from pay names to meta keys is one constant, `CIC_JOB_PAY_META`, shared by the route and `cic_sub_decide()`.
14. Faculty must give pay too. `cic_job_fields()` applies to every job sent through the site, and `cic_can( …, 'job' )` includes faculty. The brief says "jobs partners submit". The cost: a faculty member forwarding a posting must give pay and benefits. This can be narrowed later.
15. When an approval is refused, the staff's other typed edits on that card are lost, because the queue redraws from the stored job. This is left as a follow-up: it is staff-only and rare, and the message says what to fix.
16. Some minor test findings are left as they are, triaged by the final review as not affecting users:
    - the order check in `cic_sub_decide()` covers only the status write and `wp_update_post`;
    - spec 40's `queued` helper puts a title straight into a CSS selector;
    - the drawer's `<b>` assertion can't test escaping, because the server strips tags first.
    (Checks for leading zeros and a trailing point were added.)
17. After repeated local runs, `11-admin-workflow` "advising requests can be filtered and searched" failed: it expects at most 2 rows and got 4. The likely cause is rows left on the one local test site. It passed in the full four-shard run, and the fix touches no advising code. CI runs it on a fresh site.

**Parked or left over:**

- The lost-edits follow-up (ruling 15).
- Partners still don't see pay in their own Jobs list in the account. It never showed pay, and the brief didn't ask for it.
- The cached `cic_jobsub_public` list can lack the new keys for up to an hour after the release. It is cleared by any job change.

**For the next phase:**

- Phase 2 doesn't build on this one. Phase 9's saved jobs report can read pay through `cic_job_data()` (`payMin`, `payMax`, `payPeriod`, `benefits`, `pay`). Never read `cic_pay` directly.
- End-to-end on this container: the Docker daemon isn't running at start. Start it with `dockerd &`, then run `npm run e2e:start` from the worktree; the stack mounts the worktree it was started from.
- Running every shard on one site works (588 passed), but repeated runs leave rows that some specs count.
- Run `vendor/bin/phpcs --config-set installed_paths ../../wp-coding-standards/wpcs,../../phpcsstandards/phpcsutils,../../phpcsstandards/phpcsextra` once if `phpcs -i` doesn't list WordPress.
- Pattern to reuse: put a feature's rules in pure functions in the module file and run them for real in `dev/checks.php` with `lift()`. Give the e2e spec its own seed and reset routes in `tests/e2e/mu-plugins/ci-e2e.php`, with a meta mark for cleanup.
