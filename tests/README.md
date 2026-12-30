# Tests

The tests of this plugin. The runner is the framework's
([tests of the framework](https://github.com/linkingtechnologies/camila-php-framework/blob/master/tests/README.md)):
from the framework folder, with the plugin next to it,

```
php tests/run.php --plugin=../camila-php-framework-app-plugin-worktable
```

It creates a throw-away application with this plugin installed and one sheet, `rubrica`: installations
and their data are never touched. It needs PHP 8.3 or 8.4 with curl, sqlite3, pdo_sqlite and zip.

## Browser tests

`cases/browser.php` drives a real browser with [playwright-core](https://playwright.dev/): Edge on
Windows, Chrome elsewhere (`BROWSER_CHANNEL` chooses another one). No browser is downloaded. They need
Node and, once:

```
npm ci --prefix tests/browser
```

Without Node or the package they are not run, and the runner says so; in CI (`CI` set) that is a
failure. The browser reaches the test server only.

`.github/workflows/tests.yml` runs them at every push and pull request, every night and by hand.

| File | What must stay true |
|---|---|
| `cases/api.php` | every endpoint of `api/handlers.inc.php` refuses an anonymous visitor, and an operator unless the test lists it as open to all; what an administrator reads; the backups hold the data; the MCP proxy reaches this application and refuses other local addresses; the data folder is renamed only as planned |
| `cases/pages.php` | every page of the menu opens without PHP errors, only after signing in; the manual opens in both languages |
| `cases/browser.php`, `browser/pages.js` | every page of the menu starts, for an administrator and for an operator, with no script error or unexpected failed request |
| `cases/browser.php`, `browser/explorer.js` | in the explorer a row is added, changed and deleted, rows are sorted and filtered, an attachment is uploaded, downloaded and deleted |
| `cases/browser.php`, `browser/backup.js` | a sheet, the application and the database are downloaded |
| `cases/browser.php`, `browser/import.js` | the import wizard fills a sheet with an example workbook |
| `cases/browser.php`, `browser/mcp.js` | the MCP checker lists the tools of the application's own endpoint |

`cases/00_helpers.php` holds what they share, `browser/lib.js` what the browser scripts share. A new
endpoint open to every user goes in the list of `cases/api.php`. A fixed bug deserves a test that
fails without the fix.

## Python scripts

`cases/tools.php` runs `tools/worktable_client.py` and `tools/worktable_sync.py` against real test
applications (the copy needs a second one). They need Python with `requests` and `python-dotenv`;
without them they are not run, and in CI that is a failure.

## Not covered

The rename of the data folder itself and `tools/rotate_vardir.php`; `tools/worktable_sync.py` with UUIDs; the
calls of the single MCP tools and the OAuth sign-in; the camera and the crop of a picture; the English
interface; MySQL and GrugletDB.
