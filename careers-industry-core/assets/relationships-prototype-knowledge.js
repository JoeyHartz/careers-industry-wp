/* Prototype: which layout of the Knowledge tab on the Relationships page lets staff find, read and write knowledge pages? Variants: A (list, then the page), B (list beside the page), C (page in the side panel). Switch: the ?variant= URL query parameter. Provisional values: 9, each marked provisional on its line. Throwaway: lives only on prototype/knowledge-tab. */

/*
 * Everything here is in memory. The pages are made up and linked to the first real Organizations in the page's index
 * (cicRel.data.orgs); the Events are made-up names. Save and Delete change only this page's copy: reload and it's back.
 * The Organization panel's "Knowledge pages" fold is the same in every variant.
 */
(function () {
  var KEYS = ['A', 'B', 'C'];
  var NAMES = { A: 'list, then the page', B: 'list beside the page', C: 'page in the side panel' };
  var key = (function () { var v = new URLSearchParams(location.search).get('variant'); return KEYS.indexOf(v) === -1 ? 'A' : v; })();
  var PAGE = 25;
  var KINDS = { howto: 'How-to', policy: 'Policy', wrapup: 'Event wrap-up' };
  var EVENTS = [
    { id: 901, name: 'Spring Expo 2026' },
    { id: 902, name: 'Fall Portfolio Reviews 2026' },
    { id: 903, name: 'Alumni Night 2026' },
    { id: 904, name: 'Studio Visit: Arbor Outdoor' }
  ];
  var ME = 'Joey Hartz';
  // orgs: indexes into the real Organizations; events: Event ids
  var PAGES = [
    { id: 1, title: 'Spring Expo 2026: wrap-up', kind: 'wrapup', orgs: [0, 1, 2], events: [901], by: ME, at: '2026-05-02',
      text: '## What went well\n- 42 Exhibitors, up from 35\n- Table numbers on the floor plan cut check-in to under a minute\n\n## What to change next time\n- Open Table Registration two weeks earlier: 6 employers asked after it closed\n- Book the loading dock for 7:30, not 8:00\n\nPhotos and the survey results: https://example.edu/expo-2026-photos' },
    { id: 2, title: 'How to set up an Expo', kind: 'howto', orgs: [], events: [901], by: ME, at: '2026-03-10',
      text: 'Start eight weeks out. Each step below is also in the Expo plan template.\n\n## Eight weeks out\n- Create the Expo and start its plan from the "Expo" template\n- Set the Table Registration window\n\n## Two weeks out\n- Check every Exhibitor is confirmed\n- Print table cards' },
    { id: 3, title: 'Gifts for employer partners', kind: 'policy', orgs: [1], events: [], by: 'Dana Lee', at: '2025-11-18',
      text: 'The School\'s gift limit is $50 a person a year. Log each gift as a touchpoint on the Organization.\n\nAsk the Dean\'s office before anything over the limit.' },
    { id: 4, title: 'Fall Portfolio Reviews 2026: wrap-up', kind: 'wrapup', orgs: [0], events: [902], by: ME, at: '2026-10-30',
      text: '## Numbers\n- 18 Reviewers, 64 students\n\n## Next time\n- Send Reviewers the schedule a week before, not three days' },
    { id: 5, title: 'Who to call when the building is locked on an event night', kind: 'howto', orgs: [], events: [903], by: 'Dana Lee', at: '2026-01-15',
      text: 'Campus security: 555-0100. Facilities after hours: 555-0144.\n\nWrite the name of whoever let you in on the Event\'s wrap-up.' }
  ];
  var nextId = 100;
  var S = { seg: 'all', q: '', shown: PAGE, open: 0, editing: 0, el: null, status: '' }; // open: a page id; editing: a page id, or -1 for a new one

  function $(s, r) { return (r || document).querySelector(s); }
  function esc(s) { return window.relEsc ? window.relEsc(s) : String(s); }
  function orgs() { return ((window.cicRel || {}).data || {}).orgs || []; }
  function orgOf(i) { return orgs()[i] || null; }
  function eventOf(id) { return EVENTS.filter(function (e) { return e.id === id; })[0] || null; }
  function pageOf(id) { return PAGES.filter(function (p) { return p.id === id; })[0] || null; }
  function dateLine(ymd) { return window.relDate ? window.relDate(ymd) : ymd; }
  function updated(p) { return 'Updated ' + dateLine(p.at) + ' by ' + p.by; }
  function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }

  /** The light formatting: a blank line starts a paragraph, "## " a heading, "- " a list item; web addresses become links. Everything is escaped first. */
  function inline(s) {
    return esc(s).replace(/https?:\/\/[^\s<]+[^\s<.,;:!?)]/g, function (u) { return '<a href="' + u + '" target="_blank" rel="noopener">' + u + '</a>'; });
  }
  function formatted(text) {
    return String(text || '').split(/\n{2,}/).map(function (block) {
      var lines = block.split('\n').filter(function (l) { return l.trim() !== ''; }), out = '', list = [];
      function flush() { if (list.length) { out += '<ul>' + list.map(function (l) { return '<li>' + inline(l) + '</li>'; }).join('') + '</ul>'; list = []; } }
      var para = [];
      function flushP() { if (para.length) { out += '<p>' + para.map(inline).join('<br>') + '</p>'; para = []; } }
      lines.forEach(function (l) {
        if (/^## /.test(l)) { flushP(); flush(); out += '<h3>' + inline(l.slice(3)) + '</h3>'; }
        else if (/^- /.test(l)) { flushP(); list.push(l.slice(2)); }
        else { flush(); para.push(l); }
      });
      flushP(); flush();
      return out;
    }).join('');
  }

  /** Links as one line: "Spring Expo 2026 · Acme, Wren Labs". */
  function linkLine(p) {
    var ev = p.events.map(eventOf).filter(Boolean).map(function (e) { return esc(e.name); });
    var og = p.orgs.map(orgOf).map(function (o) { return o ? esc(o.name) : 'a deleted Organization'; });
    return ev.concat(og).join(', ');
  }
  function linkList(p) {
    var ev = p.events.map(function (id) { var e = eventOf(id); return '<li>Event: <a href="#" data-kn-stub="Opens the Event’s edit screen">' + (e ? esc(e.name) : 'a deleted Event') + '</a></li>'; });
    var og = p.orgs.map(function (i) { var o = orgOf(i); return '<li>Organization: ' + (o ? '<button type="button" class="cic-rel__link" data-kn-org="' + o.id + '">' + esc(o.name) + '</button>' : 'a deleted Organization') + '</li>'; });
    var all = ev.concat(og);
    return all.length ? '<ul class="cic-kn__links">' + all.join('') + '</ul>' : '<p class="cic-rel__sub">Not linked to an Event or Organization.</p>';
  }

  function matches(p) {
    if (S.seg !== 'all' && p.kind !== S.seg) return false;
    var q = S.q.trim().toLowerCase();
    if (!q) return true;
    var hay = [p.title, p.text, linkLine(p)].join(' ').toLowerCase();
    return q.split(/\s+/).every(function (w) { return hay.indexOf(w) !== -1; });
  }
  function listed() { return PAGES.filter(matches).sort(function (a, b) { return a.at < b.at ? 1 : a.at > b.at ? -1 : 0; }); }
  function count(seg) { return PAGES.filter(function (p) { return seg === 'all' || p.kind === seg; }).length; }

  // ---------- shared parts

  function toolbar() {
    var segs = ['all', 'howto', 'policy', 'wrapup'].map(function (k) {
      return '<button type="button" class="button" data-kn-seg="' + k + '" aria-pressed="' + (S.seg === k) + '">' + (k === 'all' ? 'All' : KINDS[k]) + ' <span class="cic-rel__n">' + count(k) + '</span></button>';
    }).join('');
    return '<div class="cic-rel__search"><label for="cic-kn-q" class="screen-reader-text">Search knowledge pages</label>' +
      '<input type="search" id="cic-kn-q" class="cic-rel__q" placeholder="Search knowledge pages by title, text, Event or Organization" autocomplete="off" value="' + esc(S.q) + '"></div>' +
      '<div class="cic-kn__bar"><div class="cic-rel-sj__segs" role="group" aria-label="Kinds">' + segs + '</div>' +
      '<button type="button" class="button button-primary" data-kn-add>Add a page</button></div>' +
      '<p class="cic-rel__count" id="cic-kn-count" role="status"></p>';
  }

  function row(p, compact) {
    var on = S.open === p.id;
    return '<li class="cic-rel__row' + (on ? ' is-current' : '') + '"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><button type="button" class="cic-rel__name" data-kn-open="' + p.id + '"' + (on ? ' aria-current="true"' : '') + '>' + esc(p.title) + '</button></div>' +
      '<div class="cic-rel__chips"><span class="cic-rel__chip">' + esc(KINDS[p.kind]) + '</span></div>' +
      (!compact && linkLine(p) ? '<div class="cic-rel__sub">' + linkLine(p) + '</div>' : '') +
      (compact ? '<div class="cic-rel__sub">' + esc(updated(p)) + '</div>' : '') +
      '</div>' + (compact ? '' : '<div class="cic-rel__side"><div>' + esc(updated(p)) + '</div></div>') + '</li>';
  }

  function listHtml(compact) {
    var all = listed(), rows = all.slice(0, S.shown);
    var html;
    if (!PAGES.length) html = '<p class="cic-rel__empty">No knowledge pages yet.</p>';
    else if (!all.length) html = '<p class="cic-rel__empty">No knowledge pages match.</p>';
    else html = '<ul class="cic-rel__rows">' + rows.map(function (p) { return row(p, compact); }).join('') + '</ul>' +
      (all.length > rows.length ? '<p class="cic-rel__more"><button type="button" class="button" data-kn-more>Show more</button></p>' : '');
    return html;
  }

  function reader(p, opts) {
    opts = opts || {};
    return '<article class="cic-kn__page" aria-labelledby="cic-kn-title">' +
      (opts.back ? '<p class="cic-kn__back"><button type="button" class="cic-rel__link" data-kn-back>All knowledge pages</button></p>' : '') +
      (opts.noTitle ? '' : '<h2 class="cic-kn__title" id="cic-kn-title" tabindex="-1">' + esc(p.title) + '</h2>') +
      '<p class="cic-rel__sub"><span class="cic-rel__chip">' + esc(KINDS[p.kind]) + '</span> ' + esc(updated(p)) + '</p>' +
      '<div class="cic-kn__acts"><button type="button" class="button" data-kn-edit="' + p.id + '">Edit</button>' +
      '<button type="button" class="button-link cic-kn__del" data-kn-del="' + p.id + '">Delete</button></div>' +
      '<p class="cic-kn__status" role="status">' + esc(S.status) + '</p>' +
      '<div class="cic-kn__text">' + formatted(p.text) + '</div>' +
      '<h3 class="cic-kn__h">Linked to</h3>' + linkList(p) + '</article>';
  }

  /** The picker for several Events and Organizations: a select and Add, then each pick as a removable chip. */
  function picker(name, label, items, picked) {
    var opts = items.filter(function (it) { return picked.indexOf(it.v) === -1; }).map(function (it) { return '<option value="' + it.v + '">' + esc(it.n) + '</option>'; }).join('');
    var chips = picked.map(function (v) {
      var it = items.filter(function (x) { return x.v === v; })[0], n = it ? it.n : (name === 'events' ? 'a deleted Event' : 'a deleted Organization');
      return '<li class="cic-kn__pick"><span>' + esc(n) + '</span> <button type="button" class="button-link" data-kn-unpick="' + name + ':' + v + '" aria-label="Remove ' + esc(n) + '">Remove</button></li>';
    }).join('');
    return '<div class="cic-rel-p__field"><label for="cic-kn-' + name + '">' + esc(label) + '</label>' +
      '<div class="cic-kn__pickrow"><select id="cic-kn-' + name + '"><option value="">Choose…</option>' + opts + '</select> ' +
      '<button type="button" class="button" data-kn-pick="' + name + '">Add</button></div>' +
      (chips ? '<ul class="cic-kn__picks">' + chips + '</ul>' : '') + '</div>';
  }

  var draft = null; // the form's values while editing
  function form() {
    var d = draft;
    var kinds = Object.keys(KINDS).map(function (k) { return '<option value="' + k + '"' + (d.kind === k ? ' selected' : '') + '>' + esc(KINDS[k]) + '</option>'; }).join('');
    var evItems = EVENTS.map(function (e) { return { v: e.id, n: e.name }; });
    var orgItems = orgs().map(function (o, i) { return { v: i, n: o.name }; });
    return '<form class="cic-kn__form" data-kn-form novalidate>' +
      '<h2 class="cic-kn__title" id="cic-kn-title" tabindex="-1">' + (S.editing === -1 ? 'Add a page' : 'Edit ' + esc(d.title || 'page')) + '</h2>' +
      '<div class="cic-rel-p__field"><label for="cic-kn-t">Title</label><input type="text" id="cic-kn-t" name="title" value="' + esc(d.title) + '" maxlength="200"><p class="cic-kn__err" id="cic-kn-t-err" hidden></p></div>' +
      '<div class="cic-rel-p__field"><label for="cic-kn-k">Kind</label><select id="cic-kn-k" name="kind">' + kinds + '</select></div>' +
      '<div class="cic-rel-p__field"><label for="cic-kn-x">Text</label>' +
      '<p class="cic-kn__hint" id="cic-kn-x-hint">A blank line starts a new paragraph. Start a line with ## for a heading, or - for a list. Web addresses become links.</p>' +
      '<textarea id="cic-kn-x" name="text" rows="14" aria-describedby="cic-kn-x-hint">' + esc(d.text) + '</textarea></div>' +
      picker('events', 'Events', evItems, d.events) +
      picker('orgs', 'Organizations', orgItems, d.orgs) +
      '<p class="cic-rel-p__btns"><button type="submit" class="button button-primary">Save page</button> <button type="button" class="button" data-kn-cancel>Cancel</button></p></form>';
  }
  function readDraft() {
    var f = $('[data-kn-form]');
    if (!f || !draft) return;
    draft.title = f.title.value; draft.kind = f.kind.value; draft.text = f.text.value;
  }

  // ---------- the three variants

  function drawA() {
    if (S.editing) return '<div class="cic-kn__solo">' + '<p class="cic-kn__back"><button type="button" class="cic-rel__link" data-kn-cancel>All knowledge pages</button></p>' + form() + '</div>';
    if (S.open && pageOf(S.open)) return '<div class="cic-kn__solo">' + reader(pageOf(S.open), { back: true }) + '</div>';
    return toolbar() + '<div id="cic-kn-list">' + listHtml(false) + '</div>';
  }
  function drawB() {
    var right;
    if (S.editing) right = form();
    else if (S.open && pageOf(S.open)) right = reader(pageOf(S.open), { back: true });
    else right = '<p class="cic-kn__pick-one">Choose a page on the left to read it here.</p>';
    return toolbar() + '<div class="cic-kn__split' + (S.open || S.editing ? ' has-page' : '') + '"><div class="cic-kn__left" id="cic-kn-list">' + listHtml(true) + '</div>' +
      '<div class="cic-kn__right">' + right + '</div></div>';
  }
  function drawC() { return toolbar() + '<div id="cic-kn-list">' + listHtml(false) + '</div>'; }

  var panelEl = null, scrimEl = null, opener = null;
  function panel() {
    if (!S.open && !S.editing) { if (panelEl) { panelEl.hidden = true; scrimEl.hidden = true; } return; }
    if (!panelEl) {
      scrimEl = document.createElement('div'); scrimEl.className = 'cic-rel__scrim'; scrimEl.hidden = true;
      panelEl = document.createElement('div'); panelEl.className = 'cic-rel__panel is-in'; panelEl.setAttribute('role', 'dialog'); panelEl.setAttribute('aria-modal', 'true');
      panelEl.setAttribute('aria-labelledby', 'cic-kn-title'); panelEl.hidden = true;
      var root = $('#cic-rel'); root.appendChild(scrimEl); root.appendChild(panelEl);
      scrimEl.addEventListener('click', closePanel);
      panelEl.addEventListener('click', onClick);
      panelEl.addEventListener('submit', onSubmit);
      panelEl.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closePanel(); });
    }
    var p = pageOf(S.open);
    panelEl.innerHTML = '<div class="cic-rel-p__bar"><span class="cic-rel-p__kind">Knowledge page</span><p class="cic-rel-p__status"></p>' +
      '<button type="button" class="cic-rel-p__close" data-kn-close aria-label="Close"><span aria-hidden="true">×</span></button></div>' +
      '<div class="cic-rel-p__scroll">' + (S.editing ? form() : reader(p)) + '</div>';
    panelEl.hidden = false; scrimEl.hidden = false;
  }
  function closePanel() { S.open = 0; S.editing = 0; draft = null; panel(); if (opener && opener.isConnected) opener.focus(); }

  // ---------- drawing and events

  function draw(focusSel) {
    var el = S.el; if (!el) return;
    el.innerHTML = '<div class="cic-kn cic-kn--' + key + '">' + (key === 'A' ? drawA() : key === 'B' ? drawB() : drawC()) + '</div>';
    if (key === 'C') panel();
    var n = listed().length, c = $('#cic-kn-count');
    if (c) c.textContent = S.q.trim() ? plural(n, 'page matches', 'pages match') + ' “' + S.q.trim() + '”.' : '';
    if (focusSel) { var f = $(focusSel); if (f) f.focus(); }
  }

  function startEdit(p, prefill) {
    draft = p ? { title: p.title, kind: p.kind, text: p.text, events: p.events.slice(), orgs: p.orgs.slice() } : { title: '', kind: 'howto', text: '', events: [], orgs: [] };
    if (prefill) { if (prefill.org !== undefined) draft.orgs.push(prefill.org); }
    S.editing = p ? p.id : -1; S.status = '';
    draw('#cic-kn-t');
  }

  function onClick(ev) {
    var t = ev.target.closest('button, a'); if (!t) return;
    var d = t.dataset;
    if (d.knSeg) { S.seg = d.knSeg; S.shown = PAGE; draw('[data-kn-seg="' + d.knSeg + '"]'); return; }
    if (d.knMore !== undefined) { S.shown += PAGE; draw(); return; }
    if (d.knOpen) { opener = t; S.open = +d.knOpen; S.editing = 0; S.status = ''; draw('#cic-kn-title'); return; }
    if (d.knBack !== undefined) { var was = S.open; S.open = 0; draw('[data-kn-open="' + was + '"]'); return; }
    if (d.knAdd !== undefined) { opener = t; S.open = 0; startEdit(null); return; }
    if (d.knEdit) { startEdit(pageOf(+d.knEdit)); return; }
    if (d.knCancel !== undefined) { var id = S.editing; S.editing = 0; draft = null; if (key === 'C' && id === -1) { closePanel(); return; } draw(S.open ? '#cic-kn-title' : '[data-kn-add]'); return; }
    if (d.knClose !== undefined) { closePanel(); return; }
    if (d.knDel) {
      if (!window.confirm('Delete this page? This can’t be undone.')) return;
      PAGES = PAGES.filter(function (p) { return p.id !== +d.knDel; });
      S.open = 0; if (key === 'C') closePanel(); draw('[data-kn-add]');
      var c = $('#cic-kn-count'); if (c) c.textContent = 'Page deleted.';
      return;
    }
    if (d.knPick) {
      readDraft();
      var sel = $('#cic-kn-' + d.knPick); if (!sel || sel.value === '') return;
      draft[d.knPick].push(+sel.value); draw('#cic-kn-' + d.knPick); return;
    }
    if (d.knUnpick) {
      readDraft();
      var parts = d.knUnpick.split(':'); draft[parts[0]] = draft[parts[0]].filter(function (v) { return v !== +parts[1]; });
      draw('#cic-kn-' + parts[0]); return;
    }
    if (d.knOrg) { ev.preventDefault(); if (window.cicRel && cicRel.panel) cicRel.panel.open('org', +d.knOrg, t); return; }
    if (d.knStub) { ev.preventDefault(); window.alert('Prototype: ' + d.knStub + '.'); }
  }

  function onSubmit(ev) {
    if (!ev.target.matches('[data-kn-form]')) return;
    ev.preventDefault(); readDraft();
    var err = $('#cic-kn-t-err');
    if (!draft.title.trim()) { err.textContent = 'Title: give the page a title.'; err.hidden = false; $('#cic-kn-t').setAttribute('aria-invalid', 'true'); $('#cic-kn-t').focus(); return; }
    var p;
    if (S.editing === -1) { p = { id: nextId++, by: ME }; PAGES.push(p); } else { p = pageOf(S.editing); }
    p.title = draft.title.trim(); p.kind = draft.kind; p.text = draft.text; p.events = draft.events; p.orgs = draft.orgs; p.by = ME; p.at = new Date().toISOString().slice(0, 10);
    S.editing = 0; draft = null; S.open = p.id; S.status = 'Saved.';
    draw('#cic-kn-title');
  }

  function onInput(ev) {
    if (ev.target.id !== 'cic-kn-q') return;
    S.q = ev.target.value; S.shown = PAGE;
    var list = $('#cic-kn-list'); if (list) list.innerHTML = listHtml(key === 'B');
    var n = listed().length, c = $('#cic-kn-count');
    if (c) c.textContent = S.q.trim() ? plural(n, 'page matches', 'pages match') + ' “' + S.q.trim() + '”.' : '';
  }

  // ---------- the Organization panel's Knowledge pages fold (every variant)

  function forOrg(id) { var i = orgs().map(function (o) { return o.id; }).indexOf(id); return i === -1 ? [] : PAGES.filter(function (p) { return p.orgs.indexOf(i) !== -1; }); }
  function foldSummary(d) { var n = forOrg(d.id).length; return n ? String(n) : 'None yet'; }
  function foldBody(d) {
    var list = forOrg(d.id);
    var rows = list.length ? '<ul class="cic-kn__fold">' + list.map(function (p) {
      return '<li><a href="?page=cic-relationships&tab=knowledge&variant=' + key + '#kn-' + p.id + '">' + esc(p.title) + '</a> <span class="cic-rel__sub">' + esc(KINDS[p.kind]) + ', ' + esc(updated(p)) + '</span></li>';
    }).join('') + '</ul>' : '<p class="cic-rel-p__empty">No knowledge pages about this Organization yet.</p>';
    return rows + '<p><a class="button" href="?page=cic-relationships&tab=knowledge&variant=' + key + '#kn-add-org-' + d.id + '">Add a page</a></p>';
  }

  // ---------- the switcher bar

  function bar() {
    var b = document.createElement('div'); b.className = 'cic-proto-bar'; b.setAttribute('aria-label', 'Prototype variants');
    var i = KEYS.indexOf(key);
    function go(k) { var u = new URL(location.href); u.searchParams.set('variant', k); location.href = u.toString(); }
    b.innerHTML = '<button type="button" aria-label="Previous variant">←</button><span>' + key + ' (' + NAMES[key] + ')</span><button type="button" aria-label="Next variant">→</button>';
    b.firstChild.addEventListener('click', function () { go(KEYS[(i + KEYS.length - 1) % KEYS.length]); });
    b.lastChild.addEventListener('click', function () { go(KEYS[(i + 1) % KEYS.length]); });
    document.addEventListener('keydown', function (ev) {
      var a = document.activeElement;
      if (a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable)) return;
      if (ev.key === 'ArrowRight' && !(a && a.getAttribute('role') === 'tab')) go(KEYS[(i + 1) % KEYS.length]);
      if (ev.key === 'ArrowLeft' && !(a && a.getAttribute('role') === 'tab')) go(KEYS[(i + KEYS.length - 1) % KEYS.length]);
    });
    document.body.appendChild(b);
  }

  window.cicRelKnowledge = {
    show: function (el) {
      if (!S.el) {
        S.el = el;
        el.addEventListener('click', onClick);
        el.addEventListener('submit', onSubmit);
        el.addEventListener('input', onInput);
        var m = /^#kn-(\d+)$/.exec(location.hash), a = /^#kn-add-org-(\d+)$/.exec(location.hash);
        if (m) S.open = +m[1];
        if (a) { var idx = orgs().map(function (o) { return o.id; }).indexOf(+a[1]); startEdit(null, { org: idx }); return; }
      }
      draw(S.open ? '#cic-kn-title' : null);
      if (!orgs().length) { var tries = 0, t = setInterval(function () { if (orgs().length || ++tries > 40) { clearInterval(t); if (!S.editing) draw(); } }, 250); } // the index loads after the tab is shown
    },
    foldSummary: foldSummary,
    foldBody: foldBody
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bar); else bar();
})();
