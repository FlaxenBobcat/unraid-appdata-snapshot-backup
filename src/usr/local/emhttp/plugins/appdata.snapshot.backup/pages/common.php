<?php if (!defined('ASB_COMMON')): define('ASB_COMMON', 1);
function asb_switch($key) { return '<label class="asb-switch"><input type="checkbox" data-k="' . htmlspecialchars($key) . '" data-yn><span></span></label>'; }
?>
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

/* hover a label: the mouse shows a "?"; click it for a plain-English explanation */
dl.asb-has-help > dt { cursor: help; }
dl.asb-has-help > dt:hover { text-decoration: underline dotted; text-underline-offset: 3px; }
blockquote.asb-help-open { display: block !important; }

/* small on/off switch that follows the theme */
label.asb-switch { position: relative; display: inline-block; width: 38px; height: 20px; vertical-align: middle; }
label.asb-switch input { opacity: 0; width: 0; height: 0; }
label.asb-switch span { position: absolute; inset: 0; cursor: pointer; border-radius: 20px; background: rgba(128,128,128,.45); transition: .15s; }
label.asb-switch span:before { content: ""; position: absolute; width: 14px; height: 14px; left: 3px; top: 3px; border-radius: 50%; background: #fff; transition: .15s; }
label.asb-switch input:checked + span { background: #e68a00; }
label.asb-switch input:checked + span:before { transform: translateX(18px); }
label.asb-switch + .asb-switch-label { margin-left: 8px; vertical-align: middle; }

/* basic / advanced view */
.asb-viewbar { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin: 0 0 6px; }
.asb-viewbar .asb-adv-note { opacity: .7; }
.asb-basic .asb-adv { display: none !important; }
.asb-field-err { color: #d9534f; margin-top: 4px; }
.asb-field-err:before { content: "\f071"; font-family: FontAwesome; margin-right: 6px; }

/* first-time setup and wizard */
.asb-panel { border: 1px solid rgba(128,128,128,.3); border-radius: 4px; padding: 14px 18px; margin: 10px 0 18px; max-width: 860px; }
.asb-panel h3 { margin: 0 0 6px; font-size: 1.15em; }
.asb-steps { display: flex; gap: 0; margin: 4px 0 14px; max-width: 860px; }
.asb-steps div { flex: 1; padding: 6px 10px; border-bottom: 3px solid rgba(128,128,128,.3); opacity: .6; }
.asb-steps div.on { border-color: #e68a00; opacity: 1; font-weight: 600; }
.asb-steps div.done { border-color: #3c9a3c; opacity: .9; }
.asb-choice { display: flex; flex-wrap: wrap; gap: 8px; margin: 6px 0; }
.asb-choice label { border: 1px solid rgba(128,128,128,.35); border-radius: 4px; padding: 8px 12px; cursor: pointer; min-width: 220px; }
.asb-choice label.sel { border-color: #e68a00; box-shadow: inset 0 0 0 1px #e68a00; }
.asb-choice label small { display: block; opacity: .7; }
.asb-choice input { display: none; }
.asb-msg { margin: 8px 0; }
/* live progress */
.asb-progress { border: 1px solid rgba(128,128,128,.3); border-radius: 4px; padding: 10px 14px; margin: 8px 0 16px; }
.asb-progress h4 { margin: 0 0 6px; font-size: 1.05em; }
.asb-bar { height: 10px; border-radius: 5px; background: rgba(128,128,128,.25); overflow: hidden; margin: 6px 0; }
.asb-bar > span { display: block; height: 100%; background: #e68a00; transition: width .5s; }
.asb-bar.asb-indet > span { width: 30% !important; animation: asb-slide 1.4s ease-in-out infinite; }
@keyframes asb-slide { 0% { margin-left: -30%; } 100% { margin-left: 100%; } }
.asb-progress .asb-cur { font-family: monospace; font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.asb-pub { font-family: monospace; font-size: 12px; word-break: break-all; padding: 8px; border: 1px dashed rgba(128,128,128,.5); }

/* Line up with Unraid's form layout: labels sit in a right-aligned 35% column, values to the right of it.
   Tables, button rows and notes start at the value column instead of the far left. */
.asb-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.asb-panel, .asb-steps { margin-left: auto; margin-right: auto; max-width: 1000px; box-sizing: border-box; }
@media (min-width: 769px) {
  .asb-indent, #asbFolders, #asbDbs, #asbHooks, .asb-browser, .asb-crumbs, .asb-viewbar, .asb-problems, .asb-actions {
    margin-left: calc(35% + 2rem); width: auto; max-width: 900px; }
  .asb-viewbar { justify-content: flex-start; }
  #asbFolders, #asbDbs, #asbHooks { width: calc(65% - 2rem); }
}
</style>
<script>
const ASB_API = '/plugins/appdata.snapshot.backup/include/api.php';
const ASB_CSRF = '<?= htmlspecialchars($var['csrf_token'] ?? '') ?>';
function asbGet(action, params) { return $.getJSON(ASB_API, Object.assign({action: action}, params || {})); }
function asbPost(action, data) { return $.post(ASB_API, Object.assign({action: action, csrf_token: ASB_CSRF}, data || {}), null, 'json'); }
// Escapes for both text and quoted attribute values (file and folder names come from containers, so treat them as hostile)
function asbEsc(s) {
  return String(s == null ? '' : s).replace(/[&<>"'`]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;'})[c]);
}
function asbSize(b) { b = Number(b) || 0; const u = ['B','KB','MB','GB','TB']; let i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return b.toFixed(i ? 1 : 0) + ' ' + u[i]; }
function asbTime(t) { if (!t) return '-'; const d = new Date(typeof t === 'number' ? t * 1000 : t); return d.toLocaleString(); }
function asbResult(r) {
  const m = {success: ['asb-ok', 'OK'], warning: ['asb-warn', 'Warnings'], failed: ['asb-fail', 'Failed'], running: ['asb-run', 'Running']};
  const x = m[r] || ['asb-muted', r || 'Never run'];
  return '<span class="' + x[0] + '">' + asbEsc(x[1]) + '</span>';
}
// Problems: ones tied to a setting are shown under that field, the rest in the box at the top
function asbProblems(sel, scope) {
  asbGet('validate').done(function (p) {
    const root = $(scope || 'body');
    root.find('.asb-field-err').remove();
    const general = [];
    p.forEach(function (x) {
      const el = x.field ? root.find('[data-k="' + x.field + '"], [data-hook="' + x.field.replace('hooks.', '') + '"]').first() : $();
      if (el.length) el.closest('dd').append('<div class="asb-field-err">' + asbEsc(x.msg) + '</div>');
      else general.push(x.msg);
    });
    $(sel).html(general.length ? '<b>Needs attention:</b><ul>' + general.map(x => '<li>' + asbEsc(x) + '</li>').join('') + '</ul>' : '');
  });
}

// Options with help text: hovering the label shows the "?" cursor, clicking it shows the plain-English explanation.
function asbHelpIcons(scope) {
  $(scope || document).find('dl').each(function () {
    const help = $(this).next('blockquote.inline_help');
    if (!help.length || $(this).hasClass('asb-has-help')) return;
    $(this).addClass('asb-has-help').children('dt').first().attr('title', 'Click for help').on('click', function (e) {
      e.preventDefault(); help.toggleClass('asb-help-open');
    });
  });
}

// On/off switch bound to a yes/no setting
$(function () { setTimeout(function () { asbHelpIcons(document); }, 0); });

function asbSwitch(key, label) {
  return '<label class="asb-switch"><input type="checkbox" data-k="' + key + '" data-yn><span></span></label>' +
         (label ? '<span class="asb-switch-label">' + label + '</span>' : '');
}
</script>
<?php endif; ?>
