// WCAG 2 A and AA checks (axe-core, the engine behind Lighthouse's accessibility audit) on the main pages, in both
// colour themes, after each page has drawn itself and its scroll effects have run.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { watchQuiet } = require('../helpers');

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const PAGES = ['/', '/jobs/', '/events/', '/internship-credit/', '/employers/', '/advising/', '/contact/', '/resume/', '/portfolio/', '/pathways/', '/sign-in/',
  // the Illinois Design Expo's pages (1.43.0)
  '/events/illinois-design-expo/exhibitors/', '/events/illinois-design-expo/for-partners/', '/events/illinois-design-expo/for-students/',
  // and the Program and My Expo (1.44.0)
  '/events/illinois-design-expo/program/', '/events/illinois-design-expo/my-expo/'];

for (const theme of ['light', 'dark']) {
  test(`main pages meet WCAG 2 AA (${theme} theme)`, async ({ page }) => {
    test.setTimeout(150000); // sixteen pages, each drawn, scrolled and checked
    await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) {} }, theme);
    const quiet = watchQuiet(page); // each page is checked once it has stopped drawing, not after a fixed pause
    const problems = [];
    for (const path of PAGES) {
      await page.goto(path);
      await quiet(1200);
      // scroll through, so effects that reveal or dim content as it scrolls have run, then back to the top
      await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
      await quiet(900);
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
      for (const x of v) problems.push(path + ' ' + x);
    }
    expect(problems, problems.join('\n')).toEqual([]);
  });
}
