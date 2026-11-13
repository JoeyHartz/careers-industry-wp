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
  function lib(text, extra) {
    window.CI_EDITOR = true;
    return window.CI_SITE(Object.assign({}, ED.base || {}, { editor: true, mark: true, text: text || {} }, extra || {}));
  }
  var META = (function () { try { return lib({}, { mark: false }); } catch (e) { if (window.console) console.error('[Careers & Industry] editor:', e); return null; } })();
  if (!META) return;
  var SECS = {}; META.sections.forEach(function (s) { SECS[s.id] = s; });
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
  function useKey(html, skip) { var last = useRef(null); if (!skip || last.current === null) last.current = html; return last.current; }
  function useLive(ref, html, log, ctx, onEdit, deps) {
    useEffect(function () {
      var box = ref.current; if (!box) return;
      CUR.t = ctx.t; CUR.step = ctx.step; CUR.title = ctx.title;
      box.innerHTML = html; process(box, log);
      var stop = function (e) { if (e.target.closest && e.target.closest('a, button, label, summary')) e.preventDefault(); };
      var key = function (e) {
        var w = e.target.closest && e.target.closest('.ci-edit'); if (!w) return;
        // Select all selects this text only, not every block on the page.
        if ((e.ctrlKey || e.metaKey) && (e.key === 'a' || e.key === 'A')) { e.preventDefault(); e.stopImmediatePropagation(); var rg = w.ownerDocument.createRange(); rg.selectNodeContents(w); var sel = w.ownerDocument.defaultView.getSelection(); sel.removeAllRanges(); sel.addRange(rg); return; }
        if (e.key === 'Enter' && (!isHtml((log[+w.dataset.i] || {}).k) || w.tagName === 'SPAN')) e.preventDefault(); if (e.key === ' ' && w.closest('button')) { e.preventDefault(); w.ownerDocument.execCommand('insertText', false, ' '); } };
      var input = function (e) {
        var w = e.target.closest && e.target.closest('.ci-edit'); if (!w) return;
        var en = log[+w.dataset.i]; if (!en) return;
        onEdit(en, readBack(w, isHtml(en.k)));
      };
      var win = box.ownerDocument.defaultView, keyCap = function (e) { if (box.contains(e.target)) key(e); };
      box.addEventListener('click', stop, true); win.addEventListener('keydown', keyCap, true); box.addEventListener('input', input);
      return function () { box.removeEventListener('click', stop, true); win.removeEventListener('keydown', keyCap, true); box.removeEventListener('input', input); };
    }, deps);
  }

  /* ---------- Side panel: every bit of wording the section uses ---------- */
  function keysFor(id) {
    var pre = META.keys[id] || [];
    // a prefix ending in "=" means that key exactly
    return FIELD_LIST.filter(function (f) { return pre.some(function (p) { return p && p !== '-' && (p.slice(-1) === '=' ? f.k === p.slice(0, -1) : f.k.indexOf(p) === 0); }); });
  }
  function FieldsPanel(props) {
    var ref = useRef(), t = props.t || {};
    useEffect(function () {
      var box = ref.current; if (!box || box.contains(box.ownerDocument.activeElement)) return;
      box.innerHTML = '';
      props.fields.forEach(function (f) {
        var card = document.createElement('div'); card.className = 'ci-pf';
        var has = Object.prototype.hasOwnProperty.call(t, f.k);
        var name = f.k.slice(f.k.indexOf('|') + 1);
        var h = document.createElement('div'); h.className = 'ci-pf-h'; h.textContent = name;
        if (has) { var b = document.createElement('button'); b.type = 'button'; b.className = 'components-button is-link'; b.textContent = 'Original'; b.title = 'Go back to the theme’s wording'; b.onclick = function () { props.reset(f.k); }; h.appendChild(b); }
        card.appendChild(h);
        if (typeof f.m === 'string') { var d = document.createElement('p'); d.className = 'ci-pf-d'; d.textContent = f.m; card.appendChild(d); }
        var v = clone(has ? t[f.k] : f.d);
        var redraw = function () { box.innerHTML = ''; props.bump(); };
        card.appendChild(window.CIFields.editor(v, window.CIFields.labels(f.m), f.html, function (nv) { props.set(f.k, nv); }, redraw, null, f.k));
        box.appendChild(card);
      });
    }, [JSON.stringify(t), props.fields.length, props.tick]);
    return el('div', { ref: ref, className: 'ci-pf-list' });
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
    var guide = GUIDES[s], ps = useState(''), prog = ps[0], fs = useState('web'), fmt = fs[0], ws = useState(false);
    var page = SECS[s] ? (SECS[s].page === 'any' ? info.view : SECS[s].page) : info.view;
    var out = useMemo(function () {
      try { return lib(t, { view: page, page: { raw: info.title || '' } }).render(s, { page: page, num: info.num, slot: !!guide }); }
      catch (e) { return { html: '<p class="ci-ed-err">This section couldn’t be drawn: ' + String(e.message).replace(/</g, '&lt;') + '</p>', log: [] }; }
    }, [s, JSON.stringify(t), info.num, info.title, page]);
    var set = function (k, v, inline) { var nt = Object.assign({}, a.t || {}); nt[k] = v; self.current = inline ? JSON.stringify(nt) : null; p.setAttributes({ t: nt }); };
    var reset = function (k) { var nt = Object.assign({}, a.t || {}); delete nt[k]; p.setAttributes({ t: nt }); };
    var onEdit = function (en, val) {
      if (en.k === '@step') return;
      if (en.k === '@title') { selfTitle.current = val; data.dispatch('core/editor').editPost({ title: val }); return; }
      var cur = Object.prototype.hasOwnProperty.call(a.t || {}, en.k) ? a.t[en.k] : en.d;
      set(en.k, en.path ? setIn(cur, en.path, val) : val, true);
    };
    var skip = self.current === JSON.stringify(t) && (selfTitle.current === null || selfTitle.current === info.title);
    var k1 = useKey(out.html, skip);
    useLive(ref, out.html.replace('<div class="ci-slot"></div>', ''), out.log, { t: t, title: info.title }, onEdit, [k1]);
    // guide: the example document beside the steps
    var progs = guide ? META.progs(guide) : [], P = prog || (progs[0] && progs[0][0]) || 'id';
    var lay = a.l || {};
    var doc = useMemo(function () { return guide ? lib(t, { resumeLayout: lay }).guideDoc(guide, P, fmt) : { html: '', log: [] }; }, [guide, P, fmt, JSON.stringify(t), JSON.stringify(lay)]);
    var k2 = useKey(doc.html + P + fmt + JSON.stringify(lay), skip);
    useLive(docRef, doc.html, doc.log, { t: t }, onEdit, [k2]);

    var fields = useMemo(function () { return keysFor(s); }, [s]);
    var inspector = el(BE.InspectorControls, null,
      el(C.PanelBody, { title: 'Section', initialOpen: true },
        el('p', { className: 'ci-pf-d' }, secTitle(s) + '. Click any text on the page to change it. Lists, links and text that only shows sometimes are below.'),
        guide ? el(C.SelectControl, { label: 'Example shown', value: P, options: progs.map(function (x) { return { label: strip(x[1]), value: x[0] }; }), onChange: function (v) { ps[1](v); }, __nextHasNoMarginBottom: true }) : null,
        guide === 'portfolio' ? el(C.SelectControl, { label: 'Format', value: fmt, options: [{ label: 'Website', value: 'web' }, { label: 'PDF', value: 'pdf' }], onChange: function (v) { fs[1](v); }, __nextHasNoMarginBottom: true }) : null),
      guide === 'resume' ? el(C.PanelBody, { title: 'Example layout', initialOpen: true },
        el('p', { className: 'ci-pf-d' }, layoutSummary(lay, progs)),
        el(C.Button, { variant: 'secondary', onClick: function () { ws[1](true); } }, 'Edit resume layout')) : null,
      el(C.PanelBody, { title: 'Wording (' + fields.length + ')', initialOpen: !guide },
        fields.length ? el(FieldsPanel, { fields: fields, t: t, set: set, reset: reset, tick: tick, bump: bump }) : el('p', null, 'All of this section’s text is edited on the page.')));

    var props = BE.useBlockProps({ className: 'ci-sec' + (guide ? ' ci-sec-guide' : '') });
    if (!guide) return el('div', props, inspector, el('div', { ref: ref, className: 'ci-sec-body' }));
    var inner = BE.useInnerBlocksProps({ className: 'ci-ed-steps' }, {
      allowedBlocks: ['ci/guide-step'], templateLock: false, renderAppender: BE.InnerBlocks.ButtonBlockAppender,
      template: (META.defaults[guide] || []).map(function (stp) { return ['ci/guide-step', { kind: guide, step: stp }]; })
    });
    return el('div', props, inspector, el('div', { ref: ref, className: 'ci-sec-body' }),
      ws[0] ? el(ResumeLayoutWindow, { all: lay, prog: P, progs: progs, t: t, onClose: function () { ws[1](false); }, onDone: function (nl) { p.setAttributes({ l: nl }); ws[1](false); } }) : null,
      el('div', { className: 'wrap' }, el('div', { className: 'ci-ed-guide' },
        el('div', inner),
        el('div', { className: 'ci-ed-doc' }, el('p', { className: 'ci-ed-doc-k' }, 'Example: ' + strip((progs.filter(function (x) { return x[0] === P; })[0] || ['', ''])[1]) + ' (change it in the side panel)'),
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

  /* The full-screen resume layout window: a large preview beside the section list and settings. Changes apply on Done. */
  function ResumeLayoutWindow(p) {
    var ds = useState(function () { return clone(p.all || {}); }), draft = ds[0], ps = useState(p.prog), prog = ps[0];
    var hs = useState(null), hov = hs[0], ss = useState(null), sel = ss[0], cs = useState(false), asking = cs[0], rs = useState(false), ready = rs[0];
    var frame = useRef(), pv = useRef(null), changed = !same(draft, p.all || {});
    var label = strip((p.progs.filter(function (x) { return x[0] === prog; })[0] || ['', ''])[1]);
    var html = useMemo(function () { try { return lib(p.t, { resumeLayout: draft, mark: false }).guideDoc('resume', prog, 'web').html; } catch (e) { return '<p>' + String(e.message).replace(/</g, '&lt;') + '</p>'; } }, [JSON.stringify(draft), prog, JSON.stringify(p.t)]);
    // the preview is its own page with the site's styles, so it looks exactly like the live resume
    useEffect(function () {
      var f = frame.current, d = f.contentDocument;
      d.open(); d.write('<!doctype html><html><head><meta charset="utf-8">' + (ED.css || []).map(function (u) { return '<link rel="stylesheet" href="' + u.replace(/"/g, '&quot;') + '">'; }).join('') +
        '<style>html,body{margin:0;background:#E9E6E0;min-height:100%}.ci-pv{padding:32px 0 56px}.rd-page{position:relative!important;margin:0 auto;transform:none!important;transition:none!important}' +
        '.rd-page .rd-sec{opacity:1!important;cursor:pointer;transition:box-shadow .15s,background .15s}.rd-page .rd-sec:hover{box-shadow:0 0 0 1px #FF5F05}.rd-page .rd-sec.ci-pv-hl{box-shadow:0 0 0 2px #FF5F05!important;background:#fffaf6}.rd-sec.write>*{animation:none!important}</style></head>' +
        '<body><div class="ci-pv"><div class="rd-page overview" id="pv"></div></div></body></html>');
      d.close();
      pv.current = d.getElementById('pv');
      var fit = function () { if (pv.current) pv.current.style.zoom = Math.max(0.5, Math.min(1.5, (f.clientWidth - 64) / 612)).toFixed(3); };
      var click = function (e) { var sec = e.target.closest && e.target.closest('.rd-sec'); if (sec && sec.dataset.sec !== 'header') ss[1](sec.dataset.sec); };
      d.addEventListener('click', click); fit();
      var ro = window.ResizeObserver ? new ResizeObserver(fit) : null; if (ro) ro.observe(f);
      rs[1](true);
      return function () { d.removeEventListener('click', click); if (ro) ro.disconnect(); };
    }, []);
    useEffect(function () { if (pv.current) pv.current.innerHTML = html; }, [html, ready]);
    useEffect(function () {
      if (!pv.current) return;
      Array.prototype.forEach.call(pv.current.querySelectorAll('.rd-sec'), function (x) { x.classList.toggle('ci-pv-hl', x.dataset.sec === (hov || sel)); });
    }, [hov, sel, html, ready]);
    useEffect(function () { var row = sel && document.querySelector('.ci-rl-modal .ci-rl-row[data-sec="' + sel + '"]'); if (row) row.scrollIntoView({ block: 'nearest' }); }, [sel]);
    var close = function () { if (changed) cs[1](true); else p.onClose(); };
    return el(C.Modal, { title: 'Resume layout', isFullScreen: true, onRequestClose: close, shouldCloseOnClickOutside: false, className: 'ci-rl-modal' },
      el('div', { className: 'ci-rl-win' },
        el('div', { className: 'ci-rl-pv' }, el('iframe', { ref: frame, title: 'Example resume preview', className: 'ci-rl-frame', tabIndex: -1 })),
        el('div', { className: 'ci-rl-side' },
          el('div', { className: 'ci-rl-ex', role: 'group', 'aria-label': 'Example' }, p.progs.map(function (x) {
            return el(C.Button, { key: x[0], variant: x[0] === prog ? 'primary' : 'secondary', 'aria-pressed': x[0] === prog, onClick: function () { ps[1](x[0]); ss[1](null); } }, strip(x[1]));
          })),
          el('p', { className: 'ci-pf-d' }, 'Click a section in the preview to find it in the list.'),
          el(ResumeLayoutPanel, { all: draft, prog: prog, label: label, onChange: ds[1], hover: hs[1], sel: sel }),
          asking ? el(C.Notice, { status: 'warning', isDismissible: false, className: 'ci-rl-ask' }, el('p', null, 'Discard your layout changes?'),
            el('div', { className: 'ci-rl-foot' }, el(C.Button, { variant: 'secondary', onClick: function () { cs[1](false); } }, 'Keep editing'), el(C.Button, { variant: 'primary', isDestructive: true, onClick: p.onClose }, 'Discard'))) : null,
          el('div', { className: 'ci-rl-foot' },
            el(C.Button, { variant: 'tertiary', onClick: close }, 'Cancel'),
            el(C.Button, { variant: 'primary', onClick: function () { p.onDone(draft); } }, changed ? 'Done' : 'Close')))));
  }

  /* Resume steps: which sections a step shows, and its pins, picked from lists. */
  function ResumeStepPanels(p) {
    var step = p.step, secs = Array.isArray(step.secs) ? step.secs : [], all = secs[0] === 'all', names = {};
    var list = META.resumeSections(); list.forEach(function (x) { names[x[0]] = x[1]; });
    var setStep = function (ch) { p.set(Object.assign(clone(step), ch)); };
    var setSecs = function (k, on) { var a = secs.filter(function (x) { return x !== k && x !== 'all'; }); if (on) a.push(k); a.sort(function (x, y) { return list.findIndex(function (z) { return z[0] === x; }) - list.findIndex(function (z) { return z[0] === y; }); }); setStep({ secs: a }); };
    // pins can point at parts of the sections this step shows (or any section when it shows the whole resume)
    var opts = [], seen = {};
    (all || !secs.length ? list.map(function (x) { return x[0]; }) : secs).forEach(function (k) {
      (META.resumeParts[k] || []).forEach(function (pt) {
        if (seen[pt[0]] != null) { opts[seen[pt[0]]].label += ', ' + names[k]; return; }
        seen[pt[0]] = opts.length; opts.push({ value: pt[0], label: pt[1] + ' (' + names[k] });
      });
    });
    opts.forEach(function (o) { o.label += ')'; });
    var ann = Array.isArray(step.ann) ? step.ann : [];
    var setAnn = function (i, k, v) { var a = clone(ann); a[i][k] = v; setStep({ ann: a }); };
    // warnings: a step that shows only sections hidden in an example shows the whole resume there instead
    var warn = [];
    if (secs.length && !all) META.progs('resume').forEach(function (x) { var L = META.resumeLayout(x[0], p.layout); if (secs.every(function (k) { return L.hidden.indexOf(k) > -1; })) warn.push(strip(x[1])); });
    var missing = ann.filter(function (a) { return a[0] && !opts.some(function (o) { return o.value === a[0]; }); });
    return [
      el(C.PanelBody, { key: 'shows', title: 'Shows on the example', initialOpen: true },
        step.focus ? el('p', { className: 'ci-pf-d' }, 'This step rewrites the first Experience bullet as the reader picks a strength, so it always needs Experience.') : null,
        el(C.CheckboxControl, { label: 'The whole resume', checked: all, onChange: function (v) { setStep({ secs: v ? ['all'] : [] }); }, __nextHasNoMarginBottom: true }),
        all ? null : el('div', { className: 'ci-rl-secs' }, list.map(function (x) { return el(C.CheckboxControl, { key: x[0], label: x[1], checked: secs.indexOf(x[0]) > -1, onChange: function (v) { setSecs(x[0], v); }, __nextHasNoMarginBottom: true }); })),
        !all && !secs.length ? el('p', { className: 'ci-pf-d' }, 'Nothing ticked: the example shows the whole resume, zoomed out.') : null,
        warn.length ? el(C.Notice, { status: 'warning', isDismissible: false }, 'Hidden in the ' + warn.join(' and ') + ' example' + (warn.length > 1 ? 's' : '') + ', so this step shows the whole resume there.') : null),
      el(C.PanelBody, { key: 'pins', title: 'Pins (' + ann.length + ')', initialOpen: true },
        el('p', { className: 'ci-pf-d' }, 'Numbered pins on parts of the example, with the label shown beside each number in the step.'),
        ann.map(function (a, i) {
          return el('div', { key: i, className: 'ci-rl-pin' },
            el('span', { className: 'ci-rl-num' }, i + 1),
            el(C.SelectControl, { label: 'Part', hideLabelFromVision: true, value: a[0], options: [{ label: 'Choose a part…', value: '' }].concat(opts, missing.indexOf(a) > -1 ? [{ label: 'Not in the sections shown (' + a[0] + ')', value: a[0] }] : []), onChange: function (v) { setAnn(i, 0, v); }, __nextHasNoMarginBottom: true }),
            el(C.TextControl, { label: 'Label', hideLabelFromVision: true, value: a[1] || '', placeholder: 'Label', onChange: function (v) { setAnn(i, 1, v); }, __nextHasNoMarginBottom: true }),
            el(C.Button, { icon: 'no-alt', size: 'small', label: 'Remove pin ' + (i + 1), onClick: function () { var n = clone(ann); n.splice(i, 1); setStep({ ann: n }); } }));
        }),
        missing.length ? el(C.Notice, { status: 'warning', isDismissible: false }, 'Some pins point at parts that aren’t in the sections this step shows, so they won’t appear.') : null,
        el(C.Button, { variant: 'secondary', onClick: function () { setStep({ ann: ann.concat([['', '']]) }); } }, 'Add a pin'))
    ];
  }

  /* ---------- Guide steps ---------- */
  var STEP_LABELS = { _: { hide: ['k', 'secs', 'done', 'focus', 'obb', 'process'], n: 'Step name (in the step list)', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight on the example (code)', 'Label'] } };
  // resume steps pick their sections and pins in their own panels
  var STEP_LABELS_RS = { _: Object.assign({}, STEP_LABELS._, { hide: STEP_LABELS._.hide.concat(['ann']) }) };
  function StepEdit(p) {
    var a = p.attributes, step = a.step || {}, ref = useRef(), self = useRef(null);
    var info = data.useSelect(function (select) {
      var be = select('core/block-editor'), parent = be.getBlockRootClientId(p.clientId), order = be.getBlockOrder(parent);
      var steps = order.map(function (id) { return be.getBlock(id); }), i = order.indexOf(p.clientId), total = 0, idx = 0;
      var proc = (META.processSteps('id') || []).length;
      steps.forEach(function (b, k) { var n = b && b.attributes.step && b.attributes.step.process ? proc : 1; if (k < i) idx += n; total += n; });
      return { i: idx, total: total, layout: (be.getBlockAttributes(parent) || {}).l || {} };
    }, [p.clientId]);
    var resume = (a.kind || 'resume') === 'resume';
    if (step.process) {
      return el('div', BE.useBlockProps({ className: 'ci-step-proc' }),
        el('b', null, 'The design type’s own process steps go here'),
        el('p', null, 'Each design type has its own (Product Design: ' + META.processSteps('id').map(strip).join(', ') + '). Edit them in the Portfolio guide section’s side panel, under that type’s example.'));
    }
    var out = useMemo(function () { return lib({}).step(a.kind || 'resume', step, info.i, info.total, '', 'web'); }, [JSON.stringify(step), info.i, info.total, a.kind]);
    var onEdit = function (en, val) { var ns = setIn(step, en.path, val); self.current = JSON.stringify(ns); p.setAttributes({ step: ns }); };
    var skip = self.current === JSON.stringify(step);
    // the side panel is drawn in a slot after this block, so fill it once its box exists
    var pn = useState(null), pbox = pn[0], pref = function (n) { if (n && n !== pbox) pn[1](n); };
    var k3 = useKey(out.html, skip);
    useLive(ref, out.html, out.log, { step: step }, onEdit, [k3]);
    useEffect(function () {
      var box = pbox; if (!box || box.contains(box.ownerDocument.activeElement)) return;
      box.innerHTML = ''; var v = clone(step);
      box.appendChild(window.CIFields.editor(v, (resume ? STEP_LABELS_RS : STEP_LABELS)._, true, function (nv) { p.setAttributes({ step: clone(nv) }); }, function () { p.setAttributes({ step: clone(v) }); }, null, 'step'));
    }, [JSON.stringify(step), pbox]);
    return el('div', BE.useBlockProps({ className: 'rg-step ci-step' }),
      el(BE.InspectorControls, null, el(C.PanelBody, { title: 'Step', initialOpen: true }, el('p', { className: 'ci-pf-d' }, 'Click the heading or paragraphs to edit them. {label}-style words fill in from the example, and [web: …] / [pdf: …] show only for that format.'), el('div', { ref: pref, className: 'ci-pf-list' })),
        resume ? el(ResumeStepPanels, { step: step, layout: info.layout, set: function (ns) { p.setAttributes({ step: ns }); } }) : null),
      el('div', { ref: ref }));
  }

  /* Section pages take their intro from the heading section, so the excerpt box is hidden there. */
  data.subscribe(function () {
    var be = data.select('core/block-editor'), ed = data.select('core/editor'), d = data.dispatch('core/editor');
    if (!be || !ed || !ed.isEditorPanelRemoved || !d.removeEditorPanel || ed.isEditorPanelRemoved('post-excerpt')) return;
    if (be.getBlocks().some(function (b) { return b.name === 'ci/section'; })) d.removeEditorPanel('post-excerpt');
  });

  /* ---------- Register ---------- */
  reg('ci/section', {
    apiVersion: 3, title: 'Careers & Industry section', category: 'careers-industry', icon: 'layout',
    description: 'A section of the site, drawn with the site’s design. Click its text to edit it.',
    attributes: { s: { type: 'string', default: 'any.text' }, t: { type: 'object', default: {} }, l: { type: 'object', default: {} } },
    supports: { html: false, reusable: false, customClassName: false, className: false },
    variations: META.sections.map(function (x) {
      return { name: x.id, title: secTitle(x.id), description: x.page === 'any' ? 'Eyebrow, heading, text and an optional button.' : 'From the ' + (PAGE_NAMES[x.page] || x.page) + ' page.', attributes: { s: x.id }, isActive: ['s'], scope: ['inserter'], isDefault: x.id === 'any.text', keywords: [x.page, PAGE_NAMES[x.page] || ''] };
    }),
    __experimentalLabel: function (a) { return secTitle(a.s); },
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
  ['header', 'footer', 'page'].forEach(function (k) {
    reg('ci/' + k, {
      apiVersion: 3, title: k === 'page' ? 'Page content' : 'Site ' + k, category: 'careers-industry', icon: k === 'page' ? 'media-document' : 'admin-site', supports: { inserter: false, html: false },
      edit: function () { return el('div', BE.useBlockProps({ className: 'ci-ed-card' }), el('span', { className: 'k' }, 'Theme'), el('h3', null, k === 'page' ? 'Page content' : 'Site ' + k), el('p', null, k === 'page' ? 'Each page’s sections appear here.' : 'Menus are in Appearance › Menus; footer wording in Appearance › Footer.')); },
      save: function () { return null; }
    });
  });
})(window.wp);
