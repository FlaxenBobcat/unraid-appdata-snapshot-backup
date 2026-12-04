<div id="asbSetProblems" class="asb-problems"></div>

<form id="asbSettings" onsubmit="return false;">
<div class="title"><span class="left"><i class="fa fa-clock-o title"></i>Daily backup</span></div>
<dl><dt><b>Scheduled backups:</b></dt>
  <dd><select data-k="enabled"><option value="yes">Enabled</option><option value="no">Disabled</option></select></dd></dl>
<dl><dt><b>Backup time (every day):</b></dt><dd><input type="time" data-k="backup_time"></dd></dl>
<dl><dt><b>Pool holding appdata:</b></dt><dd><input type="text" data-k="source_pool" placeholder="/mnt/cache"></dd></dl>
<dl><dt><b>Appdata folder on that pool:</b></dt><dd><input type="text" data-k="source_dir" placeholder="appdata"></dd></dl>
<blockquote class="inline_help"><p>Each run takes an instant read-only btrfs snapshot of the whole pool, backs up only the appdata
folder from it, then deletes that snapshot. Containers never stop. The pool must be btrfs.</p></blockquote>
<dl><dt><b>Backup repository (restic):</b></dt><dd><input type="text" data-k="repo_path" style="width:420px"></dd></dl>
<blockquote class="inline_help"><p>Where the restic backups are stored. Use a disk path such as <code>/mnt/disk6/backups/restic</code>
to keep it on one disk, separate from the monthly archives. The local repository has no password.</p></blockquote>
<dl><dt><b>Keep daily backups:</b></dt><dd><input type="number" min="0" data-k="keep_daily" data-num></dd></dl>
<dl><dt><b>Keep weekly backups:</b></dt><dd><input type="number" min="0" data-k="keep_weekly" data-num></dd></dl>
<dl><dt><b>Also back up the flash drive:</b></dt>
  <dd><select data-k="flash_enabled"><option value="yes">Yes</option><option value="no">No</option></select></dd></dl>

<div class="title"><span class="left"><i class="fa fa-check-square-o title"></i>Integrity check</span></div>
<dl><dt><b>Weekly check:</b></dt>
  <dd><select data-k="check_enabled"><option value="yes">Enabled</option><option value="no">Disabled</option></select></dd></dl>
<dl><dt><b>Data read each week:</b></dt>
  <dd><select data-k="check_parts" data-num>
    <option value="2">50% (everything every 2 weeks)</option><option value="3">33% (every 3 weeks)</option>
    <option value="4">25% (everything every 4 weeks)</option><option value="6">17% (every 6 weeks)</option>
    <option value="8">12.5% (every 8 weeks)</option></select></dd></dl>
<dl><dt><b>Check day and time:</b></dt>
  <dd><select data-k="check_weekday" data-num><option value="0">Sunday</option><option value="1">Monday</option><option value="2">Tuesday</option>
    <option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option></select>
    <input type="time" data-k="check_time"></dd></dl>
<blockquote class="inline_help"><p>Each week a different slice of the backup data is re-read and verified against its checksums,
so all of it is checked once per cycle.</p></blockquote>

<div class="title"><span class="left"><i class="fa fa-archive title"></i>Monthly full archive</span></div>
<dl><dt><b>Monthly archive:</b></dt>
  <dd><select data-k="archive_enabled"><option value="yes">Enabled</option><option value="no">Disabled</option></select></dd></dl>
<dl><dt><b>Archive folder:</b></dt><dd><input type="text" data-k="archive_path" style="width:420px"></dd></dl>
<dl><dt><b>Day of month and time:</b></dt><dd><input type="number" min="1" max="28" data-k="archive_day" data-num style="width:70px">
  <input type="time" data-k="archive_time"></dd></dl>
<dl><dt><b>Keep monthly archives:</b></dt><dd><input type="number" min="1" data-k="keep_archives" data-num></dd></dl>
<blockquote class="inline_help"><p>A plain <code>.tar.zst</code> per folder, made from a snapshot (no downtime) and tested after writing.
Independent of restic, so it still works if the restic repository is ever damaged. Put it on a different disk from the repository.</p></blockquote>

<div class="title"><span class="left"><i class="fa fa-ban title"></i>Exclusions and folders</span></div>
<dl><dt><b>Global exclusions:</b><br><span class="asb-muted">one per line, relative to the appdata folder</span></dt>
  <dd><textarea data-k="excludes" data-lines class="asb-ex" rows="5" style="width:520px"></textarea></dd></dl>
<blockquote class="inline_help"><p>Example: <code>Plex-Media-Server/Library/Application Support/Plex Media Server/Cache</code>.
Wildcards like <code>*/logs</code> work.</p></blockquote>
<table class="asb-table" id="asbFolders"><thead><tr><th>Folder</th><th>Used by</th><th>Skip</th><th>Exclude inside this folder (one per line)</th></tr></thead><tbody></tbody></table>

<div class="title"><span class="left"><i class="fa fa-database title"></i>Live database dumps</span></div>
<blockquote class="inline_help" style="display:block"><p>Optional. Dumps a database container right before the snapshot (it keeps running),
saved in <code>appdata/.asb-dumps</code>. Snapshots are already crash-safe; this adds a clean dump for important databases.</p></blockquote>
<table class="asb-table" id="asbDbs"><thead><tr><th>Container</th><th>Engine</th><th>User</th><th></th></tr></thead><tbody></tbody></table>
<button type="button" onclick="asbAddDb({})">Add database</button>

<div class="title"><span class="left"><i class="fa fa-code title"></i>User script hooks</span></div>
<table class="asb-table" id="asbHooks"><tbody></tbody></table>
<blockquote class="inline_help" style="display:block"><p>Scripts run with <code>bash</code> and get <code>ASB_JOB</code>, <code>ASB_HOOK</code>,
<code>ASB_SNAPSHOT</code> and <code>ASB_RESULT</code> in their environment. A missing or failing script is logged as a warning and the backup carries on.</p></blockquote>

<div class="title"><span class="left"><i class="fa fa-bell title"></i>Notifications</span></div>
<dl><dt><b>Send notifications for:</b></dt>
  <dd><select data-k="notify"><option value="errors">Errors only</option><option value="warnings">Errors and warnings</option>
    <option value="all">Everything (including successful runs)</option><option value="none">Nothing</option></select></dd></dl>

<dl><dt>&nbsp;</dt><dd><button type="button" id="asbSave">Apply</button> <span id="asbSaveMsg" class="asb-muted"></span></dd></dl>
</form>

<script>
const ASB_HOOKS = [['pre_run','Before the run starts'],['pre_snapshot','Before the snapshot'],['post_snapshot','After the snapshot (backup reads the frozen copy)'],
  ['post_backup','After the restic backup'],['post_run','At the very end (always)'],['pre_archive','Before the monthly archive'],['post_archive','After the monthly archive']];
let asbConf = {}, asbScripts = [], asbCtrs = [];

function asbAddDb(d) {
  const opts = asbCtrs.map(c => '<option' + (c === d.container ? ' selected' : '') + '>' + asbEsc(c) + '</option>').join('');
  $('#asbDbs tbody').append('<tr><td><select class="db-c">' + opts + '</select></td>' +
    '<td><select class="db-e"><option value="postgres"' + (d.engine === 'postgres' ? ' selected' : '') + '>PostgreSQL</option>' +
    '<option value="mariadb"' + (d.engine === 'mariadb' || d.engine === 'mysql' ? ' selected' : '') + '>MariaDB / MySQL</option></select></td>' +
    '<td><input type="text" class="db-u" value="' + asbEsc(d.user || '') + '" placeholder="postgres / root"></td>' +
    '<td><a href="#" onclick="$(this).closest(\'tr\').remove();return false;"><i class="fa fa-trash"></i></a></td></tr>');
}

function asbLoadSettings() {
  $.when(asbGet('settings'), asbGet('folders'), asbGet('userscripts'), asbGet('containers')).done(function (s, f, us, ct) {
    asbConf = s[0]; asbScripts = us[0]; asbCtrs = ct[0];
    $('#asbSettings [data-k]').each(function () {
      const k = $(this).data('k'); let v = asbConf[k];
      if ($(this).is('[data-lines]')) v = (v || []).join('\n');
      $(this).val(v);
    });
    const tb = $('#asbFolders tbody').empty();
    f[0].filter(x => x.dir).forEach(function (x) {
      const fc = (asbConf.folders || {})[x.name] || {};
      tb.append('<tr data-f="' + asbEsc(x.name) + '"><td>' + asbEsc(x.name) + '</td><td class="asb-muted">' +
        (x.containers.length ? asbEsc(x.containers.join(', ')) : 'no container') + '</td>' +
        '<td><input type="checkbox" class="f-skip"' + (fc.skip === 'yes' ? ' checked' : '') + '></td>' +
        '<td><textarea class="asb-ex f-ex" rows="1">' + asbEsc((fc.exclude || []).join('\n')) + '</textarea></td></tr>');
    });
    $('#asbDbs tbody').empty(); (asbConf.db_dumps || []).forEach(asbAddDb);
    const hb = $('#asbHooks tbody').empty();
    ASB_HOOKS.forEach(function (h) {
      const cur = (asbConf.hooks || {})[h[0]] || '';
      let opts = '<option value="">(none)</option>' + asbScripts.map(p => '<option value="' + asbEsc(p) + '"' + (p === cur ? ' selected' : '') + '>' +
        asbEsc(p.split('/').slice(-2, -1)[0]) + '</option>').join('');
      if (cur && asbScripts.indexOf(cur) < 0) opts += '<option value="' + asbEsc(cur) + '" selected>MISSING: ' + asbEsc(cur) + '</option>';
      hb.append('<tr><td style="width:40%">' + asbEsc(h[1]) + '</td><td><select data-hook="' + h[0] + '">' + opts + '</select></td></tr>');
    });
    asbProblems('#asbSetProblems');
  });
}

$('#asbSave').on('click', function () {
  const s = {};
  $('#asbSettings [data-k]').each(function () {
    const k = $(this).data('k'); let v = $(this).val();
    if ($(this).is('[data-num]')) v = Number(v);
    if ($(this).is('[data-lines]')) v = v.split('\n').map(x => x.trim()).filter(Boolean);
    s[k] = v;
  });
  s.folders = {};
  $('#asbFolders tbody tr').each(function () {
    const ex = $(this).find('.f-ex').val().split('\n').map(x => x.trim()).filter(Boolean);
    const skip = $(this).find('.f-skip').is(':checked');
    if (skip || ex.length) s.folders[$(this).data('f')] = {skip: skip ? 'yes' : 'no', exclude: ex};
  });
  s.db_dumps = [];
  $('#asbDbs tbody tr').each(function () {
    s.db_dumps.push({container: $(this).find('.db-c').val(), engine: $(this).find('.db-e').val(), user: $(this).find('.db-u').val()});
  });
  s.hooks = {};
  $('#asbHooks select').each(function () { s.hooks[$(this).data('hook')] = $(this).val(); });
  s.hook_timeout = asbConf.hook_timeout || 3600;
  s.cache_dir = asbConf.cache_dir || '';
  $('#asbSaveMsg').text('Saving...');
  asbPost('save', {settings: JSON.stringify(s)}).done(function (r) {
    $('#asbSaveMsg').text('Saved. Schedule updated.');
    asbProblems('#asbSetProblems');
  }).fail(function () { $('#asbSaveMsg').text('Save failed'); });
});

$(asbLoadSettings);
</script>
