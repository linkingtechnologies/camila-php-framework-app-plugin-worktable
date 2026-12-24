<?php
PHP_SAPI === 'cli' || exit;

// The single page applications, in a real browser: their logic is JavaScript, which the
// other tests do not run. Needs Node, "npm ci" in tests/browser, and Edge or Chrome.

const WT_BROWSER = WT_PLUGIN . '/tests/browser';

/* Runs a script of tests/browser against the test application: what it prints after "RESULT ". */
function wt_browser(TestApp $app, string $script, array $input): array
{
    $input += array('base' => $app->url(''), 'password' => TestApp::PASSWORD, 'user' => 'admin1');
    // the installer only sets up Bulma, the framework's test settings ask for Bootstrap
    $settings = "{$app->dir}/var/1270014001.inc.php";
    $original = file_get_contents($settings);
    file_put_contents($settings, str_replace("'bootstrap3'", "'bulma'", $original));

    $process = proc_open(
        array('node', WT_BROWSER . "/$script"),
        array(1 => array('pipe', 'w'), 2 => array('redirect', 1)),
        $pipes,
        WT_BROWSER,
        array('BROWSER_TEST' => json_encode($input)) + getenv()
    );
    $output = stream_get_contents($pipes[1]);
    $exit = proc_close($process);
    file_put_contents($settings, $original);
    check($exit === 0 && preg_match('/^RESULT (.*)$/m', $output, $match) === 1,
        "$script failed:\n" . substr($output, 0, 1500));
    return json_decode($match[1], true);
}

exec('node --version 2>&1', $wtNode, $wtNoNode);
if ($wtNoNode !== 0 || !is_dir(WT_BROWSER . '/node_modules/playwright-core')) {
    if (!getenv('CI')) {
        echo "Browser tests NOT run: they need Node and \"npm ci\" in tests/browser.\n";
        return;
    }
    test('browser: the tools for the tests are installed', function () {
        check(false, 'Node or tests/browser/node_modules is missing');
    });
    return;
}

test('browser: every page of the menu starts without errors', function (TestApp $app) {
    foreach (array('admin1', 'oper1') as $user) {
        $broken = array_filter(wt_browser($app, 'pages.js', array('user' => $user, 'dashboards' => wt_dashboards())));
        same(array(), $broken, "pages with errors for $user");
    }
});

test('browser: the explorer adds, changes, finds and deletes rows, with an attachment', function (TestApp $app) {
    wt_add_row($app, array('nominativo' => 'Beta Existing'));
    $image = "{$app->dir}/var/picture.png";
    file_put_contents($image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

    $r = wt_browser($app, 'explorer.js', array('image' => $image));
    same(array('auto', '—'), $r['newRowFixed'], 'the columns of a new row that cannot be written');
    same(array('Alfa New', 'Beta Existing'), $r['sorted'], 'the rows sorted by name');
    same(array('Alfa New'), $r['filtered'], 'the rows filtered by name');
    check(preg_match('/^rubrica-\d+\.png$/', $r['downloaded']) === 1, "the attachment was saved as '{$r['downloaded']}'");
    same(0, $r['attachmentsLeft'], 'attachments after the deletion');
    same(array(), $r['problems'], 'errors in the browser');

    same(array('Alfa New'), wt_column($app, 'nominativo'), 'the rows left');
    same(array('Changed here'), wt_column($app, 'titolo'), 'the field changed in the row');
});

test('browser: the sheets and the application are downloaded', function (TestApp $app) {
    wt_add_row($app, array('nominativo' => 'Exported'));
    $r = wt_browser($app, 'backup.js', array());
    check(preg_match('/\.xlsx? PK|\.xlsx? \.\./', $r['sheet']) === 1, "the sheet was saved as '{$r['sheet']}'");
    check(preg_match('/\.zip PK/', $r['application']) === 1, "the application was saved as '{$r['application']}'");
    check(preg_match('/\.(db|sqlite) SQ/', $r['database']) === 1, "the database was saved as '{$r['database']}'");
    same(array(), $r['problems'], 'errors in the browser');
}, array('db' => array('sqlite')));   // the button for the database is there only with SQLite

test('browser: the import wizard fills a sheet with an example workbook', function (TestApp $app) {
    $folder = "{$app->dir}/plugins/worktable/examples/it";
    is_dir($folder) || mkdir($folder, 0700, true);
    $script = "{$app->dir}/make-example.php";
    file_put_contents($script, <<<'CODE'
<?php
require __DIR__ . '/../../tests/lib/bootstrap.php';
$book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$book->getActiveSheet()->fromArray(array(array('NOMINATIVO', 'TITOLO'), array('From Example', 'Dr'), array('Second One', '')));
\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($book, 'Xlsx')->save($argv[1]);
CODE);
    list($code, $output) = $app->php($script, array("$folder/RUBRICA_example.xlsx"));
    same(0, $code, $output);

    $r = wt_browser($app, 'import.js', array());
    unlink("$folder/RUBRICA_example.xlsx");
    same(array(), $r['problems'], 'errors in the browser');
    // the sheet writes names in capitals
    same(array('FROM EXAMPLE', 'SECOND ONE'), wt_column($app, 'nominativo'), "the imported rows; the page said: {$r['text']}");
});

test('browser: the MCP checker connects to the endpoint of the application', function (TestApp $app) {
    $r = wt_browser($app, 'mcp.js', array('url' => $app->url('cf_api.php', 1) . '?mcp=1'));
    check(str_contains($r['text'], 'camila-mcp') && str_contains($r['text'], 'list_tables'),
        "the page shows no server and tools: {$r['text']}");
    same(array(), $r['problems'], 'errors in the browser');
});
