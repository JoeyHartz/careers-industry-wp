/*! Careers & Industry: Illinois Design Expo page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, pageHead = A.pageHead, rows = A.rows, split = A.split;

  SECTION('expo.head', 'Page heading', function () {
    return pageHead('Events', T('Illinois Design Expo|Page label', 'Students & employers'), 'Illinois Design Expo', T('Illinois Design Expo|Intro', 'Our Chicago employer fair and networking event for Industrial Design and Graphic Design students: a fair by day, portfolio reviews throughout, and a reception by evening.'));
  });
  SECTION('expo.banner', 'Banner', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    return '<section class="wrap" style="padding-top:44px"><div class="expo xhero" data-reveal><span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span>' +
      '<div class="xh-tx"><span class="eyebrow">' +
      T('Illinois Design Expo|Banner › Eyebrow', 'Spring 2027 · Chicago') +
      '</span><b class="xh-t">' +
      T('Illinois Design Expo|Banner › Headline', 'One day in Chicago. <i>Every door.</i>') +
      '</b>' +
      factHtml +
      '</div></div></section>';
  });
  SECTION('expo.day', 'How it runs', function () {
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split(T('Illinois Design Expo|How it runs › Eyebrow', 'The day'), T('Illinois Design Expo|How it runs › Heading', 'How it <i>runs</i>'), dayHtml);
  });
  SECTION('expo.students', 'Students', function () {
    return split(T('Illinois Design Expo|Students › Eyebrow', 'Students'), T('Illinois Design Expo|Students › Heading', 'Come <i>ready</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Students › Text', 'Bring a portfolio you’re proud of and a resume that fits on one page. Registration details for students are [TBA].') + '</p>' +
        rows(TD('Illinois Design Expo|Students › Details', [['Portfolio', 'Tighten it with the guide for your program. <a class="link" href="#portfolio">Portfolio</a>'], ['Feedback first', 'Get a review before the Expo. <a class="link" href="#reviews">Portfolio Reviews</a>'], ['Getting there', 'Travel details [TBA].']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><a class="btn hot magnetic" href="#portfolio">' + T('Illinois Design Expo|Students › Button 1', 'Prep my portfolio') + ' ' + A.ARR + '</a><a class="btn" href="#reviews">' + T('Illinois Design Expo|Students › Button 2', 'Book a review') + ' ' + A.ARR + '</a></div>');
  });
  SECTION('expo.employers', 'Employers', function () {
    return split(T('Illinois Design Expo|Employers › Eyebrow', 'Employers'), T('Illinois Design Expo|Employers › Heading', 'Meet Illinois <i>designers</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Employers › Text', 'Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20–35 employers. Pricing and registration [TBA].') + '</p>' +
        rows(TD('Illinois Design Expo|Employers › Details', [['Recruit', 'Meet Industrial Design and Graphic Design students in one place.'], ['Review', 'Join the portfolio reviews and see work first-hand.'], ['Connect', 'Stay for the evening reception with students and alumni.']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Employers › Button 1', 'Request a table') + ' ' + A.ARR + '</button><a class="btn" href="#partners/levels">' + T('Illinois Design Expo|Employers › Button 2', 'Partnership levels') + ' ' + A.ARR + '</a></div>');
  });
  SECTION('expo.posted', 'Stay posted', function () {
    return split(T('Illinois Design Expo|Stay posted › Eyebrow', 'Stay posted'), T('Illinois Design Expo|Stay posted › Heading', 'Save the <i>season</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Stay posted › Text', 'The date and venue will be announced here first. Questions in the meantime? Industry Relations replies within three business days.') + '</p><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Stay posted › Button', 'Ask about the Expo') + ' ' + A.ARR + '</button>');
  });
});
