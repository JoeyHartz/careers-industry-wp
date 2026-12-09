/*! Careers & Industry: Partner with us page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, TD = A.TD, art = A.art, esc = A.esc, attr = A.attr, pageHead = A.pageHead, split = A.split;

  // this page's data (1.28.0: moved here from site.js)
  var TIERS = TD('Partner with us|Partnership levels', [
    ['Supporter', 'Annual gift', 'Pays for student travel, materials and exhibition costs.', ['Recognition on this site', 'Invitation to senior exhibitions', 'Early access to portfolio reviews'], 'lt'],
    ['Studio Partner', 'Annual', 'A sponsored studio project every year.', ['Everything in Supporter', 'One sponsored studio project per year', 'First choice of career fair tables', 'Guest critique invitations'], 'or'],
    ['Program Partner', 'Multi-year', 'A multi-year collaboration with Industrial Design or Graphic Design.', ['Everything in Studio Partner', 'Named scholarship or lab support', 'Multi-year research collaboration', 'Dedicated industry liaison'], 'dk']
  ], ['Level', 'Tag', 'Summary', 'Benefits', 'Color (lt, or, dk)']);

  SECTION('partners.head', 'Page heading', function () {
    return pageHead('08', T('Partner with us|Page label', 'For industry partners'), 'Partner with us', T('Partner with us|Intro', 'Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership.'));
  });
  SECTION('partners.ways', 'Every way in, by time', function () {
    var cards = A.WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + A.ARR + '</button></article>';
    }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Partner with us|Every way in, by time › Heading', 'Ways to work with us') +
      '</h2><p class="muted small" style="margin:0">' +
      T('Partner with us|Every way in, by time › Help', 'Options are listed from the smallest time commitment to the largest.') +
      '</p></aside><div class="body"><div class="stack" id="stack">' +
      cards +
      '</div></div></div></div>';
  });
  SECTION('partners.studios', 'Sponsored studios', function () {
    var tl = A.PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Time with students before they go on the job market'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = A.PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    return split(SN() + ' · ' + T('Partner with us|Sponsored studios › Eyebrow (dates)', 'Proposals due Apr. 1 / Nov. 1'), T('Partner with us|Sponsored studios › Heading', 'Sponsored studio projects'), '<div class="timeline" id="timeline"><span class="tl" aria-hidden="true"><span></span></span>' + tl + '</div>' + lists + '<div class="projects">' + projs + '</div>');
  });
  SECTION('partners.levels', 'Partnership levels', function () {
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + attr(t[4]) + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + A.ARR + '</button></div>'; }).join('');
    return split(SN(), T('Partner with us|Partnership levels › Heading', 'Partnership levels'), '<div class="tiers">' + tiers + '</div>');
  });
});
