// WCAG 2 A and AA checks (axe-core, the engine behind Lighthouse's accessibility audit) on the main pages, in both
// colour themes, after each page has drawn itself and its scroll effects have run. The last test is the Site tour's card
// and panel (axe, keyboard, outline, reduced motion, a small window).
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { watchQuiet, ourPhpErrors } = require('../helpers');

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

// The Site tour's offer card and panel (phase 1), in both themes: axe on the Overview with the card, on stops 1 and 2, and
// on stop 2 as the phone's bottom sheet; the panel by keyboard alone; its outline, reduced motion and a small window.
const TOUR_AXE = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
test("the Site tour's card and panel meet WCAG 2.2 AA, by keyboard, in both themes", async ({ page, request }) => {
  test.setTimeout(240000);
  const R = '/wp-json/ci-e2e/v1/';
  await request.post(R + 'ci-reset');
  const student = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student' } })).json();
  const problems = [];
  const axe = async (label) => {
    // smooth scrolling has ended: the scroll position is the same on two frames in a row
    await expect.poll(() => page.evaluate(() => new Promise((r) => { const y = scrollY; requestAnimationFrame(() => requestAnimationFrame(() => r(scrollY === y))); }))).toBe(true);
    await page.evaluate(() => Promise.allSettled(document.getAnimations().filter((a) => a.effect.getComputedTiming().endTime !== Infinity).map((a) => a.finished))); // the sections fade in (a loop never ends; a cancelled one is settled too)
    await page.addScriptTag({ content: AXE });
    const v = await page.evaluate(async (tags) => (await window.axe.run(document, { runOnly: tags })).violations
      .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')), TOUR_AXE);
    for (const x of v) problems.push(label + ' ' + x);
  };
  const stop = async (n, h) => {
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + n + ' of 7');
    await expect(page.locator('#ci-tour-h')).toHaveText(h);
    await expect(page.locator('#ci-tour-h')).toBeFocused();
    await expect(page.locator('.ci-tour-on')).toHaveCount(1);
    await expect(page.locator('#ci-tour')).not.toHaveClass(/is-moving/);
  };
  try {
    await page.setViewportSize({ width: 1280, height: 900 });
    for (const theme of ['light', 'dark']) {
      await page.emulateMedia({ colorScheme: theme, reducedMotion: 'no-preference' });
      await page.context().clearCookies({ name: /^wordpress_(?!test_cookie)/ });
      await page.goto('/wp-login.php');
      let filled = false; // formLogin's fill-and-check, for this throwaway account
      for (let i = 0; i < 3 && !filled; i++) {
        await page.fill('#user_login', student.login);
        await page.fill('#user_pass', student.password);
        filled = (await page.inputValue('#user_login')) === student.login && (await page.inputValue('#user_pass')) === student.password;
      }
      expect(filled, 'the sign-in form holds the username and password').toBe(true);
      await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
      await expect(page.locator('#login_error')).toHaveCount(0);
      await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) {} }, theme);

      // the Overview with the offer card
      await page.goto('/account/');
      await expect(page.locator('.ci-tour-offer')).toBeVisible();
      await axe(theme + ' offer card');

      // stop 1, then by keyboard alone to stop 2
      await page.locator('[data-ci-tour="offer"]').click();
      await stop(1, 'Your account');
      const panel = page.locator('#ci-tour');
      await expect(panel).toHaveAttribute('role', 'dialog');
      expect(await panel.evaluate((e) => e.getAttribute('aria-modal'))).toBeNull();
      const name = await panel.evaluate((e) => e.getAttribute('aria-labelledby').split(' ').map((id) => document.getElementById(id).textContent).join(' '));
      expect(name).toContain('Stop 1 of 7');
      expect(name).toContain('Your account');
      expect(await page.locator('.ci-tour-on').evaluate((e) => getComputedStyle(e).outlineStyle), theme + ' the highlight is an outline').toBe('solid');
      await expect(page.locator('#ci-tour button', { hasText: /^Back$/ })).toHaveCount(0);
      await axe(theme + ' stop 1');
      await page.keyboard.press('Tab');
      await expect(page.locator('#ci-tour button:focus')).toHaveText('Next');
      await page.keyboard.press('Tab');
      await expect(page.locator('#ci-tour button:focus')).toHaveText('Exit tour');
      await page.keyboard.press('Shift+Tab');
      await expect(page.locator('#ci-tour button:focus')).toHaveText('Next');
      await page.keyboard.press('Enter');
      await expect(page).toHaveURL(/\/jobs\/$/);
      await stop(2, 'Jobs and internships');
      await axe(theme + ' stop 2');

      // the same stop as the phone's sheet
      await page.setViewportSize({ width: 390, height: 844 });
      await expect(page.locator('#ci-tour')).toHaveClass(/is-sheet/);
      await axe(theme + ' stop 2, phone sheet');

      // a small window (a 1280x900 one at 200% zoom is 640x450): the panel is inside it
      await page.setViewportSize({ width: 640, height: 450 });
      await expect.poll(() => panel.evaluate((e) => { const r = e.getBoundingClientRect(); return r.left >= 0 && r.top >= 0 && r.right <= innerWidth && r.bottom <= innerHeight; }), theme + ' the panel is inside a 640x450 window').toBe(true);

      // reduced motion: the panel's buttons row is the one thing in it with a transition (tour.css); it has one with no
      // preference (the control), and under reduce the site's own rule (site.css, .001ms, computed 1e-06s) removes it
      const acts = page.locator('#ci-tour .ci-tour-acts');
      const dur = () => acts.evaluate((e) => parseFloat(getComputedStyle(e).transitionDuration));
      expect(await dur(), theme + ' the buttons row fades with no motion preference').toBeGreaterThanOrEqual(0.2);
      await page.emulateMedia({ colorScheme: theme, reducedMotion: 'reduce' });
      expect(await dur(), theme + ' and not under reduced motion').toBeLessThanOrEqual(0.000001);
      await page.keyboard.press('Escape'); // end the tour; the next theme starts from the card again
      await expect(page.locator('#ci-tour')).toHaveCount(0);
      await page.setViewportSize({ width: 1280, height: 900 });
      await request.post(R + 'ci-reset'); // clears the throwaway student, so make a fresh one for the other theme
      Object.assign(student, await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student' } })).json());
    }
  } finally {
    await request.post(R + 'ci-reset');
  }
  expect(problems, problems.join('\n')).toEqual([]);
  expect(await ourPhpErrors(request)).toEqual([]);
});
