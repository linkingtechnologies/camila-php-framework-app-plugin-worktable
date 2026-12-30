<?php
PHP_SAPI === 'cli' || exit;

// The Python scripts of the Tools page, against real test applications. Needs Python with
// the requests and python-dotenv packages.

/* Runs a Python script, typing $input: what it prints. */
function wt_python(string $script, array $env, string $input = ''): string
{
    $process = proc_open(
        array(PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3', $script),
        array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('redirect', 1)),
        $pipes,
        sys_get_temp_dir(),   // no .env.sync of a developer there
        $env + array('PYTHONDONTWRITEBYTECODE' => '1', 'PYTHONIOENCODING' => 'utf-8') + getenv()
    );
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $exit = proc_close($process);
    check($exit === 0, basename($script) . " failed:\n" . substr($output, -1500));
    return $output;
}

/* What the API answers to the administrator. The login of the scripts replaces the API token
   of the user, so the one of the tests no longer works: sign in for a new one. */
function wt_get(TestApp $app, string $path): array
{
    $login = $app->visitor()->api('POST', 'login', array('username' => 'admin1', 'password' => TestApp::PASSWORD));
    same(200, $login->status, $login->body);
    $response = $app->visitor()->api('GET', $path, null, $login->json()['token']);
    same(200, $response->status, $response->body);
    return $response->json();
}

function wt_copied(TestApp $app, string $field): array
{
    return array_column(wt_get($app, 'records/rubrica?order=id')['records'], $field);
}

/* A second application, the destination of a copy. */
function wt_destination(callable $body): void
{
    global $root, $plugins, $database, $dsn;
    $destination = new TestApp($root, 4, $plugins, $database, $dsn);
    try {
        $destination->reset();
        $body($destination);
        same(array(), $destination->phpErrors(), 'PHP errors in the destination application');
    } finally {
        $destination->destroy(false);
    }
}

/* Runs worktable_sync.py from one application to the other. */
function wt_sync(TestApp $from, TestApp $to, string $input): string
{
    return wt_python(WT_PLUGIN . '/tools/worktable_sync.py', array(
        'WORKTABLE_BASE_URL' => $from->url('cf_api.php'),
        'WORKTABLE_USERNAME' => 'admin1',
        'WORKTABLE_PASSWORD' => TestApp::PASSWORD,
        'WORKTABLE_DEST_URL' => $to->url('cf_api.php'),
        'WORKTABLE_DEST_USERNAME' => 'admin1',
        'WORKTABLE_DEST_PASSWORD' => TestApp::PASSWORD,
    ), $input);
}

exec((PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3') . ' -c "import requests, dotenv" 2>&1', $wtPython, $wtNoPython);
if ($wtNoPython !== 0) {
    if (!getenv('CI')) {
        echo "Tests of the Python tools NOT run: they need Python with requests and python-dotenv.\n";
        return;
    }
    test('tools: Python and its packages are installed', function () {
        check(false, 'Python, requests or python-dotenv is missing');
    });
    return;
}

test('tools: the Python client signs in, writes, reads and deletes rows', function (TestApp $app) {
    $output = wt_python(WT_PLUGIN . '/tests/python/client.py', array(
        'CLIENT_TEST' => json_encode(array('base' => $app->url('cf_api.php'), 'password' => TestApp::PASSWORD)),
    ));
    check(preg_match('/^RESULT (.*)$/m', $output, $match) === 1, "no result:\n$output");
    same(array('read' => 'From Client', 'updated' => array('Dr'), 'distinct' => true,
        'tables' => true, 'describe' => true, 'left' => 0), json_decode($match[1], true), 'what the client saw');
});

test('tools: the sync script copies a sheet to another application, and again', function (TestApp $app) {
    wt_add_row($app, array('nominativo' => 'Alfa', 'titolo' => 'Dr'));
    wt_add_row($app, array('nominativo' => 'Beta'));

    $ids = wt_column($app, 'id');
    $titles = wt_column($app, 'titolo');

    wt_destination(function (TestApp $destination) use ($app, $ids, $titles) {
        // 1: one table; 1: the only one
        $output = wt_sync($app, $destination, "1\n1\n");
        check(str_contains($output, 'inserted=2, updated=0, errors=0'), $output);
        same($ids, wt_copied($destination, 'id'), 'the ids of the copied rows');
        same(array('Alfa', 'Beta'), wt_copied($destination, 'nominativo'), 'the copied rows');

        $output = wt_sync($app, $destination, "1\n1\n");
        check(str_contains($output, 'inserted=0, updated=2, errors=0'), $output);
        same($titles, wt_copied($destination, 'titolo'), 'the rows after the second copy');

        // the destination goes on being used: a new row must not take a copied id
        $login = $destination->visitor()->api('POST', 'login', array('username' => 'admin1', 'password' => TestApp::PASSWORD));
        $added = $destination->visitor()->api('POST', 'records/rubrica', array('nominativo' => 'Gamma'), $login->json()['token']);
        same(200, $added->status, $added->body);
        same(3, count(wt_copied($destination, 'id')), 'the rows after adding one');
    });
});

test('tools: the sync script copies the parameters and goes on after a refused one', function (TestApp $app) {
    $put = function (TestApp $to, string $name, string $value) {
        $response = $to->visitor()->api('PUT', "params/$name", array('value' => $value), 'token-admin1');
        same(200, $response->status, $response->body);
    };
    $put($app, 'zzshort', 'too long for the destination');
    $put($app, 'zztitle', 'from the source');
    $put($app, 'zzempty', '');

    wt_destination(function (TestApp $destination) use ($app, $put) {
        // here one of them takes five characters at most
        $folder = "{$destination->dir}/plugins/zzparams/conf";
        mkdir($folder, 0700, true);
        file_put_contents("$folder/params.xml", '<params><param name="zzshort" maxlength="5"/></params>');
        $put($destination, 'zzempty', 'kept');

        // 3: the parameters; an empty line: the default language
        $output = wt_sync($app, $destination, "3\n\n");
        check(str_contains($output, '! zzshort: 400'), $output);
        check(str_contains($output, 'failed=1'), $output);
        same('from the source', wt_get($destination, 'params/zztitle')['value'], 'the parameter after the refused one');
        same('kept', wt_get($destination, 'params/zzempty')['value'], 'an empty value does not replace one');
    });
});
