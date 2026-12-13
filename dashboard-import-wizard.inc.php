<?php
// Import examples dashboard — worktable plugin
// Fills the data sheets with the example spreadsheets of the installed plugins.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-import-wizard.js', '/app.css', ['i18n' => 'importWizard.']);
