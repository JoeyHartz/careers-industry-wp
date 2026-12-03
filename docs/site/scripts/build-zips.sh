#!/usr/bin/env bash
# Zips the theme (careers-industry/) and the plugin (careers-industry-core/) into public/playground/, and copies
# playground/seed.php there, for the Playground component to install and run in the reader's browser. Only files git tracks go in, so a local build's .min.js and
# .min.css copies stay out: the theme then uses its source files (careers-industry/inc/setup.php, ci_asset()).
set -euo pipefail
site="$(cd "$(dirname "$0")/.." && pwd)"
repo="$(cd "$site/../.." && pwd)"
out="$site/public/playground"
mkdir -p "$out"
cd "$repo"
for dir in careers-industry careers-industry-core; do
  rm -f "$out/$dir.zip"
  git ls-files -z -- "$dir" | xargs -0 zip -q -X "$out/$dir.zip"
  echo "build-zips: $dir.zip ($(git ls-files -- "$dir" | wc -l | tr -d ' ') files)"
done
cp "$site/playground/seed.php" "$out/seed.php"
echo "build-zips: seed.php"
