/*! Careers & Industry Core: the Relationships page's Saved jobs tab. It reads the saved jobs report from ci/v1/rel/saved
    (inc/relationships/rest.php, saved.php) and shows it in two segments: Report (each Organization whose postings
    students saved, opening to the postings and then to the students) and Not yet Organizations (the employers in the job
    feed that aren't Organizations, each with Add as prospect, which posts to ci/v1/rel/saved/prospect). Export CSV
    downloads ci/v1/rel/saved/export. It runs after relationships.js and relationships-panel.js and uses relEsc,
    cicRel.api, cicRel.open (through relationships.js's [data-open] handler) and cicRel.refresh; relationships.js calls
    cicRel.saved.show() when the tab opens, and the panel's Saved jobs fold draws its postings with relSjPostings(). */

/* The tab's pure helpers. They are top-level so the panel can use relSjPostings() and dev/checks.php can lift and run them. */

/** The Report's count line: "1 student saved 2 postings.", or "No saved jobs yet." when nobody saved one. */
function relSjCount(data) {
  var t = (data && data.total) || {}, s = parseInt(t.students, 10) || 0, p = parseInt(t.postings, 10) || 0;
  if (s < 1 || p < 1) return 'No saved jobs yet.';
  return [s, s === 1 ? ' student saved ' : ' students saved ', p, p === 1 ? ' posting.' : ' postings.'].join('');
}

/** Not yet Organizations' count line: "{n} employers in the job feed aren’t Organizations yet.", or "Every employer in the job feed is an Organization." */
function relSjEmpCount(data) {
  var n = ((data && data.employers) || []).length;
  if (n < 1) return 'Every employer in the job feed is an Organization.';
  return n === 1 ? '1 employer in the job feed isn’t an Organization yet.' : [n, ' employers in the job feed aren’t Organizations yet.'].join('');
}

/** The line about the job feed over Not yet Organizations: stale "From the job feed as of {asOf}.", failed the failed line, ok ''. */
function relSjFeedLine(feed) {
  var f = feed || {};
  if (f.state === 'stale') return ['From the job feed as of ', f.asOf, '.'].join('');
  if (f.state === 'failed') return 'The job feed couldn’t be read, so this list is empty for now. The report still counts saved jobs.';
  return '';
}

/** A student's line, as markup: the name as a link to their account, then " {Program}, {year}" with whichever are present. */
function relSjStudent(s) {
  var x = s || {}, more = [x.program, parseInt(x.year, 10) || ''].filter(Boolean).join(', ');
  return '<a href="' + relEsc(x.edit) + '">' + relEsc(x.name) + '</a>' + (more ? ' <span class="cic-rel-sj__more">' + relEsc(more) + '</span>' : '');
}

/**
 * Postings with their students, as markup: one line per posting, "{title} · {n} students", with " (no longer in the job
 * feed)" after the title when it isn't live. Each line is a button (aria-expanded) opening its students, one per line.
 * id is the prefix of the lists' IDs, unique on the page. The Report's rows and the panel's Saved jobs fold use it.
 */
function relSjPostings(postings, id) {
  var items = (postings || []).map(function (p, i) {
    var list = p.students || [], n = list.length, box = [id, i].join('-');
    var line = [p.title, p.live ? '' : ' (no longer in the job feed)', ' · ', n, n === 1 ? ' student' : ' students'].join('');
    var people = list.map(function (s) { return '<li>' + relSjStudent(s) + '</li>'; }).join('');
    return '<li><button type="button" class="button-link cic-rel-sj__toggle" data-sj-toggle aria-expanded="false" aria-controls="' + relEsc(box) + '">' +
      '<span class="cic-rel-sj__chev" aria-hidden="true"></span>' + relEsc(line) + '</button>' +
      '<ul class="cic-rel-sj__students" id="' + relEsc(box) + '" hidden>' + people + '</ul></li>';
  }).join('');
  return '<ul class="cic-rel-sj__postings">' + items + '</ul>';
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-saved'), root = document.getElementById('cic-rel');
  if (!el || !root) return;
  var PAGE = 25;
  var LOADING = 'Loading…';
  var FAIL = 'Couldn’t load saved jobs. Reload the page to try again.';
  var NOEXPORT = 'Couldn’t export. Try again.';
  var SOMETHING = 'Something went wrong. Reload the page and try again.';
  // the state: the report, the open segment, how many rows show in each, the employers as drawn, the Adds waiting for an
  // answer, the latest load's number and whether an export is out
  var S = { data: null, seg: R.savedSeg === 'employers' ? 'employers' : 'report', shown: { report: PAGE, employers: PAGE }, emp: [], busy: {}, seq: 0, exporting: false };
  var $ = function (s, r) { return (r || el).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || el).querySelectorAll(s)); };

  /** n and a word, plural unless n is 1: "1 student", "2 students". */
  function count(n, one, many) { return [n, n === 1 ? one : many].join(' '); }

  /** The tab's frame, drawn once: the segments, Export CSV, the feed line, the count line (the tab's live region) and the list. */
  function frame() {
    el.innerHTML = '<div class="cic-rel-sj__bar"><div class="cic-rel-sj__segs" role="group" aria-label="Saved jobs">' +
      '<button type="button" class="button" data-sj-seg="report" aria-pressed="false">Report</button>' +
      '<button type="button" class="button" data-sj-seg="employers" aria-pressed="false">Not yet Organizations <span class="cic-rel__n"></span></button></div>' +
      '<button type="button" class="button cic-rel-sj__csv" data-sj-csv>Export CSV</button></div>' +
      '<p class="cic-rel-sj__feed" hidden></p>' +
      '<p class="cic-rel__count" id="cic-rel-sj-count" role="status"></p>' +
      '<div class="cic-rel-sj__list" id="cic-rel-sj-list"></div>';
  }

  /** One Organization's row in the Report: its name (opening its panel), its counts, and "Postings and students". */
  function orgRow(o) {
    var box = ['cic-rel-sj-o', o.id].join('-'), n = (o.postings || []).length;
    var sub = [count(parseInt(o.students, 10) || 0, 'student', 'students'), count(n, 'posting', 'postings')].join(' · ');
    return '<li class="cic-rel__row cic-rel-sj__row"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><button type="button" class="cic-rel__name" data-open="org" data-id="' + relEsc(o.id) + '">' + relEsc(o.name || '(No name)') + '</button></div>' +
      '<div class="cic-rel__sub">' + relEsc(sub) + '</div>' +
      '<button type="button" class="button-link cic-rel-sj__toggle" data-sj-toggle aria-expanded="false" aria-controls="' + relEsc(box) + '">' +
      '<span class="cic-rel-sj__chev" aria-hidden="true"></span>Postings and students</button>' +
      '<div class="cic-rel-sj__open" id="' + relEsc(box) + '" hidden>' + relSjPostings(o.postings, box) + '</div></div></li>';
  }

  /** The Report's last row, for saved postings that match no Organization: the companies, and a way to Not yet Organizations. */
  function noneRow(none) {
    var names = (none.companies || []).join(', ');
    return '<li class="cic-rel__row cic-rel-sj__row cic-rel-sj__none"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><strong>Not an Organization yet</strong></div>' +
      (names ? '<div class="cic-rel__sub">' + relEsc(names) + '</div>' : '') +
      '<p class="cic-rel-sj__to">Add them from <button type="button" class="cic-rel__link" data-sj-seg="employers">Not yet Organizations</button>.</p></div></li>';
  }

  /** One employer's row: name, counts and domain, Add as prospect, and its status line (which takes the focus after Add). */
  function empRow(e, i) {
    var sub = [count(parseInt(e.open, 10) || 0, 'open posting', 'open postings'), count(parseInt(e.saves, 10) || 0, 'save', 'saves')].concat(e.domain ? [e.domain] : []).join(' · ');
    return '<li class="cic-rel__row cic-rel-sj__row" data-sj-row="' + relEsc(i) + '"><div class="cic-rel__main">' +
      '<div class="cic-rel__line"><strong class="cic-rel-sj__emp">' + relEsc(e.name) + '</strong></div>' +
      '<div class="cic-rel__sub">' + relEsc(sub) + '</div>' +
      '<p class="cic-rel-sj__said" tabindex="-1"></p></div>' +
      '<div class="cic-rel__side"><button type="button" class="button" data-sj-add="' + relEsc(i) + '">Add as prospect<span class="screen-reader-text"> ' + relEsc(e.name) + '</span></button></div></li>';
  }

  /** "Show {n} more" under a list with more rows than show. */
  function more(rest) {
    return rest > 0 ? '<p class="cic-rel__more"><button type="button" class="button" data-sj-more>' + relEsc(['Show ', Math.min(rest, PAGE), ' more'].join('')) + '</button></p>' : '';
  }

  /** The segment counts, which segment is pressed, Export CSV (on the Report only) and the feed line (on Not yet Organizations only). */
  function bars() {
    var d = S.data || {}, n = (d.employers || []).length, feed = $('.cic-rel-sj__feed'), line = relSjFeedLine(d.feed);
    $$('[data-sj-seg]', $('.cic-rel-sj__segs')).forEach(function (b) {
      var on = b.getAttribute('data-sj-seg') === S.seg;
      b.setAttribute('aria-pressed', String(on));
      b.classList.toggle('button-primary', on);
    });
    $('.cic-rel-sj__segs .cic-rel__n').textContent = S.data && n ? String(n) : '';
    $('[data-sj-csv]').hidden = S.seg !== 'report';
    feed.textContent = S.data && S.seg === 'employers' ? line : '';
    feed.hidden = !feed.textContent;
  }

  /** Draws the open segment's count line and rows from the report: the first rows of the list, then "Show {n} more". */
  function draw() {
    var d = S.data, list = $('#cic-rel-sj-list'), html, rest;
    bars();
    if (!d) return;
    if (S.seg === 'employers') {
      S.emp = (d.employers || []).slice();
      rest = S.emp.length - S.shown.employers;
      html = S.emp.slice(0, S.shown.employers).map(empRow).join('');
      html = html ? '<ul class="cic-rel__rows">' + html + '</ul>' + more(rest) : '';
      $('#cic-rel-sj-count').textContent = relSjEmpCount(d);
    } else {
      var orgs = d.orgs || [], none = d.none || {};
      rest = orgs.length - S.shown.report;
      html = orgs.slice(0, S.shown.report).map(orgRow).join('') + (rest <= 0 && none.postings > 0 ? noneRow(none) : '');
      html = html ? '<ul class="cic-rel__rows">' + html + '</ul>' + more(rest) : '';
      $('#cic-rel-sj-count').textContent = relSjCount(d);
    }
    list.innerHTML = html;
  }

  /** Keeps the segment in the address (&seg=employers), so a reload stays there. */
  function remember() {
    try {
      var u = new URL(location.href);
      if (S.seg === 'employers') u.searchParams.set('seg', 'employers'); else u.searchParams.delete('seg');
      history.replaceState(history.state, '', u.toString());
    } catch (e) { /* an old browser keeps the address as it was */ }
  }

  /**
   * Fetches GET rel/saved and draws the open segment. With keep, the rows on screen stay as they are (an Add's status line
   * and the focus with them) and only the counts are drawn again. An answer that a later load overtook draws nothing.
   */
  function load(keep) {
    var seq = ++S.seq;
    return R.api('rel/saved').then(function (d) {
      if (seq !== S.seq) return;
      S.data = d || {};
      if (!keep) return draw();
      bars();
      $('#cic-rel-sj-count').textContent = S.seg === 'employers' ? relSjEmpCount(S.data) : relSjCount(S.data);
    }, function () {
      if (seq !== S.seq || keep) return;
      $('#cic-rel-sj-count').textContent = FAIL; // the count line is the tab's live region, so the failure is announced
      $('#cic-rel-sj-list').innerHTML = '<p class="cic-rel__empty">' + relEsc(FAIL) + '</p>';
    });
  }

  /** Called by relationships.js each time the tab opens: draws the frame the first time, then loads the report again. */
  function show() {
    if (!$('#cic-rel-sj-list')) frame();
    S.data = null;
    S.shown = { report: PAGE, employers: PAGE };
    bars();
    $('#cic-rel-sj-count').textContent = '';
    $('#cic-rel-sj-list').innerHTML = '<p class="cic-rel__empty">' + relEsc(LOADING) + '</p>';
    load(false);
  }

  /** Opens or closes what a toggle button controls (Postings and students, or a posting's students), here or in the panel. */
  function toggle(b) {
    var box = document.getElementById(b.getAttribute('aria-controls')), on = b.getAttribute('aria-expanded') !== 'true';
    b.setAttribute('aria-expanded', String(on));
    if (box) box.hidden = !on;
  }

  /** Downloads the report as a CSV file. Export CSV is off while it is out; a failure says so in the count line. */
  function exportCsv(b) {
    if (S.exporting) return;
    S.exporting = true;
    b.disabled = true;
    R.api('rel/saved/export').then(function (d) {
      download(d.filename, d.csv);
    }, function () {
      $('#cic-rel-sj-count').textContent = NOEXPORT;
    }).then(function () {
      S.exporting = false;
      b.disabled = false;
      b.focus();
    });
  }

  /** Saves text as a file through a link to a Blob, as the Import and export tab does. */
  function download(name, text) {
    var url = URL.createObjectURL(new Blob([text], { type: 'text/csv;charset=utf-8' })), a = document.createElement('a');
    a.href = url; a.download = name; a.hidden = true;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  /**
   * Adds an employer as a Prospect. The button is off while the request is out, so a double click can't make two. On
   * success the button goes, the row's status line says so with an Open button for the new Prospect's panel and takes
   * the focus, and the report and the page's index load again (the rows on screen stay). On a refusal the status line
   * says why, takes the focus, and the button stays.
   */
  function add(b) {
    var i = parseInt(b.getAttribute('data-sj-add'), 10), e = S.emp[i], li = b.closest('[data-sj-row]');
    if (!e || !li || S.busy[i]) return;
    S.busy[i] = true;
    b.disabled = true;
    li.setAttribute('aria-busy', 'true');
    var said = $('.cic-rel-sj__said', li);
    R.api('rel/saved/prospect', { body: { name: e.name } }).then(function (d) {
      var side = $('.cic-rel__side', li);
      if (side) side.parentNode.removeChild(side);
      said.classList.remove('is-bad');
      said.innerHTML = relEsc(d.message) + ' <button type="button" class="cic-rel__link" data-open="org" data-id="' + relEsc(d.id) + '">Open<span class="screen-reader-text"> ' + relEsc(d.name) + '</span></button>';
      said.focus();
      load(true);
      if (typeof R.refresh === 'function') R.refresh();
    }, function (err) {
      var fields = err && err.data && err.data.fields;
      said.classList.add('is-bad');
      said.textContent = fields && fields.name ? String(fields.name) : err && err.status ? err.message : SOMETHING;
      b.disabled = false;
      said.focus();
    }).then(function () {
      S.busy[i] = false;
      li.removeAttribute('aria-busy');
    });
  }

  // the toggles are handled on the whole page, as the panel's Saved jobs fold has them too
  root.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-sj-toggle]');
    if (t && root.contains(t)) toggle(t);
  });

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-sj-seg], [data-sj-csv], [data-sj-add], [data-sj-more]');
    if (!t || !el.contains(t)) return;
    if (t.hasAttribute('data-sj-csv')) return exportCsv(t);
    if (t.hasAttribute('data-sj-add')) return add(t);
    if (t.hasAttribute('data-sj-more')) {
      var from = S.shown[S.seg];
      S.shown[S.seg] += PAGE;
      draw();
      var next = $$(S.seg === 'employers' ? '.cic-rel-sj__list [data-sj-add]' : '.cic-rel-sj__list .cic-rel__name')[from];
      if (next) next.focus();
      return;
    }
    S.seg = t.getAttribute('data-sj-seg') === 'employers' ? 'employers' : 'report';
    remember();
    draw();
    // the link in the last row went with the list: the focus goes to the segment it chose
    if (!t.isConnected) $(['.cic-rel-sj__segs [data-sj-seg="', S.seg, '"]'].join('')).focus();
  });

  R.saved = { show: show };
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
