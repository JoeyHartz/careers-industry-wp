# tools/fonts/build.py

The Python script that turns the four original font files in tools/fonts/src into the theme's trimmed WOFF2 web fonts.

The site's fonts, Fraunces and Inter Tight, come as big font files that hold every weight, many alphabets and extra drawing notes. A browser would download all of that before it could draw a heading. This Python script makes each one small: it fixes the font's adjustable settings the site doesn't use, keeps only the letters the site needs, and saves the result as a compressed WOFF2 web font in the theme.

Page: `/codebase/checking-and-shipping/tools/fonts/build/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/fonts/build.mdx`)

Documented: 0. With facts: 0.
