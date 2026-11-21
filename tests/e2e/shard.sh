#!/usr/bin/env bash
# Prints the spec files for one of the three end-to-end shards (the End-to-end workflow runs each on its own test site,
# in parallel, each job with 20 minutes). Shards 1 and 2 list their specs, balanced by how long their tests take (measured
# on WordPress 6.6 in the development container, where a run is about 1.6 times quicker than on a CI runner): shard 1
# about 420 seconds (the accessibility spec, 07: about 95, the Expo's site spec, 27: about 55, the Expo Program, 28: about
# 35, and the Event sign-ups spec, 34: about 75), shard 2 about 420 (the Expo Attendees spec, 26: about 95, the Expo
# after spec, 30: about 65, Convert pages, 15: about 50, and the partner organizations spec, 32: about 90); shard 3 is
# every other spec, so a new spec is always run: the Portfolio reviews spec (22: about 115), the Review Events on Events
# spec (35: about 130, and it must stay on the same site after 22, which expects its seeded Review Events to have no
# Reviewers; Playwright runs a shard's files in name order), the Expo registrations (24) and Expo day (29) specs,
# Meetings, Site events (33: about 40) and Series and the Site calendar (36: about 50), about 415 in all. When a spec
# grows much slower, or a new one lands here, move one so the three stay about even.
# Usage: bash tests/e2e/shard.sh 1|2|3
set -euo pipefail
cd "$(dirname "$0")/specs"
ONE="07-accessibility 01-public 08-security 13-features-in-blocks 21-motion 16-privacy 18-layout 25-expo-pages 27-expo-site 28-expo-program 31-expo-return 34-event-sign-ups"
TWO="15-convert 02-snapshots 03-forms 04-accounts 05-permissions 06-admin 09-editing 10-emails 11-admin-workflow 12-blocks 14-site-parts 17-scripts 19-features 20-patterns 26-expo-attendees 30-expo-after 32-partner-orgs"
all() { for f in *.spec.js; do echo "${f%.spec.js}"; done; }
pick() { for s in $1; do [ -f "$s.spec.js" ] || { echo "No spec $s (update tests/e2e/shard.sh)" >&2; exit 1; }; echo "$s"; done; }
case "${1:-}" in
  1) pick "$ONE" ;;
  2) pick "$TWO" ;;
  3) all | grep -vxF -f <(printf '%s\n' $ONE $TWO) ;;
  *) echo "Usage: $0 1|2|3" >&2; exit 2 ;;
esac
