<?php
// Tools dashboard — worktable plugin
// Lets an operator download the plugin's Python helper scripts (tools/).

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';
wt_section_nav('tools');

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-tools.js', '/app.css', ['i18n' => 'tools.']);
