"""Rebuild the site's web fonts (careers-industry/assets/fonts/*.woff2) from the variable TTFs in tools/fonts/src.
The TTFs stay out of the theme, so they aren't shipped in the release zip.

Fraunces: keeps weight and optical size, pins SOFT/WONK at their defaults.
Inter Tight: keeps weight 400-800 (the weights the site used from Google Fonts; lighter and heavier requests use the nearest).
Both keep Latin + punctuation and are compressed as WOFF2.

Run from the repo root: python3 tools/fonts/build.py
Needs fontTools (pip install fonttools). brotli.py here stands in for the brotli module using Node, if brotli isn't installed."""
import io, os, sys
sys.path.append(os.path.dirname(__file__))  # the brotli stand-in, only when the real module is missing
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
from fontTools import subset

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, 'src') + '/'
OUT = os.path.join(HERE, '..', '..', 'careers-industry', 'assets', 'fonts') + '/'
UNI = '0000-00FF,0131,0152-0153,0160-0161,0178,017D-017E,0100-017F,02C6,02DA,02DC,2000-206F,20AC,2122,2190-21FF,2212,2215,2713,2715'
FONTS = {
    'Fraunces-Variable': {'SOFT': 0, 'WONK': 1},
    'Fraunces-Italic-Variable': {'SOFT': 0, 'WONK': 1},
    'InterTight-Variable': {'wght': (400, 800)},
    'InterTight-Italic-Variable': {'wght': (400, 800)},
}
for name, axes in FONTS.items():
    f = TTFont(SRC + name + '.ttf')
    f = instancer.instantiateVariableFont(f, axes)
    b = io.BytesIO(); f.save(b); b.seek(0); f = TTFont(b)
    opts = subset.Options(); opts.layout_features = ['*']; opts.name_IDs = ['*']; opts.notdef_outline = True; opts.glyph_names = False; opts.hinting = False; opts.flavor = 'woff2'
    sub = subset.Subsetter(opts); sub.populate(unicodes=subset.parse_unicodes(UNI)); sub.subset(f)
    f.flavor = 'woff2'; f.save(OUT + name + '.woff2')
    print(name, os.path.getsize(SRC + name + '.ttf') // 1024, 'KB ->', os.path.getsize(OUT + name + '.woff2') // 1024, 'KB')
