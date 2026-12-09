/*! Careers & Industry: Portfolio page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, pageHead = A.pageHead, split = A.split;

  SECTION('portfolio.head', 'Page heading', function () {
    return pageHead('04', T('Portfolio|Page label', 'For students'), 'Portfolio', T('Portfolio|Intro', 'Build your portfolio one project at a time, with examples for your program, then get feedback at a portfolio review.'));
  });
  SECTION('portfolio.guide', 'Portfolio guide', function () {
    return '<div class="wrap"><div class="rg-wrap"><div class="rg-head"><div><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Portfolio|Page by page › Heading', 'Your portfolio, page by page') +
      '</h2></div><p class="muted">' +
      T('Portfolio|Page by page › Intro', 'Pick a design type, then scroll through an example portfolio as it comes together, from choosing your work to sending it out.') +
      '</p></div>' +
      (A.G.pgSection ? A.G.pgSection() : '') + // guides.js; missing only if the page didn't load it
      '</div></div>';
  }, { core: function (b, full) { return full(b).replace(/<div class="rg-head">[\s\S]*?<\/p><\/div>/, '').replace('class="rg-wrap"', 'class="rg-wrap ci-core-guide"'); } });
  SECTION('portfolio.students', 'Student portfolios', function () {
    return split(SN(), T('Portfolio|Student portfolios › Heading', 'Student portfolios'), '<p class="muted" style="margin:0 0 16px;max-width:60ch">' + T('Portfolio|Student portfolios › Intro', 'Portfolios from recent graduates, shared with their permission. Filter by major, then open one to see how each designer presents their process.') + '</p>' +
        '<div class="sp-f" role="group" aria-label="Filter portfolios by major">' + [['all', T('Portfolio|Student portfolios › All filter', 'All majors')]].concat(Object.keys(A.RGP).map(function (k) { return [k, A.RGP[k].label]; })).map(function (o) { return '<button class="chip" type="button" data-action="sp-f" data-f="' + o[0] + '" aria-pressed="' + ((A.RGP[A.S.spF] ? A.S.spF : 'all') === o[0]) + '">' + o[1] + '</button>'; }).join('') + '</div>' +
        '<p class="sp-count" id="sp-count" aria-live="polite"></p><div class="sp-grid" id="sp-grid"></div>' +
        (A.SITE ? '' : '<div class="feed-status sample" style="margin-top:18px"><span class="dot" aria-hidden="true"></span><span><b>Sample layout.</b> Names, programs and covers are placeholders. Student portfolios are added here with each graduate’s permission.</span></div>'));
  });
  SECTION('portfolio.feedback', 'Get feedback', function () {
    return split(SN(), T('Portfolio|Get feedback › Heading', 'Get feedback'), '<div style="display:flex;flex-wrap:wrap;gap:28px">' +
        '<div class="promo"><strong>' + T('Portfolio|Get feedback › Promo heading', 'Get feedback on your portfolio') + '</strong><span>' + T('Portfolio|Get feedback › Promo text', 'Bring your portfolio to a portfolio review night with faculty and visiting designers, or book a 30-minute one-on-one review.') + '</span><a class="btn solid magnetic" href="#advising" style="align-self:flex-start">' + T('Portfolio|Get feedback › Promo button', 'Book a review') + ' ' + A.ARR + '</a></div></div>' +
        '<p class="muted" style="margin:22px 0 0">' + T('Portfolio|Get feedback › Resume note', 'Employers read your resume and portfolio together.') + ' <a class="link" href="#resume">' + T('Portfolio|Get feedback › Resume link', 'Build it with the resume guide') + ' ' + A.ARR + '</a></p>');
  });
});
