/* Prototype: which layout of the Saved jobs tab on the Relationships page serves staff reading students' interest per Organization and adding job-feed employers as Prospects? Variants: A (rows by Organization), B (postings table), C (list and panel). Switch: the ?variant= URL query parameter. Provisional values: 7, each marked provisional on its line. Throwaway: lives only on prototype/saved-jobs-tab. */

/*
 * Everything here is in memory. The saved postings and the students are made up, and the postings are put on the first
 * real Organizations in the page's index (cicRel.data.orgs). Add as prospect and Export CSV change nothing on the site:
 * Add changes only this page's copy, and the CSV is built in the browser.
 */
(function () {
  var KEYS = ['A', 'B', 'C'];
  var NAMES = { A: 'rows by Organization', B: 'postings table', C: 'list and panel' };
  var key = (function () { var v = new URLSearchParams(location.search).get('variant'); return KEYS.indexOf(v) === -1 ? 'A' : v; })();
  var PAGE = 25;

  var STUDENTS = [
    { id: 1, name: 'Avery Kim', prog: 'Industrial Design', year: 2027 },
    { id: 2, name: 'Jordan Patel', prog: 'Graphic Design', year: 2027 },
    { id: 3, name: 'Riley Chen', prog: 'Industrial Design', year: 2028 },
    { id: 4, name: 'Morgan Diaz', prog: 'Graphic Design', year: 2026 },
    { id: 5, name: 'Taylor Brooks', prog: 'Industrial Design', year: 2027 },
    { id: 6, name: 'Casey Nguyen', prog: 'Graphic Design', year: 2028 },
    { id: 7, name: 'Sam Rivera', prog: 'Industrial Design', year: 2026 }
  ];
  // org: an index into the real Organizations (null: matches no Organization)
  var POSTINGS = [
    { title: 'Industrial Design Intern', company: 'org', org: 0, students: [1, 3, 5, 7] },
    { title: 'CMF Design Intern', company: 'org', org: 0, students: [3, 5] },
    { title: 'Junior Product Designer', company: 'org', org: 0, students: [7] },
    { title: 'Brand Designer', company: 'org', org: 1, students: [2, 4, 6] },
    { title: 'UI Design Intern, Mobile', company: 'org', org: 2, students: [2, 6] },
    { title: 'Packaging Design Co-op', company: 'Arbor Outdoor Co.', org: null, students: [1, 5] },
    { title: 'Visual Designer', company: 'Lumen Bank', org: null, students: [4] }
  ];
  var EMPLOYERS = [
    { name: 'Arbor Outdoor Co.', domain: 'arboroutdoor.com', open: 3, saves: 2 },
    { name: 'Lumen Bank', domain: 'lumenbank.com', open: 2, saves: 1 },
    { name: 'Kestrel Mobility', domain: 'kestrelmobility.com', open: 4, saves: 0 },
    { name: 'Northline Studio', domain: '', open: 1, saves: 0 }
  ];
  var added = {}; // employer name → the status line it shows
  var seg = 'report', pick = 0; // B: the Organization filter ('' all, 'none' not an Organization yet, else an id)

  function esc(s) { return window.relEsc ? window.relEsc(s) : String(s); }
  function orgs() { return ((window.cicRel || {}).data || {}).orgs || []; }
  function orgOf(p) { var o = orgs()[p.org]; return p.org === null || !o ? null : o; }
  function company(p) { var o = orgOf(p); return p.company === 'org' ? (o ? o.name : 'Unknown employer') : p.company; }
  function student(id) { return STUDENTS.filter(function (s) { return s.id === id; })[0]; }
  function studentLine(s) { return '<a href="#" data-sj-stub="Opens ' + esc(s.name) + '’s account">' + esc(s.name) + '</a> <span class="cic-sj__muted">' + esc(s.prog) + ', ' + s.year + '</span>'; }
  function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
  function uniq(list) { return list.filter(function (x, i) { return list.indexOf(x) === i; }); }

  /** The report: one group per Organization (and one for postings that match none), highest student count first. */
  function groups() {
    var by = {}, order = [];
    POSTINGS.forEach(function (p) {
      var o = orgOf(p), k = o ? 'o' + o.id : 'none';
      if (!by[k]) { by[k] = { org: o, postings: [] }; order.push(k); }
      by[k].postings.push(p);
    });
    return order.map(function (k) {
      var g = by[k];
      g.students = uniq([].concat.apply([], g.postings.map(function (p) { return p.students; })));
      return g;
    }).sort(function (a, b) { return (!a.org) - (!b.org) || b.students.length - a.students.length; });
  }
  function forOrg(id) { return groups().filter(function (g) { return g.org && g.org.id === id; })[0] || null; }
  function open() { return EMPLOYERS.filter(function (e) { return !added[e.name] || added[e.name].shown; }); }
  function left() { return EMPLOYERS.filter(function (e) { return !added[e.name]; }).length; }

  // ---------- the panel's Saved jobs fold (the same in every variant)
  function foldSummary(d) {
    var g = forOrg(d.id);
    return g ? plural(g.students.length, 'student', 'students') + ', ' + plural(g.postings.length, 'posting', 'postings') : 'None yet';
  }
  function foldBody(d) {
    var g = forOrg(d.id);
    if (!g) return '<p class="cic-rel-p__empty">No student has saved this Organization’s postings yet.</p>';
    return '<p>' + plural(g.students.length, 'student', 'students') + ' saved ' + g.postings.length + ' of its postings' + '.</p>' +
      '<ul class="cic-sj__plist">' + g.postings.map(function (p) {
        return '<li><details><summary><strong>' + esc(p.title) + '</strong> · ' + plural(p.students.length, 'student', 'students') + '</summary><ul class="cic-sj__people">' +
          p.students.map(function (id) { return '<li>' + studentLine(student(id)) + '</li>'; }).join('') + '</ul></details></li>';
      }).join('') + '</ul>';
  }

  // ---------- the tab's frame: segments, the feed line, Export CSV
  function frame(inner) {
    var n = left();
    return '<div class="cic-sj__bar" role="group" aria-label="Saved jobs">' +
      '<button type="button" class="button' + (seg === 'report' ? ' button-primary' : '') + '" data-sj-seg="report" aria-pressed="' + (seg === 'report') + '">Report</button>' +
      '<button type="button" class="button' + (seg === 'emp' ? ' button-primary' : '') + '" data-sj-seg="emp" aria-pressed="' + (seg === 'emp') + '">Not yet Organizations' + (n ? ' <span class="cic-rel__n">' + n + '</span>' : '') + '</button>' +
      (seg === 'report' ? '<button type="button" class="button cic-sj__csv" data-sj-csv>Export CSV</button>' : '') + '</div>' +
      (seg === 'emp' ? '<p class="cic-sj__muted">From the job feed as of Dec 11, 2026, 8:05 am.</p>' : '') +
      '<p class="cic-rel__count" role="status" id="cic-sj-count">' + esc(countLine()) + '</p>' + inner;
  }
  function countLine() {
    if (seg === 'emp') { var n = left(); return n ? plural(n, 'employer', 'employers') + ' in the job feed aren’t Organizations yet.' : 'Every employer in the job feed is an Organization.'; }
    var all = uniq([].concat.apply([], POSTINGS.map(function (p) { return p.students; })));
    return all.length ? plural(all.length, 'student', 'students') + ' saved ' + plural(POSTINGS.length, 'posting', 'postings') + '.' : 'No saved jobs yet.';
  }

  // ---------- the employer list (one row each, phase 8's row with a status line), shared by A and C
  function employerRows() {
    var list = open();
    if (!list.length) return '';
    return '<ul class="cic-rel__rows">' + list.slice(0, PAGE).map(function (e) {
      var a = added[e.name];
      return '<li class="cic-rel__row"><div class="cic-rel__main"><div class="cic-rel__line"><strong>' + esc(e.name) + '</strong></div>' +
        '<div class="cic-rel__sub">' + esc(plural(e.open, 'open posting', 'open postings') + ' · ' + plural(e.saves, 'save', 'saves')) + (e.domain ? ' · ' + esc(e.domain) : '') + '</div>' +
        (a ? '<p class="cic-sj__done" tabindex="-1" id="cic-sj-done-' + esc(e.name.replace(/\W/g, '')) + '">' + esc(a.msg) + ' <a href="#" data-sj-stub="Opens the new Prospect’s panel">Open</a></p>' : '') + '</div>' +
        '<div class="cic-rel__side">' + (a ? '' : '<button type="button" class="button button-primary" data-sj-add="' + esc(e.name) + '" aria-label="Add ' + esc(e.name) + ' as a prospect">Add as prospect</button>') + '</div></li>';
    }).join('') + '</ul>';
  }

  // ---------- A: one row per Organization; it opens to its postings, and each posting to its students
  function variantA() {
    if (seg === 'emp') return employerRows();
    return '<ul class="cic-rel__rows">' + groups().map(function (g, i) {
      var name = g.org ? '<button type="button" class="cic-rel__name" data-open="org" data-id="' + esc(g.org.id) + '">' + esc(g.org.name) + '</button>' : '<strong>Not an Organization yet</strong>';
      return '<li class="cic-rel__row cic-sj__a"><div class="cic-rel__main">' + name +
        '<div class="cic-rel__sub">' + esc(plural(g.students.length, 'student', 'students') + ' · ' + plural(g.postings.length, 'posting', 'postings')) + '</div>' +
        '<details class="cic-sj__more"><summary>Postings and students</summary><ul class="cic-sj__plist">' + g.postings.map(function (p) {
          return '<li><details><summary>' + esc(p.title) + (g.org ? '' : ' · ' + esc(company(p))) + ' · ' + plural(p.students.length, 'student', 'students') + '</summary><ul class="cic-sj__people">' +
            p.students.map(function (id) { return '<li>' + studentLine(student(id)) + '</li>'; }).join('') + '</ul></details></li>';
        }).join('') + '</ul></details></div>' +
        '<div class="cic-rel__side cic-sj__big" aria-hidden="true">' + g.students.length + '</div></li>';
    }).join('') + '</ul>';
  }

  // ---------- B: one table row per posting, filtered by Organization; the employers are a table too
  function variantB() {
    if (seg === 'emp') {
      var list = open();
      if (!list.length) return '';
      return '<table class="widefat striped cic-sj__table"><thead><tr><th scope="col">Employer</th><th scope="col">Open postings</th><th scope="col">Saves</th><th scope="col">Domain</th><th scope="col"><span class="screen-reader-text">Add</span></th></tr></thead><tbody>' +
        list.map(function (e) {
          var a = added[e.name];
          return '<tr><td data-th="Employer"><strong>' + esc(e.name) + '</strong>' + (a ? '<p class="cic-sj__done" tabindex="-1" id="cic-sj-done-' + esc(e.name.replace(/\W/g, '')) + '">' + esc(a.msg) + ' <a href="#" data-sj-stub="Opens the new Prospect’s panel">Open</a></p>' : '') + '</td>' +
            '<td data-th="Open postings">' + e.open + '</td><td data-th="Saves">' + e.saves + '</td><td data-th="Domain">' + esc(e.domain || '—') + '</td>' +
            '<td>' + (a ? '' : '<button type="button" class="button button-primary" data-sj-add="' + esc(e.name) + '" aria-label="Add ' + esc(e.name) + ' as a prospect">Add as prospect</button>') + '</td></tr>';
        }).join('') + '</tbody></table>';
    }
    var gs = groups(), opts = '<option value="">All Organizations</option>' + gs.map(function (g) {
      var v = g.org ? String(g.org.id) : 'none';
      return '<option value="' + v + '"' + (String(pick) === v ? ' selected' : '') + '>' + esc(g.org ? g.org.name : 'Not an Organization yet') + '</option>';
    }).join('');
    var rows = POSTINGS.filter(function (p) { var o = orgOf(p); return !pick || (pick === 'none' ? !o : o && String(o.id) === String(pick)); })
      .sort(function (a, b) { return b.students.length - a.students.length; });
    return '<p><label for="cic-sj-org">Organization</label> <select id="cic-sj-org" data-sj-pick>' + opts + '</select></p>' +
      '<table class="widefat striped cic-sj__table"><thead><tr><th scope="col">Posting</th><th scope="col">Organization</th><th scope="col">Students</th><th scope="col">Who saved it</th></tr></thead><tbody>' +
      rows.map(function (p) {
        var o = orgOf(p);
        return '<tr><td data-th="Posting"><strong>' + esc(p.title) + '</strong></td>' +
          '<td data-th="Organization">' + (o ? '<button type="button" class="cic-rel__link" data-open="org" data-id="' + esc(o.id) + '">' + esc(o.name) + '</button>' : esc(company(p)) + ' <span class="cic-sj__muted">(not an Organization yet)</span>') + '</td>' +
          '<td data-th="Students">' + p.students.length + '</td>' +
          '<td data-th="Who saved it">' + p.students.map(function (id) { return studentLine(student(id)); }).join('<br>') + '</td></tr>';
      }).join('') + '</tbody></table>';
  }

  // ---------- C: rows like the Organizations list; a row opens the side panel, where the Saved jobs fold holds the detail
  function variantC() {
    if (seg === 'emp') return employerRows();
    return '<ul class="cic-rel__rows">' + groups().map(function (g) {
      if (!g.org) {
        return '<li class="cic-rel__row"><div class="cic-rel__main"><strong>Not an Organization yet</strong>' +
          '<div class="cic-rel__sub">' + esc(g.postings.map(company).filter(function (x, i, a) { return a.indexOf(x) === i; }).join(', ')) + '</div>' +
          '<p class="cic-sj__muted">Add them from <button type="button" class="button-link" data-sj-seg="emp">Not yet Organizations</button>.</p></div>' +
          '<div class="cic-rel__side"><div>' + esc(plural(g.students.length, 'student', 'students')) + '</div><div class="cic-rel__last">' + esc(plural(g.postings.length, 'posting', 'postings')) + '</div></div></li>';
      }
      var o = g.org, top = g.postings.slice().sort(function (a, b) { return b.students.length - a.students.length; })[0];
      return '<li class="cic-rel__row"><div class="cic-rel__main"><button type="button" class="cic-rel__name" data-open="org" data-id="' + esc(o.id) + '" data-sj-fold>' + esc(o.name) + '</button>' +
        '<div class="cic-rel__sub">Most saved: ' + esc(top.title) + '</div><div class="cic-rel__chips"><span class="cic-rel__chip is-' + esc(o.rel) + '">' + esc(o.rel) + '</span></div></div>' +
        '<div class="cic-rel__side"><div>' + esc(plural(g.students.length, 'student', 'students')) + '</div><div class="cic-rel__last">' + esc(plural(g.postings.length, 'posting', 'postings')) + '</div></div></li>';
    }).join('') + '</ul>';
  }

  var el = null;
  function draw(focusId) {
    if (!el) return;
    el.innerHTML = frame(key === 'A' ? variantA() : key === 'B' ? variantB() : variantC());
    if (focusId) { var f = document.getElementById(focusId); if (f) f.focus(); }
  }

  function csv() {
    var q = function (v) { v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var lines = [['organization', 'posting', 'company', 'student', 'program', 'class_year', 'report_date'].join(',')];
    POSTINGS.forEach(function (p) {
      var o = orgOf(p);
      p.students.forEach(function (id) { var s = student(id); lines.push([o ? o.name : '', p.title, company(p), s.name, s.prog, s.year, '2026-12-11'].map(q).join(',')); });
    });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([lines.join('\r\n') + '\r\n'], { type: 'text/csv' }));
    a.download = 'saved-jobs-2026-12-11.csv';
    document.body.appendChild(a); a.click(); a.remove();
  }

  // relationships.js and relationships-panel.js call these while ?variant= is in the address.
  window.cicRelSaved = {
    show: function (target) { el = target; draw(); var n = 0; (function wait() { if (orgs().length) return draw(); if (n++ < 40) setTimeout(wait, 250); })(); }, // the index may load after the tab is shown
    foldSummary: foldSummary,
    foldBody: foldBody,
    openFold: function () { return key === 'C'; }
  };

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-sj-seg], [data-sj-add], [data-sj-csv], [data-sj-stub]');
    if (!t) return;
    if (t.hasAttribute('data-sj-stub')) { ev.preventDefault(); window.alert('Prototype: ' + t.getAttribute('data-sj-stub') + '.'); return; }
    if (!el || !el.contains(t)) return;
    if (t.hasAttribute('data-sj-seg')) { seg = t.getAttribute('data-sj-seg'); draw(); }
    else if (t.hasAttribute('data-sj-csv')) csv();
    else if (t.hasAttribute('data-sj-add')) {
      var name = t.getAttribute('data-sj-add');
      added[name] = { msg: 'Added ' + name + ' as a Prospect.', shown: true };
      draw('cic-sj-done-' + name.replace(/\W/g, ''));
    }
  });
  document.addEventListener('change', function (ev) {
    if (!ev.target.hasAttribute || !ev.target.hasAttribute('data-sj-pick') || !el) return;
    pick = ev.target.value; draw('cic-sj-org');
  });

  // The switcher bar: fixed at the bottom, arrows and the arrow keys, wrapping.
  function go(step) {
    var u = new URL(location.href);
    u.searchParams.set('variant', KEYS[(KEYS.indexOf(key) + step + KEYS.length) % KEYS.length]);
    location.href = u.toString();
  }
  function bar() {
    var b = document.createElement('div');
    b.className = 'cic-proto-bar';
    b.innerHTML = '<button type="button" aria-label="Previous variant">←</button><span>' + key + ' (' + NAMES[key] + ')</span><button type="button" aria-label="Next variant">→</button>';
    b.firstChild.addEventListener('click', function () { go(-1); });
    b.lastChild.addEventListener('click', function () { go(1); });
    document.body.appendChild(b);
  }
  if (document.body) bar(); else document.addEventListener('DOMContentLoaded', bar);
  document.addEventListener('keydown', function (ev) {
    var a = document.activeElement;
    if (a && (a.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.getAttribute('role') === 'tab')) return;
    if (ev.key === 'ArrowLeft') go(-1);
    if (ev.key === 'ArrowRight') go(1);
  });
})();
