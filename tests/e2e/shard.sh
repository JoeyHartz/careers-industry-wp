#!/usr/bin/env bash
# Prints the spec files for one of the three end-to-end shards (the End-to-end workflow runs each on its own test site,
# in parallel). Shards 1 and 2 list their specs, balanced by how long they take: shard 1 about 390 seconds of tests (the
# Expo's pages and site specs, 25 and 27: about 90, the Expo Program spec, 28: about 100, and the Expo Return Invitations
# spec, 31: about 80, with the others at about 160), and shard 2 about 410 with the Expo Attendees spec (about 120 seconds
# alone) and the Expo after spec (30: about 130); shard 3 is every other spec, so a new spec is always run: the Portfolio
# reviews spec (about 160 seconds alone), Meetings, the Expo registrations spec (24), the Expo day spec (29: about
# 100) and the Events spec (33: about 90), about 420 in all. The timings of 28 to 31 are estimates from their size.
# Usage: bash tests/e2e/shard.sh 1|2|3
set -euo pipefail
cd "$(dirname "$0")/specs"
ONE="07-accessibility 01-public 08-security 13-features-in-blocks 21-motion 16-privacy 18-layout 25-expo-pages 27-expo-site 28-expo-program 31-expo-return"
TWO="15-convert 02-snapshots 03-forms 04-accounts 05-permissions 06-admin 09-editing 10-emails 11-admin-workflow 12-blocks 14-site-parts 17-scripts 19-features 20-patterns 26-expo-attendees 30-expo-after"
all() { for f in *.spec.js; do echo "${f%.spec.js}"; done; }
pick() { for s in $1; do [ -f "$s.spec.js" ] || { echo "No spec $s (update tests/e2e/shard.sh)" >&2; exit 1; }; echo "$s"; done; }
case "${1:-}" in
  1) pick "$ONE" ;;
  2) pick "$TWO" ;;
  3) all | grep -vxF -f <(printf '%s\n' $ONE $TWO) ;;
  *) echo "Usage: $0 1|2|3" >&2; exit 2 ;;
esac
