/*! Careers & Industry: Site Text editor (Careers & Industry › Site Text). Builds forms from each field's default wording. */
(function () {
  'use strict';
  var DATA = JSON.parse(document.getElementById('ci-text-data').textContent);
  var app = document.getElementById('ci-text-app'), form = document.getElementById('ci-text-form');
  var F = {}; DATA.fields.forEach(function (f) { F[f.k] = f; });
  var edits = {};
  var OPEN = new Set(), SHUT = new Set();          // key -> working value (null = back to the original)
  var group = DATA.group, query = '';

  /* Labels for keys used in the guides and lists, when a field doesn't name its own. */
  var DICT = {
    role: 'Role', co: 'Company', dates: 'Dates', b: 'Bullet points', name: 'Name', sponsor: 'Sponsor or course', date: 'Date', pubT: 'Publications heading', pub: 'Publication or exhibition',
    res: 'Research', link: 'Link', year: 'Year', inv: 'Leadership & volunteer', org: 'Organization', edu: 'Education', uni: 'University', deg: 'Degree', gpa: 'GPA & minor', courses: 'Courses', cert: 'Certification',
    courseTip: 'Course examples ({courseTip})', certTip: 'Certification example ({certTip})', verbs: 'Verbs ({verbs})', freelance: 'Freelance title ({freelance})', awardsTip: 'Award examples ({awardsTip})',
    invTip: 'Involvement examples ({invTip})', skillsTip: 'Skills examples ({skillsTip})', label: 'Name', short: 'Short name', exp: 'Experience', exp2: 'Second experience', proj: 'Project', awards: 'Awards', skills: 'Skills',
    ex: 'Example bullets', pdf: 'Show the PDF template button', intro: 'One-line intro ({intro})', tiles: 'Projects on the contents page', hero: 'Hero picture (code)', title: 'Project title', tag: 'Tagline', tools: 'Tools',
    skl: 'Skills', sum: 'Summary', meta: 'Facts', stages: 'Process steps', blocks: 'Example page blocks', art: 'Picture (code)', text: 'Text', list: 'List', num: 'Big number', pct: 'Percent (for the chart)', src: 'Source',
    quote: 'Quote', eq: 'Equal-size pictures', items: 'Items', rough: 'Rough sketches picture (code)', mid: 'Developed concepts picture (code)', fin: 'Final picture (code)', caps: 'Captions', cap: 'Caption', pts: 'Callouts',
    pal: 'Palette', note: 'Note', rows: 'Table rows', total: 'Total', finCap: 'Final caption', stat: 'Result', statL: 'Result label', reflect: 'Reflection', bio: 'Bio', look: 'Looking for', count: 'How many projects ({count})',
    rangeTip: 'Range examples ({rangeTip})', finalTip: 'Final pages ({finalTip})', webTip: 'Website tip ({webTip})', cat: 'Category line', type: 'Type samples', flip: 'Picture on the right', bars: 'Chart bars', lab: 'Chart label',
    t: 'Block type (code)', n: 'Step name', h: 'Heading', lead: 'Lead (optional)', body: 'Paragraphs', ann: 'Highlights on the example', k: 'Code', aud: 'Page label', none: 'When nothing is scheduled',
    expect: 'What to expect', host: 'Get involved', hostH: 'Get involved heading', go: 'Link label', action: 'Contact form topic', href: 'Goes to', tone: 'Color', v: 'Big number', d: 'Detail'
  };
  var TUPLES = {
    awards: ['Awarder', 'Award', 'Year'], skills: ['Category', 'Skills'], tiles: ['Project', 'Caption', 'Picture (code)'], meta: ['Label', 'Value'],
    stages: ['Code (don’t change)', 'Step name', 'Heading', 'Tips', 'Example page', 'Highlights'], ex: ['Strength', 'Bullet, in highlighted pieces', 'Why'], 'ex.1': ['Highlight (x, y, z or blank)', 'Text'],
    ann: ['Highlight (code)', 'Label'], pal: ['Color', 'Name', 'Use'], rows: ['Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5', 'Column 6'], pts: ['x', 'y', 'Side (l or r)', 'Label y', 'Label', 'Detail'],
    'stages.5': ['Highlight (code)', 'Label'], items: ['Picture (code)', 'Caption', 'Size']
  };
  var HIDE = ['secs', 'focus', 'obb', 'done', 'kind', 'guide', 'gallery', 'oneOnOne', 'openSplit'];
  var GROUP_HELP = {
    'Resume guide': 'In the guide’s paragraphs, {label}, {verbs}, {courseTip} and the like fill in from the program’s example below; {arrow} is an arrow. [degrees: …] shows only when the example lists more than one degree, and [exhibitions: …] only when it lists exhibitions.',
    'Portfolio guide': 'In the steps, {intro}, {count}, {rangeTip}, {finalTip} and {webTip} fill in from the design type’s example below; {arrow} is an arrow. [web: …] shows only for websites and [pdf: …] only for PDFs. Fields marked “code” name a built-in picture or highlight: change them only to another name used elsewhere in the guide.'
  };

  function el(tag, attrs, kids) {
    var e = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) { if (k === 'text') e.textContent = attrs[k]; else if (k.slice(0, 2) === 'on') e.addEventListener(k.slice(2), attrs[k]); else if (attrs[k] != null && attrs[k] !== false) e.setAttribute(k, attrs[k] === true ? '' : attrs[k]); });
    (kids || []).forEach(function (c) { if (c != null) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  var clone = function (v) { return JSON.parse(JSON.stringify(v)); };
  var same = function (a, b) { return JSON.stringify(a) === JSON.stringify(b); };
  var grp = function (k) { return k.split('|')[0]; };
  var lab = function (k) { return k.slice(k.indexOf('|') + 1); };
  var human = function (k) { return DICT[k] || String(k).replace(/([a-z])([A-Z])/g, '$1 $2').replace(/^./, function (c) { return c.toUpperCase(); }); };
  function current(k) { var f = F[k]; return Object.prototype.hasOwnProperty.call(edits, k) ? (edits[k] === null ? f.d : edits[k]) : (f.v != null ? f.v : f.d); }
  function isEdited(k) { var f = F[k]; return Object.prototype.hasOwnProperty.call(edits, k) ? edits[k] !== null && !same(edits[k], f.d) : f.v != null; }
  function dirty() { return Object.keys(edits).filter(function (k) { var f = F[k], saved = f.v != null ? f.v : f.d; return !same(edits[k] === null ? f.d : edits[k], saved); }); }
  /* Entities read more easily as characters; saving turns & back into &amp; for fields that take HTML. */
  var show = function (s, html) { return html ? String(s).replace(/&amp;/g, '&') : String(s); };

  /* Blank copy of a value, for "Add". */
  function blank(v) {
    if (typeof v === 'string') return ''; if (typeof v === 'number') return 0; if (typeof v === 'boolean') return false;
    if (Array.isArray(v)) return v.length && v.every(function (x) { return typeof x !== 'object'; }) && v.length <= 6 ? v.map(blank) : [];
    var o = {}; Object.keys(v || {}).forEach(function (k) { o[k] = HIDE.indexOf(k) > -1 ? v[k] : blank(v[k]); }); return o;
  }

  /* Labels for a value's parts. ctx: { labels, hide, path } */
  function partsLabels(meta) { if (!meta) return null; if (Array.isArray(meta)) return { _: meta }; if (typeof meta === 'object') return meta; return null; }

  /* Draw an editor for value v. set(newValue) stores it; redraw() rebuilds this field. */
  function editor(v, labels, html, set, redraw, keyName, path) {
    path = path || '';
    if (typeof v === 'string') {
      var long = v.length > 70 || /\n/.test(v) || /<(p|ul|li|br)\b/i.test(v);
      var input = long ? el('textarea', { rows: Math.min(10, Math.max(2, Math.ceil(v.length / 90) + (v.match(/\n/g) || []).length)) }) : el('input', { type: 'text' });
      input.value = show(v, html); input.className = 'ci-in';
      input.addEventListener('input', function () { set(input.value); });
      return input;
    }
    if (typeof v === 'number') { var n = el('input', { type: 'number', step: 'any', class: 'ci-in ci-num' }); n.value = v; n.addEventListener('input', function () { set(n.value === '' ? 0 : +n.value); }); return n; }
    if (typeof v === 'boolean') { var c = el('input', { type: 'checkbox' }); c.checked = v; c.addEventListener('change', function () { set(c.checked); }); return el('label', { class: 'ci-check' }, [c, ' Yes']); }
    if (Array.isArray(v)) {
      var itemLabels = labels && (labels._ || (Array.isArray(labels) ? labels : null));
      var scalars = v.every(function (x) { return x === null || typeof x !== 'object'; });
      var allArrays = v.length && v.every(Array.isArray);
      // A fixed set of named parts (a "tuple"): one row per part, no add/remove.
      if (!allArrays && Array.isArray(labels) && labels.length >= v.length && v.length) {
        return el('div', { class: 'ci-obj' }, v.map(function (x, i) {
          var kn = (keyName || '') + '.' + i;
          return row(labels[i] || 'Part ' + (i + 1), editor(x, TUPLES[kn] ? { _: TUPLES[kn] } : null, html, function (nv) { v[i] = nv; set(v); }, redraw, kn, path + '.' + i));
        }));
      }
      var box = el('div', { class: 'ci-list' + (scalars ? ' flat' : '') });
      v.forEach(function (x, i) {
        var sub = Array.isArray(x) ? (Array.isArray(itemLabels) ? itemLabels : TUPLES[keyName] || null) : (itemLabels && typeof itemLabels === 'object' && !Array.isArray(itemLabels) ? itemLabels : null);
        var ctl = el('span', { class: 'ci-ctl' }, [
          el('button', { type: 'button', class: 'button-link', title: 'Move up', 'aria-label': 'Move up', disabled: i === 0, onclick: function () { v.splice(i - 1, 0, v.splice(i, 1)[0]); set(v); redraw(); } }, ['↑']),
          el('button', { type: 'button', class: 'button-link', title: 'Move down', 'aria-label': 'Move down', disabled: i === v.length - 1, onclick: function () { v.splice(i + 1, 0, v.splice(i, 1)[0]); set(v); redraw(); } }, ['↓']),
          el('button', { type: 'button', class: 'button-link ci-del', title: 'Remove', 'aria-label': 'Remove', onclick: function () { if (scalars || confirm('Remove this item?')) { v.splice(i, 1); set(v); redraw(); } } }, ['✕'])
        ]);
        var ed = editor(x, sub, html, function (nv) { v[i] = nv; set(v); }, redraw, keyName, path + '/' + i);
        if (scalars) { box.appendChild(el('div', { class: 'ci-item' }, [ed, ctl])); return; }
        // Longer lists start folded; each item remembers whether you opened it.
        var id = path + '/' + i, open = OPEN.has(id) || (v.length <= 4 && !SHUT.has(id));
        var d = el('details', { class: 'ci-item', open: open }, [el('summary', { class: 'ci-item-h' }, [el('b', { text: itemTitle(x, i) }), ctl]), ed]);
        d.addEventListener('toggle', function () { if (d.open) { OPEN.add(id); SHUT.delete(id); } else { OPEN.delete(id); SHUT.add(id); } });
        box.appendChild(d);
      });
      box.appendChild(el('button', { type: 'button', class: 'button ci-add', onclick: function () { OPEN.add(path + '/' + v.length); v.push(v.length ? blank(v[v.length - 1]) : ''); set(v); redraw(); } }, ['+ Add']));
      return box;
    }
    if (v && typeof v === 'object') {
      var hide = HIDE.concat((labels && labels.hide) || []);
      return el('div', { class: 'ci-obj' }, Object.keys(v).filter(function (k) { return hide.indexOf(k) < 0; }).map(function (k) {
        var l = labels && typeof labels[k] === 'string' ? labels[k] : human(k);
        var subl = labels && labels[k] && typeof labels[k] === 'object' ? labels[k] : (TUPLES[k] ? { _: TUPLES[k] } : null);
        return row(l, editor(v[k], subl, html, function (nv) { v[k] = nv; set(v); }, redraw, k, path + '.' + k));
      }));
    }
    return el('span', { class: 'description', text: '(empty)' });
  }
  /* A list item's title: its first bit of text, so long lists are easy to scan. */
  function itemTitle(x, i) {
    var t = Array.isArray(x) ? x.filter(function (y) { return typeof y === 'string' && y.trim(); })[0] : (x && (x.n || x.label || x.t || x.k || x.name || x.role));
    t = String(t || '').replace(/<[^>]+>/g, '').replace(/&amp;/g, '&');
    return (i + 1) + '. ' + (t.length > 60 ? t.slice(0, 58) + '…' : t);
  }
  function row(label, ed) { return el('div', { class: 'ci-row' }, [el('span', { class: 'ci-lbl', text: label }), ed]); }

  function fieldCard(k) {
    var f = F[k], card = el('div', { class: 'ci-field', 'data-k': k });
    function draw() {
      card.innerHTML = '';
      var v = clone(current(k)), meta = f.m, help = typeof meta === 'string' ? meta : null, labels = partsLabels(meta);
      var name = lab(k).split(' › ');
      var status = Object.prototype.hasOwnProperty.call(edits, k) && dirty().indexOf(k) > -1 ? el('span', { class: 'ci-badge unsaved', text: 'Not saved yet' }) : (isEdited(k) ? el('span', { class: 'ci-badge', text: 'Edited' }) : null);
      var acts = el('div', { class: 'ci-acts' });
      if (isEdited(k)) acts.appendChild(el('button', { type: 'button', class: 'button-link', onclick: function () { edits[k] = null; draw(); refresh(); } }, ['Back to the original']));
      if (f.h && f.h.length) {
        var sel = el('select', { 'aria-label': 'Earlier versions' }, [el('option', { value: '', text: 'Earlier versions (' + f.h.length + ')' })].concat(f.h.map(function (h, i) { return el('option', { value: i, text: h.when + (h.u ? ' · ' + h.u : '') }); })));
        sel.addEventListener('change', function () { if (sel.value === '') return; edits[k] = clone(f.h[+sel.value].v); draw(); refresh(); });
        acts.appendChild(sel);
      }
      card.appendChild(el('div', { class: 'ci-field-h' }, [el('h3', {}, [name.length > 1 ? el('span', { class: 'ci-sub', text: name.slice(0, -1).join(' › ') + ' › ' }) : null, name[name.length - 1]]), status, acts]));
      if (query) card.appendChild(el('p', { class: 'ci-where' }, ['On: ', el('a', { href: '#', onclick: function (e) { e.preventDefault(); query = ''; document.getElementById('ci-q').value = ''; group = grp(k); render(); } }, [grp(k)])]));
      if (help) card.appendChild(el('p', { class: 'description', text: help }));
      if (f.html && typeof v === 'string' && /<[a-z]/i.test(f.d)) card.appendChild(el('p', { class: 'description', text: 'Basic HTML is fine here: <i>italic</i>, <b>bold</b>, <br> for a line break.' }));
      var setv = function (nv) { edits[k] = nv; mark(); };
      function mark() { var b = card.querySelector('.ci-badge'); var d = dirty().indexOf(k) > -1; if (d && (!b || !b.classList.contains('unsaved'))) { var nb = el('span', { class: 'ci-badge unsaved', text: 'Not saved yet' }); if (b) b.replaceWith(nb); else card.querySelector('.ci-field-h h3').after(nb); } refresh(); }
      card.appendChild(editor(v, labels, f.html, setv, function () { draw(); refresh(); }, null, k));
    }
    draw();
    return card;
  }

  function matches(f) {
    if (!query) return grp(f.k) === group;
    var q = query.toLowerCase(), hay = f.k + ' ' + JSON.stringify(current(f.k)).replace(/&amp;/g, '&');
    return hay.toLowerCase().indexOf(q) > -1;
  }

  function refresh() {
    var n = dirty().length, b = document.getElementById('ci-save');
    if (b) { b.disabled = !n; b.textContent = n ? 'Save ' + n + ' change' + (n === 1 ? '' : 's') : 'Saved'; }
    DATA.groups.forEach(function (g) {
      var a = app.querySelector('[data-g="' + g.replace(/"/g, '\\"') + '"] .ci-n'); if (!a) return;
      var e = DATA.fields.filter(function (f) { return grp(f.k) === g && (isEdited(f.k) || dirty().indexOf(f.k) > -1); }).length;
      a.textContent = e ? e + ' edited' : '';
    });
  }

  function render() {
    app.innerHTML = '';
    var q = el('input', { type: 'search', id: 'ci-q', class: 'ci-q', placeholder: 'Find wording on any page…', value: query, 'aria-label': 'Find wording' });
    q.addEventListener('input', function () { query = q.value.trim(); drawMain(); });
    var save = el('button', { type: 'submit', class: 'button button-primary', id: 'ci-save' }, ['Saved']);
    var nav = el('nav', { class: 'ci-nav', 'aria-label': 'Pages' }, DATA.groups.map(function (g) {
      return el('a', { href: '#', 'data-g': g, class: g === group && !query ? 'cur' : '', onclick: function (e) { e.preventDefault(); group = g; query = ''; q.value = ''; document.getElementById('ci-text-g').value = g; render(); window.scrollTo(0, 0); } }, [g, el('span', { class: 'ci-n' })]);
    }));
    var main = el('div', { class: 'ci-main', id: 'ci-main' });
    app.appendChild(el('div', { class: 'ci-bar' }, [q, save]));
    app.appendChild(el('div', { class: 'ci-cols' }, [nav, main]));
    drawMain(); refresh();
  }
  function drawMain() {
    var main = document.getElementById('ci-main'); main.innerHTML = '';
    app.querySelectorAll('.ci-nav a').forEach(function (a) { a.classList.toggle('cur', !query && a.dataset.g === group); });
    var list = DATA.fields.filter(matches);
    // Keep each section's fields together (lists are declared apart from the headings that introduce them).
    var sec = function (f) { var p = lab(f.k).split(' › '); return p.length > 1 ? p.slice(0, -1).join(' › ') : '\u0000' + f.k; }, first = {};
    list.forEach(function (f, i) { if (!(sec(f) in first)) first[sec(f)] = i; });
    list = list.map(function (f, i) { return [first[sec(f)], i, f]; }).sort(function (a, b) { return a[0] - b[0] || a[1] - b[1]; }).map(function (x) { return x[2]; });
    if (query) main.appendChild(el('h2', { text: list.length + (list.length === 1 ? ' field mentions' : ' fields mention') + ' “' + query + '”' }));
    else {
      main.appendChild(el('div', { class: 'ci-gh' }, [el('h2', { text: group }), DATA.views[group] ? el('a', { href: DATA.views[group], target: '_blank', rel: 'noopener', class: 'button' }, ['View on the site ↗']) : null]));
      if (GROUP_HELP[group]) main.appendChild(el('p', { class: 'ci-help', text: GROUP_HELP[group] }));
    }
    (query ? list.slice(0, 60) : list).forEach(function (f) { main.appendChild(fieldCard(f.k)); });
    if (query && !list.length) main.appendChild(el('p', { text: 'No wording matches. Page titles and intros are edited in Pages; menus in Appearance › Menus.' }));
  }

  form.addEventListener('submit', function () {
    var out = {}; dirty().forEach(function (k) { out[k] = edits[k]; });
    document.getElementById('ci-text-changes').value = JSON.stringify(out);
    document.getElementById('ci-text-g').value = group;
    window.onbeforeunload = null;
  });
  window.onbeforeunload = function () { if (dirty().length) return 'You have unsaved changes.'; };
  render();
})();
