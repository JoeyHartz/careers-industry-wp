/*! Careers & Industry: Resume page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, pageHead = A.pageHead, split = A.split;

  SECTION('resume.head', 'Page heading', function () {
    return pageHead('05', T('Resume|Page label', 'For students'), 'Resume', T('Resume|Intro', 'Build your design resume one section at a time with the workshop template, then get feedback on it.'));
  });
  SECTION('resume.guide', 'Resume guide', function () {
    return '<div class="wrap"><div class="rg-wrap"><div class="rg-head"><div><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Resume|Section by section › Heading', 'Your resume, section by section') +
      '</h2></div><p class="muted">' +
      T('Resume|Section by section › Intro', 'Pick your program, then scroll through each section of the workshop template. The example fills in as you go.') +
      '</p></div>' +
      (A.G.rgSection ? A.G.rgSection() : '') + // guides.js; missing only if the page didn't load it
      '</div></div>';
  }, { core: function (b, full) { return full(b).replace(/<div class="rg-head">[\s\S]*?<\/p><\/div>/, '').replace('class="rg-wrap"', 'class="rg-wrap ci-core-guide"'); } });
  SECTION('resume.feedback', 'Get feedback', function () {
    return split(SN(), T('Resume|Get feedback › Heading', 'Get feedback'), '<div style="display:flex;flex-wrap:wrap;gap:28px">' +
        '<div class="promo"><strong>' + T('Resume|Get feedback › Promo heading', 'Get feedback on your resume') + '</strong><span>' + T('Resume|Get feedback › Promo text', 'Bring your resume and portfolio to a portfolio review night, or book a 30-minute career advising appointment.') + '</span><a class="btn solid magnetic" href="#advising" style="align-self:flex-start">' + T('Resume|Get feedback › Promo button', 'Book a review') + ' ' + A.ARR + '</a></div></div>' +
        '<p class="muted" style="margin:22px 0 0">' + T('Resume|Get feedback › Portfolio note', 'Your resume should link to your portfolio.') + ' <a class="link" href="#portfolio">' + T('Resume|Get feedback › Portfolio link', 'See the portfolio guide') + ' ' + A.ARR + '</a></p>');
  });
});
