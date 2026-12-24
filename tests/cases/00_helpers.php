<?php
// What the test files of this plugin share. The runner is the framework's (tests/README.md).

PHP_SAPI === 'cli' || exit;

const WT_PLUGIN = __DIR__ . '/../..';

/* The pages of the plugin, as its menu lists them. */
function wt_dashboards(): array
{
    $pages = array();
    foreach (simplexml_load_file(WT_PLUGIN . '/conf/menu.xml')->tab as $tab) {
        $pages = array_merge($pages, preg_split('/\s*,\s*/', trim($tab->id . ',' . $tab->pages, ', ')));
    }
    return array_values(array_unique($pages));
}

/* Adds a row to the sheet of the test application: its id. */
function wt_add_row(TestApp $app, array $fields): int
{
    $response = $app->visitor()->api('POST', 'records/rubrica', $fields, 'token-admin1');
    same(200, $response->status, $response->body);
    return (int) $response->json();
}

/* The values of a column of the sheet, in the order of the rows. */
function wt_column(TestApp $app, string $field): array
{
    $response = $app->visitor()->api('GET', 'records/rubrica?order=id', null, 'token-admin1');
    same(200, $response->status, $response->body);
    return array_column($response->json()['records'], $field);
}
