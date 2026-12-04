<div id="asbStProblems" class="asb-problems"></div>
<div id="asbRunning" class="asb-run" style="margin:6px 0"></div>
<div class="asb-cards" id="asbCards"></div>
<div class="asb-cards" id="asbStorage"></div>

<p class="asb-actions">
  <button type="button" onclick="asbRun('backup','Start a backup now? Containers keep running.')">Back up now</button>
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
let asbTimer = null, asbDestNames = null;

function asbRun(job, q) {
  swal({title: 'Start?', text: q, type: 'info', showCancelButton: true, confirmButtonText: 'Start'}, function () {
    asbPost('run', {job: job}).done(function () { $('#asbLogSel').val('current'); setTimeout(asbRefresh, 1500); });
  });
}

function asbRefresh() {
  if (asbDestNames === null) { asbDestNames = {}; asbGet('settings').done(c => (c.destinations || []).forEach(d => asbDestNames[d.id] = d.name)); }
  asbGet('status').done(function (s) {
    const jobs = s.jobs || {};
    const list = ASB_JOBS.concat(Object.keys(jobs).filter(k => k.indexOf('external-') === 0).map(k => [k, 'Off-site: ' + (asbDestNames[k.slice(9)] || k.slice(9))]));
    $('#asbCards').html(list.map(function (j) {
      const x = jobs[j[0]] || {};
      let extra = '';
      if (j[0] === 'backup' && x.added != null) extra = '<div class="asb-muted">New data: ' + asbSize(x.added) + '</div>';
      return '<div class="asb-card"><h4>' + j[1] + '</h4><div>' + asbResult(x.result) + '</div>' +
        '<div class="asb-muted">' + asbEsc(x.message || '') + '</div><div class="asb-muted">' + (x.end ? asbTime(x.end) : '') + '</div>' + extra + '</div>';
    }).join(''));
    $('#asbStorage').html(
      '<div class="asb-card"><h4>Backup repository</h4><div>' + asbSize(s.repo.size) + ' used</div><div class="asb-muted">' + asbEsc(s.repo.path) +
      '</div><div class="asb-muted">' + asbSize(s.repo.free) + ' free on that disk</div></div>' +
      '<div class="asb-card"><h4>Monthly archives</h4><div>' + asbSize(s.archive.size) + ' used</div><div class="asb-muted">' + asbEsc(s.archive.path) +
      '</div><div class="asb-muted">' + asbSize(s.archive.free) + ' free on that disk</div></div>' +
      '<div class="asb-card"><h4>restic</h4><div>' + asbEsc(s.restic || 'not installed') + '</div></div>');
    $('#asbRunning').html(s.running ? '<i class="fa fa-spinner fa-spin"></i> Running: ' + asbEsc(s.running.split(' ')[0]) : '');
    asbLoadLog();
    clearTimeout(asbTimer);
    asbTimer = setTimeout(asbRefresh, s.running ? 3000 : 30000);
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
$(function () { asbRefresh(); asbProblems('#asbStProblems', '#asbStProblems'); });
</script>
