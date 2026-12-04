<!-- Intro, shown before any off-site location exists -->
<div id="asbExtIntro" class="asb-panel" style="display:none">
  <h3>Keep a copy somewhere else</h3>
  <p>Your backups are on this server. If the server itself is lost (fire, theft, a failed controller, ransomware), they go with it.
     An off-site copy sends the same backups to another place: a NAS, a server at a friend's house, cloud storage, or a USB disk you keep elsewhere.
     You can add more than one location.</p>
  <p>Only changed data is sent after the first copy. Every off-site copy is protected with a password, so nobody can read it without that password.</p>
  <button type="button" onclick="asbAddDest()">Add an off-site location</button>
</div>

<!-- List of locations, once at least one exists -->
<div id="asbDestList" style="display:none">
  <table class="asb-table asb-panel" style="padding:0"><thead><tr><th>Location</th><th>Copies</th><th>Last copy</th><th style="width:330px"></th></tr></thead>
    <tbody id="asbDestRows"></tbody></table>
  <div class="asb-panel" style="border:0;padding:0"><button type="button" onclick="asbAddDest()">Add another location</button>
    <span id="asbExtSumMsg" class="asb-muted" style="margin-left:10px"></span></div>
</div>

<!-- Step-by-step setup for one location -->
<div id="asbWiz" style="display:none">
  <div class="asb-steps"><div data-s="1">1. Where</div><div data-s="2">2. Connect</div><div data-s="3">3. Password</div><div data-s="4">4. Schedule</div></div>

  <div class="asb-panel" data-step="1">
    <h3>Where should this copy go?</h3>
    <div class="asb-choice" id="asbExtTypes"></div>
    <dl><dt><b>Name for this location:</b></dt><dd><input type="text" id="asbDestName" placeholder="e.g. NAS in the garage, Backblaze" style="width:320px"></dd></dl>
    <blockquote class="inline_help"><p>Just a label so you can tell your locations apart in the list and in notifications.</p></blockquote>
    <button type="button" onclick="asbWizNext1()">Next</button> <button type="button" onclick="asbLoadExt()">Cancel</button>
  </div>

  <div class="asb-panel" data-step="2">
    <h3 id="asbStep2Title">Connection details</h3>
    <div id="asbConnFields"></div>
    <div id="asbConnMsg" class="asb-msg"></div>
    <button type="button" onclick="asbWizard(1)">Back</button> <button type="button" onclick="asbWizTest()">Test connection</button>
    <button type="button" id="asbNext2" onclick="asbWizard(3)" disabled>Next</button>
  </div>

  <div class="asb-panel" data-step="3">
    <h3>Password</h3>
    <p>This copy is encrypted with this password. <b>Without it, the copy can't be restored</b>, so store it in your password
      manager. If this server is lost, that's where you'll need it.</p>
    <dl><dt><b>Password:</b></dt><dd><span class="asb-row"><input type="text" id="asbExtPw" autocomplete="off" style="width:320px">
      <button type="button" onclick="asbGenPw()">Generate</button></span></dd></dl>
    <div id="asbPwKeep" class="asb-muted" style="display:none">A password is already saved. Leave the box empty to keep it.</div>
    <p><label><input type="checkbox" id="asbPwSaved"> I've saved this password somewhere other than this server</label></p>
    <div id="asbPwMsg" class="asb-msg"></div>
    <button type="button" onclick="asbWizard(2)">Back</button> <button type="button" onclick="asbWizCreate()">Create / connect repository</button>
  </div>

  <div class="asb-panel" data-step="4">
    <h3>When to copy, and how much to keep</h3>
    <dl><dt><b>Copy:</b></dt><dd><select data-x="schedule"><option value="after_backup">Straight after every daily backup</option>
      <option value="weekly">Once a week</option><option value="manual">Only when I click Sync now</option></select></dd></dl>
    <blockquote class="inline_help"><p>"After every daily backup" keeps this copy at most a day behind. "Once a week" uses less upload.</p></blockquote>
    <dl class="asb-weekly"><dt><b>On:</b></dt><dd><span class="asb-row"><select data-x="weekday" data-num><option value="0">Sunday</option><option value="1">Monday</option>
      <option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option></select>
      <input type="time" data-x="time"></span></dd></dl>
    <dl><dt><b>Keep daily / weekly / monthly:</b></dt><dd><span class="asb-row">
      <input type="number" min="0" data-x="keep_daily" data-num style="width:70px">
      <input type="number" min="0" data-x="keep_weekly" data-num style="width:70px">
      <input type="number" min="0" data-x="keep_monthly" data-num style="width:70px"></span></dd></dl>
    <blockquote class="inline_help"><p>How far back this copy goes. It can keep more than the local backups, for example 6 monthly points,
      because it's your last resort.</p></blockquote>
    <dl><dt><b>Upload speed limit:</b></dt><dd><span class="asb-row"><input type="number" min="0" data-x="limit_upload" data-num style="width:100px"> KiB/s
      <span class="asb-muted">(0 = no limit)</span></span></dd></dl>
    <blockquote class="inline_help"><p>Caps how fast the copy uploads, so it doesn't use your whole internet connection.
      For example 5000 KiB/s is about 40 Mbit/s. Leave at 0 for a NAS on your own network.</p></blockquote>
    <button type="button" onclick="asbWizard(3)">Back</button> <button type="button" onclick="asbWizFinish()">Finish and turn on</button>
  </div>
</div>

<script>
const ASB_EXT = {
  sftp:   {label: 'Another server over SSH (SFTP)', sub: 'A NAS, another Unraid server or a Raspberry Pi', fields: [
            ['host','Server address','e.g. 192.168.1.50 or backup.example.com'], ['user','Username','e.g. backup'], ['path','Folder on that server','e.g. /backups/unraid']],
          build: v => 'sftp:' + v.user + '@' + v.host + ':' + v.path, parse: r => { const m = /^sftp:([^@]+)@([^:]+):(.*)$/.exec(r); return m ? {user: m[1], host: m[2], path: m[3]} : {}; }},
  s3:     {label: 'S3-compatible storage', sub: 'Cloud (AWS, Wasabi, R2) or your own NAS (MinIO, Garage, TrueNAS, Synology)', fields: [
            ['endpoint','Endpoint','e.g. https://s3.wasabisys.com or http://192.168.1.20:9000'], ['bucket','Bucket and folder','e.g. backups/unraid']],
          creds: [['AWS_ACCESS_KEY_ID','Access key ID'], ['AWS_SECRET_ACCESS_KEY','Secret access key'], ['AWS_DEFAULT_REGION','Region (optional)', true]],
          tls: true,
          build: v => 's3:' + v.endpoint.replace(/\/$/, '') + '/' + v.bucket, parse: r => { const m = /^s3:(https?:\/\/[^/]+)\/(.*)$/.exec(r); return m ? {endpoint: m[1], bucket: m[2]} : {}; }},
  b2:     {label: 'Backblaze B2', sub: 'Low-cost cloud storage', fields: [['bucket','Bucket name','e.g. my-unraid-backups'], ['path','Folder in the bucket','e.g. unraid']],
          creds: [['B2_ACCOUNT_ID','Key ID'], ['B2_ACCOUNT_KEY','Application key']],
          build: v => 'b2:' + v.bucket + ':' + v.path, parse: r => { const m = /^b2:([^:]+):(.*)$/.exec(r); return m ? {bucket: m[1], path: m[2]} : {}; }},
  rest:   {label: 'restic REST server', sub: 'A rest-server on your network or a friend\'s', fields: [['url','Server URL','e.g. http://192.168.1.20:8000/unraid']],
          tls: true,
          build: v => 'rest:' + v.url, parse: r => ({url: r.replace(/^rest:/, '')})},
  local:  {label: 'USB or other local disk', sub: 'A disk mounted with Unassigned Devices, that you keep elsewhere', fields: [['path','Folder','e.g. /mnt/disks/usb-backup/unraid']],
          build: v => v.path, parse: r => ({path: r})},
  rclone: {label: 'Cloud drive via rclone', sub: 'Google Drive, OneDrive, Dropbox... (needs the rclone plugin)', fields: [['remote','rclone remote name','e.g. gdrive'], ['path','Folder','e.g. unraid-backups']],
          build: v => 'rclone:' + v.remote + ':' + v.path, parse: r => { const m = /^rclone:([^:]+):(.*)$/.exec(r); return m ? {remote: m[1], path: m[2]} : {}; }}
};
const ASB_DEST_DEFAULTS = {type: 'sftp', name: '', repo: '', enabled: 'no', initialized: 'no', schedule: 'after_backup', weekday: 0, time: '06:00',
  keep_daily: 7, keep_weekly: 4, keep_monthly: 6, limit_upload: 0, insecure_tls: 'no', sftp_key: ''};
let asbDests = [], asbX = {}, asbXTested = false;

function asbLoadExt() {
  $('#asbExtIntro, #asbDestList, #asbWiz').hide();
  $.when(asbGet('settings'), asbGet('status')).done(function (s, st) {
    asbDests = s[0].destinations || [];
    const jobs = st[0].jobs || {};
    if (!asbDests.length) { $('#asbExtIntro').show(); return; }
    $('#asbDestRows').html(asbDests.map(function (d) {
      const t = ASB_EXT[d.type] || {label: d.type}, j = jobs['external-' + d.id] || {};
      const when = {after_backup: 'after every daily backup', weekly: 'weekly', manual: 'manually'}[d.schedule] || d.schedule;
      const ready = d.initialized === 'yes';
      return '<tr><td><b>' + asbEsc(d.name || t.label) + '</b> ' + (d.enabled === 'yes' && ready ? '<span class="asb-ok">On</span>' : '<span class="asb-muted">' + (ready ? 'Off' : 'Not finished') + '</span>') +
        '<div class="asb-muted">' + asbEsc(t.label) + ' &middot; ' + asbEsc(d.repo) + '</div></td>' +
        '<td>' + asbEsc(when) + '<div class="asb-muted">keeps ' + d.keep_daily + ' daily, ' + d.keep_weekly + ' weekly, ' + d.keep_monthly + ' monthly</div></td>' +
        '<td>' + asbResult(j.result) + '<div class="asb-muted">' + (j.end ? asbTime(j.end) : '') + '</div></td>' +
        '<td>' + (ready ? '<button type="button" onclick="asbDestSync(\'' + d.id + '\')">Sync now</button> <button type="button" onclick="asbDestTest(\'' + d.id + '\')">Test</button> ' : '') +
        '<button type="button" onclick="asbEditDest(\'' + d.id + '\')">' + (ready ? 'Edit' : 'Finish setup') + '</button> ' +
        (ready ? '<button type="button" onclick="asbDestToggle(\'' + d.id + '\')">' + (d.enabled === 'yes' ? 'Turn off' : 'Turn on') + '</button> ' : '') +
        '<a href="#" title="Remove this location" onclick="asbDestRemove(\'' + d.id + '\');return false;"><i class="fa fa-trash"></i></a></td></tr>';
    }).join(''));
    $('#asbDestList').show();
  });
}

function asbAddDest() { asbX = Object.assign({}, ASB_DEST_DEFAULTS); asbXTested = false; asbWizard(1); }
function asbEditDest(id) { asbX = Object.assign({}, ASB_DEST_DEFAULTS, asbDests.find(d => d.id === id)); asbXTested = asbX.initialized === 'yes'; asbWizard(1); }
function asbSaveDest(post) {
  const d = Object.assign({}, asbX); delete d.password_set; delete d.env_keys;
  return asbPost('save_destination', Object.assign({destination: JSON.stringify(d)}, post || {})).done(function (r) { asbX.id = r.id; });
}
function asbDestSync(id) { asbPost('run', {job: 'external-sync', dest: id}).done(() => $('#asbExtSumMsg').text('Copy started. Follow it on the Status / Log tab.')); }
function asbDestTest(id) {
  $('#asbExtSumMsg').html('<i class="fa fa-spinner fa-spin"></i> Testing...');
  asbPost('run', {job: 'external-test', dest: id}).done(r => $('#asbExtSumMsg').text((r.result || {}).message || 'No answer'));
}
function asbDestToggle(id) {
  asbX = Object.assign({}, asbDests.find(d => d.id === id)); asbX.enabled = asbX.enabled === 'yes' ? 'no' : 'yes';
  asbSaveDest().done(asbLoadExt);
}
function asbDestRemove(id) {
  const d = asbDests.find(x => x.id === id) || {};
  swal({title: 'Remove "' + (d.name || d.repo) + '"?', type: 'warning', showCancelButton: true, confirmButtonText: 'Remove',
    text: 'Copies stop going there. Backups already stored at that location are left untouched.'}, function () {
      asbPost('delete_destination', {id: id}).done(asbLoadExt);
  });
}

function asbWizard(step) {
  $('#asbExtIntro, #asbDestList').hide(); $('#asbWiz').show();
  $('#asbWiz [data-step]').hide(); $('#asbWiz [data-step="' + step + '"]').show();
  $('.asb-steps div').each(function () { const s = +$(this).data('s'); $(this).toggleClass('on', s === step).toggleClass('done', s < step); });
  if (step === 1) {
    $('#asbExtTypes').html(Object.keys(ASB_EXT).map(k => '<label class="' + (k === asbX.type ? 'sel' : '') + '"><input type="radio" name="asbXT" value="' + k + '"' +
      (k === asbX.type ? ' checked' : '') + '>' + asbEsc(ASB_EXT[k].label) + '<small>' + asbEsc(ASB_EXT[k].sub) + '</small></label>').join(''));
    $('#asbDestName').val(asbX.name || '');
  }
  if (step === 2) asbRenderConn();
  if (step === 3) { $('#asbPwKeep').toggle(!!asbX.password_set); $('#asbPwMsg').empty(); $('#asbPwSaved').prop('checked', false); }
  if (step === 4) { $('#asbWiz [data-x]').each(function () { $(this).val(asbX[$(this).data('x')]); }); $('.asb-weekly').toggle(asbX.schedule === 'weekly'); }
  asbHelpIcons('#asbWiz');
}
$('#asbExtTypes').on('change', 'input', function () { $('#asbExtTypes label').removeClass('sel'); $(this).parent().addClass('sel'); });
function asbWizNext1() {
  const t = $('#asbExtTypes input:checked').val() || asbX.type;
  if (t !== asbX.type) { asbX.repo = ''; asbX.initialized = 'no'; asbXTested = false; }
  asbX.type = t; asbX.name = $('#asbDestName').val().trim() || ASB_EXT[t].label;
  asbWizard(2);
}

function asbRenderConn() {
  const t = ASB_EXT[asbX.type], cur = asbX.repo ? t.parse(asbX.repo) : {}, have = asbX.env_keys || [];
  $('#asbStep2Title').text(t.label);
  let h = t.fields.map(f => '<dl><dt><b>' + f[1] + ':</b></dt><dd><input type="text" data-f="' + f[0] + '" value="' + asbEsc(cur[f[0]] || '') + '" placeholder="' + asbEsc(f[2]) + '" style="width:380px"></dd></dl>').join('');
  (t.creds || []).forEach(c => { h += '<dl><dt><b>' + c[1] + ':</b></dt><dd><input type="password" autocomplete="off" data-env="' + c[0] + '"' + (c[2] ? ' data-optional' : '') +
    ' style="width:380px" placeholder="' + (have.indexOf(c[0]) >= 0 ? 'saved, leave empty to keep' : '') + '"></dd></dl>'; });
  if (t.tls) {
    const mode = asbX.tls_mode || (asbX.insecure_tls === 'yes' ? 'insecure' : 'verify');
    h += '<dl><dt><b>HTTPS certificate:</b></dt><dd><select id="asbTls">' +
      [['verify', 'Check it normally'], ['pin', 'Pin this certificate (self-signed NAS)'], ['insecure', 'Trust any certificate']]
        .map(o => '<option value="' + o[0] + '"' + (o[0] === mode ? ' selected' : '') + '>' + o[1] + '</option>').join('') +
      '</select></dd></dl><blockquote class="inline_help"><p><b>Check it normally</b>: for cloud providers and servers with a real certificate.<br>' +
      '<b>Pin this certificate</b>: for your own NAS with a self-signed certificate. The test fetches it once and shows its fingerprint; ' +
      'compare that with the one on your NAS. After that only this exact certificate is accepted, so nobody can pretend to be your NAS.<br>' +
      '<b>Trust any certificate</b>: last resort, if pinning fails because the certificate doesn\'t name this address. ' +
      'Not needed for <code>http://</code> addresses.</p></blockquote>';
  }
  if (asbX.type === 'sftp') {
    h += '<dl><dt><b>SSH key:</b></dt><dd><button type="button" onclick="asbKeygen()">Show this server\'s key</button></dd></dl>' +
         '<blockquote class="inline_help"><p>The other server needs to trust this one. Click the button, then add the line it shows to ' +
         '<code>~/.ssh/authorized_keys</code> for that user on the other server.</p></blockquote>' +
         '<div id="asbPub" class="asb-indent" style="display:none"><p>Add this line to <code>~/.ssh/authorized_keys</code> for that user on the other server, then test:</p><div class="asb-pub" id="asbPubKey"></div></div>';
  }
  $('#asbConnFields').html(h); $('#asbConnMsg').empty(); $('#asbNext2').prop('disabled', !asbXTested);
  asbHelpIcons('#asbConnFields');
}
$('#asbConnFields').on('input change', 'input, select', function () { asbXTested = false; $('#asbNext2').prop('disabled', true); });
function asbKeygen() { asbPost('run', {job: 'external-keygen'}).done(function (k) { asbX.sftp_key = k.key; $('#asbPubKey').text(k.public); $('#asbPub').show(); }); }

function asbWizTest() {
  const v = {}, env = {}; let missing = false;
  $('#asbConnFields [data-f]').each(function () { v[$(this).data('f')] = $(this).val().trim(); if (!v[$(this).data('f')]) missing = true; });
  $('#asbConnFields [data-env]').each(function () {
    env[$(this).data('env')] = $(this).val();
    if (!$(this).val() && !$(this).is('[data-optional]') && (asbX.env_keys || []).indexOf($(this).data('env')) < 0) missing = true;
  });
  if (missing) { $('#asbConnMsg').html('<span class="asb-fail">Fill in every field first.</span>'); return; }
  const repo = ASB_EXT[asbX.type].build(v);
  if (repo !== asbX.repo) asbX.initialized = 'no';
  asbX.repo = repo;
  if ($('#asbTls').length) { asbX.tls_mode = $('#asbTls').val(); asbX.insecure_tls = asbX.tls_mode === 'insecure' ? 'yes' : 'no'; }
  if (asbX.type === 'sftp' && !asbX.sftp_key) { $('#asbConnMsg').html('<span class="asb-fail">Click "Show this server\'s key" and add it to the other server first.</span>'); return; }
  $('#asbConnMsg').html('<i class="fa fa-spinner fa-spin"></i> Testing ' + asbEsc(repo) + ' ...');
  asbSaveDest({env: JSON.stringify(env)}).done(function () {
    asbX.env_keys = Object.keys(env).filter(k => env[k]).concat(asbX.env_keys || []);
    asbPost('run', {job: 'external-test', dest: asbX.id}).done(function (r) {
      const res = r.result || {state: 'error', message: 'No answer'};
      const good = ['ok', 'empty', 'locked'].indexOf(res.state) >= 0;
      const msg = res.state === 'locked' ? 'A repository already exists here. Enter its password in the next step to connect to it.' : res.message;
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
  asbSaveDest({password: pw}).done(function () {
    asbPost('run', {job: 'external-init', dest: asbX.id}).done(function (r) {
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
  asbSaveDest().done(asbLoadExt);
}

$(asbLoadExt);
</script>
