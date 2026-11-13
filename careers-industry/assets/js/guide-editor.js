/*! Careers & Industry: portfolio guide layout editor (1.13.0, phase 2a).
 * Loaded only when "Edit layouts" is pressed on the Portfolio guide section. Shows one example page at a time, drawn by
 * the site's own code from layout data (inc/guide-layout.md), with its frames selectable, movable and resizable.
 * Changes are a draft of the Portfolio page's _ci_guide_layout meta; Done hands them to the page, which saves them
 * when it's updated.
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement, useState = wp.element.useState, useRef = wp.element.useRef, useEffect = wp.element.useEffect;
  var C = wp.components, API = window.CI_ED_API || {}, ED = window.CI_ED || {};
  var clone = function (v) { return v == null ? v : JSON.parse(JSON.stringify(v)); };
  var GRID = 8, SNAP = 5, HIST = 100;
  var TYPES_NOW = ['id']; // the design types editable in this release; the rest come in 1.15.0
  var ZOOMS = [['fit', 'Fit'], ['0.5', '50%'], ['0.75', '75%'], ['1', '100%'], ['1.5', '150%'], ['2', '200%']];
  var TYPE_NAMES = { image: 'Image', drawing: 'Drawing', text: 'Text', list: 'List', quote: 'Quote', stat: 'Stat', color: 'Color block', smart: 'Smart', table: 'Table', group: 'Group' };
  var ROLE_NAMES = { intro: 'Intro', name: 'Name', nav: 'Menu', hero: 'Hero image', title: 'Title', sum: 'Summary', meta: 'Project details', tools: 'Tools', frames: 'Images', gal: 'Gallery', text: 'Text', quote: 'Quote', list: 'List', note: 'Note', final: 'Final image', tag: 'Tagline', stat: 'Result', reflect: 'Reflection', photo: 'Portrait', bio: 'Bio', look: 'Looking for', cv: 'CV', qr: 'QR code', lead: 'Lead project', range: 'Range', relevant: 'Relevant work', ongoing: 'Ongoing work', rough: 'Rough sketches', mid: 'Refined sketches', pal: 'Palette', type: 'Typography', spec: 'Spec table', bom: 'Parts list', stat2: 'Stat' };

  function frameName(f, n) { return (ROLE_NAMES[f.role] || TYPE_NAMES[f.type] || 'Block') + (f.role && !ROLE_NAMES[f.role] ? ' (' + f.role + ')' : '') + ' · ' + (n + 1); }
  function r4(v) { return Math.round(v * 10000) / 10000; }

  function GuideLayoutEditor(p) {
    // the draft: the whole _ci_guide_layout value; history holds earlier drafts for undo
    var D = useRef(null), init = useRef(''), H = useRef({ past: [], future: [] });
    if (D.current === null) { D.current = clone(p.saved || {}) || {}; if (Array.isArray(D.current)) D.current = {}; init.current = JSON.stringify(D.current); }
    var vs = useState(0), ver = vs[0], bump = function () { vs[1](function (n) { return n + 1; }); };
    var ts = useState('id'), type = ts[0], fs = useState(p.fmt === 'pdf' ? 'pdf' : 'web'), fmt = fs[0];
    var defs = (p.defaults || {})[type] || {}, defPages = (defs[fmt] && defs[fmt].pages) || [];
    var pgs = useState(defPages[0] ? defPages[0].id : ''), pid = pgs[0];
    var ss = useState([]), sel = ss[0], zs = useState('fit'), zoom = zs[0], cs = useState(false), asking = cs[0], rs = useState(false), ready = rs[0];
    var frame = useRef(), thumbs = useRef(), R = useRef({}), selRef = useRef(sel); selRef.current = sel;
    var changed = JSON.stringify(D.current) !== init.current;

    // ---- the draft ----
    var defPage = function (id) { return defPages.filter(function (x) { return x.id === id; })[0] || null; };
    var getPage = function (id) { var sv = D.current[type] && D.current[type][fmt] && D.current[type][fmt].pages && D.current[type][fmt].pages[id]; return clone(sv || defPage(id)); };
    var isSaved = function (id) { return !!(D.current[type] && D.current[type][fmt] && D.current[type][fmt].pages && D.current[type][fmt].pages[id]); };
    var commit = function (fn) {
      H.current.past.push(JSON.stringify(D.current)); if (H.current.past.length > HIST) H.current.past.shift(); H.current.future = [];
      fn(D.current); bump();
    };
    var setPage = function (pg) { commit(function (d) { d[type] = d[type] || {}; d[type][fmt] = d[type][fmt] || { pages: {} }; d[type][fmt].pages = d[type][fmt].pages || {}; d[type][fmt].pages[pg.id] = pg; }); };
    var undo = function () { if (!H.current.past.length) return; H.current.future.push(JSON.stringify(D.current)); D.current = JSON.parse(H.current.past.pop()); bump(); };
    var redo = function () { if (!H.current.future.length) return; H.current.past.push(JSON.stringify(D.current)); D.current = JSON.parse(H.current.future.pop()); bump(); };
    var page = getPage(pid) || { frames: [], w: 1, h: 1 }, W = +page.w || 1, PH = +page.h || 1;
    var px = function (f) { return { l: f.x * W / 100, t: f.y * PH / 100, w: f.w * W / 100, h: f.h * PH / 100 }; };

    // ---- drawing: the whole example with the draft, one page shown ----
    var drawHtml = function () {
      var L = API.lib({}, { mark: false, pgLayout: { mode: 'layout', ex: p.defaults, saved: D.current } });
      return L.guideDoc('portfolio', type, fmt).html;
    };
    var head = function () {
      return '<!doctype html><html data-theme="light" style="color-scheme:light"><head><meta charset="utf-8"><meta name="color-scheme" content="light">' + (ED.css || []).map(function (u) { return '<link rel="stylesheet" href="' + u.replace(/"/g, '&quot;') + '">'; }).join('');
    };
    useEffect(function () {
      var f = frame.current, d = f.contentDocument;
      d.open(); d.write(head() + '<style>html,body{margin:0;background:#E9E6E0;min-height:100%}body{overflow:auto}.ge-wrap{position:relative;display:inline-block;min-width:100%;box-sizing:border-box;padding:40px}' +
        '.rd-page{position:relative!important;transform:none!important;transition:none!important;margin:0 auto;box-shadow:none!important}.rd-page .rd-sec{opacity:1!important}.rd-sec.todo>*{opacity:1!important}.rd-sec.todo::after{display:none!important}.pd-bar{display:none!important}' +
        '.rd-page .rd-sec:not(.ge-cur){display:none!important}.rd-page.fmt-pdf{width:610px!important}.fmt-pdf .pd-body{grid-template-columns:1fr!important}.fmt-web .rd-sec.ge-cur{background:#fff;box-shadow:0 2px 0 rgba(0,0,0,.03),0 18px 50px rgba(8,14,28,.16)}' +
        '*{animation:none!important;transition:none!important}.ge-l{position:absolute;inset:0;pointer-events:none;z-index:1000}.rd-page#pv{z-index:0}.ge-b{position:absolute;box-sizing:border-box;pointer-events:auto;cursor:move;outline:1px dashed rgba(56,88,233,.0)}.ge-b:hover{outline-color:rgba(56,88,233,.6)}.ge-b.lock{cursor:default}.ge-b.sel{outline:2px solid #3858e9;outline-offset:0}' +
        '.ge-h{position:absolute;width:10px;height:10px;margin:-5px 0 0 -5px;background:#fff;border:2px solid #3858e9;border-radius:2px;box-sizing:border-box;pointer-events:auto}.ge-g{position:absolute;background:#FF3D8B;pointer-events:none}.ge-g.v{width:1px}.ge-g.h{height:1px}' +
        '.ge-tag{position:absolute;padding:2px 6px;background:#3858e9;color:#fff;font:500 11px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;border-radius:3px;white-space:nowrap;pointer-events:none;transform:translateY(-100%)}.ge-b.hid{outline:1px dashed #999!important;background:repeating-linear-gradient(45deg,rgba(0,0,0,.04) 0 6px,transparent 6px 12px)}</style></head>' +
        '<body tabindex="0"><div class="ge-wrap" id="wrap"><div class="rd-page pd-page" id="pv"></div><div class="ge-l" id="ly"></div></div></body></html>');
      d.close();
      var t = thumbs.current, td = t.contentDocument;
      td.open(); td.write(head() + '<style>html,body{margin:0;background:#f0f0f0}.rd-page{position:relative!important;transform:none!important;margin:0;zoom:.24;box-shadow:none!important;padding:0!important;background:none!important}.pd-bar{display:none!important}.pd-body{display:block!important;padding:30px!important}' +
        '.rd-page.fmt-web{width:612px!important}.rd-page.fmt-pdf{width:670px!important}.rd-sec{opacity:1!important;margin:0 0 56px!important;cursor:pointer;background:#fff;outline:6px solid transparent;outline-offset:8px}.rd-sec.todo>*{opacity:1!important}.rd-sec.todo::after{display:none!important}.rd-sec.ge-cur{outline-color:#3858e9}.rd-sec:hover{outline-color:#b6c3f5}*{animation:none!important;transition:none!important}</style></head><body><div class="rd-page pd-page" id="tv"></div></body></html>');
      td.close();
      var r = R.current; r.d = d; r.page = d.getElementById('pv'); r.ly = d.getElementById('ly'); r.wrap = d.getElementById('wrap'); r.td = td; r.tv = td.getElementById('tv');
      td.addEventListener('click', function (e) { var s = e.target.closest && e.target.closest('.rd-sec'); if (s) { pgs[1](s.dataset.sec); ss[1]([]); } });
      rs[1](true);
    }, []);
    // redraw on any change
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var html = drawHtml();
      r.page.className = 'rd-page pd-page fmt-' + fmt; r.page.innerHTML = html;
      r.tv.className = 'rd-page pd-page fmt-' + fmt; r.tv.innerHTML = html;
      Array.prototype.forEach.call(r.tv.querySelectorAll('.rd-sec'), function (s) { s.classList.toggle('ge-cur', s.dataset.sec === pid); s.setAttribute('title', 'Page: ' + s.dataset.sec); });
      var cur = r.tv.querySelector('.rd-sec.ge-cur'); if (cur && r.lastPid !== pid) { cur.scrollIntoView({ block: 'nearest' }); r.lastPid = pid; }
      var sec = r.page.querySelector('.rd-sec[data-sec="' + pid + '"]'); r.sec = sec;
      if (sec) sec.classList.add('ge-cur');
      // zoom
      r.page.style.zoom = 1; var pw = r.page.offsetWidth || W, avail = frame.current.clientWidth - 80, availH = frame.current.clientHeight - 80, z = zoom === 'fit' ? Math.max(0.25, Math.min(2, avail / pw, fmt === 'pdf' ? availH / (PH + 60) : 9)) : +zoom;
      r.page.style.zoom = z.toFixed(3); r.z = z;
      drawOverlay();
    }, [ready, ver, type, fmt, pid, zoom]);

    // ---- the overlay: a box per frame, handles on the selection, guides while dragging ----
    function rel(e) { var a = e.getBoundingClientRect(), b = R.current.wrap.getBoundingClientRect(); return { l: a.left - b.left, t: a.top - b.top, w: a.width, h: a.height }; }
    function els() { var r = R.current, sec = r.sec; return sec ? Array.prototype.map.call(sec.querySelectorAll('.lay-f'), function (x) { return x; }) : []; }
    function elOf(f) { var sec = R.current.sec; if (!sec) return null; var e = sec; String(f.src).split('.').forEach(function (i) { e = e && e.children[+i]; }); return e; }
    function drawOverlay() {
      var r = R.current, ly = r.ly; if (!ly) return; ly.innerHTML = '';
      var pg = getPage(pid); if (!pg || !r.sec) return;
      var sr = r.sec.getBoundingClientRect(), wr = r.wrap.getBoundingClientRect(), sc = sr.width / (r.sec.clientWidth || 1) * (r.sec.clientWidth / W);
      r.scale = (r.sec.clientWidth / W) * (sr.width / r.sec.offsetWidth || 1); // screen px per page px
      r.ox = sr.left - wr.left + r.sec.clientLeft * (sr.width / r.sec.offsetWidth); r.oy = sr.top - wr.top + r.sec.clientTop * (sr.width / r.sec.offsetWidth);
      void sc;
      pg.frames.forEach(function (f, i) {
        var b = r.d.createElement('div'); b.className = 'ge-b' + (selRef.current.indexOf(i) > -1 ? ' sel' : '') + (f.lock ? ' lock' : '') + (f.hide ? ' hid' : ''); b.dataset.i = i;
        var e = elOf(f), q = e && !f.hide ? rel(e) : null, P = px(f);
        if (q && q.w) { b.style.left = q.l + 'px'; b.style.top = q.t + 'px'; b.style.width = q.w + 'px'; b.style.height = q.h + 'px'; }
        else { b.style.left = (r.ox + P.l * r.scale) + 'px'; b.style.top = (r.oy + P.t * r.scale) + 'px'; b.style.width = Math.max(8, P.w * r.scale) + 'px'; b.style.height = Math.max(8, P.h * r.scale) + 'px'; }
        b.title = frameName(f, i) + (f.lock ? ' (locked)' : '') + (f.hide ? ' (hidden)' : '');
        ly.appendChild(b);
      });
      if (selRef.current.length === 1) {
        var i = selRef.current[0], f = pg.frames[i], box = ly.querySelector('.ge-b[data-i="' + i + '"]'); if (!f || !box) return;
        var tag = r.d.createElement('div'); tag.className = 'ge-tag'; tag.textContent = frameName(f, i); tag.style.left = box.style.left; tag.style.top = (parseFloat(box.style.top) - 4) + 'px'; ly.appendChild(tag);
        if (f.lock) return;
        ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].forEach(function (h) {
          var x = parseFloat(box.style.left), y = parseFloat(box.style.top), w = parseFloat(box.style.width), hh = parseFloat(box.style.height);
          var k = r.d.createElement('div'); k.className = 'ge-h'; k.dataset.h = h; k.title = 'Resize';
          k.style.left = (x + (h.indexOf('w') > -1 ? 0 : h.indexOf('e') > -1 ? w : w / 2)) + 'px'; k.style.top = (y + (h.indexOf('n') > -1 ? 0 : h.indexOf('s') > -1 ? hh : hh / 2)) + 'px';
          k.style.cursor = h + '-resize'; ly.appendChild(k);
        });
      }
    }
    useEffect(function () { if (ready) drawOverlay(); }, [sel]);

    // ---- snapping: the 8-unit grid, the page's edges, margins and center, and the other frames' edges and centers ----
    function targets(pg, skip) {
      var xs = [0, W / 2, W], ys = [0, PH / 2, PH], sec = R.current.sec;
      if (sec) { var cs = sec.ownerDocument.defaultView.getComputedStyle(sec); xs.push(parseFloat(cs.paddingLeft) || 0, W - (parseFloat(cs.paddingRight) || 0)); ys.push(parseFloat(cs.paddingTop) || 0, PH - (parseFloat(cs.paddingBottom) || 0)); }
      pg.frames.forEach(function (f, i) { if (skip.indexOf(i) > -1 || f.hide) return; var q = px(f); xs.push(q.l, q.l + q.w / 2, q.l + q.w); ys.push(q.t, q.t + q.h / 2, q.t + q.h); });
      return { x: xs, y: ys };
    }
    function snap(vals, list, thr) {
      var best = null;
      vals.forEach(function (v, k) { list.forEach(function (t) { var d = t - v; if (Math.abs(d) <= thr && (!best || Math.abs(d) < Math.abs(best.d))) best = { d: d, at: t, k: k }; }); });
      if (best) return best;
      var g = Math.round(vals[0] / GRID) * GRID - vals[0]; return Math.abs(g) <= thr ? { d: g, at: null } : { d: 0, at: null };
    }
    function guides(gx, gy) {
      var r = R.current; Array.prototype.forEach.call(r.ly.querySelectorAll('.ge-g'), function (x) { x.remove(); });
      if (gx != null) { var a = r.d.createElement('div'); a.className = 'ge-g v'; a.style.left = (r.ox + gx * r.scale) + 'px'; a.style.top = r.oy + 'px'; a.style.height = (PH * r.scale) + 'px'; r.ly.appendChild(a); }
      if (gy != null) { var b = r.d.createElement('div'); b.className = 'ge-g h'; b.style.top = (r.oy + gy * r.scale) + 'px'; b.style.left = r.ox + 'px'; b.style.width = (W * r.scale) + 'px'; r.ly.appendChild(b); }
    }

    // ---- mouse and keyboard on the page ----
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var d = r.d, drag = null;
      var place = function (fs2) { // live: move the elements and boxes without a redraw
        fs2.forEach(function (x) {
          var e = elOf(x.f); if (e) { e.style.left = r4(x.l / W * 100) + '%'; e.style.top = r4(x.t / PH * 100) + '%'; e.style.bottom = ''; e.style.translate = ''; e.style.width = r4(x.w / W * 100) + '%'; if (x.sizeH) e.style.height = r4(x.h / PH * 100) + '%'; }
          var b = r.ly.querySelector('.ge-b[data-i="' + x.i + '"]'); if (b) { b.style.left = (r.ox + x.l * r.scale) + 'px'; b.style.top = (r.oy + x.t * r.scale) + 'px'; b.style.width = (x.w * r.scale) + 'px'; if (x.sizeH || !e) b.style.height = (x.h * r.scale) + 'px'; else b.style.height = e.getBoundingClientRect().height + 'px'; }
        });
        Array.prototype.forEach.call(r.ly.querySelectorAll('.ge-h, .ge-tag'), function (x) { x.style.display = 'none'; });
      };
      var down = function (e) {
        if (e.button) return;
        var h = e.target.closest && e.target.closest('.ge-h'), b = e.target.closest && e.target.closest('.ge-b');
        var pg = getPage(pid); if (!pg) return;
        if (!b && !h) { if (e.target.closest && e.target.closest('.ge-wrap')) ss[1]([]); return; }
        e.preventDefault(); d.body.focus();
        var cur = selRef.current.slice();
        if (b) {
          var i = +b.dataset.i;
          if (e.shiftKey) { cur = cur.indexOf(i) > -1 ? cur.filter(function (x) { return x !== i; }) : cur.concat([i]); ss[1](cur); selRef.current = cur; return; }
          if (cur.indexOf(i) < 0) { cur = [i]; ss[1](cur); selRef.current = cur; }
        }
        var moving = cur.filter(function (i) { return !pg.frames[i].lock; }); if (!moving.length) return;
        drag = { h: h ? h.dataset.h : null, x: e.clientX, y: e.clientY, pg: pg, items: moving.map(function (i) { var q = px(pg.frames[i]); return { i: i, f: pg.frames[i], l0: q.l, t0: q.t, w0: q.w, h0: q.h, l: q.l, t: q.t, w: q.w, h: q.h }; }), moved: false, tg: targets(pg, moving) };
      };
      var move = function (e) {
        if (!drag) return;
        var dx = (e.clientX - drag.x) / r.scale, dy = (e.clientY - drag.y) / r.scale;
        if (!drag.moved && Math.abs(dx) + Math.abs(dy) < 2 / r.scale) return; drag.moved = true;
        var thr = SNAP / r.scale, free = e.altKey;
        if (!drag.h) {
          var L = Infinity, T = Infinity, Rr = -Infinity, B = -Infinity;
          drag.items.forEach(function (x) { L = Math.min(L, x.l0); T = Math.min(T, x.t0); Rr = Math.max(Rr, x.l0 + x.w0); B = Math.max(B, x.t0 + x.h0); });
          var sx = free ? { d: 0, at: null } : snap([L + dx, (L + Rr) / 2 + dx, Rr + dx], drag.tg.x, thr), sy = free ? { d: 0, at: null } : snap([T + dy, (T + B) / 2 + dy, B + dy], drag.tg.y, thr);
          drag.items.forEach(function (x) { x.l = x.l0 + dx + sx.d; x.t = x.t0 + dy + sy.d; });
          guides(sx.at, sy.at);
        } else {
          var x = drag.items[0], hh = drag.h, l = x.l0, t = x.t0, rr = x.l0 + x.w0, bb = x.t0 + x.h0, gx = null, gy = null;
          if (hh.indexOf('w') > -1) { l += dx; if (!free) { var s1 = snap([l], drag.tg.x, thr); l += s1.d; gx = s1.at; } }
          if (hh.indexOf('e') > -1) { rr += dx; if (!free) { var s2 = snap([rr], drag.tg.x, thr); rr += s2.d; gx = s2.at; } }
          if (hh.indexOf('n') > -1) { t += dy; if (!free) { var s3 = snap([t], drag.tg.y, thr); t += s3.d; gy = s3.at; } }
          if (hh.indexOf('s') > -1) { bb += dy; if (!free) { var s4 = snap([bb], drag.tg.y, thr); bb += s4.d; gy = s4.at; } }
          if (rr - l < 8) { if (hh.indexOf('w') > -1) l = rr - 8; else rr = l + 8; }
          if (bb - t < 8) { if (hh.indexOf('n') > -1) t = bb - 8; else bb = t + 8; }
          x.l = l; x.t = t; x.w = rr - l; x.h = bb - t; x.sizeH = /[ns]/.test(hh); guides(gx, gy);
        }
        place(drag.items);
      };
      var up = function () {
        if (!drag) return; var dr = drag; drag = null; guides(null, null);
        if (!dr.moved) { drawOverlay(); return; }
        var pg = dr.pg;
        dr.items.forEach(function (x) {
          var f = pg.frames[x.i]; f.x = r4(x.l / W * 100); f.y = r4(x.t / PH * 100); f.w = r4(x.w / W * 100);
          if (x.sizeH) { f.h = r4(x.h / PH * 100); delete f.fit; delete f.g; } // a height set by hand stays put
        });
        setPage(pg);
      };
      var nudge = function (dx, dy) {
        var pg = getPage(pid), cur = selRef.current.filter(function (i) { return pg.frames[i] && !pg.frames[i].lock; }); if (!cur.length) return;
        cur.forEach(function (i) { var f = pg.frames[i]; f.x = r4(f.x + dx / W * 100); f.y = r4(f.y + dy / PH * 100); });
        setPage(pg);
      };
      var key = function (e) {
        if (e.target.closest && e.target.closest('input, textarea, select')) return;
        var pg = getPage(pid), n = pg ? pg.frames.length : 0, cur = selRef.current, mod = e.ctrlKey || e.metaKey;
        if (mod && (e.key === 'z' || e.key === 'Z')) { e.preventDefault(); if (e.shiftKey) redo(); else undo(); return; }
        if (mod && (e.key === 'y' || e.key === 'Y')) { e.preventDefault(); redo(); return; }
        if (e.key === 'Tab' && n) { e.preventDefault(); var at = cur.length ? cur[cur.length - 1] : -1; var nx = ((at + (e.shiftKey ? -1 : 1)) % n + n) % n; ss[1]([nx]); return; }
        if (e.key === 'Escape') { e.preventDefault(); if (cur.length) ss[1]([]); else askClose(); return; }
        var step = e.shiftKey ? GRID : 1;
        if (e.key === 'ArrowLeft') { e.preventDefault(); nudge(-step, 0); } else if (e.key === 'ArrowRight') { e.preventDefault(); nudge(step, 0); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); nudge(0, -step); } else if (e.key === 'ArrowDown') { e.preventDefault(); nudge(0, step); }
      };
      d.addEventListener('pointerdown', down, true); d.addEventListener('pointermove', move); d.addEventListener('pointerup', up); d.addEventListener('keydown', key);
      return function () { d.removeEventListener('pointerdown', down, true); d.removeEventListener('pointermove', move); d.removeEventListener('pointerup', up); d.removeEventListener('keydown', key); };
    }, [ready, ver, type, fmt, pid, zoom]);
    // keyboard in the side panel too (undo, redo, Escape)
    useEffect(function () {
      var k = function (e) {
        if (e.target.closest && e.target.closest('input, textarea, select, [contenteditable]')) return;
        var mod = e.ctrlKey || e.metaKey;
        if (mod && (e.key === 'z' || e.key === 'Z')) { e.preventDefault(); e.stopPropagation(); if (e.shiftKey) redo(); else undo(); }
        else if (mod && (e.key === 'y' || e.key === 'Y')) { e.preventDefault(); e.stopPropagation(); redo(); }
        else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); if (asking) cs[1](false); else askClose(); }
      };
      document.addEventListener('keydown', k, true); return function () { document.removeEventListener('keydown', k, true); };
    }, [asking, ver]);
    var askClose = function () { if (JSON.stringify(D.current) !== init.current) cs[1](true); else p.onClose(); };

    // ---- side panel ----
    var editFrames = function (fn) { var pg = getPage(pid); sel.forEach(function (i) { if (pg.frames[i]) fn(pg.frames[i], i, pg); }); setPage(pg); };
    var num = function (label, val, set, unit) {
      return el(C.__experimentalNumberControl || C.TextControl, { label: label, value: Math.round(val * 10) / 10, type: 'number', step: 1, suffix: unit, __nextHasNoMarginBottom: true, __next40pxDefaultSize: false,
        onChange: function (v) { var n = parseFloat(v); if (isFinite(n)) set(n); } });
    };
    var one = sel.length === 1 ? page.frames[sel[0]] : null, P1 = one ? px(one) : null;
    var setPx = function (k, v) {
      editFrames(function (f) {
        if (k === 'l') f.x = r4(v / W * 100); if (k === 't') f.y = r4(v / PH * 100); if (k === 'w') f.w = r4(Math.max(8, v) / W * 100);
        if (k === 'h') { f.h = r4(Math.max(8, v) / PH * 100); delete f.fit; delete f.g; }
      });
    };
    var zMax = function (pg) { return pg.frames.reduce(function (a, f) { return Math.max(a, +f.z || 0); }, 0); };
    var forward = function () { editFrames(function (f, i, pg) { f.z = zMax(pg) + 1; }); };
    var backward = function () { var pg = getPage(pid); sel.forEach(function (i) { pg.frames.forEach(function (f, j) { if (sel.indexOf(j) < 0) f.z = (+f.z || 0) + 1; }); pg.frames[i].z = 0; }); setPage(pg); };
    var selPanel = sel.length ? el('div', { className: 'ge-panel' },
      el('h3', null, sel.length > 1 ? sel.length + ' blocks' : frameName(one, sel[0])),
      one ? el('div', { className: 'ge-xywh' },
        num('X', P1.l, function (v) { setPx('l', v); }, 'px'), num('Y', P1.t, function (v) { setPx('t', v); }, 'px'),
        num('Width', P1.w, function (v) { setPx('w', v); }, 'px'), num('Height', P1.h, function (v) { setPx('h', v); }, 'px')) : null,
      one && one.fit ? el('p', { className: 'ci-pf-d' }, 'Its height follows its content. Set a height to fix it.') : null,
      el('div', { className: 'ge-row' },
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: forward }, 'Bring forward'),
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: backward }, 'Send back')),
      el(C.CheckboxControl, { label: 'Lock (can’t be moved or resized)', checked: sel.every(function (i) { return page.frames[i] && page.frames[i].lock; }), onChange: function (v) { editFrames(function (f) { if (v) f.lock = 1; else delete f.lock; }); }, __nextHasNoMarginBottom: true }),
      el(C.CheckboxControl, { label: 'Hide on this page', checked: sel.every(function (i) { return page.frames[i] && page.frames[i].hide; }), onChange: function (v) { editFrames(function (f) { if (v) f.hide = 1; else delete f.hide; }); }, __nextHasNoMarginBottom: true }),
      el(C.Button, { variant: 'link', onClick: function () { ss[1]([]); } }, 'Done with this selection')) : null;
    var layers = el('div', { className: 'ge-panel' },
      el('h3', null, 'Blocks on this page'),
      el('p', { className: 'ci-pf-d' }, 'Click one here or on the page. Shift-click adds to the selection. On the page: drag to move (Alt turns off snapping), drag a handle to resize, Tab to go through the blocks, arrow keys to nudge (Shift: 8 units).'),
      el('ol', { className: 'ge-layers' }, page.frames.map(function (f, i) {
        return el('li', { key: i, className: (sel.indexOf(i) > -1 ? 'sel' : '') + (f.hide ? ' hid' : '') },
          el('button', { type: 'button', className: 'ge-ln', onClick: function (e) { ss[1](e.shiftKey ? (sel.indexOf(i) > -1 ? sel.filter(function (x) { return x !== i; }) : sel.concat([i])) : [i]); } }, frameName(f, i)),
          el(C.Button, { icon: f.lock ? 'lock' : 'unlock', size: 'small', label: (f.lock ? 'Unlock ' : 'Lock ') + frameName(f, i), isPressed: !!f.lock, onClick: function () { var pg = getPage(pid); if (pg.frames[i].lock) delete pg.frames[i].lock; else pg.frames[i].lock = 1; setPage(pg); } }),
          el(C.Button, { icon: f.hide ? 'hidden' : 'visibility', size: 'small', label: (f.hide ? 'Show ' : 'Hide ') + frameName(f, i), isPressed: !!f.hide, onClick: function () { var pg = getPage(pid); if (pg.frames[i].hide) delete pg.frames[i].hide; else pg.frames[i].hide = 1; setPage(pg); } }));
      })),
      isSaved(pid) ? el(C.Button, { variant: 'secondary', isDestructive: true, onClick: function () { commit(function (d) { delete d[type][fmt].pages[pid]; }); ss[1]([]); } }, 'Reset this page to the original') : el('p', { className: 'ci-pf-d' }, 'This page has its original layout.'));
    var nChanged = 0; Object.keys(D.current).forEach(function (t) { ['web', 'pdf'].forEach(function (F) { nChanged += Object.keys((D.current[t] && D.current[t][F] && D.current[t][F].pages) || {}).length; }); });

    return el(C.Modal, { title: 'Portfolio guide layouts', isFullScreen: true, isDismissible: false, shouldCloseOnEsc: false, shouldCloseOnClickOutside: false, onRequestClose: function () {}, className: 'ci-rl-modal ge-modal',
        headerActions: el(C.Button, { icon: 'no-alt', label: 'Close', onClick: askClose }) },
      el('div', { className: 'ge-top' },
        el(C.SelectControl, { label: 'Example', value: type, __nextHasNoMarginBottom: true, onChange: function (v) { ts[1](v); ss[1]([]); var dp = (p.defaults[v] && p.defaults[v][fmt] && p.defaults[v][fmt].pages) || []; pgs[1](dp[0] ? dp[0].id : ''); },
          options: (p.types || []).map(function (t) { var on = TYPES_NOW.indexOf(t[0]) > -1; return { value: t[0], label: t[1] + (on ? '' : ' (coming in 1.15)'), disabled: !on }; }) }),
        el(C.SelectControl, { label: 'Format', value: fmt, __nextHasNoMarginBottom: true, options: [{ value: 'web', label: 'Website' }, { value: 'pdf', label: 'PDF' }], onChange: function (v) {
          fs[1](v); ss[1]([]); var dp = (p.defaults[type] && p.defaults[type][v] && p.defaults[type][v].pages) || []; if (!dp.some(function (x) { return x.id === pid; })) pgs[1](dp[0] ? dp[0].id : ''); } }),
        el(C.SelectControl, { label: 'Zoom', value: zoom, __nextHasNoMarginBottom: true, options: ZOOMS.map(function (z) { return { value: z[0], label: z[1] }; }), onChange: zs[1] }),
        el('div', { className: 'ge-undo' },
          el(C.Button, { icon: 'undo', label: 'Undo (Ctrl+Z)', disabled: !H.current.past.length, onClick: undo }),
          el(C.Button, { icon: 'redo', label: 'Redo (Ctrl+Shift+Z)', disabled: !H.current.future.length, onClick: redo })),
        el('span', { className: 'ge-stat' }, nChanged ? nChanged + ' page' + (nChanged > 1 ? 's' : '') + ' changed' : 'No changes yet')),
      el('div', { className: 'ge-win' },
        el('div', { className: 'ge-thumbs' }, el('iframe', { ref: thumbs, title: 'Pages', className: 'ge-tframe', tabIndex: -1 })),
        el('div', { className: 'ge-canvas' }, el('iframe', { ref: frame, title: 'Page ' + pid + '. Click a block to select it.', className: 'ge-frame' })),
        el('div', { className: 'ci-rl-side ge-side' },
          el('p', { className: 'ge-pg' }, 'Page: ', el('b', null, pid), ' · ', Math.round(W) + ' × ' + Math.round(PH)),
          selPanel, layers,
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'tertiary', onClick: askClose }, 'Cancel'),
            el(C.Button, { variant: 'primary', onClick: function () { p.onDone(D.current); } }, changed ? 'Done' : 'Close')))),
      asking ? el('div', { className: 'ci-rg-ask', role: 'alertdialog', 'aria-modal': 'true', 'aria-label': 'Discard changes' },
        el('div', { className: 'ci-rg-askc' },
          el('p', null, el('b', null, 'Discard your layout changes?')),
          el('p', null, 'Nothing you changed in this window has been applied yet.'),
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'secondary', onClick: function () { cs[1](false); } }, 'Keep editing'),
            el(C.Button, { variant: 'primary', isDestructive: true, onClick: p.onClose }, 'Discard')))) : null);
  }
  window.CIGuideEditor = { Window: GuideLayoutEditor };
})(window.wp);
