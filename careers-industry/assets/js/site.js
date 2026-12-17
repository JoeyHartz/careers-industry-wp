/*! Careers & Industry theme: site script. Adapted from the Careers & Industry site prototype. */

/* A REST path, which may carry its own query ('expo/rep?rep=1'), joined to the REST base, which with plain permalinks
   carries one already ('/?rest_route=/ci/v1/'): then the path's '?' becomes '&'. The section scripts reach it as
   A.restUrl(path), account.js as window.ciRestUrl. */
function ciRestUrl(base, path) {
  base = String(base || ''); path = String(path || '');
  return base.indexOf('?') > -1 ? base + path.replace('?', '&') : base + path;
}
window.ciRestUrl = ciRestUrl;

window.CI_SITE = function (CI_IN) {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var FINE = window.matchMedia && matchMedia('(pointer: fine)').matches;
  var store = {
    // a page snapshot draws the page as a first-time visitor sees it, so nothing saved in this browser is read
    get: function (k, d) { if ((CI_IN || window.CI || {}).snapshot) return d; try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  /* Links from feeds and saved content: only web, mail, phone, in-page and same-site addresses (never javascript: or data:). */
  // An address as a browser reads it: tab, newline and CR dropped anywhere, control characters and spaces at the ends, so
  // 'java<tab>script:' is seen as the scheme it is; any other control character, or two slashes or backslashes in any mix
  // at the start (another site), and it isn't used.
  function safeUrl(u) {
    u = String(u == null ? '' : u).replace(/[\t\n\r]/g, '').replace(/^[\u0000- ]+|[\u0000- ]+$/g, '');
    if (/[\u0000-\u001f]/.test(u) || /^[\\/][\\/]/.test(u)) return '';
    return /^(https?:\/\/|mailto:|tel:|#|\/|\?)/i.test(u) || (u && !/^[a-z][a-z0-9+.-]*:/i.test(u)) ? u : '';
  }
  // Wording put in an attribute, escaped once: plain() (T, TR, TD) has already turned < and > into entities (audit S22).
  function attr(v) { return esc(String(v == null ? '' : v).replace(/&lt;/g, '<').replace(/&gt;/g, '>')); }
  var ARR = '<span class="arr" aria-hidden="true">→</span>';
  /* WordPress bridge: page URLs, REST endpoints and live data, printed by the theme (ci_front_data() in inc/setup.php). */
  var CI = CI_IN || window.CI || {}, ROUTES = CI.routes || {}, SITE = CI.site || null, REST = CI.rest || '';
  var QS = (function () { try { return new URLSearchParams(location.search); } catch (e) { return { get: function () { return null; } }; } })();
  function routeUrl(r) {
    var p = String(r || 'home').split('/'), base = ROUTES[p[0]];
    if (!base) return null;
    return base + (p[1] ? '#' + p[1] : '');
  }
  function api(path, opts) {
    opts = opts || {};
    var h = { 'Accept': 'application/json' };
    if (opts.body) h['Content-Type'] = 'application/json';
    if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
    return fetch(ciRestUrl(REST, path), { method: opts.method || 'GET', headers: h, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { var e = new Error(d.message || ('HTTP ' + r.status)); e.data = d; e.status = r.status; throw e; } return d; }); });
  }
  /* Site text: wording edited in the block editor (each section block keeps its own edits). T(key, default) for text,
     TD(key, default) for lists. The defaults below are the wording until someone edits it; tools/site-text.js
     reads them to build the editing screen, so keep each default a plain value. */
  var EDIT = !!CI.editor, VIEW = CI.view || '';
  var BLOCKS = Array.isArray(CI.blocks) && CI.blocks.length ? CI.blocks : null;
  var TXO = {};
  if (BLOCKS) BLOCKS.forEach(function (b) { if (b && b.t) Object.keys(b.t).forEach(function (k) { TXO[k] = b.t[k]; }); });
  if (CI.text) Object.keys(CI.text).forEach(function (k) { TXO[k] = CI.text[k]; });
  function on(t, e, f, o) { if (!EDIT && t) t.addEventListener(e, f, o); }
  function raw(k, d) { return Object.prototype.hasOwnProperty.call(TXO, k) && TXO[k] != null ? TXO[k] : d; }
  /* In the editor, text comes back wrapped in invisible markers so the block can make it editable in place. */
  var KEYLOG = [], MK = '\uE000', MM = '\uE001', ME_ = '\uE002';
  // wording shown here from another page (CI.lock) is edited on that page, so it isn't made editable here
  function mark(s, k, path, d) { if (!EDIT || !CI.mark || (CI.lock && CI.lock[k])) return s; KEYLOG.push({ k: k, path: path, d: d }); return MK + (KEYLOG.length - 1) + MM + s + ME_; }
  var isCode = function (s) { return /^[a-z0-9_#.\-]{0,14}$/.test(s) && !/^\d{2,}$/.test(s); }; // years and other numbers are wording
  function markDeep(v, k, path, d) {
    if (typeof v === 'string') return isCode(v) ? v : mark(v, k, path, d);
    if (Array.isArray(v)) return v.map(function (x, i) { return markDeep(x, k, path.concat(i), d); });
    if (v && typeof v === 'object') { var o = {}; Object.keys(v).forEach(function (x) { o[x] = markDeep(v[x], k, path.concat(x), d); }); return o; }
    return v;
  }
  /* Fills {name} placeholders in a message, e.g. 'Saved {count}' with { count: 3 }. */
  function fill(s, v) { return String(s).replace(/\{(\w+)\}/g, function (m, k) { return Object.prototype.hasOwnProperty.call(v, k) ? v[k] : m; }); }
  // Wording whose original has no markup is plain text: drawn as text, so it can never add a tag (the server cleans it
  // too; this also covers the editor, which draws unsaved wording).
  // (the resume guide's wording takes bold, italic and links even where its original has none: inc/site-text.php)
  var RICH = /^(Resume guide\||Resume\|Section by section)/;
  var hasTag = function (d, k) { return (k && RICH.test(k)) || /<[a-z!\/]/i.test(typeof d === 'string' ? d : JSON.stringify(d)); };
  var plain = function (v) { return typeof v === 'string' ? v.replace(/[ \t]*<br\s*\/?>[ \t]*/gi, ' ').replace(/<\/?(?:b|strong|i|em)>/gi, '').replace(/</g, '&lt;').replace(/>/g, '&gt;') : v; }; // a <br> saved while the field took HTML is a space, and <b>, <strong>, <i>, <em> (no attributes) keep only their words, as in ci_text_plain(); anything else is escaped
  function plainDeep(v) {
    if (typeof v === 'string') return plain(v);
    if (Array.isArray(v)) return v.map(plainDeep);
    if (v && typeof v === 'object') { var o = {}; Object.keys(v).forEach(function (x) { o[x] = plainDeep(v[x]); }); return o; }
    return v;
  }
  // Headings, headlines and eyebrows are never italic: a saved <i> or <em> goes and its words stay (as ci_text_unitalic() does when it is saved)
  function T(k, d) { var v = raw(k, d); if (typeof v !== 'string') return d; if (v !== d && /Heading|Headline|Eyebrow/i.test(k.split('|').slice(1).join('|'))) v = v.replace(/<\/?(?:i|em)(?:\s[^>]*)?>/gi, ''); return mark(hasTag(d, k) ? v : plain(v), k, null, d); }
  function TR(k, d) { var v = raw(k, d); return typeof v === 'string' ? (hasTag(d, k) || /^(https?:|mailto:|#|\/)/.test(d) ? v : plain(v)) : d; }
  function TD(k, d) { var v = raw(k, d); v = (Array.isArray(d) ? Array.isArray(v) : typeof v === typeof d) ? v : d; if (v !== d && !hasTag(d, k)) v = plainDeep(v); return EDIT && CI.mark ? markDeep(v, k, [], d) : v; }
  var DAY = 86400000;
  var today = new Date(); today.setHours(0, 0, 0, 0);

  /* ================= DATA ================= */
  /* Live feed: same source, fields and rules as the WordPress job board block */
  var FEED = CI.feedRaw || 'https://raw.githubusercontent.com/JoeyHartz/design-job-board-feed/main/postings.json';
  var PROG_KEY = { 'Industrial Design': 'ID', 'Graphic Design': 'GD', 'UI/UX & Digital Product': 'UX', 'ID + GD': 'Both' };
  function isoDay(off) { var d = new Date(today.getTime() + off * DAY); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function parseD(v) { if (!v) return null; var p = String(v).slice(0, 10).split('-'); if (p.length < 3) return null; var d = new Date(+p[0], +p[1] - 1, +p[2]); return isNaN(d) ? null : d; }
  function fmtD(d) { return d ? d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : ''; }
  /* Sample listings in the feed's own format, used only when the feed can't be reached (e.g. inside the Claude preview) */
  var SAMPLE = [
    ['Industrial Design Intern, Summer 2027', 'MillerKnoll', 'Zeeland, MI', 'Industrial Design', 'Internship', 'Midwest', 'Summer 2027 · 12 weeks', '$24–28/hr', '', 1, 12],
    ['Packaging Design Co-op', 'TricorBraun', 'Chicago, IL', 'ID + GD', 'Co-op', 'Chicago area', 'Spring 2027', '', '', 2, 30],
    ['UX Design Intern', 'Northline Health', 'Chicago, IL · Hybrid', 'UI/UX & Digital Product', 'Internship', 'Chicago area', 'Summer 2027', '$26/hr', '', 3, null],
    ['Junior Brand Designer', 'Field & Form Studio', 'Chicago, IL', 'Graphic Design', 'Entry-level', 'Chicago area', 'Full-time', '$58–64k', '', 4, null],
    ['Product Design Intern, Sporting Goods', 'Wilson Sporting Goods', 'Chicago, IL', 'Industrial Design', 'Internship', 'Chicago area', 'Summer 2027', '', '', 5, 9],
    ['Industrial Design Intern', 'Fortune Brands Innovations', 'Deerfield, IL', 'Industrial Design', 'Internship', 'Chicago area', 'Summer 2027', '', '', 6, null],
    ['Graphic Design Intern', 'Innovative Marketing Solutions', 'Champaign, IL', 'Graphic Design', 'Internship', 'Midwest', 'Spring 2027 · part-time', '', 'Local. Works around a class schedule.', 8, null],
    ['Product Designer I', 'Prairie Software', 'Remote (US)', 'UI/UX & Digital Product', 'Entry-level', 'Remote', 'Full-time', '$78–90k', '', 9, null],
    ['Motion & Brand Designer', 'Northwind Agency', 'Brooklyn, NY', 'Graphic Design', 'Entry-level', 'Elsewhere in US', 'Full-time', '', '', 13, null],
    ['Design Intern, Consumer Products', 'Halden Design', 'Copenhagen, Denmark', 'ID + GD', 'Internship', 'International', 'Fall 2027 · 6 months', '', 'Check work-authorization requirements before applying.', 15, 40],
    ['Exhibition Graphics Assistant', 'Krannert Art Museum', 'Champaign, IL · On campus', 'Graphic Design', 'Internship', 'Midwest', 'Spring 2027', '$15/hr', '', 18, null],
    ['Associate Industrial Designer', 'Kessler Appliance Group', 'Milwaukee, WI', 'Industrial Design', 'Entry-level', 'Midwest', 'Full-time', '$62–70k', '', 21, null],
    ['UI Design Intern, Mobile', 'Lumen Bank', 'Remote', 'UI/UX & Digital Product', 'Internship', 'Remote', 'Summer 2027', '', '', 24, null],
    ['CMF Design Intern', 'Arbor Outdoor Co.', 'Minneapolis, MN', 'Industrial Design', 'Internship', 'Midwest', 'Summer 2027', '', '', 11, -2]
  ].map(function (r) {
    return { title: r[0], company: r[1], location: r[2], program: r[3], type: r[4], region: r[5], term: r[6], pay: r[7], note: r[8], found: isoDay(-r[9]), apply_by: r[10] == null ? '' : isoDay(r[10]), link: 'https://illinois.joinhandshake.com' };
  });
  var JOBS = [], FEED_STATE = 'loading', FEED_NEW = 0;
  function normalize(list) {
    return list.map(function (p) {
      var f = parseD(p.found), d = parseD(p.apply_by);
      return { key: [p.link || '', p.title || '', p.company || '', p.location || ''].join('|'), title: p.title || '', company: p.company || '', location: p.location || '',
        program: p.program || 'ID + GD', disc: PROG_KEY[p.program] || 'Both', type: p.type || 'Position', region: p.region || '',
        term: p.term || '', pay: p.pay || '', benefits: p.benefits || '', note: p.note || '', link: safeUrl(p.link), found: f, applyBy: d,
        isNew: !!(f && (today - f) <= 7 * DAY), daysLeft: d ? Math.round((d - today) / DAY) : null };
    }).filter(function (j) { return !(j.applyBy && j.applyBy < today); })
      .sort(function (a, b) { return ((b.found || 0) - (a.found || 0)) || a.company.localeCompare(b.company); })
      .map(function (j, i) { j.id = i; return j; });
  }
  var feedStarted = false;
  function loadFeed() {
    if (feedStarted) return; feedStarted = true;
    var settled = false;
    function finish(list, state) {
      if (settled) return; settled = true; clearTimeout(timer);
      JOBS = normalize(list); FEED_STATE = state;
      FEED_NEW = JOBS.filter(function (j) { return j.isNew; }).length;
      onFeed();
    }
    var fail = function () { if (CI.demo) finish(SAMPLE, 'sample'); else finish([], 'error'); };
    var timer = setTimeout(fail, 12000);
    try {
      // the site's own copy, cached by the browser for the 5 minutes the server allows; the raw feed only without WordPress
      // (the server already falls back to its last good copy, and visitors' browsers shouldn't call GitHub directly)
      // while Coming Soon mode is on, the list is for people let in: send the REST nonce, so WordPress knows who is asking
      var h = {};
      if (CI.nonce) h['X-WP-Nonce'] = CI.nonce;
      var get = function (u) { return (ACCT.soon && CI.nonce ? fetch(u, { credentials: 'same-origin', headers: h }) : fetch(u)).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); };
      (REST ? get(REST + 'jobs') : get(FEED))
        .then(function (data) { if (Array.isArray(data)) finish(data, 'live'); else fail(); })
        .catch(fail);
    } catch (e) { fail(); }
  }
  var TAGL = { ID: 'ID', GD: 'GD', UX: 'UI/UX', Both: 'ID+GD' };

  var PAGE_KIND = { workshops: 'workshop', speakers: 'speaker', exhibitions: 'exhibition', reviews: 'review', 'field-trips': 'trip', expo: 'expo' };
  var EVENTS = (CI.events ? CI.events.map(function (x) { return [x.date, x.time, x.t, x.loc, x.aud || 'SP', x.desc, PAGE_KIND[x.page] || '', x.url || '', x.type || '', x.id || '', x.ts || 0, !!x.signup, x.rev || '', x.dates || [], x.more || 0]; }) : [
    ['2026-11-12', '4–5:30 pm', 'Resume & LinkedIn Lab', 'Online', 'S', 'A hands-on session with FAA Career Services. Bring a draft resume.', 'workshop'],
    ['2026-11-18', '5–6 pm', 'Alumni Panel: Life in a Product Studio', 'Art & Design Building, Room 145', 'S', 'Recent ID and GD alumni talk about their first two years in industry.', 'speaker'],
    ['2026-12-02', '12–1 pm', 'Sponsored Project Showcase', 'Art & Design Building Atrium', 'SP', 'Final presentations from this semester’s sponsored studio projects.', 'exhibition'],
    ['2026-12-09', '3–4 pm', 'Internship Credit Info Session', 'Online', 'S', 'How to set up a proposal and register for credit before spring.', 'workshop'],
    ['2027-01-27', '6–8 pm', 'Portfolio Review Night', 'Art & Design Building, Room 302', 'S', 'Spring review before the career fair. Sign up for a 20-minute slot.', 'review'],
    ['2027-02-10', '10 am–3 pm', 'FAA Spring Career & Internship Fair', 'Illini Union, Rooms A–C', 'SP', 'Meet employers hiring for internships and full-time design roles.', 'fair'],
    ['2027-02-24', 'Bus departs 1 pm', 'Graphic Design Studio Visits', 'Chicago', 'S', 'Tour three Chicago design studios with Graphic Design faculty.', 'trip'],
    ['2027-03-10', 'All day', 'Industrial Design Open Studio', 'Art & Design Building, ID studios', 'SP', 'Juniors and seniors share studio work and prototypes with industry guests.', 'exhibition'],
    ['2027-04-07', '5–7 pm', 'Senior Show Preview for Employers', 'Krannert Art Museum', 'P', 'An early look at the BFA exhibition, with time to meet graduating seniors.', 'exhibition'],
    ['2027-04-21', '4–5 pm', 'Negotiating Your First Offer', 'Online', 'S', 'Salary data, benefits and how to respond to an offer.', 'workshop']
  ]).map(function (r, i) {
    var dt = new Date(r[0] + 'T12:00:00');
    return { id: i, dt: dt, time: r[1], t: r[2], loc: r[3], aud: r[4], desc: r[5], kind: r[6] || '', url: r[7] || '', type: r[8] || '', ekey: r[9] || '', ts: r[10] || 0, signup: !!r[11], rev: r[12] || '', dates: r[13] || [], more: r[14] || 0,
      mon: dt.toLocaleDateString('en-US', { month: 'short' }), day: dt.getDate(),
      monthLong: dt.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
      dow: dt.toLocaleDateString('en-US', { weekday: 'long' }) };
  });
  var AUDL = { S: 'Students', P: 'Partners', SP: 'Students & partners' };
  // the Expo's entry (type expo, S11) is for the Fairs & Events list only: the home page's lists keep to Events
  var upcoming = EVENTS.filter(function (e) { return e.dt >= today && e.type !== 'expo'; });
  if (!upcoming.length && !CI.events) upcoming = EVENTS.slice(-3);

  var MODES = TD('Internship credit|What can count', ['Internships', 'Commissions', 'Community collaborations', 'Corporate partnerships', 'Exchange programs', 'Exhibitions and expositions', 'Fellowships', 'Lab or studio work', 'Student organizations', 'Summer jobs', 'Travel', 'Workshops'], 'One per line');
  var OUTCOMES = (SITE && SITE.pathways && SITE.pathways.some(function (o) { return o[3].length; })) ? SITE.pathways.filter(function (o) { return o[3].length || o[4].length; }) : [['Graphic Design', 'BFA', ['Brand designer', 'UX/UI designer', 'Art director', 'Motion designer'], [['Brand & identity', ['Brand designer', 'Visual identity designer', 'Brand identity designer', 'Brand strategist', 'Brand experience designer', 'Packaging designer', 'Brand marketing designer']], ['Advertising & marketing', ['Graphic designer', 'Junior art director', 'Art director', 'Creative director', 'Marketing designer', 'Campaign designer', 'Social media designer', 'Email designer', 'Presentation designer', 'Copywriter and designer']], ['Digital, UI/UX & product', ['UI designer', 'UX designer', 'Product designer', 'Visual designer', 'Interaction designer', 'Web designer', 'Design systems designer', 'Accessibility designer', 'UX researcher']], ['Editorial & publishing', ['Editorial designer', 'Publication designer', 'Book designer', 'Book cover designer', 'Magazine designer', 'Layout designer', 'Newsroom graphics designer']], ['Type & lettering', ['Type designer', 'Lettering artist', 'Typographer', 'Font production designer']], ['Motion, film & media', ['Motion designer', 'Motion graphics artist', 'Animator', 'Title designer', 'Broadcast designer', 'Video editor', '3D artist']], ['Environmental & experiential', ['Environmental graphic designer', 'Wayfinding designer', 'Exhibit designer', 'Signage designer', 'Experiential designer', 'Retail and visual merchandising designer', 'Event designer']], ['Illustration & information', ['Illustrator', 'Information designer', 'Data visualization designer', 'Infographic designer', 'Icon designer', 'Map designer']], ['Production & print', ['Production artist', 'Prepress specialist', 'Print production manager', 'Packaging production artist', 'Digital production designer']], ['Leadership & independent work', ['Senior designer', 'Design lead', 'Design manager', 'Design director', 'Creative operations manager', 'Design strategist', 'Freelance designer', 'Studio founder', 'Design educator']]], ['Branding and design agencies', 'Advertising agencies', 'In-house corporate design teams', 'Tech and software', 'Publishing', 'News and journalism', 'Film, TV and streaming', 'Video games', 'Music and live events', 'Consumer packaged goods', 'Food and beverage', 'Retail and e-commerce', 'Fashion and beauty', 'Sports and athletics', 'Healthcare and pharma', 'Financial services', 'Higher education', 'Nonprofits and cultural organizations', 'Museums and exhibitions', 'Government and civic services', 'Architecture and real estate', 'Hospitality and travel', 'Print and packaging production', 'Freelance and independent studios']], ['Industrial Design', 'BFA', ['Product designer', 'CMF designer', 'Design researcher', 'Medical device designer'], [['Product design', ['Industrial designer', 'Product designer', 'Consumer product designer', 'Housewares designer', 'Furniture designer', 'Lighting designer', 'Toy designer', 'Sporting goods designer', 'Consumer electronics designer', 'Structural packaging designer', 'Packaging designer']], ['Soft goods & footwear', ['Footwear designer', 'Soft goods designer', 'Bag and accessories designer', 'Outdoor gear designer', 'Technical designer', 'Apparel product developer']], ['CMF & trends', ['CMF designer', 'Color and materials designer', 'Trend forecaster', 'Materials specialist', 'Textile designer', 'Finish and surface designer']], ['Engineering & manufacturing', ['Design engineer', 'CAD designer', 'Mechanical designer', 'Product development engineer', 'Product developer', 'Sourcing and development specialist', 'Prototyping specialist', 'Model maker']], ['Visualization', ['3D visualization artist', 'Rendering specialist', 'Concept artist', 'Digital sculptor', '3D artist']], ['Transportation & mobility', ['Transportation designer', 'Automotive exterior designer', 'Automotive interior designer', 'Clay modeler', 'Micromobility designer', 'Aircraft interior designer']], ['Medical, health & accessibility', ['Medical device designer', 'Human factors specialist', 'Ergonomics specialist', 'Assistive technology designer', 'Healthcare experience designer']], ['Research & strategy', ['Design researcher', 'UX researcher', 'Design strategist', 'Innovation consultant', 'Service designer', 'Product strategist']], ['Digital & interaction', ['UX designer', 'UI designer', 'Interaction designer', 'AR and VR designer', 'Connected product designer']], ['Spaces & experiences', ['Exhibit designer', 'Retail fixture designer', 'Point-of-purchase display designer', 'Experiential designer', 'Set and prop designer', 'Environmental designer']], ['Leadership & independent work', ['Senior industrial designer', 'Lead designer', 'Design manager', 'Design director', 'Product manager', 'Creative director', 'Freelance designer', 'Studio founder', 'Design educator']]], ['Consumer products', 'Housewares and kitchen appliances', 'Consumer electronics', 'Smart home and connected devices', 'Furniture and interiors', 'Lighting', 'Toys and juvenile products', 'Sporting goods and outdoor', 'Footwear and apparel', 'Bags and accessories', 'Beauty and personal care', 'Pet products', 'Medical devices and healthcare', 'Automotive and transportation', 'Aerospace and aviation', 'Agriculture and heavy equipment', 'Industrial and commercial equipment', 'Tools and hardware', 'Packaging', 'Retail fixtures and displays', 'Exhibits and museums', 'Design and innovation consultancies', 'Contract manufacturing and product development', 'Materials and plastics suppliers', 'Freelance and independent studios']]];
  // each list falls back to empty: site data cached by an older plugin may not have it (the strip came in 1.47.0)
  var PARTNERS = SITE ? (SITE.strip || []) : ['MillerKnoll', 'TricorBraun', 'Fortune Brands Innovations', 'Wilson Sporting Goods', 'Innovative Marketing Solutions'];
  var EMPLOYERS = SITE ? (SITE.employers || []) : [], COMMUNITY = SITE ? (SITE.community || []) : [], ALUMNI = SITE ? (SITE.alumni || []) : [];
  var WAYS = TD('Partner with us|Every way in, by time', [
    [1, 'A few minutes', 'Post a role.', 'Share internships and full-time roles with ID and GD students and recent graduates.', 'Post a position', 'Recruiting'],
    [2, 'A day', 'Host a table at a fair.', 'The College of Fine & Applied Arts (FAA) Spring Career & Internship Fair on campus, or the Illinois Design Expo in Chicago.', 'Request a table', 'Career fair'],
    [3, 'A semester', 'Sponsor a studio project.', 'Bring a brief to a semester-long studio course. Receive 10 to 16 researched concepts, a final presentation and a process book.', 'Propose a project', 'Sponsored studio project'],
    [4, 'A year', 'Become a Studio Partner.', 'One sponsored studio project a year, first choice of fair tables, and invitations to critique student work.', 'Discuss this level', 'Sponsorship / giving'],
    [5, 'Several years', 'Become a Program Partner.', 'Fund a named scholarship or lab, collaborate on research over several years, and work with one contact in Industry Relations.', 'Discuss this level', 'Sponsorship / giving']
  ], ['Commitment (1–5)', 'Time', 'Headline', 'Text', 'Button label', 'Contact form topic']);
  var PROJ_STEPS = TD('Partner with us|Sponsored studios › Timeline', [['Months before', 'Brief', 'Shape a brief with faculty.'], ['Week 1', 'Kickoff', 'Present the challenge to students.'], ['Weeks 2–6', 'Research', 'Field research and concept directions.'], ['Week 8', 'Midterm review', 'Give feedback on concepts.'], ['Week 15', 'Final presentation', 'Prototypes and process books.']], ['When', 'Step', 'Detail']);
  var PROJECTS = TD('Partner with us|Sponsored studios › Example projects', [['Wearables for first responders', 'Industrial Design · Junior studio', 0], ['Wayfinding for a public library', 'Graphic Design · Senior studio', 1], ['Community garden signage', 'Graphic Design · Community partner studio', 2]], ['Project', 'Program and studio', 'Picture style (0, 1 or 2)']);
  var PATH = TD('Home|The path, year by year › Years', [
    ['First year', 'Explore.', 'Book a career advising appointment to talk through your interests. See what designers do day to day on Pathways, and go to a guest speaker talk.', 'Book advising', 'advising', 'Yr 1'],
    ['Second year', 'Build your portfolio.', 'Use the portfolio and resume guides for your program, then get feedback at a portfolio review with faculty and working designers.', 'Portfolio guidance', 'portfolio', 'Yr 2'],
    ['Third year', 'Get an internship.', 'Find one on the job board, and earn up to 4 credit hours for it with a faculty supervisor.', 'Credit steps', 'credit', 'Yr 3'],
    ['Fourth year', 'Meet employers.', 'Go to the FAA Spring Career & Internship Fair and the Illinois Design Expo in Chicago, and check the job board, updated every weekday.', 'Open roles', 'jobs', 'Yr 4'],
    ['After Illinois', 'Stay involved.', 'Send us an update, review portfolios, speak on a panel, mentor students or hire new graduates.', 'Ways to help', 'alumni', 'Alum']
  ], ['When', 'Headline', 'Text', 'Button label', 'Button goes to (page)', 'Short label on the year meter']);
  var INTERESTS = (SITE && SITE.interests && SITE.interests.length) ? SITE.interests : ['Recruiting', 'Sponsored studio project', 'Career fair', 'Sponsorship / giving', 'Mentoring (alumni)', 'Other'];
  var HINTS = { 'Recruiting': 'Role title, location, start date, and which programs you’d like to reach.', 'Sponsored studio project': 'A sentence or two about the challenge and your preferred semester.', 'Career fair': 'Which fair, and how many representatives you plan to bring.', 'Sponsorship / giving': 'The level you’re considering, or what you’d like to support.', 'Mentoring (alumni)': 'Your program, graduation year, and how you’d like to help.', 'Other': 'Tell us anything. We’ll route it to the right person.' };
  if (SITE && SITE.hints) Object.keys(SITE.hints).forEach(function (k) { if (SITE.hints[k]) HINTS[k] = SITE.hints[k]; });
  var FOLLOWUP = (SITE && SITE.followup) || 'within three business days';
  var INTENTS = TD('Quick find|Suggestions on the home page', [
    ['Find an internship or job', 'jobs', 'Student'], ['Get credit for an internship', 'credit', 'Student'], ['Check if I can earn credit', 'credit', 'Student'],
    ['Prepare for a career fair', 'events', 'Student'], ['Book a one-on-one portfolio review', 'advising', 'Student'], ['Improve my portfolio', 'portfolio', 'Student'],
    ['Improve my resume', 'resume', 'Student'], ['Book career advising', 'advising', 'Student'], ['See where graduates work', 'pathways', 'Anyone'],
    ['Post a role', 'contact', 'Partner', 'Recruiting'], ['Sponsor a studio project', 'partners', 'Partner'], ['Reserve a career fair table', 'contact', 'Partner', 'Career fair'],
    ['Become an annual partner', 'partners', 'Partner'], ['Mentor a student', 'contact', 'Alumni', 'Mentoring (alumni)'], ['Learn about the Illinois Design Expo', 'expo', 'Anyone'], ['Find a workshop', 'workshops', 'Student'], ['Hear a guest speaker', 'speakers', 'Student'], ['Visit a design studio', 'field-trips', 'Student'], ['Find a portfolio review night', 'reviews', 'Student'], ['Recruit Illinois designers', 'employers', 'Partner'], ['Host an intern at a nonprofit', 'community', 'Partner'], ['Send an alumni update', 'alumni', 'Alumni'], ['Contact Industry Relations', 'contact', 'Anyone']
  ], ['Suggestion', 'Goes to (page)', 'Who it’s for', 'Contact form topic (optional)']);
  /* Central time 'YYYY-MM-DD HH:MM' to a timestamp (US daylight time: second Sunday of March to first Sunday of November). */
  function centralTs(v) {
    var m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{1,2}):(\d{2}))?/); if (!m) return 0;
    var y = +m[1], mo = +m[2] - 1, d = +m[3], h = +(m[4] || 0), mi = +(m[5] || 0);
    var sun = function (month, nth) { var f = new Date(Date.UTC(y, month, 1)).getUTCDay(); return 1 + ((7 - f) % 7) + 7 * (nth - 1); };
    var md = mo * 100 + d, a = 200 + sun(2, 2), b = 1000 + sun(10, 1);
    var dst = (md > a && md < b) || (md === a && h >= 2) || (md === b && h < 2);
    return Date.UTC(y, mo, d, h + (dst ? 5 : 6), mi);
  }
  var FAIR_AT = TR('Fairs & events|The spring fair › Date and start time (Central, YYYY-MM-DD HH:MM)', '2027-02-10 10:00');
  var FAIR_TS = centralTs(FAIR_AT) || Date.UTC(2027, 1, 10, 16, 0, 0);

  /* ================= STATE ================= */
  var S = {
    prog: 'all', level: 'all', region: 'all', jq: '', savedOnly: false, page: 1, per: 25,
    saved: store.get('ci-saved-roles-v2', []), remind: store.get('ci-remind', []), rg: 0, rgEx: 0, rgProg: store.get('ci-rg-prog', 'id'), pgFmt: store.get('ci-pg-fmt', 'web'), pgType: store.get('ci-pg-type', null), xyz: store.get('ci-xyz', ['', '', '']),
    evAud: 'All', fairTab: 'students', faq: 0, elig: [false, false, false],
    advisor: 0, week: 0, slot: null, booked: null, interest: 'Recruiting', sent: null
  };
  /* Accounts (Core plugin): signed-in people keep saved roles, tracked applications and event sign-ups on their account. */
  var ME = CI.me || null, ACCT = CI.acct || {};
  /* Saved roles on a shared computer (audit S6): this browser's list ('ci-saved-roles-v2') goes into an account only when it
     was saved signed out. Who it belongs to ('ci-saved-roles-who') is one of: '' (nobody: a signed-out page keeps it, a
     signed-in one doesn't take it), 'anon' (saved signed out: the next account to sign in with an empty list takes it),
     'pend:<id>' (being brought into account <id>: until syncSaved() succeeds, that account's next signed-in page tries again,
     any other account's clears it, and so does a signed-out page) and 'acct' (an account's: the next signed-out page clears
     it, so the next person neither sees it nor carries it into their account). Takes the account's list (null when signed
     out), this browser's list, who saved it and the account signed in (0 when none); returns the list to use, whether to
     post it to the account, and who it belongs to now. */
  function savedLoad(acct, local, who, id) {
    var pend = String(who).indexOf('pend') === 0;
    if (!acct) return who === 'acct' || pend ? { saved: [], sync: false, who: '' } : { saved: local, sync: false, who: who };
    if (acct.length) return { saved: acct.slice(), sync: false, who: 'acct' };
    var mine = who === 'anon' || who === 'pend:' + id ? local : [];
    return { saved: mine, sync: mine.length > 0, who: mine.length ? 'pend:' + id : 'acct' };
  }
  if (ME) { ME.saved = (ME.saved || []).filter(Boolean); ME.signups = ME.signups || {}; ME.tracked = ME.tracked || []; }
  (function () {
    var was = store.get('ci-saved-roles-who', ''), st = savedLoad(ME ? ME.saved : null, S.saved.filter(Boolean), was, ME ? ME.id : 0);
    S.saved = st.saved;
    if (ME || st.who !== was) { store.set('ci-saved-roles-v2', S.saved); store.set('ci-saved-roles-who', st.who); }
    if (st.sync) syncSaved(); // first sign-in: bring the roles saved here while signed out into the account
  })();
  function syncSaved() { if (ME) api('me/saved', { method: 'POST', body: { saved: S.saved } }).then(function () { store.set('ci-saved-roles-who', 'acct'); }).catch(function () { toast(TR('Messages|Saved jobs › Couldn’t save', 'Couldn’t save this role. Try again, and if it keeps happening, contact Industry Relations.')); }); }
  /* The address to come back to after signing in, without a Reviewer's link (?r=&t=) or a Session Survey link's
     signature (?survey=&w=&t=), so no token travels through the sign-in and NetID redirects (audit S21). */
  function signinBack(href) {
    try {
      var u = new URL(href), keys = ['r', 't', 'survey', 'w'];
      if (!keys.some(function (k) { return u.searchParams.has(k); })) return href;
      keys.forEach(function (k) { u.searchParams.delete(k); });
      return u.href;
    } catch (e) { return href; }
  }
  function signinHref() { return (ACCT.signin || '#') + ((ACCT.signin || '').indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(signinBack(location.href)); }
  function trackHref(key) { var id = ME && ME.trackedIds ? ME.trackedIds[key] : ''; return (ACCT.account || '') + (id ? '#app-' + id : '#apps'); }
  function trackBtn(j, id) { var on = ME && ME.tracked.indexOf(j.key) > -1; return on ? '<a class="btn" href="' + esc(trackHref(j.key)) + '" title="See it in your application tracker">Tracking ✓</a>' : '<button class="btn" type="button" data-action="track" data-id="' + id + '">Track application</button>'; }
  function trackJob(j, btn) {
    if (!ME) return;
    if (btn) btn.disabled = true;
    api('me').then(function (d) {
      var apps = d.apps || [];
      var had = apps.filter(function (a) { return a.key === j.key; })[0];
      if (had) { // tracked already (in another tab, say): the button becomes the link to it, as after adding
        if (ME.tracked.indexOf(j.key) < 0) ME.tracked.push(j.key);
        ME.trackedIds = ME.trackedIds || {}; ME.trackedIds[j.key] = had.id;
        if (btn) btn.outerHTML = trackBtn(j, btn.dataset.id);
        toast(TR('Messages|Tracker › Already there', 'Already in your tracker.')); return;
      }
      var nid = 'a' + Date.now().toString(36);
      apps.unshift({ id: nid, key: j.key, title: j.title, company: j.company, link: j.link || '', stage: 'applied', date: isoDay(0), notes: '' });
      return api('me/apps', { method: 'POST', body: { apps: apps } }).then(function () {
        ME.tracked.push(j.key); ME.trackedIds = ME.trackedIds || {}; ME.trackedIds[j.key] = nid;
        if (btn) btn.outerHTML = trackBtn(j, btn.dataset.id);
        toast(TR('Messages|Tracker › Added', '<b>Added to your tracker.</b>') + ' <a href="' + esc(trackHref(j.key)) + '">' + TR('Messages|Tracker › See it', 'See it') + '</a>');
      });
    }).catch(function (e) { if (btn) btn.disabled = false; toast(esc(e.message || TR('Messages|Tracker › Couldn’t add', 'Couldn’t add this to your tracker. Try again, and if it keeps happening, contact Industry Relations.'))); });
  }
  function evSignupKey(e) { return e.ekey + ':' + e.ts; }
  function evSignup(e, cls) {
    if (!e.signup || !e.ekey || !e.ts || e.ts * 1000 < Date.now() || !ACCT.visible) return '';
    var small = cls.indexOf('btn') < 0;
    if (!ME) return '<a class="' + (small ? 'remind' : cls) + '" href="' + esc(signinHref()) + '">Sign in to sign up</a>';
    if (!ME.canEvents) return '';
    var st = ME.signups[evSignupKey(e)] || '';
    var label = st === 'confirmed' ? '✓ Signed up' : st === 'waitlist' ? '✓ On the waitlist' : 'Sign up';
    return '<button class="' + (small ? 'remind' : cls) + '" type="button" data-action="ev-signup" data-key="' + esc(e.ekey) + '" data-ts="' + e.ts + '" aria-pressed="' + (!!st) + '"' + (st ? ' title="Cancel your sign-up"' : '') + '>' + label + '</button>';
  }
  /* An Event's own page (inc/event-page.php) prints a mount while sign-up is open: it holds the lists' button, full size (P11). */
  function fillEvSignups() {
    $$('[data-ev-signup]').forEach(function (m) { m.innerHTML = evSignup({ ekey: m.dataset.key, ts: +m.dataset.ts, signup: true }, 'btn solid'); });
  }
  /* An Event's own page with booking (inc/event-page.php) prints a mount for its Review Event's booking area: the Review
     Event section draws its core there (assets/js/sections/review-event.js), once; the section keeps it up to date. An
     empty one (no booking area, nothing to say) stays hidden. */
  function fillEvBooking() {
    $$('[data-ev-booking]').forEach(function (m) {
      if (m.hasAttribute('data-drawn')) return;
      m.setAttribute('data-drawn', '');
      var html = renderSection({ s: 'reviews.event', c: 1, rev: m.getAttribute('data-rev') || '' });
      m.innerHTML = html;
      m.hidden = !html.trim();
    });
  }
  function evSignupClick(a) {
    var key = a.dataset.key, ts = +a.dataset.ts, k = key + ':' + ts, st = ME && ME.signups[k];
    var ev = EVENTS.filter(function (x) { return x.ekey === key && +x.ts === ts; })[0] || { t: (a.closest('[data-ev-signup]') && CI.page && CI.page.title) || 'this event' }; // an Event's own page has no list: its title is the page's
    if (st && !window.confirm('Cancel your sign-up for ' + ev.t + '?')) return;
    $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = true; });
    api('signups', { method: 'POST', body: { key: key, ts: ts, cancel: !!st } }).then(function (d) {
      ME.signups = d.signups || {};
      var now = ME.signups[k];
      toast(st ? TR('Messages|Event sign-up › Cancelled', 'Sign-up canceled.') : now === 'waitlist' ? TR('Messages|Event sign-up › Waitlist', '<b>You’re on the waitlist.</b> We’ll email you if a spot opens.') : TR('Messages|Event sign-up › Signed up', '<b>You’re signed up.</b> A confirmation is on its way to your email.'));
      $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = false; b.setAttribute('aria-pressed', String(!!now)); b.textContent = now === 'confirmed' ? '✓ Signed up' : now === 'waitlist' ? '✓ On the waitlist' : 'Sign up'; if (now) b.title = 'Cancel your sign-up'; else b.removeAttribute('title'); });
    }).catch(function (e) {
      $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = false; });
      toast(esc(e.message || TR('Messages|Event sign-up › Couldn’t sign up', 'Couldn’t sign you up. Try again, and if it keeps happening, contact Industry Relations.')));
    });
  }

  /* ================= HELPERS ================= */
  function tag(d) { return '<span class="tag t-' + d + '">' + TAGL[d] + '</span>'; }
  function dlText(j) { return j.applyBy ? 'Apply by ' + fmtD(j.applyBy) : 'Rolling'; }
  function urgent(j) { return j.daysLeft != null && j.daysLeft <= 14; }
  function pageHead(num, aud, title, lede, lede2, after) { // after: HTML drawn after the ledes (Community's intro button), none when empty
    if (/^\d+$/.test(num)) { PAGE_NUM = num; SEC_N = 0; }
    if (CI.page) { if (CI.page.title) title = CI.page.title; if (CI.page.lede && !BLOCKS) lede = CI.page.lede; }
    return '<section class="wrap phead"><div class="crumbs"><a href="#home">Home</a><span aria-hidden="true">/</span><span>' + esc(title) + '</span></div>' +
      '<p class="eyebrow">' + num + ' · ' + esc(aud) + '</p><h1><span class="ovf"><span>' + esc(title) + '</span></span></h1><p class="lede">' + esc(lede) + '</p>' + (lede2 ? '<p class="lede">' + esc(lede2) + '</p>' : '') + (after || '') + '</section>';
  }
  // a section set to leave out its heading (it sits under heading blocks on a page built from blocks) draws only its body
  var BODY_ONLY = false;
  function split(num, h2, body, extra) {
    // a feature (1.29.0) draws only its live part: its heading and intro are ordinary blocks around it
    if (CORE) return '<div class="split ci-core' + (extra || '') + '"><div class="body">' + body + '</div></div>';
    if (BODY_ONLY || CI.bodyOnly) return '<div class="wrap"><div class="split ci-body-only' + (extra || '') + '"><div class="body" data-reveal>' + body + '</div></div></div>';
    return '<div class="wrap"><div class="split' + (extra || '') + '"><aside><p class="eyebrow">' + num + '</p><h2>' + h2 + '</h2></aside><div class="body" data-reveal>' + body + '</div></div></div>';
  }
  function marquee(style, label) {
    if (!PARTNERS.length) return '';
    var list = PARTNERS.length < 4 ? PARTNERS.concat(PARTNERS, PARTNERS) : PARTNERS;
    var track = list.concat(list).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return '<div class="marquee" role="marquee"' + (style ? ' style="' + style + '"' : '') + ' aria-label="' + esc(label + PARTNERS.join(', ')) + '"><div class="marquee-track" aria-hidden="true">' + track + '</div></div>';
  }
  function initials(n) { return String(n || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); }
  function partnerCards(list, kind) {
    return '<div class="pt-grid">' + list.map(function (p) {
      var pu = safeUrl(p.url), tagN = pu ? 'a' : 'div', at = pu ? ' href="' + esc(pu) + '" target="_blank" rel="noopener"' : '';
      var img = safeUrl(p.logo) ? '<span class="pt-logo"><img src="' + esc(safeUrl(p.logo)) + '" alt="" loading="lazy"></span>' : '<span class="pt-logo pt-mono" aria-hidden="true">' + esc(initials(p.name)) + '</span>';
      var sub = kind === 'community' ? [p.focus, p.loc].filter(Boolean).join(' · ') : [p.level, p.loc].filter(Boolean).join(' · ');
      return '<' + tagN + ' class="pt-card"' + at + '>' + img + '<b>' + esc(p.name) + (pu ? ' <span aria-hidden="true">↗</span>' : '') + '</b>' + (sub ? '<span class="small muted">' + esc(sub) + '</span>' : '') + (kind === 'community' && p.summary ? '<span class="small">' + esc(p.summary) + '</span>' : '') + (kind === 'employer' && (p.engaged || []).length ? '<span class="pt-ways">' + p.engaged.map(function (w) { return '<span>' + esc(w) + '</span>'; }).join('') + '</span>' : '') + '</' + tagN + '>';
    }).join('') + '</div>';
  }
  function countdownDays(dt) { var d = Math.max(0, Math.round((new Date(dt).setHours(0, 0, 0, 0) - today) / DAY)); return d === 0 ? 'Today' : d === 1 ? 'Tomorrow' : 'In ' + d + ' days'; }
  function art(i) {
    var all = [
      ['var(--navy)', '<span style="left:12%;top:16%;width:46%;aspect-ratio:1;border-radius:50%;background:var(--orange)"></span><span style="right:8%;bottom:10%;width:38%;aspect-ratio:1;background:var(--mist);border-radius:0 0 0 100%"></span>', '#fff'],
      ['var(--orange)', '<span style="left:10%;bottom:12%;width:52%;height:22%;background:var(--on-bright)"></span><span style="right:12%;top:14%;width:30%;aspect-ratio:1;border:10px solid var(--on-bright);border-radius:50%"></span>', 'var(--on-bright)'],
      ['var(--mist)', '<span style="left:16%;top:12%;width:40%;aspect-ratio:1;background:var(--on-bright);border-radius:0 100% 0 0"></span><span style="right:14%;bottom:14%;width:34%;aspect-ratio:1;border-radius:50%;background:var(--orange)"></span>', 'var(--on-bright)']
    ], sets = all[i] || all[0]; // staff's 'Picture style' can be any number: one that isn't 0, 1 or 2 draws the first
    return '<div class="art" style="background:' + sets[0] + '">' + sets[1] + '<em style="color:' + sets[2] + '">IMAGE PLACEHOLDER</em></div>';
  }

  /* ================= VIEWS =================
     Each page is a list of sections. In WordPress every section is a block (Careers & Industry section), so the
     page's blocks decide which sections show, in what order, with what wording. Without blocks a page shows its
     sections in the order they're registered here. */
  var V = {};
  var SEC = {}, SEC_LIST = [], SEC_MISSING = {}, PAGE_NUM = '', SEC_N = 0, HOME_N = 0, CORE = false;
  var PAGE_NUMS = { jobs: '01', credit: '02', events: '03', portfolio: '04', resume: '05', advising: '06', pathways: '07', partners: '08', contact: '09' };
  function SECTION(id, title, fn, o) {
    if (SEC[id]) return;
    SEC[id] = { id: id, title: title, fn: fn, page: id.split('.')[0], multiple: !!(o && o.multiple), extra: !!(o && o.extra), core: (o && o.core) || null, feature: (o && o.feature) || '' };
    SEC_LIST.push(SEC[id]);
  }
  // NUM_FIX: a section kept on a converted page brings its number (attribute num)
  var NUM_FIX = '';
  function SN() { return NUM_FIX || (PAGE_NUM ? String(+PAGE_NUM) + '.' + (++SEC_N) : ''); }
  function HN() { return NUM_FIX || String(++HOME_N).padStart(2, '0'); }
  function renderSection(b) {
    var s = SEC[b.s];
    if (!s) { // its page's section file isn't loaded here (inc/sections.php, ci_section_files())
      if (b.s && !SEC_MISSING[b.s] && window.console) { SEC_MISSING[b.s] = 1; console.warn('[Careers & Industry] section ' + b.s + ' is missing: its file isn\'t loaded on this page'); }
      return '';
    }
    var save = TXO, saveCore = CORE;
    if (b.t && s.multiple) { TXO = Object.assign({}, TXO, b.t); }
    // b.c: a feature, only the section's live part (its own core(), or its body without the heading split() adds)
    CORE = !!b.c;
    try { return (CORE && s.core ? s.core(b, s.fn) : s.fn(b)).replace(/^(\s*<[a-z]+)/i, '$1 data-sec="' + b.s + '"' + (CORE ? ' data-ci-core=""' : '')); } finally { TXO = save; CORE = saveCore; }
  }
  function pageHtml(page) {
    PAGE_NUM = PAGE_NUMS[page] || ''; SEC_N = 0; HOME_N = 0;
    if (page === 'reviews' && CI.rev) return renderSection({ s: 'reviews.event' }); // a Review Event's own page replaces the list sections
    var list = BLOCKS && VIEW === page ? BLOCKS : SEC_LIST.filter(function (x) { return x.page === page && !x.extra; }).map(function (x) { return { s: x.id }; });
    return list.map(renderSection).join('');
  }
  function blockSteps(id) { var b = BLOCKS && BLOCKS.filter(function (x) { return x.s === id; })[0]; return b && Array.isArray(b.steps) && b.steps.length ? b.steps : null; }
  SECTION('any.text', 'Text section', function () {
    var bl = T('Text section|Button label', ''), bh = TR('Text section|Button link', '');
    return split(T('Text section|Eyebrow', 'Section'), T('Text section|Heading', 'A new section'),
      '<div class="lead-p">' + T('Text section|Text', '<p>Write the section’s text here.</p>') + '</div>' +
      (bl ? '<a class="btn solid magnetic" href="' + attr(safeUrl(bh) || '#contact') + '">' + bl + ' ' + ARR + '</a>' : ''));
  }, { multiple: true, extra: true });
  /* The pages' sections live in assets/js/sections/<page>.js and load only on pages that show them
     (inc/setup.php, ci_section_files()). Each registers itself (window.CI_SECS) with what it needs from here:
     functions as they are, data and state read live. */
  var SEC_API = {
    get ACCT() { return ACCT; },
    get ADV_DONE() { return ADV_DONE; },
    canAdvising: canAdvising,
    canInquire: canInquire,
    canMeeting: canMeeting,
    signinHref: signinHref,
    get ALUMNI() { return ALUMNI; },
    get ARR() { return ARR; },
    get CI() { return CI; },
    get COMMUNITY() { return COMMUNITY; },
    get EMPLOYERS() { return EMPLOYERS; },
    get EVENTS() { return EVENTS; },
    get FAIR_TS() { return FAIR_TS; },
    get FOLLOWUP() { return FOLLOWUP; },
    get G() { return G; },
    get HINTS() { return HINTS; },
    HN: HN,
    get INTERESTS() { return INTERESTS; },
    get ME() { return ME; },
    get MODES() { return MODES; },
    get OUTCOMES() { return OUTCOMES; },
    get PARTNERS() { return PARTNERS; },
    get PATH() { return PATH; },
    get PROJECTS() { return PROJECTS; },
    get PROJ_STEPS() { return PROJ_STEPS; },
    get RGP() { return RGP; },
    get S() { return S; },
    SECTION: SECTION,
    get SITE() { return SITE; },
    SN: SN,
    T: T,
    TD: TD,
    TR: TR,
    get WAYS() { return WAYS; },
    art: art,
    chipRow: chipRow,
    countdownDays: countdownDays,
    api: api,
    attr: attr,
    esc: esc,
    evRows: evRows,
    hostBlock: hostBlock,
    initials: initials,
    marquee: marquee,
    nextUp: nextUp,
    opts: opts,
    pageHead: pageHead,
    partnerCards: partnerCards,
    restUrl: function (path) { return ciRestUrl(CI.rest, path); },
    rows: rows,
    safeUrl: safeUrl,
    split: split,
    tsBox: tsBox,
    tsMount: tsMount,
    tsReset: tsReset,
    tsToken: tsToken,
    toast: toast,
    revLabel: revLabel,
    get upcoming() { return upcoming; },
    waysGrid: waysGrid
  };
  (window.CI_SECS || []).forEach(function (f) { f(SEC_API); });

  /* A Pathway's or an Industry's own page (inc/pathway-page.php) leaves an empty place for its tick, the same for every
     viewer. A student gets "I'm interested", ticked from their Career Interests; each change is sent on its own
     (interests.js), and one that doesn't save is put back. A signed-out visitor gets the way to sign in, once accounts
     are live. For anyone else the place is removed. */
  function pageTicks() {
    var I = window.CI_INTERESTS, mine = ME ? ME.careerInterests : null;
    $$('[data-ci-tick]').forEach(function (el) {
      var kind = el.dataset.kind, id = +el.dataset.id;
      if (mine && I && mine[kind]) {
        el.innerHTML = '<label class="pw-lab"><input type="checkbox" class="pw-tick"' + (mine[kind].indexOf(id) > -1 ? ' checked' : '') + '><span>I’m interested</span></label>';
        var box = $('input', el), change = I.sender(api);
        on(box, 'change', function () {
          var want = box.checked;
          change(kind, id, want).then(function (d) {
            var c = d && d.careerInterests;
            if (c && c[kind] && !change.busy()) box.checked = c[kind].indexOf(id) > -1;
          }, function (er) { box.checked = !want; toast('<b>That didn’t save.</b> ' + esc(er.message)); });
        });
      } else if (!ME && ACCT.visible) {
        el.innerHTML = '<a class="link" href="' + attr(signinHref()) + '">Sign in to save your interests</a>';
      } else if (el.parentNode) {
        el.parentNode.removeChild(el);
      }
    });
  }

  var JF = {
    prog: [['all', 'All'], ['Industrial Design', 'Industrial'], ['Graphic Design', 'Graphic'], ['UI/UX & Digital Product', 'UI/UX']],
    level: [['all', 'All'], ['Internship', 'Internship or co-op'], ['Entry-level', 'Entry-level']],
    region: [['all', 'Anywhere'], ['Chicago area', 'Chicago area'], ['Midwest', 'Midwest'], ['Remote', 'Remote'], ['Elsewhere in US', 'Elsewhere in US'], ['International', 'International']]
  };
  var PERS = [10, 25, 50, 100, 0];
  (function () { var sv = store.get('ijb-filters', {}); ['prog', 'level', 'region'].forEach(function (k) { var v = k === 'prog' ? sv.disc : sv[k]; if (v && JF[k].some(function (o) { return o[0] === v; })) S[k] = v; }); if (sv.per != null && PERS.indexOf(+sv.per) > -1) S.per = +sv.per; })();
  function saveFilters() { store.set('ijb-filters', { disc: S.prog, level: S.level, region: S.region, per: S.per }); }
  function chipRow(k, label) {
    return '<div class="fgroup"><span>' + label + '</span><div class="row" role="group" aria-label="' + attr(label) + '">' + JF[k].map(function (o) { return '<button class="chip" type="button" data-action="jf" data-k="' + k + '" data-v="' + esc(o[0]) + '" aria-pressed="' + (S[k] === o[0]) + '">' + esc(o[1]) + '</button>'; }).join('') + '</div></div>';
  }
  function matchJob(j, q) {
    if (S.prog !== 'all' && !(j.program === S.prog || (j.program === 'ID + GD' && S.prog !== 'UI/UX & Digital Product'))) return false;
    if (S.level === 'Internship' && !(j.type === 'Internship' || j.type === 'Co-op')) return false;
    if (S.level === 'Entry-level' && j.type !== 'Entry-level') return false;
    if (S.region !== 'all' && j.region !== S.region) return false;
    if (S.savedOnly && S.saved.indexOf(j.key) < 0) return false;
    if (q && [j.title, j.company, j.location, j.term, j.note].join(' ').toLowerCase().indexOf(q) < 0) return false;
    return true;
  }
  function renderFeedStatus() {
    var el = $('#feed-status'); if (!el) return;
    if (FEED_STATE === 'loading') { el.className = 'feed-status loading'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span>' + TR('Messages|Job feed › Loading', 'Loading the live job feed…') + '</span>'; }
    else if (FEED_STATE === 'live') { el.className = 'feed-status live'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span>' + fill(TR('Messages|Job feed › Live', '{count} open roles{new} · updated every weekday'), { count: JOBS.length, 'new': FEED_NEW ? fill(TR('Messages|Job feed › New this week', ' · {count} new this week'), { count: FEED_NEW }) : '' }) + '</span>'; }
    else if (FEED_STATE === 'error') { el.className = 'feed-status sample'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span>' + TR('Messages|Job feed › Couldn’t load', '<b>The job list couldn’t load.</b> Refresh the page, or try again in a few minutes.') + '</span>'; }
    else { el.className = 'feed-status sample'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span>' + TR('Messages|Job feed › Sample listings', '<b>These are sample listings.</b> The live job list couldn’t load. Refresh the page to try again.') + '</span>'; }
  }
  function pageList(p, n) { var w = [1, n, p - 1, p, p + 1].filter(function (x, i, a) { return x >= 1 && x <= n && a.indexOf(x) === i; }).sort(function (a, b) { return a - b; }); var o = [], prev = 0; w.forEach(function (x) { if (x - prev > 1) o.push(null); o.push(x); prev = x; }); return o; }
  function renderJobs() {
    var list = $('#job-list'); if (!list) return;
    renderFeedStatus();
    var n = $('#saved-n'); if (n) n.textContent = S.saved.length;
    if (FEED_STATE === 'loading') { list.innerHTML = '<div class="skel"><span></span><span></span><span></span></div><div class="skel"><span></span><span></span><span></span></div><div class="skel"><span></span><span></span><span></span></div>'; return; }
    var q = S.jq.trim().toLowerCase();
    var rows = JOBS.filter(function (j) { return matchJob(j, q); });
    var per = S.per, pages = per ? Math.max(1, Math.ceil(rows.length / per)) : 1;
    S.page = Math.min(Math.max(1, S.page), pages);
    var start = per ? (S.page - 1) * per : 0, end = per ? Math.min(rows.length, S.page * per) : rows.length;
    countTo($('#job-count'), rows.length);
    var cl = $('#job-count-l'); if (cl) cl.textContent = (rows.length === 1 ? 'open position' : 'open positions') + (FEED_STATE === 'sample' ? ' · sample' : '');
    list.innerHTML = rows.length ? rows.slice(start, end).map(function (j, i) {
      var saved = S.saved.indexOf(j.key) > -1;
      var extra = [j.term, j.pay].filter(Boolean).join(' · ');
      return '<article class="job" style="--i:' + i + '"><div class="meta">' + tag(j.disc) + '<b>' + esc(j.type) + '</b>' + (j.isNew ? '<span class="newb">New</span>' : '') + (j.found ? '<span class="muted">Posted here ' + fmtD(j.found) + '</span>' : '') + '</div>' +
        '<h3><button type="button" data-action="job" data-id="' + j.id + '">' + esc(j.title) + '</button></h3>' +
        (extra ? '<span class="jterm">' + esc(extra) + '</span>' : '') + (j.note ? '<p class="jnote">' + esc(j.note) + '</p>' : '') +
        '<div class="jfoot"><span>' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</span><span class="acts"><b class="small" style="color:' + (urgent(j) ? 'var(--orange-ink)' : 'var(--slate)') + '">' + dlText(j) + '</b>' +
        '<button class="save" type="button" data-action="save" data-id="' + j.id + '" aria-pressed="' + saved + '" aria-label="' + (saved ? 'Remove from saved: ' : 'Save: ') + esc(j.title) + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>' +
        '<button class="btn" type="button" data-action="job" data-id="' + j.id + '" style="min-height:44px">Details</button>' +
        (j.link ? '<a class="btn solid" href="' + esc(safeUrl(j.link)) + '" target="_blank" rel="noopener" style="min-height:44px">View posting ↗</a>' : '') + '</span></div></article>';
    }).join('') : (S.savedOnly && !S.saved.length) ? '<div class="empty"><b class="serif" style="font-size:28px">' + T('Open roles|No saved roles › Heading', 'No saved roles yet.') + '</b><p class="muted">' + T('Open roles|No saved roles › Text', 'Select the bookmark on any role to save it here.') + '</p></div>' : '<div class="empty"><b class="serif" style="font-size:28px">' + T('Open roles|No matches › Heading', 'No roles match these filters.') + '</b><p class="muted">' + T('Open roles|No matches › Text', 'Try another program, type or location, or clear the search.') + '</p><button class="btn" type="button" data-action="clear-filters">Clear filters</button></div>';
    var pg = $('#job-pager'); if (!pg) return;
    pg.hidden = !rows.length;
    if (!rows.length) return;
    var ctl = '';
    if (pages > 1) {
      ctl += '<button class="chip" type="button" data-action="jpage" data-p="' + (S.page - 1) + '" ' + (S.page <= 1 ? 'disabled' : '') + ' aria-label="Previous page">‹ Prev</button>';
      pageList(S.page, pages).forEach(function (x) { ctl += x == null ? '<span class="muted" aria-hidden="true">…</span>' : '<button class="chip" type="button" data-action="jpage" data-p="' + x + '" aria-label="Page ' + x + '"' + (x === S.page ? ' aria-current="page"' : '') + '>' + x + '</button>'; });
      ctl += '<button class="chip" type="button" data-action="jpage" data-p="' + (S.page + 1) + '" ' + (S.page >= pages ? 'disabled' : '') + ' aria-label="Next page">Next ›</button>';
    }
    pg.innerHTML = '<span class="small muted">Showing ' + (start + 1) + '–' + end + ' of ' + rows.length + '</span><div class="pg">' + ctl + '</div>' +
      '<label class="per" for="job-per">Show <select id="job-per">' + PERS.map(function (v) { return '<option value="' + v + '"' + (v === S.per ? ' selected' : '') + '>' + (v || 'All') + '</option>'; }).join('') + '</select> per page</label>';
  }
  function updateHomeJobs() {
    var nEl = $('#hj-n'); if (!nEl) return;
    $('#hj-k').textContent = 'Open roles · ' + (FEED_STATE === 'live' ? 'live feed' : FEED_STATE === 'error' ? 'feed unavailable' : 'sample data');
    nEl.dataset.cur = '0'; countTo(nEl, JOBS.length);
    $('#hj-list').innerHTML = JOBS.slice(0, 3).map(function (j) { return '<div class="mini-job">' + tag(j.disc) + '<span style="min-width:0"><b style="display:block">' + esc(j.title) + '</b><span class="muted small">' + esc(j.company) + '</span></span><span class="small muted">' + (j.isNew ? 'New' : fmtD(j.found)) + '</span></div>'; }).join('');
  }
  function onFeed() {
    if ($('#job-list')) renderJobs();
    if ($('#hj-n')) updateHomeJobs();
  }

  function renderElig() {
    var r = $('#elig-result'); if (!r) return;
    var labels = [T('Internship credit|Can I apply? › Missing item 1', '30+ credits'), T('Internship credit|Can I apply? › Missing item 2', 'a 3.3 GPA'), T('Internship credit|Can I apply? › Missing item 3', 'time before your final semester')];
    var miss = labels.filter(function (l, i) { return !S.elig[i]; });
    if (!miss.length) { r.className = 'result ok'; r.innerHTML = '<span class="eyebrow" style="color:var(--on-bright)">' + T('Internship credit|Can I apply? › Result: yes, label', 'Looks good') + '</span><strong>' + T('Internship credit|Can I apply? › Result: yes, heading', 'You meet the school-wide requirements.') + '</strong><span>' + T('Internship credit|Can I apply? › Result: yes, next step', 'Next: draft your proposal and find a faculty supervisor.') + '</span><a class="btn solid" href="#advising" style="align-self:flex-start">' + T('Internship credit|Can I apply? › Result: yes, button', 'Book career advising') + ' ' + ARR + '</a>'; }
    else { r.className = 'result no'; r.innerHTML = '<span class="eyebrow" style="color:var(--accent-on-navy)">' + T('Internship credit|Can I apply? › Result: not yet, label', 'Not yet') + '</span><strong>' + T('Internship credit|Can I apply? › Result: not yet, heading start', 'Still needed:') + ' ' + esc(miss.join(', ')) + '.</strong><span style="color:var(--mist)">' + T('Internship credit|Can I apply? › Result: not yet, help', 'Not sure? Your academic advisor can check your record with you.') + '</span>'; }
  }

  function renderFairPanel() {
    var p = $('#fair-panel'); if (!p) return;
    var stu = TD('Fairs & events|The spring fair › Student checklist', [['Before', ['RSVP in Handshake to see the employer list', 'Update your resume and a one-page portfolio PDF', 'Get feedback at a portfolio review']], ['At the fair', ['Bring a tablet or printed work samples', 'Prepare a 30-second introduction about yourself and your work', 'Ask whether the internship could count for course credit', 'International students: ask whether the employer can hire with CPT or OPT']]], {_: ['Group heading', 'Items']});
    var par = TD('Fairs & events|The spring fair › Partner details', [['What’s included', ['Table, power, and two representatives', 'Listing in the student fair guide', 'Optional interview room in the afternoon']], ['Registration', ['Registration opens December 1', 'Nonprofit and public-sector rates available', 'Studio and Program Partners reserve tables first']]], {_: ['Group heading', 'Items']});
    var set = S.fairTab === 'students' ? stu : par;
    p.innerHTML = '<div class="tab-panel" role="tabpanel">' + set.map(function (g) { return '<div style="border:0;padding:0"><b class="eyebrow" style="color:var(--on-bright);display:block;padding:12px 0 6px">' + g[0] + '</b>' + g[1].map(function (x) { return '<div>' + esc(x) + '</div>'; }).join('') + '</div>'; }).join('') + '</div>' +
      (S.fairTab === 'students' ? '<a class="btn solid" href="#portfolio" style="align-self:flex-start;margin-top:8px">' + T('Fairs & events|The spring fair › Students button', 'Prep my portfolio') + ' ' + ARR + '</a>' : '<button class="btn solid" type="button" data-action="inquire" data-interest="Career fair" style="align-self:flex-start;margin-top:8px">' + T('Fairs & events|The spring fair › Partners button', 'Request a table') + ' ' + ARR + '</button>');
    $$('#fair-tabs [role=tab]').forEach(function (b) { b.setAttribute('aria-selected', String(b.dataset.v === S.fairTab)); });
    moveInd($('#fair-tabs'));
  }
  function renderEvents() {
    var box = $('#ev-list'); if (!box) return;
    var rows = EVENTS.filter(function (e) { return S.evAud === 'All' || (S.evAud === 'Students' ? e.aud.indexOf('S') > -1 : e.aud.indexOf('P') > -1); });
    var last = '', html = '';
    rows.forEach(function (e, i) {
      if (e.monthLong !== last) { html += '<div class="month">' + esc(e.monthLong) + '</div>'; last = e.monthLong; }
      var on = S.remind.indexOf(e.id) > -1, past = e.dt < today;
      html += '<article class="ev" style="--i:' + i + (past ? ';opacity:.5' : '') + '"><span class="day' + (e.aud !== 'S' ? ' p' : '') + '">' + e.day + '</span><div><span class="eyebrow">' + esc(e.dow) + ' · ' + esc(e.time) + '</span><h3>' + esc(e.t) + '</h3>' + evDates(e) + '<span>' + esc(e.loc) + ' · ' + AUDL[e.aud] + '</span><p class="muted" style="margin:6px 0 0">' + esc(e.desc) + '</p></div>' +
        (past ? '<span class="small muted">' + T('Event pages|Shared › Past label', 'Past') + '</span>' : evLink(e, 'remind')) + '</article>';
    });
    box.innerHTML = html || '<p class="empty">' + T('Fairs & events|The season › No events', 'No events for this audience yet. New ones are added through the year.') + '</p>';
  }
  var cdTimer = null;
  function tickCountdown() {
    var el = $('#cd-d'); if (!el) { clearInterval(cdTimer); cdTimer = null; return; }
    if (document.hidden && el.textContent) return; // nothing to see in a background tab; it catches up on the next tick
    var ms = Math.max(0, FAIR_TS - Date.now());
    if (!ms) { clearInterval(cdTimer); cdTimer = null; } // the fair has started: the zeros stay put
    var d = Math.floor(ms / DAY), h = Math.floor(ms / 3600000) % 24, m = Math.floor(ms / 60000) % 60, s = Math.floor(ms / 1000) % 60;
    el.textContent = d; $('#cd-h').textContent = String(h).padStart(2, '0'); $('#cd-m').textContent = String(m).padStart(2, '0'); $('#cd-s').textContent = String(s).padStart(2, '0');
  }

  // past student portfolios: placeholders until graduates give permission to share their work
  var SP = [
    ['id', 'BFA Industrial Design', '2025', 'PDF · 28 pages', 'Product design, sketching'],
    ['id', 'BFA Industrial Design', '2025', 'PDF · 32 pages', 'Product design, manufacturing'],
    ['id', 'BFA Industrial Design', '2025', 'PDF · 26 pages', 'CMF, trend research'],
    ['gd', 'BFA Graphic Design', '2025', 'Website', 'Branding, packaging'],
    ['gd', 'BFA Graphic Design', '2024', 'Website · PDF', 'Branding, editorial'],
    ['gd', 'BFA Graphic Design', '2025', 'Website', 'Marketing, social'],
    ['gd', 'BFA Graphic Design', '2025', 'Website', 'Service design, research'],
    ['gd', 'BFA Graphic Design', '2025', 'Website', 'UI/UX, apps'],
    ['id', 'BFA Industrial Design', '2024', 'PDF · 30 pages', 'UI/UX, product design']
  ];
  var SPD = SITE ? SITE.portfolios : null;
  function renderSP() {
    var g = $('#sp-grid'); if (!g) return;
    var f = RGP[S.spF] ? S.spF : 'all', label = {};
    Object.keys(RGP).forEach(function (k) { label[k] = RGP[k].label; });
    $$('[data-action="sp-f"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.f === f)); });
    if (SPD) {
      var list = SPD.filter(function (p) { return f === 'all' || p.major === f; });
      $('#sp-count').textContent = list.length + (list.length === 1 ? ' portfolio' : ' portfolios') + (f === 'all' ? '' : ' in ' + label[f]);
      g.innerHTML = list.length ? list.map(function (p, i) {
        var cover = p.cover ? '<img src="' + esc(p.cover) + '" alt="" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">' : (G.pgArt ? G.pgArt('shapes', i) : '');
        var pu = safeUrl(p.url), tagN = pu ? 'a' : 'article', at = pu ? ' href="' + esc(pu) + '" target="_blank" rel="noopener"' : '';
        return '<' + tagN + ' class="sp-card"' + at + '><div class="sp-cover">' + cover + (RGP[p.major] ? '<span class="sp-tag">' + RGP[p.major].short + '</span>' : '') + '</div>' +
          '<div class="sp-body"><h3>' + esc(p.name) + '</h3><p>' + esc([RGP[p.major] ? 'BFA ' + RGP[p.major].label : '', p.year].filter(Boolean).join(' · ')) + '</p>' + (p.focus ? '<p class="sp-k">' + esc(p.focus) + '</p>' : '') +
          '<div class="sp-foot"><span>' + esc(p.format || '') + '</span>' + (pu ? '<span class="sp-tba" style="color:var(--orange-ink)">View ↗</span>' : '') + '</div></div></' + tagN + '>';
      }).join('') : '<p class="muted">' + T('Portfolio|Student portfolios › None yet', 'Portfolios from recent graduates will appear here.') + '</p>';
      return;
    }
    var list2 = SP.filter(function (p) { return f === 'all' || p[0] === f; });
    $('#sp-count').textContent = list2.length + (list2.length === 1 ? ' portfolio' : ' portfolios') + (f === 'all' ? '' : ' in ' + label[f]);
    g.innerHTML = list2.length ? list2.map(function (p, i) {
      return '<article class="sp-card"><div class="sp-cover">' + (G.pgArt ? G.pgArt('shapes', SP.indexOf(p)) : '') + '<span class="sp-ph">[IMAGE PLACEHOLDER]</span><span class="sp-tag">' + RGP[p[0]].short + '</span></div>' +
        '<div class="sp-body"><h3>[Student name]</h3><p>' + p[1] + ' · ' + p[2] + '</p><p class="sp-k">' + p[4] + '</p><div class="sp-foot"><span>' + p[3] + '</span><span class="sp-tba">[Link TBA]</span></div></div></article>';
    }).join('') : '<p class="muted">No portfolios in this major yet.</p>';
  }

  /* Career advising: open times from the adviser's published Outlook calendar (Careers & Industry Core plugin).
     The same booker books meetings for employer partners, community partners and alumni on the inquiry page:
     there #bk-times has data-type="meeting", and the request goes in as a meeting. */
  var ADV = null, ADV_STATE = 'idle', ADV_DONE = null, ADV_SEL = { ts: null, topic: '', format: '' }, ADV_PER = 5;
  var MEET_KINDS = ['employer', 'community', 'alumni'];
  /* Who books what: career advising is for students (and anyone signed out; not faculty); meetings for signed-in partners and alumni.
     (The server also lets Administrators book a meeting; the page shows them the advising booker only, so a page with
     both sections never draws two. To try the meeting booker, act as a partner.) */
  function canAdvising() { return !ME || (MEET_KINDS.indexOf(ME.kind) < 0 && ME.kind !== 'faculty'); }
  function canMeeting() { return !!ME && MEET_KINDS.indexOf(ME.kind) > -1; }
  function canInquire() { return !ME || (ME.kind !== 'student' && ME.kind !== 'faculty'); } // signed in, students and faculty can't send inquiries
  function advType() { var b = $('#bk-times'); return b && b.getAttribute('data-type') === 'meeting' ? 'meeting' : 'advising'; }
  function loadAdvising() {
    var type = advType();
    if (ADV && ADV.type !== type) { ADV = null; ADV_SEL = { ts: null, topic: '', format: '' }; }
    ADV_STATE = 'loading'; renderAdv();
    var done = false, slow = setTimeout(function () { if (done) return; done = true; ADV_STATE = 'error'; renderAdv(); }, 15000);
    api(type === 'meeting' ? 'advising?type=meeting' : 'advising').then(function (d) { if (done) return; done = true; clearTimeout(slow); ADV = d; ADV_STATE = d && d.feedOk ? 'ok' : 'nofeed'; if (!ADV_SEL.format && d.formats && d.formats.length) ADV_SEL.format = d.formats[0].key; renderAdv(); })
      .catch(function (err) { if (done) return; done = true; clearTimeout(slow); if (window.console) console.warn('[Careers & Industry] Advising times failed to load:', err && err.message); ADV_STATE = 'error'; renderAdv(); });
  }
  function opts(list) { return list.map(function (o) { return '<option>' + esc(o) + '</option>'; }).join(''); }
  function advDays() { return ADV && ADV.days ? ADV.days.map(function (d) { return { date: d.date, label: d.label, dow: d.dow, slots: d.slots.filter(function (s) { return s.open; }) }; }).filter(function (d) { return d.slots.length; }) : []; }
  function renderAdv() {
    var box = $('#bk-times'); if (!box) return;
    if (ADV_STATE === 'loading' || ADV_STATE === 'idle') { box.innerHTML = '<p class="muted" style="margin:0 0 10px;font-weight:600">' + TR('Messages|Advising › Loading times', 'Loading open times…') + '</p><div class="skel"><span></span><span></span><span></span></div>'; return; }
    if (ADV_STATE !== 'ok') {
      var bk = (ADV && ADV.backup) || CI.advisingBackup;
      box.innerHTML = '<div class="callout"><div><span class="eyebrow">' + T('Career advising|Times unavailable › Label', 'Live times unavailable') + '</span><b>' + T('Career advising|Times unavailable › Heading', 'Book on Microsoft Bookings instead') + '</b><span class="muted">' + T('Career advising|Times unavailable › Text', 'Open times couldn’t load. You can still book on Microsoft Bookings.') + '</span></div>' + (bk ? '<a class="btn hot" href="' + esc(bk) + '" target="_blank" rel="noopener">' + T('Career advising|Times unavailable › Button', 'Open Bookings ↗') + '</a>' : '') + '</div>';
      var fm = $('#bk-form'); if (fm) (advType() === 'meeting' ? fm : fm.closest('.wrap')).hidden = true; // a meeting's form shares its section with the times
      return;
    }
    var days = advDays(), pages = Math.max(1, Math.ceil(days.length / ADV_PER));
    S.week = Math.min(Math.max(0, S.week), pages - 1);
    var vis = days.slice(S.week * ADV_PER, S.week * ADV_PER + ADV_PER);
    var any = days.some(function (d) { return d.slots.some(function (s) { return s.open; }); });
    var html = '<div class="weeknav"><button type="button" data-action="week" data-dir="-1" aria-label="Earlier days" ' + (S.week <= 0 ? 'disabled' : '') + '>←</button><b id="week-l">' + (vis.length ? esc(vis[0].label) + (vis.length > 1 ? ' – ' + esc(vis[vis.length - 1].label) : '') : '') + '</b><button type="button" data-action="week" data-dir="1" aria-label="Later days" ' + (S.week >= pages - 1 ? 'disabled' : '') + '>→</button></div>';
    html += '<div class="slots-wrap"><div class="slots">' + vis.map(function (d) {
      return '<div class="col"><b>' + esc(d.label) + '</b>' + d.slots.map(function (s) {
        var on = ADV_SEL.ts === s.ts;
        return '<button class="slot" type="button" data-action="slot" data-id="' + s.ts + '" aria-pressed="' + on + '" ' + (s.open ? '' : 'disabled aria-label="' + esc(s.label) + ' unavailable"') + '>' + esc(s.label) + '</button>';
      }).join('') + '</div>';
    }).join('') + '</div></div>';
    if (!any) html += '<p class="muted" style="margin:14px 0 0">' + fill(TR('Career advising|Step 1 › No open times', 'No open times in the next {days} days. Check back in a few days, or try Microsoft Bookings.'), { days: ADV.window || 14 }) + (ADV.backup ? ' <a class="link" href="' + esc(ADV.backup) + '" target="_blank" rel="noopener">' + T('Career advising|Step 1 › No open times, Bookings link', 'Try Microsoft Bookings ↗') + '</a>' : '') + '</p>';
    else html += '<p class="small muted" style="margin:14px 0 0">' + (ADV.length || 30) + (ADV.type === 'meeting' ? '-minute meetings with ' : '-minute appointments with ') + esc(ADV.adviser || 'Industry Relations') + '. Times are Central. Book at least ' + (ADV.lead || 24) + ' hours ahead.</p>';
    box.innerHTML = html;
    var tp = $('#bk-topics');
    if (tp) tp.innerHTML = (ADV.topics || []).map(function (t) { return '<button class="chip" type="button" data-action="bk-topic" data-v="' + esc(t) + '" aria-pressed="' + (ADV_SEL.topic === t) + '">' + esc(t) + '</button>'; }).join('');
    var fp = $('#bk-formats');
    if (fp) { fp.innerHTML = (ADV.formats || []).map(function (f) { return '<button class="chip" type="button" data-action="bk-fmt" data-v="' + esc(f.key) + '" aria-pressed="' + (ADV_SEL.format === f.key) + '" title="' + esc(f.detail || '') + '">' + esc(f.label) + '</button>'; }).join(''); var fw = $('#bf-format'); if (fw) fw.hidden = (ADV.formats || []).length < 2; }
    updateSlotSum();
  }
  function slotLabel() {
    if (!ADV_SEL.ts || !ADV) return '';
    var s = null, d0 = null;
    advDays().forEach(function (d) { d.slots.forEach(function (x) { if (x.ts === ADV_SEL.ts) { s = x; d0 = d; } }); });
    return s ? d0.dow + ', ' + d0.label.replace(/^\w+, /, '') + ' at ' + s.label : '';
  }
  function updateSlotSum() { var s = $('#slot-sum'); if (s) s.textContent = ADV_SEL.ts ? slotLabel() : 'Pick a time to continue'; var c = $('#confirm'); if (c) c.disabled = !ADV_SEL.ts; }
  on(document, 'submit', function (e) {
    if (e.target.id !== 'bk-form') return;
    e.preventDefault();
    var f = e.target, name = $('#bk-name').value.trim(), email = $('#bk-email').value.trim(), ok = true;
    $$('.field.bad', f).forEach(function (x) { x.classList.remove('bad'); });
    if (!name) { bad('bf-name', 'Add your name.'); ok = false; }
    var mtg = advType() === 'meeting';
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { bad('bf-email', 'Add your email address.'); ok = false; }
    else if (!mtg && ADV && ADV.illinoisOnly && !/@illinois\.edu$/i.test(email)) { bad('bf-email', 'Use your @illinois.edu email.'); ok = false; }
    var te = $('#bf-topic .err'); if (te) te.textContent = '';
    if (!ADV_SEL.topic) { if (te) te.textContent = TR('Messages|Advising › Pick a topic', 'Choose a topic to continue.'); ok = false; }
    if (!ADV_SEL.ts) ok = false;
    if (ok && tsMissing('adv')) return;
    if (!ok) { var b = $('.field.bad input', f); if (b) b.focus(); return; }
    var sb = $('#confirm'), rc = sb.getBoundingClientRect();
    sb.disabled = true; sb.classList.add('busy');
    var body = { ts: ADV_SEL.ts, name: name, email: email, topic: ADV_SEL.topic, format: ADV_SEL.format, notes: $('#bk-notes').value, website: $('#bk-web').value, turnstile: tsToken('adv') };
    if (mtg) { body.type = 'meeting'; body.org = ($('#bk-org') || {}).value || ''; } else { body.major = $('#bk-major').value; body.year = $('#bk-year').value; }
    api('advising/request', { method: 'POST', body: body })
      .then(function (d) { ADV_DONE = { type: mtg ? 'meeting' : 'advising', when: d.when || slotLabel(), first: d.first || name.split(/\s+/)[0] }; rerender(mtg ? 'contact' : 'advising'); burst(rc.left + rc.width / 2, Math.min(rc.top, innerHeight * .4)); toast(TR('Messages|Advising › Request sent', '<b>Request sent.</b> Check your email.')); })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        tsReset('adv'); // an answer works once
        if (fl) { if (fl.name) bad('bf-name', fl.name); if (fl.email) bad('bf-email', fl.email); if (fl.topic && te) te.textContent = fl.topic; if (fl.turnstile && TSK) bad('tsf-adv', fl.turnstile); }
        else { toast(TR('Messages|Forms › Not sent', '<b>Not sent.</b>') + ' ' + esc(err.message || TR('Messages|Forms › Try again', 'Try again. If it still doesn’t send, email jhartz4@illinois.edu.'))); if (err.status === 409) { ADV_SEL.ts = null; loadAdvising(); } }
      });
  });

  function filterPW() {
    var q = (($('#pw-q') || {}).value || '').trim().toLowerCase(), total = 0;
    $$('.pw').forEach(function (sec) {
      var shown = 0, groups = 0;
      $$('.pw-g', sec).forEach(function (g) { var k = 0; $$('li', g).forEach(function (li) { var on = !q || li.dataset.r.indexOf(q) > -1; li.hidden = !on; if (on) k++; }); g.hidden = !k; shown += k; if (k) groups++; });
      var ind = 0; $$('.pw-ind li', sec).forEach(function (li) { var on = !q || li.dataset.r.indexOf(q) > -1; li.hidden = !on; if (on) ind++; });
      $('.pw-ind', sec).hidden = !ind; $('.pw-grid', sec).hidden = !shown;
      sec.hidden = !shown && !ind; total += shown + ind;
      var n = $('.pw-n', sec); n.textContent = q ? shown + (shown === 1 ? ' role' : ' roles') + ' in ' + groups + (groups === 1 ? ' area' : ' areas') : n.dataset.n + ' roles across ' + n.dataset.g + ' areas';
    });
    $('#pw-count').textContent = q ? total + (total === 1 ? ' role or industry matches' : ' roles and industries match') + ' “' + q + '”' : '';
    $('#pw-empty').hidden = total > 0;
  }
  on(document, 'input', function (e) { if (e.target && e.target.id === 'pw-q') filterPW(); });




  /* ================= NEW PAGES: partners & events ================= */
  function waysGrid(items) {
    return '<div class="now ways">' + items.map(function (w) {
      var tagName = w.action ? 'button' : 'a';
      var attrs = w.action ? ' type="button" data-action="inquire" data-interest="' + esc(w.action) + '"' : ' href="' + esc(safeUrl(w.href) || '#') + '"';
      return '<' + tagName + ' class="tile' + (w.tone === 'hot' || w.tone === 'dark' ? ' ' + w.tone : '') + '"' + attrs + '><span class="k">' + esc(w.k) + '</span><b class="wt">' + w.t + '</b><span class="wd">' + esc(w.d) + '</span><span class="go">' + esc(w.go) + ' ' + ARR + '</span></' + tagName + '>';
    }).join('') + '</div>';
  }
  function rows(list) {
    return '<dl class="rows">' + list.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + r[1] + '</dd></div>'; }).join('') + '</dl>';
  }
  function evRows(list) {
    if (!list.length) return '<p class="empty" style="margin:0">' + T('Event pages|Shared › No more dates', 'More dates to be announced') + ' <span class="muted">[TBA]</span>.</p>';
    return list.map(function (e, i) {
      var on = S.remind.indexOf(e.id) > -1, past = e.dt < today;
      return '<article class="ev' + (past ? ' past' : '') + '" style="--i:' + i + '"><span class="day' + (e.aud !== 'S' ? ' p' : '') + '">' + e.day + '</span><div><span class="eyebrow">' + esc(e.mon) + ' · ' + esc(e.dow) + ' · ' + esc(e.time) + '</span><h3>' + esc(e.t) + '</h3>' + evDates(e) + '<span>' + esc(e.loc) + ' · ' + AUDL[e.aud] + '</span><p class="muted" style="margin:6px 0 0">' + esc(e.desc) + '</p></div>' +
        (past ? '<span class="small muted">' + T('Event pages|Shared › Past label', 'Past') + '</span>' : evLink(e, 'remind')) + '</article>';
    }).join('');
  }
  /* A Series folded into one entry (S4): its first dates, each linking to its own page, and how many more. The entry's
     title, time, place and sign-up button are its first Event's. */
  function evDates(e) {
    if (!e.dates || e.dates.length < 2) return '';
    return '<p class="ev-dates">' + e.dates.map(function (d) {
      var u = safeUrl(d.url);
      return u ? '<a href="' + esc(u) + '" aria-label="' + esc(e.t + ', ' + d.d) + '">' + esc(d.d) + '</a>' : esc(d.d);
    }).join(', ') + (e.more ? ' and ' + (+e.more) + ' more' : '') + '</p>';
  }
  function nextUp(list, emptyText) {
    var nx = list.filter(function (e) { return e.dt >= today; })[0];
    if (!nx) return '<div class="nextup none"><span class="eyebrow">' + T('Event pages|Shared › Next date eyebrow', 'Next date') + '</span><b class="nu-t">' + esc(emptyText) + '</b><span>' + T('Event pages|Shared › No next date, detail', 'No date is scheduled yet. New dates are added through the year.') + '</span><a class="btn light" href="#events">' + T('Event pages|Shared › Full calendar button', 'Full calendar') + ' ' + ARR + '</a></div>';
    var on = S.remind.indexOf(nx.id) > -1;
    return '<div class="nextup"><div class="nu-date"><span class="nu-m">' + esc(nx.mon) + '</span><span class="nu-d">' + nx.day + '</span><span class="nu-w">' + esc(nx.dow) + '</span></div>' +
      '<div class="nu-tx"><span class="eyebrow">' + esc(countdownDays(nx.dt)) + '</span><b class="nu-t">' + esc(nx.t) + '</b><span>' + esc(nx.time) + ' · ' + esc(nx.loc) + '</span><p>' + esc(nx.desc) + '</p>' +
      evLink(nx, 'btn light') + '</div></div>';
  }
  function evLink(e, cls) {
    var su = e.rev ? '' : evSignup(e, cls), d = evDetails(e, cls); // a Review Event is booked on its own page: no generic sign-up
    if (!su) return d;
    return cls.indexOf('btn') > -1 ? '<div class="ev-acts big">' + su + d + '</div>' : '<span class="ev-acts">' + su + d + '</span>';
  }
  /* A Review Event's button in the lists: it goes to the event's page, and says what this person does there. */
  function revLabel() {
    var kd = ME && ME.status === 'approved' ? ME.kind : '';
    return kd === 'student' ? T('Event pages|Review Event › Book a review', 'Book a review') : /^(faculty|employer|community|alumni)$/.test(kd) ? T('Event pages|Review Event › Volunteer to review', 'Volunteer to review') : T('Event pages|Review Event › Details', 'Details');
  }
  function evDetails(e, cls) {
    var u = safeUrl(e.url);
    var big = cls.indexOf('btn') > -1;
    if (e.rev) { // a Review Event has its own page; the label says what the signed-in person does there
      var lab = revLabel();
      return '<a class="' + cls + '" href="' + esc(e.rev) + '" aria-label="' + esc((e.t || 'Event') + ': ' + lab.replace(/<[^>]*>/g, '')) + '">' + lab + ' ' + ARR + '</a>';
    }
    if (!u) return '';
    return '<a class="' + cls + '" href="' + esc(u) + '" aria-label="' + esc((e.t || 'Event') + ': details') + '">' + (big ? 'Event details' : 'Details') + ' ' + ARR + '</a>';
  }
  function hostBlock(text, label, interest) {
    return '<p class="lead-p">' + text + '</p><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(interest) + '">' + esc(label) + ' ' + ARR + '</button>';
  }








  /* ================= MAJORS =================
     The example resume for each major. The resume guide shows them; the rest of the site uses their names and short
     labels (portfolio filters and tags), so they stay here rather than in guides.js. */
  var RGP = {
    id: rsNorm(TD('Resume guide|Industrial Design example', {
      label: 'Industrial Design', short: 'ID', guide: 1,
      jobs: [{ role: 'Industrial Design Intern,', co: 'Fathom Product Studio', dates: 'June 2024 - August 2024',
        b: ['Sketched 60+ thumbnails and refined 3 concepts for a countertop blender refresh, presented at two client reviews', 'Built SolidWorks models and KeyShot renderings to explore 8 color and finish options', 'Made foam and 3D-printed appearance models with the model shop to test grip and button placement'] },
      { role: 'Shop Assistant,', co: 'School of Art &amp; Design Wood &amp; Metal Shop', dates: 'August 2023 - Present', b: ['Train 100+ students a semester on band saws, lathes and laser cutters, and keep the shop running safely during open hours'] }],
      projs: [{ name: 'Wearables for First Responders,', sponsor: 'sponsored by [Company]', date: 'December 2024', b: ['Led research with 8 firefighters and developed a heat-alert armband through 4 rounds of foam and 3D-printed prototypes; case study at yourname.com/wearables'] }],
      pubT: 'Publications', pubs: ['Flood Heaton, R., &amp; McDonagh, D. (2017). Can Timelessness through Prototypicality support sustainability? A strategy for product designers. The Design Journal, 20(sup1), S110–S121.'],
      ress: [{ name: 'Independent Study: Recycled Plastics for Small Appliances,', link: 'yourname.com/materials,', year: '2025', b: ['Tested 5 recycled resins for strength and finish, and documented a material guide for future studio projects'] }],
      awards: [['Industrial Designers Society of America,', 'Student Merit Award,', '2025'], ['Core77 Design Awards,', 'Student Notable,', '2024']],
      invs: [{ role: 'Vice President,', org: 'IDSA Student Chapter, University of Illinois', dates: 'September 2023 - May 2025', b: ['Organized 4 portfolio nights that connected 60+ students with visiting designers', 'Ran weekly sketch sessions for first-year students'] }],
      skills: [['Design', 'Sketching, Ideation, Human-Centered Design, Prototyping, Model Making, CMF, User Research, Storyboards'], ['Technical', 'SolidWorks, Rhino, KeyShot, Adobe Illustrator, Adobe Photoshop, Woodworking, Metalworking'], ['Leadership', 'Communication, Collaboration, Public Presentation, Project Management']],
      edu: [{ uni: 'University of Illinois Urbana-Champaign', deg: 'Bachelor of Fine Arts in Industrial Design', dates: 'August 2021 - May 2025', gpa: 'GPA: 3.91/4.0 · Minor in Business', courses: 'Relevant Courses: Industrial Design I–VI, Design Drawing, Sustainability &amp; Manufacturing, Human-Centered Product Design, Design Thinking/Need-Finding, CAD, Product Innovation' }],
      cert: 'Certification: Certified SolidWorks Associate (CSWA), 2024',
      courseTip: 'industrial design studios, design drawing, CAD and manufacturing courses',
      certTip: 'Certified SolidWorks Associate (CSWA)',
      verbs: 'concepted, sketched, modeled, prototyped, iterated, presented',
      freelance: 'Freelance Industrial Designer, Self-employed',
      awardsTip: 'IDSA Student Merit Awards, Core77 Design Awards, and school or sponsor competitions',
      invTip: 'an IDSA student chapter, a design or engineering team, or a studio monitor or TA role',
      skillsTip: 'SolidWorks, Rhino and KeyShot next to sketching, model making and CMF',
      ex: [
        ['OK', [['x', 'Designed a desk organizer for students'], ['', '.']], 'Says what you did, but not why it mattered.'],
        ['Better', [['x', 'Designed and manufactured a modular desk caddy for residence hall rooms'], ['', ', '], ['y', 'selling 38 of 40 units at a studio sale day'], ['', '.']], 'Adds the result, so the reader knows it mattered.'],
        ['Best', [['x', 'Designed and manufactured a modular desk caddy for residence hall rooms'], ['', ', '], ['y', 'selling 38 of 40 units at a studio sale day'], ['', ', '], ['z', 'by surveying 30 students, prototyping 3 versions and thermoforming trays for CNC-milled birch bases'], ['', '.']], 'Adds how you did it, so the reader sees your process and skills.']
      ],
      pdf: true
    })),
    gd: rsNorm(TD('Resume guide|Graphic Design example', {
      label: 'Graphic Design', short: 'GD', guide: 0,
      jobs: [{ role: 'Graphic Design Intern,', co: 'Kettle &amp; Pine Creative', dates: 'May 2024 - August 2024',
        b: ['Designed 40+ social posts and 2 email campaigns for a regional coffee roaster, working within its brand guidelines', 'Built print-ready files for 3 seasonal coffee bags and checked press proofs with the printer', 'Pitched concepts in weekly creative reviews and revised layouts based on art director feedback'] },
      { role: 'Student Graphic Designer,', co: 'Campus Recreation', dates: 'August 2023 - Present', b: ['Design posters, digital signage and Instagram graphics for 15+ fitness and intramural programs each semester'] }],
      projs: [{ name: 'Wayfinding for a Public Library,', sponsor: 'Senior studio', date: 'December 2024', b: ['Designed a bilingual system of 40+ signs and tested it with 12 library visitors; case study at yourname.com/wayfinding'] }],
      pubT: 'Exhibitions', pubs: ['BFA Senior Exhibition, Krannert Art Museum, Champaign, IL, 2025 · Juried Student Show, [Gallery], 2024'],
      ress: [{ name: 'Independent Study: Type and Readability on Transit Signs,', link: 'yourname.com/type-study,', year: '2024', b: ['Compared 6 typefaces at distance and speed with 20 riders, and summarized findings in a printed specimen'] }],
      awards: [['Type Directors Club,', 'Certificate of Typographic Excellence (Student),', '2024'], ['AIGA Student Show,', 'Selected Work,', '2025']],
      invs: [{ role: 'President,', org: 'AIGA Student Group, University of Illinois', dates: 'September 2023 - May 2025', b: ['Led a team of 6 to plan talks, studio visits and a zine that reached 200+ students', 'Coordinated pro bono design for 2 campus nonprofits'] }],
      skills: [['Design', 'Typography, Branding &amp; Identity, Layout, Illustration, Packaging, Motion Graphics, Print Production'], ['Technical', 'Adobe InDesign, Adobe Illustrator, Adobe Photoshop, Adobe After Effects, Figma'], ['Leadership', 'Art Direction, Client Communication, Collaboration, Public Presentation']],
      edu: [{ uni: 'University of Illinois Urbana-Champaign', deg: 'Bachelor of Fine Arts in Graphic Design', dates: 'August 2021 - May 2025', gpa: 'GPA: 3.78/4.0 · Minor in Marketing', courses: 'Relevant Courses: Typography I–II, Visual Communication, Branding Systems, Interaction Design, Print Production, Motion Design' }],
      cert: 'Certification: Adobe Certified Professional in Print &amp; Digital Media Publication (InDesign), 2024',
      courseTip: 'typography, branding, interaction and print production courses',
      certTip: 'Adobe Certified Professional',
      verbs: 'designed, art-directed, typeset, illustrated, produced, presented',
      freelance: 'Freelance Designer, Self-employed',
      awardsTip: 'Type Directors Club student awards, AIGA student shows, and juried exhibitions',
      invTip: 'an AIGA student group, a student publication, or pro bono design for nonprofits',
      skillsTip: 'InDesign, Illustrator and Figma next to typography, branding and print production',
      ex: [
        ['OK', [['x', 'Designed packaging for a local bakery'], ['', '.']], 'Says what you did, but not why it mattered.'],
        ['Better', [['x', 'Designed the identity and packaging for a local bakery'], ['', ', '], ['y', 'helping lift weekend sales of packaged loaves 25%'], ['', '.']], 'Adds the result, so the reader knows it mattered.'],
        ['Best', [['x', 'Designed the identity and packaging for a local bakery'], ['', ', '], ['y', 'helping lift weekend sales of packaged loaves 25%'], ['', ', '], ['z', 'by surveying 60 shoppers, testing 3 label systems and building print-ready dielines the client uses in-house'], ['', '.']], 'Adds how you did it, so the reader sees your process and skills.']
      ]
    }))
  };
  /* Guide text templates: {label}, {verbs} etc. fill in from the program's example; {arrow} is an arrow;
     [pdf: …] / [web: …] show only for that portfolio format; [degrees: …] when the example lists several degrees;
     [exhibitions: …] when it lists exhibitions instead of publications. */
  /* ================= GUIDES =================
     The resume and portfolio guides live in guides.js, which the theme loads only where a guide is shown (and in the
     block editor). G holds what they share with the rest of the site; it's empty on every other page. */
  function rsNorm(o) {
    if (!o || typeof o !== 'object') return o;
    var c = {}, arr = function (v) { return Array.isArray(v) ? v : (v == null || v === '' ? [] : [v]); };
    Object.keys(o).forEach(function (k) { c[k] = o[k]; });
    if (!c.jobs && (c.exp || c.exp2)) c.jobs = [c.exp, c.exp2].filter(Boolean);
    if (!c.projs && c.proj) c.projs = [c.proj];
    if (!c.pubs && c.pub != null) c.pubs = arr(c.pub);
    if (!c.ress && c.res) c.ress = [c.res];
    if (!c.invs && c.inv) c.invs = [c.inv];
    ['exp', 'exp2', 'proj', 'pub', 'res', 'inv'].forEach(function (k) { delete c[k]; });
    ['jobs', 'projs', 'ress', 'invs'].forEach(function (k) { c[k] = arr(c[k]).map(function (x) { if (!x || typeof x !== 'object' || Array.isArray(x)) return x; var y = {}; Object.keys(x).forEach(function (q) { y[q] = x[q]; }); y.b = arr(y.b); return y; }); });
    ['pubs', 'awards', 'skills', 'edu'].forEach(function (k) { c[k] = arr(c[k]); });
    return c;
  }
  /* Each entry is wrapped in .rd-it (data-it="list.n") and each bullet carries data-b="list.n.m", so the editor can add,
     move and remove them. The first entry of a section keeps the part tags (data-k) that steps pin. */

  /* Generators shared by the examples and the smart blocks (1.17.0: smart blocks have their own settings) */
  var G = window.CI_GUIDES ? window.CI_GUIDES({ $: $, $$: $$, RM: RM, store: store, esc: esc, safeUrl: safeUrl, ARR: ARR, CI: CI, QS: QS, EDIT: EDIT, BLOCKS: BLOCKS, on: on, raw: raw, T: T, TR: TR, TD: TD, S: S, blockSteps: blockSteps, RGP: RGP, get GUIDE_SLOT() { return GUIDE_SLOT; }, get STEP_TOTAL() { return STEP_TOTAL; } }) : {};
  /* ================= MOTION ================= */
  function countTo(el, to, dec, suf) {
    if (!el) return;
    dec = dec || 0; suf = suf || '';
    var from = parseFloat(el.dataset.cur || '0') || 0;
    el.dataset.cur = String(to);
    if (RM) { el.textContent = to.toFixed(dec) + suf; return; }
    var t0 = performance.now(), dur = 900;
    function f(t) { var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3); el.textContent = (from + (to - from) * e).toFixed(dec) + suf; if (k < 1) requestAnimationFrame(f); }
    requestAnimationFrame(f);
  }
  var io = null;
  function setupReveals(root) {
    if (io) io.disconnect();
    var els = $$('[data-reveal], [data-count], #timeline, .timeline', root);
    if (!('IntersectionObserver' in window)) { els.forEach(function (el) { fire(el); }); return; }
    io = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) { if (en.isIntersecting) { fire(en.target); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: .12 });
    var h = innerHeight, tops = els.map(function (el) { return el.getBoundingClientRect().top; });
    els.forEach(function (el, i) {
      if (tops[i] < h * .92) { fire(el, true); return; }
      if (el.hasAttribute('data-reveal') && !RM) el.classList.add('pending');
      io.observe(el);
    });
  }
  function fire(el, immediate) {
    el.classList.remove('pending');
    if (el.id === 'timeline' || el.classList.contains('timeline')) el.classList.add('go');
    if (el.dataset.count != null && !el.closest('#job-list')) { el.dataset.cur = '0'; countTo(el, parseFloat(el.dataset.count), +(el.dataset.dec || 0), el.dataset.suf || ''); }
  }
  function moveInd(tabs) {
    if (!tabs) return;
    var sel = $('[aria-selected="true"]', tabs), ind = $('.ind', tabs);
    if (!sel || !ind) return;
    ind.style.left = sel.offsetLeft + 'px'; ind.style.width = sel.offsetWidth + 'px';
  }
  function setupMagnetic(root) {
    if (RM || !FINE) return;
    $$('.magnetic', root).forEach(function (b) {
      if (b.hasAttribute('data-mag')) return; b.setAttribute('data-mag', '');
      b.addEventListener('pointermove', function (e) { var r = b.getBoundingClientRect(); var x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2; b.style.transform = 'translate(' + (x * .18).toFixed(1) + 'px,' + (y * .3).toFixed(1) + 'px)'; });
      b.addEventListener('pointerleave', function () { b.style.transform = ''; });
    });
  }
  function burst(x, y) {
    if (RM) return;
    var shapes = ['50%', '0 0 0 100%', '0'], colors = ['var(--orange)', 'var(--ink)', 'var(--mist)', 'var(--orange-ink)'];
    for (var i = 0; i < 26; i++) {
      var p = document.createElement('span'), s = 8 + Math.random() * 14;
      p.className = 'particle';
      p.style.cssText = 'left:' + x + 'px;top:' + y + 'px;width:' + s + 'px;height:' + s + 'px;background:' + colors[i % 4] + ';border-radius:' + shapes[i % 3];
      document.body.appendChild(p);
      var a = Math.random() * Math.PI * 2, d = 90 + Math.random() * 180;
      var anim = p.animate([{ transform: 'translate(-50%,-50%) rotate(0)', opacity: 1 }, { transform: 'translate(' + (Math.cos(a) * d - s / 2) + 'px,' + (Math.sin(a) * d + 60 - s / 2) + 'px) rotate(' + (Math.random() * 540 - 270) + 'deg)', opacity: 0 }], { duration: 900 + Math.random() * 600, easing: 'cubic-bezier(.2,.8,.2,1)' });
      (function (el) { anim.onfinish = function () { el.remove(); }; })(p);
    }
  }
  var toastT = null;
  function toast(html) { var t = $('#toast'); t.innerHTML = html; t.classList.add('show'); clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove('show'); }, 2600); }

  /* home: typewriter + chips + path + stack */
  // it pauses while the box is off-screen or the tab is hidden, and goes on when it's back (audit P22)
  var typeT = null, typeIO = null, typeGo = null;
  function typewriter() {
    var input = $('#home-find'); if (!input) return;
    clearTimeout(typeT); typeT = null; typeGo = null;
    if (typeIO) { typeIO.disconnect(); typeIO = null; }
    if (TR('Home|Hero › Finder placeholder', 'Try “internship credit” or “portfolio”') !== 'Try “internship credit” or “portfolio”') return; // staff's own wording (home.js) stays as it is
    if (RM) return; // with motion off, the default placeholder (home.js) stays as it is
    var phrases = ['Try “internship credit”', 'Try “portfolio review”', 'Try “sponsor a studio”', 'Try “career fair”', 'Try “post a role”'];
    var pi = 0, ci = 0, del = false, seen = true;
    function step() {
      typeT = null;
      if (!document.body.contains(input)) { if (typeIO) { typeIO.disconnect(); typeIO = null; } typeGo = null; return; }
      if (document.hidden || !seen) return; // paused: typeGo() starts it again
      if (document.activeElement === input || input.value) { typeT = setTimeout(step, 600); return; }
      var p = phrases[pi];
      ci += del ? -1 : 1;
      input.placeholder = p.slice(0, ci) + (ci < p.length || del ? '' : '');
      var wait = del ? 28 : 55;
      if (!del && ci >= p.length) { del = true; wait = 1600; }
      else if (del && ci <= 4) { del = false; pi = (pi + 1) % phrases.length; wait = 250; }
      typeT = setTimeout(step, wait);
    }
    typeGo = function () { if (!typeT) step(); };
    if (window.IntersectionObserver) { typeIO = new IntersectionObserver(function (es) { seen = es[es.length - 1].isIntersecting; if (seen && typeGo) typeGo(); }); typeIO.observe(input); }
    step();
  }
  on(document, 'visibilitychange', function () { if (!document.hidden && typeGo) typeGo(); });
  function matchIntents(q) {
    var w = q.trim().toLowerCase().split(/\s+/).filter(Boolean);
    return w.length ? INTENTS.filter(function (it) { var s = (it[0] + ' ' + it[1] + ' ' + it[2]).toLowerCase(); return w.every(function (x) { return s.indexOf(x) > -1; }); }) : INTENTS;
  }
  function renderHomeChips() {
    var box = $('#home-chips'); if (!box) return;
    var q = ($('#home-find') || {}).value || '';
    var m = matchIntents(q).slice(0, 6);
    box.innerHTML = m.length ? m.map(function (it, i) { return '<button class="chip" type="button" style="--i:' + i + '" data-action="intent" data-r="' + attr(it[1]) + '"' + (it[3] ? ' data-interest="' + esc(it[3]) + '"' : '') + '>' + esc(it[0]) + ' →</button>'; }).join('') : '<span class="muted" style="align-self:center">No match. <button class="link" type="button" data-action="intent" data-r="contact">Ask Industry Relations</button></span>';
  }
  var pathIO = null, activeCh = -1;
  function setupPath() {
    if (pathIO) { pathIO.disconnect(); pathIO = null; }
    activeCh = -1;
    updatePath();
  }
  function updatePath() {
    var chs = $$('.chapter'); if (!chs.length) return;
    var mid = innerHeight * .5, tops = chs.map(function (c) { return c.getBoundingClientRect().top; });
    var a = 0; tops.forEach(function (t, i) { if (t < mid) a = i; });
    setChapter(a);
    var span = tops[tops.length - 1] - tops[0];
    var p = span > 0 ? Math.min(1, Math.max(0, (mid - tops[0]) / span)) : 0;
    var r = $('#rail'); if (r) r.style.transform = 'scaleX(' + (.04 + .96 * p).toFixed(4) + ')';
  }
  function setChapter(i) {
    if (i === activeCh) return; activeCh = i;
    var n = $('#pnum'), w = $('#pwhen');
    if (n) { n.textContent = String(i + 1).padStart(2, '0'); n.classList.remove('flip'); void n.offsetWidth; n.classList.add('flip'); }
    var chEl = $$('.chapter')[i];
    if (w) w.textContent = String((chEl && chEl.getAttribute('data-when')) || (PATH[i] || [''])[0]);
    $$('.chapter').forEach(function (c) { c.classList.toggle('dim', +c.dataset.i !== i); });
    $$('.ticks button').forEach(function (b) { if (+b.dataset.i === i) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); });
  }
  function setupScroller() {
    var sc = $('#scroller'); if (!sc || sc.hasAttribute('data-bound')) return; sc.setAttribute('data-bound', '');
    var down = false, sx = 0, sl = 0, moved = false;
    sc.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; down = true; moved = false; sx = e.clientX; sl = sc.scrollLeft; });
    on(window, 'pointermove', function (e) { if (!down) return; var dx = e.clientX - sx; if (Math.abs(dx) > 4) { moved = true; sc.classList.add('drag'); } sc.scrollLeft = sl - dx; });
    on(window, 'pointerup', function () { if (!down) return; down = false; sc.classList.remove('drag'); });
    sc.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  }

  /* scroll-linked: progress bar, stacking cards, credit steps line */
  var ticking = false;
  function onScroll() {
    if (ticking) return; ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      var max = document.documentElement.scrollHeight - innerHeight;
      var pg = $('#progress'); if (pg) pg.style.transform = 'scaleX(' + (max > 0 ? scrollY / max : 0) + ')';
      if ($('#path-list')) updatePath();
      if (RM) return;
      // every position is read first and every style written after, so the browser lays the page out once per frame
      var cards = $$('.stack .scard');
      var ps = cards.map(function (c) {
        var next = c.nextElementSibling; if (!next || !next.classList.contains('scard')) return -1;
        var r = next.getBoundingClientRect(), top = parseFloat(getComputedStyle(c).top) || 0;
        return Math.min(1, Math.max(0, 1 - (r.top - top) / (innerHeight * .7)));
      });
      var steps = $('#steps'), sk = 0, lit = [];
      if (steps) {
        var sr = steps.getBoundingClientRect(), mid = innerHeight * .6;
        sk = Math.min(1, Math.max(0, (mid - sr.top) / sr.height));
        lit = $$('.step', steps).map(function (s) { return [s, s.getBoundingClientRect().top < mid]; });
      }
      cards.forEach(function (c, i) {
        var p = ps[i];
        c.style.transform = p < 0 ? '' : 'scale(' + (1 - .05 * p).toFixed(4) + ')';
        c.style.filter = p < 0 ? '' : 'brightness(' + (1 - .12 * p).toFixed(3) + ')';
      });
      if (steps) {
        $('#steps-line').style.transform = 'scaleY(' + sk.toFixed(3) + ')';
        lit.forEach(function (x) { x[0].classList.toggle('lit', x[1]); });
      }
      // steps lists on pages built from blocks (1.32.0), the same way: positions read first, styles written after
      $$('.ci-steps-live').map(function (l) {
        var r = l.getBoundingClientRect(), m = innerHeight * .6;
        return [l, Math.min(1, Math.max(0, (m - r.top) / r.height)), $$(':scope > li:not(.ci-steps-line)', l).map(function (li) { return [li, li.getBoundingClientRect().top < m]; })];
      }).forEach(function (x) {
        var ln = $('.ci-steps-line span', x[0]); if (ln) ln.style.transform = 'scaleY(' + x[1].toFixed(3) + ')';
        x[2].forEach(function (y) { y[0].classList.toggle('lit', y[1]); });
      });
    });
  }
  on(window, 'scroll', onScroll, { passive: true });
  var rzF = 0; // at most once a frame (audit P22)
  on(window, 'resize', function () { if (!rzF) rzF = requestAnimationFrame(function () { rzF = 0; moveInd($('#fair-tabs')); onScroll(); }); });

  /* ================= THEME ================= */
  var ROOT = document.documentElement, DARKQ = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  if (!EDIT) (function () { var t = store.get('ci-theme', null); if (t === 'dark' || t === 'light') ROOT.setAttribute('data-theme', t); })();
  function effTheme() { var t = ROOT.getAttribute('data-theme'); if (t === 'dark' || t === 'light') return t; return DARKQ && DARKQ.matches ? 'dark' : 'light'; }
  function syncThemeBtn() {
    var b = $('#theme-btn'); if (!b) return; var dark = effTheme() === 'dark';
    b.classList.toggle('is-dark', dark); b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode'); b.title = dark ? 'Light mode' : 'Dark mode';
  }
  function toggleTheme(btn) {
    var next = effTheme() === 'dark' ? 'light' : 'dark';
    var apply = function () { ROOT.setAttribute('data-theme', next); store.set('ci-theme', next); syncThemeBtn(); };
    if (document.startViewTransition && !RM) {
      var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
      var rad = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
      ROOT.classList.add('vt-theme');
      var vt = document.startViewTransition(apply);
      vt.ready.then(function () { ROOT.animate({ clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + rad + 'px at ' + x + 'px ' + y + 'px)'] }, { duration: 650, easing: 'cubic-bezier(.2,.8,.2,1)', pseudoElement: '::view-transition-new(root)' }); }).catch(function () {});
      vt.finished.then(function () { ROOT.classList.remove('vt-theme'); }, function () { ROOT.classList.remove('vt-theme'); });
    } else if (!RM) {
      ROOT.classList.add('theme-fade'); apply(); setTimeout(function () { ROOT.classList.remove('theme-fade'); }, 500);
    } else apply();
    toast(next === 'dark' ? '<b>Dark mode</b> on' : '<b>Light mode</b> on');
  }
  if (DARKQ && !EDIT) { var onSys = function () { syncThemeBtn(); }; if (DARKQ.addEventListener) DARKQ.addEventListener('change', onSys); else if (DARKQ.addListener) DARKQ.addListener(onSys); }
  if (!EDIT) syncThemeBtn();

  /* ================= ROUTER ================= */
  var current = null, first = true, pendingAnchor = null;
  var ANCHORS = { expo: 'events.expo', studios: 'partners.studios', levels: 'partners.levels' };
  function scrollToAnchor() {
    if (!pendingAnchor) return;
    var key = pendingAnchor; pendingAnchor = null;
    var el = document.getElementById('sec-' + key);
    if (!el && ANCHORS[key]) el = $('[data-sec="' + ANCHORS[key] + '"]');
    if (el) setTimeout(function () { el.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'start' }); }, 80);
  }
  function closeNav(except) {
    $$('#nav .ng').forEach(function (g) { if (g === except) return; g.classList.remove('open'); g.querySelector('.ng-btn').setAttribute('aria-expanded', 'false'); });
  }
  function openGroup(g) { closeNav(g); g.classList.add('open'); g.querySelector('.ng-btn').setAttribute('aria-expanded', 'true'); }
  function route() {
    var parts = (location.hash || '#home').slice(1).split('/'), r = parts[0];
    if (r === 'outcomes') r = 'pathways';
    if (r === 'events' && parts[1] === 'expo') { r = 'expo'; parts = [r]; }
    pendingAnchor = parts[1] || null;
    if (!V[r]) r = 'home';
    if (r === current && !first) { closeNav(); scrollToAnchor(); return; }
    var doRender = function () { render(r); };
    if (!first && document.startViewTransition && !RM) document.startViewTransition(doRender); else doRender();
  }
  /* Page snapshots (inc/snapshot.php): when the page was opened to take one, post the HTML just drawn and tell the
     window that opened it (the editor, or Site Content › Page snapshots) how it went. */
  var snapSent = false;
  function sendSnapshot(html, mounts) {
    snapSent = true;
    var tell = function (state) { try { if (window.parent !== window) window.parent.postMessage({ ciSnapshot: state, id: CI.snapshot.id }, location.origin); } catch (e) {} };
    api('snapshot', { method: 'POST', body: mounts ? { id: CI.snapshot.id, mounts: mounts } : { id: CI.snapshot.id, html: html } }).then(function () { tell('ok'); }).catch(function () { tell('fail'); });
  }
  function render(r) {
    current = r;
    var view = $('#view');
    view.innerHTML = V[r]();
    rewriteLinks(view);
    if (CI.snapshot && !snapSent) sendSnapshot(view.innerHTML); // the page as first drawn, before any animation touches it
    tsMount(view);
    view.classList.remove('enter'); void view.offsetWidth; if (!first) view.classList.add('enter');
    $$('#nav a').forEach(function (a) { if (a.dataset.r === r) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    $$('#nav .ng').forEach(function (g) { g.classList.toggle('cur', !!g.querySelector('a[data-r="' + r + '"]')); });
    closeNav();
    var nv = $('#nav'), mb = $('#menu-btn');
    if (nv) nv.classList.remove('open');
    if (mb) { mb.setAttribute('aria-expanded', 'false'); mb.textContent = mb.dataset.label || 'Menu'; }
    if (!first) { window.scrollTo({ top: Math.max(0, view.getBoundingClientRect().top + scrollY - 120), behavior: 'instant' }); try { view.focus({ preventScroll: true }); } catch (e) {} }
    setupWidgets();
    setupReveals(view);
    setupMagnetic(view);
    onScroll();
    first = false;
    scrollToAnchor();
  }
  /* Bring the drawn sections' live parts to life: feeds, lists, forms, guides, scroll effects. */
  /* A section's place on a page built from blocks: draw the section there, with its block's wording and settings. */
  function mountSection(m) {
    var b = BLOCKS && BLOCKS[+m.getAttribute('data-ci-n')];
    if (!b || b.s !== m.getAttribute('data-ci-sec')) b = { s: m.getAttribute('data-ci-sec') };
    // drawn again: number it from where it was first numbered, then carry on from where the page was
    var keep = null;
    if (m.hasAttribute('data-sec-n')) { keep = [SEC_N, HOME_N]; SEC_N = +m.getAttribute('data-sec-n'); HOME_N = +m.getAttribute('data-home-n'); }
    else { m.setAttribute('data-sec-n', SEC_N); m.setAttribute('data-home-n', HOME_N); }
    BODY_ONLY = !!b.h; NUM_FIX = b.num || '';
    m.classList.toggle('ci-h-off', !!b.h);
    try {
      var html = renderSection(b);
      m.innerHTML = html;
      // a feature with nothing to show (no partners yet…, or a box drawn hidden until GET /expo/me answers) hides the
      // heading around it, as the whole section did; the Expo features reveal it when their box fills (expo-live.js)
      var around = b.c && m.closest('.wp-block-group.is-style-section');
      if (around) around.hidden = !html.trim() || (m.children.length === 1 && m.firstElementChild.hidden);
    } catch (e) { if (window.console) console.error('[Careers & Industry] section ' + b.s + ':', e); }
    BODY_ONLY = false; NUM_FIX = '';
    if (keep) { SEC_N = keep[0]; HOME_N = keep[1]; }
    tsMount(m);
  }
  function nativeView() { var el = $('#view'); return el && el.classList.contains('ci-native') ? el : null; }
  /* Does this page show a section from that page (e.g. the contact form placed on another page)? */
  function hasMount(page) { var el = nativeView(); return !!(el && $$('.ci-mount[data-ci-sec]', el).some(function (m) { return m.getAttribute('data-ci-sec').split('.')[0] === page; })); }
  /* Redraw a page's sections after a change (a form sent, filters cleared): the whole page, or on a page built from
     blocks, only the sections from that page, in their places. */
  function rerender(page) {
    var el = nativeView();
    if (!el) { render(page); return; }
    $$('.ci-mount[data-ci-sec]', el).forEach(function (m) { if (m.getAttribute('data-ci-sec').split('.')[0] === page) mountSection(m); });
    setupWidgets(); rewriteLinks(el); setupReveals(el); setupMagnetic(el); onScroll();
  }
  function setupWidgets() {
    if ($('#home-chips')) { renderHomeChips(); typewriter(); }
    if ($('#path-list')) setupPath(); else if (pathIO) { pathIO.disconnect(); pathIO = null; }
    if ($('#scroller')) setupScroller();
    if ($('#hj-n') && FEED_STATE !== 'loading') updateHomeJobs();
    if ($('#job-list')) renderJobs();
    if ($('#elig-result')) renderElig();
    if ($('#fair-panel')) renderFairPanel();
    if ($('#ev-list')) renderEvents();
    if ($('[data-ev-signup]')) fillEvSignups();
    if ($('[data-ev-booking]')) fillEvBooking();
    if ($('#cd-d')) { tickCountdown(); if (!cdTimer) cdTimer = setInterval(tickCountdown, 1000); }
    if ($('#pg')) G.renderPG();
    if ($('#sp-grid')) renderSP();
    if ($('#rg')) { G.renderRG(); var jmp = store.get('ci-rg-jump', null); if (jmp != null) { store.set('ci-rg-jump', null); setTimeout(function () { G.rgGo(+jmp); }, RM ? 50 : 650); } }
    if ($('#bk-times')) { if (ADV && ADV.type === advType()) renderAdv(); else loadAdvising(); }
  }
  on(window, 'hashchange', function () { pendingAnchor = (location.hash || '').slice(1) || null; scrollToAnchor(); });
  /* Old-style #view links inside page content go to the real page. */
  on(document, 'click', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="#"]'); if (!a || e.defaultPrevented) return;
    // The account page uses #events, #advising… for its own tabs; leave those to account.js.
    if (a.closest('#view[data-view="account"], #ac-modal')) return;
    var h = a.getAttribute('href').slice(1); if (!h) return;
    var p = h.split('/');
    if (!ROUTES[p[0]]) return;
    e.preventDefault();
    if (p[0] === current) { if (p[1]) { history.replaceState(null, '', '#' + p[1]); pendingAnchor = p[1]; scrollToAnchor(); } else window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); return; }
    location.href = routeUrl(h);
  });
  function rewriteLinks(root) {
    $$('a[href^="#"]', root).forEach(function (a) { var u = routeUrl(a.getAttribute('href').slice(1)); if (u && a.getAttribute('href').slice(1).split('/')[0] !== current) a.setAttribute('href', u); });
  }
  /* ================= MOTION ON BLOCKS (1.32.0) =================
     A page built from blocks keeps the site's motion: block styles (and the classes the converter writes) are given the
     markup the site's own effects use. The saved blocks don't change; this runs as the page is drawn. */
  var PLACEHOLDER_RE = /\/assets\/patterns\/placeholder\.svg/;
  function setupMotion(root) {
    if (!root || root.hasAttribute('data-motion')) return; root.setAttribute('data-motion', '');
    // rising headline: each line (split at line breaks) rises; bold lines heavy, a line wrapped in <i>/<em> orange with the swash (upright: CSS)
    $$('h1.is-style-rising, h2.is-style-rising, h3.is-style-rising, .ci-hero h1', root).forEach(function (h) {
      var lines = h.innerHTML.split(/<br\s*\/?>/i);
      h.innerHTML = lines.map(function (l, k) {
        var it = /^\s*<(em|i)>[\s\S]*<\/\1>\s*$/i.test(l), b = /^\s*<(strong|b)>[\s\S]*<\/\1>\s*$/i.test(l);
        var inner = l.replace(/^\s*<(em|i|strong|b)>|<\/(em|i|strong|b)>\s*$/gi, '');
        return '<span class="ln' + (b ? ' b' : '') + (it ? ' i' : '') + '" style="--k:' + k + '"><span>' + (it ? '<span class="swash-wrap">' + inner + '<svg class="swash" viewBox="0 0 600 40" preserveAspectRatio="none" aria-hidden="true"><path d="M6 28 C 120 8, 260 36, 380 18 S 560 10, 594 22"/></svg></span>' : inner) + '</span></span>';
      }).join('');
      h.classList.add('ci-rising');
    });
    // year by year: the left column gets the sticky meter; each group in the right column is a chapter
    $$('.wp-block-columns.is-style-path, .wp-block-columns:has(> .wp-block-column > .ci-chapter)', root).slice(0, 1).forEach(function (cols) {
      var c = $$(':scope > .wp-block-column', cols); if (c.length < 2) return;
      var chs = $$(':scope > .wp-block-group', c[1]); if (!chs.length) return;
      var when = chs.map(function (g) { var e = $('.is-style-eyebrow', g); return e ? e.textContent.replace(/^\s*\d+\s*·\s*/, '').trim() : ''; });
      cols.classList.add('path'); c[0].classList.add('path-aside'); c[1].classList.add('path-list'); c[1].id = 'path-list';
      chs.forEach(function (g, i) { g.classList.add('chapter'); g.setAttribute('data-i', i); g.setAttribute('data-when', when[i]); var e = $('.is-style-eyebrow', g); if (e) e.classList.add('when'); });
      c[0].insertAdjacentHTML('beforeend', '<div class="meter"><span class="pnum" id="pnum" aria-hidden="true">01</span><span class="pwhen" id="pwhen" aria-hidden="true">' + esc(when[0] || '') + '</span><div class="rail" aria-hidden="true"><span id="rail"></span></div><nav class="ticks" aria-label="Jump to a step">' +
        when.map(function (w, i) { return '<button type="button" data-action="path-go" data-i="' + i + '" aria-label="' + esc(w) + '">' + esc(w.split(/\s+/)[0]) + '</button>'; }).join('') + '</nav></div>');
    });
    // stack on scroll: the cards stick and stack, smallest first; "commitment N of 5" draws its bar
    // each card is drawn as the site's own: its text on the left, its button on the right (1.32.1)
    $$('.wp-block-group.is-style-stack, .ci-ways', root).forEach(function (g) {
      if (g.classList.contains('stack')) return;
      if (!g.classList.contains('is-style-stack') && !/commitment \d of 5/i.test(g.textContent)) return; // only the ways in, not every tile grid
      g.classList.remove('ci-ways'); g.classList.add('stack'); // the stack's look, not the tile grid's
      if (g.closest('.wp-block-column, .split')) g.classList.add('stack-aside'); // beside a heading: the partners page's smaller cards
      $$(':scope > .wp-block-group', g).forEach(function (c, i) {
        c.classList.remove('ci-hot', 'ci-dark', 'ci-way'); // the stack's own colours, smallest commitment first, as on the site
        c.classList.add('scard', 's' + (i % 5)); c.style.setProperty('--i', i);
        var k = $('.ci-k, .is-style-eyebrow', c), m = k && k.textContent.match(/commitment (\d) of 5/i);
        if (k) k.classList.add('tm');
        if (m) {
          k.textContent = k.textContent.replace(/\s*·?\s*commitment \d of 5/i, '');
          k.insertAdjacentHTML('afterend', '<div class="meterbar" role="img" aria-label="Commitment ' + m[1] + ' of 5">' + [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= +m[1] ? 'on' : '') + '"></span>'; }).join('') + '</div>');
        }
        // the link at the foot becomes the card's button
        var go = $(':scope > .ci-go', c), a = go && go.querySelector('a');
        if (a) {
          a.className = 'btn solid magnetic';
          a.innerHTML = esc(a.textContent.replace(/\s*→\s*$/, '')) + ' ' + ARR;
          go.replaceWith(a);
        }
        // the text in one column beside the button, as the site's cards
        var tx = document.createElement('div'); tx.className = 'tx';
        $$(':scope > *', c).forEach(function (x) { if (x !== a && !x.classList.contains('wp-block-buttons')) tx.appendChild(x); });
        c.insertBefore(tx, c.firstChild);
      });
    });
    // timeline: rows become steps on a line that draws when it comes into view ([when] title, text)
    $$('ul.is-style-timeline, ol.is-style-timeline', root).forEach(function (l) {
      var items = $$(':scope > li', l);
      var html = items.map(function (li, i) {
        var st = $$(':scope > strong', li), when = st[0] ? st[0].innerHTML : '', title = st[1] ? st[1].innerHTML : '';
        var rest = li.innerHTML; st.slice(0, 2).forEach(function (x) { rest = rest.replace(x.outerHTML, ''); });
        return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + when + '</span>' + (title ? '<b>' + title + '</b>' : '') + '<span class="muted small">' + rest.trim() + '</span></div>';
      }).join('');
      l.insertAdjacentHTML('afterend', '<div class="timeline" style="--n:' + Math.min(items.length, 5) + '"><span class="tl" aria-hidden="true"><span></span></span>' + html + '</div>');
      l.hidden = true;
    });
    // steps: a line draws down the numbers as you scroll, and each number lights up as it's reached
    $$('ol.is-style-steps', root).forEach(function (l) { l.classList.add('ci-steps-live'); l.insertAdjacentHTML('afterbegin', '<li class="ci-steps-line" aria-hidden="true"><span></span></li>'); });
    // marquee: the list's items move across the page
    $$('ul.is-style-marquee, ol.is-style-marquee', root).forEach(function (l) {
      var names = $$(':scope > li', l).map(function (li) { return li.textContent.trim(); }).filter(Boolean); if (!names.length) return;
      var list = names.length < 4 ? names.concat(names, names) : names;
      l.insertAdjacentHTML('afterend', '<div class="marquee" role="marquee" aria-label="' + esc(names.join(', ')) + '"><div class="marquee-track" aria-hidden="true">' + list.concat(list).map(function (n) { return '<span>' + esc(n) + '</span><b aria-hidden="true">✺</b>'; }).join('') + '</div></div>');
      l.hidden = true;
    });
    // figures count up to their number when they come into view ("30+", "3.3", "45 hrs")
    $$('p.is-style-big-number', root).forEach(function (p) {
      var m = p.textContent.trim().match(/^(\d+(?:\.(\d+))?)(\D.*)?$/); if (!m || p.hasAttribute('data-count')) return;
      p.setAttribute('data-count', m[1]); p.setAttribute('data-dec', m[2] ? m[2].length : 0); p.setAttribute('data-suf', m[3] || '');
    });
    // floating shapes (the Expo's orb and quarter circle)
    $$('.ci-shapes, .ci-expo-banner', root).forEach(function (g) { g.classList.add('ci-shapes'); g.insertAdjacentHTML('afterbegin', '<span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span>'); });
    // drawn art: a placeholder image shows one of the site's drawings until a real photo is chosen
    $$('figure.wp-block-image img', root).filter(function (img) { return PLACEHOLDER_RE.test(img.getAttribute('src') || ''); }).forEach(function (img, i) {
      img.insertAdjacentHTML('beforebegin', art(i % 3).replace('class="art"', 'class="art ci-drawn" role="img" aria-label="' + esc(img.getAttribute('alt') || '') + '"'));
      img.hidden = true;
    });
    // a photo strip scrolls sideways, so the keyboard must be able to reach it
    $$('.wp-block-gallery.is-style-strip', root).forEach(function (g) { if (!g.hasAttribute('tabindex')) { g.setAttribute('tabindex', '0'); g.setAttribute('role', 'region'); g.setAttribute('aria-label', 'Photos (scrolls sideways)'); } });
    // as on the site's own pages: a section's body fades in, and buttons lean toward the pointer
    $$('.wp-block-columns.is-style-split > .wp-block-column:last-child, .wp-block-columns.is-style-path > .wp-block-column:last-child', root).forEach(function (c) { if (!c.hasAttribute('data-reveal')) c.setAttribute('data-reveal', ''); });
    $$('.wp-block-button__link', root).forEach(function (a) { a.classList.add('magnetic'); });
  }
  /* ================= "SHOW TO" ON GROUP BLOCKS (1.43.0) =================
     The server marks each group (data-ci-show, inc/block-styles.php) and blocks.css hides it until this decides: it
     reveals the groups whose audience matches the viewer (data-ci-show-on) and hides the rest (data-ci-show-off).
     Page tailoring, not access control. ciShowMatch() mirrors cic_expo_show_match() (careers-industry-core
     inc/expo/rules.php) exactly; dev/checks.php runs both on one matrix (this one with node). */
  function ciShowMatch(show, v) {
    var k = v.kind || '';
    if (show === '' || (v.signed_in && k === 'admin')) return true;
    if (show === 'signed-out') return !v.signed_in;
    if (!v.signed_in || !v.approved) return false;
    switch (show) {
      case 'students': return k === 'student';
      case 'faculty': return k === 'faculty';
      case 'alumni': return k === 'alumni';
      case 'partners': return k === 'employer' || k === 'community' || (k === 'alumni' && !!v.alum_employer);
      case 'exhibitors': return !!v.exhibitor;
      case 'attendees': return !!v.attending;
      case 'presenters': return !!v.presenter;
    }
    return false;
  }
  var expoMeOnce = null;
  function expoMe() { // the Expo features' shared GET /expo/me when they're on the page, else one request of our own
    if (typeof SEC_API.expoMe === 'function') return SEC_API.expoMe();
    if (!expoMeOnce) expoMeOnce = ME && REST && !EDIT ? api('expo/me') : Promise.reject(new Error('no expo/me'));
    return expoMeOnce;
  }
  function ciShow() {
    var groups = $$('[data-ci-show]:not([data-ci-show-on]):not([data-ci-show-off])');
    if (!groups.length) return;
    var k = ME ? ME.kind || '' : '', ok = !!(ME && ME.status === 'approved');
    var v = { signed_in: !!ME, kind: k, approved: ok, alum_employer: !!(ME && ME.alumEmployer), exhibitor: false, attending: false, presenter: false };
    var set = function (g, on) { g.removeAttribute(on ? 'data-ci-show-off' : 'data-ci-show-on'); g.setAttribute(on ? 'data-ci-show-on' : 'data-ci-show-off', ''); };
    // only these need /expo/me, and only for viewers who could match: they stay hidden until it answers (or if it fails)
    var needs = function (s) {
      if (!ME || !ok || k === 'admin') return false;
      if (s === 'exhibitors') return k === 'employer' || k === 'community' || k === 'alumni';
      if (s === 'attendees') return k === 'student' || k === 'faculty' || k === 'alumni';
      if (s === 'presenters') return true; // any approved account (not staff) can be named a presenter
      return false;
    };
    var later = groups.filter(function (g) { var s = g.getAttribute('data-ci-show'); if (needs(s)) return true; set(g, ciShowMatch(s, v)); return false; });
    if (!later.length) return;
    expoMe().then(function (d) {
      v.exhibitor = !!(d && d.exhibitor); // the server's one Exhibitor rule (cic_expo_is_exhibitor())
      v.attending = !!(d && d.attending);
      v.presenter = !!(d && d.presenter);
      later.forEach(function (g) { set(g, ciShowMatch(g.getAttribute('data-ci-show'), v)); });
    }).catch(function () { later.forEach(function (g) { set(g, false); }); });
  }
  function mount() {
    ciShow();
    var el = $('#view');
    if (!el) { first = false; return; }
    // a page built from blocks (1.22.0): WordPress drew it; bring its scroll reveals and magnetic buttons to life
    if (el.classList.contains('ci-native')) {
      first = false;
      // sections placed among the blocks: each fills its place, in page order (CI.blocks)
      PAGE_NUM = PAGE_NUMS[el.getAttribute('data-view')] || ''; SEC_N = 0; HOME_N = 0;
      if (QS.get('q') && el.getAttribute('data-view') === 'jobs') S.jq = QS.get('q'); // Quick find's role, as on a page made only of sections
      $$('.ci-mount[data-ci-sec]', el).forEach(mountSection);
      setupMotion(el);
      if (QS.get('interest')) S.interest = QS.get('interest');
      setupWidgets();
      if ($('#hj-n, #job-list')) loadFeed();
      // a snapshot of a page built from blocks keeps what each section drew in its place (WordPress draws the rest)
      if (CI.snapshot && !snapSent) {
        var mounts = {};
        $$('.ci-mount[data-ci-n]', el).forEach(function (m) { rewriteLinks(m); mounts[m.getAttribute('data-ci-n')] = m.innerHTML; });
        if (Object.keys(mounts).length) sendSnapshot('', mounts);
        else { try { if (window.parent !== window) window.parent.postMessage({ ciSnapshot: 'skip', id: CI.snapshot.id }, location.origin); } catch (e) {} }
      }
      rewriteLinks(el); setupReveals(el); setupMagnetic(el); onScroll(); scrollToAnchor();
      return;
    }
    var r = el.getAttribute('data-view');
    if (r === 'outcomes') r = 'pathways';
    if (!V[r]) {
      first = false;
      // a page site.js doesn't draw (the account pages): nothing to snapshot, so say so instead of leaving the capture waiting
      if (CI.snapshot) { try { if (window.parent !== window) window.parent.postMessage({ ciSnapshot: 'skip', id: CI.snapshot.id }, location.origin); } catch (e) {} }
      return;
    }
    if (QS.get('interest')) S.interest = QS.get('interest');
    if (QS.get('q') && r === 'jobs') S.jq = QS.get('q');
    pendingAnchor = (location.hash || '').slice(1) || null;
    render(r);
    if ($('#hj-n, #job-list')) loadFeed();
  }
  /* menu groups: click to open, hover on desktop, Escape or outside click to close */
  on(document, 'click', function (e) {
    var b = e.target.closest('.ng-btn');
    if (b) { var g = b.parentElement; if (g.classList.contains('open') && Date.now() - (g._hoverAt || 0) > 500) closeNav(); else openGroup(g); return; }
    if (e.target.closest('.ng-panel a') || !e.target.closest('.ng')) closeNav();
  });
  on(document, 'keydown', function (e) {
    if (e.key !== 'Escape') return;
    var g = $('#nav .ng.open'); if (g) { closeNav(); g.querySelector('.ng-btn').focus(); }
  });
  /* Header account menu (signed in): click to open; Escape, outside click or leaving it closes. */
  (function () {
    var m = $('.acct-menu'); if (!m) return;
    var btn = $('.acct-btn', m), pop = $('.acct-pop', m);
    function set(open) { pop.hidden = !open; btn.setAttribute('aria-expanded', String(open)); }
    btn.addEventListener('click', function () { set(pop.hidden); if (!pop.hidden) { var f = $('a', pop); if (f) f.focus(); } });
    on(document, 'click', function (e) { if (!pop.hidden && !m.contains(e.target)) set(false); });
    pop.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
    m.addEventListener('focusout', function (e) { if (e.relatedTarget && !m.contains(e.relatedTarget)) set(false); });
    on(document, 'keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { set(false); btn.focus(); } });
  })();
  var hoverMQ = window.matchMedia ? matchMedia('(min-width: 1081px) and (hover: hover)') : null, ngTimer = null;
  $$('#nav .ng').forEach(function (g) {
    g.addEventListener('mouseenter', function () { if (!hoverMQ || !hoverMQ.matches) return; clearTimeout(ngTimer); if (!g.classList.contains('open')) g._hoverAt = Date.now(); openGroup(g); });
    g.addEventListener('mouseleave', function () { if (!hoverMQ || !hoverMQ.matches) return; clearTimeout(ngTimer); ngTimer = setTimeout(function () { if (!g.contains(document.activeElement)) { g.classList.remove('open'); g.querySelector('.ng-btn').setAttribute('aria-expanded', 'false'); } }, 160); });
    g.addEventListener('focusout', function (e) { if (!g.contains(e.relatedTarget)) { g.classList.remove('open'); g.querySelector('.ng-btn').setAttribute('aria-expanded', 'false'); } });
  });
  function go(r, interest) { var u = routeUrl(r); if (!u) return; if (interest) u += (u.indexOf('?') > -1 ? '&' : '?') + 'interest=' + encodeURIComponent(interest); if (r === current && !interest) { window.scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }); return; } location.href = u; }

  /* ================= EVENTS ================= */
  on(document, 'click', function (e) {
    var a = e.target.closest('[data-action]'); if (!a) return;
    var act = a.dataset.action;
    switch (act) {
      case 'theme': toggleTheme(a); break;
      case 'palette': openPal(); break;
      case 'close-pal': closePal(); break;
      case 'jf': { var fk = a.dataset.k; S[fk] = a.dataset.v; S.page = 1; saveFilters(); $$('[data-action=jf][data-k="' + fk + '"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === S[fk])); }); renderJobs(); break; }
      case 'jpage': if (!a.disabled) { S.page = +a.dataset.p; renderJobs(); var lt = $('#feed-status'); if (lt) window.scrollTo({ top: lt.getBoundingClientRect().top + scrollY - 100, behavior: RM ? 'auto' : 'smooth' }); } break;
      case 'clear-filters': S.prog = 'all'; S.level = 'all'; S.region = 'all'; S.jq = ''; S.savedOnly = false; S.page = 1; saveFilters(); rerender('jobs'); break;
      case 'save': {
        var id = +a.dataset.id, j = JOBS[id]; if (!j) break;
        var ix = S.saved.indexOf(j.key);
        if (ix > -1) { S.saved.splice(ix, 1); toast(TR('Messages|Saved jobs › Removed', 'Removed from saved roles.')); } else { S.saved.push(j.key); toast(TR('Messages|Saved jobs › Saved', '<b>Saved.</b>') + ' ' + esc(j.title)); }
        store.set('ci-saved-roles-v2', S.saved); syncSaved();
        if (!ME) store.set('ci-saved-roles-who', 'anon');
        $$('[data-action=save][data-id="' + id + '"]').forEach(function (b) { var on = S.saved.indexOf(j.key) > -1; b.setAttribute('aria-pressed', String(on)); if (b.classList.contains('btn')) b.textContent = on ? 'Saved' : 'Save role'; b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop'); });
        var n = $('#saved-n'); if (n) n.textContent = S.saved.length;
        if (S.savedOnly) renderJobs();
        break;
      }
      case 'job': openDrawer(+a.dataset.id, a); break;
      case 'track': { var tj = JOBS[+a.dataset.id]; if (tj) trackJob(tj, a); break; }
      case 'ev-signup': evSignupClick(a); break;
      case 'close-drawer': closeDrawer(); break;
      case 'faq': {
        var i = +a.dataset.i; S.faq = S.faq === i ? -1 : i;
        $$('.faq-item').forEach(function (it, k) { var o = k === S.faq; it.classList.toggle('open', o); $('.faq-q', it).setAttribute('aria-expanded', String(o)); });
        break;
      }
      case 'fair-tab': S.fairTab = a.dataset.v; renderFairPanel(); break;
      case 'ev-aud': S.evAud = a.dataset.v; $$('[data-action=ev-aud]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === S.evAud)); }); renderEvents(); break;
      case 'rg-go': G.rgGo(+a.dataset.i); break;
      case 'rg-ex': S.rgEx = +a.dataset.k; $$('#rg .obb .chip').forEach(function (c) { c.setAttribute('aria-pressed', String(+c.dataset.k === S.rgEx)); }); var nt = $('#obb-note'), ex = G.rgP().ex[S.rgEx]; if (nt) nt.innerHTML = '<b>' + ex[0] + ':</b> ' + esc(ex[2]); G.rgBullet(); requestAnimationFrame(G.rgCamera); break;
      case 'rg-prog': G.rgSetProg(a.dataset.p); break;
      case 'pg-prog': G.pgSetProg(a.dataset.p); break;
      case 'sp-f': S.spF = a.dataset.f; renderSP(); break;
      case 'pg-go': G.pgGo(+a.dataset.i); break;
      case 'pg-fmt': G.pgSetFmt(a.dataset.f); break;
      case 'pg-rs': store.set('ci-rg-jump', 4); go('resume'); break;
      case 'rg-pf': S.pgType = S.rgProg; store.set('ci-pg-type', S.rgProg); go('portfolio'); break;
      case 'rg-copy': G.copyText($('#rd-b1 .b1t').textContent).then(function () { toast(TR('Messages|Copy › Resume line copied', '<b>Copied.</b> Paste it into your resume.')); }); break;
      case 'bk-topic': ADV_SEL.topic = a.dataset.v; $$('[data-action=bk-topic]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === ADV_SEL.topic)); }); var tE = $('#bf-topic .err'); if (tE) tE.textContent = ''; break;
      case 'bk-fmt': ADV_SEL.format = a.dataset.v; $$('[data-action=bk-fmt]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === ADV_SEL.format)); }); break;
      case 'week': S.week = Math.max(0, S.week + +a.dataset.dir); renderAdv(); break;
      case 'slot': if (!a.disabled) { ADV_SEL.ts = +a.dataset.id; $$('.slot').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.dataset.id === ADV_SEL.ts)); }); updateSlotSum(); } break;


      case 'inquire': S.interest = a.dataset.interest || 'Other'; S.sent = null; if (current === 'contact' || hasMount('contact')) rerender('contact'); else go('contact', S.interest); break;
      case 'intent': go(a.dataset.r, a.dataset.interest || ''); break;
      case 'interest': S.interest = a.dataset.v; $$('[data-action=interest]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === S.interest)); }); var h = $('#hint'); if (h) h.textContent = HINTS[S.interest] || ''; break;
      case 'new-inquiry': S.sent = null; rerender('contact'); break;
      case 'copy': {
        var txt = $('#email-text').textContent;
        var done = function () { toast(TR('Messages|Copy › Copied', '<b>Copied.</b>') + ' ' + esc(txt)); };
        try { navigator.clipboard.writeText(txt).then(done, function () { selectText($('#email-text')); }); } catch (err) { selectText($('#email-text')); }
        break;
      }
      case 'path-go': { var ch = $$('.chapter')[+a.dataset.i]; if (ch) window.scrollTo({ top: ch.getBoundingClientRect().top + scrollY - innerHeight * .3, behavior: RM ? 'auto' : 'smooth' }); break; }
      case 'scroll-dates': { var sc = $('#scroller'); if (sc) sc.scrollBy({ left: +a.dataset.dir * Math.min(680, sc.clientWidth * .8), behavior: RM ? 'auto' : 'smooth' }); break; }
    }
  });
  function selectText(el) { try { var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); toast(TR('Messages|Copy › Selected', 'Selected. Press Ctrl+C (or Command+C on a Mac) to copy.')); } catch (e) {} }
  var jqT = null; // the job list is drawn again once typing pauses, not on every keystroke (audit P22)
  on(document, 'input', function (e) {
    var t = e.target;
    if (t.id === 'job-q') { S.jq = t.value; S.page = 1; clearTimeout(jqT); jqT = setTimeout(renderJobs, 150); }
    else if (t.id === 'home-find') renderHomeChips();
    else if (t.id === 'pal-q') renderPal();
    else if (t.closest && t.closest('.field')) { t.closest('.field').classList.remove('bad'); var er = $('.err', t.closest('.field')); if (er) er.textContent = ''; }
  });
  on(document, 'change', function (e) {
    var t = e.target;
    if (t.id === 't-saved') { S.savedOnly = t.checked; S.page = 1; renderJobs(); }
    else if (t.id === 'job-per') { S.per = PERS.indexOf(+t.value) > -1 ? +t.value : 25; S.page = 1; saveFilters(); renderJobs(); }
    else if (t.dataset && t.dataset.elig != null) { S.elig[+t.dataset.elig] = t.checked; renderElig(); }
  });
  on(document, 'keydown', function (e) {
    if (e.key === 'Enter' && e.target.id === 'home-find') { var m = matchIntents(e.target.value)[0]; if (m) go(m[1], m[3] || ''); }
  });
  on(document, 'submit', function (e) {
    if (e.target.id !== 'inq') return;
    e.preventDefault();
    var f = e.target, name = $('#in-name').value.trim(), email = $('#in-email').value.trim(), ok = true;
    if (!name) { bad('f-name', 'Add your name so we know who to reply to.'); ok = false; }
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { bad('f-email', 'Add an email address like name@company.com.'); ok = false; }
    if (ok && tsMissing('inq')) return;
    if (!ok) { var b = $('.field.bad input', f); if (b) b.focus(); return; }
    var sb = $('[type=submit]', f), btn = sb.getBoundingClientRect();
    sb.disabled = true; sb.classList.add('busy');
    api('inquiry', { method: 'POST', body: { interest: S.interest, name: name, org: $('#in-org').value.trim(), email: email, msg: $('#in-msg').value, website: $('#in-web').value, turnstile: tsToken('inq') } })
      .then(function (d) {
        S.sent = { first: d.first || name.split(/\s+/)[0], interest: d.interest || S.interest, email: email };
        rerender('contact');
        burst(btn.left + btn.width / 2, Math.min(btn.top, innerHeight * .4));
      })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        tsReset('inq'); // an answer works once
        if (fl) { if (fl.name) bad('f-name', fl.name); if (fl.email) bad('f-email', fl.email); if (fl.turnstile && TSK) bad('tsf-inq', fl.turnstile); }
        else toast(TR('Messages|Forms › Not sent', '<b>Not sent.</b>') + ' ' + esc(err.message || TR('Messages|Forms › Try again', 'Try again. If it still doesn’t send, email jhartz4@illinois.edu.')));
      });
  });
  function bad(id, msg) { var fld = document.getElementById(id); fld.classList.add('bad'); $('.err', fld).textContent = msg; }

  /* Robot check (Cloudflare Turnstile) on the advising and inquiry forms, once the site has its keys (the sign-in pages
     use the same one). Cloudflare's script loads only when one of these forms is on the page; signed-in people skip it. */
  var TSK = (!EDIT && !ME && CI.acct && CI.acct.tsKey) || '', TSW = {};
  function tsBox(id) { return TSK ? '<div class="field ts-field" id="tsf-' + id + '"><div class="ts-box" id="ts-' + id + '"></div><span class="err" aria-live="polite"></span></div>' : ''; }
  function tsLoad(cb, n) {
    if (window.turnstile) return cb();
    if (!document.getElementById('cf-ts')) { var s = document.createElement('script'); s.id = 'cf-ts'; s.async = true; s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'; document.head.appendChild(s); }
    if ((n || 0) < 80) setTimeout(function () { tsLoad(cb, (n || 0) + 1); }, 250); // up to 20 seconds; the server lets the form through if Cloudflare is down
  }
  function tsMount(root) {
    if (!TSK) return;
    $$('.ts-box', root).forEach(function (el) {
      var id = el.id.slice(3);
      tsLoad(function () {
        if (el.dataset.on || !document.body.contains(el)) return; el.dataset.on = '1';
        try {
          TSW[id] = { token: '' };
          TSW[id].w = window.turnstile.render(el, { sitekey: TSK, theme: document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light',
            callback: function (t) { TSW[id].token = t; var f = document.getElementById('tsf-' + id); if (f) { f.classList.remove('bad'); $('.err', f).textContent = ''; } },
            'expired-callback': function () { TSW[id].token = ''; } });
        } catch (e) {}
      });
    });
  }
  function tsToken(id) { return (TSW[id] && TSW[id].token) || ''; }
  function tsReset(id) { if (TSW[id] && window.turnstile) { try { window.turnstile.reset(TSW[id].w); } catch (e) {} TSW[id].token = ''; } }
  function tsMissing(id) { if (!TSK || tsToken(id)) return false; bad('tsf-' + id, 'Complete the check that you’re not a robot.'); return true; }

  /* drawer */
  var lastFocus = null;
  function openDrawer(id, from) {
    var j = JOBS[id]; if (!j) return; lastFocus = from;
    var saved = S.saved.indexOf(j.key) > -1, intern = j.type === 'Internship' || j.type === 'Co-op';
    var rows = [['Program', j.program], ['Type', j.type], ['Where', [j.location, j.region].filter(Boolean).join(' · ')], ['Term', j.term], ['Pay', j.pay], ['Benefits', j.benefits], ['Apply by', j.applyBy ? fmtD(j.applyBy) + (j.daysLeft != null ? ' (' + (j.daysLeft === 0 ? 'today' : j.daysLeft + ' days left') + ')' : '') : 'Rolling'], ['Posted here', j.found ? fmtD(j.found) : '']].filter(function (r) { return r[1]; });
    $('#drawer-panel').innerHTML = '<button class="x" type="button" data-action="close-drawer" aria-label="Close">×</button>' +
      '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">' + tag(j.disc) + (j.isNew ? '<span class="newb">New</span>' : '') + '<span class="small muted">' + (FEED_STATE === 'live' ? 'From the live job feed' : 'Sample listing') + '</span></div>' +
      '<h2 id="dr-title">' + esc(j.title) + '</h2><p style="margin:0;font-size:19px">' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</p>' +
      '<dl>' + rows.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + esc(r[1]) + '</dd>'; }).join('') + '</dl>' +
      (j.note ? '<p style="margin:0;padding:14px;background:var(--tint);color:var(--on-bright)"><b>Note:</b> ' + esc(j.note) + '</p>' : '') +
      (intern ? '<p class="muted" style="margin:0">' + T('Open roles|Job details › Internship credit note', 'This internship may count for course credit, up to 4 credit hours. Submit your proposal before you start. See <a href="#credit">Internships for Credit</a>.') + '</p>' : '') +
      '<p class="small muted" style="margin:0">' + T('Open roles|Job details › Disclaimer', 'Listings can close without notice. Confirm dates, pay and eligibility on the employer’s site.') + '</p>' +
      '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:auto">' + (j.link ? '<a class="btn hot" href="' + esc(safeUrl(j.link)) + '" target="_blank" rel="noopener">View posting ↗</a>' : '') + '<button class="btn" type="button" data-action="save" data-id="' + id + '" aria-pressed="' + saved + '">' + (saved ? 'Saved' : 'Save role') + '</button>' + (ME && ME.canTrack ? trackBtn(j, id) : '') + (intern ? '<a class="btn" href="#credit" data-action="close-drawer">Credit steps ' + ARR + '</a>' : '') + '</div>';
    var d = $('#drawer'); d.hidden = false; document.body.style.overflow = 'hidden';
    setTimeout(function () { var x = $('.x', d); if (x) x.focus(); }, 30);
  }
  function closeDrawer() { var d = $('#drawer'); if (d.hidden) return; d.hidden = true; document.body.style.overflow = ''; if (lastFocus && document.body.contains(lastFocus)) lastFocus.focus(); }

  /* palette */
  var palIdx = 0, palItems = [];
  var palFrom = null;
  function openPal() { palFrom = document.activeElement; loadFeed(); var p = $('#pal'); p.hidden = false; document.body.style.overflow = 'hidden'; var i = $('#pal-q'); i.value = ''; renderPal(); setTimeout(function () { i.focus(); }, 20); }
  function closePal() { var p = $('#pal'); if (p.hidden) return; p.hidden = true; document.body.style.overflow = ''; if (palFrom && palFrom !== document.body && document.body.contains(palFrom)) palFrom.focus(); } // back where the person was
  function renderPal() {
    var q = $('#pal-q').value.trim().toLowerCase();
    // the main navigation menu's links (CI.palPages: [label, view, url]), or the built-in list
    var pages = CI.palPages || [['Home', 'home'], ['Open roles', 'jobs'], ['Internship credit', 'credit'], ['Fairs & events', 'events'], ['Portfolio', 'portfolio'], ['Resume', 'resume'], ['Career advising', 'advising'], ['Pathways', 'pathways'], ['Employers', 'employers'], ['Community partners', 'community'], ['Alumni', 'alumni'], ['Workshops', 'workshops'], ['Guest speakers', 'speakers'], ['Exhibitions', 'exhibitions'], ['Portfolio reviews', 'reviews'], ['Field trips', 'field-trips'], ['Illinois Design Expo', 'expo'], ['Partner with us', 'partners'], ['Contact', 'contact']];
    var has = function (s) { return !q || q.split(/\s+/).every(function (w) { return s.toLowerCase().indexOf(w) > -1; }); };
    palItems = [];
    var groups = [
      ['Do something', matchIntents(q).slice(0, q ? 6 : 5).map(function (it) { return { t: it[0], k: it[2], go: function () { go(it[1], it[3] || ''); } }; })],
      ['Pages', pages.filter(function (p) { return has(p[0]); }).slice(0, q ? 5 : 0).map(function (p) { return { t: p[0], k: 'PAGE', go: function () { if (p[1]) go(p[1]); else location.href = p[2]; } }; })],
      ['Open roles', q ? JOBS.filter(function (j) { return has(j.title + ' ' + j.company + ' ' + j.location); }).slice(0, 4).map(function (j) { return { t: j.title + ' · ' + j.company, k: TAGL[j.disc], go: function () { if (current === 'jobs' || $('#job-list')) openDrawer(j.id); else location.href = routeUrl('jobs') + '?q=' + encodeURIComponent(j.title); } }; }) : []],
      ['Events', q && (CI.events || CI.demo) ? EVENTS.filter(function (e) { return has(e.t + ' ' + e.loc); }).slice(0, 3).map(function (e) { return { t: e.t, k: e.mon + ' ' + e.day, go: function () { go('events'); } }; }) : []] // only a page whose data lists the Events (or the preview) searches them, never the samples
    ];
    var html = '';
    groups.forEach(function (g) {
      if (!g[1].length) return;
      html += '<li class="grp" role="presentation">' + g[0] + '</li>';
      g[1].forEach(function (it) { var i = palItems.length; palItems.push(it); html += '<li role="presentation"><button type="button" role="option" tabindex="-1" id="pal-o-' + i + '" data-pi="' + i + '"><span>' + esc(it.t) + '</span><span class="kind">' + esc(it.k) + '</span></button></li>'; });
    });
    $('#pal-list').innerHTML = html || '<li class="grp" style="color:var(--slate)">No results. Try “credit”, “fair” or a company name.</li>';
    palIdx = 0; markPal();
  }
  function markPal() {
    var q = $('#pal-q'), cur = '';
    $$('#pal-list [data-pi]').forEach(function (b) { var on = +b.dataset.pi === palIdx; b.classList.toggle('act', on); b.setAttribute('aria-selected', String(on)); if (on) { cur = b.id; b.scrollIntoView({ block: 'nearest' }); } });
    // focus stays in the search box; screen readers follow the highlighted result through aria-activedescendant
    if (cur) q.setAttribute('aria-activedescendant', cur); else q.removeAttribute('aria-activedescendant');
  }
  /* Tab and Shift+Tab stay inside an open dialog (job details, quick find, an account page's dialog) until it's closed. */
  function trapTab(e) {
    var box = $('#ac-modal [role=dialog]') || (!$('#pal').hidden ? $('#pal .box') : (!$('#drawer').hidden ? $('#drawer-panel') : null));
    if (!box) return;
    var f = $$('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]', box).filter(function (x) { return x.tabIndex >= 0 && x.offsetParent !== null; });
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (!box.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
    else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }
  on($('#pal-list'), 'click', function (e) { var b = e.target.closest('[data-pi]'); if (!b) return; var it = palItems[+b.dataset.pi]; closePal(); it.go(); });
  on($('#pal-list'), 'mousemove', function (e) { var b = e.target.closest('[data-pi]'); if (b && +b.dataset.pi !== palIdx) { palIdx = +b.dataset.pi; markPal(); } });
  on(document, 'keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if ($('#pal').hidden) openPal(); else closePal(); return; }
    if (e.key === '/' && !/INPUT|TEXTAREA/.test(document.activeElement.tagName) && $('#pal').hidden) { e.preventDefault(); openPal(); return; }
    if (e.key === 'Escape') { closePal(); closeDrawer(); return; }
    if (e.key === 'Tab') { trapTab(e); return; }
    if (!$('#pal').hidden) {
      if (e.key === 'ArrowDown') { e.preventDefault(); palIdx = Math.min(palItems.length - 1, palIdx + 1); markPal(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); palIdx = Math.max(0, palIdx - 1); markPal(); }
      else if (e.key === 'Enter' && palItems[palIdx]) { e.preventDefault(); var it = palItems[palIdx]; closePal(); it.go(); }
    }
  });
  on($('#menu-btn'), 'click', function () { var n = $('#nav'), o = !n.classList.contains('open'); n.classList.toggle('open', o); this.setAttribute('aria-expanded', String(o)); this.textContent = o ? (this.dataset.close || 'Close') : (this.dataset.label || 'Menu'); });


  /* Which wording each section uses (key prefixes), for the block's side panel. */
  var SEC_KEYS = {
    'any.text': ['Text section|'],
    'home.hero': ['Home|Hero', 'Quick find|'], 'home.week': ['Home|This week'], 'home.strip': ['Home|Partner names strip'], 'home.path': ['Home|The path'],
    'home.partners': ['Home|For partners', 'Partner with us|Every way in, by time='], 'home.dates': ['Home|Dates'], 'home.start': ['Home|Start here'],
    'jobs.head': ['Open roles|Page label', 'Open roles|Intro'], 'jobs.board': ['Open roles|Filters', 'Open roles|Disclaimer', 'Open roles|No ', 'Open roles|Job details'],
    'credit.head': ['Internship credit|Page label', 'Internship credit|Intro'], 'credit.glance': ['Internship credit|At a glance'], 'credit.apply': ['Internship credit|Can I apply?'],
    'credit.steps': ['Internship credit|How to apply'], 'credit.count': ['Internship credit|What can count'], 'credit.faq': ['Internship credit|Questions'],
    'events.head': ['Fairs & events|Page label', 'Fairs & events|Intro'], 'events.fair': ['Fairs & events|The spring fair'], 'events.expo': ['Fairs & events|Chicago Expo'], 'events.season': ['Fairs & events|The season'],
    'portfolio.head': ['Portfolio|Page label', 'Portfolio|Intro'], 'portfolio.guide': ['Portfolio|Page by page', 'Portfolio guide|'], 'portfolio.students': ['Portfolio|Student portfolios'], 'portfolio.feedback': ['Portfolio|Get feedback'],
    'resume.head': ['Resume|Page label', 'Resume|Intro'], 'resume.guide': ['Resume|Section by section', 'Resume guide|'], 'resume.feedback': ['Resume|Get feedback'],
    'advising.head': ['Career advising|Page label', 'Career advising|Intro'], 'advising.times': ['Career advising|Step 1', 'Career advising|Request sent', 'Career advising|Times unavailable', 'Career advising|For partners', 'Career advising|For faculty'], 'advising.form': ['Career advising|Step 2', 'Career advising|Form'],
    'pathways.head': ['Pathways|Page label', 'Pathways|Intro'], 'pathways.ladder': ['Pathways|How titles grow', 'Pathways|Search'], 'pathways.programs': ['Pathways|Industries', 'Pathways|Search › Nothing'], 'pathways.strip': ['Pathways|Partner names strip'], 'pathways.buttons': ['Pathways|Considering Illinois design?', 'Pathways|Buttons'],
    'partners.head': ['Partner with us|Page label', 'Partner with us|Intro'], 'partners.ways': ['Partner with us|Every way in, by time'], 'partners.studios': ['Partner with us|Sponsored studios'], 'partners.levels': ['Partner with us|Partnership levels'],
    'contact.head': ['Contact|Page label', 'Contact|Intro'], 'contact.form': ['Contact|Sent', 'Contact|Write to us', 'Contact|Form', 'Contact|For students', 'Contact|For faculty'], 'contact.meeting': ['Contact|Meeting'],
    'expo.head': ['Illinois Design Expo|Page label', 'Illinois Design Expo|Intro'], 'expo.banner': ['Illinois Design Expo|Banner', 'Illinois Design Expo|At a glance'], 'expo.day': ['Illinois Design Expo|How it runs'],
    'expo.students': ['Illinois Design Expo|Students'], 'expo.employers': ['Illinois Design Expo|Employers'], 'expo.posted': ['Illinois Design Expo|Stay posted'],
    'expo.when': ['Illinois Design Expo|Date ›'], 'expo.packages': ['Illinois Design Expo|Packages ›'], 'expo.register': ['Illinois Design Expo|Table registration ›'], 'expo.exhibitors': ['Illinois Design Expo|Exhibitors ›'],
    'expo.status': ['Illinois Design Expo|Status ›'], 'expo.signup': ['Illinois Design Expo|Sign-up ›'], 'expo.attendees': ['Illinois Design Expo|Attending students ›'], 'expo.menu': ['Illinois Design Expo|Menu ›'], 'expo.rep': ['Illinois Design Expo|Representative ›'],
    'expo.program': ['Illinois Design Expo|Program ›'], 'expo.my': ['Illinois Design Expo|My Expo ›'], 'expo.pitch': ['Illinois Design Expo|Program Pitch ›'], 'expo.panel': ['Illinois Design Expo|Panel invitations ›'],
    'expo.survey': ['Illinois Design Expo|Expo Survey ›', 'Survey|Required', 'Survey|Yes', 'Survey|No', 'Survey|Rating hint'], 'expo.optout': ['Illinois Design Expo|Expo invitations ›'],
    'employers.head': ['Employers|Page label', 'Employers|Intro'], 'employers.hire': ['Employers|Ways to hire'], 'employers.meet': ['Employers|Who you’ll meet'], 'employers.partners': ['Employers|Partners'], 'employers.further': ['Employers|Go further'],
    'community.head': ['Community|Page label', 'Community|Intro'], 'community.why': ['Community|Good for both sides'], 'community.ways': ['Community|Work together'], 'community.partners': ['Community|Partners'], 'community.example': ['Community|Recent work', 'Partner with us|Sponsored studios › Example projects='],
    'alumni.head': ['Alumni|Page label', 'Alumni|Intro'], 'alumni.help': ['Alumni|Ways to help'], 'alumni.now': ['Alumni|Where they are now'], 'alumni.events': ['Alumni|Come back', 'Event pages|Shared › No more'], 'alumni.touch': ['Alumni|Stay in touch']
  };
  var EV_NAMES = { workshops: 'Workshops', speakers: 'Guest speakers', exhibitions: 'Exhibitions', reviews: 'Portfolio reviews', 'field-trips': 'Field trips' };
  Object.keys(EV_NAMES).forEach(function (p) {
    var g = 'Event pages|' + EV_NAMES[p];
    SEC_KEYS[p + '.head'] = [g]; SEC_KEYS[p + '.next'] = [g, 'Event pages|Shared › Next', 'Event pages|Shared › No next', 'Event pages|Shared › Full calendar'];
    SEC_KEYS[p + '.expect'] = [g, 'Event pages|Shared › What to expect', p === 'reviews' ? 'Event pages|Portfolio reviews ›' : '-', p === 'exhibitions' ? 'Partner with us|Sponsored studios › Example projects=' : '-'];
    SEC_KEYS[p + '.dates'] = ['Event pages|Shared › This season', 'Event pages|Shared › See every', 'Event pages|Shared › No more', 'Event pages|Shared › Past'];
    SEC_KEYS[p + '.involved'] = [g, 'Event pages|Shared › Get involved'];
  });
  var GUIDE_SLOT = false, STEP_TOTAL = 0;
  function editorApi() {
    return {
      sections: SEC_LIST.map(function (x) { return { id: x.id, title: x.title, page: x.page, multiple: x.multiple, extra: x.extra }; }),
      keys: SEC_KEYS,
      render: function (id, o) {
        o = o || {}; // KEYLOG keeps the entries made while this copy loaded (examples, step lists): their markers point at them
        if (CI.page && CI.page.raw != null) CI.page.title = mark(CI.page.raw, '@title', null, CI.page.raw);
        PAGE_NUM = PAGE_NUMS[o.page] || ''; SEC_N = (o.num || 1) - 1; HOME_N = SEC_N; GUIDE_SLOT = !!o.slot; NUM_FIX = o.fix || ''; // fix: a kept section's own number (attribute num)
        var html = '';
        // o.core: a feature, only the section's live part (its heading and intro are blocks around it)
        try { html = SEC[id] ? (o.core ? renderSection({ s: id, t: CI.text || {}, c: 1 }) : SEC[id].fn({ s: id, t: CI.text || {} })) : ''; } finally { NUM_FIX = ''; }
        return { html: html, log: KEYLOG };
      },
      guideDoc: function (kind, prog, fmt) {
        var html = kind === 'resume' ? G.rgDoc(RGP[prog] || RGP.id) : G.pgDocL(G.PGP[prog] || G.PGP.id, fmt === 'pdf' ? 'pdf' : 'web');
        return { html: html, log: KEYLOG };
      },
      progs: function (kind) { return kind === 'resume' ? Object.keys(RGP).map(function (k) { return [k, RGP[k].label]; }) : G.PG_TYPES.map(function (t) { return [t[0], t[1]]; }); },
      pgTypes: function () { return G.PG_TYPES.map(function (t) { return { k: t[0], name: G.plainName(t[1]), short: G.plainName(t[2]), hide: !!G.PGT_HIDE[t[0]], base: G.PGT_BASE[t[0]] || t[0], added: !!G.PGT_BASE[t[0]], key: G.PGP_KEY[t[0]] }; }); },
      step: function (kind, st, i, total, prog, fmt, exK) {
        STEP_TOTAL = total || 0; if (exK != null) S.rgEx = exK;
        var m = CI.mark ? markDeep(st, '@step', [], st) : st;
        var html = kind === 'resume' ? G.rgStepHtml(m, i, RGP[prog] || RGP.id) : G.pgStepHtml(m, i, G.PGP[prog] || G.PGP.id, fmt === 'pdf' ? 'pdf' : 'web');
        return { html: html, log: KEYLOG };
      },
      resumeSections: function () { return G.RS_KEYS.map(function (k) { return [k, G.RS_NAMES[k]]; }); },
      resumeParts: G.RS_PARTS,
      rgPins: G.rgPins, rgPinClear: G.rgPinClear, rsNorm: rsNorm, log: function () { return KEYLOG; },
      art: function (kind, n) { return G.pgArt(kind, n); },
      artKinds: function () { return G.artKinds(); },
      pgPages: function (prog) { var P = G.PGP[prog] || G.PGP.id, n = { head: 'Opening page', grid: 'Contents', cover: 'Project cover', outcome: 'Outcome', about: 'About', end: 'Closing page' }; P.stages.forEach(function (st) { n[st[0]] = G.plainName(st[1]); }); return n; },
      exHtml: function (prog, k) { var P = RGP[prog] || RGP.id, e = P.ex[k] || P.ex[0]; return e[1].map(function (p) { return p[0] ? '<span class="seg s' + p[0] + '">' + esc(p[1]) + '</span>' : esc(p[1]); }).join(''); },
      resumeLayout: function (prog, all) { var keep = CI.resumeLayout; CI.resumeLayout = all || {}; var L = G.rsLayout(prog); CI.resumeLayout = keep; return L; },
      pgFit: function (root) { return G.pgFit(root); },
      pgMaster: function (F) { return G.pgMaster(F === 'pdf' ? 'pdf' : 'web'); },
      pgSmartDef: function (kind, prog) { var keep = G.PF_CUR; G.PF_CUR = { P: G.PGP[prog] || G.PGP.id, F: 'web' }; var d = G.pfSmartDef(kind); G.PF_CUR = keep; return d; },
      pgEx: function (prog) { var k = G.PGP[prog] ? prog : 'id'; return { key: G.PGP_KEY[k], v: JSON.parse(JSON.stringify(G.PGP[k])) }; },
      processSteps: function (prog) { return (G.PGP[prog] || G.PGP.id).stages.map(function (s) { return s[1]; }); },
      defaults: { resume: G.RG, portfolio: G.PG_OPEN.concat([{ process: true }], G.PG_CLOSE) }
    };
  }
  ['home'].concat(SEC_LIST.map(function (x) { return x.page; })).forEach(function (p) { if (p !== 'any' && !V[p]) V[p] = function () { return pageHtml(p); }; });
  if (EDIT) return editorApi();
  if (window.console) console.info('[Careers & Industry] site.js ' + (CI.version || ''));
  mount();
  pageTicks();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { moveInd($('#fair-tabs')); });
  return null;
};
if (!window.CI_EDITOR) window.CI_SITE(window.CI);
