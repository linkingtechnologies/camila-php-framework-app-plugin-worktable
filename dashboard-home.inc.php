<?php
// Home dashboard — worktable plugin
// The way into the sections of the plugin: a card for each, with its pages.

global $_CAMILA;

require_once __DIR__ . '/nav.inc.php';

$sections = array();
foreach (wt_sections() as $key => $pages) {
    $sections[] = array('key' => $key, 'title' => camila_get_translation('menu.worktable.' . $key), 'pages' => $pages);
}

$camilaUI = new CamilaUserInterface();
$camilaUI->mountMiniApp(basename(__DIR__), '/app-home.js', '/app.css', [
    'i18n'   => 'home.',
    'config' => ['sections' => $sections],
]);
