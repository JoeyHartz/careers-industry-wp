import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { findFunctionBlocks, pageInfo, plainText } from '../../scripts/page-scan.mjs';
import { pageUrl } from '../../src/lib/page-url.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const fixture = readFileSync(resolve(here, '../fixtures/coverage/page.mdx'), 'utf8');

describe('plainText', () => {
  it('keeps a Term and a link as their words, drops other tags and bold, keeps code', () => {
    const mdx = 'Turns an [Event](/domain-words/#event)\'s <Term k="title">title</Term> into **a** `slug`,\n  <Foo bar="1" />like this.';
    expect(plainText(mdx)).toBe("Turns an Event's title into a `slug`, like this.");
  });
});

describe('plainText and inline code', () => {
  it('keeps tags and brackets inside inline code', () => {
    expect(plainText('Draws the `<main>` of the page, then **[x](/y)** and `a**b**`.')).toBe('Draws the `<main>` of the page, then x and `a**b**`.');
  });
});

describe('findFunctionBlocks', () => {
  it("returns each real entry's attributes and the text inside it", () => {
    const blocks = findFunctionBlocks(fixture);
    expect(blocks.map((b) => b.name)).toEqual(['alpha', 'beta']);
    expect(blocks[0]).toMatchObject({ file: 'a/one.php', hash: 'aaaaaaaaaa' });
    expect(blocks[0].body).toBe('\nProse stays   exactly\nas written.\n');
  });

  it("gives the entry's Summary as plain text", () => {
    const text = '<Function file="a.php" name="f" hash="0123456789">\n<Summary>Makes the <Term k="slug">slug</Term>, like `a-b`.</Summary>\n\nMore.\n</Function>';
    expect(findFunctionBlocks(text)[0].summary).toBe('Makes the slug, like `a-b`.');
  });

  it('has an empty summary when there is none', () => {
    expect(findFunctionBlocks(fixture)[1].summary).toBe('');
  });
});

describe('pageInfo', () => {
  it('reads the title, description, source and the first paragraph of "What this file is for"', () => {
    const text = [
      '---', 'title: rules.php', 'description: The rules of Events.', 'source: a/rules.php', '---', '',
      "import Term from '../x.astro';", '', '## What this file is for', '',
      'This <Term k="file">file</Term> holds the rules.', 'Second line.', '', 'Another paragraph.', '', '## Where it fits',
    ].join('\n');
    expect(pageInfo(text)).toEqual({ title: 'rules.php', description: 'The rules of Events.', source: 'a/rules.php', purpose: 'This file holds the rules. Second line.' });
  });

  it('has no purpose when the page has no such section', () => {
    expect(pageInfo(fixture).purpose).toBe('');
  });
});

describe('pageUrl', () => {
  it('turns a page file under src/content/docs into its address', () => {
    expect(pageUrl('codebase/careers-industry-core/inc/events/rules.mdx')).toBe('/codebase/careers-industry-core/inc/events/rules/');
    expect(pageUrl('codebase/careers-industry-core/inc/reviews/notify/index.mdx')).toBe('/codebase/careers-industry-core/inc/reviews/notify/');
    expect(pageUrl('codebase/checking-and-shipping/tests/e2e/playwright.config.mdx')).toBe('/codebase/checking-and-shipping/tests/e2e/playwrightconfig/');
    expect(pageUrl('codebase/checking-and-shipping/VERSION.mdx')).toBe('/codebase/checking-and-shipping/version/');
  });
});
