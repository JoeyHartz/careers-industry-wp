#!/usr/bin/env bash
# Minify the theme's scripts and styles into name.min.js / name.min.css next to the originals.
# The release workflow runs this before zipping; the theme serves the .min files when they exist
# (ci_asset() in inc/setup.php). The originals stay the ones to edit. Uses esbuild (installed, or via npx).
set -euo pipefail
cd "$(dirname "$0")/.."
if command -v esbuild >/dev/null 2>&1; then ES=esbuild
elif [ -x /opt/npm-tools/node_modules/.bin/esbuild ]; then ES=/opt/npm-tools/node_modules/.bin/esbuild
else ES="npx --yes esbuild@0.28.2"; fi
for f in careers-industry/assets/js/*.js careers-industry/assets/css/*.css; do
  case "$f" in *.min.js|*.min.css) continue ;; esac
  out="${f%.*}.min.${f##*.}"
  # keep license comments (/*! … */); target browsers from the last few years
  $ES "$f" --minify --legal-comments=inline --target=es2018,chrome90,firefox88,safari14 --log-level=warning --outfile="$out"
done
echo "Minified: $(ls careers-industry/assets/js/*.min.js careers-industry/assets/css/*.min.css | wc -l) files"
