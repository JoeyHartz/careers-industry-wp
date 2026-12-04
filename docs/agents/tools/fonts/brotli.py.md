# tools/fonts/brotli.py

A small stand-in for Python's brotli module that compresses and decompresses with Node.js, so tools/fonts/build.py can save WOFF2 fonts without brotli installed.

A WOFF2 font is compressed with Brotli, a way of packing data smaller. When fontTools, the Python library `build.py` uses, saves a WOFF2 file, it needs a Python module to do the packing. Recent versions of fontTools load one named `brotlicffi` if it is installed, and otherwise one named `brotli`. Neither comes with Python: each has to be installed separately.

Page: `/codebase/checking-and-shipping/tools/fonts/brotli/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/fonts/brotli.mdx`)

Documented: 3. With facts: 3.

## `_run`

- Id: `tools/fonts/brotli.py#_run`
- Page: `/codebase/checking-and-shipping/tools/fonts/brotli/#fn-_run` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/fonts/brotli.mdx`)

Runs Node.js with the small JavaScript program, sends it the data, and hands back what it writes out.

- Called by:
  - `tools/fonts/brotli.py#compress`
  - `tools/fonts/brotli.py#decompress`
- Sends:
  - other `node -e <_JS> <mode>`: a child process; the data goes to its standard input and its standard output comes back
- Assumes:
  - `node` is on the path; otherwise `subprocess.run` raises `FileNotFoundError`.
  - `check=True`: a non-zero exit raises `CalledProcessError`.

## `compress`

- Id: `tools/fonts/brotli.py#compress`
- Page: `/codebase/checking-and-shipping/tools/fonts/brotli/#fn-compress` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/fonts/brotli.mdx`)

Packs data with Brotli, through Node.js, always at the best quality and in font mode.

- Runs when:
  - cli `python3 tools/fonts/build.py`: fontTools calls `brotli.compress` while saving each `.woff2`; this file is the `brotli` it finds, because Python searches the script's folder first; only an installed `brotlicffi`, which recent fontTools tries before `brotli`, takes its place
- Calls:
  - `tools/fonts/brotli.py#_run`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Ignores `mode`, `quality`, `lgwin` and `lgblock` (fontTools passes only `mode`, `MODE_FONT` or `MODE_TEXT`): always quality 11, font mode, with the data's size as the size hint.

Known quirks:

- **comment-mismatch, open** (`brotli-stand-in-always-used`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `tools/fonts/build.py` says `brotli.py` stands in for the real brotli module only if brotli isn't installed. In fact the stand-in is used even when `brotli` is installed (only an installed `brotlicffi` takes its place), so Node.js is usually needed.

  When you run `python3 tools/fonts/build.py`, Python puts the script's own folder (`tools/fonts/`) first on `sys.path`. So when fontTools runs `import brotli` (in `fontTools/ttLib/woff2.py`), it finds `tools/fonts/brotli.py` before any installed `brotli` package. The `sys.path.append(os.path.dirname(__file__))` line adds that same folder again, at the end of the list, so it does nothing. Its comment, "the brotli stand-in, only when the real module is missing", describes what the code seems meant to do, not what it does. Recent fontTools tries `import brotlicffi as brotli` before `import brotli`, so an installed `brotlicffi` is the only thing that bypasses the stand-in. Otherwise every WOFF2 file is compressed by `node -e` through `_run`. `compress` also ignores the `mode` fontTools passes (`MODE_FONT` for the font data, `MODE_TEXT` for WOFF2 metadata) and always uses font mode at quality 11. Separately, recent fontTools decompresses WOFF2 with `brotli.Decompressor()`, which the stand-in doesn't define, so `decompress` is never called and reading a WOFF2 through the stand-in would fail; `build.py` only reads `.ttf`, so it is unaffected today.

  Evidence: tools/fonts/build.py:9 (docstring: "brotli.py here stands in for the brotli module using Node, if brotli isn't installed"), :11 (`sys.path.append(...)  # the brotli stand-in, only when the real module is missing`); tools/fonts/brotli.py:5-7 (`_run` runs `node`; `compress` ignores its keyword arguments); fontTools 4.69.1 `ttLib/woff2.py` (imports `brotlicffi` first, `brotli.compress(..., mode=brotli.MODE_FONT)`, `brotli.Decompressor()`).

## `decompress`

- Id: `tools/fonts/brotli.py#decompress`
- Page: `/codebase/checking-and-shipping/tools/fonts/brotli/#fn-decompress` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/fonts/brotli.mdx`)

Unpacks Brotli data through Node.js.

- Calls:
  - `tools/fonts/brotli.py#_run`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Not reached by `build.py`, which only reads `.ttf` files.
  - Recent fontTools unpacks WOFF2 with `brotli.Decompressor`, which this stand-in lacks, so it never calls `decompress`; reading a WOFF2 file through the stand-in fails.
