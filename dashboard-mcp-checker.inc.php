<?php
// MCP Checker dashboard — worktable plugin

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';
wt_section_nav('mcp-checker');

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-mcp-checker.js', '/app.css', [
    'i18n'   => 'mcpChecker.',
    'config' => ['mcpDefaultUrl' => $camilaUI->appApiUrl() . '?mcp=1'],
]);
