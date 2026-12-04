/*! Careers & Industry: block editor.
 * Pages are made of "Careers & Industry section" blocks (ci/section). Each one draws a section of the site with the
 * site's own code (site.js), so it looks the same as the live page, and its wording can be edited in place. Lists
 * and anything not shown on the page (empty states, link addresses) are in the block's side panel.
 * The resume and portfolio guides hold "Guide step" blocks (ci/guide-step).
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement, useRef = wp.element.useRef, useEffect = wp.element.useEffect, useState = wp.element.useState, useMemo = wp.element.useMemo;
  var reg = wp.blocks.registerBlockType, BE = wp.blockEditor, C = wp.components, data = wp.data;
  var ED = window.CI_ED || {}, FIELDS = {}, FIELD_LIST = ED.fields || [];
  FIELD_LIST.forEach(function (f) { FIELDS[f.k] = f; });
  var MK = '', MM = '', ME = '', MRE = /\d+|/g;
  var clone = function (v) { return v == null ? v : JSON.parse(JSON.stringify(v)); };
  var same = function (a, b) { return JSON.stringify(a) === JSON.stringify(b); };

  /* One copy of the site's code per render: it reads the block's own wording. */
  // Wording this page shows from another page (inc/shared-text.php): drawn with that page's text and edited there.
  var SHARED = ED.shared || {}, SHARED_FROM = ED.sharedFrom || {};
  function lib(text, extra) {
    window.CI_EDITOR = true;
    return window.CI_SITE(Object.assign({}, ED.base || {}, { editor: true, mark: true, text: Object.assign({}, text || {}, SHARED), lock: SHARED_FROM }, extra || {}));
  }
  var META = (function () { try { return lib({}, { mark: false }); } catch (e) { if (window.console) console.error('[Careers & Industry] editor:', e); return null; } })();
  if (!META) return;
  var SECS = {}; META.sections.forEach(function (s) { SECS[s.id] = s; });
  // for the portfolio layout editor (guide-editor.js), which loads only when it's opened
  window.CI_ED_API = { lib: lib, META: META };
  function loadGuideEditor(done, fail) {
    if (window.CIGuideEditor) return done();
    var sc = document.createElement('script'); sc.src = ED.guideEditor; sc.onload = function () { if (window.CIGuideEditor) done(); else fail(); }; sc.onerror = fail; document.head.appendChild(sc);
  }
  var NUMBERED = {};
  function isNumbered(id) {
    if (!(id in NUMBERED)) { try { var h = META.render(id, { page: SECS[id] ? SECS[id].page : '', num: 1 }).html; NUMBERED[id] = /class="eyebrow">(\d+\.1|01 — )/.test(h) || /<aside><p class="eyebrow">\d+\.1</.test(h); } catch (e) { NUMBERED[id] = false; } }
    return NUMBERED[id];
  }
  var PAGE_NAMES = ED.pages || {};
  function secTitle(id) { var s = SECS[id]; if (!s) return id; return (s.page === 'any' ? '' : (PAGE_NAMES[s.page] || s.page) + ' › ') + s.title; }

  /* ---------- Making marked text editable ---------- */
  function strip(s) { return String(s).replace(MRE, ''); }
  function process(root, log) {
    var document = root.ownerDocument, NodeFilter = document.defaultView.NodeFilter || window.NodeFilter;
    // attributes and text that can't hold markup lose their markers
    Array.prototype.forEach.call(root.querySelectorAll('*'), function (n) {
      Array.prototype.forEach.call(n.attributes, function (a) { if (/[-]/.test(a.value)) n.setAttribute(a.name, strip(a.value)); });
      if (/^(OPTION|TEXTAREA|TITLE|STYLE|SCRIPT)$/.test(n.tagName) && /[-]/.test(n.textContent)) n.textContent = strip(n.textContent);
    });
    var tw = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), nodes = [], t;
    while ((t = tw.nextNode())) if (/[]/.test(t.nodeValue)) nodes.push(t);
    nodes.forEach(function (n) {
      var parts = n.nodeValue.split(/(\d+|)/), frag = document.createDocumentFragment();
      parts.forEach(function (p) {
        if (!p) return;
        if (p.charAt(0) === MK) { var m = document.createElement('ci-m'); m.setAttribute('s', p.slice(1, -1)); frag.appendChild(m); }
        else if (p === ME) frag.appendChild(document.createElement('ci-m'));
        else frag.appendChild(document.createTextNode(p));
      });
      n.parentNode.replaceChild(frag, n);
    });
    var stack = [], pairs = [];
    Array.prototype.forEach.call(root.querySelectorAll('ci-m'), function (m) { if (m.hasAttribute('s')) stack.push(m); else { var a = stack.pop(); if (a) pairs.push([a, m]); } });
    pairs.forEach(function (p) {
      var a = p[0], b = p[1], i = +a.getAttribute('s');
      if (a.parentNode !== b.parentNode || a.parentNode.closest('ci-m')) return;
      var blockish = false, n = a.nextSibling;
      for (; n && n !== b; n = n.nextSibling) if (n.nodeType === 1 && /^(P|UL|OL|LI|DIV|DL|H\d|BLOCKQUOTE|TABLE)$/.test(n.tagName)) blockish = true;
      var w = document.createElement(blockish ? 'div' : 'span');
      w.className = 'ci-edit'; w.setAttribute('data-i', i);
      while (a.nextSibling && a.nextSibling !== b) w.appendChild(a.nextSibling);
      a.parentNode.insertBefore(w, b);
    });
    Array.prototype.forEach.call(root.querySelectorAll('ci-m'), function (m) { m.parentNode.removeChild(m); });
    Array.prototype.forEach.call(root.querySelectorAll('.ci-edit'), function (w) {
      var e = log[+w.getAttribute('data-i')]; if (!e) return;
      var stored = valueAt(e), html = isHtml(e.k);
      var shown = html ? w.innerHTML : w.textContent;
      // Text the site changes before showing (capitals, filled-in names) is edited in the side panel instead.
      if (typeof stored !== 'string' || norm(shown) !== norm(stored)) { w.className = 'ci-edit-off'; w.title = 'Edit this in the block settings (side panel)'; return; }
      w.contentEditable = html ? 'true' : 'plaintext-only';
      w.spellcheck = true;
      if (w.closest('a, button')) w.setAttribute('role', 'textbox');
    });
  }
  function norm(s) { return String(s).replace(/&amp;/g, '&').replace(/&nbsp;| /g, ' ').replace(/\s+/g, ' ').trim(); }
  function isHtml(k) { if (k === '@step') return true; if (k === '@title') return false; var f = FIELDS[k]; return f ? !!f.html : /<[a-z]/i.test(String(k)); }
  function getIn(v, path) { (path || []).forEach(function (p) { v = v == null ? v : v[p]; }); return v; }
  function setIn(v, path, x) { if (!path || !path.length) return x; var o = clone(v), c = o; path.slice(0, -1).forEach(function (p) { c = c[p]; }); c[path[path.length - 1]] = x; return o; }
  var CUR = { t: {}, step: null };
  function valueAt(e) {
    if (e.k === '@step') return getIn(CUR.step, e.path);
    if (e.k === '@title') return CUR.title;
    var base = CUR.t && Object.prototype.hasOwnProperty.call(CUR.t, e.k) ? CUR.t[e.k] : e.d;
    return e.path ? getIn(base, e.path) : base;
  }
  function readBack(w, html) {
    if (!html) return w.textContent.replace(/ /g, ' ');
    return w.innerHTML.replace(/&nbsp;/g, ' ').replace(/<br>$/, '').replace(/ style="[^"]*"/g, '');
  }

  /* Wire a rendered box: clicks don't navigate, typing updates the block. */
  /* Redraw only when the drawing changed for a reason other than typing in it (typing keeps the caret). */
  var LAST_EDIT = { w: null };
  // After typing, the box shows text the last drawing didn't have, so the next change from elsewhere (undo, the side
  // panel) redraws it even when its drawing matches that last one (1.17.4).
  function useKey(html, skip) {
    var last = useRef(null), n = useRef(0), typed = useRef(false);
    if (last.current === null || (!skip && (last.current !== html || typed.current))) { last.current = html; typed.current = false; n.current++; }
    else if (skip) typed.current = true;
    return n.current;
  }
  function useLive(ref, html, log, ctx, onEdit, deps) {
    useEffect(function () {
      var box = ref.current; if (!box) return;
      CUR.t = ctx.t; CUR.step = ctx.step; CUR.title = ctx.title;
      box.innerHTML = html; process(box, log);
      // A guide step's box also shows wording that belongs to its section (the "Portfolio guide" label): only the
      // step's own text is typed in here; the rest is edited in the section's side panel (1.17.4).
      if (ctx.only) Array.prototype.forEach.call(box.querySelectorAll('.ci-edit'), function (w) { var en = log[+w.dataset.i]; if (!en || en.k !== ctx.only) { w.removeAttribute('contenteditable'); w.classList.remove('ci-edit'); } });
      var stop = function (e) { if (e.target.closest && e.target.closest('a, button, label, summary')) e.preventDefault(); };
      var key = function (e) {
        var w = e.target.closest && e.target.closest('.ci-edit'); if (!w) return;
        // Select all selects this text only, not every block on the page.
        if ((e.ctrlKey || e.metaKey) && (e.key === 'a' || e.key === 'A')) { e.preventDefault(); e.stopImmediatePropagation(); var rg = w.ownerDocument.createRange(); rg.selectNodeContents(w); var sel = w.ownerDocument.defaultView.getSelection(); sel.removeAllRanges(); sel.addRange(rg); return; }
        if (e.key === 'Enter' && (!isHtml((log[+w.dataset.i] || {}).k) || w.tagName === 'SPAN')) e.preventDefault(); if (e.key === ' ' && w.closest('button')) { e.preventDefault(); w.ownerDocument.execCommand('insertText', false, ' '); } };
      var input = function (e) {
        var w = e.target.closest && e.target.closest('.ci-edit'); if (!w) return;
        var en = log[+w.dataset.i]; if (!en) return;
        // Each text gets its own undo step: WordPress folds every change to a block's wording into one, so a single
        // Undo would otherwise take back everything typed in the section (1.17.4).
        if (LAST_EDIT.w && LAST_EDIT.w !== w) { var bd = data.dispatch('core/block-editor'); if (bd && bd.__unstableMarkLastChangeAsPersistent) bd.__unstableMarkLastChangeAsPersistent(); }
        LAST_EDIT.w = w;
        onEdit(en, readBack(w, isHtml(en.k)));
      };
      var win = box.ownerDocument.defaultView, keyCap = function (e) { if (box.contains(e.target)) key(e); };
      box.addEventListener('click', stop, true); win.addEventListener('keydown', keyCap, true); box.addEventListener('input', input);
      return function () { box.removeEventListener('click', stop, true); win.removeEventListener('keydown', keyCap, true); box.removeEventListener('input', input); };
    }, deps);
  }

  /* ---------- Side panel: every bit of wording the section uses ---------- */
  // the parts of a portfolio example shown only on its example pages, which are edited in the layout editor since 1.14.0
  var PG_PAGE_KEYS = ['tiles', 'hero', 'title', 'tag', 'tools', 'edu', 'exp', 'skl', 'sum', 'meta', 'fin', 'finCap', 'stat', 'statL', 'reflect', 'bio', 'look', 'cat', 'tiles'];
  function keysFor(id) {
    var pre = META.keys[id] || [];
    // a prefix ending in "=" means that key exactly
    return FIELD_LIST.filter(function (f) { return pre.some(function (p) { return p && p !== '-' && (p.slice(-1) === '=' ? f.k === p.slice(0, -1) : f.k.indexOf(p) === 0); }); });
  }
  // what a field is found by: its label and its words (tags and list structure dropped)
  function fieldText(f, v) { return (f.k.slice(f.k.indexOf('|') + 1) + ' ' + (typeof v === 'string' ? v : JSON.stringify(v))).replace(/<[^>]*>/g, ' ').replace(/[\[\]{}"]/g, ' ').toLowerCase(); }
  function FieldsPanel(props) {
    var ref = useRef(), t = props.t || {}, qs = useState(''), q = qs[0];
    // the filter box (sections with many fields): hides the cards that don't match, without redrawing them
    useEffect(function () {
      var box = ref.current; if (!box) return;
      var v = q.trim().toLowerCase();
      Array.prototype.forEach.call(box.children, function (c) { c.hidden = !!v && (c.getAttribute('data-q') || '').indexOf(v) < 0; });
    });
    var list = el('div', { ref: ref, className: 'ci-pf-list' });
    if (props.fields.length < 6) return el(FieldsCards, { list: list, refB: ref, props: props, t: t });
    return el('div', null,
      el(C.TextControl, { type: 'search', label: 'Filter this section’s wording', hideLabelFromVision: true, placeholder: 'Filter ' + props.fields.length + ' fields…', value: q, onChange: qs[1], __nextHasNoMarginBottom: true }),
      el(FieldsCards, { list: list, refB: ref, props: props, t: t }));
  }
  function FieldsCards(o) {
    var ref = o.refB, props = o.props, t = o.t;
    useEffect(function () {
      var box = ref.current; if (!box || box.contains(box.ownerDocument.activeElement)) return;
      box.innerHTML = '';
      props.fields.forEach(function (f) {
        var card = document.createElement('div'); card.className = 'ci-pf';
        if (SHARED_FROM[f.k]) { // shown here from another page: say where it's edited
          var sh = document.createElement('div'); sh.className = 'ci-pf-h'; sh.textContent = f.k.slice(f.k.indexOf('|') + 1); card.appendChild(sh);
          var sp = document.createElement('p'); sp.className = 'ci-pf-d'; sp.appendChild(document.createTextNode('Shared with the ' + SHARED_FROM[f.k].page + ' page, and edited there so both stay the same. '));
          if (SHARED_FROM[f.k].edit) { var sa = document.createElement('a'); sa.href = SHARED_FROM[f.k].edit; sa.target = '_blank'; sa.rel = 'noopener'; sa.textContent = 'Edit it on ' + SHARED_FROM[f.k].page; sp.appendChild(sa); }
          card.appendChild(sp); card.setAttribute('data-q', fieldText(f, '')); box.appendChild(card); return;
        }
        var has = Object.prototype.hasOwnProperty.call(t, f.k);
        var name = f.k.slice(f.k.indexOf('|') + 1);
        var h = document.createElement('div'); h.className = 'ci-pf-h'; h.textContent = name;
        if (has) { var b = document.createElement('button'); b.type = 'button'; b.className = 'components-button is-link'; b.textContent = 'Original'; b.title = 'Go back to the theme’s wording'; b.onclick = function () { props.reset(f.k); }; h.appendChild(b); }
        card.appendChild(h);
        if (typeof f.m === 'string') { var d = document.createElement('p'); d.className = 'ci-pf-d'; d.textContent = f.m; card.appendChild(d); }
        if ((ED.sharedTo || {})[f.k]) { var so = document.createElement('p'); so.className = 'ci-pf-d'; so.textContent = 'Also shown on: ' + ED.sharedTo[f.k].join(', ') + '. Changes here show there too.'; card.appendChild(so); }
        var v = clone(has ? t[f.k] : f.d);
        var redraw = function () { box.innerHTML = ''; props.bump(); };
        var labs = window.CIFields.labels(f.m);
        if (/^Portfolio guide\|.* example$/.test(f.k)) labs = Object.assign({}, labs || {}, { hide: ((labs && labs.hide) || []).concat(PG_PAGE_KEYS), stages: { _: ['Code (don’t change)', 'Step name', 'Heading', 'Tips', '-', 'Highlights', '-'] } });
        card.appendChild(window.CIFields.editor(v, labs, f.html, function (nv) { props.set(f.k, clone(nv)); }, redraw, null, f.k)); // a copy: the fields go on changing nv in place
        card.setAttribute('data-q', fieldText(f, v));
        box.appendChild(card);
      });
    }, [JSON.stringify(t), props.fields.length, props.tick]);
    return o.list;
  }

  /* ---------- The section block ---------- */
  function useEditorInfo(clientId) {
    return data.useSelect(function (select) {
      var be = select('core/block-editor'), ed = select('core/editor');
      var root = be.getBlockRootClientId(clientId) || '', order = be.getBlockOrder(root), num = 1;
      for (var i = 0; i < order.length && order[i] !== clientId; i++) { var b = be.getBlock(order[i]); if (b && b.name === 'ci/section' && isNumbered(b.attributes.s)) num++; }
      var pid = ed && ed.getCurrentPostId ? ed.getCurrentPostId() : 0;
      return { num: num, title: ed && ed.getEditedPostAttribute ? ed.getEditedPostAttribute('title') : '', view: (ED.views || {})[pid] || '' };
    }, [clientId]);
  }
  var GUIDES = { 'resume.guide': 'resume', 'portfolio.guide': 'portfolio' };

  function SectionEdit(p) {
    var a = p.attributes, s = a.s, t = a.t || {}, info = useEditorInfo(p.clientId), ref = useRef(), docRef = useRef();
    var self = useRef(null), selfTitle = useRef(null), st = useState(0), tick = st[0], bump = function () { st[1](tick + 1); };
    var guide = GUIDES[s], ps = useState(''), prog = ps[0], fs = useState('web'), fmt = fs[0], ws = useState(false), wst = useState(0), RO = guide === 'resume';
    // portfolio: the layout draft lives in the page's _ci_guide_layout meta until the page is updated
    var gl = data.useSelect(function (select) {
      if (guide !== 'portfolio') return { now: '{}', saved: '{}' };
      var ed = select('core/editor'), m = (ed.getEditedPostAttribute && ed.getEditedPostAttribute('meta')) || {}, c = (ed.getCurrentPostAttribute && ed.getCurrentPostAttribute('meta')) || {};
      var j = function (v) { return JSON.stringify(v && !Array.isArray(v) ? v : {}); };
      return { now: j(m._ci_guide_layout), saved: j(c._ci_guide_layout) };
    }, [guide]);
    var ge = useState(false), geErr = useState(false), PGLB = (ED.base || {}).pgLayout;
    var openGE = function () { loadGuideEditor(function () { geErr[1](false); ge[1](true); }, function () { geErr[1](true); }); };
    var page = SECS[s] ? (SECS[s].page === 'any' ? info.view : SECS[s].page) : info.view;
    var out = useMemo(function () {
      try { return lib(t, { view: page, page: { raw: info.title || '' }, mark: !RO, bodyOnly: !!a.h }).render(s, { page: page, num: info.num, fix: a.num || '', slot: !!guide, core: !!a.c }); }
      catch (e) { return { html: '<p class="ci-ed-err">This section couldn’t be drawn: ' + String(e.message).replace(/</g, '&lt;') + '</p>', log: [] }; }
    }, [s, JSON.stringify(t), info.num, info.title, page, !!a.h, a.num, !!a.c]);
    // The newest wording, read at the moment of each change. Typing on the page doesn't redraw the section (that keeps
    // the caret), so its handlers can outlive the render they were made in; building a change from that render's
    // wording would quietly undo every other change made since (1.17.4).
    var tNow = useRef(t); tNow.current = a.t || {};
    var set = function (k, v, inline) { var nt = Object.assign({}, tNow.current); nt[k] = v; tNow.current = nt; self.current = inline ? JSON.stringify(nt) : null; p.setAttributes({ t: nt }); };
    var reset = function (k) { var nt = Object.assign({}, tNow.current); delete nt[k]; tNow.current = nt; p.setAttributes({ t: nt }); };
    var onEdit = function (en, val) {
      if (en.k === '@step') return;
      if (en.k === '@title') { selfTitle.current = val; data.dispatch('core/editor').editPost({ title: val }); return; }
      var T = tNow.current, cur = Object.prototype.hasOwnProperty.call(T, en.k) ? T[en.k] : en.d;
      set(en.k, en.path ? setIn(cur, en.path, val) : val, true);
    };
    var skip = self.current === JSON.stringify(t) && (selfTitle.current === null || selfTitle.current === info.title);
    var k1 = useKey(out.html, skip);
    useLive(ref, out.html.replace('<div class="ci-slot"></div>', ''), out.log, { t: t, title: info.title }, onEdit, [k1]);
    // guide: the example document beside the steps
    // the portfolio's design types come from the block's own wording (1.17.0: types can be added, renamed and hidden)
    var progs = useMemo(function () { if (!guide) return []; if (guide !== 'portfolio') return META.progs(guide); try { return lib(t, { mark: false }).pgTypes().map(function (x) { return [x.k, x.name + (x.hide ? ' (hidden)' : '')]; }); } catch (e) { return META.progs(guide); } }, [guide, JSON.stringify(t['Portfolio guide|Design types'] || null)]);
    var P = prog && progs.some(function (x) { return x[0] === prog; }) ? prog : (progs[0] && progs[0][0]) || 'id';
    var lay = a.l || {};
    // the resume's steps, for the example window's callouts
    var pstepsJson = data.useSelect(function (select) { // the portfolio's shared steps and where the design type's own go
      return guide === 'portfolio' ? JSON.stringify(select('core/block-editor').getBlocks(p.clientId).filter(function (b) { return b.name === 'ci/guide-step'; }).map(function (b) { return b.attributes.step || {}; })) : '[]';
    }, [p.clientId, guide]);
    var stepsJson = data.useSelect(function (select) {
      return guide === 'resume' ? JSON.stringify(select('core/block-editor').getBlocks(p.clientId).filter(function (b) { return b.name === 'ci/guide-step' && b.attributes.step && !b.attributes.step.process; }).map(function (b) { return { id: b.clientId, step: b.attributes.step }; })) : '[]';
    }, [p.clientId, guide]);
    var steps = useMemo(function () { return JSON.parse(stepsJson); }, [stepsJson]);
    var doc = useMemo(function () {
      if (!guide) return { html: '', log: [] };
      var x = { resumeLayout: lay, mark: !RO && guide !== 'portfolio' }; if (guide === 'portfolio' && PGLB) x.pgLayout = Object.assign({}, PGLB, { saved: JSON.parse(gl.now) });
      return lib(t, x).guideDoc(guide, P, fmt);
    }, [guide, P, fmt, JSON.stringify(t), JSON.stringify(lay), gl.now]);
    // a resume step's side panel opens the window on that step
    useEffect(function () {
      if (!RO) return;
      var h = function (e) { if (e.detail && e.detail.root === p.clientId) { wst[1](e.detail.i || 0); ws[1](true); } };
      window.addEventListener('ci-rg-open', h); return function () { window.removeEventListener('ci-rg-open', h); };
    }, [p.clientId, RO]);
    var k2 = useKey(doc.html + P + fmt + JSON.stringify(lay), skip);
    useLive(docRef, doc.html, doc.log, { t: t }, onEdit, [k2]);

    var framed = a.c ? ((ED.featureFraming || {})[s] || []) : []; // a feature's heading and intro are blocks now
    var fields = useMemo(function () { return RO ? [] : keysFor(s).filter(function (f) { return (guide !== 'portfolio' || f.k.indexOf('Portfolio guide|Example pages') !== 0) && framed.indexOf(f.k) < 0; }); }, [s, !!a.c]);
    var inspector = el(BE.InspectorControls, null,
      el(C.PanelBody, { title: 'Section', initialOpen: true },
        el('p', { className: 'ci-pf-d' }, RO ? secTitle(s) + '. Everything in it (wording, the example resume, steps, callouts and layout) is edited in one window.' : guide === 'portfolio' ? secTitle(s) + '. Edit the steps here and on the page; the example pages’ text, pictures and layout are edited in Edit layouts.' : secTitle(s) + '. Click any text on the page to change it. Lists, links and text that only shows sometimes are below.'),
        a.c ? el('p', { className: 'ci-pf-d' }, 'A feature: the live part of ' + secTitle(s) + '. Its heading and intro are ordinary blocks around it, edited and removed like any other.') : null,
        guide || a.c ? null : el(C.ToggleControl, { label: 'Show its heading', help: a.h ? 'Hidden: put your own heading blocks above it.' : 'The label and heading on the left. Turn off to use your own heading blocks above it.', checked: !a.h, onChange: function (v) { p.setAttributes({ h: !v }); }, __nextHasNoMarginBottom: true }),
        guide ? el(C.SelectControl, { label: 'Example shown', value: P, options: progs.map(function (x) { return { label: strip(x[1]), value: x[0] }; }), onChange: function (v) { ps[1](v); }, __nextHasNoMarginBottom: true }) : null,
        guide === 'portfolio' ? el(C.SelectControl, { label: 'Format', value: fmt, options: [{ label: 'Website', value: 'web' }, { label: 'PDF', value: 'pdf' }], onChange: function (v) { fs[1](v); }, __nextHasNoMarginBottom: true }) : null),
      RO ? el(C.PanelBody, { title: 'Resume guide', initialOpen: true },
        el('p', { className: 'ci-pf-d' }, layoutSummary(lay, progs)),
        el(C.Button, { variant: 'primary', onClick: function () { wst[1](0); ws[1](true); } }, 'Edit the resume guide')) : null,
      guide === 'portfolio' ? el(C.PanelBody, { title: 'Example layouts', initialOpen: true },
        !PGLB || PGLB.mode === 'classic' ? el(C.Notice, { status: 'warning', isDismissible: false }, 'Guide layouts are set to Classic (Careers & Industry › Settings › Guides), so the site ignores layout changes until that’s switched back.') : null,
        el('p', { className: 'ci-pf-d' }, glSummary(JSON.parse(gl.now))),
        gl.now !== gl.saved ? el(C.Notice, { status: 'info', isDismissible: false }, 'Changes not published: update the page to make them live.') : null,
        el(C.Button, { variant: 'primary', onClick: openGE }, 'Edit layouts'),
        geErr[0] ? el('p', { className: 'ci-pf-d' }, 'The layout editor couldn’t load. Reload the page and try again.') : null) : null,
      RO ? null : el(C.PanelBody, { title: 'Wording (' + fields.length + ')', initialOpen: !guide },
        fields.length ? el(FieldsPanel, { fields: fields, t: t, set: set, reset: reset, tick: tick, bump: bump }) : el('p', null, 'All of this section’s text is edited on the page.')));

    var props = BE.useBlockProps({ className: 'ci-sec' + (guide ? ' ci-sec-guide' : '') + (a.h ? ' ci-h-off' : '') });
    if (!guide) return el('div', props, inspector, el('div', { ref: ref, className: 'ci-sec-body' }));
    var inner = BE.useInnerBlocksProps({ className: 'ci-ed-steps' }, {
      allowedBlocks: ['ci/guide-step'], templateLock: false, renderAppender: RO ? false : BE.InnerBlocks.ButtonBlockAppender,
      template: (META.defaults[guide] || []).map(function (stp) { return ['ci/guide-step', { kind: guide, step: stp }]; })
    });
    return el('div', props, inspector, el('div', { ref: ref, className: 'ci-sec-body' }),
      RO ? el('div', { className: 'ci-rg-bar' }, el(C.Button, { variant: 'primary', onClick: function () { wst[1](0); ws[1](true); } }, 'Edit the resume guide'), el('span', null, 'Its wording, example resume, steps, callouts and layout are all edited there.')) : null,
      guide === 'portfolio' ? el('div', { className: 'ci-rg-bar' }, el(C.Button, { variant: 'primary', onClick: openGE }, 'Edit layouts'), el('span', null, gl.now !== gl.saved ? 'Layout changes not published: update the page to make them live.' : 'Move and resize what’s on the example pages.')) : null,
      ge[0] && window.CIGuideEditor ? el(window.CIGuideEditor.Window, { saved: JSON.parse(gl.now), t: t, steps: JSON.parse(pstepsJson), fields: FIELD_LIST, defaults: (PGLB && PGLB.ex) || {}, types: progs, fmt: fmt, onClose: function () { ge[1](false); },
        onDone: function (d, more) {
          data.dispatch('core/editor').editPost({ meta: { _ci_guide_layout: d } });
          if (more && more.t && !same(more.t, t)) p.setAttributes({ t: more.t });
          if (more && more.steps && more.steps.length && JSON.stringify(more.steps) !== pstepsJson) data.dispatch('core/block-editor').replaceInnerBlocks(p.clientId, more.steps.map(function (st) { return wp.blocks.createBlock('ci/guide-step', { kind: 'portfolio', step: st }); }), false);
          ge[1](false);
        } }) : null,
      ws[0] ? el(ResumeGuideWindow, { l: lay, t: t, steps: steps.map(function (x) { return x.step; }), prog: P, progs: progs, num: info.num, step: wst[0], onClose: function () { ws[1](false); }, onDone: function (dr) {
        var ch = {}; if (!same(dr.l, lay)) ch.l = dr.l; if (!same(dr.t, t)) ch.t = dr.t; if (Object.keys(ch).length) p.setAttributes(ch);
        if (!same(dr.steps, steps.map(function (x) { return x.step; }))) data.dispatch('core/block-editor').replaceInnerBlocks(p.clientId, dr.steps.map(function (st) { return wp.blocks.createBlock('ci/guide-step', { kind: 'resume', step: st }); }), false);
        ws[1](false); } }) : null,
      el('div', { className: 'wrap' }, el('div', { className: 'ci-ed-guide' },
        el('div', inner),
        el('div', { className: 'ci-ed-doc' }, el('p', { className: 'ci-ed-doc-k' }, 'Example: ' + strip((progs.filter(function (x) { return x[0] === P; })[0] || ['', ''])[1]) + ' (' + (RO ? 'preview; change which in the side panel' : 'change it in the side panel') + ')'),
          el('div', { ref: docRef, className: 'rd-page' + (guide === 'portfolio' ? ' pd-page fmt-' + fmt : '') })))));
  }

  /* ---------- Resume guide: the example's layout (order, show/hide, columns, spacing, type size) ---------- */
  var RS_SPACING = [['compact', 'Compact'], ['standard', 'Standard'], ['roomy', 'Roomy']], RS_SCALE = [['small', 'Small'], ['standard', 'Standard'], ['large', 'Large']];
  function ResumeLayoutPanel(p) {
    var L = META.resumeLayout(p.prog, p.all), names = {}, drag = useRef(null), ds = useState(null), over = ds[0];
    META.resumeSections().forEach(function (x) { names[x[0]] = x[1]; });
    var save = function (ch) {
      var n = Object.assign({ order: L.order.slice(1), hidden: L.hidden, side: L.side, cols: L.cols, spacing: L.spacing, scale: L.scale }, ch), all = Object.assign({}, p.all || {});
      all[p.prog] = n; p.onChange(all);
    };
    var body = L.order.slice(1);
    var move = function (k, to) { var o = body.filter(function (x) { return x !== k; }); o.splice(Math.max(0, Math.min(o.length, to)), 0, k); save({ order: o }); };
    var toggle = function (list, k, on) { var a = (L[list] || []).filter(function (x) { return x !== k; }); if (on) a.push(k); var c = {}; c[list] = a; save(c); };
    var row = function (k, i) {
      var shown = L.hidden.indexOf(k) < 0, side = L.side.indexOf(k) > -1;
      return el('li', { key: k, 'data-sec': k, className: 'ci-rl-row' + (shown ? '' : ' off') + (over === i ? ' over' : '') + (p.sel === k ? ' sel' : ''), draggable: true,
          onMouseEnter: function () { if (p.hover) p.hover(k); }, onMouseLeave: function () { if (p.hover) p.hover(null); }, onFocus: function () { if (p.hover) p.hover(k); },
          onDragStart: function (e) { drag.current = k; e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', k); } catch (x) {} },
          onDragOver: function (e) { e.preventDefault(); if (over !== i) ds[1](i); }, onDragLeave: function () { ds[1](null); },
          onDrop: function (e) { e.preventDefault(); ds[1](null); if (drag.current && drag.current !== k) move(drag.current, i); drag.current = null; },
          onDragEnd: function () { ds[1](null); drag.current = null; } },
        el('span', { className: 'ci-rl-grip', 'aria-hidden': 'true' }, '⋮⋮'),
        el('span', { className: 'ci-rl-name' }, names[k]),
        el(C.Button, { icon: 'arrow-up-alt2', size: 'small', label: 'Move ' + names[k] + ' up', disabled: i === 0, onClick: function () { move(k, i - 1); } }),
        el(C.Button, { icon: 'arrow-down-alt2', size: 'small', label: 'Move ' + names[k] + ' down', disabled: i === body.length - 1, onClick: function () { move(k, i + 1); } }),
        el('div', { className: 'ci-rl-opts' },
          el('label', { className: 'ci-rl-chk' }, el('input', { type: 'checkbox', checked: shown, onChange: function (e) { toggle('hidden', k, !e.target.checked); } }), 'Show'),
          L.cols === 2 ? el('label', { className: 'ci-rl-chk' }, el('input', { type: 'checkbox', checked: side, onChange: function (e) { toggle('side', k, e.target.checked); } }), 'Side column') : null));
    };
    var changed = !!(p.all && p.all[p.prog]);
    return el('div', { className: 'ci-rl' },
      el('p', { className: 'ci-pf-d' }, 'For the ' + p.label + ' example. Drag sections (or use the arrows) to reorder them. Name and contact always come first.'),
      el('ol', { className: 'ci-rl-list' }, body.map(row)),
      el(C.RadioControl, { label: 'Columns', selected: String(L.cols), options: [{ label: 'One column', value: '1' }, { label: 'Two columns (choose the side-column sections above)', value: '2' }], onChange: function (v) { save({ cols: +v }); } }),
      L.cols === 2 && !L.side.some(function (k) { return L.hidden.indexOf(k) < 0; }) ? el(C.Notice, { status: 'info', isDismissible: false }, 'Tick “Side” on the sections that go in the side column. Until then it stays one column.') : null,
      el(C.SelectControl, { label: 'Spacing', value: L.spacing, options: RS_SPACING.map(function (x) { return { label: x[1], value: x[0] }; }), onChange: function (v) { save({ spacing: v }); }, __nextHasNoMarginBottom: true }),
      el(C.SelectControl, { label: 'Type size', value: L.scale, options: RS_SCALE.map(function (x) { return { label: x[1], value: x[0] }; }), onChange: function (v) { save({ scale: v }); }, __nextHasNoMarginBottom: true }),
      changed ? el(C.Button, { variant: 'link', onClick: function () { var all = Object.assign({}, p.all); delete all[p.prog]; p.onChange(all); } }, 'Back to the original layout') : null);
  }

  /* The portfolio's layout changes, in a line. */
  function glSummary(d) {
    var n = 0, types = 0;
    Object.keys(d || {}).forEach(function (t) { var k = 0; ['web', 'pdf'].forEach(function (F) { k += Object.keys((d[t] && d[t][F] && d[t][F].pages) || {}).length; }); if (k) types++; n += k; });
    return n ? n + ' page' + (n > 1 ? 's' : '') + ' changed from the original layout' + (types > 1 ? ', in ' + types + ' design types' : '') + '.' : 'All pages have their original layout.';
  }
  /* One line per example for the sidebar: what's changed from the original. */
  function layoutSummary(all, progs) {
    return progs.map(function (x) {
      var k = x[0], L = META.resumeLayout(k, all), bits = [], d = META.resumeLayout(k, {});
      if (!all || !all[k]) return strip(x[1]) + ': original layout.';
      if (L.order.join() !== d.order.join()) bits.push('reordered');
      if (L.hidden.length) bits.push(L.hidden.length + ' hidden');
      if (L.cols === 2 && L.side.length) bits.push('two columns');
      if (L.spacing !== 'standard') bits.push(L.spacing + ' spacing');
      if (L.scale !== 'standard') bits.push(L.scale + ' type');
      return strip(x[1]) + ': ' + (bits.join(', ') || 'original layout') + '.';
    }).join(' ');
  }

  /* ---------- The resume guide window ----------
     Everything about the resume guide is edited here, on a preview drawn with the site's own code and styles: the guide's
     heading, each step's text, the example resume's text and entries, the callouts, the steps themselves and the example's
     layout. Nothing changes on the page until Done. */
  var RS_TPL = {
    jobs: { role: 'Job Title,', co: 'Company', dates: 'Month Year - Month Year', b: ['What you did, what came of it, and how you did it'] },
    projs: { name: 'Project Name,', sponsor: 'Course or sponsor', date: 'Month Year', b: ['What you made, and what came of it'] },
    pubs: 'Author, A. (Year). Title. Publication.',
    ress: { name: 'Research Topic,', link: 'yourname.com/research,', year: 'Year', b: ['What you studied, and what you found'] },
    awards: ['Organization,', 'Award,', 'Year'],
    invs: { role: 'Role,', org: 'Organization', dates: 'Month Year - Month Year', b: ['What you did'] },
    skills: ['Category', 'Skill, Skill, Skill'],
    edu: { uni: 'University', deg: 'Degree', dates: 'Month Year - Month Year', gpa: 'GPA: 0.0/4.0', courses: 'Relevant Courses: Course, Course, Course' }
  };
  var RS_LIST_NAMES = { jobs: 'job', projs: 'project', pubs: 'entry', ress: 'research entry', awards: 'award', invs: 'role', skills: 'skill group', edu: 'school' };
  var EX_KEY = { id: 'Resume guide|Industrial Design example', gd: 'Resume guide|Graphic Design example' };
  var NEW_STEP = { n: 'New step', h: 'A new <i>step</i>', body: ['<p>Write this step’s advice here.</p>'], secs: [] };

  /* Text edited in place without React redrawing it (so the caret stays put). */
  function EditableText(p) {
    var r = useRef();
    useEffect(function () { var n = r.current; if (n && n.textContent !== p.value && n.ownerDocument.activeElement !== n) n.textContent = p.value; });
    return el('span', { ref: r, className: 'ci-et ' + (p.className || ''), contentEditable: 'plaintext-only', suppressContentEditableWarning: true, role: 'textbox', 'aria-label': p.label, spellCheck: true,
      onInput: function (e) { p.onChange(e.currentTarget.textContent.replace(/ /g, ' ')); },
      onKeyDown: function (e) { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); e.currentTarget.blur(); } },
      onClick: function (e) { if (!p.passClick) e.stopPropagation(); } });
  }
  /* Rich text in the side panel: bold, italic, underline and links, from a small bar while it has focus. */
  var cleanHtml = function (h) { return String(h).replace(/&nbsp;/g, ' ').replace(/ style="[^"]*"/g, '').replace(/<br>$/, '').replace(/<\/?(div|p)[^>]*>/g, ''); };
  function RichText(p) {
    var r = useRef(), fs = useState(false), foc = fs[0], lk = useState(null), link = lk[0], keep = useRef(null);
    useEffect(function () { var n = r.current; if (n && n !== document.activeElement && cleanHtml(n.innerHTML) !== String(p.value == null ? '' : p.value)) n.innerHTML = p.value == null ? '' : p.value; });
    var cmd = function (c, v) { r.current.focus(); document.execCommand(c, false, v); p.onChange(cleanHtml(r.current.innerHTML)); };
    var b = function (label, title, fn, style) { return el('button', { type: 'button', title: title, 'aria-label': title, style: style, onMouseDown: function (e) { e.preventDefault(); }, onClick: fn }, label); };
    var apply = function () {
      var u = (link || '').trim(), s = window.getSelection(); r.current.focus(); if (keep.current) { s.removeAllRanges(); s.addRange(keep.current); }
      if (!u) cmd('unlink'); else if (/^(https?:\/\/|mailto:|tel:|#|\/)/i.test(u)) cmd('createLink', u); lk[1](null);
    };
    return el('div', { className: 'ci-rt' + (foc || link !== null ? ' on' : '') },
      p.label ? el('span', { className: 'ci-rt-l' }, p.label) : null,
      foc || link !== null ? el('div', { className: 'ci-rt-bar' }, link !== null ? [
          el('input', { key: 'u', type: 'url', value: link, placeholder: 'https://… or #section', 'aria-label': 'Link address', autoFocus: true, onChange: function (e) { lk[1](e.target.value); }, onKeyDown: function (e) { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); apply(); } if (e.key === 'Escape') { e.preventDefault(); lk[1](null); } } }),
          el('span', { key: 'a' }, b('Apply', 'Apply the link', apply)), el('span', { key: 'c' }, b('Cancel', 'Cancel', function () { lk[1](null); }))
        ] : [
          el('span', { key: 'b' }, b('B', 'Bold (Ctrl+B)', function () { cmd('bold'); }, { fontWeight: 800 })),
          el('span', { key: 'i' }, b('I', 'Italic (Ctrl+I)', function () { cmd('italic'); }, { fontStyle: 'italic' })),
          el('span', { key: 'n' }, b('U', 'Underline (Ctrl+U)', function () { cmd('underline'); }, { textDecoration: 'underline' })),
          el('span', { key: 'l' }, b('Link', 'Add or change a link (select words first)', function () { var s = window.getSelection(); keep.current = s.rangeCount ? s.getRangeAt(0).cloneRange() : null; var a = keep.current && (keep.current.startContainer.nodeType === 1 ? keep.current.startContainer : keep.current.startContainer.parentElement).closest('a'); lk[1](a ? a.getAttribute('href') || '' : ''); })),
          el('span', { key: 'x' }, b('Clear', 'Clear formatting and links', function () { cmd('removeFormat'); cmd('unlink'); }))
        ]) : null,
      el('div', { ref: r, className: 'ci-rt-f', contentEditable: true, suppressContentEditableWarning: true, role: 'textbox', 'aria-label': p.label || 'Text', spellCheck: true,
        onFocus: function () { fs[1](true); }, onBlur: function () { fs[1](false); },
        onInput: function (e) { p.onChange(cleanHtml(e.currentTarget.innerHTML)); },
        onKeyDown: function (e) { e.stopPropagation(); if (e.key === 'Enter') e.preventDefault(); } }));
  }
  var deent = function (x) { var a = document.createElement('textarea'); a.innerHTML = String(x == null ? '' : x); return a.value; };

  function ResumeGuideWindow(p) {
    var D = useRef(null), init = useRef('');
    if (D.current === null) { D.current = { l: clone(p.l || {}), t: clone(p.t || {}), steps: clone(p.steps || []) }; init.current = JSON.stringify(D.current); }
    var es = useState(0), edits = es[0], bumpEdit = function () { es[1](function (n) { return n + 1; }); };
    var rt = useState(0), redraws = rt[0], redraw = function () { rt[1](function (n) { return n + 1; }); };
    var ps = useState(p.prog), prog = ps[0], ss = useState(Math.max(0, Math.min((p.steps || []).length - 1, p.step || 0))), si = ss[0];
    var xs = useState(0), exK = xs[0], pk = useState(null), pick = pk[0], cs = useState(false), asking = cs[0], rs = useState(false), ready = rs[0];
    var tb = useState('steps'), tab = tb[0], hs = useState(null), hov = hs[0], ls = useState(null), sel = ls[0];
    var frame = useRef(), R = useRef({}), pickRef = useRef(null), focusAnn = useRef(-1);
    pickRef.current = pick;
    var steps = D.current.steps, step = steps[si] || steps[0] || {}, secs = Array.isArray(step.secs) ? step.secs : [], whole = !secs.length || secs[0] === 'all';
    var changed = JSON.stringify(D.current) !== init.current;
    void edits;
    var names = {}, partName = {};
    META.resumeSections().forEach(function (x) { names[x[0]] = x[1]; (META.resumeParts[x[0]] || []).forEach(function (pt) { partName[x[0] + '|' + pt[0]] = pt[1]; }); });

    // ---- the draft ----
    var fieldDefault = function (k) { return FIELDS[k] ? clone(FIELDS[k].d) : undefined; };
    var tGet = function (k) { var t = D.current.t; return Object.prototype.hasOwnProperty.call(t, k) ? t[k] : fieldDefault(k); };
    var tSet = function (k, path, v) { var t = Object.assign({}, D.current.t); t[k] = path && path.length ? setIn(tGet(k), path, v) : v; D.current.t = t; };
    var exGet = function () { return META.rsNorm(clone(tGet(EX_KEY[prog]))); };
    var exSet = function (v) { tSet(EX_KEY[prog], null, v); };
    var stepSet = function (path, v) { D.current.steps = D.current.steps.slice(); D.current.steps[si] = setIn(D.current.steps[si], path, v); };
    var annGet = function () { var x = D.current.steps[si] || {}; return clone(Array.isArray(x.ann) ? x.ann : []); }; // live: labels may have been typed since this render
    var annSet = function (a, focus) { stepSet(['ann'], a); if (focus != null) focusAnn.current = focus; bumpEdit(); redraw(); };

    // ---- the preview page ----
    useEffect(function () {
      var f = frame.current, d = f.contentDocument;
      d.open(); d.write('<!doctype html><html data-theme="light" style="color-scheme:light"><head><meta charset="utf-8"><meta name="color-scheme" content="light">' + (ED.css || []).map(function (u) { return '<link rel="stylesheet" href="' + u.replace(/"/g, '&quot;') + '">'; }).join('') + (ED.fontCss ? '<style>' + ED.fontCss + '</style>' : '') +
        '<style>html,body{margin:0;min-height:100%}.ci-pv{position:relative;padding:4px 0 80px}.ci-pv #head{zoom:.8}.ci-pv .rg-head{margin-bottom:24px}' +
        '.ci-g{display:grid;grid-template-columns:minmax(260px,360px) minmax(0,1fr);gap:28px;padding:0 28px;align-items:start}' +
        '.ci-gs .rg-step{opacity:1!important;min-height:0!important;padding:0!important;transform:none!important}.ci-gp{position:relative;padding-right:96px}' +
        '.ci-gp .rd-page{position:relative!important;transform:none!important;transition:none!important;margin:0}.rd-sec.write>*,.rd-sec .pin,.rd-sec [data-k].mk>.pin{animation:none!important}' +
        '.rd-page.overview .rd-sec{opacity:1!important}.rd-page:not(.overview) .rd-sec{opacity:.45}.rd-page:not(.overview) .rd-sec.on{opacity:1}.rd-page .rd-sec.ci-pv-hl{box-shadow:0 0 0 2px #FF5F05!important;background:#fffaf6}' +
        '.ci-edit{outline:1px dashed transparent;outline-offset:2px;border-radius:2px;cursor:text}.ci-pv:hover .ci-edit{outline-color:rgba(200,69,0,.3)}.ci-edit:focus,.tok-v:focus{outline:2px solid #C84500!important}div.ci-edit{display:block}' +
        '.tok{display:inline;padding:0 3px;border-radius:4px;background:#FFF1E8;box-shadow:inset 0 0 0 1px #FFB48A;-webkit-box-decoration-break:clone;box-decoration-break:clone}.tok-v{outline:0;cursor:text}' +
        '.rd-page .pin{cursor:grab}.pick .rd-page,.pick .rd-page *{cursor:crosshair!important}.pick .ci-edit{outline-color:transparent!important}.pick .rd-sec.on [data-k]:hover{box-shadow:0 0 0 2px #FF5F05}' +
        '.rd-sec .ci-hl{background:#FFE3D2!important;box-shadow:0 0 0 3px #FFE3D2!important}' +
        '.rg-ann li{display:flex;align-items:center;gap:4px}.rg-ann .pin{cursor:pointer}.rg-ann .pin:hover{outline:2px solid #1e1e1e;outline-offset:1px}' +
        '.rg-ann .ci-x{border:0!important;min-height:0!important;box-shadow:none!important}.ci-x{flex:none;width:24px;height:24px;border:0;border-radius:4px;background:none;color:#757575;font:400 18px/22px sans-serif;cursor:pointer;padding:0}.ci-x:hover,.ci-x:focus-visible{background:#f0f0f0;color:#cc1818}' +
        '.ci-l{position:absolute;inset:0;pointer-events:none}.ci-tb{position:absolute;display:flex;gap:2px;padding:2px;background:#1e1e1e;border-radius:6px;pointer-events:auto;z-index:5;box-shadow:0 2px 8px rgba(0,0,0,.2)}' +
        '.ci-tb button{border:0;background:none;color:#fff;font:500 12px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:6px 8px;border-radius:4px;cursor:pointer;white-space:nowrap}.ci-tb button:hover,.ci-tb button:focus-visible{background:#3c3c3c}.ci-tb button:disabled{opacity:.35;cursor:default}.ci-tb .lbl{color:#bbb;font:500 11px/24px sans-serif;padding:0 4px 0 6px}.ci-tb-url{width:220px;border:0;border-radius:4px;padding:5px 8px;font:13px sans-serif}' +
        '.ci-tag{position:absolute;padding:3px 7px;border-radius:4px;background:#1e1e1e;color:#fff;font:500 11px/1.3 sans-serif;pointer-events:none;white-space:nowrap;z-index:6}' +
        '.ci-ghost{position:absolute;z-index:7;pointer-events:none;translate:-50% -50%;width:18px;height:18px;font-size:10px}.ci-it-hl{box-shadow:0 0 0 1px #FF5F05;border-radius:2px}</style></head>' +
        '<body><div class="ci-pv" id="wrap"><div id="head"></div><div class="ci-g"><div class="rg ci-gs"><div class="rg-flow"><section class="rg-step is-on" id="gs"></section></div></div>' +
        '<div class="ci-gp" id="gp"><div class="rd-page overview" id="pv"></div></div></div><div class="ci-l" id="ly"></div></div></body></html>');
      d.close();
      var r = R.current; r.d = d; r.wrap = d.getElementById('wrap'); r.page = d.getElementById('pv'); r.gs = d.getElementById('gs'); r.head = d.getElementById('head'); r.gp = d.getElementById('gp'); r.ly = d.getElementById('ly');
      r.fit = function () { var w = r.gp.clientWidth - 96; r.page.style.zoom = Math.max(0.5, Math.min(1.4, w / 612)).toFixed(3); };
      var ro = window.ResizeObserver ? new ResizeObserver(r.fit) : null; if (ro) ro.observe(f);
      rs[1](true);
      return function () { if (ro) ro.disconnect(); };
    }, []);

    // draw everything for this example and step
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var st = D.current.steps[si] || {}, t = D.current.t, L;
      try { L = lib(t, { resumeLayout: D.current.l, view: 'resume' }); } catch (e) { r.page.innerHTML = '<p>' + String(e.message).replace(/</g, '&lt;') + '</p>'; return; }
      r.head.innerHTML = L.render('resume.guide', { page: 'resume', num: p.num || 1, slot: true }).html.replace('<div class="ci-slot"></div>', '');
      r.gs.innerHTML = L.step('resume', st, si, D.current.steps.length, prog, 'web', exK).html;
      r.page.innerHTML = L.guideDoc('resume', prog, 'web').html;
      if (st.obb) { var b1 = r.page.querySelector('#rd-b1 .b1t'); if (b1) b1.innerHTML = L.exHtml(prog, exK); }
      r.log = L.log();
      CUR.t = t; CUR.step = st; process(r.wrap, r.log);
      // step names, leads and callout labels are plain text
      Array.prototype.forEach.call(r.wrap.querySelectorAll('.ci-edit'), function (w) { var en = r.log[+w.dataset.i]; if (en && en.k === '@step' && en.path && /^(n|ann)$/.test(en.path[0])) w.contentEditable = 'plaintext-only'; });
      // {label}-style words in the step's text show the example's own wording, editable in place
      var ex = exGet();
      Array.prototype.forEach.call(r.gs.querySelectorAll('.ci-edit'), function (w) {
        var en = r.log[+w.dataset.i]; if (!en || en.k !== '@step' || (en.path && /^(n|ann)$/.test(en.path[0]))) return;
        var tw = r.d.createTreeWalker(w, 4), nodes = [], n; while ((n = tw.nextNode())) if (/\{\w+\}/.test(n.nodeValue)) nodes.push(n);
        nodes.forEach(function (n) {
          var frag = r.d.createDocumentFragment();
          n.nodeValue.split(/(\{\w+\})/).forEach(function (bit) {
            var m = /^\{(\w+)\}$/.exec(bit);
            if (m && typeof ex[m[1]] === 'string') {
              var c = r.d.createElement('span'); c.className = 'tok'; c.contentEditable = 'false'; c.dataset.tok = m[1]; c.title = 'The ' + strip(String(ex.label || '')) + ' example’s own wording';
              var v = r.d.createElement('span'); v.className = 'tok-v'; v.contentEditable = 'plaintext-only'; v.textContent = String(ex[m[1]]).replace(/&amp;/g, '&'); c.appendChild(v); frag.appendChild(c);
            } else if (bit) frag.appendChild(r.d.createTextNode(bit));
          });
          n.parentNode.replaceChild(frag, n);
        });
      });
      // which sections this step lights up, and its callouts
      var here = function (x) { return !!r.page.querySelector('.rd-sec[data-sec="' + x + '"]'); };
      var stSecs = Array.isArray(st.secs) ? st.secs : [], all = !stSecs.length || stSecs[0] === 'all' || !stSecs.some(here);
      r.page.classList.toggle('overview', all);
      Array.prototype.forEach.call(r.page.querySelectorAll('.rd-sec'), function (x) { x.classList.toggle('on', !all && stSecs.indexOf(x.dataset.sec) > -1); });
      r.marks = META.rgPins(r.page, st.ann, false);
      Array.prototype.forEach.call(r.gs.querySelectorAll('.rg-ann li'), function (li, i) {
        var pin = li.querySelector('.pin'); if (pin) { pin.title = 'Point callout ' + (i + 1) + ' somewhere else'; pin.setAttribute('role', 'button'); pin.dataset.re = i; }
        var x = r.d.createElement('button'); x.type = 'button'; x.className = 'ci-x'; x.dataset.rm = i; x.title = 'Remove callout ' + (i + 1); x.setAttribute('aria-label', 'Remove callout ' + (i + 1)); x.textContent = '×'; li.appendChild(x);
        if (!(r.marks[i] || []).length) li.title = 'Not on this example: point it somewhere with its number';
        li.style.opacity = (r.marks[i] || []).length ? '' : '.6';
      });
      r.fit(); r.ly.innerHTML = '';
      if (focusAnn.current > -1) {
        var lab = r.gs.querySelectorAll('.rg-ann li')[focusAnn.current]; focusAnn.current = -1;
        var w = lab && lab.querySelector('.ci-edit'); if (w) { frame.current.focus(); w.focus(); var rg = r.d.createRange(); rg.selectNodeContents(w); var sl = r.d.defaultView.getSelection(); sl.removeAllRanges(); sl.addRange(rg); }
      }
    }, [ready, redraws, prog, si, exK, JSON.stringify(D.current.l)]);

    // ---- typing ----
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var d = r.d;
      var clean = function (w, html) {
        var c = w.cloneNode(true);
        Array.prototype.forEach.call(c.querySelectorAll('.pin'), function (x) { x.remove(); });
        Array.prototype.forEach.call(c.querySelectorAll('.rd-tx'), function (x) { while (x.firstChild) x.parentNode.insertBefore(x.firstChild, x); x.remove(); });
        Array.prototype.forEach.call(c.querySelectorAll('.tok'), function (x) { x.replaceWith(d.createTextNode('{' + x.dataset.tok + '}')); });
        Array.prototype.forEach.call(c.querySelectorAll('[data-ai]'), function (x) { x.removeAttribute('data-ai'); x.classList.remove('mk', 'hl'); if (!x.className) x.removeAttribute('class'); });
        return readBack(c, html);
      };
      var input = function (e) {
        var tv = e.target.closest && e.target.closest('.tok-v');
        if (tv) { var ex = exGet(); ex[tv.parentNode.dataset.tok] = tv.textContent.replace(/ /g, ' '); exSet(ex); bumpEdit(); return; }
        var w = e.target.closest && e.target.closest('.ci-edit'); if (!w) return;
        var en = r.log[+w.dataset.i]; if (!en || en.k === '@title') return;
        if (en.k === '@step') { stepSet(en.path, clean(w, w.contentEditable === 'true')); bumpEdit(); return; }
        tSet(en.k, en.path, clean(w, isHtml(en.k))); bumpEdit();
      };
      var key = function (e) {
        if (e.key === 'Escape') { e.preventDefault(); if (pickRef.current) pk[1](null); else if (d.activeElement && d.activeElement !== d.body) d.activeElement.blur(); else askClose(); return; }
        var w = e.target.closest && e.target.closest('.ci-edit, .tok-v'); if (!w) return;
        if ((e.ctrlKey || e.metaKey) && (e.key === 'a' || e.key === 'A')) { e.preventDefault(); var rg = d.createRange(); rg.selectNodeContents(w); var sl = d.defaultView.getSelection(); sl.removeAllRanges(); sl.addRange(rg); return; }
        if (e.key === 'Enter' && (w.contentEditable !== 'true' || w.tagName === 'SPAN')) e.preventDefault();
        if (e.key === ' ' && w.closest('button')) { e.preventDefault(); d.execCommand('insertText', false, ' '); }
      };
      d.addEventListener('input', input); d.addEventListener('keydown', key, true);
      return function () { d.removeEventListener('input', input); d.removeEventListener('keydown', key, true); };
    }, [ready, prog, si]);

    // ---- clicks, entry toolbars, text selection and dragging pins ----
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var d = r.d, W = d.defaultView;
      var rel = function (el) { var a = el.getBoundingClientRect(), b = r.wrap.getBoundingClientRect(); return { l: a.left - b.left, t: a.top - b.top, r: a.right - b.left, b: a.bottom - b.top, w: a.width, h: a.height }; };
      var lit = function (sec) { return sec && r.page.contains(sec) && sec.classList.contains('on'); };
      var cur = D.current.steps[si] || {}, curSecs = Array.isArray(cur.secs) ? cur.secs : [], canPin = curSecs.length && curSecs[0] !== 'all';
      // toolbars live in the overlay layer
      var bar = function (cls) { var b = d.createElement('div'); b.className = 'ci-tb ' + cls; b.style.display = 'none'; r.ly.appendChild(b); return b; };
      var itBar = bar('ci-tb-it'), bBar = bar('ci-tb-b'), sBar = bar('ci-tb-sel'), hot = { it: null, b: null };
      var btn = function (b, label, title, act, off) { var x = d.createElement('button'); x.type = 'button'; x.textContent = label; x.title = title; x.setAttribute('aria-label', title); x.disabled = !!off; x.addEventListener('mousedown', function (e) { e.preventDefault(); }); x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); act(); }); b.appendChild(x); return x; };
      var listOf = function (it) { var m = /^(\w+)\.(\d+)$/.exec(it.dataset.it); return m ? { k: m[1], n: +m[2] } : null; };
      var editList = function (k, fn) { var ex = exGet(); ex[k] = Array.isArray(ex[k]) ? ex[k].slice() : []; fn(ex[k], ex); exSet(ex); bumpEdit(); redraw(); };
      var showIt = function (it) {
        if (hot.it) hot.it.classList.remove('ci-it-hl'); hot.it = it; if (!it) { itBar.style.display = 'none'; return; }
        var L = listOf(it); if (!L) return; var len = (exGet()[L.k] || []).length, nm = RS_LIST_NAMES[L.k] || 'entry';
        itBar.innerHTML = '';
        btn(itBar, '↑', 'Move this ' + nm + ' up', function () { editList(L.k, function (a) { a.splice(L.n - 1, 0, a.splice(L.n, 1)[0]); }); }, L.n === 0);
        btn(itBar, '↓', 'Move this ' + nm + ' down', function () { editList(L.k, function (a) { a.splice(L.n + 1, 0, a.splice(L.n, 1)[0]); }); }, L.n >= len - 1);
        btn(itBar, '+ ' + nm[0].toUpperCase() + nm.slice(1), 'Add a ' + nm + ' below this one', function () { editList(L.k, function (a) { a.splice(L.n + 1, 0, clone(RS_TPL[L.k])); }); });
        btn(itBar, '×', len > 1 ? 'Remove this ' + nm : 'The last ' + nm + ' can’t be removed (hide the section in Layout instead)', function () { editList(L.k, function (a) { a.splice(L.n, 1); }); }, len < 2);
        it.classList.add('ci-it-hl'); var q = rel(it), pg = rel(r.page);
        itBar.style.display = ''; itBar.style.left = Math.min(q.r + 2, pg.r - 2) + 'px'; itBar.style.top = q.t + 'px'; itBar.style.flexDirection = 'column';
      };
      var showB = function (li) {
        hot.b = li; if (!li) { bBar.style.display = 'none'; return; }
        var m = /^(\w+)\.(\d+)\.(\d+)$/.exec(li.dataset.b); if (!m) return;
        var k = m[1], n = +m[2], j = +m[3], ex = exGet(), len = ((ex[k] || [])[n] || {}).b ? ex[k][n].b.length : 0;
        bBar.innerHTML = '';
        btn(bBar, '+ Bullet', 'Add a bullet below this one', function () { editList(k, function (a) { a[n] = Object.assign({}, a[n]); a[n].b = (a[n].b || []).slice(); a[n].b.splice(j + 1, 0, 'New bullet'); }); });
        btn(bBar, '×', len > 1 ? 'Remove this bullet' : 'The last bullet can’t be removed', function () { editList(k, function (a) { a[n] = Object.assign({}, a[n]); a[n].b = a[n].b.slice(); a[n].b.splice(j, 1); }); }, len < 2);
        var q = rel(li), pg = rel(r.page); bBar.style.display = ''; bBar.style.left = (pg.l + 4) + 'px'; bBar.style.top = (q.t - 26) + 'px';
        bBar.style.left = Math.max(pg.l + 4, q.l - 4) + 'px';
      };
      // a phrase picked by selecting it
      var selInfo = function () {
        var sl = W.getSelection(); if (!sl.rangeCount || sl.isCollapsed) return null;
        var rg = sl.getRangeAt(0), a = rg.startContainer.parentElement, b = rg.endContainer.parentElement;
        var sa = a && a.closest('.rd-sec'), sb = b && b.closest('.rd-sec'); if (!sa || sa !== sb || !lit(sa)) return null;
        var c = rg.cloneContents(); Array.prototype.forEach.call(c.querySelectorAll('.pin'), function (x) { x.remove(); });
        var words = c.textContent.replace(/\s+/g, ' ').trim().slice(0, 120); if (!words) return null;
        var box = rg.getBoundingClientRect(), wb = r.wrap.getBoundingClientRect();
        return { code: '~' + sa.dataset.sec + ':' + words, words: words, l: box.left - wb.left, t: box.top - wb.top };
      };
      var richHost = function () { var sl = W.getSelection(); if (!sl.rangeCount || sl.isCollapsed) return null; var n = sl.anchorNode, e = n && (n.nodeType === 1 ? n : n.parentElement), w = e && e.closest('.ci-edit'); return w && w.contentEditable === 'true' ? w : null; };
      var fmt = function (c, v) { d.execCommand(c, false, v); setTimeout(showSel, 0); };
      var linking = false;
      var linkUi = function () {
        linking = true;
        var sl = W.getSelection(), keep = sl.rangeCount ? sl.getRangeAt(0).cloneRange() : null, a = keep && (keep.startContainer.nodeType === 1 ? keep.startContainer : keep.startContainer.parentElement).closest('a');
        sBar.innerHTML = ''; var inp = d.createElement('input'); inp.type = 'url'; inp.placeholder = 'https://… or #section'; inp.value = a ? a.getAttribute('href') || '' : ''; inp.setAttribute('aria-label', 'Link address'); inp.className = 'ci-tb-url'; sBar.appendChild(inp);
        var apply = function () { var u = inp.value.trim(); if (keep) { var s2 = W.getSelection(); s2.removeAllRanges(); s2.addRange(keep); } if (!u) d.execCommand('unlink'); else if (/^(https?:\/\/|mailto:|tel:|#|\/)/i.test(u)) d.execCommand('createLink', false, u); linking = false; sBar.style.display = 'none'; };
        btn(sBar, 'Apply', 'Apply the link', apply); btn(sBar, 'Cancel', 'Cancel', function () { linking = false; sBar.style.display = 'none'; });
        inp.addEventListener('keydown', function (e) { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); apply(); } if (e.key === 'Escape') { e.preventDefault(); linking = false; sBar.style.display = 'none'; } });
        setTimeout(function () { inp.focus(); }, 0);
      };
      var showSel = function () {
        if (linking) return;
        var s = canPin && !pickRef.current ? selInfo() : null, w = !pickRef.current && richHost(); if (!s && !w) { sBar.style.display = 'none'; return; }
        var ann = annGet(); sBar.innerHTML = '';
        if (w) {
          btn(sBar, 'B', 'Bold (Ctrl+B)', function () { fmt('bold'); }).style.fontWeight = '800'; btn(sBar, 'I', 'Italic (Ctrl+I)', function () { fmt('italic'); }).style.fontStyle = 'italic'; btn(sBar, 'U', 'Underline (Ctrl+U)', function () { fmt('underline'); }).style.textDecoration = 'underline';
          btn(sBar, 'Link', 'Add or change a link', linkUi); btn(sBar, 'Clear', 'Clear formatting and links', function () { fmt('removeFormat'); fmt('unlink'); });
        }
        if (!s) { var rg0 = W.getSelection().getRangeAt(0).getBoundingClientRect(), wb0 = r.wrap.getBoundingClientRect(); sBar.style.display = ''; sBar.style.left = Math.max(0, rg0.left - wb0.left) + 'px'; sBar.style.top = Math.max(0, rg0.top - wb0.top - 34) + 'px'; return; }
        if (w) { var sp = d.createElement('span'); sp.className = 'lbl'; sp.textContent = '|'; sBar.appendChild(sp); }
        btn(sBar, '+ Callout on this text', 'Add a callout on the selected words', function () { var a = annGet(); a.push([s.code, s.words.length > 40 ? s.words.slice(0, 40) + '…' : s.words]); W.getSelection().removeAllRanges(); annSet(a, a.length - 1); });
        if (ann.length) { var lb = d.createElement('span'); lb.className = 'lbl'; lb.textContent = 'Move'; sBar.appendChild(lb); ann.forEach(function (x, i) { btn(sBar, String(i + 1), 'Move callout ' + (i + 1) + ' to the selected words', function () { var a = annGet(); a[i][0] = s.code; W.getSelection().removeAllRanges(); annSet(a); }); }); }
        sBar.style.display = ''; sBar.style.left = Math.max(0, s.l) + 'px'; sBar.style.top = Math.max(0, s.t - 34) + 'px';
      };
      // the toolbars stay up for half a second after the mouse leaves an entry, so it can reach them
      var hideT = null, last = { it: null, li: null };
      var move = function (e) {
        if (drag) return;
        if (e.target.closest && e.target.closest('.ci-tb')) { clearTimeout(hideT); return; }
        if (pickRef.current) { showIt(null); showB(null); return; }
        var it = e.target.closest && e.target.closest('.rd-page .rd-it'), li = e.target.closest && e.target.closest('.rd-page li[data-b]');
        last = { it: it, li: li };
        if (it && it !== hot.it) showIt(it);
        if (li && li !== hot.b) showB(li);
        if ((!it && hot.it) || (!li && hot.b)) { clearTimeout(hideT); hideT = setTimeout(function () { if (!last.it) showIt(null); if (!last.li) showB(null); }, 500); }
        else if (it || li) clearTimeout(hideT);
      };
      var leave = function (e) { if (!e.relatedTarget) { clearTimeout(hideT); hideT = setTimeout(function () { showIt(null); showB(null); }, 500); } };
      // clicks: callout numbers and ×, bullet-strength chips, sections (Layout tab)
      var click = function (e) {
        var t = e.target;
        var rm = t.closest && t.closest('[data-rm]'); if (rm) { e.preventDefault(); var a = annGet(); a.splice(+rm.dataset.rm, 1); annSet(a); return; }
        var re = t.closest && t.closest('.rg-ann .pin'); if (re) { e.preventDefault(); pk[1]({ move: +re.dataset.re }); return; }
        var chip = t.closest && t.closest('.obb .chip'); if (chip && +chip.dataset.k !== exK) { xs[1](+chip.dataset.k); return; }
        if (t.closest && t.closest('.ci-tb')) return;
        var sec = t.closest && t.closest('.rd-page .rd-sec'); if (sec) ls[1](sec.dataset.sec);
      };
      var up = function () { setTimeout(showSel, 0); };
      // dragging a pin anywhere in a lit section
      var drag = null;
      var down = function (e) {
        var pin = e.target.closest && e.target.closest('.rd-page .pin'); if (!pin || pickRef.current || e.button) return;
        e.preventDefault(); drag = { i: +pin.dataset.ai, x: e.clientX, y: e.clientY, g: null };
      };
      var dmove = function (e) {
        if (!drag) return;
        if (!drag.g) { if (Math.abs(e.clientX - drag.x) + Math.abs(e.clientY - drag.y) < 4) return; drag.g = d.createElement('span'); drag.g.className = 'pin ci-ghost'; drag.g.textContent = drag.i + 1; r.ly.appendChild(drag.g); }
        var wb = r.wrap.getBoundingClientRect(); drag.g.style.left = (e.clientX - wb.left) + 'px'; drag.g.style.top = (e.clientY - wb.top) + 'px';
      };
      var dup = function (e) {
        if (!drag) return; var g = drag.g, i = drag.i; drag = null; if (!g) return; g.remove();
        var at = d.elementFromPoint(e.clientX, e.clientY), sec = at && at.closest('.rd-sec');
        if (!lit(sec)) return;
        var b = sec.getBoundingClientRect(), a = annGet(); if (!a[i]) return;
        a[i][0] = '@' + sec.dataset.sec + ':' + ((e.clientX - b.left) / b.width * 100).toFixed(1) + ':' + ((e.clientY - b.top) / b.height * 100).toFixed(1); annSet(a);
      };
      d.addEventListener('mousemove', move); d.addEventListener('mouseout', leave); d.addEventListener('click', click); d.addEventListener('mouseup', up); d.addEventListener('keyup', up);
      d.addEventListener('pointerdown', down, true); d.addEventListener('pointermove', dmove); d.addEventListener('pointerup', dup);
      return function () {
        d.removeEventListener('mousemove', move); d.removeEventListener('mouseout', leave); d.removeEventListener('click', click); d.removeEventListener('mouseup', up); d.removeEventListener('keyup', up);
        d.removeEventListener('pointerdown', down, true); d.removeEventListener('pointermove', dmove); d.removeEventListener('pointerup', dup);
        [itBar, bBar, sBar].forEach(function (b) { b.remove(); }); if (hot.it) hot.it.classList.remove('ci-it-hl');
      };
    }, [ready, redraws, prog, si, exK, JSON.stringify(D.current.l)]);

    // ---- picking a spot: a tagged part, or any point in a lit section ----
    useEffect(function () {
      var r = R.current; if (!ready) return;
      var d = r.d; r.wrap.classList.toggle('pick', !!pick); if (!pick) return;
      var tag = d.createElement('div'); tag.className = 'ci-tag'; tag.style.display = 'none'; r.ly.appendChild(tag);
      var spot = function (e) {
        var sec = e.target.closest && e.target.closest('.rd-sec'); if (!sec || !r.page.contains(sec) || !sec.classList.contains('on')) return null;
        var part = e.altKey ? null : e.target.closest('[data-k]'); if (part && !sec.contains(part)) part = null;
        if (part) return { code: part.dataset.k, name: partName[sec.dataset.sec + '|' + part.dataset.k] || part.dataset.k, el: part };
        var b = sec.getBoundingClientRect();
        return { code: '@' + sec.dataset.sec + ':' + ((e.clientX - b.left) / b.width * 100).toFixed(1) + ':' + ((e.clientY - b.top) / b.height * 100).toFixed(1), name: 'this spot', el: null };
      };
      var mv = function (e) {
        var s = spot(e); if (!s) { tag.style.display = 'none'; return; }
        var wb = r.wrap.getBoundingClientRect();
        tag.textContent = (pick.move != null ? 'Point callout ' + (pick.move + 1) + ' at ' : 'Add a callout to ') + (s.el ? s.name + ' (Alt-click: this exact spot)' : 'this spot');
        tag.style.display = ''; tag.style.left = (e.clientX - wb.left + 12) + 'px'; tag.style.top = (e.clientY - wb.top - 28) + 'px';
      };
      var dn = function (e) { if (e.target.closest && e.target.closest('.rd-page')) e.preventDefault(); };
      var ck = function (e) {
        if (!(e.target.closest && e.target.closest('.rd-page'))) return;
        e.preventDefault(); e.stopPropagation();
        var s = spot(e); if (!s) return;
        var a = annGet();
        if (pick.move != null) { a[pick.move][0] = s.code; pk[1](null); annSet(a); return; }
        // in reading order: before the first callout whose mark comes later on the page
        var at = a.length, here = s.el || e.target;
        for (var i = 0; i < a.length; i++) { var m = (R.current.marks || [])[i] || []; if (m[0] && (here.compareDocumentPosition(m[0]) & 4)) { at = i; break; } }
        a.splice(at, 0, [s.code, s.el ? s.name : 'Callout']); pk[1](null); annSet(a, at);
      };
      d.addEventListener('mousemove', mv); d.addEventListener('mousedown', dn, true); d.addEventListener('click', ck, true);
      return function () { tag.remove(); d.removeEventListener('mousemove', mv); d.removeEventListener('mousedown', dn, true); d.removeEventListener('click', ck, true); };
    }, [pick, ready, redraws, si, prog]);

    // Layout tab: hovering a row outlines its section
    useEffect(function () {
      var r = R.current; if (!ready) return;
      Array.prototype.forEach.call(r.page.querySelectorAll('.rd-sec'), function (x) { x.classList.toggle('ci-pv-hl', tab !== 'steps' && x.dataset.sec === (hov || sel)); });
    }, [hov, sel, tab, ready, redraws, prog, si, JSON.stringify(D.current.l)]);
    useEffect(function () { var row = tab === 'layout' && sel && document.querySelector('.ci-rl-modal .ci-rl-row[data-sec="' + sel + '"]'); if (row) row.scrollIntoView({ block: 'nearest' }); }, [sel, tab]);

    // ---- closing ----
    var askClose = function () { if (pickRef.current) { pk[1](null); return; } if (JSON.stringify(D.current) !== init.current) cs[1](true); else p.onClose(); };
    useEffect(function () {
      var k = function (e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); if (asking) cs[1](false); else askClose(); } };
      document.addEventListener('keydown', k, true); return function () { document.removeEventListener('keydown', k, true); };
    }, [asking]);

    // ---- side panel ----
    var setSteps = function (list, to) { D.current.steps = list; bumpEdit(); if (to != null) ss[1](to); redraw(); };
    var moveStep = function (i, to) { var a = steps.slice(); a.splice(to, 0, a.splice(i, 1)[0]); setSteps(a, si === i ? to : si === to ? i : si); };
    var setSecs = function (k, on) {
      var list = META.resumeSections().map(function (x) { return x[0]; }), a = secs.filter(function (x) { return x !== k && x !== 'all'; });
      if (on) a.push(k); a.sort(function (x, y) { return list.indexOf(x) - list.indexOf(y); }); stepSet(['secs'], a); bumpEdit(); redraw();
    };
    var ex = exGet(), annN = Array.isArray(step.ann) ? step.ann.length : 0;
    var stepsTab = el('div', { className: 'ci-rg-tab' },
      el('p', { className: 'ci-pf-d' }, 'Click any text in the preview to change it: the guide’s heading, the step, and the example. Hover an entry in the example to add, move or remove entries and bullets.'),
      el('ol', { className: 'ci-rl-list ci-rg-steps' }, steps.map(function (x, i) {
        return el('li', { key: i + ':' + steps.length, className: 'ci-rl-row ci-rg-step' + (i === si ? ' sel' : ''), onClick: function () { ss[1](i); pk[1](null); } },
          el('span', { className: 'ci-rg-n' }, i ? i : '·'),
          el(EditableText, { value: deent(strip(String(x.n || '')).replace(/<[^>]+>/g, '')), passClick: true, label: 'Step ' + (i + 1) + ' name', className: 'ci-rl-name', onChange: function (v) { D.current.steps = D.current.steps.slice(); D.current.steps[i] = Object.assign({}, D.current.steps[i], { n: v }); bumpEdit(); } }),
          el(C.Button, { icon: 'arrow-up-alt2', size: 'small', label: 'Move step ' + (i + 1) + ' up', disabled: i === 0, onClick: function (e) { e.stopPropagation(); moveStep(i, i - 1); } }),
          el(C.Button, { icon: 'arrow-down-alt2', size: 'small', label: 'Move step ' + (i + 1) + ' down', disabled: i === steps.length - 1, onClick: function (e) { e.stopPropagation(); moveStep(i, i + 1); } }),
          el(C.Button, { icon: 'trash', size: 'small', label: 'Remove step ' + (i + 1), disabled: steps.length < 2, onClick: function (e) { e.stopPropagation(); var a = steps.slice(); a.splice(i, 1); setSteps(a, Math.max(0, Math.min(a.length - 1, si > i ? si - 1 : si))); } }));
      })),
      el(C.Button, { variant: 'secondary', icon: 'plus', onClick: function () { var a = steps.slice(); a.splice(si + 1, 0, clone(NEW_STEP)); setSteps(a, si + 1); } }, 'Add a step after this one'),
      el('h3', { className: 'ci-rl-h' }, 'This step shows'),
      step.focus ? el('p', { className: 'ci-pf-d' }, 'This step rewrites the first Experience bullet as the reader picks a strength (click OK, Better or Best in the step to edit each), so it always needs Experience.') : null,
      el(C.CheckboxControl, { label: 'The whole resume (no callouts)', checked: secs[0] === 'all', onChange: function (v) { stepSet(['secs'], v ? ['all'] : []); bumpEdit(); redraw(); }, __nextHasNoMarginBottom: true }),
      secs[0] === 'all' ? null : el('div', { className: 'ci-rl-secs' }, META.resumeSections().map(function (x) { return el(C.CheckboxControl, { key: x[0], label: x[1], checked: secs.indexOf(x[0]) > -1, onChange: function (v) { setSecs(x[0], v); }, __nextHasNoMarginBottom: true }); })),
      el('h3', { className: 'ci-rl-h' }, 'Callouts (' + annN + ')'),
      whole ? el('p', { className: 'ci-pf-d' }, 'Tick the sections this step shows to give it callouts.') : [
        el('p', { key: 'h', className: 'ci-pf-d' }, 'Add one with the button, then click a part or any spot in the lit sections (Alt-click puts it on the exact spot, even over a part); or select words in the example and choose “Callout on this text”. Drag a numbered pin to move it anywhere. In the step, click a callout’s label to change it, its number to point it somewhere else, or × to remove it.'),
        pick ? el(C.Notice, { key: 'p', status: 'info', isDismissible: false, className: 'ci-rl-pick' }, el('p', null, pick.move != null ? 'Click where callout ' + (pick.move + 1) + ' should point: a part, or any spot in the lit sections.' : 'Click a part, or any spot in the lit sections.'), el(C.Button, { variant: 'secondary', size: 'small', onClick: function () { pk[1](null); } }, 'Cancel'))
          : el(C.Button, { key: 'a', variant: 'secondary', icon: 'plus', onClick: function () { pk[1]({}); } }, 'Add a callout')
      ]);
    var layoutTab = el('div', { className: 'ci-rg-tab' },
      el('p', { className: 'ci-pf-d' }, 'Click a section in the preview to find it in the list.'),
      el(ResumeLayoutPanel, { all: D.current.l, prog: prog, label: strip(String(ex.label || '')), onChange: function (nl) { D.current.l = nl; bumpEdit(); }, hover: hs[1], sel: sel }));
    // ---- Section tab: everything in the selected section, as fields ----
    var softT = useRef(null), soft = function () { clearTimeout(softT.current); softT.current = setTimeout(redraw, 250); };
    var SEC_LIST = { experience: 'jobs', projects: 'projs', publications: 'pubs', research: 'ress', awards: 'awards', involvement: 'invs', skills: 'skills', education: 'edu' };
    var SEC_FIELDS = { jobs: [['role', 'Job title'], ['co', 'Company'], ['dates', 'Dates']], projs: [['name', 'Project'], ['sponsor', 'Sponsor or course'], ['date', 'Date']], pubs: [[null, 'Entry']],
      ress: [['name', 'Title'], ['link', 'Link'], ['year', 'Year']], awards: [[0, 'Given by'], [1, 'Award'], [2, 'Year']], invs: [['role', 'Role'], ['org', 'Organization'], ['dates', 'Dates']],
      skills: [[0, 'Group'], [1, 'Skills (separate with commas)']], edu: [['uni', 'School'], ['deg', 'Degree'], ['dates', 'Dates'], ['gpa', 'GPA line (empty hides it)'], ['courses', 'Courses line (empty hides it)']] };
    var HEAD_KEY = { experience: 'Experience', projects: 'Projects', research: 'Research', awards: 'Awards', involvement: 'Involvement', skills: 'Skills', education: 'Education' };
    var HEADER_KEYS = [['Name', 'Name'], ['Website', 'Website'], ['Phone', 'Phone'], ['Email', 'Email'], ['LinkedIn', 'LinkedIn']];
    var exEdit = function (fn, now) { var e = exGet(); fn(e); exSet(e); bumpEdit(); if (now) redraw(); else soft(); };
    var tEdit = function (k, v) { tSet(k, null, v); bumpEdit(); soft(); };
    var sectionTab = function () {
      var sec = sel || 'experience', e = exGet(), list = SEC_LIST[sec], items = list ? (e[list] || []) : [], nm = RS_LIST_NAMES[list] || 'entry', NM = nm[0].toUpperCase() + nm.slice(1);
      var L = META.resumeLayout(prog, D.current.l), lay = function (k, on) { var n = { order: L.order.slice(1), hidden: L.hidden, side: L.side, cols: L.cols, spacing: L.spacing, scale: L.scale }; n[k] = n[k].filter(function (x) { return x !== sec; }); if (on) n[k].push(sec); var all = Object.assign({}, D.current.l); all[prog] = n; D.current.l = all; bumpEdit(); };
      var getF = function (it, f) { return f == null ? it : it[f]; }, setF = function (n, f, v) { exEdit(function (x) { if (f == null) x[list][n] = v; else { x[list][n] = Array.isArray(x[list][n]) ? x[list][n].slice() : Object.assign({}, x[list][n]); x[list][n][f] = v; } }); };
      var mv = function (n, to) { exEdit(function (x) { x[list].splice(to, 0, x[list].splice(n, 1)[0]); }, true); };
      return el('div', { className: 'ci-rg-tab ci-sx' },
        el(C.SelectControl, { label: 'Section', value: sec, options: META.resumeSections().map(function (x) { return { label: x[1], value: x[0] }; }), onChange: function (v) { ls[1](v); }, __nextHasNoMarginBottom: true }),
        el('p', { className: 'ci-pf-d' }, 'Or click a section in the preview. Everything here is also editable on the preview itself.'),
        sec === 'header' ? null : el('div', { className: 'ci-rl-opts ci-sx-opts' },
          el(C.CheckboxControl, { label: 'Show in this example', checked: L.hidden.indexOf(sec) < 0, onChange: function (v) { lay('hidden', !v); }, __nextHasNoMarginBottom: true }),
          L.cols === 2 ? el(C.CheckboxControl, { label: 'Side column', checked: L.side.indexOf(sec) > -1, onChange: function (v) { lay('side', v); }, __nextHasNoMarginBottom: true }) : null),
        sec === 'header' ? HEADER_KEYS.map(function (x) { var k = 'Resume guide|Example resume › ' + x[0]; return el(RichText, { key: prog + k, label: x[1] + ' (both examples)', value: tGet(k), onChange: function (v) { tEdit(k, v); } }); })
          : sec === 'publications' ? el(RichText, { key: prog + 'pubT', label: 'Heading (this example)', value: e.pubT, onChange: function (v) { exEdit(function (x) { x.pubT = v; }); } })
          : el(RichText, { key: prog + sec + 'h', label: 'Heading (both examples)', value: tGet('Resume guide|Example resume › ' + HEAD_KEY[sec] + ' heading'), onChange: function (v) { tEdit('Resume guide|Example resume › ' + HEAD_KEY[sec] + ' heading', v); } }),
        list ? items.map(function (it, n) {
          return el('div', { key: prog + list + n + ':' + items.length, className: 'ci-sx-card' },
            el('div', { className: 'ci-sx-h' }, el('b', null, NM + ' ' + (n + 1)),
              el(C.Button, { icon: 'arrow-up-alt2', size: 'small', label: 'Move ' + nm + ' ' + (n + 1) + ' up', disabled: n === 0, onClick: function () { mv(n, n - 1); } }),
              el(C.Button, { icon: 'arrow-down-alt2', size: 'small', label: 'Move ' + nm + ' ' + (n + 1) + ' down', disabled: n === items.length - 1, onClick: function () { mv(n, n + 1); } }),
              el(C.Button, { icon: 'trash', size: 'small', label: 'Remove ' + nm + ' ' + (n + 1), disabled: items.length < 2, onClick: function () { exEdit(function (x) { x[list].splice(n, 1); }, true); } })),
            SEC_FIELDS[list].map(function (f) { return el(RichText, { key: String(f[0]), label: f[1], value: getF(it, f[0]) || '', onChange: function (v) { setF(n, f[0], v); } }); }),
            it && Array.isArray(it.b) ? el('div', { className: 'ci-sx-bl' }, el('span', { className: 'ci-rt-l' }, 'Bullets'),
              it.b.map(function (bt, j) {
                return el('div', { key: j + ':' + it.b.length, className: 'ci-sx-b' },
                  el(RichText, { value: bt, label: 'Bullet ' + (j + 1), onChange: function (v) { exEdit(function (x) { x[list][n] = Object.assign({}, x[list][n]); x[list][n].b = x[list][n].b.slice(); x[list][n].b[j] = v; }); } }),
                  el(C.Button, { icon: 'no-alt', size: 'small', label: 'Remove bullet ' + (j + 1), disabled: it.b.length < 2, onClick: function () { exEdit(function (x) { x[list][n] = Object.assign({}, x[list][n]); x[list][n].b = x[list][n].b.slice(); x[list][n].b.splice(j, 1); }, true); } }));
              }),
              el(C.Button, { variant: 'link', onClick: function () { exEdit(function (x) { x[list][n] = Object.assign({}, x[list][n]); x[list][n].b = x[list][n].b.concat(['New bullet']); }, true); } }, '+ Add a bullet')) : null);
        }) : null,
        list ? el(C.Button, { variant: 'secondary', icon: 'plus', onClick: function () { exEdit(function (x) { x[list] = (x[list] || []).concat([clone(RS_TPL[list])]); }, true); } }, 'Add a ' + nm) : null,
        sec === 'education' ? el(RichText, { key: prog + 'cert', label: 'Certification line (empty hides it)', value: e.cert || '', onChange: function (v) { exEdit(function (x) { x.cert = v; }); } }) : null);
    };
    var progLabel = function (k) { var x = p.progs.filter(function (y) { return y[0] === k; })[0]; return strip(x ? x[1] : k); };
    return el(C.Modal, { title: 'Resume guide', isFullScreen: true, isDismissible: false, shouldCloseOnEsc: false, shouldCloseOnClickOutside: false, onRequestClose: function () {}, className: 'ci-rl-modal',
        headerActions: el(C.Button, { icon: 'no-alt', label: 'Close', onClick: askClose }) },
      el('div', { className: 'ci-rl-win' },
        el('div', { className: 'ci-rl-pv' }, el('iframe', { ref: frame, title: 'Resume guide preview. Click any text to edit it.', className: 'ci-rl-frame' })),
        el('div', { className: 'ci-rl-side' },
          el('div', { className: 'ci-rl-ex', role: 'group', 'aria-label': 'Example' }, p.progs.map(function (x) {
            return el(C.Button, { key: x[0], variant: x[0] === prog ? 'primary' : 'secondary', 'aria-pressed': x[0] === prog, onClick: function () { ps[1](x[0]); ls[1](null); pk[1](null); } }, x[0] === prog ? strip(String(ex.label || '')) || progLabel(x[0]) : progLabel(x[0]));
          })),
          el('p', { className: 'ci-pf-d ci-rg-names' }, 'This example is called ', el(EditableText, { key: prog + 'l', value: deent(strip(String(ex.label || ''))), label: 'Example name', onChange: function (v) { var e = exGet(); e.label = v; exSet(e); bumpEdit(); } }),
            ' (on phones: ', el(EditableText, { key: prog + 's', value: deent(strip(String(ex.short || ''))), label: 'Short name', onChange: function (v) { var e = exGet(); e.short = v; exSet(e); bumpEdit(); } }), ').'),
          el('div', { className: 'ci-rg-tabs', role: 'tablist' }, [['steps', 'Steps and callouts'], ['section', 'Section'], ['layout', 'Layout']].map(function (x) {
            return el('button', { key: x[0], type: 'button', role: 'tab', 'aria-selected': tab === x[0], className: 'ci-rg-tabb' + (tab === x[0] ? ' on' : ''), onClick: function () { tb[1](x[0]); } }, x[1]);
          })),
          tab === 'steps' ? stepsTab : tab === 'section' ? sectionTab() : layoutTab,
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'tertiary', onClick: askClose }, 'Cancel'),
            el(C.Button, { variant: 'primary', onClick: function () { p.onDone(D.current); } }, changed ? 'Done' : 'Close')))),
      asking ? el('div', { className: 'ci-rg-ask', role: 'alertdialog', 'aria-modal': 'true', 'aria-label': 'Discard changes' },
        el('div', { className: 'ci-rg-askc' },
          el('p', null, el('b', null, 'Discard your changes to the resume guide?')),
          el('p', null, 'Nothing you changed in this window has been applied yet.'),
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'secondary', onClick: function () { cs[1](false); }, __next40pxDefaultSize: true }, 'Keep editing'),
            el(C.Button, { variant: 'primary', isDestructive: true, onClick: p.onClose, __next40pxDefaultSize: true }, 'Discard')))) : null);
  }

  /* ---------- Guide steps ---------- */
  var STEP_LABELS = { _: { hide: ['k', 'secs', 'done', 'focus', 'obb', 'process'], n: 'Step name (in the step list)', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight on the example (code)', 'Label'] } };
  function StepEdit(p) {
    var a = p.attributes, step = a.step || {}, ref = useRef(), self = useRef(null);
    var info = data.useSelect(function (select) {
      var be = select('core/block-editor'), parent = be.getBlockRootClientId(p.clientId), order = be.getBlockOrder(parent);
      var steps = order.map(function (id) { return be.getBlock(id); }), i = order.indexOf(p.clientId), total = 0, idx = 0;
      var proc = (META.processSteps('id') || []).length;
      steps.forEach(function (b, k) { var n = b && b.attributes.step && b.attributes.step.process ? proc : 1; if (k < i) idx += n; total += n; });
      return { i: idx, total: total, root: parent };
    }, [p.clientId]);
    var resume = (a.kind || 'resume') === 'resume';
    if (step.process) {
      return el('div', BE.useBlockProps({ className: 'ci-step-proc' }),
        el('b', null, 'The design type’s own process steps go here'),
        el('p', null, 'Each design type has its own (Product Design: ' + META.processSteps('id').map(strip).join(', ') + '). Edit them in the Portfolio guide section’s side panel, under that type’s example.'));
    }
    var out = useMemo(function () { return lib({}, { mark: !resume }).step(a.kind || 'resume', step, info.i, info.total, '', 'web'); }, [JSON.stringify(step), info.i, info.total, a.kind]);
    var stepNow = useRef(step); stepNow.current = a.step || {}; // the newest step, as in SectionEdit (1.17.4)
    var onEdit = function (en, val) { if (en.k !== '@step') return; var ns = setIn(stepNow.current, en.path, val); stepNow.current = ns; self.current = JSON.stringify(ns); p.setAttributes({ step: ns }); };
    var skip = self.current === JSON.stringify(step);
    // the side panel is drawn in a slot after this block, so fill it once its box exists
    var pn = useState(null), pbox = pn[0], pref = function (n) { if (n && n !== pbox) pn[1](n); };
    var k3 = useKey(out.html, skip);
    useLive(ref, out.html, out.log, { step: step, only: '@step' }, onEdit, [k3]);
    useEffect(function () {
      var box = pbox; if (resume || !box || box.contains(box.ownerDocument.activeElement)) return;
      // a list button keeps the focus in the box, so its redraw builds the fields again here, from the list as it now is
      var build = function (src) {
        box.innerHTML = ''; var v = clone(src);
        box.appendChild(window.CIFields.editor(v, STEP_LABELS._, true, function (nv) { p.setAttributes({ step: clone(nv) }); }, function () { p.setAttributes({ step: clone(v) }); build(v); }, null, 'step'));
      };
      build(step);
    }, [JSON.stringify(step), pbox]);
    if (resume) return el('div', BE.useBlockProps({ className: 'rg-step ci-step' }),
      el(BE.InspectorControls, null, el(C.PanelBody, { title: 'Step', initialOpen: true }, el('p', { className: 'ci-pf-d' }, 'Resume guide steps are edited in the resume guide window, beside the example they point at.'),
        el(C.Button, { variant: 'primary', onClick: function () { window.dispatchEvent(new CustomEvent('ci-rg-open', { detail: { root: info.root, i: info.i } })); } }, 'Edit this step'))),
      el('div', { ref: ref }));
    return el('div', BE.useBlockProps({ className: 'rg-step ci-step' }),
      el(BE.InspectorControls, null, el(C.PanelBody, { title: 'Step', initialOpen: true }, el('p', { className: 'ci-pf-d' }, 'Click the heading or paragraphs to edit them. {label}-style words fill in from the example, and [web: …] / [pdf: …] show only for that format.'), el('div', { ref: pref, className: 'ci-pf-list' }))),
      el('div', { ref: ref }));
  }

  /* Pages have no excerpt to edit (1.46.0): the Search snippet is what search results show, and a page's intro is part
     of its heading, so WordPress's Excerpt box is hidden on every page. */
  data.subscribe(function () {
    var ed = data.select('core/editor'), d = data.dispatch('core/editor');
    if (!ed || !ed.isEditorPanelRemoved || !d.removeEditorPanel || ed.isEditorPanelRemoved('post-excerpt')) return;
    if (ed.getCurrentPostType() === 'page') d.removeEditorPanel('post-excerpt');
  });

  /* Find wording (1.19.0): search every section on the page by label or words, and jump to the one that has it. */
  (function () {
    var PDSP = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    if (!wp.plugins || !PDSP) return;
    wp.plugins.registerPlugin('ci-find-wording', {
      render: function () {
        var qs = useState(''), q = qs[0].trim().toLowerCase();
        var blocks = data.useSelect(function (select) { return select('core/block-editor').getBlocks().filter(function (b) { return b.name === 'ci/section'; }); }, []);
        if (!blocks.length) return null;
        var hits = [];
        if (q.length > 1) blocks.forEach(function (b) {
          var t = b.attributes.t || {}, title = secTitle(b.attributes.s);
          if (title.toLowerCase().indexOf(q) > -1) hits.push({ id: b.clientId, sec: title, f: '' });
          keysFor(b.attributes.s).forEach(function (f) {
            var v = Object.prototype.hasOwnProperty.call(t, f.k) ? t[f.k] : f.d;
            if (fieldText(f, v).indexOf(q) > -1) hits.push({ id: b.clientId, sec: title, f: f.k.slice(f.k.indexOf('|') + 1) });
          });
        });
        return el(PDSP, { name: 'ci-find-wording', title: 'Find wording' },
          el(C.TextControl, { type: 'search', label: 'Words or a field name', value: qs[0], onChange: qs[1], __nextHasNoMarginBottom: true }),
          q.length > 1 ? (hits.length ? el('ul', { className: 'ci-find-list' }, hits.slice(0, 40).map(function (h, i) {
            return el('li', { key: i }, el(C.Button, { variant: 'link', onClick: function () { data.dispatch('core/block-editor').selectBlock(h.id); var n = document.querySelector('[data-block="' + h.id + '"]') || (document.querySelector('iframe[name="editor-canvas"]') && document.querySelector('iframe[name="editor-canvas"]').contentDocument.querySelector('[data-block="' + h.id + '"]')); if (n) n.scrollIntoView({ block: 'center', behavior: 'smooth' }); } }, h.sec), h.f ? el('span', { className: 'ci-pf-d' }, ' › ' + h.f) : null);
          })) : el('p', { className: 'ci-pf-d' }, 'Nothing on this page matches. The header and footer are edited in Appearance › Editor; message wording is in Site Content › Site messages.')) : el('p', { className: 'ci-pf-d' }, 'Finds the section that holds some wording, then opens it so you can edit it there or in its Wording panel.'));
      }
    });
  })();

  /* Search snippet (1.19.0): what search results and link previews show, on every page. Since 1.46.0 nothing stands in
     for it, and a page can't be published without one (inc/snippet.php). */
  (function () {
    var PDSP = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    if (!wp.plugins || !PDSP) return;
    wp.plugins.registerPlugin('ci-snippet', {
      render: function () {
        var info = data.useSelect(function (select) {
          var ed = select('core/editor');
          return {
            page: ed.getCurrentPostType() === 'page',
            v: ((ed.getEditedPostAttribute('meta') || {})._ci_snippet) || ''
          };
        }, []);
        if (!info.page) return null;
        return el(PDSP, { name: 'ci-snippet', title: 'Search snippet' },
          el(C.TextareaControl, {
            label: 'Shown in search results and link previews', value: info.v, rows: 3, __nextHasNoMarginBottom: true,
            help: info.v.trim() ? (info.v.length > 160 ? 'Search engines show about 160 characters; this is ' + info.v.length + '.' : 'Search engines show about 160 characters.') : 'A page needs a search snippet to be published.',
            onChange: function (v) { data.dispatch('core/editor').editPost({ meta: { _ci_snippet: v } }); }
          }));
      }
    });
  })();

  /* After a page made of sections is saved (and published), take its snapshot (inc/snapshot.php): the published page opens
     in a hidden frame, draws itself as a visitor would see it, and stores that HTML so the server can print it. */
  var snapWasSaving = false, snapFrame = null;
  data.subscribe(function () {
    var ed = data.select('core/editor'); if (!ed || !ED.snapNonce) return;
    var saving = ed.isSavingPost() && !ed.isAutosavingPost();
    if (snapWasSaving && !saving && ed.didPostSaveRequestSucceed() && ed.getCurrentPostType() === 'page' && ed.getEditedPostAttribute('status') === 'publish' && (ED.snapSkip || []).indexOf(ed.getCurrentPostId()) < 0) {
      var be = data.select('core/block-editor'), url = ed.getPermalink();
      if (url && be && be.getBlocks().some(function (b) { return b.name === 'ci/section' || b.name === 'ci/view'; })) {
        if (snapFrame) snapFrame.remove();
        var f = snapFrame = document.createElement('iframe');
        f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1;
        f.style.cssText = 'position:absolute;left:-9999px;top:0;width:1280px;height:900px;border:0';
        var done = function () { window.removeEventListener('message', onMsg); if (f.parentNode) f.remove(); if (snapFrame === f) snapFrame = null; };
        var onMsg = function (e) { if (e.origin === location.origin && e.data && e.data.ciSnapshot) done(); };
        window.addEventListener('message', onMsg);
        setTimeout(done, 30000);
        f.src = url + (url.indexOf('?') > -1 ? '&' : '?') + 'ci_snapshot=' + encodeURIComponent(ED.snapNonce);
        document.body.appendChild(f);
      }
    }
    snapWasSaving = saving;
  });

  /* ---------- Register ---------- */
  reg('ci/section', {
    apiVersion: 3, title: 'Careers & Industry section', category: 'careers-industry', icon: 'layout',
    description: 'A section of the site, drawn with the site’s design. Click its text to edit it.',
    attributes: { s: { type: 'string', default: 'any.text' }, t: { type: 'object', default: {} }, l: { type: 'object', default: {} }, h: { type: 'boolean', default: false }, num: { type: 'string', default: '' }, c: { type: 'boolean', default: false } },
    supports: { html: false, reusable: false, customClassName: false, className: false },
    // 1.31.0: the inserter offers features only (a section's live part); whole sections come as patterns, in blocks.
    // A whole section already on a page still shows and edits as before (its variation is kept, out of the inserter).
    variations: META.sections.map(function (x) {
      return { name: x.id, title: secTitle(x.id), description: x.page === 'any' ? 'Eyebrow, heading, text and an optional button.' : 'From the ' + (PAGE_NAMES[x.page] || x.page) + ' page.', attributes: { s: x.id }, isActive: function (a, v) { return a.s === v.s && !a.c; }, scope: [], keywords: [x.page, PAGE_NAMES[x.page] || ''] };
    }).concat((ED.features || []).map(function (f, i) {
      return { name: 'feature-' + f[0], title: f[1], description: f[2] + ' Put its heading and text around it as blocks, or start from its section pattern.', attributes: { s: f[0], c: true }, isActive: function (a, v) { return a.s === v.s && !!a.c; }, scope: ['inserter'], isDefault: i === 0, keywords: ['feature', 'live', f[0].split('.')[0], PAGE_NAMES[f[0].split('.')[0]] || ''] };
    })),
    __experimentalLabel: function (a) { var f = a.c && (ED.features || []).filter(function (x) { return x[0] === a.s; })[0]; return f ? f[1] : secTitle(a.s); },
    edit: SectionEdit,
    save: function () { return el(BE.InnerBlocks.Content); }
  });
  reg('ci/guide-step', {
    apiVersion: 3, title: 'Guide step', category: 'careers-industry', icon: 'list-view', parent: ['ci/section'],
    attributes: { kind: { type: 'string', default: 'resume' }, step: { type: 'object', default: { n: 'New step', h: 'A new <i>step</i>', body: ['<p>Write this step’s advice here.</p>'], secs: [] } } },
    supports: { html: false, reusable: false, className: false, customClassName: false },
    __experimentalLabel: function (a) { return a.step && a.step.process ? 'Design type’s process steps' : 'Step: ' + strip(String((a.step && a.step.n) || '')).replace(/<[^>]+>/g, ''); },
    edit: StepEdit,
    save: function () { return null; }
  });

  /* Old single-block pages still work; offer to switch them to sections. */
  reg('ci/view', {
    apiVersion: 3, title: 'Careers & Industry page (old format)', category: 'careers-industry', icon: 'layout', supports: { inserter: false, html: false },
    attributes: { view: { type: 'string', default: 'home' } },
    edit: function (p) {
      return el('div', BE.useBlockProps({ className: 'ci-ed-card' }), el('span', { className: 'k' }, 'Old format'), el('h3', null, PAGE_NAMES[p.attributes.view] || p.attributes.view),
        el('p', null, 'This page is drawn as one piece. Switch it to sections to edit its text here.'),
        el(C.Button, { variant: 'primary', onClick: function () {
          var blocks = META.sections.filter(function (x) { return x.page === p.attributes.view && !x.extra; }).map(function (x) {
            var inner = GUIDES[x.id] ? (META.defaults[GUIDES[x.id]] || []).map(function (stp) { return wp.blocks.createBlock('ci/guide-step', { kind: GUIDES[x.id], step: stp }); }) : [];
            return wp.blocks.createBlock('ci/section', { s: x.id, t: {} }, inner);
          });
          data.dispatch('core/block-editor').replaceBlocks(p.clientId, blocks);
        } }, 'Switch to sections'));
    },
    save: function () { return null; }
  });
  // (the site header and footer blocks are registered in block-options.js, with their settings)
  reg('ci/page', {
    apiVersion: 3, title: 'Page content', category: 'careers-industry', icon: 'media-document', supports: { inserter: false, html: false },
    edit: function () { return el('div', BE.useBlockProps({ className: 'ci-ed-card' }), el('span', { className: 'k' }, 'Theme'), el('h3', null, 'Page content'), el('p', null, 'Each page’s sections appear here.')); },
    save: function () { return null; }
  });
})(window.wp);
