/*! Careers & Industry: a Review Event's own page (under Portfolio Reviews). */
/* Loaded with the Portfolio Reviews page (inc/setup.php, ci_section_files()). Drawn instead of that page's list sections
   when the address is a Review Event's (CI.rev); its details are CI.revEvent. Everything from the calendar is shown as text. */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, esc = A.esc, split = A.split;

  var TZ = 'America/Chicago';
  function day(ts) { return new Date(ts * 1000).toLocaleDateString('en-US', { timeZone: TZ, weekday: 'long', month: 'long', day: 'numeric' }); }

  /* Reviewers. The public details come with the page (CI.revEvent); the people come from the API for signed-in viewers only,
     so no one's name is ever in HTML that could be cached. Everything that came from a person is drawn as text. */
  var RS = { data: null, form: false, done: null, loading: false, err: '', saved: '', bad: false };
  /* A Reviewer without an account manages their sign-up with the link in their email (?r=<id>&t=<token>). The token stays in the
     address and in each call: it is never in the page's HTML. */
  var TOK = (function () { try { var q = new URLSearchParams(location.search), r = q.get('r'), t = q.get('t'); return r && t && /^\d+$/.test(r) ? { r: r, t: t } : null; } catch (e) { return null; } })();
  function mineBase() { var m = (RS.data || {}).mine; return m && m.id ? 'reviews/reviewer/' + m.id : ''; }
  function rest(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, CI = A.CI;
    if (opts.body) h['Content-Type'] = 'application/json';
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(CI.rest + path, { method: opts.method || 'GET', headers: h, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store', credentials: 'same-origin' })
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
    var h = '<div class="rev-avail"><h3>' + T('Review event|Availability heading', 'Your availability') + '</h3><p class="small">' + T('Review event|Availability hint', 'Tick the times you can meet students. Each time is one short session.') + '</p>' +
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
  function peopleHtml() {
    var r = A.CI.revEvent, me = A.ME, d = RS.data || {}, h = '';
    if (!r) return '';
    if (r.areas && r.areas.length) h += '<p class="rev-areas"><b>' + T('Review event|Areas label', 'Feedback offered in') + '</b> ' + chips(r.areas) + '</p>';
    var mine = d.mine;
    if (RS.bad) h += '<div class="rev-mine"><p class="rev-err">' + T("Review event|Link doesn't work", "This link doesn't work.") + '</p><p class="small">' + T('Review event|Link, what now', 'Open the link from your latest email from us again. If it still fails, write to Industry Relations.') + '</p></div>';
    else if (mine && (mine.status === 'approved' || mine.status === 'pending')) {
      h += '<div class="rev-mine"><p><b>' + (mine.status === 'approved' ? T("Review event|Reviewer, you're in", "You're reviewing at this event.") : T('Review event|Reviewer, waiting', 'Thanks for signing up. Staff will look at it and email you.')) + '</b></p>' +
        '<p class="small">' + esc(mine.name) + (mine.title || mine.org ? ' · ' + esc([mine.title, mine.org].filter(Boolean).join(', ')) : '') + '</p><p>' + chips(mine.areas || []) + '</p>' + availHtml(mine) + '</div>';
    } else if (mine) {
      h += '<div class="rev-mine"><p class="small">' + T('Review event|Reviewer, not active', 'Your sign-up for this event isn’t active. Write to Industry Relations if that’s a surprise.') + '</p></div>';
    }
    if (RS.done) h += '<div class="rev-thanks"><p><b>' + T("Review event|Reviewer, thanks", "Thanks: we'll email you once staff have looked at your sign-up.") + '</b></p><p class="small">' + esc(RS.done.email) + '</p>' + (A.ACCT && A.ACCT.join ? '<p class="small rev-join">' + T('Review event|Reviewer, create account', 'Want to manage your sign-up and see who else is reviewing?') + ' <a href="' + esc(A.ACCT.join) + '">' + T('Review event|Reviewer, create account link', 'Create an account') + '</a></p>' : '') + '</div>';
    var open = signupOpen(r);
    if (!mine && !RS.done && !RS.bad && !TOK && !(me && me.kind === 'student')) {
      if (!open) h += '<p class="small rev-closed">' + T('Review event|Reviewer, closed', 'Reviewer sign-up for this event has closed.') + '</p>';
      else if (!RS.form) h += '<button class="btn hot rev-volunteer" type="button" data-action="rev-volunteer">' + T('Review event|Volunteer button', 'Volunteer to review') + ' ' + A.ARR + '</button>';
      else h += formHtml(r, me);
    }
    if (me && d.reviewers) {
      h += '<div class="rev-reviewers"><h3>' + T('Review event|Reviewers heading', 'Who’s reviewing') + '</h3>';
      if (!d.reviewers.length) h += '<p class="muted">' + T('Review event|No reviewers yet', 'No one has signed up yet.') + '</p>';
      else h += '<ul class="rev-cards">' + d.reviewers.map(function (p) {
        return '<li class="rev-card"><b>' + esc(p.name) + '</b>' + (p.title || p.org ? '<span class="small">' + esc([p.title, p.org].filter(Boolean).join(', ')) + '</span>' : '') +
          (p.bio ? '<p>' + esc(p.bio) + '</p>' : '') + '<p>' + chips(p.areas || []) + '</p><span class="small rev-n">' + timesText(p.open || 0) + '</span> <span class="small">' + (p.mode === 'zoom' ? T('Review event|Mode, Zoom', 'On Zoom') : T('Review event|Mode, in the room', 'In the room')) + '</span></li>';
      }).join('') + '</ul>';
      h += '</div>';
    }
    return h;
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
  function draw() { var box = document.getElementById('rev-box'); if (box) { box.innerHTML = peopleHtml(); A.tsMount(box); } }
  function load() {
    var r = A.CI.revEvent;
    if (!r || RS.loading || A.CI.editor) return;
    if (!A.ME && !TOK) return;
    RS.loading = true;
    var jobs = [];
    if (A.ME) jobs.push(rest('reviews/' + encodeURIComponent(r.slug)).then(function (d) { RS.data = d; }).catch(function () {}));
    if (TOK) jobs.push(rest('reviews/reviewer/' + TOK.r + '?t=' + encodeURIComponent(TOK.t)).then(function (d) {
      if (!d.mine || d.mine.event !== r.id) throw new Error('wrong event'); // a link for another date
      RS.data = RS.data || {}; RS.data.mine = d.mine;
    }).catch(function () { RS.bad = true; }));
    Promise.all(jobs).then(function () { RS.loading = false; draw(); });
  }
  /* Save the ticked times (and, with copy, offer the same times on the series' other dates). */
  function saveTimes(copy, btn) {
    var base = mineBase(), box = document.getElementById('rev-box');
    if (!base || !box) return;
    var slots = Array.prototype.map.call(box.querySelectorAll('.rev-slots input:checked'), function (i) { return +i.value; });
    var body = { slots: slots }; if (TOK) body.token = TOK.t;
    var err = box.querySelector('.rev-err'); if (err) err.textContent = '';
    btn.disabled = true;
    var done = function (d, added) { RS.data.mine = d.mine; RS.saved = copy ? (added ? T('Review event|Saved and copied', 'Saved. You’re also signed up for') + ' ' + added + ' ' + (added === 1 ? T('Review event|Other date', 'other date.') : T('Review event|Other dates', 'other dates.')) : T('Review event|Saved, nothing to copy', 'Saved. There are no other dates to copy to.')) : T('Review event|Saved', 'Saved.'); draw(); };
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
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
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

  SECTION('reviews.event', 'Review Event', function () {
    var r = A.CI.revEvent;
    if (!r) return '';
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
    var desc = (r.desc || '').split(/\n+/).filter(function (p) { return p.trim(); }).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('');
    var steps = [
      T('Review event|How it works › 1', 'Reviewers choose the times they can meet.'),
      T('Review event|How it works › 2', 'Students pick a time and the kind of feedback they want.'),
      T('Review event|How it works › 3', 'Meet your reviewer at the time you booked, on Zoom or in person.'),
      T('Review event|How it works › 4', 'Afterward, tell us how it went in a short survey.')
    ];
    setTimeout(function () { draw(); load(); }, 0); // after the page is drawn: the people come from the API
    var people = split(T('Review event|Reviewers eyebrow', 'Reviewers'), T('Review event|Reviewers heading, big', 'Review <i>portfolios</i>'), '<p class="muted">' + T('Review event|Reviewers intro', 'Designers, partners and alumni give students feedback on their portfolios.') + '</p><div id="rev-box" aria-live="polite">' + peopleHtml() + '</div>');
    return head +
      (desc ? split(T('Review event|About eyebrow', 'About'), T('Review event|About heading', 'About this <i>review</i>'), '<div class="lead-p">' + desc + '</div>') : '') +
      split(T('Review event|How it works eyebrow', 'How it works'), T('Review event|How it works heading', 'How it <i>works</i>'), '<ol class="steps">' + steps.map(function (s) { return '<li>' + s + '</li>'; }).join('') + '</ol>') + people;
  }, { extra: true });
});
