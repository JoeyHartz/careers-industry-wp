import { describe, expect, it } from 'vitest';
import { stampNotes } from '../../scripts/stamp-notes.mjs';

const index = { files: [], units: [{ id: 'a/one.php#alpha', hash: 'aaaaaaaaaa' }, { id: 'a/one.php#beta', hash: 'bbbbbbbbbb' }] };
const notes = [
  { id: 'one', unit: 'a/one.php#alpha', hash: '0000000000', kind: 'bug', status: 'open', summary: 'S.', found: 'x' },
  { id: 'two', unit: 'a/one.php#beta', hash: '1111111111', kind: 'bug', status: 'open', summary: 'S.', found: 'x' },
  { id: 'gone', unit: 'a/one.php#gone', hash: '2222222222', kind: 'bug', status: 'open', summary: 'S.', found: 'x' },
];

describe('stampNotes', () => {
  it("sets only the named notes' hashes to their function's current hash", () => {
    const r = stampNotes(notes, ['one'], index);
    expect(r.notes[0].hash).toBe('aaaaaaaaaa');
    expect(r.notes[1].hash).toBe('1111111111');
    expect(r.lines).toEqual(['stamped one (a/one.php#alpha)']);
    expect(r.changed).toBe(true);
  });

  it('says when a note is already current, unknown, or its function is gone', () => {
    const r = stampNotes(stampNotes(notes, ['one'], index).notes, ['one', 'nope', 'gone'], index);
    expect(r.lines).toEqual([
      'unchanged one (a/one.php#alpha)',
      'unknown note nope',
      'cannot stamp gone: a/one.php#gone is not in the source index (renamed or removed?)',
    ]);
    expect(r.failed).toBe(true);
    expect(r.changed).toBe(false);
  });
});
