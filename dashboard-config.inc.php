<?php
// Configuration dashboard — worktable plugin
// Rotates CAMILA_VAR_ROOTDIR: renames it to "<base>-<guid>" and leaves a one-line
// stub at the old path. Admin only — the endpoints enforce it server-side.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-config.js', '/app.css', ['i18n' => 'config.']);
