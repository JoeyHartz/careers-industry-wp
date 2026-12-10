/*! Careers & Industry Core: the Relationships page's "To link" list, a segment of the Contacts tab. It lists the people who
    took part in a Review Event or Expo and might be a Contact the site already has, from ci/v1/rel/people, grouped under each
    event, and links them, creates a Contact for them or sets them aside through ci/v1/rel/people/{key}
    (inc/relationships/rest.php, people.php). It runs after relationships.js and relationships-panel.js and uses relEsc,
    relDate, cicRel.api, cicRel.render and cicRel.refresh; relationships.js calls cicRel.people.show() when the segment opens,
    and its [data-open] handler opens a suggested Contact's panel. */

/* The list's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/** The count line: "1 person to link", "{n} people to link", or "Nobody to link." for none. */
function relPeopleCount(n) {
  n = parseInt(n, 10) || 0;
  if (n < 1) return 'Nobody to link.';
  return n === 1 ? '1 person to link' : n + ' people to link';
}

/** A person's role line: their roles joined with " and ", then " · " and the Organization (or the typed organization) when there is one. */
function relPeopleLine(p) {
  var roles = ((p && p.roles) || []).join(' and ');
  return [roles, p && p.org].filter(Boolean).join(' · ');
}

/** Whether a suggestion's value matches the person's, for Compare: the same apart from case and spaces at the ends, and not empty. */
function relPeopleSame(a, b) {
  var x = String(a == null ? '' : a).trim().toLowerCase();
  return x !== '' && x === String(b == null ? '' : b).trim().toLowerCase();
}

/** A row's status after staff act on it: done is linked, created or later; name is the Contact's (the person's for later). */
function relPeopleDone(done, name) {
  if (done === 'linked') return 'Linked to ' + name + '. Touchpoint logged.';
  if (done === 'created') return 'Created a Contact for ' + name + '. Touchpoint logged.';
  return 'Not now. ' + name + ' comes back after the next run.';
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var list = document.getElementById('cic-rel-list');
  if (!list) return;
  var PAGE = 100;
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var MIGHT = 'Might be:', LINK = 'Link to ', CREATE = 'Create a new Contact', LATER = 'Not now', COMPARE = 'Compare', SAME = ' (same)', NONE = 'None';
  // Compare's rows: the label, the person's field, the suggestion's field
  var FIELDS = [['Name', 'name', 'name'], ['Email', 'email', 'email'], ['Works at', 'org', 'orgName'], ['Job title', 'title', 'title']];
  // the state: the events as GET rel/people gave them, each row's status once staff acted ({ ok, msg }), how many rows show,
  // the rows waiting for an answer, the latest request's number, the count line, and each row's label for the names
  // screen readers hear ({person} at {event})
  var S = { events: null, said: {}, shown: PAGE, busy: {}, seq: 0, countEl: null, labels: {} };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || list).querySelectorAll(s)); };

  /** Every held person, in the order shown: events newest first, people by name (as the route sorts them). */
  function people() {
    var out = [];
    (S.events || []).forEach(function (ev) { (ev.people || []).forEach(function (p) { out.push({ ev: ev, p: p }); }); });
    return out;
  }

  /** The person with this key, or null. */
  function byKey(key) {
    var all = people();
    for (var i = 0; i < all.length; i++) if (all[i].p.key === key) return all[i].p;
    return null;
  }

  /** How many rows are still waiting for staff. */
  function open() {
    return people().filter(function (x) { return !(S.said[x.p.key] && S.said[x.p.key].ok); }).length;
  }

  /** What a row calls the person: their name, or their email when the site has no name. */
  function who(p) { return p.name || p.email; }

  /**
   * Each row's label, "{person} at {event}", for the names screen readers hear, so no two rows' buttons sound the same: the
   * same person held at two events differs by the event. Two rows that would still share a label (two people of one name
   * at one event, or two events of one title) add the person's email and the event's date.
   */
  function labels() {
    var all = people(), seen = {}, out = {};
    var base = all.map(function (x) { return [who(x.p), ' at ', x.ev.title].join(''); });
    base.forEach(function (b) { seen[b] = (seen[b] || 0) + 1; });
    all.forEach(function (x, i) {
      out[x.p.key] = seen[base[i]] > 1 ? [who(x.p), ' (', x.p.email, ') at ', x.ev.title, ', ', relDate(x.ev.day)].join('') : base[i];
    });
    return out;
  }

  /**
   * One suggestion under "Might be:": its name (opening its panel), email, job title at Organization, and why. The name
   * button's accessible name adds the email and the row's label, as two suggestions can share a name ("Same name") and one
   * Contact can be suggested in two rows.
   */
  function suggestion(x, lab) {
    var work = [x.title, x.orgName].filter(Boolean).join(' at ');
    var name = [x.name || x.email, ' (', x.email, '), might be ', lab].join('');
    return '<li><button type="button" class="cic-rel__link" data-open="contact" data-id="' + relEsc(x.id) + '" aria-label="' + relEsc(name) + '">' + relEsc(x.name || x.email) + '</button>' +
      ' · ' + relEsc(x.email) + (work ? ' · ' + relEsc(work) : '') + ' <span class="cic-rel__chip">' + relEsc(x.why) + '</span></li>';
  }

  /** A Compare cell's text: the suggestion's value with " (same)" when it matches the person's, or "None" when empty. */
  function cell(v, mine) {
    return v ? v + (relPeopleSame(v, mine) ? SAME : '') : NONE;
  }

  /** One Compare block's fields as label and value pairs: each label in FIELDS, then its value from vals, in that order. */
  function pairs(vals) {
    var dl = FIELDS.map(function (f, i) { return '<dt>' + relEsc(f[0]) + '</dt><dd>' + relEsc(vals[i]) + '</dd>'; }).join('');
    return '<dl class="cic-rel-pl__pairs">' + dl + '</dl>';
  }

  /**
   * Compare: the person beside each suggestion, field by field; a suggestion's matching field ends with " (same)", in words.
   * Two layouts of the same facts, and the stylesheet shows one: a table on a wide screen (each suggestion's column headed
   * by its name and, under it, its email, as names can repeat), and below 782 px one block per column with the fields as
   * label and value pairs, so six narrow columns never break words on a phone.
   */
  function compare(p, lab) {
    var s = p.sugg || [];
    var names = s.map(function (x) { return '<th scope="col">' + relEsc(x.name || x.email) + '<span class="screen-reader-text">, </span><span class="cic-rel-pl__mail">' + relEsc(x.email) + '</span></th>'; }).join('');
    var head = '<tr><td></td><th scope="col">' + relEsc(relPeopleLine(p)) + '</th>' + names + '</tr>';
    var body = FIELDS.map(function (f) {
      var mine = p[f[1]] || '';
      var theirs = s.map(function (x) { return '<td>' + relEsc(cell(x[f[2]] || '', mine)) + '</td>'; }).join('');
      return '<tr><th scope="row">' + relEsc(f[0]) + '</th><td>' + relEsc(mine || NONE) + '</td>' + theirs + '</tr>';
    }).join('');
    var theirs = s.map(function (x) {
      return '<div class="cic-rel-pl__block"><p class="cic-rel-pl__bh">' + relEsc(x.name || x.email) + '<span class="screen-reader-text">, </span><span class="cic-rel-pl__mail">' + relEsc(x.email) + '</span></p>' +
        pairs(FIELDS.map(function (f) { return cell(x[f[2]] || '', p[f[1]] || ''); })) + '</div>';
    }).join('');
    var blocks = '<div class="cic-rel-pl__block"><p class="cic-rel-pl__bh">' + relEsc(relPeopleLine(p)) + '</p>' + pairs(FIELDS.map(function (f) { return p[f[1]] || NONE; })) + '</div>' + theirs;
    return '<details class="cic-rel-pl__cmp"><summary>' + relEsc(COMPARE) + '<span class="screen-reader-text">' + relEsc([' ', lab, ' with the Contacts they might be'].join('')) + '</span></summary>' +
      '<table class="widefat cic-rel-pl__table"><thead>' + head + '</thead><tbody>' + body + '</tbody></table><div class="cic-rel-pl__blocks">' + blocks + '</div></details>';
  }

  /**
   * A row's choices: "Might be:" with the suggestions and Compare (when there are any), then a Link button per suggestion
   * (the first the primary one, each showing the Contact's email), Create a new Contact and Not now. The words shown are the
   * same in every row; the names screen readers hear start with them and add the row's label ({person} at {event}), so a
   * button's name is unique in the list even when one person is held at two events or one Contact is suggested twice.
   */
  function choices(p, lab) {
    var s = p.sugg || [], items = s.map(function (x) { return suggestion(x, lab); }).join(''), out = '';
    if (s.length) out = '<p class="cic-rel-pl__label">' + relEsc(MIGHT) + '</p><ul class="cic-rel-pl__sugg">' + items + '</ul>' + compare(p, lab);
    var links = s.map(function (x, i) {
      var text = [LINK, x.name || x.email, ' (', x.email, ')'].join('');
      return '<button type="button" class="' + (i ? 'button' : 'button button-primary') + '" data-pl-link="' + relEsc(x.id) + '" aria-label="' + relEsc([text, ': ', lab].join('')) + '">' + relEsc(text) + '</button>';
    }).join('');
    return '<div class="cic-rel-pl__choose">' + out + '<div class="cic-rel-pl__acts">' + links +
      '<button type="button" class="button" data-pl-create aria-label="' + relEsc([CREATE, ' for ', lab].join('')) + '">' + relEsc(CREATE) + '</button>' +
      '<button type="button" class="button-link cic-rel-pl__later" data-pl-later aria-label="' + relEsc([LATER, ' for ', lab].join('')) + '">' + relEsc(LATER) + '</button></div></div>';
  }

  /** One person's row: who they are, their choices until staff act, and the status line (a live region the focus moves to). */
  function row(p) {
    var said = S.said[p.key], line = relPeopleLine(p), lab = S.labels[p.key] || who(p);
    return '<li class="cic-rel__row cic-rel-pl__person" data-key="' + relEsc(p.key) + '"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><strong class="cic-rel-pl__who" tabindex="-1">' + relEsc(who(p)) + '</strong></div>' +
      (line ? '<div class="cic-rel__sub">' + relEsc(line) + '</div>' : '') +
      '<div class="cic-rel__email">' + relEsc(p.email) + '</div>' +
      (said && said.ok ? '' : choices(p, lab)) +
      '<p class="cic-rel-pl__said' + (said && !said.ok ? ' is-bad' : '') + '" role="status" tabindex="-1">' + relEsc(said ? said.msg : '') + '</p>' +
      '</div></li>';
  }

  /** Draws the list: the first S.shown rows, grouped under each event's title and date, then "Show {n} more" when there are more. */
  function draw() {
    var all = people(), html = '', at = null, rest = all.length - S.shown;
    S.labels = labels();
    all.slice(0, S.shown).forEach(function (x) {
      if (at !== x.ev) {
        html += (at ? '</ul>' : '') + '<h2 class="cic-rel__h">' + relEsc(x.ev.title) + ' <span class="cic-rel-pl__day">' + relEsc(relDate(x.ev.day)) + '</span></h2><ul class="cic-rel__rows">';
        at = x.ev;
      }
      html += row(x.p);
    });
    if (at) html += '</ul>';
    if (!all.length) html = '<p class="cic-rel__empty">' + relEsc(relPeopleCount(0)) + '</p>';
    if (rest > 0) html += '<p class="cic-rel__more"><button type="button" class="button" data-pl-more>' + relEsc(['Show ', Math.min(rest, PAGE), ' more'].join('')) + '</button></p>';
    list.innerHTML = '<div class="cic-rel-pl__tolink">' + html + '</div>';
    S.countEl.textContent = relPeopleCount(open());
  }

  /**
   * Shows the segment in the list and count line relationships.js hands over. When the list already holds it (the index
   * reloaded after an action), only the count line is set again, so the rows' statuses and the focus stay. Otherwise it
   * fetches GET rel/people, showing the page's loading line meanwhile; an answer that comes after staff left the segment
   * draws nothing.
   */
  function show(listEl, countEl) {
    S.countEl = countEl;
    if (S.events && list.querySelector('.cic-rel-pl__tolink')) { countEl.textContent = relPeopleCount(open()); return; }
    var seq = ++S.seq;
    S.said = {};
    S.busy = {};
    S.shown = PAGE;
    countEl.textContent = '';
    list.innerHTML = '<p class="cic-rel__empty cic-rel-pl__wait">Loading…</p>';
    R.api('rel/people').then(function (d) {
      if (seq !== S.seq || !list.querySelector('.cic-rel-pl__wait')) return;
      S.events = d.events || [];
      draw();
    }, function () {
      if (seq !== S.seq || !list.querySelector('.cic-rel-pl__wait')) return;
      countEl.textContent = FAIL; // the count line is the page's live region, so the failure is announced
      list.innerHTML = '<p class="cic-rel__empty">' + relEsc(FAIL) + '</p>';
    });
  }

  /**
   * Sends staff's choice for a row: link (with the Contact), create or later. On success the row's choices go, its status
   * line says what happened and takes the focus, the count line and the segment's count drop, and after Link or Create
   * the index reloads (a Contact changed). On a refusal the row stays, its status line says why and the focus goes back
   * to the button.
   */
  function act(btn, action, contact) {
    var li = btn.closest('[data-key]'), key = li ? li.getAttribute('data-key') : '';
    if (!key || S.busy[key]) return;
    S.busy[key] = true;
    li.setAttribute('aria-busy', 'true');
    var said = li.querySelector('.cic-rel-pl__said'), body = { action: action };
    if (action === 'link') body.contact = contact;
    R.api('rel/people/' + encodeURIComponent(key), { body: body }).then(function (d) {
      var p = byKey(key) || {}, msg = relPeopleDone(d.done, d.done === 'later' ? who(p) : (d.name || who(p)));
      S.said[key] = { ok: true, msg: msg };
      var ch = li.querySelector('.cic-rel-pl__choose');
      if (ch) ch.parentNode.removeChild(ch);
      said.classList.remove('is-bad');
      said.textContent = msg;
      said.focus();
      S.countEl.textContent = relPeopleCount(open());
      if (R.data) R.data.toLink = parseInt(d.toLink, 10) || 0;
      if (typeof R.render === 'function') R.render(); // the segment's count; the rows stay as they are
      if (d.done !== 'later' && typeof R.refresh === 'function') R.refresh();
    }, function (e) {
      var fields = e && e.data && e.data.fields, msg;
      if (e && e.status === 400 && fields && typeof fields === 'object') msg = Object.keys(fields).map(function (k) { return String(fields[k]); }).join(' ');
      else msg = e && e.status ? e.message : FAIL;
      S.said[key] = { ok: false, msg: msg };
      said.classList.add('is-bad');
      said.textContent = msg;
      btn.focus();
    }).then(function () {
      S.busy[key] = false;
      li.removeAttribute('aria-busy');
    });
  }

  list.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-pl-link], [data-pl-create], [data-pl-later], [data-pl-more]');
    if (!t || !list.contains(t)) return;
    if (t.hasAttribute('data-pl-link')) return act(t, 'link', parseInt(t.getAttribute('data-pl-link'), 10) || 0);
    if (t.hasAttribute('data-pl-create')) return act(t, 'create', 0);
    if (t.hasAttribute('data-pl-later')) return act(t, 'later', 0);
    var from = S.shown;
    S.shown += PAGE;
    draw();
    var next = $$('.cic-rel-pl__who')[from];
    if (next) next.focus();
  });

  R.people = { show: show };
})();
