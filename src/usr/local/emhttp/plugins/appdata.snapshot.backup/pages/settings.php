<div id="asbSetProblems" class="asb-problems"></div>

<!-- First-time setup: two decisions, everything else uses sensible defaults -->
<div id="asbSetup" class="asb-panel" style="display:none">
  <h3>Set up appdata backups</h3>
  <p>Backups are taken from an instant snapshot, so your containers keep running. Pick where they go and you're done.
     Everything else starts with sensible defaults that you can change later.</p>
  <dl><dt><b>Backups go on:</b></dt><dd><select id="asbSetupRepo"></select></dd></dl>
  <blockquote class="inline_help"><p>The disk that holds the daily and weekly backups. The disks with the most free space are listed first.</p></blockquote>
  <dl><dt><b>Monthly archives go on:</b></dt><dd><select id="asbSetupArch"></select></dd></dl>
  <blockquote class="inline_help"><p>A second, independent copy made once a month. Keeping it on a <b>different disk</b> means one failing
    disk can't take out both copies.</p></blockquote>
  <div class="asb-muted" id="asbSetupPaths" style="margin:4px 0 10px"></div>
  <p class="asb-muted">Defaults: every night at 03:00 · keep 7 daily and 4 weekly · 3 monthly archives · flash drive included ·
    databases found automatically (<span id="asbSetupDbs">checking...</span>) · integrity check every Sunday · notifications for errors and warnings.</p>
  <button type="button" id="asbSetupGo">Start backing up</button>
  <button type="button" id="asbSetupCustom">Customise first</button>
  <span id="asbSetupMsg" class="asb-muted"></span>
</div>

<form id="asbSettings" onsubmit="return false;" class="asb-basic" style="display:none">
<div class="asb-viewbar">
  <span class="asb-adv-note" id="asbAdvNote"></span>
  <label class="asb-switch"><input type="checkbox" id="asbAdvToggle"><span></span></label>
  <span id="asbAdvLabel">Basic view</span>
</div>

<div class="title"><span class="left"><i class="fa fa-clock-o title"></i>Daily backups</span></div>
<dl><dt><b>Scheduled backups:</b></dt><dd><?= asb_switch('enabled') ?></dd></dl>
<blockquote class="inline_help"><p>When this is on, a backup runs automatically every day. When it's off, nothing runs on its own,
  but you can still use "Back up now" on the Status tab.</p></blockquote>
<dl><dt><b>Time:</b></dt><dd><input type="time" data-k="backup_time"></dd></dl>
<blockquote class="inline_help"><p>What time the daily backup starts. Your containers keep running, so pick any quiet time.
  Usually only the first backup takes long; after that it only copies what changed.</p></blockquote>
<dl><dt><b>Backups go to:</b></dt><dd><input type="text" data-k="repo_path" style="width:420px"></dd></dl>
<blockquote class="inline_help"><p>The folder where the daily and weekly backups are kept. A path on one disk,
  such as <code>/mnt/disk6/backups/...</code>, keeps them on that disk. The local backups have no password. To move them to another disk later,
  just change this folder and click Apply: you'll be asked whether to move the existing backups across.</p></blockquote>
<dl><dt><b>Keep daily backups:</b></dt><dd><input type="number" min="0" data-k="keep_daily" data-num style="width:80px"></dd></dl>
<blockquote class="inline_help"><p>How many of the most recent days you can go back to. 7 means you can restore how things were on any of the last 7 days.</p></blockquote>
<dl><dt><b>Keep weekly backups:</b></dt><dd><input type="number" min="0" data-k="keep_weekly" data-num style="width:80px"></dd></dl>
<blockquote class="inline_help"><p>Beyond the daily backups, keep one backup per week for this many weeks.
  Because only changes are stored, extra restore points take up little space.</p></blockquote>
<dl><dt><b>Include the flash drive:</b></dt><dd><?= asb_switch('flash_enabled') ?></dd></dl>
<blockquote class="inline_help"><p>Also back up the USB flash drive Unraid boots from. It holds your server's configuration:
  disks, shares, Docker templates and plugins. It's small and worth keeping.</p></blockquote>

<div class="title"><span class="left"><i class="fa fa-archive title"></i>Monthly full archive</span></div>
<dl><dt><b>Monthly archive:</b></dt><dd><?= asb_switch('archive_enabled') ?></dd></dl>
<blockquote class="inline_help"><p>Once a month, also save a complete copy of each container's folder as a normal <code>.tar.zst</code> file.
  It doesn't depend on the backup tool, so if the main backups were ever damaged you could still extract these by hand.</p></blockquote>
<dl><dt><b>Archives go to:</b></dt><dd><input type="text" data-k="archive_path" style="width:420px"></dd></dl>
<blockquote class="inline_help"><p>Where the monthly archives are kept. Use a <b>different disk</b> from the daily backups. Change it any time;
  you'll be offered to move the existing archives.</p></blockquote>
<dl><dt><b>Keep monthly archives:</b></dt><dd><input type="number" min="1" data-k="keep_archives" data-num style="width:80px"></dd></dl>
<blockquote class="inline_help"><p>How many months of full archives to keep. Each one is a complete copy, so each one uses the full size.</p></blockquote>
<div class="asb-adv">
<dl><dt><b>Day of month and time:</b></dt><dd><span class="asb-row"><input type="number" min="1" max="28" data-k="archive_day" data-num style="width:70px">
  <input type="time" data-k="archive_time"></span></dd></dl>
<blockquote class="inline_help"><p>When the monthly archive is made, for example the 1st of the month at 04:00. Days 29 to 31 are not offered because
  some months don't have them.</p></blockquote>
</div>

<div class="title"><span class="left"><i class="fa fa-check-square-o title"></i>Integrity check</span></div>
<dl><dt><b>Weekly integrity check:</b></dt><dd><?= asb_switch('check_enabled') ?></dd></dl>
<blockquote class="inline_help"><p>Once a week, read back part of the stored backups and check nothing has been damaged on disk.
  You get a notification if a problem is found, before you ever need to restore.</p></blockquote>
<div class="asb-adv">
<dl><dt><b>How much to check each week:</b></dt>
  <dd><select data-k="check_parts" data-num>
    <option value="2">50%, so everything every 2 weeks</option><option value="3">33%, so everything every 3 weeks</option>
    <option value="4">25%, so everything every 4 weeks</option><option value="6">17%, so everything every 6 weeks</option>
    <option value="8">12.5%, so everything every 8 weeks</option></select></dd></dl>
<blockquote class="inline_help"><p>Each week a <i>different</i> slice is read, so all of it gets checked over the cycle.
  A bigger slice finds problems sooner but keeps the disk busy for longer.</p></blockquote>
<dl><dt><b>Day and time:</b></dt>
  <dd><span class="asb-row"><select data-k="check_weekday" data-num><option value="0">Sunday</option><option value="1">Monday</option><option value="2">Tuesday</option>
    <option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option></select>
    <input type="time" data-k="check_time"></span></dd></dl>
<blockquote class="inline_help"><p>When the weekly check runs. It only reads, so it's safe at any time, but it does keep that disk busy.</p></blockquote>
</div>

<div class="title"><span class="left"><i class="fa fa-database title"></i>Databases</span></div>
<dl><dt><b>Dumped before each backup:</b></dt><dd><span id="asbDbSummary" class="asb-muted">checking...</span></dd></dl>
<blockquote class="inline_help"><p>Database containers (PostgreSQL, MariaDB/MySQL, MongoDB) are found automatically and exported to a file just before
  each backup, while they keep running. The snapshot is already safe for databases; the export is a second, extra-safe copy
  of the ones that matter most. New database containers are added automatically and you get a notification.</p></blockquote>
<div class="asb-adv">
<dl><dt><b>Find databases automatically:</b></dt><dd><?= asb_switch('db_auto') ?></dd></dl>
<blockquote class="inline_help"><p>Turn off if you'd rather nothing is exported automatically. The snapshot still includes the database files.</p></blockquote>
<table class="asb-table" id="asbDbs"><thead><tr><th>Container</th><th>Type</th><th>User</th><th>Export it</th></tr></thead><tbody></tbody></table>
</div>

<div class="asb-adv">
<div class="title"><span class="left"><i class="fa fa-ban title"></i>What to leave out</span></div>
<dl><dt><b>Leave out everywhere:</b></dt>
  <dd><textarea data-k="excludes" data-lines class="asb-ex" rows="4" style="width:520px" placeholder="*/logs&#10;*/cache"></textarea></dd></dl>
<blockquote class="inline_help"><p>Files or folders that never need backing up, one per line, written relative to the appdata folder.
  For example <code>*/logs</code> leaves out every folder called "logs". Caches and logs rebuild themselves, so leaving them out saves space.</p></blockquote>
<dl><dt><b>Rules for one container's folder:</b></dt><dd>
  <select id="asbRuleAdd"><option value="">Add a rule for...</option></select></dd></dl>
<blockquote class="inline_help"><p>Skip a container's folder completely, or leave out parts of it, for example Plex's <code>Cache</code> folder.
  Only folders with a rule are listed.</p></blockquote>
<table class="asb-table" id="asbFolders"><thead><tr><th>Folder</th><th>Used by</th><th>Skip it all</th><th>Leave out inside it (one per line)</th><th></th></tr></thead><tbody></tbody></table>

<div class="title"><span class="left"><i class="fa fa-code title"></i>User script hooks</span></div>
<blockquote class="inline_help asb-help-open asb-indent"><p>Run one of your User Scripts at a point in the backup, for example to pause something. Scripts get
  <code>ASB_JOB</code>, <code>ASB_HOOK</code>, <code>ASB_SNAPSHOT</code> and <code>ASB_RESULT</code>. A missing or failing script is
  logged as a warning and the backup carries on.</p></blockquote>
<table class="asb-table" id="asbHooks"><tbody></tbody></table>

<div class="title"><span class="left"><i class="fa fa-hdd-o title"></i>Source</span></div>
<dl><dt><b>Pool holding appdata:</b></dt><dd><input type="text" data-k="source_pool" placeholder="/mnt/cache"></dd></dl>
<blockquote class="inline_help"><p>The btrfs pool that holds your appdata. The whole pool is snapshotted for a moment,
  but only the appdata folder is backed up. Then the snapshot is deleted.</p></blockquote>
<dl><dt><b>Appdata folder on that pool:</b></dt><dd><input type="text" data-k="source_dir" placeholder="appdata"></dd></dl>
<blockquote class="inline_help"><p>The folder name on the pool, normally <code>appdata</code>.</p></blockquote>
</div>

<div class="title"><span class="left"><i class="fa fa-bell title"></i>Notifications</span></div>
<dl><dt><b>Tell me about:</b></dt>
  <dd><select data-k="notify"><option value="errors">Errors only</option><option value="warnings">Errors and warnings</option>
    <option value="all">Everything, including successful backups</option><option value="none">Nothing</option></select></dd></dl>
<blockquote class="inline_help"><p>Which results are sent as Unraid notifications (and on to Discord, email and so on, if you've set those up).
  "Errors and warnings" means you only hear about it when something needs a look.</p></blockquote>

<dl><dt>&nbsp;</dt><dd><button type="button" id="asbSave" disabled>Apply</button> <span id="asbSaveMsg" class="asb-muted"></span></dd></dl>
</form>

<script>
const ASB_HOOKS = [['pre_run','Before the backup starts'],['pre_snapshot','Just before the snapshot'],['post_snapshot','Just after the snapshot'],
  ['post_backup','After the backup is stored'],['post_run','At the very end (always runs)'],['pre_archive','Before the monthly archive'],['post_archive','After the monthly archive']];
const ASB_ADV_KEYS = ['archive_day','archive_time','check_parts','check_weekday','check_time','db_auto','excludes','source_pool','source_dir'];
let asbConf = {}, asbDefs = {}, asbFolderList = [], asbDirty = false;

function asbVal(el) {
  const $e = $(el);
  if ($e.is('[data-yn]')) return $e.is(':checked') ? 'yes' : 'no';
  let v = $e.val();
  if ($e.is('[data-num]')) return Number(v);
  if ($e.is('[data-lines]')) return v.split('\n').map(x => x.trim()).filter(Boolean);
  return v;
}
function asbSetVal(el, v) {
  const $e = $(el);
  if ($e.is('[data-yn]')) $e.prop('checked', v === 'yes');
  else if ($e.is('[data-lines]')) $e.val((v || []).join('\n'));
  else $e.val(v);
}

function asbSetView(adv) {
  $('#asbSettings').toggleClass('asb-basic', !adv);
  $('#asbAdvToggle').prop('checked', adv);
  $('#asbAdvLabel').text(adv ? 'Advanced view' : 'Basic view');
  localStorage.setItem('asbAdvanced', adv ? '1' : '0');
  asbAdvNote();
}
function asbAdvNote() {   // in Basic view, say when hidden settings have been changed
  if (!$('#asbSettings').hasClass('asb-basic')) { $('#asbAdvNote').text(''); return; }
  let n = ASB_ADV_KEYS.filter(k => JSON.stringify(asbConf[k]) !== JSON.stringify(asbDefs[k])).length;
  n += Object.keys(asbConf.folders || {}).length + Object.values(asbConf.hooks || {}).filter(Boolean).length + Object.keys(asbConf.db_overrides || {}).length;
  $('#asbAdvNote').html(n ? n + ' advanced setting' + (n > 1 ? 's' : '') + ' changed &middot; <a href="#" onclick="asbSetView(true);return false;">show</a>' : '');
}

function asbFolderRow(name, fc) {
  const f = asbFolderList.find(x => x.name === name) || {containers: []};
  return $('<tr data-f="' + asbEsc(name) + '"><td>' + asbEsc(name) + '</td><td class="asb-muted">' + asbEsc(f.containers.join(', ') || 'no container') + '</td>' +
    '<td><input type="checkbox" class="f-skip"' + (fc.skip === 'yes' ? ' checked' : '') + '></td>' +
    '<td><textarea class="asb-ex f-ex" rows="1">' + asbEsc((fc.exclude || []).join('\n')) + '</textarea></td>' +
    '<td><a href="#" title="Remove rule" onclick="$(this).closest(\'tr\').remove();asbChanged();return false;"><i class="fa fa-trash"></i></a></td></tr>');
}

function asbRenderDbs(dbs) {
  const on = dbs.filter(d => d.enabled !== 'no');
  $('#asbDbSummary').text(asbConf.db_auto !== 'yes' ? 'Automatic detection is off' :
    (on.length ? on.map(d => d.container + ' (' + d.engine + ')').join(', ') : 'No database containers found'));
  $('#asbSetupDbs').text(on.length ? on.map(d => d.container).join(', ') : 'none found');
  const tb = $('#asbDbs tbody').empty();
  dbs.forEach(function (d) {
    tb.append('<tr data-c="' + asbEsc(d.container) + '"><td>' + asbEsc(d.container) + '<div class="asb-muted">' + asbEsc(d.image) + '</div></td><td>' + asbEsc(d.engine) + '</td>' +
      '<td>' + (d.engine === 'postgres' ? '<input type="text" class="db-u" value="' + asbEsc(d.user_override) + '" placeholder="' + asbEsc(d.user) + '" style="width:140px">' : '<span class="asb-muted">uses root from the container</span>') + '</td>' +
      '<td><label class="asb-switch"><input type="checkbox" class="db-on"' + (d.enabled !== 'no' ? ' checked' : '') + '><span></span></label></td></tr>');
  });
  if (!dbs.length) tb.html('<tr><td colspan="4" class="asb-muted">No database containers found.</td></tr>');
}

function asbLoadSettings() {
  $.when(asbGet('settings'), asbGet('folders'), asbGet('userscripts'), asbGet('dbs')).done(function (s, f, us, dbs) {
    asbConf = s[0]; asbDefs = asbConf._defaults || {}; asbFolderList = f[0].filter(x => x.dir);
    $('#asbSettings [data-k]').each(function () { asbSetVal(this, asbConf[$(this).data('k')]); });

    const tb = $('#asbFolders tbody').empty();
    Object.keys(asbConf.folders || {}).sort().forEach(n => tb.append(asbFolderRow(n, asbConf.folders[n])));
    $('#asbRuleAdd').html('<option value="">Add a rule for...</option>' + asbFolderList.map(x => '<option>' + asbEsc(x.name) + '</option>').join(''));

    const hb = $('#asbHooks tbody').empty();
    ASB_HOOKS.forEach(function (h) {
      const cur = (asbConf.hooks || {})[h[0]] || '';
      let opts = '<option value="">None</option>' + us[0].map(p => '<option value="' + asbEsc(p) + '"' + (p === cur ? ' selected' : '') + '>' +
        asbEsc(p.split('/').slice(-2, -1)[0]) + '</option>').join('');
      if (cur && us[0].indexOf(cur) < 0) opts += '<option value="' + asbEsc(cur) + '" selected>Missing: ' + asbEsc(cur) + '</option>';
      hb.append('<tr><td style="width:40%">' + asbEsc(h[1]) + '</td><td><select data-hook="' + h[0] + '">' + opts + '</select></td></tr>');
    });
    asbRenderDbs(dbs[0]);

    if (asbConf.setup_done !== 'yes') { asbShowSetup(); } else { $('#asbSettings').show(); }
    asbSetView(localStorage.getItem('asbAdvanced') === '1');
    asbHelpIcons('#asbSetup'); asbHelpIcons('#asbSettings');
    asbDirty = false; $('#asbSave').prop('disabled', true);
    asbProblems('#asbSetProblems', '#asbSettings');
  });
}

function asbShowSetup() {
  $('#asbSetup').show();
  asbGet('disks').done(function (d) {
    const opts = d.map(x => '<option value="' + asbEsc(x.path) + '">' + asbEsc(x.path.replace('/mnt/', '')) + ' (' + asbSize(x.free) + ' free of ' + asbSize(x.size) + ')</option>').join('');
    $('#asbSetupRepo').html(opts).val(d[0] ? d[0].path : '');
    $('#asbSetupArch').html(opts).val(d[1] ? d[1].path : (d[0] ? d[0].path : ''));
    asbSetupPaths();
  });
}
function asbSetupPaths() {
  const r = $('#asbSetupRepo').val(), a = $('#asbSetupArch').val();
  $('#asbSetupPaths').html('Backups: <code>' + r + '/backups/appdata-snapshot-backup/restic</code><br>Archives: <code>' + a + '/backups/appdata-snapshot-backup/monthly</code>' +
    (r === a ? '<div class="asb-field-err">Both are on the same disk. A different disk for the archives is safer.</div>' : ''));
}
$('#asbSetupRepo, #asbSetupArch').on('change', asbSetupPaths);
$('#asbSetupGo').on('click', function () {
  $('#asbSetupMsg').text('Saving...');
  asbPost('setup', {repo_path: $('#asbSetupRepo').val() + '/backups/appdata-snapshot-backup/restic',
                    archive_path: $('#asbSetupArch').val() + '/backups/appdata-snapshot-backup/monthly'}).done(function () {
    $('#asbSetup').hide();
    swal({title: 'Backups are set up', text: 'The first backup runs tonight at 03:00. Want to run it now instead? Containers keep running.',
      type: 'success', showCancelButton: true, confirmButtonText: 'Back up now', cancelButtonText: 'Tonight is fine'}, function () {
        asbPost('run', {job: 'backup'}); $('#tab2').click();
    });
    asbLoadSettings();
  }).fail(function (x) { $('#asbSetupMsg').text((x.responseJSON || {}).error || 'Failed'); });
});
$('#asbSetupCustom').on('click', function () {
  $('#asbSetup').hide(); $('#asbSettings').show();
  $('[data-k=repo_path]').val($('#asbSetupRepo').val() + '/backups/appdata-snapshot-backup/restic');
  $('[data-k=archive_path]').val($('#asbSetupArch').val() + '/backups/appdata-snapshot-backup/monthly');
  asbChanged();
});

function asbChanged() { asbDirty = true; $('#asbSave').prop('disabled', false); $('#asbSaveMsg').text('Unsaved changes'); }
$('#asbSettings').on('change input', 'input, select, textarea', function (e) { if (e.target.id !== 'asbAdvToggle') asbChanged(); });
$('#asbAdvToggle').on('change', function () { asbSetView(this.checked); });
$('#asbRuleAdd').on('change', function () {
  const n = $(this).val(); if (!n) return;
  if (!$('#asbFolders tr').filter(function () { return $(this).attr('data-f') === n; }).length) $('#asbFolders tbody').append(asbFolderRow(n, {}));
  $(this).val(''); asbChanged();
});
window.addEventListener('beforeunload', function (e) { if (asbDirty) { e.preventDefault(); e.returnValue = ''; } });

$('#asbSave').on('click', function () {
  const s = {};
  $('#asbSettings [data-k]').each(function () { s[$(this).data('k')] = asbVal(this); });
  s.folders = {};
  $('#asbFolders tbody tr').each(function () {
    const ex = $(this).find('.f-ex').val().split('\n').map(x => x.trim()).filter(Boolean);
    const skip = $(this).find('.f-skip').is(':checked');
    if (skip || ex.length) s.folders[$(this).data('f')] = {skip: skip ? 'yes' : 'no', exclude: ex};
  });
  s.db_overrides = {};
  $('#asbDbs tbody tr[data-c]').each(function () {
    const on = $(this).find('.db-on').is(':checked'), u = ($(this).find('.db-u').val() || '').trim();
    if (!on || u) s.db_overrides[$(this).data('c')] = {enabled: on ? 'yes' : 'no', user: u};
  });
  s.db_extra = asbConf.db_extra || [];
  s.hooks = {};
  $('#asbHooks select').each(function () { s.hooks[$(this).data('hook')] = $(this).val(); });
  ['hook_timeout', 'cache_dir'].forEach(k => { if (asbConf[k] !== undefined) s[k] = asbConf[k]; });
  s.setup_done = 'yes';

  // A backup folder was changed: offer to move what's already there instead of silently starting over
  asbGet('status').done(function (st) {
    const moves = [];
    if (asbConf.setup_done === 'yes' && s.repo_path !== asbConf.repo_path && st.repo.size > 0)
      moves.push({what: 'repo', key: 'repo_path', label: 'daily and weekly backups', from: asbConf.repo_path, to: s.repo_path, size: st.repo.size});
    if (asbConf.setup_done === 'yes' && s.archive_path !== asbConf.archive_path && st.archive.size > 0)
      moves.push({what: 'archive', key: 'archive_path', label: 'monthly archives', from: asbConf.archive_path, to: s.archive_path, size: st.archive.size});
    if (!moves.length) return asbDoSave(s, {});
    const m = moves[0];
    swal({title: 'Move your existing backups?', type: 'info', html: true, showCancelButton: true,
      text: 'There are ' + asbSize(m.size) + ' of ' + m.label + ' in<br><code>' + asbEsc(m.from) + '</code><br><br>' +
        '<b>Move them</b>: copy everything to the new folder, check every file, then remove the old copy. Backups are paused while it runs.<br><br>' +
        '<b>Start fresh</b>: use the new folder from now on and leave the old backups where they are.',
      confirmButtonText: 'Move them', cancelButtonText: 'Start fresh'
    }, function (move) {
      if (!move) return asbDoSave(s, {});
      const keep = {}; moves.forEach(x => keep['keep_' + x.key] = 1);   // the move job switches the setting once the copy is verified
      asbDoSave(s, keep).done(function () {
        // one job moves everything, one after the other
        asbPost('run', {job: 'move', moves: JSON.stringify(moves.map(x => ({what: x.what, path: x.to})))}).done(function () {
          setTimeout(function () { swal('Moving', 'Follow it on the Status / Log tab. The setting switches over once every file has been checked.', 'success'); }, 200);
        }).fail(function (x) {
          setTimeout(function () { swal('Not moved', ((x.responseJSON || {}).error || 'Could not start the move.') +
            ' Your other settings were saved; the backup folders were left as they were. Try Apply again later.', 'warning'); }, 200);
          asbLoadSettings();
        });
      });
    });
  });
});

function asbDoSave(s, extra) {
  $('#asbSaveMsg').text('Saving...');
  return asbPost('save', Object.assign({settings: JSON.stringify(s)}, extra)).done(function () {
    asbDirty = false; asbLoadSettings(); $('#asbSaveMsg').text('Saved. Schedule updated.');
  }).fail(function () { $('#asbSaveMsg').text('Save failed'); });
}

$(asbLoadSettings);
</script>
