<style>
/* Built from Unraid's own pieces: title bars, tablesorter tables, dl label/value rows, plain buttons */
.asb-rs-off { opacity: .4; pointer-events: none; }
.asb-rs-pad { padding: 8px 0 14px; }
.asb-rs .asb-tiles { max-height: 300px; }
#asbPtTable { margin: 0; }
#asbPtTable tbody tr, #asbBrowse tbody tr { cursor: pointer; }
#asbPtTable tbody tr.asb-sel td, #asbBrowse tbody tr.asb-sel td { background: rgba(230,138,0,.16); }
#asbPtTable tbody tr.asb-sel td:first-child, #asbBrowse tbody tr.asb-sel td:first-child { box-shadow: inset 3px 0 0 #e68a00; }
#asbPtTable td i.fa { width: 18px; opacity: .8; }
.asb-rs .asb-browser { border: none; margin: 6px 0 0; }
.asb-rs .asb-crumbs { margin: 10px 0 0; }
.asb-rs a.asb-link { cursor: pointer; }
#asbModeNote { display: block; margin-top: 4px; }
.asb-rs dd .asb-progress { max-width: 640px; margin: 4px 0 0; border-radius: 0; }
.asb-rs .asb-bar { border-radius: 0; }
@media (min-width: 769px) { .asb-rs .asb-browser, .asb-rs .asb-crumbs { margin-left: 0; max-width: none; width: auto; } }
</style>
<script>
// Restore in three sections: which container (or the flash drive), which restore point, and how.
// Picking files inside the backup is optional.
let ASB_SRC = 'appdata', asbPts = {snapshots: [], archives: []}, asbItems = [];
let asbItem = null, asbPoint = null, asbSel = '', asbPath = '', asbWatchT = null;

function asbWhen(t) {
  const d = new Date(t), now = new Date(), day = 86400000;
  const d0 = new Date(d.getFullYear(), d.getMonth(), d.getDate()), n0 = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const diff = Math.round((n0 - d0) / day), hm = d.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
  if (diff === 0) return 'Today ' + hm;
  if (diff === 1) return 'Yesterday ' + hm;
  if (diff < 7) return d.toLocaleDateString([], {weekday: 'long'}) + ' ' + hm;
  return d.toLocaleDateString([], {day: 'numeric', month: 'short', year: d.getFullYear() === now.getFullYear() ? undefined : 'numeric'}) + ' ' + hm;
}
function asbMonthName(m) { const p = m.split('-'); return new Date(+p[0], +p[1] - 1, 1).toLocaleDateString([], {month: 'long', year: 'numeric'}); }

function asbLoad() {
  $.when(asbGet('points'), asbGet('folders')).done(function (p, f) {
    asbPts = p[0];
    asbItems = asbFolderItems(f[0]);
    const live = new Set(asbItems.map(x => x.key));
    asbItems.push({key: '#flash', name: 'Flash drive', sub: 'Unraid config (/boot)', fa: 'usb', flash: true});
    // folders that are only in backups (container since removed) can still be restored
    (asbPts.archives || []).forEach(a => (a.files || []).forEach(function (fn) {
      const n = fn.replace(/\.tar\.zst$/, '');
      if (!fn.startsWith('_') && fn.endsWith('.tar.zst') && !live.has(n)) { live.add(n); asbItems.push({key: n, name: n, sub: 'only in backups', fa: 'folder-o', containers: []}); }
    }));
    asbDrawItems();
  });
}
function asbDrawItems() {
  asbTiles('#asbItems', asbFilter(asbItems, $('#asbFind').val()), asbPickItem);
  if (asbItem) $('#asbItems .asb-tile').filter((i, el) => $(el).attr('data-key') === asbItem.key).addClass('sel');
}

// ---- restore points that contain the chosen item
function asbPointsFor(it) {
  const snaps = (asbPts.snapshots || []).slice().sort((a, b) => b.time.localeCompare(a.time)), out = [];
  const has = t => s => s.tags.indexOf(t) >= 0;
  const add = (s, kind, icon) => out.push({type: 'restic', id: s.id, time: s.time, label: asbWhen(s.time), kind: kind, icon: icon});
  if (it.flash) snaps.filter(has('flash')).forEach(s => add(s, 'Daily / weekly', 'clock-o'));
  else {
    snaps.filter(s => has('single')(s) && (s.paths[0] || '').split('/').pop() === it.key).forEach(s => add(s, 'Just this container', 'cube'));
    snaps.filter(has('appdata')).forEach(s => add(s, 'Daily / weekly', 'clock-o'));
    out.sort((a, b) => b.time.localeCompare(a.time));
  }
  const file = it.flash ? '_flash.tar.zst' : it.key + '.tar.zst';
  (asbPts.archives || []).filter(a => (a.files || []).indexOf(file) >= 0).sort((a, b) => b.month.localeCompare(a.month))
    .forEach(a => out.push({type: 'archive', month: a.month, label: asbMonthName(a.month), kind: 'Monthly archive', icon: 'archive'}));
  return out;
}
function asbPickItem(it) {
  asbItem = it;
  $('#asbItemName').text(it.name);
  $('#asbS2').removeClass('asb-rs-off');
  const tb = $('#asbPts').empty(), pts = asbPointsFor(it);
  if (!pts.length) tb.append($('<tr>').append($('<td colspan="3" class="asb-muted">').text('No backups contain ' + it.name + ' yet.')));
  pts.forEach(function (p) {
    const row = $('<tr>')
      .append($('<td>').text(p.label).attr('title', p.time ? new Date(p.time).toLocaleString() : ''))
      .append($('<td>').append($('<i class="fa">').addClass('fa-' + p.icon)).append(document.createTextNode(' ' + p.kind)))
      .append($('<td class="asb-muted">').text(p.id || ''));
    row.on('click', function () { tb.find('tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbPickPoint(p); });
    tb.append(row);
  });
  const first = tb.find('tr').first();
  if (pts.length) first.trigger('click'); else asbPickPoint(null);
}

function asbRoot() { return asbItem.flash ? 'flash' : ASB_SRC + '/' + asbItem.key; }
function asbPickPoint(p) {
  asbPoint = p; asbSel = asbItem ? asbRoot() : '';
  $('#asbBrowseBox').hide(); $('#asbSelNote').hide();
  const w = $('#asbWhat').empty().toggle(!!p);
  if (p && p.type === 'restic') w.append($('<a class="asb-link">').html('<i class="fa fa-search"></i> Only need some files? Browse inside this backup')
    .on('click', function () { $('#asbBrowseBox').show(); asbBrowse(asbRoot()); w.hide(); }));
  else if (p) w.append($('<span class="asb-muted">').text('Monthly archives restore the whole folder.'));
  asbDrawModes();
}

// ---- optional: narrow down to a file or subfolder
function asbCrumbs(path) {
  const parts = path.split('/'), box = $('#asbCrumbs').empty();
  parts.forEach(function (p, i) {
    if (i) box.append(document.createTextNode(' / '));
    const to = parts.slice(0, i + 1).join('/');
    if (i === 0 && !asbItem.flash) box.append($('<span>').text(p));
    else box.append($('<a class="asb-link">').text(p).on('click', function () { asbBrowse(to); }));
  });
}
function asbSetSel(p) {
  asbSel = p;
  const part = p !== asbRoot(), n = $('#asbSelNote').empty().toggle(part);
  if (part) n.append(document.createTextNode('Restoring only ')).append($('<code>').text(p.slice(asbRoot().length + 1)))
    .append(document.createTextNode(' ')).append($('<a class="asb-link">').text('(use the whole folder)').on('click', function () {
      $('#asbBrowse tr').removeClass('asb-sel'); asbSetSel(asbRoot()); }));
  asbDrawModes();
}
function asbBrowse(path) {
  asbPath = path; asbCrumbs(path);
  const tb = $('#asbBrowse tbody').html('<tr><td colspan="3"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>');
  asbGet('ls', {id: asbPoint.id, path: path}).done(function (items) {
    tb.empty();
    items.sort((a, b) => (a.type === 'dir' ? 0 : 1) - (b.type === 'dir' ? 0 : 1) || a.name.localeCompare(b.name));
    items.forEach(function (it) {
      const full = path + '/' + it.name;
      const name = $('<td>').append($('<i class="fa">').addClass(it.type === 'dir' ? 'fa-folder' : 'fa-file-o')).append(document.createTextNode(' ' + it.name));
      if (it.type === 'dir') name.append($('<a class="asb-link asb-muted" style="margin-left:8px">').text('open').on('click', function (e) { e.stopPropagation(); asbBrowse(full); }));
      const row = $('<tr>').append(name).append($('<td>').text(it.type === 'dir' ? '' : asbSize(it.size))).append($('<td>').text(asbTime(it.mtime)));
      row.on('click', function () { $('#asbBrowse tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbSetSel(full); });
      if (it.type === 'dir') row.on('dblclick', function () { asbBrowse(full); });
      tb.append(row);
    });
    if (!items.length) tb.html('<tr><td colspan="3" class="asb-muted">Empty folder</td></tr>');
  }).fail(() => tb.html('<tr><td colspan="3" class="asb-fail">Could not read this restore point.</td></tr>'));
}

// ---- how
function asbModes() {
  const whole = asbItem && asbSel === asbRoot(), users = (asbItem && asbItem.containers) || [];
  return [
    {key: 'replace', title: 'Put it back in place', ok: !!(whole && asbItem && !asbItem.flash),
     why: asbItem && asbItem.flash ? 'not for the flash drive' : 'whole folder only',
     note: (users.length ? 'Stops ' + users.join(', ') + ', swaps in the backup and starts ' + (users.length > 1 ? 'them' : 'it') + ' again. ' : 'Swaps in the backup. ') +
       'The current data is kept next to it as ' + (asbItem ? asbItem.key : '') + '.before-restore-<date>.'},
    {key: 'folder', title: 'Copy to a folder', ok: true, note: 'Puts a copy in the folder below. Live data is not touched.'},
    {key: 'download', title: 'Download as .tar', ok: !!asbPoint && asbPoint.type === 'restic', why: 'daily and weekly points only',
     note: 'Downloads it in your browser.'}
  ];
}
function asbDrawModes() {
  const ready = !!(asbItem && asbPoint), sel = $('#asbMode'), modes = asbModes();
  $('#asbS3').toggleClass('asb-rs-off', !ready);
  let cur = sel.val();
  if (!modes.some(m => m.key === cur && m.ok)) cur = (modes.find(m => m.ok) || {}).key;
  sel.empty();
  modes.forEach(m => sel.append($('<option>').val(m.key).prop('disabled', !m.ok).text(m.title + (m.ok ? '' : ' (' + m.why + ')'))));
  sel.val(cur);
  const m = modes.find(x => x.key === cur) || {};
  $('#asbModeNote').text(m.note || '');
  $('#asbTargetRow').toggle(cur === 'folder');
  $('#asbGo').val({replace: 'Restore', folder: 'Copy', download: 'Download'}[cur] || 'Restore').prop('disabled', !ready);
  if (!ready) { $('#asbSum').text('Choose a container and a restore point above.'); return; }
  const what = asbSel === asbRoot() ? asbItem.name : asbSel.slice(asbRoot().length + 1) + ' from ' + asbItem.name;
  const when = asbPoint.type === 'archive' ? 'in the ' + asbPoint.label + ' archive' : asbPoint.label.replace(/^(Today|Yesterday)/, s => s.toLowerCase());
  $('#asbSum').text(what + ', as it was ' + when);
}
$(document).on('change', '#asbMode', asbDrawModes);

$(document).on('click', '#asbGo', function () {
  const mode = $('#asbMode').val();
  if (!asbItem || !asbPoint || !mode) return;
  if (mode === 'download') {
    window.location = ASB_API + '?action=download&id=' + encodeURIComponent(asbPoint.id) + '&path=' + encodeURIComponent(asbSel); return;
  }
  const data = {from: asbPoint.type, path: asbSel, mode: mode};
  if (asbPoint.type === 'restic') data.id = asbPoint.id; else data.month = asbPoint.month;
  if (mode === 'folder') data.target = $('#asbTarget').val();
  const start = function () {
    $('#asbGo').prop('disabled', true);
    asbPost('restore', data).done(function () { asbWatch(true); })
      .fail(function (x) { $('#asbGo').prop('disabled', false);
        setTimeout(() => swal('Not started', (x.responseJSON || {}).error || 'Error', 'error'), 200); });
  };
  if (mode !== 'replace') { start(); return; }
  const users = asbItem.containers || [];
  swal({title: 'Restore ' + asbItem.name + '?', type: 'warning', showCancelButton: true, confirmButtonText: 'Restore',
        text: (users.length ? users.join(', ') + (users.length > 1 ? ' are' : ' is') + ' stopped while the backup from ' : 'The backup from ') +
              $('#asbSum').text().replace(/^.*as it was /, '') + ' is put in place. The current data is kept as a .before-restore copy.'},
       start);
});

// progress of the running restore, shown in place
function asbWatch(started) {
  clearTimeout(asbWatchT);
  asbGet('status').done(function (s) {
    const el = $('#asbRun'), r = (s.jobs || {}).restore || {};
    $('#asbRunRow').show();
    if (s.running && s.running.indexOf('restore') === 0) {
      const p = s.progress || {}, pct = p.percent != null ? Math.min(100, p.percent) : null, bits = [];
      if (pct != null) bits.push(pct + '%');
      if (p.total_bytes) bits.push(asbSize(p.bytes_done) + ' of ' + asbSize(p.total_bytes));
      if (p.seconds_remaining) bits.push('about ' + Math.max(1, Math.round(p.seconds_remaining / 60)) + ' min left');
      el.html('<div><i class="fa fa-spinner fa-spin"></i> ' + asbEsc(p.step || 'Restoring') + '</div>' +
        '<div class="asb-bar' + (pct == null ? ' asb-indet' : '') + '"><span style="width:' + (pct || 0) + '%"></span></div>' +
        (bits.length ? '<div class="asb-muted">' + asbEsc(bits.join(' · ')) + '</div>' : ''));
      $('#asbGo').prop('disabled', true);
      asbWatchT = setTimeout(asbWatch, 2000);
    } else if (started === true) {
      asbWatchT = setTimeout(asbWatch, 1500);   // the job may not have registered yet
    } else {
      el.html(asbResult(r.result) + ' &nbsp;' + asbEsc(r.message || '') + '<div class="asb-muted">The full log is on the Status / Log tab.</div>');
      asbDrawModes();
    }
  });
}

$(function () {
  asbGet('settings').done(function (c) { ASB_SRC = c.source_dir || 'appdata'; asbLoad(); });
  $('#asbFind').on('input', asbDrawItems).on('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); const t = $('#asbItems .asb-tile'); if (t.length === 1) t.trigger('click'); }
  });
  asbGet('status').done(function (s) { if (s.running && s.running.indexOf('restore') === 0) asbWatch(); });
});
</script>
