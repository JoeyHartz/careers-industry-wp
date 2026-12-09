/*! Careers & Industry: Pathways page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, TR = A.TR, esc = A.esc, marquee = A.marquee, pageHead = A.pageHead;

  SECTION('pathways.head', 'Page heading', function () {
    return pageHead('07', T('Pathways|Page label', 'For students, families and employers'), 'Pathways', T('Pathways|Intro', 'Roles and industries that Graphic Design and Industrial Design graduates work in. Entry-level design roles are competitive. Apply widely, and search for every version of the title you want.'));
  });
  SECTION('pathways.ladder', 'How titles grow', function () {
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    return '<div class="wrap" style="padding-top:28px"><p class="eyebrow">' +
      T('Pathways|How titles grow › Eyebrow', 'How job titles change as you advance') +
      '</p><ol class="pw-ladder" aria-label="A typical design career ladder">' +
      ladder.map(function (l, i) { return '<li><span>' + String(i + 1).padStart(2, '0') + '</span>' + esc(l) + '</li>'; }).join('') +
      '</ol>' +
      '<div class="pw-find"><label for="pw-q">' +
      T('Pathways|Search › Label', 'Find a role or industry') +
      '</label><div class="find-field"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="pw-q" type="search" autocomplete="off" placeholder="' +
      A.attr(T('Pathways|Search › Placeholder', 'Try “packaging”, “medical” or “director”')) +
      '"></div><p class="muted small" id="pw-count" aria-live="polite"></p></div></div>';
  });
  /* Career Interests: a student ticks the Pathways and Industries they want to go into (the plugin's
     inc/accounts/career-interests.php). LIST is their list on this page, from the account when the page loads; every
     change is sent on its own through one sender (interests.js); one that fails undoes only itself, and once every
     change is answered the page shows the list as the account now has it (ticks made in another tab included). */
  var I = window.CI_INTERESTS, LIST = null, change = I ? I.sender(A.api) : null;
  function mine() { var m = !A.CI.editor && I && A.ME ? A.ME.careerInterests : null; if (m && !LIST) LIST = { pathways: (m.pathways || []).slice(), industries: (m.industries || []).slice() }; return m; }
  /* The Pathway or Industry a name on this page is: { id, name, majors, url } from the site's list (url is its own
     page's address, '' while it has none), or null. */
  function pickEntry(kind, name, major) {
    var all = (A.SITE.pathwayPick || {})[kind] || [];
    for (var i = 0; i < all.length; i++) if (all[i].name === name && (kind === 'industries' || all[i].majors.indexOf(major) > -1)) return all[i];
    return null;
  }
  /* A name as it is shown: a link to its page when it has one. */
  function pickName(kind, name, major) {
    var x = pickEntry(kind, name, major);
    return x && x.url ? '<a class="pw-name" href="' + A.attr(A.safeUrl(x.url)) + '">' + esc(name) + '</a>' : esc(name);
  }
  /* A student's tick box with the name. With a page, the box stands beside the linked name; with none, the name is part
     of the box's label, so it toggles the box. Either way the box is named for what it ticks. */
  function pickBox(kind, name, major) {
    var x = pickEntry(kind, name, major);
    if (!x) return esc(name);
    var box = '<input type="checkbox" class="pw-tick" data-kind="' + kind + '" data-id="' + x.id + '" aria-label="' + A.attr(name) + '"' + (LIST[kind].indexOf(x.id) > -1 ? ' checked' : '') + '>';
    return x.url ? '<span class="pw-lab"><label class="pw-box">' + box + '</label>' + pickName(kind, name, major) + '</span>' : '<label class="pw-lab">' + box + '<span>' + esc(name) + '</span></label>';
  }
  /* HTML: the T wording is drawn as T gives it (already safe), the count is built here. */
  function pickLine() {
    var p = LIST.pathways.length, n = LIST.industries.length;
    if (!p && !n) return T('Pathways|Interests › Nothing ticked yet', 'Select the roles and industries you’re interested in.');
    return p + (p === 1 ? ' Pathway' : ' Pathways') + ' and ' + n + (n === 1 ? ' Industry' : ' Industries') + ' selected.' + (I.over(LIST) ? ' ' + esc(I.NOTE) : '');
  }
  function pickSync() {
    Array.prototype.forEach.call(document.querySelectorAll('.pw-tick'), function (b) { b.checked = LIST[b.dataset.kind].indexOf(+b.dataset.id) > -1; });
    var el = document.getElementById('pw-pick'); if (el) el.innerHTML = pickLine();
  }
  document.addEventListener('change', function (e) {
    var b = e.target;
    if (!b || !b.classList || !b.classList.contains('pw-tick') || !LIST) return;
    var kind = b.dataset.kind, id = +b.dataset.id, on = b.checked;
    LIST = I.toggle(LIST, kind, id, on); pickSync(); // a Pathway under both programs has two boxes: both follow
    change(kind, id, on).then(function (d) {
      var c = d && d.careerInterests;
      if (c && !change.busy()) { LIST = { pathways: c.pathways.slice(), industries: c.industries.slice() }; pickSync(); }
    }, function (er) { LIST = I.toggle(LIST, kind, id, !on); pickSync(); A.toast('<b>That didn’t save.</b> ' + esc(er.message)); });
  });
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('[data-pw-jump]') : null; if (!a) return;
    var to = document.getElementById(a.getAttribute('data-pw-jump')); if (!to) return;
    e.preventDefault(); to.setAttribute('tabindex', '-1'); to.scrollIntoView({ block: 'start' }); to.focus({ preventScroll: true });
  });

  SECTION('pathways.programs', 'Programs: roles and industries', function () {
    var m = mine(), list = m ? I.order(A.OUTCOMES, m.major) : A.OUTCOMES;
    var count = {}; A.OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = list.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + (m ? pickBox('pathways', g[0], o[5]) : pickName('pathways', g[0], o[5])) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"' + (i ? '' : ' id="pw-industries"') + '><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work in many industries, including:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + (m ? pickBox('industries', x, o[5]) : pickName('industries', x, o[5])) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    // above the programs: a student's count of ticks (or the prompt to start); a signed-out visitor's way in, once accounts
    // are live (in preview, nothing on the public pages invites a sign-in); nothing for anyone else
    var pick = m ? '<p class="pw-pick" id="pw-pick" aria-live="polite">' + pickLine() + '</p>' + (list.length > 1 && list[0][5] === m.major ? '<p class="pw-also"><a class="link" href="#pw-h1" data-pw-jump="pw-h1">' + T('Pathways|Interests › Link to the other program', 'Also see') + ' ' + esc(list[1][0]) + '</a></p>' : '')
      : (!A.ME && !A.CI.editor && A.ACCT.visible ? '<p class="pw-pick"><a class="link" href="' + A.attr(A.signinHref()) + '">' + T('Pathways|Interests › Signed out', 'Sign in to save your interests') + '</a></p>' : '');
    return '<div class="wrap" style="padding-block:8px 24px">' +
      pick +
      progs +
      '<p class="muted pw-empty" id="pw-empty" hidden>' +
      T('Pathways|Search › Nothing found', 'Nothing matches that search. Try a broader word, like “designer”, “brand” or “products”.') +
      '</p></div>';
  });
  SECTION('pathways.strip', 'Partner names strip', function () {
    return (A.PARTNERS.length ? '<div class="wrap" style="padding-top:32px"><p class="eyebrow" style="color:var(--ink)">' + T('Pathways|Partner names strip label', 'Students and alumni have joined') + '</p></div>' + marquee('margin-top:16px', '') : '');
  }, { core: function (b, full) { return full(b).replace(/^<div class="wrap" style="padding-top:32px">[\s\S]*?<\/div>/, ''); } });
  /* Above the buttons, for someone still choosing a school: a heading, a line and the admissions site (an outside link,
     as the Resume guide's template link is drawn; an empty link hides the button). convert-sections.php's
     ci_conv_pathways_admit() draws the same as blocks. */
  SECTION('pathways.buttons', 'Buttons', function () {
    var go = A.safeUrl(TR('Pathways|Considering Illinois design? › Button link', 'https://art.illinois.edu/'));
    return '<section class="wrap pw-admit" aria-labelledby="pw-admit-h"><h2 id="pw-admit-h">' +
      T('Pathways|Considering Illinois design? › Heading', 'Considering Illinois design?') +
      '</h2><p>' +
      T('Pathways|Considering Illinois design? › Text', 'Industrial Design and Graphic Design students at Illinois work on sponsored studio projects, meet employers at the Illinois Design Expo in Chicago, and get career advising from their first year.') +
      '</p>' +
      (go ? '<a class="btn" href="' + A.attr(go) + '" target="_blank" rel="noopener">' + T('Pathways|Considering Illinois design? › Button', 'Visit School of Art &amp; Design admissions') + ' <span aria-hidden="true">↗</span></a>' : '') +
      '</section>' +
      '<div class="wrap" style="padding-block:40px 96px;display:flex;flex-wrap:wrap;gap:10px"><a class="btn hot magnetic" href="#jobs">' +
      T('Pathways|Buttons › Students', 'Browse open roles') +
      ' ' +
      A.ARR +
      '</a><a class="btn magnetic" href="#advising">' +
      T('Pathways|Buttons › Advising', 'Book career advising') +
      ' ' +
      A.ARR +
      '</a><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Recruiting">' +
      T('Pathways|Buttons › Employers', 'Recruit Illinois design students') +
      ' ' +
      A.ARR +
      '</button></div>';
  });
});
