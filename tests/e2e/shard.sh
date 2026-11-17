#!/usr/bin/env bash
# Prints the spec files for one of the three end-to-end shards (the End-to-end workflow runs each on its own test site,
# in parallel). Shards 1 and 2 list their specs, balanced by how long they take (about 100 seconds of tests each);
# shard 3 is every other spec, so a new spec is always run. Usage: bash tests/e2e/shard.sh 1|2|3
set -euo pipefail
cd "$(dirname "$0")/specs"
ONE="07-accessibility 01-public 08-security"
TWO="15-convert 02-snapshots 03-forms 04-accounts 05-permissions 06-admin 09-editing 10-emails 11-admin-workflow"
all() { for f in *.spec.js; do echo "${f%.spec.js}"; done; }
pick() { for s in $1; do [ -f "$s.spec.js" ] || { echo "No spec $s (update tests/e2e/shard.sh)" >&2; exit 1; }; echo "$s"; done; }
case "${1:-}" in
  1) pick "$ONE" ;;
  2) pick "$TWO" ;;
  3) all | grep -vxF -f <(printf '%s\n' $ONE $TWO) ;;
  *) echo "Usage: $0 1|2|3" >&2; exit 2 ;;
esac
