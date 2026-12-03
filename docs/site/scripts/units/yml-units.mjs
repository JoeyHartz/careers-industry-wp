import { LineCounter, parseDocument, isMap, isScalar } from 'yaml';

// Workflow jobs: jobs.<id> runs from the job's key to the line before the next job.
export function ymlUnits(text) {
  const lc = new LineCounter();
  const doc = parseDocument(text, { lineCounter: lc });
  if (doc.errors.length) throw new Error(doc.errors[0].message);
  const root = doc.contents;
  if (!isMap(root)) return [];
  const jobsPair = root.items.find((p) => isScalar(p.key) && p.key.value === 'jobs');
  if (!jobsPair || !isMap(jobsPair.value)) return [];
  const lineCount = text.replace(/\n$/, '').split('\n').length;
  const jobs = jobsPair.value.items;
  const after = root.items[root.items.indexOf(jobsPair) + 1];
  const limit = after ? lc.linePos(after.key.range[0]).line - 1 : lineCount;
  return jobs.map((p, i) => {
    const start = lc.linePos(p.key.range[0]).line;
    const end = i + 1 < jobs.length ? lc.linePos(jobs[i + 1].key.range[0]).line - 1 : limit;
    return { name: `jobs.${p.key.value}`, kind: 'job', start, end };
  });
}
