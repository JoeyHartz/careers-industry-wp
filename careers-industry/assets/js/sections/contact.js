/*! Careers & Industry: Contact page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, esc = A.esc, pageHead = A.pageHead, split = A.split, tsBox = A.tsBox;

  SECTION('contact.head', 'Page heading', function () {
    return pageHead('09', T('Contact|Page label', 'Everyone'), 'Start an inquiry', T('Contact|Intro', 'Tell us what you’re looking for. Industry Relations follows up within three business days.'));
  });

  /* Inquiries are for partners, alumni and anyone signed out; students book career advising instead. */
  function inquiry() {
    if (!A.canInquire()) {
      // signed in as faculty or a student: no inquiry form and no meetings
      if (A.ME && A.ME.kind === 'faculty') return '<div class="wrap"><div class="callout"><div><span class="eyebrow">' + T('Contact|For faculty › Label', 'For partners and alumni') + '</span><b>' + T('Contact|For faculty › Heading', 'Inquiries are for partners and alumni') + '</b><span class="muted">' + T('Contact|For faculty › Text', 'Faculty: write to Industry Relations directly, or submit events from your account.') + '</span></div><a class="btn" href="' + A.esc(A.ACCT.account || '#') + '">' + T('Contact|For faculty › Button', 'Your account') + ' ' + A.ARR + '</a></div></div>';
      return '<div class="wrap"><div class="callout"><div><span class="eyebrow">' + T('Contact|For students › Label', 'For students') + '</span><b>' + T('Contact|For students › Heading', 'Inquiries are for partners and alumni') + '</b><span class="muted">' + T('Contact|For students › Text', 'Students: book a one-on-one with Industry Relations & Careers for resumes, portfolios, internship credit, job searches and offers.') + '</span></div><a class="btn hot" href="#advising">' + T('Contact|For students › Button', 'Book career advising') + ' ' + A.ARR + '</a></div></div>';
    }
    if (A.S.sent) return '<div class="wrap done"><h2>' + T('Contact|Sent › Heading start', 'Thanks,') + ' <i>' + esc(A.S.sent.first) + '.</i></h2><p style="font-size:21px;max-width:720px" class="muted">' + T('Contact|Sent › Text start', 'We received your note about') + ' <b style="color:var(--ink)">' + esc(A.S.sent.interest) + '</b>. Industry Relations will follow up ' + esc(A.FOLLOWUP) + ' at ' + esc(A.S.sent.email) + '.</p><div style="display:flex;flex-wrap:wrap;gap:10px">' + (A.ME ? '<a class="btn hot" href="' + esc((A.ACCT.account || '') + '#advising') + '">See it in your account ' + A.ARR + '</a>' : '') + '<button class="btn solid" type="button" data-action="new-inquiry">' + T('Contact|Sent › Send another', 'Send another') + '</button></div></div>';
    var chips = A.INTERESTS.map(function (t) { return '<button class="chip" type="button" data-action="interest" data-v="' + esc(t) + '" aria-pressed="' + (A.S.interest === t) + '">' + esc(t) + '</button>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' + T('Contact|Write to us › Heading', 'Write <i>to us</i>') + '</h2><p class="muted" style="margin:0">' + T('Contact|Write to us › Text', 'Employer partners, community partners and alumni all start here.') + '</p>' + (A.SITE && A.SITE.email ? '<div class="copy"><code id="email-text">' + esc(A.SITE.email) + '</code><button class="chip" type="button" data-action="copy">Copy</button></div>' : '') + '</aside>' + '<form class="body" id="inq" novalidate style="display:flex;flex-direction:column;gap:22px">' + '<div><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Form › Interest question', 'I’m interested in') + '</span><div class="int" role="group" aria-label="Interest">' + chips + '</div></div>' + '<div class="form-grid"><div class="field" id="f-name"><label for="in-name">Name *</label><input id="in-name" name="name" type="text" autocomplete="name" value="' + esc(A.ME ? A.ME.name : '') + '"><span class="err" aria-live="polite"></span></div><div class="field"><label for="in-org">Organization</label><input id="in-org" name="org" type="text" autocomplete="organization" value="' + esc(A.ME && A.ME.org ? A.ME.org : '') + '"><span class="err"></span></div></div>' + '<div class="field" id="f-email"><label for="in-email">Email *</label><input id="in-email" name="email" type="email" autocomplete="email" value="' + esc(A.ME ? A.ME.email : '') + '"><span class="err" aria-live="polite"></span></div>' + '<div class="field"><label for="in-msg">Message <span class="hint" id="hint">' + esc(A.HINTS[A.S.interest] || '') + '</span></label><textarea id="in-msg" name="msg" rows="5"></textarea></div>' + '<div class="hp" aria-hidden="true"><label for="in-web">Leave this empty</label><input id="in-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>' + tsBox('inq') + '<button class="btn hot big magnetic" type="submit" style="align-self:flex-start;min-height:60px">' + T('Contact|Form › Button', 'Send inquiry') + ' ' + A.ARR + '</button></form></div></div>';
  }

  /* Meetings, their own section under the inquiry form: the career advising booker, for signed-in employer partners,
     community partners and alumni (site.js books it as a meeting because #bk-times has data-type="meeting").
     Signed out: a link to sign in. Students and faculty: nothing (on a page built from blocks, the heading around the
     feature hides too). */
  function meetBody() {
    if (A.canMeeting()) {
      if (A.ADV_DONE && A.ADV_DONE.type === 'meeting') return 'done';
      return '<div style="display:flex;flex-direction:column;gap:28px">' +
        '<div><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Meeting › Step 1', 'Pick a time') + '</span><div id="bk-times" data-type="meeting" aria-live="polite"></div></div>' +
        '<form id="bk-form" novalidate style="display:flex;flex-direction:column;gap:22px">' +
        '<div class="form-grid"><div class="field" id="bf-name"><label for="bk-name">Name *</label><input id="bk-name" type="text" autocomplete="name" value="' + esc(A.ME ? A.ME.name : '') + '"><span class="err" aria-live="polite"></span></div>' +
        '<div class="field" id="bf-email"><label for="bk-email">Email *</label><input id="bk-email" type="email" autocomplete="email" value="' + esc(A.ME ? A.ME.email : '') + '"><span class="err" aria-live="polite"></span></div></div>' +
        '<div class="field"><label for="bk-org">Organization</label><input id="bk-org" type="text" autocomplete="organization" value="' + esc(A.ME && A.ME.org ? A.ME.org : '') + '"><span class="err"></span></div>' +
        '<div id="bf-topic"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Meeting › Topic question', 'What do you want to talk about? *') + '</span><div class="int" id="bk-topics" role="group" aria-label="Topic"></div><span class="err small" style="color:var(--orange-ink)" aria-live="polite"></span></div>' +
        '<div id="bf-format"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">Meeting format</span><div class="int" id="bk-formats" role="group" aria-label="Meeting format"></div></div>' +
        '<div class="field"><label for="bk-notes">' + T('Contact|Meeting › Notes question', 'Anything to share ahead of time?') + ' <span class="hint">' + T('Contact|Meeting › Notes hint', 'A role, a project idea, or links are welcome.') + '</span></label><textarea id="bk-notes" rows="4"></textarea></div>' +
        '<div class="hp" aria-hidden="true"><label for="bk-web">Leave this empty</label><input id="bk-web" type="text" tabindex="-1" autocomplete="off"></div>' +
        '<div class="confirm-bar"><button class="btn hot magnetic" type="submit" id="confirm" disabled>' + T('Contact|Meeting › Button', 'Request this time') + ' ' + A.ARR + '</button><span id="slot-sum" style="font-weight:600">Pick a time to continue</span></div>' +
        '<p class="small muted" style="margin:0">' + T('Contact|Meeting › Note under the button', 'Your time is held while it’s confirmed. You’ll get an email right away, then a calendar invite once it’s confirmed.') + '</p>' +
        '</form></div>';
    }
    if (!A.ME && A.ACCT && A.ACCT.visible) return '<div class="callout" style="margin-top:0"><div><span class="eyebrow">' + T('Contact|Meeting sign-in › Label', 'Partners & alumni') + '</span><b>' + T('Contact|Meeting sign-in › Heading', 'Sign in to book') + '</b><span class="muted">' + T('Contact|Meeting sign-in › Text', 'Employer partners, community partners and alumni can sign in to book a meeting with Industry Relations.') + '</span></div><a class="btn" href="' + esc(A.signinHref()) + '">' + T('Contact|Meeting sign-in › Button', 'Sign in to book') + ' ' + A.ARR + '</a></div>';
    return '';
  }
  function meetDone() {
    return '<div class="wrap done" id="meeting"><h2>' + T('Contact|Meeting sent › Heading', 'Request <i>sent.</i>') + '</h2><p style="font-size:21px;max-width:760px" class="muted">' + esc(A.ADV_DONE.when) + ' is held for you, ' + esc(A.ADV_DONE.first) + '. <b style="color:var(--ink)">' + T('Contact|Meeting sent › Not confirmed yet', 'It isn’t confirmed yet.') + '</b> ' + T('Contact|Meeting sent › What happens next', 'You’ll get a calendar invite by email once it is, usually within a business day.') + '</p>' +
      '<div style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn hot" href="' + esc((A.ACCT.account || '') + '#advising') + '">See it in your account ' + A.ARR + '</a></div></div>';
  }

  SECTION('contact.form', 'Inquiry form', function () {
    return inquiry();
  }, { core: function (b, full) {
    if (A.S.sent || !A.canInquire()) return full(b);
    var h = inquiry();
    var copy = (h.match(/<div class="copy">[\s\S]*?<\/div>/) || [''])[0], form = (h.match(/<form [\s\S]*<\/form>/) || [''])[0];
    return '<div class="split ci-core">' + copy + form + '</div>';
  } });

  /* Book a meeting: numbered, with its heading and intro on the left, like Write to us. */
  SECTION('contact.meeting', 'Meeting booking', function () {
    var body = meetBody();
    if (!body) return '';
    if (body === 'done') return meetDone();
    return '<div class="wrap" id="meeting"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' + T('Contact|Meeting › Heading', 'Book a <i>meeting</i>') + '</h2><p class="muted" style="margin:0">' + T('Contact|Meeting › Text', 'Rather talk it through? Book time with Industry Relations: recruiting, sponsored projects, the career fair, giving or mentoring.') + '</p></aside><div class="body">' + body + '</div></div></div>';
  }, { core: function () {
    var body = meetBody();
    if (!body) return '';
    return body === 'done' ? meetDone() : '<div class="split ci-core" id="meeting"><div class="body">' + body + '</div></div>';
  } });
});
