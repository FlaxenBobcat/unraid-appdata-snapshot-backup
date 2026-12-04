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
function asb($args) {
  global $asb;
  return shell_exec(escapeshellarg($asb) . ' ' . implode(' ', array_map('escapeshellarg', $args)) . ' 2>/dev/null');
}
function asb_bg($args) {
  global $asb;
  exec('setsid nohup ' . escapeshellarg($asb) . ' ' . implode(' ', array_map('escapeshellarg', $args)) . ' >/dev/null 2>&1 &');
}
function merged_settings() {
  global $settings, $defaults;
  $d = json_decode(file_get_contents($defaults), true) ?: [];
  $u = is_file($settings) ? (json_decode(file_get_contents($settings), true) ?: []) : [];
  return array_replace_recursive($d, $u);
}
function valid_rel($p) { return $p !== '' && strpos($p, '..') === false && strpos($p, "\0") === false; }

$action = $_REQUEST['action'] ?? '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

switch ($action) {

  // ---------------------------------------------------------------- read-only
  case 'settings':
    $s = merged_settings();
    $sec = is_file($secrets) ? (json_decode(file_get_contents($secrets), true) ?: []) : [];
    $s['external']['password_set'] = !empty($sec['password']);
    $s['external']['env_keys'] = array_keys($sec['env'] ?? []);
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
    unset($new['external']['password_set'], $new['external']['env_keys']);
    // keep the external section unless this save is from the External tab
    $cur = is_file($settings) ? (json_decode(file_get_contents($settings), true) ?: []) : [];
    if (!isset($new['external']) && isset($cur['external'])) $new['external'] = $cur['external'];
    @mkdir($cfgDir, 0700, true);
    file_put_contents($settings, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    asb(['update-cron']);
    out(['ok' => true, 'problems' => json_decode(asb(['validate']) ?: '[]')]);

  case 'save_external':
    if (!$isPost) out(['error' => 'POST required'], 405);
    $ext = json_decode($_POST['external'] ?? '', true);
    if (!is_array($ext)) out(['error' => 'invalid'], 400);
    $sec = is_file($secrets) ? (json_decode(file_get_contents($secrets), true) ?: []) : [];
    if (!empty($_POST['password'])) $sec['password'] = $_POST['password'];
    if (!empty($_POST['clear_password'])) unset($sec['password']);
    $env = json_decode($_POST['env'] ?? '{}', true) ?: [];
    foreach ($env as $k => $v) {
      if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $k)) continue;
      if ($v === null) unset($sec['env'][$k]); elseif ($v !== '') $sec['env'][$k] = $v;
    }
    file_put_contents($secrets, json_encode($sec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    @chmod($secrets, 0600);
    $cur = is_file($settings) ? (json_decode(file_get_contents($settings), true) ?: []) : [];
    $cur['external'] = $ext;
    file_put_contents($settings, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    asb(['update-cron']);
    out(['ok' => true]);

  case 'setup':   // first-time setup: only the two destinations are asked for, everything else uses defaults
    if (!$isPost) out(['error' => 'POST required'], 405);
    $repo = rtrim($_POST['repo_path'] ?? '', '/'); $arch = rtrim($_POST['archive_path'] ?? '', '/');
    foreach ([$repo, $arch] as $p) if (!valid_rel($p) || strpos($p, '/mnt/') !== 0) out(['error' => 'Paths must be under /mnt'], 400);
    $cur = is_file($settings) ? (json_decode(file_get_contents($settings), true) ?: []) : [];
    $cur = array_merge($cur, ['repo_path' => $repo, 'archive_path' => $arch, 'enabled' => 'yes', 'setup_done' => 'yes']);
    @mkdir($cfgDir, 0700, true);
    file_put_contents($settings, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    asb(['update-cron']);
    out(['ok' => true]);

  case 'run':
    if (!$isPost) out(['error' => 'POST required'], 405);
    $job = $_POST['job'] ?? '';
    $allowed = ['backup' => ['backup'], 'check' => ['check'], 'archive' => ['archive', '--force'], 'external-sync' => ['external-sync']];
    if (isset($allowed[$job])) { asb_bg($allowed[$job]); out(['ok' => true]); }
    if ($job === 'external-test' || $job === 'external-init') out(['ok' => true, 'result' => json_decode(trim(asb([$job]) ?? ''), true)]);
    if ($job === 'external-keygen') out(json_decode(asb(['external-keygen']) ?: '{}', true));
    out(['error' => 'unknown job'], 400);

  case 'restore':
    if (!$isPost) out(['error' => 'POST required'], 405);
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
