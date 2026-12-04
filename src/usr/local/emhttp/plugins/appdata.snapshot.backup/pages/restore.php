<dl><dt><b>Restore point:</b></dt><dd><select id="asbPoint" style="min-width:420px"></select>
  <button type="button" onclick="asbLoadPoints()"><i class="fa fa-refresh"></i></button></dd></dl>
<blockquote class="inline_help"><p>Daily and weekly points come from the restic repository and can be browsed down to single files.
Monthly archives restore a whole container folder, or a path you type in.</p></blockquote>

<div class="asb-crumbs" id="asbCrumbs"></div>
<div class="asb-browser"><table class="asb-table" id="asbBrowse"><thead><tr><th>Name</th><th>Size</th><th>Modified</th></tr></thead><tbody></tbody></table></div>

<p class="asb-indent">Selected: <code id="asbSelPath">nothing</code></p>
<dl><dt><b>Restore to folder:</b></dt><dd><input type="text" id="asbTarget" value="/mnt/user/temp/asb-restore" style="width:420px">
  <button type="button" onclick="asbRestore('folder')">Restore here</button></dd></dl>
<blockquote class="inline_help"><p>Safe: copies the selection into this folder and does not touch live appdata.</p></blockquote>
<dl><dt><b>Replace container data:</b></dt><dd><button type="button" onclick="asbRestore('replace')">Replace live folder</button></dd></dl>
<blockquote class="inline_help"><p>Only for a whole container folder. Stops the containers that use it, keeps the current data as
<code>&lt;folder&gt;.before-restore-&lt;date&gt;</code>, puts the backup in place and starts them again.</p></blockquote>
<dl><dt><b>Download:</b></dt><dd><button type="button" onclick="asbDownload()">Download as .tar</button></dd></dl>
<p class="asb-muted asb-indent">Progress and results appear on the Status / Log tab.</p>

<script>
let asbPoints = {snapshots: [], archives: []}, asbCur = null, asbPath = '', asbSel = '', ASB_SRC = 'appdata';

function asbLoadPoints() {
  asbGet('points').done(function (p) {
    asbPoints = p;
    const s = $('#asbPoint').empty();
    const snaps = (p.snapshots || []).slice().sort((a, b) => b.time.localeCompare(a.time));
    const add = (label, list) => { if (list.length) s.append($('<optgroup>').attr('label', label).append(list)); };
    add('Appdata (restic)', snaps.filter(x => x.tags.indexOf('appdata') >= 0).map(x => $('<option>').val('r:' + x.id + ':' + ASB_SRC).text(asbTime(x.time) + '  (' + x.id + ')')));
    add('Single container backups', snaps.filter(x => x.tags.indexOf('single') >= 0).map(x => $('<option>').val('r:' + x.id + ':' + ASB_SRC).text(asbTime(x.time) + '  ' + (x.paths[0] || '').split('/').pop() + ' only  (' + x.id + ')')));
    add('Flash drive (restic)', snaps.filter(x => x.tags.indexOf('flash') >= 0).map(x => $('<option>').val('r:' + x.id + ':flash').text(asbTime(x.time) + '  (' + x.id + ')')));
    add('Monthly full archives', (p.archives || []).map(x => $('<option>').val('a:' + x.month).text(x.month + '  (' + asbSize(x.size) + ')')));
    asbOpenPoint();
  });
}

function asbOpenPoint() {
  const v = $('#asbPoint').val() || '';
  asbSel = ''; $('#asbSelPath').text('nothing');
  if (v.startsWith('r:')) { const p = v.split(':'); asbCur = {type: 'restic', id: p[1]}; asbBrowse(p[2]); }
  else if (v.startsWith('a:')) { asbCur = {type: 'archive', month: v.slice(2)}; asbBrowseArchive(); }
  else { asbCur = null; $('#asbBrowse tbody').html('<tr><td colspan="3" class="asb-muted">No backups yet.</td></tr>'); }
}

function asbCrumbs(path) {
  // built from DOM nodes with handlers, never from HTML strings: folder names inside a backup can contain anything
  const parts = path.split('/'), box = $('#asbCrumbs').empty();
  parts.forEach(function (p, i) {
    if (i) box.append(document.createTextNode(' / '));
    const to = parts.slice(0, i + 1).join('/');
    box.append($('<a>').text(p).on('click', function () { asbBrowse(to); }));
  });
}

function asbBrowse(path) {
  asbPath = path; asbCrumbs(path);
  const tb = $('#asbBrowse tbody').html('<tr><td colspan="3"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>');
  asbGet('ls', {id: asbCur.id, path: path}).done(function (items) {
    tb.empty();
    items.sort((a, b) => (a.type === 'dir' ? 0 : 1) - (b.type === 'dir' ? 0 : 1) || a.name.localeCompare(b.name));
    items.forEach(function (it) {
      const full = path + '/' + it.name;
      const row = $('<tr>').append($('<td>').html('<i class="fa fa-' + (it.type === 'dir' ? 'folder' : 'file-o') + '"></i> ' + asbEsc(it.name)))
        .append($('<td>').text(it.type === 'dir' ? '' : asbSize(it.size))).append($('<td>').text(asbTime(it.mtime)));
      row.on('click', function () { $('#asbBrowse tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbSel = full; $('#asbSelPath').text(full); });
      if (it.type === 'dir') row.on('dblclick', function () { asbBrowse(full); });
      tb.append(row);
    });
    if (!items.length) tb.html('<tr><td colspan="3" class="asb-muted">Empty folder</td></tr>');
  });
}

function asbBrowseArchive() {
  $('#asbCrumbs').text('Monthly archive ' + asbCur.month);
  const a = (asbPoints.archives || []).find(x => x.month === asbCur.month) || {files: []};
  const tb = $('#asbBrowse tbody').empty();
  a.files.filter(f => f.endsWith('.tar.zst') && !f.startsWith('_')).forEach(function (f) {
    const name = f.replace(/\.tar\.zst$/, ''), full = ASB_SRC + '/' + name;
    const row = $('<tr>').append($('<td>').html('<i class="fa fa-archive"></i> ' + asbEsc(name))).append('<td></td><td></td>');
    row.on('click', function () { $('#asbBrowse tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbSel = full; $('#asbSelPath').text(full); });
    tb.append(row);
  });
  if (a.files.indexOf('_flash.tar.zst') >= 0) {
    const row = $('<tr>').append($('<td>').html('<i class="fa fa-usb"></i> flash drive')).append('<td></td><td></td>');
    row.on('click', function () { $('#asbBrowse tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbSel = 'flash'; $('#asbSelPath').text('flash'); });
    tb.append(row);
  }
}

function asbRestore(mode) {
  if (!asbCur || !asbSel) { swal('Nothing selected', 'Click a folder or file first.', 'warning'); return; }
  const isTop = asbSel.indexOf(ASB_SRC + '/') === 0 && asbSel.slice(ASB_SRC.length + 1).indexOf('/') < 0;
  if (mode === 'replace' && !isTop) { swal('Whole folders only', 'Replace works on a whole container folder, e.g. ' + ASB_SRC + '/binhex-sonarr.', 'warning'); return; }
  const data = {from: asbCur.type, path: asbSel, mode: mode};
  if (asbCur.type === 'restic') data.id = asbCur.id; else data.month = asbCur.month;
  if (mode === 'folder') data.target = $('#asbTarget').val();
  const msg = mode === 'replace'
    ? 'This stops the containers using ' + asbSel + ', keeps the current data as a .before-restore copy and replaces it with the backup.'
    : 'Restore ' + asbSel + ' into ' + data.target + '? Live data is not touched.';
  swal({title: 'Restore?', text: msg, type: 'warning', showCancelButton: true, confirmButtonText: 'Restore'}, function () {
    asbPost('restore', data).done(function () { swal('Started', 'Follow progress on the Status / Log tab.', 'success'); })
      .fail(function (x) { swal('Failed', (x.responseJSON || {}).error || 'Error', 'error'); });
  });
}

function asbDownload() {
  if (!asbCur || asbCur.type !== 'restic' || !asbSel) { swal('Not available', 'Select something in a daily/weekly restore point first.', 'warning'); return; }
  window.location = ASB_API + '?action=download&id=' + encodeURIComponent(asbCur.id) + '&path=' + encodeURIComponent(asbSel);
}

$('#asbPoint').on('change', asbOpenPoint);
$(function () { asbGet('settings').done(function (c) { ASB_SRC = c.source_dir || 'appdata'; asbLoadPoints(); }); });
</script>
