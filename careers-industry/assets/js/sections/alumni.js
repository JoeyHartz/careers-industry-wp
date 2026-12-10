/*! Careers & Industry: Alumni page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, evRows = A.evRows, pageHead = A.pageHead, split = A.split, waysGrid = A.waysGrid;

  // this page's data (1.28.0: moved here from site.js)
  function alumniCards(list) {
    return '<div class="pt-grid al">' + list.map(function (a) {
      var img = a.photo ? '<span class="al-photo"><img src="' + A.esc(a.photo) + '" alt="" loading="lazy"></span>' : '<span class="al-photo pt-mono" aria-hidden="true">' + A.esc(A.initials(a.name)) + '</span>';
      var maj = (a.majors || []).map(function (m) { return (A.SITE && A.SITE.majors[m] ? A.SITE.majors[m].short : m.toUpperCase()); }).join(' + ');
      return '<div class="pt-card">' + img + '<b>' + A.esc(a.name) + '</b><span class="small">' + A.esc([a.title, a.company].filter(Boolean).join(', ')) + '</span><span class="small muted">' + A.esc([maj, a.year ? "’" + String(a.year).slice(-2) : ''].filter(Boolean).join(' · ')) + '</span>' + (a.about ? '<span class="small al-about">' + A.esc(a.about) + '</span>' : '') + (a.url && /^https?:\/\//.test(a.url) ? '<a class="link small" href="' + A.esc(a.url) + '" target="_blank" rel="noopener nofollow">Portfolio ↗</a>' : '') + ((a.ways || []).length ? '<span class="pt-ways">' + a.ways.map(function (w) { return '<span>' + A.esc(w) + '</span>'; }).join('') + '</span>' : '') + '</div>';
    }).join('') + '</div>';
  }

  SECTION('alumni.head', 'Page heading', function () {
    return pageHead(T('Alumni|Page label › Group', 'Partners'), T('Alumni|Page label', 'For alumni'), 'Alumni', T('Alumni|Intro', 'Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now.'));
  });
  SECTION('alumni.touch', 'Stay in touch', function () {
    return split(T('Alumni|Stay in touch › Eyebrow', 'Stay in touch'), T('Alumni|Stay in touch › Heading', 'Tell us where you are'), '<p class="lead-p">' + T('Alumni|Stay in touch › Text', 'Changed jobs, started a studio or moved cities? We’d like to hear. Your updates help students see where an Illinois design degree can lead.') + '</p><div style="display:flex;flex-wrap:wrap;gap:10px"><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Mentoring (alumni)">' + T('Alumni|Stay in touch › Button 1', 'Send an update') + ' ' + A.ARR + '</button><a class="btn" href="#pathways">' + T('Alumni|Stay in touch › Button 2', 'See Pathways') + ' ' + A.ARR + '</a></div>');
  });
  SECTION('alumni.help', 'Ways to help', function () {
    return split(T('Alumni|Ways to help › Eyebrow', 'Give back'), T('Alumni|Ways to help › Heading', 'Ways to help'), waysGrid(TD('Alumni|Ways to help › Tiles', [
        { k: 'Mentoring', t: 'Mentor a student', d: 'Answer questions, look at student work and talk about your own career path.', go: 'Offer to mentor', action: 'Mentoring (alumni)', tone: 'hot' },
        { k: 'Review nights', t: 'Review portfolios', d: 'Join a portfolio review and give students feedback before the career fair, in person or on Zoom.', go: 'Portfolio reviews', href: '#reviews' },
        { k: 'Talks & panels', t: 'Speak to students', d: 'Talk about your work on a panel or as a guest speaker, in person or online.', go: 'Guest speakers', href: '#speakers' },
        { k: 'Hiring', t: 'Hire Illinois designers', d: 'Share roles with current students and recent graduates.', go: 'For employers', href: '#employers', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('alumni.now', 'Where they are now', function () {
    return (A.ALUMNI.length ? split(T('Alumni|Where they are now › Eyebrow', 'Alumni'), T('Alumni|Where they are now › Heading', 'Where alumni are now'), alumniCards(A.ALUMNI)) : '');
  });
  SECTION('alumni.events', 'Come back (events)', function () {
    var alumEv = A.EVENTS.filter(function (e) { return e.type !== 'expo' && (/alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'); });
    return split(T('Alumni|Come back › Eyebrow', 'Alumni events'), T('Alumni|Come back › Heading', 'Alumni events'), '<div class="ev-list">' + evRows(alumEv) + '</div>');
  });
});
