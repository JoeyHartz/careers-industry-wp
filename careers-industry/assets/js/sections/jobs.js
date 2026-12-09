/*! Careers & Industry: Open roles page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, chipRow = A.chipRow, esc = A.esc, pageHead = A.pageHead;

  SECTION('jobs.head', 'Page heading', function () {
    return pageHead('01', T('Open roles|Page label', 'For students'), 'Open roles', T('Open roles|Intro', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. The list is updated every weekday morning. Each listing links to the employer’s posting or the job board it came from.'), T('Open roles|Intro, second paragraph', 'Entry-level design roles are competitive. Apply widely, and search for every version of the title you want.'));
  });
  SECTION('jobs.board', 'Job board', function () {
    return '<div class="wrap"><div class="split"><aside class="filters" aria-label="Filters">' +
      '<div><span class="big-count tabnum" id="job-count">…</span><span style="display:block;font-weight:600" id="job-count-l">open positions</span></div>' +
      chipRow('prog', T('Open roles|Filters › Program', 'Program')) +
      chipRow('level', T('Open roles|Filters › Type', 'Type')) +
      chipRow('region', T('Open roles|Filters › Where', 'Location')) +
      '<div class="fgroup"><label for="job-q" style="display:block;font:700 12px/1 var(--sans);letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px">' +
      T('Open roles|Filters › Search', 'Search') +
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
      T('Open roles|Disclaimer', 'Listings come from an automated search and can close without notice. Check dates, pay and eligibility on the employer’s site. International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position. For roles outside the US, also check visa requirements with the employer.') +
      '</p>' +
      '</aside><div class="body"><div id="feed-status" role="status"></div><div id="job-list" aria-live="polite"></div><nav class="pager" id="job-pager" aria-label="Positions pages" hidden></nav></div></div></div>';
  });
});
