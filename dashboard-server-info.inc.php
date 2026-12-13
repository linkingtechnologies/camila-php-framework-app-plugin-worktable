<?php
// Server info dashboard — worktable plugin
// Addresses of the application and, for administrators, the computer it runs on.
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
    'serverInfo.intro'           => $lang['serverInfo.intro'] ?? '',
    'serverInfo.addresses.help'  => $lang['serverInfo.addresses.help'] ?? '',
    'serverInfo.addresses.empty' => $lang['serverInfo.addresses.empty'] ?? '',
    'serverInfo.tag.current'     => $lang['serverInfo.tag.current'] ?? '',
    'serverInfo.tag.name'        => $lang['serverInfo.tag.name'] ?? '',
    'serverInfo.tag.ip'          => $lang['serverInfo.tag.ip'] ?? '',
    'serverInfo.btn.copy'        => $lang['serverInfo.btn.copy'] ?? '',
    'serverInfo.copied'          => $lang['serverInfo.copied'] ?? '',
    'serverInfo.btn.refresh'     => $lang['serverInfo.btn.refresh'] ?? '',
    'serverInfo.btn.retry'       => $lang['serverInfo.btn.retry'] ?? '',
    'serverInfo.btn.signout'     => $lang['serverInfo.btn.signout'] ?? '',
    'serverInfo.system.title'    => $lang['serverInfo.system.title'] ?? '',
    'serverInfo.php'             => $lang['serverInfo.php'] ?? '',
    'serverInfo.memoryLimit'     => $lang['serverInfo.memoryLimit'] ?? '',
    'serverInfo.disk'            => $lang['serverInfo.disk'] ?? '',
    'serverInfo.ram'             => $lang['serverInfo.ram'] ?? '',
    'serverInfo.cpu'             => $lang['serverInfo.cpu'] ?? '',
    'serverInfo.loadAverage'     => $lang['serverInfo.loadAverage'] ?? '',
    'serverInfo.database'        => $lang['serverInfo.database'] ?? '',
    'serverInfo.container'       => $lang['serverInfo.container'] ?? '',
    'serverInfo.yes'             => $lang['serverInfo.yes'] ?? '',
    'serverInfo.no'              => $lang['serverInfo.no'] ?? '',
    'serverInfo.freeOf'          => $lang['serverInfo.freeOf'] ?? '',
    'serverInfo.unavailable'     => $lang['serverInfo.unavailable'] ?? '',
    'serverInfo.error.session'   => $lang['serverInfo.error.session'] ?? '',
    'serverInfo.error.load'      => $lang['serverInfo.error.load'] ?? '',
    'serverInfo.error.unknown'   => $lang['serverInfo.error.unknown'] ?? '',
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
$scriptVersion = @filemtime(__DIR__ . '/app-server-info.js');
$verSuffix     = $scriptVersion ? ('?v=' . $scriptVersion) : '';
$_CAMILA['page']->camila_add_js('<script type="module" src="./plugins/worktable/app-server-info.js' . $verSuffix . '"></script>');
