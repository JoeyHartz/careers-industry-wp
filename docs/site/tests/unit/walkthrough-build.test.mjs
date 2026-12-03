// The build stops on a walkthrough step past the end of its function, and the message names both the step and the page.
import { experimental_AstroContainer as AstroContainer } from 'astro/container';
import { describe, expect, it } from 'vitest';
import Walkthrough from '../../src/components/Walkthrough.astro';
import Step from '../../src/components/Step.astro';
import { getUnit } from '../../src/lib/source.mjs';

const FILE = 'careers-industry-core/inc/events/rules.php';
const NAME = 'cic_event_slug';
const PAGE = '/learn/some-lesson/';

describe('Walkthrough at build time', () => {
  it('throws naming the step and the page for a step outside the function', async () => {
    const container = await AstroContainer.create();
    const n = getUnit(FILE, NAME).end - getUnit(FILE, NAME).start + 1;
    const step = await container.renderToString(Step, { props: { lines: `2-${n + 5}` }, slots: { default: 'Too far.' } });
    await expect(
      container.renderToString(Walkthrough, {
        props: { file: FILE, name: NAME },
        slots: { default: step },
        request: new Request(`http://localhost${PAGE}`),
      }),
    ).rejects.toThrow(`Walkthrough ${FILE}#${NAME}: step "2-${n + 5}" is outside the function's ${n} lines (on page ${PAGE})`);
  });

  it('throws naming the page for a walkthrough with no steps', async () => {
    const container = await AstroContainer.create();
    await expect(
      container.renderToString(Walkthrough, { props: { file: FILE, name: NAME }, request: new Request(`http://localhost${PAGE}`) }),
    ).rejects.toThrow(`Walkthrough ${FILE}#${NAME} has no <Step> inside it (on page ${PAGE})`);
  });
});
