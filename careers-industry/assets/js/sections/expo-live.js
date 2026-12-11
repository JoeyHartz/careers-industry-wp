/*! Careers & Industry: Illinois Design Expo features (date and countdown, Sponsorship Packages, Table Registration, Exhibitors, status, sign-up, Attending students, menu, Representative's table, Program, My Expo, Program Pitch, Panel invitations, Expo Survey, Expo invitations). */
/* Loaded on pages that hold an expo.* section (inc/sections.php, ci_section_files()). Each is a feature: placed by
   editors in the inserter, drawn as its live part only, with its heading and intro as blocks around it.
   The Expo's public details come with the page (CI.expo, cic_expo_front()); a signed-in person's own organization and
   its Table Registration come from GET /expo/me (no-store), so nothing about a person is ever in the page's HTML.
   Everything typed by a person or an organization is drawn as text. */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, esc = A.esc, split = A.split;

  var TZ = 'America/Chicago';
  var MAX_REPS = 6, MAX_LOOKING = 400, LOGO_MAX = 2 * 1024 * 1024, LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
  /* The program list (CIC_MAJORS, as CI.site.majors): [ key, name as the server sends it, name drawn as text ]. */
  function disciplines() {
    var m = (A.CI.site && A.CI.site.majors) || {};
    return Object.keys(m).map(function (k) { var l = String((m[k] && m[k].label) || k); return [k, l, esc(l)]; });
  }
  function discLabel(name) { return esc(name); }

  /* State shared by the features: the person's /expo/me answer, the registration form and the sign-up. */
  var X = { me: null, loading: false, failed: false, again: false, edit: false, busy: false, err: '', fields: {}, draft: null, filter: '', saved: '', logo: null, attBusy: false, attErr: '', attNote: '' }; // logo: the File chosen, kept while the form is drawn again

  function expo() { return A.CI.expo || null; }
  function now() { return Date.now() / 1000; }
  function isPast(e) { return !e || e.status !== 'published' || now() > (e.end || 0); } // a past (or cancelled) Expo has no date to show
  /* A cancelled Expo stays on the pages (R17): its notice, and a closed message where a feature's form would be. */
  function isCancelled(e) { return !!e && e.status === 'cancelled'; }
  function cancelledNotice() { return T('Illinois Design Expo|Cancelled › Notice', 'This year’s Expo is cancelled'); }
  function cancelledClosed() { return '<p class="expo-line expo-closed">' + T('Illinois Design Expo|Cancelled › Closed', 'The Expo is cancelled, so this is closed.') + '</p>'; }
  function attr(s) { return String(s).replace(/"/g, '&quot;'); }
  function webUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; }
  function host(u) { try { return new URL(u).host.replace(/^www\./, ''); } catch (e) { return u; } }
  function initials(n) { return String(n || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); }
  /* The invoice note, only when some package costs anything (a free table is never invoiced). */
  function invoiceNote(pkgs) {
    return (pkgs || []).some(function (p) { return +p.price > 0; }) ? '<p class="small muted expo-invoice">' + T('Illinois Design Expo|Packages › Invoice note', 'We’ll invoice you after we confirm your table.') + '</p>' : '';
  }
  function money(n) { return '$' + Number(n || 0).toLocaleString('en-US'); }
  function tablesText(n) { return n + ' ' + (n === 1 ? T('Illinois Design Expo|Packages › Table, one', 'table') : T('Illinois Design Expo|Packages › Tables, many', 'tables')); }
  function contactHref() {
    var c = (A.CI.routes || {}).contact || '/contact/';
    return c + (c.indexOf('?') > -1 ? '&' : '?') + 'interest=' + encodeURIComponent('Career fair');
  }
  /* Back to this page after signing in, without a Representative's link token (?rep=&t=), a Panel invitation's
     signature (?panel=&do=&sig=) or an Expo Survey or opt-out link's (?survey=&sig=, ?optout=&sig=) in the address it carries. */
  var LINK_KEYS = ['rep', 't', 'panel', 'do', 'sig', 'survey', 'optout'];
  function signinHref() {
    var s = A.ACCT.signin;
    try {
      var u = new URL(location.href);
      if (!LINK_KEYS.some(function (k) { return u.searchParams.has(k); })) return A.signinHref();
      LINK_KEYS.forEach(function (k) { u.searchParams.delete(k); });
      return s + (s.indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(u.href);
    } catch (e) { return A.signinHref(); }
  }
  function signinLink(label) {
    return A.ACCT && A.ACCT.signin ? '<a class="btn hot expo-signin" href="' + esc(signinHref()) + '">' + label + ' ' + A.ARR + '</a>' : '';
  }
  /* Who is looking: students and faculty never see Table registration; everyone else signed in asks /expo/me. */
  function kind() { return A.ME ? A.ME.kind : ''; }
  function neverPartner() { var k = kind(); return k === 'student' || k === 'faculty'; }

  function rest(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' }, CI = A.CI, form = typeof FormData !== 'undefined' && opts.body instanceof FormData;
    if (opts.body && !form) h['Content-Type'] = 'application/json';
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(A.restUrl(path), { method: opts.method || 'GET', headers: h, body: opts.body ? (form ? opts.body : JSON.stringify(opts.body)) : undefined, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { var e = new Error(d.message || 'Something went wrong.'); e.data = d; throw e; } return d; }); });
  }
  /* GET /expo/me once per page, shared by these features and "Show to" groups (site.js, ciShow()): A.expoMe() is
     that first answer (a rejected promise when signed out, in the editor or with no Expo). */
  var ME_ONCE = null;
  A.expoMe = function () {
    if (!ME_ONCE) ME_ONCE = !A.ME || A.CI.editor || !expo() || !A.CI.rest ? Promise.reject(new Error('no expo/me')) : rest('expo/me');
    return ME_ONCE;
  };
  function loadMe() {
    if (X.me || X.loading || X.failed || !A.ME || A.CI.editor || !expo() || !A.CI.rest) return;
    X.loading = true;
    (X.again ? rest('expo/me') : A.expoMe()).then(function (d) { X.me = d; X.failed = false; }).catch(function () { X.failed = true; })
      .then(function () { X.loading = false; drawAll(); });
  }
  /* After a change: the packages' places left (public data) and the person's registration. */
  function refresh() {
    rest('expo').then(function (d) { A.CI.expo = d; }).catch(function () {}).then(function () { X.me = null; X.failed = false; X.again = true; loadMe(); drawAll(); });
  }
  /* A box drawn again keeps the field that had focus, and its caret, the way review-event.js does (audit Q28): the field is
     found again by its id, else its name (and value, for a choice), else its button's data-action and the data-* that
     tell buttons with the same action apart (FOCUS_KEYS). */
  var FOCUS_KEYS = ['data-id', 'data-pkg', 'data-i', 'data-v', 'data-item', 'data-do'];
  function focusOf(box) {
    var el = document.activeElement;
    if (!el || el === box || !box.contains(el)) return null;
    var k = { id: el.id || '', name: el.name || '', value: el.type === 'radio' || el.type === 'checkbox' ? el.value : null, act: el.getAttribute('data-action'), keys: FOCUS_KEYS.map(function (a) { return el.getAttribute(a); }), from: null, to: null };
    try { k.from = el.selectionStart; k.to = el.selectionEnd; } catch (e) {} // a field without a caret
    return k;
  }
  function focusBack(box, k) {
    if (!k || (!k.id && !k.name && !k.act)) return;
    var el = Array.prototype.filter.call(box.querySelectorAll('input, textarea, select, button, a'), function (x) {
      return k.id ? x.id === k.id : k.name ? x.name === k.name && (k.value == null || x.value === k.value) : x.getAttribute('data-action') === k.act && FOCUS_KEYS.every(function (a, i) { return x.getAttribute(a) === k.keys[i]; });
    })[0];
    if (!el) return;
    try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
    try { if (k.from != null) el.setSelectionRange(k.from, k.to); } catch (e) {}
  }
  /* Fill each feature's box again; a box with nothing left to show hides the heading blocks around it. A box whose HTML
     is the same as last time is left as it is, so its live region isn't read out again (Q28). */
  function drawAll(kept) {
    if (kept !== true) keepDraft(); // what's typed in the forms survives the redraw (unless the caller just changed that draft)
    if (kept !== 'pitch') keepPitch();
    keepSurvey(); // and the Expo Survey's answers
    [['.expo-reg-box', regInner], ['.expo-pk-box', pkgsInner], ['.expo-ex-box', exInner], ['.expo-st-box', statusInner], ['.expo-su-box', signupInner], ['.expo-at-box', attInner], ['.expo-rp-box', repInner],
      ['.expo-pg-box', progInner], ['.expo-my-box', myInner], ['.expo-pi-box', pitchInner], ['.expo-pn-box', panelInner], ['.expo-sv-box', surveyInner], ['.expo-oo-box', optoutInner]].forEach(function (x) {
      Array.prototype.forEach.call(document.querySelectorAll(x[0]), function (box) {
        var html = x[1]();
        if (box.ciHtml !== html) { var fk = focusOf(box); box.innerHTML = html; box.ciHtml = html; focusBack(box, fk); }
        var around = box.closest('[data-ci-core]') && box.closest('.wp-block-group.is-style-section');
        if (around) around.hidden = !html.trim();
        box.hidden = !html.trim();
      });
    });
    var mine = takingPart(); // the Expo menu's My Expo link: only for people taking part
    Array.prototype.forEach.call(document.querySelectorAll('.expo-menu-my'), function (li) { li.hidden = !mine; });
  }

  /* ---------- Expo date and countdown ---------- */
  var cdTimer = null;
  function tick() {
    var els = document.querySelectorAll('.expo-cd');
    if (!els.length) { clearInterval(cdTimer); cdTimer = null; return; }
    Array.prototype.forEach.call(els, function (el) {
      var ms = Math.max(0, +el.getAttribute('data-at') - Date.now());
      var v = { d: Math.floor(ms / 86400000), h: Math.floor(ms / 3600000) % 24, m: Math.floor(ms / 60000) % 60, s: Math.floor(ms / 1000) % 60 };
      Array.prototype.forEach.call(el.querySelectorAll('[data-u]'), function (b) { var u = b.getAttribute('data-u'); b.textContent = u === 'd' ? v.d : String(v[u]).padStart(2, '0'); });
    });
  }
  function whenHtml() {
    var e = expo();
    if (isCancelled(e)) return '<div class="expo-when expo-cancelled"><p class="expo-date">' + cancelledNotice() + '</p>' + (e.title ? '<p class="expo-hours">' + esc(e.title) + '</p>' : '') + '</div>';
    if (isPast(e)) return '<div class="expo-when"><p class="expo-date">' + T('Illinois Design Expo|Date › To be announced', 'Date to be announced') + '</p></div>';
    var s = new Date(e.start * 1000), en = new Date(e.end * 1000);
    var day = s.toLocaleDateString('en-US', { timeZone: TZ, weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    var t = function (d) { return d.toLocaleTimeString('en-US', { timeZone: TZ, hour: 'numeric', minute: '2-digit' }); };
    if (!cdTimer && !A.CI.editor) setTimeout(function () { tick(); if (!cdTimer) cdTimer = setInterval(tick, 1000); }, 0);
    return '<div class="expo-when">' +
      '<p class="expo-date"><time datetime="' + esc(s.toISOString()) + '">' + esc(day) + '</time></p>' +
      '<p class="expo-hours">' + esc(t(s)) + ' – ' + esc(t(en)) + '</p>' +
      (e.venue || e.address ? '<p class="expo-venue">' + (e.venue ? '<b>' + esc(e.venue) + '</b>' : '') + (e.venue && e.address ? '<br>' : '') + (e.address ? esc(e.address) : '') + '</p>' : '') +
      '<div class="cd expo-cd" role="timer" aria-label="' + attr(T('Illinois Design Expo|Date › Countdown label', 'Time until the Expo')) + '" data-at="' + (e.start * 1000) + '">' +
      '<div><b data-u="d">0</b><span>' + T('Illinois Design Expo|Date › Days', 'Days') + '</span></div><div><b data-u="h">00</b><span>' + T('Illinois Design Expo|Date › Hours', 'Hours') + '</span></div>' +
      '<div><b data-u="m">00</b><span>' + T('Illinois Design Expo|Date › Minutes', 'Minutes') + '</span></div><div><b data-u="s">00</b><span>' + T('Illinois Design Expo|Date › Seconds', 'Seconds') + '</span></div></div></div>';
  }
  SECTION('expo.when', 'Expo date and countdown', function () {
    return split(T('Illinois Design Expo|Date › Eyebrow', 'When'), T('Illinois Design Expo|Date › Heading', 'Save the date'), whenHtml());
  }, { extra: true, core: function () { return whenHtml(); } });

  /* ---------- Sponsorship Packages ---------- */
  function pkgButton(p) {
    var e = expo();
    if (p.left === 0 || now() > (e.reg_close || 0) || A.CI.editor) return '';
    if (!A.ME) return signinLink(T('Illinois Design Expo|Packages › Sign in button', 'Sign in to register'));
    // signed in: only once /expo/me says this person may register now (no button flashing up for anyone it isn't for)
    if (!X.me || X.me.can !== '' || editing()) return '';
    return '<button class="btn expo-pick" type="button" data-action="expo-pick" data-pkg="' + (+p.id) + '">' + T('Illinois Design Expo|Packages › Register button', 'Register') + ' ' + A.ARR + '</button>';
  }
  function pkgsInner() {
    var e = expo();
    if (isPast(e) || !(e.packages || []).length) return '';
    return '<div class="tiers expo-pkgs">' + e.packages.map(function (p) {
      var left = p.left === 0 ? '<span class="expo-chip expo-sold">' + T('Illinois Design Expo|Packages › Sold out', 'Sold out') + '</span>'
        : p.left ? '<span class="expo-chip">' + p.left + ' ' + (p.left === 1 ? T('Illinois Design Expo|Packages › Left, one', 'place left') : T('Illinois Design Expo|Packages › Left, many', 'places left')) + '</span>' : '';
      return '<div class="tier lt expo-pkg' + (p.left === 0 ? ' is-sold' : '') + '"><span class="eyebrow" style="color:inherit">' + esc(p.name) + '</span><strong>' + esc(money(p.price)) + '</strong>' +
        '<span>' + esc(tablesText(p.tables)) + '</span>' + left +
        (p.benefits || []).map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + pkgButton(p) + '</div>';
    }).join('') + '</div>' + invoiceNote(e.packages);
  }
  SECTION('expo.packages', 'Sponsorship packages', function () {
    loadMe();
    var h = pkgsInner();
    return h ? split(T('Illinois Design Expo|Packages › Eyebrow', 'Packages'), T('Illinois Design Expo|Packages › Heading', 'Sponsorship Packages'), '<div class="expo-pk-box">' + h + '</div>') : '';
  }, { extra: true, core: function () { loadMe(); var h = pkgsInner(); return h ? '<div class="expo-pk-box">' + h + '</div>' : ''; } });

  /* ---------- Table registration ---------- */
  var STATUS = function (s) {
    return { pending: T('Illinois Design Expo|Table registration › Status, pending', 'Pending'), confirmed: T('Illinois Design Expo|Table registration › Status, confirmed', 'Confirmed'), withdraw_req: T('Illinois Design Expo|Table registration › Status, withdrawal requested', 'Withdrawal requested'), declined: T('Illinois Design Expo|Table registration › Status, declined', 'Declined'), withdrawn: T('Illinois Design Expo|Table registration › Status, withdrawn', 'Withdrawn') }[s] || esc(s);
  };
  var PAY = function (p) {
    return { none: T('Illinois Design Expo|Table registration › Payment, not invoiced', 'Not invoiced'), invoiced: T('Illinois Design Expo|Table registration › Payment, invoiced', 'Invoiced'), paid: T('Illinois Design Expo|Table registration › Payment, paid', 'Paid') }[p] || esc(p);
  };
  /* The registration the form changes: the organization's, unless it was withdrawn (then the form registers again). */
  function editing() { var r = X.me && X.me.reg; return r && r.status !== 'withdrawn' ? r : null; }
  /* A withdrawn registration can be made again while registration is open. */
  function canAgain(r) { return !!(r && r.status === 'withdrawn' && X.me && X.me.can === '' && !isPast(expo())); }
  function contactLink() { return '<a class="btn expo-contact" href="' + esc(contactHref()) + '">' + T('Illinois Design Expo|Table registration › Contact button', 'Ask us to link your organization') + ' ' + A.ARR + '</a>'; }
  /* What the form starts with: the saved registration, or the signed-in person and their organization's last details. */
  function freshDraft() {
    var m = X.me || {}, r = m.reg, o = m.org || {};
    if (r && r.status === 'withdrawn') { // registering again: the old details, but not a package that has sold out since
      var p = (expo().packages || []).filter(function (x) { return +x.id === +r.package_id && x.left !== 0; })[0];
      return { package_id: p ? r.package_id : 0, looking: r.looking || '', disciplines: (r.disciplines || []).slice(), website: r.website || o.website || '', reps: (r.reps || []).map(function (x) { return { name: x.name, email: x.email }; }) };
    }
    if (r) return { package_id: r.package_id, looking: r.looking || '', disciplines: (r.disciplines || []).slice(), website: r.website || '', reps: (r.reps || []).map(function (x) { return { name: x.name, email: x.email }; }) };
    return { package_id: 0, looking: '', disciplines: [], website: o.website || '', reps: [{ name: (A.ME && A.ME.name) || '', email: (A.ME && A.ME.email) || '' }] };
  }
  function keepDraft() {
    var f = document.getElementById('expo-reg-form');
    if (!f || !X.draft) return;
    var pk = f.querySelector('input[name=package_id]:checked');
    X.draft = {
      package_id: pk ? +pk.value : (editing() ? +editing().package_id : 0), // nothing to tick: the registration keeps its package
      looking: f.elements.looking.value,
      disciplines: Array.prototype.map.call(f.querySelectorAll('input[name=disciplines]:checked'), function (i) { return i.value; }),
      website: f.elements.website.value,
      reps: Array.prototype.map.call(f.querySelectorAll('.expo-rep'), function (row) { return { name: row.querySelector('[name=rep-name]').value, email: row.querySelector('[name=rep-email]').value }; })
    };
  }
  function bad(k) { return X.fields[k] ? '<span class="err" aria-live="polite">' + esc(X.fields[k]) + '</span>' : '<span class="err" aria-live="polite"></span>'; }
  function formHtml() {
    var e = expo(), d = X.draft, reg = editing(), any = X.me && X.me.reg, logo = (any && any.logo) || (X.me && X.me.org && X.me.org.logo) || '';
    var locked = !!(reg && reg.status !== 'pending'); // confirmed: only staff change the package
    var pk = (e.packages || []).map(function (p) {
      var mine = reg && +reg.package_id === +p.id, sold = p.left === 0 && !mine, off = sold || (locked && !mine);
      return '<label class="expo-opt' + (sold ? ' is-sold' : '') + '"><input type="radio" name="package_id" value="' + (+p.id) + '"' + (+d.package_id === +p.id ? ' checked' : '') + (off ? ' disabled' : '') + '> ' +
        '<span><b>' + esc(p.name) + '</b> · ' + esc(money(p.price)) + ' · ' + esc(tablesText(p.tables)) + '</span>' + (sold ? ' <span class="expo-chip expo-sold">' + T('Illinois Design Expo|Packages › Sold out', 'Sold out') + '</span>' : '') + '</label>';
    }).join('');
    if (reg && !(e.packages || []).some(function (p) { return +p.id === +reg.package_id; })) { // its package is no longer offered: shown, held
      pk = '<label class="expo-opt"><input type="radio" name="package_id" value="' + (+reg.package_id) + '" checked disabled> <span><b>' + esc(reg.package.name) + '</b> · ' + esc(money(reg.package.price)) + ' · ' + esc(tablesText(reg.package.tables)) + '</span></label>' + pk;
    }
    var disc = disciplines().map(function (x) { return '<label class="expo-opt"><input type="checkbox" name="disciplines" value="' + x[0] + '"' + (d.disciplines.indexOf(x[0]) > -1 ? ' checked' : '') + '> ' + x[2] + '</label>'; }).join('');
    var reps = d.reps.map(function (r, i) {
      return '<li class="expo-rep"><div class="field"><label for="expo-rep-n' + i + '">' + T('Illinois Design Expo|Table registration › Representative name', 'Name') + '</label><input id="expo-rep-n' + i + '" name="rep-name" type="text" maxlength="190" autocomplete="off" value="' + esc(r.name) + '"></div>' +
        '<div class="field"><label for="expo-rep-e' + i + '">' + T('Illinois Design Expo|Table registration › Representative email', 'Email') + '</label><input id="expo-rep-e' + i + '" name="rep-email" type="email" autocomplete="off" value="' + esc(r.email) + '"></div>' +
        (d.reps.length > 1 ? '<button class="link expo-rep-rm" type="button" data-action="expo-rep-rm" data-i="' + i + '">' + T('Illinois Design Expo|Table registration › Remove representative', 'Remove') + '</button>' : '') + '</li>';
    }).join('');
    return '<form id="expo-reg-form" class="expo-form" novalidate>' +
      '<fieldset class="field expo-set' + (X.fields.package_id ? ' bad' : '') + '" id="expo-f-package_id"><legend>' + T('Illinois Design Expo|Table registration › Package', 'Sponsorship Package *') + '</legend>' + pk +
        (locked ? '<p class="small muted expo-pkg-locked">' + T('Illinois Design Expo|Table registration › Package locked', 'To change your Sponsorship Package, contact Industry Relations.') + '</p>' : '') + bad('package_id') + '</fieldset>' +
      invoiceNote(e.packages) +
      '<div class="field' + (X.fields.looking ? ' bad' : '') + '" id="expo-f-looking"><label for="expo-looking">' + T('Illinois Design Expo|Table registration › Looking for', 'We’re looking for *') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Looking for hint', 'Roles, skills or projects. Students read this.') + '</span></label>' +
      '<textarea id="expo-looking" name="looking" rows="4" maxlength="' + MAX_LOOKING + '">' + esc(d.looking) + '</textarea><span class="small muted expo-count" aria-live="polite">' + d.looking.length + '/' + MAX_LOOKING + '</span>' + bad('looking') + '</div>' +
      '<fieldset class="field expo-set' + (X.fields.disciplines ? ' bad' : '') + '" id="expo-f-disciplines"><legend>' + T('Illinois Design Expo|Table registration › Disciplines', 'Disciplines you’re recruiting from') + '</legend>' + disc + bad('disciplines') + '</fieldset>' +
      '<div class="field' + (X.fields.website ? ' bad' : '') + '" id="expo-f-website"><label for="expo-website">' + T('Illinois Design Expo|Table registration › Website', 'Website') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Website hint', 'For example acme.com') + '</span></label><input id="expo-website" name="website" type="url" maxlength="255" autocomplete="url" value="' + esc(d.website) + '">' + bad('website') + '</div>' +
      '<div class="field' + (X.fields.logo ? ' bad' : '') + '" id="expo-f-logo"><label for="expo-logo">' + T('Illinois Design Expo|Table registration › Logo', 'Logo') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Logo hint', 'PNG, JPEG or WebP, 2 MB at most. Kept for next time.') + '</span></label>' +
      (webUrl(logo) ? '<span class="pt-logo expo-logo-now"><img src="' + esc(webUrl(logo)) + '" alt=""></span>' : '') + '<input id="expo-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">' +
      (X.logo ? '<p class="small expo-logo-chosen">' + T('Illinois Design Expo|Table registration › Logo chosen', 'Logo chosen:') + ' <b>' + esc(X.logo.name) + '</b> <button class="link" type="button" data-action="expo-logo-clear">' + T('Illinois Design Expo|Table registration › Logo clear', 'Remove') + '</button></p>' : '') + bad('logo') + '</div>' +
      '<fieldset class="field expo-set' + (X.fields.reps ? ' bad' : '') + '" id="expo-f-reps"><legend>' + T('Illinois Design Expo|Table registration › Representatives', 'Representatives *') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Representatives hint', 'Who will be at your table, up to 6.') + '</span></legend><ul class="expo-reps">' + reps + '</ul>' +
      (d.reps.length < MAX_REPS ? '<button class="btn expo-rep-add" type="button" data-action="expo-rep-add">' + T('Illinois Design Expo|Table registration › Add representative', 'Add a Representative') + '</button>' : '') + bad('reps') + '</fieldset>' +
      '<p class="err expo-err" role="alert">' + esc(X.err) + '</p>' +
      '<div class="expo-acts"><button class="btn hot" type="submit"' + (X.busy ? ' disabled' : '') + '>' + (reg ? T('Illinois Design Expo|Table registration › Save button', 'Save changes') : T('Illinois Design Expo|Table registration › Submit button', 'Register our table')) + ' ' + A.ARR + '</button>' +
      (any ? ' <button class="btn" type="button" data-action="expo-cancel">' + T('Illinois Design Expo|Table registration › Cancel button', 'Cancel') + '</button>' : '') + '</div></form>';
  }
  function summaryHtml(r) {
    var dl = (r.disciplines || []).map(function (k) { var x = disciplines().filter(function (y) { return y[0] === k; })[0]; return x ? '<span class="expo-tag">' + x[2] + '</span>' : ''; }).join('');
    var closedOut = r.status === 'declined' || r.status === 'withdrawn', past = isPast(expo()); // after the day, nothing can be changed here
    return '<div class="expo-sum">' +
      '<p class="expo-chips"><span class="expo-chip expo-st-' + esc(r.status) + '">' + STATUS(r.status) + '</span>' + (closedOut || (!(+r.package.price > 0) && r.pay === 'none') ? '' : ' <span class="expo-chip">' + PAY(r.pay) + '</span>') + '</p>' +
      (X.saved ? '<p class="expo-saved" role="status">' + esc(X.saved) + '</p>' : '') +
      '<p><b>' + esc(r.package.name) + '</b> · ' + esc(money(r.package.price)) + ' · ' + esc(tablesText(r.package.tables)) + '</p>' +
      (r.status === 'pending' ? invoiceNote([r.package]) : '') +
      (r.tbl && r.status === 'confirmed' ? '<p class="expo-tbl-now">' + T('Illinois Design Expo|Table registration › Your table', 'Your table:') + ' <b>' + esc(r.tbl) + '</b></p>' : '') +
      (r.status === 'declined' && r.note ? '<p class="expo-note"><b>' + T('Illinois Design Expo|Table registration › Staff note', 'From Industry Relations:') + '</b> ' + esc(r.note) + '</p>' : '') +
      (r.status === 'withdraw_req' ? '<p class="small">' + T('Illinois Design Expo|Table registration › Withdrawal asked', 'You asked to withdraw. Industry Relations will be in touch.') + '</p>' : '') +
      '<p class="small"><b>' + T('Illinois Design Expo|Table registration › Looking for, summary', 'Looking for:') + '</b> ' + esc(r.looking) + '</p>' + (dl ? '<p>' + dl + '</p>' : '') +
      (webUrl(r.website) ? '<p class="small"><a href="' + esc(webUrl(r.website)) + '" target="_blank" rel="noopener noreferrer">' + esc(host(r.website)) + ' <span aria-hidden="true">↗</span></a></p>' : '') +
      '<p class="small"><b>' + T('Illinois Design Expo|Table registration › Representatives, summary', 'Representatives:') + '</b> ' + (r.reps || []).map(function (p) { return esc(p.name) + ' (' + esc(p.email) + ')'; }).join(', ') + '</p>' +
      '<div class="expo-acts">' + (r.can_edit && !past ? '<button class="btn" type="button" data-action="expo-edit">' + T('Illinois Design Expo|Table registration › Edit button', 'Edit') + '</button>' : '') +
      (r.can_withdraw && !past ? ' <button class="link expo-withdraw" type="button" data-action="expo-withdraw" data-st="' + esc(r.status) + '">' + T('Illinois Design Expo|Table registration › Withdraw button', 'Withdraw') + '</button>' : '') +
      (canAgain(r) ? ' <button class="btn hot" type="button" data-action="expo-again">' + T('Illinois Design Expo|Table registration › Register again button', 'Register again') + ' ' + A.ARR + '</button>' : '') + '</div>' +
      '<p class="err expo-err" role="alert">' + esc(X.err) + '</p></div>';
  }
  function regInner() {
    var e = expo();
    if (!e || neverPartner()) return '';
    if (isCancelled(e)) { // only to people who could have registered: signed out, or a partner (not staff)
      if (A.CI.editor || !A.ME) return cancelledClosed();
      return X.me && (X.me.reg || X.me.can !== 'not_partner') ? cancelledClosed() : '';
    }
    if (!A.CI.editor && !A.ME && isPast(e)) return ''; // the Expo is over: nothing to sign in for
    if (A.CI.editor || !A.ME) { // signed out: a sign-in button takes the form's place (spec 51)
      return '<div class="expo-reg"><p>' + T('Illinois Design Expo|Table registration › Sign in text', 'Partners: sign in to register your organization’s table.') + '</p>' + signinLink(T('Illinois Design Expo|Table registration › Sign in button', 'Sign in to register')) + '</div>';
    }
    if (!X.me) return X.failed ? '<p class="err" role="alert">' + T('Illinois Design Expo|Table registration › Load failed', 'Your registration couldn’t be loaded. Reload to try again.') + '</p>' : '<p class="muted expo-reg">' + T('Illinois Design Expo|Table registration › Loading', 'Loading…') + '</p>';
    var m = X.me, r = m.reg;
    if (!r && isPast(e)) return ''; // the Expo is over: nothing to register for
    if (m.can === 'not_partner') return '';
    if (m.can === 'signin') return '<div class="expo-reg">' + signinLink(T('Illinois Design Expo|Table registration › Sign in button', 'Sign in to register')) + '</div>';
    if (m.can === 'inactive') return '<div class="expo-reg"><p><b>' + (A.ME.status === 'pending' ? T('Illinois Design Expo|Table registration › Pending account', 'Your account is waiting for approval. Once Industry Relations approves it, you can register a table here.') : T('Illinois Design Expo|Table registration › Inactive account', 'Your account isn’t active. If you think this is a mistake, contact Industry Relations.')) + '</b></p></div>';
    if (m.can === 'no_org') return '<div class="expo-reg"><p>' + T('Illinois Design Expo|Table registration › No organization', 'Your account isn’t linked to an organization yet. Contact Industry Relations to link it.') + '</p>' + contactLink() + '</div>';
    if (!r && m.can === 'early') return '<div class="expo-reg"><p><b>' + earlyText(m.early_to) + '</b></p>' + contactUs() + '</div>'; // the early window: not invited, so not yet
    var org = m.org && m.org.name ? '<p class="small muted expo-org">' + T('Illinois Design Expo|Table registration › For organization', 'For') + ' <b>' + esc(m.org.name) + '</b></p>' : '';
    if (r && !(X.edit && (r.can_edit || canAgain(r)) && !isPast(e))) return '<div class="expo-reg">' + org + summaryHtml(r) + '</div>';
    if (!r && m.can === 'closed') return '<div class="expo-reg"><p><b>' + T('Illinois Design Expo|Table registration › Closed', 'Registration has closed.') + '</b></p>' + '<a class="btn expo-contact" href="' + esc(contactHref()) + '">' + T('Illinois Design Expo|Table registration › Closed contact button', 'Ask about a table') + ' ' + A.ARR + '</a></div>';
    if (!X.draft) X.draft = freshDraft();
    return '<div class="expo-reg">' + org + formHtml() + '</div>';
  }
  /* The early window (R13), as the server words it: "Until May 1, only organizations we invited can register. …" */
  function earlyText(to) {
    var d = new Date((to || 0) * 1000).toLocaleDateString('en-US', { timeZone: TZ, month: 'long', day: 'numeric' });
    return T('Illinois Design Expo|Table registration › Early window', 'Until {date}, only organizations we invited can register. Everyone can register from then.').split('{date}').join(esc(d));
  }
  function regBox() { loadMe(); return regInner(); }
  SECTION('expo.register', 'Table registration', function () {
    var h = regBox();
    return h ? split(T('Illinois Design Expo|Table registration › Eyebrow', 'Partners'), T('Illinois Design Expo|Table registration › Heading', 'Register a table'), '<div class="expo-reg-box" aria-live="polite">' + h + '</div>') : '';
  }, { extra: true, core: function () { var h = regBox(); return h ? '<div class="expo-reg-box" aria-live="polite">' + h + '</div>' : ''; } });

  /* ---------- Exhibitors ---------- */
  function exInner() {
    var e = expo(), list = (e && e.exhibitors) || [];
    if (!list.length || isPast(e)) return ''; // a past Expo lists no Exhibitors
    var tables = (X.me && X.me.tables_visible && X.me.tables) || {};
    var have = disciplines().filter(function (x) { return list.some(function (o) { return (o.disciplines || []).indexOf(x[1]) > -1; }); });
    var f = X.filter;
    var filter = have.length ? '<div class="expo-filter" role="group" aria-label="' + attr(T('Illinois Design Expo|Exhibitors › Filter label', 'Filter by discipline')) + '">' +
      '<button class="chip" type="button" data-action="expo-filter" data-v="" aria-pressed="' + (!f) + '">' + T('Illinois Design Expo|Exhibitors › Filter, all', 'All') + '</button>' +
      have.map(function (x) { return '<button class="chip" type="button" data-action="expo-filter" data-v="' + esc(x[1]) + '" aria-pressed="' + (f === x[1]) + '">' + x[2] + '</button>'; }).join('') + '</div>' : '';
    var shown = list.filter(function (o) { return !f || (o.disciplines || []).indexOf(f) > -1; });
    return filter + '<div class="pt-grid expo-ex-grid">' + shown.map(function (o) {
      var logo = webUrl(o.logo), site = webUrl(o.website), tbl = Object.prototype.hasOwnProperty.call(tables, o.org) ? tables[o.org] : '';
      return '<div class="pt-card expo-ex">' + (logo ? '<span class="pt-logo"><img src="' + esc(logo) + '" alt="" loading="lazy"></span>' : '<span class="pt-logo pt-mono" aria-hidden="true">' + esc(initials(o.org)) + '</span>') +
        '<b>' + esc(o.org) + '</b>' +
        (tbl ? '<span class="expo-chip expo-tbl">' + T('Illinois Design Expo|Exhibitors › Table', 'Table') + ' ' + esc(tbl) + '</span>' : '') +
        (site ? '<a class="small expo-site" href="' + esc(site) + '" target="_blank" rel="noopener noreferrer">' + esc(host(site)) + ' <span aria-hidden="true">↗</span></a>' : '') +
        (o.looking ? '<span class="small"><strong>' + T('Illinois Design Expo|Exhibitors › Looking for', 'Looking for:') + '</strong> ' + esc(o.looking) + '</span>' : '') +
        ((o.disciplines || []).length ? '<span>' + o.disciplines.map(function (n) { return '<span class="expo-tag">' + discLabel(n) + '</span>'; }).join('') + '</span>' : '') + '</div>';
    }).join('') + '</div>';
  }
  SECTION('expo.exhibitors', 'Exhibitors', function () {
    loadMe();
    var h = exInner();
    return h ? split(T('Illinois Design Expo|Exhibitors › Eyebrow', 'Exhibitors'), T('Illinois Design Expo|Exhibitors › Heading', 'Who’s coming'), '<div class="expo-ex-box">' + h + '</div>') : '';
  }, { extra: true, core: function () { loadMe(); var h = exInner(); return h ? '<div class="expo-ex-box">' + h + '</div>' : ''; } });

  /* ---------- Shared by the phase 2 features ---------- */
  /* A feature still waiting for GET /expo/me (or its own call) draws an empty box, so drawAll() can fill it later. */
  function box(cls, h) { return '<div class="' + cls + '" aria-live="polite"' + (h ? '' : ' hidden') + '>' + h + '</div>'; }
  function line(t) { return '<p class="expo-line"><b>' + t + '</b></p>'; }
  function acts(h) { return h ? '<div class="expo-acts">' + h + '</div>' : ''; }
  function dayText(start, end) {
    var s = new Date(start * 1000), en = new Date(end * 1000);
    var t = function (d) { return d.toLocaleTimeString('en-US', { timeZone: TZ, hour: 'numeric', minute: '2-digit' }); };
    return s.toLocaleDateString('en-US', { timeZone: TZ, weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + ', ' + t(s) + ' – ' + t(en);
  }
  function isAttendeeKind() { var k = kind(); return k === 'student' || k === 'faculty' || k === 'alumni'; }
  /* The words for GET /expo/me's attend code (the same as the server's cic_expo_attend_message()). */
  function attendWhy(code) {
    return {
      inactive: T('Illinois Design Expo|Sign-up › Pending account', 'Your account is waiting for approval.'),
      closed: T('Illinois Design Expo|Sign-up › Closed', 'Sign-up has closed. Contact Industry Relations to be added.'),
      over: T('Illinois Design Expo|Status › Over', 'This Expo is over')
    }[code] || '';
  }
  function contactUs() { return '<a class="btn expo-contact" href="' + esc(contactHref()) + '">' + T('Illinois Design Expo|Sign-up › Contact button', 'Contact us') + ' ' + A.ARR + '</a>'; }
  function attendButton() { return '<button class="btn hot expo-attend" type="button" data-action="expo-attend"' + (X.attBusy ? ' disabled' : '') + '>' + T('Illinois Design Expo|Sign-up › Sign up button', 'Sign up to attend') + ' ' + A.ARR + '</button>'; }
  function reviewButton() {
    var r = expo() && expo().review, u = r && webUrl(r.url);
    return u ? '<a class="btn expo-review" href="' + esc(u) + '">' + T('Illinois Design Expo|Status › Review button', 'Book a portfolio review') + ' ' + A.ARR + '</a>' : '';
  }

  /* ---------- Expo status: one line and at most two buttons, the viewer's next step or where they stand ---------- */
  function statusInner() {
    var e = expo();
    if (!e) return '';
    if (isCancelled(e)) return line(cancelledNotice());
    if (isPast(e)) return line(T('Illinois Design Expo|Status › Over', 'This Expo is over'));
    if (A.CI.editor || !A.ME) return line(T('Illinois Design Expo|Status › Signed out', 'Sign in to sign up or register a table')) + acts(signinLink(T('Illinois Design Expo|Status › Sign in button', 'Sign in')));
    if (kind() === 'admin') {
      var adm = X.me && X.me.admin;
      return line(T('Illinois Design Expo|Status › Staff', 'You’re viewing as Industry Relations.')) + acts(adm ? '<a class="btn expo-admin" href="' + esc(adm) + '">' + T('Illinois Design Expo|Status › Staff button', 'Manage the Expo') + ' ' + A.ARR + '</a>' : '');
    }
    if (!X.me) return X.failed ? '<p class="err" role="alert">' + T('Illinois Design Expo|Status › Load failed', 'Your Expo status couldn’t be loaded. Reload to try again.') + '</p>' : '';
    var m = X.me, r = m.reg && m.reg.status !== 'withdrawn' && m.reg.status !== 'declined' ? m.reg : null;
    if (m.attending) return line(T('Illinois Design Expo|Status › Attending', 'You’re signed up')) + acts(reviewButton());
    if (r && r.status === 'pending') return line(T('Illinois Design Expo|Status › Pending', 'Your table registration is waiting for confirmation'));
    if (r && r.status === 'withdraw_req') return line(T('Illinois Design Expo|Status › Withdrawal asked', 'You asked to withdraw your table'));
    if (r) return line(T('Illinois Design Expo|Status › Confirmed', 'Your table is confirmed')) + (r.tbl ? '<p class="expo-tbl-now">' + T('Illinois Design Expo|Table registration › Your table', 'Your table:') + ' <b>' + esc(r.tbl) + '</b></p>' : '');
    if (m.attend === '') return line(T('Illinois Design Expo|Status › Sign up', 'Sign up to attend')) + acts(attendButton());
    if (m.can === '') {
      var to = document.querySelector('[data-ci-sec="expo.register"]') || (A.CI.routes || {}).expo;
      return line(T('Illinois Design Expo|Status › Register', 'Register a table')) + acts(to ? '<button class="btn hot" type="button" data-action="expo-goreg">' + T('Illinois Design Expo|Status › Register button', 'Register') + ' ' + A.ARR + '</button>' : '');
    }
    if (m.can === 'closed' && !m.reg) return line(T('Illinois Design Expo|Table registration › Closed', 'Registration has closed.')) + acts('<a class="btn expo-contact" href="' + esc(contactHref()) + '">' + T('Illinois Design Expo|Table registration › Closed contact button', 'Ask about a table') + ' ' + A.ARR + '</a>');
    if (m.attend === 'closed') return line(attendWhy('closed')) + acts(contactUs());
    if (m.attend === 'inactive' || m.can === 'inactive') return line(attendWhy('inactive'));
    if (m.can === 'no_org') return line(T('Illinois Design Expo|Table registration › No organization', 'Your account isn’t linked to an organization yet. Contact Industry Relations to link it.')) + acts(contactLink());
    return '';
  }
  function statusBox() { loadMe(); return box('expo-st-box', statusInner()); }
  SECTION('expo.status', 'Expo status', function () {
    return split(T('Illinois Design Expo|Status › Eyebrow', 'Your Expo'), T('Illinois Design Expo|Status › Heading', 'Your status'), statusBox());
  }, { extra: true, core: function () { return statusBox(); } });

  /* ---------- Expo sign-up: students, faculty and alumni sign up to attend, or cancel ---------- */
  function signupInner() {
    var e = expo();
    if (isCancelled(e)) return cancelledClosed();
    if (!e || isPast(e)) return '';
    if (A.CI.editor || !A.ME) return '<p>' + T('Illinois Design Expo|Sign-up › Sign in text', 'Students, faculty and alumni: sign in to sign up for the Expo.') + '</p>' + acts(signinLink(T('Illinois Design Expo|Sign-up › Sign in button', 'Sign in to sign up')));
    if (!isAttendeeKind() && kind() !== 'pending') return ''; // partners and staff never sign up
    if (!X.me) return X.failed ? '<p class="err" role="alert">' + T('Illinois Design Expo|Sign-up › Load failed', 'Your sign-up couldn’t be loaded. Reload to try again.') + '</p>' : '';
    var m = X.me, err = X.attErr ? '<p class="err" role="alert">' + esc(X.attErr) + '</p>' : '';
    var note = X.attNote ? '<p class="expo-saved" role="status">' + X.attNote + '</p>' : ''; // built from wording and escaped text
    if (m.attending) {
      return line(T('Illinois Design Expo|Sign-up › Signed up', 'You’re signed up for the Expo.')) + note +
        acts('<button class="btn expo-unattend" type="button" data-action="expo-unattend"' + (X.attBusy ? ' disabled' : '') + '>' + T('Illinois Design Expo|Sign-up › Cancel button', 'Cancel my sign-up') + '</button>') + err;
    }
    if (m.attend === '') return note + '<p>' + T('Illinois Design Expo|Sign-up › Text', 'Sign up so we know you’re coming. We’ll email you the details and a calendar file.') + '</p>' + acts(attendButton()) + err;
    if (m.attend === 'closed') return note + line(attendWhy('closed')) + acts(contactUs());
    if (m.attend === 'inactive') return line(attendWhy('inactive'));
    return '';
  }
  function signupBox() { if (A.ME && !A.CI.editor && !isAttendeeKind() && kind() !== 'pending') return ''; loadMe(); return box('expo-su-box', signupInner()); } // partners and staff: nothing
  SECTION('expo.signup', 'Expo sign-up', function () {
    var h = signupBox();
    return split(T('Illinois Design Expo|Sign-up › Eyebrow', 'Attend'), T('Illinois Design Expo|Sign-up › Heading', 'Sign up to attend'), h);
  }, { extra: true, core: function () { return signupBox(); } });

  /* ---------- Attending students: shown to confirmed Exhibitors, attending faculty and alumni, and staff ---------- */
  var ATT = { list: null, err: null, loading: false }; // err: { code, message, terms }
  var SHARES = function (k) {
    return { resume: T('Illinois Design Expo|Attending students › Shares resume', 'Resume'), portfolio: T('Illinois Design Expo|Attending students › Shares portfolio', 'Portfolio'), contact: T('Illinois Design Expo|Attending students › Shares contact', 'Contact'), profile: T('Illinois Design Expo|Attending students › Shares profile', 'Profile') }[k] || esc(k);
  };
  /* A student's profile opens on the account's Students tab (account.js opens ?student=<id>). */
  function profileHref(id) {
    var a = (A.ACCT && A.ACCT.account) || '';
    return a ? a.replace(/#.*$/, '') + (a.indexOf('?') > -1 ? '&' : '?') + 'student=' + (+id) + '#students' : '';
  }
  function loadAtt() {
    if (ATT.loading || ATT.list || ATT.err) return;
    ATT.loading = true;
    rest('expo/attendees').then(function (d) { ATT.list = d.students || []; })
      .catch(function (er) { var d = er.data || {}; ATT.err = { code: d.code || '', message: er.message, terms: (d.data && d.data.terms_url) || '' }; })
      .then(function () { ATT.loading = false; drawAll(); });
  }
  function attInner() {
    if (A.CI.editor || !A.ME || kind() === 'student' || !expo()) return '';
    if (!X.me) return '';
    var code = X.me.students;
    if (code === 'cic_expo_dir_not_yours' || code === 'cic_expo_dir_signin') return '';
    loadAtt();
    if (ATT.err) {
      if (ATT.err.code === 'cic_expo_dir_not_yours') return '';
      var terms = webUrl(ATT.err.terms) || (ATT.err.terms && ATT.err.terms.charAt(0) === '/' ? ATT.err.terms : '');
      return '<p class="expo-line">' + esc(ATT.err.message) + '</p>' + (ATT.err.code === 'cic_expo_dir_terms' && terms ? acts('<a class="btn hot expo-terms" href="' + esc(terms) + '">' + T('Illinois Design Expo|Attending students › Terms button', 'Read and agree to the terms') + ' ' + A.ARR + '</a>') : '');
    }
    if (!ATT.list) return '<p class="muted">' + T('Illinois Design Expo|Attending students › Loading', 'Loading…') + '</p>';
    if (!ATT.list.length) return '<p class="muted expo-none">' + T('Illinois Design Expo|Attending students › None', 'No attending students are sharing their information yet.') + '</p>';
    return '<div class="pt-grid expo-at-grid ph-no-capture" data-ci-private>' + ATT.list.map(function (s) {
      var href = profileHref(s.id), tag = href ? 'a' : 'div';
      var sub = [s.major, s.year ? T('Illinois Design Expo|Attending students › Class of', 'Class of') + ' ' + (+s.year) : ''].filter(Boolean);
      return '<' + tag + ' class="pt-card expo-att"' + (href ? ' href="' + esc(href) + '"' : '') + '><b>' + esc(s.name) + '</b>' +
        (sub.length ? '<span class="small muted">' + sub.map(esc).join(' · ') + '</span>' : '') +
        ((s.shares || []).length ? '<span>' + s.shares.map(function (k) { return '<span class="expo-tag">' + SHARES(k) + '</span>'; }).join('') + '</span>' : '') + '</' + tag + '>';
    }).join('') + '</div>';
  }
  function attBox() { if (A.CI.editor || !A.ME || kind() === 'student' || !expo()) return ''; loadMe(); return box('expo-at-box', attInner()); }
  SECTION('expo.attendees', 'Attending students', function () {
    var h = attBox();
    return h ? split(T('Illinois Design Expo|Attending students › Eyebrow', 'Students'), T('Illinois Design Expo|Attending students › Heading', 'Who’s attending'), h) : '';
  }, { extra: true, core: function () { return attBox(); } });

  /* ---------- Expo menu: the Expo's pages as chips (CI.expoMenu), the current one marked. Its My Expo link (a page at
     …/my-expo/) is shown only once GET /expo/me says the viewer takes part (spec 49). ---------- */
  function isMyExpo(u) { try { return /\/my-expo\/?$/.test(new URL(u, location.href).pathname); } catch (e) { return false; } }
  function menuHtml() {
    var list = Array.isArray(A.CI.expoMenu) ? A.CI.expoMenu : [];
    if (!list.length) return '';
    return '<nav class="expo-menu" aria-label="' + attr(T('Illinois Design Expo|Menu › Label', 'Illinois Design Expo pages')) + '"><ul>' + list.map(function (i) {
      var u = String(i.url || '');
      if (!/^(https?:\/\/|\/(?!\/))/i.test(u)) return ''; // a full address or a path on this site, never //host
      var my = isMyExpo(u);
      if (my) loadMe();
      return '<li' + (my ? ' class="expo-menu-my"' + (takingPart() ? '' : ' hidden') : '') + '><a class="chip" href="' + esc(u) + '"' + (i.current ? ' aria-current="page"' : '') + '>' + esc(i.label) + '</a></li>';
    }).join('') + '</ul></nav>';
  }
  SECTION('expo.menu', 'Expo menu', function () { return menuHtml(); }, { extra: true, core: function () { return menuHtml(); } });

  /* ---------- Representative's table: what a Representative's own link (?rep=&t=) shows. The token stays in the address. ---------- */
  var REP = { data: null, err: '', loading: false };
  /* Read once from the address and kept in memory: the address loses it once GET /expo/rep has answered. */
  var REP_Q;
  function repQuery() {
    if (REP_Q === undefined) {
      try { var q = new URLSearchParams(location.search), r = q.get('rep'), t = q.get('t'); REP_Q = r && t ? { rep: r, t: t } : null; } catch (e) { REP_Q = null; }
    }
    return REP_Q;
  }
  /* Take rep and t out of the address bar, so the token stays out of the history and same-origin Referers. */
  function dropRepFromUrl() {
    try {
      var u = new URL(location.href);
      if (!u.searchParams.has('t') && !u.searchParams.has('rep')) return;
      u.searchParams.delete('rep'); u.searchParams.delete('t');
      history.replaceState(history.state, '', u.pathname + u.search + u.hash);
    } catch (e) { /* the address keeps it */ }
  }
  function loadRep(q) {
    if (REP.loading || REP.data || REP.err) return;
    REP.loading = true;
    rest('expo/rep?rep=' + encodeURIComponent(q.rep) + '&t=' + encodeURIComponent(q.t)).then(function (d) { REP.data = d; })
      .catch(function (er) { REP.err = er.message || 'Please try again.'; })
      .then(function () { REP.loading = false; dropRepFromUrl(); drawAll(); });
  }
  function repInner() {
    var q = repQuery();
    if (A.CI.editor || !q || !A.CI.rest) return '';
    loadRep(q);
    if (REP.err) return '<p class="err" role="alert">' + esc(REP.err) + '</p>';
    var d = REP.data;
    if (!d) return '<p class="muted">' + T('Illinois Design Expo|Representative › Loading', 'Loading…') + '</p>';
    var x = d.expo || {}, join = webUrl(A.ACCT && A.ACCT.join);
    return '<div class="expo-sum expo-rep-table">' +
      '<p class="expo-line expo-rep-h"><b>' + T('Illinois Design Expo|Representative › Heading', 'Your table at') + ' ' + esc(x.title) + '</b></p>' +
      '<p><b>' + esc(d.name) + '</b><br>' + esc(d.org) + '</p>' +
      (d.table ? '<p class="expo-tbl-now">' + T('Illinois Design Expo|Table registration › Your table', 'Your table:') + ' <b>' + esc(d.table) + '</b></p>' : '<p class="small">' + T('Illinois Design Expo|Representative › No table yet', 'Your table number will be shown here once it’s assigned.') + '</p>') +
      (x.start ? '<p>' + esc(dayText(x.start, x.end)) + '</p>' : '') +
      (x.venue || x.address ? '<p class="expo-venue">' + (x.venue ? '<b>' + esc(x.venue) + '</b>' : '') + (x.venue && x.address ? '<br>' : '') + (x.address ? esc(x.address) : '') + '</p>' : '') +
      (join && !A.ME ? acts('<a class="btn hot expo-join" href="' + esc(join) + '">' + T('Illinois Design Expo|Representative › Join button', 'Create an account') + ' ' + A.ARR + '</a>') : '') + '</div>';
  }
  function repBox() { return repQuery() && !A.CI.editor ? box('expo-rp-box', repInner()) : ''; }
  SECTION('expo.rep', 'Representative’s table', function () { return repBox(); }, { extra: true, core: function () { return repBox(); } });

  /* ---------- Shared by the phase 3 features: the Program, My Expo, Program Pitch and Panel invitations ---------- */
  /* Times and Spaces are drawn only from GET /expo/program-times, /expo/my or a Representative's link: answers for
     people taking part (spec 29). Nothing about a time or a Space is ever in the page's HTML or in CI.expo. */
  function hm(ts) { return new Date(ts * 1000).toLocaleTimeString('en-US', { timeZone: TZ, hour: 'numeric', minute: '2-digit' }); }
  function slotText(s, e) { return hm(s) + ' – ' + hm(e); }
  function fmtLabel(f) {
    return { workshop: T('Illinois Design Expo|Program › Format, workshop', 'Workshop'), talk: T('Illinois Design Expo|Program › Format, talk', 'Talk'), panel: T('Illinois Design Expo|Program › Format, panel', 'Panel') }[f] || esc(f);
  }
  function textHtml(s) { return esc(s).replace(/\r?\n/g, '<br>'); }
  function takingPart() { return !!(X.me && X.me.taking_part); }
  function canChoose() { return !!(X.me && X.me.attending) && !isPast(expo()) && !A.CI.editor; }
  /* GET /expo/my: the signed-in person's day and their unanswered Panel invitations, for My Expo, the Program's waitlist
     positions and Panel invitations. Asked for only once /expo/me says they take part; `again` asks afresh, keeping what's drawn. */
  var MY = { data: null, err: '', loading: false };
  function loadMy(again) {
    if (MY.loading || (!again && (MY.data || MY.err)) || !takingPart() || A.CI.editor) return;
    MY.loading = true;
    rest('expo/my').then(function (d) { MY.data = d; MY.err = ''; }).catch(function (er) { MY.err = er.message || 'Please try again.'; })
      .then(function () { MY.loading = false; drawAll(); });
  }
  /* GET /expo/me again after a change, keeping the answer drawn until the new one comes. */
  function reMe() { rest('expo/me').then(function (d) { X.me = d; }).catch(function () {}).then(function () { drawAll(); }); }
  function myEntry(id) { return MY.data ? (MY.data.entries || []).filter(function (en) { return +en.item_id === +id; })[0] || null : null; }
  /* Download a calendar file: fetched with the REST nonce (a plain link can't send it), then saved from a Blob. */
  function saveIcs(path, name) {
    var h = { 'Accept': 'text/calendar' };
    if (A.CI.nonce) h['X-WP-Nonce'] = A.CI.nonce;
    return fetch(A.restUrl(path), { headers: h, cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) return r.json().catch(function () { return {}; }).then(function (d) { throw new Error(d.message || 'Please try again.'); });
      var m = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '');
      return r.blob().then(function (b) {
        var u = URL.createObjectURL(b), a = document.createElement('a');
        a.href = u; a.download = (m && m[1]) || name; a.hidden = true;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(u); }, 10000);
      });
    });
  }

  /* ---------- Program: every published Program Item, filtered by format; times and Spaces for people taking part ---------- */
  var PG = { times: null, loading: false, failed: false, filter: '', busy: {}, notes: {}, err: {}, pos: {} };
  function loadTimes() {
    if (PG.times || PG.loading || PG.failed || !takingPart() || A.CI.editor) return;
    PG.loading = true;
    rest('expo/program-times').then(function (d) { PG.times = d || {}; }).catch(function () { PG.failed = true; })
      .then(function () { PG.loading = false; drawAll(); });
  }
  function itemState(it) {
    var en = myEntry(it.id), st = (X.me && X.me.program && X.me.program[it.id]) || '';
    if (en && en.mine === 'presenting') return '<span class="expo-chip expo-mine">' + (it.format === 'panel' ? T('Illinois Design Expo|Program › State, panelist', 'You’re a Panelist') : T('Illinois Design Expo|Program › State, presenting', 'You’re presenting')) + '</span>';
    if (st === 'chosen') return '<span class="expo-chip expo-mine">' + T('Illinois Design Expo|Program › State, added', 'Added') + '</span>';
    if (st === 'place') return '<span class="expo-chip expo-mine">' + T('Illinois Design Expo|Program › State, place', 'Your place') + '</span>';
    if (st === 'waitlist') {
      var n = (en && en.position) || PG.pos[it.id];
      return '<span class="expo-chip expo-wait">' + T('Illinois Design Expo|Program › State, waitlist', 'Waitlist') + (n ? ' #' + (+n) : '') + '</span>';
    }
    return '';
  }
  function itemButton(it) {
    if (isPast(expo()) || A.CI.editor) return '';
    if (!A.ME) return A.ACCT && A.ACCT.signin ? '<a class="link expo-signin" href="' + esc(signinHref()) + '">' + T('Illinois Design Expo|Program › Sign in', 'Sign in to add this to your day') + '</a>' : '';
    if (!canChoose()) return '';
    var en = myEntry(it.id);
    if (en && en.mine === 'presenting') return '';
    var st = X.me.program && X.me.program[it.id], busy = PG.busy[it.id] ? ' disabled' : '';
    if (st) return '<button class="link expo-unchoose" type="button" data-action="expo-unchoose" data-item="' + (+it.id) + '" data-st="' + esc(st) + '"' + busy + '>' + T('Illinois Design Expo|Program › Remove button', 'Remove from My Expo') + '</button>';
    var label = T('Illinois Design Expo|Program › Add button', 'Add to My Expo');
    if (it.format === 'workshop' && +it.capacity > 0) label = it.left === 0 ? T('Illinois Design Expo|Program › Waitlist button', 'Join the waitlist') : T('Illinois Design Expo|Program › Reserve button', 'Reserve a place');
    return '<button class="btn expo-choose" type="button" data-action="expo-choose" data-item="' + (+it.id) + '"' + busy + '>' + label + '</button>';
  }
  function itemCard(it) {
    var img = webUrl(it.image), tm = PG.times && PG.times[it.id], people = it.people || [];
    var notes = (PG.notes[it.id] || []).map(function (n) { return '<p class="small expo-note">' + esc(n.text) + '</p>'; }).join('');
    var who = people.length ? '<p class="small expo-item-people">' + people.map(function (p) {
      return esc(p.name) + (p.org ? ' · ' + esc(p.org) : '') + (p.role === 'moderator' ? ' (' + T('Illinois Design Expo|Program › Moderator', 'moderator') + ')' : '');
    }).join('<br>') + '</p>' : '';
    var when = takingPart() && PG.times ? '<p class="small expo-item-when"><b>' + (tm ? esc(slotText(tm.start, tm.end)) : T('Illinois Design Expo|Program › No time', 'Time to be announced')) + '</b>' + (tm && tm.space ? ' · ' + esc(tm.space) : '') + '</p>' : '';
    return '<article class="pt-card expo-item" data-item="' + (+it.id) + '">' +
      (img ? '<img class="expo-item-img" src="' + esc(img) + '" alt="' + esc(it.title) + '" loading="lazy">' : '') +
      '<span class="expo-chip expo-fmt">' + fmtLabel(it.format) + '</span>' +
      '<b class="expo-item-t">' + esc(it.title) + '</b>' + when +
      (it.descr ? '<p class="small expo-item-d">' + textHtml(it.descr) + '</p>' : '') +
      (it.audience ? '<p class="small muted"><b>' + T('Illinois Design Expo|Program › Audience', 'For:') + '</b> ' + esc(it.audience) + '</p>' : '') + who +
      acts(itemState(it) + itemButton(it)) + notes +
      (PG.err[it.id] ? '<p class="err" role="alert">' + esc(PG.err[it.id]) + '</p>' : '') + '</article>';
  }
  function progInner() {
    var e = expo(), list = (e && e.program) || [];
    if (!e || !list.length) return '';
    if (A.ME && !A.CI.editor) {
      loadMe();
      if (X.me && !X.me.taking_part) PG.times = null; // no longer taking part: their times go
      loadTimes(); loadMy();
    }
    var have = ['workshop', 'talk', 'panel'].filter(function (f) { return list.some(function (it) { return it.format === f; }); });
    var f = have.indexOf(PG.filter) > -1 ? PG.filter : '';
    var names = { workshop: T('Illinois Design Expo|Program › Filter, workshops', 'Workshops'), talk: T('Illinois Design Expo|Program › Filter, talks', 'Talks'), panel: T('Illinois Design Expo|Program › Filter, panels', 'Panels') };
    var filter = have.length > 1 ? '<div class="expo-filter" role="group" aria-label="' + attr(T('Illinois Design Expo|Program › Filter label', 'Filter by format')) + '">' +
      '<button class="chip" type="button" data-action="expo-pfilter" data-v="" aria-pressed="' + (!f) + '">' + T('Illinois Design Expo|Program › Filter, all', 'All') + '</button>' +
      have.map(function (x) { return '<button class="chip" type="button" data-action="expo-pfilter" data-v="' + x + '" aria-pressed="' + (f === x) + '">' + names[x] + '</button>'; }).join('') + '</div>' : '';
    var top = '';
    if (A.ME && X.me && !A.CI.editor && !isPast(e) && !X.me.attending && X.me.attend === '') top = '<p class="expo-line">' + T('Illinois Design Expo|Program › Sign up first', 'Sign up for the Expo to add Workshops, Talks and Panels to My Expo.') + '</p>' + acts(attendButton());
    return top + filter + '<div class="pt-grid expo-pg-grid">' + list.filter(function (it) { return !f || it.format === f; }).map(itemCard).join('') + '</div>';
  }
  function progBox() { var h = progInner(); return h ? box('expo-pg-box', h) : ''; }
  SECTION('expo.program', 'Program', function () {
    var h = progBox();
    return h ? split(T('Illinois Design Expo|Program › Eyebrow', 'Program'), T('Illinois Design Expo|Program › Heading', 'Workshops, talks and panels'), h) : '';
  }, { extra: true, core: function () { return progBox(); } });

  /* ---------- My Expo: one person's day in time order, or a Representative's read-only day from their link ---------- */
  function mineChip(en) {
    var t = {
      chosen: T('Illinois Design Expo|My Expo › State, added', 'Added'),
      place: T('Illinois Design Expo|My Expo › State, place', 'Your place'),
      waitlist: T('Illinois Design Expo|My Expo › State, waitlist', 'Waitlist') + (en.position ? ' #' + (+en.position) : ''),
      presenting: en.format === 'panel' ? T('Illinois Design Expo|My Expo › State, panelist', 'Panelist') : T('Illinois Design Expo|My Expo › State, presenting', 'Presenting'),
      reviewing: T('Illinois Design Expo|My Expo › State, reviewing', 'Reviewing'),
      table: en.table ? T('Illinois Design Expo|My Expo › State, table', 'Your table') + ' ' + esc(en.table) : ''
    }[en.mine] || '';
    return t ? '<span class="expo-chip' + (en.mine === 'waitlist' ? ' expo-wait' : ' expo-mine') + '">' + t + '</span>' : '';
  }
  function dayList(my, removable) {
    var list = (my && my.entries) || [];
    var notes = ((my && my.notes) || []).map(function (n) { return '<p class="small expo-note expo-note-' + esc(n.type) + '">' + esc(n.text) + '</p>'; }).join('');
    if (!list.length) return notes + '<p class="muted expo-none">' + T('Illinois Design Expo|My Expo › Empty', 'Nothing on your day yet.') + '</p>';
    return notes + '<ol class="expo-day">' + list.map(function (en) {
      var rm = removable && !en.fixed && ['chosen', 'place', 'waitlist'].indexOf(en.mine) > -1 && !isPast(expo());
      return '<li class="expo-day-e" data-key="' + esc(en.key) + '"><span class="expo-day-t">' + (en.start ? esc(slotText(en.start, en.end)) : T('Illinois Design Expo|My Expo › No time', 'Time to be announced')) + '</span>' +
        '<span class="expo-day-w"><b>' + esc(en.title) + '</b>' + (en.format ? ' <span class="expo-tag">' + fmtLabel(en.format) + '</span>' : '') +
        (en.space ? '<span class="small muted expo-day-s">' + esc(en.space) + '</span>' : '') + '</span>' +
        '<span class="expo-day-a">' + mineChip(en) + (rm ? ' <button class="link expo-unchoose" type="button" data-action="expo-unchoose" data-item="' + (+en.item_id) + '" data-st="' + esc(en.mine) + '"' + (PG.busy[en.item_id] ? ' disabled' : '') + '>' + T('Illinois Design Expo|My Expo › Remove button', 'Remove') + '</button>' : '') + '</span>' +
        (removable && en.item_id && PG.err[en.item_id] ? '<span class="err expo-day-err" role="alert">' + esc(PG.err[en.item_id]) + '</span>' : '') + '</li>';
    }).join('') + '</ol>';
  }
  var ICS = { busy: false, err: '' };
  function icsButton(action) {
    return '<button class="btn expo-ics" type="button" data-action="' + action + '"' + (ICS.busy ? ' disabled' : '') + '>' + T('Illinois Design Expo|My Expo › Calendar button', 'Add to calendar') + '</button>' + (ICS.err ? '<p class="err" role="alert">' + esc(ICS.err) + '</p>' : '');
  }
  /* On the landing page My Expo comes first for people taking part (spec 38), and draws nothing for anyone else. */
  function onLanding() { var u = (A.CI.routes || {}).expo; return !!u && samePage(location.href, u); }
  function myInner() {
    var e = expo();
    if (!e || A.CI.editor || AFTER_Q) return ''; // an Expo Survey or opt-out link: only that is drawn (R15)
    if (isCancelled(e)) { // only to people taking part (a Representative's link included)
      if (repQuery()) return cancelledClosed();
      if (!A.ME) return '';
      loadMe();
      return X.me && X.me.taking_part ? cancelledClosed() : '';
    }
    var q = repQuery();
    if (q && A.CI.rest) { // a Representative's link: their read-only day
      loadRep(q);
      if (REP.err) return '<p class="err" role="alert">' + esc(REP.err) + '</p>';
      if (!REP.data) return '<p class="muted">' + T('Illinois Design Expo|My Expo › Loading', 'Loading…') + '</p>';
      return '<p class="expo-line">' + T('Illinois Design Expo|My Expo › Representative heading', 'Your day at') + ' ' + esc((REP.data.expo || {}).title) + '</p>' + dayList(REP.data.my, false) + acts(icsButton('expo-rep-ics'));
    }
    if (!A.ME) return isPast(e) || onLanding() ? '' : line(T('Illinois Design Expo|My Expo › Signed out', 'Sign in to see your day at the Expo')) + acts(signinLink(T('Illinois Design Expo|My Expo › Sign in button', 'Sign in')));
    loadMe();
    if (!X.me) return X.failed && !onLanding() ? '<p class="err" role="alert">' + T('Illinois Design Expo|My Expo › Load failed', 'Your day couldn’t be loaded. Reload to try again.') + '</p>' : '';
    if (!X.me.taking_part) {
      if (isPast(e) || onLanding()) return '';
      var go = '';
      if (X.me.attend === '') go = attendButton();
      else if (X.me.can === '') {
        var to = document.querySelector('[data-ci-sec="expo.register"]') || (A.CI.routes || {}).expo;
        go = to ? '<button class="btn hot" type="button" data-action="expo-goreg">' + T('Illinois Design Expo|Status › Register button', 'Register') + ' ' + A.ARR + '</button>' : '';
      }
      return line(T('Illinois Design Expo|My Expo › Not taking part', 'My Expo is for people taking part in the Expo: sign up to attend, or register your organization’s table.')) + acts(go);
    }
    loadMy();
    if (MY.err && !MY.data) return '<p class="err" role="alert">' + esc(MY.err) + '</p>';
    if (!MY.data) return '<p class="muted">' + T('Illinois Design Expo|My Expo › Loading', 'Loading…') + '</p>';
    return dayList(MY.data, true) + acts(icsButton('expo-ics'));
  }
  function myBox() { return A.CI.editor ? '' : box('expo-my-box', myInner()); }
  SECTION('expo.my', 'My Expo', function () {
    var h = myBox();
    return h ? split(T('Illinois Design Expo|My Expo › Eyebrow', 'My Expo'), T('Illinois Design Expo|My Expo › Heading', 'Your day'), h) : '';
  }, { extra: true, core: function () { return myBox(); } });

  /* ---------- Program Pitch: for people who may pitch now (GET /expo/me's pitch is ''), the form and their pitches ---------- */
  var MAX_CP = 4, LENGTHS = [30, 45, 60, 90];
  var PI = { list: null, loading: false, loadErr: '', draft: null, edit: 0, busy: false, err: '', closed: false, fields: {}, saved: '' };
  function loadPitches() {
    if (PI.loading || PI.list || PI.loadErr) return;
    PI.loading = true;
    rest('expo/pitches').then(function (d) { PI.list = d.pitches || []; }).catch(function (er) { PI.loadErr = er.message || 'Please try again.'; })
      .then(function () { PI.loading = false; drawAll(); });
  }
  function blankPitch() { return { format: '', title: '', descr: '', audience: '', length: '', copresenters: [], needs: '' }; }
  function keepPitch() {
    var f = document.getElementById('expo-pitch-form');
    if (!f || !PI.draft) return;
    var fm = f.querySelector('input[name=format]:checked'), v = function (n) { return f.querySelector('[name=' + n + ']').value; }; // never f.elements.length: that's the count
    PI.draft = {
      format: fm ? fm.value : '', title: v('title'), descr: v('descr'), audience: v('audience'), length: v('length'), needs: v('needs'),
      copresenters: Array.prototype.map.call(f.querySelectorAll('.expo-cp'), function (row) { return { name: row.querySelector('[name=cp-name]').value, email: row.querySelector('[name=cp-email]').value }; })
    };
  }
  function pbad(k) { return '<span class="err" aria-live="polite">' + (PI.fields[k] ? esc(PI.fields[k]) : '') + '</span>'; }
  function pfield(k, label, hint, input) {
    return '<div class="field' + (PI.fields[k] ? ' bad' : '') + '" id="expo-pf-' + k + '"><label for="expo-p-' + k + '">' + label + (hint ? ' <span class="hint">' + hint + '</span>' : '') + '</label>' + input + pbad(k) + '</div>';
  }
  function pitchForm() {
    var d = PI.draft;
    var fmt = ['workshop', 'talk'].map(function (f) { return '<label class="expo-opt"><input type="radio" name="format" value="' + f + '"' + (d.format === f ? ' checked' : '') + '> ' + fmtLabel(f) + '</label>'; }).join('');
    var len = '<select id="expo-p-length" name="length"><option value="">' + T('Illinois Design Expo|Program Pitch › Length, choose', 'Choose…') + '</option>' +
      LENGTHS.map(function (n) { return '<option value="' + n + '"' + (String(d.length) === String(n) ? ' selected' : '') + '>' + n + ' ' + T('Illinois Design Expo|Program Pitch › Minutes', 'minutes') + '</option>'; }).join('') + '</select>';
    var cps = d.copresenters.map(function (c, i) {
      return '<li class="expo-rep expo-cp"><div class="field"><label for="expo-cp-n' + i + '">' + T('Illinois Design Expo|Program Pitch › Co-presenter name', 'Name') + '</label><input id="expo-cp-n' + i + '" name="cp-name" type="text" maxlength="190" autocomplete="off" value="' + esc(c.name) + '"></div>' +
        '<div class="field"><label for="expo-cp-e' + i + '">' + T('Illinois Design Expo|Program Pitch › Co-presenter email', 'Email') + '</label><input id="expo-cp-e' + i + '" name="cp-email" type="email" maxlength="190" autocomplete="off" value="' + esc(c.email) + '"></div>' +
        '<button class="link expo-rep-rm" type="button" data-action="expo-cp-rm" data-i="' + i + '">' + T('Illinois Design Expo|Program Pitch › Remove co-presenter', 'Remove') + '</button></li>';
    }).join('');
    var alum = kind() === 'alumni' && X.me && !X.me.attending && !PI.edit ? '<p class="small muted">' + T('Illinois Design Expo|Program Pitch › Alumni note', 'Pitching signs you up to attend the Expo.') + '</p>' : '';
    return '<form id="expo-pitch-form" class="expo-form" novalidate>' +
      (PI.edit ? '<p class="expo-line">' + T('Illinois Design Expo|Program Pitch › Change heading', 'Change your pitch and send it again') + '</p>' : '') + alum +
      '<fieldset class="field expo-set' + (PI.fields.format ? ' bad' : '') + '" id="expo-pf-format"><legend>' + T('Illinois Design Expo|Program Pitch › Format', 'Format *') + '</legend>' + fmt + pbad('format') + '</fieldset>' +
      pfield('title', T('Illinois Design Expo|Program Pitch › Title', 'Title *'), '', '<input id="expo-p-title" name="title" type="text" maxlength="190" value="' + esc(d.title) + '">') +
      pfield('descr', T('Illinois Design Expo|Program Pitch › Description', 'Description *'), T('Illinois Design Expo|Program Pitch › Description hint', 'What people will do or learn.'), '<textarea id="expo-p-descr" name="descr" rows="5" maxlength="2000">' + esc(d.descr) + '</textarea>') +
      pfield('audience', T('Illinois Design Expo|Program Pitch › Audience', 'Who it’s for'), T('Illinois Design Expo|Program Pitch › Audience hint', 'For example: students new to UX'), '<input id="expo-p-audience" name="audience" type="text" maxlength="190" value="' + esc(d.audience) + '">') +
      pfield('length', T('Illinois Design Expo|Program Pitch › Length', 'Length *'), '', len) +
      '<fieldset class="field expo-set' + (PI.fields.copresenters ? ' bad' : '') + '" id="expo-pf-copresenters"><legend>' + T('Illinois Design Expo|Program Pitch › Co-presenters', 'Co-presenters') + ' <span class="hint">' + T('Illinois Design Expo|Program Pitch › Co-presenters hint', 'Up to 4.') + '</span></legend><ul class="expo-reps">' + cps + '</ul>' +
      (d.copresenters.length < MAX_CP ? '<button class="btn expo-rep-add" type="button" data-action="expo-cp-add">' + T('Illinois Design Expo|Program Pitch › Add co-presenter', 'Add a co-presenter') + '</button>' : '') + pbad('copresenters') + '</fieldset>' +
      pfield('needs', T('Illinois Design Expo|Program Pitch › Needs', 'AV or room needs'), '', '<textarea id="expo-p-needs" name="needs" rows="3" maxlength="1000">' + esc(d.needs) + '</textarea>') +
      '<p class="err expo-err" role="alert">' + esc(PI.err) + '</p>' + (PI.closed ? acts(contactUs()) : '') +
      '<div class="expo-acts"><button class="btn hot" type="submit"' + (PI.busy ? ' disabled' : '') + '>' + (PI.edit ? T('Illinois Design Expo|Program Pitch › Resubmit button', 'Send it again') : T('Illinois Design Expo|Program Pitch › Submit button', 'Send our pitch')) + ' ' + A.ARR + '</button>' +
      (PI.edit ? ' <button class="btn" type="button" data-action="expo-pitch-cancel">' + T('Illinois Design Expo|Program Pitch › Cancel button', 'Cancel') + '</button>' : '') + '</div></form>';
  }
  function pitchStatus(p) {
    if (p.withdrawn) return T('Illinois Design Expo|Program Pitch › Status, withdrawn', 'Withdrawn by you');
    return { submitted: T('Illinois Design Expo|Program Pitch › Status, submitted', 'Waiting for review'), changes: T('Illinois Design Expo|Program Pitch › Status, changes', 'Changes asked for'), approved: T('Illinois Design Expo|Program Pitch › Status, approved', 'Approved'), declined: T('Illinois Design Expo|Program Pitch › Status, declined', 'Declined') }[p.status] || esc(p.status);
  }
  function pitchList() {
    if (!PI.list || !PI.list.length) return '';
    return '<ul class="expo-pitches">' + PI.list.map(function (p) {
      var open = p.status === 'submitted' || p.status === 'changes';
      return '<li class="expo-sum expo-pitch" data-pitch="' + (+p.id) + '"><p class="expo-chips"><span class="expo-chip expo-pst-' + esc(p.withdrawn ? 'withdrawn' : p.status) + '">' + pitchStatus(p) + '</span> <span class="expo-tag">' + fmtLabel(p.format) + '</span> <span class="expo-tag">' + (+p.length) + ' ' + T('Illinois Design Expo|Program Pitch › Minutes', 'minutes') + '</span></p>' +
        '<p><b>' + esc(p.title) + '</b></p>' +
        (p.note ? '<p class="expo-note"><b>' + T('Illinois Design Expo|Program Pitch › Staff note', 'From Industry Relations:') + '</b> ' + esc(p.note) + '</p>' : '') +
        acts((p.status === 'changes' && PI.edit !== +p.id ? '<button class="btn hot" type="button" data-action="expo-pitch-edit" data-id="' + (+p.id) + '">' + T('Illinois Design Expo|Program Pitch › Change button', 'Change and send again') + '</button>' : '') +
          (open ? ' <button class="link expo-withdraw" type="button" data-action="expo-pitch-withdraw" data-id="' + (+p.id) + '">' + T('Illinois Design Expo|Program Pitch › Withdraw button', 'Withdraw') + '</button>' : '')) + '</li>';
    }).join('') + '</ul>';
  }
  function pitchInner() {
    var e = expo();
    if (!e || A.CI.editor || !A.ME || (isPast(e) && !isCancelled(e))) return '';
    loadMe();
    var code = X.me ? X.me.pitch : null;
    if (isCancelled(e)) return code === '' || code === 'closed' ? cancelledClosed() : ''; // only to people who may pitch
    if (code !== '' && code !== 'closed') return '';
    loadPitches();
    if (PI.loadErr) return '<p class="err" role="alert">' + esc(PI.loadErr) + '</p>';
    if (!PI.list) return '';
    var saved = PI.saved ? '<p class="expo-saved" role="status">' + esc(PI.saved) + '</p>' : '';
    if (code === 'closed') { // after the deadline: only a pitch staff asked to change can be sent again
      return line(T('Illinois Design Expo|Program Pitch › Closed', 'Program Pitches are closed.')) + acts(contactUs()) + saved + pitchList() + (PI.edit && PI.draft ? pitchForm() : '');
    }
    if (!PI.draft) PI.draft = blankPitch();
    return saved + pitchList() + pitchForm();
  }
  function pitchBox() { return A.ME && !A.CI.editor ? box('expo-pi-box', pitchInner()) : ''; }
  SECTION('expo.pitch', 'Program Pitch', function () {
    var h = pitchBox();
    return h ? split(T('Illinois Design Expo|Program Pitch › Eyebrow', 'Pitch'), T('Illinois Design Expo|Program Pitch › Heading', 'Pitch a workshop or talk'), h) : '';
  }, { extra: true, core: function () { return pitchBox(); } });

  /* ---------- Panel invitations: an invitation's signed link (?panel=&do=&sig=), or a signed-in invitee's open invitations.
     The link's values are read once and kept in memory: the address loses them once GET /expo/panel has answered. ---------- */
  var PN = { data: null, err: '', actErr: '', loading: false, busy: false, done: '', note: '', inv: {} };
  var PN_Q;
  function panelQuery() {
    if (PN_Q === undefined) {
      try { var q = new URLSearchParams(location.search), p = q.get('panel'), d = q.get('do'), s = q.get('sig'); PN_Q = p && d && s ? { panel: p, do: d, sig: s } : null; } catch (e) { PN_Q = null; }
    }
    return PN_Q;
  }
  function dropPanelFromUrl() {
    try {
      var u = new URL(location.href);
      if (!u.searchParams.has('panel') && !u.searchParams.has('sig') && !u.searchParams.has('do')) return;
      ['panel', 'do', 'sig'].forEach(function (k) { u.searchParams.delete(k); });
      history.replaceState(history.state, '', u.pathname + u.search + u.hash);
    } catch (e) { /* the address keeps them */ }
  }
  function loadPanel(q) {
    if (PN.loading || PN.data || PN.err) return;
    PN.loading = true;
    rest('expo/panel?' + new URLSearchParams(q).toString()).then(function (d) { PN.data = d; })
      .catch(function (er) { PN.err = er.message || 'Please try again.'; })
      .then(function () { PN.loading = false; dropPanelFromUrl(); drawAll(); });
  }
  function answerLine(st) {
    if (st === 'accepted') return line(T('Illinois Design Expo|Panel invitations › Accepted', 'You’ve accepted. Thank you for joining the Panel.'));
    if (st === 'declined') return line(T('Illinois Design Expo|Panel invitations › Declined', 'You’ve declined. Thank you for letting us know.'));
    return '';
  }
  function panelLink(q) {
    loadPanel(q);
    if (PN.err) return '<p class="err" role="alert">' + esc(PN.err) + '</p>';
    var d = PN.data;
    if (!d) return '<p class="muted">' + T('Illinois Design Expo|Panel invitations › Loading', 'Loading…') + '</p>';
    var x = d.expo || {}, it = d.item || {}, st = d.status, btn = '';
    if (!PN.done && (st === 'invited' || (st === 'accepted' && d.do === 'decline'))) {
      var label = d.do === 'accept' ? T('Illinois Design Expo|Panel invitations › Accept button', 'Accept the invitation')
        : st === 'accepted' ? T('Illinois Design Expo|Panel invitations › Drop out button', 'Drop out of the Panel') : T('Illinois Design Expo|Panel invitations › Decline button', 'Decline the invitation');
      btn = acts('<button class="btn' + (d.do === 'accept' ? ' hot' : '') + ' expo-panel-answer" type="button" data-action="expo-panel-answer"' + (PN.busy ? ' disabled' : '') + '>' + label + '</button>');
    }
    return '<div class="expo-sum expo-invite">' +
      '<p class="expo-line">' + T('Illinois Design Expo|Panel invitations › Invitation heading', 'Your invitation to be a Panelist') + '</p>' +
      (d.name ? '<p class="small muted">' + T('Illinois Design Expo|Panel invitations › For', 'For') + ' <b>' + esc(d.name) + '</b></p>' : '') +
      '<p><span class="expo-chip expo-fmt">' + fmtLabel(it.format || 'panel') + '</span></p><p><b>' + esc(it.title) + '</b></p>' +
      '<p>' + esc(x.title) + (x.start ? '<br>' + esc(dayText(x.start, x.end)) : '') + (x.venue ? '<br>' + esc(x.venue) : '') + '</p>' +
      (PN.note ? '<p class="expo-saved" role="status">' + esc(PN.note) + '</p>' : '') +
      (btn || answerLine(st)) + (PN.actErr ? '<p class="err" role="alert">' + esc(PN.actErr) + '</p>' : '') + '</div>';
  }
  function panelMine() {
    if (!A.ME || !X.me || !X.me.taking_part) return '';
    loadMy();
    var list = (MY.data && MY.data.invitations) || [], done = Object.keys(PN.inv).filter(function (k) { return PN.inv[k].done; });
    if (!list.length && !done.length) return '';
    return '<ul class="expo-invites">' + done.map(function (k) { return '<li class="expo-sum"><p><b>' + esc(PN.inv[k].title) + '</b></p>' + answerLine(PN.inv[k].done) + '</li>'; }).join('') +
      list.filter(function (v) { return !(PN.inv[v.id] && PN.inv[v.id].done); }).map(function (v) {
        var s = PN.inv[v.id] || {};
        return '<li class="expo-sum expo-invite" data-invite="' + (+v.id) + '"><p class="small muted">' + T('Illinois Design Expo|Panel invitations › Invited', 'You’re invited to be a Panelist on') + '</p><p><b>' + esc(v.title) + '</b></p>' +
          acts('<button class="btn hot" type="button" data-action="expo-inv" data-id="' + (+v.id) + '" data-do="accept"' + (s.busy ? ' disabled' : '') + '>' + T('Illinois Design Expo|Panel invitations › Accept button', 'Accept the invitation') + '</button>' +
            ' <button class="btn" type="button" data-action="expo-inv" data-id="' + (+v.id) + '" data-do="decline"' + (s.busy ? ' disabled' : '') + '>' + T('Illinois Design Expo|Panel invitations › Decline button', 'Decline the invitation') + '</button>') +
          (s.err ? '<p class="err" role="alert">' + esc(s.err) + '</p>' : '') + '</li>';
      }).join('') + '</ul>';
  }
  function panelInner() {
    if (A.CI.editor || !expo() || !A.CI.rest || AFTER_Q) return ''; // an Expo Survey or opt-out link: only that is drawn (R15)
    var q = panelQuery();
    if (isCancelled(expo())) { // only to an invitation's link, or to people taking part
      if (q) return cancelledClosed();
      if (!A.ME) return '';
      loadMe();
      return X.me && X.me.taking_part ? cancelledClosed() : '';
    }
    if (q) return panelLink(q);
    if (!A.ME) return '';
    loadMe();
    return panelMine();
  }
  function panelBox() { return A.CI.editor ? '' : box('expo-pn-box', panelInner()); }
  SECTION('expo.panel', 'Panel invitations', function () {
    var h = panelBox();
    return h ? split(T('Illinois Design Expo|Panel invitations › Eyebrow', 'Panels'), T('Illinois Design Expo|Panel invitations › Heading', 'Your invitation'), h) : '';
  }, { extra: true, core: function () { return panelBox(); } });

  /* ---------- The Expo Survey and the opt-out, on My Expo (R15): each by its email's signed link (?survey=<id>&sig=,
     ?optout=<user>&sig=). The link's values are read once and kept in memory: the address loses them once the link is
     loaded. On such a link My Expo and Panel invitations draw nothing. ---------- */
  var AFTER_Q = (function () {
    try {
      var q = new URLSearchParams(location.search);
      if (q.has('survey')) return { survey: q.get('survey') || '', sig: q.get('sig') || '' };
      if (q.has('optout')) return { optout: q.get('optout') || '', sig: q.get('sig') || '' };
    } catch (e) { /* no link */ }
    return null;
  })();
  function dropAfterFromUrl() {
    try {
      var u = new URL(location.href), had = false;
      ['survey', 'optout', 'sig'].forEach(function (k) { if (u.searchParams.has(k)) { u.searchParams.delete(k); had = true; } });
      if (had) history.replaceState(history.state, '', u.pathname + u.search + u.hash);
    } catch (e) { /* the address keeps them */ }
  }
  function sub(t, vals) { Object.keys(vals).forEach(function (k) { t = t.split('{' + k + '}').join(vals[k]); }); return t; }

  /* The Expo Survey: the questions in the Session Survey's markup (rev-sq, rev-opts) and its wording for Required, Yes,
     No and the rating hint; then the Program Items to rate. What's chosen or typed is kept (SV.draft, by field name)
     while the form is drawn again. Signed in without a link: a presenter's averages (R8), once the survey has gone out. */
  var SV = { data: null, bad: false, err: '', loading: false, busy: false, thanks: false, errs: {}, msg: '', draft: {}, rates: null, rLoading: false, rFailed: false };
  function svQ() { return AFTER_Q && AFTER_Q.survey !== undefined ? AFTER_Q : null; }
  function svPath() { var q = svQ(); return 'expo/survey?' + new URLSearchParams({ survey: q.survey, sig: q.sig }).toString(); }
  function loadSurvey() {
    if (SV.loading || SV.data || SV.bad || SV.err) return;
    SV.loading = true;
    rest(svPath()).then(function (d) { SV.data = d; })
      .catch(function (er) { if ((er.data || {}).code === 'cic_expo_survey_bad') SV.bad = true; else SV.err = er.message || 'Please try again.'; })
      .then(function () { SV.loading = false; dropAfterFromUrl(); drawAll(); });
  }
  function fieldsNamed(f, name) { return Array.prototype.filter.call(f.elements, function (el) { return el.name === name; }); }
  function keepSurvey() {
    var f = document.getElementById('expo-sv-form');
    if (!f) return;
    var d = {};
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name || d[el.name] !== undefined) return;
      var all = fieldsNamed(f, el.name), on = all.filter(function (x) { return x.checked; })[0];
      d[el.name] = el.type === 'radio' ? (on ? on.value : '') : el.value;
    });
    SV.draft = d;
  }
  function svRadios(name, opts) {
    var cur = SV.draft[name] || '';
    return '<div class="rev-opts">' + opts.map(function (o) { return '<label><input type="radio" name="' + esc(name) + '" value="' + esc(o[0]) + '"' + (cur === String(o[0]) ? ' checked' : '') + '> ' + esc(o[1]) + '</label>'; }).join('') + '</div>';
  }
  var STARS = [1, 2, 3, 4, 5].map(function (n) { return [String(n), String(n)]; });
  function svHint() { return '<p class="small muted expo-sv-hint">' + T('Survey|Rating hint', '1 is low and 5 is high.') + '</p>'; }
  function svQuestion(q) {
    var name = 'q-' + q.id, id = 'expo-sv-' + esc(q.id), bad = SV.errs[q.id];
    var req = q.required ? ' <span class="muted small">' + T('Survey|Required', '(required)') + '</span>' : '';
    var err = bad ? '<span class="err" aria-live="polite">' + esc(bad) + '</span>' : '';
    if (q.type === 'short' || q.type === 'long') {
      var v = SV.draft[name] || '';
      return '<div class="field' + (bad ? ' bad' : '') + '"><label for="' + id + '">' + esc(q.label) + req + '</label>' +
        (q.type === 'long' ? '<textarea id="' + id + '" name="' + esc(name) + '" rows="4" maxlength="3000">' + esc(v) + '</textarea>' : '<input id="' + id + '" name="' + esc(name) + '" maxlength="300" value="' + esc(v) + '">') + err + '</div>';
    }
    var opts = q.type === 'yesno' ? [['yes', T('Survey|Yes', 'Yes')], ['no', T('Survey|No', 'No')]] : q.type === 'rating' ? STARS : (q.options || []).map(function (o) { return [o, o]; });
    return '<fieldset class="rev-sq' + (bad ? ' bad' : '') + '"><legend>' + esc(q.label) + req + '</legend>' + (q.type === 'rating' ? svHint() : '') + svRadios(name, opts) + err + '</fieldset>';
  }
  function svItem(it) {
    return '<fieldset class="rev-sq"><legend>' + esc(it.title) + ' <span class="expo-tag">' + fmtLabel(it.format) + '</span></legend>' + svRadios('item-' + it.id, STARS) + '</fieldset>';
  }
  function surveyForm(d) {
    var items = d.items || [];
    var hi = d.name ? sub(T('Illinois Design Expo|Expo Survey › Greeting', 'Hi {name}, a few questions about {expo}'), { name: esc(d.name), expo: esc(d.expo) })
      : sub(T('Illinois Design Expo|Expo Survey › Greeting, no name', 'A few questions about {expo}'), { expo: esc(d.expo) });
    return '<form id="expo-sv-form" class="rev-sv expo-sv-form" novalidate><p class="expo-line expo-sv-hi">' + hi + '</p>' +
      (d.questions || []).map(svQuestion).join('') +
      (items.length ? '<div class="expo-sv-items"><p class="expo-line">' + T('Illinois Design Expo|Expo Survey › Rate heading', 'Rate what you went to') + '</p>' + svHint() + items.map(svItem).join('') + '</div>' : '') +
      '<p class="err expo-err" role="alert">' + esc(SV.msg) + '</p>' +
      '<div class="expo-acts"><button class="btn hot" type="submit"' + (SV.busy ? ' disabled' : '') + '>' + T('Illinois Design Expo|Expo Survey › Send button', 'Send answers') + ' ' + A.ARR + '</button></div></form>';
  }
  function loadRates() {
    if (SV.rates || SV.rLoading || SV.rFailed) return;
    SV.rLoading = true;
    rest('expo/survey/ratings').then(function (d) { SV.rates = d.items || []; }).catch(function () { SV.rFailed = true; })
      .then(function () { SV.rLoading = false; drawAll(); });
  }
  /* A presenter's averages: only once the Expo is over (the survey goes out the day after), for what they presented. */
  function ratingsHtml() {
    var e = expo();
    if (!A.ME || !e || !isPast(e) || isCancelled(e)) return '';
    loadRates();
    if (!SV.rates || !SV.rates.length) return '';
    return '<p class="expo-line">' + T('Illinois Design Expo|Expo Survey › Ratings heading', 'How people rated what you presented') + '</p><ul class="expo-ratings">' + SV.rates.map(function (it) {
      var v = it.average === null || it.average === undefined ? T('Illinois Design Expo|Expo Survey › Not enough ratings', 'Not enough ratings yet')
        : sub(T('Illinois Design Expo|Expo Survey › Average', '{average} average from {count} ratings'), { average: esc(Number(it.average).toFixed(1)), count: esc(+it.count) });
      return '<li class="expo-rating"><span class="expo-rating-t"><b>' + esc(it.title) + '</b> <span class="expo-tag">' + fmtLabel(it.format) + '</span></span><span class="expo-rating-v">' + v + '</span></li>';
    }).join('') + '</ul>';
  }
  function surveyInner() {
    if (A.CI.editor || !A.CI.rest) return '';
    if (!svQ()) return AFTER_Q ? '' : ratingsHtml();
    loadSurvey();
    if (SV.bad) return '<p class="err" role="alert">' + T('Illinois Design Expo|Expo Survey › Bad link', 'This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.') + '</p>';
    if (SV.err) return '<p class="err" role="alert">' + esc(SV.err) + '</p>';
    var d = SV.data;
    if (!d) return '<p class="muted">' + T('Illinois Design Expo|Expo Survey › Loading', 'Loading…') + '</p>';
    if (SV.thanks) return '<p class="expo-saved" role="status">' + T('Illinois Design Expo|Expo Survey › Thanks', 'Thank you. Your answers are in.') + '</p>';
    if (d.done) return '<p class="expo-line">' + T('Illinois Design Expo|Expo Survey › Already', 'You’ve already sent your answers. Thank you.') + '</p>';
    if (d.closed || (!(d.questions || []).length && !(d.items || []).length)) return '<p class="expo-line">' + T('Illinois Design Expo|Expo Survey › Closed', 'This survey has closed.') + '</p>';
    return surveyForm(d);
  }
  function sendSurvey() {
    if (SV.busy || !SV.data || !svQ()) return;
    keepSurvey();
    var answers = {}, ratings = {};
    (SV.data.questions || []).forEach(function (q) { var v = String(SV.draft['q-' + q.id] || '').trim(); if (v) answers[q.id] = v; });
    (SV.data.items || []).forEach(function (it) { var v = SV.draft['item-' + it.id]; if (v) ratings[it.id] = +v; });
    SV.busy = true; SV.msg = ''; SV.errs = {}; drawAll();
    rest(svPath(), { method: 'POST', body: { answers: answers, ratings: ratings } }).then(function (d) { SV.data = d; SV.thanks = true; })
      .catch(function (er) {
        var x = er.data || {};
        if (x.code === 'cic_expo_survey_done') SV.data.done = true;
        else if (x.code === 'cic_expo_survey_closed') SV.data.closed = true;
        else if (x.code === 'cic_expo_survey_bad') SV.bad = true;
        else { SV.errs = (x.data && x.data.fields) || {}; SV.msg = er.message || 'Please try again.'; }
      })
      .then(function () {
        SV.busy = false; drawAll();
        var to = document.querySelector('#expo-sv-form .bad input, #expo-sv-form .bad textarea') || (SV.msg && document.querySelector('#expo-sv-form .expo-err')) || document.querySelector('.expo-sv-box [role=status], .expo-sv-box .expo-line');
        if (to) { if (!/^(INPUT|TEXTAREA)$/.test(to.tagName)) to.setAttribute('tabindex', '-1'); to.focus(); }
      });
  }
  function surveyBox() { return A.CI.editor ? '' : box('expo-sv-box', surveyInner()); }
  SECTION('expo.survey', 'Expo Survey', function () {
    var h = surveyBox();
    return h ? split(T('Illinois Design Expo|Expo Survey › Eyebrow', 'Expo Survey'), T('Illinois Design Expo|Expo Survey › Heading', 'How did the Expo go?'), h) : '';
  }, { extra: true, core: function () { return surveyBox(); } });

  /* Expo invitations: a Return Invitation's opt-out link (R14). Stop, and Undo; signed in, the account has the checkbox. */
  var OO = { data: null, bad: false, err: '', loading: false, busy: false, undone: false, actErr: '' };
  function ooQ() { return AFTER_Q && AFTER_Q.optout !== undefined ? AFTER_Q : null; }
  function ooPath(on) { var q = ooQ(), p = { u: q.optout, sig: q.sig }; if (on) p.on = '1'; return 'expo/optout?' + new URLSearchParams(p).toString(); }
  function loadOptout() {
    if (OO.loading || OO.data || OO.bad || OO.err) return;
    OO.loading = true;
    rest(ooPath(false)).then(function (d) { OO.data = d; })
      .catch(function (er) { if ((er.data || {}).code === 'cic_expo_optout_bad') OO.bad = true; else OO.err = er.message || 'Please try again.'; })
      .then(function () { OO.loading = false; dropAfterFromUrl(); drawAll(); });
  }
  function optoutInner() {
    if (A.CI.editor || !A.CI.rest || !ooQ()) return '';
    loadOptout();
    if (OO.bad) return '<p class="err" role="alert">' + T('Illinois Design Expo|Expo invitations › Bad link', 'This link doesn’t work. Open the whole link from your email, or change this in your account.') + '</p>';
    if (OO.err) return '<p class="err" role="alert">' + esc(OO.err) + '</p>';
    var d = OO.data;
    if (!d) return '<p class="muted">' + T('Illinois Design Expo|Expo invitations › Loading', 'Loading…') + '</p>';
    var dis = OO.busy ? ' disabled' : '', err = OO.actErr ? '<p class="err" role="alert">' + esc(OO.actErr) + '</p>' : '';
    if (d.out) {
      return '<p class="expo-saved" role="status">' + T('Illinois Design Expo|Expo invitations › Done', 'Done. You won’t get Return Invitations.') + '</p>' +
        acts('<button class="btn" type="button" data-action="expo-optout-undo"' + dis + '>' + T('Illinois Design Expo|Expo invitations › Undo button', 'Undo') + '</button>') + err;
    }
    return (OO.undone ? '<p class="expo-saved" role="status">' + T('Illinois Design Expo|Expo invitations › Undone', 'We’ll invite you to future Expos again.') + '</p>' : '') +
      '<p class="expo-line">' + sub(T('Illinois Design Expo|Expo invitations › Question', 'Stop inviting {email} to future Illinois Design Expos?'), { email: esc(d.email) }) + '</p>' +
      acts('<button class="btn hot" type="button" data-action="expo-optout"' + dis + '>' + T('Illinois Design Expo|Expo invitations › Stop button', 'Stop inviting me') + '</button>') + err;
  }
  function optoutBox() { return A.CI.editor ? '' : box('expo-oo-box', optoutInner()); }
  SECTION('expo.optout', 'Expo invitations', function () {
    var h = optoutBox();
    return h ? split(T('Illinois Design Expo|Expo invitations › Eyebrow', 'Invitations'), T('Illinois Design Expo|Expo invitations › Heading', 'Future Expos'), h) : '';
  }, { extra: true, core: function () { return optoutBox(); } });

  /* ---------- The For students page's portfolio review band: its button goes to the Expo's Review Event, once it has
     one (CI.expo.review), while it still points at the Portfolio Reviews page: a link an editor set stays ---------- */
  function samePage(a, b) { try { return new URL(a, location.href).pathname.replace(/\/?$/, '/') === new URL(b, location.href).pathname.replace(/\/?$/, '/'); } catch (e) { return false; } }
  function reviewLinks() {
    var r = expo() && expo().review, u = r && webUrl(r.url), reviews = (A.CI.routes || {}).reviews;
    if (!u || !reviews || A.CI.editor) return;
    Array.prototype.forEach.call(document.querySelectorAll('.ci-expo-review a.wp-block-button__link'), function (a) { if (samePage(a.getAttribute('href') || '', reviews)) a.href = u; });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', reviewLinks); else reviewLinks();

  /* ---------- What people do ---------- */
  function showErrors(er) {
    X.fields = (er.data && er.data.data && er.data.data.fields) || {};
    X.err = er.message || 'Please try again.';
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-action^="expo-"]');
    if (!b || A.CI.editor) return;
    var a = b.getAttribute('data-action');
    if (a === 'expo-filter') { X.filter = b.getAttribute('data-v') || ''; drawAll(); }
    else if (a === 'expo-pick') {
      var box = document.querySelector('.expo-reg-box');
      if (!box) { var u = (A.CI.routes || {}).expo; if (u) location.href = u; return; }
      if (canAgain(X.me && X.me.reg)) X.edit = true; // a withdrawn registration: the Register button opens the form again
      keepDraft(); if (!X.draft) X.draft = freshDraft();
      X.draft.package_id = +b.getAttribute('data-pkg'); drawAll(true);
      box.scrollIntoView({ block: 'start' });
      var r = box.querySelector('input[name=package_id]:checked'); if (r) r.focus();
    }
    else if (a === 'expo-rep-add') { keepDraft(); if (X.draft.reps.length < MAX_REPS) X.draft.reps.push({ name: '', email: '' }); drawAll(true); var n = document.getElementById('expo-rep-n' + (X.draft.reps.length - 1)); if (n) n.focus(); }
    else if (a === 'expo-rep-rm') { keepDraft(); X.draft.reps.splice(+b.getAttribute('data-i'), 1); drawAll(true); }
    else if (a === 'expo-again') { X.edit = true; X.draft = freshDraft(); X.err = ''; X.fields = {}; X.saved = ''; drawAll(true); var l = document.getElementById('expo-looking'); if (l) l.focus(); }
    else if (a === 'expo-edit') { X.edit = true; X.draft = freshDraft(); X.err = ''; X.fields = {}; X.saved = ''; drawAll(true); }
    else if (a === 'expo-logo-clear') { X.logo = null; drawAll(); var fl = document.getElementById('expo-logo'); if (fl) fl.focus(); }
    else if (a === 'expo-cancel') { X.edit = false; X.draft = null; X.logo = null; X.err = ''; X.fields = {}; drawAll(); }
    else if (a === 'expo-goreg') {
      var rb = document.querySelector('[data-ci-sec="expo.register"]');
      if (rb) { rb.scrollIntoView({ block: 'start' }); var f1 = rb.querySelector('input, textarea, a, button'); if (f1) f1.focus(); }
      else if ((A.CI.routes || {}).expo) location.href = A.CI.routes.expo;
    }
    else if (a === 'expo-attend' || a === 'expo-unattend') {
      var off = a === 'expo-unattend';
      if (off && !window.confirm(T('Illinois Design Expo|Sign-up › Cancel confirm', 'Cancel your sign-up for the Expo? Any portfolio review you booked at the Expo is canceled too.'))) return;
      X.attBusy = true; X.attErr = ''; X.attNote = ''; drawAll();
      rest('expo/attend', { method: off ? 'DELETE' : 'POST' }).then(function (d) {
        X.attBusy = false;
        X.attNote = off ? (d.review_kept && d.review_kept.when ? T('Illinois Design Expo|Sign-up › Review kept', 'Your sign-up is canceled, but your portfolio review at') + ' ' + esc(d.review_kept.when) + ' ' + T('Illinois Design Expo|Sign-up › Review kept, end', 'is still booked. Contact Industry Relations to cancel it.') : T('Illinois Design Expo|Sign-up › Cancelled', 'Your sign-up is canceled.'))
          : T('Illinois Design Expo|Sign-up › Done', 'You’re signed up. We emailed you the details.');
        X.me = null; X.failed = false; X.again = true; loadMe(); drawAll();
      }).catch(function (er) { X.attBusy = false; X.attErr = er.message || 'Please try again.'; drawAll(); });
    }
    else if (a === 'expo-pfilter') { PG.filter = b.getAttribute('data-v') || ''; drawAll(); }
    else if (a === 'expo-choose' || a === 'expo-unchoose') {
      var id = +b.getAttribute('data-item'), un = a === 'expo-unchoose';
      if (un && b.getAttribute('data-st') === 'place' && !window.confirm(T('Illinois Design Expo|Program › Remove place confirm', 'Give up your Workshop Place? The next person on the waitlist gets it.'))) return;
      PG.busy[id] = true; PG.err[id] = ''; PG.notes[id] = null; drawAll();
      rest('expo/choose', { method: un ? 'DELETE' : 'POST', body: { item: id } }).then(function (d) {
        var prog = X.me && X.me.program;
        if (prog) { if (un) delete prog[id]; else prog[id] = d.status; }
        PG.pos[id] = un ? null : d.position;
        PG.notes[id] = un ? null : d.notes || [];
      }).catch(function (er) { PG.err[id] = er.message || 'Please try again.'; reMe(); }) // what stands now: the buttons follow it
        .then(function () { PG.busy[id] = false; loadMy(true); drawAll(); });
    }
    else if (a === 'expo-ics' || a === 'expo-rep-ics') {
      var q = repQuery(); // a Representative's link: made here from the token kept in memory, never put in the page
      ICS.busy = true; ICS.err = ''; drawAll();
      saveIcs(a === 'expo-ics' ? 'expo/my.ics' : 'expo/rep?' + new URLSearchParams({ rep: q.rep, t: q.t, ics: '1' }).toString(), 'illinois-design-expo.ics')
        .catch(function (er) { ICS.err = er.message || 'Please try again.'; }).then(function () { ICS.busy = false; drawAll(); });
    }
    else if (a === 'expo-cp-add') { keepPitch(); if (PI.draft.copresenters.length < MAX_CP) PI.draft.copresenters.push({ name: '', email: '' }); drawAll('pitch'); var cn = document.getElementById('expo-cp-n' + (PI.draft.copresenters.length - 1)); if (cn) cn.focus(); }
    else if (a === 'expo-cp-rm') { keepPitch(); PI.draft.copresenters.splice(+b.getAttribute('data-i'), 1); drawAll('pitch'); }
    else if (a === 'expo-pitch-edit') {
      var p = (PI.list || []).filter(function (x) { return +x.id === +b.getAttribute('data-id'); })[0];
      if (!p) return;
      PI.edit = +p.id; PI.err = ''; PI.fields = {}; PI.saved = ''; PI.closed = false;
      PI.draft = { format: p.format, title: p.title, descr: p.descr, audience: p.audience, length: String(p.length), needs: p.needs, copresenters: (p.copresenters || []).map(function (c) { return { name: c.name, email: c.email }; }) };
      drawAll('pitch');
      var pt = document.getElementById('expo-p-title'); if (pt) pt.focus();
    }
    else if (a === 'expo-pitch-cancel') { PI.edit = 0; PI.draft = null; PI.err = ''; PI.fields = {}; drawAll('pitch'); }
    else if (a === 'expo-pitch-withdraw') {
      if (!window.confirm(T('Illinois Design Expo|Program Pitch › Withdraw confirm', 'Withdraw this pitch? It can’t be sent again.'))) return;
      b.disabled = true; PI.err = ''; PI.saved = '';
      rest('expo/pitches/' + (+b.getAttribute('data-id')) + '/withdraw', { method: 'POST' })
        .then(function () { if (PI.edit === +b.getAttribute('data-id')) { PI.edit = 0; PI.draft = null; } PI.saved = T('Illinois Design Expo|Program Pitch › Withdrawn', 'Your pitch is withdrawn.'); })
        .catch(function (er) { PI.err = er.message || 'Please try again.'; })
        .then(function () { b.disabled = false; PI.list = null; PI.loadErr = ''; loadPitches(); drawAll(); });
    }
    else if (a === 'expo-panel-answer') {
      var pq = panelQuery();
      if (!pq || !PN.data) return;
      PN.busy = true; PN.note = ''; PN.actErr = ''; drawAll();
      rest('expo/panel', { method: 'POST', body: { panel: pq.panel, do: PN.data.do, sig: pq.sig } })
        .then(function (d) { PN.data = d; PN.done = d.status; })
        .catch(function (er) {
          var d = er.data || {};
          if (d.data && d.data.answer) { PN.data.status = d.data.answer; PN.done = d.data.answer; PN.note = er.message; } // answered already: what stands
          else { PN.actErr = er.message || 'Please try again.'; } // the invitation and its button stay, to try again
        })
        .then(function () { PN.busy = false; drawAll(); });
    }
    else if (a === 'expo-inv') {
      var iid = +b.getAttribute('data-id'), ido = b.getAttribute('data-do'), inv = ((MY.data && MY.data.invitations) || []).filter(function (v) { return +v.id === iid; })[0];
      if (!inv) return;
      if (ido === 'decline' && !window.confirm(T('Illinois Design Expo|Panel invitations › Decline confirm', 'Decline this invitation to be a Panelist?'))) return;
      var st = PN.inv[iid] = { busy: true, err: '', done: '', title: inv.title };
      drawAll();
      rest('expo/panel/mine', { method: 'POST', body: { id: iid, do: ido } })
        .then(function (d) { st.done = d.status; })
        .catch(function (er) { var d = er.data || {}; if (d.data && d.data.answer) st.done = d.data.answer; else st.err = er.message || 'Please try again.'; })
        .then(function () { st.busy = false; if (st.done === 'accepted') reMe(); loadMy(true); drawAll(); });
    }
    else if (a === 'expo-optout' || a === 'expo-optout-undo') {
      if (!ooQ() || OO.busy) return;
      var undo = a === 'expo-optout-undo';
      OO.busy = true; OO.actErr = ''; drawAll();
      rest(ooPath(undo), { method: 'POST' }).then(function (d) { OO.data = d; OO.undone = undo && !d.out; })
        .catch(function (er) { if ((er.data || {}).code === 'cic_expo_optout_bad') OO.bad = true; else OO.actErr = er.message || 'Please try again.'; })
        .then(function () { OO.busy = false; drawAll(); var ob = document.querySelector('.expo-oo-box button'); if (ob) ob.focus(); });
    }
    else if (a === 'expo-withdraw') {
      var confirmed = b.getAttribute('data-st') === 'confirmed';
      if (!window.confirm(confirmed ? T('Illinois Design Expo|Table registration › Withdraw confirm, confirmed', 'Ask to withdraw your table? Your table is confirmed, so Industry Relations will look at your request and be in touch.') : T('Illinois Design Expo|Table registration › Withdraw confirm, pending', 'Withdraw your table registration? It’s withdrawn straight away.'))) return;
      b.disabled = true; X.err = '';
      rest('expo/registration/withdraw', { method: 'POST' }).then(function () { X.saved = ''; refresh(); })
        .catch(function (er) { b.disabled = false; X.err = er.message || 'Please try again.'; drawAll(); });
    }
  });
  document.addEventListener('change', function (e) {
    if (!e.target || e.target.id !== 'expo-logo') return;
    X.logo = (e.target.files && e.target.files[0]) || null; // drawn as "Logo chosen", so it survives the form being drawn again
    drawAll(); var fl = document.getElementById('expo-logo'); if (fl) fl.focus();
  });
  document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'expo-looking') { var c = e.target.closest('.field').querySelector('.expo-count'); if (c) c.textContent = e.target.value.length + '/' + MAX_LOOKING; }
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.id === 'expo-pitch-form') { e.preventDefault(); sendPitch(); return; }
    if (f && f.id === 'expo-sv-form') { e.preventDefault(); sendSurvey(); return; }
    if (!f || f.id !== 'expo-reg-form') return;
    e.preventDefault();
    if (X.busy) return;
    keepDraft();
    var d = X.draft, reg = editing(), file = X.logo;
    X.fields = {}; X.err = '';
    if (file && LOGO_TYPES.indexOf(file.type) < 0) X.fields.logo = T('Illinois Design Expo|Table registration › Logo type', 'The logo must be a PNG, JPEG or WebP image.');
    else if (file && file.size > LOGO_MAX) X.fields.logo = T('Illinois Design Expo|Table registration › Logo size', 'The logo must be 2 MB or smaller.');
    if (X.fields.logo) { X.logo = null; X.err = T('Illinois Design Expo|Table registration › Check fields', 'Check the highlighted fields.'); drawAll(); return; }
    X.busy = true; drawAll();
    var body = { package_id: d.package_id, looking: d.looking, disciplines: d.disciplines, website: d.website, reps: d.reps.filter(function (r) { return r.name.trim() || r.email.trim(); }) };
    // the registration first: the logo is stored on the organization only once the registration is saved
    rest('expo/registration', { method: reg ? 'PATCH' : 'POST', body: body })
      .then(function (r) {
        if (X.me) X.me.reg = r.reg;
        if (!file) return {};
        var fd = new FormData(); fd.append('logo', file);
        return rest('expo/registration/logo', { method: 'POST', body: fd }).then(function () { return {}; }, function (er) { return { logoErr: er }; });
      })
      .then(function (res) {
        X.busy = false;
        if (res.logoErr) { // saved, but the logo wasn't: keep the form open (now editing the saved registration) with the logo's error
          X.edit = true; X.saved = ''; X.logo = null;
          X.fields = { logo: res.logoErr.message || 'Please try again.' };
          X.err = T('Illinois Design Expo|Table registration › Saved, logo failed', 'Your registration is saved, but the logo couldn’t be. See below.');
          rest('expo').then(function (x) { A.CI.expo = x; }).catch(function () {}).then(function () { drawAll(); });
          return;
        }
        X.edit = false; X.draft = null; X.logo = null;
        X.saved = reg ? T('Illinois Design Expo|Table registration › Saved', 'Saved.') : T('Illinois Design Expo|Table registration › Received', 'Thanks. We received your registration and emailed you a copy. Industry Relations will contact you once it’s reviewed.');
        refresh();
      })
      .catch(function (er) {
        X.busy = false;
        showErrors(er);
        drawAll();
        var first = document.querySelector('#expo-reg-form .bad input, #expo-reg-form .bad textarea'); if (first) first.focus();
      });
  });
  /* Send a new pitch (POST), or a changed one again (PATCH); field errors come back in data.fields. */
  function sendPitch() {
    if (PI.busy) return;
    keepPitch();
    var d = PI.draft, id = PI.edit;
    var body = { format: d.format, title: d.title, descr: d.descr, audience: d.audience, length: d.length, needs: d.needs,
      copresenters: d.copresenters.filter(function (c) { return c.name.trim() || c.email.trim(); }) };
    PI.busy = true; PI.err = ''; PI.fields = {}; PI.saved = ''; PI.closed = false; drawAll('pitch');
    rest(id ? 'expo/pitches/' + id : 'expo/pitches', { method: id ? 'PATCH' : 'POST', body: body }).then(function () {
      PI.busy = false; PI.edit = 0; PI.draft = null; PI.list = null; PI.loadErr = '';
      PI.saved = id ? T('Illinois Design Expo|Program Pitch › Resent', 'Thanks. Your updated pitch has been sent for review.') : T('Illinois Design Expo|Program Pitch › Received', 'Thanks. We received your pitch and emailed you a copy. Industry Relations will contact you once it’s reviewed.');
      loadPitches();
      reMe(); // an alum who pitched is signed up now
      drawAll('pitch');
    }).catch(function (er) {
      PI.busy = false;
      var x = er.data || {};
      PI.fields = (x.data && x.data.fields) || {};
      PI.err = er.message || 'Please try again.';
      PI.closed = x.code === 'cic_expo_closed';
      drawAll('pitch');
      var first = document.querySelector('#expo-pitch-form .bad input, #expo-pitch-form .bad textarea, #expo-pitch-form .bad select'); if (first) first.focus();
    });
  }
});
