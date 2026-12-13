<?php
// WorkTable Explorer dashboard — worktable plugin
// Its texts are hardcoded in the view (see specs/worktable-explorer/): no translations.

global $_CAMILA;

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-worktable-explorer.js', '/app.css');
