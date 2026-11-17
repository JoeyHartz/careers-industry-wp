/*! Careers & Industry: Contact page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, SN = A.SN, T = A.T, esc = A.esc, pageHead = A.pageHead, tsBox = A.tsBox;

  SECTION('contact.head', 'Page heading', function () {
    return pageHead('09', T('Contact|Page label', 'Everyone'), 'Start an inquiry', T('Contact|Intro', 'Tell us what you’re looking for. Industry Relations follows up within three business days.'));
  });
  SECTION('contact.form', 'Inquiry form', function () {
    if (A.S.sent) return '<div class="wrap done"><h2>' + T('Contact|Sent › Heading start', 'Thanks,') + ' <i>' + esc(A.S.sent.first) + '.</i></h2><p style="font-size:21px;max-width:720px" class="muted">' + T('Contact|Sent › Text start', 'We received your note about') + ' <b style="color:var(--ink)">' + esc(A.S.sent.interest) + '</b>. Industry Relations will follow up ' + esc(A.FOLLOWUP) + ' at ' + esc(A.S.sent.email) + '.</p><div style="display:flex;flex-wrap:wrap;gap:10px">' + (A.ME ? '<a class="btn hot" href="' + esc((A.ACCT.account || '') + '#advising') + '">See it in your account ' + A.ARR + '</a>' : '') + '<button class="btn solid" type="button" data-action="new-inquiry">' + T('Contact|Sent › Send another', 'Send another') + '</button></div></div>';
    var chips = A.INTERESTS.map(function (t) { return '<button class="chip" type="button" data-action="interest" data-v="' + esc(t) + '" aria-pressed="' + (A.S.interest === t) + '">' + esc(t) + '</button>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' + T('Contact|Write to us › Heading', 'Write <i>to us</i>') + '</h2><p class="muted" style="margin:0">' + T('Contact|Write to us › Text', 'Students, partners and alumni all start here.') + '</p>' + (A.SITE && A.SITE.email ? '<div class="copy"><code id="email-text">' + esc(A.SITE.email) + '</code><button class="chip" type="button" data-action="copy">Copy</button></div>' : '') + '</aside>' + '<form class="body" id="inq" novalidate style="display:flex;flex-direction:column;gap:22px">' + '<div><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Form › Interest question', 'I’m interested in') + '</span><div class="int" role="group" aria-label="Interest">' + chips + '</div></div>' + '<div class="form-grid"><div class="field" id="f-name"><label for="in-name">Name *</label><input id="in-name" name="name" type="text" autocomplete="name" value="' + esc(A.ME ? A.ME.name : '') + '"><span class="err" aria-live="polite"></span></div><div class="field"><label for="in-org">Organization</label><input id="in-org" name="org" type="text" autocomplete="organization"><span class="err"></span></div></div>' + '<div class="field" id="f-email"><label for="in-email">Email *</label><input id="in-email" name="email" type="email" autocomplete="email" value="' + esc(A.ME ? A.ME.email : '') + '"><span class="err" aria-live="polite"></span></div>' + '<div class="field"><label for="in-msg">Message <span class="hint" id="hint">' + esc(A.HINTS[A.S.interest] || '') + '</span></label><textarea id="in-msg" name="msg" rows="5"></textarea></div>' + '<div class="hp" aria-hidden="true"><label for="in-web">Leave this empty</label><input id="in-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>' + tsBox('inq') + '<button class="btn hot big magnetic" type="submit" style="align-self:flex-start;min-height:60px">' + T('Contact|Form › Button', 'Send inquiry') + ' ' + A.ARR + '</button></form></div></div>';
  }, { core: function (b, full) {
    var h = full(b);
    if (A.S.sent) return h;
    var copy = (h.match(/<div class="copy">[\s\S]*?<\/div>/) || [''])[0], form = (h.match(/<form [\s\S]*<\/form>/) || [''])[0];
    return '<div class="split ci-core">' + copy + form + '</div>';
  } });
});
