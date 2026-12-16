/*! Careers & Industry Core: the Relationships page's Knowledge tab. It lists the School's knowledge pages (how-tos,
    policies and Event wrap-ups) from ci/v1/rel/knowledge (inc/relationships/rest.php, knowledge.php) with a search and a
    segment for each kind, shows one page in place of the list (#kn-{id} in the address), and adds, changes and deletes
    pages through ci/v1/rel/knowledge and ci/v1/rel/knowledge/{id}. It runs after relationships.js and
    relationships-panel.js and uses relEsc, relDate, relShowErrors, relClearErrors, cicRel.api, cicRel.data (the
    Organizations), cicRel.ready (the index's first load) and cicRel.kp (the kinds, Events and Expos from
    cic_rel_page_config()); relationships.js calls cicRel.kp.show() when the page opens on this tab. Leaving the page with
    typed changes in the form (another menu item or tab, a reload) asks first, through the browser's own question. */

/* The tab's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/**
 * A page's text as markup, with the light formatting: blocks split on blank lines; a line starting "## " is a heading
 * (h3), a run of lines starting "- " one list, other lines a paragraph joined with <br>. An http:// or https:// address
 * (ending before a space or <, a trailing . , ; : ! ? or ) left out) is a link that opens apart. Every piece of the
 * text is escaped with relEsc(); nothing else is markup.
 */
function relKpFormat(text) {
  /** One line's text, escaped, its web addresses made links. */
  function inline(line) {
    var out = '', at = 0, re = /https?:\/\/[^\s<]+/g, m, url;
    while ((m = re.exec(line)) !== null) {
      url = m[0].replace(/[.,;:!?)]+$/, '');
      if (url.replace(/^https?:\/\//, '') === '') continue;
      out += relEsc(line.slice(at, m.index)) + '<a href="' + relEsc(url) + '" target="_blank" rel="noopener noreferrer">' + relEsc(url) + '</a>';
      at = m.index + url.length;
    }
    return out + relEsc(line.slice(at));
  }
  var blocks = String(text == null ? '' : text).replace(/\r\n?/g, '\n').split(/\n[ \t]*\n/);
  return blocks.map(function (block) {
    var out = '', para = [], list = [];
    function flush() {
      if (para.length) out += ['<p>', para.map(inline).join('<br>'), '</p>'].join('');
      if (list.length) out += ['<ul>', list.map(function (l) { return '<li>' + inline(l) + '</li>'; }).join(''), '</ul>'].join('');
      para = [];
      list = [];
    }
    block.split('\n').forEach(function (line) {
      if (line.trim() === '') return;
      if (/^## /.test(line)) { flush(); out += '<h3>' + inline(line.slice(3)) + '</h3>'; return; }
      if (/^- /.test(line)) { if (para.length) flush(); list.push(line.slice(2)); return; }
      if (list.length) flush();
      para.push(line);
    });
    flush();
    return out;
  }).join('');
}

/** A page's links as one line of text: its Events, then Expos, then Organizations, a gone one as "a deleted Event", "a deleted Expo" or "a deleted Organization". */
function relKpLinkLine(page) {
  var p = page || {}, list = function (k) { return Array.isArray(p[k]) ? p[k] : []; };
  var names = list('events').map(function (e) { return e.gone ? 'a deleted Event' : String(e.title || ''); })
    .concat(list('expos').map(function (e) { return e.gone ? 'a deleted Expo' : String(e.title || ''); }))
    .concat(list('orgs').map(function (o) { return o.gone ? 'a deleted Organization' : String(o.name || ''); }));
  return names.filter(Boolean).join(', ');
}

/** A page's updated line: "Updated May 2, 2026 by Dana Lee". */
function relKpUpdated(page) {
  var p = page || {};
  return ['Updated ', relDate(p.at), ' by ', p.by].join('');
}

/** The count line: "1 knowledge page." or "{n} knowledge pages."; with a search, "1 page matches “{q}”." or "{n} pages match “{q}”.". */
function relKpCount(n, q) {
  var s = String(q == null ? '' : q).trim();
  if (!s) return n === 1 ? '1 knowledge page.' : [n, ' knowledge pages.'].join('');
  return [n, n === 1 ? ' page matches “' : ' pages match “', s, '”.'].join('');
}

/** Whether every word (lowercase) is somewhere in a page's title, text or link line, case aside. */
function relKpMatch(page, words) {
  var p = page || {}, hay = [p.title, p.text, relKpLinkLine(p)].join(' ').toLowerCase();
  return (words || []).every(function (w) { return !w || hay.indexOf(String(w).toLowerCase()) !== -1; });
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-knowledge');
  if (!el) return;
  var KP = R.kp = R.kp || {};
  var KINDS = KP.kinds || { howto: 'How-to', policy: 'Policy', wrapup: 'Event wrap-up' };
  var PAGE = 25;
  var SEARCH = 'Search knowledge pages by title, text, Event or Organization';
  var HINT = 'A blank line starts a new paragraph. Start a line with ## for a heading, or - for a list. Web addresses become links.';
  var LEAVE = 'Leave without saving? What you typed will be lost.';
  var BAD = 'Not saved. Check the fields marked below.';
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var NOLOAD = 'Couldn’t load knowledge pages. Reload the page to try again.';
  var GONE = 'That page isn’t there any more.';
  var LISTS = [['events', 'Events', 'a deleted Event'], ['expos', 'Expos', 'a deleted Expo'], ['orgs', 'Organizations', 'a deleted Organization']];
  // the state: the pages (rows of rel/knowledge; null until loaded), the segment, the search, how many rows show, the
  // view ('list', 'page' or 'form'), the page open or being edited (0 for a new one), the row last opened (marked
  // current), the form's picks ({ events, expos, orgs } of IDs), the form as drawn (to tell typed changes), the names
  // of linked records the pickers don't list, and the latest load's number
  // the address the page was loaded with, when it was the Knowledge menu: the only visit that reads &kp_event, &kp_expo and &kp_org
  var START = null;
  try { START = new URLSearchParams(location.search); if (START.get('page') !== 'cic-knowledge') START = null; } catch (e) { START = null; }
  var S = { pages: null, seg: 'all', q: '', shown: PAGE, view: 'list', cur: 0, last: 0, picks: null, base: null, names: {}, seq: 0 };
  var $ = function (s, r) { return (r || el).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || el).querySelectorAll(s)); };

  /** The words of the search, lowercased. */
  function words() { return S.q.toLowerCase().trim().split(/\s+/).filter(Boolean); }

  /** The page with this ID, or null. */
  function pageOf(id) { return (S.pages || []).filter(function (p) { return p.id === id; })[0] || null; }

  /** Keeps the address in step: #kn-{id} while a page is open; with drop, the &kp_event, &kp_expo and &kp_org the page was loaded with go. */
  function address(id, drop) {
    try {
      var u = new URL(location.href);
      if (drop) ['kp_event', 'kp_expo', 'kp_org'].forEach(function (k) { u.searchParams.delete(k); });
      u.hash = id ? ['#kn-', id].join('') : '';
      history.replaceState(history.state, '', u.toString());
    } catch (e) { /* an old browser keeps the address as it was */ }
  }

  /** The words the reading view's status line says. */
  function say(msg) { $('#cic-rel-kp-status').textContent = msg || ''; }

  /** The segment buttons: All and each kind, each followed by its count (drawn by bars()). */
  function segs() {
    return [['all', 'All']].concat(Object.keys(KINDS).map(function (k) { return [k, KINDS[k]]; })).map(function (s) {
      return '<button type="button" class="button" data-kp-seg="' + relEsc(s[0]) + '" aria-pressed="false">' + relEsc(s[1]) + ' <span class="cic-rel__n"></span></button>';
    }).join('');
  }

  /**
   * The tab's frame, drawn on each visit: the list's view (search, segments and Add a page, the count line, which is the
   * tab's live region, and the list) and the view of one page or the form (the back link, the status line, drawn once
   * here so it stays through every redraw, and the page or form under it).
   */
  function frame() {
    el.innerHTML = '<div class="cic-rel-kp__home" id="cic-rel-kp-home">' +
      '<div class="cic-rel__search"><label for="cic-rel-kp-q" class="screen-reader-text">' + relEsc(SEARCH) + '</label>' +
      '<input type="search" id="cic-rel-kp-q" class="cic-rel__q" placeholder="' + relEsc(SEARCH) + '" autocomplete="off" spellcheck="false"></div>' +
      '<div class="cic-rel-kp__bar"><div class="cic-rel-kp__segs" role="group" aria-label="Kinds">' + segs() + '</div>' +
      '<button type="button" class="button button-primary" data-kp="add" id="cic-rel-kp-add">Add a page</button></div>' +
      '<p class="cic-rel__count" id="cic-rel-kp-count" role="status"></p>' +
      '<div class="cic-rel-kp__list" id="cic-rel-kp-list"></div></div>' +
      '<div class="cic-rel-kp__view" id="cic-rel-kp-view" hidden>' +
      '<p class="cic-rel-kp__back"><button type="button" class="cic-rel__link" data-kp="back">All knowledge pages</button></p>' +
      '<p class="cic-rel-kp__status" id="cic-rel-kp-status" role="status"></p>' +
      '<div id="cic-rel-kp-main"></div></div>';
  }

  /** The pages the search matches, newest Updated first (the route's order). */
  function found() {
    var w = words();
    return (S.pages || []).filter(function (p) { return relKpMatch(p, w); });
  }

  /** One page's row: its title (opening it), its kind, its link line and, on the right, its updated line. */
  function row(p) {
    var on = p.id === S.last, line = relKpLinkLine(p);
    return '<li class="cic-rel__row cic-rel-kp__row' + (on ? ' is-current' : '') + '"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><button type="button" class="cic-rel__name" data-kp="open" data-id="' + relEsc(p.id) + '"' + (on ? ' aria-current="true"' : '') + '>' + relEsc(p.title) + '</button></div>' +
      '<div class="cic-rel__chips"><span class="cic-rel__chip">' + relEsc(KINDS[p.kind] || p.kind) + '</span></div>' +
      (line ? '<div class="cic-rel__sub">' + relEsc(line) + '</div>' : '') + '</div>' +
      '<div class="cic-rel__side"><div>' + relEsc(relKpUpdated(p)) + '</div></div></li>';
  }

  /** "Show {n} more" under a list with more rows than show. */
  function more(rest) {
    return rest > 0 ? '<p class="cic-rel__more"><button type="button" class="button" data-kp="more">' + relEsc(['Show ', Math.min(rest, PAGE), ' more'].join('')) + '</button></p>' : '';
  }

  /** The segments' counts (over the pages the search matches) and which one is pressed. */
  function bars() {
    var all = found();
    $$('[data-kp-seg]').forEach(function (b) {
      var seg = b.getAttribute('data-kp-seg'), on = seg === S.seg;
      b.setAttribute('aria-pressed', String(on));
      b.classList.toggle('button-primary', on);
      $('.cic-rel__n', b).textContent = S.pages ? String(seg === 'all' ? all.length : all.filter(function (p) { return p.kind === seg; }).length) : '';
    });
  }

  /** Draws the count line and the list from the state: the segment's pages the search matches, the first S.shown of them. */
  function drawList() {
    bars();
    if (!S.pages) return;
    var list = found().filter(function (p) { return S.seg === 'all' || p.kind === S.seg; }), rest = list.length - S.shown, html;
    if (!S.pages.length) html = '<p class="cic-rel__empty">No knowledge pages yet.</p>';
    else if (!list.length) html = '<p class="cic-rel__empty">No knowledge pages match.</p>';
    else html = ['<ul class="cic-rel__rows">', list.slice(0, S.shown).map(row).join(''), '</ul>', more(rest)].join('');
    $('#cic-rel-kp-count').textContent = relKpCount(list.length, S.q);
    $('#cic-rel-kp-list').innerHTML = html;
  }

  /** Shows the list's view or the page's (with the form), and nothing of the other. */
  function view(v) {
    S.view = v;
    $('#cic-rel-kp-home').hidden = v !== 'list';
    $('#cic-rel-kp-view').hidden = v === 'list';
  }

  /** The Linked to list: "Event: {title}", "Expo: {title}" and "Organization: {name}" (a button to its panel), or a line saying there are none. */
  function links(p) {
    var items = [];
    (p.events || []).forEach(function (e) { items.push('<li>' + relEsc('Event: ' + (e.gone ? 'a deleted Event' : e.title)) + '</li>'); });
    (p.expos || []).forEach(function (e) { items.push('<li>' + relEsc('Expo: ' + (e.gone ? 'a deleted Expo' : e.title)) + '</li>'); });
    (p.orgs || []).forEach(function (o) {
      var known = !o.gone && R.data && R.data.orgs && R.data.orgs.some(function (x) { return x.id === o.id; });
      var name = known ? '<button type="button" class="cic-rel__link" data-open="org" data-id="' + relEsc(o.id) + '">' + relEsc(o.name) + '</button>' : relEsc(o.gone ? 'a deleted Organization' : o.name);
      items.push('<li>' + relEsc('Organization: ') + name + '</li>');
    });
    return items.length ? ['<ul class="cic-rel-kp__links">', items.join(''), '</ul>'].join('') : '<p class="cic-rel__sub">Not linked to an Event, Expo or Organization.</p>';
  }

  /** Shows one page in place of the list: its heading (which takes the focus), kind and updated line, Edit and Delete, the text and Linked to. */
  function openPage(id, focus) {
    var p = pageOf(id);
    if (!p) { showList(0); $('#cic-rel-kp-count').textContent = GONE; return; }
    S.cur = id;
    S.last = id;
    S.base = null;
    view('page');
    $('#cic-rel-kp-main').innerHTML = '<article class="cic-rel-kp__page" aria-labelledby="cic-rel-kp-title">' +
      '<h2 class="cic-rel-kp__title" id="cic-rel-kp-title" tabindex="-1">' + relEsc(p.title) + '</h2>' +
      '<p class="cic-rel-kp__meta"><span class="cic-rel__chip">' + relEsc(KINDS[p.kind] || p.kind) + '</span> ' + relEsc(relKpUpdated(p)) + '</p>' +
      '<p class="cic-rel-kp__acts"><button type="button" class="button" data-kp="edit">Edit</button> ' +
      '<button type="button" class="button-link cic-rel-kp__del" data-kp="delete">Delete</button></p>' +
      (p.text ? '<div class="cic-rel-kp__text">' + relKpFormat(p.text) + '</div>' : '') +
      '<h3 class="cic-rel-kp__h">Linked to</h3>' + links(p) + '</article>';
    address(id);
    if (focus !== false) $('#cic-rel-kp-title').focus();
  }

  /**
   * Shows the list again; with an ID, the focus goes to that page's row (marked current), shown even past Show more. Says
   * whether a row took the focus: none does without an ID, or when that page is no longer in the list.
   */
  function showList(id) {
    S.cur = 0;
    S.base = null;
    view('list');
    address(0);
    if (id) {
      var list = found().filter(function (p) { return S.seg === 'all' || p.kind === S.seg; }), at = -1;
      list.forEach(function (p, i) { if (p.id === id) at = i; });
      if (at >= S.shown) S.shown = (Math.floor(at / PAGE) + 1) * PAGE;
    }
    drawList();
    var b = id ? $(['#cic-rel-kp-list [data-kp="open"][data-id="', id, '"]'].join('')) : null;
    if (b) b.focus();
    return !!b;
  }

  /** The choices of one picker as [ id, label ]: Events and Expos from cicRel.kp ("{title}, {date}"), Organizations from the index, by name. */
  function choices(list) {
    if (list === 'orgs') {
      var orgs = ((R.data && R.data.orgs) || []).map(function (o) { return [o.id, o.name || '(No name)']; });
      return orgs.sort(function (a, b) { return String(a[1]).localeCompare(String(b[1])); });
    }
    return ((list === 'events' ? KP.events : KP.expos) || []).map(function (e) { return [e.id, e.date ? [e.title, relDate(e.date)].join(', ') : e.title]; });
  }

  /** A picked record's name: its picker's label, else the name the page's row has, else "a deleted …". */
  function nameOf(list, id) {
    var c = choices(list).filter(function (x) { return x[0] === id; })[0];
    if (c) return String(c[1]);
    var n = S.names[[list, id].join(':')];
    return n || LISTS.filter(function (l) { return l[0] === list; })[0][2];
  }

  /** One option of a select. */
  function opt(v, label, on) { return '<option value="' + relEsc(v) + '"' + (on ? ' selected' : '') + '>' + relEsc(label) + '</option>'; }

  /** One picker: its select (Choose… and what isn't picked yet) with Add, then each pick as a chip with Remove. */
  function picker(l) {
    var list = l[0], id = ['cic-rel-kp-f-', list].join(''), picked = S.picks[list];
    var options = choices(list).filter(function (c) { return picked.indexOf(c[0]) === -1; }).map(function (c) { return opt(c[0], c[1], false); }).join('');
    var chips = picked.map(function (v) {
      var name = nameOf(list, v);
      return '<li class="cic-rel-kp__chip"><span>' + relEsc(name) + '</span> <button type="button" class="button-link" data-kp="unpick" data-list="' + relEsc(list) + '" data-id="' + relEsc(v) + '" aria-label="' + relEsc(['Remove', name].join(' ')) + '">Remove</button></li>';
    }).join('');
    return '<div class="cic-rel-p__field cic-rel-kp__picker" data-name="' + relEsc(list) + '"><label for="' + relEsc(id) + '">' + relEsc(l[1]) + '</label>' +
      '<div class="cic-rel-kp__pick"><select id="' + relEsc(id) + '"><option value="">Choose…</option>' + options + '</select> ' +
      '<button type="button" class="button" data-kp="pick" data-list="' + relEsc(list) + '">Add</button></div>' +
      (chips ? '<ul class="cic-rel-kp__chips">' + chips + '</ul>' : '') + '</div>';
  }

  /** What the form holds: title, kind, text and the picks, as the typed-changes test compares them. */
  function values() {
    var f = $('[data-kp-form]');
    if (!f) return null;
    return { title: f.elements.title.value, kind: f.elements.kind.value, text: f.elements.text.value, events: S.picks.events.slice(), expos: S.picks.expos.slice(), orgs: S.picks.orgs.slice() };
  }

  /** Whether the form has changes not saved. */
  function typed() {
    return S.view === 'form' && !!S.base && JSON.stringify(values()) !== JSON.stringify(S.base);
  }

  /** Whether it is fine to put the form away: nothing typed, or staff agree to lose it. */
  function leave() {
    return !typed() || window.confirm(LEAVE);
  }

  /**
   * Opens the form at the tab's width, for the open page (Edit) or a new one (p null; prefill is { events, expos, orgs }
   * of IDs and a kind). The Title field takes the focus.
   */
  function openForm(p, prefill) {
    var d = p || { title: '', kind: (prefill && prefill.kind) || 'howto', text: '' };
    S.cur = p ? p.id : 0;
    S.rev = p ? (p.rev || 0) : 0; // the version this form edits: a save from it is refused once someone else saved
    S.names = {};
    S.picks = { events: [], expos: [], orgs: [] };
    if (p) {
      (p.events || []).forEach(function (e) { S.picks.events.push(e.id); S.names[['events', e.id].join(':')] = e.gone ? '' : e.title; });
      (p.expos || []).forEach(function (e) { S.picks.expos.push(e.id); S.names[['expos', e.id].join(':')] = e.gone ? '' : e.title; });
      (p.orgs || []).forEach(function (o) { S.picks.orgs.push(o.id); S.names[['orgs', o.id].join(':')] = o.gone ? '' : o.name; });
    } else if (prefill) {
      LISTS.forEach(function (l) { S.picks[l[0]] = (prefill[l[0]] || []).slice(); });
    }
    view('form');
    say('');
    var kinds = Object.keys(KINDS).map(function (k) { return opt(k, KINDS[k], k === d.kind); }).join('');
    S.base = null;
    $('#cic-rel-kp-main').innerHTML = '<form class="cic-rel-kp__form" data-kp-form novalidate>' +
      '<h2 class="cic-rel-kp__title" id="cic-rel-kp-title" tabindex="-1">' + relEsc(p ? ['Edit', p.title].join(' ') : 'Add a page') + '</h2>' +
      field(['Title', 'title'], '<input type="text" id="cic-rel-kp-f-title" name="title" value="' + relEsc(d.title) + '" maxlength="200">') +
      field(['Kind', 'kind'], '<select id="cic-rel-kp-f-kind" name="kind">' + kinds + '</select>') +
      field(['Text', 'text'], '<textarea id="cic-rel-kp-f-text" name="text" rows="14" aria-describedby="cic-rel-kp-f-text-hint">' + relEsc(d.text) + '</textarea>' +
        '<p class="cic-rel-p__help" id="cic-rel-kp-f-text-hint">' + relEsc(HINT) + '</p>') +
      LISTS.map(picker).join('') +
      '<p class="cic-rel-p__formerr" hidden></p>' +
      '<p class="cic-rel-p__btns"><button type="submit" class="button button-primary">Save page</button> <button type="button" class="button" data-kp="cancel">Cancel</button></p></form>';
    S.base = values();
    $('#cic-rel-kp-f-title').focus();
  }

  /** A labelled field of the form; l is [ label, name ], the refusals go in it. */
  function field(l, control) {
    return '<div class="cic-rel-p__field" data-name="' + relEsc(l[1]) + '"><label for="' + relEsc(['cic-rel-kp-f-', l[1]].join('')) + '">' + relEsc(l[0]) + '</label>' + control + '</div>';
  }

  /** Draws one picker again (after Add or Remove), the focus on its select. */
  function redrawPicker(list) {
    var box = $(['[data-kp-form] [data-name="', list, '"]'].join(''));
    if (!box) return;
    box.outerHTML = picker(LISTS.filter(function (l) { return l[0] === list; })[0]);
    $(['#cic-rel-kp-f-', list].join('')).focus();
  }

  /** Fetches GET rel/knowledge and draws the list (on screen or not). Only the latest request draws. Resolves true when it loaded. */
  function load() {
    var n = ++S.seq;
    return R.api('rel/knowledge').then(function (d) {
      if (n !== S.seq) return false;
      S.pages = Array.isArray(d.pages) ? d.pages : [];
      drawList();
      return true;
    }, function () {
      if (n !== S.seq) return false;
      $('#cic-rel-kp-count').textContent = NOLOAD; // the count line is the tab's live region, so the failure is announced
      $('#cic-rel-kp-list').innerHTML = '<p class="cic-rel__empty">' + relEsc(NOLOAD) + '</p>';
      return false;
    });
  }

  /** Puts a saved page into the list of pages, newest Updated first (then title, then ID), as the route orders them. */
  function keep(page) {
    S.pages = (S.pages || []).filter(function (p) { return p.id !== page.id; }).concat([page]);
    S.pages.sort(function (a, b) {
      if (a.at !== b.at) return a.at < b.at ? 1 : -1;
      var t = String(a.title).toLowerCase().localeCompare(String(b.title).toLowerCase());
      return t || a.id - b.id;
    });
  }

  /**
   * Saves the form: POST rel/knowledge (new) or rel/knowledge/{id}. A refusal goes under its fields; on success the page
   * shows, "Saved." in the status line. Any other failure says so in the status line and gives the focus back to the
   * button that had it (the buttons are disabled while the request runs). A 404 is the page gone or a record newly linked
   * gone, which the answer doesn't tell apart, so it loads the list again; the form stays so what was typed isn't lost.
   */
  function save(form) {
    var d = values(), buttons = $$('button', form).filter(function (b) { return !b.disabled; }), had = document.activeElement;
    var body = { title: d.title, kind: d.kind, text: d.text, events: d.events.join(','), expos: d.expos.join(','), orgs: d.orgs.join(',') };
    if (S.cur) body.rev = S.rev;
    relClearErrors(form);
    say('Saving…');
    buttons.forEach(function (b) { b.disabled = true; });
    R.api(S.cur ? ['rel/knowledge', S.cur].join('/') : 'rel/knowledge', { body: body }).then(function (r) {
      buttons.forEach(function (b) { b.disabled = false; });
      keep(r.page);
      openPage(r.page.id);
      say('Saved.');
      load();
    }, function (e) {
      buttons.forEach(function (b) { b.disabled = false; });
      var fields = e.data && e.data.fields;
      if (e.status === 400 && fields && typeof fields === 'object') { say(BAD); relShowErrors(form, fields); return; }
      if (e.status === 409) { say(e.message); } // someone else saved: the form stays, with what was typed
      else if (e.status === 404) { say(e.message); load(); } else say(FAIL);
      if (had && had.isConnected && buttons.indexOf(had) !== -1) had.focus();
    });
  }

  /** Takes a page off the list of pages (one that has gone, or was deleted). */
  function drop(id) {
    S.pages = (S.pages || []).filter(function (x) { return x.id !== id; });
    if (S.last === id) S.last = 0;
  }

  /**
   * Deletes the open page after a confirm, then shows the list ("Page deleted.") with the focus on Add a page. A page
   * already gone (404) shows the list the same way, saying so; any other failure says so and gives the focus back to Delete.
   */
  function remove() {
    var p = pageOf(S.cur), id = S.cur;
    if (!p || !window.confirm(['Delete “', p.title, '”? This can’t be undone.'].join(''))) return;
    var b = $('[data-kp="delete"]');
    if (b) b.disabled = true;
    say('Deleting…');
    function gone(msg) {
      drop(id);
      S.last = 0;
      say('');
      showList(0);
      $('#cic-rel-kp-count').textContent = msg;
      $('#cic-rel-kp-add').focus();
      load().then(function (ok) { if (ok && S.view === 'list') $('#cic-rel-kp-count').textContent = msg; });
    }
    R.api(['rel/knowledge', id].join('/'), { method: 'DELETE' }).then(function () { gone('Page deleted.'); }, function (e) {
      if (e.status === 404) { gone(GONE); return; }
      if (b) { b.disabled = false; b.focus(); }
      say(FAIL);
    });
  }

  /**
   * What the address asks for once the pages are in: on the visit the page was loaded with (page=cic-knowledge), &kp_event,
   * &kp_expo or &kp_org opens Add a page with that record chosen (when the pickers list it) and leaves the address;
   * #kn-{id} opens that page; otherwise the list. The names are the tab's own: Tasks keeps its &event and &expo filter
   * in the address, and they stay there, untouched, for when staff go back to it. A later visit doesn't read them either.
   */
  function route() {
    var sp = START, m = /^#kn-(\d+)$/.exec(location.hash), pre = { events: [], expos: [], orgs: [] }, any = false;
    START = null;
    if (sp) {
      [['kp_event', 'events'], ['kp_expo', 'expos'], ['kp_org', 'orgs']].forEach(function (k) {
        var raw = sp.get(k[0]);
        if (raw === null) return;
        any = true;
        var id = parseInt(raw, 10) || 0;
        if (id && choices(k[1]).some(function (c) { return c[0] === id; })) pre[k[1]].push(id);
      });
    }
    if (any) {
      pre.kind = pre.events.length || pre.expos.length ? 'wrapup' : 'howto';
      address(0, true);
      openForm(null, pre);
      return;
    }
    if (m) return openPage(parseInt(m[1], 10));
    showList(0);
  }

  /** Called by relationships.js each time the tab opens: draws the frame, then loads the pages (and waits for the index) and shows what the address asks for. */
  function show() {
    frame();
    S.pages = null;
    S.q = '';
    S.seg = 'all';
    S.shown = PAGE;
    S.cur = 0;
    S.last = 0;
    S.base = null;
    view('list');
    bars();
    $('#cic-rel-kp-list').innerHTML = '<p class="cic-rel__empty">Loading…</p>';
    Promise.all([load(), R.ready]).then(function (r) { if (r[0]) route(); });
  }

  var actions = {
    open: function (id) { say(''); openPage(id); },
    back: function () {
      if (!leave()) return;
      if (!showList(S.last)) $('#cic-rel-kp-add').focus();
    },
    add: function () { S.cur = 0; openForm(null, null); },
    edit: function () { var p = pageOf(S.cur); if (p) openForm(p, null); },
    cancel: function () {
      if (!leave()) return;
      if (S.cur && pageOf(S.cur)) { openPage(S.cur); return; }
      showList(0);
      $('#cic-rel-kp-add').focus();
    },
    'delete': remove,
    more: function () {
      var from = S.shown;
      S.shown += PAGE;
      drawList();
      var next = $$('#cic-rel-kp-list [data-kp="open"]')[from];
      if (next) next.focus();
    },
    pick: function (id, t) {
      var list = t.getAttribute('data-list'), sel = $(['#cic-rel-kp-f-', list].join('')), v = sel ? parseInt(sel.value, 10) || 0 : 0;
      if (!v) { if (sel) sel.focus(); return; }
      if (S.picks[list].indexOf(v) === -1) S.picks[list].push(v);
      redrawPicker(list);
    },
    unpick: function (id, t) {
      var list = t.getAttribute('data-list');
      S.picks[list] = S.picks[list].filter(function (x) { return x !== id; });
      redrawPicker(list);
    }
  };

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-kp], [data-kp-seg]');
    if (!t || !el.contains(t) || t.disabled) return;
    if (t.hasAttribute('data-kp-seg')) {
      S.seg = t.getAttribute('data-kp-seg');
      S.shown = PAGE;
      drawList();
      return;
    }
    var f = actions[t.getAttribute('data-kp')];
    if (f) f(parseInt(t.getAttribute('data-id'), 10) || 0, t);
  });

  el.addEventListener('submit', function (ev) {
    var form = ev.target.closest('[data-kp-form]');
    if (!form) return;
    ev.preventDefault();
    save(form);
  });

  var timer;
  el.addEventListener('input', function (ev) {
    if (ev.target.id !== 'cic-rel-kp-q') return;
    clearTimeout(timer);
    timer = setTimeout(function () { S.q = ev.target.value; S.shown = PAGE; drawList(); }, 150);
  });

  // a link to #kn-{id} on this page (the Organization panel's fold, opened from this tab) opens that page
  window.addEventListener('hashchange', function () {
    var m = /^#kn-(\d+)$/.exec(location.hash);
    if (!m || el.hidden || !S.pages) return;
    if (!leave()) { address(S.cur); return; }
    say('');
    openPage(parseInt(m[1], 10));
  });

  /** The address's hash for what the tab shows, for the Organization panel to put back when it closes: #kn-{id} while a page is open (or being changed), otherwise ''. */
  function hash() {
    return !el.hidden && S.cur ? ['#kn-', S.cur].join('') : '';
  }

  // the tabs are menu links that load a new page: leaving with typed changes asks first, with the browser's own question
  window.addEventListener('beforeunload', function (ev) {
    if (!typed()) return;
    ev.preventDefault();
    ev.returnValue = '';
  });

  R.kp.show = show;
  R.kp.hash = hash;
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
