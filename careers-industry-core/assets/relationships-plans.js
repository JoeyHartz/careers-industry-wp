/*! Careers & Industry Core: the Relationships page's Plan templates tab. It lists the Plan templates from ci/v1/rel/templates and
    makes, changes, reorders, deletes and applies them through ci/v1/rel/templates and ci/v1/rel/templates/{id} and /apply
    (inc/relationships/rest.php, plans.php). It runs after relationships.js and relationships-panel.js and uses relEsc,
    relPlanLines, relPlanLinks, relShowErrors, relClearErrors, cicRel.api, cicRel.staff and cicRel.plans; relationships.js calls
    cicRel.plans.show() when the tab opens. */

/* The tab's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/** The list line under a template's name: "{n} steps · used by {u} upcoming Events and Expos", with "1 step", "1 upcoming Event or Expo" and "not used by any upcoming Event or Expo". */
function relPlanUse(tpl) {
  var n = Array.isArray(tpl && tpl.steps) ? tpl.steps.length : 0, u = parseInt(tpl && tpl.uses, 10) || 0;
  var steps = n === 1 ? '1 step' : n + ' steps';
  var used = u === 0 ? 'not used by any upcoming Event or Expo' : u === 1 ? 'used by 1 upcoming Event or Expo' : 'used by ' + u + ' upcoming Events and Expos';
  return steps + ' · ' + used;
}

/** What Apply says when it is done: "Changed {c} steps and added {a} on {n} Events and Expos.", "1 step" and "1 Event or Expo" in the singular. r is { events, changed, added }. */
function relPlanResult(r) {
  var n = parseInt(r && r.events, 10) || 0, c = parseInt(r && r.changed, 10) || 0, a = parseInt(r && r.added, 10) || 0;
  return 'Changed ' + (c === 1 ? '1 step' : c + ' steps') + ' and added ' + a + ' on ' + (n === 1 ? '1 Event or Expo' : n + ' Events and Expos') + '.';
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-plans');
  if (!el) return;
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var BAD = 'Not saved. Check the fields marked below.';
  var LEAVE = 'Leave without saving? Your changes to this template will be lost.';
  var OFFSET = /^-?\d+$/;
  var HINTS = {
    offset: 'Use a minus sign for days before, such as -14. Leave empty for no due date.',
    checklist: 'One item per line. Up to 30 items.',
    links: 'One per line: the web address, then a space and a label if you like. Up to 10 links.'
  };
  // the state: the templates (rows of rel/templates), the one in the editor (null for none; id 0 while it is new), whether the
  // editor has changes not saved, whether the frame is drawn and the latest request's number
  var S = { tpls: [], cur: null, dirty: false, drawn: false, seq: 0 };
  var $ = function (s, r) { return (r || el).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || el).querySelectorAll(s)); };

  /** The words the live status line says. */
  function say(msg) {
    var s = $('#cic-rel-pl-status');
    if (s) s.textContent = msg || '';
  }

  /** The tab's frame, drawn once: heading, the New template button, the list's place, the editor's place and the status line. */
  function frame() {
    el.innerHTML =
      '<h2 class="cic-rel__h2" id="cic-rel-pl-h">Plan templates</h2>' +
      '<p class="cic-rel-pl__add"><button type="button" class="button button-primary" data-pl="new" id="cic-rel-pl-new">New template</button></p>' +
      '<p class="cic-rel-pl__status" id="cic-rel-pl-status" role="status"></p>' +
      '<div class="cic-rel-pl__list" id="cic-rel-pl-list"><p class="cic-rel__empty">Loading…</p></div>' +
      '<div class="cic-rel-pl__edit" id="cic-rel-pl-edit"></div>';
    S.drawn = true;
  }

  /** The step the editor holds for a step of the route: every field as the form shows it (numbers and lists as text). */
  function toEditor(st) {
    st = st || {};
    return {
      key: String(st.key || ''), title: String(st.title || ''), offset: st.offset === null || st.offset === undefined ? '' : String(st.offset),
      owner: parseInt(st.owner, 10) || 0, notes: String(st.notes || ''), check: String(st.check || ''),
      checklist: (Array.isArray(st.checklist) ? st.checklist : []).join('\n'),
      links: (Array.isArray(st.links) ? st.links : []).map(function (l) { return [l.url, l.label].filter(Boolean).join(' '); }).join('\n')
    };
  }

  /** A step as the routes take it: the key only for a step that has one, the days as a whole number or the text typed (the route refuses that). */
  function toBody(st) {
    var off = String(st.offset).trim(), body = {
      title: st.title, offset: OFFSET.test(off) ? parseInt(off, 10) : off, owner: st.owner, notes: st.notes,
      checklist: relPlanLines(st.checklist), links: relPlanLinks(st.links), check: st.check
    };
    if (st.key) body.key = st.key;
    return body;
  }

  /** Puts the saved template into the list of templates (by name) and into the config other screens read. */
  function keep(tpl) {
    var at = -1;
    S.tpls.forEach(function (t, i) { if (t.id === tpl.id) at = i; });
    if (at === -1) S.tpls.push(tpl); else S.tpls[at] = tpl;
    S.tpls.sort(function (a, b) { return String(a.title).toLowerCase() < String(b.title).toLowerCase() ? -1 : 1; });
    sync();
  }

  /** Tells cicRel.plans.templates (the lists of templates other forms draw from) what the tab knows. */
  function sync() {
    R.plans = R.plans || {};
    R.plans.templates = S.tpls.map(function (t) { return { id: t.id, title: t.title }; });
  }

  /** The list of templates: each name as a button that opens it, and its list line. */
  function drawList() {
    var box = $('#cic-rel-pl-list');
    if (!box) return;
    if (!S.tpls.length) { box.innerHTML = '<p class="cic-rel__empty">No plan templates yet. Use New template to make one.</p>'; return; }
    var rows = S.tpls.map(function (t) {
      var on = S.cur && S.cur.id === t.id;
      return '<li class="cic-rel-p__item"><div class="cic-rel-p__what"><button type="button" class="cic-rel__name" data-pl="open" data-id="' + relEsc(t.id) + '"' + (on ? ' aria-current="true"' : '') + '>' + relEsc(t.title) + '</button>' +
        '<div class="cic-rel-p__muted">' + relEsc(relPlanUse(t)) + '</div></div></li>';
    }).join('');
    box.innerHTML = '<ul class="cic-rel-p__items cic-rel-pl__rows">' + rows + '</ul>';
  }

  /** One field of a step as markup: its label, the control and (when it has one) its hint. i is the step's place. */
  function stepField(i, name, label, control, hint) {
    var id = 'cic-rel-pl-' + i + '-' + name;
    return '<div class="cic-rel-p__field" data-name="step-' + relEsc(name) + '"><label for="' + relEsc(id) + '">' + relEsc(label) + '</label>' + control +
      (hint ? '<p class="description" id="' + relEsc(id + '-hint') + '">' + relEsc(hint) + '</p>' : '') + '</div>';
  }

  /** One step as a fieldset: Step, Days from the event, Assigned to, Notes, Checklist, Links, Ticks itself when, and the buttons that move and remove it. */
  function stepHtml(st, i, n) {
    var id = function (name) { return relEsc('cic-rel-pl-' + i + '-' + name); };
    var staff = (Array.isArray(R.staff) ? R.staff : []).map(function (s) { return [s.id, s.name]; });
    if (st.owner && !staff.some(function (s) { return s[0] === st.owner; })) staff.unshift([st.owner, 'A former staff member']);
    var owners = [[0, 'Whoever starts the plan']].concat(staff).map(function (o) {
      return '<option value="' + relEsc(o[0]) + '"' + (o[0] === st.owner ? ' selected' : '') + '>' + relEsc(o[1]) + '</option>';
    }).join('');
    var checks = Object.keys((R.plans && R.plans.checks) || {});
    var ticks = [['', 'Staff tick it']].concat(checks.map(function (k) { return [k, R.plans.checks[k]]; })).map(function (o) {
      return '<option value="' + relEsc(o[0]) + '"' + (o[0] === st.check ? ' selected' : '') + '>' + relEsc(o[1]) + '</option>';
    }).join('');
    return '<fieldset class="cic-rel-pl__step" data-i="' + relEsc(i) + '" data-key="' + relEsc(st.key) + '"><legend>' + relEsc('Step ' + (i + 1)) + '</legend>' +
      stepField(i, 'title', 'Step', '<input type="text" id="' + id('title') + '" name="title" value="' + relEsc(st.title) + '" maxlength="200">') +
      stepField(i, 'offset', 'Days from the event', '<input type="text" inputmode="numeric" id="' + id('offset') + '" name="offset" value="' + relEsc(st.offset) + '" aria-describedby="' + id('offset-hint') + '">', HINTS.offset) +
      stepField(i, 'owner', 'Assigned to', '<select id="' + id('owner') + '" name="owner">' + owners + '</select>') +
      stepField(i, 'notes', 'Notes', '<textarea id="' + id('notes') + '" name="notes" rows="3">' + relEsc(st.notes) + '</textarea>') +
      stepField(i, 'checklist', 'Checklist', '<textarea id="' + id('checklist') + '" name="checklist" rows="3" aria-describedby="' + id('checklist-hint') + '">' + relEsc(st.checklist) + '</textarea>', HINTS.checklist) +
      stepField(i, 'links', 'Links', '<textarea id="' + id('links') + '" name="links" rows="3" aria-describedby="' + id('links-hint') + '">' + relEsc(st.links) + '</textarea>', HINTS.links) +
      stepField(i, 'check', 'Ticks itself when', '<select id="' + id('check') + '" name="check">' + ticks + '</select>') +
      '<p class="cic-rel-p__btns"><button type="button" class="button" data-pl="up"' + (i === 0 ? ' disabled' : '') + '>Move up</button> ' +
      '<button type="button" class="button" data-pl="down"' + (i === n - 1 ? ' disabled' : '') + '>Move down</button> ' +
      '<button type="button" class="button-link cic-rel-p__del" data-pl="remove">Remove step</button></p></fieldset>';
  }

  /** The editor for the template in S.cur, or nothing. */
  function drawEditor() {
    var box = $('#cic-rel-pl-edit');
    if (!box) return;
    var c = S.cur;
    if (!c) { box.innerHTML = ''; return; }
    var steps = c.steps.map(function (st, i) { return stepHtml(st, i, c.steps.length); }).join('');
    box.innerHTML = '<form class="cic-rel-p__form cic-rel-pl__form" data-form="template" novalidate>' +
      '<h3 class="cic-rel__h2">' + relEsc(c.id ? 'Edit template' : 'New template') + '</h3>' +
      '<div class="cic-rel-p__field" data-name="title"><label for="cic-rel-pl-title">Template name</label><input type="text" id="cic-rel-pl-title" name="title" value="' + relEsc(c.title) + '" maxlength="120"></div>' +
      steps +
      '<p class="cic-rel-p__formerr" hidden></p>' +
      '<p class="cic-rel-p__btns"><button type="button" class="button" data-pl="add">Add step</button></p>' +
      '<p class="cic-rel-p__btns"><button type="submit" class="button button-primary">Save template</button> ' +
      (c.id ? '<button type="button" class="button" data-pl="delete">Delete template</button> ' : '') +
      '<button type="button" class="button" data-pl="apply" id="cic-rel-pl-apply">Apply to upcoming Events</button> ' +
      '<span class="cic-rel-pl__note" id="cic-rel-pl-apply-note">Save the template first.</span></p></form>';
    syncApply();
  }

  /** Turns Apply to upcoming Events on only while the editor holds a saved template with nothing changed, and shows the note while it is off. */
  function syncApply() {
    var b = $('#cic-rel-pl-apply'), note = $('#cic-rel-pl-apply-note');
    if (!b) return;
    var off = !S.cur || !S.cur.id || S.dirty;
    b.disabled = off;
    if (note) { note.hidden = !off; if (off) b.setAttribute('aria-describedby', note.id); else b.removeAttribute('aria-describedby'); }
  }

  /** What the editor's form holds, as { id, uses, title, steps } with the steps as the editor keeps them (the form is the truth while it is open). */
  function readForm() {
    var form = $('[data-form="template"]');
    if (!form || !S.cur) return S.cur;
    var get = function (fs, n) { var f = fs.querySelector('[name="' + n + '"]'); return f ? String(f.value) : ''; };
    S.cur.title = String($('#cic-rel-pl-title', form).value);
    S.cur.steps = $$('.cic-rel-pl__step', form).map(function (fs) {
      return {
        key: fs.getAttribute('data-key') || '', title: get(fs, 'title'), offset: get(fs, 'offset'), owner: parseInt(get(fs, 'owner'), 10) || 0,
        notes: get(fs, 'notes'), checklist: get(fs, 'checklist'), links: get(fs, 'links'), check: get(fs, 'check')
      };
    });
    return S.cur;
  }

  /** Whether it is fine to put the editor's template away: nothing changed, or staff agree to lose the changes. */
  function leave() {
    return !S.cur || !S.dirty || window.confirm(LEAVE);
  }

  /** Opens a template (a row of the list), or a new one (null), in the editor. */
  function edit(tpl) {
    S.cur = tpl ? { id: tpl.id, uses: tpl.uses, title: String(tpl.title), steps: (tpl.steps || []).map(toEditor) } : { id: 0, uses: 0, title: '', steps: [toEditor()] };
    S.dirty = false;
    drawList();
    drawEditor();
    var f = $('#cic-rel-pl-title');
    if (f) f.focus();
  }

  /** The field box of the first step the test picks, for a refusal that is about one step; null when none does. */
  function firstStep(name, test) {
    var steps = $$('.cic-rel-pl__step');
    for (var i = 0; i < steps.length; i++) {
      var c = steps[i].querySelector('[name="' + name + '"]');
      if (c && test(String(c.value))) return c.parentNode;
    }
    return null;
  }

  /** Puts the refusals of a save under their fields: the name's, and the steps' under the step they are about when that can be told. */
  function showRefusals(form, fields) {
    var steps = String(fields.steps || ''), rest = {}, box = null, staff = (Array.isArray(R.staff) ? R.staff : []).map(function (s) { return String(s.id); });
    if (fields.title) rest.title = fields.title;
    if (Object.keys(rest).length) relShowErrors(form, rest);
    if (!steps) return;
    if (/title/.test(steps)) box = firstStep('title', function (v) { return v.trim() === ''; });
    else if (/Days from the event/.test(steps)) box = firstStep('offset', function (v) { var t = v.trim(); return t !== '' && (!OFFSET.test(t) || Math.abs(parseInt(t, 10)) > 730); });
    else if (/staff member/.test(steps)) box = firstStep('owner', function (v) { return v !== '0' && staff.indexOf(v) === -1; });
    else if (/web addresses/.test(steps)) box = firstStep('links', function (v) { return relPlanLinks(v).some(function (l) { return !/^https?:\/\//i.test(l.url); }); });
    var name = box ? box.getAttribute('data-name') : '';
    if (box) { var one = {}; one[name] = steps; relShowErrors(box, one); } else relShowErrors(form, { steps: steps });
  }

  /** Sends a change with the form's buttons off until it answers. Resolves with the answer, or null on a refusal or failure (which is said). */
  function send(form, path, method, body) {
    var buttons = form ? $$('button', form).filter(function (b) { return !b.disabled; }) : [];
    if (form) relClearErrors(form);
    say(method === 'DELETE' ? 'Deleting…' : /\/apply$/.test(path) ? 'Applying…' : 'Saving…');
    buttons.forEach(function (b) { b.disabled = true; });
    var done = function () { buttons.forEach(function (b) { b.disabled = false; }); syncApply(); };
    return R.api(path, { method: method, body: body }).then(function (d) {
      done();
      return d;
    }, function (e) {
      done();
      var fields = e.data && e.data.fields;
      if (e.status === 400 && fields && typeof fields === 'object' && form) { showRefusals(form, fields); say(BAD); }
      else if (e.status === 404) { say('That template isn’t there any more.'); load(); }
      else say(FAIL);
      return null;
    });
  }

  /** Reads the templates and draws the list. Only the latest request draws. Keeps the open template's use count current. */
  function load() {
    var n = ++S.seq;
    return R.api('rel/templates').then(function (d) {
      if (n !== S.seq) return;
      S.tpls = Array.isArray(d.templates) ? d.templates : [];
      sync();
      if (S.cur && S.cur.id) {
        var now = S.tpls.filter(function (t) { return t.id === S.cur.id; })[0];
        if (!now) { S.cur = null; S.dirty = false; drawEditor(); } else S.cur.uses = now.uses;
      }
      drawList();
    }, function () {
      if (n !== S.seq) return;
      $('#cic-rel-pl-list').innerHTML = '<p class="cic-rel__empty">' + relEsc(FAIL) + '</p>';
      say(FAIL);
    });
  }

  /** Puts a step's focus back on the same button after the editor is drawn again, else on Add step. */
  function focusStep(i, what) {
    var fs = $$('.cic-rel-pl__step')[i], b = fs ? fs.querySelector('[data-pl="' + what + '"]:not([disabled])') : null;
    b = b || (fs ? fs.querySelector('input') : null) || $('[data-pl="add"]');
    if (b) b.focus();
  }

  /** Moves the step at i by one place (-1 up, 1 down), keeping what was typed. */
  function move(i, by) {
    var c = readForm(), j = i + by;
    if (!c || j < 0 || j >= c.steps.length) return;
    var t = c.steps[i];
    c.steps[i] = c.steps[j];
    c.steps[j] = t;
    S.dirty = true;
    drawEditor();
    say(['Step moved to place', j + 1, 'of', c.steps.length].join(' ') + '.');
    focusStep(j, by < 0 ? 'up' : 'down');
  }

  /** The step number a button sits in, from its fieldset. */
  function stepOf(btn) {
    var fs = btn.closest('.cic-rel-pl__step');
    return fs ? parseInt(fs.getAttribute('data-i'), 10) || 0 : 0;
  }

  var actions = {
    'new': function () {
      if (!leave()) return;
      edit(null);
    },
    open: function (id) {
      if (!leave()) return;
      var t = S.tpls.filter(function (x) { return x.id === id; })[0];
      if (t) edit(t);
    },
    add: function () {
      var c = readForm();
      if (!c) return;
      c.steps.push(toEditor());
      S.dirty = true;
      drawEditor();
      var f = $('#cic-rel-pl-' + (c.steps.length - 1) + '-title');
      if (f) f.focus();
    },
    up: function (id, btn) { move(stepOf(btn), -1); },
    down: function (id, btn) { move(stepOf(btn), 1); },
    remove: function (id, btn) {
      var c = readForm(), i = stepOf(btn);
      if (!c) return;
      c.steps.splice(i, 1);
      var last = c.steps.length - 1;
      S.dirty = true;
      drawEditor();
      say('Step removed.');
      var at = Math.min(i, last), f = $('#cic-rel-pl-' + at + '-title') || $('[data-pl="add"]');
      if (f) f.focus();
    },
    'delete': function () {
      var c = S.cur;
      if (!c || !c.id) return;
      if (!window.confirm('Delete this template? Plans already made from it keep their steps.')) return;
      send($('[data-form="template"]'), ['rel/templates', c.id].join('/'), 'DELETE').then(function (d) {
        if (!d) return;
        S.tpls = S.tpls.filter(function (t) { return t.id !== c.id; });
        sync();
        S.cur = null;
        S.dirty = false;
        drawList();
        drawEditor();
        say('Template deleted.');
        $('#cic-rel-pl-new').focus();
      });
    },
    apply: function () {
      var c = S.cur;
      if (!c || !c.id || S.dirty) return;
      var u = parseInt(c.uses, 10) || 0;
      if (!window.confirm('Change the open steps of ' + (u === 1 ? '1 upcoming Event or Expo' : u + ' upcoming Events and Expos') + ' made from this template? Finished steps stay as they are.')) return;
      send($('[data-form="template"]'), ['rel/templates', c.id, 'apply'].join('/'), 'POST', {}).then(function (d) {
        if (!d) return;
        say(relPlanResult(d));
        load();
        var b = $('#cic-rel-pl-apply');
        if (b) b.focus();
      });
    }
  };

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-pl]');
    if (!t || !el.contains(t) || t.disabled) return;
    var f = actions[t.getAttribute('data-pl')];
    if (f) f(parseInt(t.getAttribute('data-id'), 10) || 0, t);
  });

  // any change in the editor leaves it unsaved, so Apply waits
  el.addEventListener('input', function (ev) {
    if (!ev.target.closest('[data-form="template"]')) return;
    S.dirty = true;
    syncApply();
  });
  el.addEventListener('change', function (ev) {
    if (!ev.target.closest('[data-form="template"]')) return;
    S.dirty = true;
    syncApply();
  });

  el.addEventListener('submit', function (ev) {
    var form = ev.target;
    ev.preventDefault();
    var c = readForm();
    if (!c) return;
    var body = { title: c.title, steps: c.steps.map(toBody) };
    send(form, c.id ? ['rel/templates', c.id].join('/') : 'rel/templates', 'POST', body).then(function (d) {
      if (!d || !d.template) return;
      keep(d.template);
      S.dirty = false;
      edit(d.template);
      say('Template saved.');
      var b = $('[type="submit"]');
      if (b) b.focus();
    });
  });

  /** Opens the tab: draws the frame the first time and reads the templates. */
  function show() {
    if (!S.drawn) frame();
    load();
  }

  R.plans = R.plans || {};
  R.plans.show = show;
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
