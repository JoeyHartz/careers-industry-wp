/*! Careers & Industry: a Review Event's own page (under Portfolio Reviews). */
/* Loaded with the Portfolio Reviews page (inc/setup.php, ci_section_files()). Drawn instead of that page's list sections
   when the address is a Review Event's (CI.rev); its details are CI.revEvent. Everything from the calendar is shown as text. */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, esc = A.esc, split = A.split;

  var TZ = 'America/Chicago';
  function day(ts) { return new Date(ts * 1000).toLocaleDateString('en-US', { timeZone: TZ, weekday: 'long', month: 'long', day: 'numeric' }); }

  SECTION('reviews.event', 'Review Event', function () {
    var r = A.CI.revEvent;
    if (!r) return '';
    var w = r.windows || {};
    var fmt = r.format === 'virtual' ? T('Review event|Format, virtual', 'On Zoom') : r.format === 'hybrid' ? T('Review event|Format, hybrid', 'In person and on Zoom') : T('Review event|Format, in person', 'In person');
    var d = new Date(r.date + 'T12:00:00');
    var when = d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' }) + ' · ' + esc(r.time);
    var open;
    if (Date.now() / 1000 < (w.book_open || 0)) open = T('Review event|Booking opens', 'Booking opens') + ' ' + esc(day(w.book_open));
    else open = r.open + ' ' + (r.open === 1 ? T('Review event|Time open', 'time open') : T('Review event|Times open', 'times open'));
    var head = '<section class="wrap phead"><div class="crumbs"><a href="#home">' + T('Review event|Crumb, home', 'Home') + '</a><span aria-hidden="true">/</span><a href="#reviews">' + T('Review event|Crumb, reviews', 'Portfolio reviews') + '</a><span aria-hidden="true">/</span><span>' + esc(r.title) + '</span></div>' +
      '<p class="eyebrow">' + T('Review event|Eyebrow', 'Portfolio review') + '</p><h1><span class="ovf"><span>' + esc(r.title) + '</span></span></h1>' +
      '<p class="lede">' + esc(when) + '</p>' +
      '<p class="small"><b class="rev-format">' + fmt + '</b>' + (r.loc ? ' · ' + esc(r.loc) : '') + '</p>' +
      '<p class="small"><b class="rev-open">' + open + '</b></p></section>';
    var desc = (r.desc || '').split(/\n+/).filter(function (p) { return p.trim(); }).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('');
    var steps = [
      T('Review event|How it works › 1', 'Reviewers choose the times they can meet.'),
      T('Review event|How it works › 2', 'Students pick a time and the kind of feedback they want.'),
      T('Review event|How it works › 3', 'Meet your reviewer at the time you booked, on Zoom or in person.'),
      T('Review event|How it works › 4', 'Afterward, tell us how it went in a short survey.')
    ];
    return head +
      (desc ? split(T('Review event|About eyebrow', 'About'), T('Review event|About heading', 'About this <i>review</i>'), '<div class="lead-p">' + desc + '</div>') : '') +
      split(T('Review event|How it works eyebrow', 'How it works'), T('Review event|How it works heading', 'How it <i>works</i>'), '<ol class="steps">' + steps.map(function (s) { return '<li>' + s + '</li>'; }).join('') + '</ol>');
  }, { extra: true });
});
