/*! Careers & Industry Core: the Relationships app's side panel, an Organization's or a Contact's page. It shows one Organization or Contact from
    ci/v1/rel/org/{id} or ci/v1/rel/contact/{id} (inc/relationships/rest.php) and saves touchpoints, notes, tasks, Contacts and
    details through the same routes. It runs after relationships.js and uses its helpers (relEsc, relDate, relSince,
    relClassLine) and cicRel.api, cicRel.open and cicRel.refresh; an Organization's Saved jobs fold draws its postings with
    relSjPostings() from relationships-saved.js, which loads after it and opens and closes them; its Knowledge pages fold
    links to the pages on the Knowledge tab (relationships-knowledge.js). */

/* The panel's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/** Whether a fold starts open: what staff last chose for this kind of record (saved['org:notes'] true or false), else dflt. */
function relFoldOpen(saved, kind, fold, dflt) {
  var v = saved && typeof saved === 'object' ? saved[[kind, fold].join(':')] : undefined;
  return typeof v === 'boolean' ? v : !!dflt;
}

/** A touchpoint's line on a panel: "Email with Dana Lee" on an Organization, "Email at Acme Studio" on a Contact, else "Email". */
function relTpLine(row, on) {
  var kind = row.kindLabel || '', who = row.contactName || '', where = row.orgName || '';
  if (on === 'org' && who) return kind + ' with ' + who;
  if (on === 'contact' && where) return kind + ' at ' + where;
  return kind;
}

/** The text a closed fold shows on its right. */
function relFoldSummary(fold, data) {
  var d = data || {}, list = function (k) { return Array.isArray(d[k]) ? d[k] : []; };
  if (fold === 'log') return 'Date, type, what happened';
  if (fold === 'details') return d.kind === 'contact' ? 'Profile, work, contact and address' : 'Name, website, location and email domains';
  if (fold === 'touchpoints') {
    var tps = list('touchpoints'), n = tps.length, latest = '';
    tps.forEach(function (t) { if (String(t.date || '') > latest) latest = String(t.date || ''); });
    return n ? n + ', latest ' + relDate(latest) : 'None yet';
  }
  if (fold === 'tasks') {
    var open = list('tasks').filter(function (t) { return t.status !== 'done'; }), soon = '';
    open.forEach(function (t) { if (t.due && (!soon || String(t.due) < soon)) soon = String(t.due); });
    var count = open.length;
    return !count ? 'None open' : count + ' open' + (soon ? ', next due ' + relDate(soon) : '');
  }
  if (fold === 'notes') { var notes = list('notes').length; return notes ? String(notes) : 'None yet'; }
  if (fold === 'knowledge') { var pages = list('knowledge').length; return pages ? String(pages) : 'None yet'; }
  if (fold === 'members') { var members = list('members').length; return members ? String(members) : 'None'; }
  if (fold === 'subs') {
    var s = d.subs || {}, j = parseInt(s.jobs, 10) || 0, p = parseInt(s.props, 10) || 0;
    var bits = [j ? j + (j === 1 ? ' job' : ' jobs') : '', p ? p + (p === 1 ? ' proposal' : ' proposals') : ''].filter(Boolean);
    return bits.length ? bits.join(', ') : 'None yet';
  }
  if (fold === 'events') { var ev = list('events').length; return ev ? ev + (ev === 1 ? ' Table Registration' : ' Table Registrations') : 'None yet'; }
  if (fold === 'saved') {
    var sv = d.saved || {}, st = parseInt(sv.students, 10) || 0, sp = Array.isArray(sv.postings) ? sv.postings.length : 0;
    return st ? [st, st === 1 ? ' student, ' : ' students, ', sp, sp === 1 ? ' posting' : ' postings'].join('') : 'None yet';
  }
  if (fold === 'contacts') {
    var people = list('contacts'), more = people.length - 3;
    if (!people.length) return 'None';
    return people.slice(0, 3).map(function (c) { return c.name || '(No name)'; }).join(', ') + (more > 0 ? ' +' + more : '');
  }
  return '';
}

/**
 * The line a connected Contact's Details open with: "Connected to Dana Lee’s account (dana@acme.com). Their name, email,
 * phone, job title and Organization come from their account and only they can change them.", naming only the fields
 * in locked (cic_contact_locked()), in the order of the form.
 */
function relConnected(name, email, locked) {
  var LABELS = [['name', 'name'], ['email', 'email'], ['phone', 'phone'], ['title', 'job title'], ['org', 'Organization'], ['class_year', 'class year'], ['degree', 'degree']];
  var lock = Array.isArray(locked) ? locked : [];
  var fields = LABELS.filter(function (x) { return lock.indexOf(x[0]) !== -1; }).map(function (x) { return x[1]; });
  var list = fields.length > 1 ? fields.slice(0, -1).join(', ') + ' and ' + fields[fields.length - 1] : fields.join('');
  var line = 'Connected to ' + String(name || '') + '’s account (' + String(email || '') + ').';
  return list ? line + ' Their ' + list + ' come from their account and only they can change them.' : line;
}

/**
 * A task's form as markup: Task, Due, Assigned to, Repeats (with Every and Counted from, hidden until one is chosen) and
 * Notes, and an Event select when opts.events lists Events. task is a row of the task routes, or null for a new one.
 * opts: form (the data-form: "task" or "task-edit"), id (the prefix of the field IDs, unique on the page), me (the
 * signed-in user's ID, selected for a new task), staff ([ { id, name } ]), events ([ { id, title, date } ] or none),
 * expos (the same for Expos; the select shows when there are any or the task has one), submit (the button’s text) and extra (more buttons, as markup the caller made). For a plan step (task.plan) the Event and Expo selects are
 * disabled and described by "This step belongs to a plan, so it stays with its Event or Expo." relTaskBody() reads it and
 * relTaskRepeat() shows and hides the repeat fields.
 */
function relTaskForm(task, opts) {
  opts = opts || {};
  var t = task || {}, id = String(opts.id || 'cic-rel-task'), rep = t.repeat || {}, unit = String(rep.unit || '');
  var staff = (opts.staff || []).map(function (s) { return [s.id, s.name]; });
  if (t.owner && !staff.some(function (s) { return String(s[0]) === String(t.owner); })) staff.unshift([t.owner, [t.ownerName || 'A former staff member', '(not staff)'].join(' ')]);
  var owner = String(t.owner || opts.me || '');
  function opt(v, label, on) { return '<option value="' + relEsc(v) + '"' + (on ? ' selected' : '') + '>' + relEsc(label) + '</option>'; }
  function sel(name, list, value, more) {
    var choices = list.map(function (o) { return opt(o[0], o[1], String(o[0]) === String(value)); }).join('');
    return '<select id="' + relEsc([id, name].join('-')) + '" name="' + relEsc(name) + '"' + (more || '') + '>' + choices + '</select>';
  }
  function field(label, name, control, key) {
    return '<div class="cic-rel-p__field" data-name="' + relEsc(key || name) + '"><label for="' + relEsc([id, name].join('-')) + '">' + relEsc(label) + '</label>' + control + '</div>';
  }
  function input(name, type, value, more) {
    return '<input type="' + type + '" id="' + relEsc([id, name].join('-')) + '" name="' + relEsc(name) + '" value="' + relEsc(value) + '"' + (more || '') + '>';
  }
  // a plan step stays with its Event or Expo (the task routes refuse a change): its selects are disabled and say why
  var help = [id, 'plan-help'].join('-'), lock = t.plan ? ' disabled aria-describedby="' + relEsc(help) + '"' : '';
  var events = '';
  if (Array.isArray(opts.events)) {
    var list = [['0', 'No Event']].concat(opts.events.map(function (e) { return [e.id, e.date ? [e.title, relDate(e.date)].join(', ') : e.title]; }));
    if (t.event && !opts.events.some(function (e) { return e.id === t.event; })) list.push([t.event, t.eventName]);
    events = field('Event', 'event', sel('event', list, t.event || 0, lock));
  }
  var expos = '';
  if (Array.isArray(opts.expos) && (opts.expos.length || t.expo)) {
    var xl = [['0', 'No Expo']].concat(opts.expos.map(function (e) { return [e.id, e.date ? [e.title, relDate(e.date)].join(', ') : e.title]; }));
    if (t.expo && !opts.expos.some(function (e) { return e.id === t.expo; })) xl.push([t.expo, t.expoName]);
    expos = field('Expo', 'expo', sel('expo', xl, t.expo || 0, lock));
  }
  if (lock && (events || expos)) expos += '<p class="description" id="' + relEsc(help) + '">This step belongs to a plan, so it stays with its Event or Expo.</p>';
  var done = (t.checklist || []).filter(function (c) { return c.done; }).map(function (c) { return c.t; });
  var checklist = '<textarea id="' + relEsc([id, 'checklist'].join('-')) + '" name="checklist" rows="3">' + relEsc((t.checklist || []).map(function (c) { return c.t; }).join('\n')) + '</textarea><p class="description">One item per line.</p>';
  var links = '<textarea id="' + relEsc([id, 'links'].join('-')) + '" name="links" rows="2">' + relEsc((t.links || []).map(function (l) { return l.label ? [l.url, l.label].join(' ') : l.url; }).join('\n')) + '</textarea><p class="description">One per line: the web address, then a space and a label if you like.</p>';
  var every = '<div class="cic-rel-p__every">' + input('repeat_every', 'number', rep.every || 1, ' min="1" max="52" inputmode="numeric"') + '<span data-unit>' + (unit === 'month' ? 'months' : 'weeks') + '</span></div>';
  var repeat = '<div class="cic-rel-p__two" data-repeat' + (unit ? '' : ' hidden') + '>' + field('Every', 'repeat_every', every, 'repeat_every') +
    field('Counted from', 'repeat_from', sel('repeat_from', [['due', 'The due date'], ['done', 'When it’s done']], rep.from || 'due')) + '</div>';
  var area = '<textarea id="' + relEsc([id, 'notes'].join('-')) + '" name="notes" rows="3">' + relEsc(t.notes) + '</textarea>';
  return '<form class="cic-rel-p__form cic-rel-p__tform" data-form="' + relEsc(opts.form || 'task') + '"' + (t.id ? ' data-id="' + relEsc(t.id) + '"' : '') + ' data-done="' + relEsc(JSON.stringify(done)) + '" novalidate>' +
    field('Task', 'title', input('title', 'text', t.title || '', ' maxlength="200"')) +
    '<div class="cic-rel-p__two">' + field('Due', 'due', input('due', 'date', t.due || '', ' min="1950-01-01" max="2100-12-31"')) + field('Assigned to', 'owner', sel('owner', staff, owner)) + '</div>' +
    events + expos + field('Repeats', 'repeat_unit', sel('repeat_unit', [['', 'Doesn’t repeat'], ['week', 'Weekly'], ['month', 'Monthly']], unit), 'repeat') + repeat +
    field('Notes', 'notes', area) + field('Checklist', 'checklist', checklist) + field('Links', 'links', links) +
    '<p class="cic-rel-p__formerr" hidden></p><p class="cic-rel-p__btns"><button type="submit" class="button button-primary">' + relEsc(opts.submit || 'Add task') + '</button>' + (opts.extra || '') + '</p></form>';
}

/** What a task form holds, as the task routes take it: title, due, owner, notes, the repeat, checklist (items already done stay done, by text) and links; event and expo too when the form has the selects and they aren’t disabled (a plan step’s). */
function relTaskBody(form) {
  var g = function (n) { var f = form.elements[n]; return f ? String(f.value) : ''; };
  var every = parseInt(g('repeat_every'), 10);
  var body = { title: g('title'), due: g('due'), notes: g('notes'), repeat_unit: g('repeat_unit'), repeat_every: isNaN(every) ? 1 : Math.max(0, every), repeat_from: g('repeat_from') === 'done' ? 'done' : 'due' };
  if (form.elements.owner) body.owner = parseInt(g('owner'), 10) || 0;
  if (form.elements.event && !form.elements.event.disabled) body.event = parseInt(g('event'), 10) || 0;
  if (form.elements.expo && !form.elements.expo.disabled) body.expo = parseInt(g('expo'), 10) || 0;
  if (form.elements.checklist) {
    var done = [];
    try { done = JSON.parse(form.getAttribute('data-done') || '[]'); } catch (e) { done = []; }
    body.checklist = relPlanLines(g('checklist')).map(function (x) { return { t: x, done: done.indexOf(x) !== -1 }; });
  }
  if (form.elements.links) body.links = relPlanLinks(g('links'));
  return body;
}

/** Shows a task form's Every and Counted from when Repeats is Weekly or Monthly, and says weeks or months after Every. */
function relTaskRepeat(form) {
  var u = form.elements.repeat_unit, box = form.querySelector('[data-repeat]'), n = form.querySelector('[data-unit]');
  if (box) box.hidden = !u || u.value === '';
  if (n) n.textContent = u && u.value === 'month' ? 'months' : 'weeks';
}

/** Clears a form's (or field box's) refusals: the messages, aria-invalid, the messages' place in aria-describedby, and the form-level line. */
function relClearErrors(scope) {
  var all = function (sel) { return Array.prototype.slice.call(scope.querySelectorAll(sel)); };
  all('.cic-rel-p__err').forEach(function (e) { e.parentNode.removeChild(e); });
  all('[aria-invalid]').forEach(function (c) {
    c.removeAttribute('aria-invalid');
    var by = (c.getAttribute('aria-describedby') || '').split(' ').filter(function (x) { return x && !/-err$/.test(x); }).join(' ');
    if (by) c.setAttribute('aria-describedby', by); else c.removeAttribute('aria-describedby');
  });
  all('.cic-rel-p__formerr').forEach(function (e) { e.textContent = ''; e.hidden = true; });
}

/** Puts each refusal (fields: name to message) under its field (aria-invalid, aria-describedby); one for no field goes at the form's end. The scope may be the field's own box, as the Relationship's is. Focuses the first field. */
function relShowErrors(scope, fields) {
  var first = null;
  Object.keys(fields).forEach(function (k) {
    var match = '[data-name="' + k + '"]', box = scope.matches(match) ? scope : scope.querySelector(match), c = box ? box.querySelector('input, select, textarea') : null, msg = String(fields[k]);
    if (!c) {
      var end = scope.querySelector('.cic-rel-p__formerr');
      if (end) { end.textContent = [end.textContent, msg].filter(Boolean).join(' '); end.hidden = false; }
      return;
    }
    var p = document.createElement('p'), eid = [c.id, 'err'].join('-');
    p.className = 'cic-rel-p__err';
    p.id = eid;
    p.textContent = msg;
    box.appendChild(p);
    c.setAttribute('aria-invalid', 'true');
    c.setAttribute('aria-describedby', ((c.getAttribute('aria-describedby') || '') + ' ' + eid).trim());
    first = first || c;
  });
  if (first) first.focus();
}

/** A box of text as its lines: one per line, each trimmed, the empty ones left out. Plan steps' checklists are read this way. */
function relPlanLines(text) {
  return String(text == null ? '' : text).split(/\r?\n/).map(function (l) { return l.trim(); }).filter(function (l) { return l !== ''; });
}

/** A box of text as links: one per line, the web address then (after the first space) a label if there is one; [ { url, label } ], label '' when none. */
function relPlanLinks(text) {
  return relPlanLines(text).map(function (l) {
    var i = l.search(/\s/);
    return i === -1 ? { url: l, label: '' } : { url: l.slice(0, i), label: l.slice(i + 1).trim() };
  });
}

/** What a form holds, as { id: its data-id, v: { field name: value } }, so a redraw can put it back; null for no form. */
function relFormValues(form) {
  if (!form) return null;
  var out = { id: form.getAttribute('data-id'), v: {} };
  Array.prototype.forEach.call(form.elements, function (c) { if (c.name) out.v[c.name] = c.value; });
  return out;
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-panel'), scrim = document.getElementById('cic-rel-scrim');
  if (!el) return;
  var KINDS = R.kinds || {}, DEGREES = R.degrees || {}, TYPE = R.types || { employer: 'Employer', community: 'Community' }, REL = R.rels || {};
  var TODAY = R.today || '';
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var GONE = 'That record isn’t there any more.';
  var BAD = 'Not saved. Check the fields marked below.';
  var KEY = 'cicRelFolds';
  var FOLDS = { org: ['log', 'tasks', 'touchpoints', 'saved', 'notes', 'knowledge', 'contacts', 'members', 'subs', 'events', 'details'], contact: ['log', 'tasks', 'touchpoints', 'notes', 'details'] };
  // an Organization's page for an Administrator without Manage relationships (its panel's full is false)
  var PLAIN = ['members', 'subs', 'events', 'details'];
  // a record's kind as the lists (and cicRel.bulk) name them: Move to Trash (trashBtn()) is on Organizations and Contacts
  var LIST = { org: 'orgs', contact: 'contacts' };
  var TITLES = { log: 'Log a touchpoint', tasks: 'Tasks', touchpoints: 'Touchpoints', saved: 'Saved jobs', notes: 'Notes', knowledge: 'Knowledge pages', contacts: 'Contacts', members: 'Members', subs: 'Proposals', events: 'Events', details: 'Details' };
  var KP = 'admin.php?page=cic-knowledge'; // the Knowledge menu's address, from this page's own
  var KPK = (R.kp && R.kp.kinds) || {};
  var LOSE = 'Close without saving? What you typed will be lost.';
  // the state: which record, its panel, which folds are open, the Contact form and the note being edited, and who opened it
  var P = { kind: '', id: 0, data: null, open: {}, cform: null, nedit: 0, tedit: 0, fu: false, opener: null, back: null, seq: 0, busy: 0 };

  var $ = function (s, r) { return (r || el).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || el).querySelectorAll(s)); };
  /** A route's path: rel/org/12. */
  function path() { return ['rel'].concat(Array.prototype.slice.call(arguments)).join('/'); }
  function isOpen() { return !el.hidden; }
  function motion() { return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'; }
  function attr(name, v) { return ' ' + name + '="' + relEsc(v) + '"'; }
  /** A list of items, each drawn by fn. */
  function items(list, fn) { return ['<ul class="cic-rel-p__items">', list.map(fn).join(''), '</ul>'].join(''); }
  /** Whether a panel is the plain one: an Organization's, for someone without Manage relationships. */
  function plain(d) { return !!d && d.kind === 'org' && d.full === false; }
  /** A panel's folds, in order. */
  function foldsOf(d) { return plain(d) ? PLAIN : FOLDS[d.kind === 'contact' ? 'contact' : 'org']; }
  /** A link to a record's panel: #org-12. */
  function link(kind, id, name, cls) { return '<a' + (cls ? attr('class', cls) : '') + attr('href', ['#' + kind, id].join('-')) + '>' + relEsc(name) + '</a>'; }

  /* ---------- Fold memory ---------- */

  function saved() {
    try { return JSON.parse(window.localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; }
  }
  /** Keeps an open or close staff chose, for every record of this kind. */
  function remember(fold, on) {
    var s = saved();
    s[[P.kind, fold].join(':')] = on;
    try { window.localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) { /* private browsing: not kept */ }
  }
  /**
   * Each fold's default: Log open with no touchpoints; Tasks open with an open one; Touchpoints, Notes, Knowledge pages
   * and Contacts open when they have any; Saved jobs closed. On the plain panel, Members, Proposals and Events
   * open when they have any; on the whole one they start closed.
   */
  function dflt(fold, d) {
    if (fold === 'members' || fold === 'subs' || fold === 'events') {
      var s = d.subs || {}, has = fold === 'members' ? (d.members || []).length : fold === 'events' ? (d.events || []).length : (s.jobs || 0) + (s.props || 0);
      return plain(d) && has > 0;
    }
    if (fold === 'log') return !d.touchpoints.length;
    if (fold === 'tasks') return (d.tasks || []).some(function (t) { return t.status !== 'done'; });
    if (fold === 'touchpoints') return d.touchpoints.length > 0;
    if (fold === 'notes') return d.notes.length > 0 || (d.kept || []).length > 0;
    if (fold === 'contacts') return (d.contacts || []).length > 0;
    if (fold === 'saved') return false;
    if (fold === 'knowledge') return (d.knowledge || []).length > 0;
    return false;
  }

  /* ---------- Small pieces of markup ---------- */

  function opt(v, label, on) { return '<option' + attr('value', v) + (on ? ' selected' : '') + '>' + relEsc(label) + '</option>'; }
  function inp(id, name, value, type, more) {
    return '<input type="' + relEsc(type || 'text') + '"' + attr('id', id) + attr('name', name) + attr('value', value) + (more || '') + '>';
  }
  function area(id, name, value, ph, rows) {
    return '<textarea' + attr('id', id) + attr('name', name) + attr('rows', rows || 3) + (ph ? attr('placeholder', ph) : '') + '>' + relEsc(value) + '</textarea>';
  }
  function sel(id, name, options, value) {
    var list = options.map(function (o) { return opt(o[0], o[1], String(o[0]) === String(value)); }).join('');
    return '<select' + attr('id', id) + attr('name', name) + '>' + list + '</select>';
  }
  /** A labelled field; the field's errors are added in it. */
  function fld(label, id, name, control, help) {
    var h = help ? '<p class="cic-rel-p__help"' + attr('id', id + '-help') + '>' + relEsc(help) + '</p>' : '';
    if (help) control = control.replace(/^<(\w+)/, '<$1' + attr('aria-describedby', id + '-help'));
    return '<div class="cic-rel-p__field"' + attr('data-name', name) + '><label' + attr('for', id) + '>' + relEsc(label) + '</label>' + control + h + '</div>';
  }
  /** A field its account owns: its value as text. */
  function locked(label, value) {
    return '<div class="cic-rel-p__field is-locked"><span class="cic-rel-p__label">' + relEsc(label) + '</span><span class="cic-rel-p__value">' + relEsc(value || 'None') + '</span></div>';
  }
  function btn(text, p, id, cls) {
    return '<button type="button" class="' + relEsc(cls || 'button') + '"' + attr('data-p', p) + (id ? attr('data-id', id) : '') + '>' + relEsc(text) + '</button>';
  }

  /* ---------- The panel's parts ---------- */

  /** The top bar: the kind of record, the status line and Close. Drawn once per record, so the status line stays. */
  function bar(kind) {
    return '<div class="cic-rel-p__bar"><span class="cic-rel-p__kind">' + relEsc(kind === 'contact' ? 'Contact' : 'Organization') + '</span>' +
      '<p class="cic-rel-p__status" role="status" id="cic-rel-p-status"></p>' +
      '<button type="button" class="cic-rel-p__close" data-p="close" aria-label="Close"><span aria-hidden="true">×</span></button></div>' +
      '<div class="cic-rel-p__scroll" id="cic-rel-p-scroll"></div>';
  }

  /** The header: name, sub line, the Relationship (an Organization), the last touchpoint and the two main buttons. */
  function head(d) {
    var h = '<h2 id="cic-rel-p-name" class="cic-rel-p__name" tabindex="-1">' + relEsc(d.name || '(No name)') + '</h2>', sub;
    if (d.kind === 'org') {
      sub = [TYPE[d.type] || TYPE.employer, d.loc].filter(Boolean).map(relEsc).join(' · ');
    } else {
      var org = d.org ? link('org', d.org, d.orgName, 'cic-rel-p__org') : '';
      var work = d.title && org ? relEsc(d.title) + ' at ' + org : d.title ? relEsc(d.title) : org;
      var city = d.address ? d.address.city : '';
      sub = [relEsc(relClassLine(d)), work, relEsc(city)].filter(Boolean).join(' · ');
    }
    if (sub) h += '<p class="cic-rel-p__sub">' + sub + '</p>';
    var site = d.kind === 'org' ? [d.listed === 'listed' ? 'Listed on the site' : d.listed === 'asked' ? 'Asked to be listed' : '', d.strip ? 'In the Strip' : ''].filter(Boolean) : [];
    if (site.length) h += '<p class="cic-rel-p__sub">' + relEsc(site.join(' · ')) + '</p>';
    if (plain(d)) return '<div class="cic-rel-p__head">' + h + '</div>';
    if (d.kind === 'org') {
      h += '<div class="cic-rel-p__rel" data-name="relationship"><label class="screen-reader-text" for="cic-rel-p-rel">Relationship</label>';
      if (d.rel === 'partner') {
        h += '<select id="cic-rel-p-rel" disabled aria-describedby="cic-rel-p-rel-help">' + opt('partner', REL.partner || 'Partner', true) + '</select>' +
          '<p class="cic-rel-p__help" id="cic-rel-p-rel-help">Partner while it has a Partnership level (' + relEsc(d.level) + ').</p>';
      } else {
        h += '<select id="cic-rel-p-rel" data-was="' + relEsc(d.rel) + '">' + ['prospect', 'engaged', 'dormant'].map(function (r) { return opt(r, REL[r] || r, r === d.rel); }).join('') + '</select>';
      }
      h += '</div>';
    }
    h += '<p class="cic-rel-p__last">' + relEsc(relSince(d.last, TODAY)) + '</p>';
    h += '<p class="cic-rel-p__acts">' + btn('Log touchpoint', 'log', 0, 'button button-primary') + ' ' + btn('Add task', 'task') + ' ' + btn('Add note', 'note') + '</p>';
    return '<div class="cic-rel-p__head">' + h + '</div>';
  }

  /** One fold: a button with the title and, while closed, the summary; then its body. */
  function fold(f, d) {
    var on = !!P.open[f], id = 'cic-rel-p-f-' + f;
    return '<section class="cic-rel-p__fold' + (on ? ' is-open' : '') + '"' + attr('data-fold', f) + '>' +
      '<h3 class="cic-rel-p__fh"><button type="button" class="cic-rel-p__ft" data-p="fold"' + attr('aria-expanded', on) + attr('aria-controls', id) + '>' +
      '<span class="cic-rel-p__chev" aria-hidden="true"></span><span class="cic-rel-p__fl">' + relEsc(TITLES[f]) + '</span>' +
      '<span class="cic-rel-p__fs">' + relEsc(relFoldSummary(f, d)) + '</span></button></h3>' +
      '<div class="cic-rel-p__fb"' + attr('id', id) + (on ? '' : ' hidden') + '>' + BODY[f](d) + '</div></section>';
  }

  /** A form's end: where refusals that belong to no field go, and its buttons. */
  function formEnd(buttons) {
    return '<p class="cic-rel-p__formerr" hidden></p><p class="cic-rel-p__btns">' + buttons + '</p>';
  }
  function submit(text, id) { return '<button type="submit" class="button button-primary"' + (id ? attr('id', id) : '') + '>' + relEsc(text) + '</button>'; }

  var BODY = {
    log: function (d) {
      var kinds = Object.keys(KINDS).map(function (k) { return [k, KINDS[k]]; });
      var with_ = '';
      if (d.kind === 'org' && d.contacts.length) {
        with_ = fld('With', 'cic-rel-p-tp-contact', 'contact', sel('cic-rel-p-tp-contact', 'contact', [['0', 'No one in particular']].concat(d.contacts.map(function (c) { return [c.id, c.name || '(No name)']; })), '0'));
      }
      var ph = d.kind === 'org' ? 'Talked through spring internship needs.' : 'Agreed to do a portfolio review in March.';
      return '<form class="cic-rel-p__form" data-form="log" novalidate><div class="cic-rel-p__two">' +
        fld('Date', 'cic-rel-p-tp-date', 'date', inp('cic-rel-p-tp-date', 'date', TODAY, 'date', attr('max', TODAY))) +
        fld('Type', 'cic-rel-p-tp-kind', 'kind', sel('cic-rel-p-tp-kind', 'kind', kinds, kinds.length ? kinds[0][0] : '')) + '</div>' +
        with_ + fld('What happened', 'cic-rel-p-tp-summary', 'summary', area('cic-rel-p-tp-summary', 'summary', '', ph, 3)) +
        '<p><button type="button" class="button" data-p="fu"' + attr('aria-expanded', P.fu) + attr('aria-controls', 'cic-rel-p-tp-fu') + '>' + relEsc(P.fu ? 'No follow-up' : 'Add a follow-up task') + '</button></p>' +
        '<div class="cic-rel-p__two" id="cic-rel-p-tp-fu"' + (P.fu ? '' : ' hidden') + '>' +
        fld('Follow-up task', 'cic-rel-p-tp-fu-title', 'task_title', inp('cic-rel-p-tp-fu-title', 'task_title', '', 'text', ' maxlength="200"')) +
        fld('Due', 'cic-rel-p-tp-fu-due', 'task_due', inp('cic-rel-p-tp-fu-due', 'task_due', '', 'date', ' min="1950-01-01" max="2100-12-31"')) + '</div>' +
        formEnd(submit('Log touchpoint', 'cic-rel-p-tp-go')) + '</form>';
    },
    tasks: function (d) {
      var all = d.tasks || [], open = all.filter(function (t) { return t.status !== 'done'; }), done = all.filter(function (t) { return t.status === 'done'; });
      var h = open.length ? items(open, function (t) { return taskRow(t, d); }) : '<p class="cic-rel-p__empty">Nothing open.</p>';
      if (done.length) h += '<h4 class="cic-rel-p__sh">Done in the last 30 days</h4>' + items(done, function (t) { return taskRow(t, d); });
      return h + '<h4 class="cic-rel-p__sh">Add a task</h4>' + relTaskForm(null, { form: 'task', id: 'cic-rel-p-task', me: R.me, staff: R.staff, submit: 'Add task' });
    },
    touchpoints: function (d) {
      if (!d.touchpoints.length) return '<p class="cic-rel-p__empty">Nothing logged yet.</p>';
      return items(d.touchpoints, function (t) {
        return '<li class="cic-rel-p__item cic-rel-p__tp"><div class="cic-rel-p__date">' + relEsc(relDate(t.date)) + '</div><div class="cic-rel-p__what">' +
          '<div class="cic-rel-p__line">' + relEsc(relTpLine(t, d.kind)) + '</div>' +
          (t.summary ? '<div class="cic-rel-p__text">' + relEsc(t.summary) + '</div>' : '') +
          '<div class="cic-rel-p__by">Logged by ' + relEsc(t.by) + '</div></div>' +
          '<div class="cic-rel-p__btns">' + btn('Delete', 'tp-del', t.id, 'button-link cic-rel-p__del') + '</div></li>';
      });
    },
    notes: function (d) {
      var h = '';
      if ((d.kept || []).length) {
        var kept = d.kept.map(function (k) {
          var at = relDate(k.at), field = k.field, staff = k.staff, account = k.account;
          return '<li>' + relEsc(at + ': ' + field + ': ' + staff + ' (account: ' + account + ')') + '</li>';
        }).join('');
        h += '<div class="cic-rel-p__kept"><h4>To review</h4><p>These were the Contact’s details when it connected to the account, where they differed:</p><ul>' + kept + '</ul></div>';
      }
      h += '<form class="cic-rel-p__form" data-form="note" novalidate>' + fld('New note', 'cic-rel-p-note', 'text', area('cic-rel-p-note', 'text', '', '', 3)) +
        formEnd(submit('Add note', 'cic-rel-p-note-go')) + '</form>';
      if (d.notes.length) {
        h += items(d.notes, function (n) {
          var id = ['cic-rel-p-n', n.id].join('-');
          if (P.nedit === n.id) {
            return '<li class="cic-rel-p__item cic-rel-p__note"><form class="cic-rel-p__form" data-form="note-edit"' + attr('data-id', n.id) + ' novalidate>' +
              fld('Edit note', id, 'text', area(id, 'text', n.text, '', 4)) +
              formEnd(submit('Save note') + ' ' + btn('Cancel', 'n-cancel', n.id)) + '</form></li>';
          }
          var meta = [n.by, relDate(n.at)].filter(Boolean).join(', ') + (n.edited ? ', edited' : '');
          return '<li class="cic-rel-p__item cic-rel-p__note"><div class="cic-rel-p__what"><div class="cic-rel-p__text">' + relEsc(n.text) + '</div>' +
            '<div class="cic-rel-p__by">' + relEsc(meta) + '</div></div>' +
            '<div class="cic-rel-p__btns">' + btn('Edit', 'n-edit', n.id, 'button button-small') + btn('Delete', 'n-del', n.id, 'button-link cic-rel-p__del') + '</div></li>';
        });
      }
      return h;
    },
    contacts: function (d) {
      var h = items(d.contacts, function (c) {
        if (P.cform === c.id) return '<li class="cic-rel-p__item">' + contactForm(c) + '</li>';
        var reach = [c.email, c.phone].filter(Boolean).map(relEsc).join(' · ');
        return '<li class="cic-rel-p__item cic-rel-p__person"><div class="cic-rel-p__what">' +
          '<button type="button" class="cic-rel__name" data-p="open"' + attr('data-id', c.id) + '>' + relEsc(c.name || '(No name)') + '</button>' +
          (c.title ? ' <span class="cic-rel-p__muted">' + relEsc(c.title) + '</span>' : '') +
          (reach ? '<div class="cic-rel-p__muted">' + reach + '</div>' : '') + '</div><div class="cic-rel-p__btns">' +
          btn('Edit', 'c-edit', c.id, 'button button-small') +
          ((c.locked || []).indexOf('org') === -1 ? btn('Remove', 'c-remove', c.id, 'button-link cic-rel-p__del') : '') + '</div></li>';
      });
      if (!d.contacts.length) h = '';
      return h + (P.cform === 'new' ? contactForm(null) : '<p>' + btn('Add a contact', 'c-add') + '</p>');
    },
    saved: function (d) {
      var s = d.saved || {}, n = parseInt(s.students, 10) || 0, m = (s.postings || []).length;
      if (!n) return '<p class="cic-rel-p__empty">No student has saved this Organization’s postings yet.</p>';
      var line = [n, n === 1 ? ' student' : ' students', ' saved ', m, ' of its postings.'].join('');
      return '<p>' + relEsc(line) + '</p>' + (typeof relSjPostings === 'function' ? relSjPostings(s.postings, 'cic-rel-p-sj') : '');
    },
    knowledge: function (d) {
      var pages = d.knowledge || [];
      var h = pages.length ? items(pages, function (k) {
        return '<li class="cic-rel-p__item"><div class="cic-rel-p__what"><a' + attr('href', [KP, '#kn-', k.id].join('')) + '>' + relEsc(k.title) + '</a>' +
          '<div class="cic-rel-p__muted">' + relEsc([KPK[k.kind] || k.kind, ', updated ', relDate(k.at), ' by ', k.by].join('')) + '</div></div></li>';
      }) : '<p class="cic-rel-p__empty">No knowledge pages about this Organization yet.</p>';
      return h + '<p><a class="button"' + attr('href', [KP, '&kp_org=', d.id].join('')) + '>Add a page</a></p>';
    },
    members: function (d) {
      if (!d.members.length) return '<p class="cic-rel-p__empty">No one has signed up from this Organization yet.</p>';
      return items(d.members, function (m) {
        var st = String(m.status || ''), status = st.charAt(0).toUpperCase() + st.slice(1);
        var name = m.url ? '<a' + attr('href', m.url) + '>' + relEsc(m.name) + '</a>' : relEsc(m.name); // their account's page
        return '<li class="cic-rel-p__item"><div class="cic-rel-p__what"><strong>' + name + '</strong>' +
          (m.title ? ' <span class="cic-rel-p__muted">' + relEsc(m.title) + '</span>' : '') +
          '<div class="cic-rel-p__muted">' + [m.email, status].filter(Boolean).map(relEsc).join(' · ') + '</div></div></li>';
      });
    },
    subs: function (d) {
      var s = d.subs || {}, line = relFoldSummary('subs', d);
      return '<p>' + relEsc(line === 'None yet' ? 'Nothing submitted for the job board or as a proposal yet.' : line + ', in Proposals.') + '</p>' +
        (s.url ? '<p><a class="button"' + attr('href', s.url) + '>See them in Proposals</a></p>' : '');
    },
    events: function (d) {
      if (!(d.events || []).length) return '<p class="cic-rel-p__empty">No Table Registrations at the Illinois Design Expo yet.</p>';
      return items(d.events, function (e) {
        return '<li class="cic-rel-p__item"><div class="cic-rel-p__what"><a' + attr('href', e.url) + '>' + relEsc(e.title) + '</a>' +
          '<div class="cic-rel-p__muted">' + relEsc([['Table Registration: ', e.status].join(''), relDate(e.date)].filter(Boolean).join(' · ')) + '</div></div></li>';
      });
    },
    details: function (d) { return d.kind === 'org' ? (plain(d) ? orgFacts(d) : orgDetails(d)) : contactDetails(d); }
  };

  /** The Contacts fold's form, editing a Contact in place or adding one; fields its account owns show as text. */
  function contactForm(c) {
    var lock = c ? c.locked || [] : [], v = c || {};
    var f = [['name', 'Name', 'text'], ['title', 'Job title', 'text'], ['email', 'Email', 'email'], ['phone', 'Phone', 'tel']].map(function (x) {
      var id = 'cic-rel-p-c-' + x[0];
      return lock.indexOf(x[0]) !== -1 ? locked(x[1], v[x[0]]) : fld(x[1], id, x[0], inp(id, x[0], v[x[0]] || '', x[2]));
    }).join('');
    return '<form class="cic-rel-p__form cic-rel-p__cform" data-form="contact"' + attr('data-id', c ? c.id : 0) + ' novalidate>' + f +
      formEnd(submit(c ? 'Save contact' : 'Add contact') + ' ' + btn('Cancel', 'c-cancel', c ? c.id : 0)) + '</form>';
  }

  /** One task in the Tasks fold: its due line, chips and buttons, or its edit form when staff are changing it. */
  function taskRow(t, d) {
    if (P.tedit === t.id) {
      var more = ' ' + btn('Delete task', 't-del', t.id, 'button-link cic-rel-p__del') + ' ' + btn('Cancel', 't-cancel', t.id);
      return '<li class="cic-rel-p__item cic-rel-p__task">' + relTaskForm(t, { form: 'task-edit', id: ['cic-rel-p-task', t.id].join('-'), me: R.me, staff: R.staff, submit: 'Save task', extra: more }) + '</li>';
    }
    var done = t.status === 'done', chips = '';
    if (t.overdue) chips += ' <span class="cic-rel-p__chip is-overdue">Overdue</span>';
    if (t.repeatLabel) chips += ' <span class="cic-rel-p__muted">' + relEsc(t.repeatLabel) + '</span>';
    var who = t.owner !== (R.me | 0) ? ['Assigned to', t.ownerName].join(' ') + (t.ownerOk ? '' : ' (no longer staff)') : '';
    var other = d.kind === 'org' ? t.contactName : t.orgName, about = [t.eventName, other].filter(Boolean).join(', ');
    var title = done ? '<span class="cic-rel-p__ttl">' + relEsc(t.title) + '</span>' : btn(t.title, 't-edit', t.id, 'cic-rel__name');
    var act = done ? btn('Reopen', 't-reopen', t.id, 'button button-small') :
      '<button type="button" class="button button-small" data-p="t-done"' + attr('data-id', t.id) + attr('aria-label', ['Mark “', t.title, '” done'].join('')) + '>Mark done</button>';
    return '<li class="cic-rel-p__item cic-rel-p__task' + (done ? ' is-done' : '') + '"><div class="cic-rel-p__what">' + title +
      '<div class="cic-rel-p__line">' + relEsc(relDueLine(t, TODAY)) + chips + '</div>' +
      (who ? '<div class="cic-rel-p__muted">' + relEsc(who) + '</div>' : '') +
      (about ? '<div class="cic-rel-p__muted">' + relEsc(['About', about].join(' ')) + '</div>' : '') +
      (t.notes ? '<div class="cic-rel-p__text">' + relEsc(t.notes) + '</div>' : '') +
      '</div><div class="cic-rel-p__btns">' + act + '</div></li>';
  }

  function orgDetails(d) {
    return '<form class="cic-rel-p__form" data-form="details" novalidate>' +
      fld('Name', 'cic-rel-p-d-name', 'name', inp('cic-rel-p-d-name', 'name', d.name)) +
      fld('Website', 'cic-rel-p-d-site', 'site', inp('cic-rel-p-d-site', 'site', d.site, 'url')) +
      fld('Location', 'cic-rel-p-d-loc', 'loc', inp('cic-rel-p-d-loc', 'loc', d.loc)) +
      fld('Email domains', 'cic-rel-p-d-domains', 'domains', area('cic-rel-p-d-domains', 'domains', (d.domains || []).join('\n'), '', 3), 'One per line. People who sign up with these get matched to this Organization.') +
      formEnd(submit('Save details') + ' <a class="cic-rel-p__edit"' + attr('href', d.edit) + '>Open the full edit screen</a>' + trashBtn()) + '</form>';
  }

  /** An Organization's details as text, for the plain panel: changes are made on its full edit screen. */
  function orgFacts(d) {
    return locked('Website', d.site) + locked('Location', d.loc) + locked('Email domains', (d.domains || []).join(', ')) +
      '<p><a class="button cic-rel-p__edit"' + attr('href', d.edit) + '>Edit details</a> ' + trashBtn() + '</p>';
  }

  /** An Organization's or a Contact's Move to Trash: a plain button, so it never submits the details form (the click asks first, see the click handler). */
  function trashBtn() { return '<button type="button" class="button button-delete" data-p="trash">Move to Trash</button>'; }

  /**
   * The Organization select: "None" and every Organization in the index, and the Contact's own if it isn't there, sorted
   * by name: the Bulk actions bar's list (relBulkOptions('org'), relationships-bulk.js, which loads first) with None in
   * place of its No Organization.
   */
  function orgOptions(d) {
    var orgs = (R.data && R.data.orgs) || [];
    if (d.org && !orgs.some(function (o) { return String(o.id) === String(d.org); })) orgs = orgs.concat([{ id: d.org, name: d.orgName }]);
    return [['0', 'None']].concat(relBulkOptions('org', { orgs: orgs }).filter(function (o) { return o[0] !== '0'; }));
  }

  function contactDetails(d) {
    var a = d.address || {}, lock = d.locked || [], h = '';
    var values = { name: d.name, email: d.email, phone: d.phone, linkedin: d.linkedin, title: d.title, org: d.org || 0, class_year: d.classYear, degree: d.degree,
      street: a.street, city: a.city, region: a.region, postcode: a.postcode, country: a.country, tags: (d.tags || []).join(', ') };
    var shown = { org: d.org ? d.orgName : '', degree: DEGREES[d.degree] || '' };
    if (d.account) {
      var who = d.account.name, email = d.account.email;
      h += '<p class="cic-rel-p__note-box">' + relEsc(relConnected(who, email, lock)) + '</p>';
    }
    var degrees = [['', 'None']].concat(Object.keys(DEGREES).map(function (k) { return [k, DEGREES[k]]; }));
    var FIELDS = [
      ['name', 'Name'], ['email', 'Email', 'email'], ['phone', 'Phone', 'tel'], ['linkedin', 'LinkedIn', 'url'], ['title', 'Job title'],
      ['org', 'Organization', 'org'], ['class_year', 'Class year', 'year', 'For alumni. Current students can’t be Contacts.'], ['degree', 'Degree', 'degree'],
      ['street', 'Street'], ['city', 'City'], ['region', 'State or region'], ['postcode', 'Postal code'], ['country', 'Country'],
      ['tags', 'Tags', 'text', 'Separate tags with commas.']
    ];
    h += FIELDS.map(function (x) {
      var k = x[0], id = ['cic-rel-p-d', k.replace('_', '-')].join('-'), type = x[2] || 'text', v = values[k] == null ? '' : values[k];
      if (lock.indexOf(k) !== -1) return locked(x[1], k in shown ? shown[k] : v);
      var control = type === 'org' ? sel(id, k, orgOptions(d), v) : type === 'degree' ? sel(id, k, degrees, v) :
        type === 'year' ? inp(id, k, v, 'text', ' inputmode="numeric" maxlength="4"') : inp(id, k, v, type);
      return fld(x[1], id, k, control, x[3]);
    }).join('');
    var past = (d.pastOrgs || []).map(function (o) {
      var known = R.data && R.data.orgs && R.data.orgs.some(function (x) { return x.id === o.id; });
      return '<li>' + (known ? link('org', o.id, o.name) : relEsc(o.name)) + '</li>';
    }).join('');
    h += '<div class="cic-rel-p__field cic-rel-p__past"><span class="cic-rel-p__label">Past organizations</span>' +
      (past ? '<ul>' + past + '</ul>' : '<span class="cic-rel-p__value">None</span>') + '</div>';
    return '<form class="cic-rel-p__form" data-form="details" novalidate>' + h +
      formEnd(submit('Save details') + ' <a class="cic-rel-p__edit"' + attr('href', d.edit) + '>Open the full edit screen</a>' + trashBtn()) + '</form>';
  }

  /* ---------- Drawing ---------- */

  /** What has the focus, as a selector to find it again after a redraw. */
  function focusKey() {
    var a = document.activeElement;
    if (!a || !el.contains(a)) return '';
    if (a.id) return ['#', a.id].join('');
    var p = a.getAttribute('data-p'), id = a.getAttribute('data-id');
    return p ? '[data-p="' + p + '"]' + (id ? '[data-id="' + id + '"]' : '') : '';
  }

  /**
   * Draws the header and the folds from P.data. What staff typed in a form stays, except in the forms named in fresh
   * (the one just saved); so does the scroll and, when it is still there, the focus.
   */
  function drawBody(fresh) {
    var box = $('#cic-rel-p-scroll'), d = P.data;
    if (!box || !d) return;
    fresh = fresh || [];
    var keep = {}, top = box.scrollTop, fk = focusKey();
    $$('[data-form] [id]', box).forEach(function (f) {
      if (fresh.indexOf(f.closest('[data-form]').getAttribute('data-form')) === -1 && 'value' in f) keep[f.id] = f.value;
    });
    box.innerHTML = head(d) + foldsOf(d).map(function (f) { return fold(f, d); }).join('');
    Object.keys(keep).forEach(function (id) {
      var f = document.getElementById(id);
      if (f && box.contains(f)) f.value = keep[id];
    });
    $$('[data-form]', box).forEach(function (f) {
      if (f.elements && f.elements.repeat_unit) relTaskRepeat(f);
    });
    box.scrollTop = top;
    var back = fk ? $(fk, box) : null;
    if (back) back.focus({ preventScroll: true });
  }

  function say(text) {
    var s = $('#cic-rel-p-status');
    if (s) s.textContent = text;
  }

  /** Shows a message where the record was: it isn't there any more, or the panel couldn't load. */
  function sorry(text) {
    var box = $('#cic-rel-p-scroll');
    P.data = null;
    if (box) box.innerHTML = '<h2 id="cic-rel-p-name" class="cic-rel-p__name" tabindex="-1">' + relEsc(text) + '</h2>';
    var h = $('#cic-rel-p-name');
    if (h) h.focus();
  }

  function setFold(f, on) {
    P.open[f] = on;
    var s = $('[data-fold="' + f + '"]');
    if (!s) return;
    s.classList.toggle('is-open', on);
    $('.cic-rel-p__ft', s).setAttribute('aria-expanded', String(on));
    $('.cic-rel-p__fb', s).hidden = !on;
  }

  /** Opens a fold, scrolls it into view (smoothly unless reduced motion) and puts the focus in one of its fields. */
  function reveal(f, focusId) {
    setFold(f, true);
    var s = $('[data-fold="' + f + '"]'), t = document.getElementById(focusId);
    if (s) s.scrollIntoView({ behavior: motion(), block: 'start' });
    if (t) t.focus({ preventScroll: true });
  }

  /* ---------- Saving ---------- */

  function clearErrors(scope) { relClearErrors(scope || el); }

  function showErrors(scope, fields) { relShowErrors(scope || el, fields); }

  /**
   * Sends a save from a form (or the header): "Saving…", the buttons off until it is answered. A refusal goes under its
   * fields; a record that's gone says so and reloads the panel; anything else says to reload. Resolves with the answer,
   * or null when it failed or staff have since opened another record (then the lists are refreshed here, as the save
   * still happened).
   */
  function send(scope, route, body, method) {
    var n = P.seq;
    clearErrors(scope);
    say('Saving…');
    var buttons = $$('button', scope).filter(function (b) { return !b.disabled; });
    buttons.forEach(function (b) { b.disabled = true; });
    P.busy++;
    return R.api(route, { method: method || 'POST', body: body }).then(function (d) {
      P.busy--;
      buttons.forEach(function (b) { b.disabled = false; });
      if (n === P.seq) return d;
      R.refresh(); // saved, but staff have moved on to another record: the lists still follow, the panel isn't redrawn
      return null;
    }, function (e) {
      P.busy--;
      buttons.forEach(function (b) { b.disabled = false; });
      if (n !== P.seq) return null;
      var fields = e.data && e.data.fields;
      if (e.status === 400 && fields && typeof fields === 'object') { showErrors(scope, fields); say(BAD); }
      else if (e.status === 404) { say(GONE); reload(); }
      else say(FAIL);
      return null;
    });
  }

  /** Fetches the open record's panel again and redraws it, keeping what staff typed. */
  function reload(fresh) {
    var n = P.seq;
    return R.api(path(P.kind, P.id)).then(function (d) {
      if (n !== P.seq) return;
      P.data = d;
      drawBody(fresh);
    }, function (e) {
      if (n === P.seq) sorry(e.status === 404 ? GONE : FAIL);
    });
  }

  /** Takes a panel a save answered with, when it is the one on screen; otherwise fetches the one on screen. */
  function took(panel, fresh) {
    if (panel && panel.kind === P.kind && panel.id === P.id) { P.data = panel; drawBody(fresh); return Promise.resolve(); }
    return reload(fresh);
  }

  /** Where a touchpoint or note is about: this record, as org or contact. */
  function about(body) {
    body.org = P.kind === 'org' ? P.id : body.org || 0;
    body.contact = P.kind === 'contact' ? P.id : body.contact || 0;
    body.from = P.kind;
    body.from_id = P.id;
    return body;
  }

  function val(form, name) { var f = form.elements[name]; return f ? String(f.value) : ''; }

  var SUBMIT = {
    log: function (form) {
      var body = about({ date: val(form, 'date'), kind: val(form, 'kind'), summary: val(form, 'summary'), contact: parseInt(val(form, 'contact'), 10) || 0 });
      if (!body.summary.trim()) { clearErrors(form); showErrors(form, { summary: 'Add a line about what happened.' }); say(BAD); return; }
      var title = P.fu ? val(form, 'task_title') : '', due = P.fu ? val(form, 'task_due') : '', follow = !!(title.trim() || due.trim());
      if (follow) { body.task_title = title; body.task_due = due; }
      send(form, path('touchpoints'), body).then(function (panel) {
        if (!panel) return;
        P.open.touchpoints = true;
        if (follow) P.open.tasks = true;
        P.fu = false;
        took(panel, ['log']).then(function () { say(follow ? 'Touchpoint logged, with a follow-up task.' : 'Touchpoint logged.'); });
        R.refresh();
      });
    },
    note: function (form) {
      var body = about({ text: val(form, 'text') });
      if (!body.text.trim()) { clearErrors(form); showErrors(form, { text: 'Write the note first.' }); say(BAD); return; }
      send(form, path('notes'), body).then(function (panel) {
        if (!panel) return;
        P.open.notes = true;
        took(panel, ['note']).then(function () { say('Saved.'); });
      });
    },
    'note-edit': function (form) {
      var id = parseInt(form.getAttribute('data-id'), 10), text = val(form, 'text');
      if (!text.trim()) { clearErrors(form); showErrors(form, { text: 'Write the note first.' }); say(BAD); return; }
      send(form, path('notes', id), { text: text }).then(function (r) {
        if (!r || !r.note) return;
        P.data.notes = P.data.notes.map(function (n) { return n.id === id ? r.note : n; });
        P.nedit = 0;
        drawBody(['note-edit']);
        focusOn('[data-p="n-edit"][data-id="' + id + '"]');
        say('Saved.');
      });
    },
    task: function (form) {
      send(form, path('tasks'), about(relTaskBody(form))).then(function (panel) {
        if (!panel) return;
        P.open.tasks = true;
        took(panel, ['task']).then(function () { say('Task added.'); });
        R.refresh();
      });
    },
    'task-edit': function (form) {
      var id = parseInt(form.getAttribute('data-id'), 10), body = relTaskBody(form);
      body.from = P.kind;
      body.from_id = P.id;
      send(form, path('tasks', id), body).then(function (panel) {
        if (!panel) return;
        P.tedit = 0;
        took(panel, ['task-edit']).then(function () { focusOn('[data-p="t-edit"][data-id="' + id + '"]'); say('Saved.'); });
        R.refresh();
      });
    },
    contact: function (form) {
      var id = parseInt(form.getAttribute('data-id'), 10) || 0, body = {};
      ['name', 'title', 'email', 'phone'].forEach(function (k) { if (form.elements[k]) body[k] = val(form, k); });
      if (!id) body.org = P.id;
      send(form, id ? path('contact', id) : path('contacts'), body).then(function (r) {
        if (!r) return;
        P.cform = null;
        reload(['contact']).then(function () {
          focusOn(id ? '[data-p="open"][data-id="' + id + '"]' : '[data-p="c-add"]');
          say('Saved.');
        });
        R.refresh();
      });
    },
    details: function (form) {
      var d = P.data, body = {};
      $$('input, select, textarea', form).forEach(function (f) { if (f.name) body[f.name] = f.name === 'org' ? parseInt(f.value, 10) || 0 : String(f.value); });
      send(form, path(d.kind, d.id), body).then(function (panel) {
        if (!panel) return;
        took(panel, ['details']).then(function () { say('Saved.'); });
        R.refresh();
      });
    }
  };

  function focusOn(selector) {
    var t = $(selector);
    if (t) t.focus();
  }

  /**
   * Where the focus goes once a row is deleted: the next row's Delete, else the previous row's, else the fold's button.
   * Worked out before the delete, while the row is still there.
   */
  function afterDelete(fold, p, id) {
    var del = $(['[data-p="', p, '"][data-id="', id, '"]'].join('')), li = del ? del.closest('li') : null, toggle = ['[data-fold="', fold, '"] .cic-rel-p__ft'].join('');
    var rows = li ? [li.nextElementSibling, li.previousElementSibling] : [];
    for (var i = 0; i < rows.length; i++) {
      var b = rows[i] ? $(['[data-p="', p, '"]'].join(''), rows[i]) : null;
      if (b) return ['[data-p="', p, '"][data-id="', b.getAttribute('data-id'), '"]'].join('');
    }
    return toggle;
  }

  /** Deletes a touchpoint or note after a confirm, then reloads the panel and keeps the focus in it. */
  function remove(what, id, question) {
    if (!window.confirm(question)) return;
    var to = what === 'touchpoints' ? afterDelete('touchpoints', 'tp-del', id) : afterDelete('notes', 'n-del', id);
    send($('#cic-rel-p-scroll'), path(what, id), null, 'DELETE').then(function (r) {
      if (!r) return;
      reload().then(function () { focusOn(to); say('Deleted.'); });
      R.refresh();
    });
  }

  /** The panel's task with this ID, as drawn. */
  function taskById(id) {
    return ((P.data && P.data.tasks) || []).filter(function (t) { return t.id === id; })[0] || null;
  }

  /**
   * Finishes or reopens a task from its row ("done" or "open"), then redraws the panel from the answer. Finishing a task that
   * repeats says when the next one is due, when this finish made it (the finished task's next is the new task's ID, and
   * a task that already had a next one made no other).
   */
  function setTaskStatus(id, status, scope) {
    var was = taskById(id), to = afterDelete('tasks', status === 'done' ? 't-done' : 't-reopen', id);
    send(scope, path('tasks', id), { status: status, from: P.kind, from_id: P.id }).then(function (panel) {
      if (!panel) return;
      var line = status === 'done' ? 'Done.' : 'Reopened.';
      if (status === 'done' && was && !was.next && panel.tasks) {
        var now = panel.tasks.filter(function (t) { return t.id === id; })[0], next = now && now.next ? panel.tasks.filter(function (t) { return t.id === now.next; })[0] : null;
        if (next && next.due) line = 'Done. The next one is due ' + relDate(next.due) + '.';
      }
      P.open.tasks = true;
      took(panel).then(function () { focusOn(to); say(line); });
      R.refresh();
    });
  }

  /** Deletes a task after a confirm, then redraws the panel from the answer and keeps the focus in the Tasks fold. */
  function removeTask(id, scope) {
    if (!window.confirm('Delete this task? This can’t be undone.')) return;
    send(scope, path('tasks', id), { from: P.kind, from_id: P.id }, 'DELETE').then(function (panel) {
      if (!panel) return;
      P.tedit = 0;
      took(panel).then(function () { focusOn('[data-fold="tasks"] .cic-rel-p__ft'); say('Deleted.'); });
      R.refresh();
    });
  }

  /* ---------- Opening and closing ---------- */

  /**
   * Opens a record's panel. Called by relationships.js when the address names one (#org-12, #contact-34). The opener is
   * kept when it is outside the panel, so closing goes back to the row that started it, even after records linked from
   * inside the panel.
   */
  function open(kind, id, opener) {
    kind = kind === 'contact' ? 'contact' : 'org';
    id = parseInt(id, 10) || 0;
    var was = isOpen();
    if (opener && !el.contains(opener)) {
      P.opener = opener;
      var ok = opener.getAttribute('data-open'), oid = opener.getAttribute('data-id');
      P.back = ok ? '#cic-rel-list [data-open="' + ok + '"][data-id="' + oid + '"]' : null;
    } else if (!was) { P.opener = null; P.back = null; }
    if (was && P.kind === kind && P.id === id && P.data) return;
    P.kind = kind;
    P.id = id;
    P.data = null;
    P.cform = null;
    P.nedit = 0;
    P.tedit = 0;
    P.fu = false;
    var n = ++P.seq;
    el.innerHTML = bar(kind);
    $('#cic-rel-p-scroll').innerHTML = '<h2 id="cic-rel-p-name" class="cic-rel-p__name" tabindex="-1">Loading…</h2>';
    if (!was) {
      el.hidden = false;
      if (scrim) scrim.hidden = false;
      document.documentElement.classList.add('cic-rel-locked');
      window.requestAnimationFrame(function () { el.classList.add('is-in'); });
    }
    $('.cic-rel-p__close').focus();
    R.api(path(kind, id)).then(function (d) {
      if (n !== P.seq) return;
      P.data = d;
      var s = saved();
      P.open = {};
      foldsOf(d).forEach(function (f) { P.open[f] = relFoldOpen(s, kind, f, dflt(f, d)); });
      drawBody();
      $('#cic-rel-p-name').focus();
    }, function (e) {
      if (n === P.seq) sorry(e.status === 404 ? GONE : FAIL);
    });
  }

  /**
   * Closes the panel, takes #org-12 off the address (putting back the Knowledge tab's #kn-{id}, from cicRel.kp.hash(), when
   * a page is open there) and gives the focus back to what opened it (or that row).
   */
  function close() {
    if (!isOpen()) return;
    var kind = P.kind, id = P.id, opener = P.opener, back = P.back;
    P.seq++;
    P.kind = '';
    P.id = 0;
    P.data = null;
    P.opener = null;
    P.back = null;
    R.opener = null;
    el.classList.remove('is-in');
    el.hidden = true;
    el.innerHTML = '';
    if (scrim) scrim.hidden = true;
    document.documentElement.classList.remove('cic-rel-locked');
    if (/^#(org|contact)-\d+$/.test(location.hash)) {
      var kn = R.kp && typeof R.kp.hash === 'function' ? R.kp.hash() : '';
      try { history.replaceState(history.state, '', location.pathname + location.search + kn); } catch (e) { location.hash = kn; }
    }
    var to = opener && opener.isConnected ? opener : null;
    to = to || (back && document.querySelector(back)) || document.querySelector('#cic-rel-list [data-open="' + kind + '"][data-id="' + id + '"]') || document.getElementById('cic-rel-q');
    if (to) to.focus();
  }

  /** Whether a form in the panel holds something typed but not saved: a field that differs from how it was drawn. The
      Relationship saves as soon as it changes, so it doesn't count. */
  function typed() {
    return $$('[data-form] input, [data-form] select, [data-form] textarea').some(function (f) {
      if (f.tagName !== 'SELECT') return f.value !== f.defaultValue;
      var drawn = Array.prototype.filter.call(f.options, function (o) { return o.defaultSelected; })[0] || f.options[0];
      return !!drawn && f.value !== drawn.value;
    });
  }

  /**
   * Escape, Close and the scrim: closes, but with something typed and not saved, asks first. Cancel keeps the panel
   * open with the focus where it was.
   */
  function leave() {
    if (!isOpen()) return;
    var at = document.activeElement;
    if (typed() && !window.confirm(LOSE)) {
      if (at && el.contains(at)) at.focus();
      return;
    }
    close();
  }

  /**
   * Draws the open record again from the panel data it has, keeping what staff typed. relationships.js calls it when
   * the index arrives or its Organizations change, so the Organization select and past organizations list them all.
   * Not while a save is out: its answer redraws, and a refusal's messages go in the form on screen.
   */
  function redraw() {
    if (isOpen() && P.data && !P.busy) drawBody();
  }

  R.panel = { open: open, close: close, redraw: redraw };

  /* ---------- Events ---------- */

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-p]');
    if (!t || !el.contains(t)) return;
    var p = t.getAttribute('data-p'), id = parseInt(t.getAttribute('data-id'), 10) || 0, d = P.data;
    if (p === 'close') return leave();
    if (!d) return;
    if (p !== 'fold') say(''); // the last save's message is about that save, not what staff do next
    if (p === 'fold') {
      var f = t.closest('[data-fold]').getAttribute('data-fold'), on = !P.open[f];
      setFold(f, on);
      return remember(f, on);
    }
    if (p === 'trash') {
      // window.confirm() inside bulk.trash() is the question, so typed() isn't asked; moved: the panel closes (only while
      // it still shows this record: another may have been opened while the route ran) and the list's notice (with Undo)
      // takes the focus. Not moved, or an error: the panel says why while it still shows this record, else the notice does.
      var gone = P.id, kind = P.kind, still = function () { return isOpen() && P.kind === kind && P.id === gone; };
      return R.bulk.trash(LIST[kind], [gone], d.name || '(No name)', function (a) {
        var hit = (a.changed || []).some(function (c) { return parseInt(c.id, 10) === gone; });
        if (hit) { if (still()) close(); return; }
        var no = (a.skipped || [])[0];
        if (still()) say('Not moved to the Trash: ' + (no && no.reason ? no.reason : 'you can’t change it') + '.');
      }, false, t, still).catch(function (e) {
        if (still()) say(e.message);
      });
    }
    if (p === 'log') return reveal('log', 'cic-rel-p-tp-summary');
    if (p === 'note') return reveal('notes', 'cic-rel-p-note');
    if (p === 'task') return reveal('tasks', 'cic-rel-p-task-title');
    if (p === 'fu') {
      var box = $('#cic-rel-p-tp-fu'), form = t.closest('form'), on = box.hidden;
      P.fu = on;
      box.hidden = !on;
      t.setAttribute('aria-expanded', String(on));
      t.textContent = on ? 'No follow-up' : 'Add a follow-up task';
      if (on) return focusOn('#cic-rel-p-tp-fu-title');
      ['task_title', 'task_due'].forEach(function (k) { form.elements[k].value = ''; });
      clearErrors(box);
      return;
    }
    if (p === 't-edit' || p === 't-cancel') {
      P.tedit = p === 't-edit' ? id : 0;
      drawBody();
      return focusOn(p === 't-edit' ? '#cic-rel-p-task-' + id + '-title' : '[data-p="t-edit"][data-id="' + id + '"]');
    }
    if (p === 't-done') return setTaskStatus(id, 'done', t.closest('li'));
    if (p === 't-reopen') return setTaskStatus(id, 'open', t.closest('li'));
    if (p === 't-del') return removeTask(id, t.closest('li'));
    if (p === 'open') return R.open('contact', id, t);
    if (p === 'tp-del') return remove('touchpoints', id, 'Delete this touchpoint? This can’t be undone.');
    if (p === 'n-del') return remove('notes', id, 'Delete this note? This can’t be undone.');
    if (p === 'n-edit' || p === 'n-cancel') {
      P.nedit = p === 'n-edit' ? id : 0;
      drawBody();
      return focusOn(p === 'n-edit' ? '#cic-rel-p-n-' + id : '[data-p="n-edit"][data-id="' + id + '"]');
    }
    if (p === 'c-edit' || p === 'c-add' || p === 'c-cancel') {
      P.cform = p === 'c-edit' ? id : p === 'c-add' ? 'new' : null;
      drawBody();
      if (P.cform !== null) return focusOn('.cic-rel-p__cform input');
      return focusOn(id ? '[data-p="c-edit"][data-id="' + id + '"]' : '[data-p="c-add"]');
    }
    if (p === 'c-remove') {
      var c = d.contacts.filter(function (x) { return x.id === id; })[0];
      if (!c) return;
      var who = c.name, org = d.name;
      if (!window.confirm('Remove ' + who + ' from ' + org + '? They stay a Contact, with ' + org + ' under past organizations.')) return;
      send(t.closest('li'), path('contact', id), { org: 0 }).then(function (r) {
        if (!r) return;
        reload().then(function () { focusOn('[data-p="c-add"]'); say('Saved.'); });
        R.refresh();
      });
    }
  });

  el.addEventListener('submit', function (ev) {
    var form = ev.target.closest('[data-form]'), which = form && form.getAttribute('data-form');
    ev.preventDefault();
    if (which && SUBMIT[which] && P.data) SUBMIT[which](form);
  });

  // the Relationship saves on change; Partner can't be chosen here
  el.addEventListener('change', function (ev) {
    if (ev.target.name === 'repeat_unit' && ev.target.form) return relTaskRepeat(ev.target.form);
    if (ev.target.id !== 'cic-rel-p-rel' || !P.data) return;
    var s = ev.target, scope = s.closest('.cic-rel-p__rel');
    s.disabled = true; // off until it is answered, as the buttons are
    send(scope, path('org', P.id), { relationship: s.value }).then(function (panel) {
      s.disabled = false;
      if (!panel) { s.value = s.getAttribute('data-was'); s.focus(); return; }
      took(panel).then(function () { focusOn('#cic-rel-p-rel'); say('Saved.'); });
      R.refresh();
    });
  });

  // Escape closes (asking first when something is typed); Tab stays inside the panel while it is open
  document.addEventListener('keydown', function (ev) {
    if (!isOpen()) return;
    if (ev.key === 'Escape') { ev.preventDefault(); leave(); return; }
    if (ev.key !== 'Tab') return;
    var all = $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]')
      .filter(function (x) { return x.offsetParent !== null || x === document.activeElement; });
    if (!all.length) return;
    var first = all[0], last = all[all.length - 1], a = document.activeElement;
    if (!el.contains(a)) { ev.preventDefault(); first.focus(); } else if (ev.shiftKey && (a === first || a.id === 'cic-rel-p-name')) { ev.preventDefault(); last.focus(); } else if (!ev.shiftKey && a === last) { ev.preventDefault(); first.focus(); }
  });

  if (scrim) scrim.addEventListener('click', leave);

  // going back to an address without a record closes the panel
  window.addEventListener('hashchange', function () {
    if (isOpen() && !/^#(org|contact)-\d+$/.test(location.hash)) close();
  });
})();
