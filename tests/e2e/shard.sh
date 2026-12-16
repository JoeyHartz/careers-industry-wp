#!/usr/bin/env bash
# Prints the spec files for one of the four end-to-end shards. The End-to-end workflow runs each in a job of its own,
# on its own test site. Shards 1 to 3 list their specs; shard 4 is every other spec, so a new spec is always run.
#
# The lists are balanced by how long each spec's tests took on a CI runner, one site to a runner (run 45440110466,
# WordPress 7.1): about 460 seconds each, of about 1,840 in all. The slow specs: Review Events on Events (35: about 140), organizations (32: about
# 130), Portfolio reviews (22: about 130), Event sign-ups (34: about 120), Expo Attendees (26) and Expo after (30: about
# 105 each), the Expo's site (27: about 85), the Expo Program (28: about 80), Series and the Site calendar (36: about
# 75), accessibility (07: about 70) and Career Interests (38: about 65).
#
# Review Events on Events (35) must stay on the same site after Portfolio reviews (22), which expects its seeded Review
# Events to have no Reviewers: both are in shard 4, and Playwright runs a shard's files in name order. When a spec grows
# much slower, or new ones land in shard 4, move one so the four stay about even. The relationships specs 43 to 46 were
# spread over shards 1 to 3 when shard 4 ran past the 20-minute limit (about 1,000 seconds of tests). Again on 2026-12-16
# (run 49685690438), with specs 47 to 55 in shard 4: it had run 1,096 seconds by spec 49 when the limit stopped it, to
# shards 1 to 3's 747, 566 and 681. 48-saved-jobs (about 80) went to shard 1, 07-admin-look (about 160) and 42-contacts
# (about 85) to shard 2, and 41-relationships (about 55) and 47-people-known (about 90) to shard 3.
#
# Usage: bash tests/e2e/shard.sh 1|2|3|4
set -euo pipefail
cd "$(dirname "$0")/specs"
ONE="02-snapshots 03-forms 07-accessibility 08-security 12-blocks 25-expo-pages 28-expo-program 32-partner-orgs 33-site-events 37-pathways 40-copy-migration 44-relationships-import 48-saved-jobs"
TWO="05-permissions 06-admin 07-admin-look 09-editing 14-site-parts 20-patterns 27-expo-site 31-expo-return 34-event-sign-ups 36-series-and-site-calendar 39-pathway-pages 42-contacts 45-staff-tasks"
THREE="01-public 04-accounts 11-admin-workflow 16-privacy 17-scripts 19-features 24-expo-registrations 26-expo-attendees 30-expo-after 38-career-interests 41-relationships 43-relationships-page 46-event-plans 47-people-known"
all() { for f in *.spec.js; do echo "${f%.spec.js}"; done; }
pick() { for s in $1; do [ -f "$s.spec.js" ] || { echo "No spec $s (update tests/e2e/shard.sh)" >&2; exit 1; }; echo "$s"; done; }
case "${1:-}" in
  1) pick "$ONE" ;;
  2) pick "$TWO" ;;
  3) pick "$THREE" ;;
  4) all | grep -vxF -f <(printf '%s\n' $ONE $TWO $THREE) ;;
  *) echo "Usage: $0 1|2|3|4" >&2; exit 2 ;;
esac
