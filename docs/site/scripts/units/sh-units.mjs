const START = /^\s*(function\s+)?([A-Za-z_][\w-]*)\s*\(\)\s*\{/;

// Net brace count of one line, ignoring quoted strings and comments (good enough for shell).
function braceDelta(line) {
  const s = line
    .replace(/\\./g, '')
    .replace(/'[^']*'/g, "''")
    .replace(/"(?:[^"\\]|\\.)*"/g, '""')
    .replace(/(^|\s)#.*$/, '$1');
  let d = 0;
  for (const c of s) {
    if (c === '{') d += 1;
    else if (c === '}') d -= 1;
  }
  return d;
}

export function shUnits(text) {
  const lines = text.split('\n');
  const units = [];
  for (let i = 0; i < lines.length; i++) {
    const m = START.exec(lines[i]);
    if (!m) continue;
    let depth = 0;
    let end = lines.length;
    for (let j = i; j < lines.length; j++) {
      depth += braceDelta(lines[j]);
      if (depth <= 0) {
        end = j + 1;
        break;
      }
    }
    units.push({ name: m[2], kind: 'function', start: i + 1, end });
  }
  return units;
}
