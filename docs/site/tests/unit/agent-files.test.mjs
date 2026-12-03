import { mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { agentFiles } from '../../src/lib/agent-files.mjs';

describe('agentFiles', () => {
  it('serves only the Markdown and JSON the generator writes, sorted', () => {
    const dir = mkdtempSync(join(tmpdir(), 'agents-'));
    mkdirSync(join(dir, 'a'));
    writeFileSync(join(dir, 'README.md'), '# R');
    writeFileSync(join(dir, 'facts.json'), '{}');
    writeFileSync(join(dir, 'a/one.php.md'), '# one');
    writeFileSync(join(dir, '.DS_Store'), 'x');
    writeFileSync(join(dir, 'a/notes.txt'), 'x');
    expect(agentFiles(dir).map((f) => f.path)).toEqual(['README.md', 'a/one.php.md', 'facts.json']);
  });

  it('is empty when the folder is missing', () => {
    expect(agentFiles(join(tmpdir(), 'no-such-agents-folder'))).toEqual([]);
  });
});
