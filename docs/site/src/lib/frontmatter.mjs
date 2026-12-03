// The keys this site adds to a page's frontmatter, on top of Starlight's own (src/content.config.ts).
// The object is strict, and Starlight's merge keeps that, so an unknown key (`sources:` for `source:`) fails the build
// instead of leaving a page silently uncounted by the coverage check.
import { z } from 'astro/zod';

export const pageFrontmatter = z.strictObject({
  // the repository file a Codebase page explains (WRITING.md, section 7)
  source: z.string().optional(),
  // glob patterns of pictures and fonts a page explains (Contributing > Coverage)
  covers: z.array(z.string()).optional(),
});
