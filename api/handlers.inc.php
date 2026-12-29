<?php
/**
 * worktable — Plugin API handlers
 * Base path: /app/<app-name>/cf_api.php/worktable
 *
 * ENDPOINTS
 * ─────────────────────────────────────────────────────────────────────────────
 *
 * GET /status                                                        [PRIVATE]
 *   Simple liveness check. Returns: {status: "ok"}
 *
 * POST /mcp-proxy                                              [PRIVATE/ADMIN]
 *   Forwards a single JSON-RPC 2.0 message to an MCP Streamable HTTP endpoint,
 *   avoiding browser CORS restrictions. Used by the MCP Checker SPA.
 *   Body: { url, authHeader?, sessionId?, payload }
 *   Returns: { httpStatus, sessionId, body, raw }
 *   Destinations are restricted (SSRF guard, see wt_mcp_proxy_target()): public
 *   addresses; loopback/private ones only for a Camila MCP URL or a host listed
 *   in CAMILA_MCP_PROXY_ALLOWED_HOSTS; link-local and reserved ones never.
 *
 * GET /vardir                                                  [PRIVATE/ADMIN]
 *   Reports the state of CAMILA_VAR_ROOTDIR and the preflight checks for
 *   rotating it. Returns: { current, rotated, target, token, checks, warnings,
 *   dbDriver, probeFile, ... }. probeFile is a static file inside the data
 *   directory for the browser to probe; the database is only a good probe on a
 *   bundled SQLite install, so it is not assumed.
 *
 * POST /vardir/rotate                                           [PRIVATE/ADMIN]
 *   Renames CAMILA_VAR_ROOTDIR to "<base>-<guid>" and leaves a one-line stub at
 *   the old path so nothing else needs patching. Body: { targetName, token }
 *   Returns: { ok, from, to, stub } | 4xx/5xx with { error, hint }
 *   When the data directory holds an open file (the SQLite database on a running
 *   instance) the rename cannot succeed from inside a request, because that very
 *   request is holding the file. Two ways out, both offered by the failure:
 *     - body { defer: true } spawns tools/rotate_vardir.php detached with --wait,
 *       so it retries until this request ends and releases the database. No restart.
 *     - cliScript is that script's path, to run by hand with the server stopped.
 *
 * GET /tools                                                         [PRIVATE]
 *   Lists the downloadable helper scripts in the plugin's tools/ directory.
 *   Returns: { files: [{ name, size, lang }] }
 *
 * ─────────────────────────────────────────────────────────────────────────────
 */

/**
 * Files listed by GET /tools.
 *
 * Only *.py and *.example are listed: those ship with the plugin and are public
 * (the SPA links them directly as static assets under plugins/worktable/tools/).
 * A real .env, which an operator creates locally from a .example template and
 * which holds plaintext credentials, matches neither pattern and is therefore
 * never advertised here.
 */
if (!function_exists('wt_tools_files')) {
    function wt_tools_files(): array {
        $real = realpath(__DIR__ . '/../tools');
        if ($real === false) return [];

        // scandir(), not glob(): the .env.*.example files are dotfiles and glob()
        // skips names starting with a dot.
        $out = [];
        foreach (scandir($real) ?: [] as $name) {
            if ($name === '.' || $name === '..') continue;
            if (!str_ends_with($name, '.py') && !str_ends_with($name, '.example')) continue;
            $path = $real . DIRECTORY_SEPARATOR . $name;
            if (!is_file($path)) continue;
            $out[$name] = $path;
        }
        ksort($out);
        return $out;
    }
}

/**
 * True when the caller is an administrator.
 *
 * Mirrors camila/auth.class.inc.php: $_CAMILA['adm_user_group'] is set by the API
 * auth middleware and equals CAMILA_ADM_USER_GROUP both for users in the admin
 * group and for users with an empty group (the framework's "no restriction"
 * convention).
 */
if (!function_exists('wt_is_admin')) {
    function wt_is_admin(): bool {
        global $_CAMILA;
        return isset($_CAMILA['adm_user_group'])
            && defined('CAMILA_ADM_USER_GROUP')
            && $_CAMILA['adm_user_group'] === CAMILA_ADM_USER_GROUP;
    }
}

/**
 * Classifies an IP address for the MCP proxy: 'public', 'loopback', 'private'
 * or 'blocked' (link-local, which includes cloud metadata at 169.254.169.254,
 * and every other reserved or unspecified range).
 */
if (!function_exists('wt_ip_class')) {
    function wt_ip_class(string $ip): string {
        // An IPv4-mapped IPv6 address reaches the IPv4 it carries.
        if (preg_match('/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/i', $ip, $m)) $ip = $m[1];
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return 'blocked';
        $v4 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        $bin = inet_pton($ip);
        if ($v4) {
            $n = unpack('N', $bin)[1];
            if (($n & 0xFF000000) === 0x7F000000) return 'loopback';   // 127/8
            if (($n & 0xFFFF0000) === 0xA9FE0000) return 'blocked';    // 169.254/16
            if (($n & 0xFFC00000) === 0x64400000) return 'private';    // 100.64/10 (CGNAT)
        } else {
            if ($ip === '::1' || $bin === inet_pton('::1')) return 'loopback';
            if ((ord($bin[0]) === 0xFE) && ((ord($bin[1]) & 0xC0) === 0x80)) return 'blocked'; // fe80::/10
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE)) return 'blocked';
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) return 'private';
        return 'public';
    }
}

/**
 * Checks a target URL for the MCP proxy and resolves it.
 *
 * Returns ['host', 'port', 'ip', 'literal'] or ['error' => code, 'message' => text].
 * Every address the name resolves to is checked, and the caller pins the
 * connection to the checked address (CURLOPT_RESOLVE), so a DNS answer that
 * changes between check and connect cannot redirect the request.
 *
 * Loopback and private addresses are allowed only for a Camila MCP URL
 * (path ending in /cf_api.php or /cf_api.php/mcp, query empty or "mcp=1"),
 * which is what the checker is for on a field laptop, or for a host listed in
 * CAMILA_MCP_PROXY_ALLOWED_HOSTS (comma separated). Link-local and reserved
 * addresses are never allowed.
 */
if (!function_exists('wt_mcp_proxy_target')) {
    function wt_mcp_proxy_target(string $url): array {
        $bad = ['error' => 'invalid_url', 'message' => 'The URL must be http:// or https:// with a host name or an IP address.'];
        $p = parse_url($url);
        if (!is_array($p) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)
            || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['fragment'])) {
            return $bad;
        }
        $scheme = strtolower($p['scheme']);
        $host   = strtolower(trim($p['host'], '[]'));
        $port   = isset($p['port']) ? (int) $p['port'] : ($scheme === 'https' ? 443 : 80);
        $literal = filter_var($host, FILTER_VALIDATE_IP) !== false;
        // A name whose last label is numeric is not a host name but an IP in a
        // form curl may still accept (2130706433, 0x7f.1, 127.1): refuse it.
        if (!$literal && (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host)
            || preg_match('/(^|\.)(0x[0-9a-f]*|[0-9]+)$/', $host))) {
            return $bad;
        }

        if ($literal) {
            $ips = [$host];
        } else {
            $ips = gethostbynamel($host) ?: [];
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
                if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
            }
            $ips = array_values(array_unique($ips));
            if (!$ips) {
                return ['error' => 'dns_failed', 'message' => 'Cannot resolve ' . $host . '.'];
            }
        }

        $classes = array_map('wt_ip_class', $ips);
        if (in_array('blocked', $classes, true)) {
            return ['error' => 'destination_not_allowed',
                    'message' => $host . ' resolves to a link-local or reserved address: not reachable through the proxy.'];
        }
        if (array_diff($classes, ['public'])) {
            $listed = false;
            if (defined('CAMILA_MCP_PROXY_ALLOWED_HOSTS')) {
                foreach (explode(',', (string) CAMILA_MCP_PROXY_ALLOWED_HOSTS) as $h) {
                    if (strtolower(trim($h)) === $host) $listed = true;
                }
            }
            $camilaMcp = preg_match('#/cf_api\.php(/mcp)?$#', $p['path'] ?? '')
                && (!isset($p['query']) || $p['query'] === 'mcp=1');
            if (!$listed && !$camilaMcp) {
                return ['error' => 'destination_not_allowed',
                        'message' => $host . ' is a local or private address. Only a Camila MCP endpoint (…/cf_api.php?mcp=1 or …/cf_api.php/mcp) '
                                   . 'or a host listed in CAMILA_MCP_PROXY_ALLOWED_HOSTS can be reached there.'];
            }
        }
        return ['host' => $host, 'port' => $port, 'ip' => $ips[0], 'literal' => $literal];
    }
}

/**
 * Everything the vardir endpoints need to know about the current layout.
 *
 * "Rotating" means renaming CAMILA_VAR_ROOTDIR to "<base>-<32 hex>", where <base>
 * is the directory name with any previous "-<32 hex>" suffix stripped — so the
 * operation is repeatable and each run produces a fresh, unguessable name.
 */
if (!function_exists('wt_vardir_state')) {
    function wt_vardir_state(): array {
        $current  = CAMILA_VAR_ROOTDIR;                 // absolute, self-derived
        $parent   = dirname($current);
        $currName = basename($current);

        // strip a previous rotation suffix to get the stable base name
        $base     = preg_replace('/-[0-9a-f]{32}$/i', '', $currName);
        $rotated  = ($base !== $currName);

        $stubDir  = $parent . DIRECTORY_SEPARATOR . $base;
        $stubFile = $stubDir . DIRECTORY_SEPARATOR . 'config.php';

        return [
            'currentPath' => $current,
            'currentName' => $currName,
            'parent'      => $parent,
            'base'        => $base,
            'rotated'     => $rotated,
            'stubDir'     => $stubDir,
            'stubFile'    => $stubFile,
        ];
    }
}

/**
 * Non-destructive preflight. Nothing here writes anything.
 */
if (!function_exists('wt_vardir_preflight')) {
    function wt_vardir_preflight(array $st, string $targetName): array {
        $target = $st['parent'] . DIRECTORY_SEPARATOR . $targetName;

        $checks = [
            'parentWritable' => is_writable($st['parent']),
            'currentExists'  => is_dir($st['currentPath']),
            'targetFree'     => !file_exists($target),
            'stubWritable'   => is_dir($st['stubDir'])
                                    ? is_writable($st['stubDir'])
                                    : is_writable($st['parent']),
        ];

        $warnings = [];

        // SQLite living inside the directory we are about to rename: on Windows an
        // open handle without FILE_SHARE_DELETE makes rename() fail outright.
        $dsn = defined('CAMILA_DB_DSN') ? CAMILA_DB_DSN : '';
        $sqliteInside = false;
        if (stripos($dsn, 'sqlite') === 0 || stripos($dsn, 'sqlite3://') === 0) {
            $decoded = urldecode($dsn);
            $needle  = str_replace('\\', '/', $st['currentPath']);
            $sqliteInside = stripos(str_replace('\\', '/', $decoded), $needle) !== false;
        }
        if ($sqliteInside) {
            $warnings[] = 'sqlite_inside';
        }
        if (stripos(PHP_OS_FAMILY, 'Windows') !== false && $sqliteInside) {
            $warnings[] = 'windows_open_handle';
        }

        return ['target' => $target, 'checks' => $checks, 'warnings' => $warnings];
    }
}

/**
 * Path of the PHP **CLI** binary, or '' if it cannot be found.
 *
 * PHP_BINARY is whatever SAPI is serving this request. Under FastCGI — which is how
 * nginx runs this app, four php-cgi.exe workers behind an upstream — that is
 * php-cgi.exe, not php.exe. Spawning it would run the background job under the cgi
 * SAPI, where rotate_vardir.php's own "CLI only" guard refuses to do anything and
 * exits without even writing its log. That is exactly how a deferred rotation used to
 * fail silently and time out. The CLI binary normally sits next to it.
 */
if (!function_exists('wt_cli_php')) {
    function wt_cli_php(?string $current = null): string {
        $current = $current ?? PHP_BINARY;
        if ($current === '') return '';

        $windows = stripos(PHP_OS_FAMILY, 'Windows') !== false;
        $exe     = $windows ? 'php.exe' : 'php';

        // Already the CLI binary?
        if (basename($current) === $exe && PHP_SAPI === 'cli') {
            return $current;
        }

        // Next to the serving binary: true for the Windows bundles, where php.exe
        // and php-cgi.exe sit in the same directory.
        $candidate = dirname($current) . DIRECTORY_SEPARATOR . $exe;
        if (is_file($candidate) && is_executable($candidate)) return $candidate;

        // On a distro php-fpm lives in /usr/sbin while the CLI is in /usr/bin, so
        // "next to it" finds nothing. Walk PATH rather than returning a bare name:
        // a name we have not resolved would be spawned and fail silently, which is
        // indistinguishable from a job still running. Returning '' lets the caller
        // answer no_cli_binary instead.
        foreach (explode(PATH_SEPARATOR, (string)getenv('PATH')) as $dir) {
            if ($dir === '') continue;
            $c = rtrim($dir, "/\\") . DIRECTORY_SEPARATOR . $exe;
            if (is_file($c) && is_executable($c)) return $c;
        }

        return '';
    }
}

/**
 * Database driver name only — never the DSN, which carries credentials.
 *
 * The framework can be pointed at MySQL or PostgreSQL as well as the bundled
 * SQLite, and that changes what is worth checking: with an external database
 * there is no camila.db inside the data directory at all.
 */
if (!function_exists('wt_db_driver')) {
    function wt_db_driver(): string {
        $dsn = defined('CAMILA_DB_DSN') ? CAMILA_DB_DSN : '';
        if (!preg_match('~^([a-z0-9]+)://~i', $dsn, $m)) return 'unknown';
        $scheme = strtolower($m[1]);
        if (str_starts_with($scheme, 'sqlite'))   return 'sqlite';
        if (str_starts_with($scheme, 'mysql'))    return 'mysql';
        if (str_starts_with($scheme, 'postgres')) return 'postgres';
        return $scheme;
    }
}

/**
 * A file inside the data directory that the web server would serve verbatim, as
 * a relative URL path — what the browser-side probe should ask for.
 *
 * It must be a real, static file: a .php would be executed (200 with no body,
 * which proves nothing) and a dotfile may be denied by a rule that still leaves
 * everything else readable. camila.db is the obvious candidate on a bundled
 * SQLite install and simply does not exist on MySQL or PostgreSQL, which is why
 * this looks for any static file rather than assuming one.
 *
 * Returns '' when there is nothing suitable, so the UI can say "cannot tell"
 * instead of reporting a reassuring result it has not earned.
 */
if (!function_exists('wt_vardir_probe_file')) {
    function wt_vardir_probe_file(string $root): string {
        // Cheap, always-present candidates first.
        foreach (['plugins/index.txt', 'db/camila.db'] as $rel) {
            if (is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                return $rel;
            }
        }

        // Otherwise the first static file, breadth-first and depth-limited so a
        // large files/ tree cannot turn this into a full filesystem walk.
        $queue = [['', 0]];
        while ($queue) {
            [$sub, $depth] = array_shift($queue);
            if ($depth > 2) continue;
            $dir = $sub === '' ? $root : $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
            foreach (scandir($dir) ?: [] as $name) {
                if ($name === '.' || $name === '..' || $name[0] === '.') continue;
                $rel  = $sub === '' ? $name : $sub . '/' . $name;
                $path = $dir . DIRECTORY_SEPARATOR . $name;
                if (is_dir($path)) { $queue[] = [$rel, $depth + 1]; continue; }
                if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'php') continue;
                return $rel;
            }
        }
        return '';
    }
}

if (!function_exists('wt_vardir_logfile')) {
    function wt_vardir_logfile(): string {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wt_rotate_vardir.json';
    }
}

/**
 * The example spreadsheets shipped by the installed plugins, by data sheet:
 * plugins/<plugin>/examples/<lang>/<SHEET NAME>_<description>.xlsx
 * Each plugin uses the folder of the page language, or else "en", or else "it".
 * With two files for one sheet, the first plugin and file name win.
 */
if (!function_exists('wt_import_examples')) {
    function wt_import_examples(): array {
        global $_CAMILA;
        $lang = $_CAMILA['lang'] ?? (defined('CAMILA_LANG') ? CAMILA_LANG : 'en');
        if (!preg_match('/^[a-z]{2}$/', (string) $lang)) {
            $lang = 'en';
        }
        $byTable = [];
        $root = CAMILA_APP_PATH . '/plugins';
        foreach (is_dir($root) ? scandir($root) : [] as $plugin) {
            if ($plugin[0] === '.') continue;
            foreach (array_unique([$lang, 'en', 'it']) as $folder) {
                $dir = "$root/$plugin/examples/$folder";
                if (!is_dir($dir)) continue;
                foreach (scandir($dir) as $file) {
                    $pos = strpos($file, '_');
                    if (!$pos || !preg_match('/\.xlsx?$/i', $file)) continue;
                    $byTable += [substr($file, 0, $pos) => [
                        'filename' => $file,
                        'filepath' => "/plugins/$plugin/examples/$folder/$file",
                        'plugin'   => $plugin,
                    ]];
                }
                break;
            }
        }
        return $byTable;
    }
}

/**
 * Sends a file built for this request, deletes it and ends the request.
 * The shutdown function removes it also when the download is interrupted.
 */
if (!function_exists('wt_send_temp_file')) {
    function wt_send_temp_file(string $path, string $name, string $type): void {
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        readfile($path);
        exit;
    }

    /** A file in the system temporary folder, outside the web root, removed when the request ends. */
    function wt_temp_file(): string {
        $path = tempnam(sys_get_temp_dir(), 'wtbk');
        register_shutdown_function(function () use ($path) {
            if (is_file($path)) {
                @unlink($path);
            }
        });
        return $path;
    }

    function wt_backup_name(string $extension): string {
        $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', rtrim(CAMILA_APPLICATION_PREFIX, '_'));
        return 'backup_' . $prefix . '_' . date('Ymd_His') . '.' . $extension;
    }

    /** One CSV per table of the application (users included) and the templates folder. */
    function wt_backup_application(string $zipPath): void {
        global $_CAMILA;
        $db = $_CAMILA['db'];
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The archive cannot be created');
        }
        $mode = $db->SetFetchMode(ADODB_FETCH_NUM);
        foreach ($db->MetaTables('TABLES') as $table) {
            if (!str_starts_with($table, CAMILA_APPLICATION_PREFIX)) continue;
            $rs = $db->Execute('SELECT * FROM ' . $table);
            if ($rs === false) {
                throw new RuntimeException("Table $table cannot be read");
            }
            $csv = fopen('php://temp', 'w+');
            $header = [];
            for ($i = 0; $i < $rs->FieldCount(); $i++) {
                $header[] = $rs->FetchField($i)->name;
            }
            fputcsv($csv, $header, ',', '"', '\\');
            while (!$rs->EOF) {
                fputcsv($csv, $rs->fields, ',', '"', '\\');
                $rs->MoveNext();
            }
            rewind($csv);
            $zip->addFromString($table . '.csv', stream_get_contents($csv));
            fclose($csv);
        }
        $db->SetFetchMode($mode);

        $templates = defined('CAMILA_TMPL_DIR') ? realpath(CAMILA_TMPL_DIR) : false;
        if ($templates !== false && is_dir($templates)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($templates, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($templates) + 1));
                    $zip->addFile($file->getPathname(), 'templates/' . $relative);
                }
            }
        }
        if (!$zip->close()) {
            throw new RuntimeException('The archive cannot be written');
        }
    }

    function wt_is_sqlite(): bool {
        global $_CAMILA;
        return in_array($_CAMILA['db']->databaseType, ['sqlite3', 'sqlite'], true);
    }
}

if (!function_exists('wt_server_ips')) {
    /** IPv4 addresses another device on the network can use to reach this computer. */
    function wt_server_ips(): array {
        $ips = gethostbynamel((string) gethostname()) ?: [];
        $ips[] = (string) ($_SERVER['SERVER_ADDR'] ?? '');
        // loopback and self-assigned addresses are of no use to another device
        return array_values(array_unique(array_filter($ips, function ($ip) {
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && !str_starts_with($ip, '127.') && !str_starts_with($ip, '169.254.') && $ip !== '0.0.0.0';
        })));
    }

    /** Memory in bytes and processor load; null where the system does not tell. */
    function wt_server_load(): array {
        $out = ['ramTotal' => null, 'ramAvailable' => null, 'cpuPercent' => null, 'loadAverage' => null];
        if (PHP_OS_FAMILY === 'Windows') {
            if (!function_exists('shell_exec')) {
                return $out;
            }
            // wmic is gone from current Windows: CIM through PowerShell
            $script = <<<'PS'
$o = Get-CimInstance Win32_OperatingSystem; $c = (Get-CimInstance Win32_Processor | Measure-Object LoadPercentage -Average).Average; '{0} {1} {2}' -f $o.TotalVisibleMemorySize, $o.FreePhysicalMemory, [int]$c
PS;
            $reply = shell_exec('powershell -NoProfile -NonInteractive -Command "' . trim($script) . '"');
            if (preg_match('/^(\d+) (\d+) (\d+)/', trim((string) $reply), $m)) {
                $out['ramTotal']     = (int) $m[1] * 1024;
                $out['ramAvailable'] = (int) $m[2] * 1024;
                $out['cpuPercent']   = (int) $m[3];
            }
            return $out;
        }
        if (@is_readable('/proc/meminfo')) {
            $meminfo = (string) file_get_contents('/proc/meminfo');
            foreach (['ramTotal' => 'MemTotal', 'ramAvailable' => 'MemAvailable'] as $key => $label) {
                if (preg_match('/^' . $label . ':\s+(\d+)/m', $meminfo, $m)) {
                    $out[$key] = (int) $m[1] * 1024;
                }
            }
        }
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        if ($load !== false) {
            $out['loadAverage'] = $load;
        }
        return $out;
    }

    /** Size of the application's database in bytes, or null. */
    function wt_database_size(): ?int {
        global $_CAMILA;
        $db = $_CAMILA['db'];
        if (wt_is_sqlite()) {
            $size = (int) $db->GetOne('PRAGMA page_count') * (int) $db->GetOne('PRAGMA page_size');
        } elseif (str_contains((string) $db->databaseType, 'mysql')) {
            $size = (int) $db->GetOne('SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()');
        } else {
            return null;
        }
        return $size > 0 ? $size : null;
    }

    function wt_server_system(): array {
        $dir = defined('CAMILA_APP_PATH') ? CAMILA_APP_PATH : __DIR__;
        $free  = @disk_free_space($dir);
        $total = @disk_total_space($dir);
        $container = PHP_OS_FAMILY === 'Linux'
            && (@file_exists('/.dockerenv') || @file_exists('/run/.containerenv')
                || (@is_readable('/proc/1/cgroup')
                    && preg_match('/docker|kubepods|containerd/i', (string) file_get_contents('/proc/1/cgroup'))));
        return [
            'php'          => PHP_VERSION,
            'memoryLimit'  => (string) ini_get('memory_limit'),
            'diskFree'     => $free === false ? null : $free,
            'diskTotal'    => $total === false ? null : $total,
            'databaseSize' => wt_database_size(),
            'container'    => (bool) $container,
        ] + wt_server_load();
    }
}

return [

    // GET /worktable/status
    'GET /status' => function ($params, $body, $segments) {
        return ['status' => 'ok'];
    },

    // POST /worktable/mcp-proxy
    'POST /mcp-proxy' => function ($params, $body, $segments) {
        // The proxy makes the server send requests: a developer tool, and an
        // SSRF primitive in the wrong hands. Administrators only.
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'The MCP proxy is for administrators only.'];
        }

        $input      = is_array($body) ? $body : [];
        $targetUrl  = is_string($input['url'] ?? null) ? trim($input['url']) : '';
        $authHeader = is_string($input['authHeader'] ?? null) ? trim($input['authHeader']) : '';
        $sessionId  = is_string($input['sessionId'] ?? null) ? trim($input['sessionId']) : '';
        $payload    = $input['payload'] ?? null;

        if ($targetUrl === '' || !preg_match('#^https?://#i', $targetUrl)) {
            return ['__status' => 400, 'error' => 'invalid_url'];
        }
        if ($payload === null) {
            return ['__status' => 400, 'error' => 'missing_payload'];
        }
        // A line break in a header value would add headers of the caller's choice.
        if (preg_match('/[\r\n\0]/', $authHeader . $sessionId)) {
            return ['__status' => 400, 'error' => 'invalid_header', 'message' => 'Header values cannot contain line breaks.'];
        }

        $target = wt_mcp_proxy_target($targetUrl);
        if (isset($target['error'])) {
            return ['__status' => 400, 'error' => $target['error'], 'message' => $target['message']];
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json, text/event-stream',
        ];
        if ($authHeader !== '') $headers[] = 'Authorization: ' . $authHeader;
        if ($sessionId  !== '') $headers[] = 'Mcp-Session-Id: ' . $sessionId;

        $maxBody    = 2 * 1024 * 1024;
        $rawHeaders = '';
        $rawBody    = '';
        $tooBig     = false;

        $ch = curl_init($targetUrl);
        $opts = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            // No proxy from the environment: it would resolve the name itself
            // and bypass the address check below.
            CURLOPT_PROXY          => '',
            // Keep only the last header block (a 100 Continue comes first).
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$rawHeaders) {
                if (stripos($line, 'HTTP/') === 0) $rawHeaders = '';
                $rawHeaders .= $line;
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$rawBody, &$tooBig, $maxBody) {
                if (strlen($rawBody) + strlen($chunk) > $maxBody) {
                    $tooBig = true;
                    return 0;
                }
                $rawBody .= $chunk;
                return strlen($chunk);
            },
        ];
        // Connect to the address that was checked, not to a fresh DNS answer.
        if (!$target['literal']) {
            $pin = strpos($target['ip'], ':') !== false ? '[' . $target['ip'] . ']' : $target['ip'];
            $opts[CURLOPT_RESOLVE] = [$target['host'] . ':' . $target['port'] . ':' . $pin];
        }
        curl_setopt_array($ch, $opts);
        $ok = curl_exec($ch);

        if ($tooBig) {
            curl_close($ch);
            return ['__status' => 502, 'error' => 'response_too_large', 'message' => 'The response exceeds 2 MB.'];
        }
        if ($ok === false) {
            $curlError = curl_error($ch);
            curl_close($ch);
            return ['__status' => 502, 'error' => 'proxy_request_failed', 'message' => $curlError];
        }

        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $respSessionId = '';
        if (preg_match('/^Mcp-Session-Id:\s*(.+)$/mi', $rawHeaders, $m)) {
            $respSessionId = trim($m[1]);
        }

        $bodyJson = null;
        $trimmedBody = trim($rawBody);
        if ($trimmedBody !== '') {
            if (stripos($rawHeaders, 'text/event-stream') !== false) {
                foreach (explode("\n", $rawBody) as $line) {
                    $line = trim($line);
                    if (stripos($line, 'data:') === 0) {
                        $decoded = json_decode(trim(substr($line, 5)), true);
                        if ($decoded !== null) $bodyJson = $decoded;
                    }
                }
            } else {
                $bodyJson = json_decode($rawBody, true);
            }
        }

        return [
            'httpStatus' => $httpStatus,
            'sessionId'  => $respSessionId,
            'body'       => $bodyJson,
            'raw'        => $bodyJson === null ? $rawBody : null,
        ];
    },

    // GET /worktable/vardir
    'GET /vardir' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required'];
        }

        $st = wt_vardir_state();

        // The proposed name is recomputed on every call; the token binds a later
        // POST to exactly this plan, so a stale tab cannot rotate twice.
        $targetName = $st['base'] . '-' . bin2hex(random_bytes(16));
        $pre        = wt_vardir_preflight($st, $targetName);

        return [
            'currentName' => $st['currentName'],
            'base'        => $st['base'],
            'rotated'     => $st['rotated'],
            'targetName'  => $targetName,
            'stubFile'    => $st['stubFile'],
            'stubPresent' => is_file($st['stubFile']),
            'dbInside'    => in_array('sqlite_inside', $pre['warnings'], true),
            'dbDriver'    => wt_db_driver(),
            // The page offers the nginx deny rule only when nginx is what runs PHP.
            'isNginx'     => stripos($_SERVER['SERVER_SOFTWARE'] ?? '', 'nginx') !== false,
            // Relative path the browser should probe to see whether the data
            // directory is served over HTTP; '' when nothing suitable exists.
            'probeFile'   => wt_vardir_probe_file($st['currentPath']),
            'checks'      => $pre['checks'],
            'warnings'    => $pre['warnings'],
            'canRotate'   => !in_array(false, $pre['checks'], true),
            'token'       => hash('sha256', $st['currentName'] . '|' . $targetName),
            // Offered as the way out when the rename cannot work from inside a
            // request: the tab cannot tell the operator to stop the web server and
            // then press a button on a page that server has to serve.
            'cliScript'   => realpath(__DIR__ . '/../tools/rotate_vardir.php') ?: '',
            'cliPhp'      => wt_cli_php(),
            // The bundle's start/stop scripts are Windows-only; the UI appends
            // their names as a hint and must not invent them elsewhere.
            'isWindows'   => stripos(PHP_OS_FAMILY, 'Windows') !== false,
            // Outcome of the most recent deferred run, so a reload after one shows
            // what happened instead of leaving the operator guessing.
            'lastRun'     => (function () {
                $f = wt_vardir_logfile();
                if (!is_file($f)) return null;
                $j = json_decode((string)file_get_contents($f), true);
                return is_array($j) ? $j : null;
            })(),
        ];
    },

    // POST /worktable/vardir/rotate
    'POST /vardir/rotate' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required'];
        }

        $input      = is_array($body) ? $body : [];
        $targetName = is_string($input['targetName'] ?? null) ? trim($input['targetName']) : '';
        $token      = is_string($input['token'] ?? null) ? trim($input['token']) : '';

        $st = wt_vardir_state();

        // The target must be exactly "<base>-<32 hex>" — never a caller-chosen path.
        if (!preg_match('/^' . preg_quote($st['base'], '/') . '-[0-9a-f]{32}$/', $targetName)) {
            return ['__status' => 400, 'error' => 'invalid_target'];
        }
        if (!hash_equals(hash('sha256', $st['currentName'] . '|' . $targetName), $token)) {
            return ['__status' => 409, 'error' => 'stale_plan'];
        }

        $pre = wt_vardir_preflight($st, $targetName);
        if (in_array(false, $pre['checks'], true)) {
            return ['__status' => 409, 'error' => 'preflight_failed', 'checks' => $pre['checks']];
        }

        $from = $st['currentPath'];
        $to   = $pre['target'];

        // Deferred mode: hand the job to a detached CLI process that retries until
        // this request ends and the database handle is released. Measured: the
        // spawn returns in well under a second and the renamer wins a couple of
        // seconds later, with no restart. See specs/config/.
        if (!empty($input['defer'])) {
            $script = realpath(__DIR__ . '/../tools/rotate_vardir.php');
            if ($script === false) {
                return ['__status' => 500, 'error' => 'script_missing'];
            }
            $log = wt_vardir_logfile();
            @unlink($log);

            $php = wt_cli_php();
            if ($php === '') {
                return ['__status' => 500, 'error' => 'no_cli_binary', 'cliScript' => $script];
            }
            // Pass the confirmed target through, so the background run produces the
            // name the operator was shown rather than inventing a second one.
            $args = escapeshellarg($script)
                  . ' --yes --wait=30'
                  . ' --target=' . escapeshellarg($targetName)
                  . ' --log=' . escapeshellarg($log);

            if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
                // "start /B" detaches the child so it outlives this request.
                $cmd = 'cmd /c start /B "" ' . escapeshellarg($php) . ' ' . $args;
            } else {
                $cmd = escapeshellarg($php) . ' ' . $args . ' > /dev/null 2>&1 &';
            }

            $h = @popen($cmd, 'r');
            if ($h === false) {
                return ['__status' => 500, 'error' => 'spawn_failed'];
            }
            pclose($h);

            return [
                'scheduled' => true,
                'to'        => $targetName,
                'waitFor'   => 30,
                'php'       => $php,      // which binary actually got spawned
            ];
        }

        // rename() on a directory is atomic: on failure nothing moved.
        if (!@rename($from, $to)) {
            $err = error_get_last();
            return [
                '__status'  => 500,
                'error'     => 'rename_failed',
                'hint'      => 'locked',
                'message'   => $err['message'] ?? '',
                'cliScript' => realpath(__DIR__ . '/../tools/rotate_vardir.php') ?: '',
            ];
        }

        // From here on a failure must put the directory back.
        $createdStubDir = false;
        $rollback = function () use ($to, $from, &$createdStubDir, $st) {
            if ($createdStubDir && is_dir($st['stubDir'])) {
                @unlink($st['stubFile']);
                @rmdir($st['stubDir']);
            }
            @rename($to, $from);
        };

        if (!is_dir($st['stubDir'])) {
            if (!@mkdir($st['stubDir'], 0755, true)) {
                $rollback();
                return ['__status' => 500, 'error' => 'stub_dir_failed'];
            }
            $createdStubDir = true;
        }

        $stub = "<?php
"
              . "// Compatibility stub — the real configuration lives in the rotated
"
              . "// directory next to this one. Written by the worktable plugin's
"
              . "// Configuration tab; see specs/config/.
"
              . "require(__DIR__ . '/../" . $targetName . "/config.php');
";

        if (@file_put_contents($st['stubFile'], $stub) === false) {
            $rollback();
            return ['__status' => 500, 'error' => 'stub_write_failed'];
        }

        // Verify the new layout before declaring success.
        $realConfig = $to . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($realConfig) || !is_file($st['stubFile'])) {
            $rollback();
            return ['__status' => 500, 'error' => 'verify_failed'];
        }

        return [
            'ok'         => true,
            'from'       => basename($from),
            'to'         => $targetName,
            'stub'       => $st['stubFile'],
            'reloadHint' => true,
        ];
    },

    // GET /worktable/tools
    // For the import page. The import itself (POST /tables/<name>/import) is a
    // framework route, also for administrators only.
    'GET /import/examples' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'Importing is for administrators only.'];
        }
        return ['byTable' => wt_import_examples() ?: new \stdClass()];
    },

    // Backup page. The whole application holds password hashes and tokens:
    // administrators only. The data sheets are downloaded from their own pages.
    'GET /backup/info' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'Application backups are for administrators only.'];
        }
        return ['sqlite' => wt_is_sqlite()];
    },

    'GET /backup/application' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'Application backups are for administrators only.'];
        }
        $zip = wt_temp_file();
        try {
            wt_backup_application($zip);
        } catch (Throwable $e) {
            return ['__status' => 500, 'error' => 'backup_failed', 'message' => $e->getMessage()];
        }
        wt_send_temp_file($zip, wt_backup_name('zip'), 'application/zip');
    },

    'GET /backup/database' => function ($params, $body, $segments) {
        global $_CAMILA;
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'Application backups are for administrators only.'];
        }
        if (!wt_is_sqlite()) {
            return ['__status' => 404, 'error' => 'not_sqlite', 'message' => 'This application does not use SQLite.'];
        }
        // VACUUM INTO gives a consistent copy also while others are writing;
        // it wants a file that is not there yet.
        $copy = wt_temp_file();
        unlink($copy);
        if ($_CAMILA['db']->Execute('VACUUM INTO ' . $_CAMILA['db']->qstr($copy)) === false) {
            return ['__status' => 500, 'error' => 'backup_failed', 'message' => $_CAMILA['db']->ErrorMsg()];
        }
        wt_send_temp_file($copy, wt_backup_name('db'), 'application/octet-stream');
    },

    // Server info page. The addresses help connecting other devices and are for
    // every signed-in user; the details of the computer are for administrators.
    'GET /server/addresses' => function ($params, $body, $segments) {
        return ['name' => (string) gethostname(), 'ips' => wt_server_ips(), 'admin' => wt_is_admin()];
    },

    'GET /server/system' => function ($params, $body, $segments) {
        if (!wt_is_admin()) {
            return ['__status' => 403, 'error' => 'admin_required', 'message' => 'Server details are for administrators only.'];
        }
        // the readings take seconds: do not keep the user's other requests waiting on the session
        session_write_close();
        return wt_server_system();
    },

    'GET /tools' => function ($params, $body, $segments) {
        $files = [];
        foreach (wt_tools_files() as $name => $path) {
            $files[] = [
                'name' => $name,
                'size' => filesize($path) ?: 0,
                'lang' => str_ends_with($name, '.py') ? 'python' : 'env',
            ];
        }
        return ['files' => $files];
    },


];
