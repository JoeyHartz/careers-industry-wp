#!/usr/bin/env bash
# Prints the spec files for one of the six end-to-end shards. The End-to-end workflow runs each in a job of its own,
# on its own test site. Shards 1 to 5 list their specs; shard 6 is every other spec, so a new spec is always run.
#
# The lists are balanced by how long each spec's tests took on a CI runner, one site to a runner (run 49689478443,
# 2026-12-16, the last on four shards): from about 430 to 540 seconds each, of about 3,030 in all, plus about 90 seconds a job to
# start its site. The slow specs: the relationships import (44: about 160), organizations (32: about 145), staff tasks
# (45: about 140), Review Events on Events (35) and the admin's look (07-admin-look: about 135 each), Event sign-ups (34:
# about 125), Series and the Site calendar (36: about 105), Portfolio reviews (22), Expo after (30) and event plans (46:
# about 105 each) and Expo Attendees (26: about 100).
#
# Review Events on Events (35) must stay on the same site after Portfolio reviews (22), which expects its seeded Review
# Events to have no Reviewers: both are in shard 6, and Playwright runs a shard's files in name order. When a spec grows
# much slower, or new ones land in shard 6, move one so the six stay about even. History: shard 4 of four ran past the
# 20-minute job limit twice (about 1,000 seconds of tests with the relationships specs, then 1,096 by spec 49 in run
# 49685690438), and on 2026-12-16 the suite went from four shards to six, so a run takes about 11 minutes, not 16.
#
# Usage: bash tests/e2e/shard.sh 1|2|3|4|5|6
set -euo pipefail
cd "$(dirname "$0")/specs"
ONE="01-public 02-snapshots 09-editing 18-layout 24-expo-registrations 40-copy-migration 44-relationships-import 47-people-known 48-saved-jobs 49-knowledge-pages"
TWO="05-permissions 07-admin-look 10-emails 15-convert 21-motion 23-meetings 33-site-events 42-contacts 43-relationships-page 50-analytics 54-application-tracking"
THREE="06-admin 07-accessibility 11-admin-workflow 16-privacy 25-expo-pages 26-expo-attendees 29-expo-day 32-partner-orgs 40-job-pay"
FOUR="03-forms 08-security 13-features-in-blocks 14-site-parts 27-expo-site 34-event-sign-ups 38-career-interests 45-staff-tasks 51-home"
FIVE="04-accounts 17-scripts 19-features 28-expo-program 30-expo-after 31-expo-return 36-series-and-site-calendar 46-event-plans 52-pathways-admin 55-trends"
all() { for f in *.spec.js; do echo "${f%.spec.js}"; done; }
pick() { for s in $1; do [ -f "$s.spec.js" ] || { echo "No spec $s (update tests/e2e/shard.sh)" >&2; exit 1; }; echo "$s"; done; }
case "${1:-}" in
  1) pick "$ONE" ;;
  2) pick "$TWO" ;;
  3) pick "$THREE" ;;
  4) pick "$FOUR" ;;
  5) pick "$FIVE" ;;
  6) all | grep -vxF -f <(printf '%s\n' $ONE $TWO $THREE $FOUR $FIVE) ;;
  *) echo "Usage: $0 1|2|3|4|5|6" >&2; exit 2 ;;
esac
