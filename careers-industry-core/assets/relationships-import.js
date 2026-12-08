/*! Careers & Industry Core: the Relationships page's Import and export tab. It sends a CSV file to ci/v1/rel/import/preview
    and ci/v1/rel/import and downloads ci/v1/rel/export (inc/relationships/import.php, rest.php). It runs after
    relationships.js and uses relEsc, cicRel.api and cicRel.refresh; relationships.js calls cicRel.io.show() when the tab opens. */

/* The tab's pure helpers. They are top-level so dev/checks.php can lift and run them. */

/** The counts line: "3 to add, 1 to update, 40 to skip, 2 with problems" for a preview, "3 added, 1 updated, 40 skipped, 2 with problems" once done. */
function relImpCounts(counts, done) {
  var c = counts || {}, n = function (k) { return parseInt(c[k], 10) || 0; };
  return done
    ? n('added') + ' added, ' + n('updated') + ' updated, ' + n('skipped') + ' skipped, ' + n('problems') + ' with problems'
    : n('added') + ' to add, ' + n('updated') + ' to update, ' + n('skipped') + ' to skip, ' + n('problems') + ' with problems';
}

/** A template file's text: a byte-order mark (so Excel reads UTF-8), then the column names, comma-separated, and a CRLF. columns is a list of names or an object keyed by them. */
function relCsvHeader(columns) {
  var names = Array.isArray(columns) ? columns : Object.keys(columns || {});
  var row = names.join(',');
  return '﻿' + row + '\r\n';
}

/** A file's bytes as text: UTF-8, or Windows-1252 when they aren't valid UTF-8 (Excel's "CSV"). Returns { text, fallback }. */
function relImpDecode(bytes) {
  try {
    return { text: new TextDecoder('utf-8', { fatal: true }).decode(bytes), fallback: false };
  } catch (e) {
    return { text: new TextDecoder('windows-1252').decode(bytes), fallback: true };
  }
}

/** One change of a row as a line: "website: https://old.test → https://new.test". An empty old value reads "(empty)". */
function relImpChange(ch) {
  var c = ch || {};
  return String(c.column || '') + ': ' + (c.from === '' || c.from == null ? '(empty)' : String(c.from)) + ' → ' + String(c.to == null ? '' : c.to);
}

/** The label of the Import button: "Import 2 changes", "Import 1 change". */
function relImpButton(counts) {
  var c = counts || {}, n = (parseInt(c.added, 10) || 0) + (parseInt(c.updated, 10) || 0);
  return 'Import ' + n + (n === 1 ? ' change' : ' changes');
}

(function () {
  'use strict';
  var R = window.cicRel = window.cicRel || {};
  var el = document.getElementById('cic-rel-io');
  if (!el) return;
  var IO = R.io || {}, KINDS = IO.kinds || {}, COLUMNS = IO.columns || {};
  var FAIL = 'Something went wrong. Reload the page and try again.';
  var ENCODING = "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview.";
  var DONE = { added: 'Added', updated: 'Updated', skipped: 'Skipped', problem: 'Problem' };
  var TODO = { added: 'Add', updated: 'Update', skipped: 'Skip', problem: 'Problem' };
  // the state: the chosen kind, the file as sent (kind, csv, overwrite, name, fallback), the plan or result shown,
  // whether it is the result, whether skipped rows show, a message above the preview, and whether a request is out
  var S = { kind: 'orgs', sent: null, plan: null, done: false, skipped: false, lead: '', busy: false, drawn: false };

  var $ = function (s) { return el.querySelector(s); };
  var label = function (k) { return String(KINDS[k] || k); };
  var num = function (v) { return parseInt(v, 10) || 0; };

  /** A table inside a box that scrolls on its own, so a narrow screen never scrolls sideways. */
  function table(head, body, cls) {
    var th = head.map(function (h) { return '<th scope="col">' + relEsc(h) + '</th>'; }).join('');
    return '<div class="cic-rel__scroll"><table class="widefat striped ' + relEsc(cls) + '"><thead><tr>' + th + '</tr></thead><tbody>' + body + '</tbody></table></div>';
  }

  /** The tab's markup, drawn once: the import form, the places the columns and the preview fill, and the export. */
  function draw() {
    var opts = Object.keys(KINDS).map(function (k) { return '<option value="' + relEsc(k) + '">' + relEsc(label(k)) + '</option>'; }).join('');
    var exports = Object.keys(KINDS).map(function (k) {
      var word = k === 'touchpoints' || k === 'tasks' || k === 'steps' ? label(k).toLowerCase() : label(k);
      return '<button type="button" class="button" data-export="' + relEsc(k) + '">' + relEsc('Export ' + word) + '</button>';
    }).join(' ');
    el.innerHTML =
      '<h2 class="cic-rel__h2">Import</h2>' +
      '<div class="cic-rel__io-form">' +
      '<p class="cic-rel__field"><label for="cic-io-kind">What the file holds</label><select id="cic-io-kind">' + opts + '</select>' +
      '<span class="cic-rel__err" id="cic-io-kind-err"></span></p>' +
      '<p class="cic-rel__field"><label for="cic-io-file">CSV file</label><input type="file" id="cic-io-file" accept=".csv,text/csv">' +
      '<span class="cic-rel__err" id="cic-io-file-err"></span></p>' +
      '<p class="cic-rel__field"><label><input type="checkbox" id="cic-io-over"> Overwrite existing values</label></p>' +
      '<p class="description">An import fills empty fields only, unless you select Overwrite existing values. With Overwrite, a list in the file (tags, domains, past Organizations, or a step\'s checklist or links) replaces the whole list. An import never deletes a record, and empty cells change nothing.</p>' +
      '<p><button type="button" class="button button-primary" id="cic-io-preview">Preview</button></p>' +
      '</div>' +
      '<div id="cic-io-cols"></div>' +
      // the counts line stays in place, so a screen reader hears it each time it is filled (after the rest is drawn)
      '<div id="cic-io-out"><div id="cic-io-top"></div><p class="cic-rel__count" id="cic-io-count" role="status" tabindex="-1"></p><div id="cic-io-rows"></div></div>' +
      '<h2 class="cic-rel__h2">Export</h2>' +
      '<p class="description">Each export is a CSV file of every record of that kind. Importing it again changes nothing. An import takes up to 2,000 rows, so split a bigger export into smaller files first.</p>' +
      '<p class="cic-rel__exports">' + exports + '</p>' +
      '<p class="cic-rel__err" id="cic-io-export-err"></p>';
    S.drawn = true;
    drawColumns();
  }

  /** The columns of the chosen kind: the template download and the guide table. */
  function drawColumns() {
    var cols = COLUMNS[S.kind] || {}, body = '';
    Object.keys(cols).forEach(function (name) {
      var c = cols[name] || {};
      body += '<tr><td><code>' + relEsc(name) + '</code>' + (c.required ? ' (required)' : '') + '</td><td>' + relEsc(c.meaning) + '</td><td>' + relEsc(c.allowed) + '</td></tr>';
    });
    $('#cic-io-cols').innerHTML = '<h3 class="cic-rel__h3">Columns</h3>' +
      '<p><button type="button" class="cic-rel__link" id="cic-io-template">Download the template</button></p>' +
      table(['Column', 'What it holds', 'Allowed values'], body, 'cic-rel__guide');
  }

  /** Shows or clears the messages beside the select and the file input. */
  function fieldErrors(fields) {
    var f = fields || {};
    var set = function (errId, inputId, msg) {
      var e = $(errId), i = $(inputId);
      e.textContent = msg || '';
      if (msg) { i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', e.id); } else { i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); }
    };
    set('#cic-io-kind-err', '#cic-io-kind', f.kind);
    set('#cic-io-file-err', '#cic-io-file', f.csv);
  }

  /** Empties the preview or result, as when the kind, the file or Overwrite changes. */
  function clear() {
    S.sent = null; S.plan = null; S.done = false; S.skipped = false; S.lead = '';
    fieldErrors({});
    drawOut();
  }

  /** One row's Details cell: each change, what was kept, then each problem, one to a line. */
  function details(row) {
    var lines = [], kept = row.kept || [], list = kept.join(', ');
    (row.changes || []).forEach(function (ch) { lines.push('<div>' + relEsc(relImpChange(ch)) + '</div>'); });
    if (kept.length) lines.push('<div>' + relEsc('Kept: ' + list) + '</div>');
    (row.problems || []).forEach(function (p) { lines.push('<div class="cic-rel__bad">' + relEsc(p) + '</div>'); });
    return lines.join('');
  }

  /** A row of the preview or result table. */
  function line(row, done) {
    var words = done ? DONE : TODO, status = row.status;
    return '<tr><td>' + relEsc(row.row) + '</td><td>' + relEsc(words[status] || status) + '</td><td>' + relEsc(row.name) + '</td><td>' + details(row) + '</td></tr>';
  }

  /** The preview or the result: the message, the file's notes, the counts, the rows and the buttons; or just the message. The counts line is filled last. */
  function drawOut() {
    var top = $('#cic-io-top'), rest = $('#cic-io-rows'), count = $('#cic-io-count'), p = S.plan;
    if (!p) { count.textContent = ''; top.innerHTML = S.lead ? '<div class="notice notice-error inline"><p>' + relEsc(S.lead) + '</p></div>' : ''; rest.innerHTML = ''; return; }
    var done = S.done, c = p.counts || {}, rows = p.rows || [], notes = (p.notes || []).filter(function (n) { return n !== ENCODING; });
    if (S.sent && S.sent.fallback) notes.unshift(ENCODING);
    // a result lists the rows that need a look: any row with a problem, whatever its status
    var shown = rows.filter(function (r) { return done ? r.status === 'problem' || (r.problems || []).length > 0 : S.skipped || r.status !== 'skipped'; });
    var html = '';
    if (S.lead) html += '<div class="notice notice-warning inline"><p>' + relEsc(S.lead) + '</p></div>';
    html += '<h3 class="cic-rel__h3">' + (done ? 'Imported' : 'Preview') + '</h3>';
    notes.forEach(function (n) { html += '<p class="cic-rel__note">' + relEsc(n) + '</p>'; });
    top.innerHTML = html;
    html = '';
    if (shown.length) html += table(['Row', 'Result', 'Record', 'Details'], shown.map(function (r) { return line(r, done); }).join(''), 'cic-rel__plan');
    else if (done) html += '<p class="description">No rows had problems.</p>';
    if (!done) {
      var skip = num(c.skipped), n = num(c.added) + num(c.updated);
      if (skip) html += '<p><button type="button" class="cic-rel__link" data-skipped="1" aria-expanded="' + (S.skipped ? 'true' : 'false') + '">' + relEsc(S.skipped ? 'Hide the skipped rows' : 'Show the ' + skip + ' skipped ' + (skip === 1 ? 'row' : 'rows')) + '</button></p>';
      html += '<p class="cic-rel__go"><button type="button" class="button button-primary" id="cic-io-import"' + (n ? '' : ' disabled') + '>' + relEsc(relImpButton(c)) + '</button> ' +
        '<button type="button" class="button" id="cic-io-cancel">Cancel</button>' + (n ? '' : ' <span class="description">Nothing to import.</span>') + '</p>';
    }
    rest.innerHTML = html;
    var said = relImpCounts(c, done) + (done ? '. Logged in the activity log.' : '');
    if (count.textContent !== said) count.textContent = said; // showing the skipped rows says nothing new
  }

  /** The bytes of a file. */
  function bytes(file) {
    if (file.arrayBuffer) return file.arrayBuffer();
    return new Promise(function (ok, no) {
      var r = new FileReader();
      r.onload = function () { ok(r.result); };
      r.onerror = no;
      r.readAsArrayBuffer(file);
    });
  }

  /** Disables the buttons while a request is out; afterwards, all but Import when the preview has nothing to import. */
  function busy(on) {
    S.busy = on;
    Array.prototype.forEach.call(el.querySelectorAll('button'), function (b) {
      if (on) b.setAttribute('disabled', 'disabled'); else b.removeAttribute('disabled');
    });
    var imp = $('#cic-io-import'), c = S.plan && !S.done ? S.plan.counts || {} : {};
    if (imp && !on && !(num(c.added) + num(c.updated))) imp.setAttribute('disabled', 'disabled');
  }

  /** Shows a refusal: its field messages beside the inputs, or else its message above where the preview goes. */
  function refused(e) {
    var f = e && e.data && e.data.fields;
    S.plan = null;
    if (f && (f.kind || f.csv)) { S.lead = ''; fieldErrors(f); } else S.lead = e && e.message ? e.message : FAIL;
    drawOut();
  }

  /** Reads the chosen file and asks for the preview. lead is a message to show above the new preview: after a 409 the file is the one already sent. */
  function preview(lead) {
    var file = $('#cic-io-file').files[0];
    fieldErrors({});
    if (!lead && !file) { S.plan = null; S.lead = ''; drawOut(); fieldErrors({ csv: 'Choose a CSV file.' }); return; }
    busy(true);
    var ready = lead && S.sent ? Promise.resolve(S.sent) : bytes(file).then(function (buf) {
      var d = relImpDecode(buf);
      return { kind: $('#cic-io-kind').value, csv: d.text, overwrite: $('#cic-io-over').checked ? 1 : 0, name: file.name, fallback: d.fallback };
    });
    return ready.then(function (sent) {
      return R.api('rel/import/preview', { body: { kind: sent.kind, csv: sent.csv, overwrite: sent.overwrite } }).then(function (plan) {
        S.sent = sent; S.plan = plan; S.done = false; S.skipped = false; S.lead = lead || '';
        drawOut();
        $('#cic-io-count').focus(); // to the new preview, which starts with its counts
      });
    }).catch(refused).then(function () { busy(false); });
  }

  /** Imports the file the preview showed: the same text and Overwrite, with the preview's token and the file's name. */
  function run() {
    var sent = S.sent, plan = S.plan;
    if (!sent || !plan) return;
    busy(true);
    return R.api('rel/import', { body: { kind: sent.kind, csv: sent.csv, overwrite: sent.overwrite, token: plan.token, name: sent.name } }).then(function (result) {
      S.plan = result; S.done = true; S.lead = '';
      drawOut();
      R.refresh();
      busy(false);
      $('#cic-io-count').focus(); // to the result
    }, function (e) {
      busy(false);
      if (e && e.status === 409) return preview(e.message); // the site changed since the preview: plan again and say so
      refused(e);
    });
  }

  /** Saves text as a file through a link to a Blob. */
  function download(name, text) {
    var url = URL.createObjectURL(new Blob([text], { type: 'text/csv;charset=utf-8' })), a = document.createElement('a');
    a.href = url; a.download = name; a.hidden = true;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  /** Downloads an export of kind. */
  function exportKind(kind) {
    var err = $('#cic-io-export-err');
    err.textContent = '';
    busy(true);
    return R.api('rel/export?kind=' + encodeURIComponent(kind)).then(function (d) {
      download(d.filename, d.csv);
    }, function (e) { err.textContent = e && e.message ? e.message : FAIL; }).then(function () { busy(false); });
  }

  el.addEventListener('click', function (ev) {
    var t = ev.target.closest('button');
    if (!t || !el.contains(t) || S.busy) return;
    if (t.id === 'cic-io-preview') return preview('');
    if (t.id === 'cic-io-import') return run();
    if (t.id === 'cic-io-cancel') { clear(); $('#cic-io-preview').focus(); return; }
    if (t.id === 'cic-io-template') return download(label(S.kind).toLowerCase().replace(/ /g, '-') + '-template.csv', relCsvHeader(COLUMNS[S.kind]));
    if (t.hasAttribute('data-skipped')) { S.skipped = !S.skipped; drawOut(); $('[data-skipped]').focus(); return; }
    if (t.hasAttribute('data-export')) return exportKind(t.getAttribute('data-export'));
  });

  el.addEventListener('change', function (ev) {
    var id = ev.target.id;
    if (id === 'cic-io-kind') { S.kind = ev.target.value; drawColumns(); }
    if (id === 'cic-io-kind' || id === 'cic-io-file' || id === 'cic-io-over') clear();
  });

  /** Called by relationships.js when the tab opens: draws the tab the first time. */
  function show() {
    if (!S.drawn) draw();
  }

  R.io = { kinds: KINDS, columns: COLUMNS, show: show };
  // relationships.js ran first: when the address named this tab it has already shown the panel, before there was a show()
  if (!el.hidden) show();
})();
