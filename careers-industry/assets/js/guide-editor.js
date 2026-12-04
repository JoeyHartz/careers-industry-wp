/*! Careers & Industry: portfolio guide layout editor (1.13.0; content 1.14.0; steps 1.16.0; design types, masters, history 1.17.0).
 * Loaded only when "Edit layouts" is pressed on the Portfolio guide section. Shows one example page at a time, drawn by
 * the site's own code from layout data (inc/guide-layout.md): its blocks can be moved, resized, edited, added, copied
 * and removed, and pages added, copied, reordered and removed. Changes are a draft of the Portfolio page's
 * _ci_guide_layout meta; Done hands them to the page, which saves them when it's updated.
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement, useState = wp.element.useState, useRef = wp.element.useRef, useEffect = wp.element.useEffect;
  var C = wp.components, API = window.CI_ED_API || {}, ED = window.CI_ED || {};
  var clone = function (v) { return v == null ? v : JSON.parse(JSON.stringify(v)); };
  var GRID = 8, SNAP = 5, HIST = 100;
  var TYPES_NOW = null; // every design type is editable since 1.15.0
  var ZOOMS = [['fit', 'Fit'], ['0.5', '50%'], ['0.75', '75%'], ['1', '100%'], ['1.5', '150%'], ['2', '200%']];
  var TYPE_NAMES = { image: 'Image', drawing: 'Drawing', text: 'Text', list: 'List', quote: 'Quote', stat: 'Stat', color: 'Color block', smart: 'Smart', table: 'Table', group: 'Group' };
  var KIND_NAMES = { text: 'Text', list: 'List', quote: 'Quote', stat: 'Stat', color: 'Color block', art: 'Drawing', image: 'Image', html: 'Block', smart: 'Smart block' };
  var SMART_NAMES = { prog: 'Sketch progression', tl: 'Timeline', qr: 'QR code' };
  var ROLE_NAMES = { intro: 'Intro', name: 'Name', nav: 'Menu', hero: 'Hero image', title: 'Title', sum: 'Summary', meta: 'Project details', tools: 'Tools', frames: 'Images', gal: 'Gallery', text: 'Text', quote: 'Quote', list: 'List', note: 'Note', final: 'Final image', tag: 'Tagline', stat: 'Result', reflect: 'Reflection', photo: 'Portrait', bio: 'Bio', look: 'Looking for', cv: 'CV', qr: 'QR code', lead: 'Lead project', range: 'Range', relevant: 'Relevant work', ongoing: 'Ongoing work', rough: 'Rough sketches', mid: 'Refined sketches', pal: 'Palette', type: 'Typography', spec: 'Spec table', bom: 'Parts list', stat2: 'Stat' };
  var STYLES = [['heading', 'Heading'], ['label', 'Small label'], ['lead', 'Lead'], ['body', 'Body'], ['caption', 'Caption']];
  var COLORS = [['navy', '#13294B', 'Navy'], ['orange', '#FF5F05', 'Orange'], ['rust', '#C84500', 'Dark orange'], ['tint', '#FFE3D2', 'Peach'], ['mist', '#D5DBE5', 'Mist'], ['paper', '#F8F6F2', 'Paper'], ['white', '#FFFFFF', 'White']];
  var NEW = {
    text: function () { return { k: 'text', st: 'body', html: 'New text' }; }, list: function () { return { k: 'list', st: 'body', items: ['First point', 'Second point'] }; },
    quote: function () { return { k: 'quote', html: '“A quote, in their words.”' }; }, stat: function () { return { k: 'stat', num: '23 of 30', html: 'What the number means' }; },
    color: function () { return { k: 'color', col: 'tint' }; }, art: function () { return { k: 'art', art: 'render', n: 0 }; }, journey: function () { return { k: 'art', art: 'journey', n: 0 }; },
    prog: function () { return { k: 'smart', s: 'prog' }; }, tl: function () { return { k: 'smart', s: 'tl' }; }, qr: function () { return { k: 'smart', s: 'qr' }; }, image: function () { return { k: 'image', fit: 'cover', fx: 50, fy: 50, z: 1 }; }
  };
  var TEXTY = { text: 1, list: 1, quote: 1, stat: 1 };

  function frameName(f, n) {
    var nm = f.c && f.c.k === 'smart' ? SMART_NAMES[f.c.s] || 'Smart block' : f.c && f.c.k !== 'html' ? KIND_NAMES[f.c.k] : (ROLE_NAMES[f.role] || TYPE_NAMES[f.type] || 'Block') + (f.role && !ROLE_NAMES[f.role] ? ' (' + f.role + ')' : '');
    return nm + ' · ' + (n + 1);
  }
  function r4(v) { return Math.round(v * 10000) / 10000; }
  function uid(p) { return (p || 'f') + Math.random().toString(36).slice(2, 7); }
  function sig(el) { var t = el.textContent.replace(/\s+/g, ' ').trim(), h = 5381; for (var i = 0; i < t.length; i++) h = ((h * 33) ^ t.charCodeAt(i)) >>> 0; return h.toString(36); }
  // a block as drawn, saved as HTML: drawings as placeholders, images as their settings, without the layout's own marks
  function snapshot(e, sec) {
    var c = e.cloneNode(true), d = e.ownerDocument;
    var swap = function (root) {
      Array.prototype.slice.call(root.querySelectorAll('svg[data-art]')).forEach(function (s) { var i = d.createElement('i'); i.setAttribute('data-art', s.getAttribute('data-art')); s.replaceWith(i); });
      Array.prototype.slice.call(root.querySelectorAll('img[data-ci]')).forEach(function (m) { var i = d.createElement('img'); i.setAttribute('data-ci', m.getAttribute('data-ci')); m.replaceWith(i); });
      Array.prototype.slice.call(root.querySelectorAll('.pin')).forEach(function (x) { x.remove(); });
      Array.prototype.slice.call(root.querySelectorAll('[contenteditable]')).forEach(function (x) { x.removeAttribute('contenteditable'); });
      Array.prototype.slice.call(root.querySelectorAll('.mk, .hl, .lay-x')).forEach(function (x) { x.classList.remove('mk', 'hl', 'lay-x'); });
    };
    var top = d.createElement('div'); top.appendChild(c); swap(top);
    if (c.matches && c.matches('svg[data-art]')) { var i0 = d.createElement('i'); i0.setAttribute('data-art', c.getAttribute('data-art')); var fg = d.createElement('figure'); fg.className = 'pf-art'; fg.appendChild(i0); c.replaceWith(fg); c = fg; }
    c.classList.remove('lay-f', 'mk', 'hl', 'pf-ctx'); c.removeAttribute('style'); c.removeAttribute('data-fid'); c.removeAttribute('contenteditable'); c.removeAttribute('data-pf');
    if (!c.getAttribute('class')) c.removeAttribute('class');
    var html = c.outerHTML;
    if (sec) { // copied out of its page: keep the containers it sat in, as display:contents wrappers, so its styles still apply
      c.setAttribute('data-pf', '1'); html = c.outerHTML;
      for (var a = e.parentElement; a && a !== sec; a = a.parentElement) {
        var cls = String(a.getAttribute('class') || '').replace(/\b(lay-x|lay-f|mk|hl|pf-ctx)\b/g, '').trim();
        html = '<div class="' + cls + ' pf-ctx" style="display:contents">' + html + '</div>';
      }
      if (html.indexOf('pf-ctx') < 0) html = '<div class="pf-ctx" style="display:contents">' + html + '</div>';
    }
    return { k: 'html', html: html };
  }
  function cleanInline(h) { // bold and italic only
    var d = document.createElement('div'); d.innerHTML = h;
    (function walk(n) {
      Array.prototype.slice.call(n.childNodes).forEach(function (x) {
        if (x.nodeType !== 1) return; walk(x);
        var t = x.tagName.toLowerCase(), keep = { b: 'b', strong: 'b', i: 'i', em: 'i', br: 'br' }[t];
        if (keep) { if (keep !== t) { var y = document.createElement(keep); while (x.firstChild) y.appendChild(x.firstChild); x.replaceWith(y); } else Array.prototype.slice.call(x.attributes).forEach(function (a) { x.removeAttribute(a.name); }); }
        else { while (x.firstChild) x.parentNode.insertBefore(x.firstChild, x); x.remove(); }
      });
    })(d);
    return d.innerHTML.replace(/&nbsp;/g, ' ').replace(/(<br>)+$/, '').trim();
  }

  /* The drawing picker: thumbnails of the drawing library. */
  function ArtPicker(p) {
    var kinds = useState(function () { try { return API.META.artKinds(); } catch (e) { return []; } })[0];
    return el('div', { className: 'ge-arts', role: 'group', 'aria-label': 'Drawings' }, kinds.map(function (k) {
      return el('button', { key: k, type: 'button', 'aria-pressed': p.value === k, 'aria-label': 'Drawing: ' + k, className: 'ge-art' + (p.value === k ? ' on' : ''), title: k, onClick: function () { p.onPick(k); },
        dangerouslySetInnerHTML: { __html: API.META.art(k, 0) } });
    }));
  }

  function LazyText(p) {
    var v = useState(p.value), cur = v[0];
    useEffect(function () { v[1](p.value); }, [p.value]);
    var save = function () { if (cur !== p.value) p.onSave(cur); };
    return el(C.TextControl, { label: p.label, help: p.help, value: cur, __nextHasNoMarginBottom: true, onChange: v[1], onBlur: save, onKeyDown: function (e) { if (e.key === 'Enter') { e.preventDefault(); save(); } } });
  }
  var PERF = { draw: 0, moves: 0, moveMs: 0 }; // how long a redraw and a drag step take (read by the tests)
  function GuideLayoutEditor(p) {
    // the draft: the whole _ci_guide_layout value; history holds earlier drafts for undo
    // (1.16.0) with the wording (t: the examples' stages) and the shared steps, undone together
    var D = useRef(null), TT = useRef(null), SH = useRef(null), init = useRef({}), H = useRef({ past: [], future: [] }), CLIP = useRef(null), LIB = useRef(null);
    if (D.current === null) {
      D.current = clone(p.saved || {}) || {}; if (Array.isArray(D.current)) D.current = {};
      TT.current = clone(p.t || {}) || {}; if (Array.isArray(TT.current)) TT.current = {};
      SH.current = Array.isArray(p.steps) && p.steps.length ? clone(p.steps) : clone(API.lib(TT.current, { mark: false }).defaults.portfolio);
      init.current = { all: JSON.stringify([D.current, TT.current, SH.current]), t: JSON.stringify(TT.current), s: JSON.stringify(SH.current) };
    }
    var snapAll = function () { return JSON.stringify([D.current, TT.current, SH.current]); };
    var vs = useState(0), ver = vs[0], bump = function () { vs[1](function (n) { return n + 1; }); };
    var ts = useState('id'), type = ts[0], fs = useState(p.fmt === 'pdf' ? 'pdf' : 'web'), fmt = fs[0];
    // design types (1.17.0): a type added here starts from another type's default layouts (the 5th part of its row)
    var TKEY = 'Portfolio guide|Design types', exKey = function (k) { return 'Portfolio guide|Example: ' + k; };
    var baseOf = function (T) { var rows = TT.current && TT.current[TKEY], r = Array.isArray(rows) ? rows.filter(function (x) { return x && x[0] === T; })[0] : null; return r && r[4] ? r[4] : T; };
    var defsF = function (F, T) { return (((p.defaults || {})[baseOf(T || type)] || {})[F || fmt] || {}).pages || []; }, defPages = defsF();
    var pgs = useState(defPages[0] ? defPages[0].id : ''), pid = pgs[0];
    var mds = useState('layout'), md = mds[0], sts = useState(1), stp = sts[0], pks = useState(false), picking = pks[0], pls = useState(false), playing = pls[0], rms = useState(false), rmAsk = rms[0];
    var nst = useState(''), newName = nst[0], nsa = useState(false), toAll = nsa[0], smu = useState({}), sameUI = smu[0];
    // 1.17.0: the side panel can show design types, the master or the history instead; copying a page from another example
    var sps = useState(''), side = sps[0], cps = useState(''), cpFrom = cps[0], ntn = useState(''), ntName = ntn[0], nts = useState(''), ntShort = nts[0], ntf = useState(''), ntFrom = ntf[0];
    var tds = useState(''), tDel = tds[0], hss = useState(null), hist = hss[0], hns = useState(''), histNote = hns[0];
    var mdRef = useRef(md); mdRef.current = md; var stpRef = useRef(stp); stpRef.current = stp; var pickRef = useRef(picking); pickRef.current = picking;
    var ss = useState([]), sel = ss[0], zs = useState('fit'), zoom = zs[0], cs = useState(false), asking = cs[0], rs = useState(false), ready = rs[0];
    var es = useState(-1), editing = es[0], ap = useState(false), artOpen = ap[0], tpl = useState(''), ds = useState(false), delAsk = ds[0], ov = useState([]), over = ov[0], mg = useState([]), stale = mg[0];
    var frame = useRef(), thumbs = useRef(), R = useRef({}), selRef = useRef(sel), PICK = useRef(null), GO = useRef(null), CHK = useRef({}); selRef.current = sel;
    var editRef = useRef(editing); editRef.current = editing; var STOP = useRef(null); STOP.current = stopEdit; // STOP: the newest stopEdit, for listeners added once
    var changed = snapAll() !== init.current.all;

    // ---- the draft ----
    // one copy of the site's code, reused for every redraw (building it is the slow part); it reads the draft through cfg,
    // and is built again when the wording changes (a stage added, renamed or moved)
    var lib = function () {
      if (!LIB.current) { var cfg = { mode: 'layout', ex: p.defaults, saved: {} }; LIB.current = { cfg: cfg, L: API.lib(TT.current, { mark: false, pgLayout: cfg }), stg: {} }; }
      LIB.current.cfg.saved = D.current; return LIB.current.L;
    };
    var exOf = function (T) { return lib().pgEx(T || type); }; // { key: its field, v: a copy to change }
    var stagesNow = function (T) { T = T || type; var L = lib(), c = LIB.current.stg; if (!c[T]) c[T] = L.pgEx(T).v.stages || []; return c[T]; };
    var codeIds = function (T) { return ['head', 'grid', 'cover'].concat(stagesNow(T).map(function (x) { return x[0]; }), ['outcome', 'about', 'end']); };
    var names = lib().pgPages(type) || {};
    var typesNow = function () { return lib().pgTypes(); };
    var pickType = function (v) { ts[1](v); ss[1]([]); es[1](-1); cps[1](''); var o = order(fmt, v); pgs[1](o[0] || ''); };
    var store = function (F, T) { T = T || type; F = F || fmt; var d = D.current; d[T] = d[T] || {}; d[T][F] = d[T][F] || {}; d[T][F].pages = d[T][F].pages || {}; return d[T][F]; };
    var peek = function (F, T) { T = T || type; return (D.current[T] && D.current[T][F || fmt]) || {}; };
    var defPage = function (id, F, T) { return defsF(F, T).filter(function (x) { return x.id === id; })[0] || null; };
    var stdPage = function (F, T) { // the size of a stage's page in this format
      F = F || fmt; var dp = defsF(F, T), st = dp.filter(function (x) { return ['head', 'grid', 'cover', 'outcome', 'about', 'end'].indexOf(x.id) < 0; })[0] || dp[0];
      return { w: st ? +st.w : (F === 'pdf' ? 610 : 548), h: F === 'pdf' ? (st ? +st.h : 471) : 360 };
    };
    var getPage = function (id, F, T) {
      var sv = (peek(F, T).pages || {})[id], dp = defPage(id, F, T); if (sv || dp) return clone(sv || dp);
      return codeIds(T).indexOf(id) > -1 ? Object.assign({ id: id, frames: [], code: 1 }, stdPage(F, T)) : null; // drawn by the code, with no layout yet
    };
    var isSaved = function (id) { return !!(peek().pages || {})[id]; };
    var order = function (F, T) { // page ids in drawing order, as the site lays them out (a stage added since goes after the one before it)
      var sv = peek(F, T), svp = sv.pages || {}, ids = defsF(F, T).map(function (x) { return x.id; }), code = codeIds(T);
      Object.keys(svp).forEach(function (id) { if (ids.indexOf(id) < 0 && svp[id].add) ids.push(id); }); // a step's own page is placed with the code's pages, below
      var o = Array.isArray(sv.order) ? sv.order.filter(function (id) { return ids.indexOf(id) > -1 || (code.indexOf(id) > -1 && svp[id]); }) : [];
      ids.forEach(function (id) { if (o.indexOf(id) < 0) o.push(id); });
      var prev = null; code.forEach(function (id) { if (o.indexOf(id) < 0) o.splice(prev ? o.indexOf(prev) + 1 : 0, 0, id); prev = id; });
      return o.filter(function (id) { var pg = svp[id]; if (pg && pg.del) return false; return (pg && pg.add) || code.indexOf(id) > -1; });
    };
    var secOf = function (id, F, T) { var pg = getPage(id, F, T); return pg ? (pg.add ? pg.sec : id) : id; };
    var commit = function (fn) {
      H.current.past.push(snapAll()); if (H.current.past.length > HIST) H.current.past.shift(); H.current.future = [];
      var t0 = JSON.stringify(TT.current); fn(D.current); if (JSON.stringify(TT.current) !== t0) LIB.current = null; bump();
    };
    var restore = function (str) { var a = JSON.parse(str), t0 = JSON.stringify(TT.current); D.current = a[0]; TT.current = a[1]; SH.current = a[2]; if (JSON.stringify(TT.current) !== t0) LIB.current = null; };
    var setPage = function (pg) { commit(function () { delete pg.code; store().pages[pg.id] = pg; }); };
    var undo = function () { if (!H.current.past.length) return; H.current.future.push(snapAll()); restore(H.current.past.pop()); es[1](-1); bump(); };
    var redo = function () { if (!H.current.future.length) return; H.current.past.push(snapAll()); restore(H.current.future.pop()); es[1](-1); bump(); };
    var page = getPage(pid) || { frames: [], w: 1, h: 1 }, W = +page.w || 1, PH = +page.h || 1;
    var px = function (f) { return { l: f.x * W / 100, t: f.y * PH / 100, w: f.w * W / 100, h: f.h * PH / 100 }; };
    var live = function (f) { return !f.del; }; // removed blocks stay in the list only as "removed"

    // ---- drawing: the whole example with the draft, one page shown ----
    // one copy of the site's code, reused for every redraw (building it is the slow part); it reads the draft through cfg
    var drawHtml = function (F) { return lib().guideDoc('portfolio', type, F || fmt).html; };
    var head = function () {
      return '<!doctype html><html data-theme="light" style="color-scheme:light"><head><meta charset="utf-8"><meta name="color-scheme" content="light">' + (ED.css || []).map(function (u) { return '<link rel="stylesheet" href="' + u.replace(/"/g, '&quot;') + '">'; }).join('') + (ED.fontCss ? '<style>' + ED.fontCss + '</style>' : '');
    };
    var secSel = function (id) { return '.rd-sec[data-pg="' + id + '"], .rd-sec[data-sec="' + id + '"]:not([data-pg])'; };
    useEffect(function () {
      var f = frame.current, d = f.contentDocument;
      d.open(); d.write(head() + '<style>html,body{margin:0;background:#E9E6E0;min-height:100%}body{overflow:auto}.ge-wrap{position:relative;display:inline-block;min-width:100%;box-sizing:border-box;padding:40px}' +
        '.rd-page{position:relative!important;transition:none!important;box-shadow:none!important}.rd-page#pv{z-index:0;transform-origin:0 0}.rd-page .rd-sec{opacity:1!important}.rd-sec.todo>*{opacity:1!important}.rd-sec.todo::after{display:none!important}.pd-bar{display:none!important}' +
        '.rd-page .rd-sec:not(.ge-cur){display:none!important}.rd-page.fmt-pdf{width:610px!important}.fmt-pdf .pd-body{grid-template-columns:1fr!important}.fmt-web .rd-sec.ge-cur:not(.pd-endpg){background:#fff;box-shadow:0 2px 0 rgba(0,0,0,.03),0 18px 50px rgba(8,14,28,.16)}' +
        '*{animation:none!important;transition:none!important}.ge-l{position:absolute;inset:0;pointer-events:none;z-index:1000}.ge-b{position:absolute;box-sizing:border-box;pointer-events:auto;cursor:move;outline:1px dashed rgba(56,88,233,.0)}.ge-b:hover{outline-color:rgba(56,88,233,.6)}.ge-b.lock{cursor:default}.ge-b.sel{outline:2px solid #3858e9;outline-offset:0}' +
        '.ge-b.over{outline:2px solid #cc1818!important}.ge-b.over::after{content:"Doesn’t fit";position:absolute;right:0;bottom:-18px;padding:1px 5px;background:#cc1818;color:#fff;font:600 10px/1.4 sans-serif;border-radius:3px;white-space:nowrap}.ge-b.edit{display:none}' +
        '.ge-h{position:absolute;width:10px;height:10px;margin:-5px 0 0 -5px;background:#fff;border:2px solid #3858e9;border-radius:2px;box-sizing:border-box;pointer-events:auto}.ge-g{position:absolute;background:#FF3D8B;pointer-events:none}.ge-g.v{width:1px}.ge-g.h{height:1px}' +
        '.ge-tag{position:absolute;padding:2px 6px;background:#3858e9;color:#fff;font:500 11px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;border-radius:3px;white-space:nowrap;pointer-events:none;transform:translateY(-100%)}.ge-b.hid{outline:1px dashed #999!important;background:repeating-linear-gradient(45deg,rgba(0,0,0,.04) 0 6px,transparent 6px 12px)}' +
        '.ge-editing{outline:2px solid #C84500!important;outline-offset:2px;cursor:text}.ge-editing svg,.ge-editing .pf-empty{cursor:default}.ge-tb{position:absolute;display:flex;gap:2px;padding:2px;background:#1e1e1e;border-radius:6px;pointer-events:auto;transform:translateY(calc(-100% - 6px));z-index:2}' +
        '.ge-tb button{border:0;background:none;color:#fff;font:600 12px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:6px 9px;border-radius:4px;cursor:pointer}.ge-tb button:hover{background:#3c3c3c}.ge-pt{position:absolute;outline:2px dashed #FF5F05;outline-offset:1px;pointer-events:none}.ge-pin{position:absolute;width:22px;height:22px;margin:-11px 0 0 -11px;border-radius:50%;background:#FF5F05;color:#fff;font:700 12px/22px -apple-system,BlinkMacSystemFont,sans-serif;text-align:center;pointer-events:none;box-shadow:0 2px 6px rgba(0,0,0,.25);z-index:3}.picking .ge-b{cursor:crosshair}.picking .ge-b:hover{outline:2px solid #FF5F05}</style></head>' +
        '<body tabindex="0" aria-label="Page canvas. Tab and Shift+Tab move between blocks, arrow keys nudge the selected block (Shift: 8 units), Enter edits its text, Delete removes it, Escape clears the selection."><div class="ge-wrap" id="wrap"><div class="rd-page pd-page" id="pv"></div><div class="ge-l" id="ly"></div></div></body></html>');
      d.close();
      var t = thumbs.current, td = t.contentDocument;
      td.open(); td.write(head() + '<style>html,body{margin:0;background:#f0f0f0}.rd-page{position:relative!important;transform:none!important;margin:0;zoom:.24;box-shadow:none!important;padding:0!important;background:none!important}.pd-bar{display:none!important}.pd-body{display:block!important;padding:30px!important}' +
        '.rd-page.fmt-web{width:612px!important}.rd-page.fmt-pdf{width:670px!important}.rd-sec{opacity:1!important;margin:0 0 56px!important;cursor:pointer;background:#fff;outline:6px solid transparent;outline-offset:8px}.rd-sec.todo>*{opacity:1!important}.rd-sec.todo::after{display:none!important}.rd-sec.ge-cur{outline-color:#3858e9}.rd-sec.ge-step{box-shadow:0 0 0 18px #FF5F05}.rd-sec:hover{outline-color:#b6c3f5}*{animation:none!important;transition:none!important}' +
        '.rd-sec[data-pg]::before{content:"Added";position:absolute;right:8px;top:8px;z-index:9;padding:6px 14px;background:#3858e9;color:#fff;font:600 30px/1 sans-serif;border-radius:8px}</style></head><body><div class="rd-page pd-page" id="tv"></div></body></html>');
      td.close();
      var r = R.current; r.d = d; r.page = d.getElementById('pv'); r.ly = d.getElementById('ly'); r.wrap = d.getElementById('wrap'); r.td = td; r.tv = td.getElementById('tv');
      if (d.fonts && d.fonts.ready) d.fonts.ready.then(function () { setTimeout(bump, 50); }); // sizes (and the fit check) need the page's fonts
      td.addEventListener('click', function (e) { var s = e.target.closest && e.target.closest('.rd-sec'); if (s) { STOP.current(); pgs[1](s.dataset.pg || s.dataset.sec); ss[1]([]); } });
      rs[1](true);
    }, []);
    // pages whose wording was changed in the side panel before 1.14.0 (drawn by the code, not their layout)
    useEffect(function () {
      if (!ready) return;
      var out = [];
      ['web', 'pdf'].forEach(function (F) {
        var dp = defsF(F), svp = ((D.current[type] || {})[F] || {}).pages || {};
        var tmp = R.current.d.createElement('div'); tmp.innerHTML = API.lib(TT.current, { mark: false, pgLayout: { mode: 'classic' } }).guideDoc('portfolio', type, F).html;
        dp.forEach(function (pg) { if (svp[pg.id] || !pg.tx) return; var s = tmp.querySelector('.rd-sec[data-sec="' + pg.id + '"]'); if (s && sig(s) !== pg.tx) out.push(F + ':' + pg.id); });
      });
      mg[1](out);
    }, [ready, type, ver]);
    // redraw on any change
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var t0 = performance.now(), html = drawHtml();
      r.page.className = 'rd-page pd-page fmt-' + fmt; r.page.innerHTML = html;
      // the thumbnails follow a moment later, so a run of changes (nudging, typing numbers) redraws them once
      var thumbsNow = function () {
        r.tv.className = 'rd-page pd-page fmt-' + fmt; r.tv.innerHTML = r.pending || html; r.pending = null; lib().pgFit(r.tv);
        Array.prototype.forEach.call(r.tv.querySelectorAll('.rd-sec'), function (s) { var id = s.dataset.pg || s.dataset.sec; s.classList.toggle('ge-cur', id === pid); s.classList.toggle('ge-step', (r.stepIds || []).indexOf(id) > -1 || r.stepIds === 'all'); s.setAttribute('title', names[s.dataset.sec] || id); });
        var cur = r.tv.querySelector('.rd-sec.ge-cur'); if (cur && r.lastPid !== pid) { cur.scrollIntoView({ block: 'nearest' }); r.lastPid = pid; }
      };
      clearTimeout(r.thumbT); r.pending = html;
      if (r.lastKey !== type + fmt + pid) { r.lastKey = type + fmt + pid; thumbsNow(); } else r.thumbT = setTimeout(thumbsNow, 350);
      var sec = r.page.querySelector(secSel(pid)); r.sec = sec;
      if (sec) sec.classList.add('ge-cur');
      lib().pgFit(r.page); // drawings fit their frames, once the page is showing
      // scaled with a transform, like the live guide's camera, so text wraps exactly as it does on the site (zoom re-wraps it)
      r.page.style.transform = 'none'; r.page.style.margin = '0';
      var pw = r.page.offsetWidth || W, ph = r.page.offsetHeight || PH, avail = frame.current.clientWidth - 80, availH = frame.current.clientHeight - 80, z = zoom === 'fit' ? Math.max(0.25, Math.min(2, avail / pw, fmt === 'pdf' ? availH / (PH + 60) : 9)) : +zoom;
      r.page.style.transform = 'scale(' + z.toFixed(4) + ')';
      r.page.style.margin = '0 ' + (pw * (z - 1)).toFixed(1) + 'px ' + (ph * (z - 1)).toFixed(1) + 'px ' + Math.max(0, (avail - pw * z) / 2).toFixed(1) + 'px';
      r.z = z;
      drawOverlay();
      if (editRef.current > -1) startEdit(editRef.current, true);
      PERF.draw = Math.round(performance.now() - t0);
    }, [ready, ver, type, fmt, pid, zoom, md, stp]);

    // ---- the overlay: a box per frame, handles on the selection, guides while dragging ----
    function rel(e) { var a = e.getBoundingClientRect(), b = R.current.wrap.getBoundingClientRect(); return { l: a.left - b.left, t: a.top - b.top, w: a.width, h: a.height }; }
    function elOf(f) {
      var sec = R.current.sec; if (!sec) return null;
      if (f.id) { var x = sec.querySelector('[data-fid="' + f.id + '"]'); if (x) return x; }
      if (!f.src || f.c) return null;
      var e = sec; String(f.src).split('.').forEach(function (i) { e = e && e.children[+i]; }); return e;
    }
    // blocks whose text doesn't fit their box, or runs off the page (measured fresh each time the boxes are drawn)
    function measure(pg) {
      var r = R.current, sec = r.sec, bad = []; if (!sec || !pg) return bad;
      var sb = sec.getBoundingClientRect(), tol = 3 * (r.z || 1);
      pg.frames.forEach(function (f, i) {
        var e = elOf(f); if (!e || f.hide || f.del) return;
        var texty = /text|list|quote|stat|group/.test(f.c ? (TEXTY[f.c.k] || f.c.k === 'html' ? 'text' : '') : f.type); if (!texty) return;
        var b = e.getBoundingClientRect(), rg = r.d.createRange(); rg.selectNodeContents(e); var tb = rg.getBoundingClientRect(); // where its text actually ends
        // an original block at its original size is as designed; edited, resized and added blocks are checked against their box
        var dp = defPage(pid), d0 = !f.c && dp && dp.frames.filter(function (x) { return x.id === f.id; })[0], asIs = d0 && d0.w === f.w && d0.h === f.h;
        if (tb.height && ((!f.fit && !asIs && (tb.bottom > b.bottom + tol || tb.right > b.right + tol)) || (!asIs && tb.bottom > sb.bottom + tol))) bad.push(i);
      });
      return bad;
    }
    function drawOverlay() {
      var r = R.current, ly = r.ly; if (!ly) return; ly.innerHTML = '';
      var pg = getPage(pid); if (!pg || !r.sec) return;
      var bad = measure(pg), key = pid + ':' + bad.join(); if (r.badKey !== key) { r.badKey = key; ov[1](bad); }
      var sr = r.sec.getBoundingClientRect(), wr = r.wrap.getBoundingClientRect(), k = sr.width / (r.sec.offsetWidth || 1); // the page's scale on screen
      r.scale = (r.sec.clientWidth / W) * k; r.ox = sr.left - wr.left + r.sec.clientLeft * k; r.oy = sr.top - wr.top + r.sec.clientTop * k;
      pg.frames.forEach(function (f, i) {
        if (!live(f)) return;
        var b = r.d.createElement('div'); b.className = 'ge-b' + (selRef.current.indexOf(i) > -1 ? ' sel' : '') + (f.lock ? ' lock' : '') + (f.hide ? ' hid' : '') + (bad.indexOf(i) > -1 ? ' over' : '') + (editRef.current === i ? ' edit' : ''); b.dataset.i = i;
        var e = elOf(f), q = e && !f.hide ? rel(e) : null, P = px(f);
        if (q && q.w) { b.style.left = q.l + 'px'; b.style.top = q.t + 'px'; b.style.width = q.w + 'px'; b.style.height = q.h + 'px'; }
        else { b.style.left = (r.ox + P.l * r.scale) + 'px'; b.style.top = (r.oy + P.t * r.scale) + 'px'; b.style.width = Math.max(8, P.w * r.scale) + 'px'; b.style.height = Math.max(8, P.h * r.scale) + 'px'; }
        b.title = frameName(f, i) + (f.lock ? ' (locked)' : '') + (f.hide ? ' (hidden)' : '') + (bad.indexOf(i) > -1 ? ' (doesn’t fit)' : '');
        ly.appendChild(b);
      });
      // Steps: the step's pins, numbered, on the parts they point to
      r.wrap.classList.toggle('picking', !!pickRef.current);
      if (mdRef.current === 'steps' && r.pins) r.pins.forEach(function (a, k) {
        Array.prototype.forEach.call(r.sec.querySelectorAll('[data-k="' + String(a[0]).replace(/[^\w-]/g, '') + '"]'), function (t) {
          var q = rel(t); if (!q.w) return;
          var o = r.d.createElement('div'); o.className = 'ge-pt'; o.style.cssText = 'left:' + q.l + 'px;top:' + q.t + 'px;width:' + q.w + 'px;height:' + q.h + 'px'; ly.appendChild(o);
          var n = r.d.createElement('div'); n.className = 'ge-pin'; n.textContent = k + 1; n.style.left = q.l + 'px'; n.style.top = q.t + 'px'; ly.appendChild(n);
        });
      });
      if (selRef.current.length === 1 && editRef.current < 0) {
        var i = selRef.current[0], f = pg.frames[i], box = ly.querySelector('.ge-b[data-i="' + i + '"]'); if (!f || !box) return;
        var tag = r.d.createElement('div'); tag.className = 'ge-tag'; tag.textContent = frameName(f, i); tag.style.left = box.style.left; tag.style.top = (parseFloat(box.style.top) - 4) + 'px'; ly.appendChild(tag);
        if (f.lock) return;
        ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].forEach(function (h) {
          var x = parseFloat(box.style.left), y = parseFloat(box.style.top), w = parseFloat(box.style.width), hh = parseFloat(box.style.height);
          var kk = r.d.createElement('div'); kk.className = 'ge-h'; kk.dataset.h = h; kk.title = 'Resize';
          kk.style.left = (x + (h.indexOf('w') > -1 ? 0 : h.indexOf('e') > -1 ? w : w / 2)) + 'px'; kk.style.top = (y + (h.indexOf('n') > -1 ? 0 : h.indexOf('s') > -1 ? hh : hh / 2)) + 'px';
          kk.style.cursor = h + '-resize'; ly.appendChild(kk);
        });
      }
    }
    useEffect(function () { if (ready) drawOverlay(); }, [sel, editing]);

    // ---- editing text in place ----
    function startEdit(i, again) {
      var r = R.current, pg = getPage(pid), f = pg && pg.frames[i]; if (!f || f.lock) return;
      if (f.c && !TEXTY[f.c.k] && f.c.k !== 'html' && !(f.c.k === 'art' || f.c.k === 'image')) return;
      if (!f.c && !again) { // a block the code draws becomes its own copy first, so its words can change
        var e0 = elOf(f); if (!e0) return; f.c = snapshot(e0, null); R.current.focusNext = true; setPage(pg); es[1](i); return;
      }
      var e = elOf(f); if (!e) return;
      var host = e;
      if (f.c && (f.c.k === 'art' || f.c.k === 'image')) { host = e.querySelector('figcaption'); if (!host) return; }
      es[1](i); editRef.current = i;
      host.contentEditable = 'true'; host.classList.add('ge-editing'); e.classList.add('ge-editing');
      Array.prototype.forEach.call(host.querySelectorAll('svg, .pf-empty, img'), function (x) { x.setAttribute('contenteditable', 'false'); });
      var b = r.ly.querySelector('.ge-b[data-i="' + i + '"]'); if (b) b.classList.add('edit');
      var tb = r.d.createElement('div'); tb.className = 'ge-tb'; var q = rel(e); tb.style.left = q.l + 'px'; tb.style.top = q.t + 'px';
      [['B', 'Bold (Ctrl+B)', function () { r.d.execCommand('bold'); }, 'font-weight:800'], ['I', 'Italic (Ctrl+I)', function () { r.d.execCommand('italic'); }, 'font-style:italic'], ['Done', 'Finish editing (Esc)', function () { stopEdit(); }, '']].forEach(function (x) {
        var bt = r.d.createElement('button'); bt.type = 'button'; bt.textContent = x[0]; bt.title = x[1]; bt.setAttribute('aria-label', x[1]); bt.style.cssText = x[3];
        bt.addEventListener('mousedown', function (ev) { ev.preventDefault(); }); bt.addEventListener('click', function (ev) { ev.preventDefault(); x[2](); }); tb.appendChild(bt);
      });
      r.ly.appendChild(tb); r.editHost = host; r.editEl = e;
      if (!again || r.focusNext) { r.focusNext = false; frame.current.focus(); host.focus(); var s = r.d.defaultView.getSelection(), rg = r.d.createRange(); rg.selectNodeContents(host); rg.collapse(false); s.removeAllRanges(); s.addRange(rg); }
    }
    function stopEdit() {
      var r = R.current, i = editRef.current; if (i < 0) return;
      es[1](-1); editRef.current = -1;
      var pg = getPage(pid), f = pg && pg.frames[i], e = r.editEl, host = r.editHost; r.editEl = r.editHost = null;
      if (!f || !e) { bump(); return; }
      var c = clone(f.c) || {};
      if (c.k === 'text' || c.k === 'quote') c.html = cleanInline(host.innerHTML);
      else if (c.k === 'stat') { var bb = host.querySelector('b'), sp = host.querySelector('span'); c.num = cleanInline(bb ? bb.innerHTML : ''); c.html = cleanInline(sp ? sp.innerHTML : ''); }
      else if (c.k === 'list') { var lis = host.querySelectorAll('li'); c.items = lis.length ? Array.prototype.map.call(lis, function (li) { return cleanInline(li.innerHTML); }).filter(function (x) { return x; }) : [cleanInline(host.innerHTML)]; }
      else if (c.k === 'art' || c.k === 'image') c.cap = cleanInline(host.innerHTML);
      else if (c.k === 'html') { host.removeAttribute('contenteditable'); e.classList.remove('ge-editing'); host.classList.remove('ge-editing'); c = snapshot(e, f.src ? null : (c.html.indexOf('pf-ctx') > -1 ? r.sec : null)); if (f.c.html.indexOf('pf-ctx') > -1 && c.html.indexOf('pf-ctx') < 0) c = { k: 'html', html: f.c.html.replace(/<([a-z0-9]+)[^>]*data-pf[^>]*>[\s\S]*$/, '') + c.html }; }
      if (JSON.stringify(c) === JSON.stringify(f.c)) { bump(); return; }
      f.c = c; if (TEXTY[c.k]) f.fit = 1; // edited text grows its block rather than spilling out
      setPage(pg);
    }

    // ---- snapping: the 8-unit grid, the page's edges, margins and center, and the other frames' edges and centers ----
    function targets(pg, skip) {
      var xs = [0, W / 2, W], ys = [0, PH / 2, PH], sec = R.current.sec;
      if (sec) { var cs2 = sec.ownerDocument.defaultView.getComputedStyle(sec); xs.push(parseFloat(cs2.paddingLeft) || 0, W - (parseFloat(cs2.paddingRight) || 0)); ys.push(parseFloat(cs2.paddingTop) || 0, PH - (parseFloat(cs2.paddingBottom) || 0)); }
      pg.frames.forEach(function (f, i) { if (skip.indexOf(i) > -1 || f.hide || f.del) return; var q = px(f); xs.push(q.l, q.l + q.w / 2, q.l + q.w); ys.push(q.t, q.t + q.h / 2, q.t + q.h); });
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

    // ---- arranging ----
    var editFrames = function (fn) { var pg = getPage(pid); sel.forEach(function (i) { if (pg.frames[i]) fn(pg.frames[i], i, pg); }); setPage(pg); };
    var zMax = function (pg) { return pg.frames.reduce(function (a, f) { return Math.max(a, +f.z || 0); }, 0); };
    var copyOf = function (pg, i, other) { // a block as its own content, ready to place anywhere
      var f = clone(pg.frames[i]), e = elOf(pg.frames[i]);
      if (!f.c) { if (!e) return null; f.c = snapshot(e, other ? R.current.sec : null); if (!other) f.near = f.src; }
      else if (f.src && e && other) f.c = snapshot(e, R.current.sec);
      delete f.src; delete f.lock; f.id = uid(); return f;
    };
    var duplicate = function () {
      var pg = getPage(pid), add = [];
      selRef.current.forEach(function (i) { var f = copyOf(pg, i, false); if (!f) return; f.x = r4(f.x + 12 / W * 100); f.y = r4(f.y + 12 / PH * 100); f.z = zMax(pg) + 1; add.push(f); });
      var start = pg.frames.length; pg.frames = pg.frames.concat(add); setPage(pg); ss[1](add.map(function (x, k) { return start + k; }));
    };
    var copy = function () { var pg = getPage(pid); CLIP.current = selRef.current.map(function (i) { return copyOf(pg, i, true); }).filter(Boolean); bump(); }; // bump: the Add menu's Paste item
    var paste = function () {
      if (!CLIP.current || !CLIP.current.length) return;
      var pg = adopt(getPage(pid)), start = pg.frames.length, add = CLIP.current.map(function (f) { var x = clone(f); x.id = uid(); delete x.near; x.z = zMax(pg) + 1; return x; });
      pg.frames = pg.frames.concat(add); setPage(pg); ss[1](add.map(function (x, k) { return start + k; }));
    };
    var remove = function () {
      var pg = getPage(pid), gone = selRef.current.slice().sort(function (a, b) { return b - a; });
      gone.forEach(function (i) { var f = pg.frames[i]; if (!f) return; if (f.src) { f.del = 1; delete f.c; } else pg.frames.splice(i, 1); });
      ss[1]([]); es[1](-1); setPage(pg);
    };
    var align = function (how) {
      var pg = getPage(pid), qs = sel.map(function (i) { return { i: i, q: px(pg.frames[i]) }; });
      var L = Math.min.apply(null, qs.map(function (x) { return x.q.l; })), Rr = Math.max.apply(null, qs.map(function (x) { return x.q.l + x.q.w; })), T = Math.min.apply(null, qs.map(function (x) { return x.q.t; })), B = Math.max.apply(null, qs.map(function (x) { return x.q.t + x.q.h; }));
      if (how === 'dh' || how === 'dv') {
        var hz = how === 'dh', srt = qs.slice().sort(function (a, b) { return hz ? a.q.l - b.q.l : a.q.t - b.q.t; }), tot = srt.reduce(function (a, x) { return a + (hz ? x.q.w : x.q.h); }, 0), gap = ((hz ? Rr - L : B - T) - tot) / (srt.length - 1), at = hz ? L : T;
        srt.forEach(function (x) { var f = pg.frames[x.i]; if (hz) f.x = r4(at / W * 100); else f.y = r4(at / PH * 100); at += (hz ? x.q.w : x.q.h) + gap; });
      } else qs.forEach(function (x) {
        var f = pg.frames[x.i], q = x.q;
        if (how === 'l') f.x = r4(L / W * 100); if (how === 'c') f.x = r4(((L + Rr) / 2 - q.w / 2) / W * 100); if (how === 'r') f.x = r4((Rr - q.w) / W * 100);
        if (how === 't') f.y = r4(T / PH * 100); if (how === 'm') f.y = r4(((T + B) / 2 - q.h / 2) / PH * 100); if (how === 'b') f.y = r4((B - q.h) / PH * 100);
      });
      setPage(pg);
    };
    // a page the code draws with no layout (a stage added in the side panel): its blocks measured into frames of their own
    var adopt = function (pg) {
      var sec = R.current.sec; if (!pg || !pg.code || !sec) return pg;
      var cs2 = sec.ownerDocument.defaultView.getComputedStyle(sec), pl = parseFloat(cs2.paddingLeft) || 0, pt = parseFloat(cs2.paddingTop) || 0;
      var w = sec.clientWidth - pl - (parseFloat(cs2.paddingRight) || 0), h = sec.clientHeight - pt - (parseFloat(cs2.paddingBottom) || 0), sb = sec.getBoundingClientRect(), k = sb.width / (sec.offsetWidth || 1);
      var out = { id: pg.id, w: r4(w), h: fmt === 'pdf' ? pg.h : r4(h), cls: String(sec.className).replace(/\b(rd-sec|lay|ge-cur|on|todo|write)\b/g, '').trim(), frames: [] };
      Array.prototype.forEach.call(sec.children, function (e) {
        var b = e.getBoundingClientRect(); if (!b.width) return;
        var x = (b.left - sb.left) / k - sec.clientLeft - pl, y = (b.top - sb.top) / k - sec.clientTop - pt;
        out.frames.push({ id: uid(), type: 'group', role: e.getAttribute('data-k') || '', c: snapshot(e, null), x: r4(x / w * 100), y: r4(y / out.h * 100), w: r4(b.width / k / w * 100), h: r4(b.height / k / out.h * 100), z: 0, fit: 1 });
      });
      return out;
    };
    var addFrame = function (k) {
      var pg = adopt(getPage(pid)), c = NEW[k](), sz = { prog: [70, 45], tl: [80, 22], qr: [16, 22], journey: [60, 40] }[k], n0 = pg.frames.filter(function (x) { return x.c && !x.src; }).length % 6, f = { id: uid(), type: k === 'art' ? 'drawing' : k, role: '', c: c, x: 24 + n0 * 4, y: 24 + n0 * 5, w: 40, h: TEXTY[k] ? 12 : 30, z: zMax(pg) + 1 }; // each new block a step down and right of the last
      if (k === 'color') { f.w = 30; f.h = 30; }
      if (sz) { f.w = sz[0]; f.h = sz[1]; f.type = 'smart'; if (k === 'qr') { var hw = sz[1] * PH / W; f.w = r4(hw); } }
      if (TEXTY[k]) f.fit = 1;
      pg.frames.push(f); setPage(pg); ss[1]([pg.frames.length - 1]);
    };
    var setC = function (fn) { editFrames(function (f) { if (f.c) { fn(f.c, f); } }); };

    // ---- images from the Media Library ----
    var pickImage = function (cb) {
      if (!wp.media) return;
      var fr = wp.media({ title: 'Choose an image', library: { type: 'image' }, button: { text: 'Use this image' }, multiple: false });
      fr.on('select', function () {
        var a = fr.state().get('selection').first().toJSON(), sizes = [];
        Object.keys(a.sizes || {}).forEach(function (k) { var x = a.sizes[k]; if (x && x.url && x.width) sizes.push({ u: x.url, w: x.width }); });
        sizes.sort(function (x, y) { return x.w - y.w; });
        cb({ id: a.id, url: (a.sizes && a.sizes.large && a.sizes.large.url) || a.url, sizes: sizes, alt: a.alt || '' });
      });
      fr.open();
    };
    // replace a drawing inside a block (or the block's own drawing) with an image or another drawing
    var replaceArt = function (i, n, what) {
      var pg = getPage(pid), f = pg.frames[i], e = elOf(f); if (!f || !e) return;
      if (!f.c) f.c = snapshot(e, null);
      if (f.c.k !== 'html') return;
      var d = R.current.d, box = d.createElement('div'); box.innerHTML = f.c.html;
      var ph = box.querySelectorAll('i[data-art], img[data-ci]')[n]; if (!ph) return;
      var put = function (node) { ph.replaceWith(node); f.c = { k: 'html', html: box.innerHTML }; setPage(pg); };
      if (what === 'image') pickImage(function (im) { var m = d.createElement('img'); m.setAttribute('data-ci', encodeURIComponent(JSON.stringify(Object.assign({ k: 'image', fit: 'cover', fx: 50, fy: 50, z: 1 }, im)))); put(m); });
      else { var x = d.createElement('i'); x.setAttribute('data-art', what + ':0'); put(x); }
    };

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
        if (e.target.closest && e.target.closest('.ge-tb')) return;
        if (editRef.current > -1) { if (r.editEl && r.editEl.contains(e.target)) return; stopEdit(); }
        var h = e.target.closest && e.target.closest('.ge-h'), b = e.target.closest && e.target.closest('.ge-b');
        var pg = getPage(pid); if (!pg) return;
        if (!b && !h) { if (e.target.closest && e.target.closest('.ge-wrap')) ss[1]([]); return; }
        e.preventDefault(); d.body.focus();
        var cur = selRef.current.slice();
        if (b && pickRef.current) { e.preventDefault(); PICK.current(+b.dataset.i); return; }
        if (b) {
          var i = +b.dataset.i, now = Date.now();
          // a second press on the same block: edit its text (the boxes are redrawn between presses, so dblclick can't be used)
          if (!e.shiftKey && r.lastDown && r.lastDown.i === i && now - r.lastDown.t < 450) { r.lastDown = null; e.preventDefault(); ss[1]([i]); startEdit(i); return; }
          r.lastDown = { i: i, t: now };
          if (e.shiftKey) { cur = cur.indexOf(i) > -1 ? cur.filter(function (x) { return x !== i; }) : cur.concat([i]); ss[1](cur); selRef.current = cur; return; }
          if (cur.indexOf(i) < 0) { cur = [i]; ss[1](cur); selRef.current = cur; }
        }
        var moving = cur.filter(function (i) { return pg.frames[i] && !pg.frames[i].lock; }); if (!moving.length) return;
        drag = { h: h ? h.dataset.h : null, x: e.clientX, y: e.clientY, pg: pg, items: moving.map(function (i) { var q = px(pg.frames[i]); return { i: i, f: pg.frames[i], l0: q.l, t0: q.t, w0: q.w, h0: q.h, l: q.l, t: q.t, w: q.w, h: q.h }; }), moved: false, tg: targets(pg, moving) };
      };
      var move = function (e) {
        if (!drag) return; var t1 = performance.now();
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
        PERF.moves++; PERF.moveMs += performance.now() - t1;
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
      var dbl = function (e) { var b = e.target.closest && e.target.closest('.ge-b'); if (b) { e.preventDefault(); ss[1]([+b.dataset.i]); startEdit(+b.dataset.i); } };
      var nudge = function (dx, dy) {
        var pg = getPage(pid), cur = selRef.current.filter(function (i) { return pg.frames[i] && !pg.frames[i].lock; }); if (!cur.length) return;
        cur.forEach(function (i) { var f = pg.frames[i]; f.x = r4(f.x + dx / W * 100); f.y = r4(f.y + dy / PH * 100); });
        setPage(pg);
      };
      var key = function (e) {
        if (e.target.closest && e.target.closest('input, textarea, select')) return;
        if (editRef.current > -1) { if (e.key === 'Escape') { e.preventDefault(); stopEdit(); } else if (e.key === 'Enter' && !(r.editHost && r.editHost.tagName === 'UL')) e.preventDefault(); return; }
        var pg = getPage(pid), n = pg ? pg.frames.length : 0, cur = selRef.current, mod = e.ctrlKey || e.metaKey;
        if (mod && (e.key === 'z' || e.key === 'Z')) { e.preventDefault(); if (e.shiftKey) redo(); else undo(); return; }
        if (mod && (e.key === 'y' || e.key === 'Y')) { e.preventDefault(); redo(); return; }
        if (mod && (e.key === 'c' || e.key === 'C') && cur.length) { e.preventDefault(); copy(); return; }
        if (mod && (e.key === 'v' || e.key === 'V')) { e.preventDefault(); paste(); return; }
        if (mod && (e.key === 'd' || e.key === 'D') && cur.length) { e.preventDefault(); duplicate(); return; }
        if ((e.key === 'Delete' || e.key === 'Backspace') && cur.length) { e.preventDefault(); remove(); return; }
        if (e.key === 'Enter' && cur.length === 1) { e.preventDefault(); startEdit(cur[0]); return; }
        if (e.key === 'Tab' && n) { e.preventDefault(); var at = cur.length ? cur[cur.length - 1] : -1, nx = at; for (var k = 0; k < n; k++) { nx = ((nx + (e.shiftKey ? -1 : 1)) % n + n) % n; if (live(pg.frames[nx])) break; } ss[1]([nx]); return; }
        if (e.key === 'Escape') { e.preventDefault(); if (pickRef.current) pks[1](false); else if (cur.length) ss[1]([]); else askClose(); return; }
        var step = e.shiftKey ? GRID : 1;
        if (e.key === 'ArrowLeft') { e.preventDefault(); nudge(-step, 0); } else if (e.key === 'ArrowRight') { e.preventDefault(); nudge(step, 0); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); nudge(0, -step); } else if (e.key === 'ArrowDown') { e.preventDefault(); nudge(0, step); }
      };
      d.addEventListener('pointerdown', down, true); d.addEventListener('pointermove', move); d.addEventListener('pointerup', up); d.addEventListener('keydown', key); d.addEventListener('dblclick', dbl);
      return function () { d.removeEventListener('pointerdown', down, true); d.removeEventListener('pointermove', move); d.removeEventListener('pointerup', up); d.removeEventListener('keydown', key); d.removeEventListener('dblclick', dbl); };
    }, [ready, ver, type, fmt, pid, zoom]);
    // keyboard in the side panel too (undo, redo, Escape)
    useEffect(function () {
      var k = function (e) {
        if (e.target.closest && e.target.closest('input, textarea, select, [contenteditable]')) return;
        var mod = e.ctrlKey || e.metaKey;
        if (mod && (e.key === 'z' || e.key === 'Z')) { e.preventDefault(); e.stopPropagation(); if (e.shiftKey) redo(); else undo(); }
        else if (mod && (e.key === 'y' || e.key === 'Y')) { e.preventDefault(); e.stopPropagation(); redo(); }
        else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); if (asking) cs[1](false); else if (pickRef.current) pks[1](false); else askClose(); }
      };
      document.addEventListener('keydown', k, true); return function () { document.removeEventListener('keydown', k, true); };
    }, [asking, ver]);
    var askClose = function () { if (editRef.current > -1) stopEdit(); if (snapAll() !== init.current.all) cs[1](true); else p.onClose(); };

    // ---- pages ----
    var ids = order(), pos = ids.indexOf(pid);
    var setOrder = function (o) { commit(function () { store().order = o; }); };
    var sameSec = function (a, b) { return a && b && secOf(a) === secOf(b); };
    var movePage = function (dir) { var o = ids.slice(), j = pos + dir; if (!sameSec(o[pos], o[j])) return; o.splice(j, 0, o.splice(pos, 1)[0]); setOrder(o); };
    var copyPage = function (fromId, blank) { // a new page after this one, in the same stage: blank, or another page's layout copied
      var nid = secOf(pid) + '~' + uid('').slice(0, 4), src = getPage(fromId), cur = R.current;
      var np = { id: nid, add: 1, sec: secOf(pid), w: W, h: fmt === 'pdf' ? PH : (src ? +src.h : PH), frames: [] };
      if (!blank && src) {
        var tmp = cur.d.createElement('div'); tmp.className = 'rd-page pd-page fmt-' + fmt; tmp.style.cssText = 'position:absolute;left:-99999px;top:0'; tmp.innerHTML = drawHtml(); cur.d.body.appendChild(tmp);
        var sec = tmp.querySelector(secSel(fromId)); if (sec) { np.cls = String(sec.className).replace(/\b(rd-sec|lay|ge-cur|on|todo|write)\b/g, '').trim(); }
        (src.frames || []).forEach(function (f) {
          if (f.del) return;
          var e = null; if (sec) { e = f.id ? sec.querySelector('[data-fid="' + f.id + '"]') : null; if (!e && f.src && !f.c) { e = sec; String(f.src).split('.').forEach(function (i) { e = e && e.children[+i]; }); } }
          var c = f.c && !f.src ? clone(f.c) : (e ? snapshot(e, sec) : null); if (!c) return;
          var x = clone(f); delete x.src; delete x.near; delete x.lock; x.id = uid(); x.c = c; np.frames.push(x);
        });
        tmp.remove();
      }
      commit(function () { var s = store(); s.pages[nid] = np; var o = order(); o.splice(o.indexOf(pid) + 1, 0, nid); s.order = o.filter(function (x, k) { return o.indexOf(x) === k; }); });
      pgs[1](nid); ss[1]([]);
    };
    var deletePage = function () {
      var o = ids.filter(function (x) { return x !== pid; }), pg = getPage(pid), next = ids[pos + 1] || ids[pos - 1];
      commit(function () { var s = store(); if (pg && pg.add) delete s.pages[pid]; else s.pages[pid] = { id: pid, del: 1 }; s.order = o; });
      ds[1](false); ss[1]([]); pgs[1](next);
    };
    var setHeight = function (v) { // a website page's height; blocks keep their place
      var pg = getPage(pid), h0 = +pg.h, h = Math.max(60, Math.min(4000, v)); if (!h0 || fmt === 'pdf') return;
      pg.frames.forEach(function (f) { f.y = r4(f.y * h0 / h); f.h = r4(f.h * h0 / h); }); pg.h = h; setPage(pg);
    };
    // move edited side-panel wording into its pages: they become their own copies, keeping the words they show now
    var migrate = function () {
      commit(function (d) {
        stale.forEach(function (x) {
          var F = x.split(':')[0], id = x.split(':')[1], dp = defsF(F).filter(function (q) { return q.id === id; })[0]; if (!dp) return;
          var tmp = R.current.d.createElement('div'); tmp.innerHTML = API.lib(TT.current, { mark: false, pgLayout: { mode: 'classic' } }).guideDoc('portfolio', type, F).html;
          var sec = tmp.querySelector('.rd-sec[data-sec="' + id + '"]'); if (!sec) return;
          var pg = clone(dp); delete pg.tx;
          pg.frames.forEach(function (f) { var e = sec; String(f.src).split('.').forEach(function (i) { e = e && e.children[+i]; }); if (e) f.c = snapshot(e, null); });
          d[type] = d[type] || {}; d[type][F] = d[type][F] || {}; d[type][F].pages = d[type][F].pages || {}; d[type][F].pages[id] = pg;
        });
      });
    };

    // ---- steps (1.16.0): which pages each step shows, its pins, and the steps themselves ----
    var plain = function (h) { return String(h == null ? '' : h).replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/&nbsp;/g, ' '); };
    var FMT_NAMES = { web: 'Website', pdf: 'PDF' };
    var stepList = function () { // the shared opening steps, this example's own stages, the shared closing steps
      var out = [], st = stagesNow();
      SH.current.forEach(function (x, i) {
        if (x && x.process) st.forEach(function (y, j) { out.push({ kind: 'stage', i: j, s: { k: y[0], n: y[1], h: y[2], secs: [y[0]], ann: Array.isArray(y[5]) ? y[5] : [], pg: y[6] && typeof y[6] === 'object' && !Array.isArray(y[6]) ? y[6] : null } }); });
        else if (x) out.push({ kind: 'shared', i: i, s: x });
      });
      return out;
    };
    var shownIn = function (s, F, pairs) { // the page ids a step shows in a format, or ['all']
      var list = s.pg && Array.isArray(s.pg[F]) ? s.pg[F] : null, secs = s.secs || [];
      if ((list || secs)[0] === 'all') return ['all'];
      return pairs.filter(function (x) { return list ? list.indexOf(x.id) > -1 : secs.indexOf(x.sec) > -1; }).map(function (x) { return x.id; });
    };
    var pairsOf = function (F) { return order(F).map(function (id) { return { id: id, sec: secOf(id, F) }; }); };
    var writeStep = function (it, fn) { // inside a commit
      if (it.kind === 'stage') {
        var ex = exOf(), st = ex.v.stages[it.i]; if (!st) return;
        var v = { n: st[1], h: st[2], ann: clone(Array.isArray(st[5]) ? st[5] : []), pg: st[6] && typeof st[6] === 'object' && !Array.isArray(st[6]) ? clone(st[6]) : null };
        fn(v); st[1] = v.n; st[2] = v.h; st[5] = v.ann; if (v.pg) st[6] = v.pg; else st.splice(6);
        TT.current[ex.key] = ex.v; LIB.current = null;
      } else { var x = SH.current[it.i]; if (!x) return; if (!Array.isArray(x.ann)) x.ann = []; fn(x); if (!x.pg) delete x.pg; }
    };
    var editStep = function (it, fn) { commit(function () { writeStep(it, fn); }); };
    var steps = stepList(), stI = Math.max(0, Math.min(steps.length - 1, stp)), it = steps[stI] || null;
    var pairs = pairsOf(fmt), shown = it ? shownIn(it.s, fmt, pairs) : [], whole = shown[0] === 'all';
    var hasPg = !!(it && it.s.pg && (Array.isArray(it.s.pg.web) || Array.isArray(it.s.pg.pdf)));
    var sameNow = it && sameUI[it.s.k] != null ? sameUI[it.s.k] : !hasPg || JSON.stringify(it.s.pg.web) === JSON.stringify(it.s.pg.pdf);
    R.current.stepIds = md === 'steps' && it && stI > 0 ? (whole ? 'all' : shown) : [];
    R.current.pins = md === 'steps' && it && stI > 0 && !whole && shown.indexOf(pid) > -1 ? it.s.ann || [] : null;
    var setShown = function (list) {
      editStep(it, function (v) {
        var other = fmt === 'web' ? 'pdf' : 'web', base = v.pg || {}, pg = { web: base.web, pdf: base.pdf };
        if (!Array.isArray(pg[other])) pg[other] = shownIn(it.s, other, pairsOf(other)); // the other format keeps what it shows now
        pg[fmt] = list; if (sameNow) pg[other] = list.slice(); v.pg = pg;
      });
    };
    var togglePage = function (id, on) { var cur = whole ? [] : shown.slice(); if (on && cur.indexOf(id) < 0) cur.push(id); if (!on) cur = cur.filter(function (x) { return x !== id; }); setShown(pairs.map(function (x) { return x.id; }).filter(function (x) { return cur.indexOf(x) > -1; })); };
    var goStep = function (n, F) {
      var L = stepList(); n = Math.max(0, Math.min(L.length - 1, n)); F = F || fmt;
      stopEdit(); sts[1](n); pks[1](false); ss[1]([]); rms[1](false);
      var sh = shownIn(L[n].s, F, pairsOf(F)); if (sh.length && sh[0] !== 'all') pgs[1](sh[0]);
    };
    GO.current = goStep;
    useEffect(function () { // Play: the steps one after another
      if (!playing) return;
      var tm = setInterval(function () { var n = stpRef.current + 1; if (n >= stepList().length) { pls[1](false); return; } GO.current(n); }, 2200);
      return function () { clearInterval(tm); };
    }, [playing]);
    // a pin on a block: its part name (data-k), given one if it has none
    var pinFrame = function (i) {
      var pg = getPage(pid), f = pg && pg.frames[i]; if (!f || !it) return;
      var e = elOf(f), role = f.role || (e && e.getAttribute('data-k')) || '';
      commit(function () {
        if (!role) { role = 'p' + uid('').slice(0, 4); var pg2 = getPage(pid); delete pg2.code; pg2.frames[i].role = role; store().pages[pid] = pg2; }
        writeStep(it, function (v) { v.ann = (v.ann || []).concat([[role, ROLE_NAMES[role] || 'What this part shows']]); });
      });
      pks[1](false);
    };
    PICK.current = pinFrame;
    var rolesHere = function () { // the parts pins can point to on the step's pages in this format
      var out = {}, sec0 = R.current.page; if (!sec0) return out;
      (whole ? [] : shown).forEach(function (id) { var sc = sec0.querySelector(secSel(id)); if (sc) Array.prototype.forEach.call(sc.querySelectorAll('[data-k]'), function (x) { out[x.getAttribute('data-k')] = 1; }); });
      return out;
    };
    // stages: this example's own steps (a step and its page each)
    var stagePage = function (F, T, key, name) { // a new stage's page, its own from the start
      var sz = stdPage(F, T);
      return { id: key, w: sz.w, h: sz.h, cls: '', frames: [
        { id: uid(), type: 'text', role: 'label', c: { k: 'text', st: 'label', html: plain(name) }, x: 0, y: 2, w: 60, h: 6, z: 1, fit: 1 },
        { id: uid(), type: 'text', role: 'text', c: { k: 'text', st: 'lead', html: 'What happened at this step, in a sentence or two.' }, x: 0, y: 14, w: 62, h: 18, z: 1, fit: 1 },
        { id: uid(), type: 'drawing', role: 'frames', c: { k: 'art', art: 'sketch2', n: 0 }, x: 0, y: 40, w: 100, h: 55, z: 0 }] };
    };
    var addStage = function (name, all) {
      name = String(name || '').trim() || 'New step';
      var key = 's' + uid('').slice(0, 5), anchor = it && it.kind === 'stage' ? stagesNow()[it.i][0] : null, at0 = it && it.kind === 'stage' ? it.i + 1 : stagesNow().length;
      commit(function () {
        (all ? typesNow().map(function (x) { return x.k; }) : [type]).forEach(function (T) {
          var ex = lib().pgEx(T), list = ex.v.stages || (ex.v.stages = []), j = -1;
          list.forEach(function (x, k) { if (anchor && x[0] === anchor) j = k + 1; });
          if (T === type) j = at0; else if (j < 0) j = Math.min(at0, list.length);
          list.splice(j, 0, [key, plain(name), plain(name), ['What to show at this step, and how.'], { label: plain(name), blocks: [{ t: 'note', text: 'What happened at this step.' }] }, [['text', 'What happened, in a sentence'], ['frames', 'The work itself']]]);
          TT.current[ex.key] = ex.v;
          ['web', 'pdf'].forEach(function (F) { store(F, T).pages[key] = stagePage(F, T, key, name); });
        });
      });
      nst[1](''); nsa[1](false);
      setTimeout(function () { var L = stepList(), n = -1; L.forEach(function (x, k) { if (x.s.k === key) n = k; }); if (n > -1) { sts[1](n); pgs[1](key); } }, 0);
    };
    var regroup = function (F, a, b) { // a saved page order with two stages' pages swapped
      var sv = peek(F); if (!Array.isArray(sv.order)) return;
      var o = order(F), groups = [];
      o.forEach(function (id) { var sc = secOf(id, F), g = groups[groups.length - 1]; if (g && g.sec === sc) g.ids.push(id); else groups.push({ sec: sc, ids: [id] }); });
      var ia = -1, ib = -1; groups.forEach(function (g, k) { if (g.sec === a && ia < 0) ia = k; if (g.sec === b && ib < 0) ib = k; });
      if (ia < 0 || ib < 0) return; var t = groups[ia]; groups[ia] = groups[ib]; groups[ib] = t;
      store(F).order = [].concat.apply([], groups.map(function (g) { return g.ids; }));
    };
    var moveStep = function (dir) {
      if (!it) return; var key = it.s.k;
      if (it.kind === 'stage') {
        var j = it.i + dir, st = stagesNow(); if (j < 0 || j >= st.length) return;
        commit(function () { ['web', 'pdf'].forEach(function (F) { regroup(F, st[it.i][0], st[j][0]); }); var ex = exOf(), l = ex.v.stages, t = l[it.i]; l[it.i] = l[j]; l[j] = t; TT.current[ex.key] = ex.v; });
      } else { var k = it.i + dir; if (k < 0 || k >= SH.current.length) return; commit(function () { var l = SH.current, t = l[it.i]; l[it.i] = l[k]; l[k] = t; }); }
      setTimeout(function () { stepList().forEach(function (x, n) { if (x.s.k === key && x.kind === it.kind) sts[1](n); }); }, 0);
    };
    var canMove = function (dir) { if (!it) return false; if (it.kind === 'stage') { var j = it.i + dir; return j >= 0 && j < stagesNow().length; } var k = it.i + dir; return stI > 0 && stI + dir > 0 && k >= 0 && k < SH.current.length; };
    var removeStep = function () {
      if (!it) return;
      commit(function () {
        if (it.kind === 'stage') {
          var ex = exOf(), key = ex.v.stages[it.i][0]; ex.v.stages.splice(it.i, 1); TT.current[ex.key] = ex.v;
          ['web', 'pdf'].forEach(function (F) { var s2 = store(F); delete s2.pages[key]; Object.keys(s2.pages).forEach(function (id) { if (s2.pages[id].add && s2.pages[id].sec === key) delete s2.pages[id]; }); if (Array.isArray(s2.order)) s2.order = s2.order.filter(function (id) { return s2.pages[id] || defPage(id, F); }); });
        } else SH.current.splice(it.i, 1);
      });
      rms[1](false); sts[1](Math.max(1, stI - 1));
    };
    var addShared = function () {
      var key = 's' + uid('').slice(0, 5), at = it && it.kind === 'shared' ? it.i + 1 : SH.current.length;
      commit(function () { SH.current.splice(at, 0, { k: key, n: 'New step', h: 'A new <i>step</i>', body: ['<p>What this step is about.</p>'], secs: [], ann: [] }); });
      setTimeout(function () { stepList().forEach(function (x, n) { if (x.s.k === key) sts[1](n); }); }, 0);
    };
    var newPageForStep = function () { // a blank page after the step's last page, shown by this step
      if (!it || whole) return;
      var sec = it.kind === 'stage' ? it.s.k : (shown.length ? secOf(shown[shown.length - 1]) : 'cover'), nid = sec + '~' + uid('').slice(0, 4);
      commit(function () {
        (sameNow ? ['web', 'pdf'] : [fmt]).forEach(function (F) {
          var sz = stdPage(F), o = order(F), sh = shownIn(it.s, F, pairsOf(F)), last = sh.length && sh[0] !== 'all' ? sh[sh.length - 1] : null;
          store(F).pages[nid] = { id: nid, add: 1, sec: sec, w: sz.w, h: sz.h, frames: [{ id: uid(), type: 'text', role: '', c: { k: 'text', st: 'label', html: plain(it.s.n) }, x: 0, y: 2, w: 60, h: 6, z: 1, fit: 1 }] };
          o.splice(last ? o.indexOf(last) + 1 : o.length, 0, nid); store(F).order = o;
        });
        writeStep(it, function (v) {
          var base = v.pg || {}, pg = {};
          ['web', 'pdf'].forEach(function (F) { pg[F] = Array.isArray(base[F]) ? base[F].slice() : shownIn(it.s, F, pairsOf(F)); if (pg[F][0] === 'all') pg[F] = []; if (sameNow || F === fmt) pg[F].push(nid); });
          v.pg = pg;
        });
      });
      pgs[1](nid); ss[1]([]);
    };
    // the guide check: what would show oddly on the site, each with a way to get there
    var checks = function () {
      var key = ver + '|' + type; if (CHK.current.key === key) return CHK.current.v;
      var out = [], L = stepList(), docs = {};
      ['web', 'pdf'].forEach(function (F) {
        var tp = document.createElement('template'); tp.innerHTML = drawHtml(F);
        docs[F] = Array.prototype.map.call(tp.content.querySelectorAll('.rd-sec'), function (s2) { return { id: s2.dataset.pg || s2.dataset.sec, sec: s2.dataset.sec, node: s2 }; });
      });
      var seen = { web: {}, pdf: {} };
      L.forEach(function (x, n) {
        if (!n) return;
        ['web', 'pdf'].forEach(function (F) {
          var list = shownIn(x.s, F, docs[F]), nm = plain(x.s.n), ann = x.s.ann || [];
          if (list[0] === 'all') { docs[F].forEach(function (d) { seen[F][d.id] = 1; }); if (ann.length) out.push({ lvl: 'warn', n: n, F: F, msg: nm + ': it shows the whole example in the ' + FMT_NAMES[F] + ', where its pins don’t show.' }); return; }
          if (!list.length) { out.push({ lvl: 'warn', n: n, F: F, msg: nm + ': it shows no pages in the ' + FMT_NAMES[F] + ', so the whole example shows instead.' }); return; }
          list.forEach(function (id) { seen[F][id] = 1; });
          ann.forEach(function (a, k) {
            var hit = docs[F].some(function (d) { return list.indexOf(d.id) > -1 && d.node.querySelector('[data-k="' + String(a[0]).replace(/[^\w-]/g, '') + '"]'); });
            if (!hit) out.push({ lvl: 'warn', n: n, F: F, page: list[0], msg: nm + ': pin ' + (k + 1) + ' (“' + plain(a[1]) + '”) has nothing to point to on its pages in the ' + FMT_NAMES[F] + '.' });
          });
        });
      });
      ['web', 'pdf'].forEach(function (F) { docs[F].forEach(function (d) { if (!seen[F][d.id]) out.push({ lvl: 'info', F: F, page: d.id, msg: 'The ' + FMT_NAMES[F] + ' page “' + (names[d.sec] || d.sec) + (d.id !== d.sec ? ' (added)' : '') + '” isn’t shown by any step, only at the start.' }); }); });
      CHK.current = { key: key, v: out }; return out;
    };
    var goTo = function (x) {
      if (x.F !== fmt) fs[1](x.F);
      if (x.n != null) { sts[1](x.n); var sh = shownIn(stepList()[x.n].s, x.F, pairsOf(x.F)); var pg0 = x.page || (sh[0] !== 'all' && sh[0]); if (pg0) pgs[1](pg0); }
      else if (x.page) pgs[1](x.page);
      ss[1]([]); pks[1](false);
    };

    // ---- design types (1.17.0): add (a copy of another example), rename, hide and delete ----
    var rowsNow = function () { var cur = TT.current[TKEY]; return Array.isArray(cur) ? clone(cur) : typesNow().map(function (x) { return [x.k, x.name, x.short]; }); };
    var slugOf = function (nm) {
      var b = String(nm).toLowerCase().replace(/[^a-z0-9]/g, '').replace(/^[0-9]+/, '').slice(0, 8) || 'type', used = typesNow().map(function (x) { return x.k; }).concat(['id', 'gd', 'cmf', 'mkt', 'uiux', 'svc', 'all']);
      var c = b, n = 2; while (used.indexOf(c) > -1 || Object.prototype.hasOwnProperty.call(D.current, c)) c = b + n++; return c;
    };
    var addType = function () {
      var nm = String(ntName).trim(); if (!nm) return;
      var from = ntFrom || type, src = typesNow().filter(function (x) { return x.k === from; })[0] || typesNow()[0], code = slugOf(nm), ex = lib().pgEx(src.k).v;
      commit(function (d) {
        var rows = rowsNow(); rows.push([code, nm, String(ntShort).trim() || nm, '', src.base]); TT.current[TKEY] = rows;
        TT.current[exKey(code)] = ex; // the example's wording and stages, copied
        if (d[src.k]) { d[code] = clone(d[src.k]); delete d[code]._master; } // and its layouts in both formats
      });
      ntn[1](''); nts[1](''); setTimeout(function () { pickType(code); }, 0);
    };
    var editRow = function (k, fn) { commit(function () { var rows = rowsNow(); rows.forEach(function (r) { if (r[0] === k) { while (r.length < 4) r.push(''); fn(r); } }); TT.current[TKEY] = rows; }); };
    var deleteType = function (k) {
      commit(function (d) { TT.current[TKEY] = rowsNow().filter(function (r) { return r[0] !== k; }); delete TT.current[exKey(k)]; delete d[k]; });
      tds[1](''); if (type === k) setTimeout(function () { var t0 = typesNow()[0]; if (t0) pickType(t0.k); }, 0);
    };
    // ---- copying a page from another example: the matching page (the same page, or the stage in the same place) ----
    var matchIn = function (T) {
      if (!T || T === type) return null;
      var o = order(fmt, T); if (o.indexOf(pid) > -1) return pid;
      var mine = stagesNow().map(function (x) { return x[0]; }), theirs = stagesNow(T).map(function (x) { return x[0]; }), si = mine.indexOf(secOf(pid));
      if (si > -1 && theirs[si]) { var hit = o.filter(function (id) { return secOf(id, fmt, T) === theirs[si]; })[0]; if (hit) return hit; }
      return null;
    };
    var copyFrom = function (T) {
      var sid = matchIn(T), sp = sid && getPage(sid, fmt, T); if (!sp || !(sp.frames || []).length) return;
      var cur = R.current, tmp = cur.d.createElement('div'); tmp.className = 'rd-page pd-page fmt-' + fmt; tmp.style.cssText = 'position:absolute;left:-99999px;top:0'; tmp.innerHTML = lib().guideDoc('portfolio', T, fmt).html; cur.d.body.appendChild(tmp);
      var sec = tmp.querySelector(secSel(sid)), np = getPage(pid) || { id: pid };
      np.frames = []; delete np.code; delete np.tx; delete np.kids; if (!np.add) np.rep = 1;
      np.cls = sec ? String(sec.className).replace(/\b(rd-sec|lay|ge-cur|on|todo|write)\b/g, '').replace(/\s+/g, ' ').trim() : '';
      np.w = W; np.h = fmt === 'pdf' ? PH : +sp.h || PH;
      sp.frames.forEach(function (f) {
        if (f.del) return;
        var e = null; if (sec) { e = f.id ? sec.querySelector('[data-fid="' + f.id + '"]') : null; if (!e && f.src && !f.c) { e = sec; String(f.src).split('.').forEach(function (i) { e = e && e.children[+i]; }); } }
        var c = f.c && !f.src ? clone(f.c) : (e ? snapshot(e, sec) : null); if (!c) return;
        var x = clone(f); delete x.src; delete x.near; delete x.lock; x.id = uid(); x.c = c; np.frames.push(x);
      });
      tmp.remove(); setPage(np); ss[1]([]); cps[1]('');
    };
    // ---- the master (1.17.0): the footer line on every page of a format ----
    var masterNow = function () { return lib().pgMaster(fmt); };
    var setMaster = function (fn) { commit(function (d) { d._master = d._master || {}; d._master[fmt] = d._master[fmt] || {}; fn(d._master[fmt]); }); };
    var usesMaster = function (pg) { return pg && pg.nm != null ? !+pg.nm : secOf(pid) !== 'head'; };
    // ---- history (1.17.0): the published versions, from the page's revisions ----
    var loadHist = function () {
      hss[1]('loading'); var pidN = wp.data && wp.data.select('core/editor') ? wp.data.select('core/editor').getCurrentPostId() : 0;
      (wp.apiFetch ? wp.apiFetch({ path: '/ci/v1/guide-history/' + pidN }) : Promise.reject(new Error('no apiFetch'))).then(function (l) { hss[1](Array.isArray(l) ? l : []); }, function () { hss[1]('error'); });
    };
    var restoreVer = function (v) {
      commit(function () {
        D.current = clone(v.layout && !Array.isArray(v.layout) ? v.layout : {}) || {};
        TT.current = clone(v.t && !Array.isArray(v.t) ? v.t : {}) || {};
        SH.current = Array.isArray(v.steps) && v.steps.length ? clone(v.steps) : clone(API.lib(TT.current, { mark: false }).defaults.portfolio);
      });
      hns[1]('Restored the version from ' + new Date(v.date).toLocaleString() + '. Press Done, then update the page, to publish it.');
      setTimeout(function () { var L = typesNow(); if (!L.some(function (x) { return x.k === type; })) pickType(L[0].k); }, 0);
    };

    // ---- side panel ----
    var num = function (label, val, set, unit) {
      return el(C.__experimentalNumberControl || C.TextControl, { label: label, value: Math.round(val * 10) / 10, type: 'number', step: 1, suffix: unit, __nextHasNoMarginBottom: true,
        onChange: function (v) { var n = parseFloat(v); if (isFinite(n)) set(n); } });
    };
    var one = sel.length === 1 ? page.frames[sel[0]] : null, P1 = one ? px(one) : null, k1 = one && one.c ? one.c.k : '';
    var setPx = function (k, v) {
      editFrames(function (f) {
        if (k === 'l') f.x = r4(v / W * 100); if (k === 't') f.y = r4(v / PH * 100); if (k === 'w') f.w = r4(Math.max(8, v) / W * 100);
        if (k === 'h') { f.h = r4(Math.max(8, v) / PH * 100); delete f.fit; delete f.g; }
      });
    };
    var forward = function () { editFrames(function (f, i, pg) { f.z = zMax(pg) + 1; }); };
    var backward = function () { var pg = getPage(pid); sel.forEach(function (i) { pg.frames.forEach(function (f, j) { if (sel.indexOf(j) < 0) f.z = (+f.z || 0) + 1; }); pg.frames[i].z = 0; }); setPage(pg); };
    // what a block holds: its own panel by kind; blocks the code draws can be edited, and their drawings replaced
    var arts = [];
    if (one && R.current.sec) { var e1 = elOf(one); if (e1 && (!one.c || one.c.k === 'html')) arts = Array.prototype.map.call(e1.querySelectorAll('svg[data-art], img[data-ci]'), function (x) { return x.tagName.toLowerCase() === 'img' ? 'Image' : 'Drawing: ' + String(x.getAttribute('data-art')).split(':')[0]; }); }
    var content = !one ? null : el('div', { className: 'ge-panel' },
      el('h3', null, 'Content'),
      (!one.c || k1 === 'html' || TEXTY[k1]) ? el(C.Button, { variant: 'secondary', icon: 'edit', onClick: function () { startEdit(sel[0]); } }, 'Edit text') : null,
      (!one.c || k1 === 'html' || TEXTY[k1]) ? el('p', { className: 'ci-pf-d' }, 'Or double-click the block. Bold and italic only; Esc or a click outside finishes.') : null,
      TEXTY[k1] && k1 !== 'quote' && k1 !== 'stat' ? el(C.SelectControl, { label: 'Style', value: one.c.st || 'body', options: (k1 === 'list' ? STYLES.filter(function (x) { return x[0] === 'lead' || x[0] === 'body'; }) : STYLES).map(function (x) { return { value: x[0], label: x[1] }; }), onChange: function (v) { setC(function (c) { c.st = v; }); }, __nextHasNoMarginBottom: true }) : null,
      k1 === 'text' ? el(C.SelectControl, { label: 'Align', value: one.c.al || 'left', options: [{ value: 'left', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'right', label: 'Right' }], onChange: function (v) { setC(function (c) { c.al = v; }); }, __nextHasNoMarginBottom: true }) : null,
      TEXTY[k1] ? el(C.CheckboxControl, { label: 'Light text (on a dark picture)', checked: !!one.c.inv, onChange: function (v) { setC(function (c) { if (v) c.inv = 1; else delete c.inv; }); }, __nextHasNoMarginBottom: true }) : null,
      k1 === 'color' ? el('div', { className: 'ge-swatches', role: 'group', 'aria-label': 'Color' }, COLORS.map(function (x) { return el('button', { key: x[0], type: 'button', 'aria-pressed': one.c.col === x[0], 'aria-label': x[2], title: x[2], className: 'ge-sw' + (one.c.col === x[0] ? ' on' : ''), style: { background: x[1] }, onClick: function () { setC(function (c) { c.col = x[0]; }); } }); })) : null,
      k1 === 'art' ? el('div', null,
        el('p', { className: 'ci-pf-d' }, 'Drawing: ', el('b', null, one.c.art), ' · variation ' + (one.c.n || 0)),
        el('div', { className: 'ge-row' }, el(C.Button, { variant: 'secondary', size: 'compact', onClick: function () { ap[1](!artOpen); } }, artOpen ? 'Close the drawings' : 'Choose a drawing'),
          el(C.Button, { variant: 'secondary', size: 'compact', label: 'Next variation', onClick: function () { setC(function (c) { c.n = ((+c.n || 0) + 1) % 12; }); } }, 'Next variation')),
        artOpen ? el(ArtPicker, { value: one.c.art, onPick: function (kd) { setC(function (c) { c.art = kd; c.n = 0; }); } }) : null) : null,
      k1 === 'image' ? el('div', null,
        el(C.Button, { variant: 'secondary', icon: 'format-image', onClick: function () { pickImage(function (im) { setC(function (c) { Object.assign(c, im); }); }); } }, one.c.url ? 'Replace image' : 'Choose an image'),
        one.c.url ? el('div', null,
          el('p', { className: 'ci-pf-d' }, 'Click the picture to set its focal point: the part that stays in view when it’s cropped.'),
          el('div', { className: 'ge-focal', onClick: function (ev) { var b = ev.currentTarget.getBoundingClientRect(), fx = Math.round((ev.clientX - b.left) / b.width * 100), fy = Math.round((ev.clientY - b.top) / b.height * 100); setC(function (c) { c.fx = fx; c.fy = fy; }); } },
            el('img', { src: one.c.url, alt: '' }), el('span', { className: 'ge-fp', style: { left: (one.c.fx == null ? 50 : one.c.fx) + '%', top: (one.c.fy == null ? 50 : one.c.fy) + '%' } })),
          el('div', { className: 'ge-xywh' }, num('Focal point across', one.c.fx == null ? 50 : +one.c.fx, function (v) { setC(function (c) { c.fx = Math.max(0, Math.min(100, v)); }); }, '%'), num('Focal point down', one.c.fy == null ? 50 : +one.c.fy, function (v) { setC(function (c) { c.fy = Math.max(0, Math.min(100, v)); }); }, '%')),
          el(C.RadioControl, { label: 'Fit', selected: one.c.fit || 'cover', options: [{ value: 'cover', label: 'Fill the block (crop)' }, { value: 'contain', label: 'Show all of it' }], onChange: function (v) { setC(function (c) { c.fit = v; }); } }),
          one.c.fit !== 'contain' ? el(C.RangeControl, { label: 'Zoom', value: +one.c.z || 1, min: 1, max: 3, step: 0.05, onChange: function (v) { setC(function (c) { c.z = v; }); }, __nextHasNoMarginBottom: true }) : null,
          el(C.TextControl, { label: 'Alt text (what it shows)', value: one.c.alt || '', onChange: function (v) { setC(function (c) { c.alt = v; }); }, __nextHasNoMarginBottom: true })) : null) : null,
      k1 === 'art' || k1 === 'image' ? el(C.CheckboxControl, { label: 'Caption', checked: one.c.cap != null, onChange: function (v) { setC(function (c) { if (v) c.cap = 'A caption'; else delete c.cap; }); }, __nextHasNoMarginBottom: true }) : null,
      (k1 === 'art' || k1 === 'image') && one.c.cap != null ? el(C.Button, { variant: 'link', onClick: function () { startEdit(sel[0]); } }, 'Edit the caption') : null,
      arts.length ? el('div', { className: 'ge-arts-in' }, el('p', { className: 'ci-pf-d' }, 'Pictures in this block:'), arts.map(function (a, n) {
        return el('div', { key: n, className: 'ge-row ge-artrow' }, el('span', null, (n + 1) + '. ' + a),
          el(C.Button, { variant: 'secondary', size: 'small', onClick: function () { replaceArt(sel[0], n, 'image'); } }, 'Image…'),
          el(C.Button, { variant: 'secondary', size: 'small', onClick: function () { ap[1](n); } }, 'Drawing…'));
      }), typeof artOpen === 'number' ? el(ArtPicker, { onPick: function (kd) { replaceArt(sel[0], artOpen, kd); ap[1](false); } }) : null) : null,
      one.c && k1 === 'html' ? el('p', { className: 'ci-pf-d' }, 'This block is its own copy now: changes to the example in the code won’t reach it.') : null,
      k1 === 'stat' ? el(C.TextControl, { label: 'Percentage (a ring beside the number)', help: 'Leave it empty for no ring.', type: 'number', min: 0, max: 100, value: one.c.pct == null ? '' : String(one.c.pct), __nextHasNoMarginBottom: true, onChange: function (v) { setC(function (c) { if (v === '' || !isFinite(+v)) delete c.pct; else c.pct = Math.max(0, Math.min(100, +v)); }); } }) : null,
      smartPanel(one));
    // a smart block's own settings (1.17.0), and a journey map's stages
    function smartPanel(f) {
      var c = f && f.c; if (!c) return null;
      var items = function (list, n, labels, make, set) {
        return el('div', null, list.map(function (it, i) {
          return el('div', { key: i + ':' + list.length, className: 'ge-item' },
            labels.map(function (lb, j) { return el(LazyText, { key: j + ':' + (n ? it[j] : it), label: lb + ' ' + (i + 1), value: n ? it[j] || '' : it || '', onSave: function (v) { set(function (l) { if (n) l[i][j] = v; else l[i] = v; }); } }); }),
            el(C.Button, { size: 'small', isDestructive: true, icon: 'trash', label: 'Remove ' + labels[0].toLowerCase() + ' ' + (i + 1), disabled: list.length < 3, onClick: function () { set(function (l) { l.splice(i, 1); }); } }));
        }), list.length < 8 ? el(C.Button, { variant: 'secondary', size: 'compact', icon: 'plus', onClick: function () { set(function (l) { l.push(make()); }); } }, 'Add one') : null);
      };
      if (c.k === 'art' && c.art === 'journey') {
        if (!Array.isArray(c.items)) return el(C.Button, { variant: 'secondary', onClick: function () { setC(function (x) { x.items = ['Discover', 'Decide', 'Arrive', 'Use', 'Return']; }); } }, 'Name the journey’s stages');
        return el('div', null, el('h3', null, 'Journey stages'), items(c.items, 0, ['Stage'], function () { return 'New stage'; }, function (fn) { setC(function (x) { fn(x.items); }); }),
          el(C.Button, { variant: 'link', onClick: function () { setC(function (x) { delete x.items; }); } }, 'Back to the plain drawing'));
      }
      if (c.k !== 'smart') return null;
      var def = API.META.pgSmartDef ? lib().pgSmartDef(c.s, type) : {}, back = el(C.Button, { variant: 'link', onClick: function () { setC(function (x) { ['caps', 'nr', 'nm', 'items', 'url'].forEach(function (k) { delete x[k]; }); }); } }, 'Back to the example’s own');
      if (c.s === 'prog') {
        var caps = Array.isArray(c.caps) ? c.caps : def.caps || ['', '', ''];
        return el('div', null, el('h3', null, 'Sketch progression'),
          el('div', { className: 'ge-xywh' },
            num('Rough sketches', c.nr || 12, function (v) { setC(function (x) { x.nr = Math.max(1, Math.min(24, Math.round(v))); }); }),
            num('Developed', c.nm || 3, function (v) { setC(function (x) { x.nm = Math.max(1, Math.min(6, Math.round(v))); }); })),
          ['Rough sketches caption', 'Developed caption', 'Final caption'].map(function (lb, i) { return el(LazyText, { key: 'cap' + i + caps[i], label: lb, value: caps[i] || '', onSave: function (v) { setC(function (x) { var l = Array.isArray(x.caps) ? x.caps : caps.slice(); l[i] = v; x.caps = l; }); } }); }),
          c.caps || c.nr || c.nm ? back : null);
      }
      if (c.s === 'tl') {
        var tl = Array.isArray(c.items) ? c.items : def.items || [];
        return el('div', null, el('h3', null, 'Timeline'),
          items(tl, 3, ['When', 'Phase', 'What happened'], function () { return ['Next', 'Phase', 'What happened']; }, function (fn) { setC(function (x) { if (!Array.isArray(x.items)) x.items = clone(tl); fn(x.items); }); }),
          c.items ? back : null);
      }
      if (c.s === 'qr') return el('div', null, el('h3', null, 'QR code'),
        el(LazyText, { key: 'qr' + (c.url || ''), label: 'Where it points (a web address)', help: 'With an address, it’s a real QR code for it. Empty: a placeholder.', value: c.url || '', onSave: function (v) { setC(function (x) { v = v.trim(); if (v && !/^(https?:\/\/|mailto:)/i.test(v)) v = 'https://' + v; if (v) x.url = v; else delete x.url; }); } }));
      return null;
    }
    var selPanel = sel.length ? el('div', { className: 'ge-panel' },
      el('h3', null, sel.length > 1 ? sel.length + ' blocks' : frameName(one, sel[0])),
      one ? el('div', { className: 'ge-xywh' },
        num('X', P1.l, function (v) { setPx('l', v); }, 'px'), num('Y', P1.t, function (v) { setPx('t', v); }, 'px'),
        num('Width', P1.w, function (v) { setPx('w', v); }, 'px'), num('Height', P1.h, function (v) { setPx('h', v); }, 'px')) : null,
      one && one.fit ? el('p', { className: 'ci-pf-d' }, 'Its height follows its content. Set a height to fix it.') : null,
      one ? (function () {
        var e1r = R.current.sec && elOf(one), now = one.role || (e1r && e1r.getAttribute('data-k')) || '', opts = Object.keys(ROLE_NAMES).map(function (r2) { return { value: r2, label: ROLE_NAMES[r2] }; });
        if (now && !ROLE_NAMES[now]) opts.unshift({ value: now, label: 'Its own (' + now + ')' });
        return el(C.SelectControl, { label: 'Part name (what pins point to)', value: now, __nextHasNoMarginBottom: true, options: [{ value: '', label: 'None' }].concat(opts, [{ value: '+', label: 'A new name of its own' }]),
          onChange: function (v) { editFrames(function (f) { f.role = v === '+' ? 'p' + uid('').slice(0, 4) : v; }); } });
      })() : null,
      sel.length > 1 ? el('div', { className: 'ge-align', role: 'group', 'aria-label': 'Align' },
        [['l', 'justify-left', 'Align left edges'], ['c', 'align-center', 'Align centers'], ['r', 'justify-right', 'Align right edges'], ['t', 'arrow-up-alt', 'Align tops'], ['m', 'minus', 'Align middles'], ['b', 'arrow-down-alt', 'Align bottoms']].map(function (x) { return el(C.Button, { key: x[0], icon: x[1], label: x[2], size: 'small', onClick: function () { align(x[0]); } }); }),
        sel.length > 2 ? el(C.Button, { size: 'small', variant: 'secondary', onClick: function () { align('dh'); } }, 'Space evenly across') : null,
        sel.length > 2 ? el(C.Button, { size: 'small', variant: 'secondary', onClick: function () { align('dv'); } }, 'Space evenly down') : null) : null,
      el('div', { className: 'ge-row' },
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: forward }, 'Bring forward'),
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: backward }, 'Send back')),
      el('div', { className: 'ge-row' },
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: duplicate }, 'Duplicate'),
        el(C.Button, { variant: 'secondary', size: 'compact', onClick: copy }, 'Copy'),
        el(C.Button, { variant: 'secondary', size: 'compact', isDestructive: true, onClick: remove }, 'Remove')),
      el(C.CheckboxControl, { label: 'Lock (can’t be moved or resized)', checked: sel.every(function (i) { return page.frames[i] && page.frames[i].lock; }), onChange: function (v) { editFrames(function (f) { if (v) f.lock = 1; else delete f.lock; }); }, __nextHasNoMarginBottom: true }),
      el(C.CheckboxControl, { label: 'Hide on this page', checked: sel.every(function (i) { return page.frames[i] && page.frames[i].hide; }), onChange: function (v) { editFrames(function (f) { if (v) f.hide = 1; else delete f.hide; }); }, __nextHasNoMarginBottom: true }),
      content,
      el(C.Button, { variant: 'link', onClick: function () { stopEdit(); ss[1]([]); } }, 'Done with this selection')) : null;
    var removed = page.frames.map(function (f, i) { return f.del ? i : -1; }).filter(function (i) { return i > -1; });
    var layers = el('div', { className: 'ge-panel' },
      el('h3', null, 'Blocks on this page'),
      el('p', { className: 'ci-pf-d' }, 'Click one here or on the page (Shift-click for more). Drag to move (Alt: no snapping), drag a handle to resize, double-click to edit text. Keys: Tab, arrows (Shift: 8 units), Enter to edit, Delete, Ctrl+C / Ctrl+V / Ctrl+D, Ctrl+Z.'),
      el('ol', { className: 'ge-layers' }, page.frames.map(function (f, i) {
        if (!live(f)) return null;
        return el('li', { key: i, className: (sel.indexOf(i) > -1 ? 'sel' : '') + (f.hide ? ' hid' : '') + (over.indexOf(i) > -1 ? ' over' : '') },
          el('button', { type: 'button', className: 'ge-ln', 'aria-pressed': sel.indexOf(i) > -1, onClick: function (e) { stopEdit(); ss[1](e.shiftKey ? (sel.indexOf(i) > -1 ? sel.filter(function (x) { return x !== i; }) : sel.concat([i])) : [i]); } }, frameName(f, i) + (over.indexOf(i) > -1 ? ' — doesn’t fit' : '')),
          el(C.Button, { icon: f.lock ? 'lock' : 'unlock', size: 'small', label: (f.lock ? 'Unlock ' : 'Lock ') + frameName(f, i), isPressed: !!f.lock, onClick: function () { var pg = getPage(pid); if (pg.frames[i].lock) delete pg.frames[i].lock; else pg.frames[i].lock = 1; setPage(pg); } }),
          el(C.Button, { icon: f.hide ? 'hidden' : 'visibility', size: 'small', label: (f.hide ? 'Show ' : 'Hide ') + frameName(f, i), isPressed: !!f.hide, onClick: function () { var pg = getPage(pid); if (pg.frames[i].hide) delete pg.frames[i].hide; else pg.frames[i].hide = 1; setPage(pg); } }));
      })),
      removed.length ? el('p', { className: 'ci-pf-d' }, removed.length + ' removed block' + (removed.length > 1 ? 's' : '') + '. ', el(C.Button, { variant: 'link', onClick: function () { var pg = getPage(pid); pg.frames.forEach(function (f) { delete f.del; }); setPage(pg); } }, 'Bring them back')) : null,
      over.length ? el(C.Notice, { status: 'warning', isDismissible: false }, over.length + ' block' + (over.length > 1 ? 's don’t' : ' doesn’t') + ' fit: the text is longer than its box, or it runs off the page. Make the box bigger, or shorten the text.') : null);
    var lastOfSec = ids.filter(function (x) { return secOf(x) === secOf(pid); }).length < 2;
    var pagePanel = el('div', { className: 'ge-panel' },
      el('h3', null, 'This page'),
      fmt === 'web' ? num('Page height', PH, setHeight, 'px') : null,
      el('div', { className: 'ge-row' },
        el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-up-alt2', disabled: !sameSec(ids[pos], ids[pos - 1]), onClick: function () { movePage(-1); } }, 'Move up'),
        el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-down-alt2', disabled: !sameSec(ids[pos], ids[pos + 1]), onClick: function () { movePage(1); } }, 'Move down')),
      el('p', { className: 'ci-pf-d' }, 'Pages move within their step (', names[secOf(pid)] || secOf(pid), '). Steps that show it show all its pages.'),
      el(C.SelectControl, { label: 'Add a page after this one', value: tpl[0], __nextHasNoMarginBottom: true, onChange: tpl[1],
        options: [{ value: '', label: 'Blank page' }].concat(ids.map(function (x) { return { value: x, label: 'Copy the layout of: ' + (names[secOf(x)] || x) + (x !== secOf(x) ? ' (added page)' : '') + (x === pid ? ' (this page)' : '') }; })) }),
      el(C.Button, { variant: 'secondary', icon: 'plus', onClick: function () { copyPage(tpl[0] || pid, !tpl[0]); } }, 'Add the page'),
      (function () { // 1.17.0: the matching page from another example, in place of this one
        var others = typesNow().filter(function (x) { return x.k !== type; }), T = cpFrom, sid = T ? matchIn(T) : null, sp = sid ? getPage(sid, fmt, T) : null;
        return el('div', { className: 'ge-copyfrom' },
          el(C.SelectControl, { label: 'Copy this page from', value: T, __nextHasNoMarginBottom: true, onChange: cps[1], options: [{ value: '', label: 'Another design type…' }].concat(others.map(function (x) { return { value: x.k, label: x.name }; })) }),
          T ? (sp && (sp.frames || []).length ? el('div', null, el('p', { className: 'ci-pf-d' }, 'Its matching page: ', el('b', null, (lib().pgPages(T) || {})[secOf(sid, fmt, T)] || sid), '. It replaces this page’s blocks (Undo brings them back).'),
            el(C.Button, { variant: 'secondary', icon: 'download', onClick: function () { copyFrom(T); } }, 'Replace this page with it')) : el('p', { className: 'ci-pf-d' }, 'That example has no matching page with a layout.')) : null);
      })(),
      masterNow().on ? el(C.CheckboxControl, { label: 'Footer line from the master', checked: usesMaster(getPage(pid)), __nextHasNoMarginBottom: true, onChange: function (v) { var pg = getPage(pid) || { id: pid, frames: [] }; pg.nm = v ? 0 : 1; setPage(pg); } }) : null,
      isSaved(pid) && !getPage(pid).add ? el(C.Button, { variant: 'link', isDestructive: true, onClick: function () { commit(function () { delete store().pages[pid]; }); ss[1]([]); } }, 'Reset this page to the original') : null,
      lastOfSec ? el('p', { className: 'ci-pf-d' }, 'This is the only page for its step, so it can’t be deleted.') :
        delAsk ? el('div', { className: 'ge-row' }, el('span', null, 'Delete this page?'), el(C.Button, { variant: 'primary', isDestructive: true, size: 'compact', onClick: deletePage }, 'Delete'), el(C.Button, { variant: 'tertiary', size: 'compact', onClick: function () { ds[1](false); } }, 'Keep it'))
          : el(C.Button, { variant: 'link', isDestructive: true, onClick: function () { ds[1](true); } }, 'Delete this page'));
    // ---- the Steps panel ----
    var issues = md === 'steps' ? checks() : [], warns = issues.filter(function (x) { return x.lvl === 'warn'; });
    var probOf = function (n) { return warns.filter(function (x) { return x.n === n; }).length; };
    var groupOf = function (x) { if (x.kind === 'stage') return 'stage'; var pi = -1; SH.current.forEach(function (y, k) { if (y && y.process) pi = k; }); return pi < 0 || x.i < pi ? 'open' : 'close'; };
    var GROUPS = { open: 'Opening steps (every design type)', stage: 'This example’s steps', close: 'Closing steps (every design type)' };
    var roles = md === 'steps' ? rolesHere() : {};
    var roleOpts = function (cur) { var o = Object.keys(roles); if (cur && o.indexOf(cur) < 0) o.push(cur); return o.map(function (r2) { return { value: r2, label: (ROLE_NAMES[r2] || r2) + (roles[r2] ? '' : ' (not on these pages)') }; }); };
    var stepRows = [], lastG = '';
    steps.forEach(function (x, n) {
      var g = groupOf(x); if (g !== lastG) { stepRows.push(el('li', { key: 'g' + n, className: 'ge-sgh', 'aria-hidden': 'true' }, GROUPS[g])); lastG = g; }
      var pr = probOf(n);
      stepRows.push(el('li', { key: x.kind + x.s.k + n, className: n === stI ? 'sel' : '' },
        el('button', { type: 'button', className: 'ge-ln', 'aria-pressed': n === stI, onClick: function () { goStep(n); } },
          String(n).padStart(2, '0') + '  ' + plain(x.s.n) + (pr ? ' — ' + pr + ' problem' + (pr > 1 ? 's' : '') : ''))));
    });
    var stepPanel = !it ? null : el('div', { className: 'ge-panel' },
      el('h3', null, 'Step ' + stI + ': ' + plain(it.s.n)),
      el(LazyText, { key: 'n' + it.kind + it.s.k, label: 'Step name', value: plain(it.s.n), onSave: function (v) { editStep(it, function (x) { x.n = v; }); } }),
      el(LazyText, { key: 'h' + it.kind + it.s.k, label: 'Heading', help: 'Put a word in <i>…</i> for the orange italic.', value: it.s.h || '', onSave: function (v) { editStep(it, function (x) { x.h = v; }); } }),
      it.kind === 'shared' ? el('p', { className: 'ci-pf-d' }, 'Its paragraphs are edited in the side panel (Steps). This step is shared by every design type.') : el('p', { className: 'ci-pf-d' }, 'Its tips are edited in the side panel (Examples). This step belongs to this design type’s example.'),
      el('h3', null, 'Pages it shows (' + FMT_NAMES[fmt] + ')'),
      stI === 0 ? el('p', { className: 'ci-pf-d' }, 'The first step always shows the whole example.') : el('div', null,
        el(C.CheckboxControl, { label: 'All the pages', checked: whole, __nextHasNoMarginBottom: true, onChange: function (v) { setShown(v ? ['all'] : [pid]); } }),
        whole ? null : el('div', { className: 'ge-pglist', role: 'group', 'aria-label': 'Pages this step shows' }, pairs.map(function (x, k) {
          return el(C.CheckboxControl, { key: x.id, label: (k + 1) + '. ' + (names[x.sec] || x.sec) + (x.id !== x.sec ? ' (added)' : ''), checked: shown.indexOf(x.id) > -1, __nextHasNoMarginBottom: true, onChange: function (v) { togglePage(x.id, v); } });
        })),
        el(C.CheckboxControl, { label: 'The same pages in the Website and the PDF', checked: !!sameNow, __nextHasNoMarginBottom: true, onChange: function (v) { var o = Object.assign({}, sameUI); o[it.s.k] = v; smu[1](o); } }),
        hasPg ? el(C.Button, { variant: 'link', onClick: function () { editStep(it, function (x) { x.pg = null; }); } }, 'Go back to its usual pages') : null,
        whole ? null : el(C.Button, { variant: 'secondary', icon: 'plus', onClick: newPageForStep }, 'New page for this step')),
      stI === 0 ? null : el('div', null,
        el('h3', null, 'Pins'),
        whole ? el('p', { className: 'ci-pf-d' }, 'Pins show only when a step shows some of the pages, not the whole example.') : null,
        el('ol', { className: 'ge-pins' }, (it.s.ann || []).map(function (a, k) {
          var list = it.s.ann;
          return el('li', { key: k + ':' + a[0] },
            el('span', { className: 'ge-pnum', 'aria-hidden': 'true' }, k + 1),
            el('div', { className: 'ge-pf' },
              el(LazyText, { key: 'a' + it.s.k + k + a[1], label: 'Pin ' + (k + 1) + ' label', value: a[1] || '', onSave: function (v) { editStep(it, function (x) { x.ann[k] = [x.ann[k][0], v]; }); } }),
              el(C.SelectControl, { label: 'Points to', value: a[0], options: roleOpts(a[0]), __nextHasNoMarginBottom: true, onChange: function (v) { editStep(it, function (x) { x.ann[k] = [v, x.ann[k][1]]; }); } }),
              el('div', { className: 'ge-row' },
                el(C.Button, { size: 'small', icon: 'arrow-up-alt2', label: 'Move pin ' + (k + 1) + ' up', disabled: !k, onClick: function () { editStep(it, function (x) { var t = x.ann[k]; x.ann[k] = x.ann[k - 1]; x.ann[k - 1] = t; }); } }),
                el(C.Button, { size: 'small', icon: 'arrow-down-alt2', label: 'Move pin ' + (k + 1) + ' down', disabled: k === list.length - 1, onClick: function () { editStep(it, function (x) { var t = x.ann[k]; x.ann[k] = x.ann[k + 1]; x.ann[k + 1] = t; }); } }),
                el(C.Button, { size: 'small', isDestructive: true, icon: 'trash', label: 'Remove pin ' + (k + 1), onClick: function () { editStep(it, function (x) { x.ann.splice(k, 1); }); } }))));
        })),
        whole ? null : el('div', { className: 'ge-row' },
          el(C.Button, { variant: picking ? 'primary' : 'secondary', icon: 'location', isPressed: picking, onClick: function () { pks[1](!picking); ss[1]([]); } }, picking ? 'Click a block on the page… (Esc)' : 'Add a pin'),
          sel.length === 1 && page.frames[sel[0]] ? el(C.Button, { variant: 'secondary', onClick: function () { pinFrame(sel[0]); } }, 'Pin the selected block') : null),
        shown.indexOf(pid) < 0 && !whole ? el('p', { className: 'ci-pf-d' }, 'This page isn’t shown at this step, so its pins aren’t drawn here.') : null),
      el('h3', null, 'This step'),
      el('div', { className: 'ge-row' },
        el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-up-alt2', disabled: !canMove(-1), onClick: function () { moveStep(-1); } }, 'Earlier'),
        el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-down-alt2', disabled: !canMove(1), onClick: function () { moveStep(1); } }, 'Later')),
      stI === 0 || steps.length < 3 ? null : rmAsk ? el('div', { className: 'ge-row' }, el('span', null, it.kind === 'stage' ? 'Remove this step and its pages?' : 'Remove this step from every design type?'),
        el(C.Button, { variant: 'primary', isDestructive: true, size: 'compact', onClick: removeStep }, 'Remove'), el(C.Button, { variant: 'tertiary', size: 'compact', onClick: function () { rms[1](false); } }, 'Keep it'))
        : el(C.Button, { variant: 'link', isDestructive: true, onClick: function () { rms[1](true); } }, 'Remove this step'),
      el('h3', null, 'Add a step after this one'),
      el(C.TextControl, { label: 'New step’s name', value: newName, onChange: nst[1], __nextHasNoMarginBottom: true }),
      it.kind === 'stage' ? el(C.CheckboxControl, { label: 'Add it to every design type’s example', checked: toAll, onChange: nsa[1], __nextHasNoMarginBottom: true }) : null,
      el('div', { className: 'ge-row' },
        it.kind === 'stage' ? el(C.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addStage(newName, toAll); } }, 'Add a step to this example') : el(C.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addShared(); } }, 'Add a shared step')),
      it.kind === 'stage' ? el('p', { className: 'ci-pf-d' }, 'A new step gets a page of its own in both formats, with a label, a line of text and a drawing to start from.') : el('p', { className: 'ci-pf-d' }, 'A shared step shows in every design type. Pick its pages after adding it.'));
    var checkPanel = el('div', { className: 'ge-panel ge-check' },
      el('h3', null, 'Guide check'),
      issues.length ? el('ul', null, issues.map(function (x, k) {
        return el('li', { key: k, className: 'ge-' + x.lvl }, el('span', null, x.msg), el(C.Button, { variant: 'link', onClick: function () { goTo(x); } }, 'Go there'));
      })) : el('p', { className: 'ci-pf-d' }, 'No problems: every step shows its pages in both formats, every pin has something to point to, and every page is shown.'));
    var stepsSide = el('div', null,
      el('div', { className: 'ge-panel' },
        el('h3', null, 'Steps (' + (steps.length - 1) + ' after the start)'),
        el('div', { className: 'ge-row ge-play' },
          el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-left-alt2', disabled: stI <= 0, onClick: function () { goStep(stI - 1); } }, 'Previous'),
          el(C.Button, { variant: 'secondary', size: 'compact', icon: playing ? 'controls-pause' : 'controls-play', isPressed: playing, onClick: function () { if (!playing && stI >= steps.length - 1) goStep(0); pls[1](!playing); } }, playing ? 'Pause' : 'Play'),
          el(C.Button, { variant: 'secondary', size: 'compact', icon: 'arrow-right-alt2', iconPosition: 'right', disabled: stI >= steps.length - 1, onClick: function () { goStep(stI + 1); } }, 'Next')),
        el('ol', { className: 'ge-layers ge-steps' }, stepRows)),
      stepPanel, checkPanel);

    // ---- 1.17.0 panels: design types, the master, history ----
    var TL = side === 'types' ? typesNow() : [], nShown = TL.filter(function (x) { return !x.hide; }).length;
    var typesPanel = side !== 'types' ? null : el('div', null,
      el('div', { className: 'ge-panel' },
        el('h3', null, 'Design types'),
        el('p', { className: 'ci-pf-d' }, 'The buttons above the portfolio guide, in this order. A hidden type is kept, with its example, but left out of the guide. Changes go live when the page is updated.'),
        el('ol', { className: 'ge-types' }, TL.map(function (x, i) {
          return el('li', { key: x.k, className: x.k === type ? 'sel' : '' },
            el(LazyText, { key: 'tn' + x.k + x.name, label: 'Name', value: x.name, onSave: function (v) { v = v.trim(); if (v) editRow(x.k, function (r) { r[1] = v; }); } }),
            el(LazyText, { key: 'ts' + x.k + x.short, label: 'Short name (on phones)', value: x.short, onSave: function (v) { v = v.trim(); if (v) editRow(x.k, function (r) { r[2] = v; }); } }),
            el(C.CheckboxControl, { label: 'Hide it in the guide', checked: x.hide, disabled: !x.hide && nShown < 2, __nextHasNoMarginBottom: true, onChange: function (v) { editRow(x.k, function (r) { r[3] = v ? '1' : ''; }); } }),
            el('div', { className: 'ge-row' },
              x.k !== type ? el(C.Button, { variant: 'secondary', size: 'compact', onClick: function () { stopEdit(); pickType(x.k); } }, 'Edit its example') : el('span', { className: 'ci-pf-d' }, 'Its example is open.'),
              el(C.Button, { size: 'small', icon: 'arrow-up-alt2', label: 'Move ' + x.name + ' up', disabled: !i, onClick: function () { commit(function () { var r = rowsNow(), t = r[i]; r[i] = r[i - 1]; r[i - 1] = t; TT.current[TKEY] = r; }); } }),
              el(C.Button, { size: 'small', icon: 'arrow-down-alt2', label: 'Move ' + x.name + ' down', disabled: i === TL.length - 1, onClick: function () { commit(function () { var r = rowsNow(), t = r[i]; r[i] = r[i + 1]; r[i + 1] = t; TT.current[TKEY] = r; }); } })),
            !x.added ? el('p', { className: 'ci-pf-d' }, 'A design type that comes with the theme: it can be hidden, not deleted.') :
              tDel === x.k ? el('div', { className: 'ge-row' }, el('span', null, 'Delete ' + x.name + ', its example and its layouts?'),
                el(C.Button, { variant: 'primary', isDestructive: true, size: 'compact', onClick: function () { deleteType(x.k); } }, 'Delete'), el(C.Button, { variant: 'tertiary', size: 'compact', onClick: function () { tds[1](''); } }, 'Keep it'))
                : el(C.Button, { variant: 'link', isDestructive: true, onClick: function () { tds[1](x.k); } }, 'Delete this design type'));
        }))),
      el('div', { className: 'ge-panel' },
        el('h3', null, 'Add a design type'),
        el(C.TextControl, { label: 'Name', value: ntName, onChange: ntn[1], __nextHasNoMarginBottom: true }),
        el(C.TextControl, { label: 'Short name (on phones)', help: 'Leave it empty to use the name.', value: ntShort, onChange: nts[1], __nextHasNoMarginBottom: true }),
        el(C.SelectControl, { label: 'Start from a copy of', value: ntFrom || type, __nextHasNoMarginBottom: true, options: typesNow().map(function (x) { return { value: x.k, label: x.name + ' example' }; }), onChange: ntf[1] }),
        el(C.Button, { variant: 'primary', icon: 'plus', disabled: !String(ntName).trim(), onClick: addType }, 'Add design type'),
        el('p', { className: 'ci-pf-d' }, 'It gets a copy of that example: its wording, its steps and its pages in both formats, to change here.')));
    var M = side === 'master' ? masterNow() : null, POS = [['bl', 'Bottom left'], ['bc', 'Bottom center'], ['br', 'Bottom right'], ['tl', 'Top left'], ['tc', 'Top center'], ['tr', 'Top right']];
    var masterPanel = !M ? null : el('div', { className: 'ge-panel' },
      el('h3', null, 'Master: ' + FMT_NAMES[fmt]),
      el('p', { className: 'ci-pf-d' }, 'The footer line on every ' + FMT_NAMES[fmt] + ' page, in every example: the name, the project and the page number. A page can turn it off under This page.'),
      el(C.CheckboxControl, { label: 'Show the footer line', checked: M.on, __nextHasNoMarginBottom: true, onChange: function (v) { setMaster(function (m) { m.on = v ? 1 : 0; }); } }),
      M.on ? el('div', null,
        el(LazyText, { key: 'mn' + fmt + M.name, label: 'Name', value: M.name, onSave: function (v) { setMaster(function (m) { m.name = v; }); } }),
        el(C.CheckboxControl, { label: 'The name', checked: M.nm, __nextHasNoMarginBottom: true, onChange: function (v) { setMaster(function (m) { m.nm = v ? 1 : 0; }); } }),
        el(C.CheckboxControl, { label: 'The project’s number and name', checked: M.pj, __nextHasNoMarginBottom: true, onChange: function (v) { setMaster(function (m) { m.pj = v ? 1 : 0; }); } }),
        el(C.CheckboxControl, { label: 'The page number', checked: M.pn, __nextHasNoMarginBottom: true, onChange: function (v) { setMaster(function (m) { m.pn = v ? 1 : 0; }); } }),
        el(C.SelectControl, { label: 'Where', value: M.pos, __nextHasNoMarginBottom: true, options: POS.map(function (x) { return { value: x[0], label: x[1] }; }), onChange: function (v) { setMaster(function (m) { m.pos = v; }); } })) : null,
      D.current._master && D.current._master[fmt] ? el(C.Button, { variant: 'link', onClick: function () { commit(function (d) { delete d._master[fmt]; if (!Object.keys(d._master).length) delete d._master; }); } }, 'Back to the original footer') : null);
    var histPanel = side !== 'history' ? null : el('div', { className: 'ge-panel' },
      el('h3', null, 'History'),
      el('p', { className: 'ci-pf-d' }, 'Each time the page was updated with a change to the guide: its layouts, steps and examples’ wording. Restoring one brings all of it back here, to check before you publish it.'),
      histNote ? el(C.Notice, { status: 'success', isDismissible: false }, histNote) : null,
      hist === 'loading' || hist === null ? el('p', null, el(C.Spinner), ' Loading…') : hist === 'error' ? el(C.Notice, { status: 'error', isDismissible: false }, 'The history couldn’t be loaded. ', el(C.Button, { variant: 'link', onClick: loadHist }, 'Try again')) :
        !hist.length ? el('p', { className: 'ci-pf-d' }, 'No published versions yet.') :
          el('ol', { className: 'ge-hist' }, hist.map(function (v, i) {
            return el('li', { key: v.id }, el('div', null, el('b', null, new Date(v.date).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })), i === 0 ? ' (published now)' : '', el('br'), el('span', { className: 'ci-pf-d' }, v.who + ' · ' + (v.pages ? v.pages + ' page' + (v.pages > 1 ? 's' : '') + ' changed' : 'the original pages'))),
              el(C.Button, { variant: 'secondary', size: 'compact', onClick: function () { restoreVer(v); } }, 'Restore'));
          })));
    var nChanged = 0; Object.keys(D.current).forEach(function (t) { ['web', 'pdf'].forEach(function (F) { nChanged += Object.keys((D.current[t] && D.current[t][F] && D.current[t][F].pages) || {}).length; }); });

    return el(C.Modal, { title: 'Portfolio guide layouts', isFullScreen: true, isDismissible: false, shouldCloseOnEsc: false, shouldCloseOnClickOutside: false, onRequestClose: function () {}, className: 'ci-rl-modal ge-modal',
        headerActions: el(C.Button, { icon: 'no-alt', label: 'Close', onClick: askClose }) },
      el('div', { className: 'ge-top' },
        el('div', { className: 'ge-mode', role: 'group', 'aria-label': 'Edit' },
          [['layout', 'Layout'], ['steps', 'Steps']].map(function (x) { return el(C.Button, { key: x[0], variant: md === x[0] ? 'primary' : 'secondary', 'aria-pressed': md === x[0], onClick: function () { mds[1](x[0]); pks[1](false); pls[1](false); if (x[0] === 'steps') goStep(stI); } }, x[1]); })),
        el(C.SelectControl, { label: 'Example', value: type, __nextHasNoMarginBottom: true, onChange: function (v) { stopEdit(); pickType(v); },
          options: typesNow().map(function (t) { return { value: t.k, label: t.name + (t.hide ? ' (hidden)' : '') }; }) }),
        el(C.SelectControl, { label: 'Format', value: fmt, __nextHasNoMarginBottom: true, options: [{ value: 'web', label: 'Website' }, { value: 'pdf', label: 'PDF' }], onChange: function (v) {
          stopEdit(); fs[1](v); ss[1]([]); var dp = order(v); if (dp.indexOf(pid) < 0) pgs[1](dp[0] || ''); } }),
        el(C.SelectControl, { label: 'Page', value: pid, __nextHasNoMarginBottom: true, onChange: function (v) { stopEdit(); pgs[1](v); ss[1]([]); },
          options: ids.map(function (x, n) { return { value: x, label: (n + 1) + '. ' + (names[secOf(x)] || x) + (x !== secOf(x) ? ' (added)' : '') + (md === 'steps' && (whole || shown.indexOf(x) > -1) && stI > 0 ? ' ●' : '') }; }) }),
        el(C.SelectControl, { label: 'Zoom', value: zoom, __nextHasNoMarginBottom: true, options: ZOOMS.map(function (z) { return { value: z[0], label: z[1] }; }), onChange: zs[1] }),
        el(C.DropdownMenu, { icon: 'plus', label: 'Add a block', text: 'Add', toggleProps: { variant: 'secondary' },
          controls: [['text', 'Text'], ['list', 'List'], ['quote', 'Quote'], ['stat', 'Stat'], ['image', 'Image'], ['art', 'Drawing'], ['color', 'Color block'], ['prog', 'Sketch progression'], ['tl', 'Timeline'], ['journey', 'Journey map'], ['qr', 'QR code']].map(function (x) { return { title: x[1], onClick: function () { addFrame(x[0]); } }; }).concat(CLIP.current && CLIP.current.length ? [{ title: 'Paste (' + CLIP.current.length + ')', onClick: paste }] : []) }),
        el('div', { className: 'ge-mode ge-sides', role: 'group', 'aria-label': 'Panels' },
          [['types', 'Design types'], ['master', 'Master'], ['history', 'History']].map(function (x) { return el(C.Button, { key: x[0], variant: side === x[0] ? 'primary' : 'tertiary', 'aria-pressed': side === x[0], onClick: function () { var v = side === x[0] ? '' : x[0]; sps[1](v); hns[1](''); if (v === 'history') loadHist(); if (v === 'master' && secOf(pid) === 'head' && ids[1]) pgs[1](ids[1]); } }, x[1]); })),
        el('div', { className: 'ge-undo' },
          el(C.Button, { icon: 'undo', label: 'Undo (Ctrl+Z)', disabled: !H.current.past.length, onClick: undo }),
          el(C.Button, { icon: 'redo', label: 'Redo (Ctrl+Shift+Z)', disabled: !H.current.future.length, onClick: redo })),
        el('span', { className: 'ge-stat' }, (nChanged ? nChanged + ' page' + (nChanged > 1 ? 's' : '') + ' changed' : '') + (JSON.stringify(TT.current) !== init.current.t || JSON.stringify(SH.current) !== init.current.s ? (nChanged ? ' · ' : '') + 'steps changed' : '') || 'No changes yet')),
      stale.length ? el(C.Notice, { status: 'warning', isDismissible: false, className: 'ge-stale' },
        el('p', null, stale.length + ' page' + (stale.length > 1 ? 's use' : ' uses') + ' wording you changed in the side panel, so ' + (stale.length > 1 ? 'they’re' : 'it’s') + ' drawn without ' + (stale.length > 1 ? 'their' : 'its') + ' layout. Text on the example pages is edited here now; move that wording into the pages to edit it here.'),
        el(C.Button, { variant: 'primary', onClick: migrate }, 'Move the wording into the pages')) : null,
      el('div', { className: 'ge-win' },
        el('div', { className: 'ge-thumbs' }, el('iframe', { ref: thumbs, title: 'Pages', className: 'ge-tframe', tabIndex: -1 })),
        el('div', { className: 'ge-canvas' }, el('iframe', { ref: frame, title: 'Page ' + pid + '. Click a block to select it.', className: 'ge-frame' })),
        el('div', { className: 'ci-rl-side ge-side' },
          el('div', { className: 'screen-reader-text', role: 'status', 'aria-live': 'polite' }, sel.length === 1 && one ? frameName(one, sel[0]) + ' selected. X ' + Math.round(P1.l) + ', Y ' + Math.round(P1.t) + ', ' + Math.round(P1.w) + ' by ' + Math.round(P1.h) + (over.indexOf(sel[0]) > -1 ? '. Its text doesn’t fit.' : '.') : sel.length ? sel.length + ' blocks selected.' : 'Page ' + (names[secOf(pid)] || pid) + '. ' + page.frames.filter(live).length + ' blocks.'),
          el('p', { className: 'ge-pg' }, 'Page: ', el('b', null, names[secOf(pid)] || pid), pid !== secOf(pid) ? ' (added)' : '', ' · ', Math.round(W) + ' × ' + Math.round(PH)),
          side ? el('div', { className: 'ge-row' }, el(C.Button, { variant: 'link', icon: 'arrow-left-alt2', onClick: function () { sps[1](''); } }, 'Back to the page')) : null,
          typesPanel, masterPanel, histPanel,
          side ? null : md === 'steps' ? stepsSide : null,
          side || (md === 'steps' && !sel.length) ? null : selPanel, side || sel.length || md === 'steps' ? null : pagePanel, side || md === 'steps' ? null : layers,
          page.code && md === 'layout' ? el(C.Notice, { status: 'info', isDismissible: false }, 'This page is drawn by the code and has no layout yet. Add a block, or lay it out, to edit it here.', el(C.Button, { variant: 'secondary', onClick: function () { setPage(adopt(getPage(pid))); } }, 'Lay out this page')) : null,
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'tertiary', onClick: askClose }, 'Cancel'),
            el(C.Button, { variant: 'primary', onClick: function () {
              if (editRef.current > -1) stopEdit();
              setTimeout(function () { var tj = JSON.stringify(TT.current), sj = JSON.stringify(SH.current); p.onDone(D.current, { t: tj !== init.current.t ? TT.current : null, steps: sj !== init.current.s ? SH.current : null }); }, 0);
            } }, changed ? 'Done' : 'Close')))),
      asking ? el('div', { className: 'ci-rg-ask', role: 'alertdialog', 'aria-modal': 'true', 'aria-label': 'Discard changes' },
        el('div', { className: 'ci-rg-askc' },
          el('p', null, el('b', null, 'Discard your changes?')),
          el('p', null, 'Nothing you changed in this window has been applied yet.'),
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'secondary', ref: function (n) { if (n && !n.dataset.f) { n.dataset.f = 1; n.focus(); } }, onClick: function () { cs[1](false); } }, 'Keep editing'),
            el(C.Button, { variant: 'primary', isDestructive: true, onClick: p.onClose }, 'Discard')))) : null);
  }
  window.CIGuideEditor = { Window: GuideLayoutEditor, perf: PERF };
})(window.wp);
