// Finds one rule's real text in a CSS file, for <Sandbox from=".." css-rule=".."/>.
// A small brace-matching scan that respects comments and strings; no CSS parser needed.

/** Index just past the comment or string starting at i, or i when none starts there. */
function skipQuoted(css, i) {
  const c = css[i];
  if (c === '/' && css[i + 1] === '*') {
    const end = css.indexOf('*/', i + 2);
    return end < 0 ? css.length : end + 2;
  }
  if (c === '"' || c === "'") {
    for (let j = i + 1; j < css.length; j++) {
      if (css[j] === '\\') j++;
      else if (css[j] === c) return j + 1;
    }
    return css.length;
  }
  return i;
}

/** Index of the "}" that closes the "{" at open (or css.length when it never closes). */
function matchBrace(css, open) {
  let depth = 0;
  for (let i = open; i < css.length; ) {
    const j = skipQuoted(css, i);
    if (j !== i) { i = j; continue; }
    if (css[i] === '{') depth++;
    else if (css[i] === '}' && --depth === 0) return i;
    i++;
  }
  return css.length;
}

const normalize = (s) => s.replace(/\/\*[\s\S]*?\*\//g, '').replace(/\s+/g, ' ').trim();

/** The text of the first rule whose selector list equals `selector`. Throws, naming the file, when none does. */
export function findCssRule(css, selector, file) {
  const want = normalize(selector);
  let start = -1; // where the current rule's text begins (first real character after the last boundary)
  for (let i = 0; i < css.length; ) {
    const j = skipQuoted(css, i);
    if (j !== i) {
      if (start < 0 && css[i] !== '/') start = i;
      i = j;
      continue;
    }
    const c = css[i];
    if (c === ';' || c === '}') start = -1;
    else if (c === '{') {
      const prelude = normalize(css.slice(start < 0 ? i : start, i));
      if (prelude.startsWith('@')) { start = -1; i++; continue; } // look inside @media and friends
      const end = matchBrace(css, i);
      if (prelude === want) return css.slice(start, end + 1);
      start = -1;
      i = end + 1;
      continue;
    } else if (start < 0 && !/\s/.test(c)) start = i;
    i++;
  }
  throw new Error(`Sandbox: ${file} has no rule with the selector "${selector}"`);
}
