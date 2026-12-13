<?php
// Server info dashboard — worktable plugin
// Addresses of the application and, for administrators, the computer it runs on.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-server-info.js', '/app.css', ['i18n' => 'serverInfo.']);
