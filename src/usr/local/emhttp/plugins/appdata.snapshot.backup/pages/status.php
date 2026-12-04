<div id="asbStProblems" class="asb-problems"></div>
<div id="asbProgress" class="asb-progress" style="display:none"></div>
<div class="asb-cards" id="asbCards"></div>
<div class="asb-cards" id="asbStorage"></div>

<p class="asb-actions">
  <button type="button" onclick="asbRun('backup','Start a backup now? Containers keep running.')">Back up now</button>
  <button type="button" id="asbOneBtn" onclick="asbOneToggle()"><i class="fa fa-cube"></i> Back up one container</button>
  <button type="button" onclick="asbRun('check','Run this week\'s integrity check now?')">Check now</button>
  <button type="button" onclick="asbRun('archive','Make (or remake) this month\'s full archive now?')">Make monthly archive now</button>
</p>

<div id="asbOne" class="asb-panel" style="display:none;max-width:none;margin:8px 0 16px">
  <div class="asb-find">
    <h3 style="margin:0;flex:1 1 auto">Back up one container</h3>
    <input type="search" id="asbOneFind" placeholder="Find a container..." autocomplete="off">
    <button type="button" onclick="asbOneToggle(false)" title="Close" style="margin:0"><i class="fa fa-times"></i></button>
  </div>
  <p class="asb-muted" style="margin:0 0 10px">Handy before you change something in a container. Pick its folder; the container keeps running.</p>
  <div class="asb-tiles" id="asbOneTiles"><div class="asb-none"><i class="fa fa-spinner fa-spin"></i> Loading...</div></div>
  <div class="asb-go" id="asbOneGo" style="display:none">
    <div class="asb-go-text"></div>
    <button type="button" id="asbOneStart"></button>
  </div>
</div>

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

// one-container backup: a searchable set of tiles, opened in place by the button; no pop-ups
let asbOneItems = null, asbOnePick = null;
function asbOneToggle(show) {
  const p = $('#asbOne');
  show = show === undefined ? !p.is(':visible') : show;
  p.toggle(show); $('#asbOneBtn').toggleClass('active', show);
  if (show) {
    if (asbOneItems === null) asbGet('folders').done(function (list) { asbOneItems = asbFolderItems(list); asbOneDraw(); });
    setTimeout(() => $('#asbOneFind').trigger('focus'), 50);
  }
}
function asbOneDraw() {
  if (asbOneItems === null) return;   // still loading: keep the spinner
  asbTiles('#asbOneTiles', asbFilter(asbOneItems || [], $('#asbOneFind').val()), function (it) {
    asbOnePick = it;
    const who = !it.containers.length ? '' : (it.containers.length === 1 && it.containers[0] === it.name ? 'It keeps running.'
      : it.containers.join(', ') + ' keep' + (it.containers.length === 1 ? 's' : '') + ' running.');
    $('#asbOneGo').show().find('.asb-go-text').empty()
      .append($('<b>').text(it.name)).append(document.createTextNode(' will be backed up now. ' + who +
        ' The backup is kept for 30 days and shows up on the Restore tab.'));
    $('#asbOneStart').prop('disabled', false).text('Back up ' + it.name);
  });
  if (asbOnePick) $('#asbOneTiles .asb-tile').filter((i, el) => $(el).attr('data-key') === asbOnePick.key).addClass('sel');
}
$('#asbOneFind').on('input', asbOneDraw).on('keydown', function (e) {   // Enter picks the only match
  if (e.key === 'Enter') { const t = $('#asbOneTiles .asb-tile'); if (t.length === 1) t.trigger('click'); }
});
$('#asbOneStart').on('click', function () {
  if (!asbOnePick) return;
  const b = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Starting...');
  asbPost('run', {job: 'backup', only: asbOnePick.key}).done(function () {
    $('#asbLogSel').val('current'); asbOneToggle(false); $('#asbOneGo').hide(); asbOnePick = null;
    $('#asbOneTiles .asb-tile').removeClass('sel'); setTimeout(asbRefresh, 1000);
  }).fail(function (x) {
    b.prop('disabled', false).text('Back up ' + asbOnePick.name);
    $('#asbOneGo .asb-go-text').html('<span class="asb-fail">' + asbEsc((x.responseJSON || {}).error || 'Could not start') + '</span>');
  });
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
$(function () { asbRefresh(); asbProblems('#asbStProblems', '#asbStProblems'); });
</script>
