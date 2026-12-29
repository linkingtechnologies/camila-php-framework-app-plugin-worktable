<?php
// The sections of the plugin. Each one is a tab of conf/menu.xml (same pages, same
// restriction to administrators: keep the two in step) and a card of the home page.
// Other plugins list these pages through wt_sections() too: keep the shape of its result.

defined('CAMILA_APPLICATION_NAME') or die('No direct script access.');

/* The sections and pages the current user may open: section => list of pages. */
function wt_sections(): array
{
    // page => [label key of the menu, icon, administrators only]
    $sections = array(
        'data' => array(
            'worktable-explorer' => array('explorer', 'table', false),
            'import-wizard'      => array('import-wizard', 'upload-2', true),
            'backup'             => array('backup', 'download-2', false),
        ),
        'integrations' => array(
            'endpoints'   => array('endpoints', 'plug', true),
            'mcp-checker' => array('mcp-checker', 'pulse', true),
            'tools'       => array('tools', 'tools', true),
        ),
        'system' => array(
            'server-info' => array('server-info', 'server', false),
            'config'      => array('config', 'settings-3', true),
        ),
        'help' => array(
            'help' => array('help', 'question', false),
        ),
    );

    $admin = (new CamilaAuth())->isAdmin();
    // reached through another plugin's dispatcher, a link has to name this one
    $plugin = basename(__DIR__);
    $prefix = ($GLOBALS['_thisPlugin'] ?? $plugin) === $plugin ? '' : $plugin . '--';

    $visible = array();
    foreach ($sections as $section => $pages) {
        foreach ($pages as $id => list($key, $icon, $adminOnly)) {
            if ($admin || !$adminOnly) {
                $visible[$section][] = array('id' => $id, 'url' => '?dashboard=' . $prefix . $id,
                    'label' => camila_get_translation('menu.worktable.' . $key), 'icon' => $icon);
            }
        }
    }
    return $visible;
}

/* The buttons to move between the pages of a section, on top of each of them. */
function wt_section_nav(string $current): void
{
    global $_CAMILA;

    foreach (wt_sections() as $pages) {
        if (count($pages) < 2 || !in_array($current, array_column($pages, 'id'), true)) {
            continue;
        }
        $html = '<div class="buttons mt-2 mb-2">';
        foreach ($pages as $page) {
            $active = $page['id'] === $current ? ' is-link' : '';
            $html .= '<a class="button is-small mb-0' . $active . '" href="' . htmlspecialchars($page['url']) . '">'
                . '<span class="icon"><i class="ri-' . $page['icon'] . '-line"></i></span>'
                . '<span>' . htmlspecialchars($page['label']) . '</span></a>';
        }
        $_CAMILA['page']->add_raw(new HAW_raw(HAW_HTML, $html . '</div>'));
    }
}
