<?php
// Backup dashboard — worktable plugin
// Download the data sheets and, for administrators, the whole application.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-backup.js', '/app.css', ['i18n' => 'backup.']);
