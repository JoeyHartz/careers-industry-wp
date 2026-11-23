/*! Careers & Industry: Open roles page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, chipRow = A.chipRow, esc = A.esc, pageHead = A.pageHead;

  SECTION('jobs.head', 'Page heading', function () {
    return pageHead('01', T('Open roles|Page label', 'For students'), 'Open roles', T('Open roles|Intro', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. Checked every weekday morning; each listing links straight to the employer or the board it came from.'));
  });
  SECTION('jobs.board', 'Job board', function () {
    return '<div class="wrap"><div class="split"><aside class="filters" aria-label="Filters">' +
      '<div><span class="big-count tabnum" id="job-count">…</span><span style="display:block;font-weight:600" id="job-count-l">open positions</span></div>' +
      chipRow('prog', T('Open roles|Filters › Program', 'PROGRAM')) +
      chipRow('level', T('Open roles|Filters › Type', 'TYPE')) +
      chipRow('region', T('Open roles|Filters › Where', 'WHERE')) +
      '<div class="fgroup"><label for="job-q" style="display:block;font:700 12px/1 var(--sans);letter-spacing:.12em;margin-bottom:8px">' +
      T('Open roles|Filters › Search', 'SEARCH') +
      '</label><input class="search-in" id="job-q" type="search" placeholder="' +
      A.attr(T('Open roles|Filters › Search placeholder', 'Company, title or city')) +
      '" value="' +
      esc(A.S.jq) +
      '"></div>' +
      '<label class="toggle"><input type="checkbox" id="t-saved" ' +
      (A.S.savedOnly ? 'checked' : '') +
      '><span class="sw" aria-hidden="true"></span>' +
      T('Open roles|Filters › Saved roles', 'Saved roles') +
      ' (<span id="saved-n">' +
      A.S.saved.length +
      '</span>)</label>' +
      '<p class="small muted" style="margin:0">' +
      T('Open roles|Disclaimer', 'Listings are gathered by an automated search and can close without notice. Confirm dates, pay and eligibility on the employer’s site. For roles outside the US, check visa and work-authorization requirements with the employer and with Illinois International before applying.') +
      '</p>' +
      '</aside><div class="body"><div id="feed-status" role="status"></div><div id="job-list" aria-live="polite"></div><nav class="pager" id="job-pager" aria-label="Positions pages" hidden></nav></div></div></div>';
  });
});
