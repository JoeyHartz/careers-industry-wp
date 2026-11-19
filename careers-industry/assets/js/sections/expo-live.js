/*! Careers & Industry: Illinois Design Expo features (date and countdown, Sponsorship Packages, Table Registration, Exhibitors, status, sign-up, Attending students, menu, Representative's table). */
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
  /* Back to this page after signing in, without a Representative's link token (?rep=&t=) in the address it carries. */
  function signinHref() {
    var s = A.ACCT.signin;
    try {
      var u = new URL(location.href);
      if (!u.searchParams.has('t')) return A.signinHref();
      u.searchParams.delete('rep'); u.searchParams.delete('t');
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
    return fetch(CI.rest + path, { method: opts.method || 'GET', headers: h, body: opts.body ? (form ? opts.body : JSON.stringify(opts.body)) : undefined, cache: 'no-store', credentials: 'same-origin' })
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
    if (X.me || X.loading || !A.ME || A.CI.editor || !expo() || !A.CI.rest) return;
    X.loading = true;
    (X.again ? rest('expo/me') : A.expoMe()).then(function (d) { X.me = d; X.failed = false; }).catch(function () { X.failed = true; })
      .then(function () { X.loading = false; drawAll(); });
  }
  /* After a change: the packages' places left (public data) and the person's registration. */
  function refresh() {
    rest('expo').then(function (d) { A.CI.expo = d; }).catch(function () {}).then(function () { X.me = null; X.again = true; loadMe(); drawAll(); });
  }
  /* Fill each feature's box again; a box with nothing left to show hides the heading blocks around it. */
  function drawAll(kept) {
    if (!kept) keepDraft(); // what's typed in the form survives the redraw (unless the caller just changed the draft)
    [['.expo-reg-box', regInner], ['.expo-pk-box', pkgsInner], ['.expo-ex-box', exInner], ['.expo-st-box', statusInner], ['.expo-su-box', signupInner], ['.expo-at-box', attInner], ['.expo-rp-box', repInner]].forEach(function (x) {
      Array.prototype.forEach.call(document.querySelectorAll(x[0]), function (box) {
        var html = x[1]();
        box.innerHTML = html;
        var around = box.closest('[data-ci-core]') && box.closest('.wp-block-group.is-style-section');
        if (around) around.hidden = !html.trim();
        box.hidden = !html.trim();
      });
    });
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
      '<div><b data-u="d">0</b><span>' + T('Illinois Design Expo|Date › Days', 'DAYS') + '</span></div><div><b data-u="h">00</b><span>' + T('Illinois Design Expo|Date › Hours', 'HOURS') + '</span></div>' +
      '<div><b data-u="m">00</b><span>' + T('Illinois Design Expo|Date › Minutes', 'MINUTES') + '</span></div><div><b data-u="s">00</b><span>' + T('Illinois Design Expo|Date › Seconds', 'SECONDS') + '</span></div></div></div>';
  }
  SECTION('expo.when', 'Expo date and countdown', function () {
    return split(T('Illinois Design Expo|Date › Eyebrow', 'When'), T('Illinois Design Expo|Date › Heading', 'Save the <i>date</i>'), whenHtml());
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
    return h ? split(T('Illinois Design Expo|Packages › Eyebrow', 'Packages'), T('Illinois Design Expo|Packages › Heading', 'Sponsorship <i>packages</i>'), '<div class="expo-pk-box">' + h + '</div>') : '';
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
        (locked ? '<p class="small muted expo-pkg-locked">' + T('Illinois Design Expo|Table registration › Package locked', 'To change your package, contact us.') + '</p>' : '') + bad('package_id') + '</fieldset>' +
      invoiceNote(e.packages) +
      '<div class="field' + (X.fields.looking ? ' bad' : '') + '" id="expo-f-looking"><label for="expo-looking">' + T('Illinois Design Expo|Table registration › Looking for', 'We’re looking for *') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Looking for hint', 'Roles, skills or projects. Students read this.') + '</span></label>' +
      '<textarea id="expo-looking" name="looking" rows="4" maxlength="' + MAX_LOOKING + '">' + esc(d.looking) + '</textarea><span class="small muted expo-count" aria-live="polite">' + d.looking.length + '/' + MAX_LOOKING + '</span>' + bad('looking') + '</div>' +
      '<fieldset class="field expo-set' + (X.fields.disciplines ? ' bad' : '') + '" id="expo-f-disciplines"><legend>' + T('Illinois Design Expo|Table registration › Disciplines', 'Disciplines you’re recruiting from') + '</legend>' + disc + bad('disciplines') + '</fieldset>' +
      '<div class="field' + (X.fields.website ? ' bad' : '') + '" id="expo-f-website"><label for="expo-website">' + T('Illinois Design Expo|Table registration › Website', 'Website') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Website hint', 'For example acme.com') + '</span></label><input id="expo-website" name="website" type="url" maxlength="255" autocomplete="url" value="' + esc(d.website) + '">' + bad('website') + '</div>' +
      '<div class="field' + (X.fields.logo ? ' bad' : '') + '" id="expo-f-logo"><label for="expo-logo">' + T('Illinois Design Expo|Table registration › Logo', 'Logo') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Logo hint', 'PNG, JPEG or WebP, 2 MB at most. Kept for next time.') + '</span></label>' +
      (webUrl(logo) ? '<span class="pt-logo expo-logo-now"><img src="' + esc(webUrl(logo)) + '" alt=""></span>' : '') + '<input id="expo-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">' +
      (X.logo ? '<p class="small expo-logo-chosen">' + T('Illinois Design Expo|Table registration › Logo chosen', 'Logo chosen:') + ' <b>' + esc(X.logo.name) + '</b> <button class="link" type="button" data-action="expo-logo-clear">' + T('Illinois Design Expo|Table registration › Logo clear', 'Remove') + '</button></p>' : '') + bad('logo') + '</div>' +
      '<fieldset class="field expo-set' + (X.fields.reps ? ' bad' : '') + '" id="expo-f-reps"><legend>' + T('Illinois Design Expo|Table registration › Representatives', 'Representatives *') + ' <span class="hint">' + T('Illinois Design Expo|Table registration › Representatives hint', 'Who will staff your table, up to 6.') + '</span></legend><ul class="expo-reps">' + reps + '</ul>' +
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
    if (!A.CI.editor && !A.ME && isPast(e)) return ''; // the Expo is over: nothing to sign in for
    if (A.CI.editor || !A.ME) { // signed out: a sign-in button takes the form's place (spec 51)
      return '<div class="expo-reg"><p>' + T('Illinois Design Expo|Table registration › Sign in text', 'Partners: sign in to register your organization’s table.') + '</p>' + signinLink(T('Illinois Design Expo|Table registration › Sign in button', 'Sign in to register')) + '</div>';
    }
    if (!X.me) return X.failed ? '<p class="err" role="alert">' + T('Illinois Design Expo|Table registration › Load failed', 'Your registration couldn’t be loaded. Reload to try again.') + '</p>' : '<p class="muted expo-reg">' + T('Illinois Design Expo|Table registration › Loading', 'Loading…') + '</p>';
    var m = X.me, r = m.reg;
    if (!r && isPast(e)) return ''; // the Expo is over: nothing to register for
    if (m.can === 'not_partner') return '';
    if (m.can === 'signin') return '<div class="expo-reg">' + signinLink(T('Illinois Design Expo|Table registration › Sign in button', 'Sign in to register')) + '</div>';
    if (m.can === 'inactive') return '<div class="expo-reg"><p><b>' + (A.ME.status === 'pending' ? T('Illinois Design Expo|Table registration › Pending account', 'Your account is waiting for approval. Once Industry Relations approves it, you can register a table here.') : T('Illinois Design Expo|Table registration › Inactive account', 'Your account isn’t active. Contact Careers staff if that’s a surprise.')) + '</b></p></div>';
    if (m.can === 'no_org') return '<div class="expo-reg"><p>' + T('Illinois Design Expo|Table registration › No organization', 'Your account isn’t linked to an organization yet. Ask us and we’ll set it up.') + '</p>' + contactLink() + '</div>';
    var org = m.org && m.org.name ? '<p class="small muted expo-org">' + T('Illinois Design Expo|Table registration › For organization', 'For') + ' <b>' + esc(m.org.name) + '</b></p>' : '';
    if (r && !(X.edit && (r.can_edit || canAgain(r)) && !isPast(e))) return '<div class="expo-reg">' + org + summaryHtml(r) + '</div>';
    if (!r && m.can === 'closed') return '<div class="expo-reg"><p><b>' + T('Illinois Design Expo|Table registration › Closed', 'Registration has closed.') + '</b></p>' + '<a class="btn expo-contact" href="' + esc(contactHref()) + '">' + T('Illinois Design Expo|Table registration › Closed contact button', 'Ask about a table') + ' ' + A.ARR + '</a></div>';
    if (!X.draft) X.draft = freshDraft();
    return '<div class="expo-reg">' + org + formHtml() + '</div>';
  }
  function regBox() { loadMe(); return regInner(); }
  SECTION('expo.register', 'Table registration', function () {
    var h = regBox();
    return h ? split(T('Illinois Design Expo|Table registration › Eyebrow', 'Partners'), T('Illinois Design Expo|Table registration › Heading', 'Register a <i>table</i>'), '<div class="expo-reg-box" aria-live="polite">' + h + '</div>') : '';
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
    return h ? split(T('Illinois Design Expo|Exhibitors › Eyebrow', 'Exhibitors'), T('Illinois Design Expo|Exhibitors › Heading', 'Who’s <i>coming</i>'), '<div class="expo-ex-box">' + h + '</div>') : '';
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
      closed: T('Illinois Design Expo|Sign-up › Closed', 'Sign-up has closed. Contact us and we’ll add you.'),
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
    if (isPast(e)) return line(T('Illinois Design Expo|Status › Over', 'This Expo is over'));
    if (A.CI.editor || !A.ME) return line(T('Illinois Design Expo|Status › Signed out', 'Sign in to sign up or register a table')) + acts(signinLink(T('Illinois Design Expo|Status › Sign in button', 'Sign in')));
    if (kind() === 'admin') {
      var adm = X.me && X.me.admin;
      return line(T('Illinois Design Expo|Status › Staff', 'You’re viewing as staff.')) + acts(adm ? '<a class="btn expo-admin" href="' + esc(adm) + '">' + T('Illinois Design Expo|Status › Staff button', 'Manage the Expo') + ' ' + A.ARR + '</a>' : '');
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
    if (m.can === 'no_org') return line(T('Illinois Design Expo|Table registration › No organization', 'Your account isn’t linked to an organization yet. Ask us and we’ll set it up.')) + acts(contactLink());
    return '';
  }
  function statusBox() { loadMe(); return box('expo-st-box', statusInner()); }
  SECTION('expo.status', 'Expo status', function () {
    return split(T('Illinois Design Expo|Status › Eyebrow', 'Your Expo'), T('Illinois Design Expo|Status › Heading', 'Where you <i>stand</i>'), statusBox());
  }, { extra: true, core: function () { return statusBox(); } });

  /* ---------- Expo sign-up: students, faculty and alumni sign up to attend, or cancel ---------- */
  function signupInner() {
    var e = expo();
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
    return split(T('Illinois Design Expo|Sign-up › Eyebrow', 'Come along'), T('Illinois Design Expo|Sign-up › Heading', 'Sign up to <i>attend</i>'), h);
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
    return '<div class="pt-grid expo-at-grid">' + ATT.list.map(function (s) {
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
    return h ? split(T('Illinois Design Expo|Attending students › Eyebrow', 'Students'), T('Illinois Design Expo|Attending students › Heading', 'Who’s <i>attending</i>'), h) : '';
  }, { extra: true, core: function () { return attBox(); } });

  /* ---------- Expo menu: the Expo's pages as chips (CI.expoMenu), the current one marked ---------- */
  function menuHtml() {
    var list = Array.isArray(A.CI.expoMenu) ? A.CI.expoMenu : [];
    if (!list.length) return '';
    return '<nav class="expo-menu" aria-label="' + attr(T('Illinois Design Expo|Menu › Label', 'Illinois Design Expo pages')) + '"><ul>' + list.map(function (i) {
      var u = String(i.url || '');
      if (!/^(https?:\/\/|\/(?!\/))/i.test(u)) return ''; // a full address or a path on this site, never //host
      return '<li><a class="chip" href="' + esc(u) + '"' + (i.current ? ' aria-current="page"' : '') + '>' + esc(i.label) + '</a></li>';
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
      if (off && !window.confirm(T('Illinois Design Expo|Sign-up › Cancel confirm', 'Cancel your sign-up for the Expo? Any portfolio review you booked at the Expo is cancelled too.'))) return;
      X.attBusy = true; X.attErr = ''; X.attNote = ''; drawAll();
      rest('expo/attend', { method: off ? 'DELETE' : 'POST' }).then(function (d) {
        X.attBusy = false;
        X.attNote = off ? (d.review_kept && d.review_kept.when ? T('Illinois Design Expo|Sign-up › Review kept', 'Your sign-up is cancelled, but your portfolio review at') + ' ' + esc(d.review_kept.when) + ' ' + T('Illinois Design Expo|Sign-up › Review kept, end', 'is still booked. Please write to Industry Relations to cancel it.') : T('Illinois Design Expo|Sign-up › Cancelled', 'Your sign-up is cancelled.'))
          : T('Illinois Design Expo|Sign-up › Done', 'You’re signed up. We emailed you the details.');
        X.me = null; X.again = true; loadMe(); drawAll();
      }).catch(function (er) { X.attBusy = false; X.attErr = er.message || 'Please try again.'; drawAll(); });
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
        X.saved = reg ? T('Illinois Design Expo|Table registration › Saved', 'Saved.') : T('Illinois Design Expo|Table registration › Received', 'Thanks: we got your registration and emailed you a copy. We’ll be in touch once staff have looked at it.');
        refresh();
      })
      .catch(function (er) {
        X.busy = false;
        showErrors(er);
        drawAll();
        var first = document.querySelector('#expo-reg-form .bad input, #expo-reg-form .bad textarea'); if (first) first.focus();
      });
  });
});
