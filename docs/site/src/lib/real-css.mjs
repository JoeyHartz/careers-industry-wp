// Real CSS from the repository for a <Sandbox>'s css pane, read when the site is built: never typed by hand.
import { getCode } from './source.mjs';
import { findCssRule } from './css-rule.mjs';

const TOKENS = 'careers-industry/assets/css/tokens.css';

/** The text of the first rule in `file` whose selector is exactly `selector`. */
export function cssRule(file, selector) {
  return findCssRule(getCode(file).code, selector, file);
}

/** A `:root { … }` rule holding the named tokens with their light-mode values from tokens.css. */
export function tokenRule(names) {
  const root = cssRule(TOKENS, ':root').replace(/\/\*[\s\S]*?\*\//g, '');
  const lines = names.map((name) => {
    const m = new RegExp(`(?:^|[\\s;{])${name.replace(/[-]/g, '\\-')}\\s*:\\s*([^;]+);`).exec(root);
    if (!m) throw new Error(`tokens.css has no token ${name}`);
    return `  ${name}: ${m[1].trim()};`;
  });
  return `:root {\n${lines.join('\n')}\n}`;
}
