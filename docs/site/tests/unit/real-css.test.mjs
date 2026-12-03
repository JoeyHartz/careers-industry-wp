import { describe, it, expect } from 'vitest';
import { readFileSync } from 'node:fs';
import { cssRule, tokenRule } from '../../src/lib/real-css.mjs';

const tokens = readFileSync('../../careers-industry/assets/css/tokens.css', 'utf8');
const light = (name) => new RegExp(`:root \\{[\\s\\S]*?${name}: ([^;]+);`).exec(tokens)[1];

describe('tokenRule', () => {
  it('copies the named tokens, with their light values, from tokens.css', () => {
    expect(tokenRule(['--ink', '--paper'])).toBe(`:root {\n  --ink: ${light('--ink')};\n  --paper: ${light('--paper')};\n}`);
  });
  it('fails naming a token tokens.css does not have', () => {
    expect(() => tokenRule(['--nope'])).toThrow('tokens.css has no token --nope');
  });
});

describe('cssRule', () => {
  it('returns the text of a real rule', () => {
    expect(cssRule('careers-industry/assets/css/site.css', '.btn:hover')).toMatch(/^\.btn:hover \{.*\}$/);
  });
});
