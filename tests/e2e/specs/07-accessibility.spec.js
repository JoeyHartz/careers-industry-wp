// WCAG 2 A and AA checks (axe-core, the engine behind Lighthouse's accessibility audit) on the main pages, in both
// colour themes, after each page has drawn itself and its scroll effects have run. The last two tests are the Site tour's:
// the student's card and panel (axe, keyboard, outline, reduced motion, a small window), then the tours for faculty,
// partners and alumni (axe, and each stop's outline at least 3:1 against its background).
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

// The Site tours for faculty, partners and alumni (phase 2), in both themes. axe on an employer partner's Overview with the
// offer card and on the Community and Alumni stops with the panel; and on every stop of the four tours, the highlight's
// outline against the background just outside it (inside it when it is drawn inside the target, is-inset) is at least 3:1
// (WCAG 1.4.11). Every stop must have its target outlined, except the Expo's (the test site's Expo page doesn't draw Table registration); a
// background image or gradient behind an outline can't be measured, and fails.
const TOUR_STOPS = { // each stop id's page (a CI.routes key) and account tab, as tour.js STOPS has them
  account: ['account', 'overview'], proposals: ['account', 'proposals'], students: ['account', 'students'], invite: ['account', 'invite'],
  org: ['account', 'org'], post: ['account', 'jobs'], profile: ['account', 'profile'], meetings: ['account', 'advising'],
  events: ['events'], advising: ['advising'], resume: ['resume'], jobs: ['jobs'], community: ['community'], alumni: ['alumni'], expo: ['expo'],
};
test("the Site tours for faculty, partners and alumni: axe, and the highlight's outline is 3:1 against its background", async ({ page, request }) => {
  test.setTimeout(900000);
  const R = '/wp-json/ci-e2e/v1/';
  await request.post(R + 'ci-reset');
  const problems = [], ratios = [];
  const axe = async (label) => {
    await expect.poll(() => page.evaluate(() => new Promise((r) => { const y = scrollY; requestAnimationFrame(() => requestAnimationFrame(() => r(scrollY === y))); }))).toBe(true);
    await page.evaluate(() => Promise.allSettled(document.getAnimations().filter((a) => a.effect.getComputedTiming().endTime !== Infinity).map((a) => a.finished)));
    await page.addScriptTag({ content: AXE });
    const v = await page.evaluate(async (tags) => (await window.axe.run(document, { runOnly: tags })).violations
      .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')), TOUR_AXE);
    for (const x of v) problems.push(label + ' ' + x);
  };
  /** The outline's colour against the background beside it, as the WCAG ratio; null when the stop has no outline (the fallback); image is true when a background image is in the walk. */
  const outlineRatio = () => page.evaluate(() => {
    const e = document.querySelector('.ci-tour-on');
    if (!e) return null;
    const rgba = (s) => { const m = s.match(/[\d.]+/g).map(Number); return { r: m[0], g: m[1], b: m[2], a: m.length > 3 ? m[3] : 1 }; };
    const over = (f, b) => ({ r: f.r * f.a + b.r * (1 - f.a), g: f.g * f.a + b.g * (1 - f.a), b: f.b * f.a + b.b * (1 - f.a), a: 1 });
    const lum = (c) => { const l = [c.r, c.g, c.b].map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2]; };
    const cs = getComputedStyle(e), inset = e.classList.contains('is-inset');
    const out = rgba(cs.outlineColor);
    // the layers from the nearest opaque background (the target's own when inset, else its parent's) up to the element
    let layers = [], n = inset ? e : e.parentElement, image = false;
    for (; n; n = n.parentElement) { const st = getComputedStyle(n), c = rgba(st.backgroundColor); if (st.backgroundImage !== 'none') image = true; if (c.a > 0) layers.push(c); if (c.a === 1) break; }
    let bg = layers.length && layers[layers.length - 1].a === 1 ? layers.pop() : rgba(getComputedStyle(document.body).colorScheme === 'dark' ? 'rgb(14,23,40)' : 'rgb(255,255,255)');
    while (layers.length) bg = over(layers.pop(), bg);
    const a = lum(out), b = lum(bg);
    return { image, ratio: (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05), outline: cs.outlineColor, bg: 'rgb(' + [bg.r, bg.g, bg.b].map(Math.round).join(',') + ')', inset, tag: e.tagName.toLowerCase() + (e.getAttribute('data-sec') ? '[' + e.getAttribute('data-sec') + ']' : '') + (e.id ? '#' + e.id : '') + (e.className ? '.' + String(e.className).split(/\s+/).filter((c) => c !== 'ci-tour-on' && c !== 'is-inset').join('.') : '') };
  });
  let expoId = null;
  try {
    await page.setViewportSize({ width: 1280, height: 900 });
    expoId = (await (await request.post(R + 'expo-seed')).json()).id; // a published Expo, so the employer's Expo stop is there
    for (const theme of ['light', 'dark']) {
      await page.emulateMedia({ colorScheme: theme, reducedMotion: 'no-preference' });
      for (const role of ['faculty', 'employer', 'community', 'alumni']) {
        const label = theme + ' ' + role;
        const who = await (await request.post(R + 'ci-person', { data: { who: 'new', as: role } })).json();
        await page.context().clearCookies({ name: /^wordpress_(?!test_cookie)/ });
        await page.goto('/wp-login.php');
        let filled = false;
        for (let i = 0; i < 3 && !filled; i++) {
          await page.fill('#user_login', who.login);
          await page.fill('#user_pass', who.password);
          filled = (await page.inputValue('#user_login')) === who.login && (await page.inputValue('#user_pass')) === who.password;
        }
        expect(filled, 'the sign-in form holds the username and password').toBe(true);
        await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
        await expect(page.locator('#login_error')).toHaveCount(0);
        await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) {} }, theme);

        await page.goto('/account/');
        if (role === 'employer') { // the Overview with the offer card
          await expect(page.locator('.ci-tour-offer')).toBeVisible();
          await axe(label + ' offer card');
        }
        const tour = await page.evaluate(() => ({ ...window.CI.tour, routes: window.CI.routes, id: window.CI.me.id }));
        expect(tour.role, label).toBe({ faculty: 'faculty', employer: 'employer', community: 'community', alumni: 'alumni' }[role]);
        if (role === 'employer') expect(tour.stops, label + ' has the Expo stop (an Expo is published)').toContain('expo');
        for (let i = 0; i < tour.stops.length; i++) {
          const id = tour.stops[i], [view, tab] = TOUR_STOPS[id];
          const stopLabel = label + ' stop ' + (i + 1) + ' ' + id;
          await page.evaluate((s) => sessionStorage.setItem('ci-tour', JSON.stringify(s)), { id: tour.id, role: tour.role, stops: tour.stops, i, paused: false });
          await page.goto('about:blank'); // a fresh page load, not a hash change on the last stop's page
          await page.goto(tour.routes[view] + (tab ? '#' + tab : ''));
          await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + (i + 1) + ' of ' + tour.stops.length);
          await expect(page.locator('#ci-tour-h')).toBeFocused();
          await expect(page.locator('#ci-tour')).not.toHaveClass(/is-moving/);
          const m = await outlineRatio();
          if (!m) {
            ratios.push(stopLabel + ': no outline');
            // only the Expo's Table registration may be undrawn (the test site's Expo page lacks it); every other target must be there
            if (id !== 'expo') problems.push(stopLabel + ': no highlighted target, the panel shows the fallback');
          } else if (m.image) {
            ratios.push(stopLabel + ': background image, can\'t measure');
            problems.push(stopLabel + ': background image, can\'t measure (a background-image or gradient is behind the outline: ' + m.tag + ')');
          } else {
            ratios.push(stopLabel + ': ' + m.ratio.toFixed(2) + ':1 ' + m.outline + ' on ' + m.bg + (m.inset ? ' (inside)' : '') + ' ' + m.tag);
            if (m.ratio < 3) problems.push(stopLabel + ': the outline is ' + m.ratio.toFixed(2) + ':1 against its background (' + m.outline + ' on ' + m.bg + ', ' + m.tag + ')');
          }
          if ((role === 'community' && id === 'community') || (role === 'alumni' && id === 'alumni')) await axe(stopLabel + ' with the panel');
        }
        await page.keyboard.press('Escape');
      }
      await request.post(R + 'ci-reset'); // clears the throwaway accounts, so the other theme makes fresh ones (the Expo stays published)
    }
  } finally {
    if (expoId) await request.post(R + 'expo-status?id=' + expoId + '&status=draft');
    await request.post(R + 'ci-reset');
  }
  test.info().annotations.push({ type: 'outline contrast', description: ratios.join('\n') });
  require('fs').writeFileSync(test.info().outputPath('outline-contrast.txt'), ratios.join('\n') + '\n');
  expect(problems, problems.join('\n')).toEqual([]);
  expect(await ourPhpErrors(request)).toEqual([]);
});
