/* Prototype: which layout of the "To link" list on the Relationships page (a Contacts tab segment) serves staff confirming near-match people after an Expo or Review Event? Variants: A (rows by event), B (compare side by side), C (best-guess table). Switch: the ?variant= URL query parameter. Provisional values: 8, each marked provisional on its line. Throwaway: lives only on prototype/to-link-list. */

/*
 * Everything here is in memory: the people held for staff are made-up rows, the suggested Contacts are looked up by
 * name in the page's real index (cicRel.data), and Link, Create and Not now change only this page's copy.
 */
(function () {
  // relationships.js's config replaces window.cicRel after this file runs, so the page is read at call time.
  var R = { get data() { return (window.cicRel || {}).data; } };
  var KEYS = ['A', 'B', 'C'];
  var NAMES = { A: 'rows by event', B: 'compare side by side', C: 'best-guess table' };
  var key = (function () { var v = new URLSearchParams(location.search).get('variant'); return KEYS.indexOf(v) === -1 ? 'A' : v; })();

  // The people a run held, each with the Contacts it suggests (by name and email in the real index) and why.
  var PEOPLE = [
    { id: 1, name: 'Dana Okafor', email: 'dana.okafor+expo@lumenstudio.com', role: 'Representative', org: 'Lumen Studio', event: 'Illinois Design Expo 2027', day: '2027-03-04',
      sugg: [{ email: 'dana.okafor@lumenstudio.com', why: 'Email differs only by +expo' }, { email: 'dokafor@gmail.com', why: 'Same name' }] },
    { id: 2, name: 'Sam Reyes', email: 'samreyes@harborworks.com', role: 'Panelist', org: 'Harbor Works', event: 'Illinois Design Expo 2027', day: '2027-03-04',
      sugg: [{ email: 'sam.reyes@harborworks.com', why: 'Email differs only by a dot' }] },
    { id: 3, name: 'Marcus Lee', email: 'marcus.lee@lumenstudo.com', role: 'Representative', org: 'Lumen Studio', event: 'Illinois Design Expo 2027', day: '2027-03-04',
      sugg: [{ email: 'marcus.lee@lumenstudio.com', why: 'Email one letter apart' }] },
    { id: 4, name: 'Priya Nand', email: 'pnand@gmail.com', role: 'Reviewer', org: 'Prairie Goods (as typed)', event: 'Spring Portfolio Reviews', day: '2027-02-18',
      sugg: [{ email: 'priya@prairiegoods.co', why: 'Same name' }] }
  ];
  var done = {}; // id → 'linked' | 'created' | 'later', with the message shown on the row
  var picked = PEOPLE[0].id; // B: the person open on the right

  function esc(s) { return window.relEsc ? window.relEsc(s) : String(s); }
  function contactBy(email) {
    var cs = (R.data && R.data.contacts) || [];
    for (var i = 0; i < cs.length; i++) if ((cs[i].email || '').toLowerCase() === email) return cs[i];
    return null;
  }
  function suggestions(p) {
    return p.sugg.map(function (s) { var c = contactBy(s.email); return c ? { c: c, why: s.why } : null; }).filter(Boolean);
  }
  function open() { return PEOPLE.filter(function (p) { return !done[p.id]; }); }
  function dayLine(ymd) { return window.relDate ? window.relDate(ymd) : ymd; }
  function work(c) { return [c.title, c.orgName].filter(Boolean).join(' at '); }
  function personLine(p) { return esc(p.role) + ' · ' + esc(p.org); }
  function doneLine(p) {
    var d = done[p.id];
    return '<p class="cic-rel-pl__done" role="status">' + esc(d.msg) + ' <button type="button" class="button-link" data-undo="' + p.id + '">Undo</button></p>';
  }
  function act(id, what, cid) {
    var p = PEOPLE.filter(function (x) { return x.id === id; })[0], c = cid ? ((R.data.contacts || []).filter(function (x) { return x.id === cid; })[0]) : null;
    var msg = what === 'linked' ? 'Linked to ' + c.name + '. Touchpoint logged for ' + p.event + '.'
      : what === 'created' ? 'New Contact created for ' + p.name + '. Touchpoint logged for ' + p.event + '.'
      : 'Not now. ' + p.name + ' comes back after the next run.';
    done[id] = { what: what, msg: msg };
    if (key === 'B') { var next = open()[0]; if (next) picked = next.id; }
    draw();
  }
  var actions = function (p, s) {
    return (s ? s.map(function (x) { return '<button type="button" class="button" data-link="' + p.id + '" data-cid="' + x.c.id + '">Link to ' + esc(x.c.name) + '</button>'; }).join('') : '') +
      '<button type="button" class="button" data-create="' + p.id + '">Create a new Contact</button>' +
      '<button type="button" class="button-link" data-later="' + p.id + '">Not now</button>';
  };

  // A: one row per person, grouped under each event; the suggestions sit in the row, each with its Link button.
  function variantA() {
    var groups = {}, order = [];
    PEOPLE.forEach(function (p) { if (!groups[p.event]) { groups[p.event] = []; order.push(p.event); } groups[p.event].push(p); });
    return order.map(function (ev) {
      var ps = groups[ev];
      return '<h2 class="cic-rel__h">' + esc(ev) + ' <span class="cic-rel-pl__muted">' + esc(dayLine(ps[0].day)) + '</span></h2><ul class="cic-rel__rows">' +
        ps.map(function (p) {
          var s = suggestions(p);
          return '<li class="cic-rel__row cic-rel-pl__a"><div class="cic-rel__main"><div class="cic-rel__line"><strong>' + esc(p.name) + '</strong></div>' +
            '<div class="cic-rel__sub">' + personLine(p) + '</div><div class="cic-rel__email">' + esc(p.email) + '</div>' +
            (done[p.id] ? doneLine(p) :
              '<p class="cic-rel-pl__label">Might be:</p><ul class="cic-rel-pl__sugg">' + s.map(function (x) {
                return '<li><button type="button" class="cic-rel__link" data-open="contact" data-id="' + x.c.id + '">' + esc(x.c.name) + '</button> · ' + esc(x.c.email) +
                  (work(x.c) ? ' · ' + esc(work(x.c)) : '') + ' <span class="cic-rel__chip">' + esc(x.why) + '</span></li>';
              }).join('') + '</ul><div class="cic-rel-pl__acts">' + actions(p, s) + '</div>') +
            '</div></li>';
        }).join('') + '</ul>';
    }).join('');
  }

  // B: the people on the left; the one picked on the right, beside each suggested Contact, field by field.
  function variantB() {
    var list = '<ul class="cic-rel__rows cic-rel-pl__people">' + PEOPLE.map(function (p) {
      var on = p.id === picked;
      return '<li class="cic-rel__row' + (on ? ' is-on' : '') + '"><button type="button" class="cic-rel__name" data-pick="' + p.id + '" aria-current="' + (on ? 'true' : 'false') + '">' + esc(p.name) + '</button>' +
        '<div class="cic-rel__sub">' + esc(p.role) + ' · ' + esc(p.event) + '</div>' + (done[p.id] ? '<div class="cic-rel-pl__muted">' + esc(done[p.id].what === 'later' ? 'Not now' : 'Done') + '</div>' : '') + '</li>';
    }).join('') + '</ul>';
    var p = PEOPLE.filter(function (x) { return x.id === picked; })[0], s = suggestions(p);
    var rowsOf = [['Name', function (x) { return x.name; }], ['Email', function (x) { return x.email; }], ['Works at', function (x) { return x.orgName || (typeof x.org === 'string' ? x.org : ''); }], ['Job title', function (x) { return x.title || ''; }]];
    var head = '<tr><th scope="col"></th><th scope="col">' + esc(p.role) + ' at ' + esc(p.event) + '</th>' + s.map(function (x) {
      return '<th scope="col"><button type="button" class="cic-rel__link" data-open="contact" data-id="' + x.c.id + '">' + esc(x.c.name) + '</button><div class="cic-rel-pl__muted">' + esc(x.why) + '</div></th>';
    }).join('') + '</tr>';
    var body = rowsOf.map(function (r) {
      return '<tr><th scope="row">' + r[0] + '</th><td>' + esc(r[1](p)) + '</td>' + s.map(function (x) {
        var v = r[1](x.c), same = v && String(v).toLowerCase() === String(r[1](p)).toLowerCase();
        return '<td' + (same ? ' class="is-same"' : '') + '>' + esc(v || '—') + '</td>';
      }).join('') + '</tr>';
    }).join('');
    var foot = done[p.id] ? '' : '<tr><th scope="row"></th><td><button type="button" class="button" data-create="' + p.id + '">Create a new Contact</button> <button type="button" class="button-link" data-later="' + p.id + '">Not now</button></td>' +
      s.map(function (x) { return '<td><button type="button" class="button button-primary" data-link="' + p.id + '" data-cid="' + x.c.id + '">Link to this Contact</button></td>'; }).join('') + '</tr>';
    return '<div class="cic-rel-pl__b">' + list + '<div class="cic-rel-pl__cmp">' + (done[p.id] ? doneLine(p) : '') +
      '<table class="widefat cic-rel-pl__table"><thead>' + head + '</thead><tbody>' + body + foot + '</tbody></table></div></div>';
  }

  // C: one table row per person with the best suggestion already chosen; tick rows and link them all at once.
  function variantC() {
    var rows = PEOPLE.map(function (p) {
      var s = suggestions(p), best = s[0], more = s.slice(1);
      var who = '<strong>' + esc(p.name) + '</strong><div class="cic-rel__email">' + esc(p.email) + '</div><div class="cic-rel__sub">' + personLine(p) + '</div>';
      if (done[p.id]) return '<tr><td></td><td>' + who + '</td><td colspan="2">' + doneLine(p) + '</td><td class="cic-rel-pl__muted">' + esc(p.event) + '</td></tr>';
      var match = best ? '<button type="button" class="cic-rel__link" data-open="contact" data-id="' + best.c.id + '">' + esc(best.c.name) + '</button><div class="cic-rel__email">' + esc(best.c.email) + '</div><div class="cic-rel-pl__muted">' + esc(best.why) + '</div>' +
        (more.length ? '<details class="cic-rel-pl__more"><summary>' + more.length + ' other ' + (more.length === 1 ? 'match' : 'matches') + '</summary>' + more.map(function (x) {
          return '<div><button type="button" class="button-link" data-link="' + p.id + '" data-cid="' + x.c.id + '">Link to ' + esc(x.c.name) + ' (' + esc(x.c.email) + ')</button> <span class="cic-rel-pl__muted">' + esc(x.why) + '</span></div>';
        }).join('') + '</details>' : '') : '—';
      return '<tr><td><input type="checkbox" data-tick="' + p.id + '" aria-label="Link ' + esc(p.name) + ' to the suggested Contact"' + (best ? '' : ' disabled') + '></td><td>' + who + '</td><td>' + match + '</td>' +
        '<td class="cic-rel-pl__acts">' + (best ? '<button type="button" class="button" data-link="' + p.id + '" data-cid="' + best.c.id + '">Link</button>' : '') +
        '<button type="button" class="button" data-create="' + p.id + '">Create new</button><button type="button" class="button-link" data-later="' + p.id + '">Not now</button></td>' +
        '<td class="cic-rel-pl__muted">' + esc(p.event) + '<br>' + esc(dayLine(p.day)) + '</td></tr>';
    }).join('');
    return '<p class="cic-rel-pl__bulk"><button type="button" class="button button-primary" data-bulk>Link ticked people</button></p>' +
      '<table class="widefat striped cic-rel-pl__table"><thead><tr><td class="check-column"><span class="screen-reader-text">Tick</span></td><th scope="col">Person</th><th scope="col">Best match</th><th scope="col">Choose</th><th scope="col">Event</th></tr></thead><tbody>' + rows + '</tbody></table>';
  }

  var listEl, countEl;
  function draw() {
    if (!listEl) return;
    var n = open().length;
    countEl.textContent = n ? n + (n === 1 ? ' person to link' : ' people to link') : 'Nobody to link.';
    listEl.innerHTML = key === 'A' ? variantA() : key === 'B' ? variantB() : variantC();
    var seg = document.querySelector('[data-seg="tolink"] .cic-rel__n');
    if (seg) seg.textContent = n ? String(n) : '';
  }

  // relationships.js calls these for its "To link" segment while ?variant= is in the address.
  window.cicRelToLink = {
    count: function () { return open().length; },
    render: function (list, count) { listEl = list; countEl = count; draw(); }
  };

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-link], [data-create], [data-later], [data-undo], [data-pick], [data-bulk]');
    if (!t || !listEl || !listEl.contains(t)) return;
    if (t.hasAttribute('data-link')) act(+t.getAttribute('data-link'), 'linked', +t.getAttribute('data-cid'));
    else if (t.hasAttribute('data-create')) act(+t.getAttribute('data-create'), 'created');
    else if (t.hasAttribute('data-later')) act(+t.getAttribute('data-later'), 'later');
    else if (t.hasAttribute('data-undo')) { delete done[+t.getAttribute('data-undo')]; draw(); }
    else if (t.hasAttribute('data-pick')) { picked = +t.getAttribute('data-pick'); draw(); }
    else if (t.hasAttribute('data-bulk')) {
      Array.prototype.slice.call(listEl.querySelectorAll('[data-tick]:checked')).forEach(function (b) {
        var p = PEOPLE.filter(function (x) { return x.id === +b.getAttribute('data-tick'); })[0], s = suggestions(p);
        if (s[0]) done[p.id] = { what: 'linked', msg: 'Linked to ' + s[0].c.name + '. Touchpoint logged for ' + p.event + '.' };
      });
      draw();
    }
  });

  // The switcher bar: fixed at the bottom, arrows and the arrow keys, wrapping.
  function go(step) {
    var u = new URL(location.href);
    u.searchParams.set('variant', KEYS[(KEYS.indexOf(key) + step + KEYS.length) % KEYS.length]);
    location.href = u.toString();
  }
  var bar = document.createElement('div');
  bar.className = 'cic-proto-bar';
  bar.innerHTML = '<button type="button" aria-label="Previous variant">←</button><span>' + key + ' (' + NAMES[key] + ')</span><button type="button" aria-label="Next variant">→</button>';
  bar.firstChild.addEventListener('click', function () { go(-1); });
  bar.lastChild.addEventListener('click', function () { go(1); });
  document.body.appendChild(bar);
  document.addEventListener('keydown', function (ev) {
    var a = document.activeElement;
    if (a && (a.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.getAttribute('role') === 'tab')) return;
    if (ev.key === 'ArrowLeft') go(-1);
    if (ev.key === 'ArrowRight') go(1);
  });
})();
