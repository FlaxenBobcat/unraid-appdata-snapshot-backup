<style>
.asb-rs { max-width: 1100px; margin: 6px auto 20px; }
.asb-step { border: 1px solid rgba(128,128,128,.3); border-radius: 6px; padding: 14px 18px; margin: 0 0 14px; }
.asb-step.off { opacity: .45; pointer-events: none; }
.asb-step > h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 12px; font-size: 1.15em; }
.asb-step > h3 .asb-num { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%;
  background: #e68a00; color: #fff; font-size: .8em; font-weight: 700; flex: 0 0 24px; }
.asb-step > h3 .asb-chosen { font-weight: 400; opacity: .7; font-size: .85em; }
.asb-pts { display: flex; flex-direction: column; gap: 12px; }
.asb-ptg > div:first-child { font-size: .85em; text-transform: uppercase; letter-spacing: .04em; opacity: .6; margin-bottom: 6px; }
.asb-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.asb-chip { border: 1px solid rgba(128,128,128,.35); border-radius: 16px; padding: 5px 12px; cursor: pointer; white-space: nowrap; }
.asb-chip:hover { border-color: rgba(230,138,0,.6); }
.asb-chip.sel { border-color: #e68a00; background: rgba(230,138,0,.15); box-shadow: inset 0 0 0 1px #e68a00; }
.asb-chip small { opacity: .6; margin-left: 4px; }
.asb-what { margin-top: 14px; padding-top: 12px; border-top: 1px dashed rgba(128,128,128,.3); }
.asb-what a { cursor: pointer; }
.asb-rs .asb-browser { margin: 10px 0 0; }
.asb-rs .asb-crumbs { margin: 10px 0 0; }
.asb-modes { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 8px; }
.asb-mode { border: 1px solid rgba(128,128,128,.35); border-radius: 6px; padding: 10px 12px; cursor: pointer; }
.asb-mode:hover { border-color: rgba(230,138,0,.6); }
.asb-mode.sel { border-color: #e68a00; box-shadow: inset 0 0 0 1px #e68a00; background: rgba(230,138,0,.07); }
.asb-mode.na { opacity: .4; cursor: not-allowed; }
.asb-mode b { display: block; margin-bottom: 3px; }
.asb-mode b i { width: 18px; }
.asb-mode small { opacity: .7; display: block; }
.asb-target { display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.asb-target input { width: 420px; max-width: 100%; margin: 0; }
.asb-rs .asb-progress { margin: 12px 0 0; }
@media (min-width: 769px) { .asb-rs .asb-browser, .asb-rs .asb-crumbs { margin-left: 0; max-width: none; } }
</style>
<script>
// Restore in three steps: what (a container folder or the flash drive), from when (a restore point that has it),
// and how (put it back, copy it to a folder, or download it). Optionally narrow "what" down to files inside it.
let ASB_SRC = 'appdata', asbPts = {snapshots: [], archives: []}, asbFolders = [];
let asbItem = null, asbPoint = null, asbSel = '', asbMode = '', asbPath = '', asbConfirmT = null, asbWatchT = null;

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
    asbPts = p[0]; asbFolders = asbFolderItems(f[0]);
    // folders that are only in backups (container since removed) can still be restored
    const live = new Set(asbFolders.map(x => x.key));
    asbItems = asbFolders.concat([{key: '#flash', name: 'Flash drive', sub: 'Unraid config (/boot)', fa: 'usb', flash: true}]);
    (asbPts.archives || []).forEach(a => (a.files || []).forEach(function (fn) {
      const n = fn.replace(/\.tar\.zst$/, '');
      if (!fn.startsWith('_') && fn.endsWith('.tar.zst') && !live.has(n)) { live.add(n); asbItems.push({key: n, name: n, sub: 'only in backups', fa: 'folder-o', containers: []}); }
    }));
    asbDrawItems();
  });
}
let asbItems = [];
function asbDrawItems() { asbTiles('#asbItems', asbFilter(asbItems, $('#asbFind').val()), asbPickItem); if (asbItem) asbMark('#asbItems .asb-tile', asbItem.key); }
function asbMark(sel, key) { $(sel).filter((i, el) => $(el).attr('data-key') === key).addClass('sel'); }

// ---- step 2: restore points that contain the chosen item
function asbPointsFor(it) {
  const snaps = (asbPts.snapshots || []).slice().sort((a, b) => b.time.localeCompare(a.time)), g = [];
  const has = t => s => s.tags.indexOf(t) >= 0;
  if (it.flash) {
    g.push(['Daily and weekly', snaps.filter(has('flash')).map(s => ({type: 'restic', id: s.id, time: s.time, label: asbWhen(s.time)}))]);
  } else {
    g.push(['Just this container', snaps.filter(s => has('single')(s) && (s.paths[0] || '').split('/').pop() === it.key)
      .map(s => ({type: 'restic', id: s.id, time: s.time, label: asbWhen(s.time)}))]);
    g.push(['Daily and weekly', snaps.filter(has('appdata')).map(s => ({type: 'restic', id: s.id, time: s.time, label: asbWhen(s.time)}))]);
  }
  const file = it.flash ? '_flash.tar.zst' : it.key + '.tar.zst';
  g.push(['Monthly archives', (asbPts.archives || []).filter(a => (a.files || []).indexOf(file) >= 0).sort((a, b) => b.month.localeCompare(a.month))
    .map(a => ({type: 'archive', month: a.month, label: asbMonthName(a.month)}))]);
  return g.filter(x => x[1].length);
}
function asbPickItem(it) {
  asbItem = it; asbPoint = null;
  $('#asbS1 .asb-chosen').text('— ' + it.name);
  const box = $('#asbPts').empty(), groups = asbPointsFor(it);
  $('#asbS2').removeClass('off');
  if (!groups.length) box.append($('<div class="asb-none">').text('No backups contain ' + it.name + ' yet.'));
  groups.forEach(function (g) {
    const chips = $('<div class="asb-chips">');
    g[1].forEach(function (p) {
      const c = $('<span class="asb-chip" tabindex="0">').text(p.label);
      if (p.type === 'restic') c.append($('<small>').text(p.id)).attr('title', new Date(p.time).toLocaleString());
      c.on('click', function () { box.find('.asb-chip').removeClass('sel'); c.addClass('sel'); asbPickPoint(p); });
      chips.append(c);
    });
    box.append($('<div class="asb-ptg">').append($('<div>').text(g[0])).append(chips));
  });
  const first = box.find('.asb-chip').first();
  if (first.length) first.trigger('click'); else asbPickPoint(null);
}

function asbRoot() { return asbItem.flash ? 'flash' : ASB_SRC + '/' + asbItem.key; }
function asbPickPoint(p) {
  asbPoint = p; asbSel = asbItem ? asbRoot() : '';
  $('#asbS2 .asb-chosen').text(p ? '— ' + p.label : '');
  $('#asbBrowseBox').hide();
  $('#asbWhat').toggle(!!p).empty();
  if (p) {
    if (p.type === 'restic') $('#asbWhat').append(document.createTextNode('Restores all of ' + asbItem.name + '. '))
      .append($('<a>').text('Only need some files? Pick them').on('click', function () { $('#asbBrowseBox').show(); asbBrowse(asbRoot()); $(this).parent().hide(); }));
    else $('#asbWhat').text('Monthly archives restore the whole folder.');
  }
  asbDrawModes();
}

// optional: browse inside the restore point and narrow down to a file or subfolder
function asbCrumbs(path) {
  const parts = path.split('/'), box = $('#asbCrumbs').empty();
  parts.forEach(function (p, i) {
    if (i) box.append(document.createTextNode(' / '));
    const to = parts.slice(0, i + 1).join('/');
    if (i === 0 && !asbItem.flash) box.append($('<span>').text(p));
    else box.append($('<a>').text(p).on('click', function () { asbBrowse(to); }));
  });
}
function asbSetSel(p) {
  asbSel = p;
  const part = p !== asbRoot();
  $('#asbSelNote').empty().toggle(part);
  if (part) $('#asbSelNote').append(document.createTextNode('Restoring only ')).append($('<code>').text(p.slice(asbRoot().length + 1)))
    .append(document.createTextNode(' ')).append($('<a>').text('(back to the whole folder)').on('click', function () {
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
      if (it.type === 'dir') name.append($('<a class="asb-muted" style="margin-left:8px">').text('open').on('click', function (e) { e.stopPropagation(); asbBrowse(full); }));
      const row = $('<tr>').append(name).append($('<td>').text(it.type === 'dir' ? '' : asbSize(it.size))).append($('<td>').text(asbTime(it.mtime)));
      row.on('click', function () { $('#asbBrowse tr').removeClass('asb-sel'); row.addClass('asb-sel'); asbSetSel(full); });
      if (it.type === 'dir') row.on('dblclick', function () { asbBrowse(full); });
      tb.append(row);
    });
    if (!items.length) tb.html('<tr><td colspan="3" class="asb-muted">Empty folder</td></tr>');
  }).fail(() => tb.html('<tr><td colspan="3" class="asb-fail">Could not read this restore point.</td></tr>'));
}

// ---- step 3: how
function asbModes() {
  const whole = asbItem && asbSel === asbRoot(), users = (asbItem && asbItem.containers) || [];
  return [
    {key: 'replace', icon: 'undo', title: 'Put it back',
     text: asbItem && asbItem.flash ? 'Not for the flash drive: copy it to a folder and pick out what you need.'
       : !whole ? 'Only for a whole container folder.'
       : (users.length ? 'Stops ' + users.join(', ') + ', swaps in the backup, starts ' + (users.length > 1 ? 'them' : 'it') + ' again. ' : 'Swaps in the backup. ') +
         'The current data is kept as ' + asbItem.key + '.before-restore-<date>.',
     ok: whole && asbItem && !asbItem.flash},
    {key: 'folder', icon: 'folder-open', title: 'Copy to a folder', text: 'Safe: puts a copy somewhere else and leaves live data alone.', ok: true},
    {key: 'download', icon: 'download', title: 'Download', text: asbPoint && asbPoint.type === 'restic' ? 'Get it as a .tar file in your browser.' : 'Only from daily and weekly restore points.',
     ok: !!asbPoint && asbPoint.type === 'restic'}
  ];
}
function asbDrawModes() {
  const ready = !!(asbItem && asbPoint);
  $('#asbS3').toggleClass('off', !ready);
  const modes = asbModes();
  if (!modes.some(m => m.key === asbMode && m.ok)) asbMode = (modes.find(m => m.ok) || {}).key || '';
  const box = $('#asbModes').empty();
  modes.forEach(function (m) {
    const el = $('<div class="asb-mode" tabindex="0">').toggleClass('sel', m.key === asbMode).toggleClass('na', !m.ok)
      .append($('<b>').append($('<i class="fa">').addClass('fa-' + m.icon)).append(document.createTextNode(' ' + m.title)))
      .append($('<small>').text(m.text));
    if (m.ok) el.on('click', function () { asbMode = m.key; asbDrawModes(); });
    box.append(el);
  });
  $('#asbTargetRow').toggle(asbMode === 'folder');
  asbSummary();
}
function asbSummary() {
  clearTimeout(asbConfirmT);
  const b = $('#asbGo').removeClass('asb-danger').prop('disabled', !(asbItem && asbPoint && asbMode));
  if (!(asbItem && asbPoint && asbMode)) { $('#asbSum').text('Pick what to restore and from when.'); b.text('Restore'); return; }
  const what = asbSel === asbRoot() ? asbItem.name : asbSel.slice(asbRoot().length + 1) + ' from ' + asbItem.name;
  const when = asbPoint.type === 'archive' ? 'the ' + asbPoint.label + ' archive' : asbPoint.label.replace(/^(Today|Yesterday)/, s => s.toLowerCase());
  const t = {replace: 'Put ' + what + ' back as it was ' + (asbPoint.type === 'archive' ? 'in ' : '') + when + '.',
             folder: 'Copy ' + what + ' as it was ' + (asbPoint.type === 'archive' ? 'in ' : '') + when + ' into the folder above.',
             download: 'Download ' + what + ' as it was ' + when + '.'}[asbMode];
  $('#asbSum').text(t);
  b.text({replace: 'Restore', folder: 'Copy', download: 'Download'}[asbMode]);
}

// ---- go
$(document).on('click', '#asbGo', function () {
  const b = $(this);
  if (asbMode === 'download') {
    window.location = ASB_API + '?action=download&id=' + encodeURIComponent(asbPoint.id) + '&path=' + encodeURIComponent(asbSel); return;
  }
  if (asbMode === 'replace' && !b.hasClass('asb-danger')) {   // a second click confirms; it resets after a few seconds
    const users = asbItem.containers || [];
    b.addClass('asb-danger').text(users.length ? 'Click again: stop ' + users.join(', ') + ' and restore' : 'Click again to replace the live folder');
    asbConfirmT = setTimeout(asbSummary, 6000); return;
  }
  clearTimeout(asbConfirmT);
  const data = {from: asbPoint.type, path: asbSel, mode: asbMode};
  if (asbPoint.type === 'restic') data.id = asbPoint.id; else data.month = asbPoint.month;
  if (asbMode === 'folder') data.target = $('#asbTarget').val();
  b.prop('disabled', true).removeClass('asb-danger').html('<i class="fa fa-spinner fa-spin"></i> Starting...');
  asbPost('restore', data).done(function () { asbWatch(true); })
    .fail(function (x) { asbSummary(); $('#asbRun').show().html('<span class="asb-fail">' + asbEsc((x.responseJSON || {}).error || 'Could not start') + '</span>'); });
});

// progress of the running restore, right here
function asbWatch(started) {
  clearTimeout(asbWatchT);
  asbGet('status').done(function (s) {
    const el = $('#asbRun'), r = (s.jobs || {}).restore || {};
    if (s.running && s.running.indexOf('restore') === 0) {
      const p = s.progress || {}, pct = p.percent != null ? Math.min(100, p.percent) : null;
      let h = '<h4><i class="fa fa-spinner fa-spin"></i> ' + asbEsc(p.step || 'Restoring') + '</h4>' +
        '<div class="asb-bar' + (pct == null ? ' asb-indet' : '') + '"><span style="width:' + (pct || 0) + '%"></span></div>';
      const bits = [];
      if (pct != null) bits.push(pct + '%');
      if (p.total_bytes) bits.push(asbSize(p.bytes_done) + ' of ' + asbSize(p.total_bytes));
      if (p.seconds_remaining) bits.push('about ' + Math.max(1, Math.round(p.seconds_remaining / 60)) + ' min left');
      el.show().html(h + (bits.length ? '<div class="asb-muted">' + asbEsc(bits.join(' · ')) + '</div>' : ''));
      $('#asbGo').prop('disabled', true).text('Restoring...');
      asbWatchT = setTimeout(asbWatch, 2000);
    } else if (started === true) {
      asbWatchT = setTimeout(asbWatch, 1500);   // the job may not have registered yet
    } else if (el.is(':visible')) {
      el.html('<h4>' + asbResult(r.result) + ' &nbsp;' + asbEsc(r.message || '') + '</h4>' +
        '<div class="asb-muted">The full restore log is on the Status / Log tab.</div>');
      asbSummary();
    }
  });
}

$(function () {
  asbGet('settings').done(function (c) { ASB_SRC = c.source_dir || 'appdata'; asbLoad(); });
  $('#asbFind').on('input', asbDrawItems).on('keydown', function (e) {
    if (e.key === 'Enter') { const t = $('#asbItems .asb-tile'); if (t.length === 1) t.trigger('click'); }
  });
  asbGet('status').done(function (s) { if (s.running && s.running.indexOf('restore') === 0) { $('#asbRun').show(); asbWatch(); } });
});
</script>
