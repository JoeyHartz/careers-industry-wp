# tools/build-assets.sh

The shell script that makes a smaller copy of each of the theme's scripts and stylesheets for a release, with esbuild.

The theme's JavaScript and CSS files are written for people to read: long names, spaces, line breaks and notes. A browser needs none of that. This script makes a minified copy of each file, which downloads faster, and saves it beside the original as `name.min.js` or `name.min.css`.

Page: `/codebase/checking-and-shipping/tools/build-assets/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/build-assets.mdx`)

Documented: 0. With facts: 0.
