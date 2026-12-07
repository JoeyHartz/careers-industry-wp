/*! Careers & Industry Core: the Relationships page's My tasks tab. It lists staff tasks from ci/v1/rel/tasks and adds, changes,
    finishes, reopens and deletes them through ci/v1/rel/tasks/{id} (inc/relationships/rest.php, tasks.php). It runs after
    relationships.js and relationships-panel.js and uses relEsc, relDays, relDate, relDueLine, relTaskForm, relTaskBody,
    relTaskRepeat, cicRel.api and cicRel.refresh; relationships.js calls cicRel.tasks.show() when the tab opens. */

/* The tab's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/**
 * Which group an open task belongs under: "overdue" (due before today), "today", "week" (due after today and by the
 * coming Sunday), "later" (after that) or "none" (no due date). today is a Y-m-d.
 */
function relTaskGroup(task, today) {
  var due = String((task && task.due) || '');
  if (!due) return 'none';
  var n = relDays(today, due);
  if (n < 0) return 'overdue';
  if (n === 0) return 'today';
  var p = String(today).split('-'), weekday = new Date(Date.UTC(+p[0], p[1] - 1, +p[2])).getUTCDay(); // 0 is Sunday
  return n <= (7 - weekday) % 7 ? 'week' : 'later';
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-tasks');
  if (!el) return;
  var main = document.getElementById('cic-rel-tasks-main') || el;
  var TODAY = R.today || '', ME = parseInt(R.me, 10) || 0;
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var BAD = 'Not saved. Check the fields marked below.';
  var GROUPS = [['overdue', 'Overdue'], ['today', 'Today'], ['week', 'This week'], ['later', 'Later'], ['none', 'No due date']];
  var GONE = ['a deleted Event', 'a deleted Organization', 'a deleted Contact'];
  // the state: whose tasks (me, all, none or a user ID), the Event they are filtered to (0 for any), the rows, the ID being
  // edited, whether the add form shows, whether the Done fold is open, whether the frame is drawn, the latest request's
  // number and whether the address's #task-{id} has been followed
  var S = { who: 'me', event: 0, open: [], done: [], editing: 0, adding: false, fold: false, drawn: false, seq: 0, hashed: false };
  var $ = function (s, r) { return (r || el).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || el).querySelectorAll(s)); };

  /** The words the live region says. */
  function say(msg) {
    var s = $('#cic-rel-t-status');
    if (s) s.textContent = msg || '';
  }

  /** The Event with this ID, from the page's list of Events, or null. */
  function eventById(id) {
    var list = Array.isArray(R.events) ? R.events : [];
    for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
    return null;
  }

  /** The tab's frame, drawn once: heading, the Assigned to select, the Add task button, the add form's place, the list's place and the status line. */
  function frame() {
    var staff = (Array.isArray(R.staff) ? R.staff : []).filter(function (s) { return s.id !== ME; });
    var opts = [['me', 'Me'], ['all', 'Everyone']].concat(staff.map(function (s) { return [String(s.id), s.name]; })).concat([['none', 'Needs a new owner']]);
    var html = opts.map(function (o) { return '<option value="' + relEsc(o[0]) + '">' + relEsc(o[1]) + '</option>'; }).join('');
    main.innerHTML =
      '<h2 class="cic-rel__h2" id="cic-rel-t-h">My tasks</h2>' +
      '<div class="cic-rel-t__bar"><p class="cic-rel-t__who"><label for="cic-rel-t-who">Assigned to</label> <select id="cic-rel-t-who">' + html + '</select></p>' +
      '<p class="cic-rel-t__add"><button type="button" class="button button-primary" id="cic-rel-t-add" data-t="add" aria-expanded="false">Add task</button></p></div>' +
      '<p class="cic-rel-t__event" id="cic-rel-t-event" hidden></p>' +
      '<div class="cic-rel-t__form" id="cic-rel-t-form"></div>' +
      '<p class="screen-reader-text" id="cic-rel-t-status" role="status"></p>' +
      '<div class="cic-rel-t__list" id="cic-rel-t-list"><p class="cic-rel__empty">Loading…</p></div>';
    S.drawn = true;
  }

  /** Puts the filters (who and Event) into the controls and the line that names the Event. */
  function drawControls() {
    var who = $('#cic-rel-t-who'), line = $('#cic-rel-t-event');
    if (who) who.value = S.who;
    if (!line) return;
    if (!S.event) { line.hidden = true; line.innerHTML = ''; return; }
    var e = eventById(S.event);
    line.innerHTML = 'Showing tasks for ' + relEsc(e ? e.title : 'one Event') + '. <button type="button" class="button-link" data-t="all-events">Show tasks for every Event</button>';
    line.hidden = false;
  }

  /** The add form, or nothing. A new task is about the Event the tab is filtered to. */
  function drawAdd() {
    var box = $('#cic-rel-t-form'), btn = $('#cic-rel-t-add');
    if (!box) return;
    if (btn) btn.setAttribute('aria-expanded', String(S.adding));
    if (!S.adding) { box.innerHTML = ''; return; }
    var e = eventById(S.event), cancel = ' <button type="button" class="button" data-t="add-cancel">Cancel</button>';
    box.innerHTML = relTaskForm({ event: S.event, eventName: e ? e.title : '' }, { form: 'task', id: 'cic-rel-t-new', me: R.me, staff: R.staff, events: R.events || [], submit: 'Add task', extra: cancel });
    var f = $('form', box);
    if (f) relTaskRepeat(f);
  }

  /** What the task is about, as markup: the Event (a link to its edit screen), the Organization and the Contact (buttons that open their panels). */
  function about(t) {
    var bits = [];
    if (t.event) bits.push(t.eventEdit && GONE.indexOf(t.eventName) === -1 ? '<a href="' + relEsc(t.eventEdit) + '">' + relEsc(t.eventName) + '</a>' : relEsc(t.eventName));
    if (t.org) bits.push(GONE.indexOf(t.orgName) === -1 ? '<button type="button" class="cic-rel__link" data-open="org" data-id="' + relEsc(t.org) + '">' + relEsc(t.orgName) + '</button>' : relEsc(t.orgName));
    if (t.contact) bits.push(GONE.indexOf(t.contactName) === -1 ? '<button type="button" class="cic-rel__link" data-open="contact" data-id="' + relEsc(t.contact) + '">' + relEsc(t.contactName) + '</button>' : relEsc(t.contactName));
    return bits.join(', ');
  }

  /** One task's row, or its edit form while it is being changed. */
  function row(t) {
    var done = t.status === 'done';
    if (S.editing === t.id) {
      var more = ' <button type="button" class="button-link cic-rel-p__del" data-t="delete" data-id="' + relEsc(t.id) + '">Delete task</button> <button type="button" class="button" data-t="cancel" data-id="' + relEsc(t.id) + '">Cancel</button>';
      return '<li class="cic-rel-p__item cic-rel-p__task" id="task-' + relEsc(t.id) + '">' + relTaskForm(t, { form: 'task-edit', id: ['cic-rel-t', t.id].join('-'), me: R.me, staff: R.staff, events: R.events || [], submit: 'Save task', extra: more }) + '</li>';
    }
    var chips = '';
    if (t.overdue) chips += ' <span class="cic-rel-p__chip is-overdue">Overdue</span>';
    if (t.repeatLabel) chips += ' <span class="cic-rel-p__muted">' + relEsc(t.repeatLabel) + '</span>';
    var who = t.owner !== ME ? ['Assigned to', t.ownerName].join(' ') + (t.ownerOk ? '' : ' (no longer staff)') : '', on = about(t);
    var title = done ? '<span class="cic-rel-p__ttl">' + relEsc(t.title) + '</span>' : '<button type="button" class="cic-rel__name" data-t="edit" data-id="' + relEsc(t.id) + '">' + relEsc(t.title) + '</button>';
    var act = done ? '<button type="button" class="button button-small" data-t="reopen" data-id="' + relEsc(t.id) + '">Reopen</button>' :
      '<button type="button" class="button button-small" data-t="done" data-id="' + relEsc(t.id) + '" aria-label="' + relEsc(['Mark “', t.title, '” done'].join('')) + '">Mark done</button>';
    return '<li class="cic-rel-p__item cic-rel-p__task' + (done ? ' is-done' : '') + '" id="task-' + relEsc(t.id) + '"><div class="cic-rel-p__what">' + title +
      '<div class="cic-rel-p__line">' + relEsc(relDueLine(t, TODAY)) + chips + '</div>' +
      (who ? '<div class="cic-rel-p__muted">' + relEsc(who) + '</div>' : '') +
      (on ? '<div class="cic-rel-p__muted">About ' + on + '</div>' : '') +
      (t.notes ? '<div class="cic-rel-p__text">' + relEsc(t.notes) + '</div>' : '') +
      '</div><div class="cic-rel-p__btns">' + act + '</div></li>';
  }

  /** The edit form's typed values by field name, so a redraw can put them back; null when no edit form shows. */
  function typed() {
    var f = $('[data-form="task-edit"]'), out;
    if (!f) return null;
    out = { id: f.getAttribute('data-id'), v: {} };
    Array.prototype.forEach.call(f.elements, function (c) { if (c.name) out.v[c.name] = c.value; });
    return out;
  }

  /** A list of tasks as the markup of its rows. */
  function rows(list) {
    return list.map(row).join('');
  }

  /** The list: the open tasks in their groups, or an empty line, then the Done fold. Keeps what was typed in an open edit form. */
  function drawList() {
    var box = $('#cic-rel-t-list');
    if (!box) return;
    var keep = typed(), html = '', by = {};
    if (!S.open.length) html += '<p class="cic-rel__empty">' + relEsc(S.who === 'me' ? 'Nothing due. Tasks assigned to you show here.' : 'No open tasks here.') + '</p>';
    S.open.forEach(function (t) { var g = relTaskGroup(t, TODAY); (by[g] = by[g] || []).push(t); });
    GROUPS.forEach(function (g) {
      var list = by[g[0]] || [];
      if (!list.length) return;
      html += '<section class="cic-rel-t__group" data-group="' + g[0] + '"><h3 class="cic-rel__h">' + relEsc(g[1]) + ' <span class="cic-rel-t__n">' + relEsc(list.length) + '</span></h3><ul class="cic-rel-p__list cic-rel-t__rows">' + rows(list) + '</ul></section>';
    });
    if (S.done.length) {
      html += '<details class="cic-rel-t__done" id="cic-rel-t-done"' + (S.fold ? ' open' : '') + '><summary>Done in the last 30 days <span class="cic-rel-t__n">' + relEsc(S.done.length) + '</span></summary><ul class="cic-rel-p__list cic-rel-t__rows">' + rows(S.done) + '</ul></details>';
    }
    box.innerHTML = html;
    var f = $('[data-form="task-edit"]', box);
    if (f && keep && String(keep.id) === f.getAttribute('data-id')) {
      Object.keys(keep.v).forEach(function (k) { if (f.elements[k]) f.elements[k].value = keep.v[k]; });
    }
    if (f) relTaskRepeat(f);
  }

  /** Fetches the rows for the chosen person and Event and draws the list. Only the latest request draws. */
  function load() {
    var n = ++S.seq, path = ['rel/tasks?who=', encodeURIComponent(S.who), S.event ? '&event=' + String(S.event) : ''].join('');
    return R.api(path).then(function (d) {
      if (n !== S.seq) return;
      S.open = d.open || [];
      S.done = d.done || [];
      drawList();
      var m = /^#task-(\d+)$/.exec(location.hash);
      if (m && !S.hashed) { // #task-{id} opens that task's edit form and scrolls to it
        S.hashed = true;
        var t = S.open.filter(function (x) { return x.id === +m[1]; })[0];
        if (t) {
          S.editing = t.id;
          drawList();
          var li = $(['#task-', t.id].join('')), f = li ? $('input', li) : null;
          if (li) li.scrollIntoView();
          if (f) f.focus();
        }
      }
    }, function () {
      if (n !== S.seq) return;
      $('#cic-rel-t-list').innerHTML = '<p class="cic-rel__empty">' + relEsc(FAIL) + '</p>';
      say(FAIL);
    });
  }

  /** Refusals under their fields, as the panel puts them; one for no field goes at the form's end. */
  function showErrors(form, fields) {
    var first = null;
    Object.keys(fields).forEach(function (k) {
      var box = form.querySelector('[data-name="' + k + '"]'), c = box ? box.querySelector('input, select, textarea') : null, msg = String(fields[k]);
      if (!c) {
        var end = form.querySelector('.cic-rel-p__formerr');
        if (end) { end.textContent = [end.textContent, msg].filter(Boolean).join(' '); end.hidden = false; }
        return;
      }
      var p = document.createElement('p'), eid = [c.id, 'err'].join('-');
      p.className = 'cic-rel-p__err';
      p.id = eid;
      p.textContent = msg;
      box.appendChild(p);
      c.setAttribute('aria-invalid', 'true');
      c.setAttribute('aria-describedby', eid);
      first = first || c;
    });
    if (first) first.focus();
  }

  /** Clears a form's refusals. */
  function clearErrors(form) {
    $$('.cic-rel-p__err', form).forEach(function (e) { e.parentNode.removeChild(e); });
    $$('[aria-invalid]', form).forEach(function (c) { c.removeAttribute('aria-invalid'); c.removeAttribute('aria-describedby'); });
    $$('.cic-rel-p__formerr', form).forEach(function (e) { e.textContent = ''; e.hidden = true; });
  }

  /** Sends a change, with the buttons of its form off until it is answered. Resolves with the answer, or null on a refusal or failure (which is said). */
  function send(scope, path, method, body) {
    var buttons = scope ? $$('button', scope).filter(function (b) { return !b.disabled; }) : [];
    if (scope) clearErrors(scope);
    say('Saving…');
    buttons.forEach(function (b) { b.disabled = true; });
    return R.api(path, { method: method, body: body }).then(function (d) {
      buttons.forEach(function (b) { b.disabled = false; });
      return d;
    }, function (e) {
      buttons.forEach(function (b) { b.disabled = false; });
      var fields = e.data && e.data.fields;
      if (e.status === 400 && fields && typeof fields === 'object' && scope) { showErrors(scope, fields); say(BAD); }
      else if (e.status === 404) { say('That task isn’t there any more.'); load(); }
      else say(FAIL);
      return null;
    });
  }

  /** Puts the focus on a task's button after a redraw, else on the Add task button. */
  function focusTask(id, what) {
    var b = $('[data-t="' + what + '"][data-id="' + id + '"]') || $('#cic-rel-t-add');
    if (b) b.focus();
  }

  /** Keeps the Event filter in the address (&event=12) so a reload stays filtered. */
  function setUrl() {
    try {
      var u = new URL(location.href);
      if (S.event) u.searchParams.set('event', String(S.event)); else u.searchParams.delete('event');
      history.replaceState(history.state, '', u.toString());
    } catch (e) { /* an old browser keeps the address as it was */ }
  }

  var actions = {
    add: function () { S.adding = true; drawAdd(); var f = $('#cic-rel-t-new-title'); if (f) f.focus(); },
    'add-cancel': function () { S.adding = false; drawAdd(); var b = $('#cic-rel-t-add'); if (b) b.focus(); },
    'all-events': function () { S.event = 0; setUrl(); drawControls(); drawAdd(); load(); var b = $('#cic-rel-t-add'); if (b) b.focus(); },
    edit: function (id) { S.editing = id; drawList(); var f = $('#cic-rel-t-' + id + '-title'); if (f) f.focus(); },
    cancel: function (id) { S.editing = 0; drawList(); focusTask(id, 'edit'); },
    done: function (id) {
      send(null, 'rel/tasks/' + id, 'POST', { status: 'done' }).then(function (d) {
        if (!d) return;
        say(d.next && d.next.due ? 'Done. The next one is due ' + relDate(d.next.due) + '.' : 'Done.');
        load().then(function () { var b = $('[data-t="done"]') || $('#cic-rel-t-add'); if (b) b.focus(); });
        R.refresh();
      });
    },
    reopen: function (id) {
      send(null, 'rel/tasks/' + id, 'POST', { status: 'open' }).then(function (d) {
        if (!d) return;
        say('Reopened.');
        load().then(function () { focusTask(id, 'edit'); });
        R.refresh();
      });
    },
    'delete': function (id) {
      if (!window.confirm('Delete this task? This can’t be undone.')) return;
      send($('[data-form="task-edit"]'), 'rel/tasks/' + id, 'DELETE').then(function (d) {
        if (!d) return;
        S.editing = 0;
        say('Task deleted.');
        load().then(function () { var b = $('[data-t="edit"]') || $('#cic-rel-t-add'); if (b) b.focus(); });
        R.refresh();
      });
    }
  };

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-t]');
    if (!t || !el.contains(t)) return;
    var f = actions[t.getAttribute('data-t')];
    if (f) f(parseInt(t.getAttribute('data-id'), 10) || 0);
  });

  el.addEventListener('toggle', function (ev) {
    if (ev.target && ev.target.id === 'cic-rel-t-done') S.fold = ev.target.open;
  }, true);

  el.addEventListener('change', function (ev) {
    if (ev.target.id === 'cic-rel-t-who') { S.who = ev.target.value; S.editing = 0; load(); return; }
    if (ev.target.name === 'repeat_unit' && ev.target.form) relTaskRepeat(ev.target.form);
  });

  el.addEventListener('submit', function (ev) {
    var form = ev.target, kind = form.getAttribute('data-form'), id = parseInt(form.getAttribute('data-id'), 10);
    ev.preventDefault();
    if (kind === 'task') {
      send(form, 'rel/tasks', 'POST', relTaskBody(form)).then(function (d) {
        if (!d) return;
        S.adding = false;
        drawAdd();
        say('Task added.');
        load().then(function () { var b = $('#cic-rel-t-add'); if (b) b.focus(); });
        R.refresh();
      });
    } else if (kind === 'task-edit') {
      send(form, 'rel/tasks/' + id, 'POST', relTaskBody(form)).then(function (d) {
        if (!d) return;
        S.editing = 0;
        say('Saved.');
        load().then(function () { focusTask(id, 'edit'); });
        R.refresh();
      });
    }
  });

  /**
   * Opens the tab: draws the frame the first time, reads the Event the address names (&event=12; the tab then shows everyone's
   * tasks for it and the add form takes that Event), and loads the tasks.
   */
  function show() {
    if (!S.drawn) {
      frame();
      var ev = 0;
      try { ev = parseInt(new URLSearchParams(location.search).get('event'), 10) || 0; } catch (e) { ev = 0; }
      if (ev) { S.event = ev; S.who = 'all'; }
      drawControls();
    }
    load();
  }

  R.tasks = { show: show };
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
