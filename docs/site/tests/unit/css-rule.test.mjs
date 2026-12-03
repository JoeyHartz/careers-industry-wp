import { describe, it, expect } from 'vitest';
import { findCssRule } from '../../src/lib/css-rule.mjs';

const css = `/* .a { not real } */
.a, .b { color: red; }
.chip { content: "}"; margin: 0; }
@media (min-width: 10px) {
  .inner { color: blue; }
}
.a {
  color: green;
}
`;

describe('findCssRule', () => {
  it('finds a rule by its exact selector list', () => {
    expect(findCssRule(css, '.a, .b', 'x.css')).toBe('.a, .b { color: red; }');
  });
  it('ignores comments and braces inside strings', () => {
    expect(findCssRule(css, '.chip', 'x.css')).toBe('.chip { content: "}"; margin: 0; }');
  });
  it('returns the first match, not a later one', () => {
    expect(findCssRule(css, '.a', 'x.css')).toBe('.a {\n  color: green;\n}');
  });
  it('finds rules nested in an at-rule', () => {
    expect(findCssRule(css, '.inner', 'x.css')).toBe('.inner { color: blue; }');
  });
  it('fails naming the file and selector', () => {
    expect(() => findCssRule(css, '.nope', 'x.css')).toThrow(/x\.css.*\.nope/);
  });
});
