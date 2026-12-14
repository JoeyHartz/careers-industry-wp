/*! Careers & Industry: Internship credit page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, TD = A.TD, SN = A.SN, T = A.T, esc = A.esc, pageHead = A.pageHead, split = A.split;

  // this page's data (1.28.0: moved here from site.js)
  var FAQS = TD('Internship credit|Questions', [
    ['How many credit hours can I earn?', 'Every 45 hours of work equals 1 credit hour, per university guidelines. You can earn up to 4 internship credit hours in total.'],
    ['When is my proposal due?', 'Submit it before your internship begins whenever possible. It must be submitted no later than ten business days after the start date.'],
    ['How is internship credit graded?', 'Internship credit is approved only for the S/U (Satisfactory/Unsatisfactory) grade mode.'],
    ['Who can supervise my internship?', 'Usually a full-time, tenure-line faculty member, though Specialized Faculty are also eligible. Supervising is voluntary. No faculty member is required to take one on.'],
    ['I’m a graduate student. What’s different?', 'Notify your Graduate Coordinator or Academic Advisor and use the Graduate Internship Study Form. If your instructor isn’t a member of the Graduate College, you’ll also need a faculty member who can submit your final grade.'],
    ['Does my program have its own requirements?', 'It may. Programs can add internal procedures and use their own rubrics alongside these school-wide steps.'],
    ['I’m an international student. What do I need to know?', 'Check your work authorization (CPT or OPT) with Illinois International before you accept a position.']
  ], ['Question', 'Answer']);
  var CREDIT_FACTS = TD('Internship credit|At a glance › Facts', [
    { v: '30+', c: 30, suf: '+', t: 'Credits earned', d: 'Start after 30 credits toward your degree; finish before your final semester.' },
    { v: '3.3', c: 3.3, dec: 1, t: 'GPA', d: 'Maintained for the previous semester.' },
    { v: '45 hrs', c: 45, suf: ' hrs', t: '= 1 credit hour', d: 'Per university guidelines.' },
    { v: '4', c: 4, t: 'Credit hours max', d: 'Total internship credit you can receive.' },
    { v: 'S/U', t: 'Grade mode', d: 'Graded Satisfactory or Unsatisfactory (S/U) only, not a letter grade.' },
    { v: '10 days', c: 10, suf: ' days', t: 'Proposal deadline', d: 'Submit before you start, and no later than 10 business days after.' }
  ], {_: {v: 'Big number as shown', c: 'Number to count up to (blank for none)', suf: 'Text after the counting number', dec: 'Decimal places', t: 'Label', d: 'Detail'}});
  var CREDIT_STEPS = TD('Internship credit|How to apply › Steps', [
    ['Draft a proposal', 'Location, sponsor, on-site supervisor, timeline, learning outcomes, and credit hours.'],
    ['Find a faculty supervisor', 'Share your draft with an instructor to confirm they can supervise.'],
    ['Meet your academic advisor', 'Required if your advisor is someone other than your Program Chair.'],
    ['Get Chair approval', 'The Chair(s) of your supervisor’s program and your degree program approve the final proposal. Graduate students also notify their Graduate Coordinator.'],
    ['Submit the form', 'Use the Undergraduate or Graduate Internship Study Form.'],
    ['Finish and report', 'Before the next semester starts, your faculty supervisor files a short report based on your partner’s evaluation.']
  ], ['Step', 'Detail']);

  SECTION('credit.head', 'Page heading', function () {
    return pageHead('02', T('Internship credit|Page label', 'For students'), 'Internship credit', T('Internship credit|Intro', 'Earn course credit for work with an outside partner or sponsor, such as an internship, commission, fellowship or exhibition. Faculty in your program decide whether an activity qualifies.'));
  });
  SECTION('credit.glance', 'At a glance', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var c = parseFloat(f.c), dec = parseInt(f.dec, 10); // typed fields: only numbers go in the attributes
      var attr = isFinite(c) ? ' data-count="' + c + '"' + (dec > 0 ? ' data-dec="' + dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    return split(SN(), T('Internship credit|At a glance › Heading', 'Requirements at a glance'), '<div class="facts">' + facts + '</div>');
  });
  SECTION('credit.apply', 'Can I apply?', function () {
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (A.S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    return split(SN(), T('Internship credit|Can I apply? › Heading', 'Can I apply?'), '<div class="elig"><div class="checks">' + checks + '</div><div class="result" id="elig-result" aria-live="polite"></div></div>');
  });
  SECTION('credit.steps', 'How to apply', function () {
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    return split(SN(), T('Internship credit|How to apply › Heading', 'How to apply'), '<ol class="steps" id="steps"><li class="line" aria-hidden="true"><span id="steps-line"></span></li>' + steps + '</ol><div class="forms"><span style="flex:999 1 260px">' + T('Internship credit|How to apply › Forms text', 'Submit your approved proposal on the Internship Study Form for your level.') + '</span><a class="btn hot" href="' + A.attr(A.safeUrl(T('Internship credit|How to apply › Undergraduate form link', 'https://faa.illinois.edu')) || '#') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Undergraduate form button', 'Undergraduate form') + ' ↗</a><a class="btn light" href="' + A.attr(A.safeUrl(T('Internship credit|How to apply › Graduate form link', 'https://faa.illinois.edu')) || '#') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Graduate form button', 'Graduate form') + ' ↗</a></div>');
  });
  SECTION('credit.count', 'What can count', function () {
    var modes = A.MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    return split(SN(), T('Internship credit|What can count › Heading', 'What can count'), '<div class="modes">' + modes + '</div>');
  });
  SECTION('credit.faq', 'Questions', function () {
    var faqs = FAQS.map(function (f, i) {
      var open = A.S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|Questions › Heading', 'Questions'), '<div class="faq">' + faqs + '</div>');
  });
});
