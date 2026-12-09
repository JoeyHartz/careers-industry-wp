/*! Careers & Industry: Fairs & events page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, esc = A.esc, pageHead = A.pageHead, split = A.split;

  SECTION('events.head', 'Page heading', function () {
    return pageHead('03', T('Fairs & events|Page label', 'Students & partners'), 'Fairs & events', T('Fairs & events|Intro', 'Career fairs, the Illinois Design Expo in Chicago, workshops, guest speakers, exhibitions, portfolio reviews and field trips.'));
  });
  SECTION('events.fair', 'The spring fair', function () {
    return split(SN() + ' · ' + new Date(A.FAIR_TS).toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }).replace(/^(\w+), /, '$1 · '), T('Fairs & events|The spring fair › Heading', 'Spring career fair'), '<div class="fair"><h3>' + T('Fairs & events|The spring fair › Name', 'FAA Spring Career &amp; Internship Fair') + '</h3><b>' + new Date(A.FAIR_TS).toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + ' · ' + T('Fairs & events|The spring fair › Time and place', '10 a.m. to 3 p.m. · Illini Union, Rooms A–C · Open to all College of Fine & Applied Arts students') + '</b>' +
        '<div class="cd" id="cd" role="timer" aria-label="Time until the fair"><div><b id="cd-d">0</b><span>Days</span></div><div><b id="cd-h">0</b><span>Hours</span></div><div><b id="cd-m">0</b><span>Minutes</span></div><div><b id="cd-s">0</b><span>Seconds</span></div></div>' +
        '<div class="tabs" role="tablist" id="fair-tabs"><button role="tab" type="button" data-action="fair-tab" data-v="students" aria-selected="' + (A.S.fairTab === 'students') + '">' + T('Fairs & events|The spring fair › Students tab', 'For students') + '</button><button role="tab" type="button" data-action="fair-tab" data-v="partners" aria-selected="' + (A.S.fairTab === 'partners') + '">' + T('Fairs & events|The spring fair › Partners tab', 'For partners') + '</button><span class="ind" aria-hidden="true"></span></div><div id="fair-panel"></div></div>');
  });
  SECTION('events.expo', 'Chicago Expo', function () {
    return split(SN() + ' · ' + T('Fairs & events|Chicago Expo › Eyebrow', 'Spring 2027'), T('Fairs & events|Chicago Expo › Heading', 'Illinois Design Expo'), '<div class="expo"><span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span><div style="flex:999 1 320px"><h3 style="margin:0 0 8px;font:700 40px/1 var(--serif)">' + T('Fairs & events|Chicago Expo › Name', 'Illinois Design Expo') + '</h3><span style="color:var(--mist)">' + T('Fairs & events|Chicago Expo › Text', 'A daytime employer fair and evening reception in Chicago for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date to be announced.') + '</span></div><a class="btn hot magnetic" href="#expo">' + T('Fairs & events|Chicago Expo › Button', 'About the Expo') + ' ' + A.ARR + '</a></div>');
  });
  /* S12: the end of the list, the Site calendar to subscribe to (webcal: the same address with its scheme swapped) and its
     plain address to copy. Only the site's own address (the page data's), and none without the Core plugin. Copy the
     address is a real link to the address, so it still works without script; with script it puts the address on the
     clipboard and says so in the status beside it. */
  function evSubscribe() {
    var u = String((A.CI && A.CI.calendar) || '');
    if (!/^https?:\/\//i.test(u)) return '';
    return '<p class="ev-sub"><a class="btn solid" href="' + esc(u.replace(/^https?:\/\//i, 'webcal://')) + '">' + T('Fairs & events|The season › Subscribe', 'Subscribe in your calendar app') + '</a> <a class="ev-sub-copy" href="' + esc(u) + '">' + T('Fairs & events|The season › Copy the address', 'Copy the address') + '</a> <span class="ev-sub-said small" role="status"></span></p>';
  }
  /* The browser has no clipboard here, or refuses it: the link does what it always did (opens the address). */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a.ev-sub-copy');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var cb = navigator.clipboard;
    if (!cb || typeof cb.writeText !== 'function') return;
    e.preventDefault();
    var href = a.href, said = a.parentNode && a.parentNode.querySelector('.ev-sub-said');
    cb.writeText(href).then(function () {
      if (said) said.textContent = T('Fairs & events|The season › Address copied', 'Address copied.');
    }, function () { window.location.href = href; });
  });
  SECTION('events.season', 'The season (calendar)', function () {
    var chips = ['All', 'Students', 'Partners'].map(function (a) { return '<button class="chip" type="button" data-action="ev-aud" data-v="' + a + '" aria-pressed="' + (A.S.evAud === a) + '">' + a + '</button>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Fairs & events|The season › Heading', 'Event calendar') +
      '</h2><div class="row" role="group" aria-label="Audience" style="display:flex;flex-wrap:wrap;gap:6px">' +
      chips +
      '</div><p class="small muted" style="margin:0">' +
      T('Fairs & events|The season › Help', 'Open any event for details and to add it to your calendar.') +
      '</p></aside><div class="body"><div id="ev-list" aria-live="polite"></div>' + evSubscribe() + '</div></div></div>';
  }, { core: function (b, full) {
    var h = full(b), chips = (h.match(/<div class="row" role="group"[\s\S]*?<\/div>/) || [''])[0];
    return '<div class="split ci-core"><div class="body">' + chips + '<div id="ev-list" aria-live="polite"></div>' + evSubscribe() + '</div></div>';
  } });
});
