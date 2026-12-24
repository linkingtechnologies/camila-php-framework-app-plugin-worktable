<?php
// Import examples dashboard — worktable plugin
// Fills the data sheets with the example spreadsheets of the installed plugins.

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';
wt_section_nav('import-wizard');

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-import-wizard.js', '/app.css', ['i18n' => 'importWizard.']);
