/*! Careers & Industry: Career advising page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, esc = A.esc, opts = A.opts, pageHead = A.pageHead, split = A.split, tsBox = A.tsBox;

  SECTION('advising.head', 'Page heading', function () {
    return pageHead('06', T('Career advising|Page label', 'For students'), 'Career advising', T('Career advising|Intro', 'Book a one-on-one appointment with Joey Hartz in Industry Relations & Careers to talk about your resume, portfolio, internship credit, job search or an offer.'));
  });
  SECTION('advising.times', 'Step 1: pick a time', function () {
    // career advising is for students: employer partners, community partners and alumni book a meeting instead
    if (!A.canAdvising() && A.ME && A.ME.kind === 'faculty') return '<div class="wrap"><div class="callout"><div><span class="eyebrow">' + T('Career advising|For faculty › Label', 'For faculty') + '</span><b>' + T('Career advising|For faculty › Heading', 'Career advising is for students') + '</b><span class="muted">' + T('Career advising|For faculty › Text', 'Send students here to book a one-on-one appointment. To reach Industry Relations yourself, email jhartz4@illinois.edu.') + '</span></div></div></div>';
    if (!A.canAdvising()) return '<div class="wrap"><div class="callout"><div><span class="eyebrow">' + T('Career advising|For partners › Label', 'For partners and alumni') + '</span><b>' + T('Career advising|For partners › Heading', 'Career advising is for students') + '</b><span class="muted">' + T('Career advising|For partners › Text', 'Employers, community partners and alumni can book a meeting with Industry Relations instead.') + '</span></div><a class="btn hot" href="#contact/meeting">' + T('Career advising|For partners › Button', 'Book a meeting') + ' ' + A.ARR + '</a></div></div>';
    if (A.ADV_DONE && A.ADV_DONE.type !== 'meeting') return '<div class="wrap done"><h2>' + T('Career advising|Request sent › Heading', 'Request sent') + '</h2><p style="font-size:21px;max-width:760px" class="muted">' + esc(A.ADV_DONE.when) + ' is held for you, ' + esc(A.ADV_DONE.first) + '. <b style="color:var(--ink)">' + T('Career advising|Request sent › Not confirmed yet', 'It isn’t confirmed yet.') + '</b> ' + T('Career advising|Request sent › What happens next', 'You’ll get a calendar invite at your illinois.edu email when it’s confirmed, usually within one business day.') + '</p>' +
        '<div style="display:flex;flex-wrap:wrap;gap:10px">' + (A.ME ? '<a class="btn hot" href="' + esc((A.ACCT.account || '') + '#advising') + '">See it in your account ' + A.ARR + '</a>' : '') + '<a class="btn solid" href="#portfolio">Prep your portfolio ' + A.ARR + '</a><a class="btn" href="#resume">Resume guide ' + A.ARR + '</a></div></div>';
    return split(T('Career advising|Step 1 › Eyebrow', 'Step 1'), T('Career advising|Step 1 › Heading', 'Pick a time'), '<div id="bk-times" aria-live="polite"></div>');
  });
  SECTION('advising.form', 'Step 2: about you', function () {
    if (!A.canAdvising() || (A.ADV_DONE && A.ADV_DONE.type !== 'meeting')) return '';
    return split(T('Career advising|Step 2 › Eyebrow', 'Step 2'), T('Career advising|Step 2 › Heading', 'Tell us about you'), '<form id="bk-form" novalidate style="display:flex;flex-direction:column;gap:22px">' +
        '<div class="form-grid"><div class="field" id="bf-name"><label for="bk-name">Name *</label><input id="bk-name" type="text" autocomplete="name" value="' + esc(A.ME ? A.ME.name : '') + '"><span class="err" aria-live="polite"></span></div>' +
        '<div class="field" id="bf-email"><label for="bk-email">illinois.edu email *</label><input id="bk-email" type="email" autocomplete="email" placeholder="netid@illinois.edu" value="' + esc(A.ME && /@illinois\.edu$/i.test(A.ME.email) ? A.ME.email : '') + '"><span class="err" aria-live="polite"></span></div></div>' +
        '<div class="form-grid"><div class="field"><label for="bk-major">Major</label><select id="bk-major">' + opts(TD('Career advising|Form › Major choices', ['Industrial Design', 'Graphic Design', 'Other or undecided'], 'One per line')) + '</select><span class="err"></span></div>' +
        '<div class="field"><label for="bk-year">Year</label><select id="bk-year">' + opts(TD('Career advising|Form › Year choices', ['First year', 'Second year', 'Third year', 'Fourth year', 'Fifth year or more', 'Graduate student', 'Alum'], 'One per line')) + '</select><span class="err"></span></div></div>' +
        '<div id="bf-topic"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Career advising|Form › Topic question', 'What do you want to talk about? *') + '</span><div class="int" id="bk-topics" role="group" aria-label="Topic"></div><span class="err small" style="color:var(--orange-ink)" aria-live="polite"></span></div>' +
        '<div id="bf-format"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">Meeting format</span><div class="int" id="bk-formats" role="group" aria-label="Meeting format"></div></div>' +
        '<div class="field"><label for="bk-notes">' + T('Career advising|Form › Notes question', 'Anything to share ahead of time?') + ' <span class="hint">' + T('Career advising|Form › Notes hint', 'Add links to your portfolio or resume if you’d like feedback on them.') + '</span></label><textarea id="bk-notes" rows="4"></textarea></div>' +
        '<div class="hp" aria-hidden="true"><label for="bk-web">Leave this empty</label><input id="bk-web" type="text" tabindex="-1" autocomplete="off"></div>' +
        tsBox('adv') +
        '<div class="confirm-bar"><button class="btn hot magnetic" type="submit" id="confirm" disabled>' + T('Career advising|Form › Button', 'Request this time') + ' ' + A.ARR + '</button><span id="slot-sum" style="font-weight:600">Pick a time to continue</span></div>' +
        '<p class="small muted" style="margin:0">' + T('Career advising|Form › Note under the button', 'We’ll hold this time for you. You’ll get an email now, and a calendar invite once it’s confirmed.') + '</p>' +
        '</form>');
  });
});
