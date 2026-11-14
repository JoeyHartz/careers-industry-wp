/*! Careers & Industry theme: site script. Adapted from the Careers & Industry site prototype. */

window.CI_SITE = function (CI_IN) {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var FINE = window.matchMedia && matchMedia('(pointer: fine)').matches;
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  /* Links from feeds and saved content: only web, mail, phone, in-page and same-site addresses (never javascript: or data:). */
  function safeUrl(u) { u = String(u == null ? '' : u).trim(); return /^(https?:\/\/|mailto:|tel:|#|\/(?!\/)|\?)/i.test(u) || (u && !/^[a-z][a-z0-9+.-]*:/i.test(u) && u.indexOf('//') !== 0) ? u : ''; }
  var ARR = '<span class="arr" aria-hidden="true">→</span>';
  /* WordPress bridge: page URLs, REST endpoints and live data, printed by the theme (inc/data.php). */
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
      var get = function (u) { return fetch(u, { cache: 'no-cache' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); };
      (REST ? get(REST + 'jobs') : Promise.reject()).catch(function () { return get(FEED); })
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
    return '<div class="marquee"' + (style ? ' style="' + style + '"' : '') + ' aria-label="' + esc(label + PARTNERS.join(', ')) + '"><div class="marquee-track" aria-hidden="true">' + track + '</div></div>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
        '<div class="cd" id="cd" aria-label="Time until the fair"><div><b id="cd-d">0</b><span>DAYS</span></div><div><b id="cd-h">0</b><span>HOURS</span></div><div><b id="cd-m">0</b><span>MINUTES</span></div><div><b id="cd-s">0</b><span>SECONDS</span></div></div>' +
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
    var ms = Math.max(0, FAIR_TS - Date.now());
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
      pgSection() +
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
      rgSection() +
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
    if (!ok) { var b = $('.field.bad input', f); if (b) b.focus(); return; }
    var sb = $('#confirm'), rc = sb.getBoundingClientRect();
    sb.disabled = true; sb.classList.add('busy');
    api('advising/request', { method: 'POST', body: { ts: ADV_SEL.ts, name: name, email: email, major: $('#bk-major').value, year: $('#bk-year').value, topic: ADV_SEL.topic, format: ADV_SEL.format, notes: $('#bk-notes').value, website: $('#bk-web').value } })
      .then(function (d) { ADV_DONE = { when: d.when || slotLabel(), first: d.first || name.split(/\s+/)[0] }; render('advising'); burst(rc.left + rc.width / 2, Math.min(rc.top, innerHeight * .4)); toast('<b>Request sent.</b> Check your email.'); })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        if (fl) { if (fl.name) bad('bf-name', fl.name); if (fl.email) bad('bf-email', fl.email); if (fl.topic && te) te.textContent = fl.topic; }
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
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
    }).join('');
    var tl = PROJ_STEPS.map(function (s, i) { return '<div class="tstep" style="--i:' + i + '"><span class="eyebrow">' + esc(s[0]) + '</span><b>' + esc(s[1]) + '</b><span class="muted small">' + esc(s[2]) + '</span></div>'; }).join('');
    var lists = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-top:32px">' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners provide, heading', 'Partners provide') + '</b>' + TD('Partner with us|Sponsored studios › Partners provide', ['A design brief and point of contact', 'Kickoff, midterm, and final review participation', 'A project gift supporting materials and prototyping'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div>' +
      '<div><b class="eyebrow" style="color:var(--ink)">' + T('Partner with us|Sponsored studios › Partners receive, heading', 'Partners receive') + '</b>' + TD('Partner with us|Sponsored studios › Partners receive', ['10–16 student concepts with research documentation', 'Final presentation and process book', 'Early access to students for recruiting'], 'One per line').map(function (x) { return '<div style="padding:10px 0;border-top:1px solid var(--ink)">' + x + '</div>'; }).join('') + '</div></div>';
    var projs = PROJECTS.map(function (p) { return '<figure class="proj" style="margin:0">' + art(p[2]) + '<figcaption style="padding-top:10px"><b class="serif" style="display:block;font-size:20px">' + esc(p[0]) + '</b><span class="small muted">' + esc(p[1]) + '</span></figcaption></figure>'; }).join('');
    var tiers = TIERS.map(function (t) { return '<div class="tier ' + t[4] + '"><span class="eyebrow" style="color:inherit">' + esc(t[1]) + '</span><strong>' + esc(t[0]) + '</strong><span>' + esc(t[2]) + '</span>' + t[3].map(function (b) { return '<div class="li">' + esc(b) + '</div>'; }).join('') + '<button class="btn" type="button" data-action="inquire" data-interest="Sponsorship / giving" style="margin-top:auto;align-self:flex-start">' + T('Partner with us|Partnership levels › Button', 'Discuss this level') + ' ' + ARR + '</button></div>'; }).join('');
    return split(SN(), T('Partner with us|Sponsored studios › Heading', 'Sponsored <i>studios</i>'), '<p class="muted" style="margin:0 0 20px;font-weight:600">' + T('Partner with us|Sponsored studios › Eyebrow (dates)', 'Proposals due Apr 1 / Nov 1') + '</p>' + '<div class="timeline" id="timeline"><span class="tl" aria-hidden="true"><span></span></span>' + tl + '</div>' + lists + '<div class="projects">' + projs + '</div>');
  });
  SECTION('partners.levels', 'Partnership levels', function () {
    var cards = WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + ';min-height:230px;border:1px solid var(--ink);box-shadow:0 -10px 28px rgba(19,41,75,.16)"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3 style="font-size:clamp(32px,3.4vw,48px)">' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + ARR + '</button></article>';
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
    return '<div class="wrap"><div class="split"><aside><p class="eyebrow">' + SN() + '</p><h2>' + T('Contact|Write to us › Heading', 'Write <i>to us</i>') + '</h2><p class="muted" style="margin:0">' + T('Contact|Write to us › Text', 'Students, partners and alumni all start here.') + '</p>' + (SITE && SITE.email ? '<div class="copy"><code id="email-text">' + esc(SITE.email) + '</code><button class="chip" type="button" data-action="copy">Copy</button></div>' : '') + '</aside>' + '<form class="body" id="inq" novalidate style="display:flex;flex-direction:column;gap:22px">' + '<div><span class="eyebrow" style="color:var(--ink);display:block;margin-bottom:10px">' + T('Contact|Form › Interest question', 'I’m interested in') + '</span><div class="int" role="group" aria-label="Interest">' + chips + '</div></div>' + '<div class="form-grid"><div class="field" id="f-name"><label for="in-name">Name *</label><input id="in-name" name="name" type="text" autocomplete="name" value="' + esc(ME ? ME.name : '') + '"><span class="err" aria-live="polite"></span></div><div class="field"><label for="in-org">Organization</label><input id="in-org" name="org" type="text" autocomplete="organization"><span class="err"></span></div></div>' + '<div class="field" id="f-email"><label for="in-email">Email *</label><input id="in-email" name="email" type="email" autocomplete="email" value="' + esc(ME ? ME.email : '') + '"><span class="err" aria-live="polite"></span></div>' + '<div class="field"><label for="in-msg">Message <span class="hint" id="hint">' + esc(HINTS[S.interest] || '') + '</span></label><textarea id="in-msg" name="msg" rows="5"></textarea></div>' + '<div class="hp" aria-hidden="true"><label for="in-web">Leave this empty</label><input id="in-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>' + '<button class="btn hot big magnetic" type="submit" style="align-self:flex-start;min-height:60px">' + T('Contact|Form › Button', 'Send inquiry') + ' ' + ARR + '</button></form></div></div>';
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
      host: ['Industry partners and alumni can teach a session on a skill students need: interviewing, pricing freelance work, presenting a portfolio.', 'Offer a workshop', 'Other'], hostH: 'Teach a <i>workshop</i>' }, {hide: ['kind', 'title', 'aud'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    speakers: TD('Event pages|Guest speakers', { kind: 'speaker', title: 'Guest Speakers', aud: 'For students', lede: 'Designers, alumni and industry leaders talk about their work, their paths, and what they look for in new designers.',
      none: 'No talk on the calendar yet',
      expect: [['Format', 'A talk or panel, with time for questions.'], ['Speakers', 'Alumni, industry partners and visiting designers.'], ['Open to', 'Graphic Design and Industrial Design students.'], ['Recordings', '[TBA]']],
      host: ['Alumni and partners: tell students what your work is really like. In person or online.', 'Offer a talk', 'Mentoring (alumni)'], hostH: 'Give a <i>talk</i>' }, {hide: ['kind', 'title', 'aud'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    exhibitions: TD('Event pages|Exhibitions', { kind: 'exhibition', title: 'Exhibitions', aud: 'Students & partners', lede: 'Showcases, open studios and senior shows where students present their work, and where partners meet them before they graduate.',
      none: 'No exhibition on the calendar yet',
      expect: [['For students', 'Show finished and in-progress work to faculty, classmates and industry guests.'], ['For partners', 'See student work first-hand and meet the people who made it.'], ['Where', 'On campus: studios, the Art & Design Building and Krannert Art Museum.']],
      gallery: true,
      host: ['Sponsor a show, host work in your space, or bring your team to an opening.', 'Support an exhibition', 'Sponsorship / giving'], hostH: 'Show <i>with us</i>' }, {hide: ['kind', 'title', 'aud', 'gallery'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    reviews: TD('Event pages|Portfolio reviews', { kind: 'review', title: 'Portfolio Reviews', aud: 'For students', lede: 'Get feedback on your portfolio from faculty and visiting designers, at review nights and in one-on-one appointments.',
      none: 'No review night on the calendar yet',
      expect: [['Format', 'Short one-on-one slots with a reviewer. Sign up for a time.'], ['Bring', 'Your portfolio on a laptop or tablet, or printed, plus your resume.'], ['Before', 'Work through the guide for your program and the resume guide.']],
      oneOnOne: true,
      host: ['Alumni and industry designers: join a review night and give students honest, specific feedback before they meet employers.', 'Volunteer as a reviewer', 'Mentoring (alumni)'], hostH: 'Be a <i>reviewer</i>' }, {hide: ['kind', 'title', 'aud', 'oneOnOne'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'}),
    'field-trips': TD('Event pages|Field trips', { kind: 'trip', title: 'Field Trips', aud: 'For students', lede: 'Visits to design studios and companies, to see how design work happens day to day and who does it.',
      none: 'No trip on the calendar yet',
      expect: [['How', 'Travel together with faculty. Each listing gives the departure time and place.'], ['Where', 'Design studios and companies, starting with Chicago. More destinations [TBA].'], ['Cost', '[TBA]']],
      host: ['Open your studio or office for an afternoon: a short tour, a look at real projects, and time for students to ask questions.', 'Host a visit', 'Recruiting'], hostH: 'Host a <i>visit</i>' }, {hide: ['kind', 'title', 'aud'], aud: 'Page label', lede: 'Intro', none: 'When nothing is scheduled', expect: ['Topic', 'Detail'], host: ['Get involved text', 'Button label', 'Contact form topic'], hostH: 'Get involved heading'})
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


  /* ================= RESUME GUIDE (click-through, built from the resume workshop) ================= */
  // Example resumes per program. Names, numbers and companies are illustrative.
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
  function tpl(t, P, F) {
    if (EDIT) return String(t == null ? '' : t); // the editor shows {tokens} and [pdf: …] as written, so they can be edited
    var c = { pdf: F === 'pdf', web: F !== 'pdf', degrees: !!(P && P.edu && P.edu.length > 1), exhibitions: !!(P && P.pubT === 'Exhibitions') };
    return String(t == null ? '' : t).replace(/(.?)\[(pdf|web|degrees|exhibitions):\s?([^\]]*)\]/g, function (m, pre, k, x) {
      if (!c[k]) return pre;
      return pre + (pre && !/[\s>(]/.test(pre) && /^[^\s<.,;:)]/.test(x) ? ' ' : '') + x;
    }).replace(/\{(\w+)\}/g, function (m, k) { return k === 'arrow' ? ARR : (P && (typeof P[k] === 'string' || typeof P[k] === 'number') ? P[k] : m); });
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
    { n: 'Get feedback', h: 'Get a <i>second look</i>', secs: ['all'], done: true, body: ['<p>Before you send it:</p>', '<ul class="rg-check"><li>Save it as a PDF named <b>Firstname-Lastname-Resume.pdf</b></li><li>Keep it to one page</li><li>Tailor a version to each posting</li></ul>', '<p>Want help? Bring it to a Portfolio Review Night, or email <a class="link" href="mailto:jhartz4@illinois.edu">jhartz4@illinois.edu</a> to set up a meeting.</p>'] }
  ], {_: {hide: ['secs', 'focus', 'obb', 'done'], n: 'Step name', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: ['Highlight (code)', 'Label']}});  var RG_ORDER = ['header', 'education', 'experience', 'projects', 'publications', 'research', 'awards', 'skills', 'involvement'];
  var RG_B = blockSteps('resume.guide'); if (RG_B) RG = RG_B;
  function exHtml(k) { return rgP().ex[k][1].map(function (p) { return p[0] ? '<span class="seg s' + p[0] + '">' + esc(p[1]) + '</span>' : esc(p[1]); }).join(''); }

  function rgStepHtml(s, i, P) {
    var html = '<p class="eyebrow">' + (i ? T('Resume guide|Step counter', 'Step') + ' ' + i + T('Resume guide|Step counter, “of”', ' of ') + ((STEP_TOTAL || RG.length) - 1) : T('Resume guide|First step eyebrow', 'Resume guide')) + '</p><h3 class="rg-h" id="rg-h' + i + '">' + s.h + '</h3>' + (s.lead ? '<p class="rg-lead">' + s.lead + '</p>' : '') + s.body.map(function (t) { return tpl(t, P); }).join('');
    if (s.ann) html += '<ol class="rg-ann" aria-label="Parts of this section">' + s.ann.map(function (a, k) { return '<li><button type="button" data-ai="' + k + '" data-step="' + i + '"><span class="pin">' + (k + 1) + '</span>' + esc(tpl(a[1], P)) + '</button></li>'; }).join('') + '</ol>';
    if (s.obb) html += '<div class="obb" role="group" aria-label="Example bullet strength">' + P.ex.map(function (e, k) { return '<button type="button" class="chip" data-action="rg-ex" data-k="' + k + '" aria-pressed="' + (S.rgEx === k) + '">' + e[0] + '</button>'; }).join('') + '</div><p class="obb-note" id="obb-note" aria-live="polite"><b>' + P.ex[S.rgEx][0] + ':</b> ' + esc(P.ex[S.rgEx][2]) + '</p>' +
      '<p class="muted small">' + T('Resume guide|Quantify impact › Source note', 'Based on Google’s “X by Y by Z” resume formula.') + '</p>';
    if (s.done) html += '<div class="rg-done">' + (P.pdf ? '<a class="btn" href="resume-template-industrial-design.pdf" target="_blank" rel="noopener">' + T('Resume guide|Last step › Template button', 'Industrial Design template (PDF)') + ' <span aria-hidden="true">↗</span></a>' : '') + '<a class="btn hot magnetic" href="#reviews">' + T('Resume guide|Last step › Button 1', 'Portfolio reviews') + ' ' + ARR + '</a><a class="btn" href="#advising">' + T('Resume guide|Last step › Button 2', 'Book career advising') + ' ' + ARR + '</a><a class="btn" href="#jobs">' + T('Resume guide|Last step › Button 3', 'Browse open roles') + ' ' + ARR + '</a></div>';
    return html;
  }
  function rgSection() {
    if (GUIDE_SLOT) return '<div class="ci-slot"></div>';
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
    $('#rg-count').textContent = i === 0 ? 'Start · ' + (RG.length - 1) + ' steps' : 'Step ' + i + ' of ' + ((STEP_TOTAL || RG.length) - 1);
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
    }),
    gd: TD('Portfolio guide|Branding example', {
      intro: 'Graphic designer working in identity, packaging and editorial design.',
      tiles: [['Hearth &amp; Grain bakery', 'Identity &amp; packaging · 2025', 'pack'], ['Field guide magazine', 'Editorial design · 2025', 'spread'], ['Display typeface', 'Type design · 2024', 'type'], ['Arboretum wayfinding', 'Environmental design · 2024', 'mood'], ['Library awareness campaign', 'Campaign · 2025', 'phone']],
      hero: 'pack', openSplit: true, cat: 'Identity · Packaging · Signage · Social', title: 'Hearth &amp; Grain', tag: 'Baked here. Bagged beautifully.', tools: ['Illustrator', 'InDesign', 'Photoshop', 'Dielines'],
      edu: 'BFA Graphic Design, University of Illinois Urbana-Champaign, 2026', exp: 'Graphic Design Intern, Kettle & Pine Creative · Student Graphic Designer, Campus Recreation', skl: 'Identity, packaging, typography, editorial layout, print production',
      sum: 'Identity and packaging for a neighborhood bakery, designed so its small team can print labels in-house.',
      meta: [['Role', 'Designer'], ['Timeline', '10 weeks, fall 2025'], ['Client', 'Local bakery, 6 staff'], ['Tools', 'Illustrator, InDesign, Photoshop']],
      stages: [
        ['brief', 'The brief', 'Start with the <i>brief</i>',
          ['Explain the brief: the client, the audience, what they needed and what wasn’t working before.', 'List the goals, constraints and deliverables, so the reader can judge the work against them. A big, simple statement page works well here.'],
          { label: 'The brief', blocks: [{ t: 'state', art: 'before', cap: 'Before: handwritten labels and stock bags', text: 'Great bread, forgettable bags.', list: ['Shoppers couldn’t tell products apart on the shelf', 'Labels printed in-house on a desktop printer', '$500 for printing and supplies'] }] },
          [['frames', 'What wasn’t working'], ['text', 'Client and problem'], ['list', 'Goals and constraints']]],
        ['research', 'Research', 'Show your <i>research</i>',
          ['Show what informed the work: audience research, a competitive audit, references and moodboards.', 'Lead with your key finding in large type, then a gallery of references. Say what you took from it, so the research connects to the design.'],
          { label: 'Research', blocks: [{ t: 'stat', num: '7 of 10', pct: 70, text: 'shoppers said packaging helps them choose a bakery item', src: 'Intercept survey of 60 shoppers at 2 farmers markets' }, { t: 'gal', eq: true, items: [['mood', 'Moodboard: hearth, flour, kraft paper'], ['shapes', 'Audit of 15 bakery brands'], ['type', 'Type references']] }] },
          [['stat2', 'The key finding, big'], ['frames', 'Moodboards and audit']]],
        ['concept', 'Concept & sketches', 'Find the <i>idea</i>',
          ['Digitize your sketches and lay them out to show progression: quick thumbnails and word lists flowing into larger, more resolved sketches of the idea. Setting sketches beside the final mark or letterforms shows how far the idea traveled.', 'State the concept in one sentence. It gives every later decision something to answer to.'],
          { label: 'Concept', blocks: [{ t: 'prog', rough: 'msketch', mid: 'msketch', fin: 'msketch', caps: ['Thumbnails', 'Mark sketches', 'Refined mark'] }, { t: 'note', text: 'Concept: the arch of a hearth oven, which doubles as a loaf.' }] },
          [['rough', 'Thumbnails'], ['mid', 'Developing the idea'], ['final', 'Refined concept'], ['note', 'The concept, in one line']]],
        ['explore', 'Explorations', 'Show the <i>directions</i>',
          ['Show 2 or 3 directions you developed, side by side, with type, color and mark explorations.', 'Say why one was chosen, including client or critique feedback, and what you learned from the ones you didn’t pick.'],
          { label: 'Explorations', blocks: [{ t: 'gal', eq: true, items: [['shapes', 'A: Wheat sheaf'], ['type', 'B: Typographic'], ['mark', 'C: Hearth arch (chosen)']] }, { t: 'note', text: 'The wheat direction was cut: it looked like every other bakery in the audit.' }] },
          [['frames', 'Directions, side by side'], ['note', 'Why this one']]],
        ['system', 'The system', 'Build the <i>system</i>',
          ['Show the identity as guideline boards: the mark and its construction, lockups and color variations, a palette with color codes, and type specimens.', 'Boards like these, or a few spreads from your brand guidelines, show you can hand a system to someone else.'],
          { label: 'The system', blocks: [{ t: 'brand', pal: [['#13294B', 'Cast iron', '#fff'], ['#FF5F05', 'Ember', '#13294B'], ['#FFE3D2', 'Crumb', '#13294B'], ['#F8F6F2', 'Flour', '#13294B']], type: ['Fraunces Black · Display', 'Inter Tight · Labels, 7 to 12 pt'] }, { t: 'note', text: 'An arch mark, 2 typefaces, 4 colors and a label template for 18 products, documented in a 16-page guide.' }] },
          [['frames', 'Mark and construction'], ['pal', 'Palette with color codes'], ['type', 'Type specimens'], ['note', 'What’s in the system']]],
        ['apps', 'Applications', 'Show it <i>in use</i>',
          ['Show the system across real touchpoints: packaging, signage, print, social and digital, arranged as a grid of tiles in different sizes.', 'Use realistic mockups at true scale, like a storefront sign next to a person, and photos of produced work when you have them.'],
          { label: 'Applications', blocks: [{ t: 'bento', items: [['wall', 'Storefront sign and window, at true scale', 'w2'], ['phone', 'Instagram templates', 'h2'], ['label', 'Labels and stickers'], ['pack', 'Bread bags and boxes']] }] },
          [['frames', 'Touchpoints, at true scale']]],
        ['prod', 'Production', 'Show it got <i>made</i>',
          ['Show how the work was produced: print specs, paper, press checks, dielines, and templates or handoff to the client.', 'Production shows employers you can take work all the way to the finish.'],
          { label: 'Production', blocks: [{ t: 'split', flip: true, art: 'label', cap: 'Label proofs and dielines', list: ['Built dielines for 3 bag and box sizes', 'Set up label templates the staff print in-house'] }] },
          [['frames', 'Printed pieces'], ['list', 'Specs and handoff']]]
      ],
      fin: 'pack', finCap: 'Bags, boxes and labels for 18 products', stat: '+25%', statL: 'weekend sales of packaged loaves in the first 2 months', reflect: 'Next: a seasonal label series and a wholesale box.',
      bio: 'I design identities, packaging and editorial work with a strong typographic voice.',
      look: 'Looking for graphic design roles at studios and in-house brand teams.',
      count: '3 to 5 deep case studies', rangeTip: 'an identity and packaging project, an editorial piece and a type or campaign project',
      finalTip: 'the finished work in context, and the result',
      webTip: 'Use a site you can update easily, like Cargo, Squarespace, Webflow or Framer'
    }),
    cmf: TD('Portfolio guide|CMF example', {
      intro: 'CMF designer exploring color, material and finish for everyday products.',
      tiles: [['Kettle CMF refresh', 'Sponsored CMF study · 2025', 'kcw'], ['Citrus juicer teardown', 'Reverse engineering · 2024', 'teardown'], ['2026 trend forecast', 'Trend research · 2025', 'mood'], ['Footwear colorways', 'CMF exploration · 2025', 'shapes'], ['Material library', 'Samples · ongoing', 'swatch']],
      hero: 'kdark', title: 'Kettle CMF Refresh', tag: 'Warm metal, soft touch.', tools: ['Teardown', 'Trend research', 'Material sampling', 'Illustrator', 'KeyShot'],
      edu: 'BFA Industrial Design, University of Illinois Urbana-Champaign, 2026', exp: 'CMF Design Intern, Larkspur Home · Shop Assistant, Wood & Metal Shop', skl: 'Trend research, color matching, material sampling, KeyShot, Illustrator',
      sum: 'A CMF refresh of an electric kettle for a home appliance sponsor, from teardown and trend research to a spec sheet ready for production.',
      meta: [['Role', 'CMF designer'], ['Timeline', '8 weeks, fall 2025'], ['Sponsor', 'Home appliance brand'], ['Team', 'Solo']],
      stages: [
        ['teardown', 'Reverse engineering', 'Take it <i>apart</i>',
          ['Start by understanding the product: take it apart, photograph every part laid out, and note how each one is made and finished.', 'A labeled teardown shows a reviewer you understand materials and processes, not only color.'],
          { label: 'Reverse engineering', blocks: [{ t: 'bleed', art: 'teardown', text: '14 parts, 4 materials, 3 finishes.', list: ['Body: injection-molded polypropylene', 'Lid and handle: ABS, high gloss', 'Base: PP with a printed water scale'] }] },
          [['frames', 'Every part, laid out'], ['text', 'What you found'], ['list', 'Materials and processes']]],
        ['trends', 'Trend research', 'Read the <i>trends</i>',
          ['Show the trends that shaped your direction: cultural shifts, materials in fashion and interiors, and what competitors are doing.', 'Group references into 2 or 3 named directions, with a few words each, then say which one you chose and why.'],
          { label: 'Trend research', blocks: [{ t: 'gal', eq: true, items: [['mood', 'Direction 1 · Warm minimalism'], ['mood', 'Direction 2 · Soft industrial'], ['mood', 'Direction 3 · Playful utility']] }, { t: 'note', text: 'Chose warm minimalism: it fit the sponsor’s 2026 kitchen line and tested best with 20 shoppers.' }] },
          [['frames', 'Named trend directions'], ['note', 'The direction you chose, and why']]],
        ['palette', 'Palette', 'Build the <i>palette</i>',
          ['Pull colors from your trend imagery, then name them and give each a code you can match, like Pantone, RAL or hex.', 'Showing where each color came from makes the palette feel earned.'],
          { label: 'Palette development', blocks: [{ t: 'paldev', items: [['mood', 'Kitchen interiors', [['#E9E4DC', 'Oat'], ['#C84500', 'Rust'], ['#13294B', 'Midnight']]], ['shapes', 'Ceramics and glaze', [['#FFE3D2', 'Peach'], ['#FF5F05', 'Ember'], ['#D5DBE5', 'Fog']]], ['mood', 'Brushed metal', [['#D5DBE5', 'Steel'], ['#13294B', 'Ink'], ['#F8F6F2', 'Chalk']]]] }, { t: 'note', text: 'Final palette: Oat, Ember and Midnight, each matched to a Pantone and a RAL reference for the supplier.' }] },
          [['frames', 'Where each color came from'], ['note', 'The final palette']]],
        ['materials', 'Materials & finishes', 'Choose <i>materials</i>',
          ['Show physical samples: materials, textures and finishes, with what each is, how it’s made and why it fits.', 'Photograph real samples when you can. Touch and sheen are hard to render.'],
          { label: 'Materials & finishes', blocks: [{ t: 'mats', items: [['brushed', 'Brushed stainless', 'Body · brushed, clear coat'], ['soft', 'Soft-touch PP', 'Handle · matte, textured'], ['gloss', 'Glazed coating', 'Lid · satin gloss'], ['wood', 'Ash wood', 'Knob · oiled'], ['speckle', 'Recycled PP', 'Base · speckled'], ['matte', 'Powder coat', 'Body option · matte']] }] },
          [['frames', 'Samples, labeled']]],
        ['colorways', 'Colorways', 'Show the <i>colorways</i>',
          ['Apply the palette to the product in a grid of colorways, then narrow to the 2 or 3 you recommend.', 'Keep the views identical, so the only thing changing is color and finish.'],
          { label: 'Colorways', blocks: [{ t: 'cw', art: 'kcw', n: 8, pal: [['#E9E4DC', 'Oat', 'Body'], ['#FF5F05', 'Ember', 'Body, handle'], ['#13294B', 'Midnight', 'Body'], ['#D5DBE5', 'Steel', 'Handle'], ['#C84500', 'Rust', 'Accent']], note: 'Recommended: Oat, Ember and Midnight, chosen in a review with the sponsor’s design team.' }] },
          [['frames', 'Colorways, side by side'], ['pal', 'Palette with codes'], ['note', 'Your recommendation']]],
        ['final', 'Final CMF', 'Show the <i>final</i> design',
          ['Render the final colorways in KeyShot with accurate materials, then add callouts that name the color, material and finish of each part.'],
          { label: 'Final CMF', blocks: [{ t: 'call', art: 'kettle', pts: [[199, 64, 'l', 40, 'Lid · Ember', 'Glazed coating, satin'], [178, 140, 'l', 160, 'Body · Oat', 'Brushed stainless, clear coat'], [263, 120, 'r', 40, 'Handle · Midnight', 'Soft-touch PP, textured'], [230, 172, 'r', 160, 'Base · Oat', 'Recycled PP, speckled']] }] },
          [['frames', 'Each part, called out']]],
        ['spec', 'Spec sheet', 'Hand off a <i>spec sheet</i>',
          ['A CMF spec sheet lists every part with its color code, material, finish and process, ready for a manufacturer.', 'It’s the page that shows you can take CMF all the way to production.'],
          { label: 'CMF spec sheet', blocks: [{ t: 'spec', rows: [['#E9E4DC', 'Body', 'Stainless steel', 'Brushed, clear coat', 'Deep drawn'], ['#FF5F05', 'Lid', 'ABS', 'Glazed coating, satin', 'Injection molded'], ['#13294B', 'Handle', 'Polypropylene', 'Soft-touch, MT-11020 texture', 'Injection molded'], ['#E9E4DC', 'Base', 'Recycled PP', 'Speckled, matte', 'Injection molded'], ['#C84500', 'Knob', 'Ash wood', 'Oiled', 'Turned']] }] },
          [['spec', 'Every part: color, material, finish, process']]]
      ],
      fin: 'kcontext', finCap: 'Final colorways: Oat, Ember and Midnight', stat: 'Top 3 of 18', statL: 'in the sponsor’s final review', reflect: 'Next: test the soft-touch handle for wear after a year of daily use.',
      bio: 'I design color, material and finish for everyday products, from trend research to spec sheets.',
      look: 'Looking for CMF design roles in consumer products.',
      count: '4 to 6 projects', rangeTip: 'a sponsored CMF study, a teardown and a trend forecast',
      finalTip: 'final renders in your recommended colorways, and the result',
      webTip: 'Use a site you can update easily, like Cargo, Squarespace or Adobe Portfolio'
    }),
    mkt: TD('Portfolio guide|Marketing example', {
      intro: 'Designer working in campaigns, social and brand marketing.',
      tiles: [['Refill campaign', 'Campaign · 2025', 'campaign'], ['Desk caddy launch', 'Launch marketing · 2025', 'phone'], ['Bookstore social series', 'Social · 2024', 'grid'], ['Concert series posters', 'Print · 2024', 'ooh'], ['Newsletter redesign', 'Email · 2025', 'email']],
      hero: 'campaign', openSplit: true, cat: 'Campaign · Social · Out of home · Video · Email', title: 'Refill', tag: 'Fill up, not out.', tools: ['Illustrator', 'Photoshop', 'After Effects', 'Figma', 'Meta Ads'],
      edu: 'BFA Graphic Design, University of Illinois Urbana-Champaign, 2026', exp: 'Marketing Design Intern, Northfield Outfitters · Student Graphic Designer, Campus Recreation', skl: 'Campaign design, social, motion, email, analytics',
      sum: 'A campaign to get students using campus water refill stations, across social, posters, video and email.',
      meta: [['Role', 'Designer, campaign lead'], ['Timeline', '8 weeks, spring 2025'], ['Client', 'Campus sustainability office'], ['Tools', 'Illustrator, After Effects, Figma']],
      stages: [
        ['brief', 'Brief & goals', 'Set the <i>goals</i>',
          ['Start with the problem and what success looks like: goals with measurable targets, the budget and the timeline.', 'Clear goals up front make your results page mean something.'],
          { label: 'Brief & goals', blocks: [{ t: 'state', art: 'bottles', cap: 'Before: plastic bottles beside a refill station', text: 'Refill stations everywhere. Plastic bottles anyway.', list: ['Goal: double refill station use in 6 weeks', 'Reach 10,000 students on a $1,200 budget', 'Measured by station counters and social reach'] }] },
          [['frames', 'The problem'], ['text', 'The challenge, in a line'], ['list', 'Goals, budget and measures']]],
        ['audience', 'Audience & insight', 'Know the <i>audience</i>',
          ['Show who you’re talking to: personas or audience segments built from research.', 'Then state the insight the campaign is built on, in one sentence.'],
          { label: 'Audience & insight', blocks: [{ t: 'personas', items: [['The commuter', 'Refills between classes', 'Needs stations on her route'], ['The athlete', 'Drinks 3 bottles a day', 'Needs cold water, fast'], ['The skeptic', 'Buys bottled water', 'Doubts the tap is clean']] }, { t: 'note', text: 'Insight: students already believed refilling was better. They just didn’t know where the stations were.' }] },
          [['frames', 'Audience personas'], ['note', 'The insight']]],
        ['idea', 'Big idea', 'Find the <i>big idea</i>',
          ['State the campaign idea in one line, with the tagline and the key visual that carry it.', 'Show the sketches and alternate lines you tried, so the reader sees how you got there.'],
          { label: 'Big idea', blocks: [{ t: 'prog', rough: 'psketch', mid: 'psketch', fin: 'campaign', caps: ['Thumbnails', 'Key visual sketches', 'Key visual'] }, { t: 'note', text: 'Big idea: put the stations on the map. Every poster doubles as a map pin to the nearest one.' }] },
          [['rough', 'Thumbnails'], ['mid', 'Developing the idea'], ['final', 'The key visual'], ['note', 'The idea, in one line']]],
        ['creative', 'Creative system', 'Build the <i>creative</i>',
          ['Show the campaign look as a system: key visual, headline variations, color and type, and templates that flex across channels.'],
          { label: 'Creative system', blocks: [{ t: 'gal', eq: true, items: [['campaign', 'Key visual'], ['grid', 'Headline series'], ['type', 'Type and color']] }, { t: 'note', text: '6 headlines, one map-pin graphic and templates for 4 formats, so the office can keep posting after launch.' }] },
          [['frames', 'The campaign system'], ['note', 'What’s in it']]],
        ['channels', 'Channels', 'Show it <i>everywhere</i>',
          ['Show the campaign across channels in a grid of mockups at real scale: social, posters, video, email and web.', 'Photos of the real posters on campus beat any mockup.'],
          { label: 'Channels', blocks: [{ t: 'bento', items: [['ooh', 'Posters near stations, at true scale', 'w2'], ['phone', 'Instagram stories', 'h2'], ['video', '15-second video'], ['email', 'Email to residence halls']] }] },
          [['frames', 'Every channel, in context']]],
        ['rollout', 'Rollout', 'Plan the <i>rollout</i>',
          ['A timeline shows how the campaign unfolded: teasers, launch, reminders and wrap-up, by channel.'],
          { label: 'Rollout', blocks: [{ t: 'timeline', items: [['Weeks 1–2', 'Tease', 'Stickers on stations, mystery posts'], ['Week 3', 'Launch', 'Posters, video, email, ads'], ['Weeks 4–5', 'Remind', 'Stories and station check-ins'], ['Week 6', 'Wrap', 'Results post, thank-you email']] }, { t: 'gal', eq: true, items: [['phone', 'Teaser post'], ['ooh', 'Launch posters'], ['video', 'Wrap-up video']] }] },
          [['frames', 'Phases, by week'], ['gal', 'What ran in each']]],
        ['results', 'Results', 'Measure the <i>results</i>',
          ['Report against the goals you set: reach, engagement and the behavior you wanted to change, with a simple chart.', 'Be honest about what didn’t work. It shows you can read data.'],
          { label: 'Results', blocks: [{ t: 'kpi', items: [['2.1×', 'refill station use'], ['14,800', 'students reached'], ['6.2%', 'Instagram engagement'], ['$0.08', 'per student reached']], bars: [28, 31, 49, 60, 57, 66], lab: 'Station refills per day, weeks 1 to 6' }, { t: 'note', text: 'Email underperformed, with a 9% open rate. Next time, residence hall boards instead.' }] },
          [['frames', 'Results against the goals'], ['note', 'What didn’t work']]]
      ],
      fin: 'campaign', finCap: 'Key visual, spring 2025', stat: '2.1×', statL: 'refill station use in 6 weeks', reflect: 'Next: a fall version for new students, and stations added to the campus map app.',
      bio: 'I design campaigns that change what people do, and measure whether they worked.',
      look: 'Looking for marketing design roles at brands and agencies.',
      count: '3 to 5 campaigns or projects', rangeTip: 'a full campaign, a social series and a product launch',
      finalTip: 'the campaign in the world, and the results against your goals',
      webTip: 'Use a site you can update easily, like Cargo, Squarespace, Webflow or Framer'
    }),
    uiux: TD('Portfolio guide|UI/UX example', {
      intro: 'UI/UX designer making everyday services easier to use.',
      tiles: [['Plate, a dining app', 'UI/UX · 2025', 'screen'], ['Library room booking', 'UX research · 2024', 'flow'], ['Clinic check-in flow', 'Internship · 2025', 'wire'], ['Campus design system', 'UI kit · 2025', 'uikit'], ['Accessibility audit', 'Research · 2024', 'map']],
      hero: 'screen', openSplit: true, cat: 'UX research · Interaction · UI · Prototyping', title: 'Plate', tag: 'Know what’s for dinner.', tools: ['Figma', 'FigJam', 'Maze', 'Illustrator'],
      edu: 'BFA Graphic Design, University of Illinois Urbana-Champaign, 2026', exp: 'Product Design Intern, Lumen Software · Student Web Assistant, University Library', skl: 'User research, wireframing, prototyping, Figma, usability testing, accessibility',
      sum: 'A redesign of the campus dining app, so students can check menus, wait times and allergens before they walk over.',
      meta: [['Role', 'UX/UI designer, team of 3'], ['Timeline', '12 weeks, fall 2025'], ['Course', 'Interaction design studio'], ['Tools', 'Figma, FigJam, Maze']],
      stages: [
        ['research', 'Problem & research', 'Find the <i>problem</i>',
          ['Show what you learned before designing: interviews, surveys and a review of the current product, with the key finding in large type.'],
          { label: 'Problem & research', blocks: [{ t: 'stat', num: '8 of 12', pct: 67, text: 'students had walked to a dining hall and left because of the menu or the line', src: 'Interviews with 12 students and a survey of 140', quote: '“I check three places and still guess what’s for dinner.”' }, { t: 'gal', eq: true, items: [['wire', 'Audit of the current app'], ['map', 'Affinity map'], ['journey', 'Current journey']] }] },
          [['stat2', 'The key finding, big'], ['quote', 'In their words'], ['frames', 'Audit and synthesis']]],
        ['personas', 'Personas & journeys', 'Map the <i>experience</i>',
          ['Turn research into personas and a journey map that shows where the experience breaks down.'],
          { label: 'Personas & journeys', blocks: [{ t: 'personas', items: [['The planner', 'Checks menus every morning', 'Needs the week at a glance'], ['The athlete', 'Eats 4 times a day', 'Needs protein and late hours'], ['The careful eater', 'Avoids nuts and dairy', 'Needs allergen labels she trusts']] }, { t: 'gal', items: [['journey', 'Journey map: deciding where to eat']] }] },
          [['frames', 'Personas'], ['gal', 'Journey map']]],
        ['flows', 'Flows & structure', 'Plan the <i>structure</i>',
          ['Show the information architecture and key user flows before any screens: what goes where, and the steps to finish a task.'],
          { label: 'Flows & structure', blocks: [{ t: 'split', art: 'flow', cap: 'User flow: check a menu and the line', text: 'Cut the steps to see tonight’s menu from 6 taps to 2.', list: ['3 core tasks: menus, wait times, allergens', 'Card sorting with 10 students'] }] },
          [['frames', 'User flow'], ['text', 'What it changed'], ['list', 'How you decided']]],
        ['wire', 'Wireframes', 'Sketch the <i>screens</i>',
          ['Show low-fidelity work, from paper sketches to gray-box wireframes, and the layouts you tested and changed.', 'Arrange them to show progression, like sketches in a product portfolio.'],
          { label: 'Wireframes', blocks: [{ t: 'prog', rough: 'wire', mid: 'wire', fin: 'wire', caps: ['Paper sketches', 'Wireframes', 'Tested layout'] }, { t: 'note', text: 'Testers missed the wait time in the list, so it moved into each dining hall’s card.' }] },
          [['rough', 'Paper sketches'], ['mid', 'Wireframes'], ['final', 'The tested layout'], ['note', 'What testing changed']]],
        ['ui', 'Visual design', 'Design the <i>interface</i>',
          ['Show the UI system: color, type, components and states, built so screens stay consistent and accessible.', 'Note contrast and tap-target checks. Reviewers look for them.'],
          { label: 'Visual design', blocks: [{ t: 'gal', items: [['uikit', 'Components and states'], ['type', 'Type scale'], ['shapes', 'Color, checked for contrast']] }, { t: 'note', text: 'Every text color passes WCAG AA contrast, and every tap target is at least 44 px.' }] },
          [['frames', 'Components, type and color'], ['note', 'Accessibility checks']]],
        ['hifi', 'Final screens', 'Show the <i>final screens</i>',
          ['Show the key screens in device mockups, in a grid, with a short label on what each one solves.'],
          { label: 'Final screens', blocks: [{ t: 'bento', items: [['screen', 'Tonight’s menus', 'h2'], ['screen', 'Live wait times'], ['screen', 'Allergen filters'], ['screen', 'Dish details', 'w2']] }] },
          [['frames', 'Key screens, labeled']]],
        ['test', 'Usability testing', 'Test it with <i>people</i>',
          ['Show how you tested the prototype: the tasks, the participants, what failed and what you changed.', 'Report before-and-after numbers when you have them.'],
          { label: 'Usability testing', blocks: [{ t: 'kpi', items: [['8 of 8', 'finished the main task (was 5)'], ['40 s', 'to find tonight’s menu (was 2 min)'], ['4.5 / 5', 'ease-of-use score'], ['3', 'rounds of testing']], bars: [120, 96, 64, 40], lab: 'Seconds to find tonight’s menu, by round' }, { t: 'note', text: 'Round 2 found the allergen filter hidden in a menu. It moved to the top of every list.' }] },
          [['frames', 'Before and after'], ['note', 'What testing changed']]]
      ],
      fin: 'screen', finCap: 'Final app, 14 screens', stat: '40 s', statL: 'to find tonight’s menu, down from 2 minutes', reflect: 'Next: test with dining staff, who update the menus.',
      bio: 'I design digital products by testing them early and often with the people who use them.',
      look: 'Looking for UX/UI and product design roles.',
      count: '3 or 4 case studies', rangeTip: 'an app or site redesign, a research-heavy project and a design system',
      finalTip: 'the final screens and the measured improvement',
      webTip: 'Use a site you can update easily, like Framer, Webflow or Squarespace, and link live prototypes'
    }),
    svc: TD('Portfolio guide|Service Design example', {
      intro: 'Service designer working on public spaces and community systems.',
      tiles: [['Bike parking, rethought', 'Service design · 2025', 'plan'], ['Community energy literacy', 'Nonprofit partner · 2025', 'workshop'], ['Clinic text check-in', 'Internship · 2025', 'map'], ['Home energy decisions', 'Senior studio · 2025', 'shapes'], ['Volunteer handbook', 'Pro bono · 2025', 'story']],
      hero: 'plan', title: 'Bike parking, rethought', tag: 'The right spot, made the easy spot.', tools: ['Field observation', 'Co-design', 'Miro', 'Figma'],
      edu: 'BFA Graphic Design, University of Illinois Urbana-Champaign, 2026', exp: 'Service Design Intern, Prairie Line Health · Student Graphic Designer, Campus Recreation', skl: 'Design research, service design, systems mapping, facilitation', sum: 'Rethinking bike parking outside three busy campus buildings, with the people who use and maintain it.',
      meta: [['Role', 'Lead researcher, designer'], ['Timeline', '10 weeks, fall 2025'], ['Team', '2 classmates, facilities staff'], ['Methods', 'Fieldwork, co-design, pilots']],
      stages: [
        ['context', 'Context & question', 'Frame the <i>question</i>',
          ['Set up the context: what’s happening, who it affects and why it matters. A full-page photo of the situation, with your question on top, is a strong opener.', 'State your research question. It shows the project was driven by inquiry, not a solution you had in mind.'],
          { label: 'Context', blocks: [{ t: 'bleed', art: 'plan', text: 'Bikes blocked ramps and doorways at three buildings, putting wheelchair users and delivery staff at risk.', quote: 'What makes people park where they shouldn’t?' }] },
          [['frames', 'The situation'], ['text', 'Context'], ['quote', 'Research question']]],
        ['stake', 'Stakeholders', 'Map who’s <i>involved</i>',
          ['Show everyone who has a stake: the people affected, the people who decide and the partners you worked with.', 'Note how you handled consent and ethics, especially when working with vulnerable groups.'],
          { label: 'Stakeholders', blocks: [{ t: 'split', art: 'stake', cap: 'Stakeholder map', list: ['Riders, facilities staff, disability services and delivery drivers', 'Consent for every interview; no faces in photos'] }] },
          [['frames', 'Stakeholder map'], ['list', 'Partners and ethics']]],
        ['field', 'Fieldwork', 'Show your <i>methods</i>',
          ['Say what you did, where and with how many people: observation, interviews, surveys, diary studies.', 'A gallery of photos and artifacts from the field makes research tangible. Blur faces and leave out names.'],
          { label: 'Fieldwork', blocks: [{ t: 'gal', items: [['map', 'Parking behavior, 2 weeks'], ['plan', 'Counts at 3 sites'], ['workshop', 'Interviews with staff']] }, { t: 'list', list: ['Interviewed 18 riders and 6 staff', 'Counted bikes 4 times a day'] }] },
          [['frames', 'From the field'], ['list', 'Methods and numbers']]],
        ['synth', 'Synthesis', 'Make <i>sense</i> of it',
          ['Show how you got from data to insight: affinity mapping, journey maps and systems maps.', 'Lead with 2 to 4 clear insights, supported by quotes and evidence.'],
          { label: 'Synthesis', blocks: [{ t: 'split', art: 'journey', cap: 'Rider journey map', quote: '“The racks are full by 9, so I lock to the railing.”', text: '3 insights: racks fill early, they’re out of sight, and the railing is closest to the door.' }] },
          [['frames', 'Maps'], ['quote', 'Evidence'], ['text', 'Key insights']]],
        ['frame', 'Opportunities', 'Frame the <i>opportunity</i>',
          ['Turn insights into opportunities, like “how might we” questions, design principles or criteria.', 'This is where your thinking shows. A big, simple statement page keeps it short and specific.'],
          { label: 'Opportunity', blocks: [{ t: 'state', flip: true, art: 'hmw', cap: 'The right spot, made the easiest spot', text: 'How might we make the right spot the easiest spot, without adding more racks?', list: ['Closer than the railing', 'Visible from the path', 'Clear for wheelchairs and carts'] }] },
          [['text', 'How might we'], ['list', 'Design principles'], ['frames', 'The opportunity, sketched']]],
        ['codesign', 'Co-design & ideation', 'Design <i>with</i> people',
          ['Show how the people affected shaped the ideas: workshops, concept testing and storyboards.', 'Say who took part and what changed because of their input.'],
          { label: 'Co-design', blocks: [{ t: 'gal', items: [['workshop', '5 co-design sessions'], ['story', 'Storyboard: arriving at 8:55'], ['map', 'Sorting concepts']] }] },
          [['frames', 'Sessions and concepts']]],
        ['pilot', 'Prototypes & pilots', 'Test it in the <i>real world</i>',
          ['Show how you tested ideas in context: service prototypes, pilots, and what you measured.', 'Include what didn’t work. Changing course based on evidence is a strength.'],
          { label: 'Pilots', blocks: [{ t: 'bleed', art: 'plan', cap: 'Pilot layout at the Art & Design Building', text: 'A 3-week pilot moved existing racks closer to doors and painted keep-clear zones.' }, { t: 'note', text: 'The first idea, more racks, only moved the problem. Placement mattered more than count.' }] },
          [['frames', 'The pilot'], ['note', 'What changed course']]],
        ['impl', 'Implementation', 'Plan what <i>comes next</i>',
          ['Show how the work lives on: who adopted it, the handoff, a roadmap or recommendations.', 'Good service design thinks past launch: who maintains it, and who might be left out.'],
          { label: 'Implementation', blocks: [{ t: 'split', flip: true, art: 'road', cap: 'Rollout roadmap', text: 'Facilities adopted the layout for 5 more buildings, with a one-page guide for crews.' }] },
          [['frames', 'Roadmap'], ['text', 'Adoption and handoff']]]
      ],
      fin: 'plan', finCap: 'New rack layouts and signs at 3 buildings', stat: '70%', statL: 'fewer reports of bikes blocking ramps and doorways', reflect: 'Next: check winter behavior, when fewer, different riders park.',
      bio: 'I research and design services with the communities they affect, and measure whether they work.',
      look: 'Looking for service design and design research roles.',
      count: '3 or 4 projects shown in depth', rangeTip: 'a community partnership, a research project and a pilot you ran',
      finalTip: 'what changed for people, the evidence for it',
      webTip: 'Use a site you can update easily, like Cargo, Squarespace, Webflow or Framer'
    })
  };
  var PG_TYPES = TD('Portfolio guide|Design types', [['id', 'Product Design', 'Product'], ['cmf', 'CMF', 'CMF'], ['gd', 'Branding', 'Branding'], ['mkt', 'Marketing', 'Marketing'], ['svc', 'Service Design', 'Service'], ['uiux', 'UI/UX', 'UI/UX']], ['Code (don’t change)', 'Name', 'Short name']);
  function pgK() { return PGP[S.pgType] ? S.pgType : (PGP[S.rgProg] ? S.rgProg : 'id'); }
  function pgP() { return PGP[pgK()]; }
  // a kettle drawn in the 300 x 200 art space: body, lid, handle, spout and base
  function kettleG(body, acc, base, hand) {
    return '<rect x="96" y="166" width="108" height="14" rx="5" fill="' + base + '" stroke="#13294B" stroke-opacity=".15"/><path d="M120 84L94 74l20 30z" fill="' + body + '" stroke="#13294B" stroke-opacity=".15"/><path d="M112 166L120 74Q150 62 180 74L188 166Z" fill="' + body + '" stroke="#13294B" stroke-opacity=".15"/><path d="M122 74Q150 54 178 74z" fill="' + acc + '"/><rect x="143" y="52" width="14" height="9" rx="3" fill="' + acc + '"/><path d="M186 88h14q14 0 14 14v40q0 14-14 14h-10" fill="none" stroke="' + (hand || acc) + '" stroke-width="10" stroke-linecap="round"/><rect x="132" y="102" width="6" height="46" rx="3" fill="#fff" fill-opacity=".35"/>';
  }
  function pgF() { return S.pgFmt === 'pdf' ? 'pdf' : 'web'; }

  // image placeholders drawn from the brand shapes, until real work is photographed
  function pgArt(kind, n) {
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

  // the example portfolio, laid out like a product booklet or an editorial magazine:
  // full-bleed images with text on top, galleries of versions, sketch progressions, splits and statement pages
  function pgDoc(P, F) {
    var keys = ['lead', 'range', 'relevant', '', 'ongoing'], pg = 0;
    var sec = function (key, inner, cls, proj) { pg++; return '<section class="rd-sec' + (cls ? ' ' + cls : '') + '" data-sec="' + key + '" data-folio="' + (pg > 1 ? T('Portfolio guide|Example pages › Your name in page footers', 'Your Name · ') + (proj ? '01 ' + P.title : 'Portfolio') + ' · ' + String(pg).padStart(2, '0') : '') + '">' + inner + '</section>'; };
    var last = String(4 + P.stages.length).padStart(2, '0');
    var donut = function (pct) { var r = 15.9, c = 2 * Math.PI * r; return '<svg class="st-donut" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="' + r + '" fill="none" stroke="#D5DBE5" stroke-width="6"/><circle cx="20" cy="20" r="' + r + '" fill="none" stroke="#FF5F05" stroke-width="6" stroke-dasharray="' + (c * pct / 100).toFixed(1) + ' ' + c.toFixed(1) + '" transform="rotate(-90 20 20)"/></svg>'; };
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
          var wn = function (kd, q) { return kd === 'wire' ? q + 100 : q; };
          var r = ''; for (var k = 0; k < 12; k++) r += '<span class="sk-r">' + pgArt(b.rough, wn(b.rough, k)) + '</span>';
          out += '<div class="pd-sk"><svg class="sk-flow" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="M30 36C36 44 30 52 26 58M40 70C46 64 48 56 52 50" fill="none" stroke="#FF5F05" stroke-width=".6" stroke-dasharray="1.6 1.6" vector-effect="non-scaling-stroke"/></svg>' +
            '<div class="sk-g sk-rough" data-k="rough">' + r + '<p>' + b.caps[0] + '</p></div>' +
            '<div class="sk-g sk-mid" data-k="mid"><span class="sk-m">' + pgArt(b.mid, wn(b.mid, 1)) + '</span><span class="sk-m">' + pgArt(b.mid, wn(b.mid, 2)) + '</span><span class="sk-m">' + pgArt(b.mid, wn(b.mid, 3)) + '</span><p>' + b.caps[1] + '</p></div>' +
            '<div class="sk-g sk-final" data-k="final">' + pgArt(b.fin, wn(b.fin, 0)) + '<p>' + b.caps[2] + '</p></div></div>';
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
          out += '<div class="pd-call" data-k="frames"><svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid meet" aria-hidden="true">' + g + ln + '</svg></div>';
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
          out += '<div class="pd-tl" data-k="frames">' + b.items.map(function (p, q) { return '<div><i style="background:' + ['#D5DBE5', '#FF5F05', '#FFE3D2', '#13294B'][q % 4] + '"></i><small>' + p[0] + '</small><b>' + p[1] + '</b><p>' + p[2] + '</p></div>'; }).join('') + '</div>';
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
  var PGP_KEY = { id: 'Portfolio guide|Product Design example', gd: 'Portfolio guide|Branding example', cmf: 'Portfolio guide|CMF example', mkt: 'Portfolio guide|Marketing example', uiux: 'Portfolio guide|UI/UX example', svc: 'Portfolio guide|Service Design example' };
  function pgKeyOf(P) { for (var k in PGP) if (PGP[k] === P) return k; return 'id'; }
  function pgTextSig(el) { var t = el.textContent.replace(/\uE000\d+\uE001|\uE002/g, '').replace(/\s+/g, ' ').trim(), h = 5381; for (var i = 0; i < t.length; i++) h = ((h * 33) ^ t.charCodeAt(i)) >>> 0; return h.toString(36); }
  // the layout for a type and format: its pages by id (defaults, then saved changes and added pages) and their order
  function pgLayData(k, F) {
    if (!PGL_ON) return null;
    var d = PGL_DATA[k]; if (!d) { pgLayLoad(k); return null; }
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
      .then(function (d) { PGL_DATA[k] = d; if (!EDIT && pgK() === k) pgRedraw(); }).catch(function () {});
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
     type (or, if it has none, the first type that does). Their own settings come later (phase 4). */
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
  function pfArt(html) { return String(html).replace(/<i data-art="([a-z0-9]+):(-?\d*)"(?: [^>]*)?><\/i>/g, function (m, kd, n) { return pgArt(kd, n === '' ? undefined : +n); }); }
  function pfHtml(c, wpx) {
    var cap = c.cap ? '<figcaption>' + c.cap + '</figcaption>' : '', st = PF_TEXT[c.st] || PF_TEXT.body, inv = c.inv ? ' pf-inv' : '', al = /^(center|right)$/.test(c.al) ? ' pf-' + c.al : '';
    switch (c.k) {
      case 'text': return '<' + st[0] + ' class="pf pf-text ' + st[1] + inv + al + '">' + (c.html || '') + '</' + st[0] + '>';
      case 'list': return '<ul class="pf pf-list ' + (c.st === 'lead' ? 'pd-lede' : '') + inv + '">' + (Array.isArray(c.items) ? c.items : []).map(function (x) { return '<li>' + x + '</li>'; }).join('') + '</ul>';
      case 'quote': return '<blockquote class="pf pd-quote' + inv + '">' + (c.html || '') + '</blockquote>';
      case 'stat': return '<div class="pf pd-stat pf-stat' + inv + '"><b>' + (c.num || '') + '</b><span>' + (c.html || '') + '</span></div>';
      case 'color': return '<div class="pf pf-color" style="background:' + (PF_COLORS[c.col] || PF_COLORS.tint) + '"></div>';
      case 'smart': return pfSmart(String(c.s || ''));
      case 'art': return '<figure class="pf pf-art">' + pgArt(String(c.art || 'render'), c.n == null ? undefined : +c.n) + cap + '</figure>';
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
      if (pg.own) { if (pg.cls != null) sec.className = 'rd-sec' + (pg.cls ? ' ' + String(pg.cls).replace(/[^\w -]/g, '') : ''); sec.innerHTML = ''; }
      if (!pg.saved && pg.tx && pgTextSig(sec) !== pg.tx) return; // edited wording: the code drawing
      var kids = pg.kids || {}, ok = pg.add || pg.own || Object.keys(kids).every(function (p) { var c = p === '' ? sec : at(sec, p); return c && c.children.length === kids[p]; });
      var els = pg.frames.map(function (f) { return f.c || f.del ? (f.src ? at(sec, f.src) : true) : at(sec, f.src); });
      var nears = pg.frames.map(function (f) { return f.c && !f.src && f.near ? at(sec, f.near) : null; }); // copies sit beside their original
      if (!ok || els.some(function (e, n) { return !e && !(pg.frames[n].c && !pg.frames[n].src); })) return;
      sec.classList.add('lay'); sec.style.height = (+pg.h).toFixed(2) + 'px';
      Object.keys(kids).forEach(function (p) { if (p !== '' && !pg.add) { var x = at(sec, p); if (x) x.classList.add('lay-x'); } });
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
    // PDF page numbers follow the pages as laid out
    var num = 0;
    Array.prototype.forEach.call(body.querySelectorAll(':scope > .rd-sec'), function (s) {
      num++; var fo = s.dataset.folio || ''; if (!fo) return;
      if (fo === 'x') { var prev = s.previousElementSibling; fo = prev && prev.dataset.folio ? prev.dataset.folio : T('Portfolio guide|Example pages › Your name in page footers', 'Your Name · ') + 'Portfolio · 00'; }
      s.dataset.folio = fo.replace(/\d+$/, String(num).padStart(2, '0'));
    });
    return tp.innerHTML;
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
    { k: 'share', n: 'Share it', h: 'Get it <i>ready</i> to send', secs: ['all'], done: true, body: ['<p>Before you send it:</p>', '<ul class="rg-check">[web: <li>{webTip}</li><li>Check it on a phone and in a private browser window</li><li>Test every link, and add alt text to images</li><li>If it’s password-protected, include the password in your application</li>][pdf: <li>Export a compressed PDF under 10 MB for email, and keep a high-resolution version</li><li>Make sure links are clickable and fonts are embedded</li><li>Most student portfolios run 20 to 40 pages; make a shorter version with 2 or 3 projects for applications with a page limit</li><li>Name it <b>Firstname-Lastname-Portfolio.pdf</b></li>]</ul>', '<p>Want feedback? Bring it to a Portfolio Review Night, or email <a class="link" href="mailto:jhartz4@illinois.edu">jhartz4@illinois.edu</a> to set up a meeting.</p>'] }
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
    var html = '<p class="eyebrow">' + (i ? T('Resume guide|Step counter', 'Step') + ' ' + i + T('Resume guide|Step counter, “of”', ' of ') + ((STEP_TOTAL || PG.length) - 1) : T('Portfolio guide|First step eyebrow', 'Portfolio guide')) + '</p><h3 class="rg-h" id="pg-h' + i + '">' + s.h + '</h3>' + (s.lead ? '<p class="rg-lead">' + s.lead + '</p>' : '') + s.body.map(function (t) { return tpl(t, P, F); }).join('');
    if (ann) html += '<ol class="rg-ann" aria-label="Parts of this page">' + ann.map(function (a, k) { return '<li><button type="button" data-ann="' + a[0] + '" data-step="' + i + '"><span class="pin">' + (k + 1) + '</span>' + esc(tpl(a[1], P, F)) + '</button></li>'; }).join('') + '</ol>';
    if (s.done) html += '<div class="rg-done"><a class="btn hot magnetic" href="#reviews">' + T('Portfolio guide|Last step › Button 1', 'Portfolio reviews') + ' ' + ARR + '</a><a class="btn" href="#advising">' + T('Portfolio guide|Last step › Button 2', 'Book career advising') + ' ' + ARR + '</a><a class="btn" href="#resume">' + T('Portfolio guide|Last step › Button 3', 'Resume guide') + ' ' + ARR + '</a></div>';
    return html;
  }
  function pgSection() {
    if (GUIDE_SLOT) return '<div class="ci-slot"></div>';
    var P = pgP(), F = pgF();
    PG = pgSteps(P);
    return '<div class="rg" id="pg">' +
      '<div class="rg-top" id="pg-top"><div class="rg-count"><span class="eyebrow" id="pg-count" aria-live="polite"></span><div class="rg-bar" aria-hidden="true"><span id="pg-bar"></span></div>' +
      '<div class="rg-prog pg-types" role="group" aria-label="Design type">' + PG_TYPES.map(function (t) { return '<button type="button" data-action="pg-prog" data-p="' + t[0] + '" aria-pressed="' + (pgK() === t[0]) + '" title="' + t[1] + '"><span class="pl-l">' + t[1] + '</span><span class="pl-s">' + t[2] + '</span></button>'; }).join('') + '</div>' +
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
    if (!PGP[k] || k === pgK()) return;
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
      var cards = $$('#stack .scard');
      cards.forEach(function (c, i) {
        var next = cards[i + 1]; if (!next) { c.style.transform = ''; c.style.filter = ''; return; }
        var r = next.getBoundingClientRect(), top = parseFloat(getComputedStyle(c).top) || 0;
        var p = Math.min(1, Math.max(0, 1 - (r.top - top) / (innerHeight * .7)));
        c.style.transform = 'scale(' + (1 - .05 * p).toFixed(4) + ')';
        c.style.filter = 'brightness(' + (1 - .12 * p).toFixed(3) + ')';
      });
      var steps = $('#steps');
      if (steps) {
        var sr = steps.getBoundingClientRect(), mid = innerHeight * .6;
        var k = Math.min(1, Math.max(0, (mid - sr.top) / sr.height));
        $('#steps-line').style.transform = 'scaleY(' + k.toFixed(3) + ')';
        $$('.step', steps).forEach(function (s) { s.classList.toggle('lit', s.getBoundingClientRect().top < mid); });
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
  function render(r) {
    current = r;
    var view = $('#view');
    view.innerHTML = V[r]();
    rewriteLinks(view);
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
    if ($('#pg')) renderPG();
    if ($('#sp-grid')) renderSP();
    if ($('#rg')) { renderRG(); var jmp = store.get('ci-rg-jump', null); if (jmp != null) { store.set('ci-rg-jump', null); setTimeout(function () { rgGo(+jmp); }, RM ? 50 : 650); } }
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
    if (!V[r]) { first = false; return; }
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
      case 'rg-go': rgGo(+a.dataset.i); break;
      case 'rg-ex': S.rgEx = +a.dataset.k; $$('#rg .obb .chip').forEach(function (c) { c.setAttribute('aria-pressed', String(+c.dataset.k === S.rgEx)); }); var nt = $('#obb-note'), ex = rgP().ex[S.rgEx]; if (nt) nt.innerHTML = '<b>' + ex[0] + ':</b> ' + esc(ex[2]); rgBullet(); requestAnimationFrame(rgCamera); break;
      case 'rg-prog': rgSetProg(a.dataset.p); break;
      case 'pg-prog': pgSetProg(a.dataset.p); break;
      case 'sp-f': S.spF = a.dataset.f; renderSP(); break;
      case 'pg-go': pgGo(+a.dataset.i); break;
      case 'pg-fmt': pgSetFmt(a.dataset.f); break;
      case 'pg-rs': store.set('ci-rg-jump', 4); go('resume'); break;
      case 'rg-pf': S.pgType = S.rgProg; store.set('ci-pg-type', S.rgProg); go('portfolio'); break;
      case 'rg-copy': copyText($('#rd-b1 .b1t').textContent).then(function () { toast('<b>Copied.</b> Paste it into your resume.'); }); break;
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
    if (!ok) { var b = $('.field.bad input', f); if (b) b.focus(); return; }
    var sb = $('[type=submit]', f), btn = sb.getBoundingClientRect();
    sb.disabled = true; sb.classList.add('busy');
    api('inquiry', { method: 'POST', body: { interest: S.interest, name: name, org: $('#in-org').value.trim(), email: email, msg: $('#in-msg').value, website: $('#in-web').value } })
      .then(function (d) {
        S.sent = { first: d.first || name.split(/\s+/)[0], interest: d.interest || S.interest, email: email };
        render('contact');
        burst(btn.left + btn.width / 2, Math.min(btn.top, innerHeight * .4));
      })
      .catch(function (err) {
        sb.disabled = false; sb.classList.remove('busy');
        var fl = err.data && err.data.data && err.data.data.fields;
        if (fl) { if (fl.name) bad('f-name', fl.name); if (fl.email) bad('f-email', fl.email); }
        else toast('<b>Not sent.</b> ' + esc(err.message || 'Please try again.'));
      });
  });
  function bad(id, msg) { var fld = document.getElementById(id); fld.classList.add('bad'); $('.err', fld).textContent = msg; }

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
  function openPal() { loadFeed(); var p = $('#pal'); p.hidden = false; document.body.style.overflow = 'hidden'; var i = $('#pal-q'); i.value = ''; renderPal(); setTimeout(function () { i.focus(); }, 20); }
  function closePal() { var p = $('#pal'); if (p.hidden) return; p.hidden = true; document.body.style.overflow = ''; }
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
      g[1].forEach(function (it) { var i = palItems.length; palItems.push(it); html += '<li role="presentation"><button type="button" role="option" data-pi="' + i + '"><span>' + esc(it.t) + '</span><span class="kind">' + esc(it.k) + '</span></button></li>'; });
    });
    $('#pal-list').innerHTML = html || '<li class="grp" style="color:var(--slate)">No results. Try “credit”, “fair” or a company name.</li>';
    palIdx = 0; markPal();
  }
  function markPal() { $$('#pal-list [data-pi]').forEach(function (b) { var on = +b.dataset.pi === palIdx; b.classList.toggle('act', on); b.setAttribute('aria-selected', String(on)); if (on) b.scrollIntoView({ block: 'nearest' }); }); }
  on($('#pal-list'), 'click', function (e) { var b = e.target.closest('[data-pi]'); if (!b) return; var it = palItems[+b.dataset.pi]; closePal(); it.go(); });
  on($('#pal-list'), 'mousemove', function (e) { var b = e.target.closest('[data-pi]'); if (b && +b.dataset.pi !== palIdx) { palIdx = +b.dataset.pi; markPal(); } });
  on(document, 'keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if ($('#pal').hidden) openPal(); else closePal(); return; }
    if (e.key === '/' && !/INPUT|TEXTAREA/.test(document.activeElement.tagName) && $('#pal').hidden) { e.preventDefault(); openPal(); return; }
    if (e.key === 'Escape') { closePal(); closeDrawer(); return; }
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
        var html = kind === 'resume' ? rgDoc(RGP[prog] || RGP.id) : pgDocL(PGP[prog] || PGP.id, fmt === 'pdf' ? 'pdf' : 'web');
        return { html: html, log: KEYLOG };
      },
      progs: function (kind) { return kind === 'resume' ? Object.keys(RGP).map(function (k) { return [k, RGP[k].label]; }) : PG_TYPES.map(function (t) { return [t[0], t[1]]; }); },
      step: function (kind, st, i, total, prog, fmt, exK) {
        STEP_TOTAL = total || 0; if (exK != null) S.rgEx = exK;
        var m = CI.mark ? markDeep(st, '@step', [], st) : st;
        var html = kind === 'resume' ? rgStepHtml(m, i, RGP[prog] || RGP.id) : pgStepHtml(m, i, PGP[prog] || PGP.id, fmt === 'pdf' ? 'pdf' : 'web');
        return { html: html, log: KEYLOG };
      },
      resumeSections: function () { return RS_KEYS.map(function (k) { return [k, RS_NAMES[k]]; }); },
      resumeParts: RS_PARTS,
      rgPins: rgPins, rgPinClear: rgPinClear, rsNorm: rsNorm, log: function () { return KEYLOG; },
      art: function (kind, n) { return pgArt(kind, n); },
      artKinds: function () { var seen = {}; return (pgArt.toString().match(/case ?["']([a-z0-9]+)["']/g) || []).map(function (m) { return m.replace(/^case ?["']|["']$/g, ''); }).filter(function (k) { if (seen[k]) return false; seen[k] = 1; return true; }); },
      pgPages: function (prog) { var P = PGP[prog] || PGP.id, n = { head: 'Opening page', grid: 'Contents', cover: 'Project cover', outcome: 'Outcome', about: 'About', end: 'Closing page' }; P.stages.forEach(function (st) { n[st[0]] = plainName(st[1]); }); return n; },
      exHtml: function (prog, k) { var P = RGP[prog] || RGP.id, e = P.ex[k] || P.ex[0]; return e[1].map(function (p) { return p[0] ? '<span class="seg s' + p[0] + '">' + esc(p[1]) + '</span>' : esc(p[1]); }).join(''); },
      resumeLayout: function (prog, all) { var keep = CI.resumeLayout; CI.resumeLayout = all || {}; var L = rsLayout(prog); CI.resumeLayout = keep; return L; },
      pgEx: function (prog) { var k = PGP[prog] ? prog : 'id'; return { key: PGP_KEY[k], v: JSON.parse(JSON.stringify(PGP[k])) }; },
      processSteps: function (prog) { return (PGP[prog] || PGP.id).stages.map(function (s) { return s[1]; }); },
      defaults: { resume: RG, portfolio: PG_OPEN.concat([{ process: true }], PG_CLOSE) }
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
