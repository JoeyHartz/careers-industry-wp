/*! Careers & Industry theme: Sign In and Your Account pages. Data comes from the Core plugin's REST API (ci/v1/me…). */
(function () {
  'use strict';
  var view = document.getElementById('view');
  if (!view) return;
  var page = view.getAttribute('data-view');
  if (page !== 'account' && page !== 'signin') return;

  var CI = window.CI || {}, ACCT = CI.acct || {}, REST = CI.rest || '', ROUTES = CI.routes || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ARR = '<span class="arr" aria-hidden="true">→</span>';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, body;
    if (opts.form) body = opts.form; else if (opts.body) { h['Content-Type'] = 'application/json'; body = JSON.stringify(opts.body); }
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(REST + path, { method: opts.method || (body ? 'POST' : 'GET'), headers: h, body: body, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { var e = new Error(d.message || ('Something went wrong (' + r.status + ').')); e.data = d.data || {}; e.status = r.status; throw e; } return d; }); });
  }
  var toastT;
  function toast(html) { var t = $('#toast'); if (!t) return; t.innerHTML = html; t.classList.add('show'); clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove('show'); }, 3200); }
  function isoDay(d) { d = d || new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function fmtDate(s) { if (!s) return ''; var d = typeof s === 'number' ? new Date(s * 1000) : new Date(String(s).slice(0, 10) + 'T12:00:00'); return isNaN(d) ? '' : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: d.getFullYear() === new Date().getFullYear() ? undefined : 'numeric' }); }
  function size(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  function initials(name) { var p = String(name || '?').trim().split(/\s+/); return ((p[0] || '?').charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase(); }
  function phead(eyebrow, title, lede, extra) {
    return '<section class="wrap phead"' + (extra ? ' style="padding-bottom:0;border-bottom:0"' : '') + '><div class="crumbs"><a href="' + esc(CI.home || '/') + '">Home</a><span aria-hidden="true">/</span><span>' + esc(title) + '</span></div>' +
      '<p class="eyebrow">' + esc(eyebrow) + '</p><h1><span class="ovf"><span>' + esc(title) + '</span></span></h1>' + (lede ? '<p class="lede">' + esc(lede) + '</p>' : '') + (extra || '') + '</section>';
  }
  function field(id, label, o) {
    o = o || {};
    var req = o.req ? ' *' : '', hint = o.hint ? ' <span class="hint">' + esc(o.hint) + '</span>' : '', v = o.value == null ? '' : o.value, ctl;
    if (o.options) ctl = '<select id="f-' + id + '" name="' + id + '">' + (o.blank ? '<option value="">' + esc(o.blank) + '</option>' : '') + o.options.map(function (x) { var k = Array.isArray(x) ? x[0] : x, l = Array.isArray(x) ? x[1] : x; return '<option value="' + esc(k) + '"' + (String(k) === String(v) ? ' selected' : '') + '>' + esc(l) + '</option>'; }).join('') + '</select>';
    else if (o.rows) ctl = '<textarea id="f-' + id + '" name="' + id + '" rows="' + o.rows + '"' + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + ' style="min-height:' + (o.rows * 26 + 26) + 'px">' + esc(v) + '</textarea>';
    else ctl = '<input id="f-' + id + '" name="' + id + '" type="' + (o.type || 'text') + '" value="' + esc(v) + '"' + (o.ac ? ' autocomplete="' + o.ac + '"' : '') + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + (o.ro ? ' readonly' : '') + (o.extra || '') + '>';
    return '<div class="field" id="ff-' + id + '"' + (o.hidden ? ' hidden' : '') + '><label for="f-' + id + '">' + esc(label) + req + hint + '</label>' + ctl + '<span class="err" aria-live="polite"></span></div>';
  }
  function val(id) { var el = $('#f-' + id); return el ? String(el.value || '').trim() : ''; }
  function clearBad(form) { $$('.field.bad', form).forEach(function (f) { f.classList.remove('bad'); $('.err', f).textContent = ''; }); $$('.ac-err', form).forEach(function (e) { e.textContent = ''; }); }
  function showBad(form, fields) {
    var first = null;
    Object.keys(fields || {}).forEach(function (k) {
      var f = $('#ff-' + k, form);
      if (f) { f.classList.add('bad'); $('.err', f).textContent = fields[k]; first = first || $('input,select,textarea', f); }
      else { var e = $('[data-err="' + k + '"]', form); if (e) { e.textContent = fields[k]; first = first || $('input', e.parentNode); } }
    });
    if (first) first.focus();
  }
  function busy(btn, on, text) { if (!btn) return; if (on) { btn.dataset.label = btn.innerHTML; btn.disabled = true; if (text) btn.textContent = text; } else { btn.disabled = false; if (btn.dataset.label) btn.innerHTML = btn.dataset.label; } }
  function years(from, to) { var out = []; for (var y = from; y <= to; y++) out.push([y, String(y)]); return out; }
  var MAJORS = ACCT.majors || { gd: 'Graphic Design', id: 'Industrial Design', other: 'Other' };
  var MAJOR_OPTS = Object.keys(MAJORS).map(function (k) { return [k, MAJORS[k]]; });
  var THIS_YEAR = ACCT.year || new Date().getFullYear();
  var STAGES = [['saved', 'Saved'], ['applied', 'Applied'], ['interview', 'Interviewing'], ['offer', 'Offer'], ['closed', 'Closed']];

  /* ================= SIGN IN ================= */
  function signinTo() {
    var to = null; try { to = new URLSearchParams(location.search).get('to'); } catch (e) {}
    if (to) { try { var u = new URL(to, location.href); if (u.origin === location.origin) return u.href; } catch (e) {} }
    return ACCT.account || '';
  }
  function netidUrl(to) {
    var base = ACCT.netid || '';
    if (!to || !base) return base;
    try { var u = new URL(base, location.href); u.searchParams.set('redirect_to', to); return u.href; } catch (e) { return base; }
  }
  function renderSignin() {
    var me = CI.me;
    var head = phead('Accounts', 'Sign in', 'Students and faculty sign in with their Illinois NetID. Accounts for alumni and partners are coming soon.');
    if (me) {
      view.innerHTML = head + '<div class="wrap done"><h2>Signed in, <i>' + esc(me.first || me.name) + '.</i></h2><div style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn solid" href="' + esc(signinTo()) + '">Continue ' + ARR + '</a><a class="btn" href="' + esc(ACCT.logout) + '">Sign out</a></div></div>';
      return;
    }
    var to = signinTo();
    view.innerHTML = head + '<div class="wrap ac-wrap">' +
      (!ACCT.shib ? '<div class="ac-note"><span aria-hidden="true">⚑</span><span><b>Illinois Login isn’t set up yet.</b> An Administrator needs to install the Shibboleth plugin.</span></div>' : '') +
      '<div class="ac-cards">' +
      '<div class="ac-card dark"><span class="eyebrow">Students &amp; faculty</span><h2>Illinois <i>NetID</i></h2><p class="muted">Industrial Design and Graphic Design students, and faculty. You’ll sign in on the university’s Illinois Login page, then come back here.</p>' +
      '<a class="btn hot big" href="' + esc(netidUrl(to)) + '" style="align-self:stretch;min-height:64px">Sign in with Illinois NetID ' + ARR + '</a>' +
      '<p class="small">New here? Signing in creates your account. Tell us your role, and Industry Relations approves it, usually within two business days.</p></div>' +
      '<div class="ac-card"><span class="eyebrow">Alumni &amp; partners</span><h2>Coming <i>soon</i></h2><p class="muted">Accounts for alumni, employers and community partners open soon. Until then, Industry Relations is happy to help directly.</p>' +
      '<a class="btn" href="' + esc(ROUTES.contact || '#') + '">Start an inquiry ' + ARR + '</a></div>' +
      '</div>' +
      '<p class="small muted" style="margin:28px 0 0">By signing in you agree to the <a class="link" href="' + esc(ACCT.privacy) + '">privacy notice</a> and <a class="link" href="' + esc(ACCT.terms) + '">terms of use</a>. Site administrators and test accounts: <a class="link" href="' + esc(ACCT.local) + '">sign in with a site account</a>.</p></div>';
  }

  /* ================= ACCOUNT ================= */
  var D = null, JOBS = null, TAB = 'overview';
  function tabsFor(k) {
    if (k === 'student') return [['overview', 'Overview'], ['profile', 'Profile'], ['saved', 'Saved jobs'], ['apps', 'Applications'], ['events', 'Events'], ['advising', 'Advising & inquiries']];
    if (k === 'admin') return [['overview', 'Overview'], ['saved', 'Saved jobs'], ['apps', 'Applications'], ['events', 'Events'], ['advising', 'Advising & inquiries']];
    return [['overview', 'Overview'], ['events', 'Events'], ['advising', 'Inquiries']];
  }
  var FOCUS_APP = '';
  function tabFromHash() { var h = (location.hash || '').slice(1); if (h.indexOf('app-') === 0) { FOCUS_APP = h.slice(4); return 'apps'; } return h || 'overview'; }

  function loadAccount() {
    if (!CI.me) { location.replace(ACCT.signin + (ACCT.signin && ACCT.signin.indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(location.href)); return; }
    view.innerHTML = phead('Your account', 'Your account', '') + '<div class="wrap ac-load"><p>Loading your account…</p></div>';
    api('me').then(function (d) { D = d; D.saved = (D.saved || []).filter(Boolean); renderAccount(); }).catch(function (e) {
      view.innerHTML = phead('Your account', 'Your account', '') + '<div class="wrap ac-wrap"><div class="ac-banner" role="alert"><div><b>Your account didn’t load.</b><span>' + esc(e.message) + '</span></div><button class="btn" type="button" data-ac="reload">Try again</button></div></div>';
    });
  }

  function renderAccount() {
    var u = D.user;
    if (u.kind === 'pending' && (!u.onboarded || EDIT_SETUP)) return renderSetup();
    if (u.kind === 'pending') return renderWaiting();
    if (u.needsAgreement) return renderAgree();
    var tabs = tabsFor(u.kind);
    TAB = tabFromHash();
    if (!tabs.some(function (t) { return t[0] === TAB; })) TAB = 'overview';
    var sub = u.kind === 'student' ? [u.majorLabel, u.gradYear ? 'Class of ' + u.gradYear : ''].filter(Boolean).join(' · ') : u.kind === 'faculty' ? 'Faculty' : 'Administrator';
    var hero = '<div class="ac-hero" style="margin-top:4px"><div class="who"><span class="ac-av lg" aria-hidden="true">' + esc(initials(u.name)) + '</span><div><b style="display:block">' + esc(u.name) + '</b><span class="small muted">' + esc(sub) + ' · ' + esc(u.netid || u.email) + '</span><a class="link small" href="' + esc(ACCT.logout) + '">Sign out</a></div></div>' +
      (u.kind === 'admin' ? '<a class="btn solid" href="' + esc(ACCT.admin) + '">Review accounts ' + ARR + '</a>' : '') + '</div>';
    view.innerHTML = phead(u.kind === 'admin' ? 'Industry Relations' : u.kind === 'faculty' ? 'Faculty account' : 'Student account', 'Hi, ' + (u.first || u.name) + '.', '', hero +
      '<nav class="ac-tabs" aria-label="Account sections">' + tabs.map(function (t) { return '<a href="#' + t[0] + '"' + (t[0] === TAB ? ' aria-current="true"' : '') + '>' + esc(t[1]) + tabCount(t[0]) + '</a>'; }).join('') + '</nav>') +
      '<div class="wrap"><div class="ac-body" id="ac-body"></div></div>';
    renderTab();
  }
  function tabCount(t) {
    var n = 0;
    if (t === 'saved') n = JOBS_LOADED && JOBS && JOBS.length ? D.saved.filter(jobByKey).length : D.saved.length;
    if (t === 'apps') n = D.apps.filter(function (a) { return a.stage !== 'closed'; }).length;
    if (t === 'events') n = D.signups.filter(function (s) { return !s.past; }).length;
    return n ? ' <span class="ac-n">' + n + '</span>' : '';
  }
  function refreshTabs() { var nav = $('.ac-tabs'); if (!nav) return; $$('a', nav).forEach(function (a) { var t = a.getAttribute('href').slice(1); a.setAttribute('aria-current', String(t === TAB)); var lbl = a.textContent.replace(/\s*\d+$/, ''); a.innerHTML = esc(lbl) + tabCount(t); }); var on = $('[aria-current=true]', nav); if (on && nav.scrollWidth > nav.clientWidth) nav.scrollLeft = on.offsetLeft - (nav.clientWidth - on.offsetWidth) / 2; }
  function renderTab() {
    var body = $('#ac-body'); if (!body) return;
    var u = D.user, html = '';
    if (u.seniorBanner && !D.profile.personal_email && TAB !== 'profile') html += '<div class="ac-banner"><div><b>Add a personal email to keep your account.</b><span>Your NetID stops working about a year after you graduate. With a personal email, your account becomes an Alumni account in June.</span></div><a class="btn" href="#profile">Add it now</a></div>';
    if (TAB === 'profile') html += profileTab();
    else if (TAB === 'saved') html += savedTab();
    else if (TAB === 'apps') html += appsTab();
    else if (TAB === 'events') html += eventsTab();
    else if (TAB === 'advising') html += advisingTab();
    else html += overviewTab();
    body.innerHTML = html;
    refreshTabs();
    if (TAB === 'apps' && FOCUS_APP) { var it = document.getElementById('app-' + FOCUS_APP); FOCUS_APP = ''; if (it) { it.classList.add('ac-flash'); it.scrollIntoView({ block: 'center', behavior: RM ? 'auto' : 'smooth' }); var sel = $('select', it); if (sel) sel.focus({ preventScroll: true }); } }
    if ((TAB === 'saved' || TAB === 'apps' || TAB === 'overview') && JOBS === null) loadJobs();
  }
  // Coming back to this tab after booking or signing up elsewhere: refresh quietly (not while a form is open).
  var LOADED_AT = Date.now();
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState !== 'visible' || page !== 'account' || !D || Date.now() - LOADED_AT < 20000 || MOVE.id || FU_OPEN || $('#ac-modal')) return;
    if (document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
    LOADED_AT = Date.now();
    api('me').then(function (d) { d.saved = (d.saved || []).filter(Boolean); D = d; if (D.user.kind !== 'pending' && !D.user.needsAgreement && $('#ac-body')) renderTab(); else renderAccount(); }).catch(function () {});
  });
  window.addEventListener('hashchange', function () {
    if (page !== 'account' || !D || D.user.kind === 'pending' || D.user.needsAgreement) return;
    TAB = tabFromHash(); renderTab();
    var nav = $('.ac-tabs'); if (nav && nav.getBoundingClientRect().top < 0) window.scrollTo({ top: nav.getBoundingClientRect().top + scrollY - 80, behavior: RM ? 'auto' : 'smooth' });
  });

  /* ---- first sign-in: role, major, graduation year, agreement ---- */
  var EDIT_SETUP = false;
  function renderSetup() {
    var u = D.user, r = u.requestedRole || '';
    view.innerHTML = phead('Welcome', 'Set up your account', 'Tell us who you are. Industry Relations reviews each new account, usually within two business days.') +
      '<div class="wrap ac-wrap"><form class="ac-form" id="ac-setup" novalidate>' +
      '<fieldset class="ac-grp" id="ff-role"><legend>I’m a… *</legend><div class="ac-roles">' +
      '<label class="ac-role"><input type="radio" name="role" value="student"' + (r === 'student' ? ' checked' : '') + '><span class="eyebrow">Illinois student</span><b>Student</b><span class="muted">Save and track jobs, keep a profile, and sign up for events and advising.</span></label>' +
      '<label class="ac-role"><input type="radio" name="role" value="faculty"' + (r === 'faculty' ? ' checked' : '') + '><span class="eyebrow">School of Art &amp; Design</span><b>Faculty</b><span class="muted">Sign up for events. Job and event submissions and invitations come next.</span></label>' +
      '</div><span class="err" aria-live="polite"></span></fieldset>' +
      '<div id="ac-stu"' + (r === 'student' ? '' : ' hidden') + ' style="display:flex;flex-direction:column;gap:20px">' +
      '<div class="form-grid">' + field('major', 'Major', { req: 1, options: MAJOR_OPTS, blank: 'Choose your major', value: u.major }) + field('gradYear', 'Expected graduation year', { req: 1, options: years(THIS_YEAR - 1, THIS_YEAR + 7), blank: 'Choose a year', value: u.gradYear || '' }) + '</div>' +
      field('majorOther', 'Your major', { req: 1, value: u.majorOther, hidden: u.major !== 'other', ph: 'e.g. Studio Art' }) + '</div>' +
      (u.needsAgreement ? '<div><label class="ac-check"><input type="checkbox" id="f-agree"><span>I agree to the <a class="link" href="' + esc(D.privacy) + '" target="_blank" rel="noopener">privacy notice</a> and <a class="link" href="' + esc(D.terms) + '" target="_blank" rel="noopener">terms of use</a>. *</span></label><span class="ac-err" data-err="agree" aria-live="polite"></span></div>' : '') +
      '<dl class="ac-dl"><dt>Name</dt><dd>' + esc(u.name) + '</dd><dt>NetID</dt><dd>' + esc(u.netid) + '</dd><dt>Email</dt><dd>' + esc(u.email) + '</dd></dl>' +
      '<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center"><button class="btn hot big" type="submit" style="min-height:60px">' + (u.onboarded ? 'Save changes' : 'Send for approval') + ' ' + ARR + '</button>' + (u.onboarded ? '<button class="btn" type="button" data-ac="cancel-edit">Cancel</button>' : '') + '<a class="link small" href="' + esc(ACCT.logout) + '">Sign out</a></div>' +
      '</form></div>';
  }
  function renderWaiting() {
    var u = D.user, declined = u.status === 'declined';
    var chose = u.requestedRole === 'student' ? 'Student · ' + [u.majorLabel, u.gradYear ? 'Class of ' + u.gradYear : ''].filter(Boolean).join(' · ') : 'Faculty';
    view.innerHTML = phead('Your account', declined ? 'Not approved' : 'Thanks, ' + (u.first || u.name) + '.', declined ? 'Industry Relations wasn’t able to approve this account.' : 'Your account is waiting for approval from Industry Relations, usually within two business days. We’ll email ' + u.email + ' when it’s ready.') +
      '<div class="wrap ac-wrap">' +
      (declined ? '<div class="ac-banner"><div><b>About your request</b><span>' + esc(u.note || 'If you think this is a mistake, contact Industry Relations.') + '</span></div><a class="btn" href="' + esc(ROUTES.contact || '#') + '">Contact us</a></div>' : '') +
      '<div class="ac-two"><section class="ac-sec"><h2>What you <i>told us</i></h2><dl class="ac-dl"><dt>Role</dt><dd>' + esc(chose) + '</dd><dt>Name</dt><dd>' + esc(u.name) + '</dd><dt>NetID</dt><dd>' + esc(u.netid) + '</dd></dl>' +
      (!declined ? '<p style="margin:18px 0 0"><button class="btn" type="button" data-ac="edit-setup">Change my answers</button></p>' : '') + '</section>' +
      '<section class="ac-sec"><h2>While you <i>wait</i></h2><ul class="ac-steps"><li><span><span class="ac-dot">1</span>Browse open roles</span><a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Jobs</a></li><li><span><span class="ac-dot">2</span>Work through the resume guide</span><a class="btn" href="' + esc(ROUTES.resume || '#') + '">Resume</a></li><li><span><span class="ac-dot">3</span>See what’s coming up</span><a class="btn" href="' + esc(ROUTES.events || '#') + '">Events</a></li></ul></section></div>' +
      '<p class="small muted"><a class="link" href="' + esc(ACCT.logout) + '">Sign out</a></p></div>';
  }
  function renderAgree() {
    view.innerHTML = phead('Your account', 'Our privacy notice and terms changed', 'Please read and agree to continue using your account.') +
      '<div class="wrap ac-wrap"><form class="ac-form" id="ac-agree" novalidate><p><a class="link" href="' + esc(D.privacy) + '" target="_blank" rel="noopener">Read the privacy notice ↗</a> · <a class="link" href="' + esc(D.terms) + '" target="_blank" rel="noopener">Read the terms of use ↗</a></p>' +
      '<div><label class="ac-check"><input type="checkbox" id="f-agree"><span>I agree to the privacy notice and terms of use.</span></label><span class="ac-err" data-err="agree" aria-live="polite"></span></div>' +
      '<button class="btn hot" type="submit">Continue ' + ARR + '</button></form></div>';
  }

  /* ---- jobs (for saved roles and suggestions) ---- */
  var PROG_KEY = { 'Industrial Design': 'ID', 'Graphic Design': 'GD', 'UI/UX & Digital Product': 'UX', 'ID + GD': 'Both' };
  var TAGL = { ID: 'ID', GD: 'GD', UX: 'UI/UX', Both: 'ID+GD' };
  function loadJobs() {
    JOBS = [];
    api('jobs').then(function (list) {
      var today = new Date(); today.setHours(0, 0, 0, 0);
      JOBS = (Array.isArray(list) ? list : []).map(function (p) {
        var d = p.apply_by ? new Date(String(p.apply_by).slice(0, 10) + 'T00:00:00') : null, f = p.found ? new Date(String(p.found).slice(0, 10) + 'T00:00:00') : null;
        return { key: [p.link || '', p.title || '', p.company || '', p.location || ''].join('|'), title: p.title || '', company: p.company || '', location: p.location || '', program: p.program || 'ID + GD', type: p.type || 'Position', link: p.link || '', applyBy: d && !isNaN(d) ? d : null, found: f && !isNaN(f) ? f : null };
      }).filter(function (j) { return !(j.applyBy && j.applyBy < today); });
      JOBS_LOADED = true;
      if (TAB === 'saved' || TAB === 'apps' || TAB === 'overview') renderTab();
    }).catch(function () { JOBS_LOADED = true; if (D && (TAB === 'saved' || TAB === 'overview')) renderTab(); });
  }
  function jobByKey(k) { return (JOBS || []).filter(function (j) { return j.key === k; })[0] || null; }
  function tag(j) { var d = PROG_KEY[j.program] || 'Both'; return '<span class="tag t-' + d + '">' + TAGL[d] + '</span>'; }

  /* ---- tabs ---- */
  function sec(h2, intro, inner) { return '<section class="ac-sec"><h2>' + h2 + '</h2>' + (intro ? '<p class="muted">' + intro + '</p>' : '') + inner + '</section>'; }
  function empty(t, d, btn) { return '<div class="ac-empty"><b>' + t + '</b>' + (d ? '<p style="margin:0">' + d + '</p>' : '') + (btn ? '<div style="margin-top:12px">' + btn + '</div>' : '') + '</div>'; }
  function stat(v, label, sub, href) { return '<a class="ac-stat" href="' + href + '"><span class="v tabnum">' + v + '</span><b>' + esc(label) + '</b>' + (sub ? '<span class="small">' + esc(sub) + '</span>' : '') + '</a>'; }

  function overviewTab() {
    var u = D.user, k = u.kind;
    var up = D.signups.filter(function (s) { return !s.past; });
    var adv = D.advising.filter(function (a) { return a.start * 1000 > Date.now() && (a.status === 'pending' || a.status === 'confirmed'); });
    if (k === 'faculty') {
      return '<div class="ac-stats">' + stat(up.length, 'Event sign-ups', '', '#events') + stat(D.inquiries.length, 'Inquiries', '', '#advising') + '</div>' +
        sec('Coming <i>next</i>', 'Faculty tools for submitting jobs and events, inviting partners and seeing shared student profiles arrive in the next update.', '<p style="margin:0"><a class="btn" href="' + esc(ROUTES.events || '#') + '">Browse events ' + ARR + '</a></p>');
    }
    var p = D.profile, files = D.files || {};
    var active = D.apps.filter(function (a) { return a.stage !== 'closed'; }), ints = D.apps.filter(function (a) { return a.stage === 'interview'; }).length;
    var steps = k === 'admin' ? [] : [
      [!!(p.about || p.experience) && !!files.resume, 'Set up your profile and upload a resume', '<a class="btn" href="#profile">Profile</a>'],
      [D.share.items.length > 0, 'Choose what to share with partners', '<a class="btn" href="#profile">Sharing</a>'],
      [D.saved.length >= 3, 'Save three roles you’d apply to', '<a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Browse roles</a>'],
      [D.apps.some(function (a) { return a.stage !== 'saved'; }), 'Track your first application', '<a class="btn" href="#apps">Add one</a>'],
      [D.advising.length > 0, 'Book career advising or a portfolio review', '<a class="btn" href="' + esc(ROUTES.advising || '#') + '">Book a time</a>'],
      [up.length > 0, 'Sign up for an event', '<a class="btn" href="' + esc(ROUTES.events || '#') + '">Events</a>']
    ];
    if (u.senior) steps.unshift([!!p.personal_email, 'Add a personal email before you graduate', '<a class="btn" href="#profile">Add it</a>']);
    var done = steps.filter(function (s) { return s[0]; }).length;
    var progs = u.major === 'id' ? ['Industrial Design', 'ID + GD'] : u.major === 'gd' ? ['Graphic Design', 'ID + GD', 'UI/UX & Digital Product'] : null;
    var rec = (JOBS || []).filter(function (j) { return (!progs || progs.indexOf(j.program) > -1) && D.saved.indexOf(j.key) < 0; }).sort(function (a, b) { return (b.found || 0) - (a.found || 0); }).slice(0, 3);
    return '<div class="ac-stats">' + stat(JOBS_LOADED && JOBS && JOBS.length ? D.saved.filter(jobByKey).length : D.saved.length, 'Saved jobs', '', '#saved') + stat(active.length, 'Active applications', ints ? ints + ' interviewing' : '', '#apps') + stat(up.length, 'Event sign-ups', '', '#events') + stat(adv.length, 'Advising', adv.length ? 'upcoming' : 'none booked', '#advising') + '</div>' +
      '<div class="ac-two">' + (steps.length ? sec('Next <i>steps</i>', done + ' of ' + steps.length + ' done.', '<ol class="ac-steps">' + steps.map(function (s, i) { return '<li class="' + (s[0] ? 'is-done' : '') + '"><span><span class="ac-dot">' + (s[0] ? '✓' : i + 1) + '</span>' + esc(s[1]) + '</span>' + (s[0] ? '' : s[2]) + '</li>'; }).join('') + '</ol>') : sec('Administrator <i>tools</i>', 'Approve accounts, see sign-ups and check people in from the WordPress dashboard.', '<p style="margin:0;display:flex;flex-wrap:wrap;gap:10px"><a class="btn solid" href="' + esc(ACCT.admin) + '">Accounts ' + ARR + '</a><a class="btn" href="' + esc(String(ACCT.admin || '').replace('cic-accounts', 'cic-signups')) + '">Event sign-ups</a></p>')) +
      sec('New <i>roles</i>', progs ? 'Recent roles for ' + esc(u.majorLabel) + ' students that you haven’t saved.' : 'Recent roles you haven’t saved.', !JOBS_LOADED ? '<p class="muted">Loading roles…</p>' : rec.length ? '<div class="ac-list">' + rec.map(function (j) { return jobRow(j, true); }).join('') + '</div><p style="margin:16px 0 0"><a class="link" href="' + esc(ROUTES.jobs || '#') + '">All open roles ' + ARR + '</a></p>' : empty('Nothing new right now.', 'Check the job board for everything that’s open.', '<a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Open roles</a>')) + '</div>';
  }
  function jobRow(j, rec) {
    var saved = D.saved.indexOf(j.key) > -1, tracked = D.apps.filter(function (a) { return a.key === j.key; })[0];
    return '<div class="ac-item"><div><div class="meta">' + tag(j) + '<b>' + esc(j.type) + '</b><span class="muted">' + (j.applyBy ? 'Apply by ' + esc(fmtDate(isoDay(j.applyBy))) : 'Rolling') + '</span></div><h3>' + esc(j.title) + '</h3><p class="muted">' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</p></div>' +
      '<div class="ac-acts">' + (j.link ? '<a class="chip" href="' + esc(j.link) + '" target="_blank" rel="noopener">Posting ↗</a>' : '') +
      (rec ? '<button class="chip" type="button" data-ac="save" data-key="' + esc(j.key) + '" aria-pressed="' + saved + '">' + (saved ? 'Saved' : 'Save') + '</button>' :
        (tracked ? '<a class="chip" href="#app-' + esc(tracked.id) + '" title="See it in your application tracker">Tracking ✓</a>' : '<button class="chip" type="button" data-ac="track" data-key="' + esc(j.key) + '">Track application</button>') + '<button class="chip" type="button" data-ac="unsave" data-key="' + esc(j.key) + '">Remove</button>') + '</div></div>';
  }
  function savedTab() {
    var live = D.saved.map(jobByKey).filter(Boolean), goneKeys = D.saved.filter(function (k) { return !jobByKey(k); }), gone = goneKeys.length;
    var loading = !JOBS_LOADED && D.saved.length > 0;
    return sec('Saved <i>jobs</i>', 'Roles you bookmarked on the job board. They’re saved to your account, so they follow you to any device.',
      loading ? '<p class="muted">Loading roles…</p>' : live.length ? '<div class="ac-list">' + live.map(function (j) { return jobRow(j, false); }).join('') + '</div>' : empty('No saved jobs yet.', 'Tap the bookmark on any role to keep it here.', '<a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Browse roles ' + ARR + '</a>')) +
      (!loading && gone ? sec('No longer <i>listed</i>', 'These roles have closed or were taken down from the job board.', '<div class="ac-list">' + goneKeys.map(function (k) {
        var p = String(k).split('|'), tr = D.apps.filter(function (a) { return a.key === k; })[0];
        return '<div class="ac-item"><div><div class="meta"><span class="ac-pill declined">Closed</span></div><h3>' + esc(p[1] || 'Saved role') + '</h3><p class="muted">' + esc([p[2], p[3]].filter(Boolean).join(' · ')) + '</p></div>' +
          '<div class="ac-acts">' + (tr ? '<a class="chip" href="#app-' + esc(tr.id) + '">Tracking ✓</a>' : '') + '<button class="chip" type="button" data-ac="unsave" data-key="' + esc(k) + '">Remove</button></div></div>';
      }).join('') + '</div><p style="margin:16px 0 0"><button class="btn" type="button" data-ac="clear-gone">Remove all closed roles</button></p>') : '');
  }
  var JOBS_LOADED = false;
  function appsTab() {
    var apps = D.apps, counts = {};
    STAGES.forEach(function (s) { counts[s[0]] = 0; }); apps.forEach(function (a) { counts[a.stage] = (counts[a.stage] || 0) + 1; });
    var order = STAGES.map(function (s) { return s[0]; });
    var sorted = apps.slice().sort(function (a, b) { return (a.stage === 'closed') - (b.stage === 'closed') || String(b.date).localeCompare(String(a.date)); });
    return sec('Application <i>tracker</i>', 'Every application in one place. Change the stage as you hear back; notes save as you type.',
      '<div class="ac-pipe" aria-label="Applications by stage">' + STAGES.map(function (s) { return '<div class="' + (counts[s[0]] ? 'on' : '') + '"><b class="tabnum">' + counts[s[0]] + '</b><span>' + s[1] + '</span></div>'; }).join('') + '</div>' +
      '<form class="ac-inline" id="ac-app-f" novalidate>' + field('ap-title', 'Role', { req: 1, ph: 'e.g. Design Intern' }) + field('ap-co', 'Company', { req: 1 }) + field('ap-stage', 'Stage', { options: STAGES, value: 'applied' }) + field('ap-date', 'Date', { type: 'date', value: isoDay() }) + '<button class="btn solid" type="submit">Add</button></form>' +
      (sorted.length ? '<div class="ac-list">' + sorted.map(function (a) {
        return '<div class="ac-item" id="app-' + esc(a.id) + '"><div><div class="meta"><span class="muted">' + esc(fmtDate(a.date)) + '</span>' + (a.link ? '<a class="link small" href="' + esc(a.link) + '" target="_blank" rel="noopener">Posting ↗</a>' : '') + '</div><h3>' + esc(a.title) + '</h3><p class="muted">' + esc(a.company) + '</p>' +
          '<div class="field" style="margin-top:10px"><label class="sr" for="n-' + esc(a.id) + '">Notes for ' + esc(a.title) + '</label><input id="n-' + esc(a.id) + '" data-note="' + esc(a.id) + '" type="text" value="' + esc(a.notes || '') + '" placeholder="Add a note: contact, next step, follow-up date…" style="min-height:44px;font-size:15px"></div></div>' +
          '<div class="ac-acts"><label class="sr" for="s-' + esc(a.id) + '">Stage</label><select class="ac-stage" id="s-' + esc(a.id) + '" data-stage="' + esc(a.id) + '">' + STAGES.map(function (s) { return '<option value="' + s[0] + '"' + (s[0] === a.stage ? ' selected' : '') + '>' + s[1] + '</option>'; }).join('') + '</select>' +
          '<button class="chip" type="button" data-ac="app-del" data-id="' + esc(a.id) + '" aria-label="Remove ' + esc(a.title) + '">Remove</button></div></div>';
      }).join('') + '</div>' : empty('No applications yet.', 'Add one above, or use “Track application” on any saved job.')));
  }
  function eventsTab() {
    var up = D.signups.filter(function (s) { return !s.past; }), past = D.signups.filter(function (s) { return s.past; });
    var open = (D.events || []).filter(function (e) { return !e.mine; });
    var out = sec('Your <i>sign-ups</i>', 'Can’t make it? Cancel so someone on the waitlist can have your spot. You’ll get a reminder email the day before.',
      up.length ? '<div class="ac-list">' + up.map(function (s) {
        return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + s.status + '">' + (s.status === 'waitlist' ? 'Waitlist #' + s.position : 'Signed up') + '</span><span class="eyebrow">' + esc(s.when) + '</span></div><h3>' + esc(s.title) + '</h3>' + (s.loc ? '<p class="muted">' + esc(s.loc) + '</p>' : '') +
          (s.status === 'waitlist' ? '<p class="small muted" style="margin:6px 0 0">If a spot opens, you’re moved up automatically and emailed.</p>' : '') + '</div>' +
          '<div class="ac-acts"><button class="chip" type="button" data-ac="ev-cancel" data-key="' + esc(s.key) + '" data-ts="' + s.ts + '">' + (s.status === 'waitlist' ? 'Leave waitlist' : 'Cancel sign-up') + '</button></div></div>';
      }).join('') + '</div>' : empty('No upcoming sign-ups.', open.length ? 'Pick an event below.' : ''));
    out += sec('Open for <i>sign-up</i>', 'Upcoming events you can sign up for.',
      open.length ? '<div class="ac-list">' + open.map(function (e) {
        return '<div class="ac-item"><div><div class="meta"><span class="eyebrow">' + esc(e.when) + '</span>' + (e.full ? '<span class="ac-pill waitlist">Full · waitlist open</span>' : e.spots != null ? '<span class="muted small">' + e.spots + (e.spots === 1 ? ' spot' : ' spots') + ' left</span>' : '') + '</div><h3>' + esc(e.title) + '</h3>' + (e.loc ? '<p class="muted">' + esc(e.loc) + '</p>' : '') + (e.desc ? '<p class="small muted" style="margin:6px 0 0">' + esc(e.desc) + '</p>' : '') + '</div>' +
          '<div class="ac-acts"><button class="chip" type="button" data-ac="ev-join" data-key="' + esc(e.key) + '" data-ts="' + e.ts + '">' + (e.full ? 'Join waitlist' : 'Sign up') + '</button></div></div>';
      }).join('') + '</div>' : empty('Nothing open for sign-up right now.', 'New events show up here as they’re added.', '<a class="btn" href="' + esc(ROUTES.events || '#') + '">All events ' + ARR + '</a>'));
    if (past.length) out += sec('Past', '', '<div class="ac-list">' + past.map(function (s) { return '<div class="ac-item"><div><div class="meta"><span class="eyebrow">' + esc(s.when) + '</span>' + (s.checkedIn ? '<span class="ac-pill confirmed">Attended</span>' : '') + '</div><h3>' + esc(s.title) + '</h3></div></div>'; }).join('') + '</div>');
    return out;
  }
  var ADV_LABEL = { pending: 'Waiting for confirmation', confirmed: 'Confirmed', declined: 'Declined', expired: 'Not confirmed in time', cancelled: 'Cancelled' };
  var MOVE = { id: 0, slots: null, err: '' };
  function advItem(a) {
    var fmt = a.format === 'virtual' ? 'Virtual' : a.format ? 'In person' : '';
    var h = '<div class="ac-item" id="adv-' + a.id + '"><div><div class="meta"><span class="ac-pill ' + esc(a.status) + '">' + esc(ADV_LABEL[a.status] || a.status) + '</span><span class="muted">' + esc([a.topic, fmt].filter(Boolean).join(' · ')) + '</span></div><h3>' + esc(a.when) + '</h3>' +
      (a.notes ? '<p class="small muted" style="margin:6px 0 0;white-space:pre-wrap"><b>Your notes:</b> ' + esc(a.notes) + '</p>' : '') +
      (a.reply ? '<p class="ac-reply"><b>Industry Relations:</b> ' + esc(a.reply) + '</p>' : '') +
      (a.status === 'pending' && a.future ? '<p class="small muted" style="margin:6px 0 0">This time is held for you. You’ll get a calendar invite when it’s confirmed, usually within a business day.</p>' : '');
    if (a.canChange && MOVE.id === a.id) h += movePanel(a);
    h += '</div>';
    if (a.canChange && MOVE.id !== a.id) h += '<div class="ac-acts"><button class="chip" type="button" data-ac="adv-move" data-id="' + a.id + '">Change time</button><button class="chip" type="button" data-ac="adv-cancel" data-id="' + a.id + '">Cancel</button></div>';
    return h + '</div>';
  }
  function movePanel(a) {
    if (MOVE.slots === null) return '<div class="ac-move"><p class="muted" style="margin:0">Loading open times…</p></div>';
    var days = MOVE.slots.filter(function (d) { return d.slots.some(function (s) { return s.ts * 1000 !== a.start * 1000; }); });
    if (!days.length) return '<div class="ac-move"><p style="margin:0 0 10px">No other times are open right now.</p><button class="btn" type="button" data-ac="adv-move-close">Keep this time</button></div>';
    var d0 = MOVE.day || days[0].date, day = days.filter(function (d) { return d.date === d0; })[0] || days[0];
    return '<form class="ac-move" id="ac-move-f" data-id="' + a.id + '" novalidate><p style="margin:0 0 10px"><b>Pick a new time.</b> Your current time is released and the new one goes to Industry Relations to confirm.</p><div class="form-grid">' +
      field('mv-day', 'Day', { options: days.map(function (d) { return [d.date, d.label]; }), value: day.date }) +
      field('mv-ts', 'Time', { options: day.slots.filter(function (s) { return s.ts !== a.start; }).map(function (s) { return [s.ts, s.label]; }) }) + '</div>' +
      (MOVE.err ? '<p class="ac-err" role="alert">' + esc(MOVE.err) + '</p>' : '') +
      '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px"><button class="btn solid" type="submit">Move my appointment</button><button class="btn" type="button" data-ac="adv-move-close">Keep this time</button></div></form>';
  }
  var FU_OPEN = 0;
  function inqItem(q) {
    var h = '<div class="ac-item" id="inq-' + q.id + '"><div style="flex:1"><div class="meta"><span class="muted">Sent ' + esc(fmtDate(q.date)) + '</span></div><h3>' + esc(q.interest) + '</h3>' +
      (q.message ? '<p class="muted" style="white-space:pre-wrap;margin:6px 0 0">' + esc(q.message) + '</p>' : '') +
      (q.followups || []).map(function (f) { return '<div class="ac-fu"><span class="small muted">Your follow-up · ' + esc(fmtDate(f.at)) + '</span><p style="white-space:pre-wrap;margin:4px 0 0">' + esc(f.msg) + '</p></div>'; }).join('');
    if (FU_OPEN === q.id) h += '<form class="ac-move" id="ac-fu-f" data-id="' + q.id + '" novalidate>' + field('fu-msg', 'Add to this inquiry', { rows: 3, ph: 'More details, a question, or an update. Industry Relations replies by email.' }) + '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px"><button class="btn solid" type="submit">Send follow-up</button><button class="btn" type="button" data-ac="fu-close">Cancel</button></div></form>';
    h += '</div>';
    if (FU_OPEN !== q.id) h += '<div class="ac-acts"><button class="chip" type="button" data-ac="fu-open" data-id="' + q.id + '">Add a follow-up</button></div>';
    return h + '</div>';
  }
  function advisingTab() {
    var k = D.user.kind, out = '';
    if (k !== 'faculty') {
      var cur = D.advising.filter(function (a) { return a.canChange; }), old = D.advising.filter(function (a) { return !a.canChange; });
      out += sec('Career <i>advising</i>', 'Your upcoming appointments. Change the time or cancel here; Industry Relations is told either way.',
        (cur.length ? '<div class="ac-list">' + cur.map(advItem).join('') + '</div>' : empty('No upcoming appointments.', 'Book a one-on-one for resumes, portfolios, internship credit or offers.')) +
        '<p style="margin:16px 0 0"><a class="btn solid" href="' + esc(ROUTES.advising || '#') + '">Book a time ' + ARR + '</a></p>');
      if (old.length) out += sec('Past and <i>cancelled</i>', '', '<div class="ac-list">' + old.map(advItem).join('') + '</div>');
    }
    out += sec('Your <i>inquiries</i>', 'Messages you sent through Start an Inquiry. Industry Relations replies by email; add a follow-up here any time.',
      (D.inquiries.length ? '<div class="ac-list">' + D.inquiries.map(inqItem).join('') + '</div>' : empty('No inquiries yet.', '')) +
      '<p style="margin:16px 0 0"><a class="btn" href="' + esc(ROUTES.contact || '#') + '">Start a new inquiry ' + ARR + '</a></p>');
    return out;
  }
  function profileTab() {
    var u = D.user, p = D.profile, files = D.files || {}, slots = D.fileSlots || {}, sh = D.share.items, items = D.shareItems || {};
    var fileRow = function (slot) {
      var f = files[slot], cfg = slots[slot] || { label: slot, max: 0 };
      return '<div class="ac-file"><div><b>' + esc(cfg.label) + '</b><span class="small muted">' + (f ? esc(f.name) + ' · ' + size(f.size) + ' · ' + esc(fmtDate(f.at)) : 'PDF, up to ' + size(cfg.max)) + '</span></div><div class="acts">' +
        (f ? '<a class="chip" href="' + esc(f.url) + '" target="_blank" rel="noopener">Open ↗</a>' : '') +
        '<input type="file" id="up-' + slot + '" accept="application/pdf,.pdf" data-slot="' + slot + '"><label class="btn' + (f ? '' : ' solid') + '" for="up-' + slot + '">' + (f ? 'Replace' : 'Upload') + '</label>' +
        (f ? '<button class="chip" type="button" data-ac="file-del" data-slot="' + slot + '">Remove</button>' : '') + '</div></div>';
    };
    return sec('Your <i>profile</i>', 'Only you and Industry Relations can see this until you choose to share it below.',
      '<form class="ac-form" id="ac-prof" novalidate>' +
      '<dl class="ac-dl"><dt>Name</dt><dd>' + esc(u.name) + ' <span class="small muted">(from Illinois Login)</span></dd><dt>NetID</dt><dd>' + esc(u.netid) + '</dd><dt>Email</dt><dd>' + esc(u.email) + '</dd></dl>' +
      '<div class="form-grid">' + field('major', 'Major', { options: MAJOR_OPTS, value: u.major }) + field('gradYear', 'Expected graduation year', { options: years(THIS_YEAR - 1, THIS_YEAR + 7), value: u.gradYear || THIS_YEAR }) + '</div>' +
      field('majorOther', 'Your major', { value: u.majorOther, hidden: u.major !== 'other' }) +
      field('about', 'About you', { rows: 3, value: p.about, ph: 'A few sentences about the work you do and what you’re looking for.' }) +
      field('experience', 'Experience', { rows: 4, value: p.experience, ph: 'Internships, jobs, studio projects, sponsored work…' }) +
      field('education', 'Education', { rows: 2, value: p.education, ph: 'e.g. BFA Industrial Design, University of Illinois Urbana-Champaign, 2027' }) +
      '<div class="form-grid">' + field('portfolio', 'Portfolio website', { type: 'url', value: p.portfolio, ph: 'https://' }) + field('phone', 'Phone', { type: 'tel', value: p.phone, hint: 'Optional', ac: 'tel' }) + '</div>' +
      field('personal_email', 'Personal email', { type: 'email', value: p.personal_email, ac: 'email', hint: u.senior ? 'Add one before you graduate' : 'Keeps your account after graduation', ph: 'name@gmail.com' }) +
      '<button class="btn solid" type="submit">Save profile</button></form>') +
      sec('Resume and <i>portfolio</i>', 'Stored privately. Only you and Industry Relations can open them, unless you share them below.', '<div style="display:flex;flex-direction:column;gap:12px">' + fileRow('resume') + fileRow('portfolio') + '</div><span class="ac-err" id="file-err" aria-live="polite"></span>') +
      sec('Share your <i>profile</i>', '',
        '<form class="ac-share" id="ac-share"><h3>Share your profile with faculty, partners and alumni</h3>' +
        '<p>Your profile is private until you choose to share it. When you share, these people can see what you select below:</p>' +
        '<ul><li>ID and GD faculty in the School of Art &amp; Design</li><li>Employer and community partners that Industry Relations has approved</li><li>School of Art &amp; Design alumni that Industry Relations has approved</li></ul>' +
        '<p>They can see it only so they can offer you jobs, internships, mentoring, portfolio reviews and other career opportunities. Everyone who can see it has agreed not to share it outside their organization or use it for anything else.</p>' +
        '<fieldset class="ac-grp"><legend>Choose what to share</legend>' + Object.keys(items).map(function (k) { return '<label class="ac-check"><input type="checkbox" name="share" value="' + esc(k) + '"' + (sh.indexOf(k) > -1 ? ' checked' : '') + '><span>' + esc(items[k]) + '</span></label>'; }).join('') + '</fieldset>' +
        '<p class="small">You can change what you share, or stop sharing, at any time from your profile. Stopping takes effect right away, though anyone who already contacted you may have your details from that message. Industry Relations can see which people viewed your profile.</p>' +
        '<p class="small">Sharing is optional and doesn’t affect your grades, advising or any other service.</p>' +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center"><button class="btn hot" type="submit">Share my profile</button>' + (sh.length ? '<button class="btn" type="button" data-ac="stop-share">Stop sharing</button>' : '') + '</div>' +
        '<p class="small muted">By selecting Share my profile, you consent to Careers &amp; Industry showing the items you checked to the people listed above, under the Family Educational Rights and Privacy Act (FERPA). The site records the date and what you chose.' + (D.share.at ? ' Last updated ' + esc(fmtDate(D.share.at)) + '.' : '') + '</p>' +
        '<p class="small"><b>Partner and alumni accounts open soon.</b> Until then, only ID and GD faculty and Industry Relations can see what you share.</p></form>') +
      sec('Delete <i>account</i>', '', '<p class="muted" style="margin:0 0 12px">Deletes your profile, files, saved jobs, tracker and event sign-ups. This can’t be undone.</p><button class="btn ac-danger" type="button" data-ac="delete">Delete my account</button>');
  }

  /* ---- saving ---- */
  function saveApps(apps, msg) {
    D.apps = apps;
    return api('me/apps', { body: { apps: apps } }).then(function (d) { D.apps = d.apps; if (msg) toast(msg); refreshTabs(); }).catch(function (e) { toast(esc(e.message)); });
  }
  function saveSaved(saved) {
    D.saved = saved;
    try { localStorage.setItem('ci-saved-roles-v2', JSON.stringify(saved)); } catch (e) {}
    return api('me/saved', { body: { saved: saved } }).then(function () { refreshTabs(); }).catch(function (e) { toast(esc(e.message)); });
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ac]'); if (!a) return;
    var act = a.dataset.ac;
    if (act === 'reload') { loadAccount(); return; }
    if (act === 'edit-setup') { EDIT_SETUP = true; renderAccount(); return; }
    if (act === 'cancel-edit') { EDIT_SETUP = false; renderAccount(); return; }
    if (act === 'save' || act === 'unsave') {
      var k = a.dataset.key, s = D.saved.slice(), ix = s.indexOf(k);
      if (ix > -1) s.splice(ix, 1); else s.push(k);
      saveSaved(s); toast(ix > -1 ? 'Removed from saved' : '<b>Saved.</b>'); renderTab(); return;
    }
    if (act === 'clear-gone') { saveSaved(D.saved.filter(function (k) { return !!jobByKey(k); })); renderTab(); return; }
    if (act === 'track') {
      var j = jobByKey(a.dataset.key); if (!j) return;
      if (D.apps.some(function (x) { return x.key === j.key; })) return;
      saveApps([{ id: 'a' + Date.now().toString(36), key: j.key, title: j.title, company: j.company, link: j.link, stage: 'applied', date: isoDay(), notes: '' }].concat(D.apps), '<b>Added to your tracker.</b>').then(renderTab);
      return;
    }
    if (act === 'app-del') { saveApps(D.apps.filter(function (x) { return x.id !== a.dataset.id; }), 'Removed from your tracker.').then(renderTab); return; }
    if (act === 'ev-cancel') {
      if (!window.confirm('Cancel this sign-up?')) return;
      a.disabled = true;
      api('signups', { body: { key: a.dataset.key, ts: +a.dataset.ts, cancel: true } }).then(function (d) { D.signups = d.list; toast('Sign-up cancelled.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === 'file-del') {
      if (!window.confirm('Remove this file?')) return;
      api('me/file/remove', { body: { slot: a.dataset.slot } }).then(function (d) { D = d; toast('File removed.'); renderTab(); });
      return;
    }
    if (act === 'stop-share') {
      api('me/share', { body: { items: [] } }).then(function (d) { D = d; toast('<b>You’ve stopped sharing.</b> Your profile is private.'); renderTab(); });
      return;
    }
    if (act === 'ev-join') {
      a.disabled = true;
      api('signups', { body: { key: a.dataset.key, ts: +a.dataset.ts } }).then(function () { return api('me'); }).then(function (d) { D = d; var s2 = D.signups.filter(function (x) { return x.key === a.dataset.key && x.ts === +a.dataset.ts; })[0]; toast(s2 && s2.status === 'waitlist' ? '<b>You’re on the waitlist.</b> We’ll email you if a spot opens.' : '<b>You’re signed up.</b> Check your email for details.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === 'adv-cancel') {
      if (!window.confirm('Cancel this advising appointment? Industry Relations will be told.')) return;
      a.disabled = true;
      api('me/advising/cancel', { body: { id: +a.dataset.id } }).then(function (d) { D = d; toast('Appointment cancelled.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === 'adv-move') {
      MOVE = { id: +a.dataset.id, slots: MOVE.slots, err: '', day: '' }; renderTab();
      api('advising').then(function (d) { MOVE.slots = d.days || []; if (MOVE.id) { renderTab(); var f = $('#f-mv-day'); if (f) f.focus(); } }).catch(function () { MOVE.slots = []; renderTab(); });
      return;
    }
    if (act === 'adv-move-close') { MOVE = { id: 0, slots: MOVE.slots, err: '' }; renderTab(); return; }
    if (act === 'fu-open') { FU_OPEN = +a.dataset.id; renderTab(); var t = $('#f-fu-msg'); if (t) t.focus(); return; }
    if (act === 'fu-close') { FU_OPEN = 0; renderTab(); return; }
    if (act === 'delete') { openDelete(); return; }
    if (act === 'close-modal') { closeModal(); return; }
  });

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.name === 'role' && t.closest('#ac-setup')) { var st = $('#ac-stu'); if (st) st.hidden = t.value !== 'student'; var fr = $('#ff-role'); if (fr) { fr.classList.remove('bad'); $('.err', fr).textContent = ''; } }
    if (t.id === 'f-mv-day') { MOVE.day = t.value; MOVE.err = ''; renderTab(); var tt = $('#f-mv-ts'); if (tt) tt.focus(); return; }
    if (t.id === 'f-major') { var mo = $('#ff-majorOther'); if (mo) { mo.hidden = t.value !== 'other'; if (t.value === 'other') $('#f-majorOther').focus(); } }
    if (t.dataset && t.dataset.stage) {
      var apps = D.apps.map(function (x) { if (x.id === t.dataset.stage) x.stage = t.value; return x; });
      saveApps(apps, 'Moved to <b>' + esc(t.options[t.selectedIndex].text) + '</b>').then(function () { renderTab(); var s2 = $('[data-stage="' + t.dataset.stage + '"]'); if (s2) s2.focus(); });
    }
    if (t.type === 'file' && t.dataset.slot) {
      var file = t.files && t.files[0]; if (!file) return;
      var err = $('#file-err'); if (err) err.textContent = '';
      var lbl = t.nextElementSibling; busy(lbl, true, 'Uploading…');
      var fd = new FormData(); fd.append('slot', t.dataset.slot); fd.append('file', file);
      api('me/file', { form: fd }).then(function (d) { D = d; toast('<b>Uploaded.</b> ' + esc(file.name)); renderTab(); }).catch(function (er) { busy(lbl, false); t.value = ''; if (err) err.textContent = er.message; });
    }
  });
  var noteT = {};
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.closest && t.closest('.field.bad')) { var f = t.closest('.field'); f.classList.remove('bad'); $('.err', f).textContent = ''; }
    if (t.dataset && t.dataset.note) {
      var id = t.dataset.note; clearTimeout(noteT[id]);
      noteT[id] = setTimeout(function () { saveApps(D.apps.map(function (x) { if (x.id === id) x.notes = t.value; return x; })); }, 700);
    }
  });

  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.id || f.id.indexOf('ac-') !== 0) return;
    e.preventDefault(); clearBad(f);
    var btn = $('[type=submit]', f);
    if (f.id === 'ac-setup') {
      var role = ($('input[name=role]:checked', f) || {}).value || '', agree = $('#f-agree', f);
      var body = { role: role, major: val('major'), majorOther: val('majorOther'), gradYear: +val('gradYear') || 0, agree: agree ? agree.checked : true };
      var errs = {};
      if (!role) errs.role = 'Choose Student or Faculty.';
      if (role === 'student') { if (!body.major) errs.major = 'Choose your major.'; else if (body.major === 'other' && !body.majorOther) errs.majorOther = 'Type your major.'; if (!body.gradYear) errs.gradYear = 'Choose your expected graduation year.'; }
      if (agree && !agree.checked) errs.agree = 'Agree to the privacy notice and terms of use to continue.';
      if (Object.keys(errs).length) { var fr = $('#ff-role'); if (errs.role && fr) { fr.classList.add('bad'); $('.err', fr).textContent = errs.role; } showBad(f, errs); return; }
      busy(btn, true, 'Sending…');
      api('me/onboard', { body: body }).then(function (d) { D = d; EDIT_SETUP = false; renderAccount(); window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); toast('<b>Sent.</b> We’ll email you when your account is approved.'); })
        .catch(function (er) { busy(btn, false); showBad(f, er.data && er.data.fields); if (!er.data || !er.data.fields) toast(esc(er.message)); });
      return;
    }
    if (f.id === 'ac-agree') {
      if (!$('#f-agree', f).checked) { showBad(f, { agree: 'Tick the box to continue.' }); return; }
      busy(btn, true); api('me/agree', { body: {} }).then(function (d) { D = d; renderAccount(); }).catch(function (er) { busy(btn, false); toast(esc(er.message)); });
      return;
    }
    if (f.id === 'ac-prof') {
      var pb = { about: val('about'), experience: val('experience'), education: val('education'), portfolio: val('portfolio'), phone: val('phone'), personal_email: val('personal_email'), major: val('major'), majorOther: val('majorOther'), gradYear: +val('gradYear') };
      busy(btn, true, 'Saving…');
      api('me/profile', { body: pb }).then(function (d) { D = d; busy(btn, false); toast('<b>Profile saved.</b>'); refreshTabs(); }).catch(function (er) { busy(btn, false); showBad(f, er.data && er.data.fields); if (!er.data || !er.data.fields) toast(esc(er.message)); });
      return;
    }
    if (f.id === 'ac-share') {
      var items = $$('input[name=share]:checked', f).map(function (c) { return c.value; });
      if (!items.length) { toast('Choose at least one thing to share, or use Stop sharing.'); return; }
      busy(btn, true, 'Saving…');
      api('me/share', { body: { items: items } }).then(function (d) { D = d; toast('<b>Sharing updated.</b>'); renderTab(); }).catch(function (er) { busy(btn, false); toast(esc(er.message)); });
      return;
    }
    if (f.id === 'ac-app-f') {
      var t = val('ap-title'), c = val('ap-co'), er2 = {};
      if (!t) er2['ap-title'] = 'Add the role.'; if (!c) er2['ap-co'] = 'Add the company.';
      if (Object.keys(er2).length) { showBad(f, er2); return; }
      saveApps([{ id: 'a' + Date.now().toString(36), key: '', title: t, company: c, link: '', stage: val('ap-stage') || 'applied', date: val('ap-date') || isoDay(), notes: '' }].concat(D.apps), '<b>Added.</b> ' + esc(t)).then(renderTab);
      return;
    }
    if (f.id === 'ac-move-f') {
      var ts = +val('mv-ts'); if (!ts) return;
      busy(btn, true, 'Moving…');
      api('me/advising/move', { body: { id: +f.dataset.id, ts: ts } }).then(function (d) { D = d; MOVE = { id: 0, slots: null, err: '' }; toast('<b>Moved.</b> The new time is held for you until Industry Relations confirms it.'); renderTab(); })
        .catch(function (er) { MOVE.err = er.message; MOVE.slots = null; renderTab(); api('advising').then(function (d) { MOVE.slots = d.days || []; renderTab(); }); });
      return;
    }
    if (f.id === 'ac-fu-f') {
      var m = val('fu-msg'); if (!m) { showBad(f, { 'fu-msg': 'Write your follow-up first.' }); return; }
      busy(btn, true, 'Sending…');
      api('me/inquiry/followup', { body: { id: +f.dataset.id, msg: m } }).then(function (d) { D = d; FU_OPEN = 0; toast('<b>Sent.</b> Industry Relations will reply by email.'); renderTab(); }).catch(function (er) { busy(btn, false); showBad(f, { 'fu-msg': er.message }); });
      return;
    }
    if (f.id === 'ac-del') {
      if (val('confirm') !== 'DELETE') { showBad(f, { confirm: 'Type DELETE to confirm.' }); return; }
      busy(btn, true, 'Deleting…');
      api('me/delete', { body: { confirm: 'DELETE' } }).then(function (d) { try { localStorage.removeItem('ci-saved-roles-v2'); } catch (x) {} location.href = d.home || '/'; }).catch(function (er) { busy(btn, false); showBad(f, er.data && er.data.fields); });
    }
  });

  var lastFocus = null;
  function openDelete() {
    lastFocus = document.activeElement;
    var m = document.createElement('div'); m.className = 'ac-modal'; m.id = 'ac-modal';
    m.innerHTML = '<div class="scrim" data-ac="close-modal"></div><div class="box" role="dialog" aria-modal="true" aria-labelledby="ac-del-h"><h2 id="ac-del-h">Delete your account?</h2><p>Your profile, files, saved jobs, application tracker and event sign-ups are deleted for good. Advising appointments and inquiries stay with Industry Relations.</p>' +
      '<form class="ac-form" id="ac-del" novalidate>' + field('confirm', 'Type DELETE to confirm', { req: 1, extra: ' autocapitalize="characters" spellcheck="false"' }) + '<div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn ac-danger" type="submit">Delete my account</button><button class="btn" type="button" data-ac="close-modal">Keep my account</button></div></form></div>';
    document.body.appendChild(m); document.body.style.overflow = 'hidden';
    setTimeout(function () { $('#f-confirm').focus(); }, 30);
  }
  function closeModal() { var m = $('#ac-modal'); if (m) m.remove(); document.body.style.overflow = ''; if (lastFocus) lastFocus.focus(); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && $('#ac-modal')) closeModal(); });

  if (page === 'signin') renderSignin(); else loadAccount();
})();
