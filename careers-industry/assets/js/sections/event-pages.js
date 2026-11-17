/*! Careers & Industry: Event pages (workshops, speakers, exhibitions, reviews, field trips) page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, TD = A.TD, T = A.T, art = A.art, esc = A.esc, evRows = A.evRows, hostBlock = A.hostBlock, nextUp = A.nextUp, pageHead = A.pageHead, rows = A.rows, split = A.split;

  // this page's data (1.28.0: moved here from site.js)
  var EVENT_PAGES = {
    workshops: TD('Event pages|Workshops', { kind: 'workshop', title: 'Workshops', aud: 'For students', lede: 'Short, hands-on sessions on resumes, LinkedIn, internship credit and job offers. Bring a draft and leave with a better one.',
      none: 'No workshop on the calendar yet',
      expect: [['Format', 'Hands-on and practical. Bring your resume, portfolio or questions.'], ['Where', 'In person or online. Each listing says which.'], ['Topics', 'Resumes and LinkedIn, internship credit, negotiating your first offer.'], ['Sign-up', '[TBA]']],
      host: ['Industry partners and alumni can teach a session on a skill students need: interviewing, pricing freelance work, presenting a portfolio.', 'Offer a workshop', 'Other'], hostH: 'Teach a <i>workshop</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    speakers: TD('Event pages|Guest speakers', { kind: 'speaker', title: 'Guest Speakers', aud: 'For students', lede: 'Designers, alumni and industry leaders talk about their work, their paths, and what they look for in new designers.',
      none: 'No talk on the calendar yet',
      expect: [['Format', 'A talk or panel, with time for questions.'], ['Speakers', 'Alumni, industry partners and visiting designers.'], ['Open to', 'Graphic Design and Industrial Design students.'], ['Recordings', '[TBA]']],
      host: ['Alumni and partners: tell students what your work is really like. In person or online.', 'Offer a talk', 'Mentoring (alumni)'], hostH: 'Give a <i>talk</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    exhibitions: TD('Event pages|Exhibitions', { kind: 'exhibition', title: 'Exhibitions', aud: 'Students & partners', lede: 'Showcases, open studios and senior shows where students present their work, and where partners meet them before they graduate.',
      none: 'No exhibition on the calendar yet',
      expect: [['For students', 'Show finished and in-progress work to faculty, classmates and industry guests.'], ['For partners', 'See student work first-hand and meet the people who made it.'], ['Where', 'On campus: studios, the Art & Design Building and Krannert Art Museum.']],
      gallery: true,
      host: ['Sponsor a show, host work in your space, or bring your team to an opening.', 'Support an exhibition', 'Sponsorship / giving'], hostH: 'Show <i>with us</i>' }, {hide: ['kind', 'title', 'gallery'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    reviews: TD('Event pages|Portfolio reviews', { kind: 'review', title: 'Portfolio Reviews', aud: 'For students', lede: 'Get feedback on your portfolio from faculty and visiting designers, at review nights and in one-on-one appointments.',
      none: 'No review night on the calendar yet',
      expect: [['Format', 'Short one-on-one slots with a reviewer. Sign up for a time.'], ['Bring', 'Your portfolio on a laptop or tablet, or printed, plus your resume.'], ['Before', 'Work through the guide for your program and the resume guide.']],
      oneOnOne: true,
      host: ['Alumni and industry designers: join a review night and give students honest, specific feedback before they meet employers.', 'Volunteer as a reviewer', 'Mentoring (alumni)'], hostH: 'Be a <i>reviewer</i>' }, {hide: ['kind', 'title', 'oneOnOne'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    'field-trips': TD('Event pages|Field trips', { kind: 'trip', title: 'Field Trips', aud: 'For students', lede: 'Visits to design studios and companies, to see how design work happens day to day and who does it.',
      none: 'No trip on the calendar yet',
      expect: [['How', 'Travel together with faculty. Each listing gives the departure time and place.'], ['Where', 'Design studios and companies, starting with Chicago. More destinations [TBA].'], ['Cost', '[TBA]']],
      host: ['Open your studio or office for an afternoon: a short tour, a look at real projects, and time for students to ask questions.', 'Host a visit', 'Recruiting'], hostH: 'Host a <i>visit</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'})
  };

  /* The Reviews page's dates: a Review Event each (title, location and description come from the calendar: shown as text). */
  function revRows(list) {
    if (!list.length) return evRows([]);
    return list.map(function (r, i) {
      var d = new Date(r.date + 'T12:00:00');
      return '<article class="ev" style="--i:' + i + '"><span class="day">' + d.getDate() + '</span><div><span class="eyebrow">' + esc(d.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()) + ' · ' + esc(d.toLocaleDateString('en-US', { weekday: 'short' }).toUpperCase()) + ' · ' + esc(r.time.toUpperCase()) + '</span><h3>' + esc(r.t) + '</h3><span>' + esc(r.loc) + '</span><p class="muted" style="margin:6px 0 0">' + esc(r.desc) + '</p></div>' +
        '<a class="link" href="' + esc(r.rev) + '" aria-label="' + esc(r.t) + ' ' + esc(d.toLocaleDateString('en-US', { month: 'long', day: 'numeric' })) + ': ' + T('Review event|Date row, link label', 'details and times') + '">' + T('Review event|Date row, link', 'Details') + ' ' + A.ARR + '</a></article>';
    }).join('');
  }

  ['workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips'].forEach(function (key) {
    SECTION(key + '.head', 'Page heading', function () {
      var c = EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return pageHead('Events', c.aud, c.title, c.lede);
    });
    SECTION(key + '.next', 'Next up', function () {
      var c = EVENT_PAGES[key], list = A.EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › Next up eyebrow', 'Next date'), T('Event pages|Shared › Next up heading', 'Next <i>up</i>'), nextUp(list, c.none));
    });
    SECTION(key + '.expect', 'What to expect', function () {
      var c = EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › What to expect eyebrow', 'Format'), T('Event pages|Shared › What to expect heading', 'What to <i>expect</i>'), rows(c.expect) + extra);
    });
    SECTION(key + '.dates', 'This season (dates)', function () {
      var c = EVENT_PAGES[key], list = A.EVENTS.filter(function (e) { return e.kind === c.kind; });
      // portfolio reviews: one row for each Review Event date (the calendar groups a series), each with its own page
      var revs = key === 'reviews' && A.CI.revs ? A.CI.revs : null;
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › This season eyebrow', 'All dates'), T('Event pages|Shared › This season heading', 'This <i>season</i>'), '<div class="ev-list">' + (revs ? revRows(revs) : evRows(list)) + '</div><a class="link see-all" href="#events">' + T('Event pages|Shared › See every event link', 'See every event on the calendar') + '</a>');
    });
    SECTION(key + '.involved', 'Get involved', function () {
      var c = EVENT_PAGES[key];
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + A.ARR + '</a></div>';
    return split(T('Event pages|Shared › Get involved eyebrow', 'Get involved'), c.hostH, hostBlock(c.host[0], c.host[1], c.host[2]));
    });
  });
});
