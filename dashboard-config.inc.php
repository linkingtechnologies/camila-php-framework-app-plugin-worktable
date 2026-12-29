<?php
// Security dashboard — worktable plugin (id "config": the data directory)
// Rotates CAMILA_VAR_ROOTDIR: renames it to "<base>-<guid>" and leaves a one-line
// stub at the old path. Admin only — the endpoints enforce it server-side.

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';
wt_section_nav('config');

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-config.js', '/app.css', ['i18n' => 'config.']);
