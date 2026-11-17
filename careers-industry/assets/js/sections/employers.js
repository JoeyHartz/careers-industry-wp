/*! Careers & Industry: Employers page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, esc = A.esc, pageHead = A.pageHead, partnerCards = A.partnerCards, split = A.split, waysGrid = A.waysGrid;

  SECTION('employers.head', 'Page heading', function () {
    return pageHead(T('Employers|Page label › Group', 'Partners'), T('Employers|Page label', 'For employers'), 'Employers', T('Employers|Intro', 'Recruit Illinois designers, bring a real brief to a studio course, and meet students at our fairs.'));
  });
  SECTION('employers.hire', 'Ways to hire', function () {
    return split(T('Employers|Ways to hire › Eyebrow', 'Recruit'), T('Employers|Ways to hire › Heading', 'Ways to <i>hire</i>'), waysGrid(TD('Employers|Ways to hire › Tiles', [
        { k: 'Any time', t: 'Share a role', d: 'Send a job or internship and we’ll get it in front of Graphic Design and Industrial Design students.', go: 'Share a role', action: 'Recruiting' },
        { k: 'Feb 10, 2027 · Campus', t: 'Spring career fair', d: 'Table at the FAA Spring Career & Internship Fair. Nonprofit and public-sector rates available.', go: 'Fair details', href: '#events' },
        { k: 'Spring 2027 · Chicago', t: 'Illinois Design Expo', d: 'An employer fair by day and a reception by evening, for 20–35 employers. Date [TBA].', go: 'About the Expo', href: '#expo', tone: 'hot' },
        { k: 'Proposals due Apr 1 / Nov 1', t: 'Sponsor a studio', d: 'Bring a real brief to a semester-long studio and work alongside students start to finish.', go: 'How studios work', href: '#partners/studios', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('employers.meet', 'Who you’ll meet', function () {
    var progs = A.OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return split(T('Employers|Who you’ll meet › Eyebrow', 'Programs'), T('Employers|Who you’ll meet › Heading', 'Who you’ll <i>meet</i>'), '<div class="prog-grid">' + progs + '</div><p class="muted small" style="margin:16px 0 0">' + T('Employers|Who you’ll meet › Note', 'Typical roles graduates move into. See <a href="#pathways">Pathways</a> for more.') + '</p>');
  });
  SECTION('employers.partners', 'Partner logos', function () {
    return (A.EMPLOYERS.length ? split(T('Employers|Partners › Eyebrow', 'Partners'), T('Employers|Partners › Heading', 'Who we <i>work with</i>'), partnerCards(A.EMPLOYERS, 'employer')) : '');
  });
  SECTION('employers.further', 'Go further', function () {
    return split(T('Employers|Go further › Eyebrow', 'Partnership'), T('Employers|Go further › Heading', 'Go <i>further</i>'), '<p class="lead-p">' + T('Employers|Go further › Text', 'Recruit every year, reserve fair tables first, and support the programs with an annual partnership.') + '</p><div style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn" href="#partners/levels">' + T('Employers|Go further › Button 1', 'Partnership levels') + ' ' + A.ARR + '</a><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Recruiting">' + T('Employers|Go further › Button 2', 'Talk to Industry Relations') + ' ' + A.ARR + '</button></div>');
  });
});
