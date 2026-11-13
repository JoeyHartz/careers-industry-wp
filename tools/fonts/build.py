"""Rebuild the site's Fraunces web fonts (assets/fonts/*.woff2) from the variable TTFs.
Keeps weight and optical size, pins SOFT/WONK at their defaults, keeps Latin + punctuation, compresses as WOFF2.
Run from the repo root: python3 tools/fonts/build.py   (needs fontTools; brotli.py here stands in for the brotli module using Node)."""
import os, sys; sys.path.insert(0, os.path.dirname(__file__))
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
from fontTools import subset
SRC = os.path.join(os.path.dirname(__file__), '..', '..', 'careers-industry', 'assets', 'fonts') + '/'
UNI = '0000-00FF,0131,0152-0153,0160-0161,0178,017D-017E,0100-017F,02C6,02DA,02DC,2000-206F,20AC,2122,2190-21FF,2212,2215,2713,2715'
for name in ['Fraunces-Variable', 'Fraunces-Italic-Variable']:
    f = TTFont(SRC + name + '.ttf')
    # keep weight and optical size; pin the SOFT and WONK axes at the font's defaults (the site never changes them)
    f = instancer.instantiateVariableFont(f, {'SOFT': 0, 'WONK': 1})
    import io; b = io.BytesIO(); f.save(b); b.seek(0); f = TTFont(b)
    opts = subset.Options(); opts.layout_features = ['*']; opts.name_IDs = ['*']; opts.notdef_outline = True; opts.glyph_names = False; opts.hinting = False; opts.flavor = 'woff2'
    sub = subset.Subsetter(opts); sub.populate(unicodes=subset.parse_unicodes(UNI)); sub.subset(f)
    f.flavor = 'woff2'; f.save(SRC + name + '.woff2')
    import os; print(name, os.path.getsize(SRC + name + '.ttf') // 1024, 'KB ->', os.path.getsize(SRC + name + '.woff2') // 1024, 'KB')
