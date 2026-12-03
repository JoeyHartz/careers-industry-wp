// The anchor of a Function entry, and a Markdown plugin that writes it into the page's source tree.
//
// <Function> makes its heading's id itself, so the id is not in the MDX. starlight-links-validator reads ids from the
// MDX tree, so without this plugin every link to a #fn- anchor would be reported as broken. The plugin gives each
// <Function> element an id attribute with its anchor; Function.astro ignores it and makes the same id.

/** The anchor of a Function entry: fn-<name>, with "." as "-" and "::" as "--". */
export function fnAnchor(name) {
  return `fn-${name.replaceAll('::', '--').replaceAll('.', '-')}`;
}

/** A <Function> element's attributes with id="fn-<name>" added, or null when it needs none. */
export function withFnAnchor(node) {
  if (node.type !== 'mdxJsxFlowElement' || node.name !== 'Function') return null;
  const attrs = node.attributes ?? [];
  const name = attrs.find((a) => a.type === 'mdxJsxAttribute' && a.name === 'name');
  if (typeof name?.value !== 'string' || attrs.some((a) => a.type === 'mdxJsxAttribute' && a.name === 'id')) return null;
  return [...attrs, { type: 'mdxJsxAttribute', name: 'id', value: fnAnchor(name.value) }];
}

/** The Sätteri Markdown plugin (markdown.processor in astro.config.mjs). */
export const fnAnchorsPlugin = {
  name: 'fn-anchors',
  mdxJsxFlowElement(node, ctx) {
    const attrs = withFnAnchor(node);
    if (attrs) ctx.setProperty(node, 'attributes', attrs);
  },
};
