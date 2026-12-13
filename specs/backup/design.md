# Backup — design

## Structure
```
dashboard-backup.inc.php → app-backup.js → app-boot.js → views/backup/index.js + zip.js
```
Single view, no wizard. It replaces the two PHP pages the segreteria-campo plugin had until 2026-12-13 (`dashboards 30` and `31`).

## State
```js
{ loading, error, tables: [], app: null /* { sqlite } for administrators */,
  selected: new Set(), status: {}, busy: "", appError: "" }
```

## Data sheets
The list is `client.tables({ metadata: "1", count: "1" })`. Each file is the export the sheet's own page already gives (`cf_worktable<id>.php?…camila_export_format=camila_xls&camila_worktable_export=dataonly…`), so the page-level access rules of the sheet apply and no second exporter exists. Without a session that URL answers `200` with the sign-in form, so a response counts only when it has `Content-Disposition: attachment`.

Several files are packed in the browser by `zip.js` (stored, not compressed: `.xlsx` files are already compressed). Repeated names get ` (2)`.

## Whole application (server, administrators only)

| Route | Answer |
|---|---|
| `GET /worktable/backup/info` | `{ sqlite }`; `403` hides the box |
| `GET /worktable/backup/application` | `.zip`: one CSV per table with the application prefix, plus `templates/` |
| `GET /worktable/backup/database` | SQLite copy made with `VACUUM INTO` (consistent while others write); `404` on other databases |

These files hold password hashes and API tokens, hence administrators only. The old page had no role check.

The files are built with `tempnam()` outside the web root, sent with `Cache-Control: no-store`, and deleted by a shutdown function, so an interrupted download leaves nothing behind. The page fetches them with the API header and saves the blob, so the whole file passes through the browser's memory.

Not included: attachments, the program, a restore procedure.
