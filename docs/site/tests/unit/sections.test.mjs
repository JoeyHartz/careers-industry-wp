import { describe, expect, it } from 'vitest';
import { llmsTxt, sectionOf } from '../../src/lib/sections.mjs';

describe('sectionOf', () => {
  it('puts a page in the most specific section', () => {
    expect(sectionOf('index')).toBe('Home');
    expect(sectionOf('start-here')).toBe('Start here');
    expect(sectionOf('learn/00-foundations/01-what-is-a-website')).toBe('Learn: Part 0: Foundations');
    expect(sectionOf('codebase')).toBe('Codebase');
    expect(sectionOf('codebase/careers-industry-core/inc/events/rules')).toBe('Codebase: Plugin');
    expect(sectionOf('codebase/careers-industry/inc/event-page')).toBe('Codebase: Theme');
    expect(sectionOf('glossary')).toBe('Glossary');
    expect(sectionOf('')).toBe('Other');
  });
});

describe('llmsTxt', () => {
  it('lists every page by section in sidebar order, then the agent reference', () => {
    const txt = llmsTxt({
      title: 'Learn',
      summary: 'Teaches code.',
      site: 'https://x.dev',
      pages: [
        { id: 'glossary', title: 'Glossary', description: 'Words.' },
        { id: 'codebase/careers-industry-core/inc/events/rules', title: 'rules.php', description: 'Rules.' },
        { id: 'start-here', title: 'Start here', description: '' },
        { id: 'index', title: 'Home', description: 'Welcome.' },
      ],
      agentFiles: ['README.md', 'careers-industry-core/inc/events/rules.php.md'],
    });
    expect(txt).toBe([
      '# Learn', '', '> Teaches code.', '',
      '## Home', '', '- [Home](https://x.dev/): Welcome.', '',
      '## Start here', '', '- [Start here](https://x.dev/start-here/)', '',
      '## Codebase: Plugin', '', '- [rules.php](https://x.dev/codebase/careers-industry-core/inc/events/rules/): Rules.', '',
      '## Glossary', '', '- [Glossary](https://x.dev/glossary/): Words.', '',
      '## Agent reference', '', 'Plain Markdown, generated from the pages, the facts of each function and the code notes. Start with README.md.', '',
      '- [README.md](https://x.dev/agents/README.md)',
      '- [careers-industry-core/inc/events/rules.php.md](https://x.dev/agents/careers-industry-core/inc/events/rules.php.md)',
      '',
    ].join('\n'));
  });
});
