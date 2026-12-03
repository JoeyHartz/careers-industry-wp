import { z } from 'astro/zod';
import { docsSchema } from '@astrojs/starlight/schema';
import { describe, expect, it } from 'vitest';
import { pageFrontmatter } from '../../src/lib/frontmatter.mjs';

// content.config.ts builds the docs collection's schema exactly like this
const schema = docsSchema({ extend: pageFrontmatter })({ image: () => z.any() });
const base = { title: 'rules.php', description: 'The rules of Events.' };

describe('page frontmatter', () => {
  it('accepts source and covers', () => {
    expect(schema.safeParse({ ...base, source: 'careers-industry-core/inc/events/rules.php' }).success).toBe(true);
    expect(schema.safeParse({ ...base, covers: ['careers-industry/assets/img/*.png'] }).success).toBe(true);
  });
  it('rejects source that is not a string, and covers that is not a list of strings', () => {
    expect(schema.safeParse({ ...base, source: ['a.php'] }).success).toBe(false);
    expect(schema.safeParse({ ...base, covers: 'a/*.png' }).success).toBe(false);
  });
  it('rejects an unknown key such as sources: (a typo the coverage check would quietly miss)', () => {
    const r = schema.safeParse({ ...base, sources: 'careers-industry-core/inc/events/rules.php' });
    expect(r.success).toBe(false);
    expect(JSON.stringify(r.error.issues)).toContain('sources');
  });
  it("still accepts Starlight's own keys", () => {
    expect(schema.safeParse({ ...base, sidebar: { order: 2 }, tableOfContents: false, template: 'doc' }).success).toBe(true);
  });
});
