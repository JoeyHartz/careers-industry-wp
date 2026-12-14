/*! Careers & Industry: a Review Event's booking area, on the Expo's Review Event page and on an Event's own page. */
/* Loaded with the Portfolio Reviews page, and on an Event's page with booking (inc/sections.php, ci_section_files()). On the
   Portfolio Reviews page it draws the whole page instead of the list sections when the address is the Expo's Review
   Event's (CI.rev). On an Event's page (inc/event-page.php) site.js asks for its core into [data-ev-booking]: the booking
   area alone, since the Event's page shows the heading, facts and description. Either way its details are CI.revEvent. */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, esc = A.esc, split = A.split;

  var TZ = 'America/Chicago';
  function day(ts) { return new Date(ts * 1000).toLocaleDateString('en-US', { timeZone: TZ, weekday: 'long', month: 'long', day: 'numeric' }); }

  /* Reviewers. The public details come with the page (CI.revEvent); the people come from the API for signed-in viewers only,
     so no one's name is ever in HTML that could be cached. Everything that came from a person is drawn as text. */
  /* What this page holds for one Review Event: what came from the API, the form, the ticked times, the pick. It belongs to
     that Review Event (id): drawing another one starts afresh, so nothing carries from one Event's page to another's. */
  function fresh(id) { return { id: id, data: null, form: false, done: null, loading: false, failed: false, err: '', saved: '', bad: false, areas: [], pick: null, draft: { note: '', url: '', pdf: null }, bookErr: '', bookFields: {}, booking: false, ticks: null, seq: 0 }; }
  var RS = fresh('');
  /* A Reviewer without an account manages their sign-up with the link in their email (?r=<id>&t=<token>). The token stays in the
     address and in each call: it is never in the page's HTML. */
  var TOK = (function () { try { var q = new URLSearchParams(location.search), r = q.get('r'), t = q.get('t'); return r && t && /^\d+$/.test(r) ? { r: r, t: t } : null; } catch (e) { return null; } })();
  /* Who is looking decides the layout (spec 10a): a student books; faculty, partners, alumni and staff volunteer and set their times;
     a signed-out visitor is offered both; an account that isn't approved waits. A Reviewer's emailed link (?r=&t=) is a Reviewer's page. */
  function roleOf() {
    var me = A.ME;
    if (!me) return TOK ? 'reviewer' : 'visitor';
    if (me.status === 'declined' || me.status === 'suspended' || me.status === 'removed') return 'inactive';
    if (me.status !== 'approved') return 'pending';
    return me.kind === 'student' ? 'student' : 'reviewer';
  }
  function mineBase() { var m = (RS.data || {}).mine; return m && m.id ? 'reviews/reviewer/' + m.id : ''; }
  function rest(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, CI = A.CI;
    if (opts.body) h['Content-Type'] = 'application/json';
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(A.restUrl(path), { method: opts.method || 'GET', headers: h, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { var e = new Error(d.message || 'Something went wrong.'); e.data = d; throw e; } return d; }); });
  }
  function chips(list) { return list.map(function (a) { return '<span class="rev-area">' + esc(a) + '</span>'; }).join(''); }
  function signupOpen(r) { var w = r.windows || {}; return r.status === 'active' && Date.now() / 1000 < (w.signup_close || 0); }
  function timesText(n) { return n + ' ' + (n === 1 ? T('Review event|Time open', 'time open') : T('Review event|Times open', 'times open')); }
  /* Availability: the Slots of this event, in the site's time (the labels come from the server), ticked when offered. */
  function availHtml(m) {
    if (!m.grid) return '';
    var on = {}, n = (m.slots || []).length;
    (m.slots || []).forEach(function (t) { on[t] = true; });
    Object.keys(RS.ticks || {}).forEach(function (t) { on[t] = RS.ticks[t]; }); // ticked or unticked since the last save: a redraw keeps them
    var h = '<div class="rev-avail"><h3>' + T('Review event|Availability heading', 'Your availability') + '</h3><p class="small">' + T('Review event|Availability hint', 'Select the times you can meet students. Each time is one short review.') + '</p>' +
      '<p class="rev-count"><b>' + n + ' ' + (n === 1 ? T('Review event|Offered, one', 'time offered') : T('Review event|Offered, many', 'times offered')) + '</b></p>';
    if (!m.grid.length) return h + '<p class="muted">' + T('Review event|No slots', 'This event has no times to choose yet.') + '</p></div>';
    h += '<ul class="rev-slots">' + m.grid.map(function (g) {
      return '<li><label><input type="checkbox" value="' + g.ts + '"' + (on[g.ts] ? ' checked' : '') + '> ' + esc(g.label) + (g.booked ? ' <span class="small">' + T('Review event|Slot booked', '(booked)') + '</span>' : '') + '</label></li>';
    }).join('') + '</ul>' +
      '<p class="err rev-err" aria-live="polite"></p>' + (RS.saved ? '<p class="rev-saved" role="status">' + esc(RS.saved) + '</p>' : '') +
      '<div class="rev-acts"><button class="btn hot rev-save" type="button" data-action="rev-save">' + T('Review event|Save times', 'Save my times') + '</button>' +
      (m.copies ? ' <button class="btn rev-copy" type="button" data-action="rev-copy">' + T('Review event|Copy to other dates', 'Save and copy to the other dates') + '</button>' : '') + '</div></div>';
    return h;
  }
  /* A Reviewer's booked Review Sessions: who, when, what they share, the portfolio (when it is theirs to open) and a cancel button. */
  function bookedHtml(m) {
    var list = m.sessions || [];
    if (!m.grid) return '';
    if (m.terms && !m.terms.agreed) { // a Reviewer without an account agrees once before seeing any student (the text comes from the server, the same as signed-in people get)
      return '<div class="rev-booked rev-terms"><h3>' + T('Review event|Terms heading', 'Before you see students') + '</h3>' + m.terms.html +
        '<label class="rev-pdf"><input type="checkbox" name="rev-agree"> ' + T('Review event|Terms agree', 'I agree to these terms') + '</label><p class="err rev-terr" aria-live="polite"></p>' +
        '<button class="btn hot rev-agree" type="button" data-action="rev-terms">' + T('Review event|Terms button', 'Agree and continue') + '</button></div>';
    }
    var h = '<div class="rev-booked ph-no-capture" data-ci-private><h3>' + T('Review event|Booked heading', 'Booked reviews') + '</h3>';
    if (!list.length) return h + '<p class="muted small">' + T('Review event|Nothing booked', 'No one has booked a time with you yet.') + '</p></div>';
    h += '<ul class="rev-sessions">' + list.map(function (x) {
      return '<li class="rev-session"><b>' + esc(x.when) + '</b> · ' + esc(x.student) + (x.areas && x.areas.length ? '<p class="small">' + chips(x.areas) + '</p>' : '') +
        (x.note ? '<p>' + esc(x.note) + '</p>' : '') +
        '<p class="small">' + (x.url ? '<a href="' + esc(x.url) + '" target="_blank" rel="noopener noreferrer">' + T('Review event|Student link', 'Portfolio link') + '</a> ' : '') +
        (x.portfolio ? '<a class="rev-portfolio" href="' + esc(x.portfolio) + '" target="_blank" rel="noopener">' + T('Review event|Open portfolio', 'Portfolio PDF') + '</a> ' : '') +
        (x.needTerms ? '<span class="muted">' + T('Review event|Terms first', 'To open their portfolio, agree to the student information terms on the Students tab of your account.') + '</span> ' : '') +
        (x.canCancel ? '<button class="link rev-rcancel" type="button" data-action="rev-rcancel" data-sid="' + x.id + '">' + T('Review event|Reviewer cancel', 'Cancel this review') + '</button>' : '') + '</p></li>';
    }).join('') + '</ul><p class="err rev-rerr" aria-live="polite"></p></div>';
    return h;
  }
  /* A student's side: their own sessions, the area filter, the Reviewers best match first with the times they offer, and the booking form. */
  function studentHtml(d) {
    var h = '', b = d.book || {}, r = A.CI.revEvent, w = r.windows || {};
    var held = 0;
    (d.sessions || []).forEach(function (x) {
      if (x.status === 'cancelled') { // the Reviewer cancelled: say so, and send the student to the times below
        h += '<div class="rev-mine rev-session rev-cancelled"><p><b>' + T('Review event|Cancelled by reviewer', 'Cancelled by the reviewer') + '</b></p><p>' + esc(x.reviewer) + ' · ' + esc(x.when) + '</p><p class="small">' + T('Review event|Pick another time', 'Sorry about that. Pick another time below.') + '</p></div>';
        return;
      }
      held++;
      h += '<div class="rev-mine rev-session"><p><b>' + T('Review event|Your review', 'Your review') + '</b></p><p>' + esc(x.reviewer) + ' · ' + esc(x.when) + '</p><p class="small">' + esc(x.where) + '</p>' +
        '<p class="small"><a href="' + esc((A.ACCT.account || '') + '#reviews') + '">' + T('Review event|Change or cancel', 'Change or cancel it in your account') + '</a></p></div>';
    });
    if (held >= (b.per || 1)) return h; // booked as many as they may: their booking is the page
    if (!b.open) {
      var now = Date.now() / 1000;
      h += '<p class="small rev-closed">' + (now < (w.book_open || 0) ? T('Review event|Booking opens', 'Booking opens') + ' ' + esc(day(w.book_open)) + '.' : T('Review event|Booking closed', 'Booking for this event has closed.')) + '</p>';
    }
    if (b.open && (b.full || b.none) && held < (b.per || 1)) { // every time is taken, or none offered yet: offer the waitlist
      h += b.waiting
        ? '<div class="rev-waiting" role="status"><p><b>' + T('Review event|On waitlist', 'You’re on the waitlist.') + '</b> ' + T('Review event|Waitlist email', 'We’ll email you when a time opens.') + '</p><button class="link rev-wait-leave" type="button" data-action="rev-wait-leave">' + T('Review event|Leave waitlist', 'Leave the waitlist') + '</button><p class="err rev-werr" aria-live="polite"></p></div>'
        : '<div class="rev-full"><p>' + (b.none ? T('Review event|None offered', 'Reviewers haven’t offered times yet. Join the list and we’ll email you when times open.') : T('Review event|All taken', 'Every time is taken right now.')) + '</p><button class="btn rev-wait" type="button" data-action="rev-wait">' + T('Review event|Join waitlist', 'Join the waitlist') + '</button><p class="err rev-werr" aria-live="polite"></p></div>';
    }
    var areas = r.areas || [];
    if (areas.length) h += '<div class="rev-filter" role="group" aria-label="' + A.attr(T('Review event|Filter label', 'Filter by area')) + '"><p class="small"><b>' + T('Review event|Filter heading', 'What do you want feedback on?') + '</b></p>' +
      areas.map(function (a) { return '<button class="chip" type="button" data-action="rev-filter" data-v="' + esc(a) + '" aria-pressed="' + (RS.areas.indexOf(a) > -1) + '">' + esc(a) + '</button>'; }).join('') + '</div>';
    return h;
  }
  function timesHtml(p) {
    if (!p.times || !p.times.length) return '';
    return '<ul class="rev-times" aria-label="' + A.attr(T('Review event|Times label', 'Open times')) + '">' + p.times.map(function (t) {
      var on = RS.pick && RS.pick.r === p.id && RS.pick.ts === t.ts;
      return '<li><button class="chip rev-time" type="button" data-action="rev-pick" data-r="' + p.id + '" data-ts="' + t.ts + '" aria-pressed="' + !!on + '">' + esc(t.label) + '</button></li>';
    }).join('') + '</ul>';
  }
  function bookFormHtml(p) {
    if (!RS.pick || RS.pick.r !== p.id) return '';
    var b = (RS.data || {}).book || {}, dr = RS.draft, f = RS.bookFields || {};
    var pdf = b.portfolio ? '<label class="rev-pdf"><input type="checkbox" name="pdf" value="1"' + (dr.pdf !== false ? ' checked' : '') + '> ' + T('Review event|Use portfolio PDF', 'Use my portfolio PDF') + '</label>' : '<p class="small muted">' + T('Review event|No PDF yet', 'You haven’t uploaded a portfolio PDF. Add a link below, or upload one on your account page.') + '</p>';
    var bad = function (k) { return f[k] ? '<span class="err" aria-live="polite">' + esc(f[k]) + '</span>' : ''; };
    return '<form id="rev-book" novalidate><p><b>' + T('Review event|Book at', 'Book') + ' ' + esc(RS.pick.label) + '</b></p>' +
      '<div class="field' + (f.note ? ' bad' : '') + '"><label for="rev-note">' + T('Review event|Note label', 'What do you want feedback on? *') + ' <span class="hint">' + T('Review event|Note hint', '1,000 characters at most.') + '</span></label><textarea id="rev-note" name="note" rows="3" maxlength="1000">' + esc(dr.note) + '</textarea>' + bad('note') + '</div>' +
      '<div class="field' + (f.portfolio || f.pdf ? ' bad' : '') + '">' + pdf + bad('pdf') + bad('portfolio') + '</div>' +
      '<div class="field' + (f.url ? ' bad' : '') + '"><label for="rev-url">' + T('Review event|Link label', 'A link to your portfolio') + ' <span class="hint">' + T('Review event|Link hint', 'Starts with https://') + '</span></label><input id="rev-url" name="url" type="url" maxlength="500" value="' + esc(dr.url) + '">' + bad('url') + '</div>' +
      '<p class="err rev-err" aria-live="polite">' + esc(RS.bookErr) + '</p>' +
      '<div class="rev-acts"><button class="btn hot rev-book" type="submit"' + (RS.booking ? ' disabled' : '') + '>' + T('Review event|Book button', 'Book this time') + ' ' + A.ARR + '</button> <button class="btn" type="button" data-action="rev-unpick">' + T('Review event|Book cancel', 'Cancel') + '</button></div></form>';
  }
  /* The Reviewers, from the API (signed-in people only). A student gets their times and the booking form; others just see who is reviewing. */
  function reviewersHtml(d, forStudent) {
    var h = '<div class="rev-reviewers"><h3>' + (forStudent ? T('Review event|Student reviewers heading', 'Reviewers, best match first') : T('Review event|Reviewers heading', 'Who’s reviewing')) + '</h3>';
    if (!d.reviewers.length) return h + '<p class="muted">' + T('Review event|No reviewers yet', 'No one has signed up yet.') + '</p></div>';
    return h + '<ul class="rev-cards">' + d.reviewers.map(function (p) {
      return '<li class="rev-card rev-reviewer"><b>' + esc(p.name) + '</b>' + (p.title || p.org ? '<span class="small">' + esc([p.title, p.org].filter(Boolean).join(', ')) + '</span>' : '') +
        (p.bio ? '<p>' + esc(p.bio) + '</p>' : '') + '<p>' + chips(p.areas || []) + '</p><span class="small rev-n">' + timesText(p.open || 0) + '</span> <span class="small">' + (p.mode === 'zoom' ? T('Review event|Mode, Zoom', 'On Zoom') : T('Review event|Mode, in the room', 'In the room')) + '</span>' + (forStudent ? timesHtml(p) + bookFormHtml(p) : '') + '</li>';
    }).join('') + '</ul></div>';
  }
  /* A student's page: their booking, or the way to make one. */
  function studentBoxHtml() {
    var d = RS.data;
    if (!d) return RS.failed ? '<p class="err" role="alert">' + T('Review event|Load failed', 'This page’s times couldn’t be loaded. Reload to try again.') + '</p>' : '<p class="muted">' + T('Review event|Loading', 'Loading…') + '</p>';
    var h = d.book ? studentHtml(d) : '', held = (d.sessions || []).filter(function (x) { return x.status !== 'cancelled'; }).length;
    if (d.reviewers && !(d.book && held >= (d.book.per || 1))) h += reviewersHtml(d, true);
    return h;
  }
  /* A Reviewer's page: their sign-up (or the way to volunteer), their times and the sessions booked with them. */
  function reviewerBoxHtml() {
    var r = A.CI.revEvent, me = A.ME, d = RS.data || {}, h = '', mine = d.mine;
    if (r.areas && r.areas.length) h += '<p class="rev-areas"><b>' + T('Review event|Areas label', 'Feedback offered in') + '</b> ' + chips(r.areas) + '</p>';
    if (RS.bad) h += '<div class="rev-mine"><p class="rev-err">' + T("Review event|Link doesn't work", "This link doesn't work.") + '</p><p class="small">' + T('Review event|Link, what now', 'Open the link from your latest email from us again. If it still fails, write to Industry Relations.') + '</p></div>';
    else if (mine && (mine.status === 'approved' || mine.status === 'pending')) {
      h += '<div class="rev-mine"><p><b>' + (mine.status === 'approved' ? T("Review event|Reviewer, you're in", "You're reviewing at this event.") : T('Review event|Reviewer, waiting', 'Thanks for signing up. Industry Relations will review it and email you.')) + '</b></p>' +
        '<p class="small">' + esc(mine.name) + (mine.title || mine.org ? ' · ' + esc([mine.title, mine.org].filter(Boolean).join(', ')) : '') + '</p><p>' + chips(mine.areas || []) + '</p>' + availHtml(mine) + bookedHtml(mine) +
        '<p class="small rev-wd"><button class="link rev-withdraw" type="button" data-action="rev-withdraw">' + T('Review event|Withdraw', 'Withdraw from this event') + '</button></p><p class="err rev-werr" aria-live="polite"></p></div>';
    } else if (mine && mine.status === 'withdrawn') {
      h += '<div class="rev-mine"><p class="small">' + T('Review event|Withdrew', 'You withdrew from this event. Students who had booked you were told, and can book another time.') + '</p></div>';
    } else if (mine) {
      h += '<div class="rev-mine"><p class="small">' + T('Review event|Reviewer, not active', 'Your sign-up for this event isn’t active. If you think this is a mistake, contact Industry Relations.') + '</p></div>';
    }
    if (RS.done) h += thanksHtml();
    if (!mine && !RS.done && !RS.bad && !TOK) h += volunteerHtml(r, me);
    if (me && d.reviewers) h += reviewersHtml(d, false);
    return h;
  }
  function thanksHtml() {
    return '<div class="rev-thanks"><p><b>' + T("Review event|Reviewer, thanks", 'Thanks for signing up. Industry Relations will review it and email you.') + '</b></p><p class="small">' + esc(RS.done.email) + '</p>' + (A.ACCT && A.ACCT.join ? '<p class="small rev-join">' + T('Review event|Reviewer, create account', 'Want to manage your sign-up and see who else is reviewing?') + ' <a href="' + esc(A.ACCT.join) + '">' + T('Review event|Reviewer, create account link', 'Create an account') + '</a></p>' : '') + '</div>';
  }
  /* The way to volunteer: a button, the form once it's pressed, or the reason sign-up is closed. */
  function volunteerHtml(r, me) {
    if (!signupOpen(r)) return '<p class="small rev-closed">' + T('Review event|Reviewer, closed', 'Reviewer sign-up for this event has closed.') + '</p>';
    if (RS.form) return formHtml(r, me);
    return '<button class="btn hot rev-volunteer" type="button" data-action="rev-volunteer">' + T('Review event|Volunteer button', 'Volunteer to review') + ' ' + A.ARR + '</button>';
  }
  /* Signed out: two ways in, side by side. */
  function visitorBoxHtml() {
    var r = A.CI.revEvent, signin = A.ACCT && A.ACCT.signin;
    if (RS.done) return thanksHtml();
    var stu = '<div class="rev-entry rev-entry-students"><h3>' + T('Review event|Entry, students', 'Students') + '</h3><p>' + T('Review event|Entry, students text', 'Sign in with your Illinois NetID to pick a reviewer and a time.') + '</p>' +
      (signin ? '<a class="btn hot rev-signin" href="' + esc(A.signinHref()) + '">' + T('Review event|Entry, students button', 'Sign in with NetID to book') + ' ' + A.ARR + '</a>' : '') + '</div>';
    var vol = '<div class="rev-entry rev-entry-reviewers"><h3>' + T('Review event|Entry, reviewers', 'Faculty, partners & alumni') + '</h3><p>' + T('Review event|Entry, reviewers text', 'Give students feedback on their portfolios at times that work for you.') + '</p>' +
      (RS.form ? '' : volunteerHtml(r, null)) + '</div>';
    return '<div class="rev-entries">' + stu + vol + '</div>' + (RS.form ? formHtml(r, null) : '');
  }
  function peopleHtml() {
    if (!A.CI.revEvent) return '';
    var role = roleOf();
    if (role === 'student') return studentBoxHtml();
    if (role === 'pending') return '<div class="rev-mine"><p><b>' + T('Review event|Pending, message', 'Your account is waiting for approval.') + '</b></p><p class="small">' + T('Review event|Pending, detail', 'Once Industry Relations approves it, you can book a review or volunteer to review here.') + '</p></div>';
    if (role === 'inactive') return '<div class="rev-mine"><p><b>' + T('Review event|Inactive, message', 'Your account can’t book or give portfolio reviews right now. Contact Industry Relations to fix this.') + '</b></p></div>';
    if (role === 'visitor') return visitorBoxHtml();
    return reviewerBoxHtml();
  }
  function formHtml(r, me) {
    var ch = (r.choices || []).map(function (a) { return '<button class="chip" type="button" data-action="rev-area" data-v="' + esc(a) + '" aria-pressed="false">' + esc(a) + '</button>'; }).join('');
    var mode = r.format === 'hybrid' ? '<fieldset class="field rev-mode" id="f-mode"><legend>' + T('Review event|Form, mode', 'Where will you be?') + '</legend><label><input type="radio" name="mode" value="room"> ' + T('Review event|Form, mode room', 'In the room') + '</label> <label><input type="radio" name="mode" value="zoom"> ' + T('Review event|Form, mode zoom', 'On Zoom') + '</label><span class="err" aria-live="polite"></span></fieldset>' : '';
    return '<form id="rev-form" novalidate>' + (me || !(A.ACCT && A.ACCT.signin) ? '' : '<p class="small rev-signin">' + T('Review event|Form, have account', 'Have an account?') + ' <a href="' + esc(A.signinHref()) + '">' + T('Review event|Form, sign in', 'Sign in') + '</a></p>') + '<div class="form-grid">' +
      '<div class="field" id="f-name"><label for="rev-name">' + T('Review event|Form, name', 'Name *') + '</label><input id="rev-name" name="name" type="text" autocomplete="name" maxlength="120" value="' + esc(me ? me.name : '') + '"><span class="err" aria-live="polite"></span></div>' +
      '<div class="field" id="f-email"><label for="rev-email">' + T('Review event|Form, email', 'Email *') + '</label><input id="rev-email" name="email" type="email" autocomplete="email"' + (me ? ' readonly' : '') + ' value="' + esc(me ? me.email : '') + '"><span class="err" aria-live="polite"></span></div>' +
      '<div class="field"><label for="rev-org">' + T('Review event|Form, organization', 'Organization') + '</label><input id="rev-org" name="org" type="text" autocomplete="organization" maxlength="120"></div>' +
      '<div class="field"><label for="rev-title">' + T('Review event|Form, job title', 'Job title') + '</label><input id="rev-title" name="title" type="text" autocomplete="organization-title" maxlength="120"></div></div>' +
      '<div class="field" id="f-areas"><span class="eyebrow">' + T('Review event|Form, areas', 'What can you give feedback on? *') + '</span><div class="rev-chips" role="group">' + ch + '</div><span class="err" aria-live="polite"></span></div>' + mode +
      '<div class="field"><label for="rev-bio">' + T('Review event|Form, bio', 'A short bio') + ' <span class="hint">' + T('Review event|Form, bio hint', 'Students read this. 600 characters at most.') + '</span></label><textarea id="rev-bio" name="bio" rows="4" maxlength="600"></textarea></div>' +
      '<label class="rev-public"><input type="checkbox" name="public" value="1" checked> ' + T('Review event|Form, public', 'List my name publicly') + '</label>' +
      (me ? '' : '<div class="hp" aria-hidden="true"><label for="rev-web">Leave this empty</label><input id="rev-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>') +
      (me ? '' : A.tsBox('rev')) + '<p class="err rev-err" aria-live="polite">' + esc(RS.err) + '</p>' +
      '<div class="rev-acts"><button class="btn hot" type="submit">' + T('Review event|Form, submit', 'Sign up') + ' ' + A.ARR + '</button> <button class="btn" type="button" data-action="rev-cancel">' + T('Review event|Form, cancel', 'Cancel') + '</button></div></form>';
  }
  /* What the student has typed in the booking form, kept when the page is drawn again (a filter click, a refresh of the times). */
  /* Whether to share the portfolio PDF: only when the student has one and hasn't unticked it. */
  function sharePdf() { var b = (RS.data || {}).book || {}; return !!b.portfolio && RS.draft.pdf !== false; }
  function keepDraft() {
    var f = document.getElementById('rev-book');
    if (!f) return;
    RS.draft = { note: f.elements.note ? f.elements.note.value : '', url: f.elements.url ? f.elements.url.value : '', pdf: f.elements.pdf ? f.elements.pdf.checked : RS.draft.pdf }; // the box only exists when there's a PDF
  }
  /* What a visitor has typed or chosen in the booking area's open forms (the booking form, the volunteer form), read just
     before the area is drawn again and put back into the same forms once it is: each field's text, each box or choice
     ticked, each area chip pressed, and the field they were typing in with its caret. A redraw (an answer that lands late,
     a filter, a refresh of the times) then never loses a word, and never takes the keyboard away mid-word. A form that is
     no longer drawn (sent, or closed with Cancel) has nothing put back, so a form opened afresh starts empty. */
  function fieldKey(f, el) {
    if (el.tagName === 'BUTTON') return el.hasAttribute('aria-pressed') && el.getAttribute('data-v') != null ? f.id + '|chip|' + el.getAttribute('data-action') + '|' + el.getAttribute('data-v') : '';
    var n = el.name || el.id;
    if (!n || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return '';
    return f.id + '|' + n + (el.type === 'radio' || el.type === 'checkbox' ? '|' + el.value : '');
  }
  function formState(box) {
    var s = { fields: {}, focus: null };
    Array.prototype.forEach.call(box.querySelectorAll('form[id]'), function (f) {
      Array.prototype.forEach.call(f.elements, function (el) {
        var k = fieldKey(f, el);
        if (!k) return;
        s.fields[k] = el.tagName === 'BUTTON' ? { pressed: el.getAttribute('aria-pressed') } : el.type === 'radio' || el.type === 'checkbox' ? { checked: el.checked } : { value: el.value };
        if (el === document.activeElement) {
          s.focus = { key: k, from: null, to: null };
          try { s.focus.from = el.selectionStart; s.focus.to = el.selectionEnd; } catch (e) {} // a field without a caret
        }
      });
    });
    return s;
  }
  function putFormState(box, s) {
    var focus = null;
    Array.prototype.forEach.call(box.querySelectorAll('form[id]'), function (f) {
      Array.prototype.forEach.call(f.elements, function (el) {
        var k = fieldKey(f, el), v = k && s.fields[k];
        if (!v) return;
        if ('pressed' in v) el.setAttribute('aria-pressed', v.pressed);
        else if ('checked' in v) el.checked = v.checked;
        else el.value = v.value;
        if (s.focus && s.focus.key === k) focus = el;
      });
    });
    if (!focus) return;
    try { focus.focus({ preventScroll: true }); } catch (e) { focus.focus(); }
    try { if (s.focus.from != null) focus.setSelectionRange(s.focus.from, s.focus.to); } catch (e) {}
  }
  function draw() {
    var box = document.getElementById('rev-box');
    if (!box) return;
    keepDraft();
    var kept = formState(box);
    box.innerHTML = peopleHtml();
    putFormState(box, kept);
    box.setAttribute('aria-busy', RS.loading ? 'true' : 'false');
    A.tsMount(box);
  }
  function load() {
    var r = A.CI.revEvent;
    if (!r || RS.loading || A.CI.editor) return;
    if (!A.ME && !TOK) return;
    var st = RS; // an answer for another Review Event's page is dropped (scope())
    var n = ++st.seq; // only the latest load's answers count (a filter click while one is still out)
    st.loading = true;
    var box = document.getElementById('rev-box'); if (box) box.setAttribute('aria-busy', 'true'); // most callers draw before load
    var jobs = [], got = null, tmine = null;
    if (A.ME) jobs.push(rest('reviews/' + encodeURIComponent(r.slug) + (st.areas.length ? '?' + st.areas.map(function (a) { return 'areas[]=' + encodeURIComponent(a); }).join('&') : '')).then(function (d) { got = d; }).catch(function () { if (n === st.seq) st.failed = true; }));
    if (TOK) jobs.push(rest('reviews/reviewer/' + TOK.r + '?t=' + encodeURIComponent(TOK.t)).then(function (d) {
      if (!d.mine || d.mine.event !== r.id) throw new Error('wrong event'); // a link for another date
      tmine = d.mine;
    }).catch(function () { if (n === st.seq) st.bad = true; }));
    Promise.all(jobs).then(function () {
      if (n !== st.seq) return;
      if (got) { st.data = got; st.failed = false; }
      if (tmine) { st.data = st.data || {}; st.data.mine = tmine; } // the link's sign-up, whichever answer came last
      st.loading = false; if (st === RS) draw();
    });
  }
  /* Save the ticked times (and, with copy, offer the same times on the series' other dates). */
  function saveTimes(copy, btn) {
    var base = mineBase(), box = document.getElementById('rev-box');
    if (!base || !box) return;
    var slots = Array.prototype.map.call(box.querySelectorAll('.rev-slots input:checked'), function (i) { return +i.value; });
    var body = { slots: slots }; if (TOK) body.token = TOK.t;
    var err = box.querySelector('.rev-err'); if (err) err.textContent = '';
    btn.disabled = true;
    var done = function (d, added) { RS.data.mine = d.mine; RS.ticks = null; RS.saved = copy ? (added ? T('Review event|Saved and copied', 'Saved. You’re also signed up for') + ' ' + added + ' ' + (added === 1 ? T('Review event|Other date', 'other date.') : T('Review event|Other dates', 'other dates.')) : T('Review event|Saved, nothing to copy', 'Saved. There are no other dates to copy to.')) : T('Review event|Saved', 'Saved.'); draw(); };
    rest(base, { method: 'PATCH', body: body }).then(function (d) {
      if (!copy) return done(d, 0);
      return rest(base + '/copy', { method: 'POST', body: TOK ? { token: TOK.t } : {} }).then(function (c) { done(c, c.added); });
    }).catch(function (e) { btn.disabled = false; RS.saved = ''; var m = document.querySelector('#rev-box .rev-err'); if (m) m.textContent = e.message || 'Please try again.'; });
  }
  function badField(id, msg) { var f = document.getElementById(id); if (!f) return; f.classList.add('bad'); var e = f.querySelector('.err'); if (e) e.textContent = msg; }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-action^="rev-"]');
    if (!b) return;
    var a = b.getAttribute('data-action');
    if (a === 'rev-area') b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true'));
    else if (a === 'rev-volunteer') { RS.form = true; RS.err = ''; draw(); var n = document.getElementById('rev-name'); if (n) n.focus(); }
    else if (a === 'rev-cancel') { RS.form = false; draw(); }
    else if (a === 'rev-save' || a === 'rev-copy') saveTimes(a === 'rev-copy', b);
    else if (a === 'rev-filter') {
      var v = b.getAttribute('data-v'), i = RS.areas.indexOf(v);
      if (i > -1) RS.areas.splice(i, 1); else RS.areas.push(v);
      RS.pick = null; RS.bookErr = ''; RS.bookFields = {}; RS.loading = false; load(); draw(); // the Reviewers come back best match first
    }
    else if (a === 'rev-pick') {
      keepDraft();
      RS.pick = { r: +b.getAttribute('data-r'), ts: +b.getAttribute('data-ts'), label: (b.textContent || '').trim() }; RS.bookErr = ''; RS.bookFields = {}; draw();
      var n = document.getElementById('rev-note'); if (n) n.focus();
    }
    else if (a === 'rev-unpick') { keepDraft(); RS.pick = null; RS.bookErr = ''; RS.bookFields = {}; draw(); }
    else if (a === 'rev-terms') {
      var ag = document.querySelector('#rev-box input[name=rev-agree]'), te = document.querySelector('#rev-box .rev-terr');
      if (!ag || !ag.checked) { if (te) te.textContent = T('Review event|Terms tick', 'Check the box to agree.'); return; }
      b.disabled = true;
      rest(mineBase() + '/terms', { method: 'POST', body: TOK ? { agree: true, token: TOK.t } : { agree: true } }).then(function (d) { RS.data.mine = d.mine; draw(); })
        .catch(function (e2) { b.disabled = false; if (te) te.textContent = e2.message || 'Please try again.'; });
    }
    else if (a === 'rev-withdraw') {
      if (!window.confirm(T('Review event|Withdraw confirm', 'Withdraw from this event? Every student booked with you will be told, and the times you offered will close.'))) return;
      b.disabled = true;
      rest(mineBase(), { method: 'DELETE', body: TOK ? { token: TOK.t } : {} }).then(function (d) { RS.data.mine = d.mine; RS.ticks = null; RS.loading = false; draw(); load(); })
        .catch(function (e2) { b.disabled = false; var m = document.querySelector('#rev-box .rev-werr'); if (m) m.textContent = e2.message || 'Please try again.'; });
    }
    else if (a === 'rev-wait' || a === 'rev-wait-leave') {
      b.disabled = true;
      rest('reviews/' + A.CI.revEvent.id + '/waitlist', { method: a === 'rev-wait' ? 'POST' : 'DELETE' }).then(function (d) { if (RS.data && RS.data.book) RS.data.book.waiting = !!d.waiting; RS.loading = false; draw(); load(); })
        .catch(function (e2) { b.disabled = false; var m = document.querySelector('#rev-box .rev-werr'); if (m) m.textContent = e2.message || 'Please try again.'; RS.loading = false; load(); });
    }
    else if (a === 'rev-rcancel') {
      if (!window.confirm(T('Review event|Reviewer cancel confirm', 'Cancel this review? The student will be told, and the time won’t be offered again.'))) return;
      var body = TOK ? { token: TOK.t } : {}; b.disabled = true;
      rest('reviews/session/' + b.getAttribute('data-sid'), { method: 'DELETE', body: body }).then(function () { RS.loading = false; RS.saved = ''; if (TOK) RS.data = null; load(); })
        .catch(function (e2) { b.disabled = false; var m = document.querySelector('#rev-box .rev-rerr'); if (m) m.textContent = e2.message || 'Please try again.'; });
    }
  });
  /* A time ticked or unticked is kept until it is saved, so a redraw (the event fetched again after a sign-up, say) never loses it. */
  document.addEventListener('change', function (e) {
    var i = e.target;
    if (!i || i.type !== 'checkbox' || !i.closest || !i.closest('#rev-box .rev-slots')) return;
    RS.ticks = RS.ticks || {};
    RS.ticks[i.value] = i.checked;
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.id === 'rev-book') {
      e.preventDefault();
      if (!RS.pick || RS.booking) return;
      keepDraft();
      RS.booking = true; RS.bookErr = ''; RS.bookFields = {}; draw();
      rest('reviews/' + A.CI.revEvent.id + '/book', { method: 'POST', body: { reviewer: RS.pick.r, slot: RS.pick.ts, areas: RS.areas, note: RS.draft.note, url: RS.draft.url, pdf: sharePdf() } })
        .then(function (d) {
          RS.booking = false; RS.pick = null; RS.draft = { note: '', url: '', pdf: null }; RS.data = RS.data || {}; RS.data.sessions = d.sessions;
          RS.loading = false; draw(); load(); // the time is gone from the list; the counts are fresh
        })
        .catch(function (er) {
          RS.booking = false; RS.bookErr = er.message || 'Please try again.'; RS.bookFields = (er.data && er.data.data && er.data.data.fields) || {};
          RS.loading = false; draw(); load();
        });
      return;
    }
    if (!f || f.id !== 'rev-form') return;
    e.preventDefault();
    var r = A.CI.revEvent, q = function (n) { var el = f.elements[n]; return el ? el.value : ''; }, ok = true;
    Array.prototype.forEach.call(f.querySelectorAll('.field.bad'), function (x) { x.classList.remove('bad'); });
    var areas = Array.prototype.map.call(f.querySelectorAll('[data-action="rev-area"][aria-pressed="true"]'), function (c) { return c.getAttribute('data-v'); });
    if (!q('name').trim()) { badField('f-name', 'Add your name.'); ok = false; }
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(q('email').trim())) { badField('f-email', 'Add an email address like name@company.com.'); ok = false; }
    if (!areas.length) { badField('f-areas', 'Choose at least one area.'); ok = false; }
    var mode = (f.querySelector('input[name=mode]:checked') || {}).value || '';
    if (r.format === 'hybrid' && !mode) { badField('f-mode', 'Choose where you’ll be.'); ok = false; }
    if (!A.ME && document.getElementById('tsf-rev') && !A.tsToken('rev')) { badField('tsf-rev', 'Complete the check that you’re not a robot.'); ok = false; }
    if (!ok) return;
    var sb = f.querySelector('[type=submit]'); sb.disabled = true;
    rest('reviews/' + r.id + '/reviewers', { method: 'POST', body: { name: q('name').trim(), email: q('email').trim(), org: q('org').trim(), title: q('title').trim(), bio: q('bio'), areas: areas, mode: mode, public: !!(f.elements.public && f.elements.public.checked), website: q('website'), turnstile: A.tsToken('rev') } })
      .then(function (d) {
        RS.form = false; RS.err = '';
        if (A.ME) { RS.data = RS.data || {}; RS.data.mine = d.mine; draw(); load(); } else { RS.done = { email: q('email').trim() }; draw(); }
      })
      .catch(function (err) {
        sb.disabled = false; A.tsReset('rev'); // an answer works once
        var fl = err.data && err.data.data && err.data.data.fields;
        if (fl && (fl.name || fl.email || fl.areas || fl.mode)) { if (fl.name) badField('f-name', fl.name); if (fl.email) badField('f-email', fl.email); if (fl.areas) badField('f-areas', fl.areas); if (fl.mode) badField('f-mode', fl.mode); }
        else if (fl && fl.turnstile) badField('tsf-rev', fl.turnstile);
        else { var m = f.querySelector('.rev-err'); if (m) m.textContent = err.message || 'Please try again.'; }
      });
  });

  /* The Session Survey: the link in a survey email opens this Review Event's page with ?survey=<session>&w=<student|reviewer>&t=<signature>.
     The questions and answers go through the survey route only; nothing about the session is in the page's HTML. */
  var SV = (function () { try { var q = new URLSearchParams(location.search), s = q.get('survey'), w = q.get('w'), t = q.get('t'); return s && t && /^\d+$/.test(s) && (w === 'student' || w === 'reviewer') ? { sid: s, w: w, t: t } : null; } catch (e) { return null; } })();
  // what's typed or chosen is kept by question (draft), so a refusal or a failed send draws the form with it (audit Q8)
  function freshSurvey() { return { data: null, bad: false, done: false, errs: {}, msg: '', busy: false, draft: {} }; }
  var SS = freshSurvey();
  /* Start afresh when the Review Event drawn is another one than last time. */
  function scope(id) {
    if (RS.id !== id) { RS = fresh(id); SS = freshSurvey(); }
  }
  function svPath() { return 'reviews/survey/' + SV.sid + '?w=' + SV.w + '&t=' + encodeURIComponent(SV.t); }
  function svQuestion(q) {
    var id = 'sv-' + esc(q.id), req = q.required ? ' <span class="muted small">' + T('Survey|Required', '(required)') + '</span>' : '', err = SS.errs[q.id] ? '<span class="err" aria-live="polite">' + esc(SS.errs[q.id]) + '</span>' : '';
    var cur = Object.prototype.hasOwnProperty.call(SS.draft, q.id) ? SS.draft[q.id] : '';
    if (q.type === 'short' || q.type === 'long') {
      return '<div class="field"><label for="' + id + '">' + esc(q.label) + req + '</label>' +
        (q.type === 'long' ? '<textarea id="' + id + '" name="' + esc(q.id) + '" rows="4" maxlength="3000">' + esc(cur) + '</textarea>' : '<input id="' + id + '" name="' + esc(q.id) + '" maxlength="300" value="' + esc(cur) + '">') + err + '</div>';
    }
    var opts = q.type === 'yesno' ? [['yes', T('Survey|Yes', 'Yes')], ['no', T('Survey|No', 'No')]] : q.type === 'rating' ? [1, 2, 3, 4, 5].map(function (n) { return [String(n), String(n)]; }) : (q.options || []).map(function (o) { return [o, o]; });
    return '<fieldset class="rev-sq"><legend>' + esc(q.label) + req + '</legend>' + (q.type === 'rating' ? '<p class="small muted" style="margin:0">' + T('Survey|Rating hint', '1 is low and 5 is high.') + '</p>' : '') +
      '<div class="rev-opts">' + opts.map(function (o) { return '<label><input type="radio" name="' + esc(q.id) + '" value="' + esc(o[0]) + '"' + (cur !== '' && cur === o[0] ? ' checked' : '') + '> ' + esc(o[1]) + '</label>'; }).join('') + '</div>' + err + '</fieldset>';
  }
  function svHtml() {
    var d = SS.data;
    if (SS.bad) return '<p class="err" role="alert">' + T('Survey|Bad link', 'This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.') + '</p>';
    if (!d) return '<p class="muted">' + T('Survey|Loading', 'Loading…') + '</p>';
    if (SS.done) return '<p class="rev-survey-done"><b>' + T('Survey|Thanks', 'Thank you. Your answers are in.') + '</b></p>';
    if (d.done) return '<p>' + T('Survey|Already', 'You’ve already sent your answers. Thank you.') + '</p>';
    return '<form class="rev-sv" novalidate><p>' + T('Survey|Intro', 'Your review with') + ' <b>' + esc(d.other) + '</b>' + (d.when ? ' · ' + esc(d.when) : '') + '</p>' +
      d.questions.map(svQuestion).join('') +
      '<p class="err" aria-live="polite">' + esc(SS.msg) + '</p><div><button class="btn hot" type="submit"' + (SS.busy ? ' disabled' : '') + '>' + T('Survey|Send', 'Send answers') + '</button></div></form>';
  }
  function svDraw() { var b = document.getElementById('rev-survey'); if (b) { b.innerHTML = svHtml(); b.setAttribute('aria-busy', SS.data || SS.bad ? 'false' : 'true'); } }
  function svLoad() {
    var st = SS;
    rest(svPath()).then(function (d) { st.data = d; if (st === SS) svDraw(); }).catch(function () { st.bad = true; if (st === SS) svDraw(); });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!SV || !f || !f.classList || !f.classList.contains('rev-sv')) return;
    e.preventDefault();
    var answers = {}, errs = {}, ok = true;
    SS.data.questions.forEach(function (q) {
      var v = '';
      if (q.type === 'short' || q.type === 'long') v = (f.elements[q.id] || {}).value || '';
      else { var c = f.querySelector('input[name="' + q.id + '"]:checked'); v = c ? c.value : ''; }
      SS.draft[q.id] = v;
      v = v.trim();
      if (v) answers[q.id] = v; else if (q.required) { errs[q.id] = T('Survey|Answer this', 'Please answer this one.'); ok = false; }
    });
    SS.errs = errs; SS.msg = ok ? '' : T('Survey|Fix', 'Answer the questions marked required, then send again.');
    if (!ok) { svDraw(); return; }
    SS.busy = true; svDraw();
    rest(svPath(), { method: 'POST', body: { answers: answers } }).then(function () { SS.done = true; SS.busy = false; svDraw(); })
      .catch(function (er) {
        SS.busy = false;
        if (er.data && er.data.code === 'cic_rev_survey_done') { SS.data.done = true; SS.data.questions = []; }
        else { SS.errs = (er.data && er.data.data && er.data.data.fields) || {}; SS.msg = er.message || 'Please try again.'; }
        svDraw();
      });
  });

  /* The booking area: the survey when its link is followed, otherwise the way to book or volunteer for who is looking and
     how it works. On the Expo's Review Event page each part is a section with its heading; on an Event's page (onEvent)
     each part is a heading and its body inside the Event's text. */
  function bookingParts(onEvent) {
    var part = function (eyebrow, heading, body) { return onEvent ? '<div class="ev-book-part"><h2>' + heading + '</h2>' + body + '</div>' : split(eyebrow, heading, body); };
    if (SV) { // a survey link: the booking area is the survey, nothing else
      setTimeout(svLoad, 0);
      return { action: part(T('Survey|Eyebrow', 'Review survey'), T('Survey|Heading', 'How did your review go?'), '<div id="rev-survey" aria-live="polite" aria-busy="true">' + svHtml() + '</div>'), steps: '' };
    }
    var role = roleOf();
    var steps = role === 'student' ? [
      T('Review event|How it works › Student 1', 'Sign in with your Illinois NetID.'),
      T('Review event|How it works › Student 2', 'Pick what you want feedback on.'),
      T('Review event|How it works › Student 3', 'Choose a reviewer and a time that suit you.'),
      T('Review event|How it works › Student 4', 'Share your portfolio: your PDF, a link, or both, with a short note.'),
      T('Review event|How it works › Student 5', 'Meet your reviewer at the time you booked, on Zoom or in person.'),
      T('Review event|How it works › Student 6', 'Afterward, tell us how it went in a short survey.')
    ] : role === 'reviewer' ? [
      T('Review event|How it works › Reviewer 1', 'Volunteer for this event and select the times you can meet students.'),
      T('Review event|How it works › Reviewer 2', 'Students book a time and tell you what feedback they want. You get an email and a calendar invite for each.'),
      T('Review event|How it works › Reviewer 3', 'The day before, you get one email listing your sessions, with each student’s note and portfolio.'),
      T('Review event|How it works › Reviewer 4', 'Meet each student at the time booked, on Zoom or in person.'),
      T('Review event|How it works › Reviewer 5', 'Afterward, add your notes for the student and answer a short survey.')
    ] : [
      T('Review event|How it works › 1', 'Reviewers choose the times they can meet.'),
      T('Review event|How it works › 2', 'Students pick a time and the kind of feedback they want.'),
      T('Review event|How it works › 3', 'Meet your reviewer at the time you booked, on Zoom or in person.'),
      T('Review event|How it works › 4', 'Afterward, tell us how it went in a short survey.')
    ];
    setTimeout(function () { draw(); load(); }, 0); // after the page is drawn: the people come from the API
    var box = '<div id="sec-book"></div><div id="rev-box" aria-live="polite">' + peopleHtml() + '</div>';
    var action = role === 'student' ? part(T('Review event|Student eyebrow', 'Book a review'), T('Review event|Student heading', 'Book your review'), '<p class="muted">' + T('Review event|Student intro', 'Pick what you want feedback on, then a reviewer and a time.') + '</p>' + box)
      : role === 'pending' ? part(T('Review event|Pending eyebrow', 'Your account'), T('Review event|Pending heading', 'Waiting for approval'), box)
      : role === 'inactive' ? part(T('Review event|Pending eyebrow', 'Your account'), T('Review event|Inactive heading', 'Account not active'), box)
      : role === 'visitor' ? part(T('Review event|Visitor eyebrow', 'Take part'), T('Review event|Visitor heading', 'Book a review or volunteer'), box)
      : part(T('Review event|Reviewers eyebrow', 'Reviewers'), T('Review event|Reviewers heading, big', 'Review portfolios'), '<p class="muted">' + T('Review event|Reviewers intro', 'Faculty, designers, partners and alumni give students one-on-one feedback on their portfolios.') + '</p>' + box);
    return { action: action, steps: part(T('Review event|How it works eyebrow', 'How it works'), T('Review event|How it works heading', 'How it works'), '<ol class="is-style-steps ci-steps-live"><li class="ci-steps-line" aria-hidden="true"><span></span></li>' + steps.map(function (x) { return '<li>' + x + '</li>'; }).join('') + '</ol>') };
  }
  /* A personal link (a Reviewer's ?r=&t=, a survey link) that arrives at an Event's page whose Review Event is not open
     (Cancelled, or no longer the Event's): say so rather than show nothing. */
  function goneHtml() {
    return '<div class="rev-mine rev-gone" role="status"><p><b>' + T('Review event|Not available', 'This portfolio review isn’t available.') + '</b></p><p class="small">' + T('Review event|Not available, detail', 'It may have been canceled. If you think this is a mistake, contact Industry Relations.') + '</p></div>';
  }

  SECTION('reviews.event', 'Review Event', function () {
    var r = A.CI.revEvent;
    if (!r) return '';
    scope(r.id);
    var w = r.windows || {};
    var fmt = r.format === 'virtual' ? T('Review event|Format, virtual', 'On Zoom') : r.format === 'hybrid' ? T('Review event|Format, hybrid', 'In person and on Zoom') : T('Review event|Format, in person', 'In person');
    var d = new Date(r.date + 'T12:00:00');
    var when = d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' }) + ' · ' + esc(r.time);
    var open;
    if (Date.now() / 1000 < (w.book_open || 0)) open = T('Review event|Booking opens', 'Booking opens') + ' ' + esc(day(w.book_open));
    else open = r.open + ' ' + (r.open === 1 ? T('Review event|Time open', 'time open') : T('Review event|Times open', 'times open'));
    var head = '<section class="wrap phead"><div class="crumbs"><a href="#home">' + T('Review event|Crumb, home', 'Home') + '</a><span aria-hidden="true">/</span><a href="#reviews">' + T('Review event|Crumb, reviews', 'Portfolio reviews') + '</a><span aria-hidden="true">/</span><span>' + esc(r.title) + '</span></div>' +
      '<p class="eyebrow">' + T('Review event|Eyebrow', 'Portfolio review') + '</p><h1><span class="ovf"><span>' + esc(r.title) + '</span></span></h1>' +
      '<p class="lede">' + esc(when) + '</p>' +
      '<p class="small"><b class="rev-format">' + fmt + '</b>' + (r.loc ? ' · ' + esc(r.loc) : '') + '</p>' +
      '<p class="small"><b class="rev-open">' + open + '</b></p></section>';
    var p = bookingParts(false);
    if (SV) return head + p.action;
    var desc = (r.desc || '').split(/\n+/).filter(function (x) { return x.trim(); }).map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('');
    return head + p.action +
      (desc ? split(T('Review event|About eyebrow', 'About'), T('Review event|About heading', 'About this review'), '<div class="lead-p">' + desc + '</div>') : '') + p.steps;
  }, {
    extra: true,
    /* An Event's page: the booking area of the Review Event its mount names (b.rev), when that is the one this page has. */
    core: function (b) {
      var r = A.CI.revEvent;
      if (!b.rev || !r || r.id !== b.rev) return TOK || SV ? goneHtml() : '';
      scope(r.id);
      var p = bookingParts(true);
      return '<div class="rev-on-event">' + p.action + p.steps + '</div>';
    }
  });
});
