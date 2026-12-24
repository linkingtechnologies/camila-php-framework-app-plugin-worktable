<?php
// Endpoints dashboard — worktable plugin
// Shows this app's own MCP endpoint URL. Formerly the plugin's default "m0"
// tab; the default landing tab is now the separate "home" dashboard.

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';
wt_section_nav('endpoints');

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-endpoints.js', '/app.css', [
    'i18n'   => 'endpoints.',
    'config' => ['mcpDefaultUrl' => $camilaUI->appApiUrl() . '?mcp=1'],
]);
