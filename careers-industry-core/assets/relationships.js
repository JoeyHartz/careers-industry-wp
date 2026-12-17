/*! Careers & Industry Core: the Relationships app's lists and search, drawn in Organizations' tabs (inc/relationships/page.php). Its data comes from ci/v1/rel/index (inc/relationships/rest.php); the side panel is relationships-panel.js, the Contacts tab's To link list relationships-people.js, Jobs › Saved and New prospects relationships-saved.js and the Knowledge tab relationships-knowledge.js. */

/* The shared helpers. They are top-level so relationships-panel.js can use them and dev/checks.php can lift and run them. */

/** Text made safe to put in HTML: & < > " and ' as entities. */
function relEsc(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
}

/** Whether every word of the search q is somewhere in find. Case and extra spaces don't matter; an empty search matches. */
function relMatch(find, q) {
  var words = String(q == null ? '' : q).toLowerCase().trim().split(/\s+/), hay = String(find == null ? '' : find).toLowerCase();
  for (var i = 0; i < words.length; i++) {
    if (words[i] && hay.indexOf(words[i]) === -1) return false;
  }
  return true;
}

/** Whole days from one Y-m-d to another, counted in UTC so a clock change can't make a day of 23 or 25 hours. */
function relDays(from, to) {
  var a = String(from).split('-'), b = String(to).split('-');
  return Math.round((Date.UTC(+b[0], b[1] - 1, +b[2]) - Date.UTC(+a[0], a[1] - 1, +a[2])) / 86400000);
}

/** The last touchpoint line for a row or a panel: "Last touchpoint 3 months ago", or "No touchpoints yet". */
function relSince(last, today) {
  if (!last) return 'No touchpoints yet';
  var n = relDays(last, today);
  if (!(n > 0)) return 'Last touchpoint today';
  if (n === 1) return 'Last touchpoint 1 day ago';
  if (n < 60) return 'Last touchpoint ' + n + ' days ago';
  var months = Math.round(n / 30.4), years = Math.round(n / 365);
  return n < 730 ? 'Last touchpoint ' + months + ' months ago' : 'Last touchpoint ' + years + ' years ago';
}

/** A Y-m-d as an AP date: "Dec. 4, 2026", "Sept. 9, 2026", "June 1, 2026". '' for anything else. */
function relDate(ymd) {
  var p = String(ymd || '').split('-');
  var m = ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'][p[1] - 1];
  return m && p[2] ? m + ' ' + parseInt(p[2], 10) + ', ' + p[0] : '';
}

/** A Y-m-d as a task line writes it: relDate() without the year when it is the year of today ("Dec. 20"), with it otherwise ("Jan. 2, 2027"). */
function relTaskDate(ymd, today) {
  var s = relDate(ymd);
  return s && String(ymd).slice(0, 4) === String(today).slice(0, 4) ? s.replace(/, \d+$/, '') : s;
}

/**
 * A task's due line, as cic_task_due_line() writes it: "Done Dec. 5" when done, else "No due date", "Due today", "Due tomorrow",
 * "Overdue since Dec. 3" or "Due Dec. 20". The task is a row ({ due, status, doneOn }) of the task routes.
 */
function relDueLine(task, today) {
  var due = String(task.due || '');
  if (task.status === 'done') return ('Done ' + relTaskDate(task.doneOn, today)).trim();
  if (!due) return 'No due date';
  var n = relDays(today, due);
  if (n === 0) return 'Due today';
  if (n === 1) return 'Due tomorrow';
  return (n < 0 ? 'Overdue since ' : 'Due ') + relTaskDate(due, today);
}

/** Whether an Organization is quiet: Partner or Engaged, with no touchpoint in the last 90 days, or none at all. */
function relQuiet(org, today) {
  return (org.rel === 'partner' || org.rel === 'engaged') && (!org.last || relDays(org.last, today) >= 90);
}

/**
 * An Organization row's counts: "2 Contacts · 3 Members · 1 job · 2 proposals", leaving out any that are 0, and the
 * Contacts unless full (Manage relationships). '' when all are 0.
 */
function relOrgCounts(o, full) {
  var one = function (n, a, b) { n = parseInt(n, 10) || 0; return n ? n + ' ' + (n === 1 ? a : b) : ''; };
  return [full ? one(o.contacts, 'Contact', 'Contacts') : '', one(o.members, 'Member', 'Members'), one(o.jobs, 'job', 'jobs'), one(o.props, 'proposal', 'proposals')]
    .filter(Boolean).join(' · ');
}

/** A Contact's class line: "GD ’19" or "ID ’05" with a degree, "Class of 2019" without one, '' with no class year. */
function relClassLine(c) {
  var y = String(c.classYear || ''), yy = y.slice(-2);
  if (!y) return '';
  var d = c.degree === 'gd' || c.degree === 'id' ? c.degree.toUpperCase() : '';
  return d ? d + ' ’' + yy : 'Class of ' + y;
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};

  /** Calls a ci/v1/ route as account.js's api() does; rejects with an Error carrying .status and .data. */
  R.api = function (path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, body;
    if (opts.body) { h['Content-Type'] = 'application/json'; body = JSON.stringify(opts.body); }
    if (R.nonce) h['X-WP-Nonce'] = R.nonce;
    return fetch(String(R.rest || '') + path, { method: opts.method || (body ? 'POST' : 'GET'), headers: h, body: body, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (d) {
          if (r.ok) return d;
          var st = r.status, e = new Error((d && d.message) || ('Something went wrong (' + st + ').'));
          e.status = st;
          e.data = (d && d.data) || {};
          throw e;
        });
      });
  };

  var root = document.getElementById('cic-rel');
  if (!root) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var TODAY = R.today || '';
  var REL = R.rels || {};
  var TYPE = R.types || { employer: 'Employer', community: 'Community' };
  var PAGE = 100;
  // without Manage relationships (R.full false) the list is the plain one: no relationship segments, no Contacts
  var FULL = R.full !== false;
  var SEGS = {
    orgs: FULL ? [['active', 'Active'], ['partners', 'Partners'], ['prospects', 'Prospects'], ['quiet', 'Quiet 90+ days'], ['tasks', 'Open tasks'], ['dormant', 'Dormant'], ['all', 'All']]
      : [['all', 'All'], ['listed', 'Listed'], ['asked', 'Asked to be listed']],
    contacts: [['all', 'All'], ['alumni', 'Alumni'], ['account', 'With an account'], ['tolink', 'To link']]
  };
  // the lists whose rows can be selected for Bulk actions (relationships-bulk.js): orgRow() and contactRow() call pickCell() and rowActs()
  var BULK = ['orgs', 'contacts'];
  var TYPES = [['all', 'All types'], ['employer', 'Employers'], ['community', 'Community']];
  var EMPTY = {
    search: FULL ? 'No Organization or Contact matches that search. Check the spelling, or search by email or employer.' : 'No Organization matches that search. Check the spelling, or search by email domain or member.',
    orgs: 'No Organizations here. Choose All to see every one.',
    contacts: 'No Contacts here. Choose All to see every one.'
  };
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var S = { tab: 'orgs', q: '', seg: { orgs: FULL ? 'active' : 'all', contacts: 'all' }, type: 'all', tag: '', year: '', shown: PAGE, data: null, byOrg: {} };
  var qEl = $('#cic-rel-q'), barsEl = $('#cic-rel-bars'), countEl = $('#cic-rel-count'), listEl = $('#cic-rel-list'), bodyEl = $('#cic-rel-body'), ioEl = $('#cic-rel-io'), tasksEl = $('#cic-rel-tasks'), plansEl = $('#cic-rel-plans'), savedEl = $('#cic-rel-saved'), kpEl = $('#cic-rel-knowledge');
  var TABS = FULL ? ['tasks', 'orgs', 'contacts', 'io', 'plans', 'saved', 'knowledge'] : ['orgs'];
  /** Whether a tab has a panel of its own (drawn by another script), not the lists. */
  function own(tab) { return tab === 'io' || tab === 'tasks' || tab === 'plans' || tab === 'saved' || tab === 'knowledge'; }

  /** Whether a record is in a segment. To link holds people, not Contacts: relationships-people.js draws it. */
  function inSeg(kind, seg, x) {
    if (seg === 'all') return true;
    if (seg === 'tolink') return false;
    if (kind === 'contacts') return seg === 'alumni' ? !!x.classYear : seg === 'account' ? !!x.connected : false;
    if (seg === 'listed' || seg === 'asked') return x.listed === seg;
    if (seg === 'active') return x.rel === 'partner' || x.rel === 'engaged';
    if (seg === 'quiet') return relQuiet(x, TODAY);
    if (seg === 'tasks') return (x.tasks || 0) > 0;
    return { partners: 'partner', prospects: 'prospect', dormant: 'dormant' }[seg] === x.rel;
  }

  /** A list's records that pass its filters (type for Organizations; tag and class year for Contacts). */
  function filtered(kind) {
    var all = S.data ? S.data[kind] : [];
    return all.filter(function (x) {
      if (kind === 'orgs') return S.type === 'all' || x.type === S.type;
      return (!S.tag || (x.tags || []).indexOf(S.tag) !== -1) && (!S.year || x.classYear === S.year);
    });
  }

  /**
   * One Organization's row: its name (which opens its page), type and location; its Relationship, level and quiet chips
   * with Manage relationships, then Listed (or Asked to be listed) and In the Strip; on the right, its Contacts (with
   * Manage relationships) and Members, jobs and proposals (relOrgCounts()), then the last touchpoint (with Manage relationships).
   * On the Organizations tab (searching there included) the row can be selected for Bulk actions: pickCell() before it
   * and rowActs() under its name.
   */
  function orgRow(o) {
    var sub = [TYPE[o.type] || TYPE.employer, o.loc].filter(Boolean).join(' · '), chips = '';
    if (FULL) {
      chips = '<span class="cic-rel__chip is-' + relEsc(o.rel) + '">' + relEsc(REL[o.rel] || o.rel) + '</span>';
      if (o.rel === 'partner' && o.level) chips += '<span class="cic-rel__level">' + relEsc(o.level) + '</span>';
      if (relQuiet(o, TODAY)) chips += '<span class="cic-rel__chip is-quiet">90+ days quiet</span>';
    }
    if (o.listed) chips += '<span class="cic-rel__chip is-site">' + (o.listed === 'listed' ? 'Listed' : 'Asked to be listed') + '</span>';
    if (o.strip) chips += '<span class="cic-rel__chip is-site">In the Strip</span>';
    var counts = relOrgCounts(o, FULL), id = relEsc(o.id), name = relEsc(o.name || '(No name)');
    var box = pickCell('orgs', o.id, o.name), acts = rowActs('orgs', o.id, o.name);
    return '<li class="cic-rel__row' + (box ? ' is-pick' : '') + '" data-kind="orgs">' + box + '<div class="cic-rel__main">' +
      '<button type="button" class="cic-rel__name" data-open="org" data-id="' + id + '">' + name + '</button>' +
      '<div class="cic-rel__sub">' + relEsc(sub) + '</div>' + (chips ? '<div class="cic-rel__chips">' + chips + '</div>' : '') + acts + '</div>' +
      '<div class="cic-rel__side">' + (counts ? '<div>' + relEsc(counts) + '</div>' : '') +
      (FULL ? '<div class="cic-rel__last">' + relEsc(relSince(o.last, TODAY)) + '</div>' : '') + '</div></li>';
  }

  /** Whether a row of the list kind can be selected for Bulk actions: the open tab is that list and it has them (BULK). */
  function bulkOn(kind) {
    return !!R.bulk && S.tab === kind && BULK.indexOf(kind) !== -1;
  }

  /**
   * The checkbox before a row of the list kind ('orgs', 'contacts'), ticked when cicRel.bulk has it picked, with its
   * visually hidden "Select {name}" label; '' when bulkOn(kind) is false.
   */
  function pickCell(kind, id, name) {
    if (!bulkOn(kind)) return '';
    var i = relEsc(id), n = relEsc(name || '(No name)'), box = 'cic-rel-pick-' + relEsc(kind) + '-' + i;
    return '<div class="cic-rel__pickc"><input type="checkbox" class="cic-rel__pick" id="' + box + '" data-pick="' + relEsc(kind) + '" value="' + i + '"' + (R.bulk.isPicked(kind, id) ? ' checked' : '') + '>' +
      '<label class="screen-reader-text" for="' + box + '">Select ' + n + '</label></div>';
  }

  /**
   * The row actions under a row's name, Open | Move to Trash (relationships-bulk.js moves it), each with the row's name as
   * screen-reader text so every row's buttons have their own name; '' when bulkOn(kind) is false.
   */
  function rowActs(kind, id, name) {
    if (!bulkOn(kind)) return '';
    var i = relEsc(id), n = relEsc(name || '(No name)'), sr = '<span class="screen-reader-text"> ' + n + '</span>';
    return '<div class="cic-rel__acts"><button type="button" class="button-link" data-open="' + (kind === 'orgs' ? 'org' : 'contact') + '" data-id="' + i + '">Open' + sr + '</button> | ' +
      '<button type="button" class="button-link button-link-delete" data-trash="' + relEsc(kind) + '" data-id="' + i + '" data-name="' + n + '">Move to Trash' + sr + '</button></div>';
  }

  /**
   * One Contact's row. The Organization is a button that opens its panel, when it is in the list. On the Contacts tab
   * (searching there included) the row can be selected for Bulk actions: pickCell() before it and rowActs() at the end
   * of its main part.
   */
  function contactRow(c) {
    var cls = relClassLine(c), org = '', work, chips = '';
    var box = pickCell('contacts', c.id, c.name), acts = rowActs('contacts', c.id, c.name);
    if (c.org && S.byOrg[c.org]) org = '<button type="button" class="cic-rel__link" data-open="org" data-id="' + relEsc(c.org) + '">' + relEsc(c.orgName) + '</button>';
    else if (c.org) org = relEsc(c.orgName);
    work = c.title && org ? relEsc(c.title) + ' at ' + org : c.title ? relEsc(c.title) : org;
    (c.tags || []).forEach(function (t) { chips += '<span class="cic-rel__tag">' + relEsc(t) + '</span>'; });
    if (c.connected) chips += '<span class="cic-rel__chip is-account">Account</span>';
    else if (c.confirm) chips += '<span class="cic-rel__chip is-confirm">Account to confirm</span>';
    return '<li class="cic-rel__row' + (box ? ' is-pick' : '') + '" data-kind="contacts">' + box + '<div class="cic-rel__main">' +
      '<div class="cic-rel__line"><button type="button" class="cic-rel__name" data-open="contact" data-id="' + relEsc(c.id) + '">' + relEsc(c.name || '(No name)') + '</button>' +
      (cls ? ' <span class="cic-rel__class">' + relEsc(cls) + '</span>' : '') + '</div>' +
      (work ? '<div class="cic-rel__sub">' + work + '</div>' : '') +
      (c.email ? '<div class="cic-rel__email">' + relEsc(c.email) + '</div>' : '') +
      (chips ? '<div class="cic-rel__chips">' + chips + '</div>' : '') + acts + '</div>' +
      '<div class="cic-rel__side"><div class="cic-rel__last">' + relEsc(relSince(c.last, TODAY)) + '</div></div></li>';
  }

  /** A list's rows, the first S.shown of them, then "Show {n} more" when there are more. */
  function rows(kind, list) {
    var row = kind === 'orgs' ? orgRow : contactRow, rest = list.length - S.shown, more = Math.min(rest, PAGE);
    var html = list.slice(0, S.shown).map(row).join('');
    return '<ul class="cic-rel__rows">' + html + '</ul>' +
      (rest > 0 ? '<p class="cic-rel__more"><button type="button" class="button" data-more="' + relEsc(kind) + '">Show ' + more + ' more</button></p>' : '');
  }

  /** The segment bar and filters of the open tab, drawn again when the tab or the data changes. */
  function drawBars() {
    if (own(S.tab)) return;
    var kind = S.tab, d = S.data || { tags: [], years: [] };
    if (S.tag && d.tags.indexOf(S.tag) === -1) S.tag = '';
    if (S.year && d.years.indexOf(S.year) === -1) S.year = '';
    var segs = SEGS[kind].map(function (s) { return '<button type="button" class="button" data-seg="' + relEsc(s[0]) + '" aria-pressed="false">' + relEsc(s[1]) + ' <span class="cic-rel__n"></span></button>'; }).join('');
    var html = '<div class="cic-rel__segs" role="group" aria-label="' + (kind === 'contacts' ? 'Contacts' : FULL ? 'Relationship' : 'Listing') + '">' + segs + '</div>';
    if (kind === 'orgs') {
      var types = TYPES.map(function (t) { return '<button type="button" class="button" data-type="' + relEsc(t[0]) + '" aria-pressed="false">' + relEsc(t[1]) + '</button>'; }).join('');
      html += '<div class="cic-rel__filters" role="group" aria-label="Type">' + types + '</div>';
    } else {
      var opt = function (v, label, on) { return '<option value="' + relEsc(v) + '"' + (on ? ' selected' : '') + '>' + relEsc(label) + '</option>'; };
      var tags = d.tags.map(function (t) { return opt(t, t, t === S.tag); }).join(''), years = d.years.map(function (y) { return opt(y, y, y === S.year); }).join('');
      html += '<div class="cic-rel__filters">' +
        '<label class="screen-reader-text" for="cic-rel-tag">Tag</label><select id="cic-rel-tag" data-filter="tag">' + opt('', 'Any tag', !S.tag) + tags + '</select>' +
        '<label class="screen-reader-text" for="cic-rel-year">Class year</label><select id="cic-rel-year" data-filter="year">' + opt('', 'Any class year', !S.year) + years + '</select></div>';
    }
    barsEl.innerHTML = html;
  }

  /**
   * Sets the segment counts and which segment and type are pressed. While searching, the bars show as inactive. To link is
   * counted from the index's toLink, with no count when nobody is held; its list has no use for the tag and class year filters.
   */
  function syncBars() {
    var kind = S.tab, list = filtered(kind);
    $$('[data-seg]', barsEl).forEach(function (b) {
      var seg = b.getAttribute('data-seg');
      b.setAttribute('aria-pressed', String(seg === S.seg[kind]));
      b.classList.toggle('button-primary', seg === S.seg[kind]);
      $('.cic-rel__n', b).textContent = seg === 'tolink' ? (S.data && S.data.toLink ? String(S.data.toLink) : '') : String(list.filter(function (x) { return inSeg(kind, seg, x); }).length);
    });
    $$('.cic-rel__filters', barsEl).forEach(function (f) { f.hidden = kind === 'contacts' && S.seg.contacts === 'tolink'; });
    $$('[data-type]', barsEl).forEach(function (b) {
      var on = b.getAttribute('data-type') === S.type;
      b.setAttribute('aria-pressed', String(on));
      b.classList.toggle('button-primary', on);
    });
    barsEl.classList.toggle('is-idle', !!S.q.trim());
  }

  /** The ids of a list's records. */
  function ids(list) { return list.map(function (x) { return x.id; }); }

  /**
   * Draws the count line and the list from the state: one search over both lists, or the open tab's segment and filters.
   * The Contacts tab's To link segment is handed to cicRel.people.show() (relationships-people.js), which draws both.
   * Then tells cicRel.bulk (relationships-bulk.js) the open tab's kind when it has Bulk actions (BULK), else '', which
   * hides the bar, with the ids drawn and the ids matching: the list the count line counts (while searching, the open
   * tab's kind's matches).
   */
  function render() {
    if (!S.data || own(S.tab)) return;
    syncBars();
    var q = S.q.trim(), html, count, bk = BULK.indexOf(S.tab) !== -1 ? S.tab : '', match = [];
    if (!q && S.tab === 'contacts' && S.seg.contacts === 'tolink') {
      if (R.bulk) R.bulk.sync('', [], []);
      if (R.people && typeof R.people.show === 'function') R.people.show(listEl, countEl);
      return;
    }
    if (q) {
      var os = S.data.orgs.filter(function (x) { return relMatch(x.find, q); });
      var cs = S.data.contacts.filter(function (x) { return relMatch(x.find, q); }), n = os.length + cs.length;
      match = S.tab === 'orgs' ? os : S.tab === 'contacts' ? cs : [];
      count = n + (n === 1 ? ' match' : ' matches') + ' for “' + q + '”';
      html = n ? (os.length ? '<h2 class="cic-rel__h">Organizations</h2>' + rows('orgs', os) : '') + (cs.length ? '<h2 class="cic-rel__h">Contacts</h2>' + rows('contacts', cs) : '')
        : '<p class="cic-rel__empty">' + relEsc(EMPTY.search) + '</p>';
    } else {
      var kind = S.tab, seg = S.seg[kind], total = S.data[kind].length;
      var list = filtered(kind).filter(function (x) { return inSeg(kind, seg, x); }), shown = list.length;
      count = shown + ' of ' + total + (kind === 'orgs' ? ' Organizations' : ' Contacts');
      html = list.length ? rows(kind, list) : '<p class="cic-rel__empty">' + relEsc(EMPTY[kind]) + '</p>';
      match = list;
    }
    if (countEl.textContent !== count) countEl.textContent = count; // the same words again (a reload after a Bulk action) aren't announced again
    listEl.innerHTML = html;
    if (R.bulk) R.bulk.sync(bk, ids(match.slice(0, S.shown)), ids(match));
  }

  /**
   * Shows the region the address's tab names, once, as the page starts: Tasks (cicRel.tasks.show()), the Organizations
   * list, the Contacts list, Import and export (cicRel.io.show()), Plan templates (cicRel.plans.show()), Saved jobs
   * (cicRel.saved.show()) or Knowledge (cicRel.kp.show()). The admin menu and the tab row above the page (cic_hub_nav())
   * are the tabs, so moving to another one loads a new page. A tab the app doesn't have (any but the Organizations list
   * without Manage relationships) shows the list.
   */
  function showTab(tab) {
    S.tab = TABS.indexOf(tab) === -1 ? 'orgs' : tab;
    var io = S.tab === 'io', tasks = S.tab === 'tasks', plans = S.tab === 'plans', saved = S.tab === 'saved', kp = S.tab === 'knowledge';
    bodyEl.hidden = own(S.tab);
    ioEl.hidden = !io;
    tasksEl.hidden = !tasks;
    plansEl.hidden = !plans;
    savedEl.hidden = !saved;
    kpEl.hidden = !kp;
    if (io) { if (R.io && typeof R.io.show === 'function') R.io.show(); return; }
    if (tasks) { if (R.tasks && typeof R.tasks.show === 'function') R.tasks.show(); return; }
    if (plans) { if (R.plans && typeof R.plans.show === 'function') R.plans.show(); return; }
    if (saved) { if (R.saved && typeof R.saved.show === 'function') R.saved.show(); return; }
    if (kp) { if (R.kp && typeof R.kp.show === 'function') R.kp.show(); return; }
    drawBars();
    render();
  }

  /** Opens the panel the address names (#org-12, #contact-34), once relationships-panel.js has defined cicRel.panel. */
  function fromHash() {
    var m = /^#(org|contact)-(\d+)$/.exec(location.hash);
    if (m && R.panel && typeof R.panel.open === 'function') R.panel.open(m[1], parseInt(m[2], 10), R.opener || null);
  }

  R.render = render;

  var orgsWere = null; // the Organizations the panel last drew from, as one string: [ [ id, name ], … ]

  /**
   * Fetches the index, keeps it as R.data and draws the lists. When the Organizations differ from the last load (the
   * first load included), the open panel is drawn again, as a panel opened from the address can answer before the
   * index and draw its Organization select from no Organizations. On a failure the count line and the list say so.
   */
  R.load = function () {
    return R.api('rel/index').then(function (d) {
      S.data = { orgs: d.orgs || [], contacts: d.contacts || [], tags: d.tags || [], years: d.years || [], toLink: d.toLink || 0 };
      R.data = S.data; // the panel's Organization select reads the list of Organizations from here
      S.byOrg = {};
      S.data.orgs.forEach(function (o) { S.byOrg[o.id] = o; });
      drawBars();
      render();
      var orgs = JSON.stringify(S.data.orgs.map(function (o) { return [o.id, o.name]; }));
      if (orgs !== orgsWere && R.panel && typeof R.panel.redraw === 'function') R.panel.redraw();
      orgsWere = orgs;
      return S.data;
    }, function () {
      countEl.textContent = FAIL; // the count line is the page's live region, so the failure is announced
      if (R.bulk) R.bulk.sync('', [], []);
      listEl.innerHTML = '<p class="cic-rel__empty">' + relEsc(FAIL) + '</p>';
    });
  };

  /** Loads the index again and redraws, keeping the search, segment, filters, rows shown and scroll. */
  R.refresh = function () {
    var y = window.pageYOffset;
    return R.load().then(function () { window.scrollTo(0, y); });
  };

  /** Opens a record's panel: sets the address to #org-{id} or #contact-{id}, which the panel follows. */
  R.open = function (kind, id, opener) {
    R.opener = opener || null;
    var h = '#' + (kind === 'contact' ? 'contact' : 'org') + '-' + (parseInt(id, 10) || 0);
    if (location.hash === h) fromHash(); else location.hash = h;
  };

  var timer;
  qEl.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { S.q = qEl.value; S.shown = PAGE; if (R.bulk) R.bulk.clear(); render(); }, 150);
  });

  root.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-open], [data-more], [data-seg], [data-type]');
    if (!t || !root.contains(t) || t.closest('#cic-rel-panel')) return; // the panel handles its own clicks
    if (t.hasAttribute('data-open')) return R.open(t.getAttribute('data-open'), t.getAttribute('data-id'), t);
    if (t.hasAttribute('data-more')) {
      var kind = t.getAttribute('data-more'), from = S.shown;
      S.shown += PAGE;
      render();
      var next = $$('[data-kind="' + kind + '"] .cic-rel__name', listEl)[from];
      if (next) next.focus();
      return;
    }
    // a segment or type chosen while searching ends the search, so the choice shows
    if (S.q.trim()) { qEl.value = ''; S.q = ''; }
    if (t.hasAttribute('data-seg')) S.seg[S.tab] = t.getAttribute('data-seg');
    else S.type = t.getAttribute('data-type');
    if (R.bulk) R.bulk.clear();
    S.shown = PAGE;
    render();
  });

  barsEl.addEventListener('change', function (ev) {
    var f = ev.target.getAttribute('data-filter');
    if (!f) return;
    S[f] = ev.target.value;
    if (S.q.trim()) { qEl.value = ''; S.q = ''; }
    if (R.bulk) R.bulk.clear();
    S.shown = PAGE;
    render();
  });

  window.addEventListener('hashchange', fromHash);

  // the address can name the tab (&tab=contacts) and, on the Contacts tab, a segment (&seg=tolink), so a link can open the
  // To link list. The Knowledge menu (page=cic-knowledge) is the knowledge tab, whatever else the address says, and the
  // Jobs menu (page=cic-jobs) is the saved tab: its New prospects (&tab=prospects) is the employers part
  // (relationships-saved.js reads R.savedSeg), and anything else, Saved included, the report
  var start = null, startSeg = null, page = null;
  try {
    var sp = new URLSearchParams(location.search);
    page = sp.get('page');
    start = page === 'cic-knowledge' ? 'knowledge' : page === 'cic-jobs' ? 'saved' : sp.get('tab');
    startSeg = sp.get('seg');
    if (page === 'cic-jobs') R.savedSeg = sp.get('tab') === 'prospects' ? 'employers' : 'report';
  } catch (e) { start = null; }
  if (start === 'contacts' && SEGS.contacts.some(function (s) { return s[0] === startSeg; })) S.seg.contacts = startSeg;
  showTab(start);
  R.ready = R.load(); // the index's first load: the Knowledge tab waits for it before it reads the Organizations or the address
  // relationships-panel.js runs after this file, so a panel named in the address opens once both have run
  R.fromHash = fromHash;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fromHash); else setTimeout(fromHash, 0);
})();
