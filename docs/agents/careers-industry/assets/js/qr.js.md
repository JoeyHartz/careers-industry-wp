# careers-industry/assets/js/qr.js

The last part of qr.js and the only part the rest of the site calls. window.CIQR makes a QR code for some text and hands it back as an SVG picture, with a label for screen readers.

Page: `/codebase/careers-industry/assets/js/qr/ciqr/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/ciqr.mdx`)

Documented: 54. With facts: 54.

## `window.CIQR`

- Id: `careers-industry/assets/js/qr.js#window.CIQR`
- Page: `/codebase/careers-industry/assets/js/qr/ciqr/#fn-window-CIQR` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/ciqr.mdx`)

Makes a QR code for some text and hands it back as an SVG picture, written as text, ready to put on the page.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QRCode`
  - `careers-industry/assets/js/qr.js#fn.addData`
  - `careers-industry/assets/js/qr.js#fn.make`
  - `careers-industry/assets/js/qr.js#fn.getModuleCount`
  - `careers-industry/assets/js/qr.js#fn.isDark`
- Called by:
  - `careers-industry/assets/js/account.js#partnerCard`
  - `careers-industry/assets/js/account.js#securityTab`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgQr`
- Sends:
  - output `returned SVG`: `<svg … role="img" aria-label="…">` with a white `rect` and one black (`fill="#000"`) `path`; 4 light modules of border
- Assumes:
  - `text` is a string; `null` or `undefined` throws a `TypeError`, a number makes a code with no text, and more than 2,331 Latin-1 characters throws `code length overflow`. Only `pgQr` in `guides.js` catches.
  - `opts.label` is escaped for the attribute; `text` never reaches the output.

Known quirks:

- **comment-mismatch, open** (`qr-header-comment-names-only-2fa`, found batch 6 (theme JavaScript)): The file's header comment calls it the "QR code generator for the 2FA setup screen", but it is also loaded for the portfolio guide's QR blocks, both on the site and in the block editor.

  `inc/setup.php` registers `ci-qr` on the portfolio view when the saved layout has a QR block with a `url`, and makes it a dependency of `ci-site`. `inc/blocks.php` registers it in the dashboard and makes it a dependency of `ci-editor` (its own comment says "QR blocks in the portfolio guide"). `guides.js` `pgQr` calls `window.CIQR`. The comment is on line 1, which is outside every unit, so the note is attached to `window.CIQR`.

  Evidence: careers-industry/assets/js/qr.js:1; careers-industry/inc/setup.php:85-101; careers-industry/inc/blocks.php:32-35; careers-industry/assets/js/guides.js:616-617

## `R`

- Id: `careers-industry/assets/js/qr.js#R`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-R` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The loader. Given a module's name, it runs that module's code the first time, and hands back what the module shares.

- Runs when:
  - file-load `careers-industry/assets/js/qr.js`: the line before `window.CIQR` asks for `index` and `QRErrorCorrectLevel`; each module asks for the ones it needs as `require`
- Calls:
  - `careers-industry/assets/js/qr.js#fn`
  - `careers-industry/assets/js/qr.js#fn~2`
  - `careers-industry/assets/js/qr.js#fn~3`
  - `careers-industry/assets/js/qr.js#fn~4`
  - `careers-industry/assets/js/qr.js#fn~5`
  - `careers-industry/assets/js/qr.js#fn~6`
  - `careers-industry/assets/js/qr.js#fn~7`
  - `careers-industry/assets/js/qr.js#fn~8`
  - `careers-industry/assets/js/qr.js#fn~9`
  - `careers-industry/assets/js/qr.js#fn~10`
- Called by:
  - `careers-industry/assets/js/qr.js#fn`
  - `careers-industry/assets/js/qr.js#fn~10`
  - `careers-industry/assets/js/qr.js#fn~7`
  - `careers-industry/assets/js/qr.js#fn~8`
  - `careers-industry/assets/js/qr.js#fn~9`
- Reads:
  - global `M`: the table of modules inside the file's wrapper
- Writes:
  - global `M[n].done`: set before the module first runs, so it runs once
- Assumes:
  - The name, once `./` and `.js` are cut off, is a key of `M`; any other name throws a `TypeError`.
  - Hands back `M[n].m.exports` as the module left it, so a module that replaces `module.exports` shares the replacement.

## `fn`

- Id: `careers-industry/assets/js/qr.js#fn`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QR8bitByte`: the text to put in a QR code, and how to write it out as bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#R`
- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QR8bitByte'].m.exports`: through `module.exports`

## `fn.QR8bitByte`

- Id: `careers-industry/assets/js/qr.js#fn.QR8bitByte`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-QR8bitByte` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Makes an object that holds the text to put in a QR code, marked as stored byte by byte.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.addData`
- Assumes:
  - Called with `new`. `data` is a string; nothing checks it, and `null` fails later in `getLength`.

## `fn.getLength`

- Id: `careers-industry/assets/js/qr.js#fn.getLength`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-getLength` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Says how long the text is.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Assumes:
  - PURE. Counts UTF-16 code units (`String.length`), not bytes, which matches `write` only while every character is below U+0100.

## `fn.write`

- Id: `careers-industry/assets/js/qr.js#fn.write`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-write` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Writes the text into a list of bits, one byte (8 bits) for each character.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.put`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Assumes:
  - Each character is written as the low 8 bits of `charCodeAt`; a character above U+00FF (like `€`) loses its high bits. Characters U+0080 to U+00FF go out as single ISO-8859-1 (Latin-1) bytes, the QR standard's default for byte mode, not as UTF-8.

Known quirks:

- **bug, open** (`qr-byte-mode-keeps-low-8-bits`, found batch 6 (theme JavaScript)): Byte mode writes each character as the low 8 bits of its charCodeAt, so any character above U+00FF (like `€`, which becomes byte 0xAC, `¬` in Latin-1) is encoded wrong in the QR code.

  `write` calls `buffer.put(this.data.charCodeAt(i), 8)` and `put` keeps only the low `length` bits. `getLength` counts UTF-16 code units, not bytes. Characters U+0080 to U+00FF go out as single ISO-8859-1 bytes. That is the QR standard's default for byte mode, so it isn't wrong in itself, but readers that assume UTF-8 show those characters wrongly. Authenticator addresses are safe: `cic_totp_uri` in `careers-industry-core/inc/accounts/external.php` builds them with `rawurlencode` and a base32 secret. The portfolio guide's QR block takes a typed address. `guide-editor.js` only trims it and adds `https://`. `esc_url_raw` in `inc/guide-layout.php` keeps bytes `\x80` to `\xff`, so a multibyte character such as `€` survives and reaches `window.CIQR` through `pgQr`. A fix would UTF-8-encode the text, or run `encodeURI` on it, before `addData`.

  Evidence: careers-industry/assets/js/qr.js:17-21 (`buffer.put(this.data.charCodeAt(i), 8)`), qr.js:13-15 (`return this.data.length`), qr.js:41-45 (`put` writes only the low `length` bits); guide-editor.js:903 (trim, then add `https://`); guide-layout.php:148-153 (`esc_url_raw`); guides.js:617 (`window.CIQR(String(url), …)`); external.php:221-224 (`cic_totp_uri` with `rawurlencode`).

## `fn~2`

- Id: `careers-industry/assets/js/qr.js#fn~2`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QRBitBuffer`: a list of bits that grows as bits are added, kept 8 to a number.

- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRBitBuffer'].m.exports`: through `module.exports`

## `fn.QRBitBuffer`

- Id: `careers-industry/assets/js/qr.js#fn.QRBitBuffer`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-QRBitBuffer` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Makes a new, empty list of bits.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Assumes:
  - Called with `new`.

## `fn.get`

- Id: `careers-industry/assets/js/qr.js#fn.get`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-get` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Reads one bit of the list, by its place. Nothing in the file calls it.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Nothing in the file calls it: `QRCode.createBytes` reads `buffer.buffer` directly.

Known quirks:

- **dead-code, open** (`qr-bit-buffer-get-unused`, found batch 6 (theme JavaScript)): `QRBitBuffer.prototype.get` is never called, because `QRCode.createBytes` reads `buffer.buffer[...]` directly.

  Evidence: careers-industry/assets/js/qr.js:36-39 defines it. qr.js:1211 reads `buffer.buffer[i + offset]`. The only `.get(` calls in the file (qr.js:184, 197, 202, 206, 1222) are on `QRPolynomial` objects.

## `fn.put`

- Id: `careers-industry/assets/js/qr.js#fn.put`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-put` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Adds a number to the list as a fixed count of bits, most significant bit first.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.putBit`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
  - `careers-industry/assets/js/qr.js#fn.write`
- Assumes:
  - Writes the low `length` bits of `num`, most significant first; higher bits are dropped without a check.

## `fn.getLengthInBits`

- Id: `careers-industry/assets/js/qr.js#fn.getLengthInBits`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-getLengthInBits` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Says how many bits the list holds.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Facts: checked, nothing to record.

## `fn.putBit`

- Id: `careers-industry/assets/js/qr.js#fn.putBit`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-putBit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Adds one bit to the end of the list.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.put`
- Facts: checked, nothing to record.

## `fn~3`

- Id: `careers-industry/assets/js/qr.js#fn~3`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn~3` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QRErrorCorrectLevel`: the four levels of error correction, each with the number the QR standard writes for it.

- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRErrorCorrectLevel'].m.exports`: through `module.exports`
- Assumes:
  - The numbers are the standard's two-bit level indicators (L 01, M 00, Q 11, H 10), not a ranking.

## `fn~4`

- Id: `careers-industry/assets/js/qr.js#fn~4`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn~4` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QRMaskPattern`: names for the eight masks, numbered 0 to 7.

- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRMaskPattern'].m.exports`: through `module.exports`

## `fn~5`

- Id: `careers-industry/assets/js/qr.js#fn~5`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn~5` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QRMath`: two tables for the arithmetic error correction uses, and the two functions that read them.

- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRMath'].m.exports`: through `module.exports`
  - global `QRMath.EXP_TABLE`: filled once, as the module runs
  - global `QRMath.LOG_TABLE`: filled once, as the module runs
- Assumes:
  - The arithmetic is GF(256) with the QR standard's polynomial 285 (`0x11D`).

## `fn.glog`

- Id: `careers-industry/assets/js/qr.js#fn.glog`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-glog` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Looks up which power of 2 a number is, in error correction's arithmetic.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.multiply`
- Reads:
  - global `QRMath.LOG_TABLE`
- Sends:
  - other `a thrown Error`: `glog(n)` when `n` is below 1
- Assumes:
  - `n` is at most 255; above that it hands back `undefined` without an error.

## `fn.gexp`

- Id: `careers-industry/assets/js/qr.js#fn.gexp`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn-gexp` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

Looks up 2 to a given power, in error correction's arithmetic.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.getErrorCorrectPolynomial`
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.multiply`
- Reads:
  - global `QRMath.EXP_TABLE`
- Assumes:
  - PURE. Any whole number; it is brought into 0 to 255 by steps of 255.

## `fn~6`

- Id: `careers-industry/assets/js/qr.js#fn~6`
- Page: `/codebase/careers-industry/assets/js/qr/loader-and-small-modules/#fn-fn~6` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/loader-and-small-modules.mdx`)

The module `QRMode`: the four ways a QR code can store text, each with the number the standard writes for it.

- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRMode'].m.exports`: through `module.exports`

## `fn~7`

- Id: `careers-industry/assets/js/qr.js#fn~7`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn~7` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

The module `QRPolynomial`: a polynomial, kept as a list of numbers, and how to multiply and divide one.

- Calls:
  - `careers-industry/assets/js/qr.js#R`
- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRPolynomial'].m.exports`: through `module.exports`

## `fn.QRPolynomial`

- Id: `careers-industry/assets/js/qr.js#fn.QRPolynomial`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-QRPolynomial` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Makes a polynomial from a list of numbers, dropping the 0s at its front and making room for more places at its end.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
  - `careers-industry/assets/js/qr.js#fn.getErrorCorrectPolynomial`
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.multiply`
- Sends:
  - other `a thrown Error`: `undefined/<shift>` when `num` has no `length`
- Assumes:
  - Called with `new`. Places added by `shift` are left `undefined`, which the XOR sums treat as 0.

## `fn.get~2`

- Id: `careers-industry/assets/js/qr.js#fn.get~2`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-get~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Reads one number of the polynomial, by its place.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.multiply`
- Facts: checked, nothing to record.

## `fn.getLength~2`

- Id: `careers-industry/assets/js/qr.js#fn.getLength~2`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-getLength~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Says how many numbers the polynomial has.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.multiply`
- Facts: checked, nothing to record.

## `fn.multiply`

- Id: `careers-industry/assets/js/qr.js#fn.multiply`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-multiply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Multiplies this polynomial by another, in error correction's arithmetic, and hands back the answer as a new polynomial.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getLength~2`
  - `careers-industry/assets/js/qr.js#fn.get~2`
  - `careers-industry/assets/js/qr.js#fn.glog`
  - `careers-industry/assets/js/qr.js#fn.gexp`
  - `careers-industry/assets/js/qr.js#fn.QRPolynomial`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.getErrorCorrectPolynomial`
- Assumes:
  - PURE. Neither polynomial has a 0 coefficient that reaches `glog` (the generator polynomials it is used for have none).

## `fn.mod`

- Id: `careers-industry/assets/js/qr.js#fn.mod`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-mod` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Divides this polynomial by another and hands back what is left over. The leftover is a block's error correction bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getLength~2`
  - `careers-industry/assets/js/qr.js#fn.get~2`
  - `careers-industry/assets/js/qr.js#fn.glog`
  - `careers-industry/assets/js/qr.js#fn.gexp`
  - `careers-industry/assets/js/qr.js#fn.QRPolynomial`
  - `careers-industry/assets/js/qr.js#fn.mod`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
  - `careers-industry/assets/js/qr.js#fn.mod`
- Assumes:
  - PURE. Recursive: one call per step of the long division, so up to about one per text byte of a block.

## `fn~8`

- Id: `careers-industry/assets/js/qr.js#fn~8`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn~8` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

The module `QRRSBlock`: the table of how each size and level of QR code splits its bytes into blocks, and the two functions that read it.

- Calls:
  - `careers-industry/assets/js/qr.js#R`
- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRRSBlock'].m.exports`: through `module.exports`

## `fn.QRRSBlock`

- Id: `careers-industry/assets/js/qr.js#fn.QRRSBlock`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-QRRSBlock` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Makes an object for one block: how many bytes it has in all, and how many of them are text.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRSBlocks`
- Assumes:
  - Called with `new`.

## `fn.QRRSBlock.getRSBlocks`

- Id: `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRSBlocks`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-QRRSBlock-getRSBlocks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Lists the blocks a QR code of a given size and level has, one object per block.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRsBlockTable`
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Sends:
  - other `a thrown Error`: `bad rs block @ typeNumber:…/errorCorrectLevel:…` when the size or level has no row

## `fn.QRRSBlock.getRsBlockTable`

- Id: `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRsBlockTable`
- Page: `/codebase/careers-industry/assets/js/qr/polynomials-and-blocks/#fn-fn-QRRSBlock-getRsBlockTable` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/polynomials-and-blocks.mdx`)

Finds the row of the table for a size and level.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRSBlocks`
- Reads:
  - global `QRRSBlock.RS_BLOCK_TABLE`
- Assumes:
  - PURE. `typeNumber` is 1 to 40; a bigger one finds no row and hands back `undefined`.

## `fn~10`

- Id: `careers-industry/assets/js/qr.js#fn~10`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn~10` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

The module `index`: the constructor `QRCode`, the functions every code shares, and the two that turn text into bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#R`
- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['index'].m.exports`: through `module.exports`

## `fn.QRCode`

- Id: `careers-industry/assets/js/qr.js#fn.QRCode`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-QRCode` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Makes a new, empty QR code of a given size and level.

- Called by:
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Assumes:
  - Called with `new`. A `typeNumber` below 1 lets `make` choose the size.

## `fn.addData`

- Id: `careers-industry/assets/js/qr.js#fn.addData`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-addData` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Adds text to the code, to be stored byte by byte.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QR8bitByte`
- Called by:
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Writes:
  - other `this.dataList`: adds the text; `dataCache` is cleared

## `fn.isDark`

- Id: `careers-industry/assets/js/qr.js#fn.isDark`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-isDark` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Says whether the module at a row and column is dark.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.getLostPoint`
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Sends:
  - other `a thrown Error`: `row,col` for a place outside the grid
- Assumes:
  - `make` has run, so `modules` is filled.

## `fn.getModuleCount`

- Id: `careers-industry/assets/js/qr.js#fn.getModuleCount`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-getModuleCount` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Says how many modules wide the code is.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.getLostPoint`
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Facts: checked, nothing to record.

## `fn.make`

- Id: `careers-industry/assets/js/qr.js#fn.make`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-make` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Builds the code: picks the smallest size the text fits when none was given, picks the best mask, and lays the code out.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRSBlocks`
  - `careers-industry/assets/js/qr.js#fn.QRBitBuffer`
  - `careers-industry/assets/js/qr.js#fn.put`
  - `careers-industry/assets/js/qr.js#fn.getLength`
  - `careers-industry/assets/js/qr.js#fn.getLengthInBits~2`
  - `careers-industry/assets/js/qr.js#fn.write`
  - `careers-industry/assets/js/qr.js#fn.getLengthInBits`
  - `careers-industry/assets/js/qr.js#fn.getBestMaskPattern`
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.createMovieClip`
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Writes:
  - other `this.typeNumber`: when it was below 1
  - other `this.modules`: through `makeImpl`
- Assumes:
  - The size search tests sizes 1 to 39 and falls to 40 untested; a text too long for 40 throws later, in `QRCode.createData`.

## `fn.makeImpl`

- Id: `careers-industry/assets/js/qr.js#fn.makeImpl`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-makeImpl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Lays out the whole grid with one mask: a fresh empty grid, every fixed pattern, the type info, and the bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.setupPositionProbePattern`
  - `careers-industry/assets/js/qr.js#fn.setupPositionAdjustPattern`
  - `careers-industry/assets/js/qr.js#fn.setupTimingPattern`
  - `careers-industry/assets/js/qr.js#fn.setupTypeInfo`
  - `careers-industry/assets/js/qr.js#fn.setupTypeNumber`
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.mapData`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.getBestMaskPattern`
  - `careers-industry/assets/js/qr.js#fn.make`
- Writes:
  - other `this.modules`
  - other `this.moduleCount`
  - other `this.dataCache`: only when it is `null`

## `fn.setupPositionProbePattern`

- Id: `careers-industry/assets/js/qr.js#fn.setupPositionProbePattern`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-setupPositionProbePattern` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Draws one of the three big corner squares, with a light border round it.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`

## `fn.getBestMaskPattern`

- Id: `careers-industry/assets/js/qr.js#fn.getBestMaskPattern`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-getBestMaskPattern` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Tries all eight masks and hands back the one whose layout scores lowest.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
  - `careers-industry/assets/js/qr.js#fn.getLostPoint`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.make`
- Assumes:
  - Leaves `modules` laid out with mask 7 as a test; `make` lays it out again with the chosen mask.

## `fn.createMovieClip`

- Id: `careers-industry/assets/js/qr.js#fn.createMovieClip`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-createMovieClip` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Draws the code in Adobe Flash, the old browser plug-in. Nothing in the file or the site calls it.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.make`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Never called: it draws into an Adobe Flash movie clip, from the library's Flash days.

Known quirks:

- **dead-code, open** (`qr-create-movie-clip-unused`, found batch 6 (theme JavaScript)): `QRCode.prototype.createMovieClip` draws into an Adobe Flash movie clip, and nothing in the repository calls it.

  It was left over from the upstream library. `grep -rn createMovieClip careers-industry careers-industry-core dev tests tools` finds only its definition. It could be removed from the vendored copy, along with the unused `QRBitBuffer.prototype.get`.

  Evidence: careers-industry/assets/js/qr.js:946-974; there is no other match for `createMovieClip` in the repository.

## `fn.setupTimingPattern`

- Id: `careers-industry/assets/js/qr.js#fn.setupTimingPattern`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-setupTimingPattern` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Draws the two timing lines: a row and a column of alternating dark and light modules between the corner squares.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`

## `fn.setupPositionAdjustPattern`

- Id: `careers-industry/assets/js/qr.js#fn.setupPositionAdjustPattern`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-setupPositionAdjustPattern` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Draws the small alignment squares, wherever the table says and the corner squares aren't.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getPatternPosition`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`

## `fn.setupTypeNumber`

- Id: `careers-industry/assets/js/qr.js#fn.setupTypeNumber`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-setupTypeNumber` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Writes the code's size, with its check bits, into two small blocks near the corners. Only codes of size 7 or more have them.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getBCHTypeNumber`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`

## `fn.setupTypeInfo`

- Id: `careers-industry/assets/js/qr.js#fn.setupTypeInfo`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-setupTypeInfo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Writes the type info (the level and the mask, with check bits) twice, beside the corner squares, and sets the one module that is always dark.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getBCHTypeInfo`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`

## `fn.mapData`

- Id: `careers-industry/assets/js/qr.js#fn.mapData`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-mapData` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Lays the bytes into every free module, in the zigzag order the standard sets, flipping each by the mask.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getMask`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Writes:
  - other `this.modules`: every module still `null`

## `fn.QRCode.createData`

- Id: `careers-industry/assets/js/qr.js#fn.QRCode.createData`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-QRCode-createData` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Turns the text into the full list of bytes for a code of a given size: mode, length, text, an end marker and padding, then the error correction bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QRRSBlock.getRSBlocks`
  - `careers-industry/assets/js/qr.js#fn.QRBitBuffer`
  - `careers-industry/assets/js/qr.js#fn.put`
  - `careers-industry/assets/js/qr.js#fn.getLength`
  - `careers-industry/assets/js/qr.js#fn.getLengthInBits~2`
  - `careers-industry/assets/js/qr.js#fn.write`
  - `careers-industry/assets/js/qr.js#fn.getLengthInBits`
  - `careers-industry/assets/js/qr.js#fn.putBit`
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.makeImpl`
- Sends:
  - other `a thrown Error`: `code length overflow. (bits>capacity)` when the text does not fit the size
- Assumes:
  - PURE apart from the thrown error.

## `fn.QRCode.createBytes`

- Id: `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
- Page: `/codebase/careers-industry/assets/js/qr/qrcode/#fn-fn-QRCode-createBytes` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrcode.mdx`)

Splits the text bytes into blocks, makes each block's error correction bytes, and weaves them all into the final order.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getLength~2`
  - `careers-industry/assets/js/qr.js#fn.QRPolynomial`
  - `careers-industry/assets/js/qr.js#fn.mod`
  - `careers-industry/assets/js/qr.js#fn.get~2`
  - `careers-industry/assets/js/qr.js#fn.getErrorCorrectPolynomial`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
- Assumes:
  - PURE. `buffer` holds whole bytes and exactly the blocks' text bytes, as `QRCode.createData` leaves it.

## `fn~9`

- Id: `careers-industry/assets/js/qr.js#fn~9`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn~9` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

The module `QRUtil`: the QR standard's fixed rules, as tables, numbers and functions.

- Calls:
  - `careers-industry/assets/js/qr.js#R`
- Called by:
  - `careers-industry/assets/js/qr.js#R`
- Writes:
  - global `M['QRUtil'].m.exports`: through `module.exports`

## `fn.getBCHTypeInfo`

- Id: `careers-industry/assets/js/qr.js#fn.getBCHTypeInfo`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getBCHTypeInfo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Turns the five bits of the type info (the level and the mask) into the 15 bits written into the code: the five, ten check bits, and the standard's XOR pattern.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getBCHDigit`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.setupTypeInfo`
- Assumes:
  - PURE. `data` is five bits: the level's two, then the mask's three.

## `fn.getBCHTypeNumber`

- Id: `careers-industry/assets/js/qr.js#fn.getBCHTypeNumber`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getBCHTypeNumber` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Turns the type number (the size, 7 or more) into the 18 bits written into big codes: the six bits of the number and twelve check bits.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getBCHDigit`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.setupTypeNumber`
- Assumes:
  - PURE. `data` is the type number, 7 to 40.

## `fn.getBCHDigit`

- Id: `careers-industry/assets/js/qr.js#fn.getBCHDigit`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getBCHDigit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Counts how many bits a number needs: the place of its first 1, counting from the right.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.getBCHTypeInfo`
  - `careers-industry/assets/js/qr.js#fn.getBCHTypeNumber`
- Assumes:
  - PURE.

## `fn.getPatternPosition`

- Id: `careers-industry/assets/js/qr.js#fn.getPatternPosition`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getPatternPosition` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Finds where the alignment squares go in a code of a given size.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.setupPositionAdjustPattern`
- Reads:
  - global `QRUtil.PATTERN_POSITION_TABLE`
- Assumes:
  - PURE. `typeNumber` is 1 to 40.

## `fn.getMask`

- Id: `careers-industry/assets/js/qr.js#fn.getMask`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getMask` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Says whether a mask flips the module at a given row and column.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.mapData`
- Sends:
  - other `a thrown Error`: `bad maskPattern:…` for a mask outside 0 to 7
- Assumes:
  - PURE.

## `fn.getErrorCorrectPolynomial`

- Id: `careers-industry/assets/js/qr.js#fn.getErrorCorrectPolynomial`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getErrorCorrectPolynomial` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Builds the fixed polynomial a block is divided by to get a given number of error correction bytes.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.QRPolynomial`
  - `careers-industry/assets/js/qr.js#fn.multiply`
  - `careers-industry/assets/js/qr.js#fn.gexp`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createBytes`
- Assumes:
  - PURE. Not cached: built again for every block of every code.

## `fn.getLengthInBits~2`

- Id: `careers-industry/assets/js/qr.js#fn.getLengthInBits~2`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getLengthInBits~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Says how many bits the text's length takes in the code, which depends on the mode and the size.

- Called by:
  - `careers-industry/assets/js/qr.js#fn.QRCode.createData`
  - `careers-industry/assets/js/qr.js#fn.make`
- Sends:
  - other `a thrown Error`: `mode:…` for an unknown mode, `type:…` for a size of 41 or more
- Assumes:
  - PURE. A size below 1 is not refused: it falls into the sizes 10 to 26 branch. `make` always sets a size of 1 or more first.

## `fn.getLostPoint`

- Id: `careers-industry/assets/js/qr.js#fn.getLostPoint`
- Page: `/codebase/careers-industry/assets/js/qr/qrutil/#fn-fn-getLostPoint` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/qr/qrutil.mdx`)

Scores a laid-out code for how hard it might be to read: a higher score is worse. The mask with the lowest score is kept.

- Calls:
  - `careers-industry/assets/js/qr.js#fn.getModuleCount`
  - `careers-industry/assets/js/qr.js#fn.isDark`
- Called by:
  - `careers-industry/assets/js/qr.js#fn.getBestMaskPattern`
- Assumes:
  - The code is fully laid out. Its four penalty rules follow ISO/IEC 18004 loosely (neighbor counts instead of runs, no light-space check on the 1:1:3:1:1 shape, no rounding of the dark share), so the mask chosen can differ from other encoders'; every mask still gives a valid code.
