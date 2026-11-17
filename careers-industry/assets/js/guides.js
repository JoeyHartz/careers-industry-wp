/*! Careers & Industry theme: the resume and portfolio guides. Loaded before site.js only where a guide is shown. */

/* Called by site.js with what the guides share from it (X); returns what site.js uses from the guides. Variables the
   site changes later (the editor's slot and step count) are read through X so the guides always see the current value. */
window.CI_GUIDES = function (X) {
  'use strict';
  var $ = X.$, $$ = X.$$, RM = X.RM, store = X.store, esc = X.esc, safeUrl = X.safeUrl, ARR = X.ARR, CI = X.CI, QS = X.QS, EDIT = X.EDIT, BLOCKS = X.BLOCKS, on = X.on, raw = X.raw, T = X.T, TR = X.TR, TD = X.TD, S = X.S, blockSteps = X.blockSteps, RGP = X.RGP, kettleG = X.kettleG, pgArt = X.pgArt, pgFit = X.pgFit;
  /* ================= RESUME GUIDE (click-through, built from the resume workshop) ================= */
  // Example resumes per program. Names, numbers and companies are illustrative.
  // {contactEmail}: the public email set in Careers & Industry › Settings › Inquiries, or the Contact page when there's none
  function contactEmail() {
    var e = CI.site && CI.site.email;
    return e && /^[^\s@<>"]+@[^\s@<>"]+$/.test(e) ? '<a class="link" href="mailto:' + esc(e) + '">' + esc(e) + '</a>' : '<a class="link" href="#contact">' + T('Portfolio guide|Contact link when there’s no email', 'Industry Relations') + '</a>';
  }
  function tpl(t, P, F) {
    if (EDIT) return String(t == null ? '' : t); // the editor shows {tokens} and [pdf: …] as written, so they can be edited
    var c = { pdf: F === 'pdf', web: F !== 'pdf', degrees: !!(P && P.edu && P.edu.length > 1), exhibitions: !!(P && P.pubT === 'Exhibitions') };
    return String(t == null ? '' : t).replace(/(.?)\[(pdf|web|degrees|exhibitions):\s?([^\]]*)\]/g, function (m, pre, k, x) {
      if (!c[k]) return pre;
      return pre + (pre && !/[\s>(]/.test(pre) && /^[^\s<.,;:)]/.test(x) ? ' ' : '') + x;
    }).replace(/\{(\w+)\}/g, function (m, k) { return k === 'arrow' ? ARR : k === 'contactEmail' ? contactEmail() : (P && (typeof P[k] === 'string' || typeof P[k] === 'number') ? P[k] : m); });
  }
  function rgP() { return RGP[S.rgProg] || RGP.id; }
  /* The example resume's layout, saved per example on the Resume guide block (Phase 0 editor): section order,
     hidden sections, one or two columns, spacing and type size. With nothing saved it's today's resume. */
  var RS_KEYS = ['header', 'experience', 'projects', 'publications', 'research', 'awards', 'involvement', 'skills', 'education'];
  var RS_NAMES = { header: 'Name and contact', experience: 'Experience', projects: 'Projects', publications: 'Publications or exhibitions', research: 'Research', awards: 'Awards', involvement: 'Involvement', skills: 'Skills', education: 'Education' };
  // the parts of each section a step can pin (data-k codes in rgDoc)
  var RS_PARTS = { header: [['name', 'Name'], ['site', 'Website'], ['phone', 'Phone'], ['email', 'Email'], ['linkedin', 'LinkedIn']],
    experience: [['start', 'Heading'], ['role', 'Job title'], ['company', 'Company'], ['dates', 'Dates'], ['resp', 'Bullets'], ['other', 'Second job']],
    projects: [['pname', 'Project name'], ['sponsor', 'Sponsor'], ['pdate', 'Date'], ['pdesc', 'Description']], publications: [['cite', 'Citation']],
    research: [['rname', 'Name'], ['rlink', 'Link']], awards: [['start', 'Heading'], ['awarder', 'Who gave it'], ['award', 'Award'], ['year', 'Year']],
    involvement: [['start', 'Heading'], ['role', 'Role'], ['org', 'Organization'], ['dates', 'Dates'], ['resp', 'Bullets']], skills: [['start', 'Heading'], ['cats', 'Categories']],
    education: [['start', 'Heading'], ['uni', 'University'], ['degree', 'Degree'], ['grad', 'Graduation date'], ['gpa', 'GPA'], ['courses', 'Courses'], ['cert', 'Certification']] };
  var RS_SP = ['compact', 'standard', 'roomy'], RS_TY = ['small', 'standard', 'large'];
  function rsKey(P) { for (var k in RGP) if (RGP[k] === P) return k; return 'id'; }
  function rsAll() { if (CI.resumeLayout) return CI.resumeLayout; var b = BLOCKS && BLOCKS.filter(function (x) { return x.s === 'resume.guide'; })[0]; return (b && b.l) || {}; }
  function rsLayout(k) {
    var L = rsAll()[k] || {}, known = function (x) { return RS_KEYS.indexOf(x) > 0; }, uniq = function (a) { return a.filter(function (x, i) { return a.indexOf(x) === i; }); };
    var order = uniq((Array.isArray(L.order) ? L.order : []).filter(known));
    RS_KEYS.slice(1).forEach(function (x) { if (order.indexOf(x) < 0) order.push(x); });
    return { order: ['header'].concat(order), hidden: uniq((Array.isArray(L.hidden) ? L.hidden : []).filter(known)), side: uniq((Array.isArray(L.side) ? L.side : []).filter(known)),
      cols: L.cols === 2 ? 2 : 1, spacing: RS_SP.indexOf(L.spacing) > -1 ? L.spacing : 'standard', scale: RS_TY.indexOf(L.scale) > -1 ? L.scale : 'standard' };
  }
  function rsClass(L) { return 'rl rl-sp-' + L.spacing + ' rl-ty-' + L.scale + (L.cols === 2 && L.side.some(function (k) { return L.hidden.indexOf(k) < 0; }) ? ' rl-c2' : ''); }
  /* Callouts (pins) on the example. A pin points at a tagged part ("role"), a point in a section ("@experience:40:62",
     percent of the section's width and height) or a phrase in it ("~experience:Fathom Product Studio"). Returns, per pin,
     the elements it marks. Drawn the same way on the live site and in the editor. */
  function rgPinClear(page) {
    $$('.pin', page).forEach(function (p) { p.remove(); });
    $$('.rd-tx', page).forEach(function (w) { var p = w.parentNode; while (w.firstChild) p.insertBefore(w.firstChild, w); p.removeChild(w); p.normalize(); });
    $$('[data-ai]', page).forEach(function (el) { el.removeAttribute('data-ai'); });
    $$('.mk, .hl', page).forEach(function (el) { el.classList.remove('mk', 'hl'); });
  }
  function rgFind(sec, words) {
    var d = sec.ownerDocument, tw = d.createTreeWalker(sec, 4), n;
    while ((n = tw.nextNode())) {
      if (n.parentNode.closest('.pin')) continue;
      var i = n.nodeValue.indexOf(words); if (i < 0) continue;
      var mid = n.splitText(i); mid.splitText(words.length);
      var w = d.createElement('span'); w.className = 'rd-tx'; mid.parentNode.insertBefore(w, mid); w.appendChild(mid); return w;
    }
    // words that cross tags (bold into plain): the smallest element holding them all
    var best = null;
    $$('*', sec).forEach(function (el) { if (!el.closest('.pin') && el.textContent.indexOf(words) > -1) best = el; });
    return best;
  }
  function rgPins(page, ann, anim) {
    var d = page.ownerDocument, out = [];
    (Array.isArray(ann) ? ann : []).forEach(function (a, k) {
      var code = String((a && a[0]) || ''), els = [], m, sec;
      var pin = function (host, extra) { var p = d.createElement('span'); p.className = 'pin' + (extra || ''); p.setAttribute('data-ai', k); p.setAttribute('contenteditable', 'false'); if (anim) p.style.animationDelay = (250 + k * 70) + 'ms'; p.textContent = k + 1; host.insertBefore(p, extra ? null : host.firstChild); return p; };
      var mark = function (el) { el.classList.add('mk'); el.setAttribute('data-ai', ((el.getAttribute('data-ai') || '') + ' ' + k).trim()); els.push(el); pin(el); };
      if ((m = /^@([a-z]+):(-?[\d.]+):(-?[\d.]+)$/.exec(code))) {
        sec = page.querySelector('.rd-sec.on[data-sec="' + m[1] + '"]');
        if (sec) { var p = pin(sec, ' rd-fp'); p.style.left = Math.max(0, Math.min(100, +m[2])) + '%'; p.style.top = Math.max(0, Math.min(100, +m[3])) + '%'; els.push(p); }
      } else if ((m = /^~([a-z]+):([\s\S]+)$/.exec(code))) {
        sec = page.querySelector('.rd-sec.on[data-sec="' + m[1] + '"]');
        var w = sec && rgFind(sec, m[2]); if (w) mark(w);
      } else if (/^[a-z0-9_-]+$/i.test(code)) $$('.rd-sec.on [data-k="' + code + '"]', page).forEach(mark);
      out.push(els);
    });
    return out;
  }
  /* Saved examples from before 1.11.3 had one project, two jobs and so on; every section is a list now. */
  function rgDoc(P) {
    var it = function (list, n, html) { return '<div class="rd-it" data-it="' + list + '.' + n + '">' + html + '</div>'; };
    var bl = function (arr, k, list, n, firstId) { return '<ul' + (k ? ' data-k="' + k + '"' : '') + '>' + (arr || []).map(function (t, m) { var d = ' data-b="' + list + '.' + n + '.' + m + '"'; return m === 0 && firstId ? '<li id="rd-b1"' + d + '><span class="b1t">' + t + '</span></li>' : '<li' + d + '>' + t + '</li>'; }).join('') + '</ul>'; };
    var mt = function (n) { return n ? ' style="margin-top:6px"' : ''; }, k0 = function (n, k) { return n ? '' : ' data-k="' + k + '"'; };
    var parts = {};
    parts.header = '<header class="rd-sec" data-sec="header"><div class="rd-name" data-k="name">' + T('Resume guide|Example resume › Name', 'Your Name') + '</div><div class="rd-contact"><b data-k="site">' + T('Resume guide|Example resume › Website', 'yourname.com') + '</b> | <span data-k="phone">' + T('Resume guide|Example resume › Phone', '(123) 456-7890') + '</span> | <span data-k="email">' + T('Resume guide|Example resume › Email', 'yourname@illinois.edu') + '</span> | <span data-k="linkedin">' + T('Resume guide|Example resume › LinkedIn', 'linkedin.com/in/your-name/') + '</span></div></header>';
    parts.experience = '<section class="rd-sec" data-sec="experience"><h4 data-k="start">' + T('Resume guide|Example resume › Experience heading', 'Experience') + '</h4>' + P.jobs.map(function (j, n) {
      return it('jobs', n, '<p class="rd-h"' + mt(n) + '><b' + (n === 0 ? ' data-k="role"' : n === 1 ? ' data-k="other"' : '') + '>' + j.role + '</b> <span' + k0(n, 'company') + '>' + j.co + '</span></p><p class="rd-d"' + k0(n, 'dates') + '>' + j.dates + '</p>' + bl(j.b, n ? '' : 'resp', 'jobs', n, !n));
    }).join('') + '</section>';
    parts.projects = '<section class="rd-sec" data-sec="projects"><h4>' + T('Resume guide|Example resume › Projects heading', 'Projects') + '</h4>' + P.projs.map(function (j, n) {
      return it('projs', n, '<p class="rd-h"' + mt(n) + '><b' + k0(n, 'pname') + '>' + j.name + '</b> <span' + k0(n, 'sponsor') + '>' + j.sponsor + '</span></p><p class="rd-d"' + k0(n, 'pdate') + '>' + j.date + '</p>' + bl(j.b, n ? '' : 'pdesc', 'projs', n));
    }).join('') + '</section>';
    parts.publications = '<section class="rd-sec" data-sec="publications"><h4>' + P.pubT + '</h4>' + P.pubs.map(function (x, n) { return it('pubs', n, '<p class="rd-p"' + k0(n, 'cite') + '>' + x + '</p>'); }).join('') + '</section>';
    parts.research = '<section class="rd-sec" data-sec="research"><h4>' + T('Resume guide|Example resume › Research heading', 'Research') + '</h4>' + P.ress.map(function (j, n) {
      return it('ress', n, '<p class="rd-h"' + mt(n) + '><b' + k0(n, 'rname') + '>' + j.name + '</b> <span' + k0(n, 'rlink') + '>' + j.link + '</span> <i>' + j.year + '</i></p>' + bl(j.b, '', 'ress', n));
    }).join('') + '</section>';
    parts.awards = '<section class="rd-sec" data-sec="awards"><h4 data-k="start">' + T('Resume guide|Example resume › Awards heading', 'Awards') + '</h4>' + P.awards.map(function (a, n) { return it('awards', n, '<p class="rd-h"><b' + k0(n, 'awarder') + '>' + a[0] + '</b> <span' + k0(n, 'award') + '>' + a[1] + '</span> <i' + k0(n, 'year') + '>' + a[2] + '</i></p>'); }).join('') + '</section>';
    parts.involvement = '<section class="rd-sec" data-sec="involvement"><h4 data-k="start">' + T('Resume guide|Example resume › Involvement heading', 'Involvement') + '</h4>' + P.invs.map(function (j, n) {
      return it('invs', n, '<p class="rd-h"' + mt(n) + '><b' + k0(n, 'role') + '>' + j.role + '</b> <span' + k0(n, 'org') + '>' + j.org + '</span></p><p class="rd-d"' + k0(n, 'dates') + '>' + j.dates + '</p>' + bl(j.b, n ? '' : 'resp', 'invs', n));
    }).join('') + '</section>';
    parts.skills = '<section class="rd-sec" data-sec="skills"><h4 data-k="start">' + T('Resume guide|Example resume › Skills heading', 'Skills') + '</h4><div data-k="cats">' + P.skills.map(function (k, n) { return it('skills', n, '<p class="rd-s"><b>' + k[0] + '</b> — ' + k[1] + '</p>'); }).join('') + '</div></section>';
    parts.education = '<section class="rd-sec" data-sec="education"><h4 data-k="start">' + T('Resume guide|Example resume › Education heading', 'Education') + '</h4>' + P.edu.map(function (e, n) {
      return it('edu', n, '<p class="rd-h"' + mt(n) + '><b' + k0(n, 'uni') + '>' + e.uni + '</b> — <i' + k0(n, 'degree') + '>' + e.deg + '</i></p><p class="rd-d"' + k0(n, 'grad') + '>' + e.dates + '</p>' +
        (e.gpa ? '<p class="rd-g" data-k="gpa">' + e.gpa + '</p>' : '') + (e.courses ? '<p class="rd-p" data-k="courses">' + e.courses + '</p>' : ''));
    }).join('') + (P.cert ? '<p class="rd-p" data-k="cert">' + P.cert + '</p>' : '') + '</section>';
    var L = rsLayout(rsKey(P)), main = '', side = '';
    L.order.forEach(function (k) { if (k === 'header' || L.hidden.indexOf(k) > -1) return; if (L.cols === 2 && L.side.indexOf(k) > -1) side += parts[k]; else main += parts[k]; });
    return '<div class="' + rsClass(L) + '">' + parts.header + (side ? '<div class="rl-cols"><div class="rl-main">' + main + '</div><div class="rl-side">' + side + '</div></div>' : main) + '</div>';
  }

  var RG = TD('Resume guide|Steps', [
    { n: 'Start', h: 'Crafting an <i>effective</i> resume', secs: [], lead: 'A clear and concise story about you and your experiences.', body: ['<p>A design resume works alongside your portfolio. Its job is to get someone to open it.</p>', '<p>Keep the layout clean and single-column, so applicant tracking systems and busy reviewers can read it. Show your craft through typography and spacing, not graphics.</p>', '<p class="muted">Pick your program above. The example and the tips change to match.</p>'] },
    { n: 'Introduce yourself', h: 'Introducing <i>yourself</i>', secs: ['header'], body: ['<p>Introduce yourself and your basic contact information: portfolio, phone number, email, LinkedIn.</p>', '<p>Your portfolio is the most important link on the page. Put it first or set it apart. Behance, Cargo or Squarespace all work; make sure it opens and isn’t password-protected, or include the password.</p>', '<p>Use a professional email, like your illinois.edu address. Don’t include personal sensitive information (address, age, gender, race, ethnicity, photo) or a personal statement.</p>'], ann: [['site', 'Portfolio link'], ['name', 'First & last name'], ['phone', 'Phone number'], ['email', 'Professional email'], ['linkedin', 'LinkedIn']] },
    { n: 'Education', h: 'Education &amp; <i>certifications</i>', secs: ['education'], body: ['<p>Use a clear, hierarchical layout that gives clear distinction to key information: the university, degree, and graduation date.[degrees: List your current degree first, then earlier ones.]</p>', '<p>Only include your GPA if it is 3.5 or higher. Tailor your relevant courses to the job, for example {courseTip}.</p>', '<p>Add certifications you’ve earned, like {certTip}, plus minors and study abroad.</p>'], ann: [['start', 'Section start'], ['uni', 'University'], ['degree', 'Degree'], ['grad', 'Graduation date'], ['gpa', 'GPA & minor'], ['courses', 'Relevant courses'], ['cert', 'Certification']] },
    { n: 'Experience', h: 'Professional <i>experience</i>', secs: ['experience'], body: ['<p>Give clear distinction to your role, company name, dates, and responsibilities. Always <b>tailor your experiences</b> to the role you’re applying for.</p>', '<p>Start bullets with verbs designers use: {verbs}.</p>', '<p>Non-design jobs count: frame them around insight into people, deadlines and teamwork. List freelance work as “{freelance}”, naming clients in the bullets.</p>'], ann: [['start', 'Section start'], ['role', 'Your role'], ['company', 'Company name'], ['dates', 'Dates'], ['resp', 'Responsibilities'], ['other', 'Non-design or freelance work']] },
    { n: 'Quantify impact', h: 'Show your <i>impact</i>', secs: ['experience'], focus: 'b1', obb: true, body: ['<p class="rg-lead2">A strong bullet says what you did, what changed because of it, and how you did it.</p>', '<dl class="xyz"><div><dt><span class="xk kx">X</span>What you did</dt><dd>Lead with a strong verb: designed, led, prototyped, launched.</dd></div><div><dt><span class="xk ky">Y</span>The result</dt><dd>A number or outcome: percent saved, people tested, concepts produced. No sales figures? Count interviews, prototypes or rounds of testing.</dd></div><div><dt><span class="xk kz">Z</span>How you did it</dt><dd>Name your process and tools: research, sketching, CAD, prototyping, testing.</dd></div></dl>'] },
    { n: 'Projects & research', h: 'Projects &amp; <i>research</i>', secs: ['projects', 'publications', 'research'], body: ['<p>Studio work is often your strongest material. If you have more projects than jobs, put Projects above Experience.</p>', '<p>Give the name, date and your role. Name the sponsor if there was one, and link to the case study in your portfolio.</p>', '<p>Research can mean user research, design research or an independent study, not only published papers.[exhibitions: Graphic designers can swap Publications for Exhibitions.]</p>', '<button type="button" class="link see-all" data-action="rg-pf">See the {label} portfolio guide {arrow}</button>'], ann: [['pname', 'Project name'], ['sponsor', 'Sponsor or course'], ['pdate', 'Date'], ['pdesc', 'Role, result & case study link'], ['cite', 'Citation or exhibition'], ['rname', 'Research title']] },
    { n: 'Awards', h: '<i>Awards</i>', secs: ['awards'], body: ['<p>Awards, whether design or collegiate-level academic, distinguish you and showcase accomplishments. For {label}, think {awardsTip}.</p>', '<p>Shortlisted, finalist and “selected for” all count. Don’t include awards from before college to fill space. Less can be more.</p>'], ann: [['start', 'Section start'], ['awarder', 'Awarder'], ['award', 'Award or level'], ['year', 'Year received']] },
    { n: 'Skills', h: '<i>Skills</i>', secs: ['skills'], body: ['<p>Your skills are the keywords that make the applicant tracking system (ATS) happy, and show at a glance what you can do. Group them by category, with both hard and soft skills: {skillsTip}.</p>', '<p>Use the exact tool names from the job posting, like “Adobe Illustrator,” not “Adobe.”</p>', '<p><b>Never rank or assess your skills.</b> Skill bars and star ratings are common on designer resumes, take up space, and tell the reader nothing.</p>'], ann: [['start', 'Section start'], ['cats', 'Skills organized by category']] },
    { n: 'Leadership & volunteer', h: 'Leadership &amp; <i>volunteer</i>', secs: ['involvement'], body: ['<p>Leadership and volunteering show you care about more than yourself, and that you’ve sought out opportunities to broaden your knowledge and transferable skills.</p>', '<p>For {label} students, that might be {invTip}.</p>'], ann: [['start', 'Section start'], ['role', 'Role'], ['org', 'Organization'], ['dates', 'Dates'], ['resp', 'Responsibilities and knowledge gained']] },
    { n: 'Get feedback', h: 'Get a <i>second look</i>', secs: ['all'], done: true, body: ['<p>Before you send it:</p>', '<ul class="rg-check"><li>Save it as a PDF named <b>Firstname-Lastname-Resume.pdf</b></li><li>Keep it to one page</li><li>Tailor a version to each posting</li></ul>', '<p>Want help? Bring it to a Portfolio Review Night, or email {contactEmail} to set up a meeting.</p>'] }
  ], {_: {hide: ['secs', 'focus', 'obb', 'done'], n: 'Step name', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight (code)', 'Label']}});  var RG_ORDER = ['header', 'education', 'experience', 'projects', 'publications', 'research', 'awards', 'skills', 'involvement'];
  var RG_B = blockSteps('resume.guide'); if (RG_B) RG = RG_B;
  function exHtml(k) { return rgP().ex[k][1].map(function (p) { return p[0] ? '<span class="seg s' + p[0] + '">' + esc(p[1]) + '</span>' : esc(p[1]); }).join(''); }

  function rgStepHtml(s, i, P) {
    var html = '<p class="eyebrow">' + (i ? T('Resume guide|Step counter', 'Step') + ' ' + i + T('Resume guide|Step counter, “of”', ' of ') + ((X.STEP_TOTAL || RG.length) - 1) : T('Resume guide|First step eyebrow', 'Resume guide')) + '</p><h3 class="rg-h" id="rg-h' + i + '">' + s.h + '</h3>' + (s.lead ? '<p class="rg-lead">' + s.lead + '</p>' : '') + s.body.map(function (t) { return tpl(t, P); }).join('');
    if (s.ann) html += '<ol class="rg-ann" aria-label="Parts of this section">' + s.ann.map(function (a, k) { return '<li><button type="button" data-ai="' + k + '" data-step="' + i + '"><span class="pin">' + (k + 1) + '</span>' + esc(tpl(a[1], P)) + '</button></li>'; }).join('') + '</ol>';
    if (s.obb) html += '<div class="obb" role="group" aria-label="Example bullet strength">' + P.ex.map(function (e, k) { return '<button type="button" class="chip" data-action="rg-ex" data-k="' + k + '" aria-pressed="' + (S.rgEx === k) + '">' + e[0] + '</button>'; }).join('') + '</div><p class="obb-note" id="obb-note" aria-live="polite"><b>' + P.ex[S.rgEx][0] + ':</b> ' + esc(P.ex[S.rgEx][2]) + '</p>' +
      '<p class="muted small">' + T('Resume guide|Quantify impact › Source note', 'Based on Google’s “X by Y by Z” resume formula.') + '</p>';
    if (s.done) html += '<div class="rg-done">' + (P.pdf && safeUrl(TR('Resume guide|Last step › Template link (a PDF’s address, e.g. from the Media Library; empty hides the button)', '')) ? '<a class="btn" href="' + esc(safeUrl(TR('Resume guide|Last step › Template link (a PDF’s address, e.g. from the Media Library; empty hides the button)', ''))) + '" target="_blank" rel="noopener">' + T('Resume guide|Last step › Template button', 'Industrial Design template (PDF)') + ' <span aria-hidden="true">↗</span></a>' : '') + '<a class="btn hot magnetic" href="#reviews">' + T('Resume guide|Last step › Button 1', 'Portfolio reviews') + ' ' + ARR + '</a><a class="btn" href="#advising">' + T('Resume guide|Last step › Button 2', 'Book career advising') + ' ' + ARR + '</a><a class="btn" href="#jobs">' + T('Resume guide|Last step › Button 3', 'Browse open roles') + ' ' + ARR + '</a></div>';
    return html;
  }
  function rgSection() {
    if (X.GUIDE_SLOT) return '<div class="ci-slot"></div>';
    var P = rgP();
    return '<div class="rg" id="rg">' +
      '<div class="rg-top" id="rg-top"><div class="rg-count"><span class="eyebrow" id="rg-count" aria-live="polite"></span><div class="rg-bar" aria-hidden="true"><span id="rg-bar"></span></div>' +
      '<div class="rg-prog" role="group" aria-label="Example for program">' + Object.keys(RGP).map(function (k) { return '<button type="button" data-action="rg-prog" data-p="' + k + '" aria-pressed="' + ((S.rgProg || 'id') === k) + '" title="' + RGP[k].label + '"><span class="pl-l">' + RGP[k].label + '</span><span class="pl-s">' + RGP[k].short + '</span></button>'; }).join('') + '</div></div>' +
      '<ol class="rg-steps" id="rg-steps" aria-label="Jump to a step">' + RG.map(function (s, i) { return '<li><button type="button" data-action="rg-go" data-i="' + i + '"><span class="rg-num">' + String(i).padStart(2, '0') + '</span><span class="rg-lbl">' + esc(s.n) + '</span></button></li>'; }).join('') + '</ol></div>' +
      '<div class="rg-body"><div class="rg-flow" id="rg-flow">' + RG.map(function (s, i) { return '<section class="rg-step" id="rg-s' + i + '" data-i="' + i + '" aria-labelledby="rg-h' + i + '">' + rgStepHtml(s, i, P) + '</section>'; }).join('') + '</div>' +
      '<div class="rg-stage" id="rg-stage" aria-hidden="true"><div class="rd-page" id="rd-page">' + rgDoc(P) + '</div></div></div>' +
      '</div>';
  }

  var rgPrev = null, rgRO = null, rgTick = false;
  function rgVisited(i) {
    var seen = {};
    for (var k = 0; k <= i; k++) RG[k].secs.forEach(function (x) { if (x === 'all') RG_ORDER.forEach(function (y) { seen[y] = 1; }); else seen[x] = 1; });
    return seen;
  }
  // which step is being read: the last one whose top has passed a line a third of the way down the reading area
  function rgActive() {
    var steps = $$('#rg .rg-step'); if (!steps.length) return 0;
    var top = $('#rg-top').getBoundingClientRect().bottom, st = $('#rg-stage').getBoundingClientRect();
    if (st.top < top + 4 && st.bottom < innerHeight * .7 && getComputedStyle($('#rg-stage')).order === '-1') top = Math.max(top, st.bottom);
    var line = top + (innerHeight - top) * .35, i = 0;
    steps.forEach(function (el, k) { if (el.getBoundingClientRect().top < line) i = k; });
    return i;
  }
  function renderRG() {
    var root = $('#rg'); if (!root) return;
    rgPrev = null;
    var t = $('#rg-top'); if (t) root.style.setProperty('--rgtop', t.offsetHeight + 'px');
    if (!rgRO && window.ResizeObserver) {
      rgRO = new ResizeObserver(function () { var r = $('#rg'), tp = $('#rg-top'); if (r && tp) r.style.setProperty('--rgtop', tp.offsetHeight + 'px'); rgCamera(true); });
      rgRO.observe($('#rg-stage')); rgRO.observe($('#rg-top'));
    }
    rgApply(rgActive(), true);
  }
  function rgApply(i, force) {
    if (!$('#rg')) return;
    i = Math.max(0, Math.min(RG.length - 1, i));
    if (i === rgPrev && !force) return;
    S.rg = i;
    var P = rgP(), s = RG[i];
    $('#rg-count').textContent = i === 0 ? 'Start · ' + (RG.length - 1) + ' steps' : 'Step ' + i + ' of ' + ((X.STEP_TOTAL || RG.length) - 1);
    $('#rg-bar').style.transform = 'scaleX(' + (i / (RG.length - 1)) + ')';
    $$('#rg .rg-prog button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.p === (S.rgProg || 'id'))); });
    $$('#rg-steps button').forEach(function (b) { var k = +b.dataset.i; if (k === i) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); b.classList.toggle('seen', k < i); });
    $$('#rg .rg-step').forEach(function (el) { el.classList.toggle('is-on', +el.dataset.i === i); });
    var cur = $('#rg-steps [aria-current]'), bar = $('#rg-steps');
    if (cur) { var want = cur.offsetLeft - bar.clientWidth / 2 + cur.offsetWidth / 2; bar.scrollTo({ left: Math.max(0, want), behavior: RM ? 'auto' : 'smooth' }); }

    var page = $('#rd-page'), here = function (x) { return !!page.querySelector('.rd-sec[data-sec="' + x + '"]'); };
    // a step whose sections are all hidden in this example shows the whole resume instead
    var all = s.secs[0] === 'all' || (s.secs.length > 0 && !s.secs.some(here)), seen = rgVisited(i);
    page.classList.toggle('overview', i === 0 || all);
    $$('#rd-page .rd-sec').forEach(function (sec) {
      var id = sec.dataset.sec, on = !all && s.secs.indexOf(id) > -1, wasTodo = sec.classList.contains('todo');
      sec.classList.toggle('todo', !seen[id]);
      sec.classList.toggle('on', on);
      if (on && wasTodo) { sec.classList.remove('write'); void sec.offsetWidth; sec.classList.add('write'); }
    });
    rgPinClear(page);
    $$('#rd-page .focus').forEach(function (el) { el.classList.remove('focus'); });
    rgPins(page, s.ann, true);
    if (s.focus && $('#rd-b1')) $('#rd-b1').classList.add('focus');
    rgBullet();
    rgPrev = i;
    requestAnimationFrame(rgCamera);
  }
  on(window, 'scroll', function () {
    if (rgTick || !$('#rg')) return; rgTick = true;
    requestAnimationFrame(function () { rgTick = false; if ($('#rg')) rgApply(rgActive()); });
  }, { passive: true });
  on(window, 'resize', function () { if ($('#rg')) rgApply(rgActive()); });
  function rgSetProg(k) {
    if (!RGP[k] || k === S.rgProg) return;
    S.rgProg = k; store.set('ci-rg-prog', k);
    var page = $('#rd-page'); if (!page) return;
    page.classList.add('reprog');
    var P = rgP();
    $$('#rg .rg-step').forEach(function (el) { var i = +el.dataset.i; el.innerHTML = rgStepHtml(RG[i], i, P); });
    setTimeout(function () {
      page.innerHTML = rgDoc(rgP());
      var seen = rgVisited(S.rg || 0);
      $$('#rd-page .rd-sec').forEach(function (sec) { sec.classList.toggle('todo', !seen[sec.dataset.sec]); });
      rgApply(rgActive(), true);
      requestAnimationFrame(function () { page.classList.remove('reprog'); });
    }, RM ? 0 : 220);
  }
  // the camera: fit the whole page, or glide in on the section being written
  function rgCamera(instant) {
    var stage = $('#rg-stage'), page = $('#rd-page'); if (!stage || !page) return;
    if (rgRO && !document.body.contains(stage)) { rgRO.disconnect(); rgRO = null; return; }
    var W = stage.clientWidth, H = stage.clientHeight, pw = page.offsetWidth, ph = page.offsetHeight;
    var fit = Math.min(W / pw, H / ph) * 0.92, scale = fit, cx = pw / 2, cy = ph / 2, padX = 34;
    var on = $$('#rd-page .rd-sec.on');
    if (on.length && !page.classList.contains('overview')) {
      var top = Infinity, bottom = -Infinity, lft = Infinity, rgt = -Infinity;
      on.forEach(function (el) { top = Math.min(top, el.offsetTop); bottom = Math.max(bottom, el.offsetTop + el.offsetHeight); lft = Math.min(lft, el.offsetLeft); rgt = Math.max(rgt, el.offsetLeft + el.offsetWidth); });
      var hh = bottom - top + 48, cols = !!page.querySelector('.rl-c2 .rl-cols') && rgt - lft < pw * 0.75; // inside one column of a two-column resume
      scale = Math.max(fit, Math.min(W * 0.97 / (cols ? rgt - lft + 48 : pw - 2 * padX), H * 0.84 / hh, 1.45));
      cy = top + (bottom - top) / 2;
      if (cols) { var halfW = W / 2 / scale; cx = Math.max(halfW - 20 / scale, Math.min(pw - halfW + 20 / scale, (lft + rgt) / 2)); if (pw * scale <= W) cx = pw / 2; }
      var halfH = H / 2 / scale; cy = Math.max(halfH - 20 / scale, Math.min(ph - halfH + 20 / scale, cy));
      if (ph * scale <= H) cy = ph / 2;
    }
    var tx = W / 2 - cx * scale, ty = H / 2 - cy * scale;
    page.style.transition = instant === true || RM ? 'opacity .22s ease, filter .22s ease' : '';
    page.style.transform = 'translate(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px) scale(' + scale.toFixed(4) + ')';
  }
  function rgBullet() {
    var P = rgP(), s = RG[S.rg || 0], el = $('#rd-b1 .b1t'); if (!el) return;
    var t = (P.jobs[0] && P.jobs[0].b[0]) || '', h = null;
    if (s.obb) { t = P.ex[S.rgEx][1].map(function (p) { return p[1]; }).join(''); h = exHtml(S.rgEx); }
    if (el.textContent === t) return;
    el.classList.remove('swap'); void el.offsetWidth; if (h) el.innerHTML = h; else el.innerHTML = t; el.classList.add('swap');
  }
  function rgGo(i) {
    var el = $('#rg-s' + Math.max(0, Math.min(RG.length - 1, i))); if (!el) return;
    var top = $('#rg-top').offsetHeight + $('.hdr').getBoundingClientRect().bottom, st = $('#rg-stage');
    if (getComputedStyle(st).order === '-1') top += st.offsetHeight;
    var y = el.getBoundingClientRect().top + scrollY - top + 1;
    if (i === 0) y = $('#rg').getBoundingClientRect().top + scrollY - $('.hdr').getBoundingClientRect().bottom - 16;
    scrollTo({ top: Math.max(0, y), behavior: RM ? 'auto' : 'smooth' });
  }
  function copyText(t) {
    function fb() { var a = document.createElement('textarea'); a.value = t; a.setAttribute('readonly', ''); a.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); } catch (e) {} a.remove(); }
    try { if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t).catch(fb); } catch (e) {}
    fb(); return Promise.resolve();
  }
  on(document, 'mouseover', function (e) { annHl(e.target.closest('.rg-ann button')); });
  on(document, 'focusin', function (e) { annHl(e.target.closest('.rg-ann button')); });
  function annHl(b) {
    $$('.rd-page .hl').forEach(function (el) { el.classList.remove('hl'); });
    if (!b) return;
    var g = b.closest('.rg'), pg = g && g.id === 'pg';
    if (!pg && b.dataset.ai != null) { if (+b.dataset.step === S.rg) $$('#rd-page .rd-sec.on [data-ai~="' + b.dataset.ai + '"]').forEach(function (el) { el.classList.add('hl'); }); return; }
    if (+b.dataset.step === (pg ? S.pg : S.rg)) $$((pg ? '#pd-page' : '#rd-page') + ' .rd-sec.on [data-k="' + b.dataset.ann + '"]').forEach(function (el) { el.classList.add('hl'); });
  }

  /* ================= PORTFOLIO GUIDE (scrolling, same pattern as the resume guide) ================= */
  // Example portfolios per program. The case study continues each resume example; names and numbers are illustrative.
  // stages: one step + one case-study page each: [key, step name, heading, tips[], page{label, text, list, quote, frames, note}, ann]
  var PGP = {
    id: TD('Portfolio guide|Product Design example', {
      intro: 'Industrial designer focused on everyday products, from first sketch to production.',
      tiles: [['Dash, a modular desk caddy', 'Design, manufacturing &amp; sales · 2025', 'render'], ['Citrus juicer teardown', 'Reverse engineering &amp; CMF · 2024', 'cad'], ['Coffee grinder brand extension', 'Brand research · 2025', 'shapes'], ['Walker for aging in place', 'Ergonomics studio · 2025', 'model'], ['Sketchbook', 'Drawing · ongoing', 'refined']],
      hero: 'dark', title: 'Dash', tag: 'Your desk, back.', tools: ['Sketching', 'Foam models', 'SolidWorks', 'KeyShot', 'Thermoforming', 'CNC'],
      edu: 'BFA Industrial Design, University of Illinois Urbana-Champaign, 2026', exp: 'Industrial Design Intern, Fathom Product Studio · Shop Assistant, Wood & Metal Shop', skl: 'Sketching, model making, SolidWorks, KeyShot, CMF, thermoforming, CNC',
      sum: 'A modular desk caddy for small dorm desks, designed, manufactured and sold by a four-person studio team in one semester.',
      meta: [['Role', 'Designer, manufacturing lead'], ['Timeline', '15 weeks, spring 2025'], ['Course', 'Design for manufacturing studio'], ['Team', '4 designers']],
      stages: [
        ['opp', 'Problem & opportunity', 'Frame the <i>opportunity</i>',
          ['Say who the product is for and what’s wrong today, then turn it into an opportunity: what could be better, and for whom.', 'Include the brief and constraints you designed within: price point, materials, manufacturing, and the sponsor’s goals if there was one.', 'An opening image of the problem, full page with a short statement on top, sets up the story.'],
          { label: 'Problem & opportunity', blocks: [{ t: 'bleed', art: 'clutter', text: 'Dorm desks are small, and everything lands on them: laptop, chargers, keys, pens and snacks.', list: ['Opportunity: keep the essentials in reach and free up desk space', 'Brief: design, manufacture and sell 40 units in 15 weeks', 'Under $30 retail, made in the school shop'] }] },
          [['frames', 'An image of the problem'], ['text', 'The problem, in a sentence'], ['list', 'Opportunity, brief and constraints']]],
        ['research', 'Research', 'Show your <i>research</i>',
          ['Show how you learned about the people and the product: observation, interviews, surveys and benchmarking existing products.', 'Lead with your key finding in large type, then the photos and comparisons behind it.'],
          { label: 'Research', blocks: [{ t: 'stat', num: '23 of 30', pct: 77, text: 'students said their desk is too small for what they keep on it', src: 'Survey and desk photos from 30 students in 4 residence halls', quote: '“My charger lives on the floor because there’s nowhere else for it.”' }, { t: 'gal', eq: true, items: [['clutter', 'Desk photos from 30 students'], ['bench', 'Benchmarking 10 organizers'], ['context', 'Observing desks in use']] }] },
          [['stat2', 'The key finding, big'], ['quote', 'An insight, in their words'], ['frames', 'Observation and benchmarking']]],
        ['ideate', 'Ideation & sketching', 'Show the <i>range</i> of ideas',
          ['Digitize your sketches and lay them out across the page to show progression. Small, rough thumbnails flow into larger, more finished sketches of the idea you chose.', 'Use size and placement to show what matters: the refined sketch is the biggest thing on the page, and it leads into your first prototypes.', 'Your sketching is part of what reviewers are evaluating, so include your best drawings, not only quick ones.'],
          { label: 'Ideation', blocks: [{ t: 'prog', rough: 'rough', mid: 'sketch2', fin: 'refined', caps: ['80 thumbnails', '3 concepts', 'Final concept'] }, { t: 'note', text: 'Scored concepts on footprint, flexibility and cost to make, then refined the modular tray.' }] },
          [['rough', 'Rough thumbnails'], ['mid', 'Developed concepts'], ['final', 'Refined sketch'], ['note', 'How you narrowed down']]],
        ['proto', 'Prototyping', 'Build it to <i>test</i> it',
          ['Show the models you made to learn something: foam, cardboard and 3D prints, from rough looks-like models to works-like ones.', 'A gallery of versions side by side shows iteration at a glance. Label each version and say what it tested and what changed.', 'Photos of people using your models are especially strong.'],
          { label: 'Prototyping', blocks: [{ t: 'gal', items: [['model', 'V1: foam and cardboard mockups'], ['proto', 'V2: 3D-printed cups'], ['hand', 'Testing with 12 students'], ['render', 'V3: thermoformed tray']] }, { t: 'note', text: 'Students rearranged their desks every few days, so the cups became removable and interchangeable.' }] },
          [['frames', 'Versions, side by side'], ['note', 'What testing changed']]],
        ['cad', 'CAD', 'Show the <i>engineering</i>',
          ['Show that the design is resolved: CAD models in SolidWorks, Rhino or Fusion, section views, and orthographic drawings with key dimensions.', 'You don’t need every screenshot. Pick views that show decisions, like wall thickness, draft or how parts fit together.'],
          { label: 'CAD & drawings', blocks: [{ t: 'gal', items: [['ortho', 'Orthographic drawing, key dimensions (mm)'], ['cad', 'SolidWorks tray and mold'], ['cad2', 'Section: 1.5 mm PETG wall, 3° draft']] }] },
          [['frames', 'Drawings, models and sections']]],
        ['render', 'Renders', 'Make the <i>hero</i> images',
          ['High-fidelity renders in KeyShot or similar show the final form, color and finish. Give your best one a full page.', 'Add in-context renders that show the product in use, in its environment and at the right scale, and a gallery of other views.'],
          { label: 'Renders', blocks: [{ t: 'bleed', art: 'render', cap: 'KeyShot hero render' }, { t: 'gal', eq: true, items: [['context', 'In context: a dorm desk'], ['render', 'Three-quarter view'], ['hand', 'Cups lift out']] }] },
          [['frames', 'Full-page hero render'], ['gal', 'In context and other views']]],
        ['features', 'Features', 'Call out the <i>features</i>',
          ['Show the final product on a clean background with thin leader lines to each labeled feature, so a reviewer understands how it works at a glance.', 'Keep labels short: a name and one line on what it does and why. An exploded view works the same way for internal parts.'],
          { label: 'Features', blocks: [{ t: 'call', pts: [[143, 62, 'l', 46, 'Pen well', 'Holds 12 pens and a ruler'], [197, 88, 'l', 160, 'Removable cups', 'Move them where you need them'], [251, 48, 'r', 40, 'Phone slot', 'Charges upright, cable below'], [216, 155, 'r', 160, 'Birch base', 'CNC-milled, felt underneath']] }] },
          [['frames', 'Product with labeled features']]],
        ['cmf', 'CMF', 'Color, material, <i>finish</i>',
          ['When color, material and finish matter, give them their own pages: colorways side by side in a grid, and a labeled palette with color codes next to the materials and finishes.', 'Tie choices back to research, like colors pulled from photos of students’ rooms.'],
          { label: 'Color, material, finish', blocks: [{ t: 'cw', n: 8, pal: [['#13294B', 'Midnight', 'Tray'], ['#FF5F05', 'Ember', 'Cups'], ['#FFE3D2', 'Peach', 'Base, cups'], ['#D5DBE5', 'Fog', 'Tray'], ['#C84500', 'Rust', 'Cups']], note: 'Thermoformed PETG tray on a CNC-milled birch base. Colors pulled from photos of 30 students’ rooms.' }] },
          [['frames', 'Colorways, side by side'], ['pal', 'Labeled palette'], ['note', 'Materials and why']]],
        ['mfg', 'Manufacturing', 'Show it can be <i>made</i>',
          ['Show how you made it, or how it would be produced: numbered process steps with photos, an exploded view, and the materials.', 'A bill of materials with quantities and costs shows you designed for the real world.'],
          { label: 'Manufacturing', blocks: [{ t: 'gal', eq: true, items: [['mfg', '01 · Exploded view'], ['proto', '02 · Thermoform the trays'], ['market', '03 · Assemble, pack and label']] }, { t: 'bom', rows: [['Base', 'Baltic birch plywood', 'CNC milled', '$4.20'], ['Tray', 'PETG sheet', 'Thermoformed', '$2.60'], ['Cups (3)', 'PLA', '3D printed', '$1.80'], ['Packaging', 'Kraft box, label', 'Laser cut', '$1.40']], total: '$10.00 per unit, 40 units' }] },
          [['frames', 'Numbered process steps'], ['bom', 'Bill of materials']]],
        ['market', 'Marketing & sales', 'Bring it to <i>market</i>',
          ['Some projects go all the way to market: naming, packaging, a price point, and selling it, like a studio sale day.', 'A positioning map shows where the product fits against competitors. Lay the rest out like the product’s own promotional booklet.'],
          { label: 'Marketing & sales', blocks: [{ t: 'gal', items: [['market', 'Packaging and the sale-day booth'], ['posmap', 'Positioning: price vs. flexibility']] }, { t: 'note', text: 'Priced at $28: less than premium desk sets, more flexible than fixed trays.' }] },
          [['frames', 'Packaging and positioning'], ['note', 'Price and positioning']]]
      ],
      fin: 'context', finCap: 'Final design in 4 colorways', stat: '38 of 40', statL: 'units sold at the spring sale day', reflect: 'Next: a larger tray for shared rooms, and a lower-cost all-PETG version.',
      bio: 'I design everyday products and take them from first sketch to manufactured, sold units.',
      look: 'Looking for industrial design roles in consumer products.',
      count: '4 to 6 projects', rangeTip: 'a studio project you made and sold, a reverse-engineering or CMF study, and your sketchbook',
      finalTip: 'your best renders, photos of the final product, and the result',
      webTip: 'Use a site you can update easily, like Cargo, Squarespace or Adobe Portfolio'
    })
  };
  var PG_TYPES = TD('Portfolio guide|Design types', [['id', 'Product Design', 'Product'], ['cmf', 'CMF', 'CMF'], ['gd', 'Branding', 'Branding'], ['mkt', 'Marketing', 'Marketing'], ['svc', 'Service Design', 'Service'], ['uiux', 'UI/UX', 'UI/UX']], ['Code (don’t change)', 'Name', 'Short name']);
  /* Design types (1.17.0). The Product Design example is above; the others ship in assets/data/pg-examples.json and come
     with the page (CI.pgWords). A type added in the layout editor is a row in the list above, [code, name, short name,
     hidden ('1'), the type whose default layouts it starts from], with its example saved as 'Portfolio guide|Example: code'. */
  var PGP_KEY = { id: 'Portfolio guide|Product Design example' }, PGT_BASE = {}, PGT_HIDE = {};
  (Array.isArray(CI.pgWords) ? CI.pgWords : []).forEach(function (x) { if (x && /^[a-z0-9]{1,12}$/.test(x.k) && !PGP[x.k] && x.ex && Array.isArray(x.ex.stages)) { PGP_KEY[x.k] = x.key; PGP[x.k] = TD(x.key, x.ex); } });
  PG_TYPES = PG_TYPES.filter(function (t) {
    if (!Array.isArray(t) || !/^[a-z0-9]{1,12}$/.test(t[0])) return false;
    if (!PGP[t[0]]) { var key = 'Portfolio guide|Example: ' + t[0], v = raw(key, null); if (v && typeof v === 'object' && Array.isArray(v.stages)) { PGP_KEY[t[0]] = key; PGP[t[0]] = TD(key, v); PGT_BASE[t[0]] = /^[a-z0-9]{1,12}$/.test(t[4] || '') ? t[4] : 'id'; } }
    if (t[3] === '1' || t[3] === 1 || t[3] === true) PGT_HIDE[t[0]] = 1;
    return !!PGP[t[0]];
  });
  var PG_SHOW = PG_TYPES.filter(function (t) { return !PGT_HIDE[t[0]]; });
  if (!PG_SHOW.length) PG_SHOW = PG_TYPES.slice(0, 1);
  function pgOk(k) { return !!PGP[k] && !PGT_HIDE[k]; }
  function pgK() { return pgOk(S.pgType) ? S.pgType : (pgOk(S.rgProg) ? S.rgProg : PG_SHOW[0] ? PG_SHOW[0][0] : 'id'); }
  function pgP() { return PGP[pgK()]; }
  // a kettle drawn in the 300 x 200 art space: body, lid, handle, spout and base
  function pgF() { return S.pgFmt === 'pdf' ? 'pdf' : 'web'; }

  // image placeholders drawn from the brand shapes, until real work is photographed
  /* Drawings fit their frames (1.17.1). A drawing fills its box (slice) unless that crops more than a quarter of it, or it
     carries labels (a dimensioned drawing, a positioning map, a type specimen): then it's shown whole (meet), and its
     full-width bands (backgrounds, floors, desks, skies) are carried out to the box's edges so it still reads as one picture. */
  function pgDonut(pct) { var r = 15.9, c = 2 * Math.PI * r; return '<svg class="st-donut" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="' + r + '" fill="none" stroke="#D5DBE5" stroke-width="6"/><circle cx="20" cy="20" r="' + r + '" fill="none" stroke="#FF5F05" stroke-width="6" stroke-dasharray="' + (c * pct / 100).toFixed(1) + ' ' + c.toFixed(1) + '" transform="rotate(-90 20 20)"/></svg>'; }
  // a sketch progression: rough thumbnails (nr), developed concepts (nm) and the refined one, with a caption each
  function pgProg(b) {
    var wn = function (kd, q) { return kd === 'wire' ? q + 100 : q; }, nr = Math.max(1, Math.min(24, +b.nr || 12)), nm = Math.max(1, Math.min(6, +b.nm || 3)), caps = b.caps || [];
    var own = nr !== 12 || nm !== 3, cols = Math.ceil(Math.sqrt(nr * 4 / 3)), r = '', m = '';
    for (var k = 0; k < nr; k++) r += '<span class="sk-r">' + pgArt(b.rough, wn(b.rough, k)) + '</span>';
    for (k = 1; k <= nm; k++) m += '<span class="sk-m"' + (own ? ' style="left:' + ((k - 1) % 2 * 24) + '%;top:' + (nm > 1 ? (k - 1) * 50 / (nm - 1) : 25).toFixed(1) + '%"' : '') + '>' + pgArt(b.mid, wn(b.mid, k)) + '</span>';
    return '<div class="pd-sk' + (own ? ' sk-n" style="--sk-c:' + cols + ';--sk-rr:' + Math.ceil(nr / cols) : '') + '"><svg class="sk-flow" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="M30 36C36 44 30 52 26 58M40 70C46 64 48 56 52 50" fill="none" stroke="#FF5F05" stroke-width=".6" stroke-dasharray="1.6 1.6" vector-effect="non-scaling-stroke"/></svg>' +
      '<div class="sk-g sk-rough" data-k="rough">' + r + '<p>' + (caps[0] || '') + '</p></div>' +
      '<div class="sk-g sk-mid" data-k="mid">' + m + '<p>' + (caps[1] || '') + '</p></div>' +
      '<div class="sk-g sk-final" data-k="final">' + pgArt(b.fin, wn(b.fin, 0)) + '<p>' + (caps[2] || '') + '</p></div></div>';
  }
  function pgTl(items) { items = items || []; return '<div class="pd-tl" data-k="frames"' + (items.length !== 4 ? ' style="grid-template-columns:repeat(' + Math.max(1, items.length) + ',1fr)"' : '') + '>' + items.map(function (p, q) { return '<div><i style="background:' + ['#D5DBE5', '#FF5F05', '#FFE3D2', '#13294B'][q % 4] + '"></i><small>' + (p[0] || '') + '</small><b>' + (p[1] || '') + '</b><p>' + (p[2] || '') + '</p></div>'; }).join('') + '</div>'; }
  // a journey map with its own stages, labeled under the line
  function pgJourney(items) {
    var n = Math.max(2, Math.min(8, items.length)), st = 220 / (n - 1), s = '<rect width="300" height="200" fill="#fff"/><path d="M24 150h252" stroke="#13294B" stroke-width="2"/>';
    for (var k = 0; k < n; k++) { var x = 40 + k * st; s += '<circle cx="' + x.toFixed(1) + '" cy="150" r="6" fill="#13294B"/><text x="' + x.toFixed(1) + '" y="172" text-anchor="middle" font-family="Inter Tight, sans-serif" font-size="' + (n > 6 ? 8 : 9) + '" font-weight="600" fill="#13294B">' + esc(plainName(items[k] || '')).slice(0, 40) + '</text>'; }
    return '<svg class="pd-art" data-art="journey:" viewBox="0 0 300 200" preserveAspectRatio="xMidYMid meet" aria-hidden="true">' + s + '<path d="M40 70C80 40 110 120 150 110s70-70 125-50" fill="none" stroke="#FF5F05" stroke-width="4"/></svg>';
  }
  // a QR code: a real one for an address (when the QR script is on the page), or the drawn placeholder
  function pgQr(url) {
    if (url && window.CIQR) { try { return '<span class="pd-qrc pd-qrr">' + window.CIQR(String(url), { label: 'QR code: ' + esc(url) }).replace('fill="#000"', 'fill="#13294B"') + '</span>'; } catch (e) {} }
    return null;
  }

  // the example portfolio, laid out like a product booklet or an editorial magazine:
  // full-bleed images with text on top, galleries of versions, sketch progressions, splits and statement pages
  function pgDoc(P, F) {
    var keys = ['lead', 'range', 'relevant', '', 'ongoing'], pg = 0;
    var sec = function (key, inner, cls, proj) { pg++; return '<section class="rd-sec' + (cls ? ' ' + cls : '') + '" data-sec="' + key + '" data-folio="' + (pg > 1 ? T('Portfolio guide|Example pages › Your name in page footers', 'Your Name · ') + (proj ? '01 ' + P.title : 'Portfolio') + ' · ' + String(pg).padStart(2, '0') : '') + '"' + (pg > 1 ? ' data-proj="' + (proj ? '01 ' + P.title : 'Portfolio') + '"' : '') + '>' + inner + '</section>'; };
    var last = String(4 + P.stages.length).padStart(2, '0');
    var donut = pgDonut;
    var qr = function () { var q = '', k, x, y; for (y = 0; y < 21; y++) for (x = 0; x < 21; x++) { var fin = (x < 7 && y < 7) || (x > 13 && y < 7) || (x < 7 && y > 13); if (fin) { var lx = x % 14, ly = y % 14; lx = x > 13 ? x - 14 : x; ly = y > 13 ? y - 14 : y; if (lx === 0 || lx === 6 || ly === 0 || ly === 6 || (lx > 1 && lx < 5 && ly > 1 && ly < 5)) q += '<rect x="' + x + '" y="' + y + '" width="1" height="1"/>'; } else if (((x * 7 + y * 13 + x * y) % 5) < 2) q += '<rect x="' + x + '" y="' + y + '" width="1" height="1"/>'; } return '<svg class="pd-qrc" viewBox="-1 -1 23 23" aria-hidden="true"><rect x="-1" y="-1" width="23" height="23" fill="#fff"/><g fill="#13294B">' + q + '</g></svg>'; };
    var ul = function (l, k) { return '<ul data-k="' + (k || 'list') + '">' + l.map(function (r) { return '<li>' + r + '</li>'; }).join('') + '</ul>'; };
    var fig = function (a, n, cap, cls) { return '<figure' + (cls ? ' class="' + cls + '"' : '') + '>' + pgArt(a, n) + (cap ? '<figcaption>' + cap + '</figcaption>' : '') + '</figure>'; };
    var blocks = function (label, bl) {
      var seen = 0, out = '', first = bl[0] && bl[0].t, inner = first === 'bleed' || first === 'split' || first === 'state';
      if (!inner) out += '<h5>' + label + '</h5>';
      bl.forEach(function (b, bi) {
        var at0 = out.length, vk = (b.t === 'bleed' || b.t === 'gal' || b.t === 'split') ? (seen++ ? 'gal' : 'frames') : '';
        if (b.t === 'bleed') {
          var ov = (bi === 0 ? '<h5>' + label + '</h5>' : '') + (b.text ? '<p class="pd-ov-t" data-k="text">' + b.text + '</p>' : '') + (b.quote ? '<blockquote class="pd-quote" data-k="quote">' + b.quote + '</blockquote>' : '') + (b.list ? ul(b.list) : '') + (b.cap ? '<p class="pd-ov-c">' + b.cap + '</p>' : '');
          out += '<div class="pd-bleed' + (bi === 0 ? ' first' : '') + '" data-k="' + vk + '">' + pgArt(b.art, bi) + '<div class="pd-ov' + (b.text || b.list ? '' : ' slim') + '">' + ov + '</div></div>';
        } else if (b.t === 'split') {
          out += '<div class="pd-split' + (b.flip ? ' flip' : '') + '"><div data-k="' + vk + '">' + fig(b.art, bi, b.cap) + '</div><div class="pd-split-t">' + (bi === 0 ? '<h5>' + label + '</h5>' : '') + (b.quote ? '<blockquote class="pd-quote" data-k="quote">' + b.quote + '</blockquote>' : '') + (b.text ? '<p class="pd-lede" data-k="text">' + b.text + '</p>' : '') + (b.list ? ul(b.list) : '') + '</div></div>';
        } else if (b.t === 'gal') {
          out += '<div class="pd-gal ' + (b.eq ? 'eq' : 'g' + b.items.length) + '" data-k="' + vk + '">' + b.items.map(function (it, n) { return fig(it[0], n + bi, it[1]); }).join('') + '</div>';
        } else if (b.t === 'prog') {
          out += pgProg(b);
        } else if (b.t === 'state') {
          out += '<div class="pd-split pd-stsplit' + (b.flip ? ' flip' : '') + '"><div data-k="frames">' + fig(b.art, bi, b.cap) + '</div><div class="pd-split-t">' + (bi === 0 ? '<h5>' + label + '</h5>' : '') + '<p class="pd-state" data-k="text">' + b.text + '</p>' + (b.list ? ul(b.list) : '') + '</div></div>';
        } else if (b.t === 'stat') {
          out += '<div class="pd-st"><div class="st-n" data-k="stat2"><b>' + b.num + '</b><p>' + b.text + '</p><small>' + b.src + '</small></div>' + donut(b.pct) + (b.quote ? '<blockquote class="pd-quote" data-k="quote">' + b.quote + '</blockquote>' : '') + '</div>';
        } else if (b.t === 'call') {
          var g = '<ellipse cx="200" cy="162" rx="104" ry="5" fill="#13294B" fill-opacity=".1"/><g transform="translate(50 0)"><rect x="58" y="146" width="184" height="14" rx="3" fill="#FFE3D2"/><rect x="84" y="46" width="7" height="44" rx="3" fill="#FF5F05"/><rect x="97" y="54" width="7" height="36" rx="3" fill="#D5DBE5"/><rect x="110" y="40" width="5" height="50" rx="2" fill="#FF5F05"/><rect x="184" y="30" width="34" height="62" rx="6" fill="#13294B" stroke="#FF5F05" stroke-width="3"/><rect x="66" y="84" width="168" height="64" rx="12" fill="#13294B"/><rect x="128" y="70" width="38" height="30" rx="8" fill="#FF5F05"/></g>';
          if (b.art === 'kettle') g = '<ellipse cx="200" cy="184" rx="70" ry="5" fill="#13294B" fill-opacity=".1"/><g transform="translate(50 0)">' + kettleG('#E9E4DC', '#FF5F05', '#E9E4DC', '#13294B') + '</g>';
          var ln = b.pts.map(function (p) {
            var x = p[0], y = p[1], l = p[2] === 'l', lx = l ? 96 : 304;
            return '<path d="M' + x + ' ' + y + 'L' + lx + ' ' + (p[3] - 3) + '" stroke="#13294B" stroke-width=".6" fill="none"/><circle cx="' + x + '" cy="' + y + '" r="2.4" fill="#fff" stroke="#FF5F05" stroke-width="1.2"/>' +
              '<text x="' + (l ? 92 : 308) + '" y="' + (p[3] - 4) + '" text-anchor="' + (l ? 'end' : 'start') + '" class="cl-t">' + p[4] + '</text><text x="' + (l ? 92 : 308) + '" y="' + (p[3] + 5) + '" text-anchor="' + (l ? 'end' : 'start') + '" class="cl-d">' + p[5] + '</text>';
          }).join('');
          out += '<div class="pd-call" data-k="frames"><svg viewBox="-34 0 468 200" preserveAspectRatio="xMidYMid meet" aria-hidden="true">' + g + ln + '</svg></div>';
        } else if (b.t === 'cw') {
          var cw = ''; for (var q = 0; q < b.n; q++) cw += '<span class="cw-i">' + pgArt(b.art || 'cw', q) + '</span>';
          out += '<div class="pd-cw"><div class="cw-grid" data-k="frames">' + cw + '</div><div class="cw-pal" data-k="pal">' + b.pal.map(function (p) { return '<div><i style="background:' + p[0] + '"></i><b>' + p[1] + '</b><span>' + p[0] + ' · ' + p[2] + '</span></div>'; }).join('') + '</div></div>' + (b.note ? '<p class="pd-note" data-k="note">' + b.note + '</p>' : '');
        } else if (b.t === 'brand') {
          out += '<div class="pd-brand" data-k="frames"><figure class="br-mark">' + pgArt('mark', 0) + '<figcaption>Mark and construction</figcaption></figure>' +
            '<figure class="br-lock"><div>' + [0, 1, 2, 3].map(function (q) { return pgArt('lockup', q); }).join('') + '</div><figcaption>Lockups and color variations</figcaption></figure>' +
            '<figure class="br-pal" data-k="pal"><div>' + b.pal.map(function (p) { return '<span style="background:' + p[0] + ';color:' + p[2] + '"><b>' + p[1] + '</b><i>' + p[0] + '</i></span>'; }).join('') + '</div><figcaption>Palette</figcaption></figure>' +
            '<figure class="br-type" data-k="type"><div><b>Aa</b><p class="t1">' + b.type[0] + '</p><p class="t2">ABCDEFGHIJKLM<br>abcdefghijklm 0123456789</p><p class="t3">' + b.type[1] + '</p></div><figcaption>Typography</figcaption></figure></div>';
        } else if (b.t === 'bento') {
          out += '<div class="pd-bento" data-k="frames">' + b.items.map(function (it, q) { return '<figure class="' + (it[2] || '') + '">' + pgArt(it[0], q) + '<figcaption>' + it[1] + '</figcaption></figure>'; }).join('') + '</div>';
        } else if (b.t === 'personas') {
          out += '<div class="pd-pers" data-k="frames">' + b.items.map(function (p, q) { return '<div class="ps-c"><span class="ps-a" style="background:' + ['#FF5F05', '#13294B', '#D5DBE5'][q % 3] + '"></span><b>' + p[0] + '</b><p>' + p[1] + '</p><p class="ps-n">' + p[2] + '</p></div>'; }).join('') + '</div>';
        } else if (b.t === 'timeline') {
          out += pgTl(b.items);
        } else if (b.t === 'kpi') {
          var mx = Math.max.apply(null, b.bars), bw = 100 / b.bars.length;
          out += '<div class="pd-kpi" data-k="frames"><div class="kp-n">' + b.items.map(function (p) { return '<div><b>' + p[0] + '</b><span>' + p[1] + '</span></div>'; }).join('') + '</div><figure class="kp-c"><svg viewBox="0 0 100 50" preserveAspectRatio="none" aria-hidden="true">' + b.bars.map(function (v, q) { var h = v / mx * 44; return '<rect x="' + (q * bw + bw * .18).toFixed(1) + '" y="' + (48 - h).toFixed(1) + '" width="' + (bw * .64).toFixed(1) + '" height="' + h.toFixed(1) + '" fill="' + (q === b.bars.length - 1 ? '#FF5F05' : '#13294B') + '"/>'; }).join('') + '<path d="M0 48h100" stroke="#13294B" stroke-width=".4"/></svg><figcaption>' + b.lab + '</figcaption></figure></div>';
        } else if (b.t === 'mats') {
          out += '<div class="pd-mats" data-k="frames">' + b.items.map(function (p) { return '<figure><span class="mt mt-' + p[0] + '"></span><figcaption><b>' + p[1] + '</b>' + p[2] + '</figcaption></figure>'; }).join('') + '</div>';
        } else if (b.t === 'paldev') {
          out += '<div class="pd-pdev" data-k="frames">' + b.items.map(function (p, q) { return '<figure>' + pgArt(p[0], q + 1) + '<div class="pv-s">' + p[2].map(function (c2) { return '<span style="background:' + c2[0] + '"><b>' + c2[1] + '</b><i>' + c2[0] + '</i></span>'; }).join('') + '</div><figcaption>' + p[1] + '</figcaption></figure>'; }).join('') + '</div>';
        } else if (b.t === 'spec') {
          out += '<table class="pd-bom pd-spec" data-k="spec"><thead><tr><th>Color</th><th>Part</th><th>Material</th><th>Finish</th><th>Process</th></tr></thead><tbody>' + b.rows.map(function (r) { return '<tr><td><i style="background:' + r[0] + '"></i>' + r[0] + '</td><td>' + r.slice(1).join('</td><td>') + '</td></tr>'; }).join('') + '</tbody></table>';
        } else if (b.t === 'bom') {
          out += '<table class="pd-bom" data-k="bom"><thead><tr><th>Part</th><th>Material</th><th>Process</th><th>Cost</th></tr></thead><tbody>' + b.rows.map(function (r) { return '<tr><td>' + r.join('</td><td>') + '</td></tr>'; }).join('') + '</tbody><tfoot><tr><td colspan="3">Estimated total</td><td>' + b.total + '</td></tr></tfoot></table>';
        } else if (b.t === 'note') {
          out += '<p class="pd-note" data-k="note">' + b.text + '</p>';
        } else if (b.t === 'list') {
          out += ul(b.list);
        }
        if (!vk && out.slice(at0).indexOf('data-k="frames"') > -1) seen++; // a timeline, personas…: the page's first pictures, so a gallery after it is the next
      });
      return out;
    };
    var stages = function () { return P.stages.map(function (st) { var p = st[4], full = p.blocks.length === 1 && p.blocks[0].t === 'bleed'; return sec(st[0], blocks(p.label, p.blocks), full ? 'pd-full' : (p.blocks[0].t === 'state' ? 'pd-statepg' : ''), true); }).join(''); };
    var opSplit = function () { return '<div class="pd-opsplit"><div class="op-t"><p class="pd-num">01</p><h3 class="pd-title"><span data-k="title">' + P.title + '</span></h3><p class="op-cat">' + P.cat + '</p><p class="pd-sum" data-k="sum">' + P.sum + '</p><dl class="op-tbl" data-k="meta">' + P.meta.map(function (m) { return '<div><dt>' + m[0] + '</dt><dd' + (m[0] === 'Tools' ? ' data-k="tools"' : '') + '>' + m[1] + '</dd></div>'; }).join('') + '</dl></div><div class="op-img" data-k="hero">' + pgArt(P.hero, 0) + '</div></div>'; };
    return '<div class="pd-bar"><i></i><i></i><i></i><span>' + T('Portfolio guide|Example pages › Website address', 'yourname.com') + '</span></div><div class="pd-body">' +
      sec('head', '<figure class="pd-pdf pd-cover-art">' + pgArt(P.tiles[0][2], 1) + '</figure><div class="pd-nav"><b data-k="name">' + T('Portfolio guide|Example pages › Name', 'Your Name') + '</b><span data-k="nav">' + (F === 'pdf' ? T('Portfolio guide|Example pages › PDF cover line', 'Portfolio 2026 · yourname.com') : T('Portfolio guide|Example pages › Website menu', 'Work &nbsp; About &nbsp; Resume')) + '</span></div><p class="pd-intro" data-k="intro">' + P.intro + '</p>') +
      sec('grid', '<h5 class="pd-pdf">' + T('Portfolio guide|Example pages › Contents heading', 'Contents') + '</h5><div class="pd-grid">' + P.tiles.map(function (t, n) { return '<figure class="pd-tile' + (n ? '' : ' wide') + '"' + (keys[n] ? ' data-k="' + keys[n] + '"' : '') + '>' + pgArt(t[2], n) + '<figcaption><b><i>' + String(n + 1).padStart(2, '0') + '</i> ' + t[0] + '</b><span>' + (n === 0 && F === 'pdf' ? 'pp. 03–' + last : t[1]) + '</span></figcaption></figure>'; }).join('') + '</div>') +
      sec('cover', P.openSplit ? opSplit() : '<div class="pd-bleed first" data-k="hero">' + pgArt(P.hero, 0) + '<div class="pd-ov pd-open"><p class="pd-num">01</p><h3 class="pd-title"><span data-k="title">' + P.title + '</span></h3><p class="pd-sum" data-k="sum">' + P.sum + '</p><p class="pd-tools" data-k="tools">' + P.tools.map(function (t) { return '<span>' + t + '</span>'; }).join('') + '</p></div></div><dl class="pd-meta" data-k="meta">' + P.meta.map(function (m) { return '<div><dt>' + m[0] + '</dt><dd>' + m[1] + '</dd></div>'; }).join('') + '</dl>', '', true) +
      stages() +
      sec('outcome', '<div class="pd-bleed first" data-k="final">' + pgArt(P.fin, 2) + '<p class="pd-tag" data-k="tag">' + P.title + '. <i>' + P.tag + '</i></p><div class="pd-ov"><h5>' + T('Portfolio guide|Example pages › Outcome heading', 'Outcome') + '</h5><div class="pd-stat" data-k="stat"><b>' + P.stat + '</b><span>' + P.statL + '</span></div><p class="pd-ov-c" data-k="reflect">' + P.reflect + '</p><p class="pd-ov-c">' + P.finCap + '</p></div></div>', 'pd-full', true) +
      sec('about', '<div class="pd-split pd-about2"><div data-k="photo">' + fig('portrait', 0, '') + '</div><div class="pd-split-t"><h5>' + T('Portfolio guide|Example pages › About heading', 'About') + '</h5><p class="pd-lede" data-k="bio">' + P.bio + '</p><p data-k="look">' + P.look + '</p><dl class="pd-cv" data-k="cv"><div><dt>' + T('Portfolio guide|Example pages › Education label', 'Education') + '</dt><dd>' + P.edu + '</dd></div><div><dt>' + T('Portfolio guide|Example pages › Experience label', 'Experience') + '</dt><dd>' + P.exp + '</dd></div><div><dt>' + T('Portfolio guide|Example pages › Skills label', 'Skills') + '</dt><dd>' + P.skl + '</dd></div></dl><p class="pd-links" data-k="links">' + T('Portfolio guide|Example pages › Links line', '<u>Resume (PDF)</u> · <u>yourname@illinois.edu</u> · <u>LinkedIn</u>') + '</p></div></div>') +
      sec('end', '<div class="pd-end"><p class="pd-end-t">' + T('Portfolio guide|Example pages › Closing heading', 'Thank <i>you.</i>') + '</p><div class="pd-end-c"><div data-k="qr">' + qr() + '</div><p>' + T('Portfolio guide|Example pages › Closing contact', 'See more at <b>yourname.com</b><br>yourname@illinois.edu<br>(123) 456-7890') + '</p></div></div>', 'pd-endpg') +
      '</div>';
  }

  /* ---------- Layout data (1.12.0) ----------
     Each example page can be drawn from saved layout data: a list of frames with a position and size as percentages
     of the page. The frames' content still comes from pgDoc() above (so wording, drawings and pins work as before);
     the data says where each block sits. The defaults (assets/data/pg-layout-<type>.json) are measured from this code
     by tools/guide-capture.js, so they draw the same pages. A page whose wording or blocks differ from what was
     measured, or a type whose data hasn't loaded yet, is drawn by the code alone. ?pglayout=classic turns it off. */
  var PGL = CI.pgLayout || null, PGL_DATA = (PGL && PGL.ex) || {}, PGL_WAIT = {};
  var PGL_ON = !!(PGL && PGL.mode !== 'classic' && QS.get('pglayout') !== 'classic');
  function pgKeyOf(P) { for (var k in PGP) if (PGP[k] === P) return k; return 'id'; }
  function pgTextSig(el) { var t = el.textContent.replace(/\uE000\d+\uE001|\uE002/g, '').replace(/\s+/g, ' ').trim(), h = 5381; for (var i = 0; i < t.length; i++) h = ((h * 33) ^ t.charCodeAt(i)) >>> 0; return h.toString(36); }
  // the layout for a type and format: its pages by id (defaults, then saved changes and added pages) and their order
  function pgLayData(k, F) {
    if (!PGL_ON) return null;
    var bk = PGT_BASE[k] || k, d = PGL_DATA[bk]; if (!d) { pgLayLoad(bk); return null; }
    var base = d[F]; if (!base || !Array.isArray(base.pages)) return null;
    var sv = (PGL.saved && PGL.saved[k] && PGL.saved[k][F]) || {}, svp = sv.pages || {}, pages = {}, ids = [];
    base.pages.forEach(function (p) { pages[p.id] = svp[p.id] ? Object.assign({ saved: true }, svp[p.id]) : p; ids.push(p.id); });
    // added pages, and a page of its own for a step with no default layout (a stage added since: drawn instead of the code's page)
    Object.keys(svp).forEach(function (id) { if (!pages[id] && !svp[id].del) { pages[id] = Object.assign({ saved: true, own: !svp[id].add }, svp[id]); if (svp[id].add) ids.push(id); } });
    var order = Array.isArray(sv.order) ? sv.order.filter(function (id) { return pages[id]; }) : [];
    ids.forEach(function (id) { if (order.indexOf(id) < 0) order.push(id); });
    return { pages: pages, order: order };
  }
  function pgLayLoad(k) {
    if (PGL_WAIT[k] || !PGL || !PGL.url || !window.fetch) return; PGL_WAIT[k] = 1;
    fetch(PGL.url + 'pg-layout-' + encodeURIComponent(k) + '.json' + (PGL.v ? '?ver=' + encodeURIComponent(PGL.v) : ''), { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) { PGL_DATA[k] = d; if (!EDIT && (pgK() === k || PGT_BASE[pgK()] === k)) pgRedraw(); }).catch(function () {});
  }
  /* A frame's own content (1.14.0), when it has one instead of a block the code draws (c.k):
     text, list, quote, stat, color, art (a drawing from pgArt), image (from the Media Library) or html (a block copied
     from the code drawing, with its drawings as <i data-art="kind:n"> placeholders). */
  var PF_TEXT = { heading: ['h3', 'pd-title'], label: ['h5', ''], lead: ['p', 'pd-lede'], body: ['p', 'pf-body'], caption: ['p', 'pf-cap'] };
  var PF_COLORS = { navy: '#13294B', orange: '#FF5F05', tint: '#FFE3D2', mist: '#D5DBE5', paper: '#F8F6F2', white: '#FFFFFF', rust: '#C84500' };
  function pfImg(c, wpx) {
    var src = safeUrl(c.url || ''), set = (Array.isArray(c.sizes) ? c.sizes : []).filter(function (x) { return x && safeUrl(x.u) && +x.w > 0; }).map(function (x) { return safeUrl(x.u) + ' ' + (+x.w | 0) + 'w'; }).join(', ');
    var fx = Math.max(0, Math.min(100, c.fx == null ? 50 : +c.fx)), fy = Math.max(0, Math.min(100, c.fy == null ? 50 : +c.fy)), z = Math.max(1, Math.min(4, +c.z || 1));
    return '<img data-ci="' + esc(encodeURIComponent(JSON.stringify(c))) + '" src="' + esc(src) + '"' + (set ? ' srcset="' + esc(set) + '" sizes="' + Math.max(80, Math.round(wpx * 1.5)) + 'px"' : '') + ' alt="' + esc(c.alt || '') + '" loading="lazy" decoding="async" style="object-fit:' + (c.fit === 'contain' ? 'contain' : 'cover') + ';object-position:' + fx + '% ' + fy + '%' + (z > 1 && c.fit !== 'contain' ? ';transform:scale(' + z + ');transform-origin:' + fx + '% ' + fy + '%' : '') + '">';
  }
  /* Smart blocks (1.15.0): the sketch progression, a timeline or the QR code, as the code draws them for this design
     type (or, if it has none, the first type that does). With settings of their own (1.17.0), pfSmartC() below. */
  var PF_SMART_SEL = { prog: '.pd-sk', tl: '.pd-tl', qr: '[data-k="qr"]' }, PF_SMART = {}, PF_CUR = { P: null, F: 'web' };
  function pfSmart(kind) {
    var sel = PF_SMART_SEL[kind]; if (!sel || typeof document === 'undefined') return '<div class="pf"></div>';
    var k0 = PF_CUR.P ? pgKeyOf(PF_CUR.P) : 'id', ks = [k0].concat(Object.keys(PGP).filter(function (k) { return k !== k0; }));
    for (var i = 0; i < ks.length; i++) {
      var key = kind + '|' + ks[i] + '|' + PF_CUR.F;
      if (!(key in PF_SMART)) { var t = document.createElement('template'); t.innerHTML = pgDoc(PGP[ks[i]], PF_CUR.F); var e = t.content.querySelector(sel); PF_SMART[key] = e ? e.outerHTML : ''; }
      if (PF_SMART[key]) return PF_SMART[key].replace(/^<(\w+)/, '<$1 data-smart="' + kind + '"').replace(/ data-k="[^"]*"/, '');
    }
    return '<div class="pf"></div>';
  }
  // a smart block with its own settings (1.17.0): counts and captions, timeline items, the address a QR code points to
  function pgBlockOf(t) {
    var k0 = PF_CUR.P ? pgKeyOf(PF_CUR.P) : 'id', ks = [k0].concat(Object.keys(PGP).filter(function (k) { return k !== k0; })), hit = null;
    ks.some(function (k) { return (PGP[k].stages || []).some(function (st) { return ((st[4] || {}).blocks || []).some(function (b) { if (b && b.t === t) { hit = b; return true; } return false; }); }); });
    return hit;
  }
  function pfSmartDef(kind) {
    var b = pgBlockOf(kind === 'tl' ? 'timeline' : kind);
    if (kind === 'prog') return { caps: (b && b.caps || ['', '', '']).slice(0, 3), nr: 12, nm: 3 };
    if (kind === 'tl') return { items: JSON.parse(JSON.stringify(b ? b.items : [['Week 1', 'First', 'What happened'], ['Week 2', 'Next', 'What happened']])) };
    return { url: '' };
  }
  function pfSmartC(c) {
    var s = String(c.s || ''), tag = function (h) { return h.replace(/^<(\w+)/, '<$1 data-smart="' + s + '"').replace(/ data-k="[^"]*"/, ''); };
    if (s === 'prog' && (Array.isArray(c.caps) || c.nr || c.nm)) { var b = pgBlockOf('prog') || { rough: 'rough', mid: 'sketch2', fin: 'refined', caps: [] }; return tag(pgProg({ rough: b.rough, mid: b.mid, fin: b.fin, caps: Array.isArray(c.caps) ? c.caps : b.caps, nr: c.nr, nm: c.nm })); }
    if (s === 'tl' && Array.isArray(c.items)) return tag(pgTl(c.items));
    if (s === 'qr' && c.url) { var q = pgQr(c.url); if (q) return '<div data-smart="qr">' + q + '</div>'; }
    return pfSmart(s);
  }
  function pfArt(html) { return String(html).replace(/<i data-art="([a-z0-9]+):(-?\d*)"(?: [^>]*)?><\/i>/g, function (m, kd, n) { return pgArt(kd, n === '' ? undefined : +n); }); }
  function pfHtml(c, wpx) {
    var cap = c.cap ? '<figcaption>' + c.cap + '</figcaption>' : '', st = PF_TEXT[c.st] || PF_TEXT.body, inv = c.inv ? ' pf-inv' : '', al = /^(center|right)$/.test(c.al) ? ' pf-' + c.al : '';
    switch (c.k) {
      case 'text': return '<' + st[0] + ' class="pf pf-text ' + st[1] + inv + al + '">' + (c.html || '') + '</' + st[0] + '>';
      case 'list': return '<ul class="pf pf-list ' + (c.st === 'lead' ? 'pd-lede' : '') + inv + '">' + (Array.isArray(c.items) ? c.items : []).map(function (x) { return '<li>' + x + '</li>'; }).join('') + '</ul>';
      case 'quote': return '<blockquote class="pf pd-quote' + inv + '">' + (c.html || '') + '</blockquote>';
      case 'stat': return '<div class="pf pd-stat pf-stat' + inv + (c.pct != null && c.pct !== '' ? ' pf-pct' : '') + '"><b>' + (c.num || '') + '</b><span>' + (c.html || '') + '</span>' + (c.pct != null && c.pct !== '' ? pgDonut(Math.max(0, Math.min(100, +c.pct || 0))) : '') + '</div>';
      case 'color': return '<div class="pf pf-color" style="background:' + (PF_COLORS[c.col] || PF_COLORS.tint) + '"></div>';
      case 'smart': return pfSmartC(c);
      case 'art': return '<figure class="pf pf-art">' + (c.art === 'journey' && Array.isArray(c.items) && c.items.length ? pgJourney(c.items) : pgArt(String(c.art || 'render'), c.n == null ? undefined : +c.n)) + cap + '</figure>';
      case 'image': return '<figure class="pf pf-img">' + (c.url ? pfImg(c, wpx) : '<span class="pf-empty">Image</span>') + cap + '</figure>';
      case 'html': return pfArt(c.html || '<div></div>').replace(/<img data-ci="([^"]*)"\s*\/?>/g, function (m, a) { try { return pfImg(JSON.parse(decodeURIComponent(a)), wpx); } catch (e) { return ''; } });
    }
    return '<div class="pf"></div>';
  }
  // the example drawn by the code, then each page laid out from its frames
  function pgDocL(P, F) {
    var html = pgDoc(P, F), L = pgLayData(pgKeyOf(P), F); PF_CUR = { P: P, F: F };
    if (!L || typeof document === 'undefined') return html;
    var tp = document.createElement('template'); tp.innerHTML = html;
    var body = tp.content.querySelector('.pd-body'); if (!body) return html;
    var at = function (sec, src) { var el = sec; String(src).split('.').forEach(function (i) { el = el && el.children[+i]; }); return el || null; };
    var n4 = function (v) { return (+v || 0).toFixed(4).replace(/\.?0+$/, ''); };
    var code = {}; Array.prototype.forEach.call(body.querySelectorAll(':scope > .rd-sec'), function (s) { code[s.dataset.sec] = s; });
    var make = function (h) { var t = document.createElement('template'); t.innerHTML = h.trim(); return t.content.firstElementChild || document.createElement('div'); };
    var ord = L.order.slice(), prev = null;
    Object.keys(code).forEach(function (id) { if (ord.indexOf(id) < 0) ord.splice(prev ? ord.indexOf(prev) + 1 : 0, 0, id); prev = id; }); // e.g. a stage added since
    ord.forEach(function (id) {
      if (!L.pages[id]) { if (code[id]) body.appendChild(code[id]); return; }
      var pg = L.pages[id]; if (!pg) return;
      var sec = code[id];
      if (pg.del) { if (sec) sec.remove(); return; }
      if (!sec) { // an added page
        if (!pg.add) return;
        sec = document.createElement('section'); sec.className = 'rd-sec' + (pg.cls ? ' ' + String(pg.cls).replace(/[^\w -]/g, '') : ''); sec.dataset.sec = String(pg.sec || id).replace(/[^\w-]/g, ''); sec.dataset.pg = String(id).replace(/[^\w~-]/g, ''); sec.dataset.folio = 'x';
      }
      body.appendChild(sec); // in the saved order
      if (!Array.isArray(pg.frames) || !pg.frames.length) return;
      if (pg.own || pg.rep) { if (pg.cls != null) sec.className = 'rd-sec' + (pg.cls ? ' ' + String(pg.cls).replace(/[^\w -]/g, '') : ''); sec.innerHTML = ''; }
      if (!pg.saved && pg.tx && pgTextSig(sec) !== pg.tx) return; // edited wording: the code drawing
      var kids = pg.kids || {}, ok = pg.add || pg.own || pg.rep || Object.keys(kids).every(function (p) { var c = p === '' ? sec : at(sec, p); return c && c.children.length === kids[p]; });
      var els = pg.frames.map(function (f) { return f.c || f.del ? (f.src ? at(sec, f.src) : true) : at(sec, f.src); });
      var nears = pg.frames.map(function (f) { return f.c && !f.src && f.near ? at(sec, f.near) : null; }); // copies sit beside their original
      if (!ok || els.some(function (e, n) { return !e && !(pg.frames[n].c && !pg.frames[n].src); })) return;
      sec.classList.add('lay'); sec.style.height = (+pg.h).toFixed(2) + 'px';
      Object.keys(kids).forEach(function (p) { if (p !== '' && !pg.add && !pg.rep) { var x = at(sec, p); if (x) x.classList.add('lay-x'); } });
      var pw = F === 'pdf' ? 610 : 612;
      pg.frames.forEach(function (f, n) {
        var e = els[n];
        if (f.del) { if (e && e !== true) e.remove(); return; }
        if (f.c) {
          var ne = make(pfHtml(f.c, (+f.w || 0) / 100 * pw));
          if (e && e !== true) e.replaceWith(ne); else if (nears[n] && nears[n].parentNode) nears[n].parentNode.insertBefore(ne, nears[n].nextSibling); else sec.appendChild(ne);
          // a block copied with its surroundings (display:contents wrappers keep the styles it had) is placed by its inner element
          e = ne.classList.contains('pf-ctx') ? ne.querySelector('[data-pf]') || ne : ne;
          if (f.role) e.setAttribute('data-k', String(f.role).replace(/[^\w-]/g, ''));
        }
        e.classList.add('lay-f'); if (f.id) e.setAttribute('data-fid', String(f.id).replace(/[^\w~-]/g, ''));
        if (f.role && e.getAttribute('data-k') !== f.role) e.setAttribute('data-k', String(f.role).replace(/[^\w-]/g, ''));
        // a frame whose height follows its text grows the way it did in the flow: down, up from its bottom, or both ways
        var v = f.fit && f.g === 'up' ? 'bottom:' + n4(100 - f.y - f.h) + '%' : f.fit && f.g === 'mid' ? 'top:' + n4(+f.y + f.h / 2) + '%;translate:0 -50%' : 'top:' + n4(f.y) + '%';
        e.style.cssText += ';position:absolute;left:' + n4(f.x) + '%;' + v + ';width:' + n4(f.w) + '%;' + (f.fit ? '' : 'height:' + n4(f.h) + '%;') + 'margin:0;box-sizing:border-box' + (f.z ? ';z-index:' + (+f.z | 0) : '') + (f.hide ? ';display:none' : '');
      });
    });
    // the master (1.17.0): each page's footer line (name, project, page number), numbered as the pages are laid out;
    // a page can turn it off (nm: 1), or on (nm: 0) where the code leaves it off (the opening page)
    var M = pgMaster(F), num = 0, last = '';
    Array.prototype.forEach.call(body.querySelectorAll(':scope > .rd-sec'), function (s) {
      num++; var fo = s.dataset.folio || '', lp = L.pages[s.dataset.pg || s.dataset.sec] || {}, proj = s.dataset.proj;
      if (proj) last = proj; else proj = last || 'Portfolio';
      var off = lp.nm === 1 || lp.nm === '1' ? true : lp.nm === 0 || lp.nm === '0' ? false : !fo;
      if (!M.on || off) { s.dataset.folio = ''; return; }
      var n2 = String(num).padStart(2, '0');
      s.dataset.folio = M.std && M.nm && M.pj && M.pn ? M.raw + proj + ' · ' + n2 : [M.nm ? M.name : '', M.pj ? proj : '', M.pn ? n2 : ''].filter(Boolean).join(' · ');
      if (F === 'web' || M.pos !== 'bl') s.dataset.mpos = M.pos;
    });
    return tp.innerHTML;
  }
  // the master for a format: saved settings over the defaults (the PDF's footer as it was; none on the website)
  function pgMaster(F) {
    var sv = (PGL && PGL.saved && PGL.saved._master && PGL.saved._master[F]) || {}, raw = TR('Portfolio guide|Example pages › Your name in page footers', 'Your Name · ');
    var m = { on: F === 'pdf', name: raw.replace(/\s*[·|•–-]?\s*$/, ''), raw: raw, std: typeof sv.name !== 'string', nm: true, pj: true, pn: true, pos: 'bl' };
    ['on', 'nm', 'pj', 'pn'].forEach(function (k) { if (sv[k] != null) m[k] = !!+sv[k]; });
    if (typeof sv.name === 'string') m.name = sv.name;
    if (/^(bl|bc|br|tl|tc|tr)$/.test(sv.pos || '')) m.pos = sv.pos;
    return m;
  }
  // a type's layout arrived after its pages were drawn: draw them again in place (they look the same)
  function pgRedraw() {
    var page = $('#pd-page'); if (!page) return;
    page.innerHTML = pgDocL(pgP(), pgF()); pgPrev = null; pgApply(S.pg || 0, true);
  }

  // the steps: fixed opening and closing steps around the program's own process
  var PG_OPEN = TD('Portfolio guide|Opening steps', [
    { k: 'start', n: 'Start', h: 'Building your <i>portfolio</i>', secs: [], lead: 'Your best work, organized so a reviewer can see how you think.', body: ['<p>Your resume gets someone to open your portfolio. Your portfolio is what gets you the interview: reviewers want to see your best work, and the whole process behind it.</p>', '<p>Each project is a case study that walks from the problem to the finished result, so expect each one to run many pages or screens.</p>', '<p class="muted">Pick a design type and a format above. The example and the tips change to match.</p>'] },
    { k: 'format', n: 'Website or PDF', h: 'Website or <i>PDF</i>', secs: ['head'], body: ['<p>Most students build a website or a PDF designed in InDesign, and many keep both: a website to share, and a PDF to attach to applications.</p>', '[web: <p><b>Website:</b> put your work on the homepage, not behind a splash screen, with simple navigation: Work, About, Resume.</p>][pdf: <p><b>PDF:</b> design it in InDesign as landscape pages or spreads: a cover, a contents page with numbered projects and page ranges, then each project. Keep the same grid, type and running footer throughout.</p>]', '<p>Under your name, say what you design in one line, like “{intro}”</p>', '<p class="muted">Switch between Website and PDF above to see both.</p>'], ann: [['name', 'Your name'], ['nav', '[web: Work, About, Resume][pdf: Year and portfolio link]'], ['intro', 'What you design, in one line']] },
    { k: 'curate', n: 'Choose your work', h: 'Choose your <i>best</i> work', secs: ['grid'], body: ['<p>Show {count}. A few deep projects beat a long list of quick ones.</p>', '<p>Lead with your strongest project, ideally the one closest to the job you want, and reorder projects for each application.</p>', '<p>Show range, like {rangeTip}, but cut class exercises that don’t show your thinking.[pdf: In a PDF, this is your contents page.]</p>'], ann: [['lead', 'Lead project'], ['range', 'Range of work'], ['relevant', 'Relevant to the role'], ['ongoing', 'Ongoing practice']] },
    { k: 'cover', n: 'Open the case study', h: 'Lead with the <i>headline</i>', secs: ['cover'], body: ['<p>Give each project an opener: a full-page hero image of the final result, the project number and name, and a one-sentence summary. A reviewer should understand the project before they go further.</p>', '<p>Add the facts: your role, timeline, team, tools, and the sponsor or course, often as a small table beside the hero. A category line, like Identity · Print · Motion, tells a reviewer what kind of work follows. On team projects, say exactly what you did.</p>', '<p>Lay out the pages that follow like a product booklet or an editorial magazine: full-bleed images, sometimes with text on top, galleries that show versions and angles, and short blocks of text.</p>'], ann: [['hero', 'Full-page hero image'], ['title', 'Project number and name'], ['sum', 'One-sentence summary'], ['tools', 'Tools and methods'], ['meta', 'Role, timeline, team']] }
  ], {_: {hide: ['k', 'secs', 'done'], n: 'Step name', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight (code)', 'Label']}});
  var PG_CLOSE = TD('Portfolio guide|Closing steps', [
    { k: 'outcome', n: 'Outcome', h: 'Land the <i>outcome</i>', secs: ['outcome'], body: ['<p>Finish with {finalTip}: what changed because of your work, with a number if you have one. It’s the same result you’d put in a resume bullet.</p>', '<p>End the project on a hero image with a short tagline, then add a line of reflection: what you’d do next, or differently.</p>', '<button type="button" class="link see-all" data-action="pg-rs">How to quantify impact, in the resume guide {arrow}</button>'], ann: [['final', 'Final design, in context'], ['tag', 'A short tagline'], ['stat', 'The result'], ['reflect', 'Reflection']] },
    { k: 'about', n: 'About & contact', h: 'Tell them who’s <i>behind it</i>', secs: ['about', 'end'], body: ['<p>Write a short bio in your own voice: what you design, what you care about and what you’re looking for next.</p>', '<p>A friendly photo is welcome here, even though it doesn’t belong on your resume. Add a short version of your education, experience and skills.</p>', '[web: <p>Link your resume PDF, email and LinkedIn, so a reviewer can reach you from any page.</p>][pdf: <p>Close with a final page: your contact details and a QR code to your website, so a printed copy still leads somewhere.</p>]'], ann: [['photo', 'A friendly photo'], ['bio', 'Short bio'], ['cv', 'Education, experience, skills'], ['qr', 'Closing page and QR code']] },
    { k: 'share', n: 'Share it', h: 'Get it <i>ready</i> to send', secs: ['all'], done: true, body: ['<p>Before you send it:</p>', '<ul class="rg-check">[web: <li>{webTip}</li><li>Check it on a phone and in a private browser window</li><li>Test every link, and add alt text to images</li><li>If it’s password-protected, include the password in your application</li>][pdf: <li>Export a compressed PDF under 10 MB for email, and keep a high-resolution version</li><li>Make sure links are clickable and fonts are embedded</li><li>Most student portfolios run 20 to 40 pages; make a shorter version with 2 or 3 projects for applications with a page limit</li><li>Name it <b>Firstname-Lastname-Portfolio.pdf</b></li>]</ul>', '<p>Want feedback? Bring it to a Portfolio Review Night, or email {contactEmail} to set up a meeting.</p>'] }
  ], {_: {hide: ['k', 'secs', 'done'], n: 'Step name', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight (code)', 'Label']}});
  function plainName(v) { return String(v == null ? '' : v).replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&amp;/g, '&'); }
  function pgSteps(P) {
    var mid = P.stages.map(function (st) {
      return { k: st[0], n: plainName(st[1]), h: st[2], secs: [st[0]], body: st[3].map(function (t) { return '<p>' + t + '</p>'; }), ann: st[5], pg: st[6] && typeof st[6] === 'object' ? st[6] : null };
    });
    var bs = blockSteps('portfolio.guide');
    if (bs) { var out = []; bs.forEach(function (st) { if (st.process) out = out.concat(mid); else out.push(st); }); return out; }
    return PG_OPEN.concat(mid, PG_CLOSE);
  }
  var PG = pgSteps(PGP.id);
  function pgOrder() { return $$('#pd-page .rd-sec').map(function (s) { return s.dataset.sec; }); }

  function pgStepHtml(s, i, P, F) {
    var ann = s.ann;
    var html = '<p class="eyebrow">' + (i ? T('Resume guide|Step counter', 'Step') + ' ' + i + T('Resume guide|Step counter, “of”', ' of ') + ((X.STEP_TOTAL || PG.length) - 1) : T('Portfolio guide|First step eyebrow', 'Portfolio guide')) + '</p><h3 class="rg-h" id="pg-h' + i + '">' + s.h + '</h3>' + (s.lead ? '<p class="rg-lead">' + s.lead + '</p>' : '') + s.body.map(function (t) { return tpl(t, P, F); }).join('');
    if (ann) html += '<ol class="rg-ann" aria-label="Parts of this page">' + ann.map(function (a, k) { return '<li><button type="button" data-ann="' + a[0] + '" data-step="' + i + '"><span class="pin">' + (k + 1) + '</span>' + esc(tpl(a[1], P, F)) + '</button></li>'; }).join('') + '</ol>';
    if (s.done) html += '<div class="rg-done"><a class="btn hot magnetic" href="#reviews">' + T('Portfolio guide|Last step › Button 1', 'Portfolio reviews') + ' ' + ARR + '</a><a class="btn" href="#advising">' + T('Portfolio guide|Last step › Button 2', 'Book career advising') + ' ' + ARR + '</a><a class="btn" href="#resume">' + T('Portfolio guide|Last step › Button 3', 'Resume guide') + ' ' + ARR + '</a></div>';
    return html;
  }
  function pgSection() {
    if (X.GUIDE_SLOT) return '<div class="ci-slot"></div>';
    var P = pgP(), F = pgF();
    PG = pgSteps(P);
    return '<div class="rg" id="pg">' +
      '<div class="rg-top" id="pg-top"><div class="rg-count"><span class="eyebrow" id="pg-count" aria-live="polite"></span><div class="rg-bar" aria-hidden="true"><span id="pg-bar"></span></div>' +
      '<div class="rg-prog pg-types" role="group" aria-label="Design type">' + PG_SHOW.map(function (t) { return '<button type="button" data-action="pg-prog" data-p="' + t[0] + '" aria-pressed="' + (pgK() === t[0]) + '" title="' + t[1] + '"><span class="pl-l">' + t[1] + '</span><span class="pl-s">' + t[2] + '</span></button>'; }).join('') + '</div>' +
      '<div class="rg-prog rg-fmt" role="group" aria-label="Portfolio format">' + [['web', 'Website', 'Web'], ['pdf', 'PDF', 'PDF']].map(function (f) { return '<button type="button" data-action="pg-fmt" data-f="' + f[0] + '" aria-pressed="' + (F === f[0]) + '"><span class="pl-l">' + f[1] + '</span><span class="pl-s">' + f[2] + '</span></button>'; }).join('') + '</div></div>' +
      '<ol class="rg-steps" id="pg-steps" aria-label="Jump to a step">' + PG.map(function (s, i) { return '<li><button type="button" data-action="pg-go" data-i="' + i + '"><span class="rg-num">' + String(i).padStart(2, '0') + '</span><span class="rg-lbl">' + esc(plainName(s.n)) + '</span></button></li>'; }).join('') + '</ol></div>' +
      '<div class="rg-body"><div class="rg-flow" id="pg-flow">' + PG.map(function (s, i) { return '<section class="rg-step" id="pg-s' + i + '" data-i="' + i + '" aria-labelledby="pg-h' + i + '">' + pgStepHtml(s, i, P, F) + '</section>'; }).join('') + '</div>' +
      '<div class="rg-stage" id="pg-stage" aria-hidden="true"><div class="rd-page pd-page fmt-' + F + '" id="pd-page">' + pgDocL(P, F) + '</div></div></div>' +
      '</div>';
  }

  var pgPrev = null, pgRO = null, pgTick = false;
  // the pages a step shows, by page id (an added page's own id, or its section): its own list for this format, or its sections
  function pgIdOf(sec) { return sec.dataset.pg || sec.dataset.sec; }
  function pgShows(s, sec, F) {
    var list = s.pg && Array.isArray(s.pg[F || pgF()]) ? s.pg[F || pgF()] : null;
    return list ? list.indexOf(pgIdOf(sec)) > -1 : (s.secs || []).indexOf(sec.dataset.sec) > -1;
  }
  function pgAll(s) { var F = pgF(), list = s.pg && Array.isArray(s.pg[F]) ? s.pg[F] : s.secs || []; return list[0] === 'all'; }
  function pgVisited(i) {
    var seen = {}, secs = $$('#pd-page .rd-sec');
    for (var k = 0; k <= i; k++) secs.forEach(function (sec) { if (pgAll(PG[k]) || pgShows(PG[k], sec)) seen[pgIdOf(sec)] = 1; });
    return seen;
  }
  function pgActive() {
    var steps = $$('#pg .rg-step'); if (!steps.length) return 0;
    var top = $('#pg-top').getBoundingClientRect().bottom, stage = $('#pg-stage'), st = stage.getBoundingClientRect();
    if (getComputedStyle(stage).order === '-1' && st.top < top + 4) top = Math.max(top, st.bottom);
    var line = top + (innerHeight - top) * .35, i = 0;
    steps.forEach(function (el, k) { if (el.getBoundingClientRect().top < line) i = k; });
    return i;
  }
  function renderPG() {
    var root = $('#pg'); if (!root) return;
    pgPrev = null;
    root.style.setProperty('--rgtop', $('#pg-top').offsetHeight + 'px');
    if (pgRO) { pgRO.disconnect(); pgRO = null; }
    if (window.ResizeObserver) {
      pgRO = new ResizeObserver(function () { var r = $('#pg'), tp = $('#pg-top'); if (r && tp) r.style.setProperty('--rgtop', tp.offsetHeight + 'px'); pgCamera(true); });
      pgRO.observe($('#pg-stage')); pgRO.observe($('#pg-top'));
    }
    pgApply(pgActive(), true);
  }
  function pgApply(i, force) {
    if (force) pgFit($('#pd-page'));
    if (!$('#pg')) return;
    i = Math.max(0, Math.min(PG.length - 1, i));
    if (i === pgPrev && !force) return;
    S.pg = i;
    var s = PG[i], F = pgF(), ann = typeof s.ann === 'function' ? s.ann(F) : s.ann;
    $('#pg-count').textContent = i === 0 ? 'Start · ' + (PG.length - 1) + ' steps' : 'Step ' + i + ' of ' + (PG.length - 1);
    $('#pg-bar').style.transform = 'scaleX(' + (i / (PG.length - 1)) + ')';
    $$('#pg-steps button').forEach(function (b) { var k = +b.dataset.i; if (k === i) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); b.classList.toggle('seen', k < i); });
    $$('#pg .rg-step').forEach(function (el) { el.classList.toggle('is-on', +el.dataset.i === i); });
    var cur = $('#pg-steps [aria-current]'), bar = $('#pg-steps');
    if (cur) { var want = cur.offsetLeft - bar.clientWidth / 2 + cur.offsetWidth / 2; bar.scrollTo({ left: Math.max(0, want), behavior: RM ? 'auto' : 'smooth' }); }
    var all = pgAll(s), seen = pgVisited(i), page = $('#pd-page');
    // a step whose pages can't be found (removed, or only in the other format) shows the whole document
    if (!all && i > 0 && !$$('#pd-page .rd-sec').some(function (sec) { return pgShows(s, sec); })) all = true;
    page.classList.toggle('overview', i === 0 || all);
    $$('#pd-page .rd-sec').forEach(function (sec) {
      var id = pgIdOf(sec), on = !all && pgShows(s, sec), wasTodo = sec.classList.contains('todo');
      sec.classList.toggle('todo', !seen[id]);
      sec.classList.toggle('on', on);
      if (on && wasTodo) { sec.classList.remove('write'); void sec.offsetWidth; sec.classList.add('write'); }
    });
    $$('#pd-page [data-k]').forEach(function (el) { el.classList.remove('mk', 'hl'); var p = el.querySelector(':scope > .pin'); if (p) p.remove(); });
    if (ann) ann.forEach(function (a, k) {
      $$('#pd-page .rd-sec.on [data-k="' + a[0] + '"]').forEach(function (el) { el.classList.add('mk'); var p = document.createElement('span'); p.className = 'pin'; p.style.animationDelay = (250 + k * 70) + 'ms'; p.textContent = k + 1; el.insertBefore(p, el.firstChild); });
    });
    pgPrev = i;
    requestAnimationFrame(pgCamera);
  }
  // camera: fit the whole document, or glide in on the page or section being built (works for the long web page and the 2-up PDF pages)
  function pgCamera(instant) {
    var stage = $('#pg-stage'), page = $('#pd-page'); if (!stage || !page) return;
    if (pgRO && !document.body.contains(stage)) { pgRO.disconnect(); pgRO = null; return; }
    var W = stage.clientWidth, H = stage.clientHeight, pw = page.offsetWidth, ph = page.offsetHeight;
    var pdf = page.classList.contains('fmt-pdf');
    var fit = Math.min(W / pw, H / ph) * 0.92, scale = fit, cx = pw / 2, cy = ph / 2;
    var on = $$('#pd-page .rd-sec.on');
    if (page.classList.contains('overview')) {
      // a long document: fit the width and start at the top, rather than shrinking to a sliver
      // at the start, show the top of the document at a readable size; at the end, show all of it
      if (S.pg === 0) { scale = Math.min(W * 0.9 / pw, 1); if (ph * scale > H) cy = (H / 2 - 24) / scale; }
    } else if (on.length) {
      var l = Infinity, t = Infinity, r = -Infinity, b = -Infinity;
      on.forEach(function (el) { l = Math.min(l, el.offsetLeft); t = Math.min(t, el.offsetTop); r = Math.max(r, el.offsetLeft + el.offsetWidth); b = Math.max(b, el.offsetTop + el.offsetHeight); });
      var bw = r - l, bh = b - t;
      scale = Math.max(fit, Math.min(W * (pdf ? 0.9 : 0.97) / (pdf ? bw : bw - 16), H * 0.86 / (bh + 40), 1.45));
      cx = l + bw / 2; cy = t + bh / 2;
      var halfW = W / 2 / scale, halfH = H / 2 / scale;
      if (pw * scale > W) cx = Math.max(halfW - 20 / scale, Math.min(pw - halfW + 20 / scale, cx)); else cx = pw / 2;
      if (ph * scale > H) cy = Math.max(halfH - 20 / scale, Math.min(ph - halfH + 20 / scale, cy)); else cy = ph / 2;
    }
    var tx = W / 2 - cx * scale, ty = H / 2 - cy * scale;
    page.style.transition = instant === true || RM ? 'opacity .22s ease, filter .22s ease' : '';
    page.style.transform = 'translate(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px) scale(' + scale.toFixed(4) + ')';
  }
  // program or format change: rebuild the guide and land on the same step (or the nearest one)
  function pgRebuild() {
    var g = $('#pg'); if (!g) return;
    var key = PG[S.pg || 0] && PG[S.pg || 0].k, idx = S.pg || 0;
    var page = $('#pd-page'); page.classList.add('reprog');
    setTimeout(function () {
      var tmp = document.createElement('div'); tmp.innerHTML = pgSection(); g.replaceWith(tmp.firstChild);
      var ni = -1; PG.forEach(function (s, k) { if (s.k === key) ni = k; });
      if (ni < 0) ni = Math.min(idx, PG.length - 1);
      $('#pd-page').classList.add('reprog');
      renderPG();
      pgGo(ni, true);
      requestAnimationFrame(function () { pgApply(ni, true); requestAnimationFrame(function () { var p = $('#pd-page'); if (p) p.classList.remove('reprog'); }); });
    }, RM ? 0 : 220);
  }
  function pgSetProg(k) {
    if (!pgOk(k) || k === pgK()) return;
    S.pgType = k; store.set('ci-pg-type', k); pgRebuild();
  }
  function pgSetFmt(f) {
    if (f === pgF()) return;
    S.pgFmt = f; store.set('ci-pg-fmt', f); pgRebuild();
  }
  function pgGo(i, instant) {
    var el = $('#pg-s' + Math.max(0, Math.min(PG.length - 1, i))); if (!el) return;
    var top = $('#pg-top').offsetHeight + $('.hdr').getBoundingClientRect().bottom, st = $('#pg-stage');
    if (getComputedStyle(st).order === '-1') top += st.offsetHeight;
    var y = el.getBoundingClientRect().top + scrollY - top + 1;
    if (i === 0) y = $('#pg').getBoundingClientRect().top + scrollY - $('.hdr').getBoundingClientRect().bottom - 16;
    scrollTo({ top: Math.max(0, y), behavior: RM || instant ? 'auto' : 'smooth' });
  }
  on(window, 'scroll', function () {
    if (pgTick || !$('#pg')) return; pgTick = true;
    requestAnimationFrame(function () { pgTick = false; if ($('#pg')) pgApply(pgActive()); });
  }, { passive: true });
  on(window, 'resize', function () { if ($('#pg')) pgApply(pgActive()); });

  return {
    get rgP() { return rgP; },
    get RS_KEYS() { return RS_KEYS; },
    get RS_NAMES() { return RS_NAMES; },
    get RS_PARTS() { return RS_PARTS; },
    get rsLayout() { return rsLayout; },
    get rgPinClear() { return rgPinClear; },
    get rgPins() { return rgPins; },
    get rgDoc() { return rgDoc; },
    get RG() { return RG; },
    get rgStepHtml() { return rgStepHtml; },
    get rgSection() { return rgSection; },
    get renderRG() { return renderRG; },
    get rgSetProg() { return rgSetProg; },
    get rgCamera() { return rgCamera; },
    get rgBullet() { return rgBullet; },
    get rgGo() { return rgGo; },
    get copyText() { return copyText; },
    get PGP() { return PGP; },
    get PG_TYPES() { return PG_TYPES; },
    get PGP_KEY() { return PGP_KEY; },
    get PGT_BASE() { return PGT_BASE; },
    get PGT_HIDE() { return PGT_HIDE; },
    get PF_CUR() { return PF_CUR; }, set PF_CUR(v) { PF_CUR = v; },
    get pfSmartDef() { return pfSmartDef; },
    get pgDocL() { return pgDocL; },
    get pgMaster() { return pgMaster; },
    get PG_OPEN() { return PG_OPEN; },
    get PG_CLOSE() { return PG_CLOSE; },
    get plainName() { return plainName; },
    get pgStepHtml() { return pgStepHtml; },
    get pgSection() { return pgSection; },
    get renderPG() { return renderPG; },
    get pgSetProg() { return pgSetProg; },
    get pgSetFmt() { return pgSetFmt; },
    get pgGo() { return pgGo; }
  };
};
