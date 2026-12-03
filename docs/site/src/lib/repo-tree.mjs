// The top level of the repository, read from the source index, for <RepoTree>. Build time only.

/**
 * Each top-level folder (with how many of the index's files it holds), then each top-level file, by name.
 * `notes` maps an entry's name to a few words about it; a note for a name that is not there stops the build.
 */
export function topLevel(index, notes = {}) {
  const counts = new Map();
  for (const { path } of index.files) {
    const [head, ...rest] = path.split('/');
    const entry = counts.get(head) ?? { name: head, folder: rest.length > 0, files: 0 };
    entry.files++;
    counts.set(head, entry);
  }
  for (const name of Object.keys(notes)) {
    if (!counts.has(name)) throw new Error(`RepoTree: "${name}" is not at the top of the repository`);
  }
  const byName = (a, b) => (a.name < b.name ? -1 : a.name > b.name ? 1 : 0);
  return [...counts.values()]
    .sort((a, b) => Number(b.folder) - Number(a.folder) || byName(a, b))
    .map((e) => (notes[e.name] ? { ...e, note: notes[e.name] } : e));
}
