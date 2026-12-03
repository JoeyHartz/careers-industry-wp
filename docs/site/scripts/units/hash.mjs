import { createHash } from 'node:crypto';

// First 10 hex characters of the SHA-256 of the lines, trailing whitespace removed, joined with \n.
export function unitHash(lines) {
  const body = lines.map((l) => l.replace(/\s+$/, '')).join('\n');
  return createHash('sha256').update(body).digest('hex').slice(0, 10);
}
