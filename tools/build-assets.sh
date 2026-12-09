#!/usr/bin/env bash
# Minify the theme's scripts and styles into name.min.js / name.min.css next to the originals.
# The release workflow runs this before zipping; the theme serves the .min files when they exist
# (ci_asset() in inc/setup.php). The originals stay the ones to edit. Uses esbuild (from package-lock.json via npm ci, else installed, else via npx).
set -euo pipefail
cd "$(dirname "$0")/.."
# the version pinned in package-lock.json (npm ci) first, so releases are built with exactly that esbuild
if [ -x node_modules/.bin/esbuild ]; then ES=node_modules/.bin/esbuild
elif command -v esbuild >/dev/null 2>&1; then ES=esbuild
elif [ -x /opt/npm-tools/node_modules/.bin/esbuild ]; then ES=/opt/npm-tools/node_modules/.bin/esbuild
else ES="npx --yes esbuild@0.28.2"; fi
for f in careers-industry/assets/js/*.js careers-industry/assets/js/sections/*.js careers-industry/assets/css/*.css; do
  case "$f" in *.min.js|*.min.css) continue ;; esac
  out="${f%.*}.min.${f##*.}"
  # keep license comments (/*! … */); target browsers from the last few years
  # a warning (a duplicate key, say) is a bug in the original: print it and fail, so the site job catches it
  log=$($ES "$f" --minify --legal-comments=inline --target=es2018,chrome90,firefox88,safari14 --log-level=warning --outfile="$out" 2>&1) || { printf '%s\n' "$log" >&2; exit 1; }
  if printf '%s' "$log" | grep -q '\[WARNING\]'; then printf '%s\n' "$log" >&2; warned=1; fi
done
if [ "${warned:-0}" = 1 ]; then echo "esbuild warned (above); fix the source" >&2; exit 1; fi
echo "Minified: $(ls careers-industry/assets/js/*.min.js careers-industry/assets/js/sections/*.min.js careers-industry/assets/css/*.min.css | wc -l) files"
