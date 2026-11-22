#!/usr/bin/env node
/*
 * Measures the portfolio guide's example pages, as the code draws them, and writes them as layout data:
 * careers-industry/assets/data/pg-layout-<type>.json, one file per design type, with both formats.
 *
 *   node tools/guide-capture.js [site address]          write the files (default http://localhost:8099)
 *   node tools/guide-capture.js [site address] --check  only compare, and fail if they're out of date
 *   node tools/guide-capture.js --validate               no browser: every design type has a well-formed file (release workflow)
 *
 * Needs Playwright and a running copy of the site with this theme, using the same fonts as the live site
 * (Inter Tight self-hosted in assets/fonts, or reachable from Google Fonts), because frame sizes follow the text.
 * Each page's blocks become frames: the page's children, except plain layout containers (a split, a grid, the
 * sketch progression…), whose children become frames instead. Positions are percentages of the page's padding box.
 * See careers-industry/inc/guide-layout.md for the format.
 */
const fs = require('fs'), path = require('path');
const args = process.argv.slice(2), check = args.includes('--check'), base = (args.find((a) => !a.startsWith('--')) || 'http://localhost:8099').replace(/\/$/, '');
const OUT = path.join(__dirname, '..', 'careers-industry', 'assets', 'data');

// --validate: no browser needed (the release workflow runs this). Every design type has a well-formed file.
if (args.includes('--validate')) {
  const st = JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'careers-industry', 'inc', 'site-text.json'), 'utf8'));
  const types = (st.fields.find((f) => f.k === 'Portfolio guide|Design types') || { d: [] }).d.map((t) => t[0]); let bad = 0;
  if (!types.length) { console.error('No design types: the "Portfolio guide|Design types" field is missing from site-text.json or empty, so there is nothing to validate'); process.exit(1); }
  const num = (v) => typeof v === 'number' && isFinite(v);
  types.forEach((k) => {
    const file = path.join(OUT, 'pg-layout-' + k + '.json'); let d;
    try { d = JSON.parse(fs.readFileSync(file, 'utf8')); } catch (e) { console.error('missing or unreadable: ' + path.relative(process.cwd(), file)); bad++; return; }
    ['web', 'pdf'].forEach((F) => {
      const pages = d[F] && d[F].pages; if (!Array.isArray(pages) || !pages.length) { console.error(k + ' ' + F + ': no pages'); bad++; return; }
      pages.forEach((pg) => { if (!pg.id || !num(pg.h) || !Array.isArray(pg.frames) || !pg.frames.every((f) => /^\d+(\.\d+)*$/.test(f.src) && ['x', 'y', 'w', 'h'].every((q) => num(f[q])))) { console.error(k + ' ' + F + ' page ' + pg.id + ': malformed'); bad++; } });
    });
  });
  console.log(bad ? bad + ' problem(s) in the guide layouts' : 'Guide layouts OK (' + types.join(', ') + ')'); process.exit(bad ? 1 : 0);
}
let chromium; try { ({ chromium } = require('playwright')); } catch (e) { console.error('Playwright is needed: npm i -D playwright'); process.exit(2); }

// runs in the page: measure #pd-page as drawn
function measure() {
  const DIS = ['pd-split', 'pd-opsplit', 'pd-grid', 'pd-st', 'pd-sk', 'pd-cw', 'pd-end', 'pd-end-c'];
  const r4 = (v) => Math.round(v * 10000) / 10000, r2 = (v) => Math.round(v * 100) / 100;
  const sig = (el) => { const t = el.textContent.replace(/\d+|/g, '').replace(/\s+/g, ' ').trim(); let h = 5381; for (let i = 0; i < t.length; i++) h = ((h * 33) ^ t.charCodeAt(i)) >>> 0; return h.toString(36); };
  const plainBox = (el) => { const cs = getComputedStyle(el); return (cs.backgroundColor === 'rgba(0, 0, 0, 0)' || cs.backgroundColor === 'transparent') && cs.backgroundImage === 'none' && cs.boxShadow === 'none' && !parseFloat(cs.borderTopWidth) && !parseFloat(cs.borderBottomWidth) && !parseFloat(cs.borderLeftWidth) && !parseFloat(cs.borderRightWidth) && cs.overflow === 'visible'; };
  const kind = (el) => {
    const t = el.tagName.toLowerCase(), c = el.className && el.className.baseVal == null ? el.className : '';
    if (/\b(pd-sk|sk-g|sk-flow|st-donut|pd-tl|pd-kpi|kp-c)\b/.test(c) || el.querySelector(':scope > .pd-qrc') || t === 'svg') return 'smart';
    if (t === 'figure' || /\b(pd-bleed|pd-tile|op-img|pd-gal|pd-bento|pd-call|cw-grid|pd-brand|pd-pdev|pd-mats)\b/.test(c)) return el.querySelector('img') ? 'image' : 'drawing';
    if (t === 'blockquote') return 'quote';
    if (t === 'ul' || t === 'ol' || t === 'dl') return 'list';
    if (t === 'table') return 'table';
    if (/\b(st-n|pd-stat)\b/.test(c)) return 'stat';
    if (/^(h\d|p)$/.test(t)) return 'text';
    return 'group';
  };
  document.querySelectorAll('#pd-page .pin').forEach((p) => p.remove());
  document.querySelectorAll('#pd-page .mk, #pd-page .hl').forEach((e) => e.classList.remove('mk', 'hl'));
  return [...document.querySelectorAll('#pd-page .rd-sec')].map((sec) => {
    const sr = sec.getBoundingClientRect(), ox = sr.left + sec.clientLeft, oy = sr.top + sec.clientTop, W = sec.clientWidth, H = sec.clientHeight;
    const frames = [], kids = {};
    const walk = (el, p) => {
      kids[p.join('.')] = el.children.length;
      [...el.children].forEach((c, i) => {
        const q = p.concat(i);
        if (DIS.some((d) => c.classList.contains(d)) && !c.hasAttribute('data-k') && plainBox(c) && c.children.length) return walk(c, q);
        const r = c.getBoundingClientRect(), cs = getComputedStyle(c), positioned = cs.position !== 'static';
        if (cs.display === 'none') return; // shown only in the other format; stays as it is
        const f = { id: sec.dataset.sec + '-' + (frames.length + 1), src: q.join('.'), type: kind(c), role: c.getAttribute('data-k') || '',
          x: r4((r.left - ox) / W * 100), y: r4((r.top - oy) / H * 100), w: r4(r.width / W * 100), h: r4(r.height / H * 100),
          z: positioned ? (cs.zIndex !== 'auto' ? +cs.zIndex || 1 : 1) : 0 };
        // which way it grows when its text gets longer (a pin, an edit): down, up (anchored to the bottom) or both ways
        if (!(c instanceof SVGElement) && c.tagName !== 'TABLE') {
          const t = document.createElement('div'); t.style.cssText = 'display:block;height:30px;margin:0;padding:0;border:0'; c.appendChild(t);
          const r2 = c.getBoundingClientRect(); t.remove();
          if (r2.height > r.height + 20) { const up = r.top - r2.top, dn = r2.bottom - r.bottom; if (up > 20 && dn < 2) f.g = 'up'; else if (up > 8 && dn > 8) f.g = 'mid'; }
          // its height follows its content (rather than being stretched by a grid or flex row)
          const keep = c.getAttribute('style'); c.style.setProperty('height', 'auto', 'important'); c.style.setProperty('align-self', 'flex-start', 'important'); c.style.setProperty('flex', 'none', 'important');
          const r3 = c.getBoundingClientRect(); if (keep == null) c.removeAttribute('style'); else c.setAttribute('style', keep);
          if (Math.abs(r3.height - r.height) < 0.6 && r2.height > r.height + 20) f.fit = 1;
        }
        frames.push(f);
      });
    };
    walk(sec, []);
    return { id: sec.dataset.sec, w: r2(W), h: r2(H), tx: sig(sec), kids, frames };
  });
}

(async () => {
  const br = await chromium.launch(); const ctx = await br.newContext({ viewport: { width: 1500, height: 1000 }, reducedMotion: 'reduce' }); const p = await ctx.newPage();
  const errs = []; p.on('pageerror', (e) => errs.push(e.message));
  await p.goto(base + '/'); const url = await p.evaluate(() => (window.CI && CI.routes && CI.routes.portfolio) || '');
  if (!url) { console.error('No portfolio page found at ' + base); process.exit(2); }
  await p.goto(url + (url.includes('?') ? '&' : '?') + 'pglayout=classic'); await p.waitForTimeout(500);
  const types = await p.$$eval('#pg .pg-types button[data-p]', (b) => b.map((x) => x.dataset.p));
  let stale = 0;
  for (const k of types) {
    const out = { v: 1, type: k };
    for (const F of ['web', 'pdf']) {
      await p.evaluate(([k, F]) => { localStorage.setItem('ci-pg-type', JSON.stringify(k)); localStorage.setItem('ci-pg-fmt', JSON.stringify(F)); }, [k, F]);
      await p.reload(); await p.waitForSelector('#pd-page .rd-sec');
      await p.evaluate(() => document.fonts.ready);
      await p.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important}' });
      await p.evaluate(() => { const pg = document.getElementById('pd-page'); pg.style.transform = 'none'; });
      await p.waitForTimeout(150);
      const got = await p.evaluate(() => ({ type: (document.querySelector('#pg .pg-types [aria-pressed="true"]') || {}).dataset, fmt: document.getElementById('pd-page').className }));
      if (!got.type || got.type.p !== k || got.fmt.indexOf('fmt-' + F) < 0) { console.error('Couldn’t show ' + k + ' / ' + F); process.exit(1); }
      out[F] = { pages: await p.evaluate(measure) };
    }
    const file = path.join(OUT, 'pg-layout-' + k + '.json'), json = JSON.stringify(out) + '\n';
    const n = out.web.pages.reduce((a, x) => a + x.frames.length, 0) + out.pdf.pages.reduce((a, x) => a + x.frames.length, 0);
    if (check) { const same = fs.existsSync(file) && fs.readFileSync(file, 'utf8') === json; if (!same) stale++; console.log((same ? 'up to date  ' : 'OUT OF DATE ') + path.relative(process.cwd(), file)); }
    else { fs.mkdirSync(OUT, { recursive: true }); fs.writeFileSync(file, json); console.log('wrote ' + path.relative(process.cwd(), file) + ' (' + n + ' frames, ' + json.length + ' bytes)'); }
  }
  if (errs.length) console.error('page errors:', errs.join(' | '));
  await br.close();
  if (check && stale) { console.error(stale + ' layout file(s) out of date. Run: node tools/guide-capture.js'); process.exit(1); }
})();
