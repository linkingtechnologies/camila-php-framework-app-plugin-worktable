<?php
// MCP Checker dashboard — worktable plugin

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-mcp-checker.js', '/app.css', [
    'i18n'   => 'mcpChecker.',
    'config' => ['mcpDefaultUrl' => $camilaUI->appApiUrl() . '?mcp=1'],
]);
