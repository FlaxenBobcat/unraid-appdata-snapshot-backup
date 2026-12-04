<?php if (!defined('ASB_COMMON')): define('ASB_COMMON', 1); ?>
<style>
.asb-table { width: 100%; border-collapse: collapse; margin: 8px 0 16px; }
.asb-table th, .asb-table td { text-align: left; padding: 6px 8px; border-bottom: 1px solid rgba(128,128,128,.25); vertical-align: top; }
.asb-table th { font-weight: 600; }
.asb-muted { opacity: .65; }
.asb-ok { color: #3c9a3c; } .asb-warn { color: #e69500; } .asb-fail { color: #d9534f; } .asb-run { color: #3a87ad; }
.asb-problems { border-left: 4px solid #e69500; padding: 8px 12px; margin: 8px 0 16px; background: rgba(230,149,0,.08); }
.asb-problems:empty { display: none; }
.asb-cards { display: flex; flex-wrap: wrap; gap: 12px; margin: 8px 0 16px; }
.asb-card { flex: 1 1 220px; border: 1px solid rgba(128,128,128,.3); border-radius: 6px; padding: 10px 14px; }
.asb-card h4 { margin: 0 0 6px; font-size: 1.05em; }
.asb-log { width: 100%; height: 420px; overflow: auto; font-family: monospace; font-size: 12px; white-space: pre-wrap;
           border: 1px solid rgba(128,128,128,.3); padding: 8px; box-sizing: border-box; }
.asb-browser { border: 1px solid rgba(128,128,128,.3); max-height: 420px; overflow: auto; }
.asb-browser tr.asb-sel { background: rgba(58,135,173,.18); }
.asb-browser tr { cursor: pointer; }
.asb-crumbs a { cursor: pointer; }
textarea.asb-ex { width: 100%; min-height: 2.4em; font-family: monospace; font-size: 12px; }
</style>
<script>
const ASB_API = '/plugins/appdata.snapshot.backup/include/api.php';
const ASB_CSRF = '<?= htmlspecialchars($var['csrf_token'] ?? '') ?>';
function asbGet(action, params) { return $.getJSON(ASB_API, Object.assign({action: action}, params || {})); }
function asbPost(action, data) { return $.post(ASB_API, Object.assign({action: action, csrf_token: ASB_CSRF}, data || {}), null, 'json'); }
function asbEsc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
function asbSize(b) { b = Number(b) || 0; const u = ['B','KB','MB','GB','TB']; let i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return b.toFixed(i ? 1 : 0) + ' ' + u[i]; }
function asbTime(t) { if (!t) return '-'; const d = new Date(typeof t === 'number' ? t * 1000 : t); return d.toLocaleString(); }
function asbResult(r) {
  const m = {success: ['asb-ok', 'OK'], warning: ['asb-warn', 'Warnings'], failed: ['asb-fail', 'Failed'], running: ['asb-run', 'Running']};
  const x = m[r] || ['asb-muted', r || 'Never run'];
  return '<span class="' + x[0] + '">' + asbEsc(x[1]) + '</span>';
}
function asbProblems(sel) {
  asbGet('validate').done(function (p) {
    $(sel).html(p.length ? '<b>Needs attention:</b><ul>' + p.map(x => '<li>' + asbEsc(x) + '</li>').join('') + '</ul>' : '');
  });
}
</script>
<?php endif; ?>
