/*! Careers & Industry theme: Sign In and Your Account pages. Data comes from the Core plugin's REST API (ci/v1/me…). */
(function () {
  'use strict';
  var view = document.getElementById('view');
  if (!view) return;
  var page = view.getAttribute('data-view');
  if (page !== 'account' && page !== 'signin' && page !== 'join') return;

  var CI = window.CI || {}, ACCT = CI.acct || {}, REST = CI.rest || '', ROUTES = CI.routes || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ARR = '<span class="arr" aria-hidden="true">→</span>';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  // An address as a browser reads it: tab, newline and CR dropped anywhere, control characters and spaces at the ends, so
  // 'java<tab>script:' is seen as the scheme it is; any other control character, or two slashes or backslashes in any mix
  // at the start (another site), and it isn't used.
  function safeUrl(u) {
    u = String(u == null ? '' : u).replace(/[\t\n\r]/g, '').replace(/^[\u0000- ]+|[\u0000- ]+$/g, '');
    if (/[\u0000-\u001f]/.test(u) || /^[\\/][\\/]/.test(u)) return '';
    return /^(https?:\/\/|mailto:|tel:|#|\/|\?)/i.test(u) || (u && !/^[a-z][a-z0-9+.-]*:/i.test(u)) ? u : '';
  }
  function api(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, body;
    if (opts.form) body = opts.form; else if (opts.body) { h['Content-Type'] = 'application/json'; body = JSON.stringify(opts.body); }
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(window.ciRestUrl(REST, path), { method: opts.method || (body ? 'POST' : 'GET'), headers: h, body: body, cache: 'no-store', credentials: 'same-origin', keepalive: !!opts.keepalive })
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
  function clearBad(form) { $$('.field.bad', form).forEach(function (f) { f.classList.remove('bad'); $('.err', f).textContent = ''; }); $$('.ac-err, [data-err]', form).forEach(function (e) { e.textContent = ''; }); }
  function showBad(form, fields) {
    var first = null;
    Object.keys(fields || {}).forEach(function (k) {
      var f = $('#ff-' + k, form);
      if (f) { f.classList.add('bad'); $('.err', f).textContent = fields[k]; first = first || $('input,select,textarea', f); }
      else { var e = $('[data-err="' + k + '"]', form); if (e) { e.textContent = fields[k]; first = first || (e.parentNode === form ? $('input[name="' + k + '"]', form) : $('input', e.parentNode)); } } // a place set straight in the form: only its own input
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
    return ACCT.soon ? (CI.home || '/') : (ACCT.account || '');
  }
  function netidUrl(to) {
    var base = ACCT.netid || '';
    if (!to || !base) return base;
    try { var u = new URL(base, location.href); u.searchParams.set('redirect_to', to); return u.href; } catch (e) { return base; }
  }
  // the site-account sign-in, coming back to the same place as the NetID one while Coming Soon mode is on; off, as it always was
  function localUrl(to) {
    var base = ACCT.local || '';
    if (!ACCT.soon || !to || !base) return base;
    try { var u = new URL(base, location.href); u.searchParams.set('redirect_to', to); return u.href; } catch (e) { return base; }
  }
  function renderSignin() {
    var me = CI.me;
    var head = phead('Accounts', 'Sign in', 'Students and faculty sign in with their Illinois NetID. Employer partners, community partners and alumni sign in with their email.');
    var m = QS.get('m');
    if ((m === 'reset' || m === 'welcome') && QS.get('u') && QS.get('t')) { SI.step = 'reset'; SI.welcome = m === 'welcome'; }
    else if (m === 'forgot') { SI.step = 'forgot'; SI.email = QS.get('email') || ''; }
    else if (MSGS[m]) { SI.msg = '<b>' + MSGS[m][0] + '</b> ' + MSGS[m][1]; SI.email = QS.get('email') || ''; }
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
      partnerCard() +
      '</div>' +
      '<p class="small muted" style="margin:28px 0 0">By signing in you agree to the <a class="link" href="' + esc(ACCT.privacy) + '">privacy notice</a> and <a class="link" href="' + esc(ACCT.terms) + '">terms of use</a>. Site administrators and test accounts: <a class="link" href="' + esc(localUrl(to)) + '">sign in with a site account</a>.</p></div>';
    tsMount('si'); tsMount('fg'); tsMount('rs');
  }

  /* ================= ACCOUNT ================= */
  var D = null, JOBS = null, TAB = 'overview';
  function tabsFor(k) {
    if (Array.isArray(D.tabs) && D.tabs.length) return D.tabs; // the same list the header's account menu shows
    var c0 = D.can || {};
    if (k === 'student') return [['overview', 'Overview'], ['profile', 'Profile']].concat(c0.track ? [['saved', 'Saved jobs'], ['apps', 'Applications']] : [], c0.job ? [['jobs', 'Jobs']] : [], (c0.event || c0.idea || c0.project) ? [['proposals', 'Proposals']] : [], c0.events ? [['events', 'Events']] : [], (c0.invite || []).length ? [['invite', 'Invite']] : [], [['advising', 'Advising']]);
    if (k === 'admin') return [['overview', 'Overview'], ['review', 'To review'], ['advising', 'Advising & inquiries'], ['events', 'Event sign-ups'], ['students', 'Students'], ['tools', 'Shortcuts']];
    return tabsFor2(k);
  }
  var FOCUS_APP = '';
  function tabFromHash() { var h = (location.hash || '').slice(1); if (h.indexOf('app-') === 0) { FOCUS_APP = h.slice(4); return 'apps'; } return h || 'overview'; }

  function loadAccount() {
    if (!CI.me) { location.replace(ACCT.signin + (ACCT.signin && ACCT.signin.indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(location.href)); return; }
    view.innerHTML = phead('Your account', 'Your account', '') + '<div class="wrap ac-load"><p>Loading your account…</p></div>';
    api('me').then(function (d) { D = d; D.saved = (D.saved || []).filter(Boolean); renderAccount(); var mm = QS.get('m'); if (MSGS[mm]) toast('<b>' + MSGS[mm][0] + '</b> ' + MSGS[mm][1]); }).catch(function (e) {
      view.innerHTML = phead('Your account', 'Your account', '') + '<div class="wrap ac-wrap"><div class="ac-banner" role="alert"><div><b>Your account didn’t load.</b><span>' + esc(e.message) + '</span></div><button class="btn" type="button" data-ac="reload">Try again</button></div></div>';
    });
  }

  function renderAccount() {
    var u = D.user;
    if (u.kind === 'pending' && ['suspended', 'removed', 'unverified'].indexOf(u.status) > -1) return renderBlocked();
    if (u.kind === 'pending' && u.external) return renderWaiting();
    if (u.kind === 'pending' && (!u.onboarded || EDIT_SETUP)) return renderSetup();
    if (ciAskNow()) return renderInterestsAsk();
    if (u.kind === 'pending') return renderWaiting();
    if (u.needsAgreement) return renderAgree();
    var tabs = tabsFor(u.kind);
    TAB = tabFromHash();
    if (!tabs.some(function (t) { return t[0] === TAB; })) TAB = 'overview';
    var sub = heroSub(u);
    var hero = '<div class="ac-hero" style="margin-top:4px"><div class="who">' + avatar(u, '') + '<div><b style="display:block">' + esc(u.name) + '</b><span class="small muted">' + esc(sub) + ' · ' + esc(u.netid || u.email) + '</span><a class="link small" href="' + esc(ACCT.logout) + '">Sign out</a></div></div>' +
      (u.kind === 'admin' ? '<span style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn solid" href="' + esc(ACCT.admin) + '">Accounts ' + ARR + '</a><a class="btn" href="' + esc(String(ACCT.admin || '').replace(/admin\.php.*$/, '')) + '">WordPress dashboard</a></span>' : '') + '</div>';
    view.innerHTML = phead(KIND_LABEL[u.kind] || 'Your account', 'Hi, ' + (u.first || u.name) + '.', '', hero +
      '<nav class="ac-tabs" aria-label="Account sections">' + tabs.map(function (t) { return '<a href="#' + t[0] + '"' + (t[0] === TAB ? ' aria-current="true"' : '') + '>' + esc(t[1]) + tabCount(t[0]) + '</a>'; }).join('') + '</nav>') +
      '<div class="wrap"><div class="ac-body" id="ac-body"></div></div>';
    renderTab();
  }
  function tabCount(t) {
    var n = 0;
    if (D.user.kind === 'admin') {
      if (!A) return '';
      if (t === 'review') n = A.queue.length;
      if (t === 'advising') n = A.advising.pending.length;
      return n ? ' <span class="ac-n">' + n + '</span>' : '';
    }
    if (t === 'saved') n = JOBS_LOADED && JOBS && JOBS.length ? D.saved.filter(jobByKey).length : D.saved.length;
    if (t === 'apps') n = D.apps.filter(function (a) { return a.stage !== 'closed'; }).length;
    if (t === 'events') n = D.signups.filter(function (s) { return !s.past; }).length;
    if (t === 'jobs') n = (D.jobs || []).filter(function (j) { return j.status === 'live' || j.status === 'pending'; }).length;
    if (t === 'proposals') n = (D.proposals || []).filter(function (p) { return p.status === 'pending'; }).length;
    return n ? ' <span class="ac-n">' + n + '</span>' : '';
  }
  function refreshTabs() { var nav = $('.ac-tabs'); if (!nav) return; $$('a', nav).forEach(function (a) { var t = a.getAttribute('href').slice(1); a.setAttribute('aria-current', String(t === TAB)); var lbl = a.textContent.replace(/\s*\d+$/, ''); a.innerHTML = esc(lbl) + tabCount(t); }); var on = $('[aria-current=true]', nav); if (on && nav.scrollWidth > nav.clientWidth) nav.scrollLeft = on.offsetLeft - (nav.clientWidth - on.offsetWidth) / 2; }
  function renderTab() {
    var body = $('#ac-body'); if (!body) return;
    var u = D.user, html = '';
    if (u.seniorBanner && !D.profile.personal_email && TAB !== 'profile') html += '<div class="ac-banner"><div><b>Add a personal email to keep your account.</b><span>Your NetID stops working about a year after you graduate. With a personal email, your account becomes an Alumni account in June.</span></div><a class="btn" href="#profile">Add it now</a></div>';
    var k2 = u.kind, std = k2 === 'student' || k2 === 'admin';
    if (k2 === 'admin' && TAB !== 'students') { body.innerHTML = html + adminTab(TAB); refreshTabs(); if (!A) loadAdmin(); return; }
    if (TAB === 'profile') html += std ? profileTab() : profile2();
    else if (TAB === 'students') html += studentsTab();
    else if (TAB === 'jobs') html += jobsTab();
    else if (TAB === 'proposals') html += propsTab();
    else if (TAB === 'invite') html += inviteTab();
    else if (TAB === 'org') html += orgTab();
    else if (TAB === 'security') html += securityTab();
    else if (TAB === 'saved') html += savedTab();
    else if (TAB === 'apps') html += appsTab();
    else if (TAB === 'events') html += eventsTab();
    else if (TAB === 'reviews') html += reviewsTab();
    else if (TAB === 'advising') html += advisingTab();
    else html += std ? overviewTab() : overview2();
    // the Site tour's buttons (Take the tour) keep focus when the tab is drawn again, as when the roles arrive late
    var had = document.activeElement, keep = had && body.contains(had) && had.getAttribute('data-ci-tour');
    body.innerHTML = html;
    if (keep) { var again = body.querySelector('[data-ci-tour="' + keep + '"]'); if (again) again.focus({ preventScroll: true }); }
    refreshTabs();
    if (TAB === 'apps' && FOCUS_APP) { var it = document.getElementById('app-' + FOCUS_APP); FOCUS_APP = ''; if (it) { it.classList.add('ac-flash'); it.scrollIntoView({ block: 'center', behavior: RM ? 'auto' : 'smooth' }); var sel = $('select', it); if (sel) sel.focus({ preventScroll: true }); } }
    if ((TAB === 'saved' || TAB === 'apps' || TAB === 'overview') && JOBS === null) loadJobs();
  }
  // Coming back to this tab after booking or signing up elsewhere: refresh quietly (not while a form is open or has
  // changes not saved yet, audit Q29).
  var LOADED_AT = Date.now();
  function unsaved() {
    var body = $('#ac-body');
    return !!body && $$('input, textarea, select', body).some(function (el) {
      if (el.dataset.note || el.dataset.stage || el.type === 'file' || el.type === 'search' || el.type === 'hidden' || el.closest('.ax-filters')) return false; // saved as they change, or not an edit
      if (el.tagName === 'SELECT') { var o = el.options, d = 0; for (var i = 0; i < o.length; i++) if (o[i].defaultSelected) d = i; return o.length > 0 && el.selectedIndex !== d; }
      if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
      return el.value !== el.defaultValue;
    });
  }
  // a form saved without being drawn again: what it holds now is what's saved
  function markSaved(f) {
    $$('input, textarea, select', f).forEach(function (el) {
      if (el.tagName === 'SELECT') Array.prototype.forEach.call(el.options, function (o) { o.defaultSelected = o.selected; });
      else if (el.type === 'checkbox' || el.type === 'radio') el.defaultChecked = el.checked;
      else if (el.type !== 'file') el.defaultValue = el.value;
    });
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState !== 'visible' || page !== 'account' || !D || Date.now() - LOADED_AT < 20000 || MOVE.id || FU_OPEN || $('#ac-modal')) return;
    if (document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
    if (unsaved() || noteT) return;
    LOADED_AT = Date.now();
    if (D.user.kind === 'admin') loadAdmin(true); // the queue and sign-ups change while you're away
    api('me').then(function (d) { d.saved = (d.saved || []).filter(Boolean); D = d; if (D.user.kind !== 'pending' && !D.user.needsAgreement && $('#ac-body')) renderTab(); else renderAccount(); }).catch(function () {});
  });
  window.addEventListener('hashchange', function () {
    if (page !== 'account' || !D || D.user.kind === 'pending' || D.user.needsAgreement) return;
    TAB = tabFromHash();
    if (!tabsFor(D.user.kind).some(function (t) { return t[0] === TAB; })) TAB = 'overview';
    renderTab();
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
  /* ---- Career Interests: the Pathways and Industries a student ticks (the plugin's inc/accounts/career-interests.php).
     D.careerInterests is the student's list (null for anyone else), D.ciOptions what there is to tick; changes go
     through CI_INTERESTS (interests.js), the piece the Pathways page uses too. ---- */
  var CII = window.CI_INTERESTS, ciChange = CII ? CII.sender(api) : null;
  function ciList() { var c = D.careerInterests || {}; return { pathways: (c.pathways || []).slice(), industries: (c.industries || []).slice() }; }
  /* Straight after setting up, a student still waiting for approval is asked once (they can skip). */
  function ciAskNow() {
    var u = D.user;
    return !!CII && u.kind === 'pending' && !u.external && u.status === 'pending' && u.requestedRole === 'student' && u.onboarded && !EDIT_SETUP && !!D.careerInterests && !D.careerInterests.asked;
  }
  function ciBoxes(kind, list) {
    var on = ciList()[kind];
    return list.map(function (x) { return '<label class="ac-check"><input type="checkbox" name="' + kind + '" value="' + x.id + '"' + (on.indexOf(x.id) > -1 ? ' checked' : '') + '><span>' + esc(x.name) + '</span></label>'; }).join('');
  }
  /* One major's Pathways and Industries as two groups of boxes. only(x): which of them to list. */
  function ciGroups(label, only) {
    var o = D.ciOptions || { pathways: [], industries: [] }, p = o.pathways.filter(only), n = o.industries.filter(only);
    return (p.length ? '<fieldset class="ac-grp ci-grp"><legend>' + esc(label) + ': Pathways</legend><div class="ci-cols">' + ciBoxes('pathways', p) + '</div></fieldset>' : '') +
      (n.length ? '<fieldset class="ac-grp ci-grp"><legend>' + esc(label) + ': Industries</legend><div class="ci-cols">' + ciBoxes('industries', n) + '</div></fieldset>' : '');
  }
  function renderInterestsAsk() {
    var m = D.user.major, own = m === 'gd' || m === 'id' ? m : '', other = own === 'gd' ? 'id' : 'gd';
    var has = function (k) { return function (x) { return x.majors.indexOf(k) > -1; }; };
    // their own major's first, the other major's one click away; something under both majors is listed once, with their own.
    // A major of Other has no "own": both are open, Industrial Design first.
    var lists = own
      ? ciGroups(MAJORS[own], has(own)) + '<details class="ci-more"><summary>Also see ' + esc(MAJORS[other]) + '</summary><div class="ci-more-in">' + ciGroups(MAJORS[other], function (x) { return x.majors.indexOf(own) < 0; }) + '</div></details>'
      : ciGroups(MAJORS.id, has('id')) + ciGroups(MAJORS.gd, function (x) { return x.majors.indexOf('id') < 0; });
    view.innerHTML = phead('One more thing', 'What are you interested in?', 'While you wait for approval, tell us what you’re interested in.') +
      '<div class="wrap ac-wrap"><form class="ac-form" id="ac-ci-ask" novalidate>' +
      '<p class="muted" style="margin:0">Select the Pathways and Industries you’d like to work in. You can skip this, and change it at any time.</p>' +
      lists +
      '<p class="small ci-note" id="ac-ci-note" aria-live="polite"></p>' +
      '<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center"><button class="btn hot big" type="submit" style="min-height:60px">Save ' + ARR + '</button><button class="btn" type="button" data-ac="ci-skip">Skip</button></div>' +
      '</form></div>';
  }
  function ciAskPicked(f) {
    var ids = function (k) { return $$('input[name=' + k + ']:checked', f).map(function (c) { return +c.value; }); };
    return { pathways: ids('pathways'), industries: ids('industries') };
  }
  document.addEventListener('change', function (e) {
    var f = e.target && e.target.closest ? e.target.closest('#ac-ci-ask') : null; if (!f) return;
    $('#ac-ci-note').textContent = CII.over(ciAskPicked(f)) ? CII.NOTE : '';
  });
  /* "My interests" on the profile: what's ticked, each with a Remove; adding is on the Pathways page. */
  function ciMine() {
    var l = ciList(), o = D.ciOptions || { pathways: [], industries: [] };
    var chips = function (kind, label) {
      var mine = o[kind].filter(function (x) { return l[kind].indexOf(x.id) > -1; });
      return mine.length ? '<div class="ci-set"><b>' + label + '</b><ul class="ci-chips">' + mine.map(function (x) {
        return '<li class="ci-chip">' + (x.url ? '<a href="' + esc(safeUrl(x.url)) + '">' + esc(x.name) + '</a>' : '<span>' + esc(x.name) + '</span>') + '<button type="button" data-ac="ci-remove" data-kind="' + kind + '" data-id="' + x.id + '" aria-label="Remove ' + esc(x.name) + '">×</button></li>';
      }).join('') + '</ul></div>' : '';
    };
    var any = l.pathways.length || l.industries.length, to = esc(ROUTES.pathways || '#');
    return any
      ? chips('pathways', 'Pathways') + chips('industries', 'Industries') + (CII.over(l) ? '<p class="small ci-note">' + esc(CII.NOTE) + '</p>' : '') + '<p style="margin:0"><a class="btn" href="' + to + '">Add more on the Pathways page ' + ARR + '</a></p>'
      : '<p class="muted" style="margin:0">Select the roles and industries you’re interested in.</p><p style="margin:0"><a class="btn" href="' + to + '">Choose on the Pathways page ' + ARR + '</a></p>';
  }
  function ciSection() { return D.careerInterests && CII ? sec('My <i>interests</i>', '', '<div class="ci-mine" id="ac-ci">' + ciMine() + '</div>') : ''; }
  function ciRedraw() { var el = $('#ac-ci'); if (el) el.innerHTML = ciMine(); } // only this part: what's typed in the profile form stays

  function renderWaiting() {
    var u = D.user, declined = u.status === 'declined';
    var chose = u.external ? [u.requestedLabel, u.orgName].filter(Boolean).join(' · ') : u.requestedRole === 'student' ? 'Student · ' + [u.majorLabel, u.gradYear ? 'Class of ' + u.gradYear : ''].filter(Boolean).join(' · ') : 'Faculty';
    view.innerHTML = phead('Your account', declined ? 'Not approved' : 'Thanks, ' + (u.first || u.name) + '.', declined ? 'Industry Relations wasn’t able to approve this account.' : 'Your account is waiting for approval from Industry Relations, usually within two business days. We’ll email ' + u.email + ' when it’s ready.') +
      '<div class="wrap ac-wrap">' +
      (declined ? '<div class="ac-banner"><div><b>About your request</b><span>' + esc(u.note || 'If you think this is a mistake, contact Industry Relations.') + '</span></div><a class="btn" href="' + esc(ROUTES.contact || '#') + '">Contact us</a></div>' : '') +
      '<div class="ac-two"><section class="ac-sec"><h2>What you <i>told us</i></h2><dl class="ac-dl"><dt>Role</dt><dd>' + esc(chose) + '</dd><dt>Name</dt><dd>' + esc(u.name) + '</dd><dt>NetID</dt><dd>' + esc(u.netid) + '</dd></dl>' +
      (!declined && !u.external ? '<p style="margin:18px 0 0"><button class="btn" type="button" data-ac="edit-setup">Change my answers</button></p>' : '') + '</section>' +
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
        return { key: [p.link || '', p.title || '', p.company || '', p.location || ''].join('|'), title: p.title || '', company: p.company || '', location: p.location || '', program: p.program || 'ID + GD', type: p.type || 'Position', link: safeUrl(p.link), applyBy: d && !isNaN(d) ? d : null, found: f && !isNaN(f) ? f : null };
      }).filter(function (j) { return !(j.applyBy && j.applyBy < today); });
      JOBS_LOADED = true;
      if (TAB === 'saved' || TAB === 'apps' || TAB === 'overview') renderTab();
    }).catch(function () { JOBS_LOADED = true; if (D && (TAB === 'saved' || TAB === 'overview')) renderTab(); });
  }
  function jobByKey(k) { return (JOBS || []).filter(function (j) { return j.key === k; })[0] || null; }
  function tag(j) { var d = PROG_KEY[j.program] || 'Both'; return '<span class="tag t-' + d + '">' + TAGL[d] + '</span>'; }

  /* ---- tabs ---- */
  /* priv: the section shows other people's Personal Data, so analytics pauses while it is on the page (analytics.js). */
  // The account's photo, or its initials when it has none. alt is '' where the name is already written beside it.
  function avatar(u, alt) { return u.photo ? '<img class="ac-av lg" src="' + esc(u.photo) + '" alt="' + esc(alt) + '" width="120" height="120">' : '<span class="ac-av lg" aria-hidden="true">' + esc(initials(u.name)) + '</span>'; }
  // The header's account button and the mobile menu's account link are drawn by the theme when the page loads, so a new
  // or removed photo is swapped in there too, without a reload.
  function syncHeaderAvatar(u) {
    $$('.acct-btn .ac-av, .nav-acct .ac-av').forEach(function (el) { el.outerHTML = u.photo ? '<img class="ac-av" src="' + esc(u.photo) + '" alt="" width="32" height="32">' : '<span class="ac-av" aria-hidden="true">' + esc(initials(u.name)) + '</span>'; });
  }
  // One photo per account: an alum's is also the one on the Alumni page, so its intro says so.
  function photoSec(u) {
    return sec('Your <i>photo</i>', u.kind === 'alumni' ? 'Needed for a public profile. A clear, friendly head-and-shoulders photo works best; we crop it square.' : 'Shown on your account page and on your account button at the top of the site. Only you and Industry Relations can see it. A clear head-and-shoulders photo works best; we crop it square.',
      '<div class="ax-photo">' + avatar(u, 'Your photo') +
      '<div class="acts"><input type="file" id="up-photo" accept="image/jpeg,image/png,image/webp" data-ax-photo="1"><label class="btn' + (u.photo ? '' : ' solid') + '" for="up-photo">' + (u.photo ? 'Replace photo' : 'Upload photo') + '</label>' + (u.photo ? '<button class="chip" type="button" data-ax="photo-del">Remove</button>' : '') + '</div></div><span class="ac-err" id="photo-err" aria-live="polite"></span>');
  }
  function sec(h2, intro, inner, priv, id) { return '<section' + (id ? ' id="' + id + '"' : '') + ' class="ac-sec' + (priv ? ' ph-no-capture" data-ci-private>' : '">') + '<h2>' + h2 + '</h2>' + (intro ? '<p class="muted">' + intro + '</p>' : '') + inner + '</section>'; }
  function empty(t, d, btn) { return '<div class="ac-empty"><b>' + t + '</b>' + (d ? '<p style="margin:0">' + d + '</p>' : '') + (btn ? '<div style="margin-top:12px">' + btn + '</div>' : '') + '</div>'; }
  function stat(v, label, sub, href, due) { return '<a class="ac-stat' + (due ? ' is-due' : '') + '" href="' + href + '"><span class="v tabnum">' + v + '</span><b>' + esc(label) + '</b>' + (sub ? '<span class="small">' + esc(sub) + '</span>' : '') + '</a>'; }

  /* My Expo next to the other sign-ups (spec 38): a card linking to the My Expo page, once GET /expo/me says the person
     takes part in the current Expo, until the Expo ends. Asked once per page load; nothing shows while it's on its way or if it fails. */
  function expoOver() { var x = CI.expo; return !x || (x.end && Date.now() / 1000 > x.end); }
  var MYX = null, MYX_LOADING = false;
  function loadMyExpo() {
    if (MYX || MYX_LOADING || expoOver() || !ROUTES['expo-my']) return;
    MYX_LOADING = true;
    api('expo/me').then(function (d) { MYX = d || {}; }).catch(function () { MYX = {}; }).then(function () {
      MYX_LOADING = false;
      if (MYX.taking_part && TAB === 'overview' && $('#ac-body')) renderTab();
    });
  }
  function myExpoCard() {
    loadMyExpo();
    if (!MYX || !MYX.taking_part || expoOver()) return '';
    var x = CI.expo || {};
    return '<div id="ac-myexpo">' + sec('My <i>Expo</i>', 'Your day at ' + esc(x.title || 'the Illinois Design Expo') + ', in time order: what you chose from the Program, your Workshop Places, and anything you present or review.',
      '<p style="margin:0"><a class="btn solid" href="' + esc(ROUTES['expo-my']) + '">Open My Expo ' + ARR + '</a></p>') + '</div>';
  }

  /* Return Invitations: the one promotional switch (R14). D.user.expoInvites is true while invitations are on. */
  function expoInvitesCard() {
    if (!D || !D.user || D.user.kind === 'admin') return '';
    return sec('Illinois Design <i>Expo</i>', '', '<label class="ac-check"><input type="checkbox" id="f-expo-inv"' + (D.user.expoInvites === false ? ' checked' : '') + '><span>Don’t invite me to future Illinois Design Expos</span></label>' +
      '<p class="small muted" style="margin:6px 0 0">We only email an invitation to the next Expo if you took part in the last one. Everything else about an Expo you’re part of still reaches you.</p>');
  }
  document.addEventListener('change', function (e) {
    var t = e.target; if (!t || t.id !== 'f-expo-inv') return;
    var out = t.checked; t.disabled = true;
    api('me/expo-invites', { body: { out: out } }).then(function (d) {
      D.user.expoInvites = !d.out; t.disabled = false; t.checked = !!d.out; t.defaultChecked = t.checked; // saved: not a change to keep (Q29)
      toast(d.out ? '<b>Saved.</b> We won’t invite you to future Expos.' : '<b>Saved.</b> We may invite you to future Expos.');
    }).catch(function (er) { t.disabled = false; t.checked = !out; toast('<b>Not saved.</b> ' + esc(er.message)); });
  });

  function overviewTab() {
    var u = D.user, k = u.kind;
    var up = D.signups.filter(function (s) { return !s.past; });
    var adv = D.advising.filter(function (a) { return a.start * 1000 > Date.now() && (a.status === 'pending' || a.status === 'confirmed'); });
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
    if (u.senior) steps.unshift([!!p.personal_email && p.personal_email_ok !== false, p.personal_email ? 'Confirm your personal email (we emailed it a link)' : 'Add a personal email before you graduate', '<a class="btn" href="#profile">' + (p.personal_email ? 'Check it' : 'Add it') + '</a>']);
    var done = steps.filter(function (s) { return s[0]; }).length;
    var progs = u.major === 'id' ? ['Industrial Design', 'ID + GD'] : u.major === 'gd' ? ['Graphic Design', 'ID + GD', 'UI/UX & Digital Product'] : null;
    // the Site tour (tour.js, loaded only for an account with a tour): its offer first, and Take the tour after the count
    var tour = k === 'student' && window.CI_TOUR ? window.CI_TOUR : null;
    var rec = (JOBS || []).filter(function (j) { return (!progs || progs.indexOf(j.program) > -1) && D.saved.indexOf(j.key) < 0; }).sort(function (a, b) { return (b.found || 0) - (a.found || 0); }).slice(0, 3);
    return (tour ? tour.offerCard() : '') + '<div class="ac-stats">' + stat(JOBS_LOADED && JOBS && JOBS.length ? D.saved.filter(jobByKey).length : D.saved.length, 'Saved jobs', '', '#saved') + stat(active.length, 'Active applications', ints ? ints + ' interviewing' : '', '#apps') + stat(up.length, 'Event sign-ups', '', '#events') + stat(adv.length, 'Advising', adv.length ? 'upcoming' : 'none booked', '#advising') + '</div>' + myExpoCard() + expoInvitesCard() +
      '<div class="ac-two">' + (steps.length ? sec('Next <i>steps</i>', done + ' of ' + steps.length + ' done.' + (tour ? ' ' + tour.link() : ''), '<ol class="ac-steps">' + steps.map(function (s, i) { return '<li class="' + (s[0] ? 'is-done' : '') + '"><span><span class="ac-dot">' + (s[0] ? '✓' : i + 1) + '</span>' + esc(s[1]) + '</span>' + (s[0] ? '' : s[2]) + '</li>'; }).join('') + '</ol>', false, 'ac-next') : sec('Administrator <i>tools</i>', 'Approve accounts, see sign-ups and check people in from the WordPress dashboard.', '<p style="margin:0;display:flex;flex-wrap:wrap;gap:10px"><a class="btn solid" href="' + esc(ACCT.admin) + '">Accounts ' + ARR + '</a><a class="btn" href="' + esc(String(ACCT.admin || '').replace('cic-accounts', 'cic-signups')) + '">Event sign-ups</a></p>')) +
      sec('New <i>roles</i>', progs ? 'Recent roles for ' + esc(u.majorLabel) + ' students that you haven’t saved.' : 'Recent roles you haven’t saved.', !JOBS_LOADED ? '<p class="muted">Loading roles…</p>' : rec.length ? '<div class="ac-list">' + rec.map(function (j) { return jobRow(j, true); }).join('') + '</div><p style="margin:16px 0 0"><a class="link" href="' + esc(ROUTES.jobs || '#') + '">All open roles ' + ARR + '</a></p>' : empty('Nothing new right now.', 'Check the job board for everything that’s open.', '<a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Open roles</a>')) + '</div>';
  }
  /* ---------- Administrator dashboard ---------- */
  var A = null, A_LOADING = false;
  function loadAdmin(force) {
    if (A_LOADING || (A && !force)) return; A_LOADING = true;
    api('me/admin').then(function (d) { A = d; A_LOADING = false; if (D && D.user.kind === 'admin' && TAB !== 'students') renderTab(); else refreshTabs(); })
      .catch(function (e) { A_LOADING = false; var b = $('#ac-body'); if (b) b.innerHTML = '<div class="ac-banner" role="alert"><div><b>The dashboard didn’t load.</b><span>' + esc(e.message) + '</span></div><button class="btn" type="button" data-ac="admin-reload">Try again</button></div>'; });
  }
  function ago(ts) {
    if (!ts) return ''; var d = Math.floor((Date.now() / 1000 - ts) / 86400);
    return d <= 0 ? 'today' : d === 1 ? 'yesterday' : d < 14 ? d + ' days ago' : fmtDate(ts);
  }
  function waitClass(ts) { var d = (Date.now() / 1000 - ts) / 86400; return d >= 3 ? ' style="color:var(--orange-ink);font-weight:600"' : ''; }
  function qRow(q) {
    return '<div class="ac-item"><div><div class="meta"><b>' + esc(q.type) + '</b><span' + waitClass(q.since) + '>Waiting since ' + esc(ago(q.since)) + '</span></div><h3>' + esc(q.name) + '</h3>' + (q.detail ? '<p class="muted">' + esc(q.detail) + '</p>' : '') + '</div>' +
      '<div class="ac-acts"><a class="btn" href="' + esc(q.url) + '">Review ' + ARR + '</a></div></div>';
  }
  function advRow(a, pending) {
    return '<div class="ac-item"><div><div class="meta"><b>' + esc(a.when) + '</b>' + (a.type === 'meeting' ? '<span class="muted">Meeting' + (a.org ? ' · ' + esc(a.org) : '') + '</span>' : '') + (a.format ? '<span class="muted">' + esc(a.format) + '</span>' : '') + '</div><h3>' + esc(a.name) + '</h3><p class="muted">' + esc(a.topic) + (a.email ? ' · <a class="link" href="mailto:' + esc(a.email) + '">' + esc(a.email) + '</a>' : '') + '</p></div>' +
      '<div class="ac-acts">' + (pending ? '<a class="btn solid" href="' + esc(a.confirm) + '" target="_blank" rel="noopener">Confirm</a><a class="chip" href="' + esc(a.decline) + '" target="_blank" rel="noopener">Decline</a>' : '<span class="small muted">Confirmed</span>') + '</div></div>';
  }
  function evRow(e) {
    var full = e.cap && e.confirmed >= e.cap;
    return '<div class="ac-item"><div><div class="meta"><b>' + esc(e.when) + '</b>' + (e.loc ? '<span class="muted">' + esc(e.loc) + '</span>' : '') + '</div><h3>' + esc(e.title) + '</h3><p class="muted">' + e.confirmed + (e.cap ? ' of ' + e.cap : '') + ' signed up' + (e.waitlist ? ' · ' + e.waitlist + ' on the waitlist' : '') + (full ? ' · full' : '') + '</p></div>' +
      '<div class="ac-acts"><a class="btn" href="' + esc(e.url) + '">People &amp; check-in ' + ARR + '</a></div></div>';
  }
  /* WordPress Home's Coming up and My tasks rows (GET me/admin's coming.rows and tasks.rows), in the account page's look. */
  function comingRow(r) {
    return '<div class="ac-item"><div><div class="meta"><b>' + esc(r.day) + (r.time ? ' · ' + esc(r.time) : '') + '</b><span class="muted">' + esc(r.kind) + '</span></div>' +
      '<h3><a class="link" href="' + esc(r.url) + '">' + esc(r.title) + '</a></h3>' + (r.people == null ? '' : '<p class="muted">' + (r.people === 1 ? '1 person' : esc(r.people) + ' people') + '</p>') + '</div></div>';
  }
  var URGENCY = { overdue: 'pending', today: 'confirmed', later: 'closed' }; // the pill for a task's due line: orange, navy, grey
  function taskRow(t) {
    return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + (URGENCY[t.urgency] || 'closed') + '">' + esc(t.line) + '</span>' + (t.about ? '<span class="muted">' + esc(t.about) + '</span>' : '') + '</div>' +
      '<h3><a class="link" href="' + esc(t.url) + '">' + esc(t.title) + '</a></h3></div></div>';
  }
  function inqRow(q) { return '<div class="ac-item"><div><div class="meta">' + (q.new ? '<span class="ac-pill pending">New</span>' : '') + '<span class="muted">' + esc(ago(q.at)) + '</span></div><h3>' + esc(q.title) + '</h3></div><div class="ac-acts"><a class="chip" href="' + esc(q.url) + '" aria-label="Open ' + esc(q.title) + '">Open</a></div></div>'; }
  function adminTab(t) {
    if (!A) return '<p class="muted">Loading the dashboard…</p>';
    var q = A.queue, adv = A.advising, ev = A.events, links = A.links;
    var allAcc = '<a class="link" href="' + esc(ACCT.review || ACCT.admin) + '">Everything in Needs review ' + ARR + '</a>';
    if (t === 'review') {
      return sec('To <i>review</i>', 'New accounts, Employer Partner requests, jobs and proposals waiting for your decision, oldest first. Review opens the decision in WordPress.',
        q.length ? '<div class="ac-list">' + q.map(qRow).join('') + '</div><p style="margin:16px 0 0">' + allAcc + '</p>' : empty('All caught up.', 'New requests appear here when they need a decision.', '<a class="btn" href="' + esc(ACCT.admin) + '">Accounts ' + ARR + '</a>'));
    }
    if (t === 'advising') {
      return sec('Waiting for <i>confirmation</i>', 'Times students requested. Confirm sends them a calendar invite; decline lets them know and frees the time.',
        adv.pending.length ? '<div class="ac-list">' + adv.pending.map(function (a) { return advRow(a, true); }).join('') + '</div>' : empty('No requests waiting.', '', '')) +
        sec('Coming <i>up</i>', 'Confirmed appointments in the next three weeks.', adv.upcoming.length ? '<div class="ac-list">' + adv.upcoming.map(function (a) { return advRow(a, false); }).join('') + '</div>' : empty('Nothing booked yet.', '', '')) +
        sec('Recent <i>inquiries</i>', esc(String(A.inquiries.new)) + ' not answered yet. Replies go by email; these open the full message.',
          A.inquiries.recent.length ? '<div class="ac-list">' + A.inquiries.recent.map(inqRow).join('') + '</div>' : empty('No inquiries yet.', '', '')) +
        '<p style="margin:0"><a class="link" href="' + esc(links[4][2]) + '">Advising requests and settings ' + ARR + '</a></p>';
    }
    if (t === 'events') {
      return sec('Event <i>sign-ups</i>', 'Upcoming events people have signed up for. Open one to see who’s coming, manage the waitlist and check people in.',
        ev.length ? '<div class="ac-list">' + ev.map(evRow).join('') + '</div>' : empty('No sign-ups for upcoming events.', 'Sign-ups open on any event that allows them; set limits in Events Calendar.', '<a class="btn" href="' + esc(links[3][2]) + '">Event sign-ups ' + ARR + '</a>'));
    }
    if (t === 'tools') {
      return sec('<i>Shortcuts</i>', 'The WordPress screens you use most.', '<div class="ac-tools">' + links.map(function (l) { return '<a href="' + esc(l[2]) + '"><b>' + esc(l[0]) + ' ' + ARR + '</b><span>' + esc(l[1]) + '</span></a>'; }).join('') + '</div>');
    }
    // overview: WordPress Home's Needs attention, Coming up and My tasks (the same data), then the account page's own sections
    var ac = A.accounts, m = A.measures, at = A.attention || [], co = A.coming || { rows: [], all: '' }, tk = A.tasks;
    var allEv = esc(co.all);
    return '<section id="ac-attn" aria-labelledby="ac-attn-h"><h2 class="screen-reader-text" id="ac-attn-h">Needs attention</h2><div class="ac-stats">' +
        at.map(function (c) { return stat(esc(c.n), c.label, c.sub, esc(c.tab ? '#' + c.tab : c.url), c.n > 0); }).join('') + '</div></section>' +
      '<div class="ac-two">' +
        sec('Needs your <i>decision</i>', q.length ? 'Oldest first.' : '', q.length ? '<div class="ac-list">' + q.slice(0, 5).map(qRow).join('') + '</div>' + (q.length > 5 ? '<p style="margin:16px 0 0"><a class="link" href="#review">All ' + q.length + ' ' + ARR + '</a></p>' : '') : empty('All caught up.', 'Nothing is waiting for a decision.', '')) +
        '<div id="ac-coming">' + sec('Coming <i>up</i>', '', co.rows.length ? '<div class="ac-list">' + co.rows.map(comingRow).join('') + '</div><p style="margin:16px 0 0"><a class="link" href="' + allEv + '">All events ' + ARR + '</a></p>' :
          empty('No Events, Expo or Advising appointments coming up.', '', '<a class="btn" href="' + allEv + '">All events ' + ARR + '</a>')) + '</div>' +
      '</div>' +
      (tk ? '<div id="ac-tasks">' + sec('My <i>tasks</i>', '', tk.rows.length ? '<div class="ac-list">' + tk.rows.map(taskRow).join('') + '</div><p style="margin:16px 0 0"><a class="link" href="' + esc(tk.all) + '">All my tasks' + (tk.due > 6 ? ' (' + esc(tk.due) + ' due)' : '') + ' ' + ARR + '</a></p>' :
        empty('Nothing due this week.', '', '<a class="btn" href="' + esc(tk.all) + '">All my tasks ' + ARR + '</a>')) + '</div>' : '') +
      '<div class="ac-two">' +
        sec('<i>Accounts</i>', ac.new + ' approved in the last 30 days.', '<dl class="ac-dl">' + [['Students', ac.students], ['Faculty', ac.faculty], ['Partners', ac.partners], ['Alumni', ac.alumni]].map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + x[1] + '</dd></div>'; }).join('') + '</dl><p style="margin:16px 0 0"><a class="link" href="' + esc(links[0][2]) + '">Accounts ' + ARR + '</a></p>') +
        sec('Measures of <i>success</i>', 'Since ' + esc(m.since || 'August 1') + '.', '<dl class="ac-dl">' + (m.rows || []).map(function (x) { return '<div><dt>' + esc(x[0]) + '</dt><dd>' + esc(String(x[1])) + '</dd></div>'; }).join('') + '</dl><p style="margin:16px 0 0"><a class="link" href="' + esc(links[1][2]) + '">Reports ' + ARR + '</a></p>') +
      '</div>' +
      sec('Recent <i>activity</i>', 'The latest account activity (sign-ins and views left out).', A.activity.length ? '<div class="ac-list">' + A.activity.map(function (x) {
        return '<div class="ac-item"><div><div class="meta"><b>' + esc(x.what) + '</b><span class="muted">' + esc(ago(x.at)) + (x.by ? ' · by ' + esc(x.by) : '') + '</span></div>' + (x.who ? '<p style="margin:2px 0 0">' + (x.url ? '<a class="link" href="' + esc(x.url) + '">' + esc(x.who) + '</a>' : esc(x.who)) + (x.detail ? ' · <span class="muted">' + esc(x.detail) + '</span>' : '') + '</p>' : (x.detail ? '<p class="muted" style="margin:2px 0 0">' + esc(x.detail) + '</p>' : '')) + '</div></div>';
      }).join('') + '</div>' : empty('Nothing yet.', '', '')) +
      sec('<i>Shortcuts</i>', '', '<div class="ac-tools">' + links.slice(0, 6).map(function (l) { return '<a href="' + esc(l[2]) + '"><b>' + esc(l[0]) + ' ' + ARR + '</b><span>' + esc(l[1]) + '</span></a>'; }).join('') + '</div><p style="margin:16px 0 0"><a class="link" href="#tools">All shortcuts ' + ARR + '</a></p>');
  }
  function jobRow(j, rec) {
    var saved = D.saved.indexOf(j.key) > -1, tracked = D.apps.filter(function (a) { return a.key === j.key; })[0];
    return '<div class="ac-item"><div><div class="meta">' + tag(j) + '<b>' + esc(j.type) + '</b><span class="muted">' + (j.applyBy ? 'Apply by ' + esc(fmtDate(isoDay(j.applyBy))) : 'Rolling') + '</span></div><h3>' + esc(j.title) + '</h3><p class="muted">' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</p></div>' +
      '<div class="ac-acts">' + (safeUrl(j.link) ? '<a class="chip" href="' + esc(safeUrl(j.link)) + '" target="_blank" rel="noopener">Posting ↗</a>' : '') +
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
        return '<div class="ac-item" id="app-' + esc(a.id) + '"><div><div class="meta"><span class="muted">' + esc(fmtDate(a.date)) + '</span>' + (safeUrl(a.link) ? '<a class="link small" href="' + esc(safeUrl(a.link)) + '" target="_blank" rel="noopener">Posting ↗</a>' : '') + '</div><h3>' + esc(a.title) + '</h3><p class="muted">' + esc(a.company) + '</p>' +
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
  /* Portfolio reviews: the Review Events this person signed up to review at (the times are chosen on each event's page). */
  var REV_STATUS = { approved: 'Approved', pending: 'Waiting for staff', declined: 'Not accepted', withdrawn: 'Withdrawn' };
  var REVEDIT = 0;
  /* A student's Review Session: the Reviewer, the time, where, what they share, and Edit / Cancel. */
  function revSessionItem(x) {
    if (x.status === 'cancelled') { // its Reviewer cancelled: say so and link to the times
      return '<div class="ac-item rev-session rev-cancelled" id="rs-' + x.id + '"><div><div class="meta"><span class="ac-pill declined">Cancelled by the reviewer</span><span class="eyebrow">' + esc(x.when) + '</span></div>' +
        '<h3>' + esc(x.reviewer) + '</h3><p class="small muted">' + esc(x.event) + '</p></div>' +
        '<div class="ac-acts"><a class="btn hot rev-rebook" href="' + esc(x.rebook || x.eventUrl) + '">Book another time ' + ARR + '</a></div></div>';
    }
    var h = '<div class="ac-item rev-session" id="rs-' + x.id + '"><div><div class="meta"><span class="ac-pill confirmed">Booked</span><span class="eyebrow">' + esc(x.when) + '</span></div>' +
      '<h3>' + esc(x.reviewer) + (x.org ? ' <span class="muted small">' + esc(x.org) + '</span>' : '') + '</h3>' +
      '<p class="small muted">' + esc(x.event) + ' · ' + esc(x.where) + '</p>' +
      (x.zoom && /^https:\/\//i.test(x.zoom) ? '<p class="small"><a class="link rev-zoom" href="' + esc(x.zoom) + '" target="_blank" rel="noopener noreferrer">Join on Zoom</a></p>' : '') +
      (x.areas && x.areas.length ? '<p class="small muted">Feedback on: ' + esc(x.areas.join(', ')) + '</p>' : '') +
      (x.note ? '<p class="small" style="white-space:pre-wrap"><b>Your note:</b> ' + esc(x.note) + '</p>' : '') +
      (x.notes ? '<div class="rev-notes"><p class="small"><b>Notes from ' + esc(x.reviewer) + ':</b></p><p class="small" style="white-space:pre-wrap">' + esc(x.notes) + '</p></div>' : '') +
      '<p class="small muted">' + (x.pdf ? 'Sharing your portfolio PDF. ' : '') + (x.url && /^https:\/\//i.test(x.url) ? 'Sharing <a class="link" href="' + esc(x.url) + '" target="_blank" rel="noopener noreferrer">your link</a>.' : '') + '</p></div>' +
      '<div class="ac-acts">' + (x.canEdit ? '<button class="btn rev-edit" type="button" data-ac="rev-edit" data-id="' + x.id + '">Edit</button>' : '') +
      (x.canCancel ? '<button class="btn rev-cancel" type="button" data-ac="rev-cancel" data-id="' + x.id + '">Cancel</button>' : '') + '</div></div>';
    if (REVEDIT === x.id) {
      var has = !!(D.files && D.files.portfolio);
      h += '<form class="ac-form" id="rev-edit-f" data-id="' + x.id + '" novalidate>' +
        field('note', 'What you want feedback on', { req: 1, rows: 3, value: x.note, hint: '1,000 characters at most' }) +
        field('url', 'A link to your portfolio', { type: 'url', value: x.url, hint: 'Starts with https://' }) +
        (has ? '<label class="rev-pdf"><input type="checkbox" name="pdf"' + (x.pdf ? ' checked' : '') + '> Use my portfolio PDF</label>' : '<p class="small muted">You haven’t uploaded a portfolio PDF. Add one on the Profile tab to share it.</p>') +
        '<p class="err rev-err" data-err="pdf" aria-live="polite"></p>' +
        '<div class="ax-row"><button class="btn hot" type="submit">Save ' + ARR + '</button><button class="link small" type="button" data-ac="rev-edit-cancel">Cancel</button></div></form>';
    }
    return h;
  }
  /* Portfolio reviews: a student's booked Review Sessions, and the Review Events a Reviewer signed up to review at (with the students booked with them). */
  function reviewsTab() {
    var all = (D.reviews || {}).reviewing || [], up = all.filter(function (x) { return !x.past; }), past = all.filter(function (x) { return x.past; });
    var mine = (D.reviews || {}).sessions || [], out = '';
    if (mine.length) {
      var soon = mine.filter(function (x) { return !x.past; }), done = mine.filter(function (x) { return x.past; });
      out += sec('Your <i>reviews</i>', 'The times you booked. You can change what you share until a review starts, and cancel until booking closes.',
        soon.length ? '<div class="ac-list">' + soon.map(revSessionItem).join('') + '</div>' : empty('No upcoming reviews.', '', '<a class="btn" href="' + esc(ROUTES.reviews || '#') + '">Portfolio reviews ' + ARR + '</a>'));
      if (done.length) out += sec('Past', '', '<div class="ac-list">' + done.map(revSessionItem).join('') + '</div>');
      if (!all.length) return out;
    }
    var booked = function (x) {
      return (x.sessions || []).length ? '<div class="rev-booked ph-no-capture" data-ci-private><p class="small"><b>Booked with you</b></p>' + x.sessions.map(function (b) {
        return '<div class="rev-session"><p style="margin:6px 0 0"><b>' + esc(b.when) + '</b> · ' + esc(b.student) + (b.areas && b.areas.length ? ' · ' + esc(b.areas.join(', ')) : '') + '</p>' +
          (b.note ? '<p class="small muted" style="margin:2px 0 0;white-space:pre-wrap">' + esc(b.note) + '</p>' : '') +
          (b.zoom && /^https:\/\//i.test(b.zoom) ? '<p class="small" style="margin:2px 0 0"><a class="link rev-zoom" href="' + esc(b.zoom) + '" target="_blank" rel="noopener noreferrer">Join on Zoom</a></p>' : '') +
          '<p class="small" style="margin:2px 0 0">' + (b.url && /^https:\/\//i.test(b.url) ? '<a class="link" href="' + esc(b.url) + '" target="_blank" rel="noopener noreferrer">Their link</a> ' : '') +
          (b.portfolio ? '<a class="link rev-portfolio" href="' + esc(b.portfolio) + '" target="_blank" rel="noopener">Portfolio PDF</a> ' : '') +
          (b.needTerms ? '<span class="muted">To open their portfolio, agree to the student information terms on the <a class="link" href="#students">Students</a> tab.</span> ' : '') +
          (b.canCancel ? '<button class="link rev-rcancel" type="button" data-ac="rev-rcancel" data-id="' + b.id + '">Cancel this review</button>' : '') + '</p></div>';
      }).join('') + '</div>' : '';
    };
    var item = function (x) {
      return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + esc(x.status) + '">' + esc(REV_STATUS[x.status] || x.status) + '</span><span class="eyebrow">' + esc(x.when) + '</span></div><h3>' + esc(x.title) + '</h3>' +
        '<p class="small muted">' + x.times + (x.times === 1 ? ' time offered' : ' times offered') + '</p>' + booked(x) + '</div>' +
        '<div class="ac-acts"><a class="btn" href="' + esc(x.url) + '">' + (x.past ? 'Event page' : 'Choose times') + ' ' + ARR + '</a></div></div>';
    };
    out += sec('Your <i>sign-ups</i>', 'The portfolio reviews you offered to give. Open one to choose or change your times.',
      up.length ? '<div class="ac-list">' + up.map(item).join('') + '</div>' : empty('No upcoming sign-ups.', 'Sign up from a review’s own page.', '<a class="btn" href="' + esc(ROUTES.reviews || '#') + '">Portfolio reviews ' + ARR + '</a>'));
    if (past.length) out += sec('Past', '', '<div class="ac-list">' + past.map(item).join('') + '</div>');
    return out;
  }
  var MEET_KINDS = ['employer', 'community', 'alumni']; // they book meetings; students book career advising
  var ADV_LABEL = { pending: 'Waiting for confirmation', confirmed: 'Confirmed', declined: 'Declined', expired: 'Not confirmed in time', cancelled: 'Cancelled' };
  var MOVE = { id: 0, slots: null, err: '' };
  function advItem(a) {
    var fmt = a.format === 'virtual' ? 'Virtual' : a.format ? 'In person' : '';
    var h = '<div class="ac-item" id="adv-' + a.id + '"><div><div class="meta"><span class="ac-pill ' + esc(a.status) + '">' + esc(ADV_LABEL[a.status] || a.status) + '</span><span class="muted">' + esc([a.type === 'meeting' ? 'Meeting' : '', a.topic, fmt].filter(Boolean).join(' · ')) + '</span></div><h3>' + esc(a.when) + '</h3>' +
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
    if (!days.length) return '<div class="ac-move">' + (MOVE.err ? '<p class="ac-err" role="alert">' + esc(MOVE.err) + '</p>' : '') + '<p style="margin:0 0 10px">No other times are open right now.</p><button class="btn" type="button" data-ac="adv-move-close">Keep this time</button></div>';
    var d0 = MOVE.day || days[0].date, day = days.filter(function (d) { return d.date === d0; })[0] || days[0];
    return '<form class="ac-move" id="ac-move-f" data-id="' + a.id + '" novalidate><p style="margin:0 0 10px"><b>Pick a new time.</b> Your current time is released and the new one goes to Industry Relations to confirm.</p><div class="form-grid">' +
      field('mv-day', 'Day', { options: days.map(function (d) { return [d.date, d.label]; }), value: day.date }) +
      field('mv-ts', 'Time', { options: day.slots.filter(function (s) { return s.ts !== a.start; }).map(function (s) { return [s.ts, s.label]; }) }) + '</div>' +
      (MOVE.err ? '<p class="ac-err" role="alert">' + esc(MOVE.err) + '</p>' : '') +
      '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px"><button class="btn solid" type="submit">' + (a.type === 'meeting' ? 'Move my meeting' : 'Move my appointment') + '</button><button class="btn" type="button" data-ac="adv-move-close">Keep this time</button></div></form>';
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
    // students: career advising, no inquiries; employer partners, community partners and alumni: meetings and inquiries; faculty: inquiries
    var k = D.user.kind, out = '', mtg = MEET_KINDS.indexOf(k) > -1;
    if (k !== 'faculty') {
      var mine = D.advising.filter(function (a) { return mtg ? a.type === 'meeting' : a.type !== 'meeting'; });
      var cur = mine.filter(function (a) { return a.canChange; }), old = mine.filter(function (a) { return !a.canChange; });
      var book = mtg ? (ROUTES.contact || '#') + '#meeting' : (ROUTES.advising || '#');
      out += sec(mtg ? 'Your <i>meetings</i>' : 'Career <i>advising</i>', mtg ? 'Your upcoming meetings with Industry Relations. Change the time or cancel here; Industry Relations is told either way.' : 'Your upcoming appointments. Change the time or cancel here; Industry Relations is told either way.',
        (cur.length ? '<div class="ac-list">' + cur.map(advItem).join('') + '</div>' : mtg ? empty('No upcoming meetings.', 'Book time with Industry Relations about recruiting, sponsored projects, the career fair, giving or mentoring.') : empty('No upcoming appointments.', 'Book a one-on-one for resumes, portfolios, internship credit or offers.')) +
        '<p style="margin:16px 0 0"><a class="btn solid" href="' + esc(book) + '">' + (mtg ? 'Book a meeting' : 'Book a time') + ' ' + ARR + '</a></p>');
      if (old.length) out += sec('Past and <i>cancelled</i>', '', '<div class="ac-list">' + old.map(advItem).join('') + '</div>');
    }
    if (k === 'student' || k === 'faculty') return out; // inquiries are for partners and alumni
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
    return photoSec(u) + sec('Your <i>profile</i>', 'Only you and Industry Relations can see this until you choose to share it below.',
      '<form class="ac-form" id="ac-prof" novalidate>' +
      '<dl class="ac-dl"><dt>Name</dt><dd>' + esc(u.name) + ' <span class="small muted">(from Illinois Login)</span></dd><dt>NetID</dt><dd>' + esc(u.netid) + '</dd><dt>Email</dt><dd>' + esc(u.email) + '</dd></dl>' +
      '<div class="form-grid">' + field('major', 'Major', { options: MAJOR_OPTS, value: u.major }) + field('gradYear', 'Expected graduation year', { options: years(THIS_YEAR - 1, THIS_YEAR + 7), value: u.gradYear || THIS_YEAR }) + '</div>' +
      field('majorOther', 'Your major', { value: u.majorOther, hidden: u.major !== 'other' }) +
      field('about', 'About you', { rows: 3, value: p.about, ph: 'A few sentences about the work you do and what you’re looking for.' }) +
      field('experience', 'Experience', { rows: 4, value: p.experience, ph: 'Internships, jobs, studio projects, sponsored work…' }) +
      field('education', 'Education', { rows: 2, value: p.education, ph: 'e.g. BFA Industrial Design, University of Illinois Urbana-Champaign, 2027' }) +
      '<div class="form-grid">' + field('portfolio', 'Portfolio website', { type: 'url', value: p.portfolio, ph: 'https://' }) + field('phone', 'Phone', { type: 'tel', value: p.phone, hint: 'Optional', ac: 'tel' }) + '</div>' +
      field('personal_email', 'Personal email', { type: 'email', value: p.personal_email, ac: 'email', hint: p.personal_email && p.personal_email_ok === false ? 'Not confirmed yet: use the link we emailed to it' : (u.senior ? 'Add one before you graduate' : 'Keeps your account after graduation'), ph: 'name@gmail.com' }) +
      '<button class="btn solid" type="submit">Save profile</button></form>') +
      sec('Resume and <i>portfolio</i>', 'Stored privately. Only you and Industry Relations can open them, unless you share them below.', '<div style="display:flex;flex-direction:column;gap:12px">' + fileRow('resume') + fileRow('portfolio') + '</div><span class="ac-err" id="file-err" aria-live="polite"></span>') +
      ciSection() +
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
  // Both change D at once, so the tab can be drawn before the server answers. On a failure they put back what was
  // there (unless a later save has replaced it) and resolve to false; callers then draw the tab again.
  function saveApps(apps, msg) {
    var was = D.apps;
    D.apps = apps;
    return api('me/apps', { body: { apps: apps } }).then(function (d) { D.apps = d.apps; if (msg) toast(msg); refreshTabs(); return true; })
      .catch(function (e) { if (D.apps === apps) D.apps = was; toast(esc(e.message)); refreshTabs(); return false; });
  }
  function saveSaved(saved) {
    var was = D.saved;
    D.saved = saved;
    try { localStorage.setItem('ci-saved-roles-v2', JSON.stringify(saved)); } catch (e) {}
    return api('me/saved', { body: { saved: saved } }).then(function () { refreshTabs(); return true; }).catch(function (e) {
      if (D.saved === saved) { D.saved = was; try { localStorage.setItem('ci-saved-roles-v2', JSON.stringify(was)); } catch (x) {} }
      toast(esc(e.message)); refreshTabs(); return false;
    });
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ac]'); if (!a) return;
    var act = a.dataset.ac;
    if (act === 'reload') { loadAccount(); return; }
    if (act === 'admin-reload') { A = null; loadAdmin(true); return; }
    if (act === 'edit-setup') { EDIT_SETUP = true; renderAccount(); return; }
    if (act === 'cancel-edit') { EDIT_SETUP = false; renderAccount(); return; }
    if (act === 'save' || act === 'unsave') {
      var k = a.dataset.key, s = D.saved.slice(), ix = s.indexOf(k);
      if (ix > -1) s.splice(ix, 1); else s.push(k);
      saveSaved(s).then(function (ok) { if (ok) toast(ix > -1 ? 'Removed from saved' : '<b>Saved.</b>'); else renderTab(); }); renderTab(); return;
    }
    if (act === 'clear-gone') { saveSaved(D.saved.filter(function (k) { return !!jobByKey(k); })).then(function (ok) { if (!ok) renderTab(); }); renderTab(); return; }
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
      api('me/file/remove', { body: { slot: a.dataset.slot } }).then(function (d) { D = d; toast('File removed.'); renderTab(); }).catch(function (er) { toast(esc(er.message)); });
      return;
    }
    if (act === 'ci-skip') {
      a.disabled = true;
      api('me/career-interests', { body: { asked: true } }).then(function (d) { D = d; renderAccount(); window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === 'ci-remove') {
      var cl = CII.toggle(ciList(), a.dataset.kind, +a.dataset.id, false), was = D.careerInterests;
      D.careerInterests = { pathways: cl.pathways, industries: cl.industries, asked: was.asked, canEdit: was.canEdit }; ciRedraw();
      // only this one is sent, so ticks made in another tab since this page loaded stay; the answer is the list as it now is
      var ck = a.dataset.kind, cid = +a.dataset.id;
      ciChange(ck, cid, false).then(function (d) { if (!ciChange.busy()) { D.careerInterests = d.careerInterests; ciRedraw(); } }, function (er) {
        var now = CII.toggle(ciList(), ck, cid, true); D.careerInterests = { pathways: now.pathways, industries: now.industries, asked: was.asked, canEdit: was.canEdit }; ciRedraw(); toast('<b>That didn’t save.</b> ' + esc(er.message));
      });
      return;
    }
    if (act === 'stop-share') {
      api('me/share', { body: { items: [] } }).then(function (d) { D = d; toast('<b>You’ve stopped sharing.</b> Your profile is private.'); renderTab(); }).catch(function (er) { toast(esc(er.message)); });
      return;
    }
    if (act === 'ev-join') {
      a.disabled = true;
      api('signups', { body: { key: a.dataset.key, ts: +a.dataset.ts } }).then(function () { return api('me'); }).then(function (d) { D = d; var s2 = D.signups.filter(function (x) { return x.key === a.dataset.key && x.ts === +a.dataset.ts; })[0]; toast(s2 && s2.status === 'waitlist' ? '<b>You’re on the waitlist.</b> We’ll email you if a spot opens.' : '<b>You’re signed up.</b> Check your email for details.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === 'rev-edit') { REVEDIT = +a.dataset.id; renderTab(); var nf = $('#f-note'); if (nf) nf.focus(); return; }
    if (act === 'rev-edit-cancel') { REVEDIT = 0; renderTab(); return; }
    if (act === 'rev-cancel' || act === 'rev-rcancel') {
      if (!window.confirm(act === 'rev-cancel' ? 'Cancel this review? Your reviewer will be told, and the time opens up for other students.' : 'Cancel this review? The student will be told, and the time won’t be offered again.')) return;
      a.disabled = true;
      api('reviews/session/' + a.dataset.id, { method: 'DELETE' }).then(function () { return api('me'); }).then(function (d) { D = d; REVEDIT = 0; toast('<b>Cancelled.</b>'); renderAccount(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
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
      var apps = D.apps.map(function (x) { return x.id === t.dataset.stage ? Object.assign({}, x, { stage: t.value }) : x; });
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
  // tracker notes are saved 700 ms after typing stops, and at once when the page is hidden or closed (audit Q31)
  var noteT = null, noteV = {};
  function saveNotes(leaving) {
    clearTimeout(noteT); noteT = null;
    var v = noteV; noteV = {};
    if (!Object.keys(v).length || !D) return;
    var apps = D.apps.map(function (x) { return Object.prototype.hasOwnProperty.call(v, x.id) ? Object.assign({}, x, { notes: v[x.id] }) : x; });
    if (leaving) { D.apps = apps; api('me/apps', { body: { apps: apps }, keepalive: true }).catch(function () {}); } // the page may be gone before an answer
    else saveApps(apps);
  }
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') saveNotes(true); });
  window.addEventListener('pagehide', function () { saveNotes(true); });
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.closest && t.closest('.field.bad')) { var f = t.closest('.field'); f.classList.remove('bad'); $('.err', f).textContent = ''; }
    if (t.dataset && t.dataset.note) {
      noteV[t.dataset.note] = t.value; clearTimeout(noteT);
      noteT = setTimeout(function () { saveNotes(false); }, 700);
    }
  });

  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f || f.id !== 'rev-edit-f') return;
    e.preventDefault(); clearBad(f);
    var btn = $('[type=submit]', f), pdf = $('input[name=pdf]', f);
    busy(btn, true, 'Saving…');
    api('reviews/session/' + f.dataset.id, { method: 'PATCH', body: { note: val('note'), url: val('url'), pdf: pdf ? pdf.checked : false, areas: ((D.reviews.sessions || []).filter(function (x) { return x.id === +f.dataset.id; })[0] || {}).areas || [] } })
      .then(function () { return api('me'); }).then(function (d) { D = d; REVEDIT = 0; toast('<b>Saved.</b>'); renderTab(); })
      .catch(function (er) { busy(btn, false); var fl = (er.data && er.data.fields) || {}; if (fl.portfolio) { fl.pdf = fl.portfolio; delete fl.portfolio; } showBad(f, fl); if (!Object.keys(fl).length) toast(esc(er.message)); });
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
        .catch(function (er) { busy(btn, false); var fl = (er.data && er.data.fields) || {}; showBad(f, fl); if (!Object.keys(fl).length) toast(esc(er.message)); });
      return;
    }
    if (f.id === 'ac-ci-ask') {
      var cp = ciAskPicked(f);
      busy(btn, true, 'Saving…');
      api('me/career-interests', { body: { pathways: cp.pathways, industries: cp.industries, asked: true } }).then(function (d) { D = d; renderAccount(); window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); toast('<b>Saved.</b> You can change these on the Pathways page.'); })
        .catch(function (er) { busy(btn, false); toast(esc(er.message)); });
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
      api('me/profile', { body: pb }).then(function (d) {
        D = d; busy(btn, false); refreshTabs(); markSaved(f);
        // a new personal email waits for its owner to confirm it: say so under the field and in the message
        var p = D.profile || {}, pending = !!p.personal_email && p.personal_email_ok === false, unsent = pending && !!d.pemailUnsent, h = $('#ff-personal_email .hint');
        if (h) h.textContent = unsent ? 'Not confirmed yet: we couldn’t send a link today. Save again tomorrow to get one' : pending ? 'Not confirmed yet: use the link we emailed to it' : (D.user && D.user.senior ? 'Add one before you graduate' : 'Keeps your account after graduation');
        toast('<b>Profile saved.</b>' + (unsent ? ' We couldn’t email a link to ' + esc(p.personal_email) + ': too many were sent today. Save your profile again tomorrow to get one.' : pending ? ' We emailed a link to ' + esc(p.personal_email) + ' to confirm it.' : ''));
      }).catch(function (er) { busy(btn, false); var fl = (er.data && er.data.fields) || {}; showBad(f, fl); if (!Object.keys(fl).length) toast(esc(er.message)); });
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
      api('me/advising/move', { body: { id: +f.dataset.id, ts: ts } }).then(function (d) { D = d; MOVE = { id: 0, slots: null, err: '' }; toast('<b>Moved.</b> The new time is held for you until Industry Relations confirms it.' + (d.moved_note ? ' ' + esc(d.moved_note) : '')); renderTab(); })
        .catch(function (er) { MOVE.err = er.message; MOVE.slots = null; renderTab(); api('advising').then(function (d) { MOVE.slots = d.days || []; renderTab(); }).catch(function () { MOVE.slots = []; renderTab(); }); });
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
      api('me/delete', { body: { confirm: 'DELETE' } }).then(function (d) { try { localStorage.removeItem('ci-saved-roles-v2'); } catch (x) {} location.href = d.home || '/'; }).catch(function (er) { busy(btn, false); var fl = (er.data && er.data.fields) || {}; showBad(f, fl); if (!Object.keys(fl).length) toast(esc(er.message)); });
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

  /* ================= STAGE 2: partners, alumni, faculty tools ================= */
  var QS = (function () { try { return new URLSearchParams(location.search); } catch (e) { return { get: function () { return null; } }; } })();
  var EXT_ROLES = ACCT.extRoles || { employer: 'Employer Partner', community: 'Community Partner', alumni: 'Alumni' };
  var KIND_LABEL = { admin: 'Industry Relations', student: 'Student account', faculty: 'Faculty account', employer: 'Employer partner', community: 'Community partner', alumni: 'Alumni account' };

  /* ---- Turnstile (bot check) ---- */
  var TS = {};
  function tsBox(id) { return ACCT.tsKey ? '<div class="ax-ts" id="ts-' + id + '"></div><span class="ac-err" data-err="turnstile" aria-live="polite"></span>' : ''; }
  function tsMount(id) {
    if (!ACCT.tsKey) return;
    var el = document.getElementById('ts-' + id); if (!el) return;
    var go = function () {
      if (!window.turnstile) return setTimeout(go, 250);
      try { TS[id] = { w: window.turnstile.render(el, { sitekey: ACCT.tsKey, theme: document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light', callback: function (t) { TS[id].token = t; }, 'expired-callback': function () { TS[id].token = ''; } }), token: '' }; } catch (e) {}
    };
    go();
  }
  function tsToken(id) { return (TS[id] && TS[id].token) || ''; }
  function tsReset(id) { if (TS[id] && window.turnstile) { try { window.turnstile.reset(TS[id].w); } catch (e) {} TS[id].token = ''; } }
  function trap() { return '<div class="ax-trap" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'; }

  /* ---- password rules, shown as people type ---- */
  var PW = ACCT.pwRules || { min: 12, upper: true, lower: true, digit: true, special: true };
  function pwChecks(pw) {
    return [[pw.length >= PW.min, PW.min + '+ characters'], [!PW.upper || /[A-ZÀ-Þ]/.test(pw), 'A capital letter'], [!PW.lower || /[a-zß-ÿ]/.test(pw), 'A lowercase letter'], [!PW.digit || /\d/.test(pw), 'A number'], [!PW.special || /[^A-Za-z0-9À-ÿ]/.test(pw), 'A symbol']];
  }
  function pwField(id, label) {
    return '<div class="field" id="ff-' + id + '"><label for="f-' + id + '">' + esc(label) + ' *</label><div class="ax-pw"><input id="f-' + id + '" name="' + id + '" type="password" autocomplete="new-password" data-pw-rules="' + id + '"><button type="button" class="chip" data-ax="pw-show" data-for="f-' + id + '" aria-pressed="false">Show</button></div>' +
      '<ul class="ax-rules" id="rules-' + id + '" aria-live="polite">' + pwChecks('').map(function (c) { return '<li>' + esc(c[1]) + '</li>'; }).join('') + '</ul><span class="err" aria-live="polite"></span></div>';
  }
  document.addEventListener('input', function (e) {
    var t = e.target; if (!t.dataset || !t.dataset.pwRules) return;
    var ul = document.getElementById('rules-' + t.dataset.pwRules); if (!ul) return;
    ul.innerHTML = pwChecks(t.value).map(function (c) { return '<li class="' + (c[0] ? 'ok' : '') + '">' + (c[0] ? '✓ ' : '') + esc(c[1]) + '</li>'; }).join('');
  });

  /* ================= SIGN IN (partners and alumni) ================= */
  var SI = { step: 'form', email: '', method: '', setup: null, msg: '' };
  var MSGS = {
    verified: ['Email confirmed.', 'Sign in to set up two-step verification. Then Industry Relations reviews your account.'],
    'link-expired': ['That link has expired or was already used.', 'Sign in to continue, or ask for a new link.'],
    '2fa-reset': ['Two-step verification was reset.', 'Sign in with your password to set it up again.'],
    'emp-confirmed': ['Work email confirmed.', 'Industry Relations will review your request.'],
    'pemail-ok': ['Personal email confirmed.', 'It’s how you’ll sign in after you graduate.']
  };
  function partnerCard() {
    var s = SI.step, body = '';
    var note = SI.msg ? '<div class="ac-note" role="status"><span aria-hidden="true">✓</span><span>' + SI.msg + '</span></div>' : '';
    if (s === 'form') {
      body = '<form class="ac-form ax-tight" id="ax-signin" novalidate>' + note +
        field('si-email', 'Email', { type: 'email', ac: 'username', value: SI.email }) +
        '<div class="field" id="ff-si-pw"><label for="f-si-pw">Password</label><div class="ax-pw"><input id="f-si-pw" type="password" autocomplete="current-password"><button type="button" class="chip" data-ax="pw-show" data-for="f-si-pw" aria-pressed="false">Show</button></div><span class="err" aria-live="polite"></span></div>' +
        '<label class="ac-check"><input type="checkbox" id="f-si-remember"><span>Keep me signed in on this device</span></label>' + tsBox('si') + trap() +
        '<div class="ax-row"><button class="btn solid" type="submit">Sign in ' + ARR + '</button><button class="link small" type="button" data-ax="si-forgot">Forgot password?</button></div>' +
        '<p class="small muted" style="margin:6px 0 0">New here? <a class="link" href="' + esc(ACCT.join) + '">Create an account</a>' + (ACCT.extOpen ? '' : ' (by invitation for now)') + '</p></form>';
    } else if (s === 'verify') {
      var app = SI.method === 'app';
      body = '<form class="ac-form ax-tight" id="ax-verify" novalidate>' + note + '<p style="margin:0">' + (app ? 'Enter the 6-digit code from your authenticator app.' : 'We emailed a 6-digit code to <b>' + esc(SI.email) + '</b>. It works for 10 minutes.') + '</p>' +
        field('code', app ? 'Code from your app' : 'Code from your email', { ac: 'one-time-code', extra: ' inputmode="numeric" maxlength="7" pattern="[0-9 ]*"' }) +
        '<div class="ax-row"><button class="btn solid" type="submit">Verify ' + ARR + '</button>' + (app ? '<button class="link small" type="button" data-ax="si-emailcode">Email me a code instead</button>' : '<button class="link small" type="button" data-ax="si-emailcode">Send a new code</button>') + '</div>' +
        '<p class="small muted" style="margin:6px 0 0">' + (app ? 'Lost your phone? ' : 'Can’t get the email? ') + '<button class="link small" type="button" data-ax="si-lost">Reset two-step verification</button> · <button class="link small" type="button" data-ax="si-restart">Start over</button></p></form>';
    } else if (s === 'setup') {
      body = '<div class="ax-tight">' + note + '<p style="margin:0 0 12px"><b>Set up two-step verification.</b> Every sign-in asks for your password and a code, so nobody else can use your account.</p>' +
        '<div class="ax-choice"><button class="ac-role" type="button" data-ax="setup-app"><span class="eyebrow">Recommended</span><b>Authenticator app</b><span class="muted">Google Authenticator, Microsoft Authenticator, 1Password, Duo Mobile or similar.</span></button>' +
        '<button class="ac-role" type="button" data-ax="setup-email"><span class="eyebrow">Fallback</span><b>Code by email</b><span class="muted">We email you a code each time you sign in.</span></button></div>' +
        '<p class="small muted" style="margin:12px 0 0"><button class="link small" type="button" data-ax="si-restart">Start over</button></p></div>';
    } else if (s === 'setup-app') {
      var st = SI.setup || {};
      body = '<form class="ac-form ax-tight" id="ax-setup" novalidate><ol class="ax-steps"><li>Open your authenticator app and add an account.</li><li>Scan this code' + (window.CIQR ? '' : ' (or type the key below)') + ':</li></ol>' +
        '<div class="ax-qr">' + (window.CIQR && st.uri ? window.CIQR(st.uri, { label: 'QR code for your authenticator app' }) : '') + '</div>' +
        '<p class="small" style="margin:0">Can’t scan? Enter this key: <code class="ax-key">' + esc(st.secret || '') + '</code></p>' +
        '<p class="small muted" style="margin:0">On a phone? <a class="link" href="' + esc(st.uri || '#') + '">Open in your authenticator app</a></p>' +
        field('code', 'Then enter the 6-digit code it shows', { ac: 'one-time-code', extra: ' inputmode="numeric" maxlength="7"' }) +
        '<div class="ax-row"><button class="btn solid" type="submit">Turn on two-step verification ' + ARR + '</button><button class="link small" type="button" data-ax="si-setupback">Back</button></div></form>';
    } else if (s === 'setup-email') {
      body = '<form class="ac-form ax-tight" id="ax-setup" novalidate><p style="margin:0">We emailed a 6-digit code to <b>' + esc(SI.email) + '</b>. Enter it to finish.</p>' +
        field('code', 'Code from your email', { ac: 'one-time-code', extra: ' inputmode="numeric" maxlength="7"' }) +
        '<div class="ax-row"><button class="btn solid" type="submit">Turn on email codes ' + ARR + '</button><button class="link small" type="button" data-ax="si-emailcode">Send a new code</button><button class="link small" type="button" data-ax="si-setupback">Back</button></div></form>';
    } else if (s === 'forgot') {
      body = '<form class="ac-form ax-tight" id="ax-forgot" novalidate><p style="margin:0">Enter your email and we’ll send a link to choose a new password.</p>' + field('fg-email', 'Email', { type: 'email', ac: 'username', value: SI.email }) + tsBox('fg') + trap() +
        '<div class="ax-row"><button class="btn solid" type="submit">Send the link</button><button class="link small" type="button" data-ax="si-restart">Back to sign in</button></div></form>';
    } else if (s === 'reset') {
      body = '<form class="ac-form ax-tight" id="ax-reset" novalidate><p style="margin:0">' + (SI.welcome ? '<b>Welcome back as an alum.</b> Choose a password for your account. Next, you’ll sign in and set up two-step verification.' : '<b>Choose a new password.</b>') + '</p>' + pwField('rs-pw', 'New password') + tsBox('rs') + trap() +
        '<div class="ax-row"><button class="btn solid" type="submit">Save new password</button></div></form>';
    } else if (s === 'sent') {
      body = '<div class="ax-tight">' + note + '<div class="ax-row"><button class="btn" type="button" data-ax="si-restart">Back to sign in</button></div></div>';
    }
    return '<div class="ac-card" id="ax-partner"><span class="eyebrow">Partners &amp; alumni</span><h2>Email <i>and password</i></h2>' + body + '</div>';
  }
  function siRender(focus) {
    var c = $('#ax-partner'); if (!c) return;
    var tmp = document.createElement('div'); tmp.innerHTML = partnerCard(); c.replaceWith(tmp.firstChild);
    tsMount('si'); tsMount('fg'); tsMount('rs');
    var f = $(focus || '#ax-partner input:not([type=hidden]):not([name=website]), #ax-partner button.ac-role'); if (f && SI.step !== 'form') f.focus();
  }
  function siRestart(msg) { SI.step = 'form'; SI.msg = msg || ''; siRender(); }
  function siErr(er, f) {
    if (er.data && er.data.restart) { siRestart(esc(er.message)); return; }
    if (er.data && er.data.fields && Object.keys(er.data.fields).length) showBad(f, er.data.fields); else { var e2 = $('.ax-formerr', f); if (!e2) { e2 = document.createElement('p'); e2.className = 'ax-formerr ac-err'; e2.setAttribute('role', 'alert'); f.insertBefore(e2, f.firstChild); } e2.textContent = er.message; }
  }

  /* ================= JOIN (create a partner or alumni account) ================= */
  var JN = { invite: null, done: '' };
  function renderJoin() {
    var me = CI.me, t = QS.get('invite') || '';
    var head = phead('Accounts', 'Create an account', 'For employer partners, community partners and School of Art & Design alumni. Students and faculty sign in with their NetID instead.');
    if (me) { view.innerHTML = head + '<div class="wrap done"><h2>You’re signed in, <i>' + esc(me.first || me.name) + '.</i></h2><div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn solid" href="' + esc(ACCT.account) + '">Your account ' + ARR + '</a><a class="btn" href="' + esc(ACCT.logout) + '">Sign out</a></div></div>'; return; }
    if (JN.done) {
      view.innerHTML = head + '<div class="wrap ac-wrap"><section class="ac-sec"><h2>Check your <i>email</i></h2><p>We sent a link to <b>' + esc(JN.done) + '</b>. Open it to confirm your email (it works for 24 hours), then sign in to set up two-step verification. After that, Industry Relations reviews your account, usually within two business days.</p>' +
        '<form class="ac-form ax-tight" id="ax-resend" novalidate>' + tsBox('rsd') + trap() + '<div class="ax-row"><button class="btn" type="submit">Send the link again</button><a class="link small" href="' + esc(ACCT.signin) + '">Go to sign in</a></div></form></section></div>';
      tsMount('rsd'); return;
    }
    if (t && JN.invite === null) {
      view.innerHTML = head + '<div class="wrap ac-load"><p>Checking your invitation…</p></div>';
      api('auth/invite?t=' + encodeURIComponent(t)).then(function (d) { JN.invite = d; JN.token = t; renderJoin(); }).catch(function (er) { JN.invite = false; JN.inviteErr = er.message; renderJoin(); });
      return;
    }
    var inv = JN.invite || null;
    if (!ACCT.extOpen && !inv) {
      view.innerHTML = head + '<div class="wrap ac-wrap">' + (JN.inviteErr ? '<div class="ac-banner" role="alert"><div><b>Invitation not found</b><span>' + esc(JN.inviteErr) + '</span></div></div>' : '') +
        '<section class="ac-sec"><h2>Opening <i>soon</i></h2><p>Accounts for employer partners, community partners and alumni are opening soon. Right now they’re by invitation only: if you got an invitation email, use the link in it.</p>' +
        '<p style="display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 0"><a class="btn solid" href="' + esc(ROUTES.contact || '#') + '">Ask Industry Relations ' + ARR + '</a><a class="btn" href="' + esc(ACCT.signin) + '">I have an account</a></p></section></div>';
      return;
    }
    var role = inv ? inv.role : (QS.get('role') || '');
    var roleCard = function (k, eyebrow, desc) { return '<label class="ac-role"><input type="radio" name="role" value="' + k + '"' + (role === k ? ' checked' : '') + (inv && inv.role !== k ? ' disabled' : '') + '><span class="eyebrow">' + eyebrow + '</span><b>' + esc(EXT_ROLES[k]) + '</b><span class="muted">' + desc + '</span></label>'; };
    view.innerHTML = head + '<div class="wrap ac-wrap">' +
      (inv ? '<div class="ac-note"><span aria-hidden="true">✉</span><span><b>' + esc(inv.from) + '</b> invited you to join as ' + (inv.role === 'alumni' ? 'an alum' : inv.role === 'employer' ? 'an employer partner' : 'a community partner') + (inv.org ? ' with <b>' + esc(inv.org) + '</b>' : '') + '.</span></div>' : '') +
      '<form class="ac-form" id="ax-join" novalidate>' +
      '<fieldset class="ac-grp" id="ff-role"><legend>I’m… *</legend><div class="ac-roles ax-roles3">' +
      roleCard('employer', 'Company', 'Hire students and alumni, post jobs, propose sponsored projects.') +
      roleCard('community', 'Nonprofit or community group', 'Work with students on projects, events and jobs.') +
      roleCard('alumni', 'School of Art & Design', 'Stay connected, mentor students, save and track jobs.') +
      '</div><span class="err" aria-live="polite"></span></fieldset>' +
      '<div class="form-grid">' + field('first', 'First name', { req: 1, ac: 'given-name' }) + field('last', 'Last name', { req: 1, ac: 'family-name' }) + '</div>' +
      field('email', 'Email', { req: 1, type: 'email', ac: 'email', value: inv ? inv.email : '', hint: role === 'alumni' ? 'A personal email you’ll keep' : 'Your work email, at your organization’s own domain' }) +
      '<div id="ax-pf"' + (role === 'alumni' ? ' hidden' : '') + '><div class="form-grid">' + field('org', role === 'community' ? 'Organization' : 'Company', { req: 1, ac: 'organization', value: inv ? inv.org : '' }) + field('title', 'Job title', { req: 1, ac: 'organization-title' }) + '</div></div>' +
      '<div id="ax-af"' + (role === 'alumni' ? '' : ' hidden') + '><div class="form-grid">' + field('program', 'Program', { req: 1, options: [['id', 'Industrial Design'], ['gd', 'Graphic Design'], ['other', 'Other School of Art & Design program']], blank: 'Choose' }) + field('year', 'Graduation year', { req: 1, options: years(1960, THIS_YEAR).reverse(), blank: 'Choose' }) + '</div></div>' +
      pwField('password', 'Password') +
      '<div><label class="ac-check"><input type="checkbox" id="f-agree"><span>I agree to the <a class="link" href="' + esc(ACCT.privacy) + '" target="_blank" rel="noopener">privacy notice</a> and <a class="link" href="' + esc(ACCT.terms) + '" target="_blank" rel="noopener">terms of use</a>. *</span></label><span class="ac-err" data-err="agree" aria-live="polite"></span></div>' +
      tsBox('jn') + trap() +
      '<p class="small muted" style="margin:0">Next: confirm your email, set up two-step verification, then Industry Relations reviews your account. ' + (role !== 'alumni' ? 'Signing up with a personal email (like Gmail) takes longer to review.' : '') + '</p>' +
      '<div class="ax-row"><button class="btn hot big" type="submit">Create my account ' + ARR + '</button><a class="link small" href="' + esc(ACCT.signin) + '">I already have an account</a></div></form></div>';
    tsMount('jn');
  }
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.name === 'role' && t.closest('#ax-join')) {
      var al = t.value === 'alumni'; $('#ax-pf').hidden = al; $('#ax-af').hidden = !al;
      var lab = $('#ff-org label'); if (lab) lab.firstChild.textContent = t.value === 'community' ? 'Organization' : 'Company';
      var h = $('#ff-email .hint'); if (h) h.textContent = al ? 'A personal email you’ll keep' : 'Your work email, at your organization’s own domain';
      var fr = $('#ff-role'); if (fr) { fr.classList.remove('bad'); $('.err', fr).textContent = ''; }
    }
    if (t.id === 'f-pk' && $('#ax-prop')) { PROP_KIND = t.value; renderTab(); var k = $('#f-pk'); if (k) k.focus(); }
    if (['f-dir-major', 'f-dir-year', 'f-dir-pathway', 'f-dir-industry'].indexOf(t.id) > -1) { DIR.major = val('dir-major'); DIR.year = val('dir-year'); DIR.pathway = val('dir-pathway'); DIR.industry = val('dir-industry'); drawDir(); }
  });
  var dirT = null; // the directory is drawn again once typing pauses, not on every keystroke (audit P22)
  document.addEventListener('input', function (e) { if (e.target.id === 'f-dir-q') { DIR.q = e.target.value; clearTimeout(dirT); dirT = setTimeout(drawDir, 150); } });
  document.addEventListener('change', function (e) {
    var t = e.target; if (!t.dataset || !t.dataset.axPhoto) return;
    var file = t.files && t.files[0]; if (!file) return;
    var err = $('#photo-err'); if (err) err.textContent = '';
    var lbl = t.nextElementSibling; busy(lbl, true, 'Uploading…');
    var fd = new FormData(); fd.append('file', file);
    api('me/photo', { form: fd }).then(function (d) { D = d; toast('<b>Photo saved.</b>'); syncHeaderAvatar(D.user); renderAccount(); }).catch(function (er) { busy(lbl, false); t.value = ''; if (err) err.textContent = er.message; });
  });

  document.addEventListener('change', function (e) {
    var t = e.target; if (!t.dataset || !t.dataset.axOrglogo) return;
    var file = t.files && t.files[0]; if (!file) return;
    var err = $('#orglogo-err'); if (err) err.textContent = '';
    var lbl = t.nextElementSibling; busy(lbl, true, 'Uploading…');
    var fd = new FormData(); fd.append('logo', file);
    api('me/org/logo', { form: fd }).then(function (d) { D = d; toast('<b>Logo saved.</b>'); renderTab(); }).catch(function (er) { busy(lbl, false); t.value = ''; if (err) err.textContent = er.message; });
  });

  /* ================= ACCOUNT: tabs for faculty, partners, alumni ================= */
  function tabsFor2(k) {
    var c = D.can || {}, t = [['overview', 'Overview']];
    if (k === 'alumni') t.push(['profile', 'Profile']);
    if (k === 'employer' || k === 'community' || (k === 'alumni' && D.org)) t.push(['org', 'Organization']);
    if (c.directory) t.push(['students', 'Students']);
    if (c.track) t.push(['saved', 'Saved jobs'], ['apps', 'Applications']);
    if (c.job) t.push(['jobs', 'Jobs']);
    if (c.event || c.idea || c.project) t.push(['proposals', k === 'faculty' ? 'Submit events' : 'Proposals']);
    if (c.events) t.push(['events', 'Events']);
    if (c.invite && c.invite.length) t.push(['invite', 'Invite']);
    if (((D.reviews || {}).reviewing || []).length || ((D.reviews || {}).sessions || []).length) t.push(['reviews', 'Portfolio reviews']);
    if (k !== 'faculty') t.push(['advising', MEET_KINDS.indexOf(k) > -1 ? 'Meetings & inquiries' : 'Inquiries']); // faculty neither send inquiries nor book meetings
    if (k !== 'alumni') t.push(['profile', k === 'faculty' ? 'Profile' : 'Your details']);
    if (D.user.external) t.push(['security', 'Security']);
    return t;
  }
  function heroSub(u) {
    if (u.kind === 'student') return [u.majorLabel, u.gradYear ? 'Class of ' + u.gradYear : ''].filter(Boolean).join(' · ');
    if (u.kind === 'alumni') return ['Alumni', MAJORS[u.program] || '', u.alumYear || ''].filter(Boolean).join(' · ');
    if (u.kind === 'employer' || u.kind === 'community') return [u.title, D.org ? D.org.name : ''].filter(Boolean).join(' · ') || EXT_ROLES[u.kind];
    return u.kind === 'faculty' ? 'Faculty' : 'Administrator';
  }
  function renderBlocked() {
    var u = D.user, s = u.status;
    var t = { suspended: ['Account suspended', 'Industry Relations has paused this account. Contact them if you have questions.'], removed: ['No longer with your organization', 'Your account was removed from its organization, so it no longer has access. If you’ve joined another organization, create a new account with that email.'], unverified: ['Confirm your email', 'Open the link we emailed you to finish setting up your account.'] }[s];
    view.innerHTML = phead('Your account', t[0], t[1]) + '<div class="wrap ac-wrap">' + (u.note ? '<div class="ac-banner"><div><b>From Industry Relations</b><span>' + esc(u.note) + '</span></div></div>' : '') +
      '<p style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn" href="' + esc(ROUTES.contact || '#') + '">Contact Industry Relations</a><a class="btn" href="' + esc(ACCT.logout) + '">Sign out</a></p></div>';
  }

  /* ---- Overview for faculty, partners and alumni ---- */
  function overview2() {
    var u = D.user, k = u.kind, c = D.can || {};
    var up = D.signups.filter(function (s) { return !s.past; });
    var liveJobs = (D.jobs || []).filter(function (j) { return j.status === 'live'; }).length, pendJobs = (D.jobs || []).filter(function (j) { return j.status === 'pending'; }).length;
    var openProps = (D.proposals || []).filter(function (p) { return p.status === 'pending'; }).length;
    var stats = '';
    if (c.directory) stats += stat('<span data-dirn>…</span>', 'Students sharing', '', '#students');
    if (c.job) stats += stat(liveJobs, 'Jobs live', pendJobs ? pendJobs + ' waiting for review' : '', '#jobs');
    if (k === 'alumni') stats += stat(D.saved.length, 'Saved jobs', '', '#saved');
    if (c.event || c.idea || c.project) stats += stat((D.proposals || []).length, k === 'faculty' ? 'Events & ideas' : 'Proposals', openProps ? openProps + ' waiting' : '', '#proposals');
    stats += stat(up.length, 'Event sign-ups', '', '#events');
    if (MEET_KINDS.indexOf(k) > -1) { var mt = D.advising.filter(function (a) { return a.type === 'meeting' && a.canChange; }).length; stats += stat(mt, 'Meetings', mt ? 'upcoming' : 'none booked', '#advising'); }
    var steps = [];
    if (k === 'alumni') steps.push([!!(D.profile.about || D.profile.experience), 'Fill in your profile', '<a class="btn" href="#profile">Profile</a>'], [!!(D.alumni && D.alumni.isPublic), 'Show your profile on the Alumni page', '<a class="btn" href="#profile">Go public</a>']);
    if (c.directory) steps.push([!!(D.studentTerms && D.studentTerms.agreed), 'Agree to the student information terms to see shared profiles', '<a class="btn" href="#students">Students</a>']);
    if (c.job) steps.push([(D.jobs || []).length > 0, 'Post a job or internship', '<a class="btn" href="#jobs">Post a job</a>']);
    if (c.project) steps.push([(D.proposals || []).some(function (p) { return p.kind === 'project'; }), 'Propose a sponsored project', '<a class="btn" href="#proposals">Propose</a>']);
    else if (c.event) steps.push([(D.proposals || []).length > 0, 'Submit an upcoming event or idea', '<a class="btn" href="#proposals">Submit</a>']);
    else if (c.idea) steps.push([(D.proposals || []).length > 0, 'Suggest an event', '<a class="btn" href="#proposals">Suggest</a>']);
    if (c.invite && c.invite.length) steps.push([(D.invites || []).length > 0, k === 'faculty' ? 'Invite a partner or alum' : k === 'alumni' ? 'Invite a fellow alum' : 'Invite a colleague', '<a class="btn" href="#invite">Invite</a>']);
    steps.push([up.length > 0, 'Sign up for an event', '<a class="btn" href="#events">Events</a>']);
    if (u.external && !u.twofa) steps.unshift([false, 'Set up two-step verification', '<a class="btn" href="#security">Security</a>']);
    var done = steps.filter(function (s) { return s[0]; }).length;
    var emp = '';
    if (k === 'alumni') {
      var r = D.empReq;
      emp = sec('Hiring at your <i>company?</i>', r && r.status === 'approved' ? 'You’re an Employer Partner for ' + esc(r.company) + ': post jobs and propose sponsored projects.' : 'Ask to be an Employer Partner to post jobs and propose sponsored projects. It takes your work email and a second approval from Industry Relations.',
        r && r.status === 'pending' ? '<p class="muted" style="margin:0"><span class="ac-pill pending">Waiting for review</span> ' + esc(r.company) + ' · ' + esc(r.email) + '</p>' :
        r && r.status === 'confirm' ? '<p class="muted" style="margin:0"><span class="ac-pill pending">Confirm your email</span> We sent a link to ' + esc(r.email) + '. <button class="link small" type="button" data-ax="emp-again">Use a different email</button></p>' :
        r && r.status === 'approved' ? '' :
        (r && r.status === 'declined' ? '<p class="small muted" style="margin:0 0 10px">Your last request wasn’t approved' + (r.note ? ': ' + esc(r.note) : '.') + '</p>' : '') +
        '<form class="ac-form ax-tight" id="ax-emp" novalidate><div class="form-grid">' + field('emp-company', 'Company', { req: 1, value: u.company }) + field('emp-title', 'Your job title', { req: 1, value: u.title }) + '</div>' + field('emp-email', 'Work email', { req: 1, type: 'email', ph: 'you@company.com' }) + '<button class="btn" type="submit">Ask to be an Employer Partner</button></form>');
    }
    setTimeout(dirCount, 0);
    // the Site tour (tour.js, loaded only for an account with a tour): its offer first, and Take the tour after the count
    var tour = window.CI_TOUR || null;
    return (tour ? tour.offerCard() : '') + '<div class="ac-stats">' + stats + '</div>' + myExpoCard() + expoInvitesCard() + '<div class="ac-two">' + sec('Next <i>steps</i>', done + ' of ' + steps.length + ' done.' + (tour ? ' ' + tour.link() : ''), '<ol class="ac-steps">' + steps.map(function (s, i) { return '<li class="' + (s[0] ? 'is-done' : '') + '"><span><span class="ac-dot">' + (s[0] ? '✓' : i + 1) + '</span>' + esc(s[1]) + '</span>' + (s[0] ? '' : s[2]) + '</li>'; }).join('') + '</ol>', false, 'ac-next') +
      (emp || sec('What’s <i>new</i>', '', '<p class="muted" style="margin:0 0 12px">See what’s coming up and who’s hiring.</p><p style="display:flex;gap:10px;flex-wrap:wrap;margin:0"><a class="btn" href="' + esc(ROUTES.events || '#') + '">Events ' + ARR + '</a><a class="btn" href="' + esc(ROUTES.jobs || '#') + '">Job board ' + ARR + '</a></p>')) + '</div>';
  }

  /* ---- Students (directory) ---- */
  var DIR = { list: null, q: '', major: '', year: '', pathway: '', industry: '', err: '' };
  function dirCount() { var el = $('[data-dirn]'); if (!el) return; if (!(D.studentTerms && D.studentTerms.agreed) && D.user.kind !== 'admin') { el.textContent = '—'; return; } loadDir(function () { el.textContent = DIR.list ? DIR.list.length : '—'; }); }
  function loadDir(cb) { if (DIR.list) { if (cb) cb(); return; } api('directory').then(function (d) { DIR.list = d; DIR.err = ''; if (cb) cb(); }).catch(function (er) { DIR.err = er.message; DIR.list = null; if (cb) cb(); }); }
  function studentsTab() {
    var agreed = (D.studentTerms && D.studentTerms.agreed) || D.user.kind === 'admin';
    if (!agreed) {
      return sec('Using student <i>information</i>', 'Agree to these terms to see students who chose to share their profiles. You’ll be asked again if they change.',
        '<div class="ax-terms">' + (D.studentTerms ? D.studentTerms.html : '') + '</div><form class="ac-form ax-tight" id="ax-terms" novalidate><div><label class="ac-check"><input type="checkbox" id="f-agree"><span><b>I agree to the student information terms.</b></span></label><span class="ac-err" data-err="agree" aria-live="polite"></span></div><button class="btn solid" type="submit">Agree and see students ' + ARR + '</button></form>');
    }
    setTimeout(function () { loadDir(function () { drawDir(); openDeep(); }); }, 0);
    return sec('Students <i>sharing</i>', 'Only students who chose to share appear here, with only what they chose. Opening a profile is recorded.',
      '<div class="ax-filters">' + field('dir-q', 'Search', { type: 'search', ph: 'Name or words in their profile', value: DIR.q }) + field('dir-major', 'Major', { options: [['', 'Any']].concat(MAJOR_OPTS), value: DIR.major }) + field('dir-year', 'Class of', { options: [['', 'Any']].concat(years(THIS_YEAR - 1, THIS_YEAR + 5)), value: DIR.year }) +
      field('dir-pathway', 'Pathway', { options: [['', 'Any']].concat(dirOpts('pathways')), value: DIR.pathway }) + field('dir-industry', 'Industry', { options: [['', 'Any']].concat(dirOpts('industries')), value: DIR.industry }) + '</div>' +
      '<p class="small muted" style="margin:-6px 0 16px">Pathway and Industry find only students who share their interests.</p>' +
      '<div id="ax-dir"><p class="muted">Loading students…</p></div>', true);
  }
  /* Career Interests a student shares come on their card as names (pathways, industries) and IDs (pathwayIds,
     industryIds); a student who doesn't share them has none of the four, so a Pathway or Industry filter never finds them. */
  function dirOpts(kind) { return ((D.ciOptions || {})[kind] || []).map(function (x) { return [String(x.id), x.name]; }).sort(function (a, b) { return a[1].localeCompare(b[1]); }); }
  function dirHas(ids, want) { return !want || (ids || []).indexOf(+want) > -1; }
  /* The names a student shares, each a link to its own page when it has one (the IDs come in the names' order). */
  function dirNames(kind, names, ids) {
    var o = (D.ciOptions || {})[kind] || [];
    return (names || []).map(function (n, i) {
      var x = o.filter(function (y) { return y.id === (ids || [])[i]; })[0];
      return x && x.url ? '<a class="link" href="' + esc(safeUrl(x.url)) + '">' + esc(n) + '</a>' : esc(n);
    }).join(', ');
  }
  function dirInterests(s) {
    return ((s.pathways || []).length ? '<p class="small" style="margin:6px 0 0"><b>Pathways:</b> ' + dirNames('pathways', s.pathways, s.pathwayIds) + '</p>' : '') +
      ((s.industries || []).length ? '<p class="small" style="margin:4px 0 0"><b>Industries:</b> ' + dirNames('industries', s.industries, s.industryIds) + '</p>' : '');
  }
  var SHARE_LABEL = { resume: 'Resume', portfolio: 'Portfolio', contact: 'Contact', profile: 'Profile', career_interests: 'Interests' };
  function drawDir() {
    var box = $('#ax-dir'); if (!box) return;
    if (DIR.err) { box.innerHTML = '<p class="ac-err">' + esc(DIR.err) + '</p>'; return; }
    if (!DIR.list) return;
    var q = DIR.q.toLowerCase();
    var l = DIR.list.filter(function (s) { return (!DIR.major || s.majorKey === DIR.major) && (!DIR.year || String(s.year) === String(DIR.year)) && dirHas(s.pathwayIds, DIR.pathway) && dirHas(s.industryIds, DIR.industry) && (!q || (s.name + ' ' + (s.about || '') + ' ' + s.major).toLowerCase().indexOf(q) > -1); });
    box.innerHTML = '<p class="small muted" style="margin:0 0 10px">' + l.length + ' of ' + DIR.list.length + (DIR.list.length === 1 ? ' student' : ' students') + '</p>' +
      (l.length ? '<div class="ac-list">' + l.map(function (s) {
        return '<div class="ac-item"><div><div class="meta"><b>' + esc(s.major || '—') + '</b>' + (s.year ? '<span class="muted">Class of ' + s.year + '</span>' : '') + '</div><h3>' + esc(s.name) + '</h3>' + (s.about ? '<p class="muted">' + esc(s.about) + '</p>' : '') + dirInterests(s) +
          '<p class="small" style="margin:6px 0 0">' + s.shares.map(function (x) { return '<span class="ac-pill confirmed" style="margin-right:6px">' + esc(SHARE_LABEL[x] || x) + '</span>'; }).join('') + '</p></div>' +
          '<div class="ac-acts"><button class="chip" type="button" data-ax="dir-open" data-id="' + s.id + '">Open profile</button></div></div>';
      }).join('') + '</div>' : empty(DIR.list.length ? 'No students match.' : 'No students are sharing yet.', DIR.list.length ? 'Try fewer filters.' : 'As students choose to share, they appear here.'));
  }
  /* ?student=<id>#students (the Expo's Attending students link here): that student's profile opens once. */
  var DEEP_DONE = false;
  function openDeep() {
    var sid = +(QS.get('student') || 0);
    if (DEEP_DONE || !sid || DIR.err) return;
    DEEP_DONE = true; openStudent(sid);
    // a reload doesn't open it again (and log another view)
    try { var u = new URL(location.href); u.searchParams.delete('student'); history.replaceState(history.state, '', u.pathname + u.search + u.hash); } catch (e) { /* kept */ }
  }
  function openStudent(id) {
    openModal('<p class="muted">Loading…</p>');
    api('directory/' + id).then(function (s) {
      var rows = [];
      if (s.email) rows.push(['Email', '<a class="link" href="mailto:' + esc(s.email) + '">' + esc(s.email) + '</a>' + (s.personalEmail ? '<br><a class="link" href="mailto:' + esc(s.personalEmail) + '">' + esc(s.personalEmail) + '</a> <span class="small muted">(personal)</span>' : '')]);
      if (s.phone) rows.push(['Phone', esc(s.phone)]);
      if ((s.pathways || []).length) rows.push(['Pathways', dirNames('pathways', s.pathways, s.pathwayIds)]);
      if ((s.industries || []).length) rows.push(['Industries', dirNames('industries', s.industries, s.industryIds)]);
      if (s.portfolio) rows.push(['Portfolio', '<a class="link" href="' + esc(s.portfolio) + '" target="_blank" rel="noopener">' + esc(s.portfolio.replace(/^https?:\/\//, '')) + ' ↗</a>']);
      var files = (s.resume ? '<a class="btn solid" href="' + esc(s.resume) + '" target="_blank" rel="noopener">Resume (PDF) ↗</a>' : '') + (s.portfolioFile ? '<a class="btn" href="' + esc(s.portfolioFile) + '" target="_blank" rel="noopener">Portfolio (PDF) ↗</a>' : '');
      modalBody('<p class="eyebrow" style="margin:0">' + esc([s.major, s.year ? 'Class of ' + s.year : ''].filter(Boolean).join(' · ')) + '</p><h2 id="ax-m-h" style="margin:4px 0 14px">' + esc(s.name) + '</h2>' +
        (files ? '<p style="display:flex;gap:10px;flex-wrap:wrap;margin:0 0 14px">' + files + '</p>' : '') +
        (rows.length ? '<dl class="ac-dl">' + rows.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + r[1] + '</dd>'; }).join('') + '</dl>' : '') +
        ['about', 'experience', 'education'].filter(function (k) { return s[k]; }).map(function (k) { return '<h3 style="margin:16px 0 4px;font-size:15px">' + { about: 'About', experience: 'Experience', education: 'Education' }[k] + '</h3><p style="white-space:pre-wrap;margin:0">' + esc(s[k]) + '</p>'; }).join('') +
        '<p class="small muted" style="margin:18px 0 0">Shared under the student information terms. File links work for 10 minutes. Please don’t download or pass on student information in bulk.</p>');
    }).catch(function (er) { modalBody('<p class="ac-err">' + esc(er.message) + '</p>'); });
  }

  /* ---- Jobs (submit and manage) ---- */
  var JOB_OPEN = false;
  function jobsTab() {
    var o = D.opts || {}, mine = D.jobs || [], org = D.org;
    var form = JOB_OPEN || !mine.length ? '<form class="ac-form" id="ax-job" novalidate>' +
      '<div class="form-grid">' + field('jb-title', 'Role', { req: 1, ph: 'e.g. Industrial Design Intern, Summer 2027' }) + field('jb-company', 'Company or organization', { req: 1, value: org ? org.name : '' }) + '</div>' +
      '<div class="form-grid">' + field('jb-program', 'Best for', { req: 1, options: (o.programs || []).map(function (p) { return [p, p === 'ID + GD' ? 'Industrial and Graphic Design' : p]; }), blank: 'Choose' }) + field('jb-type', 'Kind of job', { req: 1, options: o.types || [], blank: 'Choose' }) + '</div>' +
      '<div class="form-grid">' + field('jb-location', 'Location', { req: 1, ph: 'City, ST, or Remote' }) + field('jb-region', 'Region', { req: 1, options: o.regions || [], blank: 'Choose' }) + '</div>' +
      '<div class="form-grid">' + field('jb-term', 'When', { ph: 'e.g. Summer 2027 · 12 weeks', hint: 'Optional' }) + '</div>' +
      '<div class="form-grid">' + field('jb-payMin', 'Pay from', { req: 1, hint: 'A number: $24 or $60,000', extra: ' inputmode="decimal"' }) + field('jb-payMax', 'Pay to', { hint: 'Leave blank for one figure', extra: ' inputmode="decimal"' }) + '</div>' +
      '<div class="form-grid">' + field('jb-payPeriod', 'Paid', { req: 1, options: [['hour', 'Hourly'], ['year', 'Yearly']], blank: 'Choose…' }) + field('jb-benefits', 'Benefits', { req: 1, extra: ' maxlength="200"', hint: 'A short line, e.g. Health insurance, paid time off. Write “None” if there are none.' }) + '</div>' +
      '<div class="form-grid">' + field('jb-link', 'Where students apply', { req: 1, ph: 'https://… or an email address' }) + field('jb-applyBy', 'Apply by', { type: 'date', hint: 'Optional' }) + '</div>' +
      field('jb-note', 'Anything students should know', { rows: 2, ph: 'Portfolio required? Work authorization? Keep it short.', hint: 'Optional' }) +
      '<div class="ax-row"><button class="btn hot" type="submit">Send for review ' + ARR + '</button>' + (mine.length ? '<button class="link small" type="button" data-ax="job-cancel">Cancel</button>' : '') + '</div>' +
      '<p class="small muted" style="margin:0">Industry Relations reviews every job before it goes on the board, usually within two business days. Jobs must follow the <a class="link" href="' + esc(ACCT.terms) + '" target="_blank" rel="noopener">terms of use</a>.</p></form>'
      : '<p style="margin:0"><button class="btn hot" type="button" data-ax="job-new">Post a job ' + ARR + '</button></p>';
    var list = mine.length ? '<div class="ac-list">' + mine.map(function (j) {
      var lab = (D.opts.subLabels || {})[j.status] || j.status;
      return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + (j.status === 'live' ? 'confirmed' : j.status === 'pending' ? 'pending' : 'closed') + '">' + esc(lab) + '</span><span class="muted">' + esc([j.type, j.program].join(' · ')) + '</span></div><h3>' + esc(j.title) + '</h3><p class="muted">' + esc([j.company, j.location].filter(Boolean).join(' · ')) + (j.applyBy ? ' · apply by ' + esc(fmtDate(j.applyBy)) : '') + '</p>' +
        (j.reply ? '<p class="ac-reply"><b>Industry Relations:</b> ' + esc(j.reply) + '</p>' : '') + '<p class="small muted" style="margin:6px 0 0">Submitted ' + esc(fmtDate(j.submitted)) + (j.by && j.by !== D.user.name ? ' by ' + esc(j.by) : '') + '</p></div>' +
        '<div class="ac-acts">' + (j.status === 'live' ? '<a class="chip" href="' + esc(ROUTES.jobs || '#') + '">On the board ↗</a>' : '') + (j.status === 'live' || j.status === 'pending' ? '<button class="chip" type="button" data-ax="job-close" data-id="' + j.id + '">' + (j.status === 'live' ? 'Close' : 'Withdraw') + '</button>' : '') + '</div></div>';
    }).join('') + '</div>' : '';
    return sec('Post a <i>job</i>', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students. Approved jobs appear on the job board until their apply-by date or until you close them.', form) +
      (mine.length ? sec(org ? esc(org.name) + '’s <i>jobs</i>' : 'Your <i>jobs</i>', org ? 'Everyone in your organization can see and close these.' : '', list) : '');
  }

  /* ---- Proposals: events (faculty), event ideas, sponsored projects ---- */
  var PROP_KIND = '';
  function propsTab() {
    var c = D.can || {}, k = D.user.kind, kinds = [];
    if (c.event) kinds.push(['event', 'An upcoming event for the calendar']);
    if (c.idea) kinds.push(['idea', k === 'faculty' ? 'An event idea' : 'An event idea or proposal (a talk, workshop, studio visit, portfolio review…)']);
    if (c.project) kinds.push(['project', 'A sponsored project idea (students work on a brief from your organization)']);
    if (!PROP_KIND || !kinds.some(function (x) { return x[0] === PROP_KIND; })) PROP_KIND = kinds[0][0];
    var pk = PROP_KIND;
    var mine = D.proposals || [];
    var form = '<form class="ac-form" id="ax-prop" novalidate>' + field('pk', 'What are you submitting?', { options: kinds, value: pk }) +
      field('pp-title', pk === 'project' ? 'Project title' : 'Title', { req: 1, ph: pk === 'event' ? 'e.g. Portfolio Review Night' : pk === 'project' ? 'e.g. Sustainable packaging for a home-goods line' : 'e.g. Studio visit for ID juniors' }) +
      (pk === 'event' ? '<div class="form-grid">' + field('pp-when', 'Date and time', { req: 1, ph: 'e.g. Thu, Feb 4, 5–7 pm' }) + field('pp-where', 'Location', { ph: 'Room, building, or Online' }) + '</div>' :
        '<div class="form-grid">' + field('pp-when', pk === 'project' ? 'Which semester?' : 'Preferred timing', { ph: pk === 'project' ? 'e.g. Fall 2027' : 'e.g. Spring 2027, a weekday afternoon', hint: 'Optional' }) + field('pp-format', 'Format', { options: [['', 'Either'], ['In person', 'In person'], ['Virtual', 'Virtual']] }) + '</div>') +
      field('pp-program', 'For', { options: [['Both', 'Industrial and Graphic Design'], ['Industrial Design', 'Industrial Design'], ['Graphic Design', 'Graphic Design']] }) +
      field('pp-details', pk === 'project' ? 'The brief' : 'Tell us about it', { req: 1, rows: 5, ph: pk === 'project' ? 'The problem, what students would make, what you’d provide (mentors, materials, funding), and how you’d like to be involved.' : 'What it is, who it’s for, and what you need from Industry Relations.' }) +
      '<div class="ax-row"><button class="btn hot" type="submit">Submit ' + ARR + '</button></div><p class="small muted" style="margin:0">Industry Relations reviews everything and gets back to you. Submitting doesn’t create an agreement or commitment by the University.</p></form>';
    var list = mine.length ? '<div class="ac-list">' + mine.map(function (p) {
      var lab = (D.opts.subLabels || {})[p.status] || p.status;
      return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + (p.status === 'accepted' ? 'confirmed' : p.status === 'pending' ? 'pending' : 'closed') + '">' + esc(lab) + '</span><span class="muted">' + esc(p.kindLabel) + '</span></div><h3>' + esc(p.title) + '</h3>' + (p.when ? '<p class="muted">' + esc(p.when) + '</p>' : '') +
        (p.reply ? '<p class="ac-reply"><b>Industry Relations:</b> ' + esc(p.reply) + '</p>' : '') + '<p class="small muted" style="margin:6px 0 0">Submitted ' + esc(fmtDate(p.submitted)) + (p.by && p.by !== D.user.name ? ' by ' + esc(p.by) : '') + '</p></div>' +
        '<div class="ac-acts">' + (p.status === 'pending' ? '<button class="chip" type="button" data-ax="prop-withdraw" data-id="' + p.id + '">Withdraw</button>' : '') + '</div></div>';
    }).join('') + '</div>' : '';
    return sec(k === 'faculty' ? 'Events and <i>ideas</i>' : 'Propose an event or <i>project</i>', k === 'faculty' ? 'Send an upcoming event for the Careers & Industry calendar, or an idea for one.' : 'Share an idea for a talk, workshop, studio visit or sponsored project with ID and GD students.', form) +
      (mine.length ? sec('What you’ve <i>submitted</i>', D.org ? 'Including your organization’s.' : '', list) : '');
  }

  /* ---- Invite ---- */
  var INV_LABEL = { employer: 'Employer Partner', community: 'Community Partner', alumni: 'Alum', student: 'Student' };
  var INV_STATUS = { sent: 'Sent', student: 'Sent', joined: 'Signed up', accepted: 'Waiting for approval', approved: 'Approved', declined: 'Not approved', expired: 'Expired' };
  function inviteTab() {
    var roles = (D.can && D.can.invite) || [], k = D.user.kind, org = D.org;
    var intro = k === 'faculty' ? 'Invite employers, community partners, alumni and students. They’ll get an email with a link to create an account.' :
      k === 'alumni' ? 'Invite fellow School of Art & Design alumni.' : 'Invite colleagues at ' + esc(org ? org.name : 'your organization') + (org && org.domains.length ? ' (they need an email at ' + org.domains.map(function (d) { return '@' + d; }).join(' or ') + ')' : '') + '.';
    var form = '<form class="ac-form" id="ax-invite" novalidate>' + (roles.length > 1 ? field('iv-role', 'Invite as', { options: roles.map(function (r) { return [r, INV_LABEL[r]]; }) }) : '<input type="hidden" id="f-iv-role" value="' + esc(roles[0]) + '">') +
      field('iv-email', 'Their email', { req: 1, type: 'email', ph: roles[0] === 'student' ? 'netid@illinois.edu' : 'name@company.com' }) +
      field('iv-note', 'A note from you', { rows: 2, hint: 'Optional, included in the email' }) +
      '<div class="ax-row"><button class="btn solid" type="submit">Send invitation</button></div><p class="small muted" style="margin:0">An invitation fills in the sign-up for them. They still confirm their email, and Industry Relations approves every account. We’ll email you when they join and when they’re approved.</p></form>';
    var list = (D.invites || []).length ? '<div class="ac-list">' + D.invites.map(function (i) { return '<div class="ac-item"><div><div class="meta"><span class="ac-pill ' + (i.status === 'approved' ? 'confirmed' : i.status === 'expired' || i.status === 'declined' ? 'closed' : 'pending') + '">' + esc(INV_STATUS[i.status] || i.status) + '</span><span class="muted">' + esc(i.role) + '</span></div><h3>' + esc(i.email) + '</h3><p class="small muted" style="margin:0">Sent ' + esc(fmtDate(i.at)) + '</p></div></div>'; }).join('') + '</div>' : '';
    return sec('Invite <i>someone</i>', intro, form) + (list ? sec('Your <i>invitations</i>', '', list, true) : '');
  }

  /* ---- Organization ---- */
  function orgTab() {
    var o = D.org;
    if (!o) return sec('Your <i>organization</i>', '', empty('Not linked yet.', 'Industry Relations links your account to your organization when it’s approved.'));
    return sec(esc(o.name), (o.type === 'community' ? 'Community partner' : 'Employer partner') + (o.domains.length ? ' · ' + o.domains.map(function (d) { return '@' + d; }).join(', ') : ''),
      '<p class="muted" style="margin:0 0 14px">Everyone here manages your organization’s jobs and proposals equally. If someone leaves, Industry Relations removes their access; everything they submitted stays with the organization.</p>' +
      '<div class="ac-list">' + o.members.map(function (m) { return '<div class="ac-item"><div><h3>' + esc(m.name) + (m.you ? ' <span class="small muted">(you)</span>' : '') + '</h3><p class="muted">' + esc([m.title, m.email].filter(Boolean).join(' · ')) + '</p></div>' + (m.status !== 'approved' ? '<div class="ac-acts"><span class="ac-pill closed">' + esc(m.status) + '</span></div>' : '') + '</div>'; }).join('') + '</div>' +
      ((D.can.invite || []).length ? '<p style="margin:16px 0 0"><a class="btn" href="#invite">Invite a colleague</a></p>' : '') +
      '<p class="small muted" style="margin:12px 0 0">Someone left? <a class="link" href="' + esc(ROUTES.contact || '#') + '">Tell Industry Relations</a>.</p>', true) +
      (o.canEdit ? orgPublic(o) : '');
  }
  /* The public details a Member keeps (website, location, summary, focus, industries, majors, logo) and the Listed status. */
  function orgPublic(o) {
    var d = o.details || {}, emp = o.type !== 'community', page = emp ? 'Employers' : 'Community';
    var status = d.listed ? 'Listed on the ' + page + ' page' : d.request ? 'Waiting for Industry Relations' : 'Not listed';
    var act = d.listed ? '<button class="btn" type="button" data-ax="org-unlist">Remove us from the page</button>' : d.request ? '' : '<button class="btn solid" type="button" data-ax="org-list">Ask to be listed</button>';
    var listing = '<div class="ax-listing" aria-live="polite"><span class="ac-pill ' + (d.listed ? 'confirmed' : d.request ? 'pending' : 'closed') + '">' + esc(status) + '</span> ' + act + '</div>' +
      '<p class="small muted" style="margin:8px 0 0">' + (d.listed ? 'Anyone can see the details below on the ' + esc(page) + ' page.' : 'Industry Relations approves each organization before it appears on the ' + esc(page) + ' page.') + '</p>';
    var grp = function (legend, name, choices, picked) { return '<fieldset class="ac-grp"><legend>' + esc(legend) + '</legend>' + choices.map(function (c) { return '<label class="ac-check"><input type="checkbox" name="' + name + '" value="' + esc(c[0]) + '"' + (picked.indexOf(c[0]) > -1 ? ' checked' : '') + '><span>' + esc(c[1]) + '</span></label>'; }).join('') + '</fieldset>'; };
    var logo = '<div class="ax-photo ax-logo">' + (d.logo ? '<img src="' + esc(d.logo) + '" alt="' + esc(o.name) + ' logo" style="max-width:160px;height:auto">' : '<span class="ac-av lg" aria-hidden="true">' + esc(initials(o.name)) + '</span>') +
      '<div class="acts"><input type="file" id="up-orglogo" accept="image/png,image/jpeg,image/webp" data-ax-orglogo="1"><label class="btn' + (d.logo ? '' : ' solid') + '" for="up-orglogo">' + (d.logo ? 'Replace logo' : 'Upload logo') + '</label>' + (d.logo ? '<button class="chip" type="button" data-ax="org-logo-del">Remove</button>' : '') + '</div></div><span class="ac-err" id="orglogo-err" aria-live="polite"></span>';
    var form = '<form class="ac-form" id="ax-org" novalidate>' +
      field('org-site', 'Website', { type: 'url', value: d.site, ph: 'https://', hint: 'Optional' }) +
      '<div class="form-grid">' + field('org-loc', 'Location', { value: d.loc, extra: ' maxlength="100"', hint: 'City, state' }) + (emp ? '' : field('org-focus', 'Focus area', { value: d.focus, extra: ' maxlength="80"' })) + '</div>' +
      field('org-summary', 'Summary', { rows: 3, value: d.summary, hint: 'Up to 300 characters', ph: 'What your organization does' }) +
      (emp ? grp('Industries', 'orgind', o.industryChoices || [], d.industries || []) + grp('Majors you hire', 'orgmaj', o.majorChoices || [], d.majors || []) : '') +
      '<button class="btn solid" type="submit">Save details</button></form>';
    return sec('On the <i>' + esc(page.toLowerCase()) + ' page</i>', 'Your colleagues can all change these. Level, Listed and the logo strip are set by Industry Relations.', listing) +
      sec('Logo and <i>details</i>', 'PNG, JPEG or WebP, up to 2 MB.', logo + form);
  }

  /* ---- Profile for faculty, partners, alumni ---- */
  function profile2() {
    var u = D.user, p = D.profile, k = u.kind;
    var who = '<dl class="ac-dl"><dt>Name</dt><dd>' + esc(u.name) + '</dd><dt>Email</dt><dd>' + esc(u.email) + '</dd>' + (D.org ? '<dt>Organization</dt><dd>' + esc(D.org.name) + '</dd>' : '') + '</dl>';
    if (k !== 'alumni') {
      return photoSec(u) + sec(k === 'faculty' ? 'Your <i>profile</i>' : 'Your <i>details</i>', k === 'faculty' ? '' : 'Seen by Industry Relations and your colleagues. Partner profiles are never public.',
        '<form class="ac-form" id="ax-prof" novalidate>' + who + '<div class="form-grid">' + field('pf-title', 'Job title', { value: u.title }) + field('pf-phone', 'Phone', { type: 'tel', value: p.phone, hint: 'Optional' }) + '</div><button class="btn solid" type="submit">Save</button></form>') + deleteSec();
    }
    var al = D.alumni || {}, pub = al.public || {};
    var miss = al.missing || [];
    var pubSec = sec('Public <i>profile</i>', 'Show your profile on the <a class="link" href="' + esc(al.page || '#') + '" target="_blank" rel="noopener">Alumni page</a> so students can see where an Illinois design degree leads. It needs your name, program, graduation year and a photo. Nobody reviews it, and you can turn it off any time.',
      '<form class="ac-form" id="ax-public" novalidate>' +
      (miss.length ? '<p class="ac-note" style="margin:0"><span aria-hidden="true">⚑</span><span>Add your <b>' + esc(miss.join(', ')) + '</b> to go public.</span></p>' : al.isPublic ? '<p class="ac-note" style="margin:0"><span aria-hidden="true">✓</span><span>Your profile is on the Alumni page.</span></p>' : '') +
      '<label class="ac-check"><input type="checkbox" id="f-pub-on"' + (pub.on ? ' checked' : '') + (miss.length && !pub.on ? ' disabled' : '') + '><span><b>Show my profile on the Alumni page</b></span></label>' +
      '<fieldset class="ac-grp"><legend>Also show (name, program, year and photo always show)</legend>' + Object.keys(al.fields || {}).map(function (k) { return '<label class="ac-check"><input type="checkbox" name="pubf" value="' + k + '"' + (pub[k] ? ' checked' : '') + '><span>' + esc(al.fields[k]) + '</span></label>'; }).join('') + '</fieldset>' +
      '<fieldset class="ac-grp"><legend>Ways I can help students</legend>' + Object.keys(al.ways || {}).map(function (k) { return '<label class="ac-check"><input type="checkbox" name="pubw" value="' + esc(k) + '"' + ((pub.ways || []).indexOf(k) > -1 ? ' checked' : '') + '><span>' + esc(al.ways[k]) + '</span></label>'; }).join('') + '</fieldset>' +
      '<button class="btn solid" type="submit">Save public profile</button></form>');
    return photoSec(u) + sec('Your <i>profile</i>', 'Only Industry Relations sees what you don’t choose to make public below.',
      '<form class="ac-form" id="ax-prof" novalidate>' + who +
      '<div class="form-grid">' + field('pf-program', 'Program', { options: [['id', 'Industrial Design'], ['gd', 'Graphic Design'], ['other', 'Other']], value: u.program }) + field('pf-year', 'Graduation year', { options: years(1960, THIS_YEAR).reverse(), value: u.alumYear || '' }) + '</div>' +
      '<div class="form-grid">' + field('pf-title', 'Job title', { value: u.title }) + field('pf-company', 'Company', u.companyLocked ? { value: u.company, ro: 1, hint: 'Set by your organization, ' + u.company + '.' } : { value: u.company }) + '</div>' +
      field('pf-about', 'About you', { rows: 3, value: p.about }) + field('pf-experience', 'Experience', { rows: 4, value: p.experience }) + field('pf-education', 'Education', { rows: 2, value: p.education }) +
      '<div class="form-grid">' + field('pf-portfolio', 'Portfolio or website', { type: 'url', value: p.portfolio, ph: 'https://' }) + field('pf-phone', 'Phone', { type: 'tel', value: p.phone, hint: 'Optional' }) + '</div>' +
      '<button class="btn solid" type="submit">Save profile</button></form>') + pubSec + deleteSec();
  }
  function deleteSec() { return sec('Delete <i>account</i>', '', '<p class="muted" style="margin:0 0 12px">Deletes your account and sign-ups. ' + (D.org ? 'Your organization keeps what it submitted.' : '') + ' This can’t be undone.</p><button class="btn ac-danger" type="button" data-ac="delete">Delete my account</button>'); }

  /* ---- Security (partners and alumni) ---- */
  var SEC = { setup: null };
  function securityTab() {
    var u = D.user, s2 = SEC.setup;
    var tfa = s2 ? (s2.method === 'app' ? '<form class="ac-form" id="ax-2fa-confirm" novalidate><p style="margin:0">Scan this with your authenticator app, then enter the code it shows.</p><div class="ax-qr">' + (window.CIQR ? window.CIQR(s2.uri, { label: 'QR code for your authenticator app' }) : '') + '</div><p class="small" style="margin:0">Key: <code class="ax-key">' + esc(s2.secret) + '</code></p>' + field('tf-code', 'Code', { ac: 'one-time-code', extra: ' inputmode="numeric" maxlength="7"' }) + '<div class="ax-row"><button class="btn solid" type="submit">Switch to this app</button><button class="link small" type="button" data-ax="2fa-cancel">Cancel</button></div></form>'
        : '<form class="ac-form" id="ax-2fa-confirm" novalidate><p style="margin:0">We emailed a code to ' + esc(u.email) + '.</p>' + field('tf-code', 'Code', { ac: 'one-time-code', extra: ' inputmode="numeric" maxlength="7"' }) + '<div class="ax-row"><button class="btn solid" type="submit">Switch to email codes</button><button class="link small" type="button" data-ax="2fa-cancel">Cancel</button></div></form>')
      : '<p style="margin:0 0 12px">You sign in with <b>' + (u.twofa === 'app' ? 'an authenticator app' : u.twofa === 'email' ? 'a code sent by email' : 'no second step yet') + '</b>.</p><form class="ac-form ax-tight" id="ax-2fa-start" novalidate>' +
        field('tf-method', 'Switch to', { options: u.twofa === 'app' ? [['app', 'A new authenticator app or phone'], ['email', 'Codes by email']] : [['app', 'An authenticator app (recommended)'], ['email', 'Codes by email']] }) +
        '<div class="field" id="ff-tf-current"><label for="f-tf-current">Your password</label><input id="f-tf-current" type="password" autocomplete="current-password"><span class="err" aria-live="polite"></span></div><button class="btn" type="submit">Continue</button></form>';
    return sec('Two-step <i>verification</i>', 'Every sign-in asks for your password and a code.', tfa) +
      sec('Change <i>password</i>', '', '<form class="ac-form" id="ax-pw" novalidate><div class="field" id="ff-pw-current"><label for="f-pw-current">Current password *</label><input id="f-pw-current" type="password" autocomplete="current-password"><span class="err" aria-live="polite"></span></div>' + pwField('pw-new', 'New password') + '<button class="btn solid" type="submit">Change password</button></form>');
  }

  /* ---- generic modal ---- */
  function openModal(inner) {
    closeModal(); lastFocus = document.activeElement;
    var m = document.createElement('div'); m.className = 'ac-modal'; m.id = 'ac-modal';
    m.innerHTML = '<div class="scrim" data-ac="close-modal"></div><div class="box ax-box" role="dialog" aria-modal="true" aria-labelledby="ax-m-h"><button class="chip ax-x" type="button" data-ac="close-modal" aria-label="Close">✕</button><div id="ax-m-body">' + inner + '</div></div>';
    document.body.appendChild(m); document.body.style.overflow = 'hidden'; setTimeout(function () { var x = $('.ax-x', m); if (x) x.focus(); }, 30);
  }
  function modalBody(html) { var b = $('#ax-m-body'); if (b) b.innerHTML = html; }

  /* ---- clicks ---- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ax]'); if (!a) return;
    var act = a.dataset.ax;
    if (act === 'pw-show') { var inp = document.getElementById(a.dataset.for); if (inp) { var show = inp.type === 'password'; inp.type = show ? 'text' : 'password'; a.textContent = show ? 'Hide' : 'Show'; a.setAttribute('aria-pressed', String(show)); } return; }
    if (act === 'si-forgot') { SI.email = val('si-email') || SI.email; SI.step = 'forgot'; SI.msg = ''; siRender(); return; }
    if (act === 'si-restart') { siRestart(''); return; }
    if (act === 'si-setupback') { SI.step = 'setup'; siRender(); return; }
    if (act === 'si-emailcode') { a.disabled = true; api('auth/email-code', { body: {} }).then(function () { if (SI.step === 'verify') SI.method = 'email'; SI.msg = 'We emailed you a new code.'; siRender(); }).catch(function (er) { a.disabled = false; siErr(er, a.closest('form') || $('#ax-partner')); }); return; }
    if (act === 'si-lost') { if (!window.confirm('Email yourself a link to reset two-step verification?')) return; api('auth/lost-2fa', { body: {} }).then(function () { SI.step = 'sent'; SI.msg = 'Check your email for a link to reset two-step verification. It works once, for 30 minutes.'; siRender(); }).catch(function (er) { siErr(er, a.closest('form')); }); return; }
    if (act === 'setup-app' || act === 'setup-email') {
      a.disabled = true;
      api('auth/setup', { body: { method: act === 'setup-app' ? 'app' : 'email' } }).then(function (d) { SI.setup = d; SI.step = act; SI.msg = ''; siRender(); }).catch(function (er) { a.disabled = false; siErr(er, $('#ax-partner')); });
      return;
    }
    if (act === 'dir-open') { openStudent(a.dataset.id); return; }
    if (act === 'job-new') { JOB_OPEN = true; renderTab(); var f1 = $('#f-jb-title'); if (f1) f1.focus(); return; }
    if (act === 'job-cancel') { JOB_OPEN = false; renderTab(); return; }
    if (act === 'job-close' || act === 'prop-withdraw') {
      if (!window.confirm(act === 'job-close' ? 'Take this job down (or withdraw it)?' : 'Withdraw this proposal?')) return;
      a.disabled = true;
      api(act === 'job-close' ? 'me/jobs/close' : 'me/proposals/withdraw', { body: { id: +a.dataset.id } }).then(function (d) { D = d; toast('Done.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); });
      return;
    }
    if (act === '2fa-cancel') { SEC.setup = null; renderTab(); return; }
    if (act === 'emp-again') { D.empReq = null; renderTab(); return; }
    if (act === 'org-list') { a.disabled = true; api('me/org/listing', { body: { ask: 'list' } }).then(function (d) { D = d; toast('<b>Sent.</b> Industry Relations will email you when they decide.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); }); return; }
    if (act === 'org-unlist') { if (!window.confirm('Take your organization off the public page? It comes off right away. You can ask to be listed again later.')) return; a.disabled = true; api('me/org/listing', { body: { ask: 'remove' } }).then(function (d) { D = d; toast('<b>Done.</b> Your organization is no longer listed.'); renderTab(); }).catch(function (er) { a.disabled = false; toast(esc(er.message)); }); return; }
    if (act === 'org-logo-del') { if (!window.confirm('Remove your organization’s logo?')) return; api('me/org/logo', { body: { remove: 1 } }).then(function (d) { D = d; toast('Logo removed.'); renderTab(); }).catch(function (er) { toast(esc(er.message)); }); return; }
    if (act === 'photo-del') { if (!window.confirm(D.user.kind === 'alumni' ? 'Remove your photo? Your public profile will be hidden until you add another.' : 'Remove your photo?')) return; api('me/photo', { body: { remove: 1 } }).then(function (d) { D = d; toast('Photo removed.'); syncHeaderAvatar(D.user); renderAccount(); }).catch(function (er) { toast(esc(er.message)); }); return; }
  });

  /* ---- forms ---- */
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.id || f.id.indexOf('ax-') !== 0) return;
    e.preventDefault(); clearBad(f); var old = $('.ax-formerr', f); if (old) old.remove();
    var btn = $('[type=submit]', f), w = ($('input[name=website]', f) || {}).value || '';
    var fail = function (er) { busy(btn, false); siErr(er, f); };
    if (f.id === 'ax-signin') {
      var em = val('si-email'), pw = ($('#f-si-pw') || {}).value || '';
      if (!em || !pw) { showBad(f, em ? { 'si-pw': 'Enter your password.' } : { 'si-email': 'Enter your email.' }); return; }
      SI.email = em; busy(btn, true, 'Signing in…');
      api('auth/signin', { body: { email: em, password: pw, remember: $('#f-si-remember').checked, turnstile: tsToken('si'), website: w } }).then(function (d) {
        SI.step = d.step; SI.method = d.method; SI.email = d.email || em; SI.msg = ''; siRender();
      }).catch(function (er) {
        tsReset('si'); busy(btn, false);
        if (er.data && er.data.unverified) { SI.msg = esc(er.message) + ' <button class="link small" type="button" data-ax="resend-verify">Send it again</button>'; siRender(); return; }
        siErr(er, f);
      });
      return;
    }
    if (f.id === 'ax-verify' || f.id === 'ax-setup') {
      var code = val('code').replace(/\s/g, ''); if (!/^\d{6}$/.test(code)) { showBad(f, { code: 'Enter the 6-digit code.' }); return; }
      busy(btn, true, 'Checking…');
      api(f.id === 'ax-verify' ? 'auth/verify' : 'auth/setup/confirm', { body: { code: code, method: SI.method } }).then(function (d) { location.href = d.account ? d.to : (signinTo() || d.to); }).catch(fail);
      return;
    }
    if (f.id === 'ax-forgot') {
      var fe = val('fg-email'); if (!fe) { showBad(f, { 'fg-email': 'Enter your email.' }); return; }
      busy(btn, true, 'Sending…');
      api('auth/forgot', { body: { email: fe, turnstile: tsToken('fg'), website: w } }).then(function () { SI.step = 'sent'; SI.msg = 'If <b>' + esc(fe) + '</b> has a partner or alumni account, we’ve emailed it a link to choose a new password. It can take a few minutes to arrive, and works for 2 hours.'; siRender(); }).catch(function (er) { tsReset('fg'); fail(er); });
      return;
    }
    if (f.id === 'ax-reset') {
      var np = ($('#f-rs-pw') || {}).value || ''; busy(btn, true, 'Saving…');
      api('auth/reset', { body: { u: QS.get('u'), t: QS.get('t'), p: SI.welcome ? 'welcome' : 'pw', password: np, turnstile: tsToken('rs'), website: w } }).then(function () { history.replaceState(null, '', ACCT.signin); SI.step = 'form'; SI.msg = SI.welcome ? 'Password set. Sign in to set up two-step verification.' : 'Password changed. Sign in with your new password.'; siRender(); }).catch(function (er) { tsReset('rs'); fail(er); });
      return;
    }
    if (f.id === 'ax-join') {
      var role = ($('input[name=role]:checked', f) || {}).value || '';
      var b = { role: role, first: val('first'), last: val('last'), email: val('email'), org: val('org'), title: val('title'), program: val('program'), year: +val('year') || 0, password: ($('#f-password') || {}).value || '', agree: $('#f-agree').checked, invite: JN.token || '', turnstile: tsToken('jn'), website: w };
      var er0 = {};
      if (!role) er0.role = 'Choose the kind of account you need.';
      if (!b.first) er0.first = 'Add your first name.'; if (!b.last) er0.last = 'Add your last name.'; if (!b.email) er0.email = 'Add your email.';
      if (role && role !== 'alumni') { if (!b.org) er0.org = 'Add your ' + (role === 'community' ? 'organization' : 'company') + '.'; if (!b.title) er0.title = 'Add your job title.'; }
      if (role === 'alumni') { if (!b.program) er0.program = 'Choose your program.'; if (!b.year) er0.year = 'Choose your graduation year.'; }
      if (pwChecks(b.password).some(function (c) { return !c[0]; })) er0.password = 'Your password needs everything in the list.';
      if (!b.agree) er0.agree = 'Agree to the privacy notice and terms of use to continue.';
      if (Object.keys(er0).length) { var fr = $('#ff-role'); if (er0.role && fr) { fr.classList.add('bad'); $('.err', fr).textContent = er0.role; } showBad(f, er0); return; }
      busy(btn, true, 'Creating your account…');
      api('auth/join', { body: b }).then(function (d) { JN.done = d.email || b.email; renderJoin(); window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); }).catch(function (er) { tsReset('jn'); fail(er); if (er.data && er.data.fields && er.data.fields.role) { var fr2 = $('#ff-role'); fr2.classList.add('bad'); $('.err', fr2).textContent = er.data.fields.role; } });
      return;
    }
    if (f.id === 'ax-resend') {
      busy(btn, true, 'Sending…');
      api('auth/resend', { body: { email: JN.done, turnstile: tsToken('rsd'), website: w } }).then(function () { busy(btn, false); toast('<b>Sent.</b> It can take a few minutes. Check your email (and spam folder).'); tsReset('rsd'); }).catch(function (er) { tsReset('rsd'); fail(er); });
      return;
    }
    /* signed-in forms */
    var done = function (msg) { return function (d) { D = d; busy(btn, false); toast(msg); renderTab(); refreshTabs(); }; };
    if (f.id === 'ax-terms') {
      if (!$('#f-agree', f).checked) { showBad(f, { agree: 'Tick the box to agree.' }); return; }
      busy(btn, true); api('directory/terms', { body: { agree: true } }).then(done('<b>Thanks.</b> Here are the students sharing their profiles.')).catch(fail); return;
    }
    if (f.id === 'ax-job') {
      var jb = {}; ['title', 'company', 'program', 'type', 'location', 'region', 'term', 'payMin', 'payMax', 'payPeriod', 'benefits', 'link', 'applyBy', 'note'].forEach(function (k) { jb[k] = val('jb-' + k); });
      var je = {}; ['title', 'company', 'program', 'type', 'location', 'region', 'link'].forEach(function (k) { if (!jb[k]) je['jb-' + k] = 'Required.'; });
      if (!jb.payMin) je['jb-payMin'] = 'Add the pay (one figure, or the lowest of a range).';
      if (!jb.payPeriod) je['jb-payPeriod'] = 'Choose hourly or yearly.';
      if (!jb.benefits) je['jb-benefits'] = 'Describe the benefits, or write “None”.';
      if (Object.keys(je).length) { showBad(f, je); return; }
      busy(btn, true, 'Sending…');
      api('me/jobs', { body: jb }).then(function (d) { JOB_OPEN = false; done('<b>Sent for review.</b> We’ll email you when it’s live.')(d); }).catch(function (er) { busy(btn, false); var fx = {}; Object.keys((er.data && er.data.fields) || {}).forEach(function (k) { fx['jb-' + k] = er.data.fields[k]; }); if (Object.keys(fx).length) showBad(f, fx); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-prop') {
      var pb = { kind: PROP_KIND, title: val('pp-title'), details: val('pp-details'), when: val('pp-when'), where: val('pp-where'), program: val('pp-program'), format: val('pp-format') };
      var pe = {}; if (!pb.title) pe['pp-title'] = 'Add a title.'; if (pb.details.length < 20) pe['pp-details'] = 'Tell us a little more (a few sentences).'; if (PROP_KIND === 'event' && !pb.when) pe['pp-when'] = 'Add the date and time.';
      if (Object.keys(pe).length) { showBad(f, pe); return; }
      busy(btn, true, 'Sending…');
      api('me/proposals', { body: pb }).then(done('<b>Submitted.</b> Industry Relations will get back to you.')).catch(fail);
      return;
    }
    if (f.id === 'ax-invite') {
      var ib = { role: val('iv-role') || ($('#f-iv-role') || {}).value, email: val('iv-email'), note: val('iv-note') };
      if (!ib.email) { showBad(f, { 'iv-email': 'Add their email.' }); return; }
      busy(btn, true, 'Sending…');
      api('me/invite', { body: ib }).then(done('<b>Invitation sent</b> to ' + esc(ib.email) + '.')).catch(function (er) { busy(btn, false); if (er.data && er.data.fields && er.data.fields.email) showBad(f, { 'iv-email': er.data.fields.email }); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-prof') {
      var pr = { title: val('pf-title'), phone: val('pf-phone') };
      if (D.user.kind === 'alumni') ['program', 'year', 'company', 'about', 'experience', 'education', 'portfolio'].forEach(function (k) { pr[k] = val('pf-' + k); });
      busy(btn, true, 'Saving…');
      api('me/profile', { body: pr }).then(done('<b>Saved.</b>')).catch(function (er) { busy(btn, false); var fx = {}; Object.keys((er.data && er.data.fields) || {}).forEach(function (k) { fx['pf-' + k] = er.data.fields[k]; }); if (Object.keys(fx).length) showBad(f, fx); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-org') {
      var ob = { site: val('org-site'), loc: val('org-loc'), summary: val('org-summary') };
      if ($('#f-org-focus')) ob.focus = val('org-focus');
      if ($('input[name=orgind]', f) || $('input[name=orgmaj]', f)) { ob.industries = $$('input[name=orgind]:checked', f).map(function (c) { return +c.value; }); ob.majors = $$('input[name=orgmaj]:checked', f).map(function (c) { return c.value; }); }
      busy(btn, true, 'Saving…');
      api('me/org', { body: ob }).then(done('<b>Saved.</b> Your details are updated.')).catch(function (er) { busy(btn, false); var fx = {}; Object.keys((er.data && er.data.fields) || {}).forEach(function (k) { fx['org-' + k] = er.data.fields[k]; }); if (Object.keys(fx).length) showBad(f, fx); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-emp') {
      var eb = { company: val('emp-company'), title: val('emp-title'), email: val('emp-email') };
      busy(btn, true, 'Sending…');
      api('me/emp-request', { body: eb }).then(done('<b>Check your work email</b> for a link to confirm it.')).catch(function (er) { busy(btn, false); var fx = {}; Object.keys((er.data && er.data.fields) || {}).forEach(function (k) { fx['emp-' + k] = er.data.fields[k]; }); if (Object.keys(fx).length) showBad(f, fx); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-pw') {
      busy(btn, true, 'Saving…');
      api('me/password', { body: { current: ($('#f-pw-current') || {}).value, password: ($('#f-pw-new') || {}).value } }).then(function (d) { if (d.nonce) CI.nonce = d.nonce; busy(btn, false); f.reset(); toast('<b>Password changed.</b>'); }).catch(function (er) { busy(btn, false); var fx = {}; var fl = (er.data && er.data.fields) || {}; if (fl.current) fx['pw-current'] = fl.current; if (fl.password) fx['pw-new'] = fl.password; if (Object.keys(fx).length) showBad(f, fx); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-public') {
      var pb2 = { on: $('#f-pub-on').checked, ways: $$('input[name=pubw]:checked', f).map(function (c) { return c.value; }) };
      $$('input[name=pubf]', f).forEach(function (c) { pb2[c.value] = c.checked; });
      busy(btn, true, 'Saving…');
      api('me/public', { body: pb2 }).then(done(pb2.on ? '<b>Saved.</b> Your profile is on the Alumni page.' : '<b>Saved.</b> Your profile is private.')).catch(fail);
      return;
    }
    if (f.id === 'ax-2fa-start') {
      busy(btn, true);
      api('me/2fa', { body: { step: 'start', method: val('tf-method'), current: ($('#f-tf-current') || {}).value } }).then(function (d) { SEC.setup = d; busy(btn, false); renderTab(); var c2 = $('#f-tf-code'); if (c2) c2.focus(); }).catch(function (er) { busy(btn, false); if (er.data && er.data.fields && er.data.fields.current) showBad(f, { 'tf-current': er.data.fields.current }); else siErr(er, f); });
      return;
    }
    if (f.id === 'ax-2fa-confirm') {
      busy(btn, true, 'Checking…');
      api('me/2fa', { body: { step: 'confirm', code: val('tf-code') } }).then(function (d) { SEC.setup = null; done('<b>Two-step verification updated.</b>')(d); }).catch(function (er) { busy(btn, false); showBad(f, { 'tf-code': er.message }); });
      return;
    }
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ax="resend-verify"]'); if (!a) return;
    a.disabled = true; api('auth/resend', { body: { email: SI.email, turnstile: tsToken('si') } }).then(function () { SI.msg = 'We sent the confirmation link again. It can take a few minutes. Check your email (and spam folder).'; siRender(); }).catch(function (er) { toast(esc(er.message)); });
  });

  if (page === 'signin') renderSignin(); else if (page === 'join') renderJoin(); else loadAccount();
})();
