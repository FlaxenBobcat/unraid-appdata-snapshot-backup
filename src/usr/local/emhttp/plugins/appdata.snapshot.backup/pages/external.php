<!-- Summary, shown once an off-site copy is set up -->
<div id="asbExtSummary" class="asb-panel" style="display:none">
  <h3>Off-site copy</h3>
  <table class="asb-table" style="max-width:820px"><tbody id="asbExtSumRows"></tbody></table>
  <button type="button" onclick="asbExtSync()">Sync now</button>
  <button type="button" onclick="asbExtTestNow()">Test connection</button>
  <button type="button" onclick="asbWizard(1)">Change settings</button>
  <button type="button" id="asbExtToggle"></button>
  <div id="asbExtSumMsg" class="asb-msg asb-muted"></div>
</div>

<!-- Intro, shown before anything is set up -->
<div id="asbExtIntro" class="asb-panel" style="display:none">
  <h3>Keep a copy somewhere else</h3>
  <p>Your backups are on this server. If the server itself is lost (fire, theft, a failed controller, ransomware), they go with it.
     An off-site copy sends the same backups to another place: a server at a friend's or family member's house, cloud storage, or a USB disk you keep elsewhere.</p>
  <p>Only changed data is uploaded after the first copy. It is always protected with a password, so wherever it's stored, nobody can read it without that password.</p>
  <button type="button" onclick="asbWizard(1)">Set up an off-site copy</button>
</div>

<!-- Step-by-step setup -->
<div id="asbWiz" style="display:none">
  <div class="asb-steps"><div data-s="1">1. Where</div><div data-s="2">2. Connect</div><div data-s="3">3. Password</div><div data-s="4">4. Schedule</div></div>

  <div class="asb-panel" data-step="1">
    <h3>Where should the copy go?</h3>
    <div class="asb-choice" id="asbExtTypes"></div>
    <button type="button" onclick="asbWizNext1()">Next</button> <button type="button" onclick="asbWizCancel()">Cancel</button>
  </div>

  <div class="asb-panel" data-step="2">
    <h3 id="asbStep2Title">Connection details</h3>
    <div id="asbConnFields"></div>
    <div id="asbConnMsg" class="asb-msg"></div>
    <button type="button" onclick="asbWizard(1)">Back</button> <button type="button" id="asbTestBtn" onclick="asbWizTest()">Test connection</button>
    <button type="button" id="asbNext2" onclick="asbWizard(3)" disabled>Next</button>
  </div>

  <div class="asb-panel" data-step="3">
    <h3>Password</h3>
    <p id="asbPwIntro">The off-site copy is encrypted with this password. <b>Without it, the copy can't be restored</b>, so store it in your password
      manager. If this server is lost, that's where you'll need it.</p>
    <dl><dt><b>Password:</b></dt><dd><input type="text" id="asbExtPw" autocomplete="off" style="width:320px">
      <button type="button" onclick="asbGenPw()">Generate</button></dd></dl>
    <div id="asbPwKeep" class="asb-muted" style="display:none">A password is already saved. Leave the box empty to keep it.</div>
    <p><label><input type="checkbox" id="asbPwSaved"> I've saved this password somewhere other than this server</label></p>
    <div id="asbPwMsg" class="asb-msg"></div>
    <button type="button" onclick="asbWizard(2)">Back</button> <button type="button" id="asbNext3" onclick="asbWizCreate()">Create / connect repository</button>
  </div>

  <div class="asb-panel" data-step="4">
    <h3>When to copy, and how much to keep</h3>
    <dl><dt><b>Copy:</b></dt><dd><select data-x="schedule"><option value="after_backup">Straight after every daily backup</option>
      <option value="weekly">Once a week</option><option value="manual">Only when I click Sync now</option></select></dd></dl>
    <blockquote class="inline_help"><p>"After every daily backup" keeps the off-site copy at most a day behind. "Once a week" uses less upload.</p></blockquote>
    <dl class="asb-weekly"><dt><b>On:</b></dt><dd><select data-x="weekday" data-num><option value="0">Sunday</option><option value="1">Monday</option>
      <option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option></select>
      <input type="time" data-x="time"></dd></dl>
    <dl><dt><b>Keep daily / weekly / monthly:</b></dt><dd>
      <input type="number" min="0" data-x="keep_daily" data-num style="width:70px">
      <input type="number" min="0" data-x="keep_weekly" data-num style="width:70px">
      <input type="number" min="0" data-x="keep_monthly" data-num style="width:70px"></dd></dl>
    <blockquote class="inline_help"><p>How far back the off-site copy goes. It can keep more than the local backups, for example 6 monthly points,
      because it's your last resort.</p></blockquote>
    <dl><dt><b>Upload speed limit:</b></dt><dd><input type="number" min="0" data-x="limit_upload" data-num style="width:100px"> KiB/s
      <span class="asb-muted">(0 = no limit)</span></dd></dl>
    <blockquote class="inline_help"><p>Caps how fast the copy uploads, so it doesn't use your whole internet connection.
      For example 5000 KiB/s is about 40 Mbit/s.</p></blockquote>
    <button type="button" onclick="asbWizard(3)">Back</button> <button type="button" onclick="asbWizFinish()">Finish and turn on</button>
    <div id="asbFinMsg" class="asb-msg"></div>
  </div>
</div>

<script>
const ASB_EXT = {
  sftp:   {label: 'Another server (SFTP)', sub: 'A NAS, another Unraid server or a Raspberry Pi, over SSH', fields: [
            ['host','Server address','e.g. backup.example.com or 192.168.1.50'], ['user','Username','e.g. backup'], ['path','Folder on that server','e.g. /backups/restic']],
          build: v => 'sftp:' + v.user + '@' + v.host + ':' + v.path, parse: r => { const m = /^sftp:([^@]+)@([^:]+):(.*)$/.exec(r); return m ? {user: m[1], host: m[2], path: m[3]} : {}; }},
  s3:     {label: 'S3-compatible storage', sub: 'AWS, Wasabi, Cloudflare R2, MinIO', fields: [
            ['endpoint','Endpoint','e.g. https://s3.eu-central-1.wasabisys.com'], ['bucket','Bucket and folder','e.g. my-bucket/unraid']],
          creds: [['AWS_ACCESS_KEY_ID','Access key ID'], ['AWS_SECRET_ACCESS_KEY','Secret access key']],
          build: v => 's3:' + v.endpoint.replace(/\/$/, '') + '/' + v.bucket, parse: r => { const m = /^s3:(https?:\/\/[^/]+)\/(.*)$/.exec(r); return m ? {endpoint: m[1], bucket: m[2]} : {}; }},
  b2:     {label: 'Backblaze B2', sub: 'Low-cost cloud storage', fields: [['bucket','Bucket name','e.g. my-unraid-backups'], ['path','Folder in the bucket','e.g. restic']],
          creds: [['B2_ACCOUNT_ID','Key ID'], ['B2_ACCOUNT_KEY','Application key']],
          build: v => 'b2:' + v.bucket + ':' + v.path, parse: r => { const m = /^b2:([^:]+):(.*)$/.exec(r); return m ? {bucket: m[1], path: m[2]} : {}; }},
  rest:   {label: 'restic REST server', sub: 'A rest-server you or a friend run', fields: [['url','Server URL','e.g. https://user:pass@host:8000/unraid']],
          build: v => 'rest:' + v.url, parse: r => ({url: r.replace(/^rest:/, '')})},
  local:  {label: 'USB or other local disk', sub: 'A disk mounted with Unassigned Devices, that you take off-site', fields: [['path','Folder','e.g. /mnt/disks/usb-backup/restic']],
          build: v => v.path, parse: r => ({path: r})},
  rclone: {label: 'Cloud drive via rclone', sub: 'Google Drive, OneDrive, Dropbox... (needs the rclone plugin)', fields: [['remote','rclone remote name','e.g. gdrive'], ['path','Folder','e.g. unraid-backups']],
          build: v => 'rclone:' + v.remote + ':' + v.path, parse: r => { const m = /^rclone:([^:]+):(.*)$/.exec(r); return m ? {remote: m[1], path: m[2]} : {}; }}
};
let asbX = {}, asbXType = 'sftp', asbXTested = false;

function asbLoadExt() {
  asbGet('settings').done(function (s) {
    asbX = s.external || {};
    asbXType = asbX.type || 'sftp';
    $('#asbExtIntro, #asbExtSummary, #asbWiz').hide();
    if (asbX.initialized === 'yes' && asbX.repo) asbExtSummary(); else $('#asbExtIntro').show();
  });
}

function asbExtSummary() {
  asbGet('status').done(function (st) {
    const j = (st.jobs || {}).external || {}, t = ASB_EXT[asbXType] || {label: asbXType};
    const when = {after_backup: 'After every daily backup', weekly: 'Weekly', manual: 'Only when you click Sync now'}[asbX.schedule] || asbX.schedule;
    $('#asbExtSumRows').html([
      ['Status', asbX.enabled === 'yes' ? '<span class="asb-ok">On</span>' : '<span class="asb-muted">Off</span>'],
      ['Destination', asbEsc(t.label) + '<div class="asb-muted">' + asbEsc(asbX.repo) + '</div>'],
      ['Copies', asbEsc(when) + ' · keeps ' + asbX.keep_daily + ' daily, ' + asbX.keep_weekly + ' weekly, ' + asbX.keep_monthly + ' monthly'],
      ['Last copy', asbResult(j.result) + ' <span class="asb-muted">' + (j.end ? asbTime(j.end) : '') + ' ' + asbEsc(j.message || '') + '</span>'],
      ['Password', 'Saved on the flash drive (keep your own copy too)']
    ].map(r => '<tr><th style="width:150px">' + r[0] + '</th><td>' + r[1] + '</td></tr>').join(''));
    $('#asbExtToggle').text(asbX.enabled === 'yes' ? 'Turn off' : 'Turn on');
    $('#asbExtSummary').show();
  });
}

function asbWizard(step) {
  $('#asbExtIntro, #asbExtSummary').hide(); $('#asbWiz').show();
  $('#asbWiz [data-step]').hide(); $('#asbWiz [data-step="' + step + '"]').show();
  $('.asb-steps div').each(function () { const s = +$(this).data('s'); $(this).toggleClass('on', s === step).toggleClass('done', s < step); });
  if (step === 1) asbRenderTypes();
  if (step === 2) asbRenderConn();
  if (step === 3) { $('#asbPwKeep').toggle(!!asbX.password_set); $('#asbPwMsg').empty(); }
  if (step === 4) {
    $('#asbWiz [data-x]').each(function () { $(this).val(asbX[$(this).data('x')]); });
    $('.asb-weekly').toggle(asbX.schedule === 'weekly');
    asbHelpIcons('#asbWiz');
  }
}
function asbWizCancel() { asbLoadExt(); }

function asbRenderTypes() {
  $('#asbExtTypes').html(Object.keys(ASB_EXT).map(k => '<label class="' + (k === asbXType ? 'sel' : '') + '"><input type="radio" name="asbXT" value="' + k + '"' +
    (k === asbXType ? ' checked' : '') + '>' + asbEsc(ASB_EXT[k].label) + '<small>' + asbEsc(ASB_EXT[k].sub) + '</small></label>').join(''));
}
$('#asbExtTypes').on('change', 'input', function () { asbXType = this.value; $('#asbExtTypes label').removeClass('sel'); $(this).parent().addClass('sel'); });
function asbWizNext1() {
  if (asbX.type && asbX.type !== asbXType) { asbX.repo = ''; asbX.initialized = 'no'; }
  asbX.type = asbXType; asbXTested = false; asbWizard(2);
}

function asbRenderConn() {
  const t = ASB_EXT[asbXType], cur = asbX.repo && asbX.type === asbXType ? t.parse(asbX.repo) : {}, have = asbX.env_keys || [];
  $('#asbStep2Title').text(t.label);
  let h = t.fields.map(f => '<dl><dt><b>' + f[1] + ':</b></dt><dd><input type="text" data-f="' + f[0] + '" value="' + asbEsc(cur[f[0]] || '') + '" placeholder="' + asbEsc(f[2]) + '" style="width:380px"></dd></dl>').join('');
  (t.creds || []).forEach(c => { h += '<dl><dt><b>' + c[1] + ':</b></dt><dd><input type="password" autocomplete="off" data-env="' + c[0] + '" style="width:380px" placeholder="' +
    (have.indexOf(c[0]) >= 0 ? 'saved, leave empty to keep' : '') + '"></dd></dl>'; });
  if (asbXType === 'sftp') {
    h += '<dl><dt><b>SSH key:</b></dt><dd><button type="button" onclick="asbKeygen()">Show this server\'s key</button></dd></dl>' +
         '<div id="asbPub" style="display:none"><p>Add this line to <code>~/.ssh/authorized_keys</code> for that user on the other server, then test:</p><div class="asb-pub" id="asbPubKey"></div></div>';
  }
  $('#asbConnFields').html(h); $('#asbConnMsg').empty(); $('#asbNext2').prop('disabled', !asbXTested);
}
$('#asbConnFields').on('input', 'input', function () { asbXTested = false; $('#asbNext2').prop('disabled', true); });

function asbKeygen() {
  asbPost('run', {job: 'external-keygen'}).done(function (k) { asbX.sftp_key = k.key; $('#asbPubKey').text(k.public); $('#asbPub').show(); });
}

function asbCollectConn() {
  const v = {}; let missing = false;
  $('#asbConnFields [data-f]').each(function () { v[$(this).data('f')] = $(this).val().trim(); if (!v[$(this).data('f')]) missing = true; });
  const env = {}; $('#asbConnFields [data-env]').each(function () { env[$(this).data('env')] = $(this).val(); });
  return missing ? null : {repo: ASB_EXT[asbXType].build(v), env: env};
}
function asbSaveExt(extra) {   // saves the off-site settings without turning the copy on
  const post = (extra && extra._post) || {};
  const x = Object.assign({}, asbX); delete x.password_set; delete x.env_keys; delete x._post;
  return asbPost('save_external', Object.assign({external: JSON.stringify(x)}, post));
}

function asbWizTest() {
  const c = asbCollectConn();
  if (!c) { $('#asbConnMsg').html('<span class="asb-fail">Fill in every field first.</span>'); return; }
  if (c.repo !== asbX.repo) asbX.initialized = 'no';
  asbX.repo = c.repo; asbX.type = asbXType;
  $('#asbConnMsg').html('<i class="fa fa-spinner fa-spin"></i> Testing ' + asbEsc(c.repo) + ' ...');
  asbSaveExt({_post: {env: JSON.stringify(c.env)}}).done(function () {
    asbPost('run', {job: 'external-test'}).done(function (r) {
      const res = r.result || {state: 'error', message: 'No answer'};
      const good = res.state === 'ok' || res.state === 'empty' || res.state === 'locked';
      let msg = res.message;
      if (res.state === 'locked') msg = 'A repository already exists here. Enter its password in the next step to connect to it.';
      $('#asbConnMsg').html('<span class="' + (good ? 'asb-ok' : 'asb-fail') + '">' + asbEsc(msg) + '</span>');
      asbXTested = good; $('#asbNext2').prop('disabled', !good);
    });
  });
}

function asbGenPw() {
  const a = new Uint8Array(24); crypto.getRandomValues(a);
  $('#asbExtPw').val(btoa(String.fromCharCode.apply(null, a)).replace(/[+/=]/g, '').slice(0, 32)).select();
}
function asbWizCreate() {
  const pw = $('#asbExtPw').val();
  if (!pw && !asbX.password_set) { $('#asbPwMsg').html('<span class="asb-fail">Enter or generate a password.</span>'); return; }
  if (pw && pw.length < 12) { $('#asbPwMsg').html('<span class="asb-fail">Use at least 12 characters.</span>'); return; }
  if (!$('#asbPwSaved').is(':checked')) { $('#asbPwMsg').html('<span class="asb-fail">Tick the box once the password is saved somewhere safe.</span>'); return; }
  $('#asbPwMsg').html('<i class="fa fa-spinner fa-spin"></i> Setting up the repository...');
  asbSaveExt({_post: {password: pw}}).done(function () {
    asbPost('run', {job: 'external-init'}).done(function (r) {
      const res = r.result || {};
      if (res.state === 'ok') { $('#asbExtPw').val(''); asbX.password_set = true; asbX.initialized = 'yes'; asbWizard(4); }
      else $('#asbPwMsg').html('<span class="asb-fail">' + asbEsc(res.message || 'Failed') + '</span>');
    });
  });
}

$('[data-x=schedule]').on('change', function () { $('.asb-weekly').toggle(this.value === 'weekly'); });
function asbWizFinish() {
  $('#asbWiz [data-x]').each(function () { let v = $(this).val(); if ($(this).is('[data-num]')) v = Number(v); asbX[$(this).data('x')] = v; });
  asbX.enabled = 'yes';
  asbSaveExt().done(function () { asbLoadExt(); });
}

function asbExtSync() { asbPost('run', {job: 'external-sync'}).done(function () { $('#asbExtSumMsg').text('Copy started. Follow it on the Status / Log tab.'); }); }
function asbExtTestNow() {
  $('#asbExtSumMsg').html('<i class="fa fa-spinner fa-spin"></i> Testing...');
  asbPost('run', {job: 'external-test'}).done(function (r) { $('#asbExtSumMsg').text((r.result || {}).message || 'No answer'); });
}
$('#asbExtToggle').on('click', function () { asbX.enabled = asbX.enabled === 'yes' ? 'no' : 'yes'; asbSaveExt().done(asbLoadExt); });

$(asbLoadExt);
</script>
