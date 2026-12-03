import { describe, it, expect } from 'vitest';
import { topLevel } from '../../src/lib/repo-tree.mjs';
import index from '../../src/generated/source-index.json' with { type: 'json' };

const sample = {
  files: [
    { path: 'b/one.php' },
    { path: 'b/deep/two.php' },
    { path: 'a.json' },
    { path: '.hidden' },
    { path: 'c/three.js' },
  ],
};

describe('topLevel', () => {
  it('lists each top-level folder with its file count, then each top-level file', () => {
    expect(topLevel(sample)).toEqual([
      { name: 'b', folder: true, files: 2 },
      { name: 'c', folder: true, files: 1 },
      { name: '.hidden', folder: false, files: 1 },
      { name: 'a.json', folder: false, files: 1 },
    ]);
  });

  it('adds a note to each entry it names', () => {
    expect(topLevel(sample, { b: 'Bee' }).find((e) => e.name === 'b').note).toBe('Bee');
  });

  it('fails naming a note whose entry is not in the repository', () => {
    expect(() => topLevel(sample, { gone: 'x' })).toThrow('RepoTree: "gone" is not at the top of the repository');
  });

  it('matches the real repository: the theme and the plugin are folders', () => {
    const names = topLevel(index).filter((e) => e.folder).map((e) => e.name);
    expect(names).toContain('careers-industry');
    expect(names).toContain('careers-industry-core');
    expect(names).not.toContain('docs');
  });
});
