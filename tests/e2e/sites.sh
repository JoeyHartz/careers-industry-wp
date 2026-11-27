#!/usr/bin/env bash
# Runs end-to-end shards on one computer, each on a test site of its own, side by side when more than one is named. The
# End-to-end workflow names one to a job: two sites share a two-processor runner badly (up to twice as slow on the
# newest WordPress, and tests failed on timing); a computer with more processors can take several. The first shard named gets the usual site (docker compose
# project ci-e2e, http://localhost:8888, results in e2e-results); the second ci-e2e-2 on port 8889 with e2e-results-8889;
# and so on (see docker-compose.yml and site.js).
#
# Usage: bash tests/e2e/sites.sh start|test|logs|stop <shard> [<shard> ...]   (the same shards, in the same order, each time)
#   start  starts a site for each shard and sets it up
#   test   runs each shard's specs (tests/e2e/shard.sh) on its site, all at once; fails if any shard failed
#   logs   saves each site's web server log and PHP debug log (wordpress-<shard>.log, debug-<shard>.log)
#   stop   stops the sites and deletes their data
set -euo pipefail
cd "$(dirname "$0")/../.."
CMD="${1:-}"
[ $# -ge 2 ] || { echo "Usage: $0 start|test|logs|stop <shard> [<shard> ...]" >&2; exit 2; }
shift
unset E2E_URL # each site's address comes from its port
COMPOSE=(docker compose -f tests/e2e/docker-compose.yml)

# the site of the k-th shard named (from 0)
site() {
  export E2E_PORT=$((8888 + $1))
  if [ "$1" = 0 ]; then export COMPOSE_PROJECT_NAME=ci-e2e; else export COMPOSE_PROJECT_NAME="ci-e2e-$(($1 + 1))"; fi
}
# each <function> <shard>...: the function for every shard at once, on its site, each line of output marked with its
# shard; fails if any of them failed
each() {
  local fn="$1" pids=() k=0 rc=0 s p
  shift
  for s in "$@"; do
    ( site "$k"; set -o pipefail; "$fn" "$s" 2>&1 | sed -u "s/^/[shard $s] /" ) &
    pids+=($!)
    k=$((k + 1))
  done
  for p in "${pids[@]}"; do wait "$p" || rc=1; done
  return "$rc"
}
setup() { bash tests/e2e/setup.sh; }
specs() {
  local list
  list="$(bash tests/e2e/shard.sh "$1" | tr '\n' ' ')"
  echo "Specs: $list"
  # shellcheck disable=SC2086 # one argument per spec
  npx playwright test --config tests/e2e/playwright.config.js $list
}
logs() {
  "${COMPOSE[@]}" logs wordpress > "wordpress-$1.log" 2>&1 || true
  "${COMPOSE[@]}" exec -T wordpress cat /var/www/html/wp-content/debug.log > "debug-$1.log" 2>/dev/null || true
}
down() { "${COMPOSE[@]}" down -v; }

case "$CMD" in
  start)
    # one after another: they share the images, and the first pulls them
    k=0
    for s in "$@"; do ( site "$k"; "${COMPOSE[@]}" up -d --wait ); k=$((k + 1)); done
    each setup "$@"
    ;;
  test) each specs "$@" ;;
  logs) each logs "$@" ;;
  stop) each down "$@" ;;
  *) echo "Usage: $0 start|test|logs|stop <shard> [<shard> ...]" >&2; exit 2 ;;
esac
