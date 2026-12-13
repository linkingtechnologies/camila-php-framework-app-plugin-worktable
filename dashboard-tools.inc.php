<?php
// Tools dashboard — worktable plugin
// Lets an operator download the plugin's Python helper scripts (tools/).

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-tools.js', '/app.css', ['i18n' => 'tools.']);
