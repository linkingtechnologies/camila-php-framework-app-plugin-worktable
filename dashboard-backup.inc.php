<?php
// Backup dashboard — worktable plugin
// Download the data sheets and, for administrators, the whole application.
// Manual mount pattern (see AGENTS.md): APP_CONFIG / I18N must be injected before the module loads.
// NOTE: local translations array must NOT be named $i18n (see AGENTS.md "Naming warning" —
// this file is require()'d at global scope and would overwrite camila's own global $i18n).

global $_CAMILA;

if (!function_exists('ai_load_lang')) {
    function ai_load_lang(string $langDir, string $lang): array {
        $file = $langDir . '/' . $lang . '.lang.php';
        if (!is_file($file)) $file = $langDir . '/en.lang.php';
        if (!is_file($file)) return [];
        $map = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (ltrim($line)[0] === '/') continue;
            $parts = explode(' = ', $line, 2);
            if (count($parts) === 2) $map[trim($parts[0])] = trim($parts[1]);
        }
        return $map;
    }
}

$camilaUI = new CamilaUserInterface();
$scheme   = $camilaUI->isHttps() ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'];
// Base path derived from the currently-executing script (cf_app.php lives in the app
// directory, alongside cf_api.php) instead of a hardcoded '/app/<CAMILA_APP_DIR>/' —
// so the API URL stays correct when the app is served under a URL prefix, e.g. behind
// a reverse proxy in a subfolder. Same approach as CamilaUserInterface::mountMiniApp().
$appBasePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$apiUrl      = $scheme . '://' . $host . $appBasePath . '/cf_api.php';
require_once __DIR__ . '/app-version.inc.php';
$config   = [
    'baseUrl'           => $apiUrl,
    'apiKeyHeaderName'  => 'Authorization',
    'apiKeyHeaderValue' => 'PHPSESSID',
    // read by app-boot.js (cache-busted imports, language of the error boxes) and by the guide panel
    'lang'              => $_CAMILA['lang'] ?? 'en',
    'version'           => wt_app_version(),
];

$lang       = ai_load_lang(__DIR__ . '/lang', $_CAMILA['lang'] ?? 'en');
$pluginI18n = [
    'backup.intro'           => $lang['backup.intro'] ?? '',
    'backup.empty'           => $lang['backup.empty'] ?? '',
    'backup.col.sheet'       => $lang['backup.col.sheet'] ?? '',
    'backup.col.records'     => $lang['backup.col.records'] ?? '',
    'backup.col.status'      => $lang['backup.col.status'] ?? '',
    'backup.records'         => $lang['backup.records'] ?? '',
    'backup.done'            => $lang['backup.done'] ?? '',
    'backup.btn.download'    => $lang['backup.btn.download'] ?? '',
    'backup.btn.retry'       => $lang['backup.btn.retry'] ?? '',
    'backup.btn.signout'     => $lang['backup.btn.signout'] ?? '',
    'backup.app.title'       => $lang['backup.app.title'] ?? '',
    'backup.btn.application' => $lang['backup.btn.application'] ?? '',
    'backup.app.help'        => $lang['backup.app.help'] ?? '',
    'backup.btn.database'    => $lang['backup.btn.database'] ?? '',
    'backup.database.help'   => $lang['backup.database.help'] ?? '',
    'backup.privacy'         => $lang['backup.privacy'] ?? '',
    'backup.error.session'   => $lang['backup.error.session'] ?? '',
    'backup.error.load'      => $lang['backup.error.load'] ?? '',
    'backup.error.export'    => $lang['backup.error.export'] ?? '',
    'backup.error.unknown'   => $lang['backup.error.unknown'] ?? '',
];

$refrCode  = "<script src='../../camila/js/worktable-client.js'></script>";
$refrCode .= "<script>window.APP_CONFIG = " . json_encode($config, JSON_UNESCAPED_SLASHES) . "</script>";
$refrCode .= "<script>window.I18N = "       . json_encode($pluginI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>";
$_CAMILA['page']->add_raw(new HAW_raw(HAW_HTML, $refrCode));

$html = <<<HTML
<div id="app"></div>
<script nomodule>
  document.body.innerHTML = `<section class="section"><div class="container">
    <article class="message is-danger">
      <div class="message-header"><p>Browser not supported</p></div>
      <div class="message-body">This application requires a modern browser (Chrome or Edge).</div>
    </article></div></section>`;
</script>
HTML;

$_CAMILA['page']->add_raw(new HAW_raw(HAW_HTML, $html));
// app.css is cache-busted the same way as the boot script: without it a
// stylesheet change never reaches a browser that already cached it.
$cssVersion = @filemtime(__DIR__ . '/app.css');
$cssSuffix  = $cssVersion ? ('?v=' . $cssVersion) : '';
$_CAMILA['page']->camila_add_js("<link href=\"plugins/worktable/app.css" . $cssSuffix . "\" rel=\"stylesheet\">\n");
$scriptVersion = @filemtime(__DIR__ . '/app-backup.js');
$verSuffix     = $scriptVersion ? ('?v=' . $scriptVersion) : '';
$_CAMILA['page']->camila_add_js('<script type="module" src="./plugins/worktable/app-backup.js' . $verSuffix . '"></script>');
