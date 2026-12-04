<?php
/* Appdata Snapshot Backup - web API used by the plugin pages.
 * GET  actions are read-only. POST actions are protected by Unraid's csrf_token check.
 */
$plugin   = 'appdata.snapshot.backup';
$asb      = "/usr/local/emhttp/plugins/$plugin/scripts/asb";
$cfgDir   = "/boot/config/plugins/$plugin";
$settings = "$cfgDir/settings.json";
$secrets  = "$cfgDir/secrets.json";
$defaults = "/usr/local/emhttp/plugins/$plugin/include/defaults.json";

function out($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json');
  echo is_string($data) ? $data : json_encode($data);
  exit;
}
// Settings and secrets are changed under the same lock the asb script uses, and replaced by rename with a
// complete file, so a reader never sees a half-written or empty file. asb() lets go of the lock first,
// because the script may need it.
$jsonLock = null;
function json_lock() {
  global $jsonLock;
  if ($jsonLock === null && ($jsonLock = fopen('/run/appdata.snapshot.backup.json.lock', 'c'))) flock($jsonLock, LOCK_EX);
}
function json_unlock() {
  global $jsonLock;
  if ($jsonLock) { flock($jsonLock, LOCK_UN); fclose($jsonLock); }
  $jsonLock = null;
}
function read_json($p) {
  if (!is_file($p)) return [];
  $d = json_decode(file_get_contents($p), true);
  if (!is_array($d)) out(['error' => basename($p) . ' could not be read; nothing was changed'], 500);
  return $d;
}
// PHP turns an empty {} into [] when it decodes and re-encodes, and jq can't look up a name in []. So settings that are
// objects in defaults.json (folders, db_overrides, hooks) are written back as {} when empty.
function keep_objects($data) {
  global $defaults;
  $d = json_decode(@file_get_contents($defaults));
  if (is_object($d)) foreach ($d as $k => $v)
    if (is_object($v) && isset($data[$k]) && $data[$k] === []) $data[$k] = new stdClass;
  return $data;
}
function write_json($p, $data, $mode = null) {
  global $settings;
  if ($p === $settings) $data = keep_objects($data);
  $j = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
  $tmp = dirname($p) . '/.' . basename($p) . '.' . getmypid();
  if ($j === false || file_put_contents($tmp, $j) !== strlen($j)) { @unlink($tmp); out(['error' => 'Could not save ' . basename($p)], 500); }
  if ($mode) @chmod($tmp, $mode);
  if (!rename($tmp, $p)) { @unlink($tmp); out(['error' => 'Could not save ' . basename($p)], 500); }
}
function asb($args) {
  global $asb;
  json_unlock();
  return shell_exec(escapeshellarg($asb) . ' ' . implode(' ', array_map('escapeshellarg', $args)) . ' 2>/dev/null');
}
function asb_bg($args) {
  global $asb;
  json_unlock();
  exec('setsid nohup ' . escapeshellarg($asb) . ' ' . implode(' ', array_map('escapeshellarg', $args)) . ' >/dev/null 2>&1 &');
}
function merged_settings() {
  global $settings, $defaults;
  $d = json_decode(file_get_contents($defaults), true) ?: [];
  $u = is_file($settings) ? (json_decode(file_get_contents($settings), true) ?: []) : [];
  return array_replace_recursive($d, $u);
}
// a path with no ".." segment (names like "foo..bar" are fine) and no NUL byte
function valid_rel($p) { return $p !== '' && strpos($p, "\0") === false && !in_array('..', explode('/', $p), true); }
function job_running() { global $asb; $s = json_decode(asb(['status']) ?: '{}', true); return $s['running'] ?? ''; }

$action = $_REQUEST['action'] ?? '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

switch ($action) {

  // ---------------------------------------------------------------- read-only
  case 'settings':
    $s = merged_settings();
    $sec = read_json($secrets);
    foreach ($s['destinations'] ?? [] as $i => $d) {   // never send secrets to the browser, only whether they're set
      $ds = $sec['destinations'][$d['id']] ?? [];
      $s['destinations'][$i]['password_set'] = !empty($ds['password']);
      $s['destinations'][$i]['env_keys'] = array_keys($ds['env'] ?? []);
    }
    $s['_defaults'] = json_decode(file_get_contents($defaults), true);
    out($s);

  case 'status':   out(asb(['status']) ?: '{}');
  case 'validate': out(asb(['validate']) ?: '[]');
  case 'points':   out(asb(['points']) ?: '{"snapshots":[],"archives":[]}');
  case 'dbs':      out(asb(['detect-dbs']) ?: '[]');
  case 'disks':    out(asb(['suggest-disks']) ?: '[]');

  case 'ls':
    $id = preg_replace('/[^0-9a-f]/', '', $_GET['id'] ?? '');
    $p  = $_GET['path'] ?? '';
    if (!$id || !valid_rel($p)) out(['error' => 'bad request'], 400);
    out(asb(['ls', $id, $p]) ?: '[]');

  case 'folders':   // top-level appdata folders and which containers use them
    $s = merged_settings();
    $root = rtrim($s['source_pool'], '/') . '/' . $s['source_dir'];
    $pool = basename($s['source_pool']);
    $mounts = [];
    foreach (explode("\n", trim(shell_exec("docker ps -a --format '{{.Names}}' 2>/dev/null") ?? '')) as $c) {
      if ($c === '') continue;
      $src = shell_exec('docker inspect -f ' . escapeshellarg('{{range .Mounts}}{{.Source}}{{"\n"}}{{end}}') . ' ' . escapeshellarg($c) . ' 2>/dev/null');
      foreach (explode("\n", $src ?? '') as $m) {
        if (preg_match('#^/mnt/(user|' . preg_quote($pool, '#') . ')/' . preg_quote($s['source_dir'], '#') . '/([^/]+)#', $m, $mm)) $mounts[$mm[2]][$c] = true;
      }
    }
    $list = [];
    foreach (is_dir($root) ? scandir($root) : [] as $f) {
      if ($f === '.' || $f === '..') continue;
      $list[] = ['name' => $f, 'dir' => is_dir("$root/$f"), 'containers' => array_keys($mounts[$f] ?? [])];
    }
    out($list);

  case 'containers':
    out(array_values(array_filter(explode("\n", trim(shell_exec("docker ps -a --format '{{.Names}}' 2>/dev/null") ?? '')))));

  case 'userscripts':
    $l = [];
    foreach (glob('/boot/config/plugins/user.scripts/scripts/*/script') ?: [] as $f) $l[] = $f;
    out($l);

  case 'log':
    $job = preg_replace('/[^a-z]/', '', $_GET['job'] ?? 'current');
    $f = "/var/log/$plugin/" . ($job === 'current' ? 'current.log' : "$job.latest");
    if (!is_file($f)) {   // after a reboot /var/log is empty: fall back to the copies kept on the flash
      $kept = glob("$cfgDir/logs/" . ($job === 'current' ? '' : "$job-") . '*.log') ?: [];
      usort($kept, fn($a, $b) => filemtime($b) - filemtime($a));
      if ($kept) $f = $kept[0];
    }
    $txt = is_file($f) ? shell_exec('tail -n 400 ' . escapeshellarg($f)) : '';
    out(['file' => is_link($f) ? readlink($f) : $f, 'text' => $txt ?? '']);

  case 'download':   // streams a .tar of a folder/file from a restic snapshot
    $id = preg_replace('/[^0-9a-f]/', '', $_GET['id'] ?? '');
    $p  = $_GET['path'] ?? '';
    if (!$id || !valid_rel($p)) out(['error' => 'bad request'], 400);
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($p)) . "-$id.tar";
    header('Content-Type: application/x-tar');
    header("Content-Disposition: attachment; filename=\"$name\"");
    while (ob_get_level()) ob_end_clean();
    passthru(escapeshellarg($asb) . ' download ' . escapeshellarg($id) . ' ' . escapeshellarg($p) . ' 2>/dev/null');
    exit;

  // ---------------------------------------------------------------- changes (POST only)
  case 'save':
    if (!$isPost) out(['error' => 'POST required'], 405);
    $new = json_decode($_POST['settings'] ?? '', true);
    if (!is_array($new)) out(['error' => 'invalid settings'], 400);
    // the Settings tab never edits off-site destinations, so keep them as they are
    json_lock(); $cur = read_json($settings);
    unset($new['destinations'], $new['_defaults']);
    if (isset($cur['destinations'])) $new['destinations'] = $cur['destinations'];
    // a changed backup folder is only switched by the "move" job (or by "start fresh"), not silently here
    foreach (['repo_path', 'archive_path'] as $k) if (!empty($_POST["keep_$k"]) && isset($cur[$k])) $new[$k] = $cur[$k];
    @mkdir($cfgDir, 0700, true);
    write_json($settings, $new);
    // a new backup folder without "move" means start fresh there: the next backup may create a new repository
    if (isset($cur['repo_path'], $new['repo_path']) && $cur['repo_path'] !== $new['repo_path']) asb(['new-repo']);
    asb(['update-cron']);
    out(['ok' => true, 'problems' => json_decode(asb(['validate']) ?: '[]')]);

  case 'save_destination':   // add or update one off-site destination; secrets go to secrets.json only
    if (!$isPost) out(['error' => 'POST required'], 405);
    $d = json_decode($_POST['destination'] ?? '', true);
    if (!is_array($d)) out(['error' => 'invalid'], 400);
    $id = preg_replace('/[^a-z0-9]/', '', $d['id'] ?? '') ?: substr(bin2hex(random_bytes(4)), 0, 8);
    $d['id'] = $id;
    unset($d['password_set'], $d['env_keys'], $d['_post']);
    json_lock(); $sec = read_json($secrets);
    if (!empty($_POST['password'])) $sec['destinations'][$id]['password'] = $_POST['password'];
    $env = json_decode($_POST['env'] ?? '{}', true) ?: [];
    foreach ($env as $k => $v) {
      if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $k)) continue;
      if ($v === null) unset($sec['destinations'][$id]['env'][$k]); elseif ($v !== '') $sec['destinations'][$id]['env'][$k] = $v;
    }
    @mkdir($cfgDir, 0700, true);
    write_json($secrets, $sec, 0600);
    @chmod($secrets, 0600);
    json_lock(); $cur = read_json($settings);
    $list = $cur['destinations'] ?? []; $found = false;
    unset($d['cacert']);   // only the backend sets this, when it pins a certificate
    foreach ($list as $i => $x) if (($x['id'] ?? '') === $id) {
      // keep a pinned certificate while the address and mode stay the same; otherwise it is fetched again on the next test
      if (!empty($x['cacert']) && ($x['repo'] ?? '') === ($d['repo'] ?? '') && ($d['tls_mode'] ?? '') === 'pin') $d['cacert'] = $x['cacert'];
      $list[$i] = $d; $found = true;
    }
    if (!$found) $list[] = $d;
    $cur['destinations'] = array_values($list);
    write_json($settings, $cur);
    asb(['update-cron']);
    out(['ok' => true, 'id' => $id]);

  case 'delete_destination':   // forgets the destination here; the copy stored there is left untouched
    if (!$isPost) out(['error' => 'POST required'], 405);
    $id = preg_replace('/[^a-z0-9]/', '', $_POST['id'] ?? '');
    json_lock(); $cur = read_json($settings);
    $cur['destinations'] = array_values(array_filter($cur['destinations'] ?? [], fn($x) => ($x['id'] ?? '') !== $id));
    write_json($settings, $cur);
    json_lock(); $sec = read_json($secrets);
    unset($sec['destinations'][$id]);
    write_json($secrets, $sec, 0600);
    asb(['update-cron']);
    out(['ok' => true]);

  case 'setup':   // first-time setup: only the two destinations are asked for, everything else uses defaults
    if (!$isPost) out(['error' => 'POST required'], 405);
    $repo = rtrim($_POST['repo_path'] ?? '', '/'); $arch = rtrim($_POST['archive_path'] ?? '', '/');
    foreach ([$repo, $arch] as $p) if (!valid_rel($p) || strpos($p, '/mnt/') !== 0) out(['error' => 'Paths must be under /mnt'], 400);
    json_lock(); $cur = read_json($settings);
    $cur = array_merge($cur, ['repo_path' => $repo, 'archive_path' => $arch, 'enabled' => 'yes', 'setup_done' => 'yes']);
    @mkdir($cfgDir, 0700, true);
    write_json($settings, $cur);
    asb(['new-repo']);
    asb(['update-cron']);
    out(['ok' => true]);

  case 'run':
    if (!$isPost) out(['error' => 'POST required'], 405);
    $job = $_POST['job'] ?? '';
    $dest = preg_replace('/[^a-z0-9]/', '', $_POST['dest'] ?? '');
    $allowed = ['backup' => ['backup'], 'check' => ['check'], 'archive' => ['archive', '--force']];
    $bgJobs = array_merge(array_keys($allowed), ['external-sync', 'move', 'external-init']);
    if (in_array($job, $bgJobs, true) && ($r = job_running()))
      out(['error' => 'Already running: ' . explode(' ', $r)[0] . '. Wait for it to finish.'], 409);
    if ($job === 'backup' && ($one = $_POST['only'] ?? '') !== '') {
      if (!preg_match('/^[^\/\0]+$/', $one) || $one[0] === '.') out(['error' => 'bad folder'], 400);
      asb_bg(['backup', '--only', $one]); out(['ok' => true]);
    }
    if (isset($allowed[$job])) { asb_bg($allowed[$job]); out(['ok' => true]); }
    if ($job === 'external-sync') { asb_bg($dest ? ['external-sync', $dest] : ['external-sync']); out(['ok' => true]); }
    if ($job === 'external-test' || $job === 'external-init') out(['ok' => true, 'result' => json_decode(trim(asb([$job, $dest]) ?? ''), true)]);
    if ($job === 'external-keygen') out(json_decode(asb(['external-keygen']) ?: '{}', true));
    if ($job === 'move') {   // moves = [{what: repo|archive, path}], run one after the other in a single job
      $moves = json_decode($_POST['moves'] ?? '', true);
      if (!is_array($moves) || !$moves) $moves = [['what' => $_POST['what'] ?? '', 'path' => $_POST['path'] ?? '']];
      $args = ['move'];
      foreach ($moves as $m) {
        $what = ($m['what'] ?? '') === 'archive' ? 'archive' : 'repo';
        $p = rtrim($m['path'] ?? '', '/');
        if (!valid_rel($p) || strpos($p, '/mnt/') !== 0) out(['error' => 'The folder must be under /mnt'], 400);
        array_push($args, $what, $p);
      }
      asb_bg($args); out(['ok' => true]);
    }
    out(['error' => 'unknown job'], 400);

  case 'restore':
    if (!$isPost) out(['error' => 'POST required'], 405);
    if ($r = job_running()) out(['error' => 'Already running: ' . explode(' ', $r)[0] . '. Wait for it to finish.'], 409);
    $from = $_POST['from'] ?? '';
    $p = $_POST['path'] ?? '';
    $mode = ($_POST['mode'] ?? 'folder') === 'replace' ? 'replace' : 'folder';
    if (!valid_rel($p) || !in_array($from, ['restic', 'archive'])) out(['error' => 'bad request'], 400);
    $args = ['restore', '--from', $from, '--path', $p, '--mode', $mode];
    if ($from === 'restic') $args = array_merge($args, ['--snapshot', preg_replace('/[^0-9a-f]/', '', $_POST['id'] ?? '')]);
    else $args = array_merge($args, ['--archive', preg_replace('/[^0-9-]/', '', $_POST['month'] ?? '')]);
    if ($mode === 'folder') {
      $t = $_POST['target'] ?? '';
      if (!valid_rel($t) || strpos($t, '/mnt/') !== 0) out(['error' => 'target must be under /mnt'], 400);
      $args = array_merge($args, ['--target', $t]);
    }
    asb_bg($args);
    out(['ok' => true]);
}
out(['error' => 'unknown action'], 400);
