# Server info — design

## Structure
```
dashboard-server-info.inc.php → app-server-info.js → app-boot.js → views/server-info/index.js
```
Single view, no wizard. It replaces the PHP page the segreteria-campo plugin had until 2026-12-13 (`dashboard 00`), which showed everything to any signed-in user.

## State
```js
{ loading, error, addresses: [{ url, kind }], system: null, admin: false,
  systemLoading: false, systemError: "", copied: "" }
```

## Routes

| Route | Who | Answer |
|---|---|---|
| `GET /worktable/server/addresses` | signed in | `{ name, ips, admin }` |
| `GET /worktable/server/system` | administrators (`403` otherwise) | `{ php, memoryLimit, diskFree, diskTotal, databaseSize, container, ramTotal, ramAvailable, cpuPercent, loadAverage }`, bytes; `null` when unknown |

The server sends names only; the page adds protocol, port and folder from its own address, which stay right behind a proxy or a mapped port. Loopback and `169.254.` addresses are left out.

## Readings
- Windows: one PowerShell `Get-CimInstance` call for memory and processor (`wmic`, used before, is no longer part of Windows). It takes a few seconds, so the page asks for it after the addresses, and the route closes the session first to leave other requests free.
- Linux: `/proc/meminfo` and `sys_getloadavg()`.
- Database: page count × page size (SQLite), `information_schema` (MySQL).
- Disk: the one holding the application.

## Copy
`navigator.clipboard` exists only on secure origins; over plain `http` on the network a hidden textarea and `execCommand('copy')` are used.
