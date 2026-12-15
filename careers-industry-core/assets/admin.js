/* Photo picker on the Events Calendar settings page. */
document.addEventListener('click', function (e) {
  var pick = e.target.closest('[data-cic-pick]'), clear = e.target.closest('[data-cic-clear]');
  if (!pick && !clear) return;
  e.preventDefault();
  var box = (pick || clear).closest('[data-cic-photo]'), input = box.querySelector('input'), img = box.querySelector('img'), rm = box.querySelector('[data-cic-clear]');
  if (clear) { input.value = ''; img.src = img.dataset.fallback || ''; img.hidden = !img.dataset.fallback; rm.hidden = true; return; }
  if (!window.wp || !wp.media) return;
  var f = wp.media({ title: 'Choose photo', button: { text: 'Use this photo' }, library: { type: 'image' }, multiple: false });
  f.on('select', function () {
    var a = f.state().get('selection').first().toJSON();
    input.value = a.id; img.src = (a.sizes && (a.sizes.medium || a.sizes.thumbnail) || a).url; img.hidden = false; rm.hidden = false;
    var none = box.querySelector('.cic-ph__none'); if (none) none.remove();
  });
  f.open();
});

/* Portfolio reviews › Session Survey: add, delete and reorder questions. Move up and Move down work from the keyboard; dragging the grip is a shortcut. */
(function () {
  var form = document.querySelector('[data-cic-survey]');
  if (!form) return;
  var list = form.querySelector('[data-cic-sv-list]'), made = 0, drag = null;
  function rows() { return Array.prototype.slice.call(list.children); }
  function sync(row) {
    var t = row.querySelector('[data-sv="type"]'), o = row.querySelector('.cic-sv__opts');
    if (t && o) o.hidden = t.value !== 'choice';
  }
  // each row's buttons name the question they act on, kept current as its wording changes
  function names(row) {
    var f = row.querySelector('[data-sv="label"]'), w = f && f.value.trim() ? f.value.trim() : 'new question';
    [['[data-cic-sv-up]', 'Move up: '], ['[data-cic-sv-down]', 'Move down: '], ['[data-cic-sv-del]', 'Delete: ']].forEach(function (p) {
      var b = row.querySelector(p[0]); if (b) b.setAttribute('aria-label', p[1] + w);
    });
  }
  function edges() {
    var r = rows();
    r.forEach(function (row, i) {
      names(row);
      var up = row.querySelector('[data-cic-sv-up]'), dn = row.querySelector('[data-cic-sv-down]');
      if (up) up.disabled = i === 0;
      if (dn) dn.disabled = i === r.length - 1;
    });
  }
  // a disabled select isn't posted, so a built-in question's kind and audience are kept by the server, not the form
  form.addEventListener('input', function (e) { var row = e.target.closest('[data-cic-sv-row]'); if (row && e.target.matches('[data-sv="label"]')) names(row); });
  form.addEventListener('change', function (e) { var row = e.target.closest('[data-cic-sv-row]'); if (row) sync(row); });
  form.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var row = b.closest('[data-cic-sv-row]');
    if (b.hasAttribute('data-cic-sv-add')) {
      var tpl = document.getElementById('cic-sv-new'), html = tpl.innerHTML.replace(/__K__/g, 'n' + (++made));
      var holder = document.createElement('ol'); holder.innerHTML = html;
      var n = holder.firstElementChild; list.appendChild(n); edges();
      var f = n.querySelector('[data-sv="label"]'); if (f) f.focus();
    } else if (row && b.hasAttribute('data-cic-sv-del')) {
      var lbl = row.querySelector('[data-sv="label"]').value || 'this question';
      if (!window.confirm('Delete “' + lbl + '”? Answers already given are kept.')) return;
      var next = row.nextElementSibling || row.previousElementSibling;
      row.remove(); edges();
      // keep the keyboard where it was: the next question (or the one before), or the Add button when none is left
      var land = next ? next.querySelector('[data-sv="label"]') : form.querySelector('[data-cic-sv-add]');
      if (land) land.focus();
    } else if (row && (b.hasAttribute('data-cic-sv-up') || b.hasAttribute('data-cic-sv-down'))) {
      var up = b.hasAttribute('data-cic-sv-up'), sib = up ? row.previousElementSibling : row.nextElementSibling;
      if (!sib) return;
      list.insertBefore(row, up ? sib : sib.nextSibling); edges(); b.focus();
    }
  });
  // drag by the grip
  list.addEventListener('mousedown', function (e) {
    var g = e.target.closest('[data-cic-sv-grip]'); if (g) g.closest('[data-cic-sv-row]').draggable = true;
  });
  list.addEventListener('dragstart', function (e) {
    var row = e.target.closest && e.target.closest('[data-cic-sv-row]'); if (!row || !row.draggable) return;
    drag = row; row.classList.add('is-dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'q'); } catch (x) { /* some browsers refuse */ }
  });
  list.addEventListener('dragover', function (e) {
    if (!drag) return; e.preventDefault();
    var over = e.target.closest('[data-cic-sv-row]'); if (!over || over === drag) return;
    var r = over.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2;
    list.insertBefore(drag, after ? over.nextSibling : over);
  });
  list.addEventListener('dragend', function () { if (drag) { drag.classList.remove('is-dragging'); drag.draggable = false; drag = null; edges(); } });
  rows().forEach(sync); edges();
})();

/* Illinois Design Expo › Check-in: the search box filters the rows in place, and each row's form carries it (q) so the search survives the reload. */
(function () {
  var box = document.getElementById('expo-find');
  if (!box) return;
  var root = document.getElementById('expo-checkin');
  function run() {
    var q = box.value.trim().toLowerCase();
    root.querySelectorAll('tr[data-find]').forEach(function (tr) { tr.hidden = q !== '' && tr.getAttribute('data-find').indexOf(q) === -1; });
    root.querySelectorAll('input[name="q"]').forEach(function (i) { i.value = box.value.trim(); });
  }
  box.addEventListener('input', run);
  run();
})();

/* Illinois Design Expo › Return Invitations: Tick all / none per group, and Send names how many are ticked. */
(function () {
  var form = document.getElementById('expo-returns-form');
  if (!form) return;
  var send = form.querySelector('[data-cic-ret-send]');
  function count() {
    var n = form.querySelectorAll('input[name="u[]"]:checked').length;
    send.textContent = 'Send ' + n + ' Return Invitation' + (n === 1 ? '' : 's');
    send.disabled = n === 0;
  }
  form.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cic-ret-all]');
    if (!b) return;
    var boxes = b.closest('fieldset').querySelectorAll('input[name="u[]"]');
    var all = Array.prototype.every.call(boxes, function (x) { return x.checked; });
    boxes.forEach(function (x) { x.checked = !all; });
    count();
  });
  form.addEventListener('change', count);
  count();
})();

/* Site Content › Pathways: Show Role Titles opens a Pathway's list of Role Titles; Hide Role Titles closes it. */
document.addEventListener('click', function (e) {
  var b = e.target.closest('.cic-pw__toggle');
  if (!b) return;
  var box = document.getElementById(b.getAttribute('aria-controls')), open = b.getAttribute('aria-expanded') !== 'true';
  if (!box) return;
  box.hidden = !open;
  b.setAttribute('aria-expanded', String(open));
  b.textContent = open ? b.dataset.hide : b.dataset.show;
});
