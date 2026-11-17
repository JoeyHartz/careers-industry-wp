/*! Careers & Industry: Internship credit page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, esc = A.esc, pageHead = A.pageHead, split = A.split;

  SECTION('credit.head', 'Page heading', function () {
    return pageHead('02', T('Internship credit|Page label', 'For students'), 'Internship credit', T('Internship credit|Intro', 'Earn academic credit for learning outside the curriculum through an external partner or sponsor, such as an internship, commission, fellowship or exhibition. Your program’s faculty decide whether an activity qualifies.'));
  });
  SECTION('credit.glance', 'At a glance', function () {
    var facts = A.CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    return split(SN(), T('Internship credit|At a glance › Heading', 'At a <i>glance</i>'), '<div class="facts">' + facts + '</div>');
  });
  SECTION('credit.apply', 'Can I apply?', function () {
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (A.S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    return split(SN(), T('Internship credit|Can I apply? › Heading', 'Can I <i>apply?</i>'), '<div class="elig"><div class="checks">' + checks + '</div><div class="result" id="elig-result" aria-live="polite"></div></div>');
  });
  SECTION('credit.steps', 'How to apply', function () {
    var steps = A.CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    return split(SN(), T('Internship credit|How to apply › Heading', 'How to <i>apply</i>'), '<ol class="steps" id="steps"><li class="line" aria-hidden="true"><span id="steps-line"></span></li>' + steps + '</ol><div class="forms"><span style="flex:999 1 260px">' + T('Internship credit|How to apply › Forms text', 'Submit your approved proposal on the Internship Study Form for your level.') + '</span><a class="btn hot" href="' + T('Internship credit|How to apply › Undergraduate form link', 'https://faa.illinois.edu') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Undergraduate form button', 'Undergraduate form') + ' ↗</a><a class="btn light" href="' + T('Internship credit|How to apply › Graduate form link', 'https://faa.illinois.edu') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Graduate form button', 'Graduate form') + ' ↗</a></div>');
  });
  SECTION('credit.count', 'What can count', function () {
    var modes = A.MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    return split(SN(), T('Internship credit|What can count › Heading', 'What can <i>count</i>'), '<div class="modes">' + modes + '</div>');
  });
  SECTION('credit.faq', 'Questions', function () {
    var faqs = A.FAQS.map(function (f, i) {
      var open = A.S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|Questions › Heading', 'Questions'), '<div class="faq">' + faqs + '</div>');
  });
});
