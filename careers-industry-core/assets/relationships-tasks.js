/*! Careers & Industry Core: the Relationships page's Tasks tab (Partners › Tasks). It lists staff tasks from ci/v1/rel/tasks and adds, changes,
    finishes, reopens and deletes them through ci/v1/rel/tasks/{id} (inc/relationships/rest.php, tasks.php). It runs after
    relationships.js and relationships-panel.js and uses relEsc, relDays, relDate, relDueLine, relTaskForm, relTaskBody,
    relTaskRepeat, relShowErrors, relClearErrors, relFormValues, cicRel.api, cicRel.feed and cicRel.refresh; relationships.js calls cicRel.tasks.show() when the tab opens. */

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

/**
 * A task's plan and extras as markup for its row: the plan line ("Step in the {template} plan"), the check line ("Ticks itself
 * when {check, lowercased}."), "Ticked by the site", the checklist as checkboxes labelled with each item (data-check holds the
 * task's ID and the item's place), and the links, which open in a new tab. Empty when the task has none of them.
 */
function relTaskDetail(t) {
  var out = '', p = t.plan;
  if (p) {
    out += '<div class="cic-rel-p__muted">' + relEsc(['Step in the', p.templateName, 'plan'].join(' ')) + '</div>';
    if (p.checkLabel) out += '<div class="cic-rel-p__muted">' + relEsc(['Ticks itself when ', String(p.checkLabel).toLowerCase(), '.'].join('')) + '</div>';
  }
  if (t.auto) out += '<div class="cic-rel-p__muted">Ticked by the site</div>';
  var items = (t.checklist || []).map(function (c, i) {
    return '<li><label><input type="checkbox" data-check="' + relEsc(t.id) + '" data-i="' + relEsc(i) + '"' + (c.done ? ' checked' : '') + '> ' + relEsc(c.t) + '</label></li>';
  });
  var urls = (t.links || []).filter(function (l) { return /^https?:\/\//i.test(l.url); }).map(function (l) {
    return '<li><a href="' + relEsc(l.url) + '" rel="noopener noreferrer" target="_blank">' + relEsc(l.label || l.url) + '</a></li>';
  });
  if (items.length) out += ['<ul class="cic-rel-t__check">', items.join(''), '</ul>'].join('');
  if (urls.length) out += ['<ul class="cic-rel-t__links">', urls.join(''), '</ul>'].join('');
  return out;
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
  var GONE = ['a deleted Expo', 'a deleted Event', 'a deleted Organization', 'a deleted Contact'];
  // the state: whose tasks (me, all, none or a user ID), the Event they are filtered to (0 for any), the rows, the ID being
  // edited, whether the add form shows, whether the Done fold is open, whether the frame is drawn, the latest request's
  // number and whether the address's #task-{id} has been followed
  var S = { who: 'me', event: 0, expo: 0, open: [], done: [], editing: 0, adding: false, fold: false, drawn: false, seq: 0, hashed: false, feedDrawn: false };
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

  /** The Expo with this ID, from the page's list of Expos, or null. */
  function expoById(id) {
    var list = Array.isArray(R.expos) ? R.expos : [];
    for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
    return null;
  }

  /** The tab's frame, drawn once: heading, the Assigned to select, the Add task button, the add form's place, the list's place and the status line. */
  function frame() {
    var staff = (Array.isArray(R.staff) ? R.staff : []).filter(function (s) { return s.id !== ME; });
    var opts = [['me', 'Me'], ['all', 'Everyone']].concat(staff.map(function (s) { return [String(s.id), s.name]; })).concat([['none', 'Needs a new owner']]);
    var html = opts.map(function (o) { return '<option value="' + relEsc(o[0]) + '">' + relEsc(o[1]) + '</option>'; }).join('');
    main.innerHTML =
      '<h2 class="cic-rel__h2" id="cic-rel-t-h">Tasks</h2>' +
      '<div class="cic-rel-t__bar"><p class="cic-rel-t__who"><label for="cic-rel-t-who">Assigned to</label> <select id="cic-rel-t-who">' + html + '</select></p>' +
      '<p class="cic-rel-t__add"><button type="button" class="button button-primary" id="cic-rel-t-add" data-t="add" aria-expanded="false">Add task</button></p></div>' +
      '<p class="cic-rel-t__event" id="cic-rel-t-event" hidden></p>' +
      '<p class="cic-rel-t__event" id="cic-rel-t-expo" hidden></p>' +
      '<div class="cic-rel-t__form" id="cic-rel-t-form"></div>' +
      '<p class="screen-reader-text" id="cic-rel-t-status" role="status"></p>' +
      '<div class="cic-rel-t__list" id="cic-rel-t-list"><p class="cic-rel__empty">Loading…</p></div>';
    S.drawn = true;
  }

  /** Puts the filters (who and Event) into the controls and the line that names the Event. */
  function drawControls() {
    var who = $('#cic-rel-t-who'), line = $('#cic-rel-t-event'), xline = $('#cic-rel-t-expo');
    if (who) who.value = S.who;
    if (xline) {
      var x = expoById(S.expo);
      xline.innerHTML = S.expo ? 'Showing tasks for ' + relEsc(x ? x.title : 'one Expo') + '. <button type="button" class="button-link" data-t="all-expos">Show tasks for every Expo</button>' : '';
      xline.hidden = !S.expo;
    }
    if (!line) return;
    if (!S.event) { line.hidden = true; line.innerHTML = ''; return; }
    var e = eventById(S.event);
    line.innerHTML = 'Showing tasks for ' + relEsc(e ? e.title : 'one Event') + '. <button type="button" class="button-link" data-t="all-events">Show tasks for every Event</button>';
    line.hidden = false;
  }

  /** The add form, or nothing. A new task is about the Event and Expo the tab is filtered to. */
  function drawAdd() {
    var box = $('#cic-rel-t-form'), btn = $('#cic-rel-t-add');
    if (!box) return;
    if (btn) btn.setAttribute('aria-expanded', String(S.adding));
    if (!S.adding) { box.innerHTML = ''; return; }
    var e = eventById(S.event), x = expoById(S.expo), cancel = ' <button type="button" class="button" data-t="add-cancel">Cancel</button>';
    box.innerHTML = relTaskForm({ event: S.event, eventName: e ? e.title : '', expo: S.expo, expoName: x ? x.title : '' }, { form: 'task', id: 'cic-rel-t-new', me: R.me, staff: R.staff, events: R.events || [], expos: R.expos || [], submit: 'Add task', extra: cancel });
    var f = $('form', box);
    if (f) relTaskRepeat(f);
  }

  /** What the task is about, as markup: the Event and the Expo (links to their edit screens), the Organization and the Contact (buttons that open their panels). */
  function about(t) {
    var bits = [];
    if (t.event) bits.push(t.eventEdit && GONE.indexOf(t.eventName) === -1 ? '<a href="' + relEsc(t.eventEdit) + '">' + relEsc(t.eventName) + '</a>' : relEsc(t.eventName));
    if (t.expo) bits.push(t.expoEdit && GONE.indexOf(t.expoName) === -1 ? '<a href="' + relEsc(t.expoEdit) + '">' + relEsc(t.expoName) + '</a>' : relEsc(t.expoName));
    if (t.org) bits.push(GONE.indexOf(t.orgName) === -1 ? '<button type="button" class="cic-rel__link" data-open="org" data-id="' + relEsc(t.org) + '">' + relEsc(t.orgName) + '</button>' : relEsc(t.orgName));
    if (t.contact) bits.push(GONE.indexOf(t.contactName) === -1 ? '<button type="button" class="cic-rel__link" data-open="contact" data-id="' + relEsc(t.contact) + '">' + relEsc(t.contactName) + '</button>' : relEsc(t.contactName));
    return bits.join(', ');
  }

  /** One task's row, or its edit form while it is being changed. */
  function row(t) {
    var done = t.status === 'done';
    if (S.editing === t.id) {
      var more = ' <button type="button" class="button-link cic-rel-p__del" data-t="delete" data-id="' + relEsc(t.id) + '">Delete task</button> <button type="button" class="button" data-t="cancel" data-id="' + relEsc(t.id) + '">Cancel</button>';
      return '<li class="cic-rel-p__item cic-rel-p__task" id="task-' + relEsc(t.id) + '">' + relTaskForm(t, { form: 'task-edit', id: ['cic-rel-t', t.id].join('-'), me: R.me, staff: R.staff, events: R.events || [], expos: R.expos || [], submit: 'Save task', extra: more }) + '</li>';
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
      (t.notes ? '<div class="cic-rel-p__text">' + relEsc(t.notes) + '</div>' : '') + relTaskDetail(t) +
      '</div><div class="cic-rel-p__btns">' + act + '</div></li>';
  }

  /** A list of tasks as the markup of its rows. */
  function rows(list) {
    return list.map(row).join('');
  }

  /** The list: the open tasks in their groups, or an empty line, then the Done fold. Keeps what was typed in an open edit form. */
  function drawList() {
    var box = $('#cic-rel-t-list');
    if (!box) return;
    var keep = relFormValues($('[data-form="task-edit"]')), html = '', by = {};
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

  /** Says a line in the calendar section's live region. */
  function feedSay(msg) {
    var s = $('#cic-rel-feed-say');
    if (s) s.textContent = msg || '';
  }

  /**
   * The calendar section under Tasks, only while "Assigned to" is Me: the person's private link (read once from
   * rel/tasks/feed, then kept), a Copy link button and a Reset the link button. Anyone with the link can read the tasks, so it
   * is a field to copy from, never shown in a list or a message.
   */
  function drawFeed() {
    var box = $('#cic-rel-feed');
    if (!box) return;
    var show = !!R.feed && S.who === 'me';
    box.hidden = !show;
    if (!show || S.feedDrawn) return;
    S.feedDrawn = true;
    box.innerHTML =
      '<h3 class="cic-rel__h2" id="cic-rel-feed-h">Your calendar link</h3>' +
      '<p>' + relEsc('Subscribe to this link in Outlook to see your open tasks with due dates on your calendar. Outlook checks it every few hours. Anyone with the link can see your tasks, so keep it to yourself.') + '</p>' +
      '<p><label for="cic-rel-feed-url">Calendar link</label> <input type="text" class="large-text" id="cic-rel-feed-url" readonly value="Loading…"></p>' +
      '<p><button type="button" class="button" data-t="feed-copy" disabled>Copy link</button> <button type="button" class="button" data-t="feed-reset" disabled>Reset the link</button></p>' +
      '<p class="screen-reader-text" id="cic-rel-feed-say" role="status"></p>' +
      '<p class="cic-rel-t__fmsg" id="cic-rel-feed-msg" aria-hidden="true"></p>';
    R.api('rel/tasks/feed').then(function (d) { feedUrl(d.url); }, function () {
      S.feedDrawn = false;
      var f = $('#cic-rel-feed-url');
      if (f) f.value = '';
      feedSay(FAIL);
    });
  }

  /** Puts the link in its field and turns the two buttons on. */
  function feedUrl(url) {
    var f = $('#cic-rel-feed-url');
    if (f) f.value = String(url || '');
    $$('[data-t="feed-copy"], [data-t="feed-reset"]').forEach(function (b) { b.disabled = false; });
  }

  /** Says a line both to the live region and on the screen under the buttons. */
  function feedTell(msg) {
    feedSay(msg);
    var m = $('#cic-rel-feed-msg');
    if (m) m.textContent = msg;
  }

  /** Fetches the rows for the chosen person and Event and draws the list. Only the latest request draws. */
  function load() {
    var n = ++S.seq, path = ['rel/tasks?who=', encodeURIComponent(S.who), S.event ? '&event=' + String(S.event) : '', S.expo ? '&expo=' + String(S.expo) : ''].join('');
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

  /** Sends a change, with the buttons of its form off until it is answered. Resolves with the answer, or null on a refusal or failure (which is said). */
  function send(scope, path, method, body) {
    var buttons = scope ? $$('button', scope).filter(function (b) { return !b.disabled; }) : [];
    if (scope) relClearErrors(scope);
    say('Saving…');
    buttons.forEach(function (b) { b.disabled = true; });
    return R.api(path, { method: method, body: body }).then(function (d) {
      buttons.forEach(function (b) { b.disabled = false; });
      return d;
    }, function (e) {
      buttons.forEach(function (b) { b.disabled = false; });
      var fields = e.data && e.data.fields;
      if (e.status === 400 && fields && typeof fields === 'object' && scope) { relShowErrors(scope, fields); say(BAD); }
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

  /** Keeps the Event and Expo filters in the address (&event=12, &expo=3) so a reload stays filtered. */
  function setUrl() {
    try {
      var u = new URL(location.href);
      if (S.event) u.searchParams.set('event', String(S.event)); else u.searchParams.delete('event');
      if (S.expo) u.searchParams.set('expo', String(S.expo)); else u.searchParams.delete('expo');
      history.replaceState(history.state, '', u.toString());
    } catch (e) { /* an old browser keeps the address as it was */ }
  }

  var actions = {
    add: function () { S.adding = true; drawAdd(); var f = $('#cic-rel-t-new-title'); if (f) f.focus(); },
    'add-cancel': function () { S.adding = false; drawAdd(); var b = $('#cic-rel-t-add'); if (b) b.focus(); },
    'all-events': function () { S.event = 0; setUrl(); drawControls(); drawAdd(); load(); var b = $('#cic-rel-t-add'); if (b) b.focus(); },
    'all-expos': function () { S.expo = 0; setUrl(); drawControls(); drawAdd(); load(); var b = $('#cic-rel-t-add'); if (b) b.focus(); },
    edit: function (id) { S.editing = id; drawList(); var f = $('#cic-rel-t-' + id + '-title'); if (f) f.focus(); },
    cancel: function (id) { S.editing = 0; drawList(); focusTask(id, 'edit'); },
    done: function (id) {
      send(null, 'rel/tasks/' + id, 'POST', { status: 'done' }).then(function (d) {
        if (!d) return;
        load().then(function () {
          // said after the redraw: before it, the list still holds the finished task's buttons
          say(d.next && d.next.due ? 'Done. The next one is due ' + relDate(d.next.due) + '.' : 'Done.');
          var b = $('[data-t="done"]') || $('#cic-rel-t-add'); if (b) b.focus();
        });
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
    'feed-copy': function () {
      var f = $('#cic-rel-feed-url'), copied = false;
      if (!f || !f.value) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(f.value).then(function () { feedTell('Copied.'); }, function () { f.select(); feedTell('Select the link and copy it.'); });
        return;
      }
      f.select();
      try { copied = document.execCommand('copy'); } catch (e) { copied = false; }
      feedTell(copied ? 'Copied.' : 'Select the link and copy it.');
    },
    'feed-reset': function () {
      if (!window.confirm('Reset your calendar link? The old link stops working, and you’ll need to subscribe to the new one.')) return;
      var buttons = $$('[data-t="feed-copy"], [data-t="feed-reset"]');
      buttons.forEach(function (b) { b.disabled = true; });
      R.api('rel/tasks/feed', { method: 'POST', body: {} }).then(function (d) {
        feedUrl(d.url);
        feedTell('Reset. Subscribe to the new link in Outlook.');
        var b = $('[data-t="feed-reset"]');
        if (b) b.focus();
      }, function () {
        buttons.forEach(function (b) { b.disabled = false; });
        feedTell(FAIL);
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

  /**
   * Ticking a checklist item saves at once: the whole checklist, read from the task's checkboxes as they are now, goes to the
   * task's route, then the list is drawn again with the focus back on the item. The task's checkboxes are off while it saves.
   */
  function tick(box) {
    var id = parseInt(box.getAttribute('data-check'), 10), i = parseInt(box.getAttribute('data-i'), 10);
    var t = S.open.concat(S.done).filter(function (x) { return x.id === id; })[0];
    if (!t || !t.checklist || !t.checklist[i]) return;
    var boxes = $$('[data-check="' + id + '"]');
    var list = t.checklist.map(function (c, n) {
      var b = boxes.filter(function (x) { return parseInt(x.getAttribute('data-i'), 10) === n; })[0];
      return { t: c.t, done: b ? b.checked : c.done };
    });
    boxes.forEach(function (b) { b.disabled = true; });
    send(null, 'rel/tasks/' + id, 'POST', { checklist: list }).then(function (d) {
      if (!d) { box.checked = !box.checked; boxes.forEach(function (b) { b.disabled = false; }); return; }
      say('Saved.');
      load().then(function () { var b = $('[data-check="' + id + '"][data-i="' + i + '"]'); if (b) b.focus(); });
    });
  }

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
    if (ev.target.id === 'cic-rel-t-who') { S.who = ev.target.value; S.editing = 0; drawFeed(); load(); return; }
    if (ev.target.name === 'repeat_unit' && ev.target.form) relTaskRepeat(ev.target.form);
    if (ev.target.hasAttribute && ev.target.hasAttribute('data-check')) tick(ev.target);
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
   * Opens the tab: draws the frame the first time, reads the Event and Expo the address names (&event=12, &expo=3; the tab then shows everyone's
   * tasks for it and the add form takes that Event or Expo), and loads the tasks.
   */
  function show() {
    if (!S.drawn) {
      frame();
      var ev = 0, xp = 0;
      if (/^#task-\d+$/.test(location.hash)) S.who = 'all'; // a link to a task opens it whoever it is assigned to
      try { ev = parseInt(new URLSearchParams(location.search).get('event'), 10) || 0; } catch (e) { ev = 0; }
      try { xp = parseInt(new URLSearchParams(location.search).get('expo'), 10) || 0; } catch (e) { xp = 0; }
      if (ev) { S.event = ev; S.who = 'all'; }
      if (xp) { S.expo = xp; S.who = 'all'; }
      drawControls();
    }
    drawFeed();
    load();
  }

  R.tasks = { show: show };
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
