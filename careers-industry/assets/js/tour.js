/*! Careers & Industry theme: the Site tour, a walk through the site's pages and account tabs, stop by stop. */
/* Loaded only for an account with a tour (inc/setup.php puts it at CI.tour: role, stop ids, offer, css). Where the person
   is in the tour is kept in this browser tab only (session storage 'ci-tour'); the server hears only the steps
   (POST me/site-tour), one at a time, because the route reads and writes the setting without a lock. Every word is a
   keyed default staff can change on Site messages; T() hands back their text, which is always written as text. */
(function () {
  'use strict';
  if (!window.CI || !CI.tour) return;

  var REST = CI.rest || '', ROUTES = CI.routes || {}, TOUR = CI.tour, ME = (CI.me && CI.me.id) || 0;
  var KEY = 'ci-tour', DONE = 'ci-tour-done', WAIT = 4000, SENT = 1500, GAP = 16, PHONE = '(max-width: 600px)';
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function T(k, d) { var v = CI.text && CI.text[k]; return typeof v === 'string' ? v : d; }
  function api(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, body;
    if (opts.form) body = opts.form; else if (opts.body) { h['Content-Type'] = 'application/json'; body = JSON.stringify(opts.body); }
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(window.ciRestUrl(REST, path), { method: opts.method || (body ? 'POST' : 'GET'), headers: h, body: body, cache: 'no-store', credentials: 'same-origin', keepalive: !!opts.keepalive })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { var e = new Error(d.message || ('Something went wrong (' + r.status + ').')); e.data = d.data || {}; e.status = r.status; throw e; } return d; }); });
  }
  // Each step waits for the one before it, so an 'offered' and the 'started' after it can't overwrite each other. Every
  // step is sent with keepalive, so one already sent still arrives when the tour opens another page straight after.
  var chain = Promise.resolve();
  function send(body) {
    var p = chain.then(function () { return api('me/site-tour', { body: body, keepalive: true }); });
    chain = p.then(function () {}, function () {}); // the next one goes whether this one was saved or not
    return p.catch(function () {}); // the tour runs on without the record
  }
  /* Open url once the steps waiting in the chain have gone (a quick Next on stop 1 would otherwise leave the 'started'
     behind it unsent), but not later than SENT ms: the tour doesn't wait long for a slow network. */
  function leave(url) {
    var go = false, t;
    function now() { if (go) return; go = true; clearTimeout(t); location.assign(url); }
    t = setTimeout(now, SENT);
    chain.then(now);
  }

  /* ---------- The stops ---------- */
  /* Each role's stops by id: the page (a CI.routes view, and the tab on the account page), what to highlight, and the
     words. Which stops a person gets is decided in PHP (cic_site_tour_stops()); <n> in a key is the row in the design's
     table, so it stays the same when a stop is left out. An account tab stop highlights the tab's content (#ac-body);
     the employer partner's post opens their Jobs tab, and meetings opens the Meetings & inquiries tab (#advising). */
  var STOPS = {
    student: {
      account: { view: 'account', tab: 'overview', target: '.ac-tabs', h: T('Site tour|Student › 1 › Heading', 'Your account'), t: T('Site tour|Student › 1 › Text', 'Your profile, saved jobs, applications, events and advising are all here. Use these tabs to move between them. Next steps, below, shows what to do first.') },
      jobs: { view: 'jobs', target: '[data-sec="jobs.board"]', h: T('Site tour|Student › 2 › Heading', 'Jobs and internships'), t: T('Site tour|Student › 2 › Text', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students. The list is updated every weekday morning.') },
      apps: { view: 'account', tab: 'apps', target: '#ac-body', h: T('Site tour|Student › 3 › Heading', 'Track your applications'), t: T('Site tour|Student › 3 › Text', 'Add each role you apply to, and update it as you hear back. Industry Relations can see your list, but not your notes.') },
      events: { view: 'events', target: '[data-sec="events.season"]', h: T('Site tour|Student › 4 › Heading', 'Fairs and events'), t: T('Site tour|Student › 4 › Text', 'Workshops, guest speakers, portfolio reviews and field trips. Sign up here, and your sign-ups show in your account.') },
      advising: { view: 'advising', target: '[data-sec="advising.times"]', h: T('Site tour|Student › 5 › Heading', 'Career advising'), t: T('Site tour|Student › 5 › Text', 'Book a one-on-one with Joey Hartz to talk about your resume, portfolio, internship credit, job search or an offer. Start by picking an open time.') },
      resume: { view: 'resume', target: '[data-sec="resume.guide"]', h: T('Site tour|Student › 6 › Heading', 'Resume and portfolio guides'), t: T('Site tour|Student › 6 › Text', 'Build your resume one section at a time, with examples for your program. The Portfolio page has a guide like this one.') },
      pathways: { view: 'pathways', target: '[data-sec="pathways.programs"]', h: T('Site tour|Student › 7 › Heading', 'Pathways'), t: T('Site tour|Student › 7 › Text', 'See the roles and industries graduates of your program work in. Check the ones you’re interested in right here, and change them any time.') }
    },
    faculty: {
      account: { view: 'account', tab: 'overview', target: '.ac-tabs', h: T('Site tour|Faculty › 1 › Heading', 'Your account'), t: T('Site tour|Faculty › 1 › Text', 'Your event sign-ups and the events you send us are here. Use these tabs to move between them. Next steps, below, shows what to do first.') },
      proposals: { view: 'account', tab: 'proposals', target: '#ac-body', h: T('Site tour|Faculty › 2 › Heading', 'Submit events'), t: T('Site tour|Faculty › 2 › Text', 'Send us an upcoming event or an idea for one, such as a visiting designer for your studio. We review each one and email you.') },
      students: { view: 'account', tab: 'students', target: '#ac-body', h: T('Site tour|Faculty › 3 › Heading', 'Student profiles'), t: T('Site tour|Faculty › 3 › Text', 'See the profiles students chose to share, to find students for a studio, a critique or a partner’s project. You agree to the student information terms the first time.') },
      invite: { view: 'account', tab: 'invite', target: '#ac-body', h: T('Site tour|Faculty › 4 › Heading', 'Invite people'), t: T('Site tour|Faculty › 4 › Text', 'Invite someone you work with to make an account, such as a partner or an alum. We email them a link.') },
      events: { view: 'events', target: '[data-sec="events.season"]', h: T('Site tour|Faculty › 5 › Heading', 'Fairs and events'), t: T('Site tour|Faculty › 5 › Text', 'Workshops, guest speakers, portfolio reviews and field trips. Sign up yourself, or send your students here.') },
      advising: { view: 'advising', target: '[data-sec="advising.times"]', h: T('Site tour|Faculty › 6 › Heading', 'Career advising for your students'), t: T('Site tour|Faculty › 6 › Text', 'Students book one-on-ones with Joey Hartz here. Send them when they ask about resumes, internships or offers.') },
      resume: { view: 'resume', target: '[data-sec="resume.guide"]', h: T('Site tour|Faculty › 7 › Heading', 'Resume and portfolio guides'), t: T('Site tour|Faculty › 7 › Text', 'Guides students can work through on their own, with examples for each program. Link them from your course pages.') }
    },
    employer: {
      account: { view: 'account', tab: 'overview', target: '.ac-tabs', h: T('Site tour|Employer partner › 1 › Heading', 'Your account'), t: T('Site tour|Employer partner › 1 › Text', 'Your organization, your job posts and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.') },
      org: { view: 'account', tab: 'org', target: '#ac-body', h: T('Site tour|Employer partner › 2 › Heading', 'Your organization'), t: T('Site tour|Employer partner › 2 › Text', 'Your organization’s details, Members and what it has sent us. Every Member shares its job posts and proposals.') },
      post: { view: 'account', tab: 'jobs', target: '#ac-body', h: T('Site tour|Employer partner › 3 › Heading', 'Post a job'), t: T('Site tour|Employer partner › 3 › Text', 'Post an internship or entry-level role. We review each post before it goes on the Jobs & Internships page.') },
      students: { view: 'account', tab: 'students', target: '#ac-body', h: T('Site tour|Employer partner › 4 › Heading', 'Student profiles'), t: T('Site tour|Employer partner › 4 › Text', 'See the profiles and resumes students chose to share with partners. You agree to the student information terms the first time.') },
      proposals: { view: 'account', tab: 'proposals', target: '#ac-body', h: T('Site tour|Employer partner › 5 › Heading', 'Propose a project or event'), t: T('Site tour|Employer partner › 5 › Text', 'Propose a sponsored studio project or an event for students. We reply by email.') },
      expo: { view: 'expo', target: '[data-sec="expo.register"]', h: T('Site tour|Employer partner › 6 › Heading', 'Illinois Design Expo'), t: T('Site tour|Employer partner › 6 › Text', 'Meet Illinois design students in Chicago. Choose a Sponsorship Package and register your organization’s table here.') },
      meetings: { view: 'account', tab: 'advising', target: '#ac-body', h: T('Site tour|Employer partner › 7 › Heading', 'Meetings and inquiries'), t: T('Site tour|Employer partner › 7 › Text', 'Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.') }
    },
    community: {
      account: { view: 'account', tab: 'overview', target: '.ac-tabs', h: T('Site tour|Community partner › 1 › Heading', 'Your account'), t: T('Site tour|Community partner › 1 › Text', 'Your organization and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.') },
      org: { view: 'account', tab: 'org', target: '#ac-body', h: T('Site tour|Community partner › 2 › Heading', 'Your organization'), t: T('Site tour|Community partner › 2 › Text', 'Your organization’s details, Members and what it has sent us. Every Member shares its proposals.') },
      community: { view: 'community', target: '[data-sec="community.ways"]', h: T('Site tour|Community partner › 3 › Heading', 'Ways to work together'), t: T('Site tour|Community partner › 3 › Text', 'Host a design student as an intern, or have a class work on a local need.') },
      proposals: { view: 'account', tab: 'proposals', target: '#ac-body', h: T('Site tour|Community partner › 4 › Heading', 'Suggest a project or event'), t: T('Site tour|Community partner › 4 › Text', 'Tell us about a project or event you have in mind. We reply by email.') },
      students: { view: 'account', tab: 'students', target: '#ac-body', h: T('Site tour|Community partner › 5 › Heading', 'Student profiles'), t: T('Site tour|Community partner › 5 › Text', 'See the profiles students chose to share with partners. You agree to the student information terms the first time.') },
      meetings: { view: 'account', tab: 'advising', target: '#ac-body', h: T('Site tour|Community partner › 6 › Heading', 'Meetings and inquiries'), t: T('Site tour|Community partner › 6 › Text', 'Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.') }
    },
    alumni: {
      account: { view: 'account', tab: 'overview', target: '.ac-tabs', h: T('Site tour|Alumni › 1 › Heading', 'Your account'), t: T('Site tour|Alumni › 1 › Text', 'Your profile, saved jobs and events are here. Use these tabs to move between them. Next steps, below, shows what to do first.') },
      profile: { view: 'account', tab: 'profile', target: '#ac-body', h: T('Site tour|Alumni › 2 › Heading', 'Your profile'), t: T('Site tour|Alumni › 2 › Text', 'Tell us where you are now. You can choose to show your profile on the Alumni page.') },
      alumni: { view: 'alumni', target: '[data-sec="alumni.help"]', h: T('Site tour|Alumni › 3 › Heading', 'Ways to help'), t: T('Site tour|Alumni › 3 › Text', 'Review portfolios, speak to a class or mentor a student. Each one starts here.') },
      jobs: { view: 'jobs', target: '[data-sec="jobs.board"]', h: T('Site tour|Alumni › 4 › Heading', 'Jobs and internships'), t: T('Site tour|Alumni › 4 › Text', 'Internships and entry-level roles, updated every weekday morning. Hiring? You can ask to be an Employer Partner from your Overview.') },
      invite: { view: 'account', tab: 'invite', target: '#ac-body', h: T('Site tour|Alumni › 5 › Heading', 'Invite a fellow alum'), t: T('Site tour|Alumni › 5 › Text', 'Invite an alum you know to make an account. We email them a link.') },
      events: { view: 'events', target: '[data-sec="events.season"]', h: T('Site tour|Alumni › 6 › Heading', 'Fairs and events'), t: T('Site tour|Alumni › 6 › Text', 'Talks, exhibitions and portfolio reviews you can come back for. Sign up here.') },
      meetings: { view: 'account', tab: 'advising', target: '#ac-body', h: T('Site tour|Alumni › 7 › Heading', 'Meetings and inquiries'), t: T('Site tour|Alumni › 7 › Text', 'Book a meeting with Industry Relations, or send us an update. Your meetings and inquiries show here.') }
    }
  };
  var W = {
    count: T('Site tour|Panel › Stop count', 'Stop {n} of {total}'),
    back: T('Site tour|Panel › Back', 'Back'),
    next: T('Site tour|Panel › Next', 'Next'),
    finish: T('Site tour|Panel › Finish', 'Finish'),
    exit: T('Site tour|Panel › Exit', 'Exit tour'),
    resume: T('Site tour|Panel › Resume', 'Resume tour')
  };
  var TABLE = STOPS[TOUR.role] || {};
  var IDS = (Array.isArray(TOUR.stops) ? TOUR.stops : []).filter(function (id) { return Object.prototype.hasOwnProperty.call(TABLE, id); });

  function view() { var v = document.getElementById('view'); return v ? v.getAttribute('data-view') || '' : ''; }
  function tab() { var h = (location.hash || '').slice(1); return h.indexOf('app-') === 0 ? 'apps' : h || 'overview'; } // as the account page reads it
  function stop(i) { return TABLE[IDS[i]]; }
  function here(s) { return s.view === view(); } // an account tab is on the same page
  function pageOf(s) { return (ROUTES[s.view] || '/') + (s.tab ? '#' + s.tab : ''); }

  /* ---------- Where they are: { id, role, stops, i, paused } in this tab ---------- */
  /* id is the account's: on a shared computer, the next person to sign in in this tab doesn't get the last one's tour. */
  var MEM = null; // when storage is refused (private mode), the tour runs on this page only
  function load() {
    var s = MEM;
    try { s = JSON.parse(sessionStorage.getItem(KEY)); } catch (e) {}
    var ok = s && typeof s === 'object' && s.id === ME && s.role === TOUR.role && Array.isArray(s.stops) && s.stops.join() === IDS.join() && typeof s.i === 'number' && s.i >= 0 && s.i < IDS.length && s.i === Math.floor(s.i);
    if (!ok && s) clear();
    return ok ? s : null;
  }
  function save(s) { MEM = s; try { sessionStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }
  function clear() { MEM = null; try { sessionStorage.removeItem(KEY); } catch (e) {} }

  /* ---------- Drawing ---------- */
  var cssReady = null;
  function css() { // the stylesheet, the first time anything is drawn; resolves once it has loaded (or failed)
    if (cssReady) return cssReady;
    cssReady = new Promise(function (done) {
      var l = document.getElementById('ci-tour-css');
      if (l) return done();
      l = document.createElement('link');
      l.rel = 'stylesheet'; l.id = 'ci-tour-css'; l.href = TOUR.css || '';
      l.onload = l.onerror = function () { done(); };
      setTimeout(done, 3000);
      document.head.appendChild(l);
    });
    return cssReady;
  }
  function el(tag, attrs, text) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) { e.setAttribute(k, attrs[k]); });
    if (text != null) e.textContent = text;
    return e;
  }

  var S = null, panel = null, target = null, shown = -1, ownHash = null, watch = null, placeQ = 0, resumeBtn = null, token = 0;
  function busy() { return !!panel && panel.classList.contains('is-moving'); }

  function drawPanel() {
    if (panel) return panel;
    panel = el('div', { id: 'ci-tour', 'class': 'ci-tour', role: 'dialog', 'aria-labelledby': 'ci-tour-n ci-tour-h', 'aria-describedby': 'ci-tour-t' });
    panel.appendChild(el('span', { 'class': 'ci-tour-arrow', 'aria-hidden': 'true' }));
    panel.appendChild(el('p', { id: 'ci-tour-n', 'class': 'ci-tour-n', 'aria-live': 'polite' }));
    panel.appendChild(el('h2', { id: 'ci-tour-h', tabindex: '-1' }));
    panel.appendChild(el('p', { id: 'ci-tour-t' }));
    panel.appendChild(el('div', { 'class': 'ci-tour-acts' }));
    panel.addEventListener('keydown', function (e) { if ((e.key === 'Escape' || e.key === 'Esc') && !busy()) { e.preventDefault(); exit(); } }); // not while the next page opens
    document.body.appendChild(panel);
    return panel;
  }
  // aria-disabled rather than disabled once it has been used: a disabled button loses focus to the page, and nothing is said
  function button(cls, text, fn) { var b = el('button', { 'class': cls, type: 'button' }, text); b.addEventListener('click', function () { if (b.getAttribute('aria-disabled') !== 'true') fn(); }); return b; }
  function fill(i) {
    var s = stop(i), last = i === IDS.length - 1, acts = $('.ci-tour-acts', panel);
    $('#ci-tour-n', panel).textContent = W.count.split('{n}').join(String(i + 1)).split('{total}').join(String(IDS.length));
    $('#ci-tour-h', panel).textContent = s.h;
    $('#ci-tour-t', panel).textContent = s.t;
    acts.textContent = '';
    if (i > 0) acts.appendChild(button('btn', W.back, function () { go(i - 1); }));
    acts.appendChild(button('btn hot', last ? W.finish : W.next, function () { if (last) finish(); else go(i + 1); }));
    acts.appendChild(button('link', W.exit, exit));
  }
  function unhighlight() { if (target) target.classList.remove('ci-tour-on', 'is-inset'); target = null; }
  /* A target that reaches the window's sides (a full-width section) has its outline drawn inside it, so every side shows. */
  function inset() {
    if (!target) return;
    var r = target.getBoundingClientRect();
    target.classList.toggle('is-inset', r.left < 8 || r.right > document.documentElement.clientWidth - 8);
  }
  function removePanel() {
    token++;
    unhighlight();
    if (watch) { watch.disconnect(); watch = null; }
    if (panel) { panel.remove(); panel = null; }
    shown = -1;
    pad();
  }
  /* WCAG 2.4.11: the sheet and Resume tour are fixed over the bottom of the window, so the page keeps that much of it
     clear (scroll-padding), and the browser scrolls whatever a keyboard user moves to above them. */
  function pad() {
    var h = 0;
    if (panel && panel.classList.contains('is-sheet')) h = panel.offsetHeight;
    else if (resumeBtn && resumeBtn.isConnected) h = Math.max(0, innerHeight - resumeBtn.getBoundingClientRect().top);
    document.documentElement.style.scrollPaddingBottom = h ? Math.ceil(h + GAP) + 'px' : '';
  }

  /* The first element matching sel, waiting up to WAIT ms for the page to draw it (sections and the account page are
     drawn after load and say nothing when they are done). */
  function waitFor(sel) {
    return new Promise(function (done) {
      var f = $(sel);
      if (f) return done(f);
      var mo = new MutationObserver(function () { var x = $(sel); if (x) { mo.disconnect(); clearTimeout(t); done(x); } });
      var t = setTimeout(function () { mo.disconnect(); done(null); }, WAIT);
      mo.observe(document.body, { childList: true, subtree: true });
    });
  }
  function headerBottom() { var h = $('.hdr'); return h ? Math.max(0, h.getBoundingClientRect().bottom) : 0; }
  function scrollTo(y) { window.scrollTo({ top: Math.max(0, y), behavior: RM ? 'auto' : 'smooth' }); }

  /* Beside the target above 600px wide (right, left, then above it), else a bottom sheet. Returns whether it is a sheet. */
  function place() {
    if (!panel) return true;
    inset();
    var sheet = !target || matchMedia(PHONE).matches, side = '';
    panel.classList.remove('is-right', 'is-left', 'is-above', 'is-sheet');
    panel.style.left = panel.style.top = '';
    var arrow = $('.ci-tour-arrow', panel);
    arrow.style.left = arrow.style.top = '';
    if (!sheet) {
      var vw = document.documentElement.clientWidth, r = target.getBoundingClientRect(), pw = panel.offsetWidth, ph = panel.offsetHeight;
      // window coordinates to the panel's own (the document's, unless the body is positioned)
      var b = getComputedStyle(document.body).position === 'static' ? null : document.body.getBoundingClientRect();
      var ox = b ? -b.left : scrollX, oy = b ? -b.top : scrollY, left, top; // left in window coordinates, top in the panel's
      if (r.right + GAP + pw <= vw - GAP) { side = 'right'; left = r.right + GAP; top = r.top + oy; }
      else if (r.left - GAP - pw >= GAP) { side = 'left'; left = r.left - GAP - pw; top = r.top + oy; }
      else if (r.top + scrollY - ph - GAP >= 0) { side = 'above'; left = Math.min(Math.max(r.left, GAP), vw - GAP - pw); top = r.top + oy - ph - GAP; }
      if (side) {
        panel.classList.add('is-' + side);
        panel.style.left = Math.round(left + ox) + 'px';
        panel.style.top = Math.round(top) + 'px';
        if (side === 'above') arrow.style.left = Math.round(Math.min(Math.max(r.left + 24 - left, 16), pw - 32)) + 'px';
        else arrow.style.top = Math.round(Math.min(Math.max(Math.min(r.height / 2, 24), 16), ph - 32)) + 'px';
      } else sheet = true;
    }
    if (sheet) panel.classList.add('is-sheet');
    pad();
    return sheet;
  }
  /* Bring the stop into view: the panel and the target's top beside it, or the target's top just under the header above
     the sheet. */
  function reveal(sheet) {
    if (!target) return;
    var hb = headerBottom(), r = target.getBoundingClientRect();
    if (sheet) return scrollTo(scrollY + r.top - hb - GAP);
    var p = panel.getBoundingClientRect();
    scrollTo(scrollY + Math.min(r.top, p.top) - hb - GAP);
  }
  function replace() { // after the page redraws (a late section, the account page's tab) or the window changes size
    if (placeQ) return;
    placeQ = requestAnimationFrame(function () {
      placeQ = 0;
      if (shown < 0 || !panel) return pad(); // Resume tour's height, at the window's new size
      if (target && !target.isConnected) { // the page drew the target again: highlight the new one
        target = $(stop(shown).target);
        if (target) target.classList.add('ci-tour-on');
      }
      place();
    });
  }

  /* Show stop i, on this page. */
  function show(i) {
    var s = stop(i), my = ++token;
    if (resumeBtn) { resumeBtn.remove(); resumeBtn = null; pad(); }
    if (s.tab && tab() !== s.tab) { // the account page draws the tab on its own hashchange; show the stop after it has
      ownHash = s.tab;
      location.hash = s.tab;
      return;
    }
    unhighlight();
    shown = i;
    Promise.all([css(), waitFor(s.target)]).then(function (r) {
      if (my !== token) return; // another stop, or the tour ended, while this one waited
      drawPanel();
      panel.classList.remove('is-moving', 'is-fallback');
      fill(i);
      target = r[1];
      if (target) target.classList.add('ci-tour-on'); else panel.classList.add('is-fallback');
      reveal(place());
      $('#ci-tour-h', panel).focus({ preventScroll: true });
      if (!watch) {
        watch = new MutationObserver(function (ms) { if (ms.some(function (m) { return !panel || !panel.contains(m.target); })) replace(); });
        watch.observe(document.body, { childList: true, subtree: true });
      }
    });
  }
  /* Go to stop j: shown here when it is on this page, else its page opens and the panel picks up there. */
  function go(j) {
    var s = stop(j);
    S.i = j; S.paused = false; save(S);
    if (here(s)) return show(j);
    moving();
    leave(pageOf(s));
  }
  function moving() { // focus stays on the button they used
    if (!panel) return;
    panel.classList.add('is-moving');
    Array.prototype.forEach.call(panel.querySelectorAll('button'), function (b) { b.setAttribute('aria-disabled', 'true'); });
  }

  function start(from) {
    TOUR.offer = false;
    dropCard();
    S = { id: ME, role: TOUR.role, stops: IDS.slice(), i: 0, paused: false };
    save(S);
    send({ action: 'started', from: from, stops: IDS.length });
    removePanel();
    go(0);
  }
  function exit() {
    if (shown < 0 || busy()) return;
    send({ action: 'exited', stop: shown + 1, stops: IDS.length });
    clear(); S = null;
    removePanel();
    var f = $('[data-ci-tour="overview"]') || document.getElementById('view');
    if (f) f.focus();
  }
  function finish() {
    send({ action: 'finished', stops: IDS.length });
    clear(); S = null;
    try { sessionStorage.setItem(DONE, '1'); } catch (e) {}
    moving();
    if (view() === 'account') { removePanel(); ownHash = 'overview'; if (tab() === 'overview') { ownHash = null; landed(); } else location.hash = 'overview'; return; }
    leave((ROUTES.account || '/') + '#overview');
  }
  /* Back on Overview after Finish: Next steps in view, focus on Take the tour. */
  function landed() {
    var done = false;
    try { done = sessionStorage.getItem(DONE) === '1'; sessionStorage.removeItem(DONE); } catch (e) {}
    if (!done) return;
    waitFor('#ac-next').then(function (n) {
      if (n) n.scrollIntoView({ block: 'start', behavior: RM ? 'auto' : 'smooth' });
      var f = $('[data-ci-tour="overview"]') || document.getElementById('view');
      if (f) f.focus({ preventScroll: !!n });
    });
  }

  function pause() {
    S.paused = true; save(S);
    removePanel();
    drawResume();
  }
  function drawResume() {
    if (resumeBtn) return;
    resumeBtn = button('btn solid ci-tour-resume', W.resume, function () {
      if (resumeBtn) resumeBtn.setAttribute('aria-disabled', 'true'); // kept focused while the stop's page opens
      go(S.i);
    });
    document.body.appendChild(resumeBtn);
    css().then(pad); // its place and height come with the stylesheet
  }

  /* ---------- The offer card and Overview's link (account.js draws them through CI_TOUR) ---------- */
  var offered = false;
  function dropCard() { Array.prototype.forEach.call(document.querySelectorAll('.ci-tour-offer'), function (c) { c.remove(); }); }
  function offerCard() {
    if (!TOUR.offer || !IDS.length) return '';
    css();
    if (!offered) { offered = true; send({ action: 'offered' }); }
    return '<section class="ac-sec ci-tour-offer" aria-labelledby="ci-tour-offer-h"><h2 id="ci-tour-offer-h">' + esc(T('Site tour|Offer › Heading', 'Take a short tour of the site')) + '</h2>' +
      '<p class="muted">' + esc(T('Site tour|Offer › Text', 'See where to find what you need on the site, and what each part of your account is for. It takes about two minutes.')) + '</p>' +
      '<p class="ac-acts"><button class="btn hot" type="button" data-ci-tour="offer">' + esc(T('Site tour|Offer › Start', 'Start the tour')) + '</button> ' +
      '<button class="btn" type="button" data-ci-tour="decline">' + esc(T('Site tour|Offer › Not now', 'Not now')) + '</button></p></section>';
  }
  function link() { return !IDS.length ? '' : '<button class="link" type="button" data-ci-tour="overview">' + esc(T('Site tour|Link › Take the tour', 'Take the tour')) + '</button>'; }
  var toastT;
  function decline() {
    TOUR.offer = false;
    dropCard();
    send({ action: 'declined' });
    var t = $('#toast');
    if (t) {
      t.innerHTML = '<b>' + esc(T('Site tour|Offer › Toast heading', 'No problem.')) + '</b> ' + esc(T('Site tour|Offer › Toast text', 'You can take the tour any time from your Overview or the account menu.'));
      t.classList.add('show'); clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove('show'); }, 3200);
    }
    var f = $('[data-ci-tour="overview"]'); if (f) f.focus();
  }
  window.CI_TOUR = { offerCard: offerCard, link: link };

  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ci-tour]');
    if (!b || !IDS.length) return;
    var k = b.getAttribute('data-ci-tour');
    if (k === 'offer') start('offer');
    else if (k === 'overview') start('overview');
    else if (k === 'decline') decline();
  });
  window.addEventListener('hashchange', function () {
    if (ownHash) { // the tour's own change, ignored once: the account page draws the tab first, then the stop is shown
      var want = ownHash;
      ownHash = null;
      if (tab() === want) { setTimeout(function () { if (!S) landed(); else if (!S.paused) show(S.i); }, 0); return; }
    }
    // another account tab, by a link of their own: the tour pauses
    if (S && !S.paused && shown > -1 && stop(shown).tab && tab() !== stop(shown).tab) pause();
  });
  window.addEventListener('resize', replace);

  /* ---------- On load ---------- */
  function boot() {
    if (!IDS.length) return;
    var menu = false;
    if (/[?&]tour=menu(&|$)/.test(location.search)) {
      var u = new URL(location.href); u.searchParams.delete('tour');
      history.replaceState(history.state, '', u.pathname + u.search + u.hash);
      menu = view() === 'account';
    }
    S = load();
    if (menu || S) TOUR.offer = false; // no offer card (and no 'offered') while a tour starts or runs
    if (menu) return start('menu');
    if (view() === 'account') landed();
    pickUp();
  }
  /* A tour running in this tab: its stop is on this page (and tab), so show it; or they opened this page themselves, so
     it pauses. */
  function pickUp() {
    if (!S) return;
    var s = stop(S.i);
    if (!S.paused && here(s) && (!s.tab || s.tab === tab())) return show(S.i);
    if (!S.paused) { S.paused = true; save(S); }
    drawResume();
  }
  boot();
  // back to a page kept in the browser's history cache: start again from what this tab holds now
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    if (resumeBtn) { resumeBtn.remove(); resumeBtn = null; }
    removePanel();
    S = load();
    if (S) TOUR.offer = false;
    pickUp();
  });
})();
