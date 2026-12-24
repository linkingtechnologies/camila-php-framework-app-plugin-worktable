<?php
PHP_SAPI === 'cli' || exit;

// The endpoints of api/handlers.inc.php.

test('api: who may call what', function (TestApp $app) {
    // what every signed-in user may call: every other endpoint is for administrators
    $forEveryone = array('GET /status', 'GET /server/addresses', 'GET /tools');

    preg_match_all("/'(GET|POST|PUT|DELETE) (\/[^']*)'\s*=>\s*function/",
        file_get_contents(WT_PLUGIN . '/api/handlers.inc.php'), $routes, PREG_SET_ORDER);
    check(count($routes) > 5, 'the endpoints were not found in the handlers');

    foreach ($routes as list(, $method, $route)) {
        $body = $method === 'GET' ? null : array();
        $call = function (?string $token) use ($app, $method, $route, $body) {
            return $app->visitor()->api($method, "worktable$route", $body, $token)->status;
        };
        same(403, $call(null), "$method $route without signing in");
        if (in_array("$method $route", $forEveryone, true)) {
            same(200, $call('token-oper1'), "$method $route for an operator");
        } else {
            same(403, $call('token-oper1'), "$method $route for an operator");
        }
    }
});

test('api: what an administrator reads', function (TestApp $app) {
    $get = function (string $path, string $token = 'token-admin1') use ($app) {
        $response = $app->visitor()->api('GET', "worktable/$path", null, $token);
        same(200, $response->status, "$path: {$response->body}");
        return $response;
    };
    same(array('status' => 'ok'), $get('status')->json(), 'status');
    same(true, $get('server/addresses')->json()['admin'], 'an administrator knows it');
    same(false, $get('server/addresses', 'token-oper1')->json()['admin'], 'an operator knows it');
    check($get('server/system')->json() !== array(), 'nothing about the computer');

    $names = array_column($get('tools')->json()['files'], 'name');
    $expected = array();
    foreach (array_diff(scandir(WT_PLUGIN . '/tools'), array('.', '..')) as $name) {
        if (preg_match('/\.(py|example)$/', $name)) {
            $expected[] = $name;
        }
    }
    sort($expected);
    same($expected, $names, 'the scripts that can be downloaded');

    // the example workbooks of the installed plugins, by sheet
    $folder = "{$app->dir}/plugins/worktable/examples/it";
    mkdir($folder, 0700, true);
    file_put_contents("$folder/RUBRICA_example.xlsx", '');
    $examples = $get('import/examples')->json()['byTable'];
    unlink("$folder/RUBRICA_example.xlsx");
    same('/plugins/worktable/examples/it/RUBRICA_example.xlsx', $examples['RUBRICA']['filepath'] ?? '', 'the example of the sheet');
});

test('api: the backups hold the data of the application', function (TestApp $app) {
    wt_add_row($app, array('nominativo' => 'Saved In The Backup'));
    $download = function (string $path) use ($app) {
        $response = $app->visitor()->api('GET', "worktable/backup/$path", null, 'token-admin1');
        same(200, $response->status, substr($response->body, 0, 300));
        return $response->body;
    };
    // the database itself is offered only when it is a SQLite file
    $sqlite = $app->database === 'sqlite';
    same(array('sqlite' => $sqlite), json_decode($download('info'), true), 'the database of the test application');

    if ($sqlite) {
        $database = $download('database');
        same("SQLite format 3\0", substr($database, 0, 16), 'not a SQLite file');
        $file = "{$app->dir}/var/backup-copy.db";
        file_put_contents($file, $database);
        $db = new SQLite3($file, SQLITE3_OPEN_READONLY);
        $rows = $db->querySingle('SELECT COUNT(*) FROM ' . $app->table('worktable1'));
        $db->close();
        unlink($file);
        same(1, $rows, 'rows in the copy of the database');
    }

    $file = "{$app->dir}/var/backup.zip";
    file_put_contents($file, $download('application'));
    $zip = new ZipArchive();
    check($zip->open($file) === true, 'not a zip archive');
    $csv = $zip->getFromName($app->table('worktable1') . '.csv');
    $zip->close();
    unlink($file);
    check(str_contains((string) $csv, 'Saved In The Backup'), 'the row is not in the archive');
});

test('api: the MCP proxy reaches this application and not any address', function (TestApp $app) {
    $proxy = function (array $body) use ($app) {
        return $app->visitor()->api('POST', 'worktable/mcp-proxy', $body, 'token-admin1');
    };
    $initialize = array('jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => array(
        'protocolVersion' => '2024-11-05', 'capabilities' => new stdClass(),
        'clientInfo' => array('name' => 'tests', 'version' => '1')));

    // the second server: the first one is busy answering the proxy
    $own = $app->url('cf_api.php', 1) . '?mcp=1';
    $response = $proxy(array('url' => $own, 'payload' => $initialize));
    same(200, $response->status, $response->body);
    same('camila-mcp', $response->json()['body']['result']['serverInfo']['name'] ?? '', $response->body);

    $refused = array(
        'invalid_url' => array('url' => 'ftp://example.com/', 'payload' => $initialize),
        'missing_payload' => array('url' => $own),
        'invalid_header' => array('url' => $own, 'payload' => $initialize, 'authHeader' => "a\r\nX-Other: b"),
    );
    foreach ($refused as $error => $body) {
        $response = $proxy($body);
        same(array(400, $error), array($response->status, $response->json()['error'] ?? ''), $response->body);
    }
    // the metadata address of the clouds, and a local address that is not a Camila MCP endpoint
    foreach (array('http://169.254.169.254/latest/meta-data/', $app->url('index.php', 1)) as $url) {
        $response = $proxy(array('url' => $url, 'payload' => $initialize));
        same(array(400, 'destination_not_allowed'), array($response->status, $response->json()['error'] ?? ''), "$url: {$response->body}");
    }
});

test('api: the data folder is renamed only as planned', function (TestApp $app) {
    $admin = function (string $method, string $path, $body = null) use ($app) {
        return $app->visitor()->api($method, "worktable/$path", $body, 'token-admin1');
    };
    $response = $admin('GET', 'vardir');
    same(200, $response->status, $response->body);
    $plan = $response->json();
    same('var', $plan['currentName'], 'the folder now');
    check(preg_match('/^var-[0-9a-f]{32}$/', $plan['targetName']) === 1, "a name that can be guessed: {$plan['targetName']}");

    foreach (array(
        'invalid_target' => array('targetName' => '../elsewhere', 'token' => $plan['token']),
        'stale_plan' => array('targetName' => 'var-' . str_repeat('0', 32), 'token' => $plan['token']),
    ) as $error => $body) {
        $response = $admin('POST', 'vardir/rotate', $body);
        same($error, $response->json()['error'] ?? '', $response->body);
    }
    check(is_dir("{$app->dir}/var"), 'the data folder is gone');
});
