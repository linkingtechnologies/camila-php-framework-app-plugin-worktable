<?php
// Home dashboard — worktable plugin
// Placeholder landing page — just a welcome message for now.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-home.js', '/app.css', ['i18n' => 'home.']);
