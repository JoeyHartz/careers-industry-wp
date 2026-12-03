import { describe, it, expect } from 'vitest';
import { fnAnchor, withFnAnchor } from '../../src/lib/fn-anchor.mjs';

const attr = (name, value) => ({ type: 'mdxJsxAttribute', name, value });
const el = (name, attributes) => ({ type: 'mdxJsxFlowElement', name, attributes, children: [] });

describe('fnAnchor', () => {
  it('writes "." as "-" and "::" as "--"', () => {
    expect(fnAnchor('cic_event_slug')).toBe('fn-cic_event_slug');
    expect(fnAnchor('A.b.c')).toBe('fn-A-b-c');
    expect(fnAnchor('WP_Error::__construct')).toBe('fn-WP_Error--__construct');
  });
});

describe('withFnAnchor', () => {
  it('adds the anchor as an id to a Function', () => {
    const attrs = [attr('file', 'a.php'), attr('name', 'x.y'), attr('hash', 'h')];
    expect(withFnAnchor(el('Function', attrs))).toEqual([...attrs, attr('id', 'fn-x-y')]);
  });

  it('leaves other elements, and a Function that has an id, alone', () => {
    expect(withFnAnchor(el('Step', [attr('name', 'one')]))).toBeNull();
    expect(withFnAnchor(el('Function', [attr('name', 'one'), attr('id', 'mine')]))).toBeNull();
    expect(withFnAnchor({ type: 'paragraph', children: [] })).toBeNull();
  });
});
