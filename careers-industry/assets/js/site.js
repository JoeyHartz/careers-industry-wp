/*! Careers & Industry theme: site script. Adapted from the Careers & Industry site prototype. */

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
  function safeUrl(u) { u = String(u == null ? '' : u).trim(); return /^(https?:\/\/|mailto:|tel:|#|\/(?!\/)|\?)/i.test(u) || (u && !/^[a-z][a-z0-9+.-]*:/i.test(u) && u.indexOf('//') !== 0) ? u : ''; }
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
    return fetch(REST + path, { method: opts.method || 'GET', headers: h, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store', credentials: 'same-origin' })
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
  function mark(s, k, path, d) { if (!EDIT || !CI.mark) return s; KEYLOG.push({ k: k, path: path, d: d }); return MK + (KEYLOG.length - 1) + MM + s + ME_; }
  var isCode = function (s) { return /^[a-z0-9_#.\-]{0,14}$/.test(s) && !/^\d{2,}$/.test(s); }; // years and other numbers are wording
  function markDeep(v, k, path, d) {
    if (typeof v === 'string') return isCode(v) ? v : mark(v, k, path, d);
    if (Array.isArray(v)) return v.map(function (x, i) { return markDeep(x, k, path.concat(i), d); });
    if (v && typeof v === 'object') { var o = {}; Object.keys(v).forEach(function (x) { o[x] = markDeep(v[x], k, path.concat(x), d); }); return o; }
    return v;
  }
  function T(k, d) { var v = raw(k, d); return typeof v === 'string' ? mark(v, k, null, d) : d; }
  function TR(k, d) { var v = raw(k, d); return typeof v === 'string' ? v : d; }
  function TD(k, d) { var v = raw(k, d); v = (Array.isArray(d) ? Array.isArray(v) : typeof v === typeof d) ? v : d; return EDIT && CI.mark ? markDeep(v, k, [], d) : v; }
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
        term: p.term || '', pay: p.pay || '', note: p.note || '', link: safeUrl(p.link), found: f, applyBy: d,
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
      var get = function (u) { return fetch(u).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); };
      (REST ? get(REST + 'jobs') : get(FEED))
        .then(function (data) { if (Array.isArray(data)) finish(data, 'live'); else fail(); })
        .catch(fail);
    } catch (e) { fail(); }
  }
  var TAGL = { ID: 'ID', GD: 'GD', UX: 'UI/UX', Both: 'ID+GD' };

  var PAGE_KIND = { workshops: 'workshop', speakers: 'speaker', exhibitions: 'exhibition', reviews: 'review', 'field-trips': 'trip', expo: 'expo' };
  var EVENTS = (CI.events ? CI.events.map(function (x) { return [x.date, x.time, x.t, x.loc, x.aud || 'SP', x.desc, PAGE_KIND[x.page] || '', x.url || '', x.type || '', x.id || '', x.ts || 0, !!x.signup]; }) : [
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
    return { id: i, dt: dt, time: r[1], t: r[2], loc: r[3], aud: r[4], desc: r[5], kind: r[6] || '', url: r[7] || '', type: r[8] || '', ekey: r[9] || '', ts: r[10] || 0, signup: !!r[11],
      mon: dt.toLocaleDateString('en-US', { month: 'short' }).toUpperCase(), day: dt.getDate(),
      monthLong: dt.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
      dow: dt.toLocaleDateString('en-US', { weekday: 'long' }) };
  });
  var AUDL = { S: 'Students', P: 'Partners', SP: 'Students & partners' };
  var upcoming = EVENTS.filter(function (e) { return e.dt >= today; });
  if (!upcoming.length && !CI.events) upcoming = EVENTS.slice(-3);
  var CAL_URL = (SITE && SITE.calendar) || 'https://calendars.illinois.edu/';

  var CREDIT_FACTS = TD('Internship credit|At a glance › Facts', [
    { v: '30+', c: 30, suf: '+', t: 'Credits earned', d: 'Start after 30 credits toward your degree; finish before your final semester.' },
    { v: '3.3', c: 3.3, dec: 1, t: 'GPA', d: 'Maintained for the previous semester.' },
    { v: '45 hrs', c: 45, suf: ' hrs', t: '= 1 credit hour', d: 'Per university guidelines.' },
    { v: '4', c: 4, t: 'Credit hours max', d: 'Total internship credit you can receive.' },
    { v: 'S/U', t: 'Grade mode', d: 'Satisfactory / Unsatisfactory only.' },
    { v: '10 days', c: 10, suf: ' days', t: 'Proposal deadline', d: 'Submit before you start, and no later than 10 business days after.' }
  ], {_: {v: 'Big number as shown', c: 'Number to count up to (blank for none)', suf: 'Text after the counting number', dec: 'Decimal places', t: 'Label', d: 'Detail'}});
  var CREDIT_STEPS = TD('Internship credit|How to apply › Steps', [
    ['Draft a proposal', 'Location, sponsor, on-site supervisor, timeline, learning outcomes, and credit hours.'],
    ['Find a faculty supervisor', 'Share your draft with an instructor to confirm they can supervise.'],
    ['Meet your academic advisor', 'Required if your advisor is someone other than your Program Chair.'],
    ['Get Chair approval', 'The Chair(s) of your supervisor’s program and your degree program approve the final proposal. Graduate students also notify their Graduate Coordinator.'],
    ['Submit the form', 'Use the Undergraduate or Graduate Internship Study Form.'],
    ['Complete & report', 'Before the next semester starts, your supervisor files a brief report based on the partner’s evaluation.']
  ], ['Step', 'Detail']);
  var MODES = TD('Internship credit|What can count', ['Internships', 'Commissions', 'Community collaborations', 'Corporate partnerships', 'Exchange programs', 'Exhibitions & expositions', 'Fellowships', 'Lab or studio work', 'Student organizations', 'Summer jobs', 'Travel', 'Workshops'], 'One per line');
  var FAQS = TD('Internship credit|Questions', [
    ['How many credit hours can I earn?', 'Every 45 hours of work equals 1 credit hour, per university guidelines. You can earn up to 4 internship credit hours in total.'],
    ['When is my proposal due?', 'Submit it before your internship begins whenever possible. It must be submitted no later than ten business days after the start date.'],
    ['How is internship credit graded?', 'Internship credit is approved only for the S/U (Satisfactory/Unsatisfactory) grade mode.'],
    ['Who can supervise my internship?', 'Usually a full-time, tenure-line faculty member, though Specialized Faculty are also eligible. Supervising is voluntary. No faculty member is required to take one on.'],
    ['I’m a graduate student. What’s different?', 'Notify your Graduate Coordinator or Academic Advisor and use the Graduate Internship Study Form. If your instructor isn’t a member of the Graduate College, you’ll also need a faculty member who can submit your final grade.'],
    ['Does my program have its own requirements?', 'It may. Programs can add internal procedures and use their own rubrics alongside these school-wide steps.']
  ], ['Question', 'Answer']);
  var GUIDES = [
    ['Graphic Design', 'GD', ['Lead with 3–5 deep case studies', 'Show process: research, sketches, iterations', 'Include one systems or identity project']],
    ['Industrial Design', 'ID', ['Show sketching and physical prototypes', 'Explain the user problem and constraints', 'Include CAD, CMF, and final renders']]
  ];
  var RESUME = ['One page, in a typeface you’d design with', 'Link to your portfolio at the top', 'Tools and fabrication skills grouped clearly', 'Studio projects listed as experience', 'Awards, exhibitions, and publications', 'Exported as PDF with a clear filename'];
  var ADVISORS = TD('Career advising|Advisers (not shown)', [['FAA Career Services', 'Resumes, job search strategy, offers and negotiation'], ['Design career liaison', 'Discipline-specific advice from program faculty'], ['Portfolio review', '30-minute review with faculty or a visiting designer']], ['Name', 'Topics']);
  var TIMES = ['10:00 am', '11:30 am', '1:00 pm', '2:30 pm', '4:00 pm'];
  var OUTCOMES = (SITE && SITE.pathways && SITE.pathways.some(function (o) { return o[3].length; })) ? SITE.pathways.filter(function (o) { return o[3].length || o[4].length; }) : [['Graphic Design', 'BFA', ['Brand designer', 'UX/UI designer', 'Art director', 'Motion designer'], [['Brand & identity', ['Brand designer', 'Visual identity designer', 'Brand identity designer', 'Brand strategist', 'Brand experience designer', 'Packaging designer', 'Brand marketing designer']], ['Advertising & marketing', ['Graphic designer', 'Junior art director', 'Art director', 'Creative director', 'Marketing designer', 'Campaign designer', 'Social media designer', 'Email designer', 'Presentation designer', 'Copywriter and designer']], ['Digital, UI/UX & product', ['UI designer', 'UX designer', 'Product designer', 'Visual designer', 'Interaction designer', 'Web designer', 'Design systems designer', 'Accessibility designer', 'UX researcher']], ['Editorial & publishing', ['Editorial designer', 'Publication designer', 'Book designer', 'Book cover designer', 'Magazine designer', 'Layout designer', 'Newsroom graphics designer']], ['Type & lettering', ['Type designer', 'Lettering artist', 'Typographer', 'Font production designer']], ['Motion, film & media', ['Motion designer', 'Motion graphics artist', 'Animator', 'Title designer', 'Broadcast designer', 'Video editor', '3D artist']], ['Environmental & experiential', ['Environmental graphic designer', 'Wayfinding designer', 'Exhibit designer', 'Signage designer', 'Experiential designer', 'Retail and visual merchandising designer', 'Event designer']], ['Illustration & information', ['Illustrator', 'Information designer', 'Data visualization designer', 'Infographic designer', 'Icon designer', 'Map designer']], ['Production & print', ['Production artist', 'Prepress specialist', 'Print production manager', 'Packaging production artist', 'Digital production designer']], ['Leadership & independent work', ['Senior designer', 'Design lead', 'Design manager', 'Design director', 'Creative operations manager', 'Design strategist', 'Freelance designer', 'Studio founder', 'Design educator']]], ['Branding and design agencies', 'Advertising agencies', 'In-house corporate design teams', 'Tech and software', 'Publishing', 'News and journalism', 'Film, TV and streaming', 'Video games', 'Music and live events', 'Consumer packaged goods', 'Food and beverage', 'Retail and e-commerce', 'Fashion and beauty', 'Sports and athletics', 'Healthcare and pharma', 'Financial services', 'Higher education', 'Nonprofits and cultural organizations', 'Museums and exhibitions', 'Government and civic services', 'Architecture and real estate', 'Hospitality and travel', 'Print and packaging production', 'Freelance and independent studios']], ['Industrial Design', 'BFA', ['Product designer', 'CMF designer', 'Design researcher', 'Medical device designer'], [['Product design', ['Industrial designer', 'Product designer', 'Consumer product designer', 'Housewares designer', 'Furniture designer', 'Lighting designer', 'Toy designer', 'Sporting goods designer', 'Consumer electronics designer', 'Structural packaging designer', 'Packaging designer']], ['Soft goods & footwear', ['Footwear designer', 'Soft goods designer', 'Bag and accessories designer', 'Outdoor gear designer', 'Technical designer', 'Apparel product developer']], ['CMF & trends', ['CMF designer', 'Color and materials designer', 'Trend forecaster', 'Materials specialist', 'Textile designer', 'Finish and surface designer']], ['Engineering & manufacturing', ['Design engineer', 'CAD designer', 'Mechanical designer', 'Product development engineer', 'Product developer', 'Sourcing and development specialist', 'Prototyping specialist', 'Model maker']], ['Visualization', ['3D visualization artist', 'Rendering specialist', 'Concept artist', 'Digital sculptor', '3D artist']], ['Transportation & mobility', ['Transportation designer', 'Automotive exterior designer', 'Automotive interior designer', 'Clay modeler', 'Micromobility designer', 'Aircraft interior designer']], ['Medical, health & accessibility', ['Medical device designer', 'Human factors specialist', 'Ergonomics specialist', 'Assistive technology designer', 'Healthcare experience designer']], ['Research & strategy', ['Design researcher', 'UX researcher', 'Design strategist', 'Innovation consultant', 'Service designer', 'Product strategist']], ['Digital & interaction', ['UX designer', 'UI designer', 'Interaction designer', 'AR and VR designer', 'Connected product designer']], ['Spaces & experiences', ['Exhibit designer', 'Retail fixture designer', 'Point-of-purchase display designer', 'Experiential designer', 'Set and prop designer', 'Environmental designer']], ['Leadership & independent work', ['Senior industrial designer', 'Lead designer', 'Design manager', 'Design director', 'Product manager', 'Creative director', 'Freelance designer', 'Studio founder', 'Design educator']]], ['Consumer products', 'Housewares and kitchen appliances', 'Consumer electronics', 'Smart home and connected devices', 'Furniture and interiors', 'Lighting', 'Toys and juvenile products', 'Sporting goods and outdoor', 'Footwear and apparel', 'Bags and accessories', 'Beauty and personal care', 'Pet products', 'Medical devices and healthcare', 'Automotive and transportation', 'Aerospace and aviation', 'Agriculture and heavy equipment', 'Industrial and commercial equipment', 'Tools and hardware', 'Packaging', 'Retail fixtures and displays', 'Exhibits and museums', 'Design and innovation consultancies', 'Contract manufacturing and product development', 'Materials and plastics suppliers', 'Freelance and independent studios']]];
  var PARTNERS = SITE ? SITE.employers.filter(function (p) { return p.marquee; }).map(function (p) { return p.name; }) : ['MillerKnoll', 'TricorBraun', 'Fortune Brands Innovations', 'Wilson Sporting Goods', 'Innovative Marketing Solutions'];
  var EMPLOYERS = SITE ? SITE.employers : [], COMMUNITY = SITE ? SITE.community : [], ALUMNI = SITE ? SITE.alumni : [];
  var WAYS = TD('Partner with us|Every way in, by time', [
    [1, 'Minutes', 'Post a role.', 'Share internships and full-time roles with ID and GD students and recent graduates.', 'Post a position', 'Recruiting'],
    [2, 'A day', 'Table at a fair.', 'The FAA Spring Career & Internship Fair, or the Illinois Design Expo in Chicago.', 'Request a table', 'Career fair'],
    [3, 'A semester', 'Sponsor a studio.', 'Bring a real brief. Receive 10–16 researched concepts, a final presentation and a process book.', 'Propose a project', 'Sponsored studio project'],
    [4, 'A year', 'Studio Partner.', 'One sponsored project a year, priority fair placement and guest critique invitations.', 'Discuss this level', 'Sponsorship / giving'],
    [5, 'Years', 'Program Partner.', 'Named scholarship or lab support, multi-year research collaboration and a dedicated industry liaison.', 'Discuss this level', 'Sponsorship / giving']
  ], ['Commitment (1–5)', 'Time', 'Headline', 'Text', 'Button label', 'Contact form topic']);
  var PROJ_STEPS = TD('Partner with us|Sponsored studios › Timeline', [['Months before', 'Brief', 'Shape a brief with faculty.'], ['Week 1', 'Kickoff', 'Present the challenge to students.'], ['Weeks 2–6', 'Research', 'Field research and concept directions.'], ['Week 8', 'Midterm review', 'Give feedback on concepts.'], ['Week 15', 'Final presentation', 'Prototypes and process books.']], ['When', 'Step', 'Detail']);
  var PROJECTS = TD('Partner with us|Sponsored studios › Example projects', [['Wearables for first responders', 'Industrial Design · Junior studio', 0], ['Wayfinding for a public library', 'Graphic Design · Senior studio', 1], ['Community garden signage', 'Graphic Design · Community partner studio', 2]], ['Project', 'Program and studio', 'Picture style (0, 1 or 2)']);
  var TIERS = TD('Partner with us|Partnership levels', [
    ['Supporter', 'Annual gift', 'Supports student travel, materials, and exhibition costs.', ['Recognition on this site', 'Invitation to senior exhibitions', 'Early access to portfolio reviews'], 'lt'],
    ['Studio Partner', 'Most common', 'An ongoing relationship with a studio course each year.', ['Everything in Supporter', 'One sponsored studio project per year', 'Priority career fair placement', 'Guest critique invitations'], 'or'],
    ['Program Partner', 'Multi-year', 'Deep, multi-year collaboration with a program.', ['Everything in Studio Partner', 'Named scholarship or lab support', 'Multi-year research collaboration', 'Dedicated industry liaison'], 'dk']
  ], ['Level', 'Tag', 'Summary', 'Benefits', 'Color (lt, or, dk)']);
  var PATH = TD('Home|The path, year by year › Years', [
    ['First year', 'Look around.', 'Meet FAA Career Services or your program’s career liaison. Learn what designers actually do, and what you want to try first.', 'Book advising', 'advising', 'Yr 1'],
    ['Second year', 'Build the book.', 'Discipline-specific portfolio and resume guidance, then a Portfolio Review Night with faculty and working designers.', 'Portfolio guidance', 'portfolio', 'Yr 2'],
    ['Third year', 'Go work somewhere.', 'Land an internship and turn it into course credit: up to 4 credit hours, graded S/U, with a faculty supervisor.', 'Credit steps', 'credit', 'Yr 3'],
    ['Fourth year', 'Meet everyone.', 'The FAA Spring Career & Internship Fair, the Illinois Design Expo in Chicago, and a job board refreshed every weekday.', 'Open roles', 'jobs', 'Yr 4'],
    ['After Illinois', 'Come back.', 'Mentor students, sit on a panel, review portfolios, and hire the next class.', 'Stay connected', 'contact', 'Alum']
  ], ['When', 'Headline', 'Text', 'Button label', 'Button goes to (page)', 'Short label on the year meter']);
  var INTERESTS = (SITE && SITE.interests && SITE.interests.length) ? SITE.interests : ['Recruiting', 'Sponsored studio project', 'Career fair', 'Sponsorship / giving', 'Mentoring (alumni)', 'Other'];
  var HINTS = { 'Recruiting': 'Role title, location, start date, and which programs you’d like to reach.', 'Sponsored studio project': 'A sentence or two about the challenge and your preferred semester.', 'Career fair': 'Which fair, and how many representatives you plan to bring.', 'Sponsorship / giving': 'The level you’re considering, or what you’d like to support.', 'Mentoring (alumni)': 'Your program, graduation year, and how you’d like to help.', 'Other': 'Tell us anything. We’ll route it to the right person.' };
  if (SITE && SITE.hints) Object.keys(SITE.hints).forEach(function (k) { if (SITE.hints[k]) HINTS[k] = SITE.hints[k]; });
  var FOLLOWUP = (SITE && SITE.followup) || 'within three business days';
  var INTENTS = TD('Quick find|Suggestions on the home page', [
    ['Find an internship or job', 'jobs', 'Student'], ['Get credit for an internship', 'credit', 'Student'], ['Check if I can earn credit', 'credit', 'Student'],
    ['Prepare for the career fair', 'events', 'Student'], ['Book a portfolio review', 'advising', 'Student'], ['Improve my portfolio', 'portfolio', 'Student'],
    ['Resume guide', 'resume', 'Student'], ['Book career advising', 'advising', 'Student'], ['See where graduates work', 'pathways', 'Anyone'],
    ['Post a job or internship', 'contact', 'Partner', 'Recruiting'], ['Sponsor a studio project', 'partners', 'Partner'], ['Reserve a career fair table', 'contact', 'Partner', 'Career fair'],
    ['Become an annual partner', 'partners', 'Partner'], ['Mentor a student', 'contact', 'Alumni', 'Mentoring (alumni)'], ['Illinois Design Expo in Chicago', 'expo', 'Anyone'], ['Find a workshop', 'workshops', 'Student'], ['Hear a guest speaker', 'speakers', 'Student'], ['Visit a design studio', 'field-trips', 'Student'], ['Get my portfolio reviewed', 'reviews', 'Student'], ['Recruit Illinois designers', 'employers', 'Partner'], ['Partner as a nonprofit', 'community', 'Partner'], ['Give back as an alum', 'alumni', 'Alumni'], ['Talk to Industry Relations', 'contact', 'Anyone']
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
    saved: store.get('ci-saved-roles-v2', []), remind: store.get('ci-remind', []), resume: store.get('ci-resume', []), rg: 0, rgEx: 0, rgProg: store.get('ci-rg-prog', 'id'), pgFmt: store.get('ci-pg-fmt', 'web'), pgType: store.get('ci-pg-type', null), xyz: store.get('ci-xyz', ['', '', '']),
    evAud: 'All', fairTab: 'students', pfTab: 0, faq: 0, elig: [false, false, false],
    advisor: 0, week: 0, slot: null, booked: null, interest: 'Recruiting', sent: null
  };
  /* Accounts (Core plugin): signed-in people keep saved roles, tracked applications and event sign-ups on their account. */
  var ME = CI.me || null, ACCT = CI.acct || {};
  if (ME) {
    ME.saved = (ME.saved || []).filter(Boolean); S.saved = S.saved.filter(Boolean);
    if (ME.saved.length) S.saved = ME.saved.slice();
    else if (S.saved.length) syncSaved(); // first sign-in: bring this browser's saved roles into the account
    store.set('ci-saved-roles-v2', S.saved);
    ME.signups = ME.signups || {}; ME.tracked = ME.tracked || [];
  }
  function syncSaved() { if (ME) api('me/saved', { method: 'POST', body: { saved: S.saved } }).catch(function () { toast('Couldn’t save to your account. Try again.'); }); }
  function signinHref() { return (ACCT.signin || '#') + ((ACCT.signin || '').indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(location.href); }
  function trackHref(key) { var id = ME && ME.trackedIds ? ME.trackedIds[key] : ''; return (ACCT.account || '') + (id ? '#app-' + id : '#apps'); }
  function trackBtn(j, id) { var on = ME && ME.tracked.indexOf(j.key) > -1; return on ? '<a class="btn" href="' + esc(trackHref(j.key)) + '" title="See it in your application tracker">Tracking ✓</a>' : '<button class="btn" type="button" data-action="track" data-id="' + id + '">Track application</button>'; }
  function trackJob(j, btn) {
    if (!ME) return;
    if (btn) btn.disabled = true;
    api('me').then(function (d) {
      var apps = d.apps || [];
      if (apps.some(function (a) { return a.key === j.key; })) { toast('Already in your tracker.'); return; }
      var nid = 'a' + Date.now().toString(36);
      apps.unshift({ id: nid, key: j.key, title: j.title, company: j.company, link: j.link || '', stage: 'applied', date: isoDay(0), notes: '' });
      return api('me/apps', { method: 'POST', body: { apps: apps } }).then(function () {
        ME.tracked.push(j.key); ME.trackedIds = ME.trackedIds || {}; ME.trackedIds[j.key] = nid;
        if (btn) btn.outerHTML = trackBtn(j, btn.dataset.id);
        toast('<b>Added to your tracker.</b> <a href="' + esc(trackHref(j.key)) + '">See it</a>');
      });
    }).catch(function (e) { if (btn) btn.disabled = false; toast(esc(e.message || 'Couldn’t add it. Try again.')); });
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
  function evSignupClick(a) {
    var key = a.dataset.key, ts = +a.dataset.ts, k = key + ':' + ts, st = ME && ME.signups[k];
    var ev = EVENTS.filter(function (x) { return x.ekey === key && +x.ts === ts; })[0] || { t: 'this event' };
    if (st && !window.confirm('Cancel your sign-up for ' + ev.t + '?')) return;
    $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = true; });
    api('signups', { method: 'POST', body: { key: key, ts: ts, cancel: !!st } }).then(function (d) {
      ME.signups = d.signups || {};
      var now = ME.signups[k];
      toast(st ? 'Sign-up cancelled.' : now === 'waitlist' ? '<b>You’re on the waitlist.</b> We’ll email you if a spot opens.' : '<b>You’re signed up.</b> A confirmation is on its way to your email.');
      $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = false; b.setAttribute('aria-pressed', String(!!now)); b.textContent = now === 'confirmed' ? '✓ Signed up' : now === 'waitlist' ? '✓ On the waitlist' : 'Sign up'; if (now) b.title = 'Cancel your sign-up'; else b.removeAttribute('title'); });
    }).catch(function (e) {
      $$('[data-action=ev-signup][data-key="' + key + '"][data-ts="' + ts + '"]').forEach(function (b) { b.disabled = false; });
      toast(esc(e.message || 'Couldn’t sign you up. Try again.'));
    });
  }

  /* ================= HELPERS ================= */
  function tag(d) { return '<span class="tag t-' + d + '">' + TAGL[d] + '</span>'; }
  function dlText(j) { return j.applyBy ? 'Apply by ' + fmtD(j.applyBy) : 'Rolling'; }
  function urgent(j) { return j.daysLeft != null && j.daysLeft <= 14; }
  function pageHead(num, aud, title, lede) {
    if (/^\d+$/.test(num)) { PAGE_NUM = num; SEC_N = 0; }
    if (CI.page) { if (CI.page.title) title = CI.page.title; if (CI.page.lede && !BLOCKS) lede = CI.page.lede; }
    return '<section class="wrap phead"><div class="crumbs"><a href="#home">Home</a><span aria-hidden="true">/</span><span>' + esc(title) + '</span></div>' +
      '<p class="eyebrow">' + num + ' — ' + esc(aud) + '</p><h1><span class="ovf"><span>' + esc(title) + '</span></span></h1><p class="lede">' + esc(lede) + '</p></section>';
  }
  function split(num, h2, body, extra) {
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
      return '<' + tagN + ' class="pt-card"' + at + '>' + img + '<b>' + esc(p.name) + (pu ? ' <span aria-hidden="true">↗</span>' : '') + '</b>' + (sub ? '<span class="small muted">' + esc(sub) + '</span>' : '') + (kind === 'community' && p.summary ? '<span class="small">' + esc(p.summary) + '</span>' : '') + '</' + tagN + '>';
    }).join('') + '</div>';
  }
  function alumniCards(list) {
    return '<div class="pt-grid al">' + list.map(function (a) {
      var img = a.photo ? '<span class="al-photo"><img src="' + esc(a.photo) + '" alt="" loading="lazy"></span>' : '<span class="al-photo pt-mono" aria-hidden="true">' + esc(initials(a.name)) + '</span>';
      var maj = (a.majors || []).map(function (m) { return (SITE && SITE.majors[m] ? SITE.majors[m].short : m.toUpperCase()); }).join(' + ');
      return '<div class="pt-card">' + img + '<b>' + esc(a.name) + '</b><span class="small">' + esc([a.title, a.company].filter(Boolean).join(', ')) + '</span><span class="small muted">' + esc([maj, a.year ? "’" + String(a.year).slice(-2) : ''].filter(Boolean).join(' · ')) + '</span>' + (a.about ? '<span class="small al-about">' + esc(a.about) + '</span>' : '') + (a.url && /^https?:\/\//.test(a.url) ? '<a class="link small" href="' + esc(a.url) + '" target="_blank" rel="noopener nofollow">Portfolio ↗</a>' : '') + ((a.ways || []).length ? '<span class="pt-ways">' + a.ways.map(function (w) { return '<span>' + esc(w) + '</span>'; }).join('') + '</span>' : '') + '</div>';
    }).join('') + '</div>';
  }
  function countdownDays(dt) { var d = Math.max(0, Math.round((new Date(dt).setHours(0, 0, 0, 0) - today) / DAY)); return d === 0 ? 'Today' : d === 1 ? 'Tomorrow' : 'In ' + d + ' days'; }
  function art(i) {
    var sets = [
      ['var(--navy)', '<span style="left:12%;top:16%;width:46%;aspect-ratio:1;border-radius:50%;background:var(--orange)"></span><span style="right:8%;bottom:10%;width:38%;aspect-ratio:1;background:var(--mist);border-radius:0 0 0 100%"></span>', '#fff'],
      ['var(--orange)', '<span style="left:10%;bottom:12%;width:52%;height:22%;background:var(--on-bright)"></span><span style="right:12%;top:14%;width:30%;aspect-ratio:1;border:10px solid var(--on-bright);border-radius:50%"></span>', 'var(--on-bright)'],
      ['var(--mist)', '<span style="left:16%;top:12%;width:40%;aspect-ratio:1;background:var(--on-bright);border-radius:0 100% 0 0"></span><span style="right:14%;bottom:14%;width:34%;aspect-ratio:1;border-radius:50%;background:var(--orange)"></span>', 'var(--on-bright)']
    ][i];
    return '<div class="art" style="background:' + sets[0] + '">' + sets[1] + '<em style="color:' + sets[2] + '">IMAGE PLACEHOLDER</em></div>';
  }

  /* ================= VIEWS =================
     Each page is a list of sections. In WordPress every section is a block (Careers & Industry section), so the
     page's blocks decide which sections show, in what order, with what wording. Without blocks a page shows its
     sections in the order they're registered here. */
  var V = {};
  var SEC = {}, SEC_LIST = [], PAGE_NUM = '', SEC_N = 0, HOME_N = 0;
  var PAGE_NUMS = { jobs: '01', credit: '02', events: '03', portfolio: '04', resume: '05', advising: '06', pathways: '07', partners: '08', contact: '09' };
  function SECTION(id, title, fn, o) {
    if (SEC[id]) return;
    SEC[id] = { id: id, title: title, fn: fn, page: id.split('.')[0], multiple: !!(o && o.multiple), extra: !!(o && o.extra) };
    SEC_LIST.push(SEC[id]);
  }
  function SN() { return PAGE_NUM ? String(+PAGE_NUM) + '.' + (++SEC_N) : ''; }
  function HN() { return String(++HOME_N).padStart(2, '0'); }
  function renderSection(b) {
    var s = SEC[b.s]; if (!s) return '';
    var save = TXO;
    if (b.t && s.multiple) { TXO = Object.assign({}, TXO, b.t); }
    try { return s.fn(b).replace(/^(\s*<[a-z]+)/i, '$1 data-sec="' + b.s + '"'); } finally { TXO = save; }
  }
  function pageHtml(page) {
    PAGE_NUM = PAGE_NUMS[page] || ''; SEC_N = 0; HOME_N = 0;
    var list = BLOCKS && VIEW === page ? BLOCKS : SEC_LIST.filter(function (x) { return x.page === page && !x.extra; }).map(function (x) { return { s: x.id }; });
    return list.map(renderSection).join('');
  }
  function blockSteps(id) { var b = BLOCKS && BLOCKS.filter(function (x) { return x.s === id; })[0]; return b && Array.isArray(b.steps) && b.steps.length ? b.steps : null; }
  SECTION('any.text', 'Text section', function () {
    var bl = T('Text section|Button label', ''), bh = TR('Text section|Button link', '');
    return split(T('Text section|Eyebrow', 'Section'), T('Text section|Heading', 'A new <i>section</i>'),
      '<div class="lead-p">' + T('Text section|Text', '<p>Write the section’s text here.</p>') + '</div>' +
      (bl ? '<a class="btn solid magnetic" href="' + esc(bh || '#contact') + '">' + bl + ' ' + ARR + '</a>' : ''));
  }, { multiple: true, extra: true });
  SECTION('home.hero', 'Hero', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="wrap hero"><p class="eyebrow">' +
      T('Home|Hero › Eyebrow', 'Industry Relations &amp; Careers · School of Art &amp; Design · Illinois') +
      '</p>' +
      '<h1><span class="ln" style="--k:0"><span>' +
      T('Home|Hero › Headline, line 1', 'Getting hired') +
      '</span></span><span class="ln b" style="--k:1"><span>' +
      T('Home|Hero › Headline, line 2', 'in design,') +
      '</span></span><span class="ln i" style="--k:2"><span class="swash-wrap">' +
      T('Home|Hero › Headline, line 3', 'demystified.') +
      '<svg class="swash" viewBox="0 0 600 40" preserveAspectRatio="none" aria-hidden="true"><path d="M6 28 C 120 8, 260 36, 380 18 S 560 10, 594 22"/></svg></span></span></span></h1>' +
      '<div class="hero-foot"><p class="lede">' +
      T('Home|Hero › Intro', 'Portfolios, resumes, internships and interviews, explained step by step. Know what employers look for, what to do next, and be ready when the right opportunity opens.') +
      '</p>' +
      '<div class="finder"><label for="home-find">' +
      T('Home|Hero › Finder label', 'What are you working on?') +
      '</label><div class="find-field"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="home-find" type="text" autocomplete="off" placeholder="' +
      T('Home|Hero › Finder placeholder', 'Try “credit”') +
      '"></div><div class="find-chips" id="home-chips"></div></div></div></section>';
  });
  SECTION('home.week', 'This week', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="wrap" aria-label="This week"><div class="now" data-reveal>' +
      '<a class="tile" href="#jobs"><span class="k" id="hj-k">Open roles · loading feed</span><span class="num tabnum" id="hj-n">…</span><div id="hj-list"><div class="skel" style="border:0;padding:6px 0"><span></span><span style="height:14px"></span></div></div><span class="go">' +
      T('Home|This week › Jobs tile link', 'Browse the board') +
      ' ' +
      ARR +
      '</span></a>' +
      (nx ? '<a class="tile dark" href="#events"><span class="k">' + T('Home|This week › Calendar tile label', 'Next on the calendar') + '</span><span style="font:800 54px/.9 var(--serif);letter-spacing:-.04em">' + countdownDays(nx.dt) + '</span><b style="font:700 22px/1.15 var(--serif)">' + esc(nx.t) + '</b><span class="small" style="color:var(--mist)">' + nx.dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' · ' + esc(nx.time) + (nx.loc ? ' · ' + esc(nx.loc) : '') + '</span><span class="go">' + T('Home|This week › Calendar tile link', 'Full calendar') + ' ' + ARR + '</span></a>'
        : '<a class="tile dark" href="#events"><span class="k">' + T('Home|This week › Calendar tile label', 'Next on the calendar') + '</span><b style="font:700 30px/1.1 var(--serif)">' + T('Home|This week › Calendar tile when empty', 'New dates coming soon.') + '</b><span class="small" style="color:var(--mist)">' + T('Home|This week › Calendar tile when empty, detail', 'Workshops, reviews and fairs are added through the year.') + '</span><span class="go">' + T('Home|This week › Calendar tile link', 'Full calendar') + ' ' + ARR + '</span></a>') +
      '<a class="tile hot" href="#expo"><span class="k">' +
      T('Home|This week › Expo tile label', 'Spring 2027 · Chicago') +
      '</span><span style="font:800 46px/.92 var(--serif);letter-spacing:-.04em">' +
      T('Home|This week › Expo tile headline', 'Illinois Design Expo') +
      '</span><span>' +
      T('Home|This week › Expo tile text', 'Employer fair by day, reception by evening. Date [TBA].') +
      '</span><span class="go">' +
      T('Home|This week › Expo tile link', 'Get involved') +
      ' ' +
      ARR +
      '</span></a>' +
      '</div></section>';
  });
  SECTION('home.strip', 'Partner names strip', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return marquee('', T('Home|Partner names strip label', 'Students and alumni have joined') + ' ');
  });
  SECTION('home.path', 'The path, year by year', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="wrap path" aria-labelledby="path-h"><div class="path-aside"><p class="eyebrow">' + HN() + ' — ' +
      T('Home|The path, year by year › Eyebrow', 'For students') +
      '</p><h2 id="path-h">' +
      T('Home|The path, year by year › Heading', 'The path,<br><i>year by year.</i>') +
      '</h2>' +
      '<div class="meter"><span class="pnum" id="pnum" aria-hidden="true">01</span><span class="pwhen" id="pwhen" aria-hidden="true">FIRST YEAR</span><div class="rail" aria-hidden="true"><span id="rail"></span></div><nav class="ticks" aria-label="Jump to a year">' +
      PATH.map(function (p, i) { return '<button type="button" data-action="path-go" data-i="' + i + '" aria-label="' + esc(p[0]) + '">' + esc(p[5] || p[0]) + '</button>'; }).join('') +
      '</nav></div></div>' +
      '<ol class="path-list" id="path-list">' +
      chapters +
      '</ol></section>';
  });
  SECTION('home.partners', 'For partners: ways in', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="band" aria-labelledby="band-h"><div class="wrap"><p class="eyebrow">' + HN() + ' — ' +
      T('Home|For partners › Eyebrow', 'For industry partners') +
      '</p><h2 id="band-h">' +
      T('Home|For partners › Heading', 'Start small.<br><b>Stay for years.</b>') +
      '</h2><div class="stack" id="stack">' +
      cards +
      '</div></div></section>';
  });
  SECTION('home.dates', 'Dates', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="dates" aria-labelledby="dates-h"><div class="wrap dates-head"><div><p class="eyebrow">' + HN() + ' — ' + T('Home|Dates › Eyebrow', 'Dates') + '</p><h2 id="dates-h">' +
      T('Home|Dates › Heading', 'Mark the <i>dates.</i>') +
      '</h2></div><div class="arrows"><button type="button" data-action="scroll-dates" data-dir="-1" aria-label="Earlier dates">←</button><button type="button" data-action="scroll-dates" data-dir="1" aria-label="Later dates">→</button></div></div><div class="scroller" id="scroller">' +
      (dcards || '<p class="muted" style="padding:24px clamp(16px,4vw,56px)">' + T('Home|Dates › When there are no dates', 'New dates are added through the year.') + ' <a class="link" href="#events">' + T('Home|Dates › Calendar link', 'See the calendar') + '</a></p>') +
      '</div></section>';
  });
  SECTION('home.start', 'Start here', function () {
    var nx = upcoming[0];
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    var chapters = PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + p[4] + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + ARR + '</a></li>';
    }).join('');
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var dcards = upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="wrap start" aria-labelledby="start-h"><h2 id="start-h" data-reveal>' +
      T('Home|Start here › Heading', 'Start <i>here.</i>') +
      '</h2><div class="start-grid" data-reveal style="--d:120ms">' +
      '<a class="btn hot big magnetic" href="#jobs">' +
      T('Home|Start here › Button 1', 'Browse open roles') +
      ' ' +
      ARR +
      '</a><a class="btn solid big magnetic" href="#partners">' +
      T('Home|Start here › Button 2', 'Partner with us') +
      ' ' +
      ARR +
      '</a><a class="btn big magnetic" href="#contact">' +
      T('Home|Start here › Button 3', 'Ask a question') +
      ' ' +
      ARR +
      '</a></div></section>';
  });

  var JF = {
    prog: [['all', 'All'], ['Industrial Design', 'Industrial'], ['Graphic Design', 'Graphic'], ['UI/UX & Digital Product', 'UI/UX']],
    level: [['all', 'All'], ['Internship', 'Internship or co-op'], ['Entry-level', 'Entry-level']],
    region: [['all', 'Anywhere'], ['Chicago area', 'Chicago area'], ['Midwest', 'Midwest'], ['Remote', 'Remote'], ['Elsewhere in US', 'Elsewhere in US'], ['International', 'International']]
  };
  var PERS = [10, 25, 50, 100, 0];
  (function () { var sv = store.get('ijb-filters', {}); ['prog', 'level', 'region'].forEach(function (k) { var v = k === 'prog' ? sv.disc : sv[k]; if (v && JF[k].some(function (o) { return o[0] === v; })) S[k] = v; }); if (sv.per != null && PERS.indexOf(+sv.per) > -1) S.per = +sv.per; })();
  function saveFilters() { store.set('ijb-filters', { disc: S.prog, level: S.level, region: S.region, per: S.per }); }
  function chipRow(k, label) {
    return '<div class="fgroup"><span>' + label + '</span><div class="row" role="group" aria-label="' + label + '">' + JF[k].map(function (o) { return '<button class="chip" type="button" data-action="jf" data-k="' + k + '" data-v="' + esc(o[0]) + '" aria-pressed="' + (S[k] === o[0]) + '">' + esc(o[1]) + '</button>'; }).join('') + '</div></div>';
  }
  SECTION('jobs.head', 'Page heading', function () {
    return pageHead('01', T('Open roles|Page label', 'For students'), 'Open roles', T('Open roles|Intro', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. Checked every weekday morning; each listing links straight to the employer or the board it came from.'));
  });
  SECTION('jobs.board', 'Job board', function () {
    return '<div class="wrap"><div class="split"><aside class="filters" aria-label="Filters">' +
      '<div><span class="big-count tabnum" id="job-count">…</span><span style="display:block;font-weight:600" id="job-count-l">open positions</span></div>' +
      chipRow('prog', T('Open roles|Filters › Program', 'PROGRAM')) +
      chipRow('level', T('Open roles|Filters › Type', 'TYPE')) +
      chipRow('region', T('Open roles|Filters › Where', 'WHERE')) +
      '<div class="fgroup"><label for="job-q" style="display:block;font:700 12px/1 var(--sans);letter-spacing:.12em;margin-bottom:8px">' +
      T('Open roles|Filters › Search', 'SEARCH') +
      '</label><input class="search-in" id="job-q" type="search" placeholder="' +
      T('Open roles|Filters › Search placeholder', 'Company, title or city') +
      '" value="' +
      esc(S.jq) +
      '"></div>' +
      '<label class="toggle"><input type="checkbox" id="t-saved" ' +
      (S.savedOnly ? 'checked' : '') +
      '><span class="sw" aria-hidden="true"></span>' +
      T('Open roles|Filters › Saved roles', 'Saved roles') +
      ' (<span id="saved-n">' +
      S.saved.length +
      '</span>)</label>' +
      '<p class="small muted" style="margin:0">' +
      T('Open roles|Disclaimer', 'Listings are gathered by an automated search and can close without notice. Confirm dates, pay and eligibility on the employer’s site. For roles outside the US, check visa and work-authorization requirements with the employer and with Illinois International before applying.') +
      '</p>' +
      '</aside><div class="body"><div id="feed-status" role="status"></div><div id="job-list" aria-live="polite"></div><nav class="pager" id="job-pager" aria-label="Positions pages" hidden></nav></div></div></div>';
  });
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
    if (FEED_STATE === 'loading') { el.className = 'feed-status loading'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span>Loading the live job feed…</span>'; }
    else if (FEED_STATE === 'live') { el.className = 'feed-status live'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span><b>Live feed.</b> ' + JOBS.length + ' open positions' + (FEED_NEW ? ' · ' + FEED_NEW + ' new this week' : '') + ' · updated every weekday</span>'; }
    else if (FEED_STATE === 'error') { el.className = 'feed-status sample'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span><b>The job feed couldn’t load right now.</b> Refresh the page or try again in a few minutes.</span>'; }
    else { el.className = 'feed-status sample'; el.innerHTML = '<span class="dot" aria-hidden="true"></span><span><b>Preview: sample listings.</b> The live feed couldn’t be reached, so sample listings are shown.</span>'; }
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
      return '<article class="job" style="--i:' + i + '"><div class="meta">' + tag(j.disc) + '<b>' + esc(j.type) + '</b>' + (j.isNew ? '<span class="newb">NEW</span>' : '') + (j.found ? '<span class="muted">Posted here ' + fmtD(j.found) + '</span>' : '') + '</div>' +
        '<h3><button type="button" data-action="job" data-id="' + j.id + '">' + esc(j.title) + '</button></h3>' +
        (extra ? '<span class="jterm">' + esc(extra) + '</span>' : '') + (j.note ? '<p class="jnote">' + esc(j.note) + '</p>' : '') +
        '<div class="jfoot"><span>' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</span><span class="acts"><b class="small" style="color:' + (urgent(j) ? 'var(--orange-ink)' : 'var(--slate)') + '">' + dlText(j) + '</b>' +
        '<button class="save" type="button" data-action="save" data-id="' + j.id + '" aria-pressed="' + saved + '" aria-label="' + (saved ? 'Remove from saved: ' : 'Save: ') + esc(j.title) + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>' +
        '<button class="btn" type="button" data-action="job" data-id="' + j.id + '" style="min-height:44px">Details</button>' +
        (j.link ? '<a class="btn solid" href="' + esc(safeUrl(j.link)) + '" target="_blank" rel="noopener" style="min-height:44px">View posting ↗</a>' : '') + '</span></div></article>';
    }).join('') : (S.savedOnly && !S.saved.length) ? '<div class="empty"><b class="serif" style="font-size:28px">' + T('Open roles|No saved roles › Heading', 'No saved roles yet.') + '</b><p class="muted">' + T('Open roles|No saved roles › Text', 'Tap the bookmark on any role to keep it here.') + '</p></div>' : '<div class="empty"><b class="serif" style="font-size:28px">' + T('Open roles|No matches › Heading', 'No positions match these filters right now.') + '</b><p class="muted">' + T('Open roles|No matches › Text', 'Try another program, type or location, or clear the search.') + '</p><button class="btn" type="button" data-action="clear-filters">Clear filters</button></div>';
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

  SECTION('credit.head', 'Page heading', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return pageHead('02', T('Internship credit|Page label', 'For students'), 'Internship credit', T('Internship credit|Intro', 'Earn academic credit for learning outside the curriculum through an external partner or sponsor, such as an internship, commission, fellowship or exhibition. Your program’s faculty decide whether an activity qualifies.'));
  });
  SECTION('credit.glance', 'At a glance', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|At a glance › Heading', 'At a <i>glance</i>'), '<div class="facts">' + facts + '</div>');
  });
  SECTION('credit.apply', 'Can I apply?', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|Can I apply? › Heading', 'Can I <i>apply?</i>'), '<div class="elig"><div class="checks">' + checks + '</div><div class="result" id="elig-result" aria-live="polite"></div></div>');
  });
  SECTION('credit.steps', 'How to apply', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|How to apply › Heading', 'How to <i>apply</i>'), '<ol class="steps" id="steps"><li class="line" aria-hidden="true"><span id="steps-line"></span></li>' + steps + '</ol><div class="forms"><span style="flex:999 1 260px">' + T('Internship credit|How to apply › Forms text', 'Submit your approved proposal on the Internship Study Form for your level.') + '</span><a class="btn hot" href="' + T('Internship credit|How to apply › Undergraduate form link', 'https://faa.illinois.edu') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Undergraduate form button', 'Undergraduate form') + ' ↗</a><a class="btn light" href="' + T('Internship credit|How to apply › Graduate form link', 'https://faa.illinois.edu') + '" target="_blank" rel="noopener">' + T('Internship credit|How to apply › Graduate form button', 'Graduate form') + ' ↗</a></div>');
  });
  SECTION('credit.count', 'What can count', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|What can count › Heading', 'What can <i>count</i>'), '<div class="modes">' + modes + '</div>');
  });
  SECTION('credit.faq', 'Questions', function () {
    var facts = CREDIT_FACTS.map(function (f) {
      var attr = f.c != null ? ' data-count="' + f.c + '"' + (f.dec ? ' data-dec="' + f.dec + '"' : '') + (f.suf ? ' data-suf="' + esc(f.suf) + '"' : '') : '';
      return '<div class="fact"><span class="v tabnum"' + attr + '>' + esc(f.v) + '</span><b>' + esc(f.t) + '</b><span class="muted small">' + esc(f.d) + '</span></div>';
    }).join('');
    var checks = [T('Internship credit|Can I apply? › Checkbox 1', 'I’ve earned 30 or more credits toward my degree'), T('Internship credit|Can I apply? › Checkbox 2', 'I kept a 3.3 GPA or higher last semester'), T('Internship credit|Can I apply? › Checkbox 3', 'I’ll finish before my final semester')].map(function (t, i) {
      return '<label class="toggle"><input type="checkbox" data-elig="' + i + '" ' + (S.elig[i] ? 'checked' : '') + '><span class="sw" aria-hidden="true"></span>' + esc(t) + '</label>';
    }).join('');
    var steps = CREDIT_STEPS.map(function (s, i) { return '<li class="step"><span class="n">' + (i + 1) + '</span><span><b>' + esc(s[0]) + '</b><span class="muted">' + esc(s[1]) + '</span></span></li>'; }).join('');
    var modes = MODES.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('');
    var faqs = FAQS.map(function (f, i) {
      var open = S.faq === i;
      return '<div class="faq-item' + (open ? ' open' : '') + '"><button class="faq-q" type="button" data-action="faq" data-i="' + i + '" aria-expanded="' + open + '" aria-controls="faq-' + i + '">' + esc(f[0]) + '<span class="pm" aria-hidden="true"></span></button><div class="faq-a" id="faq-' + i + '" role="region"><div><p>' + esc(f[1]) + '</p></div></div></div>';
    }).join('');
    return split(SN(), T('Internship credit|Questions › Heading', 'Questions'), '<div class="faq">' + faqs + '</div>');
  });
  function renderElig() {
    var r = $('#elig-result'); if (!r) return;
    var labels = [T('Internship credit|Can I apply? › Missing item 1', '30+ credits'), T('Internship credit|Can I apply? › Missing item 2', 'a 3.3 GPA'), T('Internship credit|Can I apply? › Missing item 3', 'time before your final semester')];
    var miss = labels.filter(function (l, i) { return !S.elig[i]; });
    if (!miss.length) { r.className = 'result ok'; r.innerHTML = '<span class="eyebrow" style="color:var(--on-bright)">' + T('Internship credit|Can I apply? › Result: yes, label', 'Looks good') + '</span><strong>' + T('Internship credit|Can I apply? › Result: yes, heading', 'You meet the school-wide requirements.') + '</strong><span>' + T('Internship credit|Can I apply? › Result: yes, next step', 'Next: draft your proposal and find a faculty supervisor.') + '</span><a class="btn solid" href="#advising" style="align-self:flex-start">' + T('Internship credit|Can I apply? › Result: yes, button', 'Talk it through') + ' ' + ARR + '</a>'; }
    else { r.className = 'result no'; r.innerHTML = '<span class="eyebrow" style="color:var(--accent-on-navy)">' + T('Internship credit|Can I apply? › Result: not yet, label', 'Not yet') + '</span><strong>' + T('Internship credit|Can I apply? › Result: not yet, heading start', 'Still needed:') + ' ' + esc(miss.join(', ')) + '.</strong><span style="color:var(--mist)">' + T('Internship credit|Can I apply? › Result: not yet, help', 'Not sure? An advisor can check your record with you.') + '</span>'; }
  }

  SECTION('events.head', 'Page heading', function () {
    var chips = ['All', 'Students', 'Partners'].map(function (a) { return '<button class="chip" type="button" data-action="ev-aud" data-v="' + a + '" aria-pressed="' + (S.evAud === a) + '">' + a + '</button>'; }).join('');
    return pageHead('03', T('Fairs & events|Page label', 'Students & partners'), 'Fairs & events', T('Fairs & events|Intro', 'Career fairs, industry days, portfolio nights and the Illinois Design Expo in Chicago.'));
  });
  SECTION('events.fair', 'The spring fair', function () {
    var chips = ['All', 'Students', 'Partners'].map(function (a) { return '<button class="chip" type="button" data-action="ev-aud" data-v="' + a + '" aria-pressed="' + (S.evAud === a) + '">' + a + '</button>'; }).join('');
    return split(SN() + ' · ' + new Date(FAIR_TS).toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }).replace(/^(\w+), /, '$1 · '), T('Fairs & events|The spring fair › Heading', 'The spring <i>fair</i>'), '<div class="fair"><h3>' + T('Fairs & events|The spring fair › Name', 'FAA Spring Career &amp; Internship Fair') + '</h3><b>' + new Date(FAIR_TS).toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + ' · ' + T('Fairs & events|The spring fair › Time and place', '10 am – 3 pm · Illini Union, Rooms A–C · Open to all FAA students') + '</b>' +
        '<div class="cd" id="cd" role="timer" aria-label="Time until the fair"><div><b id="cd-d">0</b><span>DAYS</span></div><div><b id="cd-h">0</b><span>HOURS</span></div><div><b id="cd-m">0</b><span>MINUTES</span></div><div><b id="cd-s">0</b><span>SECONDS</span></div></div>' +
        '<div class="tabs" role="tablist" id="fair-tabs"><button role="tab" type="button" data-action="fair-tab" data-v="students" aria-selected="' + (S.fairTab === 'students') + '">' + T('Fairs & events|The spring fair › Students tab', 'For students') + '</button><button role="tab" type="button" data-action="fair-tab" data-v="partners" aria-selected="' + (S.fairTab === 'partners') + '">' + T('Fairs & events|The spring fair › Partners tab', 'For partners') + '</button><span class="ind" aria-hidden="true"></span></div><div id="fair-panel"></div></div>');
  });
  SECTION('events.expo', 'Chicago Expo', function () {
    var chips = ['All', 'Students', 'Partners'].map(function (a) { return '<button class="chip" type="button" data-action="ev-aud" data-v="' + a + '" aria-pressed="' + (S.evAud === a) + '">' + a + '</button>'; }).join('');
    return split(SN() + ' · ' + T('Fairs & events|Chicago Expo › Eyebrow', 'Spring 2027'), T('Fairs & events|Chicago Expo › Heading', 'Chicago <i>Expo</i>'), '<div class="expo"><span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span><div style="flex:999 1 320px"><h3 style="margin:0 0 8px;font:700 40px/1 var(--serif)">' + T('Fairs & events|Chicago Expo › Name', 'Illinois Design Expo') + '</h3><span style="color:var(--mist)">' + T('Fairs & events|Chicago Expo › Text', 'A daytime employer fair and evening reception for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date [TBA].') + '</span></div><a class="btn hot magnetic" href="#expo">' + T('Fairs & events|Chicago Expo › Button', 'About the Expo') + ' ' + ARR + '</a></div>');
  });
  SECTION('events.season', 'The season (calendar)', function () {
    var chips = ['All', 'Students', 'Partners'].map(function (a) { return '<button class="chip" type="button" data-action="ev-aud" data-v="' + a + '" aria-pressed="' + (S.evAud === a) + '">' + a + '</button>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Fairs & events|The season › Heading', 'The <i>season</i>') +
      '</h2><div class="row" role="group" aria-label="Audience" style="display:flex;flex-wrap:wrap;gap:6px">' +
      chips +
      '</div><p class="small muted" style="margin:0">' +
      T('Fairs & events|The season › Help', 'Open any event for details and to add it to your calendar.') +
      '</p><a class="link" href="' +
      esc(CAL_URL) +
      '" target="_blank" rel="noopener">' +
      T('Fairs & events|The season › Calendar link', 'Full Illinois calendar ↗') +
      '</a></aside><div class="body" id="ev-list" aria-live="polite"></div></div></div>';
  });
  function renderFairPanel() {
    var p = $('#fair-panel'); if (!p) return;
    var stu = TD('Fairs & events|The spring fair › Student checklist', [['Before', ['RSVP in Handshake to see the employer list', 'Update your resume and a one-page portfolio PDF', 'Attend a Portfolio Review Night']], ['At the fair', ['Bring a tablet or printed work samples', 'Prepare a 30-second introduction', 'Ask about credit-eligible internships']]], {_: ['Group heading', 'Items']});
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
      if (e.monthLong !== last) { html += '<div class="month">' + esc(e.monthLong.toUpperCase()) + '</div>'; last = e.monthLong; }
      var on = S.remind.indexOf(e.id) > -1, past = e.dt < today;
      html += '<article class="ev" style="--i:' + i + (past ? ';opacity:.5' : '') + '"><span class="day' + (e.aud !== 'S' ? ' p' : '') + '">' + e.day + '</span><div><span class="eyebrow">' + esc(e.dow.toUpperCase()) + ' · ' + esc(e.time.toUpperCase()) + '</span><h3>' + esc(e.t) + '</h3><span>' + esc(e.loc) + ' · ' + AUDL[e.aud] + '</span><p class="muted" style="margin:6px 0 0">' + esc(e.desc) + '</p></div>' +
        (past ? '<span class="small muted">' + T('Event pages|Shared › Past label', 'Past') + '</span>' : evLink(e, 'remind')) + '</article>';
    });
    box.innerHTML = html || '<p class="empty">' + T('Fairs & events|The season › No events', 'No events for this audience yet.') + '</p>';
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

  SECTION('portfolio.head', 'Page heading', function () {
    return pageHead('04', T('Portfolio|Page label', 'For students'), 'Portfolio', T('Portfolio|Intro', 'Build a portfolio project by project, with guidance for your program, then bring it in for review.'));
  });
  SECTION('portfolio.guide', 'Portfolio guide', function () {
    return '<div class="wrap"><div class="rg-wrap"><div class="rg-head"><div><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Portfolio|Page by page › Heading', 'Page by <i>page</i>') +
      '</h2></div><p class="muted">' +
      T('Portfolio|Page by page › Intro', 'Pick a design type, then scroll through an example portfolio as it comes together, from choosing your work to sending it out.') +
      '</p></div>' +
      (G.pgSection ? G.pgSection() : '') + // guides.js; missing only if the page didn't load it
      '</div></div>';
  });
  SECTION('portfolio.students', 'Student portfolios', function () {
    return split(SN(), T('Portfolio|Student portfolios › Heading', 'Student <i>portfolios</i>'), '<p class="muted" style="margin:0 0 16px;max-width:60ch">' + T('Portfolio|Student portfolios › Intro', 'Portfolios from recent graduates, shared with their permission. Filter by major, then open one to see how they told the story of their work.') + '</p>' +
        '<div class="sp-f" role="group" aria-label="Filter portfolios by major">' + [['all', T('Portfolio|Student portfolios › All filter', 'All majors')]].concat(Object.keys(RGP).map(function (k) { return [k, RGP[k].label]; })).map(function (o) { return '<button class="chip" type="button" data-action="sp-f" data-f="' + o[0] + '" aria-pressed="' + ((RGP[S.spF] ? S.spF : 'all') === o[0]) + '">' + o[1] + '</button>'; }).join('') + '</div>' +
        '<p class="sp-count" id="sp-count" aria-live="polite"></p><div class="sp-grid" id="sp-grid"></div>' +
        (SITE ? '' : '<div class="feed-status sample" style="margin-top:18px"><span class="dot" aria-hidden="true"></span><span><b>Sample layout.</b> Names, programs and covers are placeholders. Student portfolios are added here with each graduate’s permission.</span></div>'));
  });
  SECTION('portfolio.feedback', 'Get feedback', function () {
    return split(SN(), T('Portfolio|Get feedback › Heading', 'Get <i>feedback</i>'), '<div style="display:flex;flex-wrap:wrap;gap:28px">' +
        '<div class="promo"><strong>' + T('Portfolio|Get feedback › Promo heading', 'Get eyes on <i>your work.</i>') + '</strong><span>' + T('Portfolio|Get feedback › Promo text', 'Next Portfolio Review Night: Wednesday, Jan 27, 6–8 pm, Art &amp; Design Building Room 302. Or book a 30-minute one-on-one.') + '</span><a class="btn solid magnetic" href="#advising" style="align-self:flex-start">' + T('Portfolio|Get feedback › Promo button', 'Book a review') + ' ' + ARR + '</a></div></div>' +
        '<p class="muted" style="margin:22px 0 0">' + T('Portfolio|Get feedback › Resume note', 'Your resume travels with your portfolio.') + ' <a class="link" href="#resume">' + T('Portfolio|Get feedback › Resume link', 'Build it with the resume guide') + ' ' + ARR + '</a></p>');
  });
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
        var cover = p.cover ? '<img src="' + esc(p.cover) + '" alt="" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">' : pgArt('shapes', i);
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
      return '<article class="sp-card"><div class="sp-cover">' + pgArt('shapes', SP.indexOf(p)) + '<span class="sp-ph">[IMAGE PLACEHOLDER]</span><span class="sp-tag">' + RGP[p[0]].short + '</span></div>' +
        '<div class="sp-body"><h3>[Student name]</h3><p>' + p[1] + ' · ' + p[2] + '</p><p class="sp-k">' + p[4] + '</p><div class="sp-foot"><span>' + p[3] + '</span><span class="sp-tba">[Link TBA]</span></div></div></article>';
    }).join('') : '<p class="muted">No portfolios in this major yet.</p>';
  }
  SECTION('resume.head', 'Page heading', function () {
    return pageHead('05', T('Resume|Page label', 'For students'), 'Resume', T('Resume|Intro', 'Build a design resume section by section with the workshop template, then bring it in for feedback.'));
  });
  SECTION('resume.guide', 'Resume guide', function () {
    return '<div class="wrap"><div class="rg-wrap"><div class="rg-head"><div><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Resume|Section by section › Heading', 'Section by <i>section</i>') +
      '</h2></div><p class="muted">' +
      T('Resume|Section by section › Intro', 'Get a start on your resume before you bring it in for feedback. Pick your program, then scroll through each section of the workshop template and watch the example fill in.') +
      '</p></div>' +
      (G.rgSection ? G.rgSection() : '') + // guides.js; missing only if the page didn't load it
      '</div></div>';
  });
  SECTION('resume.feedback', 'Get feedback', function () {
    return split(SN(), T('Resume|Get feedback › Heading', 'Get <i>feedback</i>'), '<div style="display:flex;flex-wrap:wrap;gap:28px">' +
        '<div class="promo"><strong>' + T('Resume|Get feedback › Promo heading', 'Get a <i>second look.</i>') + '</strong><span>' + T('Resume|Get feedback › Promo text', 'Bring your resume and portfolio to the next Portfolio Review Night: Wednesday, Jan 27, 6–8 pm, Art &amp; Design Building Room 302. Or book a 30-minute one-on-one.') + '</span><a class="btn solid magnetic" href="#advising" style="align-self:flex-start">' + T('Resume|Get feedback › Promo button', 'Book a review') + ' ' + ARR + '</a></div></div>' +
        '<p class="muted" style="margin:22px 0 0">' + T('Resume|Get feedback › Portfolio note', 'Your resume points to your portfolio.') + ' <a class="link" href="#portfolio">' + T('Resume|Get feedback › Portfolio link', 'See the portfolio guide') + ' ' + ARR + '</a></p>');
  });
  function renderPf() {
    var g = GUIDES[S.pfTab], p = $('#pf-panel'); if (!p) return;
    p.innerHTML = '<div class="guide" role="tabpanel"><span class="gl outline" aria-hidden="true">' + g[1] + '</span><ol>' + g[2].map(function (b) { return '<li>' + esc(b) + '</li>'; }).join('') + '</ol></div>';
    $$('#pf-tabs [role=tab]').forEach(function (b) { b.setAttribute('aria-selected', String(+b.dataset.i === S.pfTab)); });
    moveInd($('#pf-tabs'));
  }
  function renderRing() {
    var n = S.resume.length, c = $('#ring'); if (!c) return;
    c.style.strokeDashoffset = String(251.3 * (1 - n / RESUME.length));
    $('#ring-n').textContent = n + ' of ' + RESUME.length;
  }

  /* Career advising: open times from the adviser's published Outlook calendar (Careers & Industry Core plugin). */
  var ADV = null, ADV_STATE = 'idle', ADV_DONE = null, ADV_SEL = { ts: null, topic: '', format: '' }, ADV_PER = 5;
  var ADV_LEDE = 'Book a one-on-one with Industry Relations & Careers: resumes, portfolios, internship credit, job searches and offers.';
  function loadAdvising() {
    ADV_STATE = 'loading'; renderAdv();
    var done = false, slow = setTimeout(function () { if (done) return; done = true; ADV_STATE = 'error'; renderAdv(); }, 15000);
    api('advising').then(function (d) { if (done) return; done = true; clearTimeout(slow); ADV = d; ADV_STATE = d && d.feedOk ? 'ok' : 'nofeed'; if (!ADV_SEL.format && d.formats && d.formats.length) ADV_SEL.format = d.formats[0].key; renderAdv(); })
      .catch(function (err) { if (done) return; done = true; clearTimeout(slow); if (window.console) console.warn('[Careers & Industry] Advising times failed to load:', err && err.message); ADV_STATE = 'error'; renderAdv(); });
  }
  SECTION('advising.head', 'Page heading', function () {
    return pageHead('06', T('Career advising|Page label', 'For students'), 'Career advising', T('Career advising|Intro', 'Book a one-on-one with Industry Relations & Careers: resumes, portfolios, internship credit, job searches and offers.'));
  });
  SECTION('advising.times', 'Step 1: pick a time', function () {
    if (ADV_DONE) return '<div class="wrap done"><h2>' + T('Career advising|Request sent › Heading', 'Request <i>sent.</i>') + '</h2><p style="font-size:21px;max-width:760px" class="muted">' + esc(ADV_DONE.when) + ' is held for you, ' + esc(ADV_DONE.first) + '. <b style="color:var(--ink)">' + T('Career advising|Request sent › Not confirmed yet', 'It isn’t confirmed yet.') + '</b> ' + T('Career advising|Request sent › What happens next', 'You’ll get a calendar invite at your illinois.edu email once it is, usually within a business day.') + '</p>' +
        '<div style="display:flex;flex-wrap:wrap;gap:10px">' + (ME ? '<a class="btn hot" href="' + esc((ACCT.account || '') + '#advising') + '">See it in your account ' + ARR + '</a>' : '') + '<a class="btn solid" href="#portfolio">Prep your portfolio ' + ARR + '</a><a class="btn" href="#resume">Resume guide ' + ARR + '</a></div></div>';
    return split(T('Career advising|Step 1 › Eyebrow', 'Step 1'), T('Career advising|Step 1 › Heading', 'Pick a <i>time</i>'), '<div id="bk-times" aria-live="polite"></div>');
  });
  SECTION('advising.form', 'Step 2: about you', function () {
    if (ADV_DONE) return '';
    return split(T('Career advising|Step 2 › Eyebrow', 'Step 2'), T('Career advising|Step 2 › Heading', 'About <i>you</i>'), '<form id="bk-form" novalidate style="display:flex;flex-direction:column;gap:22px">' +
        '<div class="form-grid"><div class="field" id="bf-name"><label for="bk-name">Name *</label><input id="bk-name" type="text" autocomplete="name" value="' + esc(ME ? ME.name : '') + '"><span class="err" aria-live="polite"></span></div>' +
        '<div class="field" id="bf-email"><label for="bk-email">illinois.edu email *</label><input id="bk-email" type="email" autocomplete="email" placeholder="netid@illinois.edu" value="' + esc(ME && /@illinois\.edu$/i.test(ME.email) ? ME.email : '') + '"><span class="err" aria-live="polite"></span></div></div>' +
        '<div class="form-grid"><div class="field"><label for="bk-major">Major</label><select id="bk-major">' + opts(TD('Career advising|Form › Major choices', ['Industrial Design', 'Graphic Design', 'Other or undecided'], 'One per line')) + '</select><span class="err"></span></div>' +
        '<div class="field"><label for="bk-year">Year</label><select id="bk-year">' + opts(TD('Career advising|Form › Year choices', ['First year', 'Second year', 'Third year', 'Fourth year', 'Fifth year or more', 'Graduate student', 'Alum'], 'One per line')) + '</select><span class="err"></span></div></div>' +
        '<div id="bf-topic"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Career advising|Form › Topic question', 'What do you want to talk about? *') + '</span><div class="int" id="bk-topics" role="group" aria-label="Topic"></div><span class="err small" style="color:var(--orange-ink)" aria-live="polite"></span></div>' +
        '<div id="bf-format"><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">Meeting format</span><div class="int" id="bk-formats" role="group" aria-label="Meeting format"></div></div>' +
        '<div class="field"><label for="bk-notes">' + T('Career advising|Form › Notes question', 'Anything to share ahead of time?') + ' <span class="hint">' + T('Career advising|Form › Notes hint', 'Links to your portfolio or resume are welcome.') + '</span></label><textarea id="bk-notes" rows="4"></textarea></div>' +
        '<div class="hp" aria-hidden="true"><label for="bk-web">Leave this empty</label><input id="bk-web" type="text" tabindex="-1" autocomplete="off"></div>' +
        tsBox('adv') +
        '<div class="confirm-bar"><button class="btn hot magnetic" type="submit" id="confirm" disabled>' + T('Career advising|Form › Button', 'Request this time') + ' ' + ARR + '</button><span id="slot-sum" style="font-weight:600">Pick a time to continue</span></div>' +
        '<p class="small muted" style="margin:0">' + T('Career advising|Form › Note under the button', 'Your time is held while it’s confirmed. You’ll get an email right away, then a calendar invite once it’s confirmed.') + '</p>' +
        '</form>');
  });
  function opts(list) { return list.map(function (o) { return '<option>' + esc(o) + '</option>'; }).join(''); }
  function advDays() { return ADV && ADV.days ? ADV.days.map(function (d) { return { date: d.date, label: d.label, dow: d.dow, slots: d.slots.filter(function (s) { return s.open; }) }; }).filter(function (d) { return d.slots.length; }) : []; }
  function renderAdv() {
    var box = $('#bk-times'); if (!box) return;
    if (ADV_STATE === 'loading' || ADV_STATE === 'idle') { box.innerHTML = '<p class="muted" style="margin:0 0 10px;font-weight:600">Loading open times…</p><div class="skel"><span></span><span></span><span></span></div>'; return; }
    if (ADV_STATE !== 'ok') {
      var bk = (ADV && ADV.backup) || CI.advisingBackup;
      box.innerHTML = '<div class="callout"><div><span class="eyebrow">' + T('Career advising|Times unavailable › Label', 'Live times unavailable') + '</span><b>' + T('Career advising|Times unavailable › Heading', 'Book on Microsoft Bookings instead') + '</b><span class="muted">' + T('Career advising|Times unavailable › Text', 'Open times couldn’t load here right now.') + '</span></div>' + (bk ? '<a class="btn hot" href="' + esc(bk) + '" target="_blank" rel="noopener">Open Bookings ↗</a>' : '') + '</div>';
      var fm = $('#bk-form'); if (fm) fm.closest('.wrap').hidden = true;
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
    if (!any) html += '<p class="muted" style="margin:14px 0 0">No open times in the next ' + (ADV.window || 14) + ' days. Check back soon' + (ADV.backup ? ', or <a class="link" href="' + esc(ADV.backup) + '" target="_blank" rel="noopener">try Microsoft Bookings ↗</a>' : '') + '.</p>';
    else html += '<p class="small muted" style="margin:14px 0 0">' + (ADV.length || 30) + '-minute appointments with ' + esc(ADV.adviser || 'Industry Relations') + '. Times are Central. Book at least ' + (ADV.lead || 24) + ' hours ahead.</p>';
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
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { bad('bf-email', 'Add your email address.'); ok = false; }
    else if (ADV && ADV.illinoisOnly && !/@illinois\.edu$/i.test(email)) { bad('bf-email', 'Use your @illinois.edu email.'); ok = false; }
    var te = $('#bf-topic .err'); if (te) te.textContent = '';
    if (!ADV_SEL.topic) { if (te) te.textContent = 'Pick a topic.'; ok = false; }
    if (!ADV_SEL.ts) ok = false;
    if (ok && tsMissing('adv')) return;
    if (!ok) { var b = $('.field.bad input', f); if (b) b.focus(); return; }
    var sb = $('#confirm'), rc = sb.getBoundingClientRect();
    sb.disabled = true; sb.classList.add('busy');
    api('advising/request', { method: 'POST', body: { ts: ADV_SEL.ts, name: name, email: email, major: $('#bk-major').value, year: $('#bk-year').value, topic: ADV_SEL.topic, format: ADV_SEL.format, notes: $('#bk-notes').value, website: $('#bk-web').value, turnstile: tsToken('adv') } })
      .then(function (d) { ADV_DONE = { when: d.when || slotLabel(), first: d.first || name.split(/\s+/)[0] }; render('advising'); burst(rc.left + rc.width / 2, Math.min(rc.top, innerHeight * .4)); toast('<b>Request sent.</b> Check your email.'); })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        tsReset('adv'); // an answer works once
        if (fl) { if (fl.name) bad('bf-name', fl.name); if (fl.email) bad('bf-email', fl.email); if (fl.topic && te) te.textContent = fl.topic; if (fl.turnstile && TSK) bad('tsf-adv', fl.turnstile); }
        else { toast('<b>Not sent.</b> ' + esc(err.message || 'Please try again.')); if (err.status === 409) { ADV_SEL.ts = null; loadAdvising(); } }
      });
  });

  SECTION('pathways.head', 'Page heading', function () {
    var count = {}; OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = OUTCOMES.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + esc(g[0]) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work across almost every industry. A few of the places your work could live:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + esc(x) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return pageHead('07', T('Pathways|Page label', 'Everyone'), 'Pathways', T('Pathways|Intro', 'Where a Graphic Design or Industrial Design degree can take you. Titles vary by company, so search for every version of the role you want.'));
  });
  SECTION('pathways.ladder', 'How titles grow', function () {
    var count = {}; OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = OUTCOMES.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + esc(g[0]) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work across almost every industry. A few of the places your work could live:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + esc(x) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return '<div class="wrap" style="padding-top:28px"><p class="eyebrow">' +
      T('Pathways|How titles grow › Eyebrow', 'How titles grow') +
      '</p><ol class="pw-ladder" aria-label="A typical design career ladder">' +
      ladder.map(function (l, i) { return '<li><span>' + String(i + 1).padStart(2, '0') + '</span>' + esc(l) + '</li>'; }).join('') +
      '</ol>' +
      '<div class="pw-find"><label for="pw-q">' +
      T('Pathways|Search › Label', 'Find a role or industry') +
      '</label><div class="find-field"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="pw-q" type="search" autocomplete="off" placeholder="' +
      T('Pathways|Search › Placeholder', 'Try “packaging”, “medical” or “director”') +
      '"></div><p class="muted small" id="pw-count" aria-live="polite"></p></div></div>';
  });
  SECTION('pathways.programs', 'Programs: roles and industries', function () {
    var count = {}; OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = OUTCOMES.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + esc(g[0]) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work across almost every industry. A few of the places your work could live:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + esc(x) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return '<div class="wrap" style="padding-block:8px 24px">' +
      progs +
      '<p class="muted pw-empty" id="pw-empty" hidden>' +
      T('Pathways|Search › Nothing found', 'Nothing matches that search. Try a broader word, like “designer”, “brand” or “products”.') +
      '</p></div>';
  });
  SECTION('pathways.strip', 'Partner names strip', function () {
    var count = {}; OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = OUTCOMES.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + esc(g[0]) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work across almost every industry. A few of the places your work could live:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + esc(x) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return (PARTNERS.length ? '<div class="wrap" style="padding-top:32px"><p class="eyebrow" style="color:var(--ink)">' + T('Pathways|Partner names strip label', 'Students and alumni have joined') + '</p></div>' + marquee('margin-top:16px', '') : '');
  });
  SECTION('pathways.buttons', 'Buttons', function () {
    var count = {}; OUTCOMES.forEach(function (o) { o[3].forEach(function (g) { g[1].forEach(function (r) { count[r] = (count[r] || 0) + 1; }); }); });
    var progs = OUTCOMES.map(function (o, i) {
      var n = 0; o[3].forEach(function (g) { n += g[1].length; });
      return '<section class="pw" data-reveal aria-labelledby="pw-h' + i + '"><div class="pw-h"><p class="eyebrow">' + esc(o[1]) + '</p><h2 id="pw-h' + i + '">' + esc(o[0]) + '</h2><p class="muted pw-n" data-n="' + n + '" data-g="' + o[3].length + '">' + n + ' roles across ' + o[3].length + ' areas</p></div>' +
        '<div class="pw-grid">' + o[3].map(function (g) { return '<div class="pw-g"><h3>' + esc(g[0]) + '</h3><ul>' + g[1].map(function (r) { return '<li data-r="' + esc(r.toLowerCase()) + '">' + esc(r) + (count[r] > 1 ? ' <span class="pw-both" title="Open to both majors">ID + GD</span>' : '') + '</li>'; }).join('') + '</ul></div>'; }).join('') + '</div>' +
        '<div class="pw-ind"><h3>Industries <span>' + o[4].length + '</span></h3><p class="muted">' + esc(o[0]) + T('Pathways|Industries › Text after the program name', ' graduates work across almost every industry. A few of the places your work could live:') + '</p><ul>' + o[4].map(function (x) { return '<li data-r="' + esc(x.toLowerCase()) + '">' + esc(x) + '</li>'; }).join('') + '</ul></div></section>';
    }).join('');
    var ladder = TD('Pathways|How titles grow', ['Intern or co-op', 'Junior or associate designer', 'Designer', 'Senior designer', 'Lead or principal designer', 'Design manager', 'Design director', 'Head or VP of design'], 'One per line');
    var track = PARTNERS.concat(PARTNERS).map(function (p) { return '<span>' + esc(p) + '</span><b aria-hidden="true">✺</b>'; }).join('');
    return '<div class="wrap" style="padding-block:40px 96px;display:flex;flex-wrap:wrap;gap:10px"><a class="btn hot magnetic" href="#jobs">' +
      T('Pathways|Buttons › Students', 'Students: open roles') +
      ' ' +
      ARR +
      '</a><a class="btn magnetic" href="#advising">' +
      T('Pathways|Buttons › Advising', 'Talk through your options') +
      ' ' +
      ARR +
      '</a><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Recruiting">' +
      T('Pathways|Buttons › Employers', 'Employers: recruit') +
      ' ' +
      ARR +
      '</button></div>';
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

  SECTION('partners.head', 'Page heading', function () {
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var tl = PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Early access to students for recruiting'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + t[4] + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + ARR + '</button></div>'; }).join('');
    return pageHead('08', T('Partner with us|Page label', 'For industry partners'), 'Partner with us', T('Partner with us|Intro', 'From a single job posting to a multi-year program partnership, there’s a way to engage at every scale.'));
  });
  SECTION('partners.ways', 'Every way in, by time', function () {
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var tl = PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Early access to students for recruiting'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + t[4] + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + ARR + '</button></div>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' +
      T('Partner with us|Every way in, by time › Heading', 'Every way in, <i>by time</i>') +
      '</h2><p class="muted small" style="margin:0">' +
      T('Partner with us|Every way in, by time › Help', 'Scroll: each option stacks on the last, smallest commitment first.') +
      '</p></aside><div class="body"><div class="stack" id="stack">' +
      cards +
      '</div></div></div></div>';
  });
  SECTION('partners.studios', 'Sponsored studios', function () {
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var tl = PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Early access to students for recruiting'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + t[4] + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + ARR + '</button></div>'; }).join('');
    return split(SN() + ' · ' + T('Partner with us|Sponsored studios › Eyebrow (dates)', 'Proposals due Apr 1 / Nov 1'), T('Partner with us|Sponsored studios › Heading', 'Sponsored <i>studios</i>'), '<div class="timeline" id="timeline"><span class="tl" aria-hidden="true"><span></span></span>' + tl + '</div>' + lists + '<div class="projects">' + projs + '</div>');
  });
  SECTION('partners.levels', 'Partnership levels', function () {
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var tl = PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Early access to students for recruiting'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + t[4] + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + ARR + '</button></div>'; }).join('');
    return split(SN(), T('Partner with us|Partnership levels › Heading', 'Partnership <i>levels</i>'), '<div class="tiers">' + tiers + '</div>');
  });

  SECTION('contact.head', 'Page heading', function () {
    return pageHead('09', T('Contact|Page label', 'Everyone'), 'Start an inquiry', T('Contact|Intro', 'Tell us what you’re looking for. Industry Relations follows up within three business days.'));
  });
  SECTION('contact.form', 'Inquiry form', function () {
    if (S.sent) return '<div class="wrap done"><h2>' + T('Contact|Sent › Heading start', 'Thanks,') + ' <i>' + esc(S.sent.first) + '.</i></h2><p style="font-size:21px;max-width:720px" class="muted">' + T('Contact|Sent › Text start', 'We received your note about') + ' <b style="color:var(--ink)">' + esc(S.sent.interest) + '</b>. Industry Relations will follow up ' + esc(FOLLOWUP) + ' at ' + esc(S.sent.email) + '.</p><div style="display:flex;flex-wrap:wrap;gap:10px">' + (ME ? '<a class="btn hot" href="' + esc((ACCT.account || '') + '#advising') + '">See it in your account ' + ARR + '</a>' : '') + '<button class="btn solid" type="button" data-action="new-inquiry">' + T('Contact|Sent › Send another', 'Send another') + '</button></div></div>';
    var chips = INTERESTS.map(function (t) { return '<button class="chip" type="button" data-action="interest" data-v="' + esc(t) + '" aria-pressed="' + (S.interest === t) + '">' + esc(t) + '</button>'; }).join('');
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' + T('Contact|Write to us › Heading', 'Write <i>to us</i>') + '</h2><p class="muted" style="margin:0">' + T('Contact|Write to us › Text', 'Students, partners and alumni all start here.') + '</p>' + (SITE && SITE.email ? '<div class="copy"><code id="email-text">' + esc(SITE.email) + '</code><button class="chip" type="button" data-action="copy">Copy</button></div>' : '') + '</aside>' + '<form class="body" id="inq" novalidate style="display:flex;flex-direction:column;gap:22px">' + '<div><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Form › Interest question', 'I’m interested in') + '</span><div class="int" role="group" aria-label="Interest">' + chips + '</div></div>' + '<div class="form-grid"><div class="field" id="f-name"><label for="in-name">Name *</label><input id="in-name" name="name" type="text" autocomplete="name" value="' + esc(ME ? ME.name : '') + '"><span class="err" aria-live="polite"></span></div><div class="field"><label for="in-org">Organization</label><input id="in-org" name="org" type="text" autocomplete="organization"><span class="err"></span></div></div>' + '<div class="field" id="f-email"><label for="in-email">Email *</label><input id="in-email" name="email" type="email" autocomplete="email" value="' + esc(ME ? ME.email : '') + '"><span class="err" aria-live="polite"></span></div>' + '<div class="field"><label for="in-msg">Message <span class="hint" id="hint">' + esc(HINTS[S.interest] || '') + '</span></label><textarea id="in-msg" name="msg" rows="5"></textarea></div>' + '<div class="hp" aria-hidden="true"><label for="in-web">Leave this empty</label><input id="in-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>' + tsBox('inq') + '<button class="btn hot big magnetic" type="submit" style="align-self:flex-start;min-height:60px">' + T('Contact|Form › Button', 'Send inquiry') + ' ' + ARR + '</button></form></div></div>';
  });


  /* ================= NEW PAGES: partners & events ================= */
  function waysGrid(items) {
    return '<div class="now ways">' + items.map(function (w) {
      var tagName = w.action ? 'button' : 'a';
      var attrs = w.action ? ' type="button" data-action="inquire" data-interest="' + esc(w.action) + '"' : ' href="' + esc(safeUrl(w.href) || '#') + '"';
      return '<' + tagName + ' class="tile' + (w.tone ? ' ' + w.tone : '') + '"' + attrs + '><span class="k">' + esc(w.k) + '</span><b class="wt">' + w.t + '</b><span class="wd">' + esc(w.d) + '</span><span class="go">' + esc(w.go) + ' ' + ARR + '</span></' + tagName + '>';
    }).join('') + '</div>';
  }
  function rows(list) {
    return '<dl class="rows">' + list.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + r[1] + '</dd></div>'; }).join('') + '</dl>';
  }
  function evRows(list) {
    if (!list.length) return '<p class="empty" style="margin:0">' + T('Event pages|Shared › No more dates', 'More dates to be announced') + ' <span class="muted">[TBA]</span>.</p>';
    return list.map(function (e, i) {
      var on = S.remind.indexOf(e.id) > -1, past = e.dt < today;
      return '<article class="ev' + (past ? ' past' : '') + '" style="--i:' + i + '"><span class="day' + (e.aud !== 'S' ? ' p' : '') + '">' + e.day + '</span><div><span class="eyebrow">' + esc(e.mon) + ' · ' + esc(e.dow.toUpperCase()) + ' · ' + esc(e.time.toUpperCase()) + '</span><h3>' + esc(e.t) + '</h3><span>' + esc(e.loc) + ' · ' + AUDL[e.aud] + '</span><p class="muted" style="margin:6px 0 0">' + esc(e.desc) + '</p></div>' +
        (past ? '<span class="small muted">' + T('Event pages|Shared › Past label', 'Past') + '</span>' : evLink(e, 'remind')) + '</article>';
    }).join('');
  }
  function nextUp(list, emptyText) {
    var nx = list.filter(function (e) { return e.dt >= today; })[0];
    if (!nx) return '<div class="nextup none"><span class="eyebrow">' + T('Event pages|Shared › Next date eyebrow', 'Next date') + '</span><b class="nu-t">' + esc(emptyText) + '</b><span>' + T('Event pages|Shared › No next date, detail', 'New dates are added through the year. See the full calendar, or check back soon.') + '</span><a class="btn light" href="#events">' + T('Event pages|Shared › Full calendar button', 'Full calendar') + ' ' + ARR + '</a></div>';
    var on = S.remind.indexOf(nx.id) > -1;
    return '<div class="nextup"><div class="nu-date"><span class="nu-m">' + esc(nx.mon) + '</span><span class="nu-d">' + nx.day + '</span><span class="nu-w">' + esc(nx.dow) + '</span></div>' +
      '<div class="nu-tx"><span class="eyebrow">' + esc(countdownDays(nx.dt)) + '</span><b class="nu-t">' + esc(nx.t) + '</b><span>' + esc(nx.time) + ' · ' + esc(nx.loc) + '</span><p>' + esc(nx.desc) + '</p>' +
      evLink(nx, 'btn light') + '</div></div>';
  }
  function evLink(e, cls) {
    var su = evSignup(e, cls), d = evDetails(e, cls);
    if (!su) return d;
    return cls.indexOf('btn') > -1 ? '<div class="ev-acts big">' + su + d + '</div>' : '<span class="ev-acts">' + su + d + '</span>';
  }
  function evDetails(e, cls) {
    var u = safeUrl(e.url) || CAL_URL;
    var big = cls.indexOf('btn') > -1;
    return '<a class="' + cls + '" href="' + esc(u) + '" target="_blank" rel="noopener" aria-label="' + esc((e.t || 'Event') + ': details and add to calendar (opens the Illinois calendar)') + '">' + (big ? 'Event details' : 'Details') + ' <span aria-hidden="true">↗</span></a>';
  }
  function hostBlock(text, label, interest) {
    return '<p class="lead-p">' + text + '</p><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(interest) + '">' + esc(label) + ' ' + ARR + '</button>';
  }

  var EVENT_PAGES = {
    workshops: TD('Event pages|Workshops', { kind: 'workshop', title: 'Workshops', aud: 'For students', lede: 'Short, hands-on sessions on resumes, LinkedIn, internship credit and job offers. Bring a draft and leave with a better one.',
      none: 'No workshop on the calendar yet',
      expect: [['Format', 'Hands-on and practical. Bring your resume, portfolio or questions.'], ['Where', 'In person or online. Each listing says which.'], ['Topics', 'Resumes and LinkedIn, internship credit, negotiating your first offer.'], ['Sign-up', '[TBA]']],
      host: ['Industry partners and alumni can teach a session on a skill students need: interviewing, pricing freelance work, presenting a portfolio.', 'Offer a workshop', 'Other'], hostH: 'Teach a <i>workshop</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    speakers: TD('Event pages|Guest speakers', { kind: 'speaker', title: 'Guest Speakers', aud: 'For students', lede: 'Designers, alumni and industry leaders talk about their work, their paths, and what they look for in new designers.',
      none: 'No talk on the calendar yet',
      expect: [['Format', 'A talk or panel, with time for questions.'], ['Speakers', 'Alumni, industry partners and visiting designers.'], ['Open to', 'Graphic Design and Industrial Design students.'], ['Recordings', '[TBA]']],
      host: ['Alumni and partners: tell students what your work is really like. In person or online.', 'Offer a talk', 'Mentoring (alumni)'], hostH: 'Give a <i>talk</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    exhibitions: TD('Event pages|Exhibitions', { kind: 'exhibition', title: 'Exhibitions', aud: 'Students & partners', lede: 'Showcases, open studios and senior shows where students present their work, and where partners meet them before they graduate.',
      none: 'No exhibition on the calendar yet',
      expect: [['For students', 'Show finished and in-progress work to faculty, classmates and industry guests.'], ['For partners', 'See student work first-hand and meet the people who made it.'], ['Where', 'On campus: studios, the Art & Design Building and Krannert Art Museum.']],
      gallery: true,
      host: ['Sponsor a show, host work in your space, or bring your team to an opening.', 'Support an exhibition', 'Sponsorship / giving'], hostH: 'Show <i>with us</i>' }, {hide: ['kind', 'title', 'gallery'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    reviews: TD('Event pages|Portfolio reviews', { kind: 'review', title: 'Portfolio Reviews', aud: 'For students', lede: 'Get feedback on your portfolio from faculty and visiting designers, at review nights and in one-on-one appointments.',
      none: 'No review night on the calendar yet',
      expect: [['Format', 'Short one-on-one slots with a reviewer. Sign up for a time.'], ['Bring', 'Your portfolio on a laptop or tablet, or printed, plus your resume.'], ['Before', 'Work through the guide for your program and the resume guide.']],
      oneOnOne: true,
      host: ['Alumni and industry designers: join a review night and give students honest, specific feedback before they meet employers.', 'Volunteer as a reviewer', 'Mentoring (alumni)'], hostH: 'Be a <i>reviewer</i>' }, {hide: ['kind', 'title', 'oneOnOne'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    'field-trips': TD('Event pages|Field trips', { kind: 'trip', title: 'Field Trips', aud: 'For students', lede: 'Visits to design studios and companies, to see how design work happens day to day and who does it.',
      none: 'No trip on the calendar yet',
      expect: [['How', 'Travel together with faculty. Each listing gives the departure time and place.'], ['Where', 'Design studios and companies, starting with Chicago. More destinations [TBA].'], ['Cost', '[TBA]']],
      host: ['Open your studio or office for an afternoon: a short tour, a look at real projects, and time for students to ask questions.', 'Host a visit', 'Recruiting'], hostH: 'Host a <i>visit</i>' }, {hide: ['kind', 'title'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'})
  };
  ['workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips'].forEach(function (key) {
    SECTION(key + '.head', 'Page heading', function () {
      var c = EVENT_PAGES[key], list = EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + ARR + '</a></div>';
    return pageHead('Events', c.aud, c.title, c.lede);
    });
    SECTION(key + '.next', 'Next up', function () {
      var c = EVENT_PAGES[key], list = EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + ARR + '</a></div>';
    return split('Next date', T('Event pages|Shared › Next up heading', 'Next <i>up</i>'), nextUp(list, c.none));
    });
    SECTION(key + '.expect', 'What to expect', function () {
      var c = EVENT_PAGES[key], list = EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + ARR + '</a></div>';
    return split('Format', T('Event pages|Shared › What to expect heading', 'What to <i>expect</i>'), rows(c.expect) + extra);
    });
    SECTION(key + '.dates', 'This season (dates)', function () {
      var c = EVENT_PAGES[key], list = EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + ARR + '</a></div>';
    return split('All dates', T('Event pages|Shared › This season heading', 'This <i>season</i>'), '<div class="ev-list">' + evRows(list) + '</div><a class="link see-all" href="#events">' + T('Event pages|Shared › See every event link', 'See every event on the calendar') + '</a>');
    });
    SECTION(key + '.involved', 'Get involved', function () {
      var c = EVENT_PAGES[key], list = EVENTS.filter(function (e) { return e.kind === c.kind; });
      var extra = '';
      if (c.gallery) extra = '<div class="projects" style="margin-top:28px">' + PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('') + '</div>';
      if (c.oneOnOne) extra = '<div class="callout"><div><span class="eyebrow">' + T('Event pages|Portfolio reviews › One-on-one box, eyebrow', 'Can’t make a review night?') + '</span><b>' + T('Event pages|Portfolio reviews › One-on-one box, heading', 'Book a one-on-one review') + '</b><span class="muted">' + T('Event pages|Portfolio reviews › One-on-one box, text', 'Pick a reviewer type and a time on Career Advising.') + '</span></div><a class="btn" href="#advising">' + T('Event pages|Portfolio reviews › One-on-one box, button', 'Book a review') + ' ' + ARR + '</a></div>';
    return split('Get involved', c.hostH, hostBlock(c.host[0], c.host[1], c.host[2]));
    });
  });


  SECTION('expo.head', 'Page heading', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return pageHead('Events', T('Illinois Design Expo|Page label', 'Students & employers'), 'Illinois Design Expo', T('Illinois Design Expo|Intro', 'Our Chicago employer fair and networking event for Industrial Design and Graphic Design students: a fair by day, portfolio reviews throughout, and a reception by evening.'));
  });
  SECTION('expo.banner', 'Banner', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return '<section class="wrap" style="padding-top:44px"><div class="expo xhero" data-reveal><span class="orb" aria-hidden="true"></span><span class="q" aria-hidden="true"></span>' +
      '<div class="xh-tx"><span class="eyebrow">' +
      T('Illinois Design Expo|Banner › Eyebrow', 'Spring 2027 · Chicago') +
      '</span><b class="xh-t">' +
      T('Illinois Design Expo|Banner › Headline', 'One day in Chicago. <i>Every door.</i>') +
      '</b>' +
      factHtml +
      '</div></div></section>';
  });
  SECTION('expo.day', 'How it runs', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split('The day', T('Illinois Design Expo|How it runs › Heading', 'How it <i>runs</i>'), dayHtml);
  });
  SECTION('expo.students', 'Students', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split(T('Illinois Design Expo|Students › Eyebrow', 'Students'), T('Illinois Design Expo|Students › Heading', 'Come <i>ready</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Students › Text', 'Bring a portfolio you’re proud of and a resume that fits on one page. Registration details for students are [TBA].') + '</p>' +
        rows(TD('Illinois Design Expo|Students › Details', [['Portfolio', 'Tighten it with the guide for your program. <a class="link" href="#portfolio">Portfolio</a>'], ['Feedback first', 'Get a review before the Expo. <a class="link" href="#reviews">Portfolio Reviews</a>'], ['Getting there', 'Travel details [TBA].']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><a class="btn hot magnetic" href="#portfolio">' + T('Illinois Design Expo|Students › Button 1', 'Prep my portfolio') + ' ' + ARR + '</a><a class="btn" href="#reviews">' + T('Illinois Design Expo|Students › Button 2', 'Book a review') + ' ' + ARR + '</a></div>');
  });
  SECTION('expo.employers', 'Employers', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split(T('Illinois Design Expo|Employers › Eyebrow', 'Employers'), T('Illinois Design Expo|Employers › Heading', 'Meet Illinois <i>designers</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Employers › Text', 'Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20–35 employers. Pricing and registration [TBA].') + '</p>' +
        rows(TD('Illinois Design Expo|Employers › Details', [['Recruit', 'Meet Industrial Design and Graphic Design students in one place.'], ['Review', 'Join the portfolio reviews and see work first-hand.'], ['Connect', 'Stay for the evening reception with students and alumni.']], ['Topic', 'Detail'])) +
        '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px"><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Employers › Button 1', 'Request a table') + ' ' + ARR + '</button><a class="btn" href="#partners/levels">' + T('Illinois Design Expo|Employers › Button 2', 'Partnership levels') + ' ' + ARR + '</a></div>');
  });
  SECTION('expo.posted', 'Stay posted', function () {
    var facts = TD('Illinois Design Expo|At a glance', [['When', 'Spring 2027', 'Date [TBA]'], ['Where', 'Chicago', 'Venue [TBA]'], ['Employers', '20–35', 'Studios, brands and companies'], ['Students', 'ID + GD', 'Industrial Design and Graphic Design']], ['Label', 'Big text', 'Detail']);
    var factHtml = '<div class="xfacts">' + facts.map(function (x) { return '<div><span class="eyebrow">' + x[0] + '</span><b>' + x[1] + '</b><span>' + x[2] + '</span></div>'; }).join('') + '</div>';
    var day = TD('Illinois Design Expo|How it runs › Parts of the day', [['By day', 'Employer fair', 'Employers host tables to meet and recruit students for internships and full-time roles.'], ['Through the day', 'Portfolio reviews', 'Visiting designers review student portfolios and give feedback on the spot.'], ['By evening', 'Reception', 'A relaxed evening of conversation between students, alumni and employers.']], ['When', 'Part', 'Detail']);
    var dayHtml = '<ol class="xday">' + day.map(function (d, i) { return '<li style="--i:' + i + '"><span class="xn">' + String(i + 1).padStart(2, '0') + '</span><div><span class="eyebrow">' + d[0] + T('Illinois Design Expo|How it runs › Times note', ' · Times [TBA]') + '</span><b>' + d[1] + '</b><p>' + d[2] + '</p></div></li>'; }).join('') + '</ol>';
    return split(T('Illinois Design Expo|Stay posted › Eyebrow', 'Stay posted'), T('Illinois Design Expo|Stay posted › Heading', 'Save the <i>season</i>'), '<p class="lead-p">' + T('Illinois Design Expo|Stay posted › Text', 'The date and venue will be announced here first. Questions in the meantime? Industry Relations replies within three business days.') + '</p><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Career fair">' + T('Illinois Design Expo|Stay posted › Button', 'Ask about the Expo') + ' ' + ARR + '</button>');
  });

  SECTION('employers.head', 'Page heading', function () {
    var progs = OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return pageHead('Partners', T('Employers|Page label', 'For employers'), 'Employers', T('Employers|Intro', 'Recruit Illinois designers, bring a real brief to a studio course, and meet students at our fairs.'));
  });
  SECTION('employers.hire', 'Ways to hire', function () {
    var progs = OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return split(T('Employers|Ways to hire › Eyebrow', 'Recruit'), T('Employers|Ways to hire › Heading', 'Ways to <i>hire</i>'), waysGrid(TD('Employers|Ways to hire › Tiles', [
        { k: 'Any time', t: 'Share a role', d: 'Send a job or internship and we’ll get it in front of Graphic Design and Industrial Design students.', go: 'Share a role', action: 'Recruiting' },
        { k: 'Feb 10, 2027 · Campus', t: 'Spring career fair', d: 'Table at the FAA Spring Career & Internship Fair. Nonprofit and public-sector rates available.', go: 'Fair details', href: '#events' },
        { k: 'Spring 2027 · Chicago', t: 'Illinois Design Expo', d: 'An employer fair by day and a reception by evening, for 20–35 employers. Date [TBA].', go: 'About the Expo', href: '#expo', tone: 'hot' },
        { k: 'Proposals due Apr 1 / Nov 1', t: 'Sponsor a studio', d: 'Bring a real brief to a semester-long studio and work alongside students start to finish.', go: 'How studios work', href: '#partners/studios', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('employers.meet', 'Who you’ll meet', function () {
    var progs = OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return split(T('Employers|Who you’ll meet › Eyebrow', 'Programs'), T('Employers|Who you’ll meet › Heading', 'Who you’ll <i>meet</i>'), '<div class="prog-grid">' + progs + '</div><p class="muted small" style="margin:16px 0 0">' + T('Employers|Who you’ll meet › Note', 'Typical roles graduates move into. See <a href="#pathways">Pathways</a> for more.') + '</p>');
  });
  SECTION('employers.partners', 'Partner logos', function () {
    var progs = OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return (EMPLOYERS.length ? split('Partners', T('Employers|Partners › Heading', 'Who we <i>work with</i>'), partnerCards(EMPLOYERS, 'employer')) : '');
  });
  SECTION('employers.further', 'Go further', function () {
    var progs = OUTCOMES.map(function (o) { return '<div class="prog-mini"><span class="eyebrow">' + esc(o[1]) + '</span><b>' + esc(o[0]) + '</b><span class="muted">' + o[2].map(esc).join(' · ') + '</span></div>'; }).join('');
    return split(T('Employers|Go further › Eyebrow', 'Partnership'), T('Employers|Go further › Heading', 'Go <i>further</i>'), '<p class="lead-p">' + T('Employers|Go further › Text', 'Recruit every year, reserve fair tables first, and support the programs with an annual partnership.') + '</p><div style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn" href="#partners/levels">' + T('Employers|Go further › Button 1', 'Partnership levels') + ' ' + ARR + '</a><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Recruiting">' + T('Employers|Go further › Button 2', 'Talk to Industry Relations') + ' ' + ARR + '</button></div>');
  });

  SECTION('community.head', 'Page heading', function () {
    var ex = PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || PROJECTS[0];
    return pageHead('Partners', T('Community|Page label', 'For community partners'), 'Community', T('Community|Intro', 'Nonprofits and public organizations in Champaign-Urbana and across Champaign County, working with students on real community needs.'));
  });
  SECTION('community.why', 'Good for both sides', function () {
    var ex = PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || PROJECTS[0];
    return split(T('Community|Good for both sides › Eyebrow', 'Why'), T('Community|Good for both sides › Heading', 'Good for <i>both sides</i>'), '<div class="two-col"><div><span class="eyebrow">' + T('Community|Good for both sides › For your organization, heading', 'For your organization') + '</span>' + rows(TD('Community|Good for both sides › For your organization', [['Fresh thinking', 'Design students take on a real need: a campaign, a wayfinding system, a service, a product.'], ['Local talent', 'Get to know designers who study and live in the community.']], ['Topic', 'Detail'])) + '</div><div><span class="eyebrow">' + T('Community|Good for both sides › For students, heading', 'For students') + '</span>' + rows(TD('Community|Good for both sides › For students', [['Real clients', 'Work with people who will use what they make.'], ['Community impact', 'See design change something close to home.']], ['Topic', 'Detail'])) + '</div></div>');
  });
  SECTION('community.ways', 'Work together', function () {
    var ex = PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || PROJECTS[0];
    return split(T('Community|Work together › Eyebrow', 'Ways in'), T('Community|Work together › Heading', 'Work <i>together</i>'), waysGrid(TD('Community|Work together › Tiles', [
        { k: 'Studio course', t: 'Bring a project', d: 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due November 1.', go: 'How studios work', href: '#partners/studios', tone: 'hot' },
        { k: 'Internships', t: 'Host an intern', d: 'Students can earn course credit for internships with nonprofits and public organizations.', go: 'Internships for credit', href: '#credit' },
        { k: 'Feb 10, 2027', t: 'Meet students', d: 'Table at the spring career fair. Nonprofit and public-sector rates available.', go: 'Fair details', href: '#events' },
        { k: 'Any time', t: 'Start a conversation', d: 'Not sure what fits yet? Tell us about your organization and what you need.', go: 'Get in touch', action: 'Other', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('community.partners', 'Partner logos', function () {
    var ex = PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || PROJECTS[0];
    return (COMMUNITY.length ? split('Partners', T('Community|Partners › Heading', 'Who we <i>work with</i>'), partnerCards(COMMUNITY, 'community')) : '');
  });
  SECTION('community.example', 'Recent work', function () {
    var ex = PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || PROJECTS[0];
    return split(T('Community|Recent work › Eyebrow', 'Example'), T('Community|Recent work › Heading', 'Recent <i>work</i>'), '<figure class="proj feature" style="margin:0">' + art(ex[2]) + '<figcaption><b class="serif">' + esc(ex[0]) + '</b><span class="muted">' + esc(ex[1]) + '</span></figcaption></figure>');
  });

  SECTION('alumni.head', 'Page heading', function () {
    var alumEv = EVENTS.filter(function (e) { return /alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'; });
    return pageHead('Partners', T('Alumni|Page label', 'For alumni'), 'Alumni', T('Alumni|Intro', 'Stay connected to the School of Art & Design, and help the next class of designers find their way in.'));
  });
  SECTION('alumni.help', 'Ways to help', function () {
    var alumEv = EVENTS.filter(function (e) { return /alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'; });
    return split(T('Alumni|Ways to help › Eyebrow', 'Give back'), T('Alumni|Ways to help › Heading', 'Ways to <i>help</i>'), waysGrid(TD('Alumni|Ways to help › Tiles', [
        { k: 'Mentoring', t: 'Mentor a student', d: 'Answer questions, look at work, and share how you got where you are.', go: 'Offer to mentor', action: 'Mentoring (alumni)', tone: 'hot' },
        { k: 'Review nights', t: 'Review portfolios', d: 'Join a review night and give students feedback before the career fair.', go: 'Portfolio reviews', href: '#reviews' },
        { k: 'Talks & panels', t: 'Speak to students', d: 'Talk about your work on a panel or as a guest speaker, in person or online.', go: 'Guest speakers', href: '#speakers' },
        { k: 'Hiring', t: 'Hire Illinois designers', d: 'Share roles with current students and recent graduates.', go: 'For employers', href: '#employers', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('alumni.now', 'Where they are now', function () {
    var alumEv = EVENTS.filter(function (e) { return /alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'; });
    return (ALUMNI.length ? split('Alumni', T('Alumni|Where they are now › Heading', 'Where they <i>are now</i>'), alumniCards(ALUMNI)) : '');
  });
  SECTION('alumni.events', 'Come back (events)', function () {
    var alumEv = EVENTS.filter(function (e) { return /alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'; });
    return split(T('Alumni|Come back › Eyebrow', 'Alumni events'), T('Alumni|Come back › Heading', 'Come <i>back</i>'), '<div class="ev-list">' + evRows(alumEv) + '</div>');
  });
  SECTION('alumni.touch', 'Stay in touch', function () {
    var alumEv = EVENTS.filter(function (e) { return /alumni/i.test(e.t + ' ' + e.desc) || e.kind === 'review'; });
    return split(T('Alumni|Stay in touch › Eyebrow', 'Stay in touch'), T('Alumni|Stay in touch › Heading', 'Tell us where <i>you are</i>'), '<p class="lead-p">' + T('Alumni|Stay in touch › Text', 'Changed jobs, started a studio, moved cities? We’d love to know, and it helps students see where an Illinois design degree can lead. Alumni newsletter and LinkedIn group: [TBA].') + '</p><div style="display:flex;flex-wrap:wrap;gap:10px"><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="Mentoring (alumni)">' + T('Alumni|Stay in touch › Button 1', 'Send an update') + ' ' + ARR + '</button><a class="btn" href="#pathways">' + T('Alumni|Stay in touch › Button 2', 'See Pathways') + ' ' + ARR + '</a></div>');
  });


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
        ['Better', [['x', 'Designed and manufactured a modular desk caddy for dorm rooms'], ['', ', '], ['y', 'selling 38 of 40 units at a studio sale day'], ['', '.']], 'Adds the result, so the reader knows it mattered.'],
        ['Best', [['x', 'Designed and manufactured a modular desk caddy for dorm rooms'], ['', ', '], ['y', 'selling 38 of 40 units at a studio sale day'], ['', ', '], ['z', 'by surveying 30 students, prototyping 3 versions and thermoforming trays for CNC-milled birch bases'], ['', '.']], 'Adds how you did it, so the reader sees your process and skills.']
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
        ['Best', [['x', 'Designed the identity and packaging for a local bakery'], ['', ', '], ['y', 'helping lift weekend sales of packaged loaves 25%'], ['', ', '], ['z', 'by surveying 60 shoppers, testing 3 label systems and building print-ready dielines the staff use in-house'], ['', '.']], 'Adds how you did it, so the reader sees your process and skills.']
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
  function kettleG(body, acc, base, hand) {
    return '<rect x="96" y="166" width="108" height="14" rx="5" fill="' + base + '" stroke="#13294B" stroke-opacity=".15"/><path d="M120 84L94 74l20 30z" fill="' + body + '" stroke="#13294B" stroke-opacity=".15"/><path d="M112 166L120 74Q150 62 180 74L188 166Z" fill="' + body + '" stroke="#13294B" stroke-opacity=".15"/><path d="M122 74Q150 54 178 74z" fill="' + acc + '"/><rect x="143" y="52" width="14" height="9" rx="3" fill="' + acc + '"/><path d="M186 88h14q14 0 14 14v40q0 14-14 14h-10" fill="none" stroke="' + (hand || acc) + '" stroke-width="10" stroke-linecap="round"/><rect x="132" y="102" width="6" height="46" rx="3" fill="#fff" fill-opacity=".35"/>';
  }
  function pgArt(kind, n) {
    return pgArt0(kind, n).replace(/<rect ([^>]*?)\/>/g, function (m, a) {
      if (!/(^|\s)width="300"/.test(a) || /(^|\s)x="(?!0")/.test(a)) return m;
      var y = +((a.match(/(^|\s)y="([\d.]+)"/) || [])[2] || 0), h = +((a.match(/(^|\s)height="([\d.]+)"/) || [])[2] || 0);
      var y2 = y === 0 ? -400 : y, h2 = (y === 0 ? 400 : 0) + h + (y + h >= 200 ? 400 : 0);
      return '<rect ' + a.replace(/(^|\s)x="0"/, '$1').replace(/(^|\s)width="300"/, '$1x="-600" width="1500"').replace(/(^|\s)y="[\d.]+"/, '').replace(/(^|\s)height="[\d.]+"/, '$1y="' + y2 + '" height="' + h2 + '"') + '/>';
    });
  }
  function pgFit(root) {
    if (!root) return;
    Array.prototype.forEach.call(root.querySelectorAll('svg.pd-art:not(.pd-sketch)'), function (s) {
      var w = s.clientWidth, h = s.clientHeight; if (!w || !h) return;
      var r = w / h, crop = 1 - Math.min(r, 1.5) / Math.max(r, 1.5), lab = /^(ortho|mfg|posmap|lockup|type|before):/.test(s.getAttribute('data-art') || '') && s.querySelector('text');
      // a portrait stands on the bottom edge, so a head and shoulders never float
      s.setAttribute('preserveAspectRatio', (/^portrait:/.test(s.getAttribute('data-art') || '') ? 'xMidYMax ' : 'xMidYMid ') + (crop > 0.25 || lab ? 'meet' : 'slice'));
    });
  }
  function pgArt0(kind, n) {
    var C = { navy: '#13294B', or: '#FF5F05', tint: '#FFE3D2', mist: '#D5DBE5', paper: '#F8F6F2', oi: '#C84500' };
    var sk = /^(sketch|sketch2|refined|psketch|msketch|rough|cw|kcw)$/.test(kind) || (kind === 'wire' && n !== undefined && n >= 100);
    var o = '<svg class="pd-art' + (sk ? ' pd-sketch' : '') + '" data-art="' + String(kind).replace(/[^a-z0-9]/g, '') + ':' + (n == null ? '' : n) + '" viewBox="0 0 300 200" preserveAspectRatio="xMidYMid ' + (sk ? 'meet' : 'slice') + '" aria-hidden="true">', c = '</svg>', s = '', k;
    var bg = function (f) { return '<rect width="300" height="200" fill="' + f + '"/>'; };
    var spat = function (t, sc, hc) { return '<g transform="' + String(t).replace(/rotate\([^)]*\)/g, '') + '"><rect x="58" y="146" width="184" height="14" rx="3" fill="' + C.tint + '"/><rect x="84" y="46" width="7" height="44" rx="3" fill="' + (sc || C.or) + '"/><rect x="97" y="54" width="7" height="36" rx="3" fill="' + C.mist + '"/><rect x="110" y="40" width="5" height="50" rx="2" fill="' + (sc || C.or) + '"/><rect x="184" y="30" width="34" height="62" rx="6" fill="' + C.navy + '" stroke="' + (sc || C.or) + '" stroke-width="3"/><rect x="66" y="84" width="168" height="64" rx="12" fill="' + (hc || C.navy) + '"/><rect x="128" y="70" width="38" height="30" rx="8" fill="' + (sc || C.or) + '"/><path d="M122 96v44M176 96v44" stroke="#fff" stroke-opacity=".25" stroke-width="2"/></g>'; };
    switch (kind) {
      // ---- CMF: an electric kettle ----
      case 'kcw':
        var KC = [['#E9E4DC', C.or, C.navy], [C.navy, C.or, C.navy], [C.or, C.navy, C.navy], [C.mist, C.navy, C.mist], [C.tint, C.oi, C.tint], ['#E9E4DC', C.navy, '#E9E4DC'], [C.navy, C.mist, C.navy], [C.oi, C.tint, C.oi]][(n || 0) % 8];
        return o + '<ellipse cx="150" cy="182" rx="64" ry="5" fill="' + C.navy + '" fill-opacity=".12"/>' + kettleG(KC[0], KC[1], KC[2]) + c;
      case 'kdark':
        return o + bg('#0e1728') + '<circle cx="160" cy="90" r="120" fill="#1e3a68" fill-opacity=".55"/><ellipse cx="150" cy="182" rx="80" ry="7" fill="#000" fill-opacity=".35"/>' + kettleG('#E9E4DC', C.or, '#E9E4DC') + c;
      case 'kcontext':
        return o + bg(C.tint) + '<rect y="150" width="300" height="50" fill="' + C.navy + '"/>' + [0, 1, 2, 3, 4, 5].map(function (i) { return '<path d="M' + i * 50 + ' 0v150" stroke="#f3cdb5" stroke-width="2"/>'; }).join('') + '<g transform="translate(-40 -24)">' + kettleG('#E9E4DC', C.or, '#E9E4DC') + '</g><g transform="translate(140 34) scale(.7)">' + kettleG(C.navy, C.or, C.navy) + '</g><rect x="232" y="112" width="34" height="38" rx="4" fill="' + C.paper + '"/>' + c;
      case 'teardown':
        s = bg(C.paper);
        [[30, 30, 70, 54, 14, C.mist], [118, 26, 50, 30, 15, C.or], [190, 30, 80, 20, 10, C.navy], [36, 110, 60, 60, 30, C.mist], [118, 96, 60, 26, 8, C.navy], [118, 132, 60, 14, 7, '#E9E4DC'], [196, 76, 70, 70, 35, C.tint], [210, 160, 40, 10, 5, C.oi]].forEach(function (r) { s += '<rect x="' + r[0] + '" y="' + r[1] + '" width="' + r[2] + '" height="' + r[3] + '" rx="' + r[4] + '" fill="' + r[5] + '"/>'; });
        for (k = 0; k < 6; k++) s += '<circle cx="' + (130 + k * 10) + '" cy="168" r="3" fill="' + C.navy + '"/>';
        return o + s + c;
      case 'swatch':
        s = bg(C.paper);
        [C.navy, C.or, C.tint, C.mist, '#E9E4DC', C.oi].forEach(function (f, i) { s += '<rect x="' + (24 + (i % 3) * 88) + '" y="' + (24 + Math.floor(i / 3) * 80) + '" width="76" height="68" rx="6" fill="' + f + '"/>'; });
        return o + s + c;
      // ---- Marketing: a refill campaign ----
      case 'campaign':
        return o + bg(C.navy) + '<path d="M150 22c26 36 44 60 44 84a44 44 0 0 1-88 0c0-24 18-48 44-84z" fill="' + C.or + '"/><circle cx="150" cy="104" r="16" fill="' + C.navy + '"/><rect x="40" y="150" width="140" height="14" fill="' + C.paper + '"/><rect x="40" y="170" width="90" height="8" fill="' + C.mist + '"/><circle cx="246" cy="164" r="16" fill="none" stroke="' + C.paper + '" stroke-width="3"/>' + c;
      case 'bottles':
        s = bg(C.mist) + '<rect x="196" y="40" width="70" height="140" rx="8" fill="' + C.paper + '" stroke="' + C.navy + '" stroke-width="3"/><path d="M216 70h30v20h-30z" fill="' + C.navy + '"/>';
        for (k = 0; k < 7; k++) { var bx = 24 + k * 24, by = 120 + (k % 2) * 10; s += '<path d="M' + (bx + 4) + ' ' + by + 'h12v-8h-4v-6h-4v6h-4z" fill="#fff" fill-opacity=".8"/><rect x="' + bx + '" y="' + by + '" width="20" height="56" rx="6" fill="#fff" fill-opacity=".8" stroke="' + C.navy + '" stroke-opacity=".3"/>'; }
        return o + s + c;
      case 'ooh':
        return o + bg('#e9e4dc') + '<rect y="164" width="300" height="36" fill="#d8d1c6"/>' + [0, 1, 2].map(function (i) { var x = 30 + i * 62; return '<rect x="' + x + '" y="34" width="52" height="78" fill="' + [C.navy, C.or, C.navy][i] + '"/><path d="M' + (x + 26) + ' 44c8 11 13 18 13 25a13 13 0 0 1-26 0c0-7 5-14 13-25z" fill="' + [C.or, C.navy, C.tint][i] + '"/><rect x="' + (x + 8) + '" y="92" width="36" height="5" fill="' + C.paper + '"/>'; }).join('') + '<circle cx="246" cy="74" r="11" fill="' + C.navy + '" fill-opacity=".85"/><path d="M233 92h26l4 52h-8l-3 46h-12l-3-46h-8z" fill="' + C.navy + '" fill-opacity=".85"/>' + c;
      case 'video':
        return o + bg('#0e1728') + '<rect x="20" y="24" width="260" height="146" fill="' + C.navy + '"/><path d="M150 52c18 25 30 42 30 58a30 30 0 0 1-60 0c0-16 12-33 30-58z" fill="' + C.or + '"/><circle cx="150" cy="100" r="22" fill="#fff" fill-opacity=".9"/><path d="M144 90l16 10-16 10z" fill="' + C.navy + '"/><rect x="90" y="150" width="120" height="8" fill="' + C.paper + '"/><rect x="20" y="180" width="260" height="4" fill="' + C.mist + '" fill-opacity=".3"/><rect x="20" y="180" width="96" height="4" fill="' + C.or + '"/>' + c;
      case 'email':
        return o + bg(C.mist) + '<rect x="60" y="14" width="180" height="186" fill="#fff"/><rect x="60" y="14" width="180" height="70" fill="' + C.navy + '"/><path d="M150 26c11 15 18 25 18 34a18 18 0 0 1-36 0c0-9 7-19 18-34z" fill="' + C.or + '"/><rect x="80" y="96" width="120" height="10" fill="' + C.navy + '"/>' + [0, 1, 2].map(function (i) { return '<rect x="80" y="' + (114 + i * 10) + '" width="' + (140 - i * 20) + '" height="5" fill="' + C.navy + '" fill-opacity=".3"/>'; }).join('') + '<rect x="80" y="152" width="70" height="18" rx="9" fill="' + C.or + '"/>' + c;
      // ---- UI/UX: a dining hall app ----
      case 'flow':
        s = bg(C.paper);
        var nodes = [[40, 100, 'r'], [110, 60, 'r'], [110, 140, 'd'], [190, 60, 'r'], [190, 140, 'r'], [262, 100, 'r']];
        s += '<g stroke="' + C.navy + '" stroke-width="2" fill="none"><path d="M58 100l34-34M58 100l34 34M128 60h44M128 140h44M208 60l36 34M208 140l36-34"/></g>';
        nodes.forEach(function (p, i) { s += p[2] === 'd' ? '<path d="M' + p[0] + ' ' + (p[1] - 16) + 'l16 16-16 16-16-16z" fill="' + C.or + '"/>' : '<rect x="' + (p[0] - 18) + '" y="' + (p[1] - 12) + '" width="36" height="24" rx="5" fill="' + (i === 0 || i === 5 ? C.navy : '#fff') + '" stroke="' + C.navy + '" stroke-width="2"/>'; });
        return o + s + c;
      case 'wire':
        var wv = n || 0;
        s = '<rect x="110" y="10" width="80" height="170" rx="12" fill="' + (sk ? 'none' : '#fff') + '" stroke="' + C.navy + '" stroke-width="2.4" stroke-opacity=".8"/><rect x="118" y="26" width="64" height="' + (22 + wv % 3 * 6) + '" fill="' + C.navy + '" fill-opacity=".15"/>';
        for (k = 0; k < 4 - wv % 2; k++) s += '<rect x="118" y="' + (64 + wv % 3 * 6 + k * 24) + '" width="64" height="18" rx="3" fill="none" stroke="' + C.navy + '" stroke-opacity=".5" stroke-width="1.6"/><rect x="122" y="' + (69 + wv % 3 * 6 + k * 24) + '" width="' + (26 + (k * 7 + wv * 5) % 22) + '" height="4" fill="' + C.navy + '" fill-opacity=".4"/>';
        return o + (sk ? '' : bg(C.mist)) + s + (wv % 4 === 1 ? '<circle cx="150" cy="95" r="88" fill="none" stroke="' + C.or + '" stroke-width="5"/>' : '') + c;
      case 'screen':
        var sv = n || 0;
        s = bg(sv % 2 ? C.tint : C.mist) + '<rect x="100" y="8" width="100" height="200" rx="16" fill="' + C.navy + '"/><rect x="106" y="20" width="88" height="180" rx="8" fill="#fff"/><rect x="114" y="28" width="56" height="9" fill="' + C.navy + '"/>';
        if (sv % 4 === 2) { s += [0, 1, 2, 3].map(function (i) { return '<rect x="114" y="' + (46 + i * 14) + '" width="' + (30 + i * 6) + '" height="10" rx="5" fill="' + (i === 1 ? C.or : C.mist) + '"/>'; }).join('') + '<rect x="114" y="110" width="72" height="40" rx="6" fill="' + C.tint + '"/>'; }
        else if (sv % 4 === 3) { s += '<rect x="114" y="44" width="72" height="54" rx="6" fill="' + C.or + '"/><circle cx="150" cy="71" r="14" fill="' + C.tint + '"/>' + [0, 1, 2].map(function (i) { return '<rect x="114" y="' + (106 + i * 10) + '" width="' + (70 - i * 14) + '" height="5" fill="' + C.navy + '" fill-opacity=".4"/>'; }).join(''); }
        else { s += [0, 1, 2, 3].map(function (i) { return '<rect x="114" y="' + (46 + i * 34) + '" width="72" height="28" rx="6" fill="' + (i === 0 ? C.navy : C.paper) + '" stroke="' + C.mist + '"/><rect x="120" y="' + (52 + i * 34) + '" width="34" height="5" fill="' + (i === 0 ? '#fff' : C.navy) + '"/><rect x="164" y="' + (52 + i * 34) + '" width="16" height="10" rx="5" fill="' + C.or + '"/>'; }).join(''); }
        return o + s + c;
      case 'uikit':
        return o + bg(C.paper) + '<rect x="22" y="24" width="90" height="26" rx="13" fill="' + C.or + '"/><rect x="22" y="60" width="90" height="26" rx="13" fill="none" stroke="' + C.navy + '" stroke-width="2.4"/><rect x="22" y="96" width="90" height="26" rx="13" fill="' + C.mist + '"/><rect x="130" y="24" width="148" height="70" rx="10" fill="#fff" stroke="' + C.mist + '" stroke-width="2"/><rect x="142" y="36" width="60" height="8" fill="' + C.navy + '"/><rect x="142" y="52" width="90" height="5" fill="' + C.navy + '" fill-opacity=".35"/><rect x="232" y="66" width="34" height="16" rx="8" fill="' + C.or + '"/><rect x="130" y="106" width="44" height="24" rx="12" fill="' + C.navy + '"/><circle cx="162" cy="118" r="8" fill="#fff"/><rect x="186" y="106" width="92" height="24" rx="5" fill="#fff" stroke="' + C.navy + '" stroke-width="2"/>' + [C.navy, C.or, C.tint, C.mist, '#fff'].map(function (f, i) { return '<circle cx="' + (34 + i * 30) + '" cy="164" r="11" fill="' + f + '" stroke="' + C.navy + '" stroke-opacity=".2"/>'; }).join('') + c;
      // ---- Industrial Design: Dash, a modular desk caddy (designed, manufactured and sold by a studio) ----
      case 'context':
        return o + bg(C.tint) + '<rect x="0" y="132" width="300" height="68" fill="' + C.navy + '"/><rect x="24" y="64" width="96" height="62" rx="4" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="3"/><path d="M14 132l14-6h88l14 6z" fill="' + C.mist + '"/><circle cx="262" cy="118" r="12" fill="' + C.paper + '"/><rect x="254" y="104" width="16" height="16" fill="' + C.paper + '"/>' + spat('translate(122 52) scale(.5)') + c;
      case 'clutter':
        s = bg(C.tint) + '<rect x="0" y="120" width="300" height="80" fill="' + C.navy + '"/><rect x="30" y="58" width="92" height="58" rx="4" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="3"/><path d="M20 120l14-6h86l14 6z" fill="' + C.mist + '"/>';
        [[150, 138, -30, C.or], [176, 150, 20, C.tint], [196, 136, 70, C.mist], [230, 160, -10, C.or]].forEach(function (p) { s += '<rect x="' + p[0] + '" y="' + p[1] + '" width="40" height="5" rx="2" fill="' + p[3] + '" transform="rotate(' + p[2] + ' ' + (p[0] + 20) + ' ' + p[1] + ')"/>'; });
        return o + s + '<circle cx="258" cy="134" r="7" fill="none" stroke="' + C.paper + '" stroke-width="3"/><path d="M140 176c30-20 60 10 90-6s40-10 60 4" fill="none" stroke="' + C.paper + '" stroke-width="2.5"/><rect x="212" y="170" width="22" height="34" rx="4" fill="' + C.paper + '" transform="rotate(-18 223 186)"/><rect x="256" y="90" width="20" height="30" rx="3" fill="' + C.paper + '"/>' + c;
      case 'hand':
        return o + bg(C.mist) + spat('translate(10 36) scale(.9)') + '<path d="M153 62v-26M146 44l7-8 7 8" stroke="' + C.navy + '" stroke-width="2" fill="none" stroke-dasharray="3 3"/><rect x="138" y="2" width="34" height="27" rx="7" fill="' + C.or + '"/><circle cx="132" cy="14" r="8" fill="' + C.tint + '" stroke="' + C.navy + '" stroke-width="2"/><circle cx="178" cy="12" r="8" fill="' + C.tint + '" stroke="' + C.navy + '" stroke-width="2"/>' + c;
      case 'bench':
        s = bg(C.paper) + '<path d="M20 168h260" stroke="' + C.navy + '" stroke-opacity=".3"/>';
        [[28, 40, 70], [80, 60, 44], [150, 30, 96], [190, 70, 34], [236, 44, 60]].forEach(function (r, i) { s += '<rect x="' + r[0] + '" y="' + (168 - r[2]) + '" width="' + r[1] + '" height="' + r[2] + '" rx="' + (i % 2 ? 4 : 10) + '" fill="' + (i === 2 ? 'none' : C.navy) + '" fill-opacity=".7" stroke="' + (i === 2 ? C.or : 'none') + '" stroke-width="3"/>'; });
        return o + s + c;
      case 'rough':
        var v = n || 0, w2 = 110 + (v * 17) % 50, h2 = 34 + (v * 11) % 26, x0 = 150 - w2 / 2, pens = 2 + v % 3;
        s = '<g fill="none" stroke="' + C.navy + '" stroke-width="4" stroke-linecap="round" stroke-opacity=".7"><path d="M' + x0 + ' ' + (150 - h2) + 'q' + w2 / 2 + ' -' + (3 + v % 4) + ' ' + w2 + ' 0v' + h2 + 'h-' + w2 + 'z"/>';
        for (var pi = 0; pi < pens; pi++) s += '<path d="M' + (x0 + 14 + pi * 12) + ' ' + (150 - h2) + 'v-' + (30 + (pi * 9 + v * 5) % 24) + '"/>';
        s += (v % 2 ? '<path d="M' + (x0 + w2 - 40) + ' ' + (150 - h2) + 'v-' + (40 + v % 3 * 8) + 'h24v' + (40 + v % 3 * 8) + '"/>' : '<path d="M' + (x0 + w2 / 2) + ' ' + (150 - h2) + 'v' + h2 + '"/>') + '<path d="M' + (x0 - 8) + ' 156h' + (w2 + 16) + '" stroke-opacity=".4"/></g>';
        return o + s + (v % 4 === 1 ? '<circle cx="150" cy="110" r="86" fill="none" stroke="' + C.or + '" stroke-width="5"/>' : '') + c;
      case 'sketch2':
        var m2 = n || 0;
        return o + '<g transform="rotate(' + (-4 + m2 * 3) + ' 150 100)"><rect x="70" y="86" width="160" height="58" rx="10" fill="' + C.or + '" fill-opacity=".22"/><g fill="none" stroke="' + C.navy + '" stroke-width="2.4" stroke-opacity=".8"><rect x="66" y="84" width="168" height="62" rx="12"/><path d="M58 152h184M84 84v-38M96 84v-30M108 84v-44"/>' + (m2 % 2 ? '<rect x="184" y="34" width="34" height="56" rx="6"/>' : '<path d="M176 84v-24h44v24"/>') + '<path d="M128 84v-14h38v14"/></g></g>' + c;
      case 'refined':
        return o + '<path d="M10 160h280M150 8v184" stroke="' + C.navy + '" stroke-opacity=".12" stroke-dasharray="2 4"/><rect x="66" y="84" width="168" height="64" rx="12" fill="' + C.navy + '" fill-opacity=".1"/><rect x="128" y="70" width="38" height="30" rx="8" fill="' + C.or + '" fill-opacity=".55"/><g fill="none" stroke="' + C.navy + '" stroke-width="2.6"><rect x="58" y="146" width="184" height="14" rx="3"/><rect x="66" y="84" width="168" height="64" rx="12"/><rect x="128" y="70" width="38" height="30" rx="8"/><rect x="184" y="30" width="34" height="62" rx="6"/><path d="M84 84V46M97 84V54M110 84V40"/></g><path d="M196 20l20-14h34" stroke="' + C.or + '" stroke-width="1.6" fill="none"/><circle cx="196" cy="20" r="4" fill="' + C.or + '"/>' + c;
      case 'ortho':
        s = bg('#ffffff') + '<g fill="none" stroke="' + C.navy + '" stroke-width="1.4"><rect x="20" y="60" width="120" height="44" rx="8"/><rect x="16" y="104" width="128" height="10" rx="2"/><path d="M34 60V34M44 60V40M54 60V30"/><rect x="104" y="22" width="24" height="40" rx="4"/><rect x="170" y="40" width="110" height="64" rx="8"/><path d="M200 40v64M244 40v64"/><circle cx="222" cy="72" r="12"/><rect x="170" y="130" width="110" height="10" rx="2"/><rect x="176" y="118" width="98" height="12" rx="4"/></g>';
        s += '<g stroke="' + C.or + '" stroke-width=".9" fill="' + C.or + '" font-family="Inter Tight, sans-serif" font-size="7"><path d="M16 128h128M16 124v8M144 124v8"/><text x="66" y="140" stroke="none">320</text><path d="M152 22v92M148 22h8M148 114h8"/><text x="156" y="72" stroke="none">140</text><path d="M170 30h110"/><text x="214" y="27" stroke="none">180</text></g>';
        return o + s + '<rect x="196" y="160" width="92" height="30" fill="none" stroke="' + C.navy + '" stroke-width="1"/><text x="200" y="171" font-family="Inter Tight, sans-serif" font-size="6" fill="' + C.navy + '">DASH · SCALE 1:4</text>' + c;
      case 'mfg':
        return o + bg(C.paper) + '<rect x="58" y="152" width="184" height="14" rx="3" fill="' + C.tint + '" stroke="' + C.oi + '" stroke-width="1.5"/><rect x="66" y="92" width="168" height="40" rx="12" fill="none" stroke="' + C.navy + '" stroke-width="3"/><rect x="100" y="24" width="38" height="30" rx="8" fill="' + C.or + '"/><rect x="160" y="24" width="38" height="30" rx="8" fill="' + C.or + '" fill-opacity=".6"/><path d="M150 136v12M144 142l6 6 6-6M150 60v24M144 78l6 6 6-6" stroke="' + C.navy + '" stroke-width="1.6" fill="none" stroke-dasharray="3 3"/><g font-family="Inter Tight, sans-serif" font-size="8" fill="' + C.navy + '"><text x="246" y="162">Birch base</text><text x="240" y="114">PETG tray</text><text x="204" y="42">Cups</text></g>' + c;
      case 'cad': case 'cad2':
        s = bg(C.navy);
        for (k = 1; k < 10; k++) s += '<path d="M' + k * 30 + ' 0v200M0 ' + k * 20 + 'h300" stroke="' + C.mist + '" stroke-opacity=".14"/>';
        if (kind === 'cad2') return o + s + '<path d="M40 70h220v12H52v50h196V82h12v62H40z" fill="' + C.or + '" fill-opacity=".35" stroke="' + C.or + '" stroke-width="2"/><path d="M40 160h220M40 156v8M260 156v8" stroke="' + C.mist + '" stroke-width="1.4"/>' + c;
        return o + s + '<g fill="none" stroke="' + C.or + '" stroke-width="2.4"><path d="M60 80l40-24h160l-40 24z"/><path d="M60 80v60h160V80M220 140l40-24V56"/><path d="M110 80l40-24M170 80l40-24" stroke-opacity=".6"/></g>' + c;
      case 'posmap':
        s = bg(C.paper) + '<path d="M150 18v164M30 100h240" stroke="' + C.navy + '" stroke-width="1.6"/><g font-family="Inter Tight, sans-serif" font-size="9" fill="' + C.navy + '" fill-opacity=".7"><text x="154" y="28">Flexible</text><text x="154" y="178">Fixed</text><text x="34" y="94">$</text><text x="250" y="94">$$$</text></g>';
        [[70, 140], [96, 128], [120, 150], [196, 62], [226, 52], [214, 130], [84, 70]].forEach(function (p) { s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="7" fill="' + C.navy + '" fill-opacity=".45"/>'; });
        return o + s + '<circle cx="128" cy="46" r="12" fill="' + C.or + '"/><circle cx="128" cy="46" r="20" fill="none" stroke="' + C.or + '" stroke-width="2"/>' + c;
      // ---- Graphic Design: Hearth & Grain, identity and packaging for a bakery ----
      case 'mark':
        return o + bg('#ffffff') + '<g fill="none" stroke="' + C.or + '" stroke-width=".7" stroke-opacity=".7"><path d="M150 10v180M70 150h160M70 100h160"/><circle cx="150" cy="100" r="50"/><circle cx="150" cy="100" r="72"/><path d="M100 10v180M200 10v180"/></g><path d="M100 150v-50a50 50 0 0 1 100 0v50z" fill="' + C.or + '"/><path d="M118 150v-48a32 32 0 0 1 64 0v48" fill="none" stroke="' + C.navy + '" stroke-width="6"/><path d="M132 120l10-12M150 120l10-12M168 120l10-12" stroke="' + C.paper + '" stroke-width="4" stroke-linecap="round"/><path d="M88 156h124" stroke="' + C.navy + '" stroke-width="6"/>' + c;
      case 'lockup':
        var LK = [[C.navy, C.or, C.paper], [C.or, C.navy, C.navy], [C.paper, C.or, C.navy], [C.tint, C.oi, C.navy]][(n || 0) % 4];
        return o + bg(LK[0]) + '<path d="M64 132v-34a28 28 0 0 1 56 0v34z" fill="' + LK[1] + '"/><path d="M76 132v-32a16 16 0 0 1 32 0v32" fill="none" stroke="' + LK[2] + '" stroke-width="4"/><text x="134" y="98" font-family="Fraunces, Georgia, serif" font-weight="800" font-size="32" fill="' + LK[2] + '">Hearth</text><text x="134" y="130" font-family="Fraunces, Georgia, serif" font-weight="400" font-style="italic" font-size="26" fill="' + LK[2] + '">&amp; Grain</text>' + c;
      case 'wall':
        return o + bg('#e9e4dc') + '<rect y="172" width="300" height="28" fill="#d8d1c6"/>' + [0, 1, 2, 3, 4, 5, 6].map(function (i) { return '<path d="M' + (20 + i * 30) + ' 30h30v22a15 10 0 0 1-30 0z" fill="' + (i % 2 ? C.paper : C.navy) + '"/>'; }).join('') + '<rect x="24" y="66" width="120" height="96" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="4"/><rect x="152" y="66" width="56" height="106" fill="' + C.navy + '"/><path d="M150 22h70" stroke="' + C.navy + '" stroke-width="3"/><circle cx="196" cy="48" r="0"/><path d="M60 140v-26a24 24 0 0 1 48 0v26z" fill="' + C.or + '"/><circle cx="252" cy="84" r="11" fill="' + C.navy + '" fill-opacity=".85"/><path d="M239 102h26l4 50h-8l-3 44h-12l-3-44h-8z" fill="' + C.navy + '" fill-opacity=".85"/>' + c;
      case 'label':
        return o + bg(C.paper) + '<g transform="rotate(-6 100 100)"><rect x="40" y="44" width="120" height="76" rx="4" fill="' + C.navy + '"/><path d="M62 104v-22a14 14 0 0 1 28 0v22z" fill="' + C.or + '"/><rect x="100" y="70" width="48" height="8" fill="' + C.paper + '"/><rect x="100" y="84" width="36" height="5" fill="' + C.paper + '" fill-opacity=".6"/></g><circle cx="214" cy="70" r="36" fill="' + C.or + '"/><path d="M200 86v-16a14 14 0 0 1 28 0v16z" fill="' + C.navy + '"/><circle cx="236" cy="148" r="26" fill="' + C.tint + '" stroke="' + C.oi + '" stroke-width="2"/><rect x="60" y="146" width="110" height="26" rx="13" fill="' + C.tint + '"/>' + c;
      case 'msketch':
        var q2 = n || 0, aw = 34 + (q2 * 7) % 18, ah = 30 + (q2 * 5) % 20;
        return o + '<g fill="none" stroke="' + C.navy + '" stroke-width="' + (q2 ? 3 : 2.4) + '" stroke-linecap="round" stroke-opacity=".75"><path d="M' + (150 - aw) + ' 150v-' + ah + 'a' + aw + ' ' + aw + ' 0 0 1 ' + aw * 2 + ' 0v' + ah + 'z"/>' + (q2 % 2 ? '<path d="M' + (150 - aw + 12) + ' 150v-' + (ah - 4) + 'a' + (aw - 12) + ' ' + (aw - 12) + ' 0 0 1 ' + (aw - 12) * 2 + ' 0v' + (ah - 4) + '"/>' : '<path d="M' + (150 - 18) + ' 124l10-12M' + 150 + ' 124l10-12M' + (150 + 18) + ' 124l10-12"/>') + '<path d="M' + (150 - aw - 14) + ' 158h' + (aw * 2 + 28) + '"/></g>' + (q2 % 4 === 1 ? '<circle cx="150" cy="118" r="78" fill="none" stroke="' + C.or + '" stroke-width="5"/>' : '') + (q2 === 0 ? '<path d="M' + (150 - aw) + ' 150v-' + ah + 'a' + aw + ' ' + aw + ' 0 0 1 ' + aw * 2 + ' 0v' + ah + 'z" fill="' + C.or + '" fill-opacity=".3"/>' : '') + c;
      case 'before':
        return o + bg(C.mist) + '<g transform="rotate(-6 70 100)"><rect x="24" y="40" width="80" height="110" rx="4" fill="#c9b79c"/><rect x="36" y="70" width="56" height="30" fill="#fff"/><path d="M42 82h40M42 90h28" stroke="' + C.navy + '" stroke-width="2"/></g><g transform="rotate(4 150 100)"><rect x="112" y="30" width="80" height="120" rx="4" fill="#fff"/><circle cx="152" cy="70" r="18" fill="' + C.navy + '" fill-opacity=".2"/><rect x="124" y="104" width="56" height="10" fill="' + C.navy + '" fill-opacity=".5"/></g><g transform="rotate(-3 240 100)"><rect x="200" y="46" width="80" height="110" rx="4" fill="#d9cdb8"/><path d="M212 80h50M212 92h36" stroke="' + C.oi + '" stroke-width="3"/></g>' + c;
      case 'cw':
        var CW = [[C.navy, C.or], [C.navy, C.tint], [C.mist, C.or], [C.mist, C.navy], [C.or, C.navy], [C.oi, C.tint], [C.tint, C.oi], [C.navy, C.mist]][(n || 0) % 8];
        return o + '<ellipse cx="150" cy="150" rx="118" ry="7" fill="' + C.navy + '" fill-opacity=".12"/>' + spat('rotate(-10 150 100)', CW[1], CW[0]) + c;
      case 'dark':
        return o + bg('#0e1728') + '<circle cx="190" cy="80" r="140" fill="#1e3a68" fill-opacity=".55"/><ellipse cx="150" cy="168" rx="120" ry="9" fill="#000" fill-opacity=".35"/>' + spat('rotate(-14 150 100)') + c;
      case 'ortho':
        s = bg('#ffffff') + '<g fill="none" stroke="' + C.navy + '" stroke-width="1.4"><path d="M24 54c0-6 4-9 10-9h66c5 0 7 3 13 3h12v12h-12c-6 0-8 3-13 3H34c-6 0-10-3-10-9z"/><path d="M125 42h30a12 12 0 0 1 0 24h-30z"/><path d="M24 120c0-4 4-6 10-6h66c5 0 7 2 13 2h12v8h-12c-6 0-8 2-13 2H34c-6 0-10-2-10-6z"/><path d="M125 112h30a8 8 0 0 1 0 16h-30z"/><ellipse cx="226" cy="54" rx="14" ry="10"/><rect x="206" y="40" width="40" height="28" rx="12"/></g>';
        s += '<g stroke="' + C.or + '" stroke-width=".9" fill="' + C.or + '" font-family="Inter Tight, sans-serif" font-size="7"><path d="M24 82h143M24 78v8M167 78v8"/><text x="84" y="94" stroke="none">228</text><path d="M180 45v18M176 45h8M176 63h8"/><text x="186" y="57" stroke="none">34</text><path d="M206 88h40M206 84v8M246 84v8"/><text x="220" y="100" stroke="none">40</text></g>';
        return o + s + '<rect x="196" y="150" width="92" height="38" fill="none" stroke="' + C.navy + '" stroke-width="1"/><path d="M196 162h92M240 150v38" stroke="' + C.navy + '" stroke-width=".6"/><text x="200" y="159" font-family="Inter Tight, sans-serif" font-size="6" fill="' + C.navy + '">GRIP · SCALE 1:2</text>' + c;
      case 'posmap':
        s = bg(C.paper) + '<path d="M150 18v164M30 100h240" stroke="' + C.navy + '" stroke-width="1.6"/><g font-family="Inter Tight, sans-serif" font-size="9" fill="' + C.navy + '" fill-opacity=".7"><text x="154" y="28">Comfortable</text><text x="154" y="178">Basic</text><text x="34" y="94">$</text><text x="250" y="94">$$$</text></g>';
        [[70, 140], [96, 128], [120, 150], [196, 62], [226, 52], [214, 130], [84, 70]].forEach(function (p) { s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="7" fill="' + C.navy + '" fill-opacity=".45"/>'; });
        return o + s + '<circle cx="118" cy="50" r="12" fill="' + C.or + '"/><circle cx="118" cy="50" r="20" fill="none" stroke="' + C.or + '" stroke-width="2"/>' + c;
      case 'mark':
        return o + bg('#ffffff') + '<g fill="none" stroke="' + C.or + '" stroke-width=".7" stroke-opacity=".7"><path d="M150 10v180M60 100h180M86 36l128 128M214 36L86 164"/><circle cx="150" cy="100" r="74"/><circle cx="150" cy="100" r="52"/><circle cx="150" cy="100" r="30"/></g><circle cx="150" cy="100" r="52" fill="' + C.or + '"/><circle cx="150" cy="100" r="66" fill="none" stroke="' + C.navy + '" stroke-width="6"/><path d="M150 100V30" stroke="' + C.navy + '" stroke-width="6"/>' + c;
      case 'lockup':
        var LK = [[C.navy, C.or, C.paper], [C.or, C.navy, C.navy], [C.paper, C.or, C.navy], [C.tint, C.oi, C.navy]][(n || 0) % 4];
        return o + bg(LK[0]) + '<circle cx="92" cy="100" r="30" fill="' + LK[1] + '"/><circle cx="92" cy="100" r="40" fill="none" stroke="' + LK[2] + '" stroke-width="4"/><path d="M92 100V54" stroke="' + LK[2] + '" stroke-width="4"/><text x="146" y="96" font-family="Fraunces, Georgia, serif" font-weight="800" font-size="34" fill="' + LK[2] + '">Reel</text><text x="146" y="128" font-family="Fraunces, Georgia, serif" font-weight="400" font-style="italic" font-size="30" fill="' + LK[2] + '">Fest</text>' + c;
      case 'wall':
        return o + bg('#e9e4dc') + '<rect y="164" width="300" height="36" fill="#d8d1c6"/>' + [0, 1, 2].map(function (i) { var x = 30 + i * 62; return '<rect x="' + x + '" y="34" width="52" height="78" fill="' + [C.navy, C.or, C.navy][i] + '"/><circle cx="' + (x + 26) + '" cy="62" r="14" fill="' + [C.or, C.navy, C.tint][i] + '"/><rect x="' + (x + 8) + '" y="88" width="36" height="5" fill="' + C.paper + '"/>'; }).join('') + '<circle cx="246" cy="74" r="11" fill="' + C.navy + '" fill-opacity=".85"/><path d="M233 92h26l4 52h-8l-3 46h-12l-3-46h-8z" fill="' + C.navy + '" fill-opacity=".85"/>' + c;
      case 'phone':
        return o + bg(C.mist) + '<rect x="104" y="12" width="92" height="186" rx="14" fill="' + C.navy + '"/><rect x="110" y="30" width="80" height="80" fill="' + C.navy + '" stroke="' + C.paper + '" stroke-opacity=".2"/><circle cx="150" cy="70" r="22" fill="' + C.or + '"/><circle cx="150" cy="70" r="30" fill="none" stroke="' + C.paper + '" stroke-width="2"/><rect x="110" y="118" width="58" height="6" fill="' + C.paper + '"/><rect x="110" y="130" width="40" height="5" fill="' + C.paper + '" fill-opacity=".5"/><rect x="110" y="150" width="80" height="34" fill="' + C.or + '"/>' + c;
      case 'ticket':
        return o + bg(C.paper) + [0, 1].map(function (i) { var y = 46 + i * 62, x = 40 + i * 24; return '<g transform="rotate(' + (i ? 6 : -5) + ' 150 100)"><path d="M' + x + ' ' + y + 'h200v18a8 8 0 0 0 0 16v18h-200v-18a8 8 0 0 0 0-16z" fill="' + (i ? C.or : C.navy) + '"/><circle cx="' + (x + 30) + '" cy="' + (y + 26) + '" r="14" fill="' + (i ? C.navy : C.or) + '"/><rect x="' + (x + 56) + '" y="' + (y + 16) + '" width="90" height="8" fill="' + C.paper + '"/><path d="M' + (x + 160) + ' ' + y + 'v52" stroke="' + C.paper + '" stroke-dasharray="3 3"/></g>'; }).join('') + c;
      case 'spread':
        return o + bg(C.mist) + '<path d="M30 40l120 8 120-8v126l-120 8-120-8z" fill="#fff"/><path d="M150 48v126" stroke="#ccc"/><rect x="44" y="58" width="92" height="70" fill="' + C.navy + '"/><circle cx="90" cy="93" r="22" fill="' + C.or + '"/><rect x="44" y="138" width="70" height="6" fill="' + C.navy + '"/><rect x="164" y="58" width="60" height="12" fill="' + C.navy + '"/>' + [0, 1, 2, 3, 4, 5].map(function (i) { return '<rect x="164" y="' + (80 + i * 11) + '" width="' + (92 - (i % 3) * 14) + '" height="4" fill="' + C.navy + '" fill-opacity=".35"/>'; }).join('') + c;
      case 'product':
        return o + bg(C.tint) + '<ellipse cx="150" cy="170" rx="118" ry="9" fill="#efc7ad"/>' + spat('rotate(-16 150 100)') + c;
      case 'render':
        return o + bg((n || 0) % 2 ? C.paper : C.mist) + '<circle cx="150" cy="100" r="120" fill="' + ((n || 0) % 2 ? '#ffffff' : '#e6eaf0') + '"/><ellipse cx="150" cy="168" rx="110" ry="8" fill="#b9c2d0"/>' + spat('rotate(' + (-12 + ((n || 0) % 3) * 14) + ' 150 100)', [C.or, C.navy, C.tint][(n || 0) % 3]) + c;
      case 'before':
        return o + bg(C.mist) + '<g transform="rotate(-6 70 100)"><rect x="24" y="30" width="80" height="128" fill="' + C.or + '"/><text x="34" y="80" font-family="Georgia, serif" font-size="30" font-style="italic" fill="#fff">Reel</text></g><g transform="rotate(4 150 100)"><rect x="112" y="24" width="80" height="128" fill="#fff"/><circle cx="152" cy="64" r="22" fill="' + C.navy + '" fill-opacity=".25"/><rect x="122" y="104" width="60" height="16" fill="' + C.navy + '"/></g><g transform="rotate(-3 240 100)"><rect x="200" y="40" width="80" height="128" fill="' + C.navy + '"/><path d="M210 60h60M210 74h40M210 140l60-50" stroke="' + C.tint + '" stroke-width="5"/></g>' + c;
      case 'hmw':
        return o + bg(C.paper) + '<rect x="40" y="20" width="220" height="70" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="3"/><path d="M130 90v18h40v-18" fill="none" stroke="' + C.navy + '" stroke-width="3"/><path d="M60 150h60M180 150h60" stroke="' + C.or + '" stroke-width="10" stroke-linecap="round"/><path d="M150 112v60" stroke="' + C.navy + '" stroke-width="2" stroke-dasharray="5 5"/><circle cx="90" cy="150" r="30" fill="none" stroke="' + C.or + '" stroke-width="2.5" stroke-dasharray="4 4"/><path d="M100 120l22-14" stroke="' + C.or + '" stroke-width="2.5"/>' + c;
      case 'portrait':
        return o + bg(C.mist) + '<circle cx="230" cy="40" r="70" fill="' + C.tint + '"/><circle cx="150" cy="82" r="38" fill="' + C.navy + '"/><path d="M76 200c0-48 33-78 74-78s74 30 74 78z" fill="' + C.navy + '"/><rect x="20" y="150" width="36" height="36" fill="' + C.or + '"/>' + c;
      case 'psketch':
        var q = n || 0;
        return o + '<g transform="rotate(' + (-3 + q * 3) + ' 150 100)"><rect x="96" y="14" width="108" height="172" fill="none" stroke="' + C.navy + '" stroke-width="2" stroke-opacity=".75"/><circle cx="' + (150 + (q - 2) * 8) + '" cy="72" r="34" fill="' + C.or + '" fill-opacity=".35"/><circle cx="' + (150 + (q - 2) * 8) + '" cy="72" r="34" fill="none" stroke="' + C.navy + '" stroke-width="2"/><path d="M' + (150 + (q - 2) * 8) + ' 72V30M110 132h70M110 146h50M110 158h40" stroke="' + C.navy + '" stroke-width="2" stroke-opacity=".7"/></g>' + c;
      case 'rough':
        var v = n || 0, rr = -30 + (v * 23) % 60, hw = 14 + (v * 7) % 12, hl = 30 + (v * 13) % 22;
        return o + '<g transform="rotate(' + rr + ' 150 100)" fill="none" stroke="' + C.navy + '" stroke-width="5" stroke-linecap="round" stroke-opacity=".7"><path d="M40 ' + (100 - hw / 2) + 'Q120 ' + (96 - hw / 2 - v % 3 * 3) + ' 190 98M42 ' + (100 + hw / 2) + 'Q120 ' + (104 + hw / 2 + v % 2 * 4) + ' 190 104M40 ' + (100 - hw / 2) + 'q-12 ' + hw / 2 + ' 2 ' + hw + '"/><path d="M190 ' + (100 - hl / 2) + 'h' + (40 + v % 3 * 8) + 'a' + hl / 2 + ' ' + hl / 2 + ' 0 0 1 0 ' + hl + 'h-' + (40 + v % 3 * 8) + 'z"/><path d="M' + (60 + v % 4 * 12) + ' ' + (100 - hw / 2 + 2) + 'l-6 ' + (hw - 4) + 'M' + (90 + v % 4 * 10) + ' ' + (100 - hw / 2 + 1) + 'l-6 ' + (hw - 2) + '" stroke-width="3" stroke-opacity=".45"/></g>' + (v % 4 === 1 ? '<circle cx="150" cy="100" r="88" fill="none" stroke="' + C.or + '" stroke-width="5"/>' : '') + c;
      case 'refined':
        return o + '<path d="M10 150h280M60 10v180" stroke="' + C.navy + '" stroke-opacity=".12" stroke-dasharray="2 4"/><g transform="rotate(-14 150 100)"><path d="M30 100c0-11 8-16 18-16h112c8 0 12 5 22 6h20v20h-20c-10 1-14 6-22 6H48c-10 0-18-5-18-16z" fill="' + C.navy + '" fill-opacity=".1"/><path d="M200 76h50a22 22 0 0 1 22 22v4a22 22 0 0 1-22 22h-50z" fill="' + C.or + '" fill-opacity=".55"/><path d="M30 100c0-11 8-16 18-16h112c8 0 12 5 22 6h20v20h-20c-10 1-14 6-22 6H48c-10 0-18-5-18-16zM200 76h50a22 22 0 0 1 22 22v4a22 22 0 0 1-22 22h-50z" fill="none" stroke="' + C.navy + '" stroke-width="2.6"/><path d="M60 86v28M110 85v30" stroke="' + C.navy + '" stroke-opacity=".4" stroke-dasharray="3 3"/></g><path d="M78 40l22 34M78 40h-30" stroke="' + C.or + '" stroke-width="1.6"/><circle cx="104" cy="80" r="4" fill="' + C.or + '"/>' + c;
      case 'hand':
        return o + bg(C.tint) + '<g transform="rotate(-24 150 100)"><rect x="20" y="92" width="270" height="18" rx="9" fill="' + C.navy + '"/>' + [0, 1, 2, 3].map(function (i) { return '<rect x="' + (104 + i * 30) + '" y="' + (58 - (i % 2) * 6) + '" width="26" height="84" rx="13" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="2"/>'; }).join('') + '<rect x="60" y="104" width="70" height="26" rx="13" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="2"/></g>' + c;
      case 'context':
        return o + bg(C.paper) + '<path d="M0 0h300v120H0z" fill="' + C.tint + '"/>' + [0, 1, 2, 3, 4, 5].map(function (i) { return '<path d="M' + i * 50 + ' 0v120" stroke="#f3cdb5" stroke-width="2"/>'; }).join('') + '<rect y="120" width="300" height="80" fill="' + C.navy + '"/><path d="M90 150a60 46 0 0 0 120 0z" fill="' + C.mist + '"/><path d="M84 150h132" stroke="' + C.paper + '" stroke-width="4"/>' + spat('translate(60 -10) rotate(52 150 100) scale(.62)') + c;
      case 'poster':
        return o + bg(C.navy) + '<circle cx="196" cy="82" r="54" fill="' + C.or + '"/><circle cx="196" cy="82" r="72" fill="none" stroke="' + C.paper + '" stroke-width="3"/><path d="M196 82V10" stroke="' + C.paper + '" stroke-width="3"/><rect x="26" y="128" width="128" height="16" fill="' + C.paper + '"/><rect x="26" y="152" width="84" height="8" fill="' + C.mist + '"/><rect x="26" y="166" width="60" height="8" fill="' + C.mist + '"/>' + c;
      case 'plan':
        s = bg(C.paper) + '<rect x="36" y="24" width="228" height="76" fill="' + C.mist + '" stroke="' + C.navy + '" stroke-width="3"/><path d="M128 100v18h44v-18" fill="none" stroke="' + C.navy + '" stroke-width="3"/><path d="M180 100l40 26" stroke="' + C.navy + '" stroke-width="3"/>';
        for (k = 0; k < 6; k++) s += '<rect x="' + (30 + k * 13) + '" y="146" width="5" height="32" rx="2" fill="' + C.or + '"/><rect x="' + (196 + k * 13) + '" y="146" width="5" height="32" rx="2" fill="' + C.or + '"/>';
        return o + s + '<path d="M150 124v60" stroke="' + C.navy + '" stroke-width="2" stroke-dasharray="5 5"/>' + c;
      case 'sketch': case 'sketch2':
        s = '';
        var m = n || 0;
        if (kind === 'sketch2') {
          // a developed concept: one larger sketch with marker shading and construction lines
          return o + s + '<path d="M20 ' + (150 - m * 6) + 'L280 ' + (40 + m * 8) + '" stroke="' + C.navy + '" stroke-opacity=".15"/><g transform="rotate(' + (-18 + m * 9) + ' 150 100)"><path d="M40 100c0-9 7-13 15-13h100c7 0 11 4 19 5h18v16h-18c-8 1-12 5-19 5H55c-8 0-15-4-15-13z" fill="' + C.or + '" fill-opacity=".28"/><path d="M40 100c0-9 7-13 15-13h100c7 0 11 4 19 5h18v16h-18c-8 1-12 5-19 5H55c-8 0-15-4-15-13zM192 80h44a20 20 0 0 1 20 20a20 20 0 0 1-20 20h-44z" fill="none" stroke="' + C.navy + '" stroke-width="2.2" stroke-opacity=".8"/></g>' + c;
        }
        for (k = 0; k < 6; k++) { var x = 56 + (k % 3) * 94, y = 58 + Math.floor(k / 3) * 84, rot = -14 + ((k + m * 3) * 11) % 28; s += '<ellipse cx="' + x + '" cy="' + y + '" rx="' + (30 + ((k + m) % 3) * 4) + '" ry="' + (12 + ((k * 3 + m) % 5) * 3) + '" fill="none" stroke="' + C.navy + '" stroke-opacity=".55" stroke-width="1.6" transform="rotate(' + rot + ' ' + x + ' ' + y + ')"/><path d="M' + (x - 40) + ' ' + (y + 4) + 'l80 -' + (4 + (k + m) % 4 * 3) + '" stroke="' + C.navy + '" stroke-opacity=".35" stroke-width="1.2"/>'; }
        return o + s + (m % 4 === 0 ? '<circle cx="' + (56 + (m % 3) * 94) + '" cy="58" r="44" fill="none" stroke="' + C.or + '" stroke-width="3"/>' : '') + c;
      case 'model':
        s = bg(C.mist) + '<rect x="0" y="150" width="300" height="50" fill="#c3cbd8"/>';
        [[30, 70, 60, 84], [104, 92, 52, 62], [170, 60, 44, 94], [228, 84, 50, 70]].forEach(function (r, i) { s += '<rect x="' + r[0] + '" y="' + r[1] + '" width="' + r[2] + '" height="' + r[3] + '" rx="' + (12 + i * 5) + '" fill="' + (i === 2 ? C.or : C.tint) + '" stroke="#e3b598" stroke-width="2"/>'; });
        return o + s + c;
      case 'proto':
        s = bg(C.paper);
        for (k = 0; k < 3; k++) { var px = 30 + k * 90; s += '<rect x="' + px + '" y="50" width="62" height="110" rx="20" fill="' + (k === 1 ? C.or : C.mist) + '"/>'; for (var l = 0; l < 10; l++) s += '<path d="M' + px + ' ' + (60 + l * 10) + 'h62" stroke="#fff" stroke-opacity=".5"/>'; }
        return o + s + c;
      case 'cad': case 'cad2':
        s = bg(C.navy);
        for (k = 1; k < 10; k++) s += '<path d="M' + k * 30 + ' 0v200M0 ' + k * 20 + 'h300" stroke="' + C.mist + '" stroke-opacity=".14"/>';
        if (kind === 'cad2') { s += '<defs><pattern id="hx' + n + '" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0v6" stroke="' + C.or + '" stroke-width="1.5"/></pattern></defs><path d="M50 70h200v60H50z" fill="url(#hx' + n + ')" stroke="' + C.or + '" stroke-width="3"/><path d="M62 82h176v36H62z" fill="' + C.navy + '" stroke="' + C.or + '" stroke-width="1.5"/><path d="M50 150h200M50 146v8M250 146v8" stroke="' + C.mist + '" stroke-width="1.5"/>'; return o + s + c; }
        return o + s + '<path d="M50 120c0-20 30-30 60-30h80c30 0 60 10 60 30s-30 30-60 30h-80c-30 0-60-10-60-30z" fill="none" stroke="' + C.or + '" stroke-width="3"/><path d="M110 90v60M190 90v60M50 120h200" stroke="' + C.or + '" stroke-opacity=".6" stroke-width="1.5"/>' + c;
      case 'bench':
        s = bg(C.paper);
        [10, 14, 8, 18, 12, 22].forEach(function (h, i) { s += '<rect x="40" y="' + (24 + i * 28) + '" width="' + (150 + (i * 37) % 70) + '" height="' + h + '" rx="' + h / 2 + '" fill="' + (i === 5 ? C.or : C.navy) + '" fill-opacity="' + (i === 5 ? 1 : .75) + '"/><path d="M250 ' + (24 + i * 28 + h / 2) + 'h30" stroke="' + C.navy + '" stroke-width="2"/>'; });
        return o + s + c;
      case 'cmf':
        return o + bg('#ffffff') + [[C.navy, 70], [C.or, 150], [C.mist, 230]].map(function (p) { return '<circle cx="' + p[1] + '" cy="88" r="36" fill="' + p[0] + '"/><rect x="' + (p[1] - 30) + '" y="140" width="60" height="26" rx="13" fill="' + p[0] + '"/>'; }).join('') + '<path d="M40 182h220" stroke="' + C.navy + '" stroke-opacity=".2"/>' + c;
      case 'mfg':
        return o + bg(C.paper) + '<rect x="40" y="56" width="220" height="16" rx="8" fill="' + C.navy + '"/><path d="M40 128c0-10 8-16 18-16h150c10 0 18 6 18 16s-8 16-18 16H58c-10 0-18-6-18-16z" fill="none" stroke="' + C.or + '" stroke-width="4"/><path d="M150 80v24M140 94l10 10 10-10" fill="none" stroke="' + C.navy + '" stroke-width="2" stroke-dasharray="4 3"/><circle cx="262" cy="64" r="10" fill="' + C.tint + '"/><circle cx="244" cy="128" r="10" fill="' + C.tint + '"/>' + c;
      case 'market':
        return o + bg(C.mist) + '<rect x="34" y="34" width="120" height="140" fill="' + C.tint + '"/><rect x="50" y="58" width="88" height="70" rx="6" fill="#fff"/>' + spat('translate(46 52) scale(.31)') + '<rect x="50" y="140" width="60" height="9" fill="' + C.navy + '"/><rect x="182" y="40" width="88" height="140" rx="12" fill="' + C.navy + '"/><rect x="192" y="58" width="68" height="60" fill="' + C.paper + '"/><rect x="192" y="128" width="50" height="8" fill="' + C.paper + '"/><rect x="192" y="144" width="40" height="14" rx="7" fill="' + C.or + '"/>' + c;
      case 'type':
        return o + bg(C.paper) + '<text x="24" y="150" font-family="Fraunces, Georgia, serif" font-size="138" font-weight="800" fill="' + C.navy + '" letter-spacing="-6">Aa</text><rect x="214" y="40" width="62" height="62" rx="31" fill="' + C.or + '"/><rect x="214" y="122" width="62" height="10" fill="' + C.navy + '"/><rect x="214" y="140" width="40" height="10" fill="' + C.mist + '"/>' + c;
      case 'grid':
        s = bg(C.mist);
        [[C.navy, C.or], [C.or, C.navy], [C.tint, C.or]].forEach(function (p, i) { var x = 22 + i * 92; s += '<rect x="' + x + '" y="26" width="76" height="148" fill="' + p[0] + '"/><circle cx="' + (x + 38) + '" cy="70" r="24" fill="' + p[1] + '"/><rect x="' + (x + 10) + '" y="118" width="54" height="9" fill="' + (i === 1 ? C.paper : C.navy) + '"/><rect x="' + (x + 10) + '" y="134" width="34" height="6" fill="' + (i === 1 ? C.paper : C.navy) + '" fill-opacity=".5"/>'; });
        return o + s + c;
      case 'mood':
        s = bg(C.paper);
        var mp = [C.navy, C.or, C.mist, C.tint, C.navy, C.mist], mo = (n || 0) % 6;
        [[14, 14, 90, 70], [112, 14, 70, 110], [190, 14, 96, 54], [14, 92, 90, 94], [190, 76, 96, 110], [112, 132, 70, 54]].forEach(function (r, i) { s += '<rect x="' + r[0] + '" y="' + r[1] + '" width="' + r[2] + '" height="' + r[3] + '" fill="' + mp[(i + mo) % 6] + '"/>'; });
        return o + s + '<circle cx="238" cy="130" r="26" fill="none" stroke="' + C.or + '" stroke-width="5"/><circle cx="59" cy="49" r="16" fill="' + C.or + '"/>' + c;
      case 'guide':
        return o + bg(C.mist) + '<rect x="20" y="24" width="128" height="152" fill="#fff"/><rect x="152" y="24" width="128" height="152" fill="#fff"/><circle cx="84" cy="92" r="34" fill="' + C.or + '"/><circle cx="84" cy="92" r="46" fill="none" stroke="' + C.navy + '" stroke-width="3"/>' + [C.navy, C.or, C.tint, C.mist].map(function (f, i) { return '<rect x="' + (166 + i * 27) + '" y="44" width="22" height="22" fill="' + f + '"/>'; }).join('') + '<rect x="166" y="86" width="96" height="12" fill="' + C.navy + '"/><rect x="166" y="106" width="70" height="6" fill="' + C.navy + '" fill-opacity=".4"/><rect x="166" y="118" width="80" height="6" fill="' + C.navy + '" fill-opacity=".4"/><path d="M166 140h96M166 152h96" stroke="' + C.navy + '" stroke-opacity=".15"/>' + c;
      case 'apps':
        return o + bg(C.paper) + '<rect x="24" y="22" width="80" height="156" rx="14" fill="' + C.navy + '"/><circle cx="64" cy="80" r="24" fill="' + C.or + '"/><rect x="38" y="122" width="52" height="8" fill="' + C.paper + '"/><path d="M122 120h76v50h-76z" fill="' + C.tint + '"/><circle cx="198" cy="145" r="8" fill="' + C.paper + '"/><rect x="132" y="132" width="40" height="8" fill="' + C.navy + '"/><rect x="122" y="28" width="156" height="78" fill="' + C.or + '"/><circle cx="240" cy="67" r="22" fill="' + C.navy + '"/><rect x="134" y="56" width="70" height="10" fill="' + C.paper + '"/>' + c;
      case 'press':
        return o + bg('#fff') + [0, 1, 2].map(function (i) { var x = 30 + i * 84; return '<rect x="' + x + '" y="' + (30 + i * 6) + '' + '" width="72" height="140" fill="' + C.paper + '" stroke="#e5e1da"/><circle cx="' + (x + 36) + '" cy="' + (80 + i * 6) + '" r="24" fill="' + C.or + '" fill-opacity=".9"/><circle cx="' + (x + 40) + '" cy="' + (84 + i * 6) + '" r="24" fill="none" stroke="' + C.navy + '" stroke-width="3" stroke-opacity=".8"/><rect x="' + (x + 10) + '" y="' + (128 + i * 6) + '" width="50" height="8" fill="' + C.navy + '" fill-opacity=".85"/>'; }).join('') + c;
      case 'pack':
        s = bg(C.paper);
        [[C.navy, C.or], [C.or, C.navy], [C.tint, C.oi]].forEach(function (p, i) { var x = 30 + i * 86; s += '<path d="M' + x + ' 58l10-22h48l10 22v120h-68z" fill="' + p[0] + '"/><rect x="' + (x + 12) + '" y="92" width="44" height="44" rx="22" fill="' + p[1] + '"/>'; });
        return o + s + c;
      case 'map':
        s = bg(C.paper);
        for (k = 0; k < 12; k++) { var mx = 24 + (k % 4) * 66, my = 22 + Math.floor(k / 4) * 58; s += '<rect x="' + mx + '" y="' + my + '" width="44" height="40" fill="' + [C.tint, C.mist, C.tint, C.or][k % 4] + '" transform="rotate(' + ((k * 7) % 5 - 2) + ' ' + mx + ' ' + my + ')"/>'; }
        return o + s + '<path d="M46 62c40 40 90 40 132 0s90-40 110 20" fill="none" stroke="' + C.navy + '" stroke-width="2.5"/>' + c;
      case 'journey':
        s = bg('#fff') + '<path d="M24 150h252" stroke="' + C.navy + '" stroke-width="2"/>';
        for (k = 0; k < 5; k++) s += '<circle cx="' + (40 + k * 55) + '" cy="150" r="7" fill="' + C.navy + '"/><rect x="' + (22 + k * 55) + '" y="166" width="36" height="8" fill="' + C.mist + '"/>';
        return o + s + '<path d="M40 70C80 40 110 120 150 110s70-70 125-50" fill="none" stroke="' + C.or + '" stroke-width="4"/><circle cx="150" cy="110" r="8" fill="' + C.or + '"/>' + c;
      case 'stake':
        return o + bg(C.paper) + '<circle cx="150" cy="100" r="86" fill="none" stroke="' + C.mist + '" stroke-width="22"/><circle cx="150" cy="100" r="50" fill="' + C.tint + '"/><circle cx="150" cy="100" r="16" fill="' + C.or + '"/>' + [[150, 14], [236, 100], [64, 100], [150, 186], [212, 40], [88, 160], [92, 44]].map(function (p, i) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="9" fill="' + (i < 4 ? C.navy : C.or) + '"/>'; }).join('') + c;
      case 'story':
        return o + bg(C.mist) + [0, 1, 2].map(function (i) { var x = 18 + i * 92; return '<rect x="' + x + '" y="36" width="82" height="110" fill="#fff"/><circle cx="' + (x + 30 + i * 8) + '" cy="72" r="10" fill="' + C.navy + '"/><path d="M' + (x + 30 + i * 8) + ' 82v28" stroke="' + C.navy + '" stroke-width="4"/><rect x="' + (x + 50) + '" y="94" width="5" height="34" rx="2" fill="' + C.or + '"/><rect x="' + (x + 8) + '" y="156" width="66" height="7" fill="' + C.navy + '" fill-opacity=".5"/>'; }).join('') + c;
      case 'road':
        s = bg(C.paper) + '<path d="M24 100h252" stroke="' + C.navy + '" stroke-width="3"/>';
        ['3 pilots', '5 buildings', 'Campus guide'].forEach(function (t, i) { var x = 50 + i * 100; s += '<circle cx="' + x + '" cy="100" r="' + (12 + i * 4) + '" fill="' + (i === 0 ? C.or : i === 1 ? C.navy : C.tint) + '"/><rect x="' + (x - 30) + '" y="140" width="60" height="9" fill="' + C.navy + '" fill-opacity=".6"/>'; });
        return o + s + c;
      case 'workshop':
        s = bg(C.mist) + '<rect x="70" y="76" width="160" height="56" rx="8" fill="' + C.paper + '"/>';
        [[80, 52], [130, 46], [180, 46], [230, 54], [92, 158], [150, 164], [208, 158]].forEach(function (p, i) { s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="15" fill="' + (i % 3 === 0 ? C.or : C.navy) + '"/>'; });
        for (k = 0; k < 4; k++) s += '<rect x="' + (86 + k * 34) + '" y="88" width="24" height="22" fill="' + (k === 1 ? C.or : C.tint) + '"/>';
        return o + s + c;
      default:
        var pals = [[C.navy, C.or, C.tint], [C.tint, C.navy, C.or], [C.mist, C.or, C.navy], [C.or, C.navy, C.paper]], p = pals[(n || 0) % pals.length];
        return o + bg(p[0]) + '<circle cx="96" cy="112" r="58" fill="' + p[1] + '"/><path d="M168 54h80v80a80 80 0 0 1-80-80z" fill="' + p[2] + '"/><rect x="168" y="150" width="96" height="14" fill="' + p[1] + '"/>' + c;
    }
  }

  /* Generators shared by the examples and the smart blocks (1.17.0: smart blocks have their own settings) */
  var G = window.CI_GUIDES ? window.CI_GUIDES({ $: $, $$: $$, RM: RM, store: store, esc: esc, safeUrl: safeUrl, ARR: ARR, CI: CI, QS: QS, EDIT: EDIT, BLOCKS: BLOCKS, on: on, raw: raw, T: T, TR: TR, TD: TD, S: S, blockSteps: blockSteps, RGP: RGP, kettleG: kettleG, pgArt: pgArt, pgFit: pgFit, get GUIDE_SLOT() { return GUIDE_SLOT; }, get STEP_TOTAL() { return STEP_TOTAL; } }) : {};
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
    var els = $$('[data-reveal], [data-count], #timeline', root);
    if (!('IntersectionObserver' in window)) { els.forEach(function (el) { fire(el); }); return; }
    io = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) { if (en.isIntersecting) { fire(en.target); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: .12 });
    var h = innerHeight;
    els.forEach(function (el) {
      var r = el.getBoundingClientRect();
      if (r.top < h * .92) { fire(el, true); return; }
      if (el.hasAttribute('data-reveal') && !RM) el.classList.add('pending');
      io.observe(el);
    });
  }
  function fire(el, immediate) {
    el.classList.remove('pending');
    if (el.id === 'timeline') el.classList.add('go');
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
  var typeT = null;
  function typewriter() {
    var input = $('#home-find'); if (!input) return;
    clearTimeout(typeT);
    if (RM) { input.placeholder = 'Try “credit”, “portfolio” or “sponsor”'; return; }
    var phrases = ['Try “internship credit”', 'Try “portfolio review”', 'Try “sponsor a studio”', 'Try “career fair”', 'Try “post a job”'];
    var pi = 0, ci = 0, del = false;
    function step() {
      if (!document.body.contains(input)) return;
      if (document.activeElement === input || input.value) { typeT = setTimeout(step, 600); return; }
      var p = phrases[pi];
      ci += del ? -1 : 1;
      input.placeholder = p.slice(0, ci) + (ci < p.length || del ? '' : '');
      var wait = del ? 28 : 55;
      if (!del && ci >= p.length) { del = true; wait = 1600; }
      else if (del && ci <= 4) { del = false; pi = (pi + 1) % phrases.length; wait = 250; }
      typeT = setTimeout(step, wait);
    }
    step();
  }
  function matchIntents(q) {
    var w = q.trim().toLowerCase().split(/\s+/).filter(Boolean);
    return w.length ? INTENTS.filter(function (it) { var s = (it[0] + ' ' + it[1] + ' ' + it[2]).toLowerCase(); return w.every(function (x) { return s.indexOf(x) > -1; }); }) : INTENTS;
  }
  function renderHomeChips() {
    var box = $('#home-chips'); if (!box) return;
    var q = ($('#home-find') || {}).value || '';
    var m = matchIntents(q).slice(0, 6);
    box.innerHTML = m.length ? m.map(function (it, i) { return '<button class="chip" type="button" style="--i:' + i + '" data-action="intent" data-r="' + it[1] + '"' + (it[3] ? ' data-interest="' + esc(it[3]) + '"' : '') + '>' + esc(it[0]) + ' →</button>'; }).join('') : '<span class="muted" style="align-self:center">No match. <button class="link" type="button" data-action="intent" data-r="contact">Ask Industry Relations</button></span>';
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
    if (w) w.textContent = PATH[i][0].toUpperCase();
    $$('.chapter').forEach(function (c) { c.classList.toggle('dim', +c.dataset.i !== i); });
    $$('.ticks button').forEach(function (b) { if (+b.dataset.i === i) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); });
  }
  function setupScroller() {
    var sc = $('#scroller'); if (!sc) return;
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
      $('#progress').style.transform = 'scaleX(' + (max > 0 ? scrollY / max : 0) + ')';
      if ($('#path-list')) updatePath();
      if (RM) return;
      // every position is read first and every style written after, so the browser lays the page out once per frame
      var cards = $$('#stack .scard');
      var ps = cards.map(function (c, i) {
        var next = cards[i + 1]; if (!next) return -1;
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
    });
  }
  on(window, 'scroll', onScroll, { passive: true });
  on(window, 'resize', function () { moveInd($('#fair-tabs')); moveInd($('#pf-tabs')); onScroll(); });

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
     window that opened it (the editor, or Appearance › Page snapshots) how it went. */
  var snapSent = false;
  function sendSnapshot(html) {
    snapSent = true;
    var tell = function (state) { try { if (window.parent !== window) window.parent.postMessage({ ciSnapshot: state, id: CI.snapshot.id }, location.origin); } catch (e) {} };
    api('snapshot', { method: 'POST', body: { id: CI.snapshot.id, html: html } }).then(function () { tell('ok'); }).catch(function () { tell('fail'); });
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
    $('#nav').classList.remove('open'); $('#menu-btn').setAttribute('aria-expanded', 'false'); $('#menu-btn').textContent = 'Menu';
    if (!first) { window.scrollTo({ top: Math.max(0, view.getBoundingClientRect().top + scrollY - 120), behavior: 'instant' }); try { view.focus({ preventScroll: true }); } catch (e) {} }
    if ($('#home-chips')) { renderHomeChips(); typewriter(); }
    if ($('#path-list')) setupPath(); else if (pathIO) { pathIO.disconnect(); pathIO = null; }
    if ($('#scroller')) setupScroller();
    if ($('#hj-n') && FEED_STATE !== 'loading') updateHomeJobs();
    if ($('#job-list')) renderJobs();
    if ($('#elig-result')) renderElig();
    if ($('#fair-panel')) renderFairPanel();
    if ($('#ev-list')) renderEvents();
    if ($('#cd-d')) { tickCountdown(); if (!cdTimer) cdTimer = setInterval(tickCountdown, 1000); }
    if ($('#pg')) G.renderPG();
    if ($('#sp-grid')) renderSP();
    if ($('#rg')) { G.renderRG(); var jmp = store.get('ci-rg-jump', null); if (jmp != null) { store.set('ci-rg-jump', null); setTimeout(function () { G.rgGo(+jmp); }, RM ? 50 : 650); } }
    if ($('#bk-times') && !ADV_DONE) { if (ADV) renderAdv(); else loadAdvising(); }
    setupReveals(view);
    setupMagnetic(view);
    onScroll();
    first = false;
    scrollToAnchor();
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
  function mount() {
    var el = $('#view');
    if (!el) { first = false; return; }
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
      case 'clear-filters': S.prog = 'all'; S.level = 'all'; S.region = 'all'; S.jq = ''; S.savedOnly = false; S.page = 1; saveFilters(); render('jobs'); break;
      case 'save': {
        var id = +a.dataset.id, j = JOBS[id]; if (!j) break;
        var ix = S.saved.indexOf(j.key);
        if (ix > -1) { S.saved.splice(ix, 1); toast('Removed from saved'); } else { S.saved.push(j.key); toast('<b>Saved.</b> ' + esc(j.title)); }
        store.set('ci-saved-roles-v2', S.saved); syncSaved();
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
      case 'remind': {
        var eid = +a.dataset.id, k2 = S.remind.indexOf(eid);
        if (k2 > -1) S.remind.splice(k2, 1); else { S.remind.push(eid); toast('<b>Reminder set.</b> ' + esc(EVENTS[eid].t)); }
        store.set('ci-remind', S.remind);
        var on = S.remind.indexOf(eid) > -1; a.setAttribute('aria-pressed', String(on)); a.textContent = on ? '✓ Reminder set' : 'Remind me';
        break;
      }
      case 'pf-tab': S.pfTab = +a.dataset.i; renderPf(); break;
      case 'rg-go': G.rgGo(+a.dataset.i); break;
      case 'rg-ex': S.rgEx = +a.dataset.k; $$('#rg .obb .chip').forEach(function (c) { c.setAttribute('aria-pressed', String(+c.dataset.k === S.rgEx)); }); var nt = $('#obb-note'), ex = G.rgP().ex[S.rgEx]; if (nt) nt.innerHTML = '<b>' + ex[0] + ':</b> ' + esc(ex[2]); G.rgBullet(); requestAnimationFrame(G.rgCamera); break;
      case 'rg-prog': G.rgSetProg(a.dataset.p); break;
      case 'pg-prog': G.pgSetProg(a.dataset.p); break;
      case 'sp-f': S.spF = a.dataset.f; renderSP(); break;
      case 'pg-go': G.pgGo(+a.dataset.i); break;
      case 'pg-fmt': G.pgSetFmt(a.dataset.f); break;
      case 'pg-rs': store.set('ci-rg-jump', 4); go('resume'); break;
      case 'rg-pf': S.pgType = S.rgProg; store.set('ci-pg-type', S.rgProg); go('portfolio'); break;
      case 'rg-copy': G.copyText($('#rd-b1 .b1t').textContent).then(function () { toast('<b>Copied.</b> Paste it into your resume.'); }); break;
      case 'bk-topic': ADV_SEL.topic = a.dataset.v; $$('[data-action=bk-topic]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === ADV_SEL.topic)); }); var tE = $('#bf-topic .err'); if (tE) tE.textContent = ''; break;
      case 'bk-fmt': ADV_SEL.format = a.dataset.v; $$('[data-action=bk-fmt]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === ADV_SEL.format)); }); break;
      case 'advisor': S.advisor = +a.dataset.i; $$('[data-action=advisor]').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.dataset.i === S.advisor)); }); updateSlotSum(); break;
      case 'week': S.week = Math.max(0, S.week + +a.dataset.dir); renderAdv(); break;
      case 'slot': if (!a.disabled) { ADV_SEL.ts = +a.dataset.id; $$('.slot').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.dataset.id === ADV_SEL.ts)); }); updateSlotSum(); } break;


      case 'inquire': S.interest = a.dataset.interest || 'Other'; S.sent = null; if (current === 'contact') render('contact'); else go('contact', S.interest); break;
      case 'intent': go(a.dataset.r, a.dataset.interest || ''); break;
      case 'interest': S.interest = a.dataset.v; $$('[data-action=interest]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === S.interest)); }); var h = $('#hint'); if (h) h.textContent = HINTS[S.interest] || ''; break;
      case 'new-inquiry': S.sent = null; render('contact'); break;
      case 'copy': {
        var txt = $('#email-text').textContent;
        var done = function () { toast('<b>Copied.</b> ' + esc(txt)); };
        try { navigator.clipboard.writeText(txt).then(done, function () { selectText($('#email-text')); }); } catch (err) { selectText($('#email-text')); }
        break;
      }
      case 'path-go': { var ch = $$('.chapter')[+a.dataset.i]; if (ch) window.scrollTo({ top: ch.getBoundingClientRect().top + scrollY - innerHeight * .3, behavior: RM ? 'auto' : 'smooth' }); break; }
      case 'scroll-dates': { var sc = $('#scroller'); if (sc) sc.scrollBy({ left: +a.dataset.dir * Math.min(680, sc.clientWidth * .8), behavior: RM ? 'auto' : 'smooth' }); break; }
    }
  });
  function selectText(el) { try { var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); toast('Selected. Press Ctrl+C to copy.'); } catch (e) {} }
  on(document, 'input', function (e) {
    var t = e.target;
    if (t.id === 'job-q') { S.jq = t.value; S.page = 1; renderJobs(); }
    else if (t.id === 'home-find') renderHomeChips();
    else if (t.id === 'pal-q') renderPal();
    else if (t.closest && t.closest('.field')) { t.closest('.field').classList.remove('bad'); var er = $('.err', t.closest('.field')); if (er) er.textContent = ''; }
  });
  on(document, 'change', function (e) {
    var t = e.target;
    if (t.id === 't-saved') { S.savedOnly = t.checked; S.page = 1; renderJobs(); }
    else if (t.id === 'job-per') { S.per = PERS.indexOf(+t.value) > -1 ? +t.value : 25; S.page = 1; saveFilters(); renderJobs(); }
    else if (t.dataset && t.dataset.elig != null) { S.elig[+t.dataset.elig] = t.checked; renderElig(); }
    else if (t.dataset && t.dataset.resume != null) {
      var i = +t.dataset.resume, k = S.resume.indexOf(i);
      if (t.checked && k < 0) S.resume.push(i); if (!t.checked && k > -1) S.resume.splice(k, 1);
      store.set('ci-resume', S.resume); renderRing();
      if (S.resume.length === RESUME.length) { var rr = $('#ring').getBoundingClientRect(); burst(rr.left + rr.width / 2, rr.top + rr.height / 2); toast('<b>Resume ready.</b> Nice work.'); }
    }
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
        render('contact');
        burst(btn.left + btn.width / 2, Math.min(btn.top, innerHeight * .4));
      })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        tsReset('inq'); // an answer works once
        if (fl) { if (fl.name) bad('f-name', fl.name); if (fl.email) bad('f-email', fl.email); if (fl.turnstile && TSK) bad('tsf-inq', fl.turnstile); }
        else toast('<b>Not sent.</b> ' + esc(err.message || 'Please try again.'));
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
    var rows = [['PROGRAM', j.program], ['TYPE', j.type], ['WHERE', [j.location, j.region].filter(Boolean).join(' · ')], ['TERM', j.term], ['PAY', j.pay], ['APPLY BY', j.applyBy ? fmtD(j.applyBy) + (j.daysLeft != null ? ' (' + (j.daysLeft === 0 ? 'today' : j.daysLeft + ' days left') + ')' : '') : 'Rolling'], ['POSTED HERE', j.found ? fmtD(j.found) : '']].filter(function (r) { return r[1]; });
    $('#drawer-panel').innerHTML = '<button class="x" type="button" data-action="close-drawer" aria-label="Close">×</button>' +
      '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">' + tag(j.disc) + (j.isNew ? '<span class="newb">NEW</span>' : '') + '<span class="small muted">' + (FEED_STATE === 'live' ? 'From the live job feed' : 'Sample listing') + '</span></div>' +
      '<h2 id="dr-title">' + esc(j.title) + '</h2><p style="margin:0;font-size:19px">' + esc([j.company, j.location].filter(Boolean).join(' · ')) + '</p>' +
      '<dl>' + rows.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + esc(r[1]) + '</dd>'; }).join('') + '</dl>' +
      (j.note ? '<p style="margin:0;padding:14px;background:var(--tint);color:var(--on-bright)"><b>Note:</b> ' + esc(j.note) + '</p>' : '') +
      (intern ? '<p class="muted" style="margin:0">' + T('Open roles|Job details › Internship credit note', 'Internships may count for course credit: up to 4 credit hours, graded S/U, with a faculty supervisor. Submit your proposal before you start.') + '</p>' : '') +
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
    var pages = [['Home', 'home'], ['Open roles', 'jobs'], ['Internship credit', 'credit'], ['Fairs & events', 'events'], ['Portfolio', 'portfolio'], ['Resume', 'resume'], ['Career advising', 'advising'], ['Pathways', 'pathways'], ['Employers', 'employers'], ['Community partners', 'community'], ['Alumni', 'alumni'], ['Workshops', 'workshops'], ['Guest speakers', 'speakers'], ['Exhibitions', 'exhibitions'], ['Portfolio reviews', 'reviews'], ['Field trips', 'field-trips'], ['Illinois Design Expo', 'expo'], ['Partner with us', 'partners'], ['Contact', 'contact']];
    var has = function (s) { return !q || q.split(/\s+/).every(function (w) { return s.toLowerCase().indexOf(w) > -1; }); };
    palItems = [];
    var groups = [
      ['Do something', matchIntents(q).slice(0, q ? 6 : 5).map(function (it) { return { t: it[0], k: it[2].toUpperCase(), go: function () { go(it[1], it[3] || ''); } }; })],
      ['Pages', pages.filter(function (p) { return has(p[0]); }).slice(0, q ? 5 : 0).map(function (p) { return { t: p[0], k: 'PAGE', go: function () { go(p[1]); } }; })],
      ['Open roles', q ? JOBS.filter(function (j) { return has(j.title + ' ' + j.company + ' ' + j.location); }).slice(0, 4).map(function (j) { return { t: j.title + ' · ' + j.company, k: TAGL[j.disc], go: function () { if (current === 'jobs') openDrawer(j.id); else location.href = routeUrl('jobs') + '?q=' + encodeURIComponent(j.title); } }; }) : []],
      ['Events', q ? EVENTS.filter(function (e) { return has(e.t + ' ' + e.loc); }).slice(0, 3).map(function (e) { return { t: e.t, k: e.mon + ' ' + e.day, go: function () { go('events'); } }; }) : []]
    ];
    var html = '';
    groups.forEach(function (g) {
      if (!g[1].length) return;
      html += '<li class="grp" role="presentation">' + g[0].toUpperCase() + '</li>';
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
  /* Tab and Shift+Tab stay inside an open dialog (job details, quick find) until it's closed. */
  function trapTab(e) {
    var box = !$('#pal').hidden ? $('#pal .box') : (!$('#drawer').hidden ? $('#drawer-panel') : null);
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
  on($('#menu-btn'), 'click', function () { var n = $('#nav'), o = !n.classList.contains('open'); n.classList.toggle('open', o); this.setAttribute('aria-expanded', String(o)); this.textContent = o ? 'Close' : 'Menu'; });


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
    'advising.head': ['Career advising|Page label', 'Career advising|Intro'], 'advising.times': ['Career advising|Step 1', 'Career advising|Request sent', 'Career advising|Times unavailable'], 'advising.form': ['Career advising|Step 2', 'Career advising|Form'],
    'pathways.head': ['Pathways|Page label', 'Pathways|Intro'], 'pathways.ladder': ['Pathways|How titles grow', 'Pathways|Search'], 'pathways.programs': ['Pathways|Industries', 'Pathways|Search › Nothing'], 'pathways.strip': ['Pathways|Partner names strip'], 'pathways.buttons': ['Pathways|Buttons'],
    'partners.head': ['Partner with us|Page label', 'Partner with us|Intro'], 'partners.ways': ['Partner with us|Every way in, by time'], 'partners.studios': ['Partner with us|Sponsored studios'], 'partners.levels': ['Partner with us|Partnership levels'],
    'contact.head': ['Contact|Page label', 'Contact|Intro'], 'contact.form': ['Contact|Sent', 'Contact|Write to us', 'Contact|Form'],
    'expo.head': ['Illinois Design Expo|Page label', 'Illinois Design Expo|Intro'], 'expo.banner': ['Illinois Design Expo|Banner', 'Illinois Design Expo|At a glance'], 'expo.day': ['Illinois Design Expo|How it runs'],
    'expo.students': ['Illinois Design Expo|Students'], 'expo.employers': ['Illinois Design Expo|Employers'], 'expo.posted': ['Illinois Design Expo|Stay posted'],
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
    SEC_KEYS[p + '.involved'] = [g];
  });
  var GUIDE_SLOT = false, STEP_TOTAL = 0;
  function editorApi() {
    return {
      sections: SEC_LIST.map(function (x) { return { id: x.id, title: x.title, page: x.page, multiple: x.multiple, extra: x.extra }; }),
      keys: SEC_KEYS,
      render: function (id, o) {
        o = o || {}; // KEYLOG keeps the entries made while this copy loaded (examples, step lists): their markers point at them
        if (CI.page && CI.page.raw != null) CI.page.title = mark(CI.page.raw, '@title', null, CI.page.raw);
        PAGE_NUM = PAGE_NUMS[o.page] || ''; SEC_N = (o.num || 1) - 1; HOME_N = SEC_N; GUIDE_SLOT = !!o.slot;
        var html = SEC[id] ? SEC[id].fn({ s: id, t: CI.text || {} }) : '';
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
      art: function (kind, n) { return pgArt(kind, n); },
      artKinds: function () { var seen = {}; return (pgArt0.toString().match(/case ?["']([a-z0-9]+)["']/g) || []).map(function (m) { return m.replace(/^case ?["']|["']$/g, ''); }).filter(function (k) { if (seen[k]) return false; seen[k] = 1; return true; }); },
      pgPages: function (prog) { var P = G.PGP[prog] || G.PGP.id, n = { head: 'Opening page', grid: 'Contents', cover: 'Project cover', outcome: 'Outcome', about: 'About', end: 'Closing page' }; P.stages.forEach(function (st) { n[st[0]] = G.plainName(st[1]); }); return n; },
      exHtml: function (prog, k) { var P = RGP[prog] || RGP.id, e = P.ex[k] || P.ex[0]; return e[1].map(function (p) { return p[0] ? '<span class="seg s' + p[0] + '">' + esc(p[1]) + '</span>' : esc(p[1]); }).join(''); },
      resumeLayout: function (prog, all) { var keep = CI.resumeLayout; CI.resumeLayout = all || {}; var L = G.rsLayout(prog); CI.resumeLayout = keep; return L; },
      pgFit: pgFit,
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
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { moveInd($('#fair-tabs')); moveInd($('#pf-tabs')); });
  return null;
};
if (!window.CI_EDITOR) window.CI_SITE(window.CI);
