// Shared by coverage.mjs and stamp.mjs: finds <Function> tags in a page, skipping code examples and MDX comments.

// Replaces fenced and inline code with spaces (newlines kept), so offsets still match the original text.
export function maskCode(text) {
  const lines = text.split('\n');
  let fence = null;
  const out = lines.map((line) => {
    if (fence) {
      const close = line.match(/^ {0,3}(`{3,}|~{3,})\s*$/);
      if (close && close[1][0] === fence[0] && close[1].length >= fence.length) fence = null;
      return ' '.repeat(line.length);
    }
    const open = line.match(/^ {0,3}(`{3,}|~{3,})/);
    if (open) {
      fence = open[1];
      return ' '.repeat(line.length);
    }
    return line.replace(/(`+)[^`\n]*?\1/g, (m) => ' '.repeat(m.length));
  });
  return out.join('\n');
}

// Replaces MDX comments, {/* … */}, with spaces (newlines kept). Run on text whose code is already masked, so a
// comment shown inside a code example stays an example.
export function maskComments(text) {
  return text.replace(/\{\s*\/\*[\s\S]*?\*\/\s*\}/g, (m) => m.replace(/[^\n]/g, ' '));
}

// Returns each real <Function ...> opening tag with its attributes and position.
export function findFunctionTags(text) {
  const masked = maskComments(maskCode(text));
  const tags = [];
  for (const m of masked.matchAll(/<Function\s[^>]*>/g)) {
    const attrs = {};
    for (const a of m[0].matchAll(/(\w+)="([^"]*)"/g)) {
      attrs[a[1]] = { value: a[2], index: m.index + a.index, length: a[0].length };
    }
    tags.push({ index: m.index, text: m[0], attrs });
  }
  return tags;
}
