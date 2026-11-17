/*! Careers & Industry: Event pages (workshops, speakers, exhibitions, reviews, field trips) page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, art = A.art, esc = A.esc, evRows = A.evRows, hostBlock = A.hostBlock, nextUp = A.nextUp, pageHead = A.pageHead, rows = A.rows, split = A.split;

  ['workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips'].forEach(function (key) {
    SECTION(key + '.head', 'Page heading', function () {
      var c = A.EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return pageHead('Events', c.aud, c.title, c.lede);
    });
    SECTION(key + '.next', 'Next up', function () {
      var c = A.EVENT_PAGES[key], list = A.EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › Next up eyebrow', 'Next date'), T('Event pages|Shared › Next up heading', 'Next <i>up</i>'), nextUp(list, c.none));
    });
    SECTION(key + '.expect', 'What to expect', function () {
      var c = A.EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › What to expect eyebrow', 'Format'), T('Event pages|Shared › What to expect heading', 'What to <i>expect</i>'), rows(c.expect) + extra);
    });
    SECTION(key + '.dates', 'This season (dates)', function () {
      var c = A.EVENT_PAGES[key], list = A.EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › This season eyebrow', 'All dates'), T('Event pages|Shared › This season heading', 'This <i>season</i>'), '<div class="ev-list">' + evRows(list) + '</div><a class="link see-all" href="#events">' + T('Event pages|Shared › See every event link', 'See every event on the calendar') + '</a>');
    });
    SECTION(key + '.involved', 'Get involved', function () {
      var c = A.EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › Get involved eyebrow', 'Get involved'), c.hostH, hostBlock(c.host[0], c.host[1], c.host[2]));
    });
  });
});
