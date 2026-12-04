<div id="asbStProblems" class="asb-problems"></div>
<div id="asbProgress" class="asb-progress" style="display:none"></div>
<div class="asb-cards" id="asbCards"></div>
<div class="asb-cards" id="asbStorage"></div>

<p class="asb-actions">
  <button type="button" onclick="asbRun('backup','Start a backup now? Containers keep running.')">Back up now</button>
  <select id="asbOne" title="Back up just one container's folder, e.g. before you change something in it"><option value="">Back up one container...</option></select>
  <button type="button" onclick="asbRun('check','Run this week\'s integrity check now?')">Check now</button>
  <button type="button" onclick="asbRun('archive','Make (or remake) this month\'s full archive now?')">Make monthly archive now</button>
</p>

<div class="title"><span class="left"><i class="fa fa-file-text-o title"></i>Log</span>
  <span class="right"><select id="asbLogSel">
    <option value="current">Latest job</option><option value="backup">Last backup</option><option value="check">Last check</option>
    <option value="archive">Last monthly archive</option><option value="restore">Last restore</option><option value="external">Last off-site copy</option><option value="move">Last move</option>
  </select></span></div>
<div class="asb-muted" id="asbLogFile"></div>
<div class="asb-log" id="asbLog"></div>

<script>
const ASB_JOBS = [['backup','Daily backup'],['check','Integrity check'],['archive','Monthly archive'],['restore','Last restore'],['move','Last move']];
const ASB_JOB_NAMES = {backup: 'Backup', check: 'Integrity check', archive: 'Monthly archive', restore: 'Restore', move: 'Moving backups', external: 'Off-site copy'};
let asbTimer = null, asbDestNames = null;

function asbDur(sec) {
  sec = Math.max(0, Math.round(sec));
  if (sec < 60) return sec + ' s';
  const h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
  return h ? h + ' h ' + m + ' min' : m + ' min';
}

function asbStartJob(data, q) {
  swal({title: 'Start?', text: q, type: 'info', showCancelButton: true, confirmButtonText: 'Start'}, function () {
    asbPost('run', data).done(function () { $('#asbLogSel').val('current'); setTimeout(asbRefresh, 1500); })
      .fail(function (x) { setTimeout(function () { swal('Not started', (x.responseJSON || {}).error || 'Error', 'warning'); }, 200); });
  });
}
function asbRun(job, q) { asbStartJob({job: job}, q); }

// one-container backup: lists appdata folders with the containers that use them
function asbLoadFolders() {
  asbGet('folders').done(function (list) {
    const sel = $('#asbOne');
    list.filter(f => f.dir && f.name[0] !== '.').sort((a, b) => a.name.localeCompare(b.name)).forEach(function (f) {
      const used = f.containers.length && !(f.containers.length === 1 && f.containers[0] === f.name) ? ' (' + f.containers.join(', ') + ')' : '';
      sel.append($('<option>').val(f.name).text(f.name + used));
    });
  });
}
$('#asbOne').on('change', function () {
  const f = $(this).val(); $(this).val('');
  if (f) asbStartJob({job: 'backup', only: f}, 'Back up only "' + f + '" now? Its container keeps running. It shows up on the Restore tab as its own restore point.');
});

function asbShowProgress(s) {
  const el = $('#asbProgress');
  if (!s.running) { el.hide(); return; }
  const job = s.running.split(' ')[0], p = s.progress || {}, now = s.now || Date.now() / 1000;
  const started = p.start || (s.jobs[job] || {}).start || now;
  let h = '<h4><i class="fa fa-spinner fa-spin"></i> ' + asbEsc(ASB_JOB_NAMES[job] || job) + ' running</h4>';
  if (p.step) h += '<div><b>' + asbEsc(p.step) + '</b>' + (p.of > 1 ? ' <span class="asb-muted">(step ' + p.n + ' of ' + p.of + ')</span>' : '') + '</div>';
  const pct = p.percent != null ? Math.min(100, p.percent) : null;
  h += '<div class="asb-bar' + (pct == null ? ' asb-indet' : '') + '"><span style="width:' + (pct || 0) + '%"></span></div>';
  const bits = [];
  if (pct != null) bits.push(pct + '%');
  if (p.total_bytes) bits.push(asbSize(p.bytes_done) + ' of ' + asbSize(p.total_bytes));
  if (p.total_files) bits.push(Number(p.files_done || 0).toLocaleString() + ' of ' + Number(p.total_files).toLocaleString() + ' files');
  if (p.seconds_remaining) bits.push('about ' + asbDur(p.seconds_remaining) + ' left');
  if (bits.length) h += '<div>' + bits.map(asbEsc).join(' &middot; ') + '</div>';
  if (p.current) h += '<div class="asb-muted asb-cur" title="' + asbEsc(p.current) + '">' + asbEsc(p.current.replace('/run/asb/', '')) + '</div>';
  let foot = 'Running for ' + asbDur(now - started);
  const last = s.jobs[job] || {};
  if (job === 'backup' && last.last_ok_duration) foot += ' &middot; last full backup took ' + asbDur(last.last_ok_duration);
  h += '<div class="asb-muted">' + foot + '</div>';
  el.html(h).show();
}

function asbRefresh() {
  if (asbDestNames === null) { asbDestNames = {}; asbGet('settings').done(c => (c.destinations || []).forEach(d => asbDestNames[d.id] = d.name)); }
  asbGet('status').done(function (s) {
    const jobs = s.jobs || {};
    asbShowProgress(s);
    const list = ASB_JOBS.concat(Object.keys(jobs).filter(k => k.indexOf('external-') === 0).map(k => [k, 'Off-site: ' + (asbDestNames[k.slice(9)] || k.slice(9))]));
    $('#asbCards').html(list.map(function (j) {
      const x = jobs[j[0]] || {};
      let extra = '';
      if (j[0] === 'backup' && x.added != null && x.result !== 'running') extra = '<div class="asb-muted">New data: ' + asbSize(x.added) + '</div>';
      if (x.result && x.result !== 'running' && x.end > x.start) extra += '<div class="asb-muted">Took ' + asbDur(x.end - x.start) + '</div>';
      return '<div class="asb-card"><h4>' + asbEsc(j[1]) + '</h4><div>' + asbResult(x.result) + '</div>' +
        '<div class="asb-muted">' + asbEsc(x.message || '') + '</div><div class="asb-muted">' + (x.end ? asbTime(x.end) : '') + '</div>' + extra + '</div>';
    }).join(''));
    $('#asbStorage').html(
      '<div class="asb-card"><h4>Backup repository</h4><div>' + asbSize(s.repo.size) + ' used</div><div class="asb-muted">' + asbEsc(s.repo.path) +
      '</div><div class="asb-muted">' + asbSize(s.repo.free) + ' free on that disk</div></div>' +
      '<div class="asb-card"><h4>Monthly archives</h4><div>' + asbSize(s.archive.size) + ' used</div><div class="asb-muted">' + asbEsc(s.archive.path) +
      '</div><div class="asb-muted">' + asbSize(s.archive.free) + ' free on that disk</div></div>' +
      '<div class="asb-card"><h4>restic</h4><div>' + asbEsc(s.restic || 'not installed') + '</div></div>');
    asbLoadLog();
    clearTimeout(asbTimer);
    asbTimer = setTimeout(asbRefresh, s.running ? 2000 : 30000);
  });
}

function asbLoadLog() {
  asbGet('log', {job: $('#asbLogSel').val()}).done(function (l) {
    const el = $('#asbLog'), atEnd = el[0].scrollTop + el[0].clientHeight >= el[0].scrollHeight - 20;
    $('#asbLogFile').text(l.file || '');
    el.text(l.text || 'No log yet.');
    if (atEnd) el.scrollTop(el[0].scrollHeight);
  });
}
$('#asbLogSel').on('change', asbLoadLog);
$(function () { asbRefresh(); asbLoadFolders(); asbProblems('#asbStProblems', '#asbStProblems'); });
</script>
