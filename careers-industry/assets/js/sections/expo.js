/*! Careers & Industry: Illinois Design Expo page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, pageHead = A.pageHead, rows = A.rows, split = A.split;

  SECTION('expo.head', 'Page heading', function () {
    return pageHead('Events', T('Illinois Design Expo|Page label', 'Students & employers'), 'Illinois Design Expo', T('Illinois Design Expo|Intro', 'A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.'));
  });
  SECTION('expo.banner', 'Banner', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date to be announced'], ['Where', 'Chicago', 'Venue to be announced'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    return '<section class="wrap" style="padding-top:44px"><div class="expo xhero" data-reveal><span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span>' +
      '<div class="xh-tx"><span class="eyebrow">' +
      T('Illinois Design Expo|Banner › Eyebrow', 'Spring 2027 · Chicago') +
      '</span><b class="xh-t">' +
      T('Illinois Design Expo|Banner › Headline', 'Meet design employers in Chicago') +
      '</b>' +
      factHtml +
      '</div></div></section>';
  });
  SECTION('expo.day', 'How it runs', function () {
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times to be announced') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split(T('Illinois Design Expo|How it runs › Eyebrow', 'The day'), T('Illinois Design Expo|How it runs › Heading', 'The day'), dayHtml);
  });
  SECTION('expo.students', 'Students', function () {
    return split(T('Illinois Design Expo|Students › Eyebrow', 'Students'), T('Illinois Design Expo|Students › Heading', 'Prepare for the Expo'), '<p class="lead-p">' + T('Illinois Design Expo|Students › Text', 'Bring your portfolio and a one-page resume. Student sign-up opens on this page once the date is set.') + '</p>' +
        rows(TD('Illinois Design Expo|Students › Details', [['Portfolio', 'Tighten it with the guide for your program. <a class="link" href="#portfolio">Portfolio</a>'], ['Feedback first', 'Get a review before the Expo. <a class="link" href="#reviews">Portfolio Reviews</a>'], ['Getting there', 'Travel details will be posted here.'], ['Work authorization', 'International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><a class="btn hot magnetic" href="#portfolio">' + T('Illinois Design Expo|Students › Button 1', 'Prep my portfolio') + ' ' + A.ARR + '</a><a class="btn" href="#reviews">' + T('Illinois Design Expo|Students › Button 2', 'Book a review') + ' ' + A.ARR + '</a></div>');
  });
  SECTION('expo.employers', 'Employers', function () {
    return split(T('Illinois Design Expo|Employers › Eyebrow', 'Employers'), T('Illinois Design Expo|Employers › Heading', 'Meet Illinois design students'), '<p class="lead-p">' + T('Illinois Design Expo|Employers › Text', 'Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20 to 35 employers. Sponsorship Packages and registration open on this page.') + '</p>' +
        rows(TD('Illinois Design Expo|Employers › Details', [['Recruit', 'Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact.'], ['Review', 'Join the portfolio reviews and see work first-hand.'], ['Connect', 'Stay for the evening reception with students and alumni.']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Employers › Button 1', 'Request a table') + ' ' + A.ARR + '</button><a class="btn" href="#partners/levels">' + T('Illinois Design Expo|Employers › Button 2', 'Partnership levels') + ' ' + A.ARR + '</a></div>');
  });
  SECTION('expo.posted', 'Stay posted', function () {
    return split(T('Illinois Design Expo|Stay posted › Eyebrow', 'Stay posted'), T('Illinois Design Expo|Stay posted › Heading', 'Get updates'), '<p class="lead-p">' + T('Illinois Design Expo|Stay posted › Text', 'The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days.') + '</p><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Stay posted › Button', 'Ask about the Expo') + ' ' + A.ARR + '</button>');
  });
});
