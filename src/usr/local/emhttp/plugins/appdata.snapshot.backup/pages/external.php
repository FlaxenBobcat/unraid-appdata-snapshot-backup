<blockquote class="inline_help" style="display:block"><p>Copies the restic backups to a second, <b>password-protected</b> repository somewhere else
(another server, cloud storage or a USB disk). The local repository stays password-free. Only changed data is uploaded.</p></blockquote>

<form id="asbExt" onsubmit="return false;">
<dl><dt><b>Off-site copy:</b></dt><dd><select data-x="enabled"><option value="no">Disabled</option><option value="yes">Enabled</option></select></dd></dl>
<dl><dt><b>Destination type:</b></dt><dd><select id="asbExtType">
  <option value="sftp">SFTP (another server, NAS, Raspberry Pi)</option>
  <option value="s3">S3-compatible (AWS, Wasabi, Cloudflare R2, MinIO)</option>
  <option value="b2">Backblaze B2</option>
  <option value="rest">restic REST server</option>
  <option value="local">Local path (USB / Unassigned Devices disk)</option>
  <option value="rclone">rclone remote (Google Drive, OneDrive, Dropbox...)</option>
</select></dd></dl>
<dl><dt><b>Repository:</b></dt><dd><input type="text" data-x="repo" style="width:480px"><div class="asb-muted" id="asbExtHint"></div></dd></dl>
<dl id="asbKeyRow"><dt><b>SSH private key:</b></dt><dd><input type="text" data-x="sftp_key" style="width:480px" placeholder="/boot/config/ssh/root/id_ed25519"></dd></dl>
<div id="asbCreds"></div>
<dl><dt><b>Repository password:</b></dt><dd><input type="password" id="asbExtPw" autocomplete="new-password" style="width:300px">
  <button type="button" onclick="asbGenPw()">Generate</button> <span id="asbPwState" class="asb-muted"></span></dd></dl>
<blockquote class="inline_help" style="display:block"><p><b>Save this password in your password manager.</b> Without it the off-site copy
cannot be restored. It is stored on the flash drive so the backups can run, and is never shown again here.</p></blockquote>

<dl><dt><b>When to copy:</b></dt><dd><select data-x="schedule"><option value="after_backup">After every daily backup</option>
  <option value="weekly">Weekly</option><option value="manual">Only when I click Sync now</option></select></dd></dl>
<dl id="asbWeeklyRow"><dt><b>Weekly on:</b></dt><dd><select data-x="weekday" data-num><option value="0">Sunday</option><option value="1">Monday</option>
  <option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option></select>
  <input type="time" data-x="time"></dd></dl>
<dl><dt><b>Keep off-site (daily / weekly / monthly):</b></dt><dd>
  <input type="number" min="0" data-x="keep_daily" data-num style="width:70px">
  <input type="number" min="0" data-x="keep_weekly" data-num style="width:70px">
  <input type="number" min="0" data-x="keep_monthly" data-num style="width:70px"></dd></dl>
<dl><dt><b>Upload limit (KiB/s, 0 = none):</b></dt><dd><input type="number" min="0" data-x="limit_upload" data-num></dd></dl>

<dl><dt>&nbsp;</dt><dd>
  <button type="button" id="asbExtSave">Apply</button>
  <button type="button" onclick="asbExtJob('external-test')">Test connection</button>
  <button type="button" onclick="asbExtJob('external-init')">Create repository</button>
  <button type="button" onclick="asbExtSync()">Sync now</button>
  <div id="asbExtMsg" class="asb-muted" style="margin-top:6px"></div></dd></dl>
</form>

<script>
const ASB_EXT = {
  sftp:   {hint: 'sftp:user@host:/path/to/restic', creds: []},
  s3:     {hint: 's3:https://s3.example.com/bucket/restic', creds: [['AWS_ACCESS_KEY_ID','Access key ID'],['AWS_SECRET_ACCESS_KEY','Secret access key'],['AWS_DEFAULT_REGION','Region (optional)']]},
  b2:     {hint: 'b2:bucket-name:restic', creds: [['B2_ACCOUNT_ID','Key ID'],['B2_ACCOUNT_KEY','Application key']]},
  rest:   {hint: 'rest:https://user:password@host:8000/', creds: []},
  local:  {hint: '/mnt/disks/usb-backup/restic', creds: []},
  rclone: {hint: 'rclone:remote-name:restic (needs the rclone plugin)', creds: []}
};
let asbExtConf = {};

function asbExtTypeOf(repo) {
  const m = /^(sftp|s3|b2|rest|rclone):/.exec(repo || ''); return m ? m[1] : (repo ? 'local' : 'sftp');
}
function asbExtShow() {
  const t = $('#asbExtType').val(), d = ASB_EXT[t], have = asbExtConf.env_keys || [];
  $('#asbExtHint').text('Example: ' + d.hint);
  $('#asbKeyRow').toggle(t === 'sftp');
  $('#asbCreds').html(d.creds.map(c => '<dl><dt><b>' + asbEsc(c[1]) + ':</b></dt><dd><input type="password" autocomplete="off" data-env="' + c[0] +
    '" placeholder="' + (have.indexOf(c[0]) >= 0 ? '(saved, leave empty to keep)' : '') + '" style="width:300px"></dd></dl>').join(''));
  $('#asbWeeklyRow').toggle($('[data-x=schedule]').val() === 'weekly');
}
function asbGenPw() {
  const a = new Uint8Array(24); crypto.getRandomValues(a);
  const pw = btoa(String.fromCharCode.apply(null, a)).replace(/[+/=]/g, '').slice(0, 32);
  $('#asbExtPw').attr('type', 'text').val(pw);
  swal('Password generated', 'Copy it into your password manager now, then click Apply:\n\n' + pw, 'info');
}
function asbLoadExt() {
  asbGet('settings').done(function (s) {
    asbExtConf = s.external || {};
    $('#asbExt [data-x]').each(function () { $(this).val(asbExtConf[$(this).data('x')]); });
    $('#asbExtType').val(asbExtTypeOf(asbExtConf.repo));
    $('#asbPwState').text(asbExtConf.password_set ? 'A password is saved. Leave empty to keep it.' : 'No password saved yet.');
    asbExtShow();
  });
}
function asbExtSave() {
  const x = {};
  $('#asbExt [data-x]').each(function () { let v = $(this).val(); if ($(this).is('[data-num]')) v = Number(v); x[$(this).data('x')] = v; });
  const env = {}; $('#asbCreds [data-env]').each(function () { env[$(this).data('env')] = $(this).val(); });
  if (x.enabled === 'yes' && !asbExtConf.password_set && !$('#asbExtPw').val()) { swal('Password needed', 'Off-site copies must have a password.', 'warning'); return $.Deferred().reject(); }
  return asbPost('save_external', {external: JSON.stringify(x), password: $('#asbExtPw').val(), env: JSON.stringify(env)}).done(function () {
    $('#asbExtPw').val('').attr('type', 'password'); $('#asbExtMsg').text('Saved.'); asbLoadExt();
  });
}
function asbExtJob(job) {
  $('#asbExtMsg').html('<i class="fa fa-spinner fa-spin"></i> Working...');
  asbExtSave().done(function () {
    asbPost('run', {job: job}).done(function (r) { $('#asbExtMsg').text(r.output || 'Done'); });
  });
}
function asbExtSync() { asbPost('run', {job: 'external-sync'}).done(function () { $('#asbExtMsg').text('Sync started. Follow it on the Status / Log tab.'); }); }

$('#asbExtType').on('change', function () { $('[data-x=repo]').attr('placeholder', ASB_EXT[$(this).val()].hint); asbExtShow(); });
$('[data-x=schedule]').on('change', asbExtShow);
$('#asbExtSave').on('click', asbExtSave);
$(asbLoadExt);
</script>
