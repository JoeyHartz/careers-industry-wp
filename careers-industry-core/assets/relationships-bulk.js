/*! Careers & Industry Core: Bulk actions on the Relationships app's lists (inc/relationships/page.php): the row checkboxes, Select all, the Bulk actions bar, a row's Move to Trash, and the notice with Undo. It calls POST ci/v1/rel/bulk and ci/v1/rel/untrash (inc/relationships/bulk.php). relationships.js draws the rows and tells it what it drew (cicRel.bulk.sync()); the side panel (relationships-panel.js) moves its record to the Trash with cicRel.bulk.trash(). Each list with Bulk actions is a kind in relBulkKind(): Organizations (orgs) and Contacts (contacts). */

/* The pure helpers. They are top-level so dev/checks.php can lift and run them. */

/** A count and its word: "1 Organization", "3 Organizations". */
function relPlural(n, one, many) {
  n = parseInt(n, 10) || 0;
  return n + ' ' + (n === 1 ? one : many);
}

/**
 * A list kind's Bulk actions, or null for a list without them: the kind the routes take (route), its words for one and
 * many, and its menu as [ value, label, needs Manage relationships, field ]. A value "action:value" sends that value
 * (rel:prospect is action rel with value prospect); an entry with a field ('tag', 'org') sends the value chosen in the
 * bar's second select instead, whose options are relBulkOptions( field ).
 */
function relBulkKind(kind) {
  var kinds = {
    orgs: {
      route: 'org',
      one: 'Organization',
      many: 'Organizations',
      menu: [
        ['rel:prospect', 'Set Relationship to Prospect', true],
        ['rel:engaged', 'Set Relationship to Engaged', true],
        ['rel:dormant', 'Set Relationship to Dormant', true],
        ['listed-on', 'Turn Listed on', false],
        ['listed-off', 'Turn Listed off', false],
        ['strip-on', 'Put In the Strip', false],
        ['strip-off', 'Take out of the Strip', false],
        ['trash', 'Move to Trash', false]
      ]
    },
    contacts: {
      route: 'contact',
      one: 'Contact',
      many: 'Contacts',
      menu: [
        ['tag-add', 'Add tag', true, 'tag'],
        ['tag-remove', 'Remove tag', true, 'tag'],
        ['set-org', 'Set Organization', true, 'org'],
        ['trash', 'Move to Trash', true]
      ]
    }
  };
  return kinds.hasOwnProperty(kind) ? kinds[kind] : null;
}

/**
 * The options of the bar's second select for a menu entry's field, as [ value, label ]: for 'tag', each Tag of the index
 * (data.tags) in its order; for 'org', No Organization ('0'), then every Organization of the index (data.orgs) by its ID,
 * named "(No name)" when it has none, sorted by that name as the side panel's Organization select is. [] for any other field.
 */
function relBulkOptions(field, data) {
  var d = data || {};
  if (field === 'tag') return (d.tags || []).map(function (t) { return [String(t), String(t)]; });
  if (field !== 'org') return [];
  var orgs = (d.orgs || []).map(function (o) { return [String(o.id), o.name || '(No name)']; });
  orgs.sort(function (a, b) { return String(a[1]).localeCompare(String(b[1])); });
  return [['0', 'No Organization']].concat(orgs);
}

/**
 * The notice for a route's answer: { lines, undo }. The first line says what changed ("2 Organizations moved to the
 * Trash.", "1 Organization restored." for action untrash, "3 Organizations changed.") or "Nothing changed."; a second
 * names those skipped with their reasons. undo is true after a trash that moved any.
 */
function relBulkNotice(kind, action, answer) {
  var k = relBulkKind(kind) || relBulkKind('orgs'), a = answer || {}, changed = a.changed || [], skipped = a.skipped || [];
  var n = changed.length, trash = action === 'trash';
  var lines = [n ? relPlural(n, k.one, k.many) + (trash ? ' moved to the Trash.' : action === 'untrash' ? ' restored.' : ' changed.') : 'Nothing changed.'];
  if (skipped.length) {
    lines.push(skipped.length + (trash ? ' not moved to the Trash: ' : ' not changed: ') + skipped.map(function (s) {
      return (s.name || '(No name)') + ' (' + s.reason + ')';
    }).join(', ') + '.');
  }
  return { lines: lines, undo: trash && n > 0 };
}

/** The question before moving to the Trash: one by its name, more by their count. */
function relBulkConfirm(kind, n, name) {
  var k = relBulkKind(kind) || relBulkKind('orgs');
  if (n === 1) return 'Move “' + name + '” to the Trash? You can restore it from the Trash.';
  return 'Move ' + relPlural(n, k.one, k.many) + ' to the Trash? You can restore them from the Trash.';
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var barEl = document.getElementById('cic-rel-bulk'), noticeEl = document.getElementById('cic-rel-notice'), listEl = document.getElementById('cic-rel-list');
  if (!barEl || !noticeEl || !listEl) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var num = function (x) { return parseInt(x, 10) || 0; };
  // kind: the open list's kind ('' when it has none); drawn and match: the ids relationships.js drew and the ids that match;
  // sel: the selection, a set of ids per kind; drew: the kind the bar was drawn for; busy: a route call is under way
  var B = { kind: '', drawn: [], match: [], sel: {}, drew: '', busy: false, undo: null };
  // the second select's label, per field of a menu entry
  var FIELDS = { tag: 'Tag', org: 'Organization' };

  /** The ids picked in a list, as numbers. */
  function picked(kind) { return Object.keys(B.sel[kind] || {}).map(num); }

  /** Whether a record is picked. */
  function isPicked(kind, id) { return !!(B.sel[kind] && B.sel[kind][num(id)]); }

  function pick(kind, list, on) {
    var s = B.sel[kind] = B.sel[kind] || {};
    list.forEach(function (id) { if (on) s[id] = true; else delete s[id]; });
  }

  /** A record's name, from the index relationships.js loaded. */
  function nameOf(kind, id) {
    var list = (R.data && R.data[kind]) || [];
    for (var i = 0; i < list.length; i++) if (num(list[i].id) === id) return list[i].name || '(No name)';
    return '(No name)';
  }

  /** Whether the side panel is open: it is a modal dialog, so the list's notice doesn't take the focus then. */
  function panelOpen() {
    var p = document.getElementById('cic-rel-panel');
    return !!p && !p.hidden;
  }

  /** Whether the index has any Tags to offer (Contacts not in the Trash use them). */
  function hasTags() { return !!(R.data && R.data.tags && R.data.tags.length); }

  /** What the bar was drawn for: the kind, and for a menu with Tag actions whether there are Tags to offer. sync() draws it again when this changes. */
  function drawKey(kind) {
    var tagged = relBulkKind(kind).menu.some(function (m) { return m[3] === 'tag'; });
    return kind + (tagged && !hasTags() ? ':no-tags' : '');
  }

  /** The open kind's menu entry for an action select value, or null. */
  function entry(v) {
    var menu = B.kind ? relBulkKind(B.kind).menu : [];
    for (var i = 0; i < menu.length; i++) if (menu[i][0] === v) return menu[i];
    return null;
  }

  /**
   * The bar for a kind: Select all, the Bulk actions menu (those needing Manage relationships only with it; Add tag and
   * Remove tag only when the index has Tags), the second select (hidden until an action with a field is chosen, field()),
   * Apply, the count, Select all {N} matching and the bar's message line.
   */
  function bar(kind) {
    var full = R.full !== false;
    var opts = relBulkKind(kind).menu.filter(function (m) { return (full || !m[2]) && (m[3] !== 'tag' || hasTags()); }).map(function (m) {
      return '<option value="' + relEsc(m[0]) + '">' + relEsc(m[1]) + '</option>';
    }).join('');
    return '<label class="cic-rel__all"><input type="checkbox" id="cic-rel-pick-all"> Select all</label>' +
      '<span class="cic-rel__bulk-do"><label class="screen-reader-text" for="cic-rel-bulk-action">Bulk actions</label><select id="cic-rel-bulk-action"><option value="">Bulk actions</option>' + opts + '</select>' +
      '<span class="cic-rel__bulk-val" hidden><label class="screen-reader-text" for="cic-rel-bulk-value"></label><select id="cic-rel-bulk-value"></select></span>' +
      '<button type="button" class="button" id="cic-rel-bulk-apply">Apply</button></span>' +
      '<span class="cic-rel__bulk-n" aria-live="polite"><span id="cic-rel-bulk-n">0 selected</span></span>' +
      '<button type="button" class="button-link" id="cic-rel-bulk-every" hidden></button>' +
      '<p class="cic-rel__bulk-msg" id="cic-rel-bulk-msg" role="alert"></p>';
  }

  /**
   * Shows the second select for the chosen action's field ('tag', 'org'), labelled Tag or Organization, with its options
   * from relBulkOptions() and the index, keeping the value chosen when the same field still offers it (the index reloads
   * after every Apply); else nothing is chosen (selectedIndex -1, so it shows empty), never No Organization or the first
   * Tag on its own, until the person chooses one. Hides and empties it for an action without one. keep ({ field, value })
   * is the value the second select had before sync() drew the bar again, which emptied it.
   */
  function field(keep) {
    var wrap = $('.cic-rel__bulk-val', barEl), act = $('#cic-rel-bulk-action', barEl);
    if (!wrap || !act) return;
    var m = entry(act.value), f = m && m[3] ? m[3] : '', sel = $('#cic-rel-bulk-value', wrap);
    wrap.hidden = !f;
    if (!f) {
      sel.innerHTML = '';
      sel.cicOpts = '';
      sel.removeAttribute('data-field');
      return;
    }
    var had = keep || { field: sel.getAttribute('data-field'), value: sel.value }, was = had.field === f ? had.value : '', opts = relBulkOptions(f, R.data);
    var html = opts.map(function (o) { return '<option value="' + relEsc(o[0]) + '">' + relEsc(o[1]) + '</option>'; }).join('');
    if ($('label', wrap).textContent !== FIELDS[f]) $('label', wrap).textContent = FIELDS[f];
    if (sel.cicOpts !== html) { sel.innerHTML = html; sel.cicOpts = html; } // the browser writes the options back its own way, so compare with what was drawn
    sel.setAttribute('data-field', f);
    if (was && opts.some(function (o) { return o[0] === was; })) sel.value = was;
    else sel.selectedIndex = -1; // new options select the first: one press of Apply mustn't set No Organization or a Tag nobody chose
  }

  /** Says why Apply did nothing, in the bar's alert line (emptied first, so the same words are said again). */
  function say(text) {
    var m = $('#cic-rel-bulk-msg', barEl);
    if (!m) return;
    m.textContent = '';
    if (text) setTimeout(function () { m.textContent = text; }, 50);
  }

  /**
   * Shows the bar for the open list (hidden when it has no Bulk actions or no rows), and sets the rows' checkboxes, Select
   * all (ticked when every row drawn is picked, part-ticked when some are), the count and Select all {N} matching (after
   * Select all, when more match than are drawn and not all of them are picked). The count is a live region only when
   * spoken is true (the person ticked something); a redraw, a cleared selection after Apply or Undo, a new search or a
   * pruned selection changes it quietly, so the count line and the notice speak alone.
   */
  function update(spoken) {
    var on = !!B.kind && B.drawn.length > 0;
    barEl.hidden = !on;
    if (!on) return;
    var live = $('.cic-rel__bulk-n', barEl);
    if (live.getAttribute('aria-live') !== (spoken ? 'polite' : 'off')) live.setAttribute('aria-live', spoken ? 'polite' : 'off');
    var kind = B.kind, n = picked(kind).length, d = B.drawn.filter(function (id) { return isPicked(kind, id); }).length;
    var all = $('#cic-rel-pick-all', barEl), every = $('#cic-rel-bulk-every', barEl);
    all.checked = d > 0 && d === B.drawn.length;
    all.indeterminate = d > 0 && d < B.drawn.length;
    var said = $('#cic-rel-bulk-n', barEl), more = 'Select all ' + B.match.length + ' matching';
    if (said.textContent !== n + ' selected') said.textContent = n + ' selected'; // set only when it changes, so a redraw isn't announced
    if (every.textContent !== more) every.textContent = more;
    every.hidden = !(all.checked && B.match.length > B.drawn.length && n < B.match.length);
    $$('.cic-rel__pick', listEl).forEach(function (c) {
      if (c.getAttribute('data-pick') === kind) c.checked = isPicked(kind, c.value);
    });
  }

  /** Empties the selection (every list's) and the bar's message. */
  function clear() {
    B.sel = {};
    say('');
    update();
  }

  /**
   * Called by relationships.js after every draw: the open list's kind ('' when it has no Bulk actions, which hides the
   * bar), the ids of the rows drawn and the ids of every record matching. A picked record that no longer matches (its
   * panel moved it out of the segment, say) leaves the selection, so Apply never reaches a row the list doesn't show.
   * The bar is drawn when the kind (or, for Contacts, whether there are Tags to offer: drawKey()) differs from the last
   * draw; drawn again for the same kind, it keeps the action and the second select's value chosen when they are still
   * offered. Then the second select is filled again from the index just loaded (field()).
   */
  function sync(kind, drawn, match) {
    B.kind = relBulkKind(kind) ? kind : '';
    B.drawn = (drawn || []).map(num);
    B.match = (match || []).map(num);
    if (B.kind && B.sel[B.kind]) {
      var still = {};
      B.match.forEach(function (id) { still[id] = true; });
      pick(B.kind, picked(B.kind).filter(function (id) { return !still[id]; }), false);
    }
    var keep = null;
    if (B.kind && B.drew !== drawKey(B.kind)) {
      // Tags came or went: the action and the second select's value chosen stay when they are still offered
      var same = B.drew.split(':')[0] === B.kind, act = $('#cic-rel-bulk-action', barEl), val = $('#cic-rel-bulk-value', barEl);
      var chose = same && act ? act.value : '';
      keep = same && val ? { field: val.getAttribute('data-field'), value: val.value } : null;
      barEl.innerHTML = bar(B.kind);
      B.drew = drawKey(B.kind);
      act = $('#cic-rel-bulk-action', barEl);
      if (chose && $$('option', act).some(function (o) { return o.value === chose; })) act.value = chose;
    }
    if (B.kind) field(keep);
    update();
  }

  /**
   * Shows the notice above the list: text (a line, or the lines) and, with undoIds, an Undo button that brings those
   * records of kind (the open list's by default) back from the Trash. bad marks a failure. It takes the focus unless the
   * side panel is open or stay is true (a failure puts the focus back on the button pressed instead).
   */
  function notice(text, undoIds, kind, bad, stay) {
    var lines = [].concat(text || []);
    B.undo = undoIds && undoIds.length ? { kind: kind || B.kind || 'orgs', ids: undoIds.map(num) } : null;
    noticeEl.className = 'cic-rel__notice' + (bad ? ' is-bad' : '');
    noticeEl.innerHTML = lines.map(function (l) { return '<p>' + relEsc(l) + '</p>'; }).join('') +
      (B.undo ? '<p><button type="button" class="button" data-undo>Undo</button></p>' : '');
    noticeEl.hidden = false;
    if (!panelOpen() && !stay) noticeEl.focus();
  }

  /** After a failure: the focus goes back to the button pressed when it is still there, else to Apply, else the notice. */
  function back(el) {
    var apply = $('#cic-rel-bulk-apply', barEl);
    var to = el && el.isConnected && el.getClientRects().length ? el : apply && !barEl.hidden ? apply : noticeEl;
    to.focus();
  }

  /**
   * While a route call runs: the control pressed (el) gets WordPress's spinner after it and aria-disabled (it stays
   * focusable), and its area (the bar, else the control's parent: a row's actions, the notice's Undo line, the panel's
   * buttons) aria-busy. Apply is aria-disabled too, as nothing starts until the call is over. Answers the function that
   * clears it all.
   */
  function busy(el) {
    var apply = $('#cic-rel-bulk-apply', barEl), area = el && el.isConnected ? (barEl.contains(el) ? barEl : el.parentNode) : null;
    var spin = document.createElement('span'), off = [el, apply].filter(function (x) { return x && x.isConnected; });
    spin.className = 'spinner is-active cic-rel__spin';
    if (area) {
      el.insertAdjacentElement('afterend', spin);
      area.setAttribute('aria-busy', 'true');
    }
    off.forEach(function (x) { x.setAttribute('aria-disabled', 'true'); });
    return function () {
      if (spin.parentNode) spin.parentNode.removeChild(spin);
      if (area) area.removeAttribute('aria-busy');
      off.forEach(function (x) { x.removeAttribute('aria-disabled'); });
    };
  }

  /** Once the list has loaded again, brings the focused notice back into view (cicRel.refresh() keeps the scroll). */
  function settle() {
    if (document.activeElement === noticeEl && noticeEl.scrollIntoView) noticeEl.scrollIntoView({ block: 'nearest' });
  }

  /**
   * Calls POST rel/bulk with from (the button pressed) marked busy(), then runs after( answer ), shows the notice (with
   * Undo after a trash that moved any), takes the changed records out of the selection (all of it when whole), and
   * reloads the list. Answers the route's answer; on an error the notice says its message, the focus goes back to from
   * (back(), unless the side panel is open) and the promise rejects with it. The notice is drawn even with the side panel
   * open (a panel opened while the route ran), without taking the focus, unless own() answers true: the side panel
   * that asked still shows the record and says what happened itself.
   */
  function run(kind, action, ids, value, after, whole, from, own) {
    var k = relBulkKind(kind), body = { kind: k.route, action: action, ids: ids }, done = busy(from);
    var mine = function () { return typeof own === 'function' && !!own(); };
    if (value) body.value = value;
    B.busy = true;
    return R.api('rel/bulk', { body: body }).then(function (a) {
      B.busy = false;
      done();
      if (typeof after === 'function') after(a);
      var r = relBulkNotice(kind, action, a), changed = (a.changed || []).map(function (c) { return num(c.id); });
      if (whole) B.sel[kind] = {}; else pick(kind, changed, false);
      update(); // the count changes quietly, before the notice speaks
      if (!mine()) notice(r.lines, r.undo ? changed : null, kind);
      return R.refresh().then(function () { settle(); return a; });
    }, function (e) {
      B.busy = false;
      done();
      if (!mine()) {
        notice(e.message, null, kind, true, true);
        if (!panelOpen()) back(from);
      }
      throw e;
    });
  }

  /**
   * Moves records of a list to the Trash, after window.confirm() asks (by name for one): POST rel/bulk with action
   * trash, then after( answer ) (the panel closes itself there), the notice with Undo, and the list reloaded. Answers a
   * Promise of the route's answer, or of null when the question is cancelled (or another Bulk action is under way); it
   * rejects with the route's Error. whole (Apply) clears the whole selection; from is the button pressed, shown busy and
   * given the focus back on a failure; own, the side panel's, answers whether it says what happened itself (run()).
   */
  function trash(kind, ids, name, after, whole, from, own) {
    ids = (ids || []).map(num).filter(Boolean);
    if (!relBulkKind(kind) || !ids.length || B.busy) return Promise.resolve(null);
    if (!window.confirm(relBulkConfirm(kind, ids.length, name))) return Promise.resolve(null);
    return run(kind, 'trash', ids, '', after, whole, from, own);
  }

  /**
   * Apply: the chosen Bulk action on the picked records, or why not (focus stays on Apply): no rows, no action, or an
   * action with a field and nothing chosen in it ("Choose a Tag first.", "Choose an Organization first.").
   */
  function apply() {
    var from = $('#cic-rel-bulk-apply', barEl), kind = B.kind, ids = picked(kind), v = ($('#cic-rel-bulk-action', barEl) || {}).value || '';
    var m = entry(v), val = m && m[3] ? ($('#cic-rel-bulk-value', barEl) || {}).value || '' : '';
    if (!kind || B.busy) return;
    if (!ids.length) return say('Select at least one row first.');
    if (!v) return say('Choose a bulk action first.');
    if (m && m[3] && !val) return say(m[3] === 'org' ? 'Choose an Organization first.' : 'Choose a Tag first.');
    say('');
    var p = m && m[3] ? [v, val] : v.split(':'); // an action with a field sends the second select's value
    var go = p[0] === 'trash' ? trash(kind, ids, ids.length === 1 ? nameOf(kind, ids[0]) : '', null, true, from) : run(kind, p[0], ids, p[1] || '', null, true, from);
    go.catch(function () {}); // the notice says what went wrong
  }

  /**
   * Undo: POST rel/untrash with the records the last trash moved (Undo shown busy(), and kept focusable), then the
   * restored notice and the list reloaded. On a failure the notice says why and keeps Undo, with the same records, and
   * the focus goes back to it.
   */
  function undo(btn) {
    var u = B.undo, k = u && relBulkKind(u.kind);
    if (!k || B.busy) return;
    B.busy = true;
    var ids = u.ids, done = busy(btn);
    R.api('rel/untrash', { body: { kind: k.route, ids: ids } }).then(function (a) {
      B.busy = false;
      done();
      notice(relBulkNotice(u.kind, 'untrash', a).lines, null, u.kind);
      return R.refresh().then(settle);
    }, function (e) {
      B.busy = false;
      done();
      notice(e.message, u.ids, u.kind, true, true);
      if (!panelOpen()) back($('[data-undo]', noticeEl));
    });
  }

  listEl.addEventListener('change', function (ev) {
    var c = ev.target;
    if (!c.classList || !c.classList.contains('cic-rel__pick')) return;
    pick(c.getAttribute('data-pick'), [num(c.value)], c.checked);
    say('');
    update(true);
  });

  listEl.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-trash]');
    if (!t || !listEl.contains(t)) return;
    trash(t.getAttribute('data-trash'), [t.getAttribute('data-id')], t.getAttribute('data-name') || '', null, false, t).catch(function () {});
  });

  barEl.addEventListener('change', function (ev) {
    if (ev.target.id === 'cic-rel-bulk-action') { field(); return say(''); } // an action chosen: its field shows, and "Choose a bulk action first." no longer holds
    if (ev.target.id === 'cic-rel-bulk-value') return say(''); // a Tag or Organization chosen: "Choose a Tag first." no longer holds
    if (ev.target.id !== 'cic-rel-pick-all') return;
    if (ev.target.checked) pick(B.kind, B.drawn, true);
    else B.sel[B.kind] = {};
    say('');
    update(true);
  });

  barEl.addEventListener('click', function (ev) {
    var t = ev.target.closest('button');
    if (!t) return;
    if (t.id === 'cic-rel-bulk-apply') return apply();
    if (t.id === 'cic-rel-bulk-every') {
      pick(B.kind, B.match, true);
      update(true);
      $('#cic-rel-pick-all', barEl).focus(); // the button hides once every one is picked
    }
  });

  noticeEl.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-undo]');
    if (t) undo(t);
  });

  R.bulk = { picked: picked, isPicked: isPicked, clear: clear, sync: sync, trash: trash, notice: notice };
  // the index can answer before this file runs: then the list was drawn without checkboxes or the bar, so draw it again
  if (R.data && R.render) R.render();
})();
